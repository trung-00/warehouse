ALTER TABLE users
    MODIFY role ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'purchaser') NOT NULL DEFAULT 'staff';

ALTER TABLE notifications
    MODIFY recipient_role ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'purchaser') NOT NULL;

CREATE TABLE IF NOT EXISTS purchase_orders (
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

INSERT INTO users (id, full_name, username, password, role, warehouse_id)
SELECT 'MH001', 'Bộ phận mua hàng', 'muahang', '$2y$10$4AYcImuln.j9wZi5fegYbueGhAZBcseiO.faZVBGqVp2S9fzkNH7i', 'purchaser', NULL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'muahang');
