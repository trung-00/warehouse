ALTER TABLE users
    MODIFY role ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'purchaser', 'inspector') NOT NULL DEFAULT 'staff';

ALTER TABLE notifications
    MODIFY recipient_role ENUM('admin', 'manager', 'staff', 'director', 'stocktaking', 'planner', 'purchaser', 'inspector') NOT NULL;

CREATE TABLE IF NOT EXISTS inspection_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_groups JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (id, full_name, username, password, role, warehouse_id)
SELECT 'KD001', 'Bộ phận kiểm định', 'kiemdinh', '$2y$10$4AYcImuln.j9wZi5fegYbueGhAZBcseiO.faZVBGqVp2S9fzkNH7i', 'inspector', NULL
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'kiemdinh');
