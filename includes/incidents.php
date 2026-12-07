<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/warehouse_codes.php';

const INCIDENT_TYPES = ['Rò rỉ nước', 'Móp méo', 'Gần hết hạn', 'Hết hạn'];
const INCIDENT_UNITS = [
    'nguyen_lieu' => ['ml', 'l', 'Cái', 'Can'],
    'thanh_pham' => ['Chai', 'Lon', 'Lốc', 'Thùng'],
];
const INCIDENT_COLUMNS = '
    i.ma_su_co AS id, i.ngay_bao_cao AS report_date, i.loai_hang AS product_type,
    i.ma_lo AS batch_code, i.ten_lo AS batch_name, i.don_vi_tinh AS unit,
    i.ma_kho AS warehouse_id, i.ten_su_co AS incident_name, i.so_luong_anh_huong AS affected_quantity,
    i.mo_ta AS description, i.giai_phap AS solution, i.trang_thai AS status,
    i.ma_nguoi_bao_cao AS reported_by, i.ma_nguoi_xu_ly AS resolved_by, i.ghi_chu_xu_ly AS solution_note,
    i.ghi_chu_hoan_thanh AS completion_note, i.ly_do_tu_choi AS rejection_note, i.han_su_dung AS lot_expiry,
    i.thao_tac_ton_kho AS stock_action, i.so_luong_da_tru AS stock_deducted, i.ngay_tao AS created_at,
    i.ngay_cap_nhat AS updated_at';
const INCIDENT_STATUSES = ['Chờ duyệt', 'Đang thực hiện', 'Chờ xác nhận', 'Hoàn thành'];

function incidentValue(array $input, string $key): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
}

function incidentUnitMatchesStock(string $reportedUnit, string $stockUnit): bool
{
    $normalize = static function (string $unit): string {
        $unit = mb_strtolower(trim($unit));
        return in_array($unit, ['lít', 'lit'], true) ? 'l' : $unit;
    };
    return $normalize($reportedUnit) === $normalize($stockUnit);
}

