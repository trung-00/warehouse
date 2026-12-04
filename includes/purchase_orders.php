<?php

// Ghép tiền tố DMH với số thứ tự để tạo mã đơn mua hàng.
function purchaseOrderCode($id) {
    return 'DMH' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
}

// Chuyển một dòng MySQL thành mảng dùng ở trang PHP và giải mã các dòng yêu cầu từ JSON.
function readPurchaseOrder($row) {
    return [
        'id' => (int)$row['id'],
        'orderId' => purchaseOrderCode($row['id']),
        'planKey' => $row['plan_key'],
        'planCode' => $row['plan_code'],
        'fileName' => $row['file_name'],
        'orderCreated' => date('d/m/Y', strtotime($row['created_at'])),
        'requests' => json_decode($row['request_lines'], true, 512, JSON_THROW_ON_ERROR),
    ];
}

// Đọc tất cả đơn hoặc lọc theo mã người lập kế hoạch nếu có truyền vào.
function listPurchaseOrders($db, $plannerId = null) {
    if ($plannerId === null) {
        $stmt = $db->query('SELECT * FROM purchase_orders ORDER BY id DESC');
    } else {
        $stmt = $db->prepare('SELECT * FROM purchase_orders WHERE planner_id = ? ORDER BY id DESC');
        $stmt->execute([$plannerId]);
    }
    return array_map('readPurchaseOrder', $stmt->fetchAll());
}

// Tạo đơn cho kế hoạch hoặc thêm nguyên liệu chưa có vào đơn đã tồn tại.
function savePurchaseRequests($db, $plannerId, $key, $planCode, $fileName, $requests) {
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("INSERT INTO purchase_orders (planner_id, plan_key, plan_code, file_name, request_lines)
            VALUES (?, ?, ?, ?, '[]') ON DUPLICATE KEY UPDATE id = id");
        $stmt->execute([$plannerId, $key, $planCode, $fileName]);

        $stmt = $db->prepare('SELECT * FROM purchase_orders WHERE planner_id = ? AND plan_key = ? FOR UPDATE');
        $stmt->execute([$plannerId, $key]);
        $order = readPurchaseOrder($stmt->fetch());
        // Dùng danh sách mã đã lưu để bỏ qua nguyên liệu đã được gửi trong đơn này.
        $knownCodes = array_column($order['requests'], 'code');
        foreach ($requests as $line) {
            if (in_array($line['code'], $knownCodes, true)) continue;
            $knownCodes[] = $line['code'];
            $order['requests'][] = $line + ['status' => 'cho_duyet'];
        }

        $stmt = $db->prepare('UPDATE purchase_orders SET request_lines = ? WHERE id = ?');
        $stmt->execute([json_encode($order['requests'], JSON_THROW_ON_ERROR), $order['id']]);
        $db->commit();
        return $order;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

// Cập nhật trạng thái các dòng của đơn sang đã duyệt trong cùng một giao dịch.
function approvePurchaseOrder($db, $id) {
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('SELECT * FROM purchase_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $order = readPurchaseOrder($row);
            $lines = $order['requests'];
            foreach ($lines as &$line) $line['status'] = 'da_duyet';
            unset($line);
            $stmt = $db->prepare('UPDATE purchase_orders SET request_lines = ? WHERE id = ?');
            $stmt->execute([json_encode($lines, JSON_THROW_ON_ERROR), $id]);
        }
        $db->commit();
        return (bool)$row;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
