<?php

const WAREHOUSE_VOUCHER_TYPES = ['in' => 'Nhập kho', 'out' => 'Xuất kho'];

function warehouseVoucherDate(string $value): ?string
{
    if ($value === '') return '';
    if (!preg_match('/\A(?:[0-9]{4}-[0-9]{2}-[0-9]{2}|[0-9]{2}\/[0-9]{2}\/[0-9]{4})\z/', $value)) return null;
    $format = str_contains($value, '/') ? 'd/m/Y' : 'Y-m-d';
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    return $date && (int)$date->format('Y') >= 1000 && $date->format($format) === $value
        ? $date->format('Y-m-d') : null;
}

function warehouseVoucherSource(string $type, array $filters): array
{
    $incoming = $type === 'in';
    $code = $incoming ? 'p.ma_phieu_nhap' : 'p.MaPhieu';
    $created = $incoming ? 'p.ngay_lap' : 'p.NgayLap';
    $select = $incoming ? "
        SELECT 'in' AS direction, p.ma_phieu_nhap AS code, p.ngay_lap AS created_on,
               p.trang_thai AS status, p.ten_nguoi_lap AS created_by,
               (SELECT GROUP_CONCAT(DISTINCT l.ma_kho ORDER BY l.ma_kho SEPARATOR ', ')
                FROM chi_tiet_phieu_nhap_kho l WHERE l.ma_phieu_nhap = p.ma_phieu_nhap) AS warehouse_code,
               (SELECT GROUP_CONCAT(DISTINCT COALESCE(w.ten_kho, l.ten_kho) ORDER BY l.ma_kho SEPARATOR ', ')
                FROM chi_tiet_phieu_nhap_kho l LEFT JOIN danh_muc_kho w ON w.ma_kho = l.ma_kho
                WHERE l.ma_phieu_nhap = p.ma_phieu_nhap) AS warehouse_name
        FROM phieu_nhap_kho p
    " : "
        SELECT 'out' AS direction, p.MaPhieu AS code, p.NgayLap AS created_on, p.TrangThaiPhieu AS status,
               p.NguoiLap AS created_by, p.MaKho AS warehouse_code, w.ten_kho AS warehouse_name
        FROM phieu_xuat_kho p JOIN danh_muc_kho w ON w.ma_kho = p.MaKho
    ";
    $where = $params = [];
    if (isset($filters['code'])) {
        return [$select . " WHERE $code = ?", [$filters['code']]];
    }
    if ($filters['q'] !== '') {
        $where[] = "LOCATE(?, $code) > 0";
        $params[] = $filters['q'];
    }
    if ($filters['from'] !== '') {
        $where[] = "$created >= ?";
        $params[] = $filters['from'];
    }
    if ($filters['to'] !== '' && $filters['to'] !== '9999-12-31') {
        $where[] = "$created < DATE_ADD(?, INTERVAL 1 DAY)";
        $params[] = $filters['to'];
    }
    $warehouse = $filters['warehouse'];
    $goods = $filters['goods'];
    if ($incoming && ($warehouse !== '' || $goods !== '')) {
        $lines = ['l.ma_phieu_nhap = p.ma_phieu_nhap'];
        if ($warehouse !== '') {
            $lines[] = 'l.ma_kho = ?';
            $params[] = $warehouse;
        }
        if ($goods !== '') {
            $lines[] = 'l.ma_hang_hoa = ?';
            $params[] = $goods;
        }
        $where[] = 'EXISTS (SELECT 1 FROM chi_tiet_phieu_nhap_kho l WHERE ' . implode(' AND ', $lines) . ')';
    } elseif (!$incoming) {
        if ($warehouse !== '') {
            $where[] = 'p.MaKho = ?';
            $params[] = $warehouse;
        }
        if ($goods !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM chi_tiet_phieu_xuat_kho l WHERE l.MaPhieu = p.MaPhieu AND l.MaHangHoa = ?)';
            $params[] = $goods;
        }
    }
    return [$select . ($where ? ' WHERE ' . implode(' AND ', $where) : ''), $params];
}

function warehouseVoucherList(PDO $db, array $filters, int $page): array
{
    $types = $filters['type'] === '' ? array_keys(WAREHOUSE_VOUCHER_TYPES) : [$filters['type']];
    $sources = $params = [];
    foreach ($types as $type) {
        [$source, $bindings] = warehouseVoucherSource($type, $filters);
        $sources[] = $source;
        $params = array_merge($params, $bindings);
    }
    $table = '(' . implode(' UNION ALL ', $sources) . ') vouchers';
    $count = $db->prepare("SELECT COUNT(*) FROM $table");
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $last = max(1, (int)ceil($total / 10));
    $page = min($page, $last);
    $offset = ($page - 1) * 10;
    $list = $db->prepare("SELECT * FROM $table ORDER BY created_on DESC, code DESC, direction LIMIT 10 OFFSET $offset");
    $list->execute($params);
    return ['rows' => $list->fetchAll(), 'total' => $total, 'last' => $last, 'page' => $page, 'offset' => $offset];
}

function warehouseVoucherDetail(PDO $db, string $type, string $code): ?array
{
    [$source, $params] = warehouseVoucherSource($type, ['code' => $code]);
    $stmt = $db->prepare($source);
    $stmt->execute($params);
    $voucher = $stmt->fetch();
    if (!$voucher) return null;
    $lines = $db->prepare($type === 'in' ? "
        SELECT ma_hang_hoa AS item_code, ten_hang_hoa AS item_name, ma_lo AS lot_code,
               so_luong_thuc_nhan AS quantity, don_vi_tinh AS unit
        FROM chi_tiet_phieu_nhap_kho WHERE ma_phieu_nhap = ? ORDER BY so_thu_tu
    " : "
        SELECT d.MaHangHoa AS item_code, h.TenHangHoa AS item_name, d.MaLo AS lot_code,
               d.SoLuongXuat AS quantity, h.DonViTinh AS unit
        FROM chi_tiet_phieu_xuat_kho d JOIN hang_hoa h ON h.MaHangHoa = d.MaHangHoa
        WHERE d.MaPhieu = ? ORDER BY d.MaHangHoa, d.MaLo
    ");
    $lines->execute([$voucher['code']]);
    $voucher['lines'] = $lines->fetchAll();
    return $voucher;
}
