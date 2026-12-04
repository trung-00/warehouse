-- ========================================================
-- DATABASE: HỆ THỐNG QUẢN LÝ KHO & SỰ CỐ
-- ========================================================
CREATE DATABASE IF NOT EXISTS warehouse_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE warehouse_db;

-- Tắt kiểm tra khóa ngoại tạm thời để xóa/tạo bảng sạch sẽ, tránh lỗi #1451
SET FOREIGN_KEY_CHECKS = 0;

-- Xóa bảng cũ theo thứ tự ràng buộc
DROP TABLE IF EXISTS NGUYENNHAN_CHENHLECH;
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
DROP TABLE IF EXISTS Ke;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS incidents;
DROP TABLE IF EXISTS purchase_orders;
DROP TABLE IF EXISTS inspection_reports;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS warehouses;

-- Bật lại kiểm tra khóa ngoại
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- 1. BẢNG KHO HÀNG (warehouses)
-- Gồm: 5 kho thành phẩm, 5 kho nguyên liệu, 1 kho thành phẩm lỗi
-- Tất cả các Mã (id) đều là String
-- --------------------------------------------------------
CREATE TABLE warehouses (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('thanh_pham', 'nguyen_lieu', 'loi') NOT NULL,
    address VARCHAR(200) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO warehouses (id, name, type, address) VALUES
-- 5 kho thành phẩm
('KTP01', 'Kho Thành Phẩm 1', 'thanh_pham', 'Khu A - Lô TP1, Cụm Kho Công Nghiệp'),
('KTP02', 'Kho Thành Phẩm 2', 'thanh_pham', 'Khu A - Lô TP2, Cụm Kho Công Nghiệp'),
('KTP03', 'Kho Thành Phẩm 3', 'thanh_pham', 'Khu A - Lô TP3, Cụm Kho Công Nghiệp'),
('KTP04', 'Kho Thành Phẩm 4', 'thanh_pham', 'Khu A - Lô TP4, Cụm Kho Công Nghiệp'),
('KTP05', 'Kho Thành Phẩm 5', 'thanh_pham', 'Khu A - Lô TP5, Cụm Kho Công Nghiệp'),
-- 5 kho nguyên liệu
('KNL01', 'Kho Nguyên Liệu 1', 'nguyen_lieu', 'Khu B - Lô NL1, Cụm Kho Công Nghiệp'),
('KNL02', 'Kho Nguyên Liệu 2', 'nguyen_lieu', 'Khu B - Lô NL2, Cụm Kho Công Nghiệp'),
('KNL03', 'Kho Nguyên Liệu 3', 'nguyen_lieu', 'Khu B - Lô NL3, Cụm Kho Công Nghiệp'),
('KNL04', 'Kho Nguyên Liệu 4', 'nguyen_lieu', 'Khu B - Lô NL4, Cụm Kho Công Nghiệp'),
('KNL05', 'Kho Nguyên Liệu 5', 'nguyen_lieu', 'Khu B - Lô NL5, Cụm Kho Công Nghiệp'),
-- 1 kho thành phẩm lỗi
('KTPL01', 'Kho Thành Phẩm Lỗi', 'loi', 'Khu C - Lô TPL, Khu Xử Lý Biệt Lập');

-- --------------------------------------------------------
-- 2. BẢNG NGƯỜI DÙNG (users)
-- Mật khẩu mặc định cho tất cả: "123"
-- --------------------------------------------------------
CREATE TABLE users (
    id VARCHAR(20) PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'purchaser', 'inspector') NOT NULL DEFAULT 'staff',
    warehouse_id VARCHAR(20) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (id, full_name, username, password, role, warehouse_id) VALUES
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
('KK001', 'Nguyễn Kiểm Kê', 'kiemke', '202cb962ac59075b964b07152d234b70', 'stocktaking', 'KTP01'),
('KH001', 'Nguyễn Kế Hoạch', 'kehoach', '202cb962ac59075b964b07152d234b70', 'planner', NULL),
('MH001', 'Bộ phận mua hàng', 'muahang', '$2y$10$4AYcImuln.j9wZi5fegYbueGhAZBcseiO.faZVBGqVp2S9fzkNH7i', 'purchaser', NULL),
('KD001', 'Bộ phận kiểm định', 'kiemdinh', '$2y$10$4AYcImuln.j9wZi5fegYbueGhAZBcseiO.faZVBGqVp2S9fzkNH7i', 'inspector', NULL);

CREATE TABLE inspection_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_groups JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    planner_id VARCHAR(20) NOT NULL,
    plan_key CHAR(32) NOT NULL,
    plan_code VARCHAR(20) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    request_lines JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_purchase_order_plan (planner_id, plan_key),
    FOREIGN KEY (planner_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. BẢNG SỰ CỐ KHO (incidents)
-- --------------------------------------------------------
CREATE TABLE incidents (
    id VARCHAR(30) PRIMARY KEY,
    report_date DATE NOT NULL,
    product_type VARCHAR(50) NOT NULL DEFAULT 'Thành phẩm',
    batch_code VARCHAR(50) NOT NULL,
    batch_name VARCHAR(150) NOT NULL,
    unit VARCHAR(50) NOT NULL,
    warehouse_id VARCHAR(20) NOT NULL,
    incident_name VARCHAR(100) NOT NULL,
    affected_quantity INT NOT NULL,
    description TEXT,
    solution VARCHAR(255) DEFAULT NULL,
    status ENUM('Chờ duyệt', 'Đang thực hiện', 'Chờ xác nhận', 'Hoàn thành') NOT NULL DEFAULT 'Chờ duyệt',
    reported_by VARCHAR(20) NOT NULL,
    resolved_by VARCHAR(20) NULL,
    solution_note TEXT NULL,
    completion_note TEXT NULL,
    rejection_note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_affected_quantity CHECK (affected_quantity > 0),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(id),
    FOREIGN KEY (reported_by) REFERENCES users(id),
    FOREIGN KEY (resolved_by) REFERENCES users(id),
    INDEX idx_incidents_status (status),
    INDEX idx_incidents_wh_date (warehouse_id, report_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO incidents (
    id, report_date, product_type, batch_code, batch_name, unit,
    warehouse_id, incident_name, affected_quantity, description,
    solution, status, reported_by, resolved_by, solution_note, completion_note
) VALUES
('SC001', '2026-10-23', 'Thành phẩm', 'Lo-TP-01', 'Nước khoáng đóng chai 500ml', 'Chai', 'KTP01', 'Rò rỉ nước', 15, 'Phát hiện 15 chai nước khoáng bị rò rỉ tại góc kệ A1', NULL, 'Chờ duyệt', 'NV001', NULL, NULL, NULL),
('SC002', '2026-10-24', 'Thành phẩm', 'Lo-TP-02', 'Nước ép cam đóng chai 1L', 'Chai', 'KTP01', 'Gần hết hạn', 120, 'Lô nước ép cam có hạn sử dụng còn dưới 30 ngày, số lượng tồn kho còn nhiều', NULL, 'Chờ duyệt', 'NV001', NULL, NULL, NULL),
('SC003', '2026-10-24', 'Thành phẩm', 'Lo-TP-03', 'Sữa tươi tiệt trùng 1L', 'Hộp', 'KTP01', 'Móp méo', 8, 'Phát hiện 8 hộp sữa bị móp góc do va chạm trong quá trình sắp xếp hàng', NULL, 'Chờ duyệt', 'NV001', NULL, NULL, NULL),
('SC004', '2026-10-25', 'Thành phẩm', 'Lo-TP-04', 'Nước tăng lực lon 250ml', 'Lon', 'KTP01', 'Rò rỉ nước', 5, 'Phát hiện 5 lon nước tăng lực bị rò rỉ tại tầng 2 kệ B3', NULL, 'Chờ duyệt', 'NV001', NULL, NULL, NULL),
('SC005', '2026-10-26', 'Thành phẩm', 'Lo-TP-05', 'Nước yến đóng chai 180ml', 'Chai', 'KTP01', 'Gần hết hạn', 60, 'Lô nước yến có hạn sử dụng còn 20 ngày, cần có kế hoạch luân chuyển hàng', NULL, 'Chờ duyệt', 'NV001', NULL, NULL, NULL),
('SC006', '2026-10-27', 'Thành phẩm', 'Lo-TP-06', 'Trà xanh đóng chai 450ml', 'Chai', 'KTP01', 'Móp méo', 12, 'Phát hiện 12 chai trà xanh bị biến dạng do bị chèn ép trong quá trình lưu kho', NULL, 'Chờ duyệt', 'NV001', NULL, NULL, NULL),
('SC007', '2026-10-28', 'Thành phẩm', 'Lo-TP-07', 'Nước dừa đóng chai 330ml', 'Chai', 'KTP01', 'Rò rỉ nước', 4, 'Phát hiện 4 chai nước dừa bị rò rỉ do nắp chai không kín trong quá trình bốc xếp', NULL, 'Chờ duyệt', 'NV001', NULL, NULL, NULL),
('SC008', '2026-10-20', 'Thành phẩm', 'Lo-TP-08', 'Nước ép táo đóng chai 1L', 'Chai', 'KTP01', 'Gần hết hạn', 45, 'Lô nước ép táo còn 25 ngày trước hạn sử dụng', 'Ưu tiên xuất kho', 'Hoàn thành', 'NV001', 'QL001', 'Ưu tiên xuất cho các đơn hàng để giảm lượng hàng tồn kho', 'Đã xuất kho toàn bộ 45 chai cho các đơn hàng ưu tiên, không còn hàng tồn trong lô'),
('SC009', '2026-10-21', 'Thành phẩm', 'Lo-TP-09', 'Nước ngọt có gas chai 1.5L', 'Chai', 'KTP01', 'Rò rỉ nước', 18, 'Phát hiện 18 chai nước ngọt bị nứt đáy tại pallet D1', 'Chuyển vào kho thành phẩm lỗi', 'Đang thực hiện', 'NV001', 'QL001', 'Cách ly 18 chai bị nứt và chuyển sang Kho Thành Phẩm Lỗi KTPL01', NULL),
('SC010', '2026-10-22', 'Thành phẩm', 'Lo-TP-10', 'Cà phê sữa đóng chai 250ml', 'Chai', 'KTP01', 'Móp méo', 25, 'Phát hiện 25 chai cà phê sữa bị móp, biến dạng trong quá trình dỡ hàng', 'Kiểm tra chất lượng sản phẩm', 'Đang thực hiện', 'NV001', 'QL001', 'Kiểm tra tình trạng chai, nắp và chất lượng đồ uống bên trong', NULL),
('SC011', '2026-10-29', 'Thành phẩm', 'Lo-TP-11', 'Sữa chua uống tiệt trùng 110ml', 'Chai', 'KTP01', 'Hết hạn', 50, 'Lô sữa chua uống đã quá hạn sử dụng 3 ngày tại kệ A3', 'Lập phiếu tiêu hủy', 'Chờ duyệt', 'NV001', NULL, NULL, NULL);


-- --------------------------------------------------------
-- 4. BẢNG THÔNG BÁO (notifications)
-- --------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_role ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'purchaser', 'inspector') NOT NULL,
    recipient_id VARCHAR(20) NULL,
    incident_id VARCHAR(30) NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (incident_id) REFERENCES incidents(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notif_recipient (recipient_role, recipient_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- PHÂN HỆ QUẢN LÝ XUẤT KHO & TỒN KHO HÀNG HÓA
-- ========================================================

-- 4.5. BẢNG NHÂN VIÊN QUẢN LÝ KHO (NHANVIENQUANLYKHO)
CREATE TABLE IF NOT EXISTS NHANVIENQUANLYKHO (
    MaNhanVien VARCHAR(20) PRIMARY KEY,
    TenNhanVien VARCHAR(100) NOT NULL,
    HoTen VARCHAR(100) NOT NULL,
    SoDienThoai VARCHAR(20) NULL,
    Email VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO NHANVIENQUANLYKHO (MaNhanVien, TenNhanVien, HoTen) VALUES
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
CREATE TABLE IF NOT EXISTS KHO (
    MaKho VARCHAR(20) PRIMARY KEY,
    TenKho VARCHAR(100) NOT NULL,
    LoaiKho VARCHAR(50) NOT NULL DEFAULT 'Kho thành phẩm',
    KhuVuc VARCHAR(100) DEFAULT NULL,
    SucChua INT DEFAULT 0,
    NhanVienPhuTrach VARCHAR(20) DEFAULT NULL,
    TrangThaiKho VARCHAR(50) NOT NULL DEFAULT 'Hoạt động',
    TrangThai VARCHAR(50) NOT NULL DEFAULT 'Hoạt động',
    SoLuongKho INT DEFAULT 0,
    DiaChi VARCHAR(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO KHO (MaKho, TenKho, LoaiKho, KhuVuc, SucChua, NhanVienPhuTrach, TrangThaiKho, TrangThai, DiaChi) VALUES
('KTP01', 'Kho Thành Phẩm 1', 'Kho thành phẩm', 'Khu A', 5000, 'NV001', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP1, Cụm Kho Công Nghiệp'),
('KTP02', 'Kho Thành Phẩm 2', 'Kho thành phẩm', 'Khu B', 4000, 'NV002', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP2, Cụm Kho Công Nghiệp'),
('KTP03', 'Kho Thành Phẩm 3', 'Kho thành phẩm', 'Khu A', 10000, 'NV003', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP3, Cụm Kho Công Nghiệp'),
('KTP04', 'Kho Thành Phẩm 4', 'Kho thành phẩm', 'Khu A', 5000, 'NV004', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP4, Cụm Kho Công Nghiệp'),
('KTP05', 'Kho Thành Phẩm 5', 'Kho thành phẩm', 'Khu A', 5000, 'NV005', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP5, Cụm Kho Công Nghiệp'),
('KNL01', 'Kho Nguyên Liệu 1', 'Kho nguyên liệu', 'Khu C', 6000, 'NV006', 'Hoạt động', 'Hoạt động', 'Khu B - Lô NL1, Cụm Kho Công Nghiệp'),
('KNL02', 'Kho Nguyên Liệu 2', 'Kho nguyên liệu', 'Khu D', 4500, 'NV007', 'Hoạt động', 'Hoạt động', 'Khu B - Lô NL2, Cụm Kho Công Nghiệp'),
('KNL03', 'Kho Nguyên Liệu 3', 'Kho nguyên liệu', 'Khu C', 5000, 'NV008', 'Hoạt động', 'Hoạt động', 'Khu B - Lô NL3, Cụm Kho Công Nghiệp'),
('KNL04', 'Kho Nguyên Liệu 4', 'Kho nguyên liệu', 'Khu D', 5000, 'NV009', 'Hoạt động', 'Hoạt động', 'Khu B - Lô NL4, Cụm Kho Công Nghiệp'),
('KNL05', 'Kho Nguyên Liệu 5', 'Kho nguyên liệu', 'Khu A', 3000, 'NV010', 'Hoạt động', 'Hoạt động', 'Khu B - Lô NL5, Cụm Kho Công Nghiệp'),
('KTPL01', 'Kho Thành Phẩm Lỗi 1', 'Kho thành phẩm lỗi', 'Khu E', 2000, NULL, 'Ngừng hoạt động', 'Ngừng hoạt động', 'Khu C - Lô TPL, Khu Xử Lý Biệt Lập')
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
CREATE TABLE IF NOT EXISTS HANGHOA (
    MaHangHoa VARCHAR(20) PRIMARY KEY,
    TenHangHoa VARCHAR(150) NOT NULL,
    DonViTinh VARCHAR(50) NOT NULL,
    LoaiHang VARCHAR(50) NOT NULL DEFAULT 'Thành phẩm',
    DungTich VARCHAR(30) NULL,
    DangKinhDoanh TINYINT(1) NOT NULL DEFAULT 1,
    TonToiThieu INT NOT NULL DEFAULT 600,
    TonToiDa INT NOT NULL DEFAULT 1300
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO HANGHOA (MaHangHoa, TenHangHoa, DonViTinh, LoaiHang, TonToiThieu, TonToiDa) VALUES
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
('HH001', 'Nước tinh khiết đóng chai 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('HH002', 'Nước tinh khiết đóng chai 350ml', 'Chai', 'Thành phẩm', 600, 1300),
('HH003', 'Nước tinh khiết đóng chai 1.5L', 'Chai', 'Thành phẩm', 600, 1300),
('HH004', 'Phôi chai PET 500ml', 'Cái', 'Nguyên liệu', 600, 1300),
('HH005', 'Nước khoáng thiên nhiên 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('HH006', 'Nước tinh khiết bình 19L', 'Bình', 'Thành phẩm', 600, 1300),
('HH007', 'Nước khoáng đóng chai 350ml', 'Chai', 'Thành phẩm', 600, 1300),
('NVL001', 'Phôi chai PET 1.5L', 'Cái', 'Nguyên liệu', 600, 1300),
('NVL002', 'Nắp chai nhựa HDPE', 'Cái', 'Nguyên liệu', 600, 1300),
('NVL003', 'Nhãn màng co chai 500ml', 'Cuộn', 'Nguyên liệu', 600, 1300),
('NVL004', 'Thùng carton 24 chai 500ml', 'Thùng', 'Nguyên liệu', 600, 1300),
('NVL005', 'Màng co lốc 6 chai', 'Cuộn', 'Nguyên liệu', 600, 1300),
('NVL006', 'Lõi lọc tinh RO 20 inch', 'Cái', 'Nguyên liệu', 600, 1300),
('H-001', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('H-002', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('H-003', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('H-004', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('H-005', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('H-007', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('H-008', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300),
('H-009', 'Nước Aquafina 500ml', 'Chai', 'Thành phẩm', 600, 1300)
ON DUPLICATE KEY UPDATE
    TenHangHoa = VALUES(TenHangHoa),
    DonViTinh = VALUES(DonViTinh),
    LoaiHang = VALUES(LoaiHang),
    TonToiThieu = VALUES(TonToiThieu),
    TonToiDa = VALUES(TonToiDa);

-- 7. BẢNG KỆ LƯU TRỮ (KELUUTRU)
CREATE TABLE IF NOT EXISTS KELUUTRU (
    MaKe VARCHAR(20) PRIMARY KEY,
    TenKe VARCHAR(100) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    ViTri VARCHAR(100),
    FOREIGN KEY (MaKho) REFERENCES KHO(MaKho) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO KELUUTRU (MaKe, TenKe, MaKho, ViTri) VALUES
('KE01', 'Kệ A1 - Tầng 1', 'KTP01', 'Khu A Dãy 1'),
('KE02', 'Kệ A2 - Tầng 2', 'KTP01', 'Khu A Dãy 2'),
('KE03', 'Kệ B1 - Tầng 1', 'KTP01', 'Khu B Dãy 1')
ON DUPLICATE KEY UPDATE TenKe = VALUES(TenKe);

-- 8. BẢNG LÔ HÀNG (LOHANG)
CREATE TABLE IF NOT EXISTS LOHANG (
    MaLo VARCHAR(30) PRIMARY KEY,
    MaHangHoa VARCHAR(20) NOT NULL,
    NgayNhap DATETIME NOT NULL,
    NgaySanXuat DATE NULL,
    HanSuDung DATE NOT NULL,
    SoLuongTon INT NOT NULL DEFAULT 0,
    MaKho VARCHAR(20) NOT NULL,
    MaKe VARCHAR(20) NULL,
    FOREIGN KEY (MaHangHoa) REFERENCES HANGHOA(MaHangHoa) ON DELETE RESTRICT,
    FOREIGN KEY (MaKho) REFERENCES KHO(MaKho) ON DELETE CASCADE,
    FOREIGN KEY (MaKe) REFERENCES KELUUTRU(MaKe) ON DELETE SET NULL,
    INDEX idx_lohang_fefo (MaHangHoa, MaKho, HanSuDung, NgayNhap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO LOHANG (MaLo, MaHangHoa, NgayNhap, NgaySanXuat, HanSuDung, SoLuongTon, MaKho, MaKe) VALUES
('Lo-TP-01', 'HH001', '2026-09-01 08:00:00', NULL, '2027-03-01', 0, 'KTP01', 'KE01'),
('Lo-TP-02', 'HH002', '2026-09-15 08:00:00', NULL, '2027-04-01', 0, 'KTP01', 'KE02'),
('Lo-TP-03', 'HH003', '2026-09-25 08:00:00', NULL, '2027-06-01', 0, 'KTP01', 'KE03'),
('Lo-TP-04', 'HH001', '2026-09-10 09:00:00', NULL, '2027-05-01', 0, 'KTP01', 'KE01'),
('Lo-TP-05', 'HH002', '2026-09-20 10:00:00', NULL, '2027-07-01', 0, 'KTP01', 'KE02'),
('Lo-TP-06', 'HH002', '2026-09-22 08:00:00', NULL, '2027-08-01', 0, 'KTP01', 'KE02'),
('Lo-TP-07', 'HH003', '2026-09-28 09:00:00', NULL, '2027-09-01', 0, 'KTP01', 'KE03'),
('LO-NL-01', 'NVL001', '2026-09-15 08:30:00', NULL, '2027-10-15', 0, 'KNL01', NULL),
('LO-NL-02', 'NVL002', '2026-09-18 09:15:00', NULL, '2027-09-20', 0, 'KNL01', NULL),
('LO-NL-03', 'NVL003', '2026-09-20 10:00:00', NULL, '2027-11-01', 0, 'KNL01', NULL),
('LO-NL-101', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 296 DAY), 800, 'KNL01', NULL),
('LO-NL-102', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 94 DAY), 600, 'KNL01', NULL),
('LO-NL-103', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 143 DAY), 1450, 'KNL01', NULL),
('LO-NL-104', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 210 DAY), 1150, 'KNL01', NULL),
('LO-NL-105', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 9 DAY), 950, 'KNL01', NULL),
('LO-NL-106', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 455 DAY), 900, 'KNL01', NULL),
('LO-NL-107', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 98 DAY), 1150, 'KNL01', NULL),
('LO-NL-108', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 72 DAY), 900, 'KNL01', NULL),
('LO-NL-109', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 122 DAY), 1000, 'KNL01', NULL),
('LO-NL-110', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 1050, 'KNL01', NULL),
('LO-NL-111', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 49 DAY), 850, 'KNL01', NULL),
('LO-NL-112', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 314 DAY), 900, 'KNL01', NULL),
('LO-NL-113', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 432 DAY), 600, 'KNL01', NULL),
('LO-NL-114', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 544 DAY), 1000, 'KNL01', NULL),
('LO-NL-115', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 87 DAY), 950, 'KNL01', NULL),
('LO-NL-116', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 296 DAY), 1350, 'KNL01', NULL),
('LO-NL-117', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 9 DAY), 1050, 'KNL01', NULL),
('LO-NL-118', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 519 DAY), 1100, 'KNL01', NULL),
('LO-NL-119', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 569 DAY), 800, 'KNL01', NULL),
('LO-NL-120', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 560 DAY), 950, 'KNL01', NULL),
('LO-NL-201', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 292 DAY), 1200, 'KNL02', NULL),
('LO-NL-202', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 571 DAY), 550, 'KNL02', NULL),
('LO-NL-203', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 251 DAY), 1450, 'KNL02', NULL),
('LO-NL-204', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 569 DAY), 1050, 'KNL02', NULL),
('LO-NL-205', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 13 DAY), 800, 'KNL02', NULL),
('LO-NL-206', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 244 DAY), 950, 'KNL02', NULL),
('LO-NL-207', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 332 DAY), 1000, 'KNL02', NULL),
('LO-NL-208', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 289 DAY), 1100, 'KNL02', NULL),
('LO-NL-209', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 62 DAY), 1100, 'KNL02', NULL),
('LO-NL-210', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 1100, 'KNL02', NULL),
('LO-NL-211', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 384 DAY), 900, 'KNL02', NULL),
('LO-NL-212', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 397 DAY), 1050, 'KNL02', NULL),
('LO-NL-213', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 429 DAY), 550, 'KNL02', NULL),
('LO-NL-214', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 462 DAY), 1100, 'KNL02', NULL),
('LO-NL-215', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 149 DAY), 1050, 'KNL02', NULL),
('LO-NL-216', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 228 DAY), 1400, 'KNL02', NULL),
('LO-NL-217', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 13 DAY), 1100, 'KNL02', NULL),
('LO-NL-218', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 496 DAY), 1100, 'KNL02', NULL),
('LO-NL-219', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 357 DAY), 1050, 'KNL02', NULL),
('LO-NL-220', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 157 DAY), 700, 'KNL02', NULL),
('LO-NL-301', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 61 DAY), 1200, 'KNL03', NULL),
('LO-NL-302', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 193 DAY), 550, 'KNL03', NULL),
('LO-NL-303', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 221 DAY), 1300, 'KNL03', NULL),
('LO-NL-304', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 457 DAY), 1100, 'KNL03', NULL),
('LO-NL-305', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 17 DAY), 1000, 'KNL03', NULL),
('LO-NL-306', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 128 DAY), 1000, 'KNL03', NULL),
('LO-NL-307', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 500 DAY), 1050, 'KNL03', NULL),
('LO-NL-308', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 103 DAY), 1350, 'KNL03', NULL),
('LO-NL-309', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 216 DAY), 850, 'KNL03', NULL),
('LO-NL-310', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 900, 'KNL03', NULL),
('LO-NL-311', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 270 DAY), 1100, 'KNL03', NULL),
('LO-NL-312', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 619 DAY), 850, 'KNL03', NULL),
('LO-NL-313', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 618 DAY), 550, 'KNL03', NULL),
('LO-NL-314', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 75 DAY), 1050, 'KNL03', NULL),
('LO-NL-315', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 404 DAY), 1100, 'KNL03', NULL),
('LO-NL-316', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 165 DAY), 1350, 'KNL03', NULL),
('LO-NL-317', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 17 DAY), 850, 'KNL03', NULL),
('LO-NL-318', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 55 DAY), 1150, 'KNL03', NULL),
('LO-NL-319', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 566 DAY), 950, 'KNL03', NULL),
('LO-NL-320', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 412 DAY), 950, 'KNL03', NULL),
('LO-NL-401', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 594 DAY), 1100, 'KNL04', NULL),
('LO-NL-402', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 565 DAY), 500, 'KNL04', NULL),
('LO-NL-403', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 554 DAY), 1450, 'KNL04', NULL),
('LO-NL-404', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 207 DAY), 1350, 'KNL04', NULL),
('LO-NL-405', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 900, 'KNL04', NULL),
('LO-NL-406', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 616 DAY), 1050, 'KNL04', NULL),
('LO-NL-407', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 135 DAY), 950, 'KNL04', NULL),
('LO-NL-408', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 125 DAY), 700, 'KNL04', NULL),
('LO-NL-409', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 92 DAY), 1050, 'KNL04', NULL),
('LO-NL-410', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 23 DAY), 1000, 'KNL04', NULL),
('LO-NL-411', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 414 DAY), 1200, 'KNL04', NULL),
('LO-NL-412', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 243 DAY), 1100, 'KNL04', NULL),
('LO-NL-413', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 421 DAY), 550, 'KNL04', NULL),
('LO-NL-414', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 99 DAY), 1050, 'KNL04', NULL),
('LO-NL-415', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 501 DAY), 950, 'KNL04', NULL),
('LO-NL-416', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 453 DAY), 1350, 'KNL04', NULL),
('LO-NL-417', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 1100, 'KNL04', NULL),
('LO-NL-418', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 452 DAY), 1100, 'KNL04', NULL),
('LO-NL-419', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 227 DAY), 1050, 'KNL04', NULL),
('LO-NL-420', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 557 DAY), 950, 'KNL04', NULL),
('LO-NL-501', 'NL001', DATE_SUB(NOW(), INTERVAL 33 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 491 DAY), 800, 'KNL05', NULL),
('LO-NL-502', 'NL002', DATE_SUB(NOW(), INTERVAL 36 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 154 DAY), 500, 'KNL05', NULL),
('LO-NL-503', 'NL003', DATE_SUB(NOW(), INTERVAL 39 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 611 DAY), 1400, 'KNL05', NULL),
('LO-NL-504', 'NL004', DATE_SUB(NOW(), INTERVAL 42 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 258 DAY), 1200, 'KNL05', NULL),
('LO-NL-505', 'NL005', DATE_SUB(NOW(), INTERVAL 45 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 1150, 'KNL05', NULL),
('LO-NL-506', 'NL006', DATE_SUB(NOW(), INTERVAL 48 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 351 DAY), 1150, 'KNL05', NULL),
('LO-NL-507', 'NL007', DATE_SUB(NOW(), INTERVAL 51 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 393 DAY), 1150, 'KNL05', NULL),
('LO-NL-508', 'NL008', DATE_SUB(NOW(), INTERVAL 54 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 168 DAY), 1150, 'KNL05', NULL),
('LO-NL-509', 'NL009', DATE_SUB(NOW(), INTERVAL 57 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 91 DAY), 950, 'KNL05', NULL),
('LO-NL-510', 'NL010', DATE_SUB(NOW(), INTERVAL 60 DAY), NULL, DATE_SUB(CURDATE(), INTERVAL 28 DAY), 1050, 'KNL05', NULL),
('LO-NL-511', 'NL011', DATE_SUB(NOW(), INTERVAL 63 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 536 DAY), 1100, 'KNL05', NULL),
('LO-NL-512', 'NL012', DATE_SUB(NOW(), INTERVAL 66 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 159 DAY), 950, 'KNL05', NULL),
('LO-NL-513', 'NL013', DATE_SUB(NOW(), INTERVAL 69 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 366 DAY), 500, 'KNL05', NULL),
('LO-NL-514', 'NL014', DATE_SUB(NOW(), INTERVAL 72 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 423 DAY), 950, 'KNL05', NULL),
('LO-NL-515', 'NL015', DATE_SUB(NOW(), INTERVAL 75 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 94 DAY), 1000, 'KNL05', NULL),
('LO-NL-516', 'NL016', DATE_SUB(NOW(), INTERVAL 78 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 607 DAY), 1300, 'KNL05', NULL),
('LO-NL-517', 'NL017', DATE_SUB(NOW(), INTERVAL 81 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 950, 'KNL05', NULL),
('LO-NL-518', 'NL018', DATE_SUB(NOW(), INTERVAL 84 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 564 DAY), 1000, 'KNL05', NULL),
('LO-NL-519', 'NL019', DATE_SUB(NOW(), INTERVAL 87 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 147 DAY), 750, 'KNL05', NULL),
('LO-NL-520', 'NL020', DATE_SUB(NOW(), INTERVAL 90 DAY), NULL, DATE_ADD(CURDATE(), INTERVAL 175 DAY), 800, 'KNL05', NULL),
('Lo-TP-101', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 114 DAY), DATE_ADD(CURDATE(), INTERVAL 251 DAY), 500, 'KTP01', 'KE01'),
('Lo-TP-102', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 256 DAY), DATE_ADD(CURDATE(), INTERVAL 109 DAY), 800, 'KTP01', 'KE02'),
('Lo-TP-103', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 137 DAY), DATE_ADD(CURDATE(), INTERVAL 228 DAY), 1200, 'KTP01', 'KE03'),
('Lo-TP-104', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 263 DAY), DATE_ADD(CURDATE(), INTERVAL 102 DAY), 1350, 'KTP01', 'KE01'),
('Lo-TP-105', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 228 DAY), DATE_ADD(CURDATE(), INTERVAL 137 DAY), 800, 'KTP01', 'KE02'),
('Lo-TP-106', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 356 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), 850, 'KTP01', 'KE03'),
('Lo-TP-107', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 256 DAY), DATE_ADD(CURDATE(), INTERVAL 109 DAY), 1100, 'KTP01', 'KE01'),
('Lo-TP-108', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 256 DAY), DATE_ADD(CURDATE(), INTERVAL 109 DAY), 1050, 'KTP01', 'KE02'),
('Lo-TP-109', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 36 DAY), DATE_ADD(CURDATE(), INTERVAL 329 DAY), 850, 'KTP01', 'KE03'),
('Lo-TP-110', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 230 DAY), DATE_ADD(CURDATE(), INTERVAL 135 DAY), 1000, 'KTP01', 'KE01'),
('Lo-TP-111', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 373 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), 1150, 'KTP01', 'KE02'),
('Lo-TP-112', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 82 DAY), DATE_ADD(CURDATE(), INTERVAL 283 DAY), 600, 'KTP01', 'KE03'),
('Lo-TP-113', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 187 DAY), DATE_ADD(CURDATE(), INTERVAL 178 DAY), 1350, 'KTP01', 'KE01'),
('Lo-TP-114', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 219 DAY), DATE_ADD(CURDATE(), INTERVAL 146 DAY), 1050, 'KTP01', 'KE02'),
('Lo-TP-115', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 107 DAY), DATE_ADD(CURDATE(), INTERVAL 258 DAY), 550, 'KTP01', 'KE03'),
('Lo-TP-116', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 180 DAY), DATE_ADD(CURDATE(), INTERVAL 185 DAY), 850, 'KTP01', 'KE01'),
('Lo-TP-117', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 149 DAY), DATE_ADD(CURDATE(), INTERVAL 216 DAY), 850, 'KTP01', 'KE02'),
('Lo-TP-118', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 356 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), 800, 'KTP01', 'KE03'),
('Lo-TP-119', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 78 DAY), DATE_ADD(CURDATE(), INTERVAL 287 DAY), 800, 'KTP01', 'KE01'),
('Lo-TP-120', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 29 DAY), DATE_ADD(CURDATE(), INTERVAL 336 DAY), 1000, 'KTP01', 'KE02'),
('Lo-TP-201', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 94 DAY), DATE_ADD(CURDATE(), INTERVAL 271 DAY), 550, 'KTP02', NULL),
('Lo-TP-202', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 271 DAY), DATE_ADD(CURDATE(), INTERVAL 94 DAY), 1000, 'KTP02', NULL),
('Lo-TP-203', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 195 DAY), DATE_ADD(CURDATE(), INTERVAL 170 DAY), 950, 'KTP02', NULL),
('Lo-TP-204', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 235 DAY), DATE_ADD(CURDATE(), INTERVAL 130 DAY), 1500, 'KTP02', NULL),
('Lo-TP-205', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 188 DAY), DATE_ADD(CURDATE(), INTERVAL 177 DAY), 750, 'KTP02', NULL),
('Lo-TP-206', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 351 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 900, 'KTP02', NULL),
('Lo-TP-207', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 141 DAY), DATE_ADD(CURDATE(), INTERVAL 224 DAY), 900, 'KTP02', NULL),
('Lo-TP-208', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 130 DAY), DATE_ADD(CURDATE(), INTERVAL 235 DAY), 900, 'KTP02', NULL),
('Lo-TP-209', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 150 DAY), DATE_ADD(CURDATE(), INTERVAL 215 DAY), 850, 'KTP02', NULL),
('Lo-TP-210', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 214 DAY), DATE_ADD(CURDATE(), INTERVAL 151 DAY), 750, 'KTP02', NULL),
('Lo-TP-211', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 377 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 750, 'KTP02', NULL),
('Lo-TP-212', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 93 DAY), DATE_ADD(CURDATE(), INTERVAL 272 DAY), 1000, 'KTP02', NULL),
('Lo-TP-213', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 76 DAY), DATE_ADD(CURDATE(), INTERVAL 289 DAY), 1400, 'KTP02', NULL),
('Lo-TP-214', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 248 DAY), DATE_ADD(CURDATE(), INTERVAL 117 DAY), 1200, 'KTP02', NULL),
('Lo-TP-215', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 52 DAY), DATE_ADD(CURDATE(), INTERVAL 313 DAY), 500, 'KTP02', NULL),
('Lo-TP-216', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 247 DAY), DATE_ADD(CURDATE(), INTERVAL 118 DAY), 1300, 'KTP02', NULL),
('Lo-TP-217', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 254 DAY), DATE_ADD(CURDATE(), INTERVAL 111 DAY), 1000, 'KTP02', NULL),
('Lo-TP-218', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 351 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 800, 'KTP02', NULL),
('Lo-TP-219', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 99 DAY), DATE_ADD(CURDATE(), INTERVAL 266 DAY), 1050, 'KTP02', NULL),
('Lo-TP-220', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 209 DAY), DATE_ADD(CURDATE(), INTERVAL 156 DAY), 1250, 'KTP02', NULL),
('Lo-TP-301', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 196 DAY), DATE_ADD(CURDATE(), INTERVAL 169 DAY), 600, 'KTP03', NULL),
('Lo-TP-302', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 257 DAY), DATE_ADD(CURDATE(), INTERVAL 108 DAY), 750, 'KTP03', NULL),
('Lo-TP-303', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 266 DAY), DATE_ADD(CURDATE(), INTERVAL 99 DAY), 1150, 'KTP03', NULL),
('Lo-TP-304', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 115 DAY), DATE_ADD(CURDATE(), INTERVAL 250 DAY), 1450, 'KTP03', NULL),
('Lo-TP-305', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 259 DAY), DATE_ADD(CURDATE(), INTERVAL 106 DAY), 1050, 'KTP03', NULL),
('Lo-TP-306', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 346 DAY), DATE_ADD(CURDATE(), INTERVAL 19 DAY), 1150, 'KTP03', NULL),
('Lo-TP-307', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 161 DAY), DATE_ADD(CURDATE(), INTERVAL 204 DAY), 1100, 'KTP03', NULL),
('Lo-TP-308', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 227 DAY), DATE_ADD(CURDATE(), INTERVAL 138 DAY), 1400, 'KTP03', NULL),
('Lo-TP-309', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 159 DAY), DATE_ADD(CURDATE(), INTERVAL 206 DAY), 1100, 'KTP03', NULL),
('Lo-TP-310', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 114 DAY), DATE_ADD(CURDATE(), INTERVAL 251 DAY), 1100, 'KTP03', NULL),
('Lo-TP-311', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 381 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), 1050, 'KTP03', NULL),
('Lo-TP-312', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 145 DAY), DATE_ADD(CURDATE(), INTERVAL 220 DAY), 1100, 'KTP03', NULL),
('Lo-TP-313', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 128 DAY), DATE_ADD(CURDATE(), INTERVAL 237 DAY), 1350, 'KTP03', NULL),
('Lo-TP-314', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 72 DAY), DATE_ADD(CURDATE(), INTERVAL 293 DAY), 850, 'KTP03', NULL),
('Lo-TP-315', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 205 DAY), DATE_ADD(CURDATE(), INTERVAL 160 DAY), 550, 'KTP03', NULL),
('Lo-TP-316', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 151 DAY), DATE_ADD(CURDATE(), INTERVAL 214 DAY), 950, 'KTP03', NULL),
('Lo-TP-317', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 84 DAY), DATE_ADD(CURDATE(), INTERVAL 281 DAY), 900, 'KTP03', NULL),
('Lo-TP-318', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 346 DAY), DATE_ADD(CURDATE(), INTERVAL 19 DAY), 850, 'KTP03', NULL),
('Lo-TP-319', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 247 DAY), DATE_ADD(CURDATE(), INTERVAL 118 DAY), 1100, 'KTP03', NULL),
('Lo-TP-320', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 255 DAY), DATE_ADD(CURDATE(), INTERVAL 110 DAY), 950, 'KTP03', NULL),
('Lo-TP-401', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 201 DAY), DATE_ADD(CURDATE(), INTERVAL 164 DAY), 600, 'KTP04', NULL),
('Lo-TP-402', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 76 DAY), DATE_ADD(CURDATE(), INTERVAL 289 DAY), 1050, 'KTP04', NULL),
('Lo-TP-403', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 76 DAY), DATE_ADD(CURDATE(), INTERVAL 289 DAY), 850, 'KTP04', NULL),
('Lo-TP-404', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 193 DAY), DATE_ADD(CURDATE(), INTERVAL 172 DAY), 1350, 'KTP04', NULL),
('Lo-TP-405', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 113 DAY), DATE_ADD(CURDATE(), INTERVAL 252 DAY), 1150, 'KTP04', NULL),
('Lo-TP-406', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 341 DAY), DATE_ADD(CURDATE(), INTERVAL 24 DAY), 900, 'KTP04', NULL),
('Lo-TP-407', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 231 DAY), DATE_ADD(CURDATE(), INTERVAL 134 DAY), 800, 'KTP04', NULL),
('Lo-TP-408', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 132 DAY), DATE_ADD(CURDATE(), INTERVAL 233 DAY), 1400, 'KTP04', NULL),
('Lo-TP-409', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 96 DAY), DATE_ADD(CURDATE(), INTERVAL 269 DAY), 800, 'KTP04', NULL),
('Lo-TP-410', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 105 DAY), DATE_ADD(CURDATE(), INTERVAL 260 DAY), 1100, 'KTP04', NULL),
('Lo-TP-411', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 385 DAY), DATE_SUB(CURDATE(), INTERVAL 20 DAY), 1000, 'KTP04', NULL),
('Lo-TP-412', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 86 DAY), DATE_ADD(CURDATE(), INTERVAL 279 DAY), 1000, 'KTP04', NULL),
('Lo-TP-413', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 67 DAY), DATE_ADD(CURDATE(), INTERVAL 298 DAY), 1350, 'KTP04', NULL),
('Lo-TP-414', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 98 DAY), DATE_ADD(CURDATE(), INTERVAL 267 DAY), 900, 'KTP04', NULL),
('Lo-TP-415', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 268 DAY), DATE_ADD(CURDATE(), INTERVAL 97 DAY), 650, 'KTP04', NULL),
('Lo-TP-416', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 102 DAY), DATE_ADD(CURDATE(), INTERVAL 263 DAY), 700, 'KTP04', NULL),
('Lo-TP-417', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 236 DAY), DATE_ADD(CURDATE(), INTERVAL 129 DAY), 750, 'KTP04', NULL),
('Lo-TP-418', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 341 DAY), DATE_ADD(CURDATE(), INTERVAL 24 DAY), 1100, 'KTP04', NULL),
('Lo-TP-419', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 62 DAY), DATE_ADD(CURDATE(), INTERVAL 303 DAY), 750, 'KTP04', NULL),
('Lo-TP-420', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 205 DAY), DATE_ADD(CURDATE(), INTERVAL 160 DAY), 600, 'KTP04', NULL),
('Lo-TP-501', 'TP001', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 160 DAY), DATE_ADD(CURDATE(), INTERVAL 205 DAY), 600, 'KTP05', NULL),
('Lo-TP-502', 'TP002', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 156 DAY), DATE_ADD(CURDATE(), INTERVAL 209 DAY), 1050, 'KTP05', NULL),
('Lo-TP-503', 'TP003', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 227 DAY), DATE_ADD(CURDATE(), INTERVAL 138 DAY), 1100, 'KTP05', NULL),
('Lo-TP-504', 'TP004', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 125 DAY), DATE_ADD(CURDATE(), INTERVAL 240 DAY), 1350, 'KTP05', NULL),
('Lo-TP-505', 'TP005', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 206 DAY), DATE_ADD(CURDATE(), INTERVAL 159 DAY), 750, 'KTP05', NULL),
('Lo-TP-506', 'TP006', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 336 DAY), DATE_ADD(CURDATE(), INTERVAL 29 DAY), 1150, 'KTP05', NULL),
('Lo-TP-507', 'TP007', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 260 DAY), DATE_ADD(CURDATE(), INTERVAL 105 DAY), 900, 'KTP05', NULL),
('Lo-TP-508', 'TP008', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 145 DAY), DATE_ADD(CURDATE(), INTERVAL 220 DAY), 700, 'KTP05', NULL),
('Lo-TP-509', 'TP009', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 227 DAY), DATE_ADD(CURDATE(), INTERVAL 138 DAY), 1150, 'KTP05', NULL),
('Lo-TP-510', 'TP010', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 204 DAY), DATE_ADD(CURDATE(), INTERVAL 161 DAY), 850, 'KTP05', NULL),
('Lo-TP-511', 'TP011', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 389 DAY), DATE_SUB(CURDATE(), INTERVAL 24 DAY), 1000, 'KTP05', NULL),
('Lo-TP-512', 'TP012', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 218 DAY), DATE_ADD(CURDATE(), INTERVAL 147 DAY), 900, 'KTP05', NULL),
('Lo-TP-513', 'TP013', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 112 DAY), DATE_ADD(CURDATE(), INTERVAL 253 DAY), 1400, 'KTP05', NULL),
('Lo-TP-514', 'TP014', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 94 DAY), DATE_ADD(CURDATE(), INTERVAL 271 DAY), 800, 'KTP05', NULL),
('Lo-TP-515', 'TP015', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 255 DAY), DATE_ADD(CURDATE(), INTERVAL 110 DAY), 600, 'KTP05', NULL),
('Lo-TP-516', 'TP016', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 216 DAY), DATE_ADD(CURDATE(), INTERVAL 149 DAY), 650, 'KTP05', NULL),
('Lo-TP-517', 'TP017', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 277 DAY), DATE_ADD(CURDATE(), INTERVAL 88 DAY), 1200, 'KTP05', NULL),
('Lo-TP-518', 'TP018', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 336 DAY), DATE_ADD(CURDATE(), INTERVAL 29 DAY), 850, 'KTP05', NULL),
('Lo-TP-519', 'TP019', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 75 DAY), DATE_ADD(CURDATE(), INTERVAL 290 DAY), 1000, 'KTP05', NULL),
('Lo-TP-520', 'TP020', DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 159 DAY), DATE_ADD(CURDATE(), INTERVAL 206 DAY), 850, 'KTP05', NULL)
ON DUPLICATE KEY UPDATE
    SoLuongTon = VALUES(SoLuongTon),
    NgaySanXuat = VALUES(NgaySanXuat),
    HanSuDung = VALUES(HanSuDung),
    NgayNhap = VALUES(NgayNhap);

