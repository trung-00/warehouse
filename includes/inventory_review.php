<?php

const INVENTORY_REJECTION_REASONS = [
    'Số liệu kiểm kê chưa chính xác',
    'Nguyên nhân chênh lệch chưa thuyết phục',
    'Thiếu chứng từ hỗ trợ',
    'Lý do khác',
];

function applyInventoryAdjustments(PDO $db, array $report): void
{
    $details = $db->prepare("
        SELECT MatHang, TenLo, TonHeThong, ThucTe
        FROM chi_tiet_bien_ban_kiem_ke
        WHERE MaBienBanKiemKe = ? AND ThucTe <> TonHeThong
        ORDER BY MatHang, TenLo
        FOR UPDATE
    ");
    $details->execute([$report['MaBienBanKiemKe']]);
    $changes = $details->fetchAll();

    $findLots = $db->prepare("
        SELECT MaLo, SoLuongTon FROM lo_hang
        WHERE MaHangHoa = ? AND MaKho = ? ORDER BY MaLo FOR UPDATE
    ");
    $updateLot = $db->prepare('UPDATE lo_hang SET SoLuongTon = ? WHERE MaLo = ?');
    $updateTotal = $db->prepare("
        INSERT INTO ton_kho (MaKho, MaHangHoa, SoLuongTon) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE SoLuongTon = VALUES(SoLuongTon)
    ");
    $recordChange = $db->prepare("
        INSERT INTO lich_su_dieu_chinh_kiem_ke
            (ma_bien_ban, ma_lo, ma_hang_hoa, ma_kho, ton_truoc, ton_sau)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $warehouse = $report['MaKho'];
    $changesByItem = [];
    foreach ($changes as $change) {
        $changesByItem[$change['MatHang']][] = $change;
    }
    foreach ($changesByItem as $item => $itemChanges) {
        $findLots->execute([$item, $warehouse]);
        $lotStock = $findLots->fetchAll(PDO::FETCH_KEY_PAIR);
        $processed = [];
        foreach ($itemChanges as $change) {
            $lot = $change['TenLo'];
            $counted = (int)$change['ThucTe'];
            if (!isset($lotStock[$lot]) || isset($processed[$lot]) || $counted < 0) {
                throw new DomainException("Dữ liệu lô {$lot} không hợp lệ. Vui lòng kiểm tra lại biên bản.");
            }
            $previous = (int)$lotStock[$lot];
            if ($previous !== (int)$change['TonHeThong']) {
                throw new DomainException("Tồn kho lô {$lot} đã thay đổi sau khi kiểm kê. Vui lòng đối chiếu lại trước khi phê duyệt.");
            }
            $updateLot->execute([$counted, $lot]);
            $recordChange->execute([$report['MaBienBanKiemKe'], $lot, $item, $warehouse, $previous, $counted]);
            $processed[$lot] = true;
            $lotStock[$lot] = $counted;
        }
        $updateTotal->execute([$warehouse, $item, array_sum($lotStock)]);
    }
}

function reviewInventoryReport(PDO $db, string $code, array $reviewer, bool $approve, string $opinion, ?string $reason, ?string $other): void
{
    $db->beginTransaction();
    try {
        $lookup = $db->prepare('SELECT MaBienBanKiemKe, MaKho, TrangThai FROM bien_ban_kiem_ke WHERE MaBienBanKiemKe = ? FOR UPDATE');
        $lookup->execute([$code]);
        $report = $lookup->fetch();
        if (!$report || $report['TrangThai'] !== 'Chờ phê duyệt') {
            throw new DomainException('Biên bản không còn ở trạng thái chờ phê duyệt.');
        }

        if ($approve) {
            applyInventoryAdjustments($db, $report);
        }
        $status = $approve ? 'Đã phê duyệt' : 'Từ chối';
        $save = $db->prepare("
            UPDATE bien_ban_kiem_ke
            SET TrangThai = ?, NguoiDuyet = ?, ThoiGianDuyet = NOW(),
                YKienChiDao = ?, LyDoTuChoi = ?, NoiDungLyDoKhac = ?
            WHERE MaBienBanKiemKe = ?
        ");
        $reviewerCode = ' (' . $reviewer['id'] . ')';
        $reviewerLabel = mb_substr($reviewer['name'], 0, 100 - mb_strlen($reviewerCode)) . $reviewerCode;
        $save->execute([$status, $reviewerLabel, $opinion === '' ? null : $opinion, $reason, $other, $code]);

        $title = "Biên bản kiểm kê {$code} đã được phê duyệt";
        $message = "Ban giám đốc đã phê duyệt biên bản {$code} và ghi nhận số liệu kiểm kê.";
        if (!$approve) {
            $title = "Biên bản kiểm kê {$code} bị từ chối";
            $message = "Ban giám đốc đã từ chối biên bản {$code}. Lý do: " . ($other ?? $reason);
        }
        if ($opinion !== '') {
            $message .= "\nÝ kiến chỉ đạo: " . $opinion;
        }
        // Mã biên bản nằm trong nội dung vì ma_su_co chỉ nhận mã sự cố.
        if (!addNotification('manager', null, null, $title, $message, $db)
            || (!$approve && !addNotification('stocktaking', null, null, $title, $message, $db))) {
            throw new RuntimeException('Could not save inventory review notification for ' . $code);
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    }
}
