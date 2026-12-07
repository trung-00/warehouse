-- ========================================================
-- CƠ SỞ DỮ LIỆU HỆ THỐNG QUẢN LÝ KHO
-- ========================================================
-- // Chọn cơ sở dữ liệu đích trên host trước khi import.
-- // Tên bảng dùng tiếng Việt không dấu, viết thường, ngăn bằng dấu gạch dưới.
-- // Giữ nguyên tên cột và mã nghiệp vụ mà phiên bản ứng dụng hiện tại đang sử dụng.
-- // File khởi tạo lại các bảng bên dưới. Dùng migrations/doi_ten_bang_tieng_viet.sql cho CSDL hiện có.
-- // Khi thay đổi cấu trúc hoặc dữ liệu mẫu của một chức năng, cập nhật mục tương ứng trong file này.
-- // Mã nghiệp vụ dùng tiền tố và ít nhất 3 chữ số, ví dụ KHKK001, BBKK001, KHSX003, YCNTP101, YCNNL101.
-- // Kho giữ mã KTP01, KNL01, KTPL01. Hàng dùng TP/NL, kệ dùng KE, lô dùng LTP/LNL/LPN/CL.
-- // Màn hình thành phẩm lỗi dùng TPL theo số của mã TP gốc. Mã hàng và liên kết tồn kho vẫn dùng cùng một mã TP.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- // Chỉ tắt kiểm tra khóa ngoại trong lúc xóa các bảng cũ.
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS chi_tiet_phieu_kho;
DROP VIEW IF EXISTS phieu_kho;
DROP VIEW IF EXISTS chi_tiet_phieu_yeu_cau;
DROP VIEW IF EXISTS phieu_yeu_cau_kho;
DROP VIEW IF EXISTS phieu_yeu_cau_nhap_kho;
DROP VIEW IF EXISTS nguyen_vat_lieu;
DROP VIEW IF EXISTS thanh_pham;
DROP VIEW IF EXISTS canh_bao;
DROP TABLE IF EXISTS quy_tac_huong_xu_ly;
DROP TABLE IF EXISTS huong_xu_ly;
DROP TABLE IF EXISTS nha_cung_cap;
DROP TABLE IF EXISTS xuong_san_xuat;
DROP TABLE IF EXISTS chi_tiet_ke_hoach_san_xuat;

DROP TABLE IF EXISTS trang_thai_canh_bao_hang_hoa;
DROP TABLE IF EXISTS chi_tiet_yeu_cau_nhap_thanh_pham;
DROP TABLE IF EXISTS yeu_cau_nhap_thanh_pham;
DROP TABLE IF EXISTS lo_thanh_pham_xuong;
DROP TABLE IF EXISTS chi_tiet_bien_ban_kiem_dinh;
DROP TABLE IF EXISTS chi_tiet_phieu_nhap_kho;
DROP TABLE IF EXISTS phieu_nhap_kho;
DROP TABLE IF EXISTS bo_dem_ma_phieu_nhap_kho;
DROP TABLE IF EXISTS nguyen_nhan_chenh_lech;
DROP TABLE IF EXISTS danh_muc_nguyen_nhan;
DROP TABLE IF EXISTS lich_su_dieu_chinh_kiem_ke;
DROP TABLE IF EXISTS chi_tiet_bien_ban_kiem_ke;
DROP TABLE IF EXISTS bien_ban_kiem_ke;
DROP TABLE IF EXISTS chi_tiet_ke_hoach_kiem_ke;
DROP TABLE IF EXISTS ke_hoach_kiem_ke;
DROP TABLE IF EXISTS chi_tiet_phieu_xuat_kho;
DROP TABLE IF EXISTS phieu_xuat_kho;
DROP TABLE IF EXISTS chi_tiet_yeu_cau_xuat_kho;
DROP TABLE IF EXISTS yeu_cau_xuat_kho;
DROP TABLE IF EXISTS ton_kho;
DROP TABLE IF EXISTS lo_hang;
DROP TABLE IF EXISTS danh_muc_ke_luu_tru;
DROP TABLE IF EXISTS hang_hoa;
DROP TABLE IF EXISTS kho;
DROP TABLE IF EXISTS nhan_vien_quan_ly_kho;
DROP TABLE IF EXISTS ke_luu_tru;
DROP TABLE IF EXISTS thong_bao;
DROP TABLE IF EXISTS su_co;
DROP TABLE IF EXISTS yeu_cau_nhap_nguyen_lieu;
DROP TABLE IF EXISTS ke_hoach_san_xuat;
DROP TABLE IF EXISTS don_mua_hang;
DROP TABLE IF EXISTS bien_ban_kiem_dinh;
DROP TABLE IF EXISTS tai_khoan;
DROP TABLE IF EXISTS danh_muc_kho;

-- // Xóa tên bảng cũ khi khởi tạo lại từ bộ dữ liệu trước đổi tên.
DROP TABLE IF EXISTS chi_tiet_kiem_dinh_lo;
DROP TABLE IF EXISTS stock_receipt_lines;
DROP TABLE IF EXISTS stock_receipts;
DROP TABLE IF EXISTS stock_receipt_sequence;
DROP TABLE IF EXISTS NGUYENNHAN_CHENHLECH;
DROP TABLE IF EXISTS DANHMUC_NGUYENNHAN;
DROP TABLE IF EXISTS CHITIET_BIENBAN_KIEMKE;
DROP TABLE IF EXISTS BIENBAN_KIEMKE;
DROP TABLE IF EXISTS CHITIET_KEHOACH_KIEMKE;
DROP TABLE IF EXISTS KEHOACH_KIEMKE;
DROP TABLE IF EXISTS CHITIETPHIEUXUATKHO;
DROP TABLE IF EXISTS PHIEUXUATKHO;
DROP TABLE IF EXISTS CHITIETPHIEUYEUCAUKHO;
DROP TABLE IF EXISTS PHIEUYEUCAUKHO;
DROP TABLE IF EXISTS TONKHO;
DROP TABLE IF EXISTS LOHANG;
DROP TABLE IF EXISTS KELUUTRU;
DROP TABLE IF EXISTS HANGHOA;
DROP TABLE IF EXISTS KHO;
DROP TABLE IF EXISTS NHANVIENQUANLYKHO;
DROP TABLE IF EXISTS Ke;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS incidents;
DROP TABLE IF EXISTS production_stock_requests;
DROP TABLE IF EXISTS production_plans;
DROP TABLE IF EXISTS purchase_orders;
DROP TABLE IF EXISTS inspection_reports;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS warehouses;

-- // Kiểm tra khóa ngoại khi tạo bảng và nạp dữ liệu mẫu.
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- 1. BẢNG KHO HÀNG (warehouses)
-- Gồm: 5 kho thành phẩm, 5 kho nguyên liệu, 1 kho thành phẩm lỗi
-- Tất cả các Mã (id) đều là String
-- --------------------------------------------------------
-- // Ứng dụng nhận diện loại từ tên kho, dùng số ở cuối tên nếu có hoặc cấp số kế tiếp theo loại khi lưu.
CREATE TABLE danh_muc_kho (
    ma_kho VARCHAR(20) PRIMARY KEY,
    ten_kho VARCHAR(100) NOT NULL,
    loai_kho ENUM('thanh_pham', 'nguyen_lieu', 'loi') NOT NULL,
    dia_chi VARCHAR(200) DEFAULT NULL,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO danh_muc_kho (ma_kho, ten_kho, loai_kho, dia_chi) VALUES
-- 5 kho thành phẩm
('KTP01', 'Kho Thành Phẩm 1', 'thanh_pham', 'Khu A - Lô TP1, Cụm Kho Công Nghiệp'),
('KTP02', 'Kho Thành Phẩm 2', 'thanh_pham', 'Khu B - Lô TP2, Cụm Kho Công Nghiệp'),
('KTP03', 'Kho Thành Phẩm 3', 'thanh_pham', 'Khu A - Lô TP3, Cụm Kho Công Nghiệp'),
('KTP04', 'Kho Thành Phẩm 4', 'thanh_pham', 'Khu A - Lô TP4, Cụm Kho Công Nghiệp'),
('KTP05', 'Kho Thành Phẩm 5', 'thanh_pham', 'Khu A - Lô TP5, Cụm Kho Công Nghiệp'),
-- 5 kho nguyên liệu
('KNL01', 'Kho Nguyên Liệu 1', 'nguyen_lieu', 'Khu C - Lô NL1, Cụm Kho Công Nghiệp'),
('KNL02', 'Kho Nguyên Liệu 2', 'nguyen_lieu', 'Khu D - Lô NL2, Cụm Kho Công Nghiệp'),
('KNL03', 'Kho Nguyên Liệu 3', 'nguyen_lieu', 'Khu C - Lô NL3, Cụm Kho Công Nghiệp'),
('KNL04', 'Kho Nguyên Liệu 4', 'nguyen_lieu', 'Khu D - Lô NL4, Cụm Kho Công Nghiệp'),
('KNL05', 'Kho Nguyên Liệu 5', 'nguyen_lieu', 'Khu A - Lô NL5, Cụm Kho Công Nghiệp'),
-- 1 kho thành phẩm lỗi
('KTPL01', 'Kho Thành Phẩm Lỗi 1', 'loi', 'Khu E - Lô TPL, Khu Xử Lý Biệt Lập');

-- --------------------------------------------------------
-- 2. BẢNG NGƯỜI DÙNG (users)
-- // Quản lý tài khoản đọc và lưu trực tiếp vào bảng này.
-- // Các cột tài khoản dùng tên tiếng Việt không dấu.
-- // Vai trò production dùng chung một bộ phận Xưởng sản xuất.
-- // Bộ phận kiểm kê phụ trách toàn bộ kho, nên ma_kho để NULL.
-- // Có 10 nhân viên cho 10 kho thường, 6 tài khoản nghiệp vụ và 1 admin. Tất cả đều hoạt động.
-- // Mật khẩu mặc định của tài khoản mẫu là "123".
-- --------------------------------------------------------
CREATE TABLE tai_khoan (
    ma_tai_khoan VARCHAR(20) PRIMARY KEY,
    ten_nhan_vien VARCHAR(100) NOT NULL,
    ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
    mat_khau VARCHAR(255) NOT NULL,
    vai_tro ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'inspector', 'production') NOT NULL DEFAULT 'staff',
    ma_kho VARCHAR(20) NULL,
    dang_hoat_dong TINYINT(1) DEFAULT 1,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ma_kho) REFERENCES danh_muc_kho(ma_kho) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tai_khoan (ma_tai_khoan, ten_nhan_vien, ten_dang_nhap, mat_khau, vai_tro, ma_kho) VALUES
('AD001', 'Quản Trị Viên', 'admin', '202cb962ac59075b964b07152d234b70', 'admin', NULL),
('QL001', 'Trần Quản Lý', 'quanly', '202cb962ac59075b964b07152d234b70', 'manager', NULL),
('NV001', 'Nguyễn Văn An', 'nv01', '202cb962ac59075b964b07152d234b70', 'staff', 'KTP01'),
('NV002', 'Trần Thị Bình', 'nv02', '202cb962ac59075b964b07152d234b70', 'staff', 'KTP02'),
('NV003', 'Lê Minh Cường', 'nv03', '202cb962ac59075b964b07152d234b70', 'staff', 'KTP03'),
('NV004', 'Phạm Thị Dung', 'nv04', '202cb962ac59075b964b07152d234b70', 'staff', 'KTP04'),
('NV005', 'Hoàng Văn Đạt', 'nv05', '202cb962ac59075b964b07152d234b70', 'staff', 'KTP05'),
('NV006', 'Nguyễn Thị Mai', 'nv06', '202cb962ac59075b964b07152d234b70', 'staff', 'KNL01'),
('NV007', 'Vũ Quốc Hùng', 'nv07', '202cb962ac59075b964b07152d234b70', 'staff', 'KNL02'),
('NV008', 'Đặng Thu Hà', 'nv08', '202cb962ac59075b964b07152d234b70', 'staff', 'KNL03'),
('NV009', 'Bùi Quang Huy', 'nv09', '202cb962ac59075b964b07152d234b70', 'staff', 'KNL04'),
('NV010', 'Đỗ Lan Anh', 'nv10', '202cb962ac59075b964b07152d234b70', 'staff', 'KNL05'),
('BGD001', 'Nguyễn Giám Đốc', 'giamdoc', '202cb962ac59075b964b07152d234b70', 'director', NULL),
('KK001', 'Nguyễn Kiểm Kê', 'kiemke', '202cb962ac59075b964b07152d234b70', 'stocktaking', NULL),
('KH001', 'Nguyễn Kế Hoạch', 'kehoach', '202cb962ac59075b964b07152d234b70', 'planner', NULL),
('KD001', 'Bộ phận kiểm định', 'kiemdinh', '$2y$10$4AYcImuln.j9wZi5fegYbueGhAZBcseiO.faZVBGqVp2S9fzkNH7i', 'inspector', NULL),
('XS001', 'Xưởng sản xuất', 'xuong', '$2y$10$2vWZ9rT94HQn8qGLe.8KWeVQ/F/fynHjNuZiy/4WP8JujkYfD2RjK', 'production', NULL);

