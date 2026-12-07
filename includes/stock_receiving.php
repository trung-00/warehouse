<?php
require_once __DIR__ . '/warehouse_codes.php';

function receivingStatement(PDO $db, string $sql, array $args): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($args);
    return $statement;
}

function receivingRequests(PDO $db, string $warehouse, string $code = ''): array
{
    $finished = warehouseNumberedCodeSql('YCNTP', 'p.ma_yeu_cau');
    $raw = warehouseNumberedCodeSql('YCNNL', 'p.ma_yeu_cau');
    $rows = receivingStatement($db, "
        SELECT r.*, w.ten_kho AS warehouse_name, h.TenHangHoa AS name, h.DonViTinh AS unit,
               COALESCE(received.qty, 0) AS received
        FROM (
            SELECT $finished AS code, 'thanh_pham' AS kind, p.ma_kho AS warehouse,
                   p.ngay_yeu_cau AS requested_on, 'Xưởng sản xuất' AS source, 'Xưởng sản xuất' AS sender,
                   d.thu_tu AS line, l.ma_hang_hoa AS item, d.so_luong AS quantity,
                   l.ngay_san_xuat AS made, l.han_su_dung AS expiry
            FROM yeu_cau_nhap_thanh_pham p JOIN chi_tiet_yeu_cau_nhap_thanh_pham d USING (ma_yeu_cau)
            JOIN lo_thanh_pham_xuong l ON l.ma_lo = d.ma_lo
            WHERE p.ma_kho = ? AND p.trang_thai = 'da_dieu_phoi'
            UNION ALL
            SELECT $raw, 'nguyen_lieu', p.ma_kho, DATE(p.ngay_tao), 'Nhà cung cấp',
                   COALESCE(p.nha_cung_cap, 'Nhà cung cấp'), 1, p.ma_nguyen_lieu, p.so_luong, NULL, p.han_su_dung_nhap
            FROM yeu_cau_nhap_nguyen_lieu p WHERE p.ma_kho = ? AND p.trang_thai = 'da_dieu_phoi'
        ) r JOIN danh_muc_kho w ON w.ma_kho = r.warehouse
        JOIN hang_hoa h ON h.MaHangHoa = r.item
        LEFT JOIN (
            SELECT p.ma_phieu_yeu_cau, d.so_thu_tu, SUM(d.so_luong_thuc_nhan) AS qty
            FROM phieu_nhap_kho p JOIN chi_tiet_phieu_nhap_kho d USING (ma_phieu_nhap)
            WHERE d.ma_kho = ?
            GROUP BY p.ma_phieu_yeu_cau, d.so_thu_tu
        ) received ON received.ma_phieu_yeu_cau = r.code AND received.so_thu_tu = r.line
        " . ($code === '' ? '' : ' WHERE r.code = ?') . '
        ORDER BY r.requested_on DESC, r.code DESC, r.line',
        $code === '' ? [$warehouse, $warehouse, $warehouse] : [$warehouse, $warehouse, $warehouse, $code]
    );
    $requests = [];
    foreach ($rows as $row) {
        $key = $row['code'];
        $requests[$key] ??= array_intersect_key($row, array_flip(['code', 'kind', 'warehouse', 'warehouse_name', 'requested_on', 'source', 'sender']))
            + ['status' => 'Chờ nhập kho', 'lines' => []];
        $remaining = round((float)$row['quantity'] - (float)$row['received'], 6);
        if ($row['received'] > 0) $requests[$key]['status'] = 'Nhập kho một phần';
        if ($remaining > 0) {
            $requests[$key]['lines'][$row['line']] = $row + ['remaining' => $remaining];
        }
    }
    return array_filter($requests, static fn ($request) => $request['lines'] !== []);
}

