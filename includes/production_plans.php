<?php
require_once __DIR__ . '/warehouse_codes.php';

function productionText(mixed $value): string
{
    return is_string($value) ? trim($value) : '';
}

function productionCode(int $id): string
{
    return warehouseNumberedCode('KHSX', $id);
}

function productionQuantity(mixed $value): ?float
{
    if (!is_int($value) && !is_float($value) && !is_string($value)) {
        return null;
    }
    $value = is_string($value) ? str_replace(',', '.', trim($value)) : $value;
    if (!is_numeric($value)) {
        return null;
    }
    $quantity = round((float)$value, 6);
    return $quantity > 0 && $quantity <= 100000000000 ? $quantity : null;
}

function productionLiters(string $capacity): ?float
{
    if (!preg_match('/\A(\d+(?:[.,]\d+)?)\s*(ml|l|lit|lít)?\z/ui', $capacity, $match)) {
        return null;
    }
    $value = (float)str_replace(',', '.', $match[1]);
    $unit = mb_strtolower($match[2] ?? '');
    $liters = ($unit === 'ml' || ($unit === '' && $value >= 50)) ? $value / 1000 : $value;
    return $liters > 0 && $liters <= 100 ? $liters : null;
}

// Kiểm tra lại các dòng Excel ở PHP trước khi tạo kế hoạch hoặc mở lại bản đã nhập.
function importProductionPlan(PDO $db, string $plannerId, array $input): array
{
    $fileName = productionText($input['file_name'] ?? null);
    $raw = productionText($input['plan_items'] ?? null);
    if (!preg_match('/\.(xlsx|xls)\z/i', $fileName) || mb_strlen($fileName) > 255 || strlen($raw) > 1000000) {
        throw new DomainException('Tên file hoặc dữ liệu Excel không hợp lệ.');
    }
    $rows = json_decode($raw, true);
    if (!is_array($rows) || !array_is_list($rows) || !$rows || count($rows) > 500) {
        throw new DomainException('File Excel phải có từ 1 đến 500 dòng hàng hóa.');
    }

    $items = $identity = [];
    foreach ($rows as $index => $row) {
        if (!is_array($row)) {
            throw new DomainException('Dòng dữ liệu ' . ($index + 1) . ' không hợp lệ.');
        }
        $name = productionText($row['name'] ?? null);
        $unit = productionText($row['unit'] ?? null);
        $capacity = $row['cap'] ?? null;
        $cap = is_int($capacity) || is_float($capacity) ? (string)$capacity : productionText($capacity);
        $quantity = productionQuantity($row['qty'] ?? null);
        $liters = productionLiters($cap);
        if ($name === '' || mb_strlen($name) > 150 || $unit === '' || mb_strlen($unit) > 50
            || $liters === null || mb_strlen($cap) > 30 || $quantity === null || $quantity > 1000000) {
            throw new DomainException('Dòng dữ liệu ' . ($index + 1) . ' có tên, số lượng, dung tích hoặc đơn vị tính không hợp lệ.');
        }
        $items[] = ['name' => $name, 'qty' => $quantity, 'cap' => $cap, 'unit' => $unit, 'liters' => $liters];
        $identity[] = json_encode([mb_strtolower($name), $quantity, round($liters, 9), mb_strtolower($unit)], JSON_THROW_ON_ERROR);
    }
    sort($identity, SORT_STRING);
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("
            INSERT INTO ke_hoach_san_xuat (ma_nguoi_lap, ma_bam_noi_dung, ten_tep, mat_hang_ke_hoach, tong_so_luong)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE ma_ke_hoach = LAST_INSERT_ID(ma_ke_hoach)
        ");
        $stmt->execute([
            $plannerId, hash('sha256', implode("\n", $identity)), $fileName,
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), array_sum(array_column($items, 'qty')),
        ]);
        $id = (int)$db->lastInsertId();
        $reopened = $stmt->rowCount() === 0;
        if (!$reopened) {
            $detail = $db->prepare("
                INSERT INTO chi_tiet_ke_hoach_san_xuat
                    (ma_ke_hoach, thu_tu, ma_thanh_pham, ten_thanh_pham, so_luong_yeu_cau, don_vi_tinh, dung_tich)
                VALUES (?, ?, (SELECT MIN(MaHangHoa) FROM hang_hoa
                               WHERE LoaiHang = 'Thành phẩm' AND TenHangHoa = ? HAVING COUNT(*) = 1),
                        ?, ?, ?, ?)
            ");
            foreach ($items as $index => $item) {
                $detail->execute([$id, $index + 1, $item['name'], $item['name'], $item['qty'], $item['unit'], $item['cap']]);
            }
        }
        $db->commit();
        return ['id' => $id, 'reopened' => $reopened];
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }
}

