<?php

const ACCOUNT_DEPARTMENTS = [
    'admin' => 'Quản trị hệ thống',
    'manager' => 'Quản lý kho',
    'staff' => 'Quản lý kho',
    'director' => 'Ban giám đốc',
    'stocktaking' => 'Kiểm kê',
    'planner' => 'Lập kế hoạch',
    'inspector' => 'Kiểm định chất lượng',
    'production' => 'Xưởng sản xuất',
];

function saveManagedAccount(PDO $db, string $actorId, string $action, string $targetId, array $input): string
{
    if (!in_array($action, ['add', 'edit', 'deactivate'], true)) {
        throw new DomainException('Thao tác không hợp lệ.');
    }

    $add = $action === 'add';
    $name = $input['full_name'];
    $role = $input['role'];
    $active = $input['is_active'];
    $warehouseId = in_array($role, ['production', 'stocktaking'], true) || $input['warehouse_id'] === ''
        ? null
        : $input['warehouse_id'];
    if ($action !== 'deactivate') {
        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Họ và tên phải có từ 1 đến 100 ký tự.');
        }
        if (!isset(ACCOUNT_DEPARTMENTS[$role]) || !in_array($active, ['0', '1'], true)) {
            throw new DomainException('Vui lòng chọn vai trò và trạng thái hợp lệ.');
        }
        if ($role === 'staff' && $warehouseId === null) {
            throw new DomainException('Vui lòng chọn kho phụ trách cho nhân viên quản lý kho.');
        }
    }

    $username = $input['username'];
    $hash = null;
    if ($add) {
        if ($username === '' || mb_strlen($username) > 50 || preg_match('/\s/u', $username)) {
            throw new DomainException('Tên đăng nhập phải có từ 1 đến 50 ký tự và không chứa khoảng trắng.');
        }
        if (trim($input['password']) === '' || strlen($input['password']) > 72 || str_contains($input['password'], "\0")) {
            throw new DomainException('Vui lòng nhập mật khẩu hợp lệ, tối đa 72 byte.');
        }
        if ($input['password'] !== $input['confirm_password']) {
            throw new DomainException('Xác nhận mật khẩu không khớp.');
        }
        $hash = password_hash($input['password'], PASSWORD_DEFAULT);
    }

    $db->beginTransaction();
    try {
        // Khóa tài khoản thao tác và tài khoản đích để kiểm tra quyền ngay trước khi lưu.
        $stmt = $db->prepare('
            SELECT ma_tai_khoan AS id, vai_tro AS role, dang_hoat_dong AS is_active
            FROM tai_khoan WHERE ma_tai_khoan IN (?, ?) ORDER BY ma_tai_khoan FOR UPDATE
        ');
        $stmt->execute([$actorId, $add ? $actorId : $targetId]);
        $accounts = array_column($stmt->fetchAll(), null, 'id');
        $actor = $accounts[$actorId] ?? null;
        $target = $accounts[$targetId] ?? null;
        if (!$actor || $actor['role'] !== 'admin' || (int)$actor['is_active'] !== 1) {
            throw new DomainException('Tài khoản hiện tại không còn quyền quản lý tài khoản.');
        }
        if (!$add && (!$target || !isset(ACCOUNT_DEPARTMENTS[$target['role']]))) {
            throw new DomainException('Tài khoản không tồn tại.');
        }
        if (!$add && $target['id'] === $actorId && ($action === 'deactivate' || $role !== 'admin' || $active !== '1')) {
            throw new DomainException('Không thể đổi vai trò hoặc ngừng hoạt động tài khoản đang đăng nhập.');
        }
        if ($action !== 'deactivate' && $warehouseId !== null) {
            $stmt = $db->prepare('SELECT ma_kho FROM danh_muc_kho WHERE ma_kho = ?');
            $stmt->execute([$warehouseId]);
            if (!$stmt->fetchColumn()) {
                throw new DomainException('Kho phụ trách không tồn tại.');
            }
        }
        if ($add) {
            $id = 'TK' . strtoupper(bin2hex(random_bytes(6)));
            $stmt = $db->prepare('
                INSERT INTO tai_khoan (ma_tai_khoan, ten_nhan_vien, ten_dang_nhap, mat_khau, vai_tro, ma_kho, dang_hoat_dong)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([$id, $name, $username, $hash, $role, $warehouseId, $active]);
            $notice = 'Đã thêm tài khoản ' . $id . '.';
        } elseif ($action === 'edit') {
            $stmt = $db->prepare('UPDATE tai_khoan SET ten_nhan_vien = ?, vai_tro = ?, ma_kho = ?, dang_hoat_dong = ? WHERE ma_tai_khoan = ?');
            $stmt->execute([$name, $role, $warehouseId, $active, $target['id']]);
            $notice = 'Đã cập nhật tài khoản ' . $target['id'] . '.';
        } else {
            $stmt = $db->prepare('UPDATE tai_khoan SET dang_hoat_dong = 0 WHERE ma_tai_khoan = ?');
            $stmt->execute([$target['id']]);
            $notice = 'Đã ngừng hoạt động tài khoản ' . $target['id'] . '.';
        }
        $db->commit();
        return $notice;
    } catch (Throwable $exception) {
        $db->rollBack();
        if ($add && $exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
            $stmt = $db->prepare('SELECT 1 FROM tai_khoan WHERE ten_dang_nhap = ?');
            $stmt->execute([$username]);
            if ($stmt->fetchColumn()) {
                throw new DomainException('Tên đăng nhập đã tồn tại.');
            }
        }
        throw $exception;
    }
}