-- // Kiểm định và đơn mua hàng cũ dùng để đối chiếu.
CREATE TABLE bien_ban_kiem_dinh (
    ma_bien_ban INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nhom_don_hang JSON NOT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_hoan_tat DATETIME DEFAULT NULL,
    ma_phieu_yeu_cau VARCHAR(20) NULL,
    ma_nguoi_lap VARCHAR(20) NULL,
    ket_qua_chung ENUM('dat', 'khong_dat') NULL,
    tinh_trang_chat_luong TEXT NULL,
    FOREIGN KEY (ma_nguoi_lap) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE don_mua_hang (
    ma_don_mua INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_nguoi_lap VARCHAR(20) NOT NULL,
    khoa_ke_hoach CHAR(32) NOT NULL,
    ma_ke_hoach VARCHAR(20) NOT NULL,
    ten_tep VARCHAR(255) NOT NULL,
    dong_yeu_cau JSON NOT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_purchase_order_plan (ma_nguoi_lap, khoa_ke_hoach),
    FOREIGN KEY (ma_nguoi_lap) REFERENCES tai_khoan (ma_tai_khoan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. KẾ HOẠCH SẢN XUẤT VÀ YÊU CẦU NHẬP NGUYÊN LIỆU
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS ke_hoach_san_xuat (
    ma_ke_hoach BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_nguoi_lap VARCHAR(20) NOT NULL,
    ma_bam_noi_dung CHAR(64) NOT NULL,
    ten_tep VARCHAR(255) NOT NULL,
    mat_hang_ke_hoach JSON NOT NULL,
    tong_so_luong DECIMAL(18,6) NOT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_xac_nhan DATETIME NULL,
    UNIQUE KEY uq_production_plan_content (ma_nguoi_lap, ma_bam_noi_dung),
    INDEX idx_production_plan_date (ma_nguoi_lap, ngay_tao),
    FOREIGN KEY (ma_nguoi_lap) REFERENCES tai_khoan (ma_tai_khoan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS yeu_cau_nhap_nguyen_lieu (
    ma_yeu_cau BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_ke_hoach BIGINT UNSIGNED NOT NULL,
    ma_nguyen_lieu VARCHAR(20) NOT NULL,
    ten_nguyen_lieu VARCHAR(150) NOT NULL,
    don_vi_tinh VARCHAR(50) NOT NULL,
    so_luong DECIMAL(18,6) NOT NULL,
    ngay_can DATE NOT NULL,
    ghi_chu TEXT NOT NULL,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- // Trạng thái điều phối nhập nguyên liệu do Quản lý kho cập nhật.
    nha_cung_cap VARCHAR(150) DEFAULT NULL,
    han_su_dung_nhap DATE DEFAULT NULL,
    ma_kho VARCHAR(20) DEFAULT NULL,
    trang_thai ENUM('cho_duyet', 'da_dieu_phoi', 'tu_choi') NOT NULL DEFAULT 'cho_duyet',
    ma_nguoi_duyet VARCHAR(20) DEFAULT NULL,
    thoi_gian_duyet DATETIME DEFAULT NULL,
    ly_do_tu_choi VARCHAR(255) DEFAULT NULL,
    UNIQUE KEY uq_production_stock_material (ma_ke_hoach, ma_nguyen_lieu),
    FOREIGN KEY (ma_kho) REFERENCES danh_muc_kho (ma_kho),
    FOREIGN KEY (ma_nguoi_duyet) REFERENCES tai_khoan (ma_tai_khoan) ON DELETE SET NULL,
    FOREIGN KEY (ma_ke_hoach) REFERENCES ke_hoach_san_xuat (ma_ke_hoach)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- // 10 kế hoạch sản xuất mẫu của tài khoản kehoach (KH001).
-- // Mã hiển thị là KHSX và số thứ tự. Các kế hoạch ban đầu chưa xác nhận.
INSERT INTO ke_hoach_san_xuat (
    ma_ke_hoach, ma_nguoi_lap, ma_bam_noi_dung, ten_tep, mat_hang_ke_hoach, tong_so_luong, ngay_tao
) VALUES
(3, 'KH001', 'd979217a1eeb7af07c9a2691487ed4db93b0d657d430769c7f407fc1e7723791', 'KHSX003-mau.xlsx', '[{"name":"Nước ngọt cola 330ml","qty":1200,"cap":"330ml","unit":"Lon","liters":0.33}]', 1200, '2026-12-03 08:00:00'),
(4, 'KH001', '14fecb93d140bc9be52edc521e04f2b81b355879fa4f7928b45943c5ff2fce21', 'KHSX004-mau.xlsx', '[{"name":"Nước ngọt cola 1,5L","qty":800,"cap":"1,5L","unit":"Chai","liters":1.5}]', 800, '2026-12-03 09:00:00'),
(5, 'KH001', 'af7041c5ab3089453e6536b942a30f2623d4865f223413ac7089f1c3c444a4dc', 'KHSX005-mau.xlsx', '[{"name":"Nước ngọt cam 330ml","qty":1500,"cap":"330ml","unit":"Lon","liters":0.33}]', 1500, '2026-12-03 10:00:00'),
(6, 'KH001', 'c178a4dea81181fd0cde3ca0956d683c8177197feac7ed14ab86815ad699f619', 'KHSX006-mau.xlsx', '[{"name":"Nước ngọt cam 1,5L","qty":950,"cap":"1,5L","unit":"Chai","liters":1.5}]', 950, '2026-12-03 11:00:00'),
(7, 'KH001', '75bb018b7051c6b66f76a62942c56d6e2fea5e3b3767cacb0fe6fa7a6bdf65ae', 'KHSX007-mau.xlsx', '[{"name":"Nước ngọt chanh 330ml","qty":1100,"cap":"330ml","unit":"Lon","liters":0.33}]', 1100, '2026-12-03 12:00:00'),
(8, 'KH001', 'cc117c7e2d62332c16ba5da4028c382a9e9dfdcf28eba17528033e443c919f9f', 'KHSX008-mau.xlsx', '[{"name":"Nước ngọt chanh 1,5L","qty":720,"cap":"1,5L","unit":"Chai","liters":1.5}]', 720, '2026-12-04 08:00:00'),
(9, 'KH001', '4970054e5f07d0bfe2ecce11e5e7614becc53f89a9dda9c5cbd745ea01999420', 'KHSX009-mau.xlsx', '[{"name":"Nước ngọt dâu 330ml","qty":1350,"cap":"330ml","unit":"Lon","liters":0.33}]', 1350, '2026-12-04 09:00:00'),
(10, 'KH001', 'f81a6adf7d773d6e49d677f2a9b2afa79c81fe8f8c3b94b20e4dca1d0aaa6ec3', 'KHSX010-mau.xlsx', '[{"name":"Nước ngọt đào 330ml","qty":1050,"cap":"330ml","unit":"Lon","liters":0.33}]', 1050, '2026-12-04 10:00:00'),
(11, 'KH001', '67206a9a507ea18ba5da8b59f0a3c5b8da852fd55c57165f57159d17708d90cf', 'KHSX011-mau.xlsx', '[{"name":"Nước suối 330ml","qty":1800,"cap":"330ml","unit":"Chai","liters":0.33}]', 1800, '2026-12-04 11:00:00'),
(12, 'KH001', 'c479c0ef1f227d38a3206de1d6f989684d253caed4eb677dfdb512294222396c', 'KHSX012-mau.xlsx', '[{"name":"Nước tinh khiết 500ml","qty":2000,"cap":"500ml","unit":"Chai","liters":0.5}]', 2000, '2026-12-04 12:00:00');

-- // Yêu cầu nhập nguyên liệu mẫu cho màn điều phối kho.
INSERT INTO yeu_cau_nhap_nguyen_lieu (ma_ke_hoach, ma_nguyen_lieu, ten_nguyen_lieu, don_vi_tinh, so_luong, ngay_can, ghi_chu, ngay_tao)
VALUES (3, 'NL013', 'Phôi chai PET 330ml', 'Cái', 100, '2026-12-10', 'Bổ sung cho kế hoạch sản xuất.', '2026-12-04 11:15:00');

-- --------------------------------------------------------
-- BẢNG SỰ CỐ KHO (incidents)
-- --------------------------------------------------------
CREATE TABLE su_co (
    ma_su_co VARCHAR(30) PRIMARY KEY,
    ngay_bao_cao DATE NOT NULL,
    loai_hang VARCHAR(50) NOT NULL DEFAULT 'Thành phẩm',
    ma_lo VARCHAR(50) NOT NULL,
    ten_lo VARCHAR(150) NOT NULL,
    don_vi_tinh VARCHAR(50) NOT NULL,
    ma_kho VARCHAR(20) NOT NULL,
    ten_su_co VARCHAR(100) NOT NULL,
    so_luong_anh_huong INT NOT NULL,
    mo_ta TEXT,
    giai_phap VARCHAR(255) DEFAULT NULL,
    trang_thai ENUM('Chờ duyệt', 'Đang thực hiện', 'Chờ xác nhận', 'Hoàn thành') NOT NULL DEFAULT 'Chờ duyệt',
    ma_nguoi_bao_cao VARCHAR(20) NOT NULL,
    ma_nguoi_xu_ly VARCHAR(20) NULL,
    ghi_chu_xu_ly TEXT NULL,
    ghi_chu_hoan_thanh TEXT NULL,
    ly_do_tu_choi TEXT NULL,
    han_su_dung DATE NULL,
    thao_tac_ton_kho ENUM('none', 'export', 'deduct', 'move') NULL,
    so_luong_da_tru INT NULL,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_affected_quantity CHECK (so_luong_anh_huong > 0),
    FOREIGN KEY (ma_kho) REFERENCES danh_muc_kho(ma_kho),
    FOREIGN KEY (ma_nguoi_bao_cao) REFERENCES tai_khoan(ma_tai_khoan),
    FOREIGN KEY (ma_nguoi_xu_ly) REFERENCES tai_khoan(ma_tai_khoan),
    INDEX idx_incidents_status (trang_thai),
    INDEX idx_incidents_wh_date (ma_kho, ngay_bao_cao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. BẢNG THÔNG BÁO (notifications)
CREATE TABLE thong_bao (
    ma_thong_bao INT AUTO_INCREMENT PRIMARY KEY,
    vai_tro_nhan ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'inspector', 'production') NOT NULL,
    ma_nguoi_nhan VARCHAR(20) NULL,
    ma_su_co VARCHAR(30) NULL,
    tieu_de VARCHAR(200) NOT NULL,
    noi_dung TEXT NOT NULL,
    da_doc TINYINT(1) DEFAULT 0,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ma_su_co) REFERENCES su_co(ma_su_co) ON DELETE CASCADE,
    FOREIGN KEY (ma_nguoi_nhan) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE CASCADE,
    INDEX idx_notif_recipient (vai_tro_nhan, ma_nguoi_nhan, da_doc)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- PHÂN HỆ QUẢN LÝ XUẤT KHO & TỒN KHO HÀNG HÓA
-- ========================================================

-- 4.5. BẢNG NHÂN VIÊN QUẢN LÝ KHO (NHANVIENQUANLYKHO)
CREATE TABLE IF NOT EXISTS nhan_vien_quan_ly_kho (
    MaNhanVien VARCHAR(20) PRIMARY KEY,
    TenNhanVien VARCHAR(100) NOT NULL,
    HoTen VARCHAR(100) NOT NULL,
    SoDienThoai VARCHAR(20) NULL,
    ThuDienTu VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO nhan_vien_quan_ly_kho (MaNhanVien, TenNhanVien, HoTen) VALUES
('NV001', 'Nguyễn Văn An', 'Nguyễn Văn An'),
('NV002', 'Trần Thị Bình', 'Trần Thị Bình'),
('NV003', 'Lê Minh Cường', 'Lê Minh Cường'),
('NV004', 'Phạm Thị Dung', 'Phạm Thị Dung'),
('NV005', 'Hoàng Văn Đạt', 'Hoàng Văn Đạt'),
('NV006', 'Nguyễn Thị Mai', 'Nguyễn Thị Mai'),
('NV007', 'Vũ Quốc Hùng', 'Vũ Quốc Hùng'),
('NV008', 'Đặng Thu Hà', 'Đặng Thu Hà'),
('NV009', 'Bùi Quang Huy', 'Bùi Quang Huy'),
('NV010', 'Đỗ Lan Anh', 'Đỗ Lan Anh')
ON DUPLICATE KEY UPDATE TenNhanVien = VALUES(TenNhanVien), HoTen = VALUES(HoTen);

-- 5. BẢNG KHO (KHO)
-- // Quản lý danh sách kho lưu khu vực, sức chứa, trạng thái và người phụ trách trong KHO.
-- // Người phụ trách chọn từ các tài khoản nhân viên đang hoạt động. Quyền tác nghiệp vẫn lấy từ tai_khoan.ma_kho.
CREATE TABLE IF NOT EXISTS kho (
    MaKho VARCHAR(20) PRIMARY KEY,
    TenKho VARCHAR(100) NOT NULL,
    LoaiKho VARCHAR(50) NOT NULL DEFAULT 'Kho thành phẩm',
    KhuVuc VARCHAR(100) DEFAULT NULL,
    SucChua INT DEFAULT 0,
    NhanVienPhuTrach VARCHAR(20) DEFAULT NULL,
    TrangThaiKho VARCHAR(50) NOT NULL DEFAULT 'Hoạt động',
    TrangThai VARCHAR(50) NOT NULL DEFAULT 'Hoạt động',
    SoLuongKho INT DEFAULT 0,
    DiaChi VARCHAR(200) DEFAULT NULL,
    FOREIGN KEY (MaKho) REFERENCES danh_muc_kho(ma_kho) ON DELETE RESTRICT,
    FOREIGN KEY (NhanVienPhuTrach) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO kho (MaKho, TenKho, LoaiKho, KhuVuc, SucChua, NhanVienPhuTrach, TrangThaiKho, TrangThai, DiaChi) VALUES
('KTP01', 'Kho Thành Phẩm 1', 'Kho thành phẩm', 'Khu A', 5000, 'NV001', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP1, Cụm Kho Công Nghiệp'),
('KTP02', 'Kho Thành Phẩm 2', 'Kho thành phẩm', 'Khu B', 4000, 'NV002', 'Hoạt động', 'Hoạt động', 'Khu B - Lô TP2, Cụm Kho Công Nghiệp'),
('KTP03', 'Kho Thành Phẩm 3', 'Kho thành phẩm', 'Khu A', 30000, 'NV003', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP3, Cụm Kho Công Nghiệp'),
('KTP04', 'Kho Thành Phẩm 4', 'Kho thành phẩm', 'Khu A', 5000, 'NV004', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP4, Cụm Kho Công Nghiệp'),
('KTP05', 'Kho Thành Phẩm 5', 'Kho thành phẩm', 'Khu A', 5000, 'NV005', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP5, Cụm Kho Công Nghiệp'),
('KNL01', 'Kho Nguyên Liệu 1', 'Kho nguyên liệu', 'Khu C', 6000, 'NV006', 'Hoạt động', 'Hoạt động', 'Khu C - Lô NL1, Cụm Kho Công Nghiệp'),
('KNL02', 'Kho Nguyên Liệu 2', 'Kho nguyên liệu', 'Khu D', 4500, 'NV007', 'Hoạt động', 'Hoạt động', 'Khu D - Lô NL2, Cụm Kho Công Nghiệp'),
('KNL03', 'Kho Nguyên Liệu 3', 'Kho nguyên liệu', 'Khu C', 5000, 'NV008', 'Hoạt động', 'Hoạt động', 'Khu C - Lô NL3, Cụm Kho Công Nghiệp'),
('KNL04', 'Kho Nguyên Liệu 4', 'Kho nguyên liệu', 'Khu D', 30000, 'NV009', 'Hoạt động', 'Hoạt động', 'Khu D - Lô NL4, Cụm Kho Công Nghiệp'),
('KNL05', 'Kho Nguyên Liệu 5', 'Kho nguyên liệu', 'Khu A', 3000, 'NV010', 'Hoạt động', 'Hoạt động', 'Khu A - Lô NL5, Cụm Kho Công Nghiệp'),
('KTPL01', 'Kho Thành Phẩm Lỗi 1', 'Kho thành phẩm lỗi', 'Khu E', 2000, 'NV001', 'Ngừng hoạt động', 'Ngừng hoạt động', 'Khu E - Lô TPL, Khu Xử Lý Biệt Lập')
ON DUPLICATE KEY UPDATE
    TenKho = VALUES(TenKho),
    LoaiKho = VALUES(LoaiKho),
    KhuVuc = VALUES(KhuVuc),
    SucChua = VALUES(SucChua),
    NhanVienPhuTrach = VALUES(NhanVienPhuTrach),
    TrangThaiKho = VALUES(TrangThaiKho),
    TrangThai = VALUES(TrangThai),
    DiaChi = VALUES(DiaChi);

-- 6. BẢNG HÀNG HÓA (HANGHOA)
-- // Mỗi mã hàng dùng tên riêng trong danh mục. Các lô và kho dùng lại cùng mã hàng.
CREATE TABLE IF NOT EXISTS hang_hoa (
    MaHangHoa VARCHAR(20) PRIMARY KEY,
    TenHangHoa VARCHAR(150) NOT NULL,
    DonViTinh VARCHAR(50) NOT NULL,
    LoaiHang VARCHAR(50) NOT NULL DEFAULT 'Thành phẩm',
    DungTich VARCHAR(30) NULL,
    DangKinhDoanh TINYINT(1) NOT NULL DEFAULT 1,
    TonToiThieu INT NOT NULL DEFAULT 600,
    TonToiDa INT NOT NULL DEFAULT 1300,
    UNIQUE KEY uq_hanghoa_ten (TenHangHoa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO hang_hoa (MaHangHoa, TenHangHoa, DonViTinh, LoaiHang, TonToiThieu, TonToiDa) VALUES
('NL001', 'Nước nguồn', 'm³', 'Nguyên liệu', 600, 1300),
('NL002', 'Nước tinh khiết', 'm³', 'Nguyên liệu', 600, 1300),
('NL003', 'Đường tinh luyện', 'Kg', 'Nguyên liệu', 600, 1300),
('NL004', 'Đường fructose', 'Kg', 'Nguyên liệu', 600, 1300),
('NL005', 'Hương liệu cam', 'Lít', 'Nguyên liệu', 600, 1300),
('NL006', 'Hương liệu chanh', 'Lít', 'Nguyên liệu', 600, 1300),
('NL007', 'Hương liệu dâu', 'Lít', 'Nguyên liệu', 600, 1300),
('NL008', 'Hương liệu đào', 'Lít', 'Nguyên liệu', 600, 1300),
('NL009', 'Hương liệu cola', 'Lít', 'Nguyên liệu', 600, 1300),
('NL010', 'Axit citric', 'Kg', 'Nguyên liệu', 600, 1300),
('NL011', 'Khí CO₂ thực phẩm', 'Kg', 'Nguyên liệu', 600, 1300),
('NL012', 'Muối khoáng thực phẩm', 'Kg', 'Nguyên liệu', 600, 1300),
('NL013', 'Phôi chai PET 330ml', 'Cái', 'Nguyên liệu', 600, 1300),
('NL014', 'Phôi chai PET 500ml', 'Cái', 'Nguyên liệu', 600, 1300),
('NL015', 'Phôi chai PET 1,5L', 'Cái', 'Nguyên liệu', 600, 1300),
('NL016', 'Nắp chai nhựa', 'Cái', 'Nguyên liệu', 600, 1300),
('NL017', 'Nhãn chai nước tinh khiết', 'Cái', 'Nguyên liệu', 600, 1300),
('NL018', 'Nhãn chai nước ngọt', 'Cái', 'Nguyên liệu', 600, 1300),
('NL019', 'Thùng carton', 'Cái', 'Nguyên liệu', 600, 1300),
('NL020', 'Màng co đóng gói', 'Cuộn', 'Nguyên liệu', 600, 1300),
('TP001', 'Nước ngọt cola 330ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP002', 'Nước ngọt cola 1,5L', 'Thùng', 'Thành phẩm', 600, 1300),
('TP003', 'Nước ngọt cam 330ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP004', 'Nước ngọt cam 1,5L', 'Thùng', 'Thành phẩm', 600, 1300),
('TP005', 'Nước ngọt chanh 330ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP006', 'Nước ngọt chanh 1,5L', 'Thùng', 'Thành phẩm', 600, 1300),
('TP007', 'Nước ngọt dâu 330ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP008', 'Nước ngọt đào 330ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP009', 'Nước suối 330ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP010', 'Nước suối 500ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP011', 'Nước suối 1,5L', 'Thùng', 'Thành phẩm', 600, 1300),
('TP012', 'Nước suối bình 5L', 'Thùng', 'Thành phẩm', 600, 1300),
('TP013', 'Nước tinh khiết 500ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP014', 'Nước tinh khiết 1,5L', 'Thùng', 'Thành phẩm', 600, 1300),
('TP015', 'Nước tinh khiết bình 19L', 'Bình', 'Thành phẩm', 600, 1300),
('TP016', 'Nước khoáng có ga 330ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP017', 'Trà xanh 455ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP018', 'Trà chanh 455ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP019', 'Nước tăng lực 250ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP020', 'Nước điện giải 500ml', 'Thùng', 'Thành phẩm', 600, 1300),
('TP101', 'Nước tinh khiết đóng chai 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP102', 'Nước tinh khiết đóng chai 350ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP103', 'Nước tinh khiết đóng chai 1.5L', 'Chai', 'Thành phẩm', 600, 1300),
('NL104', 'Phôi chai PET 500ml cổ rộng', 'Cái', 'Nguyên liệu', 600, 1300),
('TP105', 'Nước khoáng thiên nhiên 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP106', 'Nước tinh khiết bình 19L có vòi', 'Bình', 'Thành phẩm', 600, 1300),
('TP107', 'Nước khoáng đóng chai 350ml', 'Chai', 'Thành phẩm', 600, 1300),
('NL201', 'Phôi chai PET 1,5L chịu áp', 'Cái', 'Nguyên liệu', 600, 1300),
('NL202', 'Nắp chai nhựa HDPE', 'Cái', 'Nguyên liệu', 600, 1300),
('NL203', 'Nhãn màng co chai 500ml', 'Cuộn', 'Nguyên liệu', 600, 1300),
('NL204', 'Thùng carton 24 chai 500ml', 'Thùng', 'Nguyên liệu', 600, 1300),
('NL205', 'Màng co lốc 6 chai', 'Cuộn', 'Nguyên liệu', 600, 1300),
('NL206', 'Lõi lọc tinh RO 20 inch', 'Cái', 'Nguyên liệu', 600, 1300),
('TP201', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP202', 'Nước Dasani 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP203', 'Nước La Vie 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP204', 'Nước Vĩnh Hảo 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP205', 'Nước Satori 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP207', 'Nước Sapuwa 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP208', 'Nước i-on Life 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('TP209', 'Nước Bidrico 500ml', 'Chai', 'Thành phẩm', 600, 1300);

-- ========================================================
-- // LẬP YÊU CẦU NHẬP KHO THÀNH PHẨM — XƯỞNG SẢN XUẤT
-- // Lô ở xưởng và yêu cầu chờ duyệt được lưu riêng, chưa ghi vào tồn kho.
-- ========================================================
CREATE TABLE IF NOT EXISTS lo_thanh_pham_xuong (
    ma_lo BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_hang_hoa VARCHAR(20) NOT NULL,
    ngay_san_xuat DATE NOT NULL,
    han_su_dung DATE NOT NULL,
    san_luong INT UNSIGNED NOT NULL,
    FOREIGN KEY (ma_hang_hoa) REFERENCES hang_hoa (MaHangHoa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS yeu_cau_nhap_thanh_pham (
    ma_yeu_cau BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_nguoi_lap VARCHAR(20) NOT NULL,
    ma_kho VARCHAR(20) NOT NULL,
    ngay_yeu_cau DATE NOT NULL,
    gio_yeu_cau TIME DEFAULT NULL,
    trang_thai ENUM('cho_duyet', 'da_dieu_phoi', 'tu_choi') NOT NULL DEFAULT 'cho_duyet',
    ma_nguoi_duyet VARCHAR(20) DEFAULT NULL,
    thoi_gian_duyet DATETIME DEFAULT NULL,
    ly_do_tu_choi VARCHAR(255) DEFAULT NULL,
    ghi_chu VARCHAR(255) DEFAULT NULL,
    khoa_gui CHAR(32) NOT NULL,
    UNIQUE KEY uq_yeu_cau_nhap_lan_gui (ma_nguoi_lap, khoa_gui),
    INDEX idx_yeu_cau_nhap_ngay (ngay_yeu_cau, ma_yeu_cau),
    FOREIGN KEY (ma_nguoi_lap) REFERENCES tai_khoan (ma_tai_khoan),
    FOREIGN KEY (ma_nguoi_duyet) REFERENCES tai_khoan (ma_tai_khoan) ON DELETE SET NULL,
    FOREIGN KEY (ma_kho) REFERENCES danh_muc_kho (ma_kho)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chi_tiet_yeu_cau_nhap_thanh_pham (
    ma_yeu_cau BIGINT UNSIGNED NOT NULL,
    ma_lo BIGINT UNSIGNED NOT NULL,
    thu_tu SMALLINT UNSIGNED NOT NULL,
    so_luong INT UNSIGNED NOT NULL,
    PRIMARY KEY (ma_yeu_cau, ma_lo),
    INDEX idx_yeu_cau_nhap_lo (ma_lo),
    FOREIGN KEY (ma_yeu_cau) REFERENCES yeu_cau_nhap_thanh_pham (ma_yeu_cau),
    FOREIGN KEY (ma_lo) REFERENCES lo_thanh_pham_xuong (ma_lo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- // Lô và yêu cầu mẫu dùng mã thành phẩm và kho có trong danh mục.
INSERT INTO lo_thanh_pham_xuong (ma_lo, ma_hang_hoa, ngay_san_xuat, han_su_dung, san_luong) VALUES
(1, 'TP001', '2026-11-27', '2027-05-27', 600),
(2, 'TP003', '2026-11-28', '2027-05-28', 450),
(3, 'TP005', '2026-11-29', '2027-05-29', 700),
(4, 'TP009', '2026-11-30', '2027-05-30', 500),
(5, 'TP013', '2026-12-01', '2027-06-01', 800),
(6, 'TP007', '2026-12-02', '2027-06-02', 400);

INSERT INTO yeu_cau_nhap_thanh_pham (
    ma_yeu_cau, ma_nguoi_lap, ma_kho, ngay_yeu_cau, gio_yeu_cau, trang_thai, khoa_gui,
    ma_nguoi_duyet, thoi_gian_duyet, ly_do_tu_choi, ghi_chu
) VALUES
(1, 'XS001', 'KTP01', '2026-12-01', '16:30:00', 'da_dieu_phoi', '00000000000000000000000000000001', 'QL001', '2026-12-01 17:05:00', NULL, 'Nhập thành phẩm cuối ca.'),
(2, 'XS001', 'KTP02', '2026-12-02', '15:20:00', 'tu_choi', '00000000000000000000000000000002', 'QL001', '2026-12-02 16:00:00', 'Kho chưa có vị trí trống cho lô này.', NULL),
(3, 'XS001', 'KTP03', '2026-12-03', '17:00:00', 'cho_duyet', '00000000000000000000000000000003', NULL, NULL, NULL, NULL);

INSERT INTO chi_tiet_yeu_cau_nhap_thanh_pham (ma_yeu_cau, ma_lo, thu_tu, so_luong) VALUES
(1, 1, 1, 200), (1, 2, 2, 150), (2, 3, 1, 300), (3, 4, 1, 100), (3, 6, 2, 100);

-- ========================================================
-- // LẬP PHIẾU NHẬP KHO VÀ XEM PHIẾU NHẬP KHO
-- // Chi tiết lưu tên kho, tên hàng và đơn vị tại thời điểm lập phiếu.
-- ========================================================
CREATE TABLE IF NOT EXISTS phieu_nhap_kho (
    ma_phieu_nhap VARCHAR(20) PRIMARY KEY,
    ma_phieu_yeu_cau VARCHAR(20) NOT NULL,
    ngay_lap DATE NOT NULL,
    ngay_nhap DATE NOT NULL,
    ten_nguoi_lap VARCHAR(100) NOT NULL,
    bo_phan_gui VARCHAR(100) NOT NULL,
    nguon_nhap VARCHAR(150) NOT NULL,
    trang_thai ENUM('completed', 'partial') NOT NULL,
    ly_do_nhap_thieu VARCHAR(255) DEFAULT NULL,
    INDEX idx_stock_receipts_received (ngay_nhap, ma_phieu_nhap),
    INDEX idx_stock_receipts_created (ngay_lap, ma_phieu_nhap),
    INDEX idx_stock_receipts_request (ma_phieu_yeu_cau, ma_phieu_nhap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bo_dem_ma_phieu_nhap_kho (
    khoa TINYINT UNSIGNED PRIMARY KEY,
    so_tiep_theo BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chi_tiet_phieu_nhap_kho (
    ma_phieu_nhap VARCHAR(20) NOT NULL,
    so_thu_tu SMALLINT UNSIGNED NOT NULL,
    ma_kho VARCHAR(20) NOT NULL,
    ten_kho VARCHAR(100) NOT NULL,
    ma_hang_hoa VARCHAR(20) NOT NULL,
    ten_hang_hoa VARCHAR(150) NOT NULL,
    don_vi_tinh VARCHAR(50) NOT NULL,
    ma_lo VARCHAR(30) DEFAULT NULL,
    so_luong_yeu_cau DECIMAL(18,6) UNSIGNED NOT NULL,
    so_luong_thuc_nhan DECIMAL(18,6) UNSIGNED NOT NULL,
    ma_ke VARCHAR(20) DEFAULT NULL,
    ly_do_nhap_thieu TEXT DEFAULT NULL,
    PRIMARY KEY (ma_phieu_nhap, so_thu_tu),
    INDEX idx_stock_receipt_lines_warehouse (ma_kho, ma_phieu_nhap),
    FOREIGN KEY (ma_phieu_nhap) REFERENCES phieu_nhap_kho (ma_phieu_nhap) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- // KIỂM ĐỊNH THEO LÔ — nối biên bản với đúng dòng phiếu nhập đã tiếp nhận.
CREATE TABLE chi_tiet_bien_ban_kiem_dinh (
    ma_bien_ban INT UNSIGNED NOT NULL,
    ma_phieu_nhap VARCHAR(20) NOT NULL,
    so_thu_tu SMALLINT UNSIGNED NOT NULL,
    ma_lo VARCHAR(30) NOT NULL,
    ket_qua ENUM('dat', 'khong_dat') NOT NULL,
    ghi_chu TEXT NULL,
    PRIMARY KEY (ma_phieu_nhap, so_thu_tu),
    UNIQUE KEY uq_kiem_dinh_ma_lo (ma_lo),
    INDEX idx_kiem_dinh_bien_ban (ma_bien_ban),
    FOREIGN KEY (ma_bien_ban) REFERENCES bien_ban_kiem_dinh(ma_bien_ban) ON DELETE RESTRICT,
    FOREIGN KEY (ma_phieu_nhap, so_thu_tu) REFERENCES chi_tiet_phieu_nhap_kho(ma_phieu_nhap, so_thu_tu) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 7. BẢNG KỆ LƯU TRỮ (KELUUTRU)
CREATE TABLE IF NOT EXISTS danh_muc_ke_luu_tru (
    MaKe VARCHAR(20) PRIMARY KEY,
    TenKe VARCHAR(100) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    ViTri VARCHAR(100),
    FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO danh_muc_ke_luu_tru (MaKe, TenKe, MaKho, ViTri) VALUES
('KE001', 'Kệ A1 - Tầng 1', 'KTP01', 'Khu A Dãy 1'),
('KE002', 'Kệ A2 - Tầng 2', 'KTP01', 'Khu A Dãy 2'),
('KE003', 'Kệ B1 - Tầng 1', 'KTP01', 'Khu B Dãy 1')
ON DUPLICATE KEY UPDATE TenKe = VALUES(TenKe);

-- 8. BẢNG LÔ HÀNG (LOHANG)
CREATE TABLE IF NOT EXISTS lo_hang (
    MaLo VARCHAR(30) PRIMARY KEY,
    MaHangHoa VARCHAR(20) NOT NULL,
    NgayNhap DATETIME NOT NULL,
    NgaySanXuat DATE NULL,
    HanSuDung DATE NOT NULL,
    SoLuongTon INT NOT NULL DEFAULT 0,
    MaKho VARCHAR(20) NOT NULL,
    ma_kho_nguon VARCHAR(20) NULL,
    MaKe VARCHAR(20) NULL,
    FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT,
    FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE CASCADE,
    FOREIGN KEY (ma_kho_nguon) REFERENCES danh_muc_kho(ma_kho) ON DELETE SET NULL,
    FOREIGN KEY (MaKe) REFERENCES danh_muc_ke_luu_tru(MaKe) ON DELETE SET NULL,
    INDEX idx_lohang_kho_nguon (ma_kho_nguon, MaKho, MaHangHoa),
    INDEX idx_lohang_fefo (MaHangHoa, MaKho, HanSuDung, NgayNhap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, MaKe) VALUES
('LTP001', 'TP101', '2026-09-01 08:00:00', NULL, '2027-03-01', 0, 'KTP01', 'KE001'),
('LTP002', 'TP102', '2026-09-15 08:00:00', NULL, '2027-04-01', 0, 'KTP01', 'KE002'),
('LTP003', 'TP103', '2026-09-25 08:00:00', NULL, '2027-06-01', 0, 'KTP01', 'KE003'),
('LTP004', 'TP101', '2026-09-10 09:00:00', NULL, '2027-05-01', 0, 'KTP01', 'KE001'),
('LTP005', 'TP102', '2026-09-20 10:00:00', NULL, '2027-07-01', 0, 'KTP01', 'KE002'),
('LTP006', 'TP102', '2026-09-22 08:00:00', NULL, '2027-08-01', 0, 'KTP01', 'KE002'),
('LTP007', 'TP103', '2026-09-28 09:00:00', NULL, '2027-09-01', 0, 'KTP01', 'KE003'),
('LNL001', 'NL201', '2026-09-15 08:30:00', NULL, '2027-10-15', 0, 'KNL01', NULL),
('LNL002', 'NL202', '2026-09-18 09:15:00', NULL, '2027-09-20', 0, 'KNL01', NULL),
('LNL003', 'NL203', '2026-09-20 10:00:00', NULL, '2027-11-01', 0, 'KNL01', NULL),
('LNL101', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 296 DAY), 800, 'KNL01', NULL),
('LNL102', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 94 DAY), 600, 'KNL01', NULL),
('LNL103', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 143 DAY), 1450, 'KNL01', NULL),
('LNL104', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 210 DAY), 1150, 'KNL01', NULL),
('LNL105', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 9 DAY), 950, 'KNL01', NULL),
('LNL106', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 455 DAY), 900, 'KNL01', NULL),
('LNL107', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 98 DAY), 1150, 'KNL01', NULL),
('LNL108', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 72 DAY), 900, 'KNL01', NULL),
('LNL109', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 122 DAY), 1000, 'KNL01', NULL),
('LNL110', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 1050, 'KNL01', NULL),
('LNL111', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 49 DAY), 850, 'KNL01', NULL),
('LNL112', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 314 DAY), 900, 'KNL01', NULL),
('LNL113', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 432 DAY), 600, 'KNL01', NULL),
('LNL114', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 544 DAY), 1000, 'KNL01', NULL),
('LNL115', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 87 DAY), 950, 'KNL01', NULL),
('LNL116', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 296 DAY), 1350, 'KNL01', NULL),
('LNL117', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 9 DAY), 1050, 'KNL01', NULL),
('LNL118', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 519 DAY), 1100, 'KNL01', NULL),
('LNL119', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 569 DAY), 800, 'KNL01', NULL),
('LNL120', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 560 DAY), 950, 'KNL01', NULL),
('LNL201', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 292 DAY), 1200, 'KNL02', NULL),
('LNL202', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 571 DAY), 550, 'KNL02', NULL),
('LNL203', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 251 DAY), 1450, 'KNL02', NULL),
('LNL204', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 569 DAY), 1050, 'KNL02', NULL),
('LNL205', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 13 DAY), 800, 'KNL02', NULL),
('LNL206', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 244 DAY), 950, 'KNL02', NULL),
('LNL207', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 332 DAY), 1000, 'KNL02', NULL),
('LNL208', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 289 DAY), 1100, 'KNL02', NULL),
('LNL209', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 62 DAY), 1100, 'KNL02', NULL),
('LNL210', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 1100, 'KNL02', NULL),
('LNL211', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 384 DAY), 900, 'KNL02', NULL),
('LNL212', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 397 DAY), 1050, 'KNL02', NULL),
('LNL213', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 429 DAY), 550, 'KNL02', NULL),
('LNL214', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 462 DAY), 1100, 'KNL02', NULL),
('LNL215', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 149 DAY), 1050, 'KNL02', NULL),
('LNL216', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 228 DAY), 1400, 'KNL02', NULL),
('LNL217', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 13 DAY), 1100, 'KNL02', NULL),
('LNL218', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 496 DAY), 1100, 'KNL02', NULL),
('LNL219', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 357 DAY), 1050, 'KNL02', NULL),
('LNL220', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 157 DAY), 700, 'KNL02', NULL),
('LNL301', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 61 DAY), 1200, 'KNL03', NULL),
('LNL302', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 193 DAY), 550, 'KNL03', NULL),
('LNL303', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 221 DAY), 1300, 'KNL03', NULL),
('LNL304', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 457 DAY), 1100, 'KNL03', NULL),
('LNL305', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 17 DAY), 1000, 'KNL03', NULL),
('LNL306', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 128 DAY), 1000, 'KNL03', NULL),
('LNL307', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 500 DAY), 1050, 'KNL03', NULL),
('LNL308', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 103 DAY), 1350, 'KNL03', NULL),
('LNL309', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 216 DAY), 850, 'KNL03', NULL),
('LNL310', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 900, 'KNL03', NULL),
('LNL311', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 270 DAY), 1100, 'KNL03', NULL),
('LNL312', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 619 DAY), 850, 'KNL03', NULL),
('LNL313', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 618 DAY), 550, 'KNL03', NULL),
('LNL314', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 75 DAY), 1050, 'KNL03', NULL),
('LNL315', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 404 DAY), 1100, 'KNL03', NULL),
('LNL316', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 165 DAY), 1350, 'KNL03', NULL),
('LNL317', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 17 DAY), 850, 'KNL03', NULL),
('LNL318', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 55 DAY), 1150, 'KNL03', NULL),
('LNL319', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 566 DAY), 950, 'KNL03', NULL),
('LNL320', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 412 DAY), 950, 'KNL03', NULL),
('LNL401', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 594 DAY), 1100, 'KNL04', NULL),
('LNL402', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 565 DAY), 500, 'KNL04', NULL),
('LNL403', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 554 DAY), 1450, 'KNL04', NULL),
('LNL404', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 207 DAY), 1350, 'KNL04', NULL),
('LNL405', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 900, 'KNL04', NULL),
('LNL406', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 616 DAY), 1050, 'KNL04', NULL),
('LNL407', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 135 DAY), 950, 'KNL04', NULL),
('LNL408', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 125 DAY), 700, 'KNL04', NULL),
('LNL409', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 92 DAY), 1050, 'KNL04', NULL),
('LNL410', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 23 DAY), 1000, 'KNL04', NULL),
('LNL411', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 414 DAY), 1200, 'KNL04', NULL),
('LNL412', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 243 DAY), 1100, 'KNL04', NULL),
('LNL413', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 421 DAY), 550, 'KNL04', NULL),
('LNL414', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 99 DAY), 1050, 'KNL04', NULL),
('LNL415', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 501 DAY), 950, 'KNL04', NULL),
('LNL416', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 453 DAY), 1350, 'KNL04', NULL),
('LNL417', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 1100, 'KNL04', NULL),
('LNL418', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 452 DAY), 1100, 'KNL04', NULL),
('LNL419', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 227 DAY), 1050, 'KNL04', NULL),
('LNL420', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 557 DAY), 950, 'KNL04', NULL),
('LNL501', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 491 DAY), 800, 'KNL05', NULL),
('LNL502', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 154 DAY), 500, 'KNL05', NULL),
('LNL503', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 611 DAY), 1400, 'KNL05', NULL),
('LNL504', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 258 DAY), 1200, 'KNL05', NULL),
('LNL505', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 1150, 'KNL05', NULL),
('LNL506', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 351 DAY), 1150, 'KNL05', NULL),
('LNL507', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 393 DAY), 1150, 'KNL05', NULL),
('LNL508', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 168 DAY), 1150, 'KNL05', NULL),
('LNL509', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 91 DAY), 950, 'KNL05', NULL),
('LNL510', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 28 DAY), 1050, 'KNL05', NULL),
('LNL511', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 536 DAY), 1100, 'KNL05', NULL),
('LNL512', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 159 DAY), 950, 'KNL05', NULL),
('LNL513', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 366 DAY), 500, 'KNL05', NULL),
('LNL514', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 423 DAY), 950, 'KNL05', NULL),
('LNL515', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 94 DAY), 1000, 'KNL05', NULL),
('LNL516', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 607 DAY), 1300, 'KNL05', NULL),
('LNL517', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 950, 'KNL05', NULL),
('LNL518', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 564 DAY), 1000, 'KNL05', NULL),
('LNL519', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 147 DAY), 750, 'KNL05', NULL),
('LNL520', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 175 DAY), 800, 'KNL05', NULL),
('LTP101', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 114 DAY), DATE_ADD(CURDATE(), INTERVAL 251 DAY), 500, 'KTP01', 'KE001'),
('LTP102', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 256 DAY), DATE_ADD(CURDATE(), INTERVAL 109 DAY), 800, 'KTP01', 'KE002'),
('LTP103', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 137 DAY), DATE_ADD(CURDATE(), INTERVAL 228 DAY), 1200, 'KTP01', 'KE003'),
('LTP104', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 263 DAY), DATE_ADD(CURDATE(), INTERVAL 102 DAY), 1350, 'KTP01', 'KE001'),
('LTP105', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 228 DAY), DATE_ADD(CURDATE(), INTERVAL 137 DAY), 800, 'KTP01', 'KE002'),
('LTP106', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 356 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), 850, 'KTP01', 'KE003'),
('LTP107', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 256 DAY), DATE_ADD(CURDATE(), INTERVAL 109 DAY), 1100, 'KTP01', 'KE001'),
('LTP108', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 256 DAY), DATE_ADD(CURDATE(), INTERVAL 109 DAY), 1050, 'KTP01', 'KE002'),
('LTP109', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 36 DAY), DATE_ADD(CURDATE(), INTERVAL 329 DAY), 850, 'KTP01', 'KE003'),
('LTP110', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 230 DAY), DATE_ADD(CURDATE(), INTERVAL 135 DAY), 1000, 'KTP01', 'KE001'),
('LTP111', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 373 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), 1150, 'KTP01', 'KE002'),
('LTP112', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 82 DAY), DATE_ADD(CURDATE(), INTERVAL 283 DAY), 600, 'KTP01', 'KE003'),
('LTP113', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 187 DAY), DATE_ADD(CURDATE(), INTERVAL 178 DAY), 1350, 'KTP01', 'KE001'),
('LTP114', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 219 DAY), DATE_ADD(CURDATE(), INTERVAL 146 DAY), 1050, 'KTP01', 'KE002'),
('LTP115', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 107 DAY), DATE_ADD(CURDATE(), INTERVAL 258 DAY), 550, 'KTP01', 'KE003'),
('LTP116', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 180 DAY), DATE_ADD(CURDATE(), INTERVAL 185 DAY), 850, 'KTP01', 'KE001'),
('LTP117', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 149 DAY), DATE_ADD(CURDATE(), INTERVAL 216 DAY), 850, 'KTP01', 'KE002'),
('LTP118', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 356 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), 800, 'KTP01', 'KE003'),
('LTP119', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 78 DAY), DATE_ADD(CURDATE(), INTERVAL 287 DAY), 800, 'KTP01', 'KE001'),
('LTP120', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 29 DAY), DATE_ADD(CURDATE(), INTERVAL 336 DAY), 1000, 'KTP01', 'KE002'),
('LTP201', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 94 DAY), DATE_ADD(CURDATE(), INTERVAL 271 DAY), 550, 'KTP02', NULL),
('LTP202', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 271 DAY), DATE_ADD(CURDATE(), INTERVAL 94 DAY), 1000, 'KTP02', NULL),
('LTP203', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 195 DAY), DATE_ADD(CURDATE(), INTERVAL 170 DAY), 950, 'KTP02', NULL),
('LTP204', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 235 DAY), DATE_ADD(CURDATE(), INTERVAL 130 DAY), 1500, 'KTP02', NULL),
('LTP205', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 188 DAY), DATE_ADD(CURDATE(), INTERVAL 177 DAY), 750, 'KTP02', NULL),
('LTP206', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 351 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 900, 'KTP02', NULL),
('LTP207', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 141 DAY), DATE_ADD(CURDATE(), INTERVAL 224 DAY), 900, 'KTP02', NULL),
('LTP208', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 130 DAY), DATE_ADD(CURDATE(), INTERVAL 235 DAY), 900, 'KTP02', NULL),
('LTP209', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 150 DAY), DATE_ADD(CURDATE(), INTERVAL 215 DAY), 850, 'KTP02', NULL),
('LTP210', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 214 DAY), DATE_ADD(CURDATE(), INTERVAL 151 DAY), 750, 'KTP02', NULL),
('LTP211', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 377 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 750, 'KTP02', NULL),
('LTP212', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 93 DAY), DATE_ADD(CURDATE(), INTERVAL 272 DAY), 1000, 'KTP02', NULL),
('LTP213', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 76 DAY), DATE_ADD(CURDATE(), INTERVAL 289 DAY), 1400, 'KTP02', NULL),
('LTP214', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 248 DAY), DATE_ADD(CURDATE(), INTERVAL 117 DAY), 1200, 'KTP02', NULL),
('LTP215', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 52 DAY), DATE_ADD(CURDATE(), INTERVAL 313 DAY), 500, 'KTP02', NULL),
('LTP216', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 247 DAY), DATE_ADD(CURDATE(), INTERVAL 118 DAY), 1300, 'KTP02', NULL),
('LTP217', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 254 DAY), DATE_ADD(CURDATE(), INTERVAL 111 DAY), 1000, 'KTP02', NULL),
('LTP218', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 351 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 800, 'KTP02', NULL),
('LTP219', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 99 DAY), DATE_ADD(CURDATE(), INTERVAL 266 DAY), 1050, 'KTP02', NULL),
('LTP220', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 209 DAY), DATE_ADD(CURDATE(), INTERVAL 156 DAY), 1250, 'KTP02', NULL),
('LTP301', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 196 DAY), DATE_ADD(CURDATE(), INTERVAL 169 DAY), 600, 'KTP03', NULL),
('LTP302', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 257 DAY), DATE_ADD(CURDATE(), INTERVAL 108 DAY), 750, 'KTP03', NULL),
('LTP303', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 266 DAY), DATE_ADD(CURDATE(), INTERVAL 99 DAY), 1150, 'KTP03', NULL),
('LTP304', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 115 DAY), DATE_ADD(CURDATE(), INTERVAL 250 DAY), 1450, 'KTP03', NULL),
('LTP305', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 259 DAY), DATE_ADD(CURDATE(), INTERVAL 106 DAY), 1050, 'KTP03', NULL),
('LTP306', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 346 DAY), DATE_ADD(CURDATE(), INTERVAL 19 DAY), 1150, 'KTP03', NULL),
('LTP307', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 161 DAY), DATE_ADD(CURDATE(), INTERVAL 204 DAY), 1100, 'KTP03', NULL),
('LTP308', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 227 DAY), DATE_ADD(CURDATE(), INTERVAL 138 DAY), 1400, 'KTP03', NULL),
('LTP309', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 159 DAY), DATE_ADD(CURDATE(), INTERVAL 206 DAY), 1100, 'KTP03', NULL),
('LTP310', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 114 DAY), DATE_ADD(CURDATE(), INTERVAL 251 DAY), 1100, 'KTP03', NULL),
('LTP311', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 381 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), 1050, 'KTP03', NULL),
('LTP312', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 145 DAY), DATE_ADD(CURDATE(), INTERVAL 220 DAY), 1100, 'KTP03', NULL),
('LTP313', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 128 DAY), DATE_ADD(CURDATE(), INTERVAL 237 DAY), 1350, 'KTP03', NULL),
('LTP314', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 72 DAY), DATE_ADD(CURDATE(), INTERVAL 293 DAY), 850, 'KTP03', NULL),
('LTP315', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 205 DAY), DATE_ADD(CURDATE(), INTERVAL 160 DAY), 550, 'KTP03', NULL),
('LTP316', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 151 DAY), DATE_ADD(CURDATE(), INTERVAL 214 DAY), 950, 'KTP03', NULL),
('LTP317', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 84 DAY), DATE_ADD(CURDATE(), INTERVAL 281 DAY), 900, 'KTP03', NULL),
('LTP318', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 346 DAY), DATE_ADD(CURDATE(), INTERVAL 19 DAY), 850, 'KTP03', NULL),
('LTP319', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 247 DAY), DATE_ADD(CURDATE(), INTERVAL 118 DAY), 1100, 'KTP03', NULL),
('LTP320', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 255 DAY), DATE_ADD(CURDATE(), INTERVAL 110 DAY), 950, 'KTP03', NULL),
('LTP401', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 201 DAY), DATE_ADD(CURDATE(), INTERVAL 164 DAY), 600, 'KTP04', NULL),
('LTP402', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 76 DAY), DATE_ADD(CURDATE(), INTERVAL 289 DAY), 1050, 'KTP04', NULL),
('LTP403', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 76 DAY), DATE_ADD(CURDATE(), INTERVAL 289 DAY), 850, 'KTP04', NULL),
('LTP404', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 193 DAY), DATE_ADD(CURDATE(), INTERVAL 172 DAY), 1350, 'KTP04', NULL),
('LTP405', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 113 DAY), DATE_ADD(CURDATE(), INTERVAL 252 DAY), 1150, 'KTP04', NULL),
('LTP406', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 341 DAY), DATE_ADD(CURDATE(), INTERVAL 24 DAY), 900, 'KTP04', NULL),
('LTP407', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 231 DAY), DATE_ADD(CURDATE(), INTERVAL 134 DAY), 800, 'KTP04', NULL),
('LTP408', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 132 DAY), DATE_ADD(CURDATE(), INTERVAL 233 DAY), 1400, 'KTP04', NULL),
('LTP409', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 96 DAY), DATE_ADD(CURDATE(), INTERVAL 269 DAY), 800, 'KTP04', NULL),
('LTP410', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 105 DAY), DATE_ADD(CURDATE(), INTERVAL 260 DAY), 1100, 'KTP04', NULL),
('LTP411', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 385 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 1000, 'KTP04', NULL),
('LTP412', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 86 DAY), DATE_ADD(CURDATE(), INTERVAL 279 DAY), 1000, 'KTP04', NULL),
('LTP413', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 67 DAY), DATE_ADD(CURDATE(), INTERVAL 298 DAY), 1350, 'KTP04', NULL),
('LTP414', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 98 DAY), DATE_ADD(CURDATE(), INTERVAL 267 DAY), 900, 'KTP04', NULL),
('LTP415', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 268 DAY), DATE_ADD(CURDATE(), INTERVAL 97 DAY), 650, 'KTP04', NULL),
('LTP416', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 102 DAY), DATE_ADD(CURDATE(), INTERVAL 263 DAY), 700, 'KTP04', NULL),
('LTP417', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 236 DAY), DATE_ADD(CURDATE(), INTERVAL 129 DAY), 750, 'KTP04', NULL),
('LTP418', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 341 DAY), DATE_ADD(CURDATE(), INTERVAL 24 DAY), 1100, 'KTP04', NULL),
('LTP419', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 62 DAY), DATE_ADD(CURDATE(), INTERVAL 303 DAY), 750, 'KTP04', NULL),
('LTP420', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 205 DAY), DATE_ADD(CURDATE(), INTERVAL 160 DAY), 600, 'KTP04', NULL),
('LTP501', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 160 DAY), DATE_ADD(CURDATE(), INTERVAL 205 DAY), 600, 'KTP05', NULL),
('LTP502', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 156 DAY), DATE_ADD(CURDATE(), INTERVAL 209 DAY), 1050, 'KTP05', NULL),
('LTP503', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 227 DAY), DATE_ADD(CURDATE(), INTERVAL 138 DAY), 1100, 'KTP05', NULL),
('LTP504', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 125 DAY), DATE_ADD(CURDATE(), INTERVAL 240 DAY), 1350, 'KTP05', NULL),
('LTP505', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 206 DAY), DATE_ADD(CURDATE(), INTERVAL 159 DAY), 750, 'KTP05', NULL),
('LTP506', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 336 DAY), DATE_ADD(CURDATE(), INTERVAL 29 DAY), 1150, 'KTP05', NULL),
('LTP507', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 260 DAY), DATE_ADD(CURDATE(), INTERVAL 105 DAY), 900, 'KTP05', NULL),
('LTP508', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 145 DAY), DATE_ADD(CURDATE(), INTERVAL 220 DAY), 700, 'KTP05', NULL),
('LTP509', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 227 DAY), DATE_ADD(CURDATE(), INTERVAL 138 DAY), 1150, 'KTP05', NULL),
('LTP510', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 204 DAY), DATE_ADD(CURDATE(), INTERVAL 161 DAY), 850, 'KTP05', NULL),
('LTP511', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 389 DAY), DATE_SUB(CURDATE(), INTERVAL 24 DAY), 1000, 'KTP05', NULL),
('LTP512', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 218 DAY), DATE_ADD(CURDATE(), INTERVAL 147 DAY), 900, 'KTP05', NULL),
('LTP513', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 112 DAY), DATE_ADD(CURDATE(), INTERVAL 253 DAY), 1400, 'KTP05', NULL),
('LTP514', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 94 DAY), DATE_ADD(CURDATE(), INTERVAL 271 DAY), 800, 'KTP05', NULL),
('LTP515', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 255 DAY), DATE_ADD(CURDATE(), INTERVAL 110 DAY), 600, 'KTP05', NULL),
('LTP516', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 216 DAY), DATE_ADD(CURDATE(), INTERVAL 149 DAY), 650, 'KTP05', NULL),
('LTP517', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 277 DAY), DATE_ADD(CURDATE(), INTERVAL 88 DAY), 1200, 'KTP05', NULL),
('LTP518', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 336 DAY), DATE_ADD(CURDATE(), INTERVAL 29 DAY), 850, 'KTP05', NULL),
('LTP519', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 75 DAY), DATE_ADD(CURDATE(), INTERVAL 290 DAY), 1000, 'KTP05', NULL),
('LTP520', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 159 DAY), DATE_ADD(CURDATE(), INTERVAL 206 DAY), 850, 'KTP05', NULL)
ON DUPLICATE KEY UPDATE
    SoLuongTon = VALUES(SoLuongTon),
    NgaySanXuat = VALUES(NgaySanXuat),
    HanSuDung = VALUES(HanSuDung),
    NgayNhap = VALUES(NgayNhap);

