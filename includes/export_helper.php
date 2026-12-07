<?php
/**
 * Helper functions cho phân hệ Lập phiếu xuất kho
 */
// Nạp kết nối MySQL và các hàm khởi tạo bảng cho chức năng xuất kho.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/init_export_db.php';
require_once __DIR__ . '/warehouse_codes.php';

// Tự động kiểm tra tạo bảng nếu cần
checkAndInitExportTables();

/**
 * Đề xuất danh sách lô hàng theo FEFO (Hạn sử dụng gần nhất) và FIFO (Ngày nhập cũ nhất)
 * @param string $maKho Mã kho xuất
 * @param string $maHangHoa Mã hàng hóa
 * @param int $soLuongYeuCau Số lượng cần xuất
 * @return array
 */
function getSuggestedBatchesFEFO($maKho, $maHangHoa, $soLuongYeuCau) {
    $db = getDB();
    // Ưu tiên FEFO (HanSuDung ASC), sau đó FIFO (NgayNhap ASC)
    $stmt = $db->prepare("
        SELECT 
            l.MaLo,
            l.MaHangHoa,
            h.TenHangHoa,
            h.DonViTinh,
            l.NgayNhap,
            l.HanSuDung,
            l.SoLuongTon,
            l.MaKho,
            k.TenKho,
            COALESCE(ke.TenKe, 'Chưa xếp kệ') AS KeLuuTru
        FROM lo_hang l
        JOIN hang_hoa h ON l.MaHangHoa = h.MaHangHoa
        JOIN kho k ON l.MaKho = k.MaKho
        LEFT JOIN danh_muc_ke_luu_tru ke ON l.MaKe = ke.MaKe
        WHERE l.MaKho = ? AND l.MaHangHoa = ? AND l.SoLuongTon > 0
            AND l.HanSuDung >= CURDATE()
            AND EXISTS (SELECT 1 FROM danh_muc_kho w WHERE w.ma_kho = l.MaKho AND w.loai_kho IN ('thanh_pham', 'nguyen_lieu'))
        ORDER BY l.HanSuDung ASC, l.NgayNhap ASC
    ");
    $stmt->execute([$maKho, $maHangHoa]);
    $batches = $stmt->fetchAll();

    $remainingNeeded = $soLuongYeuCau;
    $suggested = [];
    $totalAvailable = 0;

    foreach ($batches as $batch) {
        $totalAvailable += (int)$batch['SoLuongTon'];
        $suggestQty = 0;
        if ($remainingNeeded > 0) {
            $take = min((int)$batch['SoLuongTon'], $remainingNeeded);
            $suggestQty = $take;
            $remainingNeeded -= $take;
        }

        $batch['SoLuongDuKienXuat'] = $suggestQty;
        $suggested[] = $batch;
    }

    return [
        'batches' => $suggested,
        'totalAvailable' => $totalAvailable,
        'isEnough' => ($totalAvailable >= $soLuongYeuCau),
        'remainingShortage' => max(0, $soLuongYeuCau - $totalAvailable)
    ];
}

/**
 * Tự phát sinh mã phiếu xuất kho dạng chuỗi: PXK001, PXK002...
 */
// Sinh mã phiếu xuất kho để dùng khi lập phiếu.
function generateMaPhieuXuatKho() {
    $db = getDB();
    $stmt = $db->query("
        SELECT COALESCE(MAX(CAST(SUBSTRING(MaPhieu, 4) AS UNSIGNED)), 0)
        FROM phieu_xuat_kho WHERE MaPhieu REGEXP '^PXK[0-9]+$'
    ");
    return warehouseNumberedCode('PXK', (int)$stmt->fetchColumn() + 1);
}

