-- Giữ tài khoản và đơn mua cũ để đối chiếu, nhưng dừng quyền đăng nhập Mua hàng.
UPDATE users SET is_active = 0 WHERE role = 'purchaser' AND is_active <> 0;

CREATE TABLE IF NOT EXISTS production_plans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    planner_id VARCHAR(20) NOT NULL,
    content_hash CHAR(64) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    plan_items JSON NOT NULL,
    quantity_total DECIMAL(18,6) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    UNIQUE KEY uq_production_plan_content (planner_id, content_hash),
    INDEX idx_production_plan_date (planner_id, created_at),
    FOREIGN KEY (planner_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS production_stock_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id BIGINT UNSIGNED NOT NULL,
    material_code VARCHAR(20) NOT NULL,
    material_name VARCHAR(150) NOT NULL,
    unit VARCHAR(50) NOT NULL,
    quantity DECIMAL(18,6) NOT NULL,
    needed_on DATE NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_production_stock_material (plan_id, material_code),
    FOREIGN KEY (plan_id) REFERENCES production_plans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