-- 9. BẢNG TỒN KHO (TONKHO)
CREATE TABLE IF NOT EXISTS ton_kho (
    MaKho VARCHAR(20) NOT NULL,
    MaHangHoa VARCHAR(20) NOT NULL,
    SoLuongTon INT NOT NULL DEFAULT 0,
    TonToiThieu INT NULL DEFAULT NULL,
    TonToiDa INT NULL DEFAULT NULL,
    NgaySanXuatDanhMuc DATE NULL,
    HanSuDungDanhMuc DATE NULL,
    PRIMARY KEY (MaKho, MaHangHoa),
    FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE CASCADE,
    FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon, TonToiThieu, TonToiDa) VALUES
('KNL01', 'NL001', 800, 550, 1350),
('KNL01', 'NL002', 600, 750, 1400),
('KNL01', 'NL003', 1450, 500, 1100),
('KNL01', 'NL004', 1150, NULL, NULL),
('KNL01', 'NL005', 950, 550, 1400),
('KNL01', 'NL006', 900, 600, 1350),
('KNL01', 'NL007', 1150, 500, 1450),
('KNL01', 'NL008', 900, NULL, NULL),
('KNL01', 'NL009', 1000, 500, 1400),
('KNL01', 'NL010', 1050, 650, 1450),
('KNL01', 'NL011', 850, 500, 1350),
('KNL01', 'NL012', 900, NULL, NULL),
('KNL01', 'NL013', 600, 850, 1400),
('KNL01', 'NL014', 1000, 600, 1400),
('KNL01', 'NL015', 950, 500, 1400),
('KNL01', 'NL016', 1350, 550, 1000),
('KNL01', 'NL017', 1050, 600, 1450),
('KNL01', 'NL018', 1100, 600, 1450),
('KNL01', 'NL019', 800, 650, 1300),
('KNL01', 'NL020', 950, NULL, NULL),
('KNL02', 'NL001', 1200, 550, 1500),
('KNL02', 'NL002', 550, 900, 1350),
('KNL02', 'NL003', 1450, 550, 1100),
('KNL02', 'NL004', 1050, NULL, NULL),
('KNL02', 'NL005', 800, 600, 1300),
('KNL02', 'NL006', 950, 550, 1400),
('KNL02', 'NL007', 1000, 550, 1400),
('KNL02', 'NL008', 1100, NULL, NULL),
('KNL02', 'NL009', 1100, 500, 1450),
('KNL02', 'NL010', 1100, 600, 1450),
('KNL02', 'NL011', 900, 600, 1400),
('KNL02', 'NL012', 1050, NULL, NULL),
('KNL02', 'NL013', 550, 850, 1350),
('KNL02', 'NL014', 1100, 600, 1450),
('KNL02', 'NL015', 1050, 550, 1450),
('KNL02', 'NL016', 1400, 550, 1050),
('KNL02', 'NL017', 1100, 550, 1450),
('KNL02', 'NL018', 1100, 600, 1450),
('KNL02', 'NL019', 1050, 600, 1400),
('KNL02', 'NL020', 700, NULL, NULL),
('KNL03', 'NL001', 1200, 500, 1500),
('KNL03', 'NL002', 550, 800, 1350),
('KNL03', 'NL003', 1300, 550, 950),
('KNL03', 'NL004', 1100, NULL, NULL),
('KNL03', 'NL005', 1000, 600, 1400),
('KNL03', 'NL006', 1000, 500, 1400),
('KNL03', 'NL007', 1050, 600, 1450),
('KNL03', 'NL008', 1350, NULL, NULL),
('KNL03', 'NL009', 850, 550, 1350),
('KNL03', 'NL010', 900, 600, 1350),
('KNL03', 'NL011', 1100, 550, 1450),
('KNL03', 'NL012', 850, NULL, NULL),
('KNL03', 'NL013', 550, 900, 1300),
('KNL03', 'NL014', 1050, 500, 1450),
('KNL03', 'NL015', 1100, 600, 1450),
('KNL03', 'NL016', 1350, 550, 1000),
('KNL03', 'NL017', 850, 600, 1350),
('KNL03', 'NL018', 1150, 500, 1500),
('KNL03', 'NL019', 950, 650, 1400),
('KNL03', 'NL020', 950, NULL, NULL),
('KNL04', 'NL001', 1100, 650, 1450),
('KNL04', 'NL002', 500, 900, 1300),
('KNL04', 'NL003', 1450, 650, 1100),
('KNL04', 'NL004', 1350, NULL, NULL),
('KNL04', 'NL005', 900, 550, 1400),
('KNL04', 'NL006', 1050, 650, 1450),
('KNL04', 'NL007', 950, 500, 1400),
('KNL04', 'NL008', 700, NULL, NULL),
('KNL04', 'NL009', 1050, 500, 1450),
('KNL04', 'NL010', 1000, 600, 1400),
('KNL04', 'NL011', 1200, 600, 1500),
('KNL04', 'NL012', 1100, NULL, NULL),
('KNL04', 'NL013', 550, 850, 1300),
('KNL04', 'NL014', 1050, 500, 1450),
('KNL04', 'NL015', 950, 600, 1400),
('KNL04', 'NL016', 1350, 600, 1000),
('KNL04', 'NL017', 1100, 600, 1450),
('KNL04', 'NL018', 1100, 600, 1450),
('KNL04', 'NL019', 1050, 550, 1450),
('KNL04', 'NL020', 950, NULL, NULL),
('KNL05', 'NL001', 800, 600, 1300),
('KNL05', 'NL002', 500, 800, 1250),
('KNL05', 'NL003', 1400, 650, 1050),
('KNL05', 'NL004', 1200, NULL, NULL),
('KNL05', 'NL005', 1150, 500, 1450),
('KNL05', 'NL006', 1150, 600, 1500),
('KNL05', 'NL007', 1150, 600, 1450),
('KNL05', 'NL008', 1150, NULL, NULL),
('KNL05', 'NL009', 950, 500, 1400),
('KNL05', 'NL010', 1050, 500, 1450),
('KNL05', 'NL011', 1100, 600, 1450),
('KNL05', 'NL012', 950, NULL, NULL),
('KNL05', 'NL013', 500, 850, 1300),
('KNL05', 'NL014', 950, 600, 1400),
('KNL05', 'NL015', 1000, 500, 1400),
('KNL05', 'NL016', 1300, 650, 950),
('KNL05', 'NL017', 950, 600, 1400),
('KNL05', 'NL018', 1000, 650, 1400),
('KNL05', 'NL019', 750, 550, 1300),
('KNL05', 'NL020', 800, NULL, NULL),
('KTP01', 'TP001', 500, 800, 1250),
('KTP01', 'TP002', 800, 650, 1300),
('KTP01', 'TP003', 1200, 550, 1500),
('KTP01', 'TP004', 1350, 650, 1000),
('KTP01', 'TP005', 800, 600, 1300),
('KTP01', 'TP006', 850, 550, 1350),
('KTP01', 'TP007', 1100, 650, 1450),
('KTP01', 'TP008', 1050, NULL, NULL),
('KTP01', 'TP009', 850, 500, 1350),
('KTP01', 'TP010', 1000, 600, 1400),
('KTP01', 'TP011', 1150, 650, 1500),
('KTP01', 'TP012', 600, NULL, NULL),
('KTP01', 'TP013', 1350, 600, 1000),
('KTP01', 'TP014', 1050, 600, 1400),
('KTP01', 'TP015', 550, 800, 1350),
('KTP01', 'TP016', 850, NULL, NULL),
('KTP01', 'TP017', 850, 550, 1350),
('KTP01', 'TP018', 800, 600, 1350),
('KTP01', 'TP019', 800, 550, 1300),
('KTP01', 'TP020', 1000, NULL, NULL),
('KTP02', 'TP001', 550, 800, 1300),
('KTP02', 'TP002', 1000, 650, 1400),
('KTP02', 'TP003', 950, 600, 1400),
('KTP02', 'TP004', 1500, 600, 1150),
('KTP02', 'TP005', 750, 600, 1300),
('KTP02', 'TP006', 900, 500, 1350),
('KTP02', 'TP007', 900, 550, 1350),
('KTP02', 'TP008', 900, NULL, NULL),
('KTP02', 'TP009', 850, 600, 1350),
('KTP02', 'TP010', 750, 600, 1300),
('KTP02', 'TP011', 750, 550, 1300),
('KTP02', 'TP012', 1000, NULL, NULL),
('KTP02', 'TP013', 1400, 550, 1050),
('KTP02', 'TP014', 1200, 650, 1500),
('KTP02', 'TP015', 500, 750, 1250),
('KTP02', 'TP016', 1300, NULL, NULL),
('KTP02', 'TP017', 1000, 650, 1400),
('KTP02', 'TP018', 800, 550, 1350),
('KTP02', 'TP019', 1050, 550, 1450),
('KTP02', 'TP020', 1250, NULL, NULL),
('KTP03', 'TP001', 600, 850, 1400),
('KTP03', 'TP002', 750, 650, 1300),
('KTP03', 'TP003', 1150, 650, 1500),
('KTP03', 'TP004', 1450, 550, 1100),
('KTP03', 'TP005', 1050, 650, 1450),
('KTP03', 'TP006', 1150, 650, 1500),
('KTP03', 'TP007', 1100, 600, 1450),
('KTP03', 'TP008', 1400, NULL, NULL),
('KTP03', 'TP009', 1100, 600, 1450),
('KTP03', 'TP010', 1100, 550, 1450),
('KTP03', 'TP011', 1050, 500, 1450),
('KTP03', 'TP012', 1100, NULL, NULL),
('KTP03', 'TP013', 1350, 550, 1000),
('KTP03', 'TP014', 850, 550, 1350),
('KTP03', 'TP015', 550, 850, 1350),
('KTP03', 'TP016', 950, NULL, NULL),
('KTP03', 'TP017', 900, 550, 1350),
('KTP03', 'TP018', 850, 650, 1350),
('KTP03', 'TP019', 1100, 650, 1450),
('KTP03', 'TP020', 950, NULL, NULL),
('KTP04', 'TP001', 600, 850, 1450),
('KTP04', 'TP002', 1050, 550, 1450),
('KTP04', 'TP003', 850, 550, 1350),
('KTP04', 'TP004', 1350, 600, 1000),
('KTP04', 'TP005', 1150, 550, 1500),
('KTP04', 'TP006', 900, 600, 1400),
('KTP04', 'TP007', 800, 600, 1350),
('KTP04', 'TP008', 1400, NULL, NULL),
('KTP04', 'TP009', 800, 550, 1300),
('KTP04', 'TP010', 1100, 550, 1450),
('KTP04', 'TP011', 1000, 600, 1400),
('KTP04', 'TP012', 1000, NULL, NULL),
('KTP04', 'TP013', 1350, 550, 1000),
('KTP04', 'TP014', 900, 550, 1350),
('KTP04', 'TP015', 650, 900, 1500),
('KTP04', 'TP016', 700, NULL, NULL),
('KTP04', 'TP017', 750, 600, 1300),
('KTP04', 'TP018', 1100, 550, 1450),
('KTP04', 'TP019', 750, 500, 1300),
('KTP04', 'TP020', 600, NULL, NULL),
('KTP05', 'TP001', 600, 850, 1400),
('KTP05', 'TP002', 1050, 600, 1450),
('KTP05', 'TP003', 1100, 600, 1450),
('KTP05', 'TP004', 1350, 550, 1000),
('KTP05', 'TP005', 750, 600, 1300),
('KTP05', 'TP006', 1150, 600, 1450),
('KTP05', 'TP007', 900, 650, 1400),
('KTP05', 'TP008', 700, NULL, NULL),
('KTP05', 'TP009', 1150, 600, 1450),
('KTP05', 'TP010', 850, 600, 1350),
('KTP05', 'TP011', 1000, 550, 1400),
('KTP05', 'TP012', 900, NULL, NULL),
('KTP05', 'TP013', 1400, 550, 1050),
('KTP05', 'TP014', 800, 550, 1350),
('KTP05', 'TP015', 600, 900, 1450),
('KTP05', 'TP016', 650, NULL, NULL),
('KTP05', 'TP017', 1200, 650, 1500),
('KTP05', 'TP018', 850, 600, 1350),
('KTP05', 'TP019', 1000, 550, 1400),
('KTP05', 'TP020', 850, NULL, NULL)
ON DUPLICATE KEY UPDATE
    SoLuongTon = VALUES(SoLuongTon),
    TonToiThieu = VALUES(TonToiThieu),
    TonToiDa = VALUES(TonToiDa);

-- // XEM CẢNH BÁO HÀNG HÓA — BỘ PHẬN QUẢN LÝ KHO
-- // Cảnh báo được tính từ tồn kho và lô hàng. Chỉ lưu trạng thái đã xem hoặc đã ẩn của từng người.
CREATE TABLE IF NOT EXISTS trang_thai_canh_bao_hang_hoa (
    ma_nguoi_dung VARCHAR(20) NOT NULL,
    loai_canh_bao ENUM('sap_het_han', 'het_han', 'kho_day') NOT NULL,
    ma_kho VARCHAR(20) NOT NULL,
    khoa_dong VARCHAR(30) NOT NULL,
    dau_vet CHAR(64) NOT NULL,
    trang_thai ENUM('da_xem', 'da_an') NOT NULL,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ma_nguoi_dung, loai_canh_bao, ma_kho, khoa_dong),
    FOREIGN KEY (ma_nguoi_dung) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE CASCADE,
    FOREIGN KEY (ma_kho) REFERENCES danh_muc_kho(ma_kho) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. BẢNG PHIẾU YÊU CẦU XUẤT KHO (PHIEUYEUCAUKHO)
