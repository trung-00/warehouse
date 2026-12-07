<?php
require_once __DIR__ . '/warehouse_codes.php';

function warehouseRequestSource(string $type, bool $scopeWarehouse): string
{
    if ($type === 'nguyen_lieu') {
        $code = warehouseNumberedCodeSql('YCNNL', 'y.ma_yeu_cau');
        return "
            SELECT 'nguyen_lieu' AS type, {$code} AS code,
                   y.ma_yeu_cau AS request_id, DATE(y.ngay_tao) AS requested_on, TIME(y.ngay_tao) AS requested_at,
                   'Bộ phận lập kế hoạch' AS sender, w.ten_kho AS warehouse,
                   CASE y.trang_thai WHEN 'da_dieu_phoi' THEN 'Đã điều phối' WHEN 'tu_choi' THEN 'Từ chối' ELSE 'Chờ duyệt' END AS status,
                   u.ten_nhan_vien AS reviewer, y.thoi_gian_duyet AS reviewed_at, y.ly_do_tu_choi AS rejection, y.ghi_chu AS note,
                   y.ma_kho AS warehouse_id, p.ma_nguoi_lap AS sender_id,
                   'nguyen_lieu' AS warehouse_kind, y.ma_ke_hoach AS plan_id
            FROM yeu_cau_nhap_nguyen_lieu y
            JOIN ke_hoach_san_xuat p ON p.ma_ke_hoach = y.ma_ke_hoach
            LEFT JOIN danh_muc_kho w ON w.ma_kho = y.ma_kho
            LEFT JOIN tai_khoan u ON u.ma_tai_khoan = y.ma_nguoi_duyet
        " . ($scopeWarehouse ? ' WHERE y.ma_kho = ?' : '');
    }
    if ($type === 'nhap') {
        $code = warehouseNumberedCodeSql('YCNTP', 'y.ma_yeu_cau');
        return "
            SELECT 'nhap' AS type, {$code} AS code,
                   y.ma_yeu_cau AS request_id, y.ngay_yeu_cau AS requested_on, y.gio_yeu_cau AS requested_at,
                   'Xưởng sản xuất' AS sender, w.ten_kho AS warehouse,
                   CASE y.trang_thai WHEN 'da_dieu_phoi' THEN 'Đã điều phối' WHEN 'tu_choi' THEN 'Từ chối'
                       ELSE 'Chờ duyệt' END AS status,
                   u.ten_nhan_vien AS reviewer, y.thoi_gian_duyet AS reviewed_at,
                   y.ly_do_tu_choi AS rejection, y.ghi_chu AS note,
                   y.ma_kho AS warehouse_id, y.ma_nguoi_lap AS sender_id,
                   'thanh_pham' AS warehouse_kind, NULL AS plan_id
            FROM yeu_cau_nhap_thanh_pham y
            JOIN danh_muc_kho w ON w.ma_kho = y.ma_kho
            LEFT JOIN tai_khoan u ON u.ma_tai_khoan = y.ma_nguoi_duyet
        " . ($scopeWarehouse ? ' WHERE y.ma_kho = ?' : '');
    }

    return "
        SELECT 'xuat' AS type, y.MaPhieuYeuCau AS code, NULL AS request_id,
               DATE(y.NgayYeuCau) AS requested_on, TIME(y.NgayYeuCau) AS requested_at,
               CASE WHEN TRIM(y.BoPhanGui) = 'Bộ phận sản xuất' OR TRIM(y.BoPhanGui) LIKE 'Xưởng sản xuất %' THEN 'Xưởng sản xuất'
                   ELSE COALESCE(NULLIF(TRIM(y.BoPhanGui), ''), 'Xưởng sản xuất') END AS sender,
               w.ten_kho AS warehouse, y.TrangThaiYeuCau AS status, u.ten_nhan_vien AS reviewer,
               y.ThoiGianDuyet AS reviewed_at, y.LyDoTuChoi AS rejection, y.GhiChu AS note,
               y.MaKho AS warehouse_id, y.MaNguoiLap AS sender_id,
               IF(y.MaKeHoachSanXuat IS NULL, w.loai_kho, 'nguyen_lieu') AS warehouse_kind,
               y.MaKeHoachSanXuat AS plan_id
        FROM yeu_cau_xuat_kho y
        LEFT JOIN danh_muc_kho w ON w.ma_kho = y.MaKho
        LEFT JOIN tai_khoan u ON u.ma_tai_khoan = y.MaNguoiDuyet
        WHERE y.LoaiYeuCau = 'Xuất kho'
    " . ($scopeWarehouse ? ' AND y.MaKho = ?' : '');
}