function receivingCapacity(PDO $db, string $warehouse, bool $lock = false): ?array
{
    $suffix = $lock ? ' FOR UPDATE' : '';
    $location = receivingStatement($db, "
        SELECT k.MaKho AS id, w.ten_kho AS name, w.loai_kho AS kind, k.SucChua AS capacity
        FROM kho k JOIN danh_muc_kho w ON w.ma_kho = k.MaKho
        WHERE k.MaKho = ? AND k.TrangThaiKho = 'Hoạt động' AND k.TrangThai = 'Hoạt động'
        " . $suffix, [$warehouse])->fetch();
    if (!$location) return null;

    $shelves = receivingStatement($db, "
        SELECT k.maKe AS id, k.tenKe AS name, k.sucChuaToiDa AS capacity
        FROM ke_luu_tru k JOIN danh_muc_ke_luu_tru s ON s.MaKe = k.maKe AND s.MaKho = k.maKho
        WHERE k.maKho = ? AND k.trangThai = 'Hoạt động' ORDER BY k.maKe
        " . $suffix, [$warehouse])->fetchAll();
    $stockByShelf = receivingStatement($db, '
        SELECT MaKe, SUM(GREATEST(SoLuongTon, 0)) FROM lo_hang WHERE MaKho = ? GROUP BY MaKe',
        [$warehouse])->fetchAll(PDO::FETCH_KEY_PAIR);
    $location['occupied'] = array_sum($stockByShelf);
    $location['free'] = max(0, (int)$location['capacity'] - $location['occupied']);
    $location['shelves'] = [];
    foreach ($shelves as $row) {
        $row['occupied'] = (int)($stockByShelf[$row['id']] ?? 0);
        $row['free'] = max(0, (float)$row['capacity'] - $row['occupied']);
        $location['shelves'][$row['id']] = $row;
    }
    return $location;
}

function receivingHistory(PDO $db, string $warehouse, string $code = ''): array
{
    $rows = receivingStatement($db, "
        SELECT p.ma_phieu_nhap AS code, p.ma_phieu_yeu_cau AS request, p.ngay_lap AS created,
               p.trang_thai AS status, d.ten_hang_hoa AS name, d.don_vi_tinh AS unit, d.ten_kho AS warehouse,
               d.ma_ke AS shelf, d.so_luong_yeu_cau AS requested, d.so_luong_thuc_nhan AS quantity,
               COALESCE(d.ly_do_nhap_thieu, IF(d.so_luong_yeu_cau > d.so_luong_thuc_nhan, p.ly_do_nhap_thieu, NULL)) AS reason
        FROM phieu_nhap_kho p JOIN chi_tiet_phieu_nhap_kho d USING (ma_phieu_nhap)
        WHERE d.ma_kho = ?" . ($code === '' ? '' : ' AND p.ma_phieu_nhap = ?') . "
        ORDER BY p.ngay_lap DESC, CAST(SUBSTRING(p.ma_phieu_nhap, 4) AS UNSIGNED) DESC, d.so_thu_tu",
        $code === '' ? [$warehouse] : [$warehouse, $code]);
    $history = [];
    foreach ($rows as $row) {
        $key = $row['code'];
        $history[$key] ??= array_intersect_key($row, array_flip(['code', 'request', 'created', 'status'])) + ['lines' => [], 'totals' => []];
        $history[$key]['lines'][] = $row;
        $history[$key]['totals'][$row['unit']] = ($history[$key]['totals'][$row['unit']] ?? 0) + $row['quantity'];
    }
    return $history;
}

function receivingShelfStock(PDO $db, string $warehouse): array
{
    return receivingStatement($db, '
        SELECT w.ten_kho AS warehouse, l.MaKe AS shelf, h.TenHangHoa AS name, h.DonViTinh AS unit, SUM(l.SoLuongTon) AS quantity
        FROM lo_hang l JOIN danh_muc_kho w ON w.ma_kho = l.MaKho JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa
        WHERE l.MaKho = ? AND l.SoLuongTon > 0
        GROUP BY w.ten_kho, l.MaKe, h.MaHangHoa, h.TenHangHoa, h.DonViTinh ORDER BY l.MaKe, h.TenHangHoa',
        [$warehouse])->fetchAll();
}

function saveStockReceipt(PDO $db, array $employee, string $code, array $draft): string
{
    $warehouse = $employee['warehouse_id'];
    if (!preg_match('/\A(YCNTP|YCNNL)([0-9]{1,15})\z/', $code, $match)) {
        throw new DomainException('Mã phiếu yêu cầu không hợp lệ.');
    }
    $table = $match[1] === 'YCNTP' ? 'yeu_cau_nhap_thanh_pham' : 'production_stock_requests';

    $db->beginTransaction();
    try {
        $assigned = receivingStatement($db, "SELECT ma_kho FROM tai_khoan WHERE ma_tai_khoan = ?
            AND vai_tro = 'staff' AND dang_hoat_dong = 1 FOR UPDATE", [$employee['id']])->fetchColumn();
        $requestLock = receivingStatement($db, "SELECT ma_yeu_cau FROM $table
            WHERE ma_yeu_cau = ? AND ma_kho = ? AND trang_thai = 'da_dieu_phoi' FOR UPDATE", [$match[2], $warehouse])->fetchColumn();
        if (!$requestLock || $assigned !== $warehouse) {
            throw new DomainException('Yêu cầu không thuộc kho được phân công hoặc chưa được điều phối.');
        }
        $location = receivingCapacity($db, $warehouse, true);
        $request = receivingRequests($db, $warehouse, $code)[$code] ?? null;
        if (!$request || !$location || $location['kind'] !== $request['kind'] || count($request['lines']) !== count($draft)) {
            throw new DomainException('Yêu cầu hoặc kho đã thay đổi. Vui lòng tải lại để kiểm tra số lượng còn lại.');
        }

        $total = 0;
        $shelfTotals = $prepared = $shortageNotes = [];
        $partial = false;
        foreach ($request['lines'] as $number => $line) {
            $entry = $draft[$number] ?? null;
            $remaining = $line['remaining'];
            $quantity = is_array($entry) ? ($entry['quantity'] ?? null) : null;
            if (!is_int($quantity) || $quantity < 0 || $quantity > min(2147483647, $remaining)
                || ($entry['remaining'] ?? null) !== (int)$remaining || floor($remaining) !== $remaining) {
                throw new DomainException('Số lượng không hợp lệ hoặc đã thay đổi ở dòng ' . $number . '. Vui lòng tải lại phiếu.');
            }
            $shelf = $quantity > 0 && is_string($entry['shelf'] ?? null) ? $entry['shelf'] : null;
            $reason = $quantity < $remaining && is_string($entry['reason'] ?? null) ? trim($entry['reason']) : null;
            if ($quantity < $remaining && ($reason === null || $reason === '' || mb_strlen($reason) > 1000)) {
                throw new DomainException('Vui lòng nhập lý do nhập thiếu, tối đa 1.000 ký tự, cho dòng ' . $number . '.');
            }
            if ($reason !== null) $shortageNotes[] = $line['item'] . ' — ' . $reason;
            if ($quantity > 0) {
                if (($entry['warehouse'] ?? null) !== $warehouse || !isset($location['shelves'][$shelf])) {
                    throw new DomainException('Kho hoặc kệ lưu trữ ở dòng ' . $number . ' không hợp lệ.');
                }
                if (!$line['expiry'] || $line['expiry'] < date('Y-m-d')) {
                    throw new DomainException('Hàng ở dòng ' . $number . ' đã hết hạn hoặc yêu cầu chưa có hạn sử dụng.');
                }
                $shelfTotals[$shelf] = ($shelfTotals[$shelf] ?? 0) + $quantity;
            }
            $partial = $partial || $quantity < $remaining;
            $total += $quantity;
            $prepared[$number] = $line + ['quantity_received' => $quantity, 'shelf' => $shelf, 'reason' => $reason];
        }
        if ($total < 1 || $total > $location['free']) {
            throw new DomainException($total < 1 ? 'Phải thực nhận ít nhất một mặt hàng.' : 'Kho không đủ sức chứa cho tổng số lượng thực nhận.');
        }
        foreach ($shelfTotals as $shelf => $quantity) {
            if ($quantity > $location['shelves'][$shelf]['free']) {
                throw new DomainException('Kệ ' . $shelf . ' không đủ sức chứa cho tổng số lượng đã chọn.');
            }
        }

        // Giữ một bộ đếm chung để nhiều kho lập phiếu đồng thời vẫn nhận mã riêng.
        $next = receivingStatement($db, 'SELECT so_tiep_theo FROM bo_dem_ma_phieu_nhap_kho WHERE khoa = 1 FOR UPDATE', [])->fetchColumn();
        if ($next === false) throw new RuntimeException('Thiếu bộ đếm mã phiếu nhập.');
        $voucher = warehouseNumberedCode('PNK', $next);
        $db->exec('UPDATE bo_dem_ma_phieu_nhap_kho SET so_tiep_theo = so_tiep_theo + 1 WHERE khoa = 1');
        receivingStatement($db, 'INSERT INTO phieu_nhap_kho
            (ma_phieu_nhap, ma_phieu_yeu_cau, ngay_lap, ngay_nhap, ten_nguoi_lap, bo_phan_gui, nguon_nhap, trang_thai, ly_do_nhap_thieu)
            VALUES (?, ?, CURDATE(), CURDATE(), ?, ?, ?, ?, ?)',
            [$voucher, $code, $employee['name'], $request['source'], $request['sender'], $partial ? 'partial' : 'completed',
                $partial ? mb_strimwidth(implode(' · ', $shortageNotes), 0, 250, '…', 'UTF-8') : null]);

        $lot = $db->prepare('INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, MaKe)
            VALUES (?, ?, NOW(), ?, ?, ?, ?, ?)');
        $stock = $db->prepare('INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon)
            VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE SoLuongTon = SoLuongTon + VALUES(SoLuongTon)');
        $detail = $db->prepare('INSERT INTO chi_tiet_phieu_nhap_kho
            (ma_phieu_nhap, so_thu_tu, ma_kho, ten_kho, ma_hang_hoa, ten_hang_hoa, don_vi_tinh, ma_lo,
             so_luong_yeu_cau, so_luong_thuc_nhan, ma_ke, ly_do_nhap_thieu)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($prepared as $number => $line) {
            $quantity = $line['quantity_received'];
            $lotCode = null;
            if ($quantity > 0) {
                $lotCode = 'LPN' . substr($voucher, 3) . '-' . str_pad((string)$number, 2, '0', STR_PAD_LEFT);
                $lot->execute([$lotCode, $line['item'], $line['made'], $line['expiry'], $quantity, $warehouse, $line['shelf']]);
                $stock->execute([$warehouse, $line['item'], $quantity]);
            }
            $detail->execute([$voucher, $number, $warehouse, $location['name'], $line['item'], $line['name'], $line['unit'], $lotCode,
                $line['remaining'], $quantity, $line['shelf'], $line['reason']]);
        }
        foreach ($shelfTotals as $shelf => $quantity) {
            receivingStatement($db, 'UPDATE ke_luu_tru SET sucChuaHienTai = ? WHERE maKe = ?', [$location['shelves'][$shelf]['occupied'] + $quantity, $shelf]);
        }
        receivingStatement($db, 'UPDATE kho SET SoLuongKho = ? WHERE MaKho = ?', [$location['occupied'] + $total, $warehouse]);
        $db->commit();
        return $voucher;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }
}
