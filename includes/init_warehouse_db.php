<?php
require_once __DIR__ . '/../config/database.php';

// Kiểm tra và tạo cấu trúc dữ liệu quản lý kho khi chức năng được gọi.
function initWarehouseDb() {
    static $initialized = false;
    if ($initialized) return;
    $initialized = true;

    try {
        $db = getDB();

        // 1. Tạo bảng NHANVIENQUANLYKHO nếu chưa có
        $db->exec("
            CREATE TABLE IF NOT EXISTS NHANVIENQUANLYKHO (
                MaNhanVien VARCHAR(20) PRIMARY KEY,
                TenNhanVien VARCHAR(100) NOT NULL,
                HoTen VARCHAR(100) NOT NULL,
                SoDienThoai VARCHAR(20) NULL,
                Email VARCHAR(100) NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // Dữ liệu mẫu nhân viên quản lý kho
        $employees = [
            ['NV001', 'Nguyễn Văn An'],
            ['NV002', 'Trần Thị Bình'],
            ['NV003', 'Lê Minh Cường'],
            ['NV004', 'Phạm Thị Dung'],
            ['NV005', 'Hoàng Văn Đạt'],
            ['NV006', 'Nguyễn Thị Mai']
        ];
        $empStmt = $db->prepare("
            INSERT INTO NHANVIENQUANLYKHO (MaNhanVien, TenNhanVien, HoTen) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE TenNhanVien = VALUES(TenNhanVien), HoTen = VALUES(HoTen)
        ");
        foreach ($employees as $emp) {
            $empStmt->execute([$emp[0], $emp[1], $emp[1]]);
        }

        // 2. Đảm bảo bảng KHO có đầy đủ các cột theo yêu cầu
        $db->exec("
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
        ");

        $columns = $db->query("SHOW COLUMNS FROM KHO")->fetchAll(PDO::FETCH_COLUMN);
        $neededCols = [
            'LoaiKho'          => "VARCHAR(50) NOT NULL DEFAULT 'Kho thành phẩm'",
            'KhuVuc'           => "VARCHAR(100) DEFAULT NULL",
            'SucChua'          => "INT DEFAULT 0",
            'NhanVienPhuTrach' => "VARCHAR(20) DEFAULT NULL",
            'TrangThaiKho'     => "VARCHAR(50) NOT NULL DEFAULT 'Hoạt động'",
            'TrangThai'        => "VARCHAR(50) NOT NULL DEFAULT 'Hoạt động'",
            'SoLuongKho'       => "INT DEFAULT 0",
            'DiaChi'           => "VARCHAR(200) DEFAULT NULL"
        ];
        foreach ($neededCols as $col => $typeDef) {
            if (!in_array($col, $columns)) {
                $db->exec("ALTER TABLE KHO ADD COLUMN {$col} {$typeDef}");
            }
        }

        // 3. Cập nhật dữ liệu mẫu bảng KHO
        $warehouses = [
            ['KTP01', 'Kho Thành Phẩm 1', 'Kho thành phẩm', 'Khu A', 5000, 'NV001', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP1'],
            ['KTP02', 'Kho Thành Phẩm 2', 'Kho thành phẩm', 'Khu B', 4000, 'NV002', 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP2'],
            ['KTP03', 'Kho Thành Phẩm 3', 'Kho thành phẩm', 'Khu A', 10000, NULL, 'Hoạt động', 'Hoạt động', 'Khu A - Lô TP3'],
            ['KNL01', 'Kho Nguyên Liệu 1', 'Kho nguyên liệu', 'Khu C', 6000, 'NV003', 'Hoạt động', 'Hoạt động', 'Khu B - Lô NL1'],
            ['KNL02', 'Kho Nguyên Liệu 2', 'Kho nguyên liệu', 'Khu D', 4500, 'NV004', 'Hoạt động', 'Hoạt động', 'Khu B - Lô NL2'],
            ['KTPL01', 'Kho Thành Phẩm Lỗi 1', 'Kho thành phẩm lỗi', 'Khu E', 2000, 'NV005', 'Ngừng hoạt động', 'Ngừng hoạt động', 'Khu C - Lô TPL']
        ];

        $khoStmt = $db->prepare("
            INSERT INTO KHO (MaKho, TenKho, LoaiKho, KhuVuc, SucChua, NhanVienPhuTrach, TrangThaiKho, TrangThai, DiaChi)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                LoaiKho = VALUES(LoaiKho),
                KhuVuc = VALUES(KhuVuc),
                SucChua = VALUES(SucChua),
                NhanVienPhuTrach = VALUES(NhanVienPhuTrach),
                TrangThaiKho = VALUES(TrangThaiKho),
                TrangThai = VALUES(TrangThai)
        ");
        foreach ($warehouses as $w) {
            $khoStmt->execute($w);
        }

        // Đồng bộ các kho vào bảng warehouses (để các module khác không bị lỗi foreign key)
        $whStmt = $db->prepare("
            INSERT INTO warehouses (id, name, type, address)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE name = VALUES(name), type = VALUES(type), address = VALUES(address)
        ");
        $typeMapping = [
            'Kho thành phẩm' => 'thanh_pham',
            'Kho nguyên liệu' => 'nguyen_lieu',
            'Kho thành phẩm lỗi' => 'loi'
        ];
        foreach ($warehouses as $w) {
            $mappedType = $typeMapping[$w[2]] ?? 'thanh_pham';
            $whStmt->execute([$w[0], $w[1], $mappedType, $w[8]]);
        }

        // 4. Đảm bảo HANGHOA mẫu
        $goods = [
            ['HH001', 'Nước lọc đóng chai 500ml', 'Chai', 'Thành phẩm'],
            ['HH002', 'Nước ngọt có gas 330ml', 'Lon', 'Thành phẩm'],
            ['HH003', 'Chai nhựa PET', 'Cái', 'Nguyên liệu'],
            ['HH004', 'Đường tinh luyện', 'Kg', 'Nguyên liệu']
        ];
        $goodStmt = $db->prepare("
            INSERT INTO HANGHOA (MaHangHoa, TenHangHoa, DonViTinh, LoaiHang)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE TenHangHoa = VALUES(TenHangHoa), DonViTinh = VALUES(DonViTinh)
        ");
        foreach ($goods as $g) {
            $goodStmt->execute($g);
        }

        // 5. Đảm bảo tồn kho mẫu cho các kho
        $stocks = [
            ['KTP01', 'HH001', 500],
            ['KTP01', 'HH002', 200],
            ['KTP02', 'HH001', 350],
            ['KNL01', 'HH003', 1200]
        ];
        $tonKhoStmt = $db->prepare("
            INSERT INTO TONKHO (MaKho, MaHangHoa, SoLuongTon)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE SoLuongTon = VALUES(SoLuongTon)
        ");
        foreach ($stocks as $s) {
            $tonKhoStmt->execute($s);
        }

    } catch (Exception $e) {
        error_log('initWarehouseDb error: ' . $e->getMessage());
    }
}

