-- // Chạy một lần trên cơ sở dữ liệu đang dùng tên cột cũ, sau các migration cũ.
-- // Chọn đúng cơ sở dữ liệu. Bản cài mới dùng warehouse_db.sql.
-- // Đổi tên cột tại chỗ và giữ dữ liệu, khóa chính, khóa ngoại, chỉ mục.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `warehouses`
    CHANGE COLUMN `id` `ma_kho` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `name` `ten_kho` VARCHAR(100) NOT NULL,
    CHANGE COLUMN `type` `loai_kho` ENUM('thanh_pham', 'nguyen_lieu', 'loi') NOT NULL,
    CHANGE COLUMN `address` `dia_chi` VARCHAR(200) DEFAULT NULL,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `users`
    CHANGE COLUMN `id` `ma_tai_khoan` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `full_name` `ten_nhan_vien` VARCHAR(100) NOT NULL,
    CHANGE COLUMN `username` `ten_dang_nhap` VARCHAR(50) NOT NULL,
    CHANGE COLUMN `password` `mat_khau` VARCHAR(255) NOT NULL,
    CHANGE COLUMN `role` `vai_tro` ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'inspector', 'production') NOT NULL DEFAULT 'staff',
    CHANGE COLUMN `warehouse_id` `ma_kho` VARCHAR(20) NULL,
    CHANGE COLUMN `is_active` `dang_hoat_dong` TINYINT(1) DEFAULT 1,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `inspection_reports`
    CHANGE COLUMN `id` `ma_bien_ban` INT UNSIGNED AUTO_INCREMENT NOT NULL,
    CHANGE COLUMN `order_groups` `nhom_don_hang` JSON NOT NULL,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHANGE COLUMN `completed_at` `ngay_hoan_tat` DATETIME DEFAULT NULL;

ALTER TABLE `purchase_orders`
    CHANGE COLUMN `id` `ma_don_mua` INT UNSIGNED AUTO_INCREMENT NOT NULL,
    CHANGE COLUMN `planner_id` `ma_nguoi_lap` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `plan_key` `khoa_ke_hoach` CHAR(32) NOT NULL,
    CHANGE COLUMN `plan_code` `ma_ke_hoach` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `file_name` `ten_tep` VARCHAR(255) NOT NULL,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `purchase_orders`
    CHANGE COLUMN `request_lines` `dong_yeu_cau` JSON NOT NULL;

ALTER TABLE `production_plans`
    CHANGE COLUMN `id` `ma_ke_hoach` BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
    CHANGE COLUMN `planner_id` `ma_nguoi_lap` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `content_hash` `ma_bam_noi_dung` CHAR(64) NOT NULL,
    CHANGE COLUMN `file_name` `ten_tep` VARCHAR(255) NOT NULL,
    CHANGE COLUMN `quantity_total` `tong_so_luong` DECIMAL(18,6) NOT NULL,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHANGE COLUMN `confirmed_at` `ngay_xac_nhan` DATETIME NULL;

ALTER TABLE `production_plans`
    CHANGE COLUMN `plan_items` `mat_hang_ke_hoach` JSON NOT NULL;