function listWarehouseRequests(PDO $db, ?string $warehouse, string $type, string $keyword, bool $pendingOnly = false): array
{
    $types = match ($type) {
        'xuat' => ['xuat'],
        'nhap' => ['nhap', 'nguyen_lieu'],
        default => ['nhap', 'nguyen_lieu', 'xuat'],
    };
    $source = implode(' UNION ALL ', array_map(static fn ($kind) => warehouseRequestSource($kind, $warehouse !== null), $types));
    $params = $warehouse === null ? [] : array_fill(0, count($types), $warehouse);
    $sql = "SELECT * FROM ($source) AS req";
    $conditions = [];
    if ($pendingOnly) {
        $conditions[] = "req.status = 'Chờ duyệt'";
    }
    if ($keyword !== '') {
        $conditions[] = 'LOCATE(?, req.code) > 0';
        $params[] = normalizeWarehouseReference($keyword);
    }
    if ($conditions) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }
    $stmt = $db->prepare($sql . ' ORDER BY requested_on DESC, requested_at DESC, code DESC');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function readWarehouseRequest(PDO $db, ?string $warehouse, string $type, string $code): ?array
{
    $source = warehouseRequestSource($type, $warehouse !== null);
    $stmt = $db->prepare("SELECT * FROM ($source) AS req WHERE req.code = ?");
    $code = normalizeWarehouseReference($code);
    $stmt->execute($warehouse === null ? [$code] : [$warehouse, $code]);
    $request = $stmt->fetch();
    if (!$request) {
        return null;
    }

    if ($type === 'nguyen_lieu') {
        $items = $db->prepare('
            SELECT y.ma_nguyen_lieu AS code, y.ten_nguyen_lieu AS name, h.DungTich AS capacity,
                   y.don_vi_tinh AS unit, NULL AS expiry, y.so_luong AS quantity
            FROM yeu_cau_nhap_nguyen_lieu y LEFT JOIN hang_hoa h ON h.MaHangHoa = y.ma_nguyen_lieu
            WHERE y.ma_yeu_cau = ?
        ');
        $items->execute([$request['request_id']]);
    } elseif ($type === 'nhap') {
        $items = $db->prepare("
            SELECT h.MaHangHoa AS code, h.TenHangHoa AS name, h.DungTich AS capacity, h.DonViTinh AS unit,
                   DATE_FORMAT(l.han_su_dung, '%d/%m/%Y') AS expiry, l.han_su_dung AS expiry_on, ct.so_luong AS quantity
            FROM chi_tiet_yeu_cau_nhap_thanh_pham ct
            JOIN lo_thanh_pham_xuong l ON l.ma_lo = ct.ma_lo
            JOIN hang_hoa h ON h.MaHangHoa = l.ma_hang_hoa
            WHERE ct.ma_yeu_cau = ? ORDER BY ct.thu_tu
        ");
        $items->execute([$request['request_id']]);
    } else {
        $items = $db->prepare("
            SELECT h.MaHangHoa AS code, h.TenHangHoa AS name, h.DungTich AS capacity, h.DonViTinh AS unit,
                   ct.SoLuongYeuCau AS quantity,
                   (SELECT GROUP_CONCAT(DISTINCT DATE_FORMAT(l.HanSuDung, '%d/%m/%Y') ORDER BY l.HanSuDung SEPARATOR ', ')
                    FROM phieu_xuat_kho px
                    JOIN chi_tiet_phieu_xuat_kho x ON x.MaPhieu = px.MaPhieu
                    JOIN lo_hang l ON l.MaLo = x.MaLo
                    WHERE px.MaPhieuYeuCau = ct.MaPhieuYeuCau AND x.MaHangHoa = ct.MaHangHoa) AS expiry
            FROM chi_tiet_yeu_cau_xuat_kho ct
            JOIN hang_hoa h ON h.MaHangHoa = ct.MaHangHoa
            WHERE ct.MaPhieuYeuCau = ? ORDER BY h.MaHangHoa
        ");
        $items->execute([$request['code']]);
    }
    $request['items'] = $items->fetchAll();
    return $request;
}
