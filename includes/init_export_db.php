<?php
// Tự động kiểm tra và tạo bảng cho phân hệ Lập phiếu xuất kho nếu chưa có trong DB
require_once __DIR__ . '/../config/database.php';

// Dùng biến static để bỏ qua lần kiểm tra lặp lại trong cùng một yêu cầu.
function checkAndInitExportTables() {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    try {
        $db = getDB();
        $stmt = $db->query("SHOW TABLES LIKE 'yeu_cau_xuat_kho'");
        if ($stmt->rowCount() == 0) {
            // Khai báo các câu SQL tạo bảng ngay trong file PHP, rồi chạy chúng nếu chưa có bảng.
            $sqlStatements = "
            CREATE TABLE IF NOT EXISTS kho (
                MaKho VARCHAR(20) PRIMARY KEY,
                TenKho VARCHAR(100) NOT NULL,
                DiaChi VARCHAR(200),
                SucChua INT DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS hang_hoa (
                MaHangHoa VARCHAR(20) PRIMARY KEY,
                TenHangHoa VARCHAR(150) NOT NULL,
                DonViTinh VARCHAR(50) NOT NULL,
                LoaiHang VARCHAR(50) NOT NULL DEFAULT 'Thành phẩm'
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS danh_muc_ke_luu_tru (
                MaKe VARCHAR(20) PRIMARY KEY,
                TenKe VARCHAR(100) NOT NULL,
                MaKho VARCHAR(20) NOT NULL,
                ViTri VARCHAR(100),
                FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lo_hang (
                MaLo VARCHAR(30) PRIMARY KEY,
                MaHangHoa VARCHAR(20) NOT NULL,
                NgayNhap DATETIME NOT NULL,
                HanSuDung DATE NOT NULL,
                SoLuongTon INT NOT NULL DEFAULT 0,
                MaKho VARCHAR(20) NOT NULL,
                MaKe VARCHAR(20) NULL,
                FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT,
                FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE CASCADE,
                FOREIGN KEY (MaKe) REFERENCES danh_muc_ke_luu_tru(MaKe) ON DELETE SET NULL,
                INDEX idx_lohang_fefo (MaHangHoa, MaKho, HanSuDung, NgayNhap)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS ton_kho (
                MaKho VARCHAR(20) NOT NULL,
                MaHangHoa VARCHAR(20) NOT NULL,
                SoLuongTon INT NOT NULL DEFAULT 0,
                PRIMARY KEY (MaKho, MaHangHoa),
                FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE CASCADE,
                FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS yeu_cau_xuat_kho (
                MaPhieuYeuCau VARCHAR(30) PRIMARY KEY,
                LoaiYeuCau VARCHAR(50) NOT NULL DEFAULT 'Xuất kho',
                NgayYeuCau DATETIME NOT NULL,
                BoPhanGui VARCHAR(100) NOT NULL DEFAULT 'Xưởng sản xuất',
                TrangThaiYeuCau ENUM('Chờ duyệt', 'Đã duyệt', 'Từ chối') NOT NULL DEFAULT 'Chờ duyệt',
                MaKho VARCHAR(20) NOT NULL,
                FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE RESTRICT,
                INDEX idx_pyck_kho_trangthai (MaKho, TrangThaiYeuCau)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS chi_tiet_yeu_cau_xuat_kho (
                MaPhieuYeuCau VARCHAR(30) NOT NULL,
                MaHangHoa VARCHAR(20) NOT NULL,
                SoLuongYeuCau INT NOT NULL,
                PRIMARY KEY (MaPhieuYeuCau, MaHangHoa),
                FOREIGN KEY (MaPhieuYeuCau) REFERENCES yeu_cau_xuat_kho(MaPhieuYeuCau) ON DELETE CASCADE,
                FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS phieu_xuat_kho (
                MaPhieu VARCHAR(30) PRIMARY KEY,
                LoaiPhieu VARCHAR(50) NOT NULL DEFAULT 'Xuất kho bán hàng',
                NgayLap DATETIME NOT NULL,
                TrangThaiPhieu VARCHAR(50) NOT NULL DEFAULT 'Đã xuất',
                NguoiLap VARCHAR(100) NOT NULL,
                MaKho VARCHAR(20) NOT NULL,
                NgayXuat DATE NOT NULL,
                MaPhieuYeuCau VARCHAR(30) NOT NULL,
                GhiChu TEXT NULL,
                FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE RESTRICT,
                FOREIGN KEY (MaPhieuYeuCau) REFERENCES yeu_cau_xuat_kho(MaPhieuYeuCau) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS chi_tiet_phieu_xuat_kho (
                MaPhieu VARCHAR(30) NOT NULL,
                MaHangHoa VARCHAR(20) NOT NULL,
                MaLo VARCHAR(30) NOT NULL,
                SoLuongXuat INT NOT NULL,
                PRIMARY KEY (MaPhieu, MaHangHoa, MaLo),
                FOREIGN KEY (MaPhieu) REFERENCES phieu_xuat_kho(MaPhieu) ON DELETE CASCADE,
                FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT,
                FOREIGN KEY (MaLo) REFERENCES lo_hang(MaLo) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            INSERT INTO kho (MaKho, TenKho, DiaChi, SucChua) VALUES
            ('KTP01', 'Kho Thành Phẩm 1', 'TP.HCM', 10000),
            ('KTP02', 'Kho Thành Phẩm 2', 'TP.HCM', 10000),
            ('KTP03', 'Kho Thành Phẩm 3', 'TP.HCM', 10000)
            ON DUPLICATE KEY UPDATE TenKho = VALUES(TenKho);

            INSERT INTO hang_hoa (MaHangHoa, TenHangHoa, DonViTinh, LoaiHang) VALUES
            ('TP101', 'Nước lọc 500ml', 'Chai', 'Thành phẩm'),
            ('TP102', 'Nước ngọt Cola 330ml', 'Lon', 'Thành phẩm'),
            ('TP103', 'Nước lọc 1.5L', 'Chai', 'Thành phẩm')
            ON DUPLICATE KEY UPDATE TenHangHoa = VALUES(TenHangHoa);

            INSERT INTO danh_muc_ke_luu_tru (MaKe, TenKe, MaKho, ViTri) VALUES
            ('KE001', 'Kệ A1 - Tầng 1', 'KTP01', 'Khu A Dãy 1'),
            ('KE002', 'Kệ A2 - Tầng 2', 'KTP01', 'Khu A Dãy 2'),
            ('KE003', 'Kệ B1 - Tầng 1', 'KTP01', 'Khu B Dãy 1')
            ON DUPLICATE KEY UPDATE TenKe = VALUES(TenKe);

            INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, HanSuDung, SoLuongTon, MaKho, MaKe) VALUES
            ('LTP001', 'TP101', '2026-09-01 08:00:00', '2027-03-01', 60, 'KTP01', 'KE001'),
            ('LTP002', 'TP102', '2026-09-15 08:00:00', '2027-04-01', 100, 'KTP01', 'KE002'),
            ('LTP003', 'TP103', '2026-09-25 08:00:00', '2027-06-01', 200, 'KTP01', 'KE003'),
            ('LTP004', 'TP101', '2026-09-10 09:00:00', '2027-05-01', 100, 'KTP01', 'KE001'),
            ('LTP005', 'TP102', '2026-09-20 10:00:00', '2027-07-01', 20, 'KTP01', 'KE002')
            ON DUPLICATE KEY UPDATE SoLuongTon = VALUES(SoLuongTon);

            INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon) VALUES
            ('KTP01', 'TP101', 160),
            ('KTP01', 'TP102', 120),
            ('KTP01', 'TP103', 200)
            ON DUPLICATE KEY UPDATE SoLuongTon = VALUES(SoLuongTon);

            INSERT INTO yeu_cau_xuat_kho (MaPhieuYeuCau, LoaiYeuCau, NgayYeuCau, BoPhanGui, TrangThaiYeuCau, MaKho) VALUES
            ('YCX001', 'Xuất kho', '2026-10-28 08:30:00', 'Xưởng sản xuất', 'Đã duyệt', 'KTP01'),
            ('YCX002', 'Xuất kho', '2026-10-29 09:15:00', 'Xưởng sản xuất', 'Chờ duyệt', 'KTP01'),
            ('YCX003', 'Xuất kho', '2026-10-30 10:00:00', 'Xưởng sản xuất', 'Từ chối', 'KTP01'),
            ('YCX004', 'Xuất kho', '2026-10-31 14:20:00', 'Xưởng sản xuất', 'Đã duyệt', 'KTP01'),
            ('YCX005', 'Xuất kho', '2026-11-01 08:45:00', 'Xưởng sản xuất', 'Đã duyệt', 'KTP01')
            ON DUPLICATE KEY UPDATE TrangThaiYeuCau = VALUES(TrangThaiYeuCau);

            INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau) VALUES
            ('YCX001', 'TP101', 100),
            ('YCX002', 'TP102', 80),
            ('YCX003', 'TP103', 150),
            ('YCX004', 'TP102', 50),
            ('YCX005', 'TP103', 80)
            ON DUPLICATE KEY UPDATE SoLuongYeuCau = VALUES(SoLuongYeuCau);
            ";

            $db->exec($sqlStatements);
        }
    } catch (Exception $e) {
        // Ghi log hoặc bỏ qua nếu người dùng đã import thủ công bằng phpMyAdmin
    }
}