-- 9. BẢNG TỒN KHO (TONKHO)
CREATE TABLE IF NOT EXISTS TONKHO (
    MaKho VARCHAR(20) NOT NULL,
    MaHangHoa VARCHAR(20) NOT NULL,
    SoLuongTon INT NOT NULL DEFAULT 0,
    TonToiThieu INT NULL DEFAULT NULL,
    TonToiDa INT NULL DEFAULT NULL,
    NgaySanXuatDanhMuc DATE NULL,
    HanSuDungDanhMuc DATE NULL,
    PRIMARY KEY (MaKho, MaHangHoa),
    FOREIGN KEY (MaKho) REFERENCES KHO(MaKho) ON DELETE CASCADE,
    FOREIGN KEY (MaHangHoa) REFERENCES HANGHOA(MaHangHoa) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO TONKHO (MaKho, MaHangHoa, SoLuongTon, TonToiThieu, TonToiDa) VALUES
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

-- 10. BẢNG PHIẾU YÊU CẦU XUẤT KHO (PHIEUYEUCAUKHO)
CREATE TABLE IF NOT EXISTS PHIEUYEUCAUKHO (
    MaPhieuYeuCau VARCHAR(30) PRIMARY KEY,
    LoaiYeuCau VARCHAR(50) NOT NULL DEFAULT 'Xuất kho',
    NgayYeuCau DATETIME NOT NULL,
    BoPhanGui VARCHAR(100) NOT NULL,
    TrangThaiYeuCau ENUM('Chờ duyệt', 'Đã duyệt', 'Từ chối') NOT NULL DEFAULT 'Chờ duyệt',
    MaKho VARCHAR(20) NOT NULL,
    FOREIGN KEY (MaKho) REFERENCES KHO(MaKho) ON DELETE RESTRICT,
    INDEX idx_pyck_kho_trangthai (MaKho, TrangThaiYeuCau)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO PHIEUYEUCAUKHO (MaPhieuYeuCau, LoaiYeuCau, NgayYeuCau, BoPhanGui, TrangThaiYeuCau, MaKho) VALUES
('YCX001', 'Xuất kho', '2026-10-28 08:30:00', 'Bộ phận Bán hàng', 'Đã duyệt', 'KTP01'),
('YCX002', 'Xuất kho', '2026-10-29 09:15:00', 'Bộ phận Bán hàng', 'Chờ duyệt', 'KTP01'),
('YCX003', 'Xuất kho', '2026-10-30 10:00:00', 'Bộ phận Sản xuất', 'Từ chối', 'KTP01'),
('YCX004', 'Xuất kho', '2026-10-31 14:20:00', 'Bộ phận Bán hàng', 'Đã duyệt', 'KTP01'),
('YCX005', 'Xuất kho', '2026-11-01 08:45:00', 'Bộ phận Phân phối', 'Đã duyệt', 'KTP01')
ON DUPLICATE KEY UPDATE TrangThaiYeuCau = VALUES(TrangThaiYeuCau);

-- 11. BẢNG CHI TIẾT PHIẾU YÊU CẦU XUẤT KHO (CHITIETPHIEUYEUCAUKHO)
CREATE TABLE IF NOT EXISTS CHITIETPHIEUYEUCAUKHO (
    MaPhieuYeuCau VARCHAR(30) NOT NULL,
    MaHangHoa VARCHAR(20) NOT NULL,
    SoLuongYeuCau INT NOT NULL,
    PRIMARY KEY (MaPhieuYeuCau, MaHangHoa),
    FOREIGN KEY (MaPhieuYeuCau) REFERENCES PHIEUYEUCAUKHO(MaPhieuYeuCau) ON DELETE CASCADE,
    FOREIGN KEY (MaHangHoa) REFERENCES HANGHOA(MaHangHoa) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO CHITIETPHIEUYEUCAUKHO (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau) VALUES
('YCX001', 'HH001', 100),
('YCX002', 'HH002', 80),
('YCX003', 'HH003', 150),
('YCX004', 'HH002', 50),
('YCX005', 'HH003', 80)
ON DUPLICATE KEY UPDATE SoLuongYeuCau = VALUES(SoLuongYeuCau);

-- 12. BẢNG PHIẾU XUẤT KHO (PHIEUXUATKHO)
CREATE TABLE IF NOT EXISTS PHIEUXUATKHO (
    MaPhieu VARCHAR(30) PRIMARY KEY,
    LoaiPhieu VARCHAR(50) NOT NULL DEFAULT 'Xuất kho bán hàng',
    NgayLap DATETIME NOT NULL,
    TrangThaiPhieu VARCHAR(50) NOT NULL DEFAULT 'Đã xuất',
    NguoiLap VARCHAR(100) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    NgayXuat DATE NOT NULL,
    MaPhieuYeuCau VARCHAR(30) NOT NULL,
    GhiChu TEXT NULL,
    FOREIGN KEY (MaKho) REFERENCES KHO(MaKho) ON DELETE RESTRICT,
    FOREIGN KEY (MaPhieuYeuCau) REFERENCES PHIEUYEUCAUKHO(MaPhieuYeuCau) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. BẢNG CHI TIẾT PHIẾU XUẤT KHO (CHITIETPHIEUXUATKHO)
CREATE TABLE IF NOT EXISTS CHITIETPHIEUXUATKHO (
    MaPhieu VARCHAR(30) NOT NULL,
    MaHangHoa VARCHAR(20) NOT NULL,
    MaLo VARCHAR(30) NOT NULL,
    SoLuongXuat INT NOT NULL,
    PRIMARY KEY (MaPhieu, MaHangHoa, MaLo),
    FOREIGN KEY (MaPhieu) REFERENCES PHIEUXUATKHO(MaPhieu) ON DELETE CASCADE,
    FOREIGN KEY (MaHangHoa) REFERENCES HANGHOA(MaHangHoa) ON DELETE RESTRICT,
    FOREIGN KEY (MaLo) REFERENCES LOHANG(MaLo) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- PHÂN HỆ QUẢN LÝ KỆ (Ke)
-- ========================================================
CREATE TABLE IF NOT EXISTS Ke (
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_suc_chua_max CHECK (sucChuaToiDa > 0),
    CONSTRAINT chk_suc_chua_cur CHECK (sucChuaHienTai >= 0 AND sucChuaHienTai <= sucChuaToiDa),
    FOREIGN KEY (maKho) REFERENCES warehouses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO Ke (maKe, tenKe, maKho, khuVuc, viTri, loaiKe, sucChuaToiDa, sucChuaHienTai, loaiHangPhuHop, trangThai, ghiChu) VALUES
('KTP001', 'Kệ nước suối A1', 'KTP01', 'A', 'A-01', 'Kệ pallet', 1200.00, 900.00, 'Nước suối', 'Hoạt động', 'Kệ bảo quản nước đóng chai pallet'),
('KTP002', 'Kệ nước khoáng A2', 'KTP01', 'A', 'A-02', 'Kệ pallet', 1200.00, 750.00, 'Nước khoáng', 'Hoạt động', 'Kệ lưu trữ nước khoáng thiên nhiên'),
('KTP003', 'Kệ nước tinh khiết B1', 'KTP01', 'B', 'B-01', 'Kệ pallet', 1000.00, 650.00, 'Nước tinh khiết', 'Hoạt động', 'Kệ chứa thùng nước tinh khiết 500ml'),
('KTP004', 'Kệ nước đóng bình B2', 'KTP01', 'B', 'B-02', 'Kệ pallet', 1500.00, 1100.00, 'Nước đóng bình', 'Hoạt động', 'Kệ chịu tải trọng cao chứa bình 20L'),
('KTP005', 'Kệ nước có gas C1', 'KTP01', 'C', 'C-01', 'Kệ trung tải', 800.00, 400.00, 'Nước có gas', 'Hoạt động', 'Kệ trung tải xếp lon nước có gas'),
('KTP006', 'Kệ dự phòng trống C2', 'KTP01', 'C', 'C-02', 'Kệ pallet', 1200.00, 0.00, 'Nước đóng bình', 'Hoạt động', 'Kệ trống sẵn sàng tiếp nhận hàng hóa hoặc xóa'),
('KTP007', 'Kệ kiểm kê trống D1', 'KTP01', 'D', 'D-01', 'Kệ trung tải', 600.00, 0.00, 'Nước suối', 'Hoạt động', 'Kệ trống đã xuất hết hàng hóa')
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
CREATE TABLE IF NOT EXISTS KEHOACH_KIEMKE (
    MaKeHoachKiemKe VARCHAR(30) PRIMARY KEY,
    TenKeHoachKiemKe VARCHAR(255) NOT NULL,
    PhamViKiemKe VARCHAR(255) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    TrangThai ENUM('Chờ thực hiện', 'Đã thực hiện') NOT NULL DEFAULT 'Chờ thực hiện',
    NgayTao DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (MaKho) REFERENCES warehouses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. BẢNG CHI TIẾT KẾ HOẠCH KIỂM KÊ (CHITIET_KEHOACH_KIEMKE)
CREATE TABLE IF NOT EXISTS CHITIET_KEHOACH_KIEMKE (
    id INT AUTO_INCREMENT PRIMARY KEY,
    MaKeHoachKiemKe VARCHAR(30) NOT NULL,
    MaHangHoa VARCHAR(20) NOT NULL,
    MaLo VARCHAR(30) NOT NULL,
    UNIQUE KEY uq_kehoach_lo (MaKeHoachKiemKe, MaLo),
    FOREIGN KEY (MaKeHoachKiemKe) REFERENCES KEHOACH_KIEMKE(MaKeHoachKiemKe) ON DELETE CASCADE,
    FOREIGN KEY (MaHangHoa) REFERENCES HANGHOA(MaHangHoa) ON DELETE RESTRICT,
    FOREIGN KEY (MaLo) REFERENCES LOHANG(MaLo) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dữ liệu mẫu Kế hoạch kiểm kê: 3 kế hoạch Chờ thực hiện và 1 kế hoạch Đã thực hiện
INSERT INTO KEHOACH_KIEMKE (MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, TrangThai) VALUES
('KHKK-10-01', 'Kiểm kê định kỳ Tháng 10 - Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', 'Đã thực hiện'),
('KHKK-11-01', 'Kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', 'Chờ thực hiện'),
('KHKK-11-02', 'Kiểm kê định kỳ Kho Nguyên Liệu 1', 'Nhóm đường và phụ gia', 'KNL01', 'Chờ thực hiện'),
('KHKK-11-03', 'Kiểm kê các lô thành phẩm tháng 11', 'Các lô thành phẩm tháng 11', 'KTP01', 'Chờ thực hiện'),
('KHKK-11-04', 'Kiểm kê đột xuất nhóm Nước lọc 500ml', 'Khu vực kệ A - Kho Thành Phẩm 1', 'KTP01', 'Chờ thực hiện'),
('KHKK-11-05', 'Kiểm kê định kỳ nhóm Nước ngọt Cola', 'Khu vực kệ B - Kho Thành Phẩm 1', 'KTP01', 'Chờ thực hiện'),
('KHKK-11-06', 'Kiểm kê nguyên liệu phụ gia và đường', 'Khu vực lưu trữ nguyên liệu - Kho Nguyên Liệu 1', 'KNL01', 'Chờ thực hiện'),
('KHKK-11-07', 'Kiểm kê định kỳ Nước lọc chai 1.5L', 'Khu vực kệ C - Kho Thành Phẩm 1', 'KTP01', 'Chờ thực hiện'),
('KHKK-11-08', 'Kiểm kê đột xuất nguyên liệu sản xuất đợt 2', 'Toàn bộ kho nguyên liệu', 'KNL01', 'Chờ thực hiện')
ON DUPLICATE KEY UPDATE 
    TenKeHoachKiemKe = VALUES(TenKeHoachKiemKe),
    PhamViKiemKe = VALUES(PhamViKiemKe),
    MaKho = VALUES(MaKho),
    TrangThai = VALUES(TrangThai);

-- Dữ liệu mẫu chi tiết các lô hàng cho các kế hoạch trên
INSERT INTO CHITIET_KEHOACH_KIEMKE (MaKeHoachKiemKe, MaHangHoa, MaLo) VALUES
('KHKK-10-01', 'HH001', 'Lo-TP-01'),
('KHKK-10-01', 'HH002', 'Lo-TP-02'),
('KHKK-11-01', 'HH001', 'Lo-TP-01'),
('KHKK-11-01', 'HH002', 'Lo-TP-02'),
('KHKK-11-01', 'HH003', 'Lo-TP-03'),
('KHKK-11-01', 'HH001', 'Lo-TP-04'),
('KHKK-11-02', 'NVL001', 'LO-NL-01'),
('KHKK-11-02', 'NVL002', 'LO-NL-02'),
('KHKK-11-02', 'NVL003', 'LO-NL-03'),
('KHKK-11-03', 'HH002', 'Lo-TP-05'),
('KHKK-11-03', 'HH002', 'Lo-TP-06'),
('KHKK-11-03', 'HH003', 'Lo-TP-07'),
('KHKK-11-04', 'HH001', 'Lo-TP-01'),
('KHKK-11-04', 'HH001', 'Lo-TP-04'),
('KHKK-11-05', 'HH002', 'Lo-TP-02'),
('KHKK-11-05', 'HH002', 'Lo-TP-05'),
('KHKK-11-06', 'NVL001', 'LO-NL-01'),
('KHKK-11-06', 'NVL002', 'LO-NL-02'),
('KHKK-11-07', 'HH003', 'Lo-TP-03'),
('KHKK-11-07', 'HH003', 'Lo-TP-07'),
('KHKK-11-08', 'NVL002', 'LO-NL-02'),
('KHKK-11-08', 'NVL003', 'LO-NL-03')
ON DUPLICATE KEY UPDATE MaHangHoa = VALUES(MaHangHoa);

-- 16. BẢNG BIÊN BẢN KIỂM KÊ (BIENBAN_KIEMKE)
CREATE TABLE IF NOT EXISTS BIENBAN_KIEMKE (
    MaBienBanKiemKe VARCHAR(30) PRIMARY KEY,
    MaKeHoachKiemKe VARCHAR(30) NOT NULL,
    TenKeHoachKiemKe VARCHAR(200) NOT NULL,
    PhamViKiemKe VARCHAR(150) NOT NULL,
    MaKho VARCHAR(20) NOT NULL,
    NgayLap DATETIME NOT NULL,
    NguoiLap VARCHAR(100) NOT NULL,
    TrangThai ENUM('Có chênh lệch', 'Chờ phê duyệt', 'Đã phê duyệt', 'Từ chối') NOT NULL DEFAULT 'Có chênh lệch',
    NguoiDuyet VARCHAR(100) NULL,
    ThoiGianDuyet DATETIME NULL,
    YKienChiDao TEXT NULL,
    LyDoTuChoi VARCHAR(255) NULL,
    NoiDungLyDoKhac TEXT NULL,
    GhiChu TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (MaKho) REFERENCES warehouses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. BẢNG CHI TIẾT BIÊN BẢN KIỂM KÊ (CHITIET_BIENBAN_KIEMKE)
CREATE TABLE IF NOT EXISTS CHITIET_BIENBAN_KIEMKE (
    id INT AUTO_INCREMENT PRIMARY KEY,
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
    FOREIGN KEY (MaBienBanKiemKe) REFERENCES BIENBAN_KIEMKE(MaBienBanKiemKe) ON DELETE CASCADE,
    FOREIGN KEY (MatHang) REFERENCES HANGHOA(MaHangHoa) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. BẢNG NGUYÊN NHÂN CHÊNH LỆCH (NGUYENNHAN_CHENHLECH)
CREATE TABLE IF NOT EXISTS NGUYENNHAN_CHENHLECH (
    MaNguyenNhan VARCHAR(20) PRIMARY KEY,
    MaBienBanKiemKe VARCHAR(30) NOT NULL,
    TenNguyenNhan VARCHAR(200) NOT NULL,
    MoTaNguyenNhan TEXT NOT NULL,
    FOREIGN KEY (MaBienBanKiemKe) REFERENCES BIENBAN_KIEMKE(MaBienBanKiemKe) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. BẢNG DANH MỤC NGUYÊN NHÂN CHÊNH LỆCH (DANHMUC_NGUYENNHAN)
CREATE TABLE IF NOT EXISTS DANHMUC_NGUYENNHAN (
    MaNguyenNhan VARCHAR(30) PRIMARY KEY,
    TenNguyenNhan VARCHAR(200) NOT NULL,
    MoTaMacDinh TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO DANHMUC_NGUYENNHAN (MaNguyenNhan, TenNguyenNhan, MoTaMacDinh) VALUES
('NN01', 'Hư hàng', 'Hàng hóa bị hư trong quá trình lưu kho, bảo quản'),
('NN02', 'Hỏng hàng', 'Hàng hóa bị biến chất, bể vỡ trong quá trình bốc xếp'),
('NN03', 'Nhập thiếu hàng', 'Nhập thiếu hàng hóa so với hóa đơn chứng từ')
ON DUPLICATE KEY UPDATE TenNguyenNhan = VALUES(TenNguyenNhan), MoTaMacDinh = VALUES(MoTaMacDinh);

-- Dữ liệu mẫu 6 Biên bản kiểm kê hiện có (Ban Giám Đốc phê duyệt)
INSERT INTO BIENBAN_KIEMKE (
    MaBienBanKiemKe, MaKeHoachKiemKe, TenKeHoachKiemKe, PhamViKiemKe, MaKho, NgayLap, NguoiLap, TrangThai, NguoiDuyet, ThoiGianDuyet, YKienChiDao, LyDoTuChoi, NoiDungLyDoKhac
) VALUES
('BBKK-2026-001', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Tháng 10 - Kho Thành Phẩm 1', 'Toàn bộ Kho Thành Phẩm 1 (KTP01)', 'KTP01', '2026-10-31 16:30:00', 'Trần Quản Lý', 'Chờ phê duyệt', NULL, NULL, NULL, NULL, NULL),
('BBKK-2026-002', 'KHKK-09-02', 'Kế hoạch kiểm kê đột xuất Nước ngọt Cola', 'Khu vực kệ B - Kho Thành Phẩm 1', 'KTP01', '2026-09-30 17:00:00', 'Trần Quản Lý', 'Đã phê duyệt', 'Nguyễn Giám Đốc', '2026-09-30 17:30:00', 'Đồng ý số liệu điều chỉnh', NULL, NULL),
('BBKK-2026-003', 'KHKK-09-01', 'Kế hoạch kiểm kê quý III - Nhóm Nước suối', 'Khu vực kệ A - Kho Thành Phẩm 1', 'KTP01', '2026-09-28 15:45:00', 'Trần Quản Lý', 'Từ chối', 'Nguyễn Giám Đốc', '2026-09-28 17:00:00', NULL, 'Yêu cầu kiểm kê/đếm lại thực tế', NULL),
('BBKK-2026-004', 'KHKK-10-02', 'Kế hoạch kiểm kê định kỳ Tháng 10 - Nhóm Nước tăng lực', 'Khu vực kệ C - Kho Thành Phẩm 1', 'KTP01', '2026-10-30 14:20:00', 'Trần Quản Lý', 'Chờ phê duyệt', NULL, NULL, NULL, NULL, NULL),
('BBKK-2026-005', 'KHKK-10-03', 'Kế hoạch kiểm kê đột xuất Nước cam ép', 'Khu vực kệ D - Kho Thành Phẩm 1', 'KTP01', '2026-10-29 09:15:00', 'Trần Quản Lý', 'Đã phê duyệt', 'Nguyễn Giám Đốc', '2026-10-29 16:40:00', 'Đồng ý với kết quả kiểm kê. Điều chỉnh sổ sách theo số liệu thực tế.', NULL, NULL),
('BBKK-2026-006', 'KHKK-10-04', 'Kế hoạch kiểm kê quý IV - Nhóm Bia lon', 'Khu vực kệ E - Kho Thành Phẩm 1', 'KTP01', '2026-10-28 11:00:00', 'Trần Quản Lý', 'Từ chối', 'Nguyễn Giám Đốc', '2026-10-28 17:25:00', 'Yêu cầu kiểm kê lại toàn bộ khu vực kệ E.', 'Khác', 'Biên bản thiếu chữ ký xác nhận của thủ kho và chênh lệch lớn.'),
-- Dữ liệu mẫu 11 Biên bản kiểm kê "Có chênh lệch" cho Quản lý kho giải trình (ảnh phác thảo)
('BBKK-2023-10-26-001', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-002', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-003', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-004', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-005', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-006', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-007', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-008', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-009', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-010', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL),
('BBKK-2023-10-26-011', 'KHKK-10-01', 'Kế hoạch kiểm kê định kỳ Kho Thành Phẩm 1', 'Toàn bộ kho', 'KTP01', '2023-10-26 08:00:00', 'Trần Quản Lý', 'Có chênh lệch', NULL, NULL, NULL, NULL, NULL)
ON DUPLICATE KEY UPDATE 
    TenKeHoachKiemKe = VALUES(TenKeHoachKiemKe),
    TrangThai = VALUES(TrangThai),
    NguoiDuyet = VALUES(NguoiDuyet),
    ThoiGianDuyet = VALUES(ThoiGianDuyet),
    YKienChiDao = VALUES(YKienChiDao),
    LyDoTuChoi = VALUES(LyDoTuChoi),
    NoiDungLyDoKhac = VALUES(NoiDungLyDoKhac);

INSERT INTO CHITIET_BIENBAN_KIEMKE (MaBienBanKiemKe, MatHang, TenHang, TenLo, DonViTinh, TonHeThong, ThucTe, ChenhLech) VALUES
('BBKK-2026-001', 'HH001', 'Nước lọc 500ml', 'Lo-TP-01', 'Chai', 60, 58, -2),
('BBKK-2026-001', 'HH002', 'Nước ngọt Cola 330ml', 'Lo-TP-02', 'Lon', 100, 105, 5),
('BBKK-2026-002', 'HH002', 'Nước ngọt Cola 330ml', 'Lo-TP-05', 'Lon', 20, 20, 0),
('BBKK-2026-003', 'HH001', 'Nước lọc 500ml', 'Lo-TP-04', 'Chai', 100, 95, -5),
('BBKK-2026-004', 'HH002', 'Nước ngọt Cola 330ml', 'Lo-TP-06', 'Lon', 80, 78, -2),
('BBKK-2026-004', 'HH001', 'Nước lọc 500ml', 'Lo-TP-03', 'Chai', 150, 150, 0),
('BBKK-2026-005', 'HH001', 'Nước lọc 500ml', 'Lo-TP-01', 'Chai', 200, 198, -2),
('BBKK-2026-005', 'HH002', 'Nước ngọt Cola 330ml', 'Lo-TP-02', 'Lon', 120, 123, 3),
('BBKK-2026-006', 'HH002', 'Nước ngọt Cola 330ml', 'Lo-TP-07', 'Lon', 300, 270, -30),
-- 8 dòng hàng hóa chênh lệch mẫu cho 11 biên bản BBKK-2023-10-26-001 đến 011
('BBKK-2023-10-26-001', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-001', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-001', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-001', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-001', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-001', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-001', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-001', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-002', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-003', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-004', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-005', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-006', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-007', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-008', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-009', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-010', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-001', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-002', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-003', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-004', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-005', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-007', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-008', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20),
('BBKK-2023-10-26-011', 'H-009', 'Nước Aquafina 500ml', 'L01', 'Chai', 1000, 980, -20)
ON DUPLICATE KEY UPDATE TenHang = VALUES(TenHang);

INSERT INTO NGUYENNHAN_CHENHLECH (MaNguyenNhan, MaBienBanKiemKe, TenNguyenNhan, MoTaNguyenNhan) VALUES
('NN01', 'BBKK-2026-001', 'Hao hụt rách vỏ và nhầm lẫn kiểm đếm', 'Lô Lo-TP-01 thiếu 2 chai do rò rỉ rách vỏ; Lô Lo-TP-02 thừa 5 lon do nhập bù chưa ghi sổ kịp thời.'),
('NN02', 'BBKK-2026-002', 'Kiểm đếm khớp sổ sách', 'Số liệu thực tế khớp hoàn toàn với sổ sách hệ thống sau khi kiểm tra chéo.'),
('NN03', 'BBKK-2026-003', 'Chưa rõ nguyên nhân thất thoát', 'Bộ phận kho chưa đưa ra được chứng từ xuất hoặc biên bản sự cố cho 5 chai nước lọc bị hụt.'),
('NN04', 'BBKK-2026-004', 'Hao hụt nhỏ trong quá trình lưu kho', 'Lô Lo-TP-06 (Nước ngọt Cola 330ml) thiếu 2 lon do móp méo khi xếp dỡ, đang chờ lập biên bản thanh lý.'),
('NN05', 'BBKK-2026-005', 'Sai lệch do ghi nhận nhập xuất chưa kịp thời', 'Lô Lo-TP-01 thiếu 2 chai do vỡ chưa ghi sổ; lô Lo-TP-02 thừa 3 lon do phiếu nhập bù chưa cập nhật vào hệ thống.'),
('NN06', 'BBKK-2026-006', 'Thất thoát lớn chưa có chứng từ giải trình', 'Lô Lo-TP-07 hụt 30 lon, bộ phận kho chưa cung cấp được phiếu xuất hoặc biên bản hư hỏng liên quan.')
ON DUPLICATE KEY UPDATE TenNguyenNhan = VALUES(TenNguyenNhan), MoTaNguyenNhan = VALUES(MoTaNguyenNhan);