ALTER TABLE `production_stock_requests`
    CHANGE COLUMN `id` `ma_yeu_cau` BIGINT UNSIGNED AUTO_INCREMENT NOT NULL,
    CHANGE COLUMN `plan_id` `ma_ke_hoach` BIGINT UNSIGNED NOT NULL,
    CHANGE COLUMN `material_code` `ma_nguyen_lieu` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `material_name` `ten_nguyen_lieu` VARCHAR(150) NOT NULL,
    CHANGE COLUMN `unit` `don_vi_tinh` VARCHAR(50) NOT NULL,
    CHANGE COLUMN `quantity` `so_luong` DECIMAL(18,6) NOT NULL,
    CHANGE COLUMN `needed_on` `ngay_can` DATE NOT NULL,
    CHANGE COLUMN `note` `ghi_chu` TEXT NOT NULL,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `incidents`
    CHANGE COLUMN `id` `ma_su_co` VARCHAR(30) NOT NULL,
    CHANGE COLUMN `report_date` `ngay_bao_cao` DATE NOT NULL,
    CHANGE COLUMN `product_type` `loai_hang` VARCHAR(50) NOT NULL DEFAULT 'Thành phẩm',
    CHANGE COLUMN `batch_code` `ma_lo` VARCHAR(50) NOT NULL,
    CHANGE COLUMN `batch_name` `ten_lo` VARCHAR(150) NOT NULL,
    CHANGE COLUMN `unit` `don_vi_tinh` VARCHAR(50) NOT NULL,
    CHANGE COLUMN `warehouse_id` `ma_kho` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `incident_name` `ten_su_co` VARCHAR(100) NOT NULL,
    CHANGE COLUMN `affected_quantity` `so_luong_anh_huong` INT NOT NULL,
    CHANGE COLUMN `description` `mo_ta` TEXT,
    CHANGE COLUMN `solution` `giai_phap` VARCHAR(255) DEFAULT NULL,
    CHANGE COLUMN `status` `trang_thai` ENUM('Chờ duyệt', 'Đang thực hiện', 'Chờ xác nhận', 'Hoàn thành') NOT NULL DEFAULT 'Chờ duyệt',
    CHANGE COLUMN `reported_by` `ma_nguoi_bao_cao` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `resolved_by` `ma_nguoi_xu_ly` VARCHAR(20) NULL,
    CHANGE COLUMN `solution_note` `ghi_chu_xu_ly` TEXT NULL,
    CHANGE COLUMN `completion_note` `ghi_chu_hoan_thanh` TEXT NULL,
    CHANGE COLUMN `rejection_note` `ly_do_tu_choi` TEXT NULL,
    CHANGE COLUMN `lot_expiry` `han_su_dung` DATE NULL,
    CHANGE COLUMN `stock_action` `thao_tac_ton_kho` ENUM('none', 'export', 'deduct', 'move') NULL,
    CHANGE COLUMN `stock_deducted` `so_luong_da_tru` INT NULL,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHANGE COLUMN `updated_at` `ngay_cap_nhat` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE `notifications`
    CHANGE COLUMN `id` `ma_thong_bao` INT AUTO_INCREMENT NOT NULL,
    CHANGE COLUMN `recipient_role` `vai_tro_nhan` ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'inspector') NOT NULL,
    CHANGE COLUMN `recipient_id` `ma_nguoi_nhan` VARCHAR(20) NULL,
    CHANGE COLUMN `incident_id` `ma_su_co` VARCHAR(30) NULL,
    CHANGE COLUMN `title` `tieu_de` VARCHAR(200) NOT NULL,
    CHANGE COLUMN `message` `noi_dung` TEXT NOT NULL,
    CHANGE COLUMN `is_read` `da_doc` TINYINT(1) DEFAULT 0,
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `stock_receipts`
    CHANGE COLUMN `receipt_code` `ma_phieu_nhap` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `request_code` `ma_phieu_yeu_cau` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `created_on` `ngay_lap` DATE NOT NULL,
    CHANGE COLUMN `received_on` `ngay_nhap` DATE NOT NULL,
    CHANGE COLUMN `created_by_name` `ten_nguoi_lap` VARCHAR(100) NOT NULL,
    CHANGE COLUMN `sender_department` `bo_phan_gui` VARCHAR(100) NOT NULL,
    CHANGE COLUMN `source_name` `nguon_nhap` VARCHAR(150) NOT NULL,
    CHANGE COLUMN `status` `trang_thai` ENUM('completed', 'partial') NOT NULL,
    CHANGE COLUMN `shortage_reason` `ly_do_nhap_thieu` VARCHAR(255) DEFAULT NULL;

ALTER TABLE `stock_receipt_lines`
    CHANGE COLUMN `receipt_code` `ma_phieu_nhap` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `line_number` `so_thu_tu` SMALLINT UNSIGNED NOT NULL,
    CHANGE COLUMN `warehouse_id` `ma_kho` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `warehouse_name` `ten_kho` VARCHAR(100) NOT NULL,
    CHANGE COLUMN `item_code` `ma_hang_hoa` VARCHAR(20) NOT NULL,
    CHANGE COLUMN `item_name` `ten_hang_hoa` VARCHAR(150) NOT NULL,
    CHANGE COLUMN `unit` `don_vi_tinh` VARCHAR(50) NOT NULL,
    CHANGE COLUMN `lot_code` `ma_lo` VARCHAR(30) DEFAULT NULL,
    CHANGE COLUMN `requested_qty` `so_luong_yeu_cau` DECIMAL(18,6) UNSIGNED NOT NULL,
    CHANGE COLUMN `received_qty` `so_luong_thuc_nhan` DECIMAL(18,6) UNSIGNED NOT NULL,
    CHANGE COLUMN `shelf_code` `ma_ke` VARCHAR(20) DEFAULT NULL;

ALTER TABLE `NHANVIENQUANLYKHO`
    CHANGE COLUMN `Email` `ThuDienTu` VARCHAR(100) NULL;

ALTER TABLE `Ke`
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHANGE COLUMN `updated_at` `ngay_cap_nhat` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE `CHITIET_KEHOACH_KIEMKE`
    CHANGE COLUMN `id` `ma_chi_tiet` INT AUTO_INCREMENT NOT NULL;

ALTER TABLE `BIENBAN_KIEMKE`
    CHANGE COLUMN `created_at` `ngay_tao` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHANGE COLUMN `updated_at` `ngay_cap_nhat` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE `CHITIET_BIENBAN_KIEMKE`
    CHANGE COLUMN `id` `ma_chi_tiet` INT AUTO_INCREMENT NOT NULL;
