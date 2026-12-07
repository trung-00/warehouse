<?php
require_once __DIR__ . '/production_plans.php';
require_once __DIR__ . '/warehouse_request_history.php';

const RAW_OUTBOUND_STATUSES = ['Chờ duyệt', 'Đã duyệt', 'Từ chối'];

function rawOutboundPlanSource(): string
{
    // Dự án chỉ có một xưởng. Mỗi kế hoạch có thể có một phiếu đang chờ hoặc đã duyệt.
    return "
        FROM ke_hoach_san_xuat p
        WHERE JSON_LENGTH(p.mat_hang_ke_hoach) > 0
          AND NOT EXISTS (
            SELECT 1 FROM yeu_cau_xuat_kho y WHERE y.MaKeHoachSanXuat = p.ma_ke_hoach
              AND y.TrangThaiYeuCau IN ('Chờ duyệt', 'Đã duyệt')
          )
    ";
}

function rawOutboundPlanRows(PDO $db, string $search, int $page, int $limit, string $from, string $to): array
{
    $source = rawOutboundPlanSource();
    $total = (int)$db->query('SELECT COUNT(*) ' . $source)->fetchColumn();
    $args = [];
    if ($search !== '') {
        $codeSql = warehouseNumberedCodeSql('KHSX', 'p.ma_ke_hoach');
        $source .= " AND (LOCATE(?, {$codeSql}) > 0
            OR REPLACE(LOWER(p.mat_hang_ke_hoach), 'đ', 'd') COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!')";
        $name = preg_replace('/\Asản xuất\s+/iu', '', $search);
        $name = str_replace('đ', 'd', mb_strtolower($name));
        $args = [normalizeWarehouseReference($search), '%' . strtr($name, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%'];
    }
    rawOutboundApplyDates($source, $args, 'p.ngay_tao', $from, $to);
    $count = $db->prepare('SELECT COUNT(*) ' . $source);
    $count->execute($args);
    $matches = (int)$count->fetchColumn();
    $last = max(1, (int)ceil($matches / $limit));
    $page = min($page, $last);
    $offset = ($page - 1) * $limit;
    $rows = $db->prepare("
        SELECT p.ma_ke_hoach AS id, p.ngay_tao AS created_at, p.mat_hang_ke_hoach AS plan_items
        {$source} ORDER BY p.ngay_tao DESC, p.ma_ke_hoach DESC LIMIT {$limit} OFFSET {$offset}
    ");
    $rows->execute($args);
    return ['total' => $total, 'matches' => $matches, 'page' => $page, 'last' => $last, 'offset' => $offset, 'plans' => $rows->fetchAll()];
}

function rawOutboundApplyDates(string &$source, array &$args, string $column, string $from, string $to): void
{
    if ($from !== '') {
        $source .= " AND $column >= ?";
        $args[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $source .= " AND $column <= ?";
        $args[] = $to . ' 23:59:59';
    }
}

function rawOutboundHistory(PDO $db, string $actor, string $search, string $status, string $from, string $to, int $page, int $limit): array
{
    $source = "
        FROM yeu_cau_xuat_kho y WHERE y.MaNguoiLap = ? AND y.LoaiYeuCau = 'Xuất kho'
          AND y.MaKeHoachSanXuat IS NOT NULL
    ";
    $args = [$actor];
    if ($search !== '') {
        $codeSql = warehouseNumberedCodeSql('KHSX', 'y.MaKeHoachSanXuat');
        $source .= " AND (LOCATE(?, y.MaPhieuYeuCau) > 0 OR LOCATE(?, $codeSql) > 0)";
        $args[] = mb_strtoupper($search);
        $args[] = normalizeWarehouseReference($search);
    }
    if ($status !== '') {
        $source .= ' AND y.TrangThaiYeuCau = ?';
        $args[] = $status;
    }
    rawOutboundApplyDates($source, $args, 'y.NgayYeuCau', $from, $to);
    $count = $db->prepare("SELECT COUNT(*) $source");
    $count->execute($args);
    $matches = (int)$count->fetchColumn();
    $last = max(1, (int)ceil($matches / $limit));
    $page = min($page, $last);
    $offset = ($page - 1) * $limit;
    $stmt = $db->prepare("
        SELECT y.MaPhieuYeuCau AS code, y.MaKeHoachSanXuat AS plan_id,
               y.NgayYeuCau AS created_at, y.TrangThaiYeuCau AS status
        $source ORDER BY y.NgayYeuCau DESC, y.MaPhieuYeuCau DESC LIMIT $limit OFFSET $offset
    ");
    $stmt->execute($args);
    return compact('matches', 'last', 'page', 'offset') + ['requests' => $stmt->fetchAll()];
}

function rawOutboundRequestDetail(PDO $db, string $actor, string $code): ?array
{
    $stmt = $db->prepare("SELECT MaPhieuYeuCau FROM yeu_cau_xuat_kho
        WHERE MaPhieuYeuCau = ? AND MaNguoiLap = ? AND LoaiYeuCau = 'Xuất kho' AND MaKeHoachSanXuat IS NOT NULL");
    $stmt->execute([$code, $actor]);
    $matched = $stmt->fetchColumn();
    return $matched === false ? null : readWarehouseRequest($db, null, 'xuat', $matched);
}

function rawOutboundPlanName(array $items): string
{
    $names = array_values(array_unique(array_column($items, 'name')));
    return 'Sản xuất ' . implode(', ', $names);
}

function rawOutboundPlan(PDO $db, int $planId, bool $lock = false): ?array
{
    $source = rawOutboundPlanSource();
    $stmt = $db->prepare("
        SELECT p.ma_ke_hoach AS id, p.ngay_tao AS created_at, p.mat_hang_ke_hoach AS plan_items,
               (SELECT y.LyDoTuChoi FROM yeu_cau_xuat_kho y WHERE y.MaKeHoachSanXuat = p.ma_ke_hoach
                AND y.TrangThaiYeuCau = 'Từ chối' ORDER BY y.NgayYeuCau DESC, y.MaPhieuYeuCau DESC LIMIT 1) AS rejection
        {$source} AND p.ma_ke_hoach = ?
    " . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$planId]);
    return $stmt->fetch() ?: null;
}

function rawOutboundLines(PDO $db, array $items): array
{
    $materials = productionMaterials($db, $items);
    foreach ($materials as &$material) {
        // Lô và phiếu xuất hiện hành quản lý số lượng nguyên theo đơn vị tồn của từng mặt hàng.
        $quantity = ceil($material['need']);
        if (!is_finite($quantity) || $quantity > 2147483647) {
            throw new DomainException('Số lượng nguyên liệu vượt giới hạn của phiếu xuất kho.');
        }
        $material['quantity'] = max(1, (int)$quantity);
    }
    unset($material);
    return $materials;
}

function saveRawOutbound(PDO $db, string $actor, int $planId): string
{
    $sequenceLock = "CONCAT('warehouse.outbound.', LEFT(SHA2(DATABASE(), 256), 32))";
    if ((int)$db->query("SELECT GET_LOCK({$sequenceLock}, 5)")->fetchColumn() !== 1) {
        throw new DomainException('Hệ thống đang lưu một phiếu khác. Vui lòng thử lại.');
    }
    try {
        $db->beginTransaction();
        $plan = rawOutboundPlan($db, $planId, true);
        if (!$plan) throw new DomainException('Kế hoạch đã có phiếu yêu cầu hoặc không còn khả dụng.');
        $lines = rawOutboundLines($db, json_decode($plan['plan_items'], true, 512, JSON_THROW_ON_ERROR));
        if (!$lines) throw new DomainException('Kế hoạch chưa có nguyên liệu cần xuất.');

        $next = $db->query("
            SELECT COALESCE(MAX(CAST(SUBSTRING(MaPhieuYeuCau, 4) AS UNSIGNED)), 0) + 1
            FROM yeu_cau_xuat_kho WHERE MaPhieuYeuCau REGEXP '^YCX[0-9]+$'
        ")->fetchColumn();
        $code = warehouseNumberedCode('YCX', (string)$next);
        $request = $db->prepare("
            INSERT INTO yeu_cau_xuat_kho (MaPhieuYeuCau, NgayYeuCau, MaKeHoachSanXuat, MaNguoiLap)
            VALUES (?, NOW(), ?, ?)
        ");
        $request->execute([$code, $planId, $actor]);
        $detail = $db->prepare("
            INSERT INTO chi_tiet_yeu_cau_xuat_kho (MaPhieuYeuCau, MaHangHoa, SoLuongYeuCau)
            VALUES (?, ?, ?)
        ");
        foreach ($lines as $line) {
            $detail->execute([$code, $line['code'], $line['quantity']]);
        }
        if (!addNotification('manager', null, null, 'Yêu cầu xuất nguyên liệu ' . $code,
            'Xưởng sản xuất đã gửi yêu cầu cấp nguyên liệu cho kế hoạch ' . productionCode($planId) . '.', $db)) {
            throw new RuntimeException('Could not save outbound request notification ' . $code);
        }
        $db->commit();
        return $code;
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    } finally {
        $db->query("SELECT RELEASE_LOCK({$sequenceLock})")->closeCursor();
    }
}
