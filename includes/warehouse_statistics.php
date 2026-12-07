<?php

const WAREHOUSE_STATISTICS_REPORTS = [
    'in' => ['label' => 'Nhập kho', 'quantity' => 'Tổng số lượng nhập'],
    'out' => ['label' => 'Xuất kho', 'quantity' => 'Tổng số lượng xuất'],
    'stock' => ['label' => 'Tồn kho', 'quantity' => 'Số lượng tồn hiện tại'],
];

function warehouseStatisticsPeriod(string $kind, int $year, int $month, int $quarter): array
{
    $firstMonth = match ($kind) {
        'm' => $month,
        'q' => ($quarter - 1) * 3 + 1,
        default => 1,
    };
    $start = (new DateTimeImmutable())->setDate($year, $firstMonth, 1);
    [$label, $interval] = match ($kind) {
        'm' => ["Tháng $month/$year", '+1 month'],
        'q' => ["Quý $quarter/$year", '+3 months'],
        default => ["Năm $year", '+1 year'],
    };
    return ['label' => $label, 'start' => $start->format('Y-m-d'), 'end' => $start->modify($interval)->format('Y-m-d')];
}

function warehouseStatisticsYears(PDO $db, int $currentYear): array
{
    $years = $db->query("
        SELECT DISTINCT YEAR(ngay_nhap) AS report_year FROM phieu_nhap_kho WHERE trang_thai = 'completed'
        UNION
        SELECT DISTINCT YEAR(NgayXuat) FROM phieu_xuat_kho WHERE TrangThaiPhieu = 'Đã xuất'
    ")->fetchAll(PDO::FETCH_COLUMN);
    $years = array_unique(array_merge(range($currentYear, $currentYear - 5), array_map('intval', $years)));
    $years = array_filter($years, static fn ($year) => $year >= 1000 && $year <= 9998);
    rsort($years);
    return $years;
}

function warehouseStatisticsRows(PDO $db, string $report, array $period): array
{
    // Dùng số lượng thực nhận của phiếu hoàn tất và số lượng xuất của phiếu đã xuất.
    $source = match ($report) {
        'in' => "
            SELECT l.ma_hang_hoa AS product, l.ma_kho AS warehouse, l.don_vi_tinh AS unit,
                   l.ten_hang_hoa AS product_name, l.ten_kho AS warehouse_name, l.so_luong_thuc_nhan AS quantity
            FROM phieu_nhap_kho p JOIN chi_tiet_phieu_nhap_kho l ON l.ma_phieu_nhap = p.ma_phieu_nhap
            WHERE p.trang_thai = 'completed' AND p.ngay_nhap >= ? AND p.ngay_nhap < ?
              AND l.so_luong_thuc_nhan > 0
        ",
        'out' => "
            SELECT d.MaHangHoa AS product, p.MaKho AS warehouse, h.DonViTinh AS unit,
                   h.TenHangHoa AS product_name, w.ten_kho AS warehouse_name, d.SoLuongXuat AS quantity
            FROM phieu_xuat_kho p JOIN chi_tiet_phieu_xuat_kho d ON d.MaPhieu = p.MaPhieu
            JOIN hang_hoa h ON h.MaHangHoa = d.MaHangHoa JOIN danh_muc_kho w ON w.ma_kho = p.MaKho
            WHERE p.TrangThaiPhieu = 'Đã xuất' AND p.NgayXuat >= ? AND p.NgayXuat < ?
              AND d.SoLuongXuat > 0
        ",
        'stock' => "
            SELECT t.MaHangHoa AS product, t.MaKho AS warehouse, h.DonViTinh AS unit,
                   h.TenHangHoa AS product_name, w.ten_kho AS warehouse_name, t.SoLuongTon AS quantity
            FROM ton_kho t JOIN hang_hoa h ON h.MaHangHoa = t.MaHangHoa
            JOIN danh_muc_kho w ON w.ma_kho = t.MaKho
            WHERE t.SoLuongTon > 0
        ",
    };
    $stmt = $db->prepare("
        SELECT r.product, COALESCE(h.TenHangHoa, MAX(r.product_name)) AS product_name,
               CASE w.loai_kho WHEN 'loi' THEN 'Thành phẩm lỗi'
                   ELSE COALESCE(h.LoaiHang, IF(w.loai_kho = 'nguyen_lieu', 'Nguyên liệu', 'Thành phẩm')) END AS product_type,
               IF(w.loai_kho = 'loi', 'Lỗi', 'Đạt') AS quality,
               r.warehouse, COALESCE(w.ten_kho, MAX(r.warehouse_name)) AS warehouse_name,
               r.unit, SUM(r.quantity) AS quantity
        FROM ($source) r
        LEFT JOIN hang_hoa h ON h.MaHangHoa = r.product
        LEFT JOIN danh_muc_kho w ON w.ma_kho = r.warehouse
        GROUP BY r.product, h.TenHangHoa, h.LoaiHang, w.loai_kho, r.warehouse, w.ten_kho, r.unit
        ORDER BY r.product, r.warehouse, r.unit
    ");
    $stmt->execute($report === 'stock' ? [] : [$period['start'], $period['end']]);
    return $stmt->fetchAll();
}

function warehouseStatisticsTotals(array $rows): array
{
    $products = $units = [];
    foreach ($rows as $row) {
        $products[$row['product']] = true;
        $unit = $row['unit'];
        $units[$unit] = ($units[$unit] ?? 0) + (float)$row['quantity'];
    }
    ksort($units, SORT_NATURAL | SORT_FLAG_CASE);
    return ['products' => count($products), 'units' => $units];
}