-- // Thông tin duyệt, lý do từ chối và ghi chú dùng trên màn tra cứu xuất/nhập kho.
-- // Bộ phận gửi mặc định là Xưởng sản xuất.
-- // Yêu cầu xuất nguyên liệu gắn với kế hoạch sản xuất. Kho xuất được gán khi quản lý điều phối.
CREATE TABLE IF NOT EXISTS yeu_cau_xuat_kho (
    MaPhieuYeuCau VARCHAR(30) PRIMARY KEY,
    LoaiYeuCau VARCHAR(50) NOT NULL DEFAULT 'Xuất kho',
    NgayYeuCau DATETIME NOT NULL,
    BoPhanGui VARCHAR(100) NOT NULL DEFAULT 'Xưởng sản xuất',
    TrangThaiYeuCau ENUM('Chờ duyệt', 'Đã duyệt', 'Từ chối') NOT NULL DEFAULT 'Chờ duyệt',
    MaKho VARCHAR(20) NULL,
    MaKeHoachSanXuat BIGINT UNSIGNED NULL,
    MaNguoiLap VARCHAR(20) NULL,
    MaNguoiDuyet VARCHAR(20) DEFAULT NULL,
    ThoiGianDuyet DATETIME DEFAULT NULL,
    LyDoTuChoi VARCHAR(255) DEFAULT NULL,
    GhiChu VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE RESTRICT,
    FOREIGN KEY (MaKeHoachSanXuat) REFERENCES ke_hoach_san_xuat(ma_ke_hoach) ON DELETE RESTRICT,
    FOREIGN KEY (MaNguoiLap) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE SET NULL,
    FOREIGN KEY (MaNguoiDuyet) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE SET NULL,
    INDEX idx_pyck_khsx_trangthai (MaKeHoachSanXuat, TrangThaiYeuCau),
    INDEX idx_pyck_kho_trangthai (MaKho, TrangThaiYeuCau),
    INDEX idx_pyck_nguoi_lap_ngay (MaNguoiLap, LoaiYeuCau, NgayYeuCau)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO yeu_cau_xuat_kho (
    MaPhieuYeuCau, LoaiYeuCau, NgayYeuCau, BoPhanGui, TrangThaiYeuCau, MaKho, MaNguoiDuyet, ThoiGianDuyet, LyDoTuChoi, GhiChu
) VALUES
('YCX001', 'Xuất kho', '2026-10-28 08:30:00', 'Xưởng sản xuất', 'Đã duyệt', 'KTP01', 'QL001', '2026-10-28 09:10:00', NULL, NULL),
('YCX002', 'Xuất kho', '2026-10-29 09:15:00', 'Xưởng sản xuất', 'Chờ duyệt', 'KTP01', NULL, NULL, NULL, NULL),
('YCX003', 'Xuất kho', '2026-10-30 10:00:00', 'Xưởng sản xuất', 'Từ chối', 'KTP01', 'QL001', '2026-10-30 10:20:00', 'Số lượng yêu cầu vượt định mức.', NULL),
('YCX004', 'Xuất kho', '2026-10-31 14:20:00', 'Xưởng sản xuất', 'Đã duyệt', 'KTP01', 'QL001', '2026-10-31 15:30:00', NULL, NULL),
('YCX005', 'Xuất kho', '2026-11-01 08:45:00', 'Xưởng sản xuất', 'Đã duyệt', 'KTP01', 'QL001', '2026-11-01 09:20:00', NULL, NULL),
('YCX006', 'Xuất kho', '2026-12-05 09:00:00', 'Xưởng sản xuất', 'Chờ duyệt', 'KTP02', NULL, NULL, NULL, 'Phiếu mẫu để thử chọn kho có đủ tồn.')
ON DUPLICATE KEY UPDATE TrangThaiYeuCau = VALUES(TrangThaiYeuCau);

-- 11. BẢNG CHI TIẾT PHIẾU YÊU CẦU XUẤT KHO (CHITIETPHIEUYEUCAUKHO)
CREATE TABLE IF NOT EXISTS chi_tiet_yeu_cau_xuat_kho (
    MaPhieuYeuCau VARCHAR(30) NOT NULL,
    MaHangHoa VARCHAR(20) NOT NULL,
    SoLuongYeuCau INT NOT NULL,
    PRIMARY KEY (MaPhieuYeuCau, MaHangHoa),
    FOREIGN KEY (MaPhieuYeuCau) REFERENCES yeu_cau_xuat_kho(MaPhieuYeuCau) ON DELETE CASCADE,
    FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau) VALUES
('YCX001', 'TP101', 100),
('YCX002', 'TP102', 80),
('YCX003', 'TP103', 150),
('YCX004', 'TP102', 50),
('YCX005', 'TP103', 80),
('YCX006', 'TP001', 100)
ON DUPLICATE KEY UPDATE SoLuongYeuCau = VALUES(SoLuongYeuCau);

-- 12. BẢNG PHIẾU XUẤT KHO (PHIEUXUATKHO)
-- // Báo cáo thống kê theo kỳ dùng ngày nhập của phiếu đã hoàn tất và ngày xuất của phiếu đã xuất.
-- // Số liệu tồn hiện tại đọc từ TONKHO, độc lập với kỳ thống kê.
-- // Tra cứu phiếu nhập và xuất lọc theo ngày lập, tra hàng và lô từ các bảng chi tiết phiếu.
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
    INDEX idx_phieu_xuat_thong_ke (TrangThaiPhieu, NgayXuat),
    INDEX idx_phieu_xuat_ngay_lap (NgayLap, MaPhieu),
    INDEX idx_phieu_xuat_yeu_cau (MaPhieuYeuCau, TrangThaiPhieu),
    FOREIGN KEY (MaKho) REFERENCES kho(MaKho) ON DELETE RESTRICT,
    FOREIGN KEY (MaPhieuYeuCau) REFERENCES yeu_cau_xuat_kho(MaPhieuYeuCau) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. BẢNG CHI TIẾT PHIẾU XUẤT KHO (CHITIETPHIEUXUATKHO)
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

-- ========================================================
-- PHÂN HỆ QUẢN LÝ KỆ (Ke)
-- ========================================================
-- // Khi thêm kệ, ứng dụng cấp mã KE tiếp theo từ các mã đã có trong Ke và KELUUTRU.
CREATE TABLE IF NOT EXISTS ke_luu_tru (
    maKe VARCHAR(20) PRIMARY KEY,
    tenKe VARCHAR(100) NOT NULL,
    maKho VARCHAR(20) NOT NULL,
    khuVuc VARCHAR(50) NOT NULL,
    viTri VARCHAR(50) NOT NULL,
    loaiKe VARCHAR(50) NOT NULL,
    sucChuaToiDa DECIMAL(12,2) NOT NULL,
    sucChuaHienTai DECIMAL(12,2) DEFAULT 0,
    loaiHangPhuHop VARCHAR(100) NOT NULL,
    trangThai VARCHAR(30) NOT NULL,
    ghiChu TEXT NULL,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_suc_chua_max CHECK (sucChuaToiDa > 0),
    CONSTRAINT chk_suc_chua_cur CHECK (sucChuaHienTai >= 0 AND sucChuaHienTai <= sucChuaToiDa),
    FOREIGN KEY (maKho) REFERENCES danh_muc_kho(ma_kho) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO ke_luu_tru (maKe, tenKe, maKho, khuVuc, viTri, loaiKe, sucChuaToiDa, sucChuaHienTai, loaiHangPhuHop, trangThai, ghiChu) VALUES
('KE011', 'Kệ nước suối A1', 'KTP01', 'A', 'A-01', 'Kệ pallet', 1200.00, 900.00, 'Nước suối', 'Hoạt động', 'Kệ bảo quản nước đóng chai pallet'),
('KE012', 'Kệ nước khoáng A2', 'KTP01', 'A', 'A-02', 'Kệ pallet', 1200.00, 750.00, 'Nước khoáng', 'Hoạt động', 'Kệ lưu trữ nước khoáng thiên nhiên'),
('KE013', 'Kệ nước tinh khiết B1', 'KTP01', 'B', 'B-01', 'Kệ pallet', 1000.00, 650.00, 'Nước tinh khiết', 'Hoạt động', 'Kệ chứa thùng nước tinh khiết 500ml'),
('KE014', 'Kệ nước đóng bình B2', 'KTP01', 'B', 'B-02', 'Kệ pallet', 1500.00, 1100.00, 'Nước đóng bình', 'Hoạt động', 'Kệ chịu tải trọng cao chứa bình 20L'),
('KE015', 'Kệ nước có gas C1', 'KTP01', 'C', 'C-01', 'Kệ trung tải', 800.00, 400.00, 'Nước có gas', 'Hoạt động', 'Kệ trung tải xếp lon nước có gas'),
('KE016', 'Kệ dự phòng trống C2', 'KTP01', 'C', 'C-02', 'Kệ pallet', 1200.00, 0.00, 'Nước đóng bình', 'Hoạt động', 'Kệ trống sẵn sàng tiếp nhận hàng hóa hoặc xóa'),
('KE017', 'Kệ kiểm kê trống D1', 'KTP01', 'D', 'D-01', 'Kệ trung tải', 600.00, 0.00, 'Nước suối', 'Hoạt động', 'Kệ trống đã xuất hết hàng hóa')
ON DUPLICATE KEY UPDATE 
    tenKe = VALUES(tenKe),
    maKho = VALUES(maKho),
    khuVuc = VALUES(khuVuc),
    viTri = VALUES(viTri),
    loaiKe = VALUES(loaiKe),
    sucChuaToiDa = VALUES(sucChuaToiDa),
    sucChuaHienTai = VALUES(sucChuaHienTai),
    loaiHangPhuHop = VALUES(loaiHangPhuHop),
    trangThai = VALUES(trangThai),
    ghiChu = VALUES(ghiChu);

-- ========================================================
-- PHÂN HỆ KIỂM KÊ KHO (KẾ HOẠCH & LẬP BIÊN BẢN KIỂM KÊ)
-- ========================================================

-- 14. BẢNG KẾ HOẠCH KIỂM KÊ (KEHOACH_KIEMKE)
-- // Kế hoạch mới lưu loại định kỳ hoặc đột xuất. Hồ sơ lịch sử có thể chưa có loại.
CREATE TABLE IF NOT EXISTS ke_hoach_kiem_ke (
    MaKeHoachKiemKe VARCHAR(30) PRIMARY KEY,
    TenKeHoachKiemKe VARCHAR(255) NOT NULL,
    PhamViKiemKe VARCHAR(255) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    TrangThai ENUM('Chờ thực hiện', 'Đã thực hiện') NOT NULL DEFAULT 'Chờ thực hiện',
    NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
    NgayDuKien DATETIME NULL,
    ma_nguoi_lap VARCHAR(20) NULL,
    loai_kiem_ke ENUM('dinhky', 'dotxuat') NULL,
    FOREIGN KEY (MaKho) REFERENCES danh_muc_kho(ma_kho) ON DELETE RESTRICT,
    FOREIGN KEY (ma_nguoi_lap) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. BẢNG CHI TIẾT KẾ HOẠCH KIỂM KÊ (CHITIET_KEHOACH_KIEMKE)
CREATE TABLE IF NOT EXISTS chi_tiet_ke_hoach_kiem_ke (
    ma_chi_tiet INT AUTO_INCREMENT PRIMARY KEY,
    MaKeHoachKiemKe VARCHAR(30) NOT NULL,
    MaHangHoa VARCHAR(20) NOT NULL,
    MaLo VARCHAR(30) NOT NULL,
    ma_nguoi_duoc_phan_cong VARCHAR(20) NULL,
    UNIQUE KEY uq_kehoach_lo (MaKeHoachKiemKe, MaLo),
    FOREIGN KEY (MaKeHoachKiemKe) REFERENCES ke_hoach_kiem_ke(MaKeHoachKiemKe) ON DELETE CASCADE,
    FOREIGN KEY (MaHangHoa) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT,
    FOREIGN KEY (MaLo) REFERENCES lo_hang(MaLo) ON DELETE RESTRICT,
    FOREIGN KEY (ma_nguoi_duoc_phan_cong) REFERENCES tai_khoan(ma_tai_khoan) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu kiểm kê ở Kho Thành Phẩm 1 và Kho Nguyên Liệu 1
INSERT INTO ke_hoach_kiem_ke (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai) VALUES
('KHKK001', 'Kiểm kê định kỳ Tháng 10 - Kho Thành Phẩm 1', 'Kho Thành Phẩm 1', 'KTP01', 'Đã thực hiện'),
('KHKK002', 'Kiểm kê định kỳ Tháng 10 - Nhóm nước đóng chai', 'Kho Thành Phẩm 1', 'KTP01', 'Đã thực hiện'),
('KHKK003', 'Kiểm kê định kỳ Kho Thành Phẩm 1', 'Kho Thành Phẩm 1', 'KTP01', 'Chờ thực hiện'),
('KHKK004', 'Kiểm kê định kỳ Kho Nguyên Liệu 1', 'Nhóm đường và phụ gia', 'KNL01', 'Chờ thực hiện'),
('KHKK005', 'Kiểm kê các lô thành phẩm tháng 11', 'Các lô thành phẩm tháng 11', 'KTP01', 'Chờ thực hiện'),
('KHKK006', 'Kiểm kê đột xuất nhóm Nước lọc 500ml', 'Khu vực kệ A - Kho Thành Phẩm 1', 'KTP01', 'Chờ thực hiện'),
('KHKK007', 'Kiểm kê định kỳ nhóm Nước ngọt Cola', 'Khu vực kệ B - Kho Thành Phẩm 1', 'KTP01', 'Chờ thực hiện'),
('KHKK008', 'Kiểm kê nguyên liệu phụ gia và đường', 'Khu vực lưu trữ nguyên liệu - Kho Nguyên Liệu 1', 'KNL01', 'Chờ thực hiện'),
('KHKK009', 'Kiểm kê định kỳ Nước lọc chai 1.5L', 'Khu vực kệ C - Kho Thành Phẩm 1', 'KTP01', 'Chờ thực hiện'),
('KHKK010', 'Kiểm kê đột xuất nguyên liệu sản xuất đợt 2', 'Toàn bộ kho nguyên liệu', 'KNL01', 'Chờ thực hiện')
ON DUPLICATE KEY UPDATE 
    TenKeHoachKiemKe = VALUES(TenKeHoachKiemKe),
    PhamViKiemKe = VALUES(PhamViKiemKe),
    MaKho = VALUES(MaKho),
    TrangThai = VALUES(TrangThai);

-- Dữ liệu mẫu chi tiết các lô hàng cho các kế hoạch trên
INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo) VALUES
('KHKK001', 'TP101', 'LTP001'),
('KHKK001', 'TP102', 'LTP002'),
('KHKK002', 'TP102', 'LTP006'),
('KHKK002', 'TP103', 'LTP003'),
('KHKK003', 'TP101', 'LTP001'),
('KHKK003', 'TP102', 'LTP002'),
('KHKK003', 'TP103', 'LTP003'),
('KHKK003', 'TP101', 'LTP004'),
('KHKK004', 'NL201', 'LNL001'),
('KHKK004', 'NL202', 'LNL002'),
('KHKK004', 'NL203', 'LNL003'),
('KHKK005', 'TP102', 'LTP005'),
('KHKK005', 'TP102', 'LTP006'),
('KHKK005', 'TP103', 'LTP007'),
('KHKK006', 'TP101', 'LTP001'),
('KHKK006', 'TP101', 'LTP004'),
('KHKK007', 'TP102', 'LTP002'),
('KHKK007', 'TP102', 'LTP005'),
('KHKK008', 'NL201', 'LNL001'),
('KHKK008', 'NL202', 'LNL002'),
('KHKK009', 'TP103', 'LTP003'),
('KHKK009', 'TP103', 'LTP007'),
('KHKK010', 'NL202', 'LNL002'),
('KHKK010', 'NL203', 'LNL003')
ON DUPLICATE KEY UPDATE MaHangHoa = VALUES(MaHangHoa);

-- // Bổ sung kế hoạch mẫu cho tám kho còn lại, với các lô đang có số lượng tồn.
INSERT INTO ke_hoach_kiem_ke (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai)
SELECT CONCAT('KHKK', LPAD(13 + CAST(RIGHT(w.ma_kho, 2) AS UNSIGNED) + IF(w.loai_kho = 'thanh_pham', 4, 0), 3, '0')), CONCAT('Kiểm kê định kỳ ', w.ten_kho),
       w.ten_kho, w.ma_kho, 'Chờ thực hiện'
FROM danh_muc_kho AS w
WHERE w.ma_kho IN ('KNL02', 'KNL03', 'KNL04', 'KNL05', 'KTP02', 'KTP03', 'KTP04', 'KTP05')
  AND EXISTS (SELECT 1 FROM lo_hang AS l WHERE l.MaKho = w.ma_kho AND l.SoLuongTon > 0);

INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo)
SELECT k.MaKeHoachKiemKe, l.MaHangHoa, l.MaLo
FROM ke_hoach_kiem_ke AS k
JOIN lo_hang AS l ON l.MaKho = k.MaKho
WHERE k.MaKeHoachKiemKe BETWEEN 'KHKK015' AND 'KHKK022'
  AND k.MaKho IN ('KNL02', 'KNL03', 'KNL04', 'KNL05', 'KTP02', 'KTP03', 'KTP04', 'KTP05')
  AND l.SoLuongTon > 0
ORDER BY k.MaKho, l.MaLo;

-- // Phân công các dòng kế hoạch mẫu cho tài khoản kiemke. Dòng chưa có cá nhân phụ trách thuộc Bộ phận kiểm kê.
UPDATE chi_tiet_ke_hoach_kiem_ke
SET ma_nguoi_duoc_phan_cong = 'KK001';

-- 16. BẢNG BIÊN BẢN KIỂM KÊ (BIENBAN_KIEMKE)
CREATE TABLE IF NOT EXISTS bien_ban_kiem_ke (
    MaBienBanKiemKe VARCHAR(30) PRIMARY KEY,
    MaKeHoachKiemKe VARCHAR(30) NOT NULL,
    TenKeHoachKiemKe VARCHAR(255) NOT NULL,
    PhamViKiemKe VARCHAR(255) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    NgayLap DATETIME NOT NULL,
    ThoiDiemChotTon DATETIME NULL,
    NguoiLap VARCHAR(100) NOT NULL,
    TrangThai ENUM('Có chênh lệch', 'Chờ phê duyệt', 'Đã phê duyệt', 'Từ chối') NOT NULL DEFAULT 'Có chênh lệch',
    NguoiDuyet VARCHAR(100) NULL,
    ThoiGianDuyet DATETIME NULL,
    YKienChiDao TEXT NULL,
    LyDoTuChoi VARCHAR(255) NULL,
    NoiDungLyDoKhac TEXT NULL,
    GhiChu TEXT NULL,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (MaKho) REFERENCES danh_muc_kho(ma_kho) ON DELETE RESTRICT,
    INDEX idx_bien_ban_cho_duyet (TrangThai, NgayLap, MaBienBanKiemKe)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. BẢNG CHI TIẾT BIÊN BẢN KIỂM KÊ (CHITIET_BIENBAN_KIEMKE)
CREATE TABLE IF NOT EXISTS chi_tiet_bien_ban_kiem_ke (
    ma_chi_tiet INT AUTO_INCREMENT PRIMARY KEY,
    MaBienBanKiemKe VARCHAR(30) NOT NULL,
    MatHang VARCHAR(20) NOT NULL,
    TenHang VARCHAR(150) NOT NULL,
    TenLo VARCHAR(30) NOT NULL,
    DonViTinh VARCHAR(50) NOT NULL,
    TonHeThong INT NOT NULL,
    ThucTe INT NOT NULL,
    ChenhLech INT NOT NULL,
    MaNguyenNhan VARCHAR(30) NULL,
    NoiDungGiaiTrinh TEXT NULL,
    FOREIGN KEY (MaBienBanKiemKe) REFERENCES bien_ban_kiem_ke(MaBienBanKiemKe) ON DELETE CASCADE,
    FOREIGN KEY (MatHang) REFERENCES hang_hoa(MaHangHoa) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. BẢNG NGUYÊN NHÂN CHÊNH LỆCH (NGUYENNHAN_CHENHLECH)
-- Tổng hợp nội dung theo nguyên nhân để Ban giám đốc đọc khi phê duyệt.
CREATE TABLE IF NOT EXISTS nguyen_nhan_chenh_lech (
    MaNguyenNhan VARCHAR(20) NOT NULL,
    MaBienBanKiemKe VARCHAR(30) NOT NULL,
    TenNguyenNhan VARCHAR(200) NOT NULL,
    MoTaNguyenNhan MEDIUMTEXT NOT NULL,
    PRIMARY KEY (MaBienBanKiemKe, MaNguyenNhan),
    FOREIGN KEY (MaBienBanKiemKe) REFERENCES bien_ban_kiem_ke(MaBienBanKiemKe) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. BẢNG DANH MỤC NGUYÊN NHÂN CHÊNH LỆCH (DANHMUC_NGUYENNHAN)
CREATE TABLE IF NOT EXISTS danh_muc_nguyen_nhan (
    MaNguyenNhan VARCHAR(30) PRIMARY KEY,
    TenNguyenNhan VARCHAR(200) NOT NULL,
    MoTaMacDinh TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Giải trình thiếu hàng dùng NN001, NN003, NN005, NN006, NN007.
-- Giải trình thừa hàng dùng NN005, NN008, NN007.
INSERT INTO danh_muc_nguyen_nhan (MaNguyenNhan, TenNguyenNhan, MoTaMacDinh) VALUES
('NN001', 'Hư hàng', 'Hàng hóa bị hư trong quá trình lưu kho, bảo quản'),
('NN002', 'Hỏng hàng', 'Hàng hóa bị biến chất, bể vỡ trong quá trình bốc xếp'),
('NN003', 'Nhập thiếu hàng', 'Nhập thiếu hàng hóa so với hóa đơn chứng từ'),
('NN004', 'Nhập kho chưa ghi sổ', 'Hàng đã nhận kho nhưng số lượng chưa được cập nhật vào hệ thống'),
('NN005', 'Sai sót khi kiểm kê', 'Kiểm đếm nhầm số lượng hoặc ghi nhận nhầm lô'),
('NN006', 'Mất hàng', 'Không tìm thấy hàng theo vị trí và số lượng trên hệ thống'),
('NN007', 'Khác', 'Ghi rõ nguyên nhân trong nội dung giải trình'),
('NN008', 'Nhập thừa hàng', 'Số lượng thực tế nhập nhiều hơn số lượng ghi nhận')
ON DUPLICATE KEY UPDATE TenNguyenNhan = VALUES(TenNguyenNhan), MoTaMacDinh = VALUES(MoTaMacDinh);

-- // Khi Ban Giám Đốc phê duyệt, lưu số lượng trước và sau của từng lô điều chỉnh.
CREATE TABLE IF NOT EXISTS lich_su_dieu_chinh_kiem_ke (
    ma_bien_ban VARCHAR(30) NOT NULL,
    ma_lo VARCHAR(30) NOT NULL,
    ma_hang_hoa VARCHAR(20) NOT NULL,
    ma_kho VARCHAR(20) NOT NULL,
    ton_truoc INT NOT NULL,
    ton_sau INT NOT NULL,
    PRIMARY KEY (ma_bien_ban, ma_lo),
    FOREIGN KEY (ma_bien_ban) REFERENCES bien_ban_kiem_ke(MaBienBanKiemKe) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- // Hai biên bản chờ duyệt dùng số tồn ban đầu khớp với các lô trong LOHANG.
INSERT INTO bien_ban_kiem_ke (
    MaBienBanKiemKe, MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, NgayLap, NguoiLap, TrangThai, NguoiDuyet, ThoiGianDuyet, YKienChiDao, LyDoTuChoi, NoiDungLyDoKhac
) VALUES
('BBKK001', 'KHKK001', 'Kiểm kê định kỳ Tháng 10 - Kho Thành Phẩm 1', 'Kho Thành Phẩm 1', 'KTP01', '2026-10-31 16:30:00', 'Trần Quản Lý', 'Chờ phê duyệt', NULL, NULL, NULL, NULL, NULL),
('BBKK002', 'KHKK012', 'Kế hoạch kiểm kê đột xuất Nước ngọt Cola', 'Khu vực kệ B - Kho Thành Phẩm 1', 'KTP01', '2026-09-30 17:00:00', 'Trần Quản Lý', 'Đã phê duyệt', 'Nguyễn Giám Đốc', '2026-09-30 17:30:00', 'Đồng ý số liệu điều chỉnh', NULL, NULL),
('BBKK003', 'KHKK011', 'Kế hoạch kiểm kê quý III - Nhóm Nước suối', 'Khu vực kệ A - Kho Thành Phẩm 1', 'KTP01', '2026-09-28 15:45:00', 'Trần Quản Lý', 'Từ chối', 'Nguyễn Giám Đốc', '2026-09-28 17:00:00', NULL, 'Yêu cầu kiểm kê/đếm lại thực tế', NULL),
('BBKK004', 'KHKK002', 'Kiểm kê định kỳ Tháng 10 - Nhóm nước đóng chai', 'Kho Thành Phẩm 1', 'KTP01', '2026-10-30 14:20:00', 'Trần Quản Lý', 'Chờ phê duyệt', NULL, NULL, NULL, NULL, NULL),
('BBKK005', 'KHKK013', 'Kế hoạch kiểm kê đột xuất Nước cam ép', 'Khu vực kệ D - Kho Thành Phẩm 1', 'KTP01', '2026-10-29 09:15:00', 'Trần Quản Lý', 'Đã phê duyệt', 'Nguyễn Giám Đốc', '2026-10-29 16:40:00', 'Đồng ý với kết quả kiểm kê. Điều chỉnh sổ sách theo số liệu thực tế.', NULL, NULL),
('BBKK006', 'KHKK014', 'Kế hoạch kiểm kê quý IV - Nhóm Bia lon', 'Khu vực kệ E - Kho Thành Phẩm 1', 'KTP01', '2026-10-28 11:00:00', 'Trần Quản Lý', 'Từ chối', 'Nguyễn Giám Đốc', '2026-10-28 17:25:00', 'Yêu cầu kiểm kê lại toàn bộ khu vực kệ E.', 'Khác', 'Biên bản thiếu chữ ký xác nhận của thủ kho và chênh lệch lớn.')
ON DUPLICATE KEY UPDATE 
    TenKeHoachKiemKe = VALUES(TenKeHoachKiemKe),
    PhamViKiemKe = VALUES(PhamViKiemKe),
    TrangThai = VALUES(TrangThai),
    NguoiDuyet = VALUES(NguoiDuyet),
    ThoiGianDuyet = VALUES(ThoiGianDuyet),
    YKienChiDao = VALUES(YKienChiDao),
    LyDoTuChoi = VALUES(LyDoTuChoi),
    NoiDungLyDoKhac = VALUES(NoiDungLyDoKhac);

INSERT INTO chi_tiet_bien_ban_kiem_ke (MaBienBanKiemKe, MatHang, TenHang, TenLo, DonViTinh, TonHeThong, ThucTe, ChenhLech) VALUES
('BBKK001', 'TP101', 'Nước tinh khiết đóng chai 500ml', 'LTP001', 'Chai', 0, 2, 2),
('BBKK001', 'TP102', 'Nước tinh khiết đóng chai 350ml', 'LTP002', 'Chai', 0, 5, 5),
('BBKK002', 'TP102', 'Nước ngọt Cola 330ml', 'LTP005', 'Lon', 20, 20, 0),
('BBKK003', 'TP101', 'Nước lọc 500ml', 'LTP004', 'Chai', 100, 95, -5),
('BBKK004', 'TP102', 'Nước tinh khiết đóng chai 350ml', 'LTP006', 'Chai', 0, 4, 4),
('BBKK004', 'TP103', 'Nước tinh khiết đóng chai 1.5L', 'LTP003', 'Chai', 0, 0, 0),
('BBKK005', 'TP101', 'Nước lọc 500ml', 'LTP001', 'Chai', 200, 198, -2),
('BBKK005', 'TP102', 'Nước ngọt Cola 330ml', 'LTP002', 'Lon', 120, 123, 3),
('BBKK006', 'TP102', 'Nước ngọt Cola 330ml', 'LTP007', 'Lon', 300, 270, -30)
ON DUPLICATE KEY UPDATE TenHang = VALUES(TenHang);

INSERT INTO nguyen_nhan_chenh_lech (MaNguyenNhan, MaBienBanKiemKe, TenNguyenNhan, MoTaNguyenNhan) VALUES
('NN001', 'BBKK001', 'Nhập bù chưa ghi sổ', 'Lô LTP001 thừa 2 chai và lô LTP002 thừa 5 chai do phiếu nhập bù chưa được cập nhật.'),
('NN002', 'BBKK002', 'Kiểm đếm khớp sổ sách', 'Số liệu thực tế khớp hoàn toàn với sổ sách hệ thống sau khi kiểm tra chéo.'),
('NN003', 'BBKK003', 'Chưa rõ nguyên nhân thất thoát', 'Bộ phận kho chưa đưa ra được chứng từ xuất hoặc biên bản sự cố cho 5 chai nước lọc bị hụt.'),
('NN004', 'BBKK004', 'Hàng trả về chưa cập nhật', 'Lô LTP006 thừa 4 chai do hàng trả về chưa được ghi nhận vào hệ thống.'),
('NN005', 'BBKK005', 'Sai lệch do ghi nhận nhập xuất chưa kịp thời', 'Lô LTP001 thiếu 2 chai do vỡ chưa ghi sổ; lô LTP002 thừa 3 lon do phiếu nhập bù chưa cập nhật vào hệ thống.'),
('NN006', 'BBKK006', 'Thất thoát lớn chưa có chứng từ giải trình', 'Lô LTP007 hụt 30 chai, bộ phận kho chưa cung cấp được phiếu xuất hoặc biên bản hư hỏng liên quan.');

-- ========================================================
-- // DỮ LIỆU THỰC HÀNH THEO PHÂN QUYỀN
-- // Các mã mới bắt đầu từ 101. Ngày tương đối giữ các tình huống hạn dùng khi import lại.
-- // Danh mục dùng chung giữ nguyên 10 kho thường, 1 kho lỗi và 1 Xưởng sản xuất.
-- ========================================================
CREATE TEMPORARY TABLE mau_thu_tu (
    n INT PRIMARY KEY
) ENGINE=InnoDB;
INSERT INTO mau_thu_tu VALUES
(1),(2),(3),(4),(5),(6),(7),(8),(9),(10),(11),(12),(13),(14),(15),
(16),(17),(18),(19),(20),(21),(22),(23),(24),(25),(26),(27),(28),(29),(30);

-- // Bổ sung 18 kệ ở kho nguyên liệu và thành phẩm. Kệ có thể chứa hàng, dự phòng hoặc bảo trì.
INSERT INTO ke_luu_tru (maKe, tenKe, maKho, khuVuc, viTri, loaiKe, sucChuaToiDa, sucChuaHienTai, loaiHangPhuHop, trangThai, ghiChu)
SELECT CONCAT('KE', 100 + n), CONCAT('Kệ ', w.ten_kho, ' - dãy ', 1 + (n > 10)), w.ma_kho,
       IF(w.loai_kho = 'thanh_pham', 'A', 'B'), CONCAT('Dãy ', 1 + (n > 10), ' / ô ', n),
       IF(n % 2 = 0, 'Kệ pallet', 'Kệ trung tải'), IF(n % 2 = 0, 1200, 700), 0,
       IF(w.loai_kho = 'thanh_pham', 'Thành phẩm đóng gói', 'Nguyên liệu sản xuất'),
       IF(n IN (8, 16), 'Ngừng sử dụng', 'Hoạt động'),
       IF(n IN (8, 16), 'Để trống trong thời gian kiểm tra tải trọng.', 'Kệ dự phòng theo kho.')
FROM mau_thu_tu
JOIN danh_muc_kho w ON w.ma_kho = CONCAT(IF(n % 10 BETWEEN 1 AND 5, 'KTP', 'KNL'), '0', 1 + ((n + 9) % 5))
WHERE n <= 18;

INSERT INTO danh_muc_ke_luu_tru (MaKe, TenKe, MaKho, ViTri)
SELECT maKe, tenKe, maKho, viTri FROM ke_luu_tru;

INSERT INTO ke_luu_tru (maKe, tenKe, maKho, khuVuc, viTri, loaiKe, sucChuaToiDa, sucChuaHienTai, loaiHangPhuHop, trangThai)
SELECT MaKe, TenKe, MaKho, IF(MaKe = 'KE003', 'B', 'A'), ViTri, 'Kệ pallet', 1000, 0,
       'Thành phẩm đóng gói', 'Hoạt động'
FROM danh_muc_ke_luu_tru WHERE MaKe BETWEEN 'KE001' AND 'KE003';

-- // Lập kế hoạch sản xuất. Có kế hoạch đủ nguyên liệu, thiếu bao bì và đã xác nhận.
INSERT INTO ke_hoach_san_xuat
    (ma_ke_hoach, ma_nguoi_lap, ma_bam_noi_dung, ten_tep, mat_hang_ke_hoach, tong_so_luong, ngay_tao, ngay_xac_nhan)
SELECT 100 + n, 'KH001', SHA2(CONCAT('KHSX-mau-', n), 256), CONCAT('KHSX', 100 + n, '-mau.xlsx'),
       JSON_ARRAY(JSON_OBJECT('name', h.TenHangHoa, 'qty', IF(n <= 12, 12000 + 250 * n, 160 + 10 * n),
                              'cap', '330ml', 'unit', 'Chai', 'liters', 0.33)),
       IF(n <= 12, 12000 + 250 * n, 160 + 10 * n),
       TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL (27 - n) DAY), '08:00:00'),
       IF(n >= 14, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL (27 - n) DAY), '11:00:00'), NULL)
FROM mau_thu_tu CROSS JOIN hang_hoa h
WHERE n <= 16 AND h.MaHangHoa = 'TP001';

-- // Hai nguyên liệu trên mỗi kế hoạch thiếu hàng. Các kho được gán khi yêu cầu đã điều phối.
INSERT INTO yeu_cau_nhap_nguyen_lieu
    (ma_yeu_cau, ma_ke_hoach, ma_nguyen_lieu, ten_nguyen_lieu, don_vi_tinh, so_luong, ngay_can,
     ghi_chu, ngay_tao, ma_kho, trang_thai, ma_nguoi_duyet, thoi_gian_duyet, ly_do_tu_choi)
SELECT 100 + n, p.ma_ke_hoach, h.MaHangHoa, h.TenHangHoa, h.DonViTinh, 30 + 2 * n,
       DATE_ADD(DATE(p.ngay_tao), INTERVAL 10 DAY), 'Bổ sung bao bì cho ca chiết rót theo kế hoạch.',
       p.ngay_tao + INTERVAL 1 HOUR,
       CASE WHEN n BETWEEN 13 AND 19 THEN IF(n % 2 = 0, 'KNL01', 'KNL04') END,
       CASE WHEN n <= 12 THEN 'cho_duyet' WHEN n <= 19 THEN 'da_dieu_phoi' ELSE 'tu_choi' END,
       IF(n > 12, 'QL001', NULL), IF(n > 12, p.ngay_tao + INTERVAL 3 HOUR, NULL),
       IF(n > 19, 'Cần xác nhận lại tiến độ giao bao bì.', NULL)
FROM mau_thu_tu
JOIN ke_hoach_san_xuat p ON p.ma_ke_hoach = 101 + FLOOR((n - 1) / 2)
JOIN hang_hoa h ON h.MaHangHoa = IF(n % 2 = 1, 'NL013', 'NL016')
WHERE n <= 24;

-- // Xưởng có lô còn khả dụng, lô hết hạn và yêu cầu nhiều mặt hàng để thực hành điều phối.
INSERT INTO lo_thanh_pham_xuong (ma_lo, ma_hang_hoa, ngay_san_xuat, han_su_dung, san_luong)
SELECT 100 + n, CONCAT('TP', LPAD(1 + (n - 1) % 20, 3, '0')),
       DATE_SUB(CURDATE(), INTERVAL CASE WHEN n = 11 THEN 185 WHEN n IN (12, 24) THEN 105 WHEN n = 13 THEN 72 ELSE 30 END DAY),
       IF(n = 11, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 6 MONTH), 250 + 10 * n
FROM mau_thu_tu WHERE n <= 25;

INSERT INTO yeu_cau_nhap_thanh_pham
    (ma_yeu_cau, ma_nguoi_lap, ma_kho, ngay_yeu_cau, gio_yeu_cau, trang_thai,
     ma_nguoi_duyet, thoi_gian_duyet, ly_do_tu_choi, ghi_chu, khoa_gui)
SELECT 100 + n, 'XS001', IF(n BETWEEN 12 AND 19, 'KTP03', CONCAT('KTP0', 1 + (n - 1) % 5)),
       DATE_SUB(CURDATE(), INTERVAL CASE n WHEN 12 THEN 95 WHEN 13 THEN 62 ELSE 24 - n END DAY), '09:00:00',
       CASE WHEN n <= 11 THEN 'cho_duyet' WHEN n <= 19 THEN 'da_dieu_phoi' ELSE 'tu_choi' END,
       IF(n > 11, 'QL001', NULL),
       IF(n > 11, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL CASE n WHEN 12 THEN 95 WHEN 13 THEN 62 ELSE 24 - n END DAY), '13:00:00'), NULL),
       IF(n > 19, 'Đề nghị kiểm tra lại số lượng bàn giao cuối ca.', NULL),
       IF(n % 3 = 0, 'Bàn giao cuối ca sản xuất.', NULL), MD5(CONCAT('YCNTP-mau-', n))
FROM mau_thu_tu WHERE n <= 22;

INSERT INTO chi_tiet_yeu_cau_nhap_thanh_pham (ma_yeu_cau, ma_lo, thu_tu, so_luong)
SELECT 100 + n, 100 + n, 1, 24 + 2 * n FROM mau_thu_tu WHERE n <= 22
UNION ALL SELECT 101, 123, 2, 18
UNION ALL SELECT 112, 124, 2, 26;

-- // Kiểm định hàng mua. Đơn còn chờ, biên bản đang nhập kết quả và đã hoàn tất dùng cùng dòng đơn.
CREATE TEMPORARY TABLE mau_don_kiem_dinh (
    ma_don INT PRIMARY KEY, ma_ke_hoach INT NOT NULL, ma_hang VARCHAR(20) NOT NULL,
    so_luong INT NOT NULL, ma_bien_ban INT NULL, ket_qua VARCHAR(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_don_kiem_dinh
SELECT 100 + n, 101 + (n - 1) % 16, IF(n <= 12 OR n % 2 = 0, 'NL013', 'NL016'), 85 + 5 * n,
       IF(n > 24, 100 + n, NULL),
       CASE WHEN n = 29 THEN 'dat' WHEN n = 30 THEN 'khong_dat' ELSE '' END
FROM mau_thu_tu;

INSERT INTO don_mua_hang (ma_don_mua, ma_nguoi_lap, khoa_ke_hoach, ma_ke_hoach, ten_tep, dong_yeu_cau, ngay_tao)
SELECT m.ma_don, 'KH001', MD5(CONCAT('DMH-mau-', m.ma_don)), CONCAT('KHSX', LPAD(p.ma_ke_hoach, 3, '0')), p.ten_tep,
       JSON_ARRAY(JSON_OBJECT('code', h.MaHangHoa, 'name', h.TenHangHoa, 'qty', m.so_luong, 'unit', h.DonViTinh,
                              'need', DATE_FORMAT(p.ngay_tao + INTERVAL 10 DAY, '%d/%m/%Y'),
                              'status', 'da_duyet', 'reportId', m.ma_bien_ban)),
       p.ngay_tao + INTERVAL 1 DAY
FROM mau_don_kiem_dinh m JOIN ke_hoach_san_xuat p ON p.ma_ke_hoach = m.ma_ke_hoach
JOIN hang_hoa h ON h.MaHangHoa = m.ma_hang;

INSERT INTO bien_ban_kiem_dinh (ma_bien_ban, nhom_don_hang, ngay_tao, ngay_hoan_tat)
SELECT m.ma_bien_ban,
       JSON_ARRAY(JSON_OBJECT('orderId', CONCAT('DMH', p.ma_don_mua), 'planCode', p.ma_ke_hoach, 'fileName', p.ten_tep,
                              'lines', JSON_ARRAY(JSON_SET(JSON_EXTRACT(p.dong_yeu_cau, '$[0]'), '$.result', m.ket_qua)))),
       p.ngay_tao + INTERVAL 1 DAY, IF(m.ket_qua <> '', p.ngay_tao + INTERVAL 2 DAY, NULL)
FROM mau_don_kiem_dinh m JOIN don_mua_hang p ON p.ma_don_mua = m.ma_don
WHERE m.ma_bien_ban IS NOT NULL;

DROP TEMPORARY TABLE mau_don_kiem_dinh;

-- // Phiếu nhập thực tế trỏ về yêu cầu đã điều phối. Một số yêu cầu giao hai đợt.
CREATE TEMPORARY TABLE mau_nguon_nhap (
    n INT PRIMARY KEY, ma_yeu_cau VARCHAR(20) NOT NULL, ma_kho VARCHAR(20) NOT NULL,
    ngay_nhan DATE NOT NULL, bo_phan VARCHAR(100) NOT NULL, nguon VARCHAR(150) NOT NULL,
    giao_hai_dot TINYINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_nguon_nhap
SELECT y.ma_yeu_cau - 111, CONCAT('YCNTP', LPAD(y.ma_yeu_cau, 3, '0')), y.ma_kho,
       y.ngay_yeu_cau + INTERVAL 1 DAY, 'Xưởng sản xuất', 'Xưởng sản xuất', y.ma_yeu_cau <= 116
FROM yeu_cau_nhap_thanh_pham y WHERE y.ma_yeu_cau BETWEEN 112 AND 119
UNION ALL
SELECT y.ma_yeu_cau - 104, CONCAT('YCNNL', LPAD(y.ma_yeu_cau, 3, '0')), y.ma_kho,
       DATE(y.thoi_gian_duyet) + INTERVAL 1 DAY, 'Bộ phận lập kế hoạch',
       IF(y.ma_yeu_cau % 2 = 0, 'NCC Bao Bì Việt', 'NCC An Phát'), y.ma_yeu_cau <= 117
FROM yeu_cau_nhap_nguyen_lieu y WHERE y.ma_yeu_cau BETWEEN 113 AND 119;

INSERT INTO phieu_nhap_kho
    (ma_phieu_nhap, ma_phieu_yeu_cau, ngay_lap, ngay_nhap, ten_nguoi_lap,
     bo_phan_gui, nguon_nhap, trang_thai, ly_do_nhap_thieu)
SELECT CONCAT('PNK', 100 + m.n + 100 * d.dot), m.ma_yeu_cau,
       m.ngay_nhan + INTERVAL d.dot DAY, m.ngay_nhan + INTERVAL d.dot DAY,
       u.ten_nhan_vien, m.bo_phan, m.nguon, IF(m.giao_hai_dot AND d.dot = 0, 'partial', 'completed'),
       IF(m.giao_hai_dot AND d.dot = 0, 'Đợt đầu giao thiếu, phần còn lại được bổ sung ở đợt sau.', NULL)
FROM mau_nguon_nhap m
JOIN kho k ON k.MaKho = m.ma_kho JOIN tai_khoan u ON u.ma_tai_khoan = k.NhanVienPhuTrach
CROSS JOIN (SELECT 0 AS dot UNION ALL SELECT 1) d
WHERE d.dot = 0 OR m.giao_hai_dot;

INSERT INTO chi_tiet_phieu_nhap_kho
    (ma_phieu_nhap, so_thu_tu, ma_kho, ten_kho, ma_hang_hoa, ten_hang_hoa, don_vi_tinh,
     ma_lo, so_luong_yeu_cau, so_luong_thuc_nhan, ma_ke)
SELECT pn.ma_phieu_nhap, c.thu_tu, w.ma_kho, w.ten_kho, h.MaHangHoa, h.TenHangHoa, h.DonViTinh,
       CONCAT('LPN', SUBSTRING(pn.ma_phieu_nhap, 4), '-', LPAD(c.thu_tu, 2, '0')),
       IF(pn.ngay_nhap = m.ngay_nhan, c.so_luong, c.so_luong - FLOOR(c.so_luong * 2 / 3)),
       CASE WHEN pn.ngay_nhap <> m.ngay_nhan THEN c.so_luong - FLOOR(c.so_luong * 2 / 3)
            WHEN m.giao_hai_dot THEN FLOOR(c.so_luong * 2 / 3) ELSE c.so_luong END,
       ke.ma_ke
FROM mau_nguon_nhap m
JOIN phieu_nhap_kho pn ON pn.ma_phieu_yeu_cau = m.ma_yeu_cau
JOIN danh_muc_kho w ON w.ma_kho = m.ma_kho
JOIN (
    SELECT CONCAT('YCNTP', LPAD(c.ma_yeu_cau, 3, '0')) AS ma_yeu_cau, c.thu_tu,
           l.ma_hang_hoa, c.so_luong
    FROM chi_tiet_yeu_cau_nhap_thanh_pham c JOIN lo_thanh_pham_xuong l ON l.ma_lo = c.ma_lo
    WHERE c.ma_yeu_cau BETWEEN 112 AND 119
    UNION ALL
    SELECT CONCAT('YCNNL', LPAD(ma_yeu_cau, 3, '0')), 1, ma_nguyen_lieu, so_luong
    FROM yeu_cau_nhap_nguyen_lieu WHERE ma_yeu_cau BETWEEN 113 AND 119
) c ON c.ma_yeu_cau = m.ma_yeu_cau
JOIN hang_hoa h ON h.MaHangHoa = c.ma_hang_hoa
LEFT JOIN (
    SELECT maKho, MIN(maKe) AS ma_ke FROM ke_luu_tru
    WHERE maKe BETWEEN 'KE101' AND 'KE118' AND trangThai = 'Hoạt động' GROUP BY maKho
) ke ON ke.maKho = m.ma_kho;

INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, MaKe)
SELECT c.ma_lo, c.ma_hang_hoa, TIMESTAMP(pn.ngay_nhap, '14:00:00'),
       x.ngay_san_xuat, COALESCE(x.han_su_dung, DATE_ADD(pn.ngay_nhap, INTERVAL 1 YEAR)),
       c.so_luong_thuc_nhan, c.ma_kho, c.ma_ke
FROM chi_tiet_phieu_nhap_kho c JOIN phieu_nhap_kho pn ON pn.ma_phieu_nhap = c.ma_phieu_nhap
LEFT JOIN chi_tiet_yeu_cau_nhap_thanh_pham ct
    ON pn.ma_phieu_yeu_cau = CONCAT('YCNTP', LPAD(ct.ma_yeu_cau, 3, '0')) AND ct.thu_tu = c.so_thu_tu
LEFT JOIN lo_thanh_pham_xuong x ON x.ma_lo = ct.ma_lo;

DROP TEMPORARY TABLE mau_nguon_nhap;

-- // Cảnh báo đủ ba nhóm. Mỗi kho thường có một lô cận hạn và một lô quá hạn.
INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho)
SELECT CONCAT('L', v.nhom, '-', k.MaKho), k.MaHangHoa, CURDATE() - INTERVAL 65 DAY,
       CURDATE() - INTERVAL 70 DAY,
       CASE WHEN v.nhom = 'HH' THEN CURDATE() - INTERVAL 3 DAY
            WHEN k.MaKho IN ('KTP01', 'KNL01') THEN CURDATE() ELSE CURDATE() + INTERVAL 7 DAY END,
       IF(v.nhom = 'HH', 34, 46), k.MaKho
FROM (
    SELECT w.ma_kho AS MaKho, MIN(l.MaHangHoa) AS MaHangHoa
    FROM lo_hang l JOIN danh_muc_kho w ON w.ma_kho = l.MaKho
    WHERE w.loai_kho <> 'loi' AND l.SoLuongTon > 0
      AND EXISTS (SELECT 1 FROM hang_hoa h WHERE h.MaHangHoa = l.MaHangHoa
                  AND LOWER(h.DonViTinh) IN ('ml', 'l', 'lít', 'cái', 'can', 'chai', 'lon', 'lốc', 'thùng'))
    GROUP BY w.ma_kho
) k CROSS JOIN (SELECT 'HH' AS nhom UNION ALL SELECT 'SHH') v;

-- // Phiếu xuất chờ điều phối có trường hợp đủ tồn, thiếu tồn và nhiều mặt hàng.
INSERT INTO yeu_cau_xuat_kho (MaPhieuYeuCau, LoaiYeuCau, NgayYeuCau, BoPhanGui, TrangThaiYeuCau, MaKho,
                            MaNguoiDuyet, ThoiGianDuyet, LyDoTuChoi, GhiChu)
SELECT CONCAT('YCX', 100 + n), 'Xuất kho', TIMESTAMP(CURDATE() - INTERVAL (26 - n) DAY, '08:10:00'),
       'Xưởng sản xuất', IF(n <= 22, 'Chờ duyệt', 'Từ chối'),
       IF(n <= 4, 'KTP01', CONCAT('KTP0', 2 + (n - 5) % 4)),
       IF(n > 22, 'QL001', NULL), IF(n > 22, TIMESTAMP(CURDATE() - INTERVAL (26 - n) DAY, '10:00:00'), NULL),
       IF(n > 22, 'Số lượng vượt tồn khả dụng tại thời điểm điều phối.', NULL),
       IF(n = 21, 'Yêu cầu vượt số lượng có thể cấp.', 'Cấp hàng theo lịch giao.')
FROM mau_thu_tu WHERE n BETWEEN 1 AND 24;

INSERT INTO yeu_cau_xuat_kho (MaPhieuYeuCau, LoaiYeuCau, NgayYeuCau, BoPhanGui, TrangThaiYeuCau, MaKho,
                            MaNguoiDuyet, ThoiGianDuyet, GhiChu)
SELECT CONCAT('YCX', 200 + n), 'Xuất kho', TIMESTAMP(CURDATE() - INTERVAL (1 + n % 5) DAY, '08:00:00'),
       'Xưởng sản xuất', 'Đã duyệt',
       IF(n <= 16, 'KTP01', IF(n <= 20, CONCAT('KTP0', n - 15), CONCAT('KNL0', n - 20))),
       'QL001', TIMESTAMP(CURDATE() - INTERVAL (1 + n % 5) DAY, '10:00:00'), 'Đã phân công cho kho xử lý.'
FROM mau_thu_tu WHERE n <= 25;

-- // Chọn mặt hàng có lô còn hạn đúng kho để nhân viên xuất được theo FEFO.
INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau)
SELECT p.MaPhieuYeuCau, IF(p.MaKho IN ('KTP01', 'KTP04'), IF(n % 2 = 0, 'TP001', 'TP004'),
                           IF(p.MaKho IN ('KTP02', 'KTP05'), IF(n % 2 = 0, 'TP002', 'TP005'),
                              IF(p.MaKho = 'KTP03', IF(n % 2 = 0, 'TP003', 'TP006'), h.ma_hang))),
       IF(p.MaPhieuYeuCau = 'YCX121', 999999, 8 + n % 13)
FROM yeu_cau_xuat_kho p
JOIN mau_thu_tu ON p.MaPhieuYeuCau IN (CONCAT('YCX', 100 + n), CONCAT('YCX', 200 + n))
LEFT JOIN (SELECT MaKho, MIN(MaHangHoa) AS ma_hang FROM lo_hang
           WHERE SoLuongTon > 100 AND HanSuDung >= CURDATE() GROUP BY MaKho) h ON h.MaKho = p.MaKho;

INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau)
VALUES ('YCX101', 'TP007', 12), ('YCX201', 'TP007', 5);

