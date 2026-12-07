-- Bổ sung thông tin lô và kết quả ghi tồn cho báo cáo mới.
ALTER TABLE incidents
    ADD COLUMN IF NOT EXISTS lot_expiry DATE NULL,
    ADD COLUMN IF NOT EXISTS stock_action ENUM('none', 'export', 'deduct', 'move') NULL,
    ADD COLUMN IF NOT EXISTS stock_deducted INT NULL;
