-- ========================================================
-- // Đổi tên bảng và bổ sung cấu trúc, giữ nguyên các bản ghi đang có.
-- // Chọn CSDL đang chạy phiên bản trước đợt đổi tên bảng và chạy file này một lần.
-- // Chạy trong lúc bảo trì, sau khi sao lưu và trước khi mở lại ứng dụng với mã PHP mới.
-- ========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

RENAME TABLE
    `warehouses` TO `danh_muc_kho`,
    `users` TO `tai_khoan`,
    `inspection_reports` TO `bien_ban_kiem_dinh`,
    `purchase_orders` TO `don_mua_hang`,
    `production_plans` TO `ke_hoach_san_xuat`,
    `production_stock_requests` TO `yeu_cau_nhap_nguyen_lieu`,
    `incidents` TO `su_co`,
    `notifications` TO `thong_bao`,
    `NHANVIENQUANLYKHO` TO `nhan_vien_quan_ly_kho`,
    `KHO` TO `kho_tam_doi_ten`,
    `kho_tam_doi_ten` TO `kho`,
    `HANGHOA` TO `hang_hoa`,
    `stock_receipts` TO `phieu_nhap_kho`,
    `stock_receipt_sequence` TO `bo_dem_ma_phieu_nhap_kho`,
    `stock_receipt_lines` TO `chi_tiet_phieu_nhap_kho`,
    `chi_tiet_kiem_dinh_lo` TO `chi_tiet_bien_ban_kiem_dinh`,
    `KELUUTRU` TO `danh_muc_ke_luu_tru`,
    `LOHANG` TO `lo_hang`,
    `TONKHO` TO `ton_kho`,
    `PHIEUYEUCAUKHO` TO `yeu_cau_xuat_kho`,
    `CHITIETPHIEUYEUCAUKHO` TO `chi_tiet_yeu_cau_xuat_kho`,
    `PHIEUXUATKHO` TO `phieu_xuat_kho`,
    `CHITIETPHIEUXUATKHO` TO `chi_tiet_phieu_xuat_kho`,
    `Ke` TO `ke_luu_tru`,
    `KEHOACH_KIEMKE` TO `ke_hoach_kiem_ke`,
    `CHITIET_KEHOACH_KIEMKE` TO `chi_tiet_ke_hoach_kiem_ke`,
    `BIENBAN_KIEMKE` TO `bien_ban_kiem_ke`,
    `CHITIET_BIENBAN_KIEMKE` TO `chi_tiet_bien_ban_kiem_ke`,
    `NGUYENNHAN_CHENHLECH` TO `nguyen_nhan_chenh_lech`,
    `DANHMUC_NGUYENNHAN` TO `danh_muc_nguyen_nhan`;