// Nhân viên chỉ đọc báo cáo của kho được phân công. Quản lý xem được toàn hệ thống.
function readIncidents(PDO $db, array $user, string $id, array $filters): array
{
    $conditions = [];
    $params = [];
    if ($user['role'] === 'staff') {
        $conditions[] = 'i.ma_kho = ?';
        $params[] = $user['warehouse_id'] ?? null;
    }
    if ($id !== '') {
        $conditions[] = 'i.ma_su_co = ?';
        $params[] = $id;
    } else {
        if ($user['role'] === 'manager' && ($filters['warehouse'] ?? '') !== '') {
            $conditions[] = 'i.ma_kho = ?';
            $params[] = $filters['warehouse'];
        }
        if ($filters['q'] !== '') {
            $conditions[] = '(LOCATE(?, i.ma_su_co) > 0 OR LOCATE(?, i.ten_lo) > 0)';
            $params[] = $filters['q'];
            $params[] = $filters['q'];
        }
        if ($filters['status'] !== '') {
            $conditions[] = 'i.trang_thai = ?';
            $params[] = $filters['status'];
        }
        if ($filters['type'] !== '') {
            $conditions[] = 'i.ten_su_co = ?';
            $params[] = $filters['type'];
        }
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    // Chỉ ghép các cột và chiều sắp xếp đã xác định sẵn vào SQL.
    $direction = ($filters['direction'] ?? null) === 'asc' ? 'ASC' : 'DESC';
    $byCode = "CAST(SUBSTRING(i.ma_su_co, 3) AS UNSIGNED) $direction, i.ma_su_co $direction";
    $byDate = "i.ngay_bao_cao $direction, i.ngay_tao $direction";
    $order = ($filters['sort'] ?? null) === 'code' ? "$byCode, $byDate" : "$byDate, $byCode";
    $stmt = $db->prepare("
        SELECT " . INCIDENT_COLUMNS . ", w.ten_kho AS warehouse_name, l.SoLuongTon AS lot_stock,
               l.NgayNhap AS lot_received_on, l.NgaySanXuat AS lot_produced_on, l.HanSuDung AS stock_expiry,
               h.DonViTinh AS lot_unit,
               COALESCE(l.HanSuDung, i.han_su_dung) < CURDATE() AS lot_expired,
               DATEDIFF(i.han_su_dung, i.ngay_bao_cao) AS days_at_report
        FROM incidents i
        JOIN warehouses w ON w.ma_kho = i.ma_kho
        LEFT JOIN LOHANG l ON i.han_su_dung IS NOT NULL AND l.MaLo = i.ma_lo AND l.MaKho = i.ma_kho
        LEFT JOIN HANGHOA h ON h.MaHangHoa = l.MaHangHoa
        $where
        ORDER BY $order
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function incidentWarehouseCounts(PDO $db): array
{
    return $db->query("
        SELECT w.ma_kho, w.ten_kho, COUNT(i.ma_su_co) AS open_count
        FROM warehouses w
        LEFT JOIN incidents i ON i.ma_kho = w.ma_kho AND i.trang_thai <> 'Hoàn thành'
        GROUP BY w.ma_kho, w.ten_kho
        ORDER BY w.ten_kho, w.ma_kho
    ")->fetchAll();
}

function incidentLots(PDO $db, ?string $warehouseId): array
{
    $stmt = $db->prepare("
        SELECT l.MaLo, l.HanSuDung, l.SoLuongTon, h.TenHangHoa, h.DonViTinh, w.loai_kho AS warehouse_type
        FROM LOHANG l
        JOIN HANGHOA h ON h.MaHangHoa = l.MaHangHoa
        JOIN warehouses w ON w.ma_kho = l.MaKho
        WHERE l.MaKho = ? AND l.SoLuongTon > 0 AND w.loai_kho IN ('thanh_pham', 'nguyen_lieu')
        ORDER BY h.TenHangHoa, l.HanSuDung, l.MaLo
    ");
    $stmt->execute([$warehouseId]);
    return $stmt->fetchAll();
}

function incidentProductGroup(string $warehouseType, string $name): string
{
    if ($warehouseType === 'nguyen_lieu') {
        return 'Nguyên liệu';
    }
    if (preg_match('/\b(nước\s+(suối|khoáng|lọc|tinh khiết|điện giải))\b/ui', $name)) {
        return 'Nước lọc';
    }
    if (preg_match('/\b(nước\s+(ngọt|ép)|cola|soda|có\s+ga[s]?|tăng\s+lực|trà\s+(xanh|chanh))\b/ui', $name)) {
        return 'Nước ngọt';
    }
    return 'Thành phẩm';
}

// Mỗi hướng xử lý ghi rõ tác động lên tồn để áp dụng khi quản lý nghiệm thu.
function incidentSolutionOptions(array $incident): array
{
    switch ($incident['incident_name']) {
        case 'Rò rỉ nước':
        case 'Móp méo':
            return [
                'Chuyển vào kho thành phẩm lỗi' => 'move',
                'Kiểm tra và thay thế bao bì nếu bảo đảm chất lượng' => 'none',
                'Tiêu hủy hàng hóa' => 'deduct',
            ];
        case 'Gần hết hạn':
            return [
                'Ưu tiên xuất kho' => 'export',
                'Đề xuất giảm giá' => 'none',
                'Đề xuất thanh lý hàng hóa' => 'deduct',
            ];
        case 'Hết hạn':
            $group = $incident['product_type'];
            if ($group === 'Thành phẩm') {
                $group = incidentProductGroup('thanh_pham', $incident['batch_name']);
            }
            if ($group === 'Nước lọc') {
                return [
                    'Chuyển giao cho bên thứ ba đủ điều kiện để xử lý, tái chế hoặc sử dụng phi thực phẩm' => 'deduct',
                    'Tiêu hủy hàng hóa (trường hợp không đủ điều kiện chuyển giao)' => 'deduct',
                ];
            }
            if ($group === 'Nước ngọt') {
                return ['Chuyển vào kho thành phẩm lỗi để cách ly và chờ xử lý' => 'move'];
            }
            return [
                'Chuyển vào kho lỗi để cách ly và chờ xử lý' => 'move',
                'Tiêu hủy hàng hóa' => 'deduct',
            ];
        default:
            return [];
    }
}

function incidentNotify(PDO $db, string $role, ?string $recipient, string $id, string $title, string $message): void
{
    if (!addNotification($role, $recipient, $id, $title, $message, $db)) {
        throw new RuntimeException('Could not save incident notification.');
    }
}

function incidentQuarantineWarehouse(PDO $db): string
{
    $destination = $db->query("
        SELECT k.MaKho FROM KHO k JOIN warehouses w ON w.ma_kho = k.MaKho
        WHERE w.loai_kho = 'loi' AND k.TrangThaiKho = 'Hoạt động' AND k.TrangThai = 'Hoạt động'
        ORDER BY k.MaKho LIMIT 1 FOR UPDATE
    ")->fetchColumn();
    if (!$destination) {
        throw new DomainException('Chưa có kho lỗi đang hoạt động để nhận số hàng cần cách ly.');
    }
    return $destination;
}

function createIncident(PDO $db, array $user, array $input): string
{
    $type = incidentValue($input, 'incident_name');
    $batch = incidentValue($input, 'batch_code');
    $description = incidentValue($input, 'description');
    $unit = incidentValue($input, 'unit');
    $quantity = filter_var(incidentValue($input, 'affected_quantity'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);
    if ($batch === '' || $description === '' || mb_strlen($description) > 4000
        || $quantity === false || !in_array($type, INCIDENT_TYPES, true)) {
        throw new DomainException('Vui lòng chọn lô, loại sự cố, nhập số lượng nguyên dương và mô tả (tối đa 4.000 ký tự).');
    }

    $warehouseId = $user['warehouse_id'] ?? null;
    if (($user['role'] ?? null) !== 'staff' || !$warehouseId) {
        throw new DomainException('Tài khoản nhân viên chưa được phân công kho.');
    }

    // Hai nhân viên có thể tạo báo cáo cùng lúc. Chỉ thử lại nếu trùng mã sự cố.
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                SELECT l.MaLo, l.HanSuDung, l.SoLuongTon, h.TenHangHoa, h.DonViTinh, w.loai_kho AS type, w.ten_kho AS name,
                       NOW() AS thoi_gian_bao_cao, DATEDIFF(l.HanSuDung, CURDATE()) AS so_ngay_con
                FROM LOHANG l
                JOIN HANGHOA h ON h.MaHangHoa = l.MaHangHoa
                JOIN warehouses w ON w.ma_kho = l.MaKho
                WHERE l.MaLo = ? AND l.MaKho = ? AND w.loai_kho IN ('thanh_pham', 'nguyen_lieu')
                FOR UPDATE
            ");
            $stmt->execute([$batch, $warehouseId]);
            $lot = $stmt->fetch();
            if (!$lot || (int)$lot['SoLuongTon'] < 1) {
                throw new DomainException('Vui lòng chọn lô còn tồn thuộc kho được phân công.');
            }
            if (!in_array($unit, INCIDENT_UNITS[$lot['type']] ?? [], true)) {
                throw new DomainException('Vui lòng chọn đơn vị tính phù hợp với nhóm hàng của lô.');
            }
            if (incidentUnitMatchesStock($unit, $lot['DonViTinh']) && $quantity > (int)$lot['SoLuongTon']) {
                throw new DomainException('Số lượng ảnh hưởng không được vượt quá tồn của lô.');
            }
            $days = (int)$lot['so_ngay_con'];
            if ($type === 'Gần hết hạn' && ($days < 1 || $days > 30)) {
                throw new DomainException('Lô gần hết hạn phải còn từ 1 đến 30 ngày sử dụng.');
            }
            if ($type === 'Hết hạn' && $days >= 0) {
                throw new DomainException('Hạn sử dụng của lô phải trước ngày báo cáo.');
            }

            $last = $db->query("SELECT MAX(CAST(SUBSTRING(ma_su_co, 3) AS UNSIGNED)) FROM incidents WHERE ma_su_co REGEXP '^SC[0-9]+$'")->fetchColumn();
            $id = warehouseNumberedCode('SC', (int)$last + 1);
            $insert = $db->prepare("
                INSERT INTO incidents (
                    ma_su_co, ngay_bao_cao, loai_hang, ma_lo, ten_lo, don_vi_tinh, ma_kho,
                    ten_su_co, so_luong_anh_huong, mo_ta, ma_nguoi_bao_cao, han_su_dung, ngay_tao
                ) VALUES (?, DATE(?), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert->execute([
                $id, $lot['thoi_gian_bao_cao'], incidentProductGroup($lot['type'], $lot['TenHangHoa']),
                $lot['MaLo'], $lot['TenHangHoa'], $unit, $warehouseId,
                $type, $quantity, $description, $user['id'], $lot['HanSuDung'], $lot['thoi_gian_bao_cao'],
            ]);
            incidentNotify($db, 'manager', null, $id, "Sự cố mới [$id]",
                "{$user['name']} vừa báo cáo sự cố '$type' tại {$lot['name']}.");
            $db->commit();
            return $id;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if (!$e instanceof PDOException || (int)($e->errorInfo[1] ?? 0) !== 1062 || $attempt === 2) {
                throw $e;
            }
        }
    }
}

function changeIncident(PDO $db, array $user, string $action, array $input): string
{
    $steps = [
        'assign_solution' => ['manager', 'Chờ duyệt'],
        'report_complete' => ['staff', 'Đang thực hiện'],
        'confirm_completed' => ['manager', 'Chờ xác nhận'],
        'request_rework' => ['manager', 'Chờ xác nhận'],
    ];
    if (!isset($steps[$action]) || $user['role'] !== $steps[$action][0]) {
        throw new DomainException('Bạn không có quyền thực hiện thao tác này.');
    }

    // Khóa báo cáo đến khi lưu cả trạng thái, thông báo và thay đổi tồn kho.
    $id = incidentValue($input, 'incident_id');
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT ' . INCIDENT_COLUMNS . ' FROM incidents i WHERE i.ma_su_co = ? FOR UPDATE');
        $stmt->execute([$id]);
        $incident = $stmt->fetch();
        if (!$incident || ($action === 'report_complete' && (
            $incident['warehouse_id'] !== ($user['warehouse_id'] ?? null) || $incident['reported_by'] !== $user['id']
        ))) {
            throw new DomainException('Không tìm thấy báo cáo được phép xử lý.');
        }
        if ($incident['status'] !== $steps[$action][1]) {
            throw new DomainException('Trạng thái sự cố đã thay đổi. Vui lòng kiểm tra lại danh sách.');
        }
        switch ($action) {
            case 'assign_solution':
                $options = incidentSolutionOptions($incident);
                $solution = incidentValue($input, 'solution');
                if (!isset($options[$solution])) {
                    throw new DomainException('Vui lòng chọn hướng xử lý hợp lệ.');
                }
                if ($incident['lot_expiry'] && $options[$solution] === 'move') {
                    incidentQuarantineWarehouse($db);
                }
                $stmt = $db->prepare("
                    UPDATE incidents SET giai_phap = ?, thao_tac_ton_kho = ?, ghi_chu_xu_ly = ?, ma_nguoi_xu_ly = ?,
                        trang_thai = 'Đang thực hiện' WHERE ma_su_co = ?
                ");
                $stmt->execute([$solution, $options[$solution], incidentValue($input, 'solution_note'), $user['id'], $id]);
                incidentNotify($db, 'staff', $incident['reported_by'], $id, "Hướng xử lý sự cố [$id]", $solution);
                $message = 'Đã gửi hướng xử lý cho nhân viên quản lý kho.';
                break;
            case 'report_complete':
                $result = incidentValue($input, 'completion_note');
                if ($result === '' || mb_strlen($result) > 4000) {
                    throw new DomainException('Vui lòng nhập kết quả xử lý thực tế (tối đa 4.000 ký tự).');
                }
                $stmt = $db->prepare("UPDATE incidents SET trang_thai = 'Chờ xác nhận', ghi_chu_hoan_thanh = ? WHERE ma_su_co = ?");
                $stmt->execute([$result, $id]);
                incidentNotify($db, 'manager', null, $id, "Báo hoàn thành xử lý [$id]",
                    "{$user['name']} đã báo hoàn thành. Vui lòng kiểm tra và xác nhận.");
                $message = 'Đã báo hoàn thành và gửi Bộ phận quản lý kho xác nhận.';
                break;
            case 'request_rework':
                $reason = incidentValue($input, 'rejection_note');
                if ($reason === '' || mb_strlen($reason) > 4000) {
                    throw new DomainException('Vui lòng nhập lý do yêu cầu xử lý lại (tối đa 4.000 ký tự).');
                }
                $stmt = $db->prepare("
                    UPDATE incidents SET trang_thai = 'Đang thực hiện', ly_do_tu_choi = ?, ghi_chu_hoan_thanh = NULL WHERE ma_su_co = ?
                ");
                $stmt->execute([$reason, $id]);
                incidentNotify($db, 'staff', $incident['reported_by'], $id, "Yêu cầu xử lý lại sự cố [$id]", $reason);
                $message = 'Đã gửi yêu cầu xử lý lại cho nhân viên quản lý kho.';
                break;
            case 'confirm_completed':
                if ($incident['lot_expiry'] && trim($incident['completion_note'] ?? '') === '') {
                    throw new DomainException('Sự cố chưa có kết quả xử lý để nghiệm thu.');
                }
                $deducted = applyIncidentStock($db, $incident);
                $stmt = $db->prepare("
                    UPDATE incidents SET trang_thai = 'Hoàn thành', so_luong_da_tru = ?, ma_nguoi_xu_ly = ? WHERE ma_su_co = ?
                ");
                $stmt->execute([$deducted, $user['id'], $id]);
                $message = 'Đã nghiệm thu. ' . incidentStockMessage($incident, $deducted, true);
                incidentNotify($db, 'staff', $incident['reported_by'], $id, "Nghiệm thu hoàn thành [$id]", $message);
                break;
        }
        $db->commit();
        return $message;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function applyIncidentStock(PDO $db, array $incident): ?int
{
    // Báo cáo cũ có thể dùng mã lô nhập tay, nên không tự động ghi vào tồn kho.
    if (!$incident['lot_expiry']) {
        return null;
    }
    if (!in_array($incident['stock_action'], ['move', 'deduct'], true)) {
        return 0;
    }

    $stmt = $db->prepare("
        SELECT l.MaHangHoa, l.HanSuDung, l.NgaySanXuat, l.SoLuongTon, h.DonViTinh
        FROM LOHANG l JOIN HANGHOA h ON h.MaHangHoa = l.MaHangHoa
        WHERE l.MaLo = ? AND l.MaKho = ? FOR UPDATE
    ");
    $stmt->execute([$incident['batch_code'], $incident['warehouse_id']]);
    $lot = $stmt->fetch();
    $quantity = (int)$incident['affected_quantity'];
    if (!$lot) {
        throw new DomainException('Không tìm thấy lô hàng để cập nhật tồn kho.');
    }
    if (!incidentUnitMatchesStock($incident['unit'], $lot['DonViTinh'])) {
        throw new DomainException('Đơn vị báo cáo khác đơn vị tồn kho. Chưa có quy đổi để tự động trừ hoặc chuyển lô.');
    }
    if ($quantity > (int)$lot['SoLuongTon']) {
        throw new DomainException('Tồn thực tế của lô không đủ để cập nhật sự cố.');
    }

    $stmt = $db->prepare("
        UPDATE TONKHO SET SoLuongTon = SoLuongTon - ?
        WHERE MaKho = ? AND MaHangHoa = ? AND SoLuongTon >= ?
    ");
    $stmt->execute([$quantity, $incident['warehouse_id'], $lot['MaHangHoa'], $quantity]);
    if ($stmt->rowCount() !== 1) {
        throw new DomainException('Tổng tồn của mặt hàng tại kho không đủ để cập nhật sự cố.');
    }
    $stmt = $db->prepare('UPDATE LOHANG SET SoLuongTon = SoLuongTon - ? WHERE MaLo = ?');
    $stmt->execute([$quantity, $incident['batch_code']]);

    if ($incident['stock_action'] === 'move') {
        $destination = incidentQuarantineWarehouse($db);
        $stmt = $db->prepare("
            INSERT INTO LOHANG (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, ma_kho_nguon)
            VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'CL-' . $incident['id'], $lot['MaHangHoa'], $lot['NgaySanXuat'],
            $lot['HanSuDung'], $quantity, $destination, $incident['warehouse_id'],
        ]);
        $stmt = $db->prepare("
            INSERT INTO TONKHO (MaKho, MaHangHoa, SoLuongTon) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE SoLuongTon = SoLuongTon + VALUES(SoLuongTon)
        ");
        $stmt->execute([$destination, $lot['MaHangHoa'], $quantity]);
    }
    return $quantity;
}

function incidentStockMessage(array $incident, ?int $deducted, bool $completed): string
{
    if (!$incident['lot_expiry']) {
        return 'Báo cáo cũ chưa liên kết tồn kho.';
    }
    if ($incident['stock_action'] === 'export') {
        return 'Tồn được cập nhật qua phiếu xuất kho.';
    }
    if (!$completed) {
        return 'Chưa cập nhật, chờ quản lý nghiệm thu.';
    }
    if ((int)$deducted === 0) {
        return 'Tồn kho không thay đổi.';
    }
    $quantity = number_format($deducted) . ' ' . $incident['unit'];
    return $incident['stock_action'] === 'move'
        ? "Đã chuyển $quantity sang kho lỗi."
        : "Đã giảm $quantity tại kho nguồn.";
}
