<?php
require_once __DIR__ . '/purchase_orders.php';

// Ghép tiền tố BBKD với số thứ tự để tạo mã biên bản kiểm định.
function inspectionCode($id) {
    return 'BBKD' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
}

// Chỉ lấy dòng đã được duyệt và chưa gắn với biên bản kiểm định.
function canInspectLine($line) {
    return $line['status'] === 'da_duyet' && empty($line['reportId']);
}

// Tạo biên bản từ các đơn được chọn và gắn các dòng đủ điều kiện vào biên bản.
function createInspectionReport(PDO $db, array $ids) {
    $db->beginTransaction();
    try {
        // Tạo một dấu ? cho mỗi mã đơn để truyền các mã riêng khi chạy truy vấn.
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $select = $db->prepare("SELECT * FROM purchase_orders WHERE id IN ($placeholders) ORDER BY id FOR UPDATE");
        $select->execute($ids);
        $orders = array_map('readPurchaseOrder', $select->fetchAll());
        if (count($orders) !== count($ids)) throw new DomainException('Có đơn mua hàng không còn tồn tại.');

        $db->exec("INSERT INTO inspection_reports (order_groups) VALUES ('[]')");
        $id = (int)$db->lastInsertId();
        $groups = [];
        // Mỗi dòng được đưa vào biên bản sẽ được đánh dấu trên đơn mua hàng.
        $update = $db->prepare('UPDATE purchase_orders SET request_lines = ? WHERE id = ?');
        foreach ($orders as $order) {
            $lines = [];
            foreach ($order['requests'] as &$line) {
                if (!canInspectLine($line)) continue;
                $line['reportId'] = $id;
                $lines[] = $line + ['result' => ''];
            }
            unset($line);
            if (!$lines) throw new DomainException('Có đơn đã được lập biên bản. Vui lòng chọn lại.');
            $update->execute([json_encode($order['requests'], JSON_THROW_ON_ERROR), $order['id']]);
            $groups[] = ['orderId' => $order['orderId'], 'planCode' => $order['planCode'], 'fileName' => $order['fileName'], 'lines' => $lines];
        }
        $stmt = $db->prepare('UPDATE inspection_reports SET order_groups = ? WHERE id = ?');
        $stmt->execute([json_encode($groups, JSON_THROW_ON_ERROR), $id]);
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

// Lưu kết quả vào biên bản đang mở và ghi thời điểm hoàn tất nếu người dùng chọn hoàn tất.
function saveInspectionResults(PDO $db, int $id, array $results, bool $finish) {
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT * FROM inspection_reports WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $report = $stmt->fetch();
        if (!$report || $report['completed_at']) throw new DomainException('Biên bản không còn mở để chỉnh sửa.');
        $groups = json_decode($report['order_groups'], true, 512, JSON_THROW_ON_ERROR);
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
        $stmt = $db->prepare('UPDATE inspection_reports SET order_groups = ?, completed_at = ? WHERE id = ?');
        $stmt->execute([json_encode($groups, JSON_THROW_ON_ERROR), $finish ? date('Y-m-d H:i:s') : null, $id]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