-- ========================================================
-- // BỔ SUNG CÁC LỚP KHÁI NIỆM CÓ DỮ LIỆU RIÊNG
-- ========================================================
CREATE TABLE nha_cung_cap (
    ma_nha_cung_cap INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_nha_cung_cap VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO nha_cung_cap (ten_nha_cung_cap)
SELECT ten FROM (
    SELECT NULLIF(TRIM(nha_cung_cap), '') AS ten FROM yeu_cau_nhap_nguyen_lieu
    UNION
    SELECT NULLIF(TRIM(nguon_nhap), '') FROM phieu_nhap_kho
    WHERE ma_phieu_yeu_cau LIKE 'YCNNL%' OR bo_phan_gui = 'Nhà cung cấp'
) nguon WHERE ten IS NOT NULL ORDER BY ten;

CREATE TABLE xuong_san_xuat (
    ma_xuong VARCHAR(20) PRIMARY KEY,
    ten_xuong VARCHAR(100) NOT NULL,
    ten_xuong_truong VARCHAR(100) NULL,
    ma_tai_khoan VARCHAR(20) NOT NULL UNIQUE,
    FOREIGN KEY (ma_tai_khoan) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO xuong_san_xuat (ma_xuong, ten_xuong, ma_tai_khoan)
SELECT ma_tai_khoan, ten_nhan_vien, ma_tai_khoan FROM tai_khoan WHERE ten_dang_nhap = 'xuong' AND vai_tro = 'production';

CREATE TABLE huong_xu_ly (
    ma_huong_xu_ly VARCHAR(20) PRIMARY KEY,
    ten_huong_xu_ly VARCHAR(255) NOT NULL UNIQUE,
    thao_tac_ton_kho ENUM('none', 'export', 'deduct', 'move') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO huong_xu_ly (ma_huong_xu_ly, ten_huong_xu_ly, thao_tac_ton_kho) VALUES
('HX001', 'Chuyển vào kho thành phẩm lỗi', 'move'),
('HX002', 'Kiểm tra và thay thế bao bì nếu bảo đảm chất lượng', 'none'),
('HX003', 'Tiêu hủy hàng hóa', 'deduct'),
('HX004', 'Ưu tiên xuất kho', 'export'),
('HX005', 'Đề xuất giảm giá', 'none'),
('HX006', 'Đề xuất thanh lý hàng hóa', 'deduct'),
('HX007', 'Chuyển giao cho bên thứ ba đủ điều kiện để xử lý, tái chế hoặc sử dụng phi thực phẩm', 'deduct'),
('HX008', 'Tiêu hủy hàng hóa (trường hợp không đủ điều kiện chuyển giao)', 'deduct'),
('HX009', 'Chuyển vào kho thành phẩm lỗi để cách ly và chờ xử lý', 'move'),
('HX010', 'Chuyển vào kho lỗi để cách ly và chờ xử lý', 'move');

CREATE TABLE quy_tac_huong_xu_ly (
    loai_su_co VARCHAR(100) NOT NULL,
    nhom_hang VARCHAR(50) NOT NULL DEFAULT '',
    thu_tu SMALLINT UNSIGNED NOT NULL,
    ma_huong_xu_ly VARCHAR(20) NOT NULL,
    PRIMARY KEY (loai_su_co, nhom_hang, thu_tu),
    UNIQUE KEY uq_quy_tac_huong_xu_ly (loai_su_co, nhom_hang, ma_huong_xu_ly),
    FOREIGN KEY (ma_huong_xu_ly) REFERENCES huong_xu_ly(ma_huong_xu_ly) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO quy_tac_huong_xu_ly (loai_su_co, nhom_hang, thu_tu, ma_huong_xu_ly) VALUES
('Rò rỉ nước', '', 1, 'HX001'), ('Rò rỉ nước', '', 2, 'HX002'), ('Rò rỉ nước', '', 3, 'HX003'),
('Móp méo', '', 1, 'HX001'), ('Móp méo', '', 2, 'HX002'), ('Móp méo', '', 3, 'HX003'),
('Gần hết hạn', '', 1, 'HX004'), ('Gần hết hạn', '', 2, 'HX005'), ('Gần hết hạn', '', 3, 'HX006'),
('Hết hạn', 'Nước lọc', 1, 'HX007'), ('Hết hạn', 'Nước lọc', 2, 'HX008'),
('Hết hạn', 'Nước ngọt', 1, 'HX009'),
('Hết hạn', '', 1, 'HX010'), ('Hết hạn', '', 2, 'HX003');

CREATE TABLE chi_tiet_ke_hoach_san_xuat (
    ma_ke_hoach BIGINT UNSIGNED NOT NULL,
    thu_tu SMALLINT UNSIGNED NOT NULL,
    ma_thanh_pham VARCHAR(20) NULL,
    ten_thanh_pham VARCHAR(150) NOT NULL,
    so_luong_yeu_cau DECIMAL(18,6) NOT NULL,
    don_vi_tinh VARCHAR(50) NOT NULL,
    dung_tich VARCHAR(30) NOT NULL,
    thoi_gian_du_kien DATETIME NULL,
    PRIMARY KEY (ma_ke_hoach, thu_tu),
    FOREIGN KEY (ma_ke_hoach) REFERENCES ke_hoach_san_xuat(ma_ke_hoach) ON DELETE CASCADE,
    FOREIGN KEY (ma_thanh_pham) REFERENCES hang_hoa(MaHangHoa) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- // Một chi tiết cho mỗi dòng Excel. Các nguyên liệu phát sinh lưu ở yeu_cau_nhap_nguyen_lieu.
-- // Dùng 500 vị trí để đồng bộ với giới hạn nhập Excel, tương thích khi host chưa hỗ trợ JSON_TABLE.
INSERT INTO chi_tiet_ke_hoach_san_xuat
    (ma_ke_hoach, thu_tu, ma_thanh_pham, ten_thanh_pham, so_luong_yeu_cau, don_vi_tinh, dung_tich)
SELECT m.ma_ke_hoach, m.stt + 1, h.MaHangHoa, m.ten, m.so_luong, m.don_vi, m.dung_tich
FROM (
    SELECT p.ma_ke_hoach, n.stt,
           JSON_UNQUOTE(JSON_EXTRACT(p.mat_hang_ke_hoach, CONCAT('$[', n.stt, '].name'))) AS ten,
           JSON_UNQUOTE(JSON_EXTRACT(p.mat_hang_ke_hoach, CONCAT('$[', n.stt, '].qty'))) AS so_luong,
           JSON_UNQUOTE(JSON_EXTRACT(p.mat_hang_ke_hoach, CONCAT('$[', n.stt, '].unit'))) AS don_vi,
           JSON_UNQUOTE(JSON_EXTRACT(p.mat_hang_ke_hoach, CONCAT('$[', n.stt, '].cap'))) AS dung_tich
    FROM ke_hoach_san_xuat p JOIN (
        SELECT a.n + b.n * 10 + c.n * 100 AS stt
        FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
              UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) a
        CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
                    UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) b
        CROSS JOIN (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4) c
    ) n ON n.stt < JSON_LENGTH(p.mat_hang_ke_hoach)
) m LEFT JOIN (
    SELECT TenHangHoa, MIN(MaHangHoa) AS MaHangHoa FROM hang_hoa
    WHERE LoaiHang = 'Thành phẩm'
    GROUP BY TenHangHoa HAVING COUNT(*) = 1
) h ON h.TenHangHoa = m.ten;

-- ========================================================
-- // LỚP TỔNG QUÁT VÀ LỚP CON DÙNG CHUNG DỮ LIỆU
-- // Các view phục vụ đối chiếu mô hình, ứng dụng tiếp tục ghi vào bảng nghiệp vụ.
-- ========================================================
CREATE SQL SECURITY INVOKER VIEW nguyen_vat_lieu AS
SELECT MaHangHoa AS ma_hang_hoa, TenHangHoa AS ten_hang_hoa, DonViTinh AS don_vi_tinh,
       DangKinhDoanh AS dang_kinh_doanh
FROM hang_hoa WHERE LoaiHang = 'Nguyên liệu';

CREATE SQL SECURITY INVOKER VIEW thanh_pham AS
SELECT MaHangHoa AS ma_hang_hoa, TenHangHoa AS ten_hang_hoa, DonViTinh AS don_vi_tinh,
       DungTich AS dung_tich, DangKinhDoanh AS dang_kinh_doanh
FROM hang_hoa WHERE LoaiHang = 'Thành phẩm';

CREATE SQL SECURITY INVOKER VIEW phieu_yeu_cau_nhap_kho AS
SELECT CONCAT('YCNTP', LPAD(y.ma_yeu_cau, GREATEST(3, LENGTH(y.ma_yeu_cau)), '0')) AS ma_yeu_cau,
       TIMESTAMP(y.ngay_yeu_cau, y.gio_yeu_cau) AS ngay_yeu_cau, y.ma_kho AS ma_kho,
       'Xưởng sản xuất' AS bo_phan_gui, x.ma_xuong, NULL AS ma_nha_cung_cap,
       y.trang_thai, y.ma_nguoi_lap, y.ma_nguoi_duyet, y.thoi_gian_duyet, y.ly_do_tu_choi, NULL AS ma_ke_hoach
FROM yeu_cau_nhap_thanh_pham y LEFT JOIN xuong_san_xuat x ON x.ma_tai_khoan = y.ma_nguoi_lap
UNION ALL
SELECT CONCAT('YCNNL', LPAD(y.ma_yeu_cau, GREATEST(3, LENGTH(y.ma_yeu_cau)), '0')),
       y.ngay_tao, y.ma_kho, 'Bộ phận lập kế hoạch', NULL, n.ma_nha_cung_cap,
       y.trang_thai, p.ma_nguoi_lap, y.ma_nguoi_duyet, y.thoi_gian_duyet, y.ly_do_tu_choi, y.ma_ke_hoach
FROM yeu_cau_nhap_nguyen_lieu y JOIN ke_hoach_san_xuat p ON p.ma_ke_hoach = y.ma_ke_hoach
LEFT JOIN nha_cung_cap n ON n.ten_nha_cung_cap = y.nha_cung_cap;

CREATE SQL SECURITY INVOKER VIEW phieu_yeu_cau_kho AS
SELECT y.MaPhieuYeuCau AS ma_yeu_cau, y.LoaiYeuCau AS loai_yeu_cau, y.NgayYeuCau AS ngay_yeu_cau,
       y.MaKho AS ma_kho, y.BoPhanGui AS bo_phan_gui, CAST(y.TrangThaiYeuCau AS CHAR) AS trang_thai,
       y.MaNguoiLap AS ma_nguoi_lap, y.MaNguoiDuyet AS ma_nguoi_duyet, y.ThoiGianDuyet AS thoi_gian_duyet,
       y.LyDoTuChoi AS ly_do_tu_choi, y.MaKeHoachSanXuat AS ma_ke_hoach
FROM yeu_cau_xuat_kho y
UNION ALL
SELECT ma_yeu_cau, 'Nhập kho', ngay_yeu_cau, ma_kho, bo_phan_gui,
       CASE trang_thai WHEN 'da_dieu_phoi' THEN 'Đã điều phối' WHEN 'tu_choi' THEN 'Từ chối' ELSE 'Chờ duyệt' END,
       ma_nguoi_lap, ma_nguoi_duyet, thoi_gian_duyet, ly_do_tu_choi, ma_ke_hoach
FROM phieu_yeu_cau_nhap_kho;

CREATE SQL SECURITY INVOKER VIEW chi_tiet_phieu_yeu_cau AS
SELECT MaPhieuYeuCau AS ma_yeu_cau, MaHangHoa AS ma_hang_hoa, SoLuongYeuCau AS so_luong_yeu_cau
FROM chi_tiet_yeu_cau_xuat_kho
UNION ALL
SELECT CONCAT('YCNTP', LPAD(d.ma_yeu_cau, GREATEST(3, LENGTH(d.ma_yeu_cau)), '0')), l.ma_hang_hoa, d.so_luong
FROM chi_tiet_yeu_cau_nhap_thanh_pham d JOIN lo_thanh_pham_xuong l ON l.ma_lo = d.ma_lo
UNION ALL
SELECT CONCAT('YCNNL', LPAD(ma_yeu_cau, GREATEST(3, LENGTH(ma_yeu_cau)), '0')), ma_nguyen_lieu, so_luong
FROM yeu_cau_nhap_nguyen_lieu;

CREATE SQL SECURITY INVOKER VIEW phieu_kho AS
SELECT p.MaPhieu AS ma_phieu, 'Xuất kho' AS loai_phieu, p.NgayLap AS ngay_lap, p.NgayXuat AS ngay_xuat_nhap,
       p.TrangThaiPhieu AS trang_thai, p.NguoiLap AS nguoi_lap, p.MaPhieuYeuCau AS ma_yeu_cau, p.MaKho AS ma_kho,
       NULL AS ma_nha_cung_cap, x.ma_xuong, NULL AS ly_do_nhap_thieu
FROM phieu_xuat_kho p JOIN yeu_cau_xuat_kho y ON y.MaPhieuYeuCau = p.MaPhieuYeuCau
LEFT JOIN xuong_san_xuat x ON x.ma_tai_khoan = y.MaNguoiLap
UNION ALL
SELECT p.ma_phieu_nhap, 'Nhập kho', p.ngay_lap, p.ngay_nhap,
       CASE p.trang_thai WHEN 'completed' THEN 'Đã hoàn thành' ELSE 'Nhập kho một phần' END,
       p.ten_nguoi_lap, p.ma_phieu_yeu_cau, d.ma_kho, n.ma_nha_cung_cap, y.ma_xuong, p.ly_do_nhap_thieu
FROM phieu_nhap_kho p
LEFT JOIN (SELECT DISTINCT ma_phieu_nhap, ma_kho FROM chi_tiet_phieu_nhap_kho) d ON d.ma_phieu_nhap = p.ma_phieu_nhap
LEFT JOIN phieu_yeu_cau_nhap_kho y ON y.ma_yeu_cau = p.ma_phieu_yeu_cau
LEFT JOIN nha_cung_cap n ON n.ten_nha_cung_cap = p.nguon_nhap;

CREATE SQL SECURITY INVOKER VIEW chi_tiet_phieu_kho AS
SELECT d.MaPhieu AS ma_phieu, 'Xuất kho' AS loai_phieu, d.MaHangHoa AS ma_hang_hoa,
       d.MaLo AS ma_lo, p.MaKho AS ma_kho, l.MaKe AS ma_ke, d.SoLuongXuat AS so_luong
FROM chi_tiet_phieu_xuat_kho d JOIN phieu_xuat_kho p ON p.MaPhieu = d.MaPhieu
LEFT JOIN lo_hang l ON l.MaLo = d.MaLo
UNION ALL
SELECT ma_phieu_nhap, 'Nhập kho', ma_hang_hoa, ma_lo, ma_kho, ma_ke, so_luong_thuc_nhan
FROM chi_tiet_phieu_nhap_kho;

-- // Trạng thái đã lưu của cảnh báo. Các cảnh báo mới được tính theo tồn kho, hạn dùng và sức chứa.
CREATE SQL SECURITY INVOKER VIEW canh_bao AS
SELECT CONCAT('CB-', CASE loai_canh_bao WHEN 'het_han' THEN 'HH' WHEN 'sap_het_han' THEN 'SHH' ELSE 'KD' END,
              '-', UPPER(ma_kho)) AS ma_canh_bao,
       loai_canh_bao, trang_thai, ma_kho, ma_nguoi_dung, khoa_dong
FROM trang_thai_canh_bao_hang_hoa;