-- // Chuẩn hóa mặt hàng của yêu cầu xuất cũ về các lô có tồn tại Kho Thành Phẩm 1.
UPDATE chi_tiet_yeu_cau_xuat_kho
SET MaHangHoa = CASE MaHangHoa WHEN 'TP101' THEN 'TP001' WHEN 'TP102' THEN 'TP004' ELSE 'TP007' END
WHERE MaPhieuYeuCau IN ('YCX001','YCX002','YCX003','YCX004','YCX005');

-- // Phiếu đã xuất ghi đúng người lập, lô và số lượng. Các phiếu còn lại có thể lập trong ứng dụng.
CREATE TEMPORARY TABLE mau_da_xuat (
    ma_phieu VARCHAR(30) PRIMARY KEY, ma_yeu_cau VARCHAR(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mau_da_xuat
SELECT CONCAT('PXK', 100 + n), CONCAT('YCX', 200 + n)
FROM mau_thu_tu WHERE n IN (1, 3, 5, 7, 9, 11, 13, 15, 17, 19, 21, 23);

INSERT INTO phieu_xuat_kho (MaPhieu, LoaiPhieu, NgayLap, TrangThaiPhieu, NguoiLap, MaKho, NgayXuat, MaPhieuYeuCau, GhiChu)
SELECT m.ma_phieu, 'Xuất kho theo yêu cầu', p.ThoiGianDuyet + INTERVAL 2 HOUR,
       'Đã xuất', u.ten_nhan_vien, p.MaKho, DATE(p.ThoiGianDuyet), p.MaPhieuYeuCau, 'Đã bàn giao đủ theo phiếu.'
FROM mau_da_xuat m JOIN yeu_cau_xuat_kho p ON p.MaPhieuYeuCau = m.ma_yeu_cau
JOIN kho k ON k.MaKho = p.MaKho JOIN tai_khoan u ON u.ma_tai_khoan = k.NhanVienPhuTrach;

INSERT INTO chi_tiet_phieu_xuat_kho (MaPhieu, MaHangHoa, MaLo, SoLuongXuat)
SELECT p.MaPhieu, c.MaHangHoa,
       (SELECT l.MaLo FROM lo_hang l WHERE l.MaKho = p.MaKho AND l.MaHangHoa = c.MaHangHoa
          AND l.SoLuongTon > 100 AND l.HanSuDung >= p.NgayXuat AND DATE(l.NgayNhap) <= p.NgayXuat
        ORDER BY l.HanSuDung, l.NgayNhap, l.MaLo LIMIT 1),
       c.SoLuongYeuCau
FROM phieu_xuat_kho p JOIN chi_tiet_yeu_cau_xuat_kho c ON c.MaPhieuYeuCau = p.MaPhieuYeuCau;

UPDATE lo_hang l
JOIN (SELECT MaLo, SUM(SoLuongXuat) AS so_luong FROM chi_tiet_phieu_xuat_kho GROUP BY MaLo) x ON x.MaLo = l.MaLo
SET l.SoLuongTon = l.SoLuongTon - x.so_luong;

UPDATE ke_luu_tru k JOIN (SELECT MaKe, SUM(SoLuongTon) AS so_luong FROM lo_hang WHERE MaKe BETWEEN 'KE101' AND 'KE118' GROUP BY MaKe) l
    ON l.MaKe = k.maKe
SET k.sucChuaHienTai = l.so_luong;

DROP TEMPORARY TABLE mau_da_xuat;

-- // Sự cố gắn với nhân viên phụ trách, lô và đơn vị của đúng kho.
-- // NV001 có 20 hồ sơ, các kho còn lại có mẫu để kiểm tra phân quyền.
CREATE TEMPORARY TABLE mau_su_co (
    n INT PRIMARY KEY, ma_lo VARCHAR(30) NOT NULL, ten_su_co VARCHAR(100) NOT NULL,
    trang_thai VARCHAR(30) NOT NULL, trang_thai_ton VARCHAR(10) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_su_co
SELECT n,
       CASE WHEN n % 6 = 0 THEN CONCAT('LHH-', w.ma_kho)
            WHEN n % 6 = 1 THEN CONCAT('LSHH-', w.ma_kho)
            ELSE (SELECT l.MaLo FROM lo_hang l JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa
                  WHERE l.MaKho = w.ma_kho AND l.SoLuongTon > 100
                    AND l.HanSuDung > CURDATE() + INTERVAL 30 DAY
                    AND LOWER(h.DonViTinh) IN ('ml', 'l', 'lít', 'cái', 'can', 'chai', 'lon', 'lốc', 'thùng')
                  ORDER BY l.MaLo LIMIT 1) END,
       CASE WHEN n % 6 = 0 THEN 'Hết hạn' WHEN n % 6 = 1 THEN 'Gần hết hạn'
            WHEN n % 6 = 2 THEN 'Rò rỉ nước' ELSE 'Móp méo' END,
       ELT(1 + (n - 1) % 4, 'Chờ duyệt', 'Đang thực hiện', 'Chờ xác nhận', 'Hoàn thành'),
       CASE WHEN (n - 1) % 4 = 0 THEN NULL
            WHEN n IN (2, 14) THEN 'move'
            WHEN n IN (3, 4, 16) OR n % 6 = 0 THEN 'deduct'
            ELSE 'none' END
FROM mau_thu_tu
JOIN danh_muc_kho w ON w.ma_kho = IF(n <= 20, 'KTP01',
    IF(n <= 24, CONCAT('KTP0', n - 19), CONCAT('KNL0', n - 24)))
WHERE n <= 29;

-- // Kho lỗi có thể nhận cách ly. Kho này không thuộc 10 kho làm việc thường xuyên.
UPDATE kho SET TrangThaiKho = 'Hoạt động', TrangThai = 'Hoạt động' WHERE MaKho = 'KTPL01';

INSERT INTO su_co
    (ma_su_co, ngay_bao_cao, loai_hang, ma_lo, ten_lo, don_vi_tinh, ma_kho, ten_su_co,
     so_luong_anh_huong, mo_ta, giai_phap, trang_thai, ma_nguoi_bao_cao, ma_nguoi_xu_ly,
     ghi_chu_xu_ly, ghi_chu_hoan_thanh, ly_do_tu_choi, han_su_dung,
     thao_tac_ton_kho, so_luong_da_tru, ngay_tao, ngay_cap_nhat)
SELECT CONCAT('SC', LPAD(m.n, 3, '0')), IF(m.ten_su_co IN ('Hết hạn', 'Gần hết hạn'), CURDATE(), CURDATE() - INTERVAL 2 DAY),
       h.LoaiHang, l.MaLo, h.TenHangHoa, IF(LOWER(h.DonViTinh) = 'lít', 'l', h.DonViTinh),
       l.MaKho, m.ten_su_co, 2 + m.n % 5,
       CASE m.ten_su_co WHEN 'Hết hạn' THEN 'Phát hiện lô quá hạn khi rà lịch xuất.'
            WHEN 'Gần hết hạn' THEN 'Cần rà lại lịch xuất để tránh lưu kho quá hạn.'
            WHEN 'Rò rỉ nước' THEN 'Bao bì có dấu hiệu rò rỉ ở khu vực tập kết.'
            ELSE 'Một số đơn vị bị biến dạng khi xếp dỡ.' END,
       CASE WHEN m.trang_thai_ton = 'move' THEN 'Chuyển vào kho thành phẩm lỗi'
            WHEN m.trang_thai_ton = 'deduct' THEN 'Tiêu hủy hàng hóa'
            WHEN m.trang_thai_ton = 'none' AND m.ten_su_co = 'Gần hết hạn' THEN 'Đề xuất giảm giá'
            WHEN m.trang_thai_ton = 'none' THEN 'Kiểm tra và thay thế bao bì nếu bảo đảm chất lượng'
            ELSE NULL END,
       m.trang_thai, k.NhanVienPhuTrach, IF(m.trang_thai_ton IS NULL, NULL, 'QL001'),
       IF(m.trang_thai_ton IS NULL, NULL, 'Phân loại riêng và ghi nhận kết quả xử lý theo lô.'),
       IF(m.trang_thai IN ('Chờ xác nhận', 'Hoàn thành'), 'Đã kiểm tra số lượng và hoàn tất xử lý tại kho.', NULL),
       IF(m.n = 10, 'Bổ sung ảnh lô hàng sau khi xử lý.', NULL), l.HanSuDung,
       m.trang_thai_ton, IF(m.trang_thai = 'Hoàn thành' AND m.trang_thai_ton = 'deduct', 2 + m.n % 5, NULL),
       TIMESTAMP(IF(m.ten_su_co IN ('Hết hạn', 'Gần hết hạn'), CURDATE(), CURDATE() - INTERVAL 2 DAY),
                 ADDTIME('08:00:00', SEC_TO_TIME(600 * m.n))),
       NOW()
FROM mau_su_co m JOIN lo_hang l ON l.MaLo = m.ma_lo
JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa JOIN kho k ON k.MaKho = l.MaKho;

UPDATE lo_hang l
JOIN (SELECT ma_lo, SUM(so_luong_da_tru) AS so_luong FROM su_co WHERE so_luong_da_tru > 0 GROUP BY ma_lo) d
    ON d.ma_lo = l.MaLo
SET l.SoLuongTon = l.SoLuongTon - d.so_luong;

INSERT INTO thong_bao (vai_tro_nhan, ma_nguoi_nhan, ma_su_co, tieu_de, noi_dung, da_doc, ngay_tao)
SELECT IF(i.trang_thai IN ('Chờ duyệt', 'Chờ xác nhận'), 'manager', 'staff'),
       IF(i.trang_thai IN ('Chờ duyệt', 'Chờ xác nhận'), NULL, i.ma_nguoi_bao_cao), i.ma_su_co,
       CONCAT('Cập nhật sự cố ', i.ma_su_co), CONCAT(i.ten_su_co, ' tại ', w.ten_kho, '. Trạng thái ', i.trang_thai, '.'),
       i.trang_thai = 'Hoàn thành', i.ngay_tao
FROM su_co i JOIN danh_muc_kho w ON w.ma_kho = i.ma_kho;

DROP TEMPORARY TABLE mau_su_co;

-- // XEM THÀNH PHẨM LỖI — NHÂN VIÊN QUẢN LÝ KHO
-- // Tồn đầu kỳ ở kho cách ly gồm 27 lô từ 5 kho thành phẩm. Nhân viên đọc theo kho nguồn.
INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, ma_kho_nguon)
SELECT CONCAT('CL', LPAD(n, 3, '0')), h.MaHangHoa,
       TIMESTAMP(CURDATE() - INTERVAL (n + 4) DAY, '10:30:00'),
       CURDATE() - INTERVAL (n + 52) DAY,
       CASE WHEN n = 21 THEN CURDATE() - INTERVAL 3 DAY
            WHEN n = 22 THEN CURDATE() + INTERVAL 7 DAY
            ELSE CURDATE() + INTERVAL (65 + n) DAY END,
       3 + (n * 7) % 29, 'KTPL01',
       CASE WHEN n <= 20 THEN CONCAT('KTP0', 1 + (n - 1) % 5)
            WHEN n <= 24 THEN 'KTP01' ELSE CONCAT('KTP0', n - 23) END
FROM mau_thu_tu
JOIN hang_hoa h ON h.MaHangHoa = CASE
    WHEN n <= 20 THEN CONCAT('TP', LPAD(n, 3, '0'))
    WHEN n <= 23 THEN CONCAT('TP', n + 80)
    WHEN n = 24 THEN 'TP105'
    ELSE CONCAT('TP', LPAD(n - 24, 3, '0')) END
WHERE n <= 27 AND h.LoaiHang = 'Thành phẩm';

UPDATE hang_hoa
SET DungTich = CASE
    WHEN MaHangHoa IN ('TP001','TP003','TP005','TP007','TP008','TP009','TP016') THEN '330 ml'
    WHEN MaHangHoa IN ('TP002','TP004','TP006','TP011','TP014','TP103') THEN '1,5 L'
    WHEN MaHangHoa = 'TP012' THEN '5 L'
    WHEN MaHangHoa = 'TP015' THEN '19 L'
    WHEN MaHangHoa IN ('TP017','TP018') THEN '455 ml'
    WHEN MaHangHoa = 'TP019' THEN '250 ml'
    WHEN MaHangHoa = 'TP102' THEN '350 ml'
    ELSE '500 ml' END
WHERE (MaHangHoa BETWEEN 'TP001' AND 'TP020' OR MaHangHoa IN ('TP101','TP102','TP103','TP105'))
  AND DungTich IS NULL;

-- // Tổng tồn bằng tổng các lô sau xuất và xử lý sự cố. Giữ định mức đang cấu hình ở từng kho.
UPDATE ton_kho t
LEFT JOIN (SELECT MaKho, MaHangHoa, SUM(SoLuongTon) AS so_luong FROM lo_hang GROUP BY MaKho, MaHangHoa) l
    ON l.MaKho = t.MaKho AND l.MaHangHoa = t.MaHangHoa
SET t.SoLuongTon = COALESCE(l.so_luong, 0);

INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon)
SELECT l.MaKho, l.MaHangHoa, SUM(l.SoLuongTon)
FROM lo_hang l LEFT JOIN ton_kho t ON t.MaKho = l.MaKho AND t.MaHangHoa = l.MaHangHoa
WHERE t.MaKho IS NULL
GROUP BY l.MaKho, l.MaHangHoa
HAVING SUM(l.SoLuongTon) > 0;

-- // Phân bố kho đã đầy, gần đầy và còn chỗ để kết quả điều phối bám vào tổng tồn mẫu.
UPDATE kho k
JOIN (SELECT MaKho, SUM(SoLuongTon) AS so_luong FROM ton_kho GROUP BY MaKho) t ON t.MaKho = k.MaKho
SET k.SucChua = CASE WHEN k.MaKho IN ('KTP03', 'KNL04') THEN 30000
                    WHEN k.MaKho IN ('KTP02', 'KNL02') THEN t.so_luong
                    ELSE CEIL(t.so_luong * 1.05 / 100) * 100 END,
    k.SoLuongKho = t.so_luong
WHERE k.MaKho <> 'KTPL01';

-- // Chuẩn hóa sáu biên bản cũ còn dùng trong thao tác tra cứu.
UPDATE chi_tiet_bien_ban_kiem_ke d JOIN lo_hang l ON l.MaLo = d.TenLo
JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa
SET d.MatHang = l.MaHangHoa, d.TenHang = h.TenHangHoa, d.DonViTinh = h.DonViTinh
WHERE d.MaBienBanKiemKe BETWEEN 'BBKK001' AND 'BBKK006';

INSERT INTO ke_hoach_kiem_ke (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai, NgayTao)
SELECT b.MaKeHoachKiemKe, b.TenKeHoachKiemKe, b.PhamViKiemKe, b.MaKho,
       'Đã thực hiện', b.NgayLap - INTERVAL 1 DAY
FROM bien_ban_kiem_ke b LEFT JOIN ke_hoach_kiem_ke k ON k.MaKeHoachKiemKe = b.MaKeHoachKiemKe
WHERE k.MaKeHoachKiemKe IS NULL;

INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo, ma_nguoi_duoc_phan_cong)
SELECT b.MaKeHoachKiemKe, d.MatHang, d.TenLo, 'KK001'
FROM bien_ban_kiem_ke b JOIN chi_tiet_bien_ban_kiem_ke d ON d.MaBienBanKiemKe = b.MaBienBanKiemKe
LEFT JOIN chi_tiet_ke_hoach_kiem_ke c ON c.MaKeHoachKiemKe = b.MaKeHoachKiemKe AND c.MaLo = d.TenLo
WHERE c.ma_chi_tiet IS NULL;