function productionPlan(PDO $db, string $plannerId, int $id, bool $lock = false): array
{
    $sql = 'SELECT ma_ke_hoach AS id, ma_nguoi_lap AS planner_id, ma_bam_noi_dung AS content_hash,
               ten_tep AS file_name, mat_hang_ke_hoach AS plan_items, tong_so_luong AS quantity_total,
               ngay_tao AS created_at, ngay_xac_nhan AS confirmed_at
            FROM ke_hoach_san_xuat WHERE ma_nguoi_lap = ? AND ma_ke_hoach = ?';
    $stmt = $db->prepare($lock ? $sql . ' FOR UPDATE' : $sql);
    $stmt->execute([$plannerId, $id]);
    $plan = $stmt->fetch();
    if (!$plan) {
        throw new DomainException('Không tìm thấy kế hoạch sản xuất của tài khoản này.');
    }
    $plan['items'] = json_decode($plan['plan_items'], true, 512, JSON_THROW_ON_ERROR);
    return $plan;
}

function productionPlanList(PDO $db, string $plannerId, array $filters): array
{
    $conditions = ['ma_nguoi_lap = ?'];
    $params = [$plannerId];
    if ($filters['q'] !== '') {
        $conditions[] = 'LOCATE(?, ' . warehouseNumberedCodeSql('KHSX', 'ma_ke_hoach') . ') > 0';
        $params[] = normalizeWarehouseReference($filters['q']);
    }
    switch ($filters['range']) {
        case 'today':
            $conditions[] = 'ngay_tao >= CURDATE() AND ngay_tao < CURDATE() + INTERVAL 1 DAY';
            break;
        case 'week':
            $conditions[] = 'ngay_tao >= CURDATE() - INTERVAL 6 DAY AND ngay_tao < CURDATE() + INTERVAL 1 DAY';
            break;
        case 'month':
            $conditions[] = 'YEAR(ngay_tao) = YEAR(CURDATE()) AND MONTH(ngay_tao) = MONTH(CURDATE())';
            break;
        default:
            if ($filters['month']) {
                $conditions[] = 'MONTH(ngay_tao) = ?';
                $params[] = $filters['month'];
            }
            if ($filters['year']) {
                $conditions[] = 'YEAR(ngay_tao) = ?';
                $params[] = $filters['year'];
            }
    }
    $where = implode(' AND ', $conditions);
    $stmt = $db->prepare("
        SELECT ma_ke_hoach AS id, ten_tep AS file_name, tong_so_luong AS quantity_total,
               ngay_tao AS created_at, ngay_xac_nhan AS confirmed_at, JSON_LENGTH(mat_hang_ke_hoach) AS item_count,
               (SELECT COUNT(*) FROM yeu_cau_nhap_nguyen_lieu r WHERE r.ma_ke_hoach = p.ma_ke_hoach) AS request_count
        FROM ke_hoach_san_xuat p WHERE $where ORDER BY p.ngay_tao DESC, p.ma_ke_hoach DESC
    ");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function productionMaterialRequirements(array $items): array
{
    $need = [];
    $flavors = ['chanh' => 'NL006', 'dâu' => 'NL007', 'đào' => 'NL008', 'cola' => 'NL009'];
    foreach ($items as $item) {
        $quantity = $item['qty'];
        $liters = $quantity * $item['liters'];
        $name = mb_strtolower($item['name']);
        $sweet = preg_match('/\b(?:ngọt|ngot|cola)\b/u', $name);
        $bottle = $item['liters'] <= 0.33 ? 'NL013' : ($item['liters'] <= 0.5 ? 'NL014' : 'NL015');
        $label = $sweet ? 'NL018' : 'NL017';
        $line = ['NL002' => $liters, 'NL016' => $quantity, $bottle => $quantity, $label => $quantity];
        if ($sweet) {
            $flavor = 'NL005';
            foreach ($flavors as $word => $code) {
                if (preg_match('/\b' . $word . '\b/u', $name)) {
                    $flavor = $code;
                    break;
                }
            }
            $line += ['NL003' => $liters * 0.08, $flavor => $liters * 0.005];
        }
        foreach ($line as $code => $amount) {
            $need[$code] = ($need[$code] ?? 0) + $amount;
        }
    }
    return $need;
}

// Áp định mức của file mẫu vào mã nguyên liệu thật, rồi đối chiếu tồn của các kho nguyên liệu.
function productionMaterials(PDO $db, array $items): array
{
    $need = productionMaterialRequirements($items);
    if (!$need) return [];
    $placeholders = implode(',', array_fill(0, count($need), '?'));
    $stmt = $db->prepare("
        SELECT h.MaHangHoa AS code, h.TenHangHoa AS name, h.DonViTinh AS unit,
               COALESCE(SUM(CASE WHEN w.ma_kho IS NOT NULL THEN t.SoLuongTon ELSE 0 END), 0) AS stock
        FROM hang_hoa h
        LEFT JOIN ton_kho t ON t.MaHangHoa = h.MaHangHoa
        LEFT JOIN danh_muc_kho w ON w.ma_kho = t.MaKho AND w.loai_kho = 'nguyen_lieu'
        WHERE h.MaHangHoa IN ($placeholders)
        GROUP BY h.MaHangHoa, h.TenHangHoa, h.DonViTinh
        ORDER BY h.MaHangHoa
    ");
    $stmt->execute(array_keys($need));
    $materials = [];
    foreach ($stmt->fetchAll() as $material) {
        $code = $material['code'];
        $required = $need[$code];
        // Nhu cầu nước tính bằng lít, nhưng kho có thể theo dõi nước bằng m³.
        if ($code === 'NL002' && in_array(mb_strtolower($material['unit']), ['m³', 'm3'], true)) {
            $required /= 1000;
        }
        $material['need'] = round($required, 6);
        $material['short'] = max(0, round($material['need'] - (float)$material['stock'], 6));
        $materials[$code] = $material;
    }
    if (array_diff_key($need, $materials)) {
        throw new DomainException('Thiếu mã nguyên liệu trong danh mục kho để tính kế hoạch.');
    }
    return $materials;
}

function productionRequests(PDO $db, int $id): array
{
    $stmt = $db->prepare('SELECT ma_yeu_cau AS id, ma_ke_hoach AS plan_id, ma_nguyen_lieu AS material_code,
               ten_nguyen_lieu AS material_name, don_vi_tinh AS unit, so_luong AS quantity,
               ngay_can AS needed_on, ghi_chu AS note, ngay_tao AS created_at
        FROM yeu_cau_nhap_nguyen_lieu WHERE ma_ke_hoach = ? ORDER BY ma_yeu_cau');
    $stmt->execute([$id]);
    return array_column($stmt->fetchAll(), null, 'material_code');
}

function pendingProductionMaterials(array $materials, array $requests): array
{
    return array_filter(array_diff_key($materials, $requests), static fn (array $row): bool => $row['short'] > 0);
}

// Khóa kế hoạch khi gửi yêu cầu hoặc xác nhận để tránh gửi trùng và xác nhận đồng thời.
function saveProductionStep(PDO $db, string $plannerId, int $id, string $action, array $input): string
{
    $db->beginTransaction();
    try {
        $plan = productionPlan($db, $plannerId, $id, true);
        if ($plan['confirmed_at']) {
            throw new DomainException('Kế hoạch đã được xác nhận.');
        }
        $materials = productionMaterials($db, $plan['items']);
        $requests = productionRequests($db, $id);
        $pending = pendingProductionMaterials($materials, $requests);
        if ($action === 'confirm') {
            if ($pending) {
                throw new DomainException('Vui lòng gửi yêu cầu nhập kho cho tất cả nguyên liệu còn thiếu.');
            }
            $stmt = $db->prepare('UPDATE ke_hoach_san_xuat SET ngay_xac_nhan = NOW() WHERE ma_ke_hoach = ?');
            $stmt->execute([$id]);
            $message = 'Đã xác nhận kế hoạch ' . productionCode($id) . '.';
        } elseif ($action === 'send_request') {
            $code = productionText($input['material'] ?? null);
            if (isset($requests[$code])) {
                throw new DomainException('Nguyên liệu này đã được gửi yêu cầu nhập kho.');
            }
            if (!isset($pending[$code])) {
                throw new DomainException('Nguyên liệu này không còn thiếu trong kế hoạch.');
            }
            $material = $pending[$code];
            $quantity = productionQuantity($input['quantity'] ?? null);
            $neededOn = productionText($input['needed_on'] ?? null);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $neededOn);
            $note = productionText($input['note'] ?? null);
            if ($quantity === null || !$date || $date->format('Y-m-d') !== $neededOn
                || $neededOn < '1000-01-01' || mb_strlen($note) > 2000) {
                throw new DomainException('Vui lòng nhập số lượng dương, ngày cần nhập hợp lệ và ghi chú tối đa 2.000 ký tự.');
            }
            $stmt = $db->prepare("
                INSERT INTO yeu_cau_nhap_nguyen_lieu (ma_ke_hoach, ma_nguyen_lieu, ten_nguyen_lieu, don_vi_tinh, so_luong, ngay_can, ghi_chu)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$id, $code, $material['name'], $material['unit'], $quantity, $neededOn, $note]);
            $title = 'Yêu cầu nhập kho nguyên liệu ' . productionCode($id);
            $details = "$code – {$material['name']}, số lượng $quantity {$material['unit']}, cần ngày " . $date->format('d/m/Y');
            if (!addNotification('manager', null, null, $title, $details . ($note === '' ? '' : ". Ghi chú: $note"), $db)) {
                throw new RuntimeException('Không thể lưu thông báo yêu cầu nguyên liệu.');
            }
            $message = 'Đã gửi yêu cầu nhập kho cho ' . $material['name'] . '.';
        } else {
            throw new DomainException('Thao tác kế hoạch không hợp lệ.');
        }
        $db->commit();
        return $message;
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}
