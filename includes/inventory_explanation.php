<?php

function inventoryExplanationReasons(PDO $db): array
{
    $names = $db->query('SELECT MaNguyenNhan, TenNguyenNhan FROM danh_muc_nguyen_nhan')->fetchAll(PDO::FETCH_KEY_PAIR);
    $reasons = ['negative' => [], 'positive' => []];
    $codesByDirection = [
        'negative' => ['NN001', 'NN003', 'NN005', 'NN006', 'NN007'],
        'positive' => ['NN005', 'NN008', 'NN007'],
    ];
    foreach ($codesByDirection as $direction => $codes) {
        foreach ($codes as $code) {
            if (isset($names[$code])) $reasons[$direction][$code] = $names[$code];
        }
    }
    return $reasons;
}

function inventoryExplanationReport(PDO $db, string $code, bool $lock = false): ?array
{
    $stmt = $db->prepare("
        SELECT b.MaBienBanKiemKe, b.TenKeHoachKiemKe, w.ten_kho AS TenKho, b.NgayLap, b.TrangThai
        FROM bien_ban_kiem_ke b JOIN danh_muc_kho w ON w.ma_kho = b.MaKho
        WHERE b.MaBienBanKiemKe = ?
    " . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$code]);
    return $stmt->fetch() ?: null;
}

function inventoryExplanationLines(PDO $db, string $code, bool $lock = false): array
{
    $stmt = $db->prepare("
        SELECT ma_chi_tiet AS id, MatHang, TenHang, TenLo, TonHeThong, ThucTe, ChenhLech, MaNguyenNhan, NoiDungGiaiTrinh
        FROM chi_tiet_bien_ban_kiem_ke WHERE MaBienBanKiemKe = ? AND ChenhLech <> 0 ORDER BY ma_chi_tiet
    " . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$code]);
    return $stmt->fetchAll();
}

function inventoryExplanationPage(PDO $db, string $search, string $warehouse, string $from, string $to, int $page): array
{
    $source = " FROM bien_ban_kiem_ke b JOIN danh_muc_kho w ON w.ma_kho = b.MaKho
        WHERE b.TrangThai = 'Có chênh lệch' AND EXISTS (
            SELECT 1 FROM chi_tiet_bien_ban_kiem_ke d WHERE d.MaBienBanKiemKe = b.MaBienBanKiemKe AND d.ChenhLech <> 0)
    ";
    $args = [];
    if ($search !== '') {
        $source .= " AND (LOCATE(?, b.MaBienBanKiemKe) > 0
            OR REPLACE(LOWER(b.TenKeHoachKiemKe), 'đ', 'd') COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!')";
        $name = str_replace('đ', 'd', mb_strtolower($search));
        $args = [mb_strtoupper($search), '%' . strtr($name, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'];
    }
    if ($warehouse !== '') {
        $source .= ' AND b.MaKho = ?';
        $args[] = $warehouse;
    }
    if ($from !== '') {
        $source .= ' AND b.NgayLap >= ?';
        $args[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $source .= ' AND b.NgayLap <= ?';
        $args[] = $to . ' 23:59:59';
    }
    $count = $db->prepare('SELECT COUNT(*)' . $source);
    $count->execute($args);
    $total = (int)$count->fetchColumn();
    $last = max(1, (int)ceil($total / 5));
    $page = min($page, $last);
    $offset = ($page - 1) * 5;
    $list = $db->prepare("SELECT b.MaBienBanKiemKe, b.TenKeHoachKiemKe, w.ten_kho AS TenKho, b.NgayLap
        $source ORDER BY b.NgayLap DESC, b.MaBienBanKiemKe DESC LIMIT 5 OFFSET $offset");
    $list->execute($args);
    return ['rows' => $list->fetchAll(), 'total' => $total, 'last' => $last, 'page' => $page];
}

function submitInventoryExplanation(PDO $db, string $code, array $drafts): void
{
    $db->beginTransaction();
    try {
        $report = inventoryExplanationReport($db, $code, true);
        if (!$report || $report['TrangThai'] !== 'Có chênh lệch') {
            throw new DomainException('Biên bản không còn chờ giải trình.');
        }
        $rows = inventoryExplanationLines($db, $report['MaBienBanKiemKe'], true);
        if (!$rows || count($rows) !== count($drafts)) {
            throw new DomainException('Vui lòng giải trình đầy đủ tất cả các dòng chênh lệch.');
        }
        $reasons = inventoryExplanationReasons($db);
        $update = $db->prepare('UPDATE chi_tiet_bien_ban_kiem_ke SET MaNguyenNhan = ?, NoiDungGiaiTrinh = ? WHERE ma_chi_tiet = ? AND MaBienBanKiemKe = ?');
        $notes = $labels = [];
        foreach ($rows as $row) {
            $entry = $drafts[$row['id']] ?? null;
            $reason = is_array($entry) && is_string($entry['reason'] ?? null) ? $entry['reason'] : '';
            $content = is_array($entry) && is_string($entry['note'] ?? null) ? trim($entry['note']) : '';
            $options = $reasons[$row['ChenhLech'] < 0 ? 'negative' : 'positive'];
            if (!isset($options[$reason]) || $content === '' || mb_strlen($content) > 2000) {
                throw new DomainException('Chọn nguyên nhân phù hợp và nhập nội dung tối đa 2.000 ký tự cho lô ' . $row['TenLo'] . '.');
            }
            $update->execute([$reason, $content, $row['id'], $report['MaBienBanKiemKe']]);
            $labels[$reason] = $options[$reason];
            $notes[$reason][] = "Lô {$row['TenLo']} ({$row['TenHang']})" . "\n" . $content;
        }
        $db->prepare('DELETE FROM nguyen_nhan_chenh_lech WHERE MaBienBanKiemKe = ?')->execute([$report['MaBienBanKiemKe']]);
        $summary = $db->prepare('INSERT INTO nguyen_nhan_chenh_lech (MaNguyenNhan, MaBienBanKiemKe, TenNguyenNhan, MoTaNguyenNhan) VALUES (?, ?, ?, ?)');
        foreach ($notes as $reason => $entries) {
            $summary->execute([$reason, $report['MaBienBanKiemKe'], $labels[$reason], implode("\n\n", $entries)]);
        }
        $db->prepare("UPDATE bien_ban_kiem_ke SET TrangThai = 'Chờ phê duyệt' WHERE MaBienBanKiemKe = ?")->execute([$report['MaBienBanKiemKe']]);
        if (!addNotification('director', null, null, 'Biên bản kiểm kê cần phê duyệt ' . $report['MaBienBanKiemKe'],
            'Bộ phận quản lý kho đã gửi giải trình chênh lệch để Ban giám đốc phê duyệt.', $db)) {
            throw new RuntimeException('Could not save inventory explanation notification.');
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) $db->rollBack();
        throw $exception;
    }
}