-- // 24 kế hoạch có thể bắt đầu, 24 biên bản chờ giám đốc và 24 biên bản để quản lý giải trình.
-- // Mỗi biên bản có kế hoạch riêng. Tồn lúc kiểm kê lấy từ đúng lô ở đúng kho.
CREATE TEMPORARY TABLE mau_kiem_ke (
    n INT PRIMARY KEY, ma_lo VARCHAR(30) NOT NULL,
    buoc ENUM('cho_kiem', 'cho_duyet', 'giai_trinh', 'da_duyet', 'tu_choi') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_kiem_ke (n, ma_lo, buoc) VALUES
(1, 'LNL101', 'cho_kiem'),
(2, 'LNL201', 'cho_kiem'),
(3, 'LNL301', 'cho_kiem'),
(4, 'LNL401', 'cho_kiem'),
(5, 'LNL501', 'cho_kiem'),
(6, 'LTP101', 'cho_kiem'),
(7, 'LTP201', 'cho_kiem'),
(8, 'LTP301', 'cho_kiem'),
(9, 'LTP401', 'cho_duyet'),
(10, 'LTP501', 'cho_duyet'),
(11, 'LNL103', 'cho_duyet'),
(12, 'LNL203', 'cho_duyet'),
(13, 'LNL303', 'cho_duyet'),
(14, 'LNL403', 'cho_duyet'),
(15, 'LNL503', 'cho_duyet'),
(16, 'LTP103', 'cho_duyet'),
(17, 'LTP203', 'cho_duyet'),
(18, 'LTP303', 'cho_duyet'),
(19, 'LTP403', 'cho_duyet'),
(20, 'LTP503', 'cho_duyet'),
(21, 'LNL105', 'cho_duyet'),
(22, 'LNL205', 'cho_duyet'),
(23, 'LNL305', 'cho_duyet'),
(24, 'LNL405', 'cho_duyet'),
(25, 'LNL505', 'cho_duyet'),
(26, 'LTP105', 'cho_duyet'),
(27, 'LTP205', 'cho_duyet'),
(28, 'LTP305', 'cho_duyet'),
(29, 'LTP405', 'cho_duyet'),
(30, 'LTP505', 'cho_duyet'),
(31, 'LNL107', 'giai_trinh'),
(32, 'LNL207', 'giai_trinh'),
(33, 'LNL307', 'giai_trinh'),
(34, 'LNL407', 'giai_trinh'),
(35, 'LNL507', 'giai_trinh'),
(36, 'LTP107', 'giai_trinh'),
(37, 'LTP207', 'giai_trinh'),
(38, 'LTP307', 'giai_trinh'),
(39, 'LTP407', 'giai_trinh'),
(40, 'LTP507', 'giai_trinh'),
(41, 'LNL109', 'giai_trinh'),
(42, 'LNL209', 'giai_trinh'),
(43, 'LNL309', 'giai_trinh'),
(44, 'LNL409', 'giai_trinh'),
(45, 'LNL509', 'giai_trinh'),
(46, 'LTP109', 'giai_trinh'),
(47, 'LTP209', 'giai_trinh'),
(48, 'LTP309', 'giai_trinh'),
(49, 'LTP409', 'giai_trinh'),
(50, 'LTP509', 'giai_trinh'),
(51, 'LNL111', 'giai_trinh'),
(52, 'LNL211', 'giai_trinh'),
(53, 'LNL311', 'giai_trinh'),
(54, 'LNL411', 'giai_trinh'),
(55, 'LNL511', 'da_duyet'),
(56, 'LTP111', 'da_duyet'),
(57, 'LTP211', 'da_duyet'),
(58, 'LTP311', 'tu_choi'),
(59, 'LTP411', 'tu_choi'),
(60, 'LTP511', 'tu_choi');

INSERT INTO ke_hoach_kiem_ke (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai, NgayTao)
SELECT CONCAT('KHKK', 100 + m.n),
       CONCAT(IF(m.n % 4 = 0, 'Kiểm kê đột xuất ', 'Kiểm kê định kỳ '), w.ten_kho, ' - đợt ', m.n),
       w.ten_kho, w.ma_kho, IF(m.buoc = 'cho_kiem', 'Chờ thực hiện', 'Đã thực hiện'),
       TIMESTAMP(GREATEST(DATE(l.NgayNhap), CURDATE() - INTERVAL 8 DAY), '08:30:00')
FROM mau_kiem_ke m JOIN lo_hang l ON l.MaLo = m.ma_lo JOIN danh_muc_kho w ON w.ma_kho = l.MaKho;

INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo, ma_nguoi_duoc_phan_cong)
SELECT k.MaKeHoachKiemKe, l.MaHangHoa, l.MaLo, 'KK001'
FROM mau_kiem_ke m JOIN lo_hang l ON l.MaLo = m.ma_lo
JOIN ke_hoach_kiem_ke k ON k.MaKeHoachKiemKe = CONCAT('KHKK', 100 + m.n);

INSERT INTO bien_ban_kiem_ke
    (MaBienBanKiemKe, MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, NgayLap, NguoiLap,
     TrangThai, NguoiDuyet, ThoiGianDuyet, YKienChiDao, LyDoTuChoi, GhiChu)
SELECT CONCAT('BBKK', 100 + m.n), k.MaKeHoachKiemKe, k.TenKeHoachKiemKe, k.PhamViKiemKe, k.MaKho,
       k.NgayTao + INTERVAL 4 HOUR, u.ten_nhan_vien,
       CASE m.buoc WHEN 'cho_duyet' THEN 'Chờ phê duyệt' WHEN 'giai_trinh' THEN 'Có chênh lệch'
            WHEN 'da_duyet' THEN 'Đã phê duyệt' ELSE 'Từ chối' END,
       IF(m.buoc IN ('da_duyet', 'tu_choi'), 'Nguyễn Giám Đốc (BGD001)', NULL),
       IF(m.buoc IN ('da_duyet', 'tu_choi'), k.NgayTao + INTERVAL 7 HOUR, NULL),
       IF(m.buoc = 'da_duyet', 'Đã đối chiếu số kiểm đếm và chứng từ.', NULL),
       IF(m.buoc = 'tu_choi', 'Thiếu chứng từ hỗ trợ', NULL),
       'Kiểm đếm tại vị trí tập kết của lô.'
FROM mau_kiem_ke m JOIN ke_hoach_kiem_ke k ON k.MaKeHoachKiemKe = CONCAT('KHKK', 100 + m.n)
JOIN tai_khoan u ON u.ma_tai_khoan = 'KK001'
WHERE m.buoc <> 'cho_kiem';

INSERT INTO chi_tiet_bien_ban_kiem_ke
    (MaBienBanKiemKe, MatHang, TenHang, TenLo, DonViTinh, TonHeThong, ThucTe, ChenhLech, MaNguyenNhan, NoiDungGiaiTrinh)
SELECT b.MaBienBanKiemKe, h.MaHangHoa, h.TenHangHoa, l.MaLo, h.DonViTinh,
       l.SoLuongTon - IF(m.buoc = 'da_duyet', IF(m.n % 2 = 0, 2, -2), 0),
       l.SoLuongTon + IF(m.buoc = 'da_duyet', 0, IF(m.n % 2 = 0, 2, -2)),
       IF(m.n % 2 = 0, 2, -2),
       IF(m.buoc = 'giai_trinh', NULL, IF(m.n % 2 = 0, 'NN004', 'NN001')),
       CASE WHEN m.buoc = 'giai_trinh' THEN NULL
            WHEN m.n % 2 = 0 THEN 'Có hàng điều chuyển đã nhận nhưng chưa ghi sổ.'
            ELSE 'Có hàng hư đã tách riêng trước lúc kiểm đếm.' END
FROM mau_kiem_ke m JOIN lo_hang l ON l.MaLo = m.ma_lo JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa
JOIN bien_ban_kiem_ke b ON b.MaBienBanKiemKe = CONCAT('BBKK', 100 + m.n);

INSERT INTO nguyen_nhan_chenh_lech (MaNguyenNhan, MaBienBanKiemKe, TenNguyenNhan, MoTaNguyenNhan)
SELECT r.MaNguyenNhan, d.MaBienBanKiemKe, r.TenNguyenNhan, d.NoiDungGiaiTrinh
FROM chi_tiet_bien_ban_kiem_ke d
JOIN danh_muc_nguyen_nhan r ON r.MaNguyenNhan = d.MaNguyenNhan
WHERE d.MaBienBanKiemKe BETWEEN 'BBKK109' AND 'BBKK160';

INSERT INTO lich_su_dieu_chinh_kiem_ke (ma_bien_ban, ma_lo, ma_hang_hoa, ma_kho, ton_truoc, ton_sau)
SELECT b.MaBienBanKiemKe, d.TenLo, d.MatHang, b.MaKho, d.TonHeThong, d.ThucTe
FROM bien_ban_kiem_ke b JOIN chi_tiet_bien_ban_kiem_ke d ON d.MaBienBanKiemKe = b.MaBienBanKiemKe
WHERE b.MaBienBanKiemKe BETWEEN 'BBKK109' AND 'BBKK160' AND b.TrangThai = 'Đã phê duyệt';

INSERT INTO thong_bao (vai_tro_nhan, tieu_de, noi_dung, da_doc, ngay_tao)
SELECT CASE WHEN b.TrangThai = 'Chờ phê duyệt' THEN 'director'
            WHEN b.TrangThai = 'Từ chối' THEN 'stocktaking' ELSE 'manager' END,
       CONCAT('Biên bản kiểm kê ', b.MaBienBanKiemKe),
       CONCAT(b.TenKeHoachKiemKe, '. Trạng thái ', b.TrangThai, '.'),
       b.TrangThai = 'Đã phê duyệt', COALESCE(b.ThoiGianDuyet, b.NgayLap)
FROM bien_ban_kiem_ke b WHERE b.MaBienBanKiemKe BETWEEN 'BBKK109' AND 'BBKK160';

-- // Lịch dự kiến cho kế hoạch mẫu đang chờ. Khi lập biên bản, lưu thời điểm chốt tồn thực tế.
UPDATE ke_hoach_kiem_ke
SET NgayDuKien = TIMESTAMP(CURDATE() + INTERVAL (CRC32(MaKeHoachKiemKe) % 8) DAY, '08:00:00')
WHERE TrangThai = 'Chờ thực hiện';

-- // Hai kế hoạch cho kho thành phẩm lỗi dùng lô cách ly đang có tồn trong KTPL01.
INSERT INTO ke_hoach_kiem_ke (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai, NgayDuKien)
SELECT p.ma_ke_hoach, CONCAT('Kiểm kê ', w.ten_kho, ' - đợt ', p.dot), w.ten_kho, w.ma_kho,
       'Chờ thực hiện', TIMESTAMP(CURDATE() + INTERVAL p.dot DAY, '09:00:00')
FROM danh_muc_kho w
CROSS JOIN (SELECT 'KHKK023' AS ma_ke_hoach, 1 AS dot UNION ALL SELECT 'KHKK024', 2) p
WHERE w.ma_kho = 'KTPL01';

INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo, ma_nguoi_duoc_phan_cong)
SELECT CASE WHEN l.MaLo IN ('CL001','CL002','CL003') THEN 'KHKK023' ELSE 'KHKK024' END,
       l.MaHangHoa, l.MaLo, 'KK001'
FROM lo_hang l
WHERE l.MaKho = 'KTPL01' AND l.SoLuongTon > 0
  AND l.MaLo IN ('CL001','CL002','CL003','CL004','CL005','CL025','CL026','CL027')
ORDER BY l.MaHangHoa, l.MaLo;

DROP TEMPORARY TABLE mau_kiem_ke;
DROP TEMPORARY TABLE mau_thu_tu;

-- // Xưởng sản xuất có một phiếu nguyên liệu chờ điều phối và một phiếu từ chối để lập lại.
INSERT INTO yeu_cau_xuat_kho
    (MaPhieuYeuCau, NgayYeuCau, TrangThaiYeuCau, MaKeHoachSanXuat, MaNguoiLap, MaNguoiDuyet, ThoiGianDuyet, LyDoTuChoi)
VALUES
    ('YCX301', NOW() - INTERVAL 2 HOUR, 'Chờ duyệt', 114, 'XS001', NULL, NULL, NULL),
    ('YCX302', NOW() - INTERVAL 1 DAY, 'Từ chối', 115, 'XS001', 'QL001', NOW() - INTERVAL 20 HOUR, 'Cần kiểm tra lại lịch cấp nguyên liệu.');

INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau)
SELECT y.MaPhieuYeuCau, h.MaHangHoa,
       CEIL(p.tong_so_luong * CASE h.MaHangHoa
            WHEN 'NL002' THEN 0.33 / 1000
            WHEN 'NL003' THEN 0.33 * 0.08
            WHEN 'NL009' THEN 0.33 * 0.005
            ELSE 1 END)
FROM yeu_cau_xuat_kho y JOIN ke_hoach_san_xuat p ON p.ma_ke_hoach = y.MaKeHoachSanXuat
CROSS JOIN hang_hoa h
WHERE y.MaPhieuYeuCau IN ('YCX301','YCX302')
  AND h.MaHangHoa IN ('NL002','NL003','NL009','NL013','NL016','NL018');

-- // Kế hoạch mẫu do Ban Giám đốc lập. Các dòng lô giữ phân công cho Bộ phận kiểm kê.
UPDATE ke_hoach_kiem_ke SET ma_nguoi_lap = 'BGD001';

