<?php
require_once __DIR__ . '/warehouse_request_history.php';

const WAREHOUSE_REJECTION_REASONS = [
    'Thông tin yêu cầu không hợp lệ',
    'Số lượng yêu cầu vượt định mức',
    'Không có kho đáp ứng yêu cầu',
    'Lý do khác',
];

function dispatchWarehouses(PDO $db, array $request): array
{
    $outbound = $request['type'] === 'xuat';
    $warehouses = $db->query("
        SELECT w.ma_kho AS id, w.ten_kho AS name, w.loai_kho AS kind, k.LoaiKho AS type, k.KhuVuc AS area, k.SucChua AS capacity,
               k.TrangThaiKho AS status, k.TrangThai AS enabled, u.ten_nhan_vien AS employee,
               EXISTS (SELECT 1 FROM tai_khoan u WHERE u.ma_kho = w.ma_kho AND u.vai_tro = 'staff' AND u.dang_hoat_dong = 1) AS staffed
        FROM danh_muc_kho w JOIN kho k ON k.MaKho = w.ma_kho
        LEFT JOIN tai_khoan u ON u.ma_tai_khoan = k.NhanVienPhuTrach AND u.dang_hoat_dong = 1
        WHERE w.loai_kho IN ('thanh_pham', 'nguyen_lieu') ORDER BY w.loai_kho, w.ma_kho
    ")->fetchAll();
    $warehouses = array_column($warehouses, null, 'id');
    $stocks = $totals = $limits = $reserved = $lotStocks = $required = [];
    foreach ($db->query('SELECT MaKho, MaHangHoa, SoLuongTon, TonToiDa FROM ton_kho') as $row) {
        $stocks[$row['MaKho']][$row['MaHangHoa']] = (int)$row['SoLuongTon'];
        $limits[$row['MaKho']][$row['MaHangHoa']] = $row['TonToiDa'];
        $totals[$row['MaKho']] = ($totals[$row['MaKho']] ?? 0) + (int)$row['SoLuongTon'];
    }
    foreach ($request['items'] as $item) {
        $required[$item['code']] = ($required[$item['code']] ?? 0) + (float)$item['quantity'];
    }
    $today = date('Y-m-d');
    $expiredLot = array_filter($request['items'], static fn ($item) => isset($item['expiry_on']) && $item['expiry_on'] < $today);
    $catalogLimits = $db->query('SELECT MaHangHoa, TonToiDa FROM hang_hoa')->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($outbound) {
        foreach ($db->query('SELECT MaKho, MaHangHoa, SUM(SoLuongTon) AS qty FROM lo_hang
                             WHERE HanSuDung >= CURDATE() AND SoLuongTon > 0 GROUP BY MaKho, MaHangHoa') as $row) {
            $lotStocks[$row['MaKho']][$row['MaHangHoa']] = (int)$row['qty'];
        }
        $outstanding = $db->query("
            SELECT p.MaKho, ct.MaHangHoa, SUM(ct.SoLuongYeuCau) AS qty
            FROM yeu_cau_xuat_kho p JOIN chi_tiet_yeu_cau_xuat_kho ct ON ct.MaPhieuYeuCau = p.MaPhieuYeuCau
            WHERE p.TrangThaiYeuCau = 'Đã duyệt' AND p.LoaiYeuCau = 'Xuất kho'
              AND NOT EXISTS (SELECT 1 FROM phieu_xuat_kho x WHERE x.MaPhieuYeuCau = p.MaPhieuYeuCau)
            GROUP BY p.MaKho, ct.MaHangHoa
        ");
    } else {
        $finishedCode = warehouseNumberedCodeSql('YCNTP', 'p.ma_yeu_cau');
        $rawCode = warehouseNumberedCodeSql('YCNNL', 'p.ma_yeu_cau');
        $outstanding = $db->query("
            SELECT MaKho, MaHangHoa, SUM(qty) AS qty FROM (
                SELECT p.ma_kho AS MaKho, l.ma_hang_hoa AS MaHangHoa,
                       GREATEST(0, ct.so_luong - COALESCE((
                           SELECT SUM(d.so_luong_thuc_nhan) FROM phieu_nhap_kho r
                           JOIN chi_tiet_phieu_nhap_kho d ON d.ma_phieu_nhap = r.ma_phieu_nhap
                           WHERE r.ma_phieu_yeu_cau = $finishedCode AND d.so_thu_tu = ct.thu_tu
                       ), 0)) AS qty
                FROM yeu_cau_nhap_thanh_pham p JOIN chi_tiet_yeu_cau_nhap_thanh_pham ct ON ct.ma_yeu_cau = p.ma_yeu_cau
                JOIN lo_thanh_pham_xuong l ON l.ma_lo = ct.ma_lo WHERE p.trang_thai = 'da_dieu_phoi'
                UNION ALL
                SELECT p.ma_kho, p.ma_nguyen_lieu, GREATEST(0, p.so_luong - COALESCE((
                    SELECT SUM(d.so_luong_thuc_nhan) FROM phieu_nhap_kho r
                    JOIN chi_tiet_phieu_nhap_kho d ON d.ma_phieu_nhap = r.ma_phieu_nhap
                    WHERE r.ma_phieu_yeu_cau = $rawCode AND d.so_thu_tu = 1
                ), 0))
                FROM yeu_cau_nhap_nguyen_lieu p WHERE p.trang_thai = 'da_dieu_phoi'
            ) AS r GROUP BY MaKho, MaHangHoa
        ");
    }
    $reservedTotals = [];
    foreach ($outstanding as $row) {
        $reserved[$row['MaKho']][$row['MaHangHoa']] = (float)$row['qty'];
        $reservedTotals[$row['MaKho']] = ($reservedTotals[$row['MaKho']] ?? 0) + (float)$row['qty'];
    }

    $kind = match ($request['type']) {
        'nguyen_lieu' => 'nguyen_lieu',
        'nhap' => 'thanh_pham',
        default => $request['warehouse_kind'] ?? $warehouses[$request['warehouse_id']]['kind'] ?? '',
    };
    foreach ($warehouses as $id => &$warehouse) {
        $warehouse['stock'] = $totals[$id] ?? 0;
        $reason = '';
        if ($warehouse['status'] !== 'Hoạt động' || $warehouse['enabled'] !== 'Hoạt động') {
            $reason = 'Kho ngừng hoạt động';
        } elseif ($warehouse['kind'] !== $kind) {
            $reason = 'Khác loại kho';
        } elseif (!$warehouse['staffed']) {
            $reason = 'Chưa có nhân viên phụ trách';
        } elseif (!$required) {
            $reason = 'Phiếu chưa có hàng hóa';
        } elseif ($expiredLot) {
            $reason = 'Phiếu có lô đã hết hạn';
        } elseif (!$outbound && round($warehouse['stock'] + ($reservedTotals[$id] ?? 0) + array_sum($required), 6) > (int)$warehouse['capacity']) {
            $reason = 'Không đủ sức chứa';
        }
        if ($reason === '') {
            foreach ($required as $code => $quantity) {
                $stock = $stocks[$id][$code] ?? 0;
                $held = $reserved[$id][$code] ?? 0;
                if ($outbound && min($stock, $lotStocks[$id][$code] ?? 0) - $held < $quantity) {
                    $reason = 'Không đủ tồn khả dụng';
                    break;
                }
                $max = $limits[$id][$code] ?? $catalogLimits[$code] ?? null;
                if (!$outbound && $max !== null && round($stock + $held + $quantity, 6) > (float)$max) {
                    $reason = 'Vượt định mức tồn tối đa';
                    break;
                }
            }
        }
        $warehouse['eligible'] = $reason === '';
        $warehouse['reason'] = $reason ?: ($outbound ? 'Cho phép xuất' : 'Cho phép nhập');
    }
    return $warehouses;
}

function decideWarehouseRequest(PDO $db, array $request, string $manager, string $action, string $warehouse, string $reason,
    string $supplier = '', string $expiry = ''): void
{
    $outbound = $request['type'] === 'xuat';
    [$table, $idColumn, $statusColumn, $pending, $approved, $rejected, $warehouseColumn, $reviewer, $reviewedAt, $rejection] = $outbound
        ? ['yeu_cau_xuat_kho', 'MaPhieuYeuCau', 'TrangThaiYeuCau', 'Chờ duyệt', 'Đã duyệt', 'Từ chối',
           'MaKho', 'MaNguoiDuyet', 'ThoiGianDuyet', 'LyDoTuChoi']
        : [$request['type'] === 'nhap' ? 'yeu_cau_nhap_thanh_pham' : 'yeu_cau_nhap_nguyen_lieu',
           'ma_yeu_cau', 'trang_thai', 'cho_duyet', 'da_dieu_phoi', 'tu_choi',
           'ma_kho', 'ma_nguoi_duyet', 'thoi_gian_duyet', 'ly_do_tu_choi'];
    $id = $outbound ? $request['code'] : $request['request_id'];
    $approve = $action === 'dispatch';
    $rawInbound = $approve && $request['type'] === 'nguyen_lieu';
    if ($rawInbound) {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $expiry);
        if ($supplier === '' || mb_strlen($supplier) > 150 || !$day || $day->format('Y-m-d') !== $expiry || $expiry < date('Y-m-d')) {
            throw new DomainException('Vui lòng nhập nhà cung cấp và hạn sử dụng hợp lệ của lô nguyên liệu.');
        }
    }
    if (!$approve && ($action !== 'reject' || $reason === '' || mb_strlen($reason) > 255)) {
        throw new DomainException('Vui lòng nhập lý do từ chối hợp lệ, tối đa 255 ký tự.');
    }

    $db->beginTransaction();
    try {
        $lock = $db->prepare("SELECT $statusColumn FROM $table WHERE $idColumn = ? FOR UPDATE");
        $lock->execute([$id]);
        if ($lock->fetchColumn() !== $pending) {
            throw new DomainException('Phiếu đã được xử lý. Vui lòng quay lại danh sách.');
        }
        if ($approve) {
            // Giữ khóa kho để các lượt điều phối cùng kho kiểm tra phần tồn và phần đã giữ theo thứ tự.
            $lock = $db->prepare('SELECT MaKho FROM kho WHERE MaKho = ? FOR UPDATE');
            $lock->execute([$warehouse]);
            $warehouse = $lock->fetchColumn();
            $latest = readWarehouseRequest($db, null, $request['type'], $request['code']);
            $candidate = $warehouse && $latest ? (dispatchWarehouses($db, $latest)[$warehouse] ?? null) : null;
            if (!$candidate || !$candidate['eligible']) {
                throw new DomainException('Kho đã chọn hiện không đáp ứng yêu cầu điều phối.');
            }
            $stmt = $db->prepare("UPDATE $table SET $statusColumn = ?, $warehouseColumn = ?, $reviewer = ?, $reviewedAt = NOW(), $rejection = NULL WHERE $idColumn = ?");
            $stmt->execute([$approved, $warehouse, $manager, $id]);
            if ($rawInbound) {
                $db->prepare('INSERT INTO nha_cung_cap (ten_nha_cung_cap) VALUES (?)
                    ON DUPLICATE KEY UPDATE ma_nha_cung_cap = ma_nha_cung_cap')->execute([$supplier]);
                $db->prepare('UPDATE yeu_cau_nhap_nguyen_lieu SET nha_cung_cap = ?, han_su_dung_nhap = ? WHERE ma_yeu_cau = ?')
                    ->execute([$supplier, $expiry, $id]);
            }
            $staff = $db->prepare("SELECT ma_tai_khoan FROM tai_khoan WHERE ma_kho = ? AND vai_tro = 'staff' AND dang_hoat_dong = 1");
            $staff->execute([$warehouse]);
            foreach ($staff->fetchAll(PDO::FETCH_COLUMN) as $recipient) {
                if (!addNotification('staff', $recipient, null, 'Yêu cầu kho ' . $request['code'],
                    "Quản lý kho đã điều phối phiếu {$request['code']} về kho {$candidate['name']}.", $db)) {
                    throw new RuntimeException('Không thể lưu thông báo điều phối.');
                }
            }
            $message = "Phiếu {$request['code']} đã được điều phối về kho {$candidate['name']}.";
        } else {
            $stmt = $db->prepare("UPDATE $table SET $statusColumn = ?, $reviewer = ?, $reviewedAt = NOW(), $rejection = ? WHERE $idColumn = ?");
            $stmt->execute([$rejected, $manager, $reason, $id]);
            $message = "Phiếu {$request['code']} bị từ chối. Lý do: $reason";
        }

        $senderRole = $request['type'] === 'nguyen_lieu' ? 'planner' : 'production';
        if ((!$outbound || $request['sender'] === 'Xưởng sản xuất')
            && !addNotification($senderRole, $request['sender_id'], null, 'Kết quả yêu cầu kho ' . $request['code'], $message, $db)) {
            throw new RuntimeException('Không thể lưu thông báo kết quả yêu cầu.');
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}
