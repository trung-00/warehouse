<?php
require_once __DIR__ . '/warehouse_request_history.php';

// Ghép tiền tố BBKD với số thứ tự để tạo mã biên bản kiểm định.
function inspectionCode($id) {
    return warehouseNumberedCode('BBKD', (int)$id);
}

const INSPECTION_RESULT_LABELS = ['dat' => 'Đạt', 'khong_dat' => 'Không đạt'];

function inspectionRequestSummary(): string
{
    $requests = warehouseRequestSource('nhap', false) . ' UNION ALL ' . warehouseRequestSource('nguyen_lieu', false);
    return "
        SELECT r.ma_phieu_yeu_cau AS code,
               COALESCE(MAX(q.requested_on), MIN(r.ngay_lap)) AS requested_on,
               COALESCE(MAX(q.sender), MIN(r.bo_phan_gui)) AS sender,
               GROUP_CONCAT(DISTINCT c.ten_kho ORDER BY c.ten_kho SEPARATOR ', ') AS warehouse,
               GROUP_CONCAT(DISTINCT r.nguon_nhap ORDER BY r.nguon_nhap SEPARATOR ', ') AS origin,
               COUNT(DISTINCT CASE WHEN k.ma_lo IS NULL THEN c.ma_lo END) AS pending
        FROM phieu_nhap_kho r
        JOIN chi_tiet_phieu_nhap_kho c ON c.ma_phieu_nhap = r.ma_phieu_nhap AND c.so_luong_thuc_nhan > 0
        LEFT JOIN ({$requests}) q ON q.code = r.ma_phieu_yeu_cau
        LEFT JOIN chi_tiet_bien_ban_kiem_dinh k ON k.ma_lo = c.ma_lo
        WHERE c.ma_lo IS NOT NULL AND c.ma_lo <> ''
        GROUP BY r.ma_phieu_yeu_cau
    ";
}