-- ========================================================
-- // DỮ LIỆU THỰC HÀNH RIÊNG CHO KHO SỐ 2–5
-- // Dữ liệu theo kho: kệ, tồn, hạn dùng, sự cố, xuất nhập, kiểm kê và thành phẩm cách ly.
-- ========================================================
CREATE TEMPORARY TABLE mau_bo_sung_kho (
    ma_kho VARCHAR(20) PRIMARY KEY, thu_tu INT NOT NULL, ke INT NOT NULL,
    yeu_cau_xuat INT NOT NULL, phieu_xuat INT NOT NULL, yeu_cau_nhap INT NOT NULL, phieu_nhap INT NOT NULL,
    cho_kiem INT NOT NULL, cho_giai_trinh INT NOT NULL, cho_duyet INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- // Các cột số lượng ghi số hồ sơ đã có trước phần bổ sung.
INSERT INTO mau_bo_sung_kho VALUES
('KNL02', 1, 2, 1, 0, 0, 0, 2, 3, 2),
('KNL03', 2, 2, 1, 1, 0, 0, 2, 3, 2),
('KNL04', 3, 1, 1, 0, 4, 7, 2, 3, 2),
('KNL05', 4, 1, 1, 0, 0, 0, 2, 2, 2),
('KTP02', 5, 2, 7, 1, 4, 0, 2, 2, 2),
('KTP03', 6, 2, 6, 0, 11, 13, 2, 2, 2),
('KTP04', 7, 2, 6, 1, 2, 0, 1, 2, 3),
('KTP05', 8, 2, 6, 0, 3, 0, 1, 2, 3);

CREATE TEMPORARY TABLE mau_dong_kho (
    n INT PRIMARY KEY
) ENGINE=InnoDB;
INSERT INTO mau_dong_kho VALUES (1),(2),(3),(4),(5),(6),(7),(8),(9),(10),(11),(12),(13),(14),(15);

CREATE TEMPORARY TABLE mau_lo_kiem_ke_kho (
    ma_kho VARCHAR(20) NOT NULL, stt INT NOT NULL, ma_lo VARCHAR(30) NOT NULL, can_han TINYINT NOT NULL,
    PRIMARY KEY (ma_kho, stt), UNIQUE KEY (ma_lo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- // Mỗi kho giữ 15 lô có tồn. Các lô lịch sử vẫn dùng được để tra phiếu xuất, nhập.
-- // Giữ đủ lô đang được giải trình, chờ duyệt hoặc dùng trong hồ sơ sự cố.
INSERT INTO mau_lo_kiem_ke_kho VALUES
('KNL02', 1, 'LHH-KNL02', 0),
('KNL02', 2, 'LNL203', 1),
('KNL02', 3, 'LNL205', 0),
('KNL02', 4, 'LNL206', 0),
('KNL02', 5, 'LNL207', 1),
('KNL02', 6, 'LNL209', 1),
('KNL02', 7, 'LNL211', 1),
('KNL02', 8, 'LSHH-KNL02', 0),
('KNL02', 9, 'LNL202', 1),
('KNL02', 10, 'LNL213', 1),
('KNL02', 11, 'LNL216', 1),
('KNL02', 12, 'LNL218', 0),
('KNL02', 13, 'LNL201', 0),
('KNL02', 14, 'LNL204', 0),
('KNL02', 15, 'LNL208', 0),
('KNL03', 1, 'LHH-KNL03', 0),
('KNL03', 2, 'LNL301', 1),
('KNL03', 3, 'LNL303', 1),
('KNL03', 4, 'LNL305', 0),
('KNL03', 5, 'LNL306', 0),
('KNL03', 6, 'LNL307', 1),
('KNL03', 7, 'LNL309', 1),
('KNL03', 8, 'LNL311', 1),
('KNL03', 9, 'LSHH-KNL03', 0),
('KNL03', 10, 'LNL302', 1),
('KNL03', 11, 'LNL313', 1),
('KNL03', 12, 'LNL316', 0),
('KNL03', 13, 'LNL318', 0),
('KNL03', 14, 'LNL304', 0),
('KNL03', 15, 'LNL308', 0),
('KNL04', 1, 'LHH-KNL04', 0),
('KNL04', 2, 'LNL403', 1),
('KNL04', 3, 'LNL405', 0),
('KNL04', 4, 'LNL406', 0),
('KNL04', 5, 'LNL407', 1),
('KNL04', 6, 'LNL409', 1),
('KNL04', 7, 'LNL411', 1),
('KNL04', 8, 'LSHH-KNL04', 0),
('KNL04', 9, 'LNL402', 1),
('KNL04', 10, 'LNL413', 1),
('KNL04', 11, 'LNL416', 1),
('KNL04', 12, 'LNL418', 0),
('KNL04', 13, 'LNL401', 0),
('KNL04', 14, 'LNL404', 0),
('KNL04', 15, 'LNL408', 0),
('KNL05', 1, 'LHH-KNL05', 0),
('KNL05', 2, 'LNL503', 1),
('KNL05', 3, 'LNL505', 0),
('KNL05', 4, 'LNL506', 0),
('KNL05', 5, 'LNL507', 1),
('KNL05', 6, 'LNL509', 1),
('KNL05', 7, 'LNL511', 1),
('KNL05', 8, 'LSHH-KNL05', 0),
('KNL05', 9, 'LNL502', 1),
('KNL05', 10, 'LNL513', 1),
('KNL05', 11, 'LNL516', 1),
('KNL05', 12, 'LNL518', 0),
('KNL05', 13, 'LNL501', 0),
('KNL05', 14, 'LNL504', 0),
('KNL05', 15, 'LNL508', 0),
('KTP02', 1, 'LHH-KTP02', 0),
('KTP02', 2, 'LSHH-KTP02', 0),
('KTP02', 3, 'LTP201', 0),
('KTP02', 4, 'LTP203', 1),
('KTP02', 5, 'LTP205', 1),
('KTP02', 6, 'LTP207', 1),
('KTP02', 7, 'LTP209', 1),
('KTP02', 8, 'LTP211', 0),
('KTP02', 9, 'LTP202', 1),
('KTP02', 10, 'LTP204', 1),
('KTP02', 11, 'LTP206', 0),
('KTP02', 12, 'LTP213', 0),
('KTP02', 13, 'LTP208', 0),
('KTP02', 14, 'LTP210', 0),
('KTP02', 15, 'LTP212', 0),
('KTP03', 1, 'LHH-KTP03', 0),
('KTP03', 2, 'LSHH-KTP03', 0),
('KTP03', 3, 'LTP301', 0),
('KTP03', 4, 'LTP303', 1),
('KTP03', 5, 'LTP305', 1),
('KTP03', 6, 'LTP307', 1),
('KTP03', 7, 'LTP309', 1),
('KTP03', 8, 'LTP311', 0),
('KTP03', 9, 'LTP302', 1),
('KTP03', 10, 'LTP304', 1),
('KTP03', 11, 'LTP306', 0),
('KTP03', 12, 'LTP313', 0),
('KTP03', 13, 'LTP308', 0),
('KTP03', 14, 'LTP310', 0),
('KTP03', 15, 'LTP312', 0),
('KTP04', 1, 'LHH-KTP04', 0),
('KTP04', 2, 'LSHH-KTP04', 0),
('KTP04', 3, 'LTP401', 0),
('KTP04', 4, 'LTP403', 1),
('KTP04', 5, 'LTP404', 1),
('KTP04', 6, 'LTP405', 1),
('KTP04', 7, 'LTP407', 1),
('KTP04', 8, 'LTP409', 1),
('KTP04', 9, 'LTP411', 0),
('KTP04', 10, 'LTP402', 1),
('KTP04', 11, 'LTP406', 0),
('KTP04', 12, 'LTP413', 0),
('KTP04', 13, 'LTP408', 0),
('KTP04', 14, 'LTP410', 0),
('KTP04', 15, 'LTP412', 0),
('KTP05', 1, 'LHH-KTP05', 0),
('KTP05', 2, 'LSHH-KTP05', 0),
('KTP05', 3, 'LTP501', 1),
('KTP05', 4, 'LTP503', 1),
('KTP05', 5, 'LTP505', 1),
('KTP05', 6, 'LTP507', 1),
('KTP05', 7, 'LTP509', 1),
('KTP05', 8, 'LTP511', 0),
('KTP05', 9, 'LTP502', 1),
('KTP05', 10, 'LTP504', 0),
('KTP05', 11, 'LTP506', 0),
('KTP05', 12, 'LTP513', 0),
('KTP05', 13, 'LTP508', 0),
('KTP05', 14, 'LTP510', 0),
('KTP05', 15, 'LTP512', 0);

UPDATE lo_hang l JOIN mau_bo_sung_kho k ON k.ma_kho = l.MaKho
LEFT JOIN mau_lo_kiem_ke_kho m ON m.ma_lo = l.MaLo
SET l.SoLuongTon = 0 WHERE m.ma_lo IS NULL;

UPDATE lo_hang l JOIN mau_lo_kiem_ke_kho m ON m.ma_lo = l.MaLo
SET l.HanSuDung = CURDATE() + INTERVAL (8 + m.stt) DAY WHERE m.can_han = 1;

-- // Mỗi kho có 12 kệ và mã kệ dùng chung ở màn quản lý và phiếu nhập.
INSERT INTO ke_luu_tru (maKe, tenKe, maKho, khuVuc, viTri, loaiKe, sucChuaToiDa, sucChuaHienTai, loaiHangPhuHop, trangThai, ghiChu)
SELECT CONCAT('KE', 300 + 15 * m.thu_tu + s.n), CONCAT('Kệ ', m.ma_kho, ' - ô ', LPAD(s.n, 2, '0')),
       m.ma_kho, IF(s.n % 2 = 0, 'B', 'A'), CONCAT('Dãy ', IF(s.n % 2 = 0, 'B', 'A'), ' / ô ', s.n),
       IF(s.n % 2 = 0, 'Kệ pallet', 'Kệ trung tải'), IF(s.n % 2 = 0, 1500, 900), IF(s.n <= 3, 100 * s.n, 0),
       IF(LEFT(m.ma_kho, 3) = 'KTP', 'Thành phẩm đóng gói', 'Nguyên liệu sản xuất'),
       IF(s.n = 10, 'Ngừng sử dụng', 'Hoạt động'), IF(s.n = 10, 'Để trống khi bảo trì.', NULL)
FROM mau_bo_sung_kho m JOIN mau_dong_kho s ON s.n <= 12 - m.ke;

INSERT INTO danh_muc_ke_luu_tru (MaKe, TenKe, MaKho, ViTri)
SELECT maKe, tenKe, maKho, viTri FROM ke_luu_tru WHERE maKe BETWEEN 'KE316' AND 'KE435';

-- // Mỗi kho có 12 hồ sơ sự cố qua bốn trạng thái, dùng lô còn tồn và nhân viên đúng kho.
-- // Hướng xử lý mẫu dùng lựa chọn theo loại sự cố. Hồ sơ chờ duyệt chưa có hướng xử lý.
INSERT INTO su_co
    (ma_su_co, ngay_bao_cao, loai_hang, ma_lo, ten_lo, don_vi_tinh, ma_kho, ten_su_co,
     so_luong_anh_huong, mo_ta, giai_phap, trang_thai, ma_nguoi_bao_cao, ma_nguoi_xu_ly,
     ghi_chu_hoan_thanh, han_su_dung, thao_tac_ton_kho, so_luong_da_tru, ngay_tao)
SELECT CONCAT('SC', 300 + 15 * m.thu_tu + s.n), CURDATE() - INTERVAL 2 DAY,
       h.LoaiHang, l.MaLo, h.TenHangHoa, IF(LOWER(h.DonViTinh) = 'lít', 'l', h.DonViTinh),
       m.ma_kho,
       CASE WHEN l.HanSuDung < CURDATE() - INTERVAL 2 DAY THEN 'Hết hạn'
            WHEN l.HanSuDung <= CURDATE() + INTERVAL 28 DAY THEN 'Gần hết hạn'
            WHEN s.n % 2 = 0 THEN 'Móp méo' ELSE 'Rò rỉ nước' END,
       LEAST(l.SoLuongTon, 2 + s.n % 4),
       'Ghi nhận khi rà soát hàng tại kho và đối chiếu tình trạng từng lô.',
       CASE WHEN s.n % 4 = 1 THEN NULL
            WHEN l.HanSuDung < CURDATE() - INTERVAL 2 DAY THEN
                CASE WHEN h.LoaiHang = 'Thành phẩm' AND h.TenHangHoa REGEXP 'nước[[:space:]]+(suối|khoáng|lọc|tinh khiết|điện giải)'
                     THEN 'Chuyển giao cho bên thứ ba đủ điều kiện để xử lý, tái chế hoặc sử dụng phi thực phẩm'
                     WHEN h.LoaiHang = 'Thành phẩm' AND h.TenHangHoa REGEXP 'nước[[:space:]]+(ngọt|ép)|cola|soda|có[[:space:]]+ga[s]?|tăng[[:space:]]+lực|trà[[:space:]]+(xanh|chanh)'
                     THEN 'Chuyển vào kho thành phẩm lỗi để cách ly và chờ xử lý'
                     ELSE 'Chuyển vào kho lỗi để cách ly và chờ xử lý' END
            WHEN l.HanSuDung <= CURDATE() + INTERVAL 28 DAY THEN 'Đề xuất giảm giá'
            ELSE 'Kiểm tra và thay thế bao bì nếu bảo đảm chất lượng' END,
       ELT(1 + (s.n - 1) % 4, 'Chờ duyệt', 'Đang thực hiện', 'Chờ xác nhận', 'Hoàn thành'),
       k.NhanVienPhuTrach, IF(s.n % 4 = 1, NULL, 'QL001'),
       IF(s.n % 4 IN (0, 3), 'Đã kiểm tra và cập nhật hồ sơ xử lý.', NULL),
       l.HanSuDung,
       CASE WHEN s.n % 4 = 1 THEN NULL
            WHEN l.HanSuDung >= CURDATE() - INTERVAL 2 DAY THEN 'none'
            WHEN h.LoaiHang = 'Thành phẩm' AND h.TenHangHoa REGEXP 'nước[[:space:]]+(suối|khoáng|lọc|tinh khiết|điện giải)' THEN 'deduct'
            ELSE 'move' END,
       CASE WHEN s.n % 4 <> 0 THEN NULL
            WHEN l.HanSuDung < CURDATE() - INTERVAL 2 DAY THEN LEAST(l.SoLuongTon, 2 + s.n % 4)
            ELSE 0 END,
       TIMESTAMP(CURDATE() - INTERVAL 2 DAY, ADDTIME('07:30:00', SEC_TO_TIME(420 * s.n)))
FROM mau_bo_sung_kho m
JOIN mau_dong_kho s ON s.n <= 11
JOIN mau_lo_kiem_ke_kho x ON x.ma_kho = m.ma_kho AND x.stt = s.n
JOIN lo_hang l ON l.MaLo = x.ma_lo
JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa
JOIN kho k ON k.MaKho = m.ma_kho;

-- // Đồng bộ số hàng đã xử lý ở hồ sơ quá hạn hoàn thành trước khi tính lại tồn tổng.
INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, ma_kho_nguon)
SELECT CONCAT('CL-', i.ma_su_co), l.MaHangHoa, i.ngay_tao, l.NgaySanXuat, l.HanSuDung,
       i.so_luong_da_tru, 'KTPL01', i.ma_kho
FROM su_co i JOIN lo_hang l ON l.MaLo = i.ma_lo AND l.MaKho = i.ma_kho
WHERE i.ma_su_co BETWEEN 'SC300' AND 'SC500' AND i.thao_tac_ton_kho = 'move' AND i.so_luong_da_tru > 0;

UPDATE lo_hang l JOIN su_co i ON i.ma_lo = l.MaLo AND i.ma_kho = l.MaKho
SET l.SoLuongTon = l.SoLuongTon - i.so_luong_da_tru
WHERE i.ma_su_co BETWEEN 'SC300' AND 'SC500' AND i.so_luong_da_tru > 0;

INSERT INTO thong_bao (vai_tro_nhan, ma_nguoi_nhan, ma_su_co, tieu_de, noi_dung, da_doc, ngay_tao)
SELECT IF(i.trang_thai IN ('Chờ duyệt','Chờ xác nhận'), 'manager', 'staff'),
       IF(i.trang_thai IN ('Chờ duyệt','Chờ xác nhận'), NULL, i.ma_nguoi_bao_cao),
       i.ma_su_co, CONCAT('Cập nhật sự cố ', i.ma_su_co),
       CONCAT(i.ten_su_co, ' · ', i.trang_thai), i.trang_thai = 'Hoàn thành', i.ngay_tao
FROM su_co i WHERE i.ma_su_co BETWEEN 'SC316' AND 'SC435';

-- // Đa dạng yêu cầu và phiếu nhập. Chỉ phiếu đã điều phối mới có chứng từ nhận hàng.
CREATE TEMPORARY TABLE mau_nhap_bo_sung (
    ma_yeu_cau INT PRIMARY KEY, ma_kho VARCHAR(20) NOT NULL, ma_hang VARCHAR(20) NOT NULL,
    ngay_gui DATE NOT NULL, so_luong INT NOT NULL, ma_ke_hoach INT NULL, da_dieu_phoi TINYINT NOT NULL,
    trinh_tu INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_nhap_bo_sung
SELECT 300 + 15 * m.thu_tu + s.n, m.ma_kho,
       CASE m.ma_kho WHEN 'KNL02' THEN 'NL002' WHEN 'KNL03' THEN 'NL018'
            WHEN 'KNL04' THEN 'NL003' WHEN 'KNL05' THEN 'NL009' ELSE l.MaHangHoa END,
       CURDATE() - INTERVAL (14 + s.n) DAY,
       IF(m.ma_kho = 'KNL02', 6 + s.n, 20 + s.n * 3),
       IF(LEFT(m.ma_kho,3) = 'KNL', 100 + s.n, NULL),
       s.n <= GREATEST(0, 10 - m.phieu_nhap), s.n
FROM mau_bo_sung_kho m JOIN mau_dong_kho s ON s.n <= GREATEST(12 - m.yeu_cau_nhap, 10 - m.phieu_nhap)
JOIN mau_lo_kiem_ke_kho x ON x.ma_kho = m.ma_kho AND x.stt = s.n
JOIN lo_hang l ON l.MaLo = x.ma_lo;

INSERT INTO lo_thanh_pham_xuong (ma_lo, ma_hang_hoa, ngay_san_xuat, han_su_dung, san_luong)
SELECT m.ma_yeu_cau, m.ma_hang, m.ngay_gui - INTERVAL 2 DAY, CURDATE() + INTERVAL 6 MONTH, m.so_luong + 10
FROM mau_nhap_bo_sung m WHERE m.ma_ke_hoach IS NULL;

INSERT INTO yeu_cau_nhap_thanh_pham (ma_yeu_cau, ma_nguoi_lap, ma_kho, ngay_yeu_cau, gio_yeu_cau, trang_thai,
                                    ma_nguoi_duyet, thoi_gian_duyet, ly_do_tu_choi, khoa_gui)
SELECT m.ma_yeu_cau, 'XS001', m.ma_kho, m.ngay_gui, '08:00:00',
       IF(m.da_dieu_phoi, 'da_dieu_phoi', IF(m.trinh_tu % 2 = 0, 'tu_choi', 'cho_duyet')),
       IF(m.da_dieu_phoi OR m.trinh_tu % 2 = 0, 'QL001', NULL),
       IF(m.da_dieu_phoi OR m.trinh_tu % 2 = 0, TIMESTAMP(m.ngay_gui, '10:00:00'), NULL),
       IF(NOT m.da_dieu_phoi AND m.trinh_tu % 2 = 0, 'Đối chiếu lại lịch nhập kho.', NULL),
       MD5(CONCAT('mau-kho-YCNTP-', m.ma_yeu_cau))
FROM mau_nhap_bo_sung m WHERE m.ma_ke_hoach IS NULL;

INSERT INTO chi_tiet_yeu_cau_nhap_thanh_pham (ma_yeu_cau, ma_lo, thu_tu, so_luong)
SELECT ma_yeu_cau, ma_yeu_cau, 1, so_luong FROM mau_nhap_bo_sung WHERE ma_ke_hoach IS NULL;

INSERT INTO yeu_cau_nhap_nguyen_lieu
    (ma_yeu_cau, ma_ke_hoach, ma_nguyen_lieu, ten_nguyen_lieu, don_vi_tinh, so_luong, ngay_can, ghi_chu,
     ngay_tao, ma_kho, trang_thai, ma_nguoi_duyet, thoi_gian_duyet, ly_do_tu_choi)
SELECT m.ma_yeu_cau, m.ma_ke_hoach, h.MaHangHoa, h.TenHangHoa, h.DonViTinh, m.so_luong,
       GREATEST(m.ngay_gui, DATE(p.ngay_tao)) + INTERVAL 7 DAY, 'Cấp nguyên liệu theo kế hoạch sản xuất.',
       TIMESTAMP(GREATEST(m.ngay_gui, DATE(p.ngay_tao)), '09:00:00'), m.ma_kho,
       IF(m.da_dieu_phoi, 'da_dieu_phoi', IF(m.trinh_tu % 2 = 0, 'tu_choi', 'cho_duyet')),
       IF(m.da_dieu_phoi OR m.trinh_tu % 2 = 0, 'QL001', NULL),
       IF(m.da_dieu_phoi OR m.trinh_tu % 2 = 0, TIMESTAMP(GREATEST(m.ngay_gui, DATE(p.ngay_tao)), '10:00:00'), NULL),
       IF(NOT m.da_dieu_phoi AND m.trinh_tu % 2 = 0, 'Xác nhận lại tiến độ giao nguyên liệu.', NULL)
FROM mau_nhap_bo_sung m JOIN hang_hoa h ON h.MaHangHoa = m.ma_hang
JOIN ke_hoach_san_xuat p ON p.ma_ke_hoach = m.ma_ke_hoach;

INSERT INTO phieu_nhap_kho
    (ma_phieu_nhap, ma_phieu_yeu_cau, ngay_lap, ngay_nhap, ten_nguoi_lap, bo_phan_gui, nguon_nhap, trang_thai, ly_do_nhap_thieu)
SELECT CONCAT('PNK', m.ma_yeu_cau), CONCAT(IF(m.ma_ke_hoach IS NULL, 'YCNTP', 'YCNNL'), m.ma_yeu_cau),
       GREATEST(m.ngay_gui, COALESCE(DATE(p.ngay_tao), m.ngay_gui)) + INTERVAL 1 DAY,
       GREATEST(m.ngay_gui, COALESCE(DATE(p.ngay_tao), m.ngay_gui)) + INTERVAL 1 DAY,
       u.ten_nhan_vien, IF(m.ma_ke_hoach IS NULL, 'Xưởng sản xuất', 'Bộ phận lập kế hoạch'),
       IF(m.ma_ke_hoach IS NULL, 'Xưởng sản xuất', ELT(1+m.trinh_tu%2, 'NCC An Phát', 'NCC Bao Bì Việt')),
       IF(m.trinh_tu % 4 = 0, 'partial', 'completed'),
       IF(m.trinh_tu % 4 = 0, 'Giao thiếu số lượng trong đợt nhập đầu.', NULL)
FROM mau_nhap_bo_sung m JOIN kho k ON k.MaKho = m.ma_kho JOIN tai_khoan u ON u.ma_tai_khoan = k.NhanVienPhuTrach
LEFT JOIN ke_hoach_san_xuat p ON p.ma_ke_hoach = m.ma_ke_hoach WHERE m.da_dieu_phoi;

INSERT INTO chi_tiet_phieu_nhap_kho (ma_phieu_nhap, so_thu_tu, ma_kho, ten_kho, ma_hang_hoa, ten_hang_hoa,
                                 don_vi_tinh, ma_lo, so_luong_yeu_cau, so_luong_thuc_nhan, ma_ke)
SELECT p.ma_phieu_nhap, 1, w.ma_kho, w.ten_kho, h.MaHangHoa, h.TenHangHoa, h.DonViTinh,
       CONCAT('LPN', m.ma_yeu_cau, '-01'), m.so_luong, m.so_luong - IF(m.trinh_tu % 4 = 0, 2, 0),
       (SELECT MIN(k.MaKe) FROM danh_muc_ke_luu_tru k WHERE k.MaKho = m.ma_kho)
FROM mau_nhap_bo_sung m JOIN phieu_nhap_kho p ON p.ma_phieu_nhap = CONCAT('PNK', m.ma_yeu_cau)
JOIN danh_muc_kho w ON w.ma_kho = m.ma_kho JOIN hang_hoa h ON h.MaHangHoa = m.ma_hang
WHERE m.da_dieu_phoi;

-- // Lô nhập lịch sử đã cấp hết, giữ liên kết để tra cứu; không cộng thêm vào tồn hiện tại.
INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, MaKe)
SELECT c.ma_lo, c.ma_hang_hoa, TIMESTAMP(p.ngay_nhap, '11:00:00'), x.ngay_san_xuat,
       COALESCE(x.han_su_dung, p.ngay_nhap + INTERVAL 1 YEAR), 0, c.ma_kho, c.ma_ke
FROM mau_nhap_bo_sung m JOIN phieu_nhap_kho p ON p.ma_phieu_nhap = CONCAT('PNK', m.ma_yeu_cau)
JOIN chi_tiet_phieu_nhap_kho c ON c.ma_phieu_nhap = p.ma_phieu_nhap
LEFT JOIN lo_thanh_pham_xuong x ON x.ma_lo = m.ma_yeu_cau WHERE m.da_dieu_phoi;

DROP TEMPORARY TABLE mau_nhap_bo_sung;

-- // Mỗi kho có 15 yêu cầu xuất với cả ca chờ, đã duyệt và từ chối.
CREATE TEMPORARY TABLE mau_xuat_bo_sung (
    ma_yeu_cau VARCHAR(30) PRIMARY KEY, ma_kho VARCHAR(20) NOT NULL, ma_lo VARCHAR(30) NOT NULL,
    so_luong INT NOT NULL, n INT NOT NULL, da_xuat TINYINT NOT NULL, ngay_gui DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_xuat_bo_sung
SELECT CONCAT('YCX', 400 + 15 * m.thu_tu + s.n), m.ma_kho,
       IF(LEFT(m.ma_kho,3) = 'KTP', CONCAT('LTP', RIGHT(m.ma_kho,1), IF(s.n%2=0,'02','05')),
                                     CONCAT('LNL', RIGHT(m.ma_kho,1), IF(s.n%2=0,'13','16'))),
       3 + s.n, s.n, s.n <= 10 - m.phieu_xuat,
       TIMESTAMP(CURDATE() - INTERVAL (2 + s.n % 7) DAY, '08:00:00')
FROM mau_bo_sung_kho m JOIN mau_dong_kho s ON s.n <= 15 - m.yeu_cau_xuat;

-- // Ba kho thành phẩm bổ sung một phiếu đã xuất từ yêu cầu lịch sử có hàng.
INSERT INTO mau_xuat_bo_sung
SELECT p.MaPhieuYeuCau, p.MaKho,
       (SELECT l.MaLo FROM lo_hang l WHERE l.MaKho = p.MaKho AND l.MaHangHoa = c.MaHangHoa
        AND l.SoLuongTon > 100 AND l.HanSuDung >= CURDATE() ORDER BY l.MaLo LIMIT 1),
       c.SoLuongYeuCau, 1, 1, p.NgayYeuCau
FROM yeu_cau_xuat_kho p JOIN chi_tiet_yeu_cau_xuat_kho c ON c.MaPhieuYeuCau = p.MaPhieuYeuCau
JOIN (
    SELECT y.MaKho, MIN(y.MaPhieuYeuCau) AS ma_yeu_cau
    FROM yeu_cau_xuat_kho y JOIN chi_tiet_yeu_cau_xuat_kho d ON d.MaPhieuYeuCau = y.MaPhieuYeuCau
    WHERE y.MaKho IN ('KTP02','KTP03','KTP05') AND y.MaPhieuYeuCau <> 'YCX006'
      AND y.TrangThaiYeuCau = 'Chờ duyệt'
      AND EXISTS (SELECT 1 FROM lo_hang l WHERE l.MaKho = y.MaKho AND l.MaHangHoa = d.MaHangHoa
                  AND l.SoLuongTon > 100 AND l.HanSuDung >= CURDATE())
    GROUP BY y.MaKho
) k ON k.ma_yeu_cau = p.MaPhieuYeuCau;

INSERT INTO yeu_cau_xuat_kho (MaPhieuYeuCau, LoaiYeuCau, NgayYeuCau, BoPhanGui, TrangThaiYeuCau,
                           MaKho, MaNguoiDuyet, ThoiGianDuyet, LyDoTuChoi)
SELECT m.ma_yeu_cau, 'Xuất kho', m.ngay_gui, 'Xưởng sản xuất',
       CASE WHEN m.da_xuat THEN 'Đã duyệt' WHEN m.n%3 = 0 THEN 'Từ chối' WHEN m.n%3 = 1 THEN 'Đã duyệt' ELSE 'Chờ duyệt' END,
       m.ma_kho, IF(m.da_xuat OR m.n%3 <> 2, 'QL001', NULL),
       IF(m.da_xuat OR m.n%3 <> 2, LEAST(NOW(), m.ngay_gui + INTERVAL 2 HOUR), NULL),
       IF(NOT m.da_xuat AND m.n%3 = 0, 'Điều chỉnh lịch cấp hàng trước khi gửi lại.', NULL)
FROM mau_xuat_bo_sung m LEFT JOIN yeu_cau_xuat_kho p ON p.MaPhieuYeuCau = m.ma_yeu_cau WHERE p.MaPhieuYeuCau IS NULL;

UPDATE yeu_cau_xuat_kho p JOIN mau_xuat_bo_sung m ON m.ma_yeu_cau = p.MaPhieuYeuCau
SET p.TrangThaiYeuCau = 'Đã duyệt', p.MaNguoiDuyet = 'QL001', p.ThoiGianDuyet = TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:00:00')
WHERE m.da_xuat AND p.TrangThaiYeuCau = 'Chờ duyệt';

INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau)
SELECT m.ma_yeu_cau, l.MaHangHoa, m.so_luong FROM mau_xuat_bo_sung m JOIN lo_hang l ON l.MaLo = m.ma_lo
LEFT JOIN chi_tiet_yeu_cau_xuat_kho d ON d.MaPhieuYeuCau = m.ma_yeu_cau AND d.MaHangHoa = l.MaHangHoa
WHERE d.MaPhieuYeuCau IS NULL;

INSERT INTO phieu_xuat_kho (MaPhieu, LoaiPhieu, NgayLap, TrangThaiPhieu, NguoiLap, MaKho, NgayXuat, MaPhieuYeuCau)
SELECT IF(m.ma_yeu_cau < 'YCX400', CONCAT('PXK39', RIGHT(m.ma_kho, 1)), CONCAT('PXK', SUBSTRING(m.ma_yeu_cau, 4))),
       IF(LEFT(m.ma_kho,3)='KTP','Xuất kho theo yêu cầu','Xuất kho nguyên liệu'),
       DATE_SUB(NOW(), INTERVAL 1 DAY), 'Đã xuất', u.ten_nhan_vien, m.ma_kho, CURDATE() - INTERVAL 1 DAY, m.ma_yeu_cau
FROM mau_xuat_bo_sung m JOIN kho k ON k.MaKho = m.ma_kho JOIN tai_khoan u ON u.ma_tai_khoan = k.NhanVienPhuTrach
WHERE m.da_xuat;

INSERT INTO chi_tiet_phieu_xuat_kho (MaPhieu, MaHangHoa, MaLo, SoLuongXuat)
SELECT p.MaPhieu, l.MaHangHoa, l.MaLo, m.so_luong
FROM mau_xuat_bo_sung m JOIN phieu_xuat_kho p ON p.MaPhieuYeuCau = m.ma_yeu_cau JOIN lo_hang l ON l.MaLo = m.ma_lo
WHERE m.da_xuat;

UPDATE lo_hang l JOIN (
    SELECT ma_lo, SUM(so_luong) AS so_luong FROM mau_xuat_bo_sung WHERE da_xuat GROUP BY ma_lo
) e ON e.ma_lo = l.MaLo
SET l.SoLuongTon = l.SoLuongTon - e.so_luong;

-- // Hai kho này có thêm một yêu cầu đã duyệt và chưa xuất để thử lập phiếu từ tài khoản nhân viên.
UPDATE yeu_cau_xuat_kho y JOIN (
    SELECT p.MaKho, MIN(p.MaPhieuYeuCau) AS ma_yeu_cau
    FROM yeu_cau_xuat_kho p JOIN chi_tiet_yeu_cau_xuat_kho d ON d.MaPhieuYeuCau = p.MaPhieuYeuCau
    WHERE p.MaKho IN ('KTP02','KTP04') AND p.MaPhieuYeuCau <> 'YCX006' AND p.TrangThaiYeuCau = 'Chờ duyệt'
      AND EXISTS (SELECT 1 FROM lo_hang l WHERE l.MaKho = p.MaKho AND l.MaHangHoa = d.MaHangHoa
                  AND l.SoLuongTon >= d.SoLuongYeuCau AND l.HanSuDung >= CURDATE())
    GROUP BY p.MaKho
) q ON q.ma_yeu_cau = y.MaPhieuYeuCau
SET y.TrangThaiYeuCau = 'Đã duyệt', y.MaNguoiDuyet = 'QL001', y.ThoiGianDuyet = NOW();

DROP TEMPORARY TABLE mau_xuat_bo_sung;

-- // 12 mặt hàng cách ly từ mỗi kho thành phẩm số 2–5. Hàng vẫn nằm ở kho lỗi KTPL01.
CREATE TEMPORARY TABLE mau_cach_ly_bo_sung (
    ma_kho VARCHAR(20) NOT NULL, ma_hang VARCHAR(20) NOT NULL, stt INT NOT NULL,
    PRIMARY KEY (ma_kho, ma_hang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO mau_cach_ly_bo_sung VALUES
('KTP02', 'TP003', 1),
('KTP02', 'TP004', 2),
('KTP02', 'TP005', 3),
('KTP02', 'TP006', 4),
('KTP02', 'TP008', 5),
('KTP02', 'TP009', 6),
('KTP02', 'TP010', 7),
('KTP03', 'TP001', 1),
('KTP03', 'TP004', 2),
('KTP03', 'TP005', 3),
('KTP03', 'TP006', 4),
('KTP03', 'TP007', 5),
('KTP03', 'TP009', 6),
('KTP03', 'TP010', 7),
('KTP04', 'TP001', 1),
('KTP04', 'TP002', 2),
('KTP04', 'TP005', 3),
('KTP04', 'TP006', 4),
('KTP04', 'TP007', 5),
('KTP04', 'TP008', 6),
('KTP04', 'TP010', 7),
('KTP05', 'TP001', 1),
('KTP05', 'TP002', 2),
('KTP05', 'TP003', 3),
('KTP05', 'TP004', 4),
('KTP05', 'TP006', 5),
('KTP05', 'TP007', 6),
('KTP05', 'TP008', 7),
('KTP05', 'TP009', 8);

INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, ma_kho_nguon)
SELECT CONCAT('CL', 300 + 15 * m.thu_tu + x.stt), x.ma_hang, CURDATE() - INTERVAL x.stt DAY,
       CURDATE() - INTERVAL 70 DAY, CURDATE() + INTERVAL (20 + 4 * x.stt) DAY, 3 + x.stt,
       'KTPL01', x.ma_kho
FROM mau_cach_ly_bo_sung x JOIN mau_bo_sung_kho m ON m.ma_kho = x.ma_kho;

DROP TEMPORARY TABLE mau_cach_ly_bo_sung;

-- // Tồn tổng và định mức theo các mặt hàng còn lô. Giữ định mức đã có cho danh mục còn sử dụng.
UPDATE ton_kho t JOIN mau_bo_sung_kho m ON m.ma_kho = t.MaKho
LEFT JOIN (SELECT MaKho, MaHangHoa, SUM(SoLuongTon) AS so_luong FROM lo_hang GROUP BY MaKho, MaHangHoa) l
    ON l.MaKho = t.MaKho AND l.MaHangHoa = t.MaHangHoa
SET t.SoLuongTon = COALESCE(l.so_luong, 0);

DELETE t FROM ton_kho t JOIN mau_bo_sung_kho m ON m.ma_kho = t.MaKho WHERE t.SoLuongTon = 0;

INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon)
SELECT l.MaKho, l.MaHangHoa, SUM(l.SoLuongTon)
FROM lo_hang l JOIN mau_bo_sung_kho m ON m.ma_kho = l.MaKho
LEFT JOIN ton_kho t ON t.MaKho = l.MaKho AND t.MaHangHoa = l.MaHangHoa
WHERE l.SoLuongTon > 0 AND t.MaKho IS NULL
GROUP BY l.MaKho,l.MaHangHoa;

INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon)
SELECT MaKho, MaHangHoa, SUM(SoLuongTon)
FROM lo_hang WHERE MaKho='KTPL01' AND SoLuongTon > 0 GROUP BY MaKho,MaHangHoa
ON DUPLICATE KEY UPDATE SoLuongTon=VALUES(SoLuongTon);

UPDATE kho k JOIN (
    SELECT MaKho, SUM(SoLuongTon) AS so_luong FROM ton_kho GROUP BY MaKho
) t ON t.MaKho = k.MaKho JOIN mau_bo_sung_kho m ON m.ma_kho = k.MaKho
SET k.SoLuongKho = t.so_luong,
    k.SucChua = CASE WHEN k.MaKho IN ('KNL04','KTP03') THEN 30000
                     WHEN k.MaKho IN ('KNL02','KTP02') THEN t.so_luong
                     ELSE CEIL(t.so_luong * 1.08 / 100) * 100 END;

-- // Kế hoạch kiểm kê toàn kho khớp với 15 lô còn tồn. Giữ nguyên chi tiết của báo cáo lịch sử.
DELETE d FROM chi_tiet_ke_hoach_kiem_ke d JOIN ke_hoach_kiem_ke p ON p.MaKeHoachKiemKe = d.MaKeHoachKiemKe
JOIN mau_bo_sung_kho m ON m.ma_kho = p.MaKho JOIN lo_hang l ON l.MaLo = d.MaLo
WHERE p.TrangThai = 'Chờ thực hiện' AND l.SoLuongTon = 0;

UPDATE chi_tiet_bien_ban_kiem_ke d JOIN bien_ban_kiem_ke b ON b.MaBienBanKiemKe = d.MaBienBanKiemKe
JOIN mau_bo_sung_kho m ON m.ma_kho = b.MaKho JOIN lo_hang l ON l.MaLo = d.TenLo AND l.MaKho = b.MaKho
SET d.ThucTe = l.SoLuongTon + d.ChenhLech, d.TonHeThong = l.SoLuongTon
WHERE b.TrangThai IN ('Có chênh lệch','Chờ phê duyệt');

-- // Mỗi kho có 10 kế hoạch đang chờ, 10 biên bản chờ giải trình và 10 biên bản chờ duyệt.
CREATE TEMPORARY TABLE mau_kiem_ke_bo_sung (
    n INT PRIMARY KEY, ma_kho VARCHAR(20) NOT NULL, ma_lo VARCHAR(30) NOT NULL, buoc INT NOT NULL, dot INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_kiem_ke_bo_sung
SELECT 400 + 40 * m.thu_tu + 12 * buoc.id + s.n, m.ma_kho, l.ma_lo, buoc.id, s.n
FROM mau_bo_sung_kho m CROSS JOIN (SELECT 0 AS id UNION ALL SELECT 1 UNION ALL SELECT 2) buoc
JOIN mau_dong_kho s ON s.n <= 10 - CASE buoc.id WHEN 0 THEN m.cho_kiem WHEN 1 THEN m.cho_giai_trinh ELSE m.cho_duyet END
JOIN mau_lo_kiem_ke_kho l ON l.ma_kho = m.ma_kho AND l.stt = 16 - s.n;

INSERT INTO ke_hoach_kiem_ke (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai, NgayTao, NgayDuKien, ma_nguoi_lap)
SELECT CONCAT('KHKK', m.n), CONCAT('Kiểm kê luân phiên ', w.ten_kho, ' - đợt ', LPAD(m.buoc * 10 + m.dot, 2, '0')),
       w.ten_kho, w.ma_kho, IF(m.buoc = 0, 'Chờ thực hiện', 'Đã thực hiện'),
       CURDATE() - INTERVAL (9 - m.dot) DAY,
       IF(m.buoc = 0, CURDATE() + INTERVAL m.dot DAY, CURDATE() - INTERVAL (9 - m.dot) DAY), 'BGD001'
FROM mau_kiem_ke_bo_sung m JOIN danh_muc_kho w ON w.ma_kho = m.ma_kho;

INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo, ma_nguoi_duoc_phan_cong)
SELECT CONCAT('KHKK', m.n), l.MaHangHoa, l.MaLo, 'KK001'
FROM mau_kiem_ke_bo_sung m JOIN lo_hang l ON l.MaLo = m.ma_lo;

INSERT INTO bien_ban_kiem_ke
    (MaBienBanKiemKe, MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, NgayLap, ThoiDiemChotTon,
     NguoiLap, TrangThai, GhiChu)
SELECT CONCAT('BBKK', m.n), p.MaKeHoachKiemKe, p.TenKeHoachKiemKe, p.PhamViKiemKe, p.MaKho,
       p.NgayDuKien + INTERVAL 2 HOUR, p.NgayDuKien + INTERVAL 1 HOUR,
       u.ten_nhan_vien, IF(m.buoc = 1, 'Có chênh lệch', 'Chờ phê duyệt'), 'Đã đối chiếu theo vị trí lô trong kho.'
FROM mau_kiem_ke_bo_sung m JOIN ke_hoach_kiem_ke p ON p.MaKeHoachKiemKe = CONCAT('KHKK',m.n)
JOIN tai_khoan u ON u.ma_tai_khoan = 'KK001' WHERE m.buoc > 0;

INSERT INTO chi_tiet_bien_ban_kiem_ke
    (MaBienBanKiemKe, MatHang, TenHang, TenLo, DonViTinh, TonHeThong, ThucTe, ChenhLech, MaNguyenNhan, NoiDungGiaiTrinh)
SELECT b.MaBienBanKiemKe, h.MaHangHoa, h.TenHangHoa, l.MaLo, h.DonViTinh,
       l.SoLuongTon, l.SoLuongTon + IF(m.dot % 2 = 0, 1, -1), IF(m.dot % 2 = 0, 1, -1),
       IF(m.buoc = 2, IF(m.dot % 2 = 0, 'NN004','NN001'), NULL),
       CASE WHEN m.buoc = 1 THEN NULL WHEN m.dot % 2 = 0 THEN 'Kiểm đếm có hàng nhập bù chưa ghi sổ.'
            ELSE 'Hàng hư đã được tách riêng.' END
FROM mau_kiem_ke_bo_sung m JOIN bien_ban_kiem_ke b ON b.MaBienBanKiemKe = CONCAT('BBKK',m.n)
JOIN lo_hang l ON l.MaLo = m.ma_lo JOIN hang_hoa h ON h.MaHangHoa = l.MaHangHoa;

INSERT INTO nguyen_nhan_chenh_lech (MaNguyenNhan, MaBienBanKiemKe, TenNguyenNhan, MoTaNguyenNhan)
SELECT r.MaNguyenNhan, d.MaBienBanKiemKe, r.TenNguyenNhan, d.NoiDungGiaiTrinh
FROM mau_kiem_ke_bo_sung m JOIN chi_tiet_bien_ban_kiem_ke d ON d.MaBienBanKiemKe = CONCAT('BBKK',m.n)
JOIN danh_muc_nguyen_nhan r ON r.MaNguyenNhan = d.MaNguyenNhan;

DROP TEMPORARY TABLE mau_kiem_ke_bo_sung;
DROP TEMPORARY TABLE mau_lo_kiem_ke_kho;
DROP TEMPORARY TABLE mau_dong_kho;
DROP TEMPORARY TABLE mau_bo_sung_kho;

-- // Kế hoạch mẫu cho cả hai phạm vi. Định kỳ lấy mọi lô còn tồn, đột xuất lấy mọi lô của một mặt hàng.
INSERT INTO ke_hoach_kiem_ke
    (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, NgayDuKien, ma_nguoi_lap, loai_kiem_ke)
SELECT IF(w.ma_kho = 'KTP02', 'KHKK901', 'KHKK902'),
       CONCAT(IF(w.ma_kho = 'KTP02', 'Kiểm kê định kỳ - ', 'Kiểm kê đột xuất - '), w.ten_kho),
       w.ten_kho, w.ma_kho, CURDATE() + INTERVAL 14 DAY, 'BGD001',
       IF(w.ma_kho = 'KTP02', 'dinhky', 'dotxuat')
FROM danh_muc_kho w WHERE w.ma_kho IN ('KTP02', 'KNL02');

INSERT INTO chi_tiet_ke_hoach_kiem_ke (MaKeHoachKiemKe, MaHangHoa, MaLo, ma_nguoi_duoc_phan_cong)
SELECT p.MaKeHoachKiemKe, l.MaHangHoa, l.MaLo, 'KK001'
FROM ke_hoach_kiem_ke p JOIN lo_hang l ON l.MaKho = p.MaKho AND l.SoLuongTon > 0
WHERE p.MaKeHoachKiemKe = 'KHKK901' OR (p.MaKeHoachKiemKe = 'KHKK902' AND l.MaHangHoa = (
    SELECT MIN(a.MaHangHoa) FROM lo_hang a WHERE a.MaKho = p.MaKho AND a.SoLuongTon > 0
));

-- // Hai biên bản theo lô thật. PNK101 còn một lô chờ kiểm định để thử lưu từng phần.
INSERT INTO bien_ban_kiem_dinh (ma_bien_ban, nhom_don_hang, ngay_tao, ngay_hoan_tat,
                                ma_phieu_yeu_cau, ma_nguoi_lap, ket_qua_chung, tinh_trang_chat_luong)
SELECT IF(p.ma_phieu_nhap = 'PNK101', 131, 132), '[]',
       TIMESTAMP(p.ngay_nhap, '15:00:00'), TIMESTAMP(p.ngay_nhap, '15:00:00'),
       p.ma_phieu_yeu_cau, 'KD001',
       IF(p.ma_phieu_nhap = 'PNK101', 'dat', 'khong_dat'),
       IF(p.ma_phieu_nhap = 'PNK101', 'Bao bì còn nguyên, nhãn và số lượng phù hợp.', 'Bao bì bị rách khi tiếp nhận, cần đối chiếu lại với nhà cung cấp.')
FROM phieu_nhap_kho p WHERE p.ma_phieu_nhap IN ('PNK101','PNK109');

INSERT INTO chi_tiet_bien_ban_kiem_dinh (ma_bien_ban, ma_phieu_nhap, so_thu_tu, ma_lo, ket_qua, ghi_chu)
SELECT IF(c.ma_phieu_nhap = 'PNK101', 131, 132), c.ma_phieu_nhap, c.so_thu_tu, c.ma_lo,
       IF(c.ma_phieu_nhap = 'PNK101', 'dat', 'khong_dat'),
       IF(c.ma_phieu_nhap = 'PNK101', NULL, 'Đã ghi nhận bao bì bị rách.')
FROM chi_tiet_phieu_nhap_kho c
WHERE (c.ma_phieu_nhap = 'PNK101' AND c.so_thu_tu = 2) OR (c.ma_phieu_nhap = 'PNK109' AND c.so_thu_tu = 1);

-- // LẬP PHIẾU NHẬP KHO — các kho đang hoạt động có yêu cầu đã điều phối để thử nhận hàng.
-- // Lô của xưởng mang ngày sản xuất, hạn sử dụng. Lô nguyên liệu mang hạn do nhà cung cấp ghi.
UPDATE yeu_cau_nhap_nguyen_lieu p
LEFT JOIN (
    SELECT ma_phieu_yeu_cau, MAX(nguon_nhap) AS nguon_nhap, MAX(ngay_nhap) AS ngay_nhap
    FROM phieu_nhap_kho GROUP BY ma_phieu_yeu_cau
) r ON r.ma_phieu_yeu_cau = CONCAT('YCNNL', LPAD(p.ma_yeu_cau, GREATEST(3, LENGTH(p.ma_yeu_cau)), '0'))
SET p.nha_cung_cap = COALESCE(r.nguon_nhap, 'NCC An Phát'),
    p.han_su_dung_nhap = COALESCE(r.ngay_nhap, CURDATE()) + INTERVAL 1 YEAR
WHERE p.trang_thai = 'da_dieu_phoi';

CREATE TEMPORARY TABLE mau_lap_phieu_nhap (
    ma_yeu_cau INT UNSIGNED PRIMARY KEY,
    ma_kho VARCHAR(20) NOT NULL,
    loai_kho VARCHAR(20) NOT NULL,
    dot TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO mau_lap_phieu_nhap
SELECT 800 + IF(w.loai_kho = 'thanh_pham', 100, 0) + 10 * CAST(RIGHT(w.ma_kho, 2) AS UNSIGNED) + d.dot,
       w.ma_kho, w.loai_kho, d.dot
FROM danh_muc_kho w JOIN kho k ON k.MaKho = w.ma_kho
CROSS JOIN (SELECT 1 AS dot UNION ALL SELECT 2 UNION ALL SELECT 3) d
WHERE w.ma_kho REGEXP '^(KNL|KTP)0[1-5]$' AND k.TrangThaiKho = 'Hoạt động';

INSERT INTO lo_thanh_pham_xuong (ma_lo, ma_hang_hoa, ngay_san_xuat, han_su_dung, san_luong)
SELECT ma_yeu_cau, CASE dot WHEN 1 THEN 'TP001' WHEN 2 THEN 'TP002' ELSE 'TP003' END,
       CURDATE() - INTERVAL (dot + 1) DAY, CURDATE() + INTERVAL 6 MONTH, 24
FROM mau_lap_phieu_nhap WHERE loai_kho = 'thanh_pham';

-- // Một yêu cầu ở mỗi kho thành phẩm có hai dòng để kiểm tra nhận thiếu một mặt hàng.
INSERT INTO lo_thanh_pham_xuong (ma_lo, ma_hang_hoa, ngay_san_xuat, han_su_dung, san_luong)
SELECT ma_yeu_cau + 100, 'TP005', CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 6 MONTH, 12
FROM mau_lap_phieu_nhap WHERE loai_kho = 'thanh_pham' AND dot = 1;

INSERT INTO yeu_cau_nhap_thanh_pham
    (ma_yeu_cau, ma_nguoi_lap, ma_kho, ngay_yeu_cau, gio_yeu_cau, trang_thai, ma_nguoi_duyet, thoi_gian_duyet, khoa_gui)
SELECT ma_yeu_cau, 'XS001', ma_kho, CURDATE() - INTERVAL dot DAY, '08:00:00',
       'da_dieu_phoi', 'QL001', TIMESTAMP(CURDATE() - INTERVAL dot DAY, '09:00:00'), MD5(CONCAT('mau-lap-pnk-', ma_yeu_cau))
FROM mau_lap_phieu_nhap WHERE loai_kho = 'thanh_pham';

INSERT INTO chi_tiet_yeu_cau_nhap_thanh_pham (ma_yeu_cau, ma_lo, thu_tu, so_luong)
SELECT ma_yeu_cau, ma_yeu_cau, 1, 12 + dot FROM mau_lap_phieu_nhap WHERE loai_kho = 'thanh_pham';
INSERT INTO chi_tiet_yeu_cau_nhap_thanh_pham (ma_yeu_cau, ma_lo, thu_tu, so_luong)
SELECT ma_yeu_cau, ma_yeu_cau + 100, 2, 8 FROM mau_lap_phieu_nhap WHERE loai_kho = 'thanh_pham' AND dot = 1;

-- // Mỗi kế hoạch mẫu của nhóm này dành một dòng nguyên liệu nhập từ nhà cung cấp.
INSERT INTO ke_hoach_san_xuat
    (ma_ke_hoach, ma_nguoi_lap, ma_bam_noi_dung, ten_tep, mat_hang_ke_hoach, tong_so_luong, ngay_tao, ngay_xac_nhan)
SELECT m.ma_yeu_cau, 'KH001', SHA2(CONCAT('mau-ke-hoach-lap-pnk-', m.ma_yeu_cau), 256),
       CONCAT('KHSX', m.ma_yeu_cau, '-mau.xlsx'),
       JSON_ARRAY(JSON_OBJECT('name', h.TenHangHoa, 'qty', 24, 'cap', '330ml', 'unit', h.DonViTinh, 'liters', 0.33)),
       24, TIMESTAMP(CURDATE() - INTERVAL (m.dot + 2) DAY, '08:00:00'),
       TIMESTAMP(CURDATE() - INTERVAL (m.dot + 1) DAY, '08:00:00')
FROM mau_lap_phieu_nhap m JOIN hang_hoa h ON h.MaHangHoa = 'TP001' WHERE m.loai_kho = 'nguyen_lieu';

INSERT INTO yeu_cau_nhap_nguyen_lieu
    (ma_yeu_cau, ma_ke_hoach, ma_nguyen_lieu, ten_nguyen_lieu, don_vi_tinh, so_luong, ngay_can,
     ghi_chu, ngay_tao, nha_cung_cap, han_su_dung_nhap, ma_kho, trang_thai, ma_nguoi_duyet, thoi_gian_duyet)
SELECT m.ma_yeu_cau, m.ma_yeu_cau, h.MaHangHoa, h.TenHangHoa, h.DonViTinh, 12 + m.dot,
       CURDATE() + INTERVAL 5 DAY, 'Nhập nguyên liệu cho kế hoạch sản xuất.',
       TIMESTAMP(CURDATE() - INTERVAL m.dot DAY, '08:00:00'),
       IF(m.dot = 2, 'NCC Bao Bì Việt', 'NCC An Phát'), CURDATE() + INTERVAL 1 YEAR,
       m.ma_kho, 'da_dieu_phoi', 'QL001', TIMESTAMP(CURDATE() - INTERVAL m.dot DAY, '09:00:00')
FROM mau_lap_phieu_nhap m JOIN hang_hoa h ON h.MaHangHoa = ELT(m.dot, 'NL001', 'NL003', 'NL005')
WHERE m.loai_kho = 'nguyen_lieu';

-- // Phiếu nhận một phần có liên kết yêu cầu, lô, kệ và chi tiết lý do. Lô mẫu đã cấp hết.
-- // Số tồn tại thời điểm import giữ theo bảng lô hiện hành.
INSERT INTO phieu_nhap_kho
    (ma_phieu_nhap, ma_phieu_yeu_cau, ngay_lap, ngay_nhap, ten_nguoi_lap, bo_phan_gui, nguon_nhap, trang_thai, ly_do_nhap_thieu)
SELECT CONCAT('PNK', m.ma_yeu_cau + IF(m.loai_kho = 'nguyen_lieu', 0, 100)),
       CONCAT(IF(m.loai_kho = 'nguyen_lieu', 'YCNNL', 'YCNTP'), m.ma_yeu_cau), CURDATE(), CURDATE(),
       u.ten_nhan_vien, IF(m.loai_kho = 'nguyen_lieu', 'Nhà cung cấp', 'Xưởng sản xuất'),
       IF(m.loai_kho = 'nguyen_lieu', 'NCC An Phát', 'Xưởng sản xuất'), 'partial', 'Giao trước một phần, phần còn lại giao đợt sau.'
FROM mau_lap_phieu_nhap m JOIN tai_khoan u ON u.ma_kho = m.ma_kho AND u.vai_tro = 'staff'
WHERE m.dot = 3;

INSERT INTO chi_tiet_phieu_nhap_kho
    (ma_phieu_nhap, so_thu_tu, ma_kho, ten_kho, ma_hang_hoa, ten_hang_hoa, don_vi_tinh, ma_lo,
     so_luong_yeu_cau, so_luong_thuc_nhan, ma_ke, ly_do_nhap_thieu)
SELECT r.ma_phieu_nhap, 1, m.ma_kho, w.ten_kho, h.MaHangHoa, h.TenHangHoa, h.DonViTinh,
       CONCAT('LPN', SUBSTRING(r.ma_phieu_nhap, 4), '-01'), 15, 5,
       (SELECT MIN(k.maKe) FROM ke_luu_tru k JOIN danh_muc_ke_luu_tru s ON s.MaKe = k.maKe
        WHERE k.maKho = m.ma_kho AND s.MaKho = m.ma_kho AND k.trangThai = 'Hoạt động'),
       r.ly_do_nhap_thieu
FROM mau_lap_phieu_nhap m JOIN phieu_nhap_kho r ON r.ma_phieu_nhap = CONCAT('PNK', m.ma_yeu_cau + IF(m.loai_kho = 'nguyen_lieu', 0, 100))
JOIN danh_muc_kho w ON w.ma_kho = m.ma_kho
JOIN hang_hoa h ON h.MaHangHoa = IF(m.loai_kho = 'nguyen_lieu', 'NL005', 'TP003') WHERE m.dot = 3;

INSERT INTO lo_hang (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, MaKe)
SELECT d.ma_lo, d.ma_hang_hoa, TIMESTAMP(r.ngay_nhap, '10:00:00'), x.ngay_san_xuat,
       COALESCE(x.han_su_dung, n.han_su_dung_nhap), 0, d.ma_kho, d.ma_ke
FROM mau_lap_phieu_nhap m JOIN phieu_nhap_kho r ON r.ma_phieu_nhap = CONCAT('PNK', m.ma_yeu_cau + IF(m.loai_kho = 'nguyen_lieu', 0, 100))
JOIN chi_tiet_phieu_nhap_kho d ON d.ma_phieu_nhap = r.ma_phieu_nhap
LEFT JOIN lo_thanh_pham_xuong x ON x.ma_lo = m.ma_yeu_cau AND m.loai_kho = 'thanh_pham'
LEFT JOIN yeu_cau_nhap_nguyen_lieu n ON n.ma_yeu_cau = m.ma_yeu_cau AND m.loai_kho = 'nguyen_lieu'
WHERE m.dot = 3;

DROP TEMPORARY TABLE mau_lap_phieu_nhap;

-- // Để trống 15 đơn vị ở hai kho mẫu sát sức chứa để vừa thử nhận một phần, vừa thử chặn vượt sức chứa.
UPDATE kho SET SucChua = SoLuongKho + 15
WHERE MaKho IN ('KNL02', 'KTP02') AND SucChua = SoLuongKho;

INSERT INTO bo_dem_ma_phieu_nhap_kho (khoa, so_tiep_theo)
SELECT 1, COALESCE(MAX(CAST(SUBSTRING(ma_phieu_nhap, 4) AS UNSIGNED)), 0) + 1
FROM phieu_nhap_kho WHERE ma_phieu_nhap REGEXP '^PNK[0-9]+$';

-- // TRA CỨU HÀNG TỒN KHO — cộng tồn trong các kho nguyên liệu và thành phẩm từ TONKHO.
-- // Hai mặt hàng mẫu tồn bằng 0 để kiểm tra khi bỏ chọn “Chỉ hiển thị hàng hóa còn tồn”.
INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon)
SELECT m.ma_kho, h.MaHangHoa, 0
FROM (
    SELECT 'KNL01' AS ma_kho, 'NL104' AS ma_hang
    UNION ALL SELECT 'KTP01', 'TP103'
) m
JOIN kho k ON k.MaKho = m.ma_kho
JOIN hang_hoa h ON h.MaHangHoa = m.ma_hang
LEFT JOIN ton_kho t ON t.MaKho = k.MaKho AND t.MaHangHoa = h.MaHangHoa
WHERE t.MaHangHoa IS NULL;

-- // THEO DÕI TRẠNG THÁI YÊU CẦU KHO — dữ liệu xuất nguyên liệu của xưởng sản xuất.
-- // YCX303 đã điều phối. YCX304 đã xuất bằng PXK304. Trạng thái nhập dựa trên số thực nhận từng dòng.
INSERT INTO yeu_cau_xuat_kho
    (MaPhieuYeuCau, LoaiYeuCau, NgayYeuCau, BoPhanGui, TrangThaiYeuCau, MaKho,
     MaKeHoachSanXuat, MaNguoiLap, MaNguoiDuyet, ThoiGianDuyet)
VALUES
    ('YCX303', 'Xuất kho', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '08:30:00'), 'Xưởng sản xuất',
     'Đã duyệt', 'KNL01', 113, 'XS001', 'QL001', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:30:00')),
    ('YCX304', 'Xuất kho', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '08:30:00'), 'Xưởng sản xuất',
     'Đã duyệt', 'KNL01', 116, 'XS001', 'QL001', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:15:00'));

INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau)
VALUES ('YCX303', 'NL003', 12), ('YCX303', 'NL005', 5), ('YCX304', 'NL003', 8);

