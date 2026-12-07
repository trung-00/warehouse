<?php
require_once __DIR__ . '/warehouse_codes.php';

const FINISHED_INBOUND_STATUSES = [
    'cho_duyet' => 'Chờ duyệt',
    'da_dieu_phoi' => 'Đã điều phối',
    'tu_choi' => 'Từ chối',
];
const FINISHED_INBOUND_LIMIT = 100;
const FINISHED_INBOUND_MAX_QUANTITY = 2147483647;

function finishedInboundCode(int $id): string
{
    return warehouseNumberedCode('YCNTP', $id);
}

function finishedInboundLotCode(int $id): string
{
    return warehouseNumberedCode('LXS', $id);
}

function finishedInboundDate(string $value): bool
{
    return preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
        && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
}

function finishedInboundWarehouses(PDO $db): array
{
    return $db->query("
        SELECT w.ma_kho AS id, w.ten_kho AS name,
               k.TrangThaiKho = 'Hoạt động' AND k.TrangThai = 'Hoạt động' AS active
        FROM danh_muc_kho w JOIN kho k ON k.MaKho = w.ma_kho
        WHERE w.loai_kho = 'thanh_pham' ORDER BY w.ten_kho, w.ma_kho
    ")->fetchAll();
}

function finishedInboundProducts(PDO $db): array
{
    return $db->query("
        SELECT MaHangHoa AS id, TenHangHoa AS name, DonViTinh AS unit
        FROM hang_hoa WHERE LoaiHang = 'Thành phẩm' AND DangKinhDoanh = 1
        ORDER BY MaHangHoa
    ")->fetchAll();
}

function finishedInboundLots(PDO $db, string $today): array
{
    $stmt = $db->prepare("
        SELECT l.ma_lo AS id, l.ma_hang_hoa AS product, l.ngay_san_xuat AS manufactured, l.han_su_dung AS expiry,
               l.san_luong - COALESCE(SUM(CASE WHEN y.trang_thai <> 'tu_choi' THEN ct.so_luong ELSE 0 END), 0) AS available
        FROM lo_thanh_pham_xuong l
        JOIN hang_hoa h ON h.MaHangHoa = l.ma_hang_hoa AND h.LoaiHang = 'Thành phẩm' AND h.DangKinhDoanh = 1
        LEFT JOIN chi_tiet_yeu_cau_nhap_thanh_pham ct ON ct.ma_lo = l.ma_lo
        LEFT JOIN yeu_cau_nhap_thanh_pham y ON y.ma_yeu_cau = ct.ma_yeu_cau
        WHERE l.ngay_san_xuat <= ? AND l.han_su_dung >= ?
        GROUP BY l.ma_lo, l.ma_hang_hoa, l.ngay_san_xuat, l.han_su_dung, l.san_luong
        HAVING available > 0 ORDER BY l.han_su_dung, l.ma_lo
    ");
    $stmt->execute([$today, $today]);
    $lots = $stmt->fetchAll();
    foreach ($lots as &$lot) {
        $lot['code'] = finishedInboundLotCode((int)$lot['id']);
    }
    return $lots;
}

function finishedInboundList(PDO $db, array $filters): array
{
    $conditions = [];
    $params = [];
    if ($filters['q'] !== '') {
        $requestCode = warehouseNumberedCodeSql('YCNTP', 'y.ma_yeu_cau');
        $conditions[] = "LOCATE(?, CONCAT_WS(' ', {$requestCode}, 'Xưởng sản xuất', w.ma_kho, w.ten_kho)) > 0";
        $params[] = normalizeWarehouseReference($filters['q']);
    }
    foreach (['warehouse' => 'y.ma_kho = ?', 'status' => 'y.trang_thai = ?', 'from' => 'y.ngay_yeu_cau >= ?', 'to' => 'y.ngay_yeu_cau <= ?'] as $key => $condition) {
        if ($filters[$key] !== '') {
            $conditions[] = $condition;
            $params[] = $filters[$key];
        }
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $stmt = $db->prepare("
        SELECT y.ma_yeu_cau AS id, y.ngay_yeu_cau AS date, y.trang_thai AS status, w.ten_kho AS warehouse,
               (SELECT COUNT(*) FROM chi_tiet_yeu_cau_nhap_thanh_pham ct WHERE ct.ma_yeu_cau = y.ma_yeu_cau) AS line_count
        FROM yeu_cau_nhap_thanh_pham y JOIN danh_muc_kho w ON w.ma_kho = y.ma_kho
        $where ORDER BY y.ngay_yeu_cau DESC, y.ma_yeu_cau DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function finishedInboundDetail(PDO $db, int $id): ?array
{
    $header = $db->prepare('
        SELECT y.ma_yeu_cau AS id, y.ngay_yeu_cau AS date, y.trang_thai AS status, w.ten_kho AS warehouse
        FROM yeu_cau_nhap_thanh_pham y JOIN danh_muc_kho w ON w.ma_kho = y.ma_kho WHERE y.ma_yeu_cau = ?
    ');
    $header->execute([$id]);
    $receipt = $header->fetch();
    if (!$receipt) {
        return null;
    }
    $lines = $db->prepare('
        SELECT l.ma_lo AS lot, l.ma_hang_hoa AS product, h.TenHangHoa AS name, h.DonViTinh AS unit,
               l.ngay_san_xuat AS manufactured, l.han_su_dung AS expiry, ct.so_luong AS quantity
        FROM chi_tiet_yeu_cau_nhap_thanh_pham ct
        JOIN lo_thanh_pham_xuong l ON l.ma_lo = ct.ma_lo
        JOIN hang_hoa h ON h.MaHangHoa = l.ma_hang_hoa
        WHERE ct.ma_yeu_cau = ? ORDER BY ct.thu_tu
    ');
    $lines->execute([$id]);
    $receipt['lines'] = $lines->fetchAll();
    return $receipt;
}

function saveFinishedInbound(PDO $db, string $actor, string $warehouse, string $key, array $rows, string $today): int
{
    if (!$rows || !array_is_list($rows) || count($rows) > FINISHED_INBOUND_LIMIT || !preg_match('/\A[a-f0-9]{32}\z/', $key)) {
        throw new DomainException('Yêu cầu phải có từ 1 đến 100 dòng thành phẩm hợp lệ.');
    }
    $lines = $existingIds = $products = [];
    foreach ($rows as $row) {
        $product = $row['product'] ?? null;
        $quantity = $row['quantity'] ?? null;
        if (!is_string($product) || $product === '' || strlen($product) > 20
            || !is_int($quantity) || $quantity < 1 || $quantity > FINISHED_INBOUND_MAX_QUANTITY) {
            throw new DomainException('Vui lòng chọn thành phẩm và nhập số lượng nguyên dương cho từng dòng.');
        }
        $lot = $row['lot'] ?? null;
        $manufactured = $row['manufactured'] ?? '';
        $expiry = $row['expiry'] ?? '';
        if ($lot !== null) {
            if (!is_int($lot) || $lot < 1 || isset($existingIds[$lot])) {
                throw new DomainException('Mỗi lô hàng chỉ được thêm một lần trong phiếu.');
            }
            $existingIds[$lot] = $lot;
        } elseif (!is_string($manufactured) || !is_string($expiry) || !finishedInboundDate($manufactured)
            || !finishedInboundDate($expiry) || $manufactured > $today || $expiry < $today || $expiry <= $manufactured) {
            throw new DomainException('Ngày sản xuất không được lớn hơn hôm nay. Hạn sử dụng phải sau ngày sản xuất và lô phải còn hạn.');
        }
        $products[$product] = $product;
        $lines[] = compact('product', 'quantity', 'lot', 'manufactured', 'expiry');
    }

    $db->beginTransaction();
    try {
        $target = $db->prepare("
            SELECT w.ma_kho FROM danh_muc_kho w JOIN kho k ON k.MaKho = w.ma_kho
            WHERE w.ma_kho = ? AND w.loai_kho = 'thanh_pham' AND k.TrangThaiKho = 'Hoạt động' AND k.TrangThai = 'Hoạt động'
            FOR UPDATE
        ");
        $target->execute([$warehouse]);
        $warehouse = $target->fetchColumn();
        if (!$warehouse) {
            throw new DomainException('Vui lòng chọn kho thành phẩm đang hoạt động.');
        }
        $header = $db->prepare('
            INSERT INTO yeu_cau_nhap_thanh_pham (ma_nguoi_lap, ma_kho, ngay_yeu_cau, gio_yeu_cau, khoa_gui)
            VALUES (?, ?, ?, CURRENT_TIME(), ?)
            ON DUPLICATE KEY UPDATE ma_yeu_cau = LAST_INSERT_ID(ma_yeu_cau)
        ');
        $header->execute([$actor, $warehouse, $today, $key]);
        $id = (int)$db->lastInsertId();
        if ($header->rowCount() === 0) {
            $db->commit();
            return $id;
        }

        $slots = implode(', ', array_fill(0, count($products), '?'));
        $catalog = $db->prepare("SELECT MaHangHoa FROM hang_hoa WHERE MaHangHoa IN ($slots)
            AND LoaiHang = 'Thành phẩm' AND DangKinhDoanh = 1 ORDER BY MaHangHoa FOR UPDATE");
        $catalog->execute(array_values($products));
        if (array_diff($products, $catalog->fetchAll(PDO::FETCH_COLUMN))) {
            throw new DomainException('Phiếu có mặt hàng không còn trong danh mục thành phẩm đang kinh doanh.');
        }
        $lots = [];
        if ($existingIds) {
            $slots = implode(', ', array_fill(0, count($existingIds), '?'));
            $lock = $db->prepare("SELECT * FROM lo_thanh_pham_xuong WHERE ma_lo IN ($slots) ORDER BY ma_lo FOR UPDATE");
            $lock->execute(array_values($existingIds));
            $lots = array_column($lock->fetchAll(), null, 'ma_lo');
        }

        $occupied = $db->prepare("
            SELECT ct.so_luong FROM chi_tiet_yeu_cau_nhap_thanh_pham ct
            JOIN yeu_cau_nhap_thanh_pham y ON y.ma_yeu_cau = ct.ma_yeu_cau
            WHERE ct.ma_lo = ? AND y.trang_thai <> 'tu_choi' FOR UPDATE
        ");
        $newLot = $db->prepare('INSERT INTO lo_thanh_pham_xuong (ma_hang_hoa, ngay_san_xuat, han_su_dung, san_luong) VALUES (?, ?, ?, ?)');
        $insert = $db->prepare('INSERT INTO chi_tiet_yeu_cau_nhap_thanh_pham (ma_yeu_cau, ma_lo, thu_tu, so_luong) VALUES (?, ?, ?, ?)');
        foreach ($lines as $index => $line) {
            $lotId = $line['lot'];
            if ($lotId !== null) {
                $lot = $lots[$lotId] ?? null;
                if (!$lot || $lot['ma_hang_hoa'] !== $line['product'] || $lot['ngay_san_xuat'] > $today || $lot['han_su_dung'] < $today) {
                    throw new DomainException('Có lô hàng không phù hợp hoặc đã hết hạn.');
                }
                $occupied->execute([$lotId]);
                if ($line['quantity'] > (int)$lot['san_luong'] - array_sum($occupied->fetchAll(PDO::FETCH_COLUMN))) {
                    throw new DomainException('Số lượng yêu cầu vượt số lượng còn lại của lô ' . finishedInboundLotCode($lotId) . '.');
                }
            } else {
                $newLot->execute([$line['product'], $line['manufactured'], $line['expiry'], $line['quantity']]);
                $lotId = (int)$db->lastInsertId();
            }
            $insert->execute([$id, $lotId, $index + 1, $line['quantity']]);
        }
        $code = finishedInboundCode($id);
        if (!addNotification('manager', null, null, 'Yêu cầu nhập kho thành phẩm ' . $code,
            "Xưởng sản xuất đã gửi yêu cầu $code cho kho $warehouse. Xem trong mục Yêu cầu nhập kho thành phẩm.", $db)) {
            throw new RuntimeException('Không thể lưu thông báo yêu cầu nhập kho thành phẩm.');
        }
        $db->commit();
        return $id;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}
