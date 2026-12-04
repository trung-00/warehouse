<?php

// Đọc một trường dạng chữ và bỏ khoảng trắng thừa ở hai đầu.
function goodsRequestValue(array $input, string $key): string {
    return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
}

// Kiểm tra chuỗi có đúng dạng YYYY-MM-DD và là một ngày hợp lệ.
function goodsDateIsValid(string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && $value >= '1000-01-01';
}

// Thêm hàng mới hoặc cập nhật hàng theo mã được truyền vào.
function saveGoods(PDO $db, ?string $code, ?string $oldWarehouse, array $input, array $warehouses, array $types): string {
    $name = goodsRequestValue($input, 'name');
    $unit = goodsRequestValue($input, 'unit');
    $type = goodsRequestValue($input, 'type');
    $warehouse = goodsRequestValue($input, 'warehouse');
    $capacity = goodsRequestValue($input, 'capacity');
    $made = goodsRequestValue($input, 'made');
    $expiry = goodsRequestValue($input, 'expiry');
    $active = goodsRequestValue($input, 'active');
    // Kiểm tra các trường bắt buộc, dung tích, ngày và loại kho trước khi ghi dữ liệu.
    if ($name === '' || mb_strlen($name) > 150 || $unit === '' || mb_strlen($unit) > 50 || !in_array($active, ['0', '1'], true)) {
        throw new DomainException('Vui lòng nhập tên, đơn vị tính và trạng thái hợp lệ.');
    }
    if (mb_strlen($capacity) > 30 || !preg_match('/\A(\d+(?:[.,]\d+)?)\s*(ml|l|lít|g|kg)\z/ui', $capacity, $amount)
        || (float)str_replace(',', '.', $amount[1]) <= 0) {
        throw new DomainException('Dung tích phải lớn hơn 0 và có đơn vị, ví dụ 330 ml hoặc 1,5 L.');
    }
    if (!goodsDateIsValid($made) || !goodsDateIsValid($expiry) || $expiry <= $made) {
        throw new DomainException('Nhập ngày sản xuất và hạn sử dụng hợp lệ. Hạn sử dụng phải sau ngày sản xuất.');
    }
    $warehouseType = $warehouses[$warehouse]['type'] ?? null;
    if (!isset($types[$type]) || !($warehouseType === $type || ($warehouseType === 'loi' && $warehouse === $oldWarehouse))) {
        throw new DomainException('Kho phải phù hợp với loại hàng hóa.');
    }

    $db->beginTransaction();
    // Ghi hàng hóa và dòng tồn kho cùng một lần. Nếu có lỗi, hoàn tác các thay đổi.
    try {
        if ($code === null) {
            // Sinh mã tiếp theo theo nhóm nguyên liệu (NL) hoặc thành phẩm (TP).
            $prefix = $type === 'nguyen_lieu' ? 'NL' : 'TP';
            $stmt = $db->prepare('SELECT COALESCE(MAX(CAST(SUBSTRING(MaHangHoa, 3) AS UNSIGNED)), 0) FROM hanghoa WHERE MaHangHoa REGEXP ?');
            $stmt->execute(['^' . $prefix . '[0-9]{1,12}$']);
            $code = $prefix . str_pad((string)((int)$stmt->fetchColumn() + 1), 3, '0', STR_PAD_LEFT);
            $stmt = $db->prepare('INSERT INTO hanghoa (MaHangHoa, TenHangHoa, DonViTinh, LoaiHang, DungTich, DangKinhDoanh) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$code, $name, $unit, $types[$type], $capacity, $active]);
        } else {
            lockGoods($db, $code);
            $stmt = $db->prepare("SELECT t.*, w.type AS warehouse_type,
                EXISTS(SELECT 1 FROM lohang l WHERE l.MaHangHoa = t.MaHangHoa AND l.MaKho = t.MaKho) AS has_lot
                FROM tonkho t LEFT JOIN warehouses w ON w.id = t.MaKho WHERE t.MaHangHoa = ? FOR UPDATE");
            $stmt->execute([$code]);
            $stock = array_column($stmt->fetchAll(), null, 'MaKho');
            if ($oldWarehouse !== $warehouse && $oldWarehouse !== null) {
                $old = $stock[$oldWarehouse] ?? null;
                if (!$old || (int)$old['SoLuongTon'] !== 0 || $old['has_lot'] || isset($stock[$warehouse])) {
                    throw new DomainException('Không thể đổi kho khi hàng đã có lô, còn tồn hoặc đã được quản lý ở kho đích.');
                }
                $stmt = $db->prepare('UPDATE tonkho SET MaKho = ? WHERE MaHangHoa = ? AND MaKho = ?');
                $stmt->execute([$warehouse, $code, $oldWarehouse]);
                unset($stock[$oldWarehouse]);
            }
            foreach ($stock as $location) {
                if (!in_array($location['warehouse_type'], [$type, 'loi'], true)) {
                    throw new DomainException('Các kho đang quản lý mặt hàng phải phù hợp với loại hàng hóa.');
                }
            }
            $stmt = $db->prepare('UPDATE hanghoa SET TenHangHoa = ?, DonViTinh = ?, LoaiHang = ?, DungTich = ?, DangKinhDoanh = ? WHERE MaHangHoa = ?');
            $stmt->execute([$name, $unit, $types[$type], $capacity, $active, $code]);
        }
        // Tạo dòng danh mục tại kho được chọn hoặc cập nhật ngày nếu dòng đã có.
        $stmt = $db->prepare('INSERT INTO tonkho (MaKho, MaHangHoa, NgaySanXuatDanhMuc, HanSuDungDanhMuc) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE NgaySanXuatDanhMuc = VALUES(NgaySanXuatDanhMuc), HanSuDungDanhMuc = VALUES(HanSuDungDanhMuc)');
        $stmt->execute([$warehouse, $code, $made, $expiry]);
        $db->commit();
        return $code;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException('Mã hàng vừa được cấp cho hàng hóa khác. Vui lòng lưu lại.');
        }
        throw $e;
    }
}

// Khóa dòng hàng hóa trong giao dịch để tránh hai thao tác ghi cùng lúc.
function lockGoods(PDO $db, string $code): void {
    $stmt = $db->prepare('SELECT MaHangHoa FROM hanghoa WHERE MaHangHoa = ? FOR UPDATE');
    $stmt->execute([$code]);
    if (!$stmt->fetchColumn()) throw new DomainException('Không tìm thấy hàng hóa.');
}

// Chỉ xóa khi mọi kho có tồn bằng 0 và dữ liệu liên quan cho phép xóa.
function deleteGoods(PDO $db, string $code): bool {
    $db->beginTransaction();
    try {
        lockGoods($db, $code);
        $stmt = $db->prepare('SELECT SoLuongTon FROM tonkho WHERE MaHangHoa = ? FOR UPDATE');
        $stmt->execute([$code]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $stock) {
            if ((int)$stock !== 0) {
                $db->rollBack();
                return false;
            }
        }
        $stmt = $db->prepare('DELETE FROM tonkho WHERE MaHangHoa = ?');
        $stmt->execute([$code]);
        $stmt = $db->prepare('DELETE FROM hanghoa WHERE MaHangHoa = ?');
        $stmt->execute([$code]);
        $db->commit();
        return true;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 1451) return false;
        throw $e;
    }
}