INSERT INTO phieu_xuat_kho
    (MaPhieu, LoaiPhieu, NgayLap, TrangThaiPhieu, NguoiLap, MaKho, NgayXuat, MaPhieuYeuCau)
SELECT 'PXK304', 'Xuất kho nguyên liệu', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '13:30:00'),
       'Đã xuất', u.ten_nhan_vien, y.MaKho, CURDATE() - INTERVAL 3 DAY, y.MaPhieuYeuCau
FROM yeu_cau_xuat_kho y JOIN kho k ON k.MaKho = y.MaKho JOIN tai_khoan u ON u.ma_tai_khoan = k.NhanVienPhuTrach
WHERE y.MaPhieuYeuCau = 'YCX304';

INSERT INTO chi_tiet_phieu_xuat_kho (MaPhieu, MaHangHoa, MaLo, SoLuongXuat)
SELECT p.MaPhieu, d.MaHangHoa, l.MaLo, d.SoLuongYeuCau
FROM phieu_xuat_kho p JOIN chi_tiet_yeu_cau_xuat_kho d USING (MaPhieuYeuCau)
JOIN lo_hang l ON l.MaLo = 'LNL103' AND l.MaKho = p.MaKho AND l.MaHangHoa = d.MaHangHoa
WHERE p.MaPhieu = 'PXK304';

UPDATE lo_hang l JOIN chi_tiet_phieu_xuat_kho d ON d.MaLo = l.MaLo
SET l.SoLuongTon = l.SoLuongTon - d.SoLuongXuat
WHERE d.MaPhieu = 'PXK304';

UPDATE ton_kho t
JOIN phieu_xuat_kho p ON p.MaKho = t.MaKho
JOIN chi_tiet_phieu_xuat_kho d ON d.MaPhieu = p.MaPhieu AND d.MaHangHoa = t.MaHangHoa
SET t.SoLuongTon = t.SoLuongTon - d.SoLuongXuat
WHERE p.MaPhieu = 'PXK304';

UPDATE kho k
JOIN (SELECT MaKho, SUM(SoLuongTon) AS ton FROM ton_kho WHERE MaKho = 'KNL01' GROUP BY MaKho) t ON t.MaKho = k.MaKho
SET k.SoLuongKho = t.ton;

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