function inspectionRequestPage(PDO $db, string $search, int $page, int $limit, string $from = '', string $to = ''): array
{
    $source = ' FROM (' . inspectionRequestSummary() . ') inbound WHERE pending > 0';
    $total = (int)$db->query('SELECT COUNT(*)' . $source)->fetchColumn();
    $args = [];
    if ($search !== '') {
        $source .= " AND (LOCATE(?, code) > 0 OR REPLACE(LOWER(sender), 'đ', 'd') COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!')";
        $sender = str_replace('đ', 'd', mb_strtolower($search));
        $args = [normalizeWarehouseReference($search), '%' . strtr($sender, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'];
    }
    if ($from !== '') {
        $source .= ' AND requested_on >= ?';
        $args[] = $from;
    }
    if ($to !== '') {
        $source .= ' AND requested_on <= ?';
        $args[] = $to;
    }
    $count = $db->prepare('SELECT COUNT(*)' . $source);
    $count->execute($args);
    $matches = (int)$count->fetchColumn();
    $last = max(1, (int)ceil($matches / $limit));
    $page = min($page, $last);
    $offset = ($page - 1) * $limit;
    $stmt = $db->prepare("SELECT * {$source} ORDER BY requested_on DESC, code DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($args);
    return ['total' => $total, 'matches' => $matches, 'page' => $page, 'last' => $last, 'offset' => $offset, 'rows' => $stmt->fetchAll()];
}

function inspectionInboundRequest(PDO $db, string $code): ?array
{
    $stmt = $db->prepare('SELECT * FROM (' . inspectionRequestSummary() . ') inbound WHERE code = ?');
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

function pendingInspectionLots(PDO $db, string $request, array $selected = []): array
{
    $condition = '';
    if ($selected) {
        $condition = ' AND c.ma_lo IN (' . implode(', ', array_fill(0, count($selected), '?')) . ')';
    }
    $stmt = $db->prepare("
        SELECT c.ma_phieu_nhap, c.so_thu_tu, c.ma_lo, c.ma_hang_hoa, c.ten_hang_hoa, c.don_vi_tinh, c.so_luong_thuc_nhan
        FROM chi_tiet_phieu_nhap_kho c JOIN phieu_nhap_kho r ON r.ma_phieu_nhap = c.ma_phieu_nhap
        WHERE r.ma_phieu_yeu_cau = ? AND c.so_luong_thuc_nhan > 0 AND c.ma_lo IS NOT NULL AND c.ma_lo <> ''
          AND NOT EXISTS (SELECT 1 FROM chi_tiet_bien_ban_kiem_dinh k WHERE k.ma_lo = c.ma_lo)
        {$condition} ORDER BY c.ma_phieu_nhap, c.so_thu_tu
    " . ($selected ? ' FOR UPDATE' : ''));
    $stmt->execute([$request, ...$selected]);
    return array_column($stmt->fetchAll(), null, 'ma_lo');
}

function createLotInspection(PDO $db, string $actor, string $request, array $selected, array $results, array $notes, string $quality): int
{
    if (!$selected) throw new DomainException('Vui lòng chọn ít nhất một lô hàng.');
    if ($quality === '' || mb_strlen($quality) > 2000) {
        throw new DomainException('Nhập tình trạng chất lượng chung trong tối đa 2.000 ký tự.');
    }
    $overall = 'dat';
    foreach ($selected as $code) {
        $value = $results[$code] ?? '';
        $note = $notes[$code] ?? '';
        if (!is_string($value) || !isset(INSPECTION_RESULT_LABELS[$value])) {
            throw new DomainException("Vui lòng chọn kết quả kiểm định cho lô {$code}.");
        }
        if (!is_string($note) || mb_strlen(trim($note)) > 1000) {
            throw new DomainException("Ghi chú của lô {$code} phải có tối đa 1.000 ký tự.");
        }
        if ($value === 'khong_dat') $overall = $value;
    }

    $db->beginTransaction();
    try {
        $lots = pendingInspectionLots($db, $request, $selected);
        if (count($lots) !== count($selected) || array_diff($selected, array_keys($lots))) {
            throw new DomainException('Có lô đã được kiểm định hoặc không thuộc phiếu này. Vui lòng kiểm tra lại danh sách.');
        }
        $stmt = $db->prepare("
            INSERT INTO bien_ban_kiem_dinh (nhom_don_hang, ma_phieu_yeu_cau, ma_nguoi_lap, ket_qua_chung, tinh_trang_chat_luong, ngay_hoan_tat)
            VALUES ('[]', ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$request, $actor, $overall, $quality]);
        $id = (int)$db->lastInsertId();
        $stmt = $db->prepare("
            INSERT INTO chi_tiet_bien_ban_kiem_dinh (ma_bien_ban, ma_phieu_nhap, so_thu_tu, ma_lo, ket_qua, ghi_chu)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        foreach ($lots as $code => $lot) {
            $note = trim($notes[$code] ?? '');
            $stmt->execute([$id, $lot['ma_phieu_nhap'], $lot['so_thu_tu'], $code, $results[$code], $note === '' ? null : $note]);
        }
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
            throw new DomainException('Một lô đã được lưu vào biên bản khác. Vui lòng tải lại danh sách.');
        }
        throw $e;
    }
}

function inspectionReportDetail(PDO $db, int $id): ?array
{
    $stmt = $db->prepare("
        SELECT b.*, u.ten_nhan_vien AS inspector FROM bien_ban_kiem_dinh b
        LEFT JOIN tai_khoan u ON u.ma_tai_khoan = b.ma_nguoi_lap WHERE b.ma_bien_ban = ?
    ");
    $stmt->execute([$id]);
    $report = $stmt->fetch();
    if (!$report) return null;
    if (!$report['ma_phieu_yeu_cau']) {
        $report['orders'] = json_decode($report['nhom_don_hang'], true, 512, JSON_THROW_ON_ERROR);
        return $report;
    }
    $stmt = $db->prepare("
        SELECT k.*, c.ma_hang_hoa, c.ten_hang_hoa, c.don_vi_tinh, c.so_luong_thuc_nhan
        FROM chi_tiet_bien_ban_kiem_dinh k
        JOIN chi_tiet_phieu_nhap_kho c ON c.ma_phieu_nhap = k.ma_phieu_nhap AND c.so_thu_tu = k.so_thu_tu
        WHERE k.ma_bien_ban = ? ORDER BY k.ma_phieu_nhap, k.so_thu_tu
    ");
    $stmt->execute([$id]);
    $report['lots'] = $stmt->fetchAll();
    return $report;
}

// Lưu kết quả vào biên bản đang mở và ghi thời điểm hoàn tất nếu người dùng chọn hoàn tất.
function saveInspectionResults(PDO $db, int $id, array $results, bool $finish) {
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT * FROM bien_ban_kiem_dinh WHERE ma_bien_ban = ? FOR UPDATE');
        $stmt->execute([$id]);
        $report = $stmt->fetch();
        if (!$report || $report['ma_phieu_yeu_cau'] || $report['ngay_hoan_tat']) throw new DomainException('Biên bản không còn mở để chỉnh sửa.');
        $groups = json_decode($report['nhom_don_hang'], true, 512, JSON_THROW_ON_ERROR);
        foreach ($groups as $groupIndex => &$group) {
            foreach ($group['lines'] as $lineIndex => &$line) {
                $result = $results[$groupIndex][$lineIndex] ?? $line['result'];
                if (!in_array($result, ['', 'dat', 'khong_dat'], true)) throw new DomainException('Kết quả kiểm định không hợp lệ.');
                if ($finish && $result === '') throw new DomainException('Cần chọn kết quả cho tất cả các dòng trước khi hoàn tất.');
                $line['result'] = $result;
            }
            unset($line);
        }
        unset($group);
        $stmt = $db->prepare('UPDATE bien_ban_kiem_dinh SET nhom_don_hang = ?, ngay_hoan_tat = ? WHERE ma_bien_ban = ?');
        $stmt->execute([json_encode($groups, JSON_THROW_ON_ERROR), $finish ? date('Y-m-d H:i:s') : null, $id]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
