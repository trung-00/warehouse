<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

// Phân quyền: Nhân viên kho chỉ có chức năng báo cáo sự cố
if (!isStaff()) {
    header('Location: /warehouse/pages/dashboard.php');
    exit;
}

$user = getCurrentUser();
$initials = getUserInitials($user['name']);
$unreadCount = getUnreadNotificationCount($user['role'], $user['id']);

$db = getDB();
$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Xử lý POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // BƯỚC 1: Nhân viên tạo và gửi báo cáo sự cố (Trạng thái ban đầu: Chờ duyệt)
    if ($action === 'create_incident') {
        $batch_code        = trim($_POST['batch_code'] ?? '');
        $batch_name        = trim($_POST['batch_name'] ?? '');
        $unit              = trim($_POST['unit'] ?? '');
        $incident_name     = trim($_POST['incident_name'] ?? '');
        $affected_quantity = (int)($_POST['affected_quantity'] ?? 0);
        $solution          = trim($_POST['solution'] ?? '');
        $description       = trim($_POST['description'] ?? '');

        if (empty($batch_code) || empty($batch_name) || empty($unit) || empty($incident_name) || $affected_quantity <= 0) {
            $_SESSION['flash_error'] = 'Vui lòng điền đầy đủ các thông tin bắt buộc và số lượng lớn hơn 0.';
        } else {
            try {
                // Tự sinh mã sự cố: SC011, SC012...
                $stmtMax = $db->query("SELECT id FROM incidents WHERE id LIKE 'SC%' ORDER BY CAST(SUBSTRING(id, 3) AS UNSIGNED) DESC LIMIT 1");
                $lastId = $stmtMax->fetchColumn();
                $nextNum = 1;
                if ($lastId && preg_match('/SC(\d+)/', $lastId, $matches)) {
                    $nextNum = (int)$matches[1] + 1;
                }
                $newId = 'SC' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

                // Loại hàng tự phát sinh (Kho Thành Phẩm -> Thành phẩm, Kho Nguyên Liệu -> Nguyên liệu)
                $warehouseId = $user['warehouse_id'] ?? 'KTP01';
                $productType = (strpos($warehouseId, 'KNL') === 0) ? 'Nguyên liệu' : 'Thành phẩm';
                $reportDate  = date('Y-m-d');

                $stmtInsert = $db->prepare("
                    INSERT INTO incidents (
                        id, report_date, product_type, batch_code, batch_name, unit,
                        warehouse_id, incident_name, affected_quantity, description,
                        solution, status, reported_by
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, 'Chờ duyệt', ?
                    )
                ");
                $stmtInsert->execute([
                    $newId, $reportDate, $productType, $batch_code, $batch_name, $unit,
                    $warehouseId, $incident_name, $affected_quantity, $description,
                    !empty($solution) ? $solution : null, $user['id']
                ]);

                // Đếm số lượng sự cố mới chưa được xử lý (status = 'Chờ duyệt')
                $stmtCountPending = $db->query("SELECT COUNT(*) FROM incidents WHERE status = 'Chờ duyệt'");
                $pendingCount = (int)$stmtCountPending->fetchColumn();

                // Bước 3: Gửi thông báo cho Bộ phận quản lý kho, hiển thị số lượng sự cố mới chưa được xử lý
                addNotification(
                    'manager',
                    null,
                    $newId,
                    "Sự cố mới [$newId] ({$pendingCount} sự cố chưa xử lý)",
                    "Nhân viên quản lý kho {$user['name']} vừa báo cáo sự cố '{$incident_name}' tại {$user['warehouse_name']}. Hiện có {$pendingCount} sự cố mới chưa được xử lý (Trạng thái: Chờ duyệt)."
                );

                $_SESSION['flash_success'] = "Tạo báo cáo sự cố thành công! Mã sự cố: $newId (Trạng thái: Chờ duyệt). Đã gửi thông báo tới Bộ phận quản lý kho.";
            } catch (Exception $e) {
                $_SESSION['flash_error'] = 'Lỗi hệ thống khi lưu báo cáo: ' . $e->getMessage();
            }
        }
        header('Location: /warehouse/pages/incidents/report.php');
        exit;
    }

    // BƯỚC 5: Nhân viên bấm nút "Báo hoàn thành" khi sự cố ở trạng thái "Đang thực hiện"
    // Chuyển sang trạng thái "Chờ xác nhận" và gửi thông báo cho Quản lý kho
    if ($action === 'report_complete') {
        $incident_id     = trim($_POST['incident_id'] ?? '');
        $completion_note = trim($_POST['completion_note'] ?? '');

        try {
            $stmtCheck = $db->prepare("SELECT * FROM incidents WHERE id = ?");
            $stmtCheck->execute([$incident_id]);
            $inc = $stmtCheck->fetch();

            if (!$inc) {
                $_SESSION['flash_error'] = 'Không tìm thấy sự cố cần báo hoàn thành.';
            } elseif ($inc['status'] !== 'Đang thực hiện') {
                $_SESSION['flash_error'] = 'Chỉ sự cố đang ở trạng thái "Đang thực hiện" mới có thể báo hoàn thành.';
            } else {
                $stmtUp = $db->prepare("
                    UPDATE incidents 
                    SET status = 'Chờ xác nhận', completion_note = ? 
                    WHERE id = ?
                ");
                $stmtUp->execute([$completion_note, $incident_id]);

                // Gửi thông báo cho Quản lý kho
                addNotification(
                    'manager',
                    null,
                    $incident_id,
                    "Báo hoàn thành xử lý [$incident_id]",
                    "Nhân viên {$user['name']} đã thực hiện xong và báo hoàn thành sự cố $incident_id. Vui lòng kiểm tra và xác nhận."
                );

                $_SESSION['flash_success'] = "Đã gửi báo hoàn thành cho sự cố $incident_id! Trạng thái hiện tại: Chờ xác nhận.";
            }
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Lỗi khi cập nhật trạng thái: ' . $e->getMessage();
        }
        header('Location: /warehouse/pages/incidents/report.php');
        exit;
    }
}

// Lấy danh sách thông báo cho nhân viên
$notifications = [];
try {
    $notifStmt = $db->prepare("
        SELECT * FROM notifications 
        WHERE recipient_role = ? OR recipient_id = ?
        ORDER BY created_at DESC LIMIT 5
    ");
    $notifStmt->execute([$user['role'], $user['id']]);
    $notifications = $notifStmt->fetchAll();
} catch (Exception $e) {
    $notifications = [];
}

// Lấy danh sách sự cố của kho nhân viên phụ trách: sắp xếp theo ngày báo cáo giảm dần (mới nhất trước)
try {
    $stmtIncidents = $db->prepare("
        SELECT i.*, w.name AS warehouse_name, u.full_name AS reporter_name 
        FROM incidents i
        LEFT JOIN warehouses w ON i.warehouse_id = w.id
        LEFT JOIN users u ON i.reported_by = u.id
        WHERE i.warehouse_id = ?
        ORDER BY i.report_date DESC, i.created_at DESC, CAST(SUBSTRING(i.id, 3) AS UNSIGNED) DESC, i.id DESC
    ");
    $stmtIncidents->execute([$user['warehouse_id'] ?? 'KTP01']);
    $incidents = $stmtIncidents->fetchAll();
} catch (Exception $e) {
    $incidents = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Báo cáo sự cố — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
  <style>
    #reportTable th,
    #reportTable td {
      vertical-align: top;
      padding: 10px 10px;
    }
    #reportTable .badge-status {
      font-size: 11px;
      padding: 2px 8px;
      white-space: nowrap;
      display: inline-block;
    }
    #reportTable .report-actions-col {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
    }
    #reportTable .report-btn-compact {
      width: 112px;
      padding: 4px 8px;
      font-size: 11px;
      line-height: 1.25;
      justify-content: center;
    }
  </style>
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<?php $activePage = 'incident-report'; require __DIR__ . '/../../includes/sidebar.php'; ?>

<div id="overlay" onclick="closeSidebar()"></div>

<!-- ═══════════════ MAIN WRAPPER ═══════════════ -->
<div id="main-wrap">

  <!-- Topbar -->
  <?php renderTopbar([['label' => 'Báo cáo sự cố']]); ?>

  <!-- Main Content -->
  <main class="dashboard-main dashboard-main-wide">

    <div class="mb-3">
      <button type="button" class="btn-secondary btn-sm" onclick="window.history.length > 1 ? window.history.back() : (window.location.href='/warehouse/pages/dashboard.php')">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        Quay lại
      </button>
    </div>

    <!-- Thông báo Flash nếu có -->
    <?php if ($flash_success): ?>
      <div class="alert-box alert-success">
        <i class="fa-solid fa-circle-check mt-0.5 flex-shrink-0"></i>
        <span><?= htmlspecialchars($flash_success) ?></span>
      </div>
    <?php endif; ?>

    <?php if ($flash_error): ?>
      <div class="alert-box alert-danger">
        <i class="fa-solid fa-triangle-exclamation mt-0.5 flex-shrink-0"></i>
        <span><?= htmlspecialchars($flash_error) ?></span>
      </div>
    <?php endif; ?>

    <?php
      $countByStatus = [
          'Chờ duyệt' => 0,
          'Đang thực hiện' => 0,
          'Chờ xác nhận' => 0,
          'Hoàn thành' => 0,
      ];
      foreach ($incidents as $row) {
          if (isset($countByStatus[$row['status']])) {
              $countByStatus[$row['status']]++;
          }
      }
    ?>

    <!-- Bảng tổng hợp theo phong cách AMIS Kho hàng -->
    <section class="amis-panel">
      <!-- Tabs trạng thái -->
      <div class="amis-tabs" role="tablist">
        <button type="button" class="amis-tab active" data-tab="all" onclick="switchReportTab('all', this)">
          <span>Báo cáo sự cố</span>
          <span class="amis-tab-count"><?= count($incidents) ?></span>
        </button>
        <button type="button" class="amis-tab" data-tab="Chờ duyệt" onclick="switchReportTab('Chờ duyệt', this)">
          <span>Chờ duyệt</span>
          <span class="amis-tab-count"><?= $countByStatus['Chờ duyệt'] ?></span>
        </button>
        <button type="button" class="amis-tab" data-tab="Đang thực hiện" onclick="switchReportTab('Đang thực hiện', this)">
          <span>Đang thực hiện</span>
          <span class="amis-tab-count"><?= $countByStatus['Đang thực hiện'] ?></span>
        </button>
        <button type="button" class="amis-tab" data-tab="Chờ xác nhận" onclick="switchReportTab('Chờ xác nhận', this)">
          <span>Chờ xác nhận</span>
          <span class="amis-tab-count"><?= $countByStatus['Chờ xác nhận'] ?></span>
        </button>
        <button type="button" class="amis-tab" data-tab="Hoàn thành" onclick="switchReportTab('Hoàn thành', this)">
          <span>Hoàn thành</span>
          <span class="amis-tab-count"><?= $countByStatus['Hoàn thành'] ?></span>
        </button>
      </div>

      <!-- Thanh công cụ tìm kiếm, lọc & nút tạo mới -->
      <div class="amis-toolbar">
        <div class="amis-toolbar-left">
          <div class="amis-search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="reportSearchInput" class="amis-search-input" placeholder="Tìm kiếm mã, lô hàng..." oninput="filterReportTable()">
          </div>

          <select id="reportTypeFilter" class="amis-filter-select" onchange="filterReportTable()">
            <option value="all">Loại sự cố: Tất cả</option>
            <option value="Rò rỉ nước">Loại sự cố: Rò rỉ nước</option>
            <option value="Móp méo">Loại sự cố: Móp méo</option>
            <option value="Gần hết hạn">Loại sự cố: Gần hết hạn</option>
            <option value="Hết hạn">Loại sự cố: Hết hạn</option>
          </select>

          <button type="button" id="btnSortId" class="amis-filter-select inline-flex items-center gap-1.5" onclick="toggleIncidentSort('id')" title="Sắp xếp theo mã sự cố">
            <span>Mã sự cố</span>
            <i class="fa-solid fa-sort text-slate-400 text-[11px]"></i>
          </button>
          <button type="button" id="btnSortDate" class="amis-filter-select inline-flex items-center gap-1.5" style="border-color:#1565C0;color:#1565C0;font-weight:600;" onclick="toggleIncidentSort('date')" title="Sắp xếp theo ngày báo cáo">
            <span>Ngày báo cáo</span>
            <i class="fa-solid fa-arrow-down-wide-short text-[11px]"></i>
          </button>
        </div>

        <div class="amis-toolbar-right">
          <button type="button" onclick="openCreateModal()" class="btn-primary btn-sm" style="padding: 7px 14px; font-size: 13px;">
            <i class="fa-solid fa-plus text-xs"></i>
            Báo cáo sự cố
          </button>
          <button type="button" onclick="window.location.reload()" class="amis-icon-btn" title="Làm mới dữ liệu">
            <i class="fa-solid fa-rotate-right text-xs"></i>
          </button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="custom-table" id="reportTable">
          <thead>
            <tr>
              <th>Mã sự cố</th>
              <th>Ngày báo cáo</th>
              <th>Loại hàng</th>
              <th>Mã lô hàng – Tên lô hàng</th>
              <th>Kho xảy ra sự cố</th>
              <th>Tên sự cố</th>
              <th>Số lượng</th>
              <th>Hướng xử lý</th>
              <th>Trạng thái</th>
              <th class="text-center">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($incidents)): ?>
              <tr>
                <td colspan="10" class="text-center py-8 text-slate-500">
                  Chưa có sự cố nào được ghi nhận tại kho này.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($incidents as $inc): ?>
                <?php
                  $idNum = (int)preg_replace('/\D/', '', $inc['id']);
                  $timePart = !empty($inc['created_at']) ? date('H:i:s', strtotime($inc['created_at'])) : '00:00:00';
                  $reportTs = (int)strtotime(($inc['report_date'] ?? '1970-01-01') . ' ' . $timePart);
                ?>
                <tr data-status="<?= htmlspecialchars($inc['status']) ?>" data-type="<?= htmlspecialchars($inc['incident_name']) ?>" data-id-num="<?= $idNum ?>" data-report-ts="<?= $reportTs ?>">
                  <!-- Mã sự cố (Link xanh chủ đạo #1565C0 mở chi tiết) -->
                  <td class="whitespace-nowrap">
                    <button type="button"
                            onclick='openDetailModal(<?= json_encode($inc, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                            class="font-semibold text-[#1565C0] hover:underline">
                      <?= htmlspecialchars($inc['id']) ?>
                    </button>
                  </td>

                  <!-- Ngày báo cáo (giờ Việt Nam) -->
                  <td class="whitespace-nowrap">
                    <div class="text-[#DC2626] font-semibold"><?= date('d/m/Y', strtotime($inc['report_date'])) ?></div>
                    <?php if (!empty($inc['created_at'])): ?>
                      <div class="text-[11px] text-slate-400"><?= date('H:i', strtotime($inc['created_at'])) ?></div>
                    <?php endif; ?>
                  </td>

                  <!-- Loại hàng -->
                  <td class="whitespace-nowrap">
                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-medium <?= $inc['product_type'] === 'Thành phẩm' ? 'bg-blue-50 text-[#1565C0]' : 'bg-amber-50 text-[#B45309]' ?>">
                      <?= htmlspecialchars($inc['product_type']) ?>
                    </span>
                  </td>

                  <!-- Mã lô hàng – Tên lô hàng -->
                  <td class="min-w-[170px]">
                    <div class="font-semibold text-[#1E293B] whitespace-nowrap"><?= htmlspecialchars($inc['batch_code']) ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars($inc['batch_name']) ?></div>
                  </td>

                  <!-- Kho xảy ra sự cố -->
                  <td class="text-slate-700 whitespace-nowrap"><?= htmlspecialchars($inc['warehouse_name']) ?></td>

                  <!-- Tên sự cố: Rò rỉ nước, Gần hết hạn, Móp méo, Hết hạn -->
                  <td class="whitespace-nowrap">
                    <span class="font-medium text-[#1E293B]"><?= htmlspecialchars($inc['incident_name']) ?></span>
                  </td>

                  <!-- Số lượng ảnh hưởng -->
                  <td class="font-semibold text-[#DC2626] whitespace-nowrap">
                    <?= number_format($inc['affected_quantity']) ?> <?= htmlspecialchars($inc['unit']) ?>
                  </td>

                  <!-- Hướng xử lý -->
                  <td class="min-w-[170px] max-w-[240px]">
                    <?php if (!empty($inc['solution'])): ?>
                      <div class="font-medium text-[#1E293B] text-xs">
                        <?= htmlspecialchars($inc['solution']) ?>
                      </div>
                      <?php if (!empty($inc['solution_note'])): ?>
                        <div class="text-[11px] text-slate-500 italic mt-0.5"><?= htmlspecialchars($inc['solution_note']) ?></div>
                      <?php endif; ?>
                    <?php else: ?>
                      <span class="text-slate-400 italic text-xs">Chưa có hướng xử lý</span>
                    <?php endif; ?>
                  </td>

                  <!-- Trạng thái -->
                  <td class="whitespace-nowrap">
                    <?= renderStatusBadge($inc['status']) ?>
                  </td>

                  <!-- Thao tác -->
                  <td class="text-center whitespace-nowrap">
                    <div class="report-actions-col">
                      <?php if ($inc['status'] === 'Đang thực hiện'): ?>
                        <button type="button"
                                onclick='openCompleteModal(<?= json_encode($inc, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                class="btn-primary report-btn-compact inline-flex items-center gap-1">
                          <i class="fa-solid fa-check text-[10px]"></i>
                          Báo hoàn thành
                        </button>
                      <?php endif; ?>

                      <button type="button"
                              onclick='openDetailModal(<?= json_encode($inc, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                              class="btn-secondary report-btn-compact inline-flex items-center gap-1">
                        <i class="fa-regular fa-eye text-[10px]"></i>
                        Chi tiết
                      </button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Chân bảng thống kê giống AMIS -->
      <div class="amis-table-footer">
        <div>Tổng số: <strong id="reportVisibleCount" class="text-[#1E293B]"><?= count($incidents) ?></strong> sự cố</div>
        <div>Kho phụ trách: <strong class="text-[#1565C0]"><?= htmlspecialchars($user['warehouse_name']) ?></strong></div>
      </div>
    </section>

  </main>
</div>

<!-- ═══════════════ MODAL TẠO BÁO CÁO SỰ CỐ (BƯỚC 1) ═══════════════ -->
<div id="modalCreate" class="modal-overlay">
  <div class="modal-box">
    <div class="modal-box-header">
      <div class="modal-box-title">
        <i class="fa-solid fa-triangle-exclamation" style="color: #B91C1C;"></i>
        Tạo báo cáo sự cố mới
      </div>
      <button type="button" class="close-btn" onclick="closeCreateModal()">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <form method="POST" action="/warehouse/pages/incidents/report.php">
      <input type="hidden" name="action" value="create_incident">

      <div class="modal-box-body space-y-3">
        <!-- Thông tin kho & loại hàng -->
        <div class="grid grid-cols-2 gap-3 bg-gray-50 p-3 rounded border border-gray-200 text-xs">
          <div>
            <span class="text-gray-500 font-bold block">Kho xảy ra sự cố:</span>
            <span class="text-gray-800 font-bold"><?= htmlspecialchars($user['warehouse_name']) ?> (<?= htmlspecialchars($user['warehouse_id']) ?>)</span>
          </div>
          <div>
            <span class="text-gray-500 font-bold block">Loại hàng:</span>
            <span class="text-gray-800 font-bold">Thành phẩm</span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <!-- Mã lô hàng -->
          <div class="form-group">
            <label class="form-label">Mã lô hàng <span class="required">*</span></label>
            <input type="text" name="batch_code" class="form-control" placeholder="Ví dụ: Lo-TP-01, LO-NL-01" required>
          </div>

          <!-- Tên lô hàng -->
          <div class="form-group">
            <label class="form-label">Tên lô hàng <span class="required">*</span></label>
            <input type="text" name="batch_name" class="form-control" placeholder="Ví dụ: Sữa tiệt trùng 180ml" required>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <!-- Đơn vị tính -->
          <div class="form-group">
            <label class="form-label">Đơn vị tính <span class="required">*</span></label>
            <input type="text" name="unit" class="form-control" placeholder="Thùng, Hộp, Chai..." required>
          </div>

          <!-- Tên sự cố: Rò rỉ nước, Móp méo, Gần hết hạn, Hết hạn -->
          <div class="form-group">
            <label class="form-label">Tên sự cố <span class="required">*</span></label>
            <select name="incident_name" id="incident_name_select" class="form-control font-medium" required>
              <option value="">-- Chọn sự cố --</option>
              <option value="Rò rỉ nước">Rò rỉ nước</option>
              <option value="Móp méo">Móp méo</option>
              <option value="Gần hết hạn">Gần hết hạn</option>
              <option value="Hết hạn">Hết hạn</option>
            </select>
          </div>

          <!-- Số lượng bị ảnh hưởng -->
          <div class="form-group">
            <label class="form-label">Số lượng ảnh hưởng <span class="required">*</span></label>
            <input type="number" name="affected_quantity" min="1" class="form-control" placeholder="Số lượng" required>
          </div>
        </div>

        <!-- Mô tả sự cố -->
        <div class="form-group">
          <label class="form-label">Mô tả sự cố chi tiết</label>
          <textarea name="description" rows="3" class="form-control" placeholder="Mô tả hiện trạng sự cố tại kho (vị trí pallet, mức độ hư hại...)"></textarea>
        </div>
      </div>

      <div class="modal-box-footer">
        <button type="button" class="btn-secondary" onclick="closeCreateModal()">Hủy</button>
        <button type="submit" class="btn-primary">
          <i class="fa-solid fa-paper-plane text-xs"></i>
          Gửi báo cáo sự cố
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ═══════════════ MODAL BÁO HOÀN THÀNH (BƯỚC 5) ═══════════════ -->
<div id="modalComplete" class="modal-overlay">
  <div class="modal-box">
    <div class="modal-box-header">
      <div class="modal-box-title">
        <i class="fa-solid fa-circle-check" style="color: #16A34A;"></i>
        Báo cáo hoàn thành xử lý thực tế
      </div>
      <button type="button" class="close-btn" onclick="closeCompleteModal()">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <form method="POST" action="/warehouse/pages/incidents/report.php">
      <input type="hidden" name="action" value="report_complete">
      <input type="hidden" name="incident_id" id="complete_incident_id">

      <div class="modal-box-body space-y-3">
        <div class="p-3 bg-gray-50 border border-gray-200 rounded text-xs space-y-1">
          <div class="font-bold text-gray-800" id="complete_info_title">Mã sự cố: SC000</div>
          <div class="text-gray-600" id="complete_info_solution">Hướng xử lý đã được duyệt: ...</div>
        </div>

        <div class="form-group">
          <label class="form-label">Kết quả đã xử lý <span class="required">*</span></label>
          <textarea name="completion_note" rows="4" class="form-control" required></textarea>
        </div>

        <div class="p-3 bg-amber-50 border border-amber-200 rounded text-xs text-amber-800">
          <i class="fa-solid fa-circle-info mr-1"></i>
          Sau khi báo hoàn thành, sự cố sẽ chuyển sang trạng thái <strong>"Chờ xác nhận"</strong> và gửi tới Bộ phận quản lý kho để nghiệm thu kết quả.
        </div>
      </div>

      <div class="modal-box-footer">
        <button type="button" class="btn-secondary" onclick="closeCompleteModal()">Đóng</button>
        <button type="submit" class="btn-primary">
          <i class="fa-solid fa-check text-xs"></i>
          Xác nhận hoàn thành & Gửi quản lý
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ═══════════════ MODAL XEM CHI TIẾT SỰ CỐ ═══════════════ -->
<div id="modalDetail" class="modal-overlay">
  <div class="modal-box">
    <div class="modal-box-header">
      <div class="modal-box-title">
        <i class="fa-solid fa-circle-info" style="color: #B91C1C;"></i>
        Chi tiết sự cố: <span id="detail_id" class="ml-1 text-gray-800"></span>
      </div>
      <button type="button" class="close-btn" onclick="closeDetailModal()">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <div class="modal-box-body space-y-3 text-xs">
      <div class="grid grid-cols-2 gap-3 p-3 bg-gray-50 border border-gray-200 rounded">
        <div>
          <span class="text-gray-500 font-bold block">Ngày báo cáo:</span>
          <span id="detail_date" class="font-bold text-gray-800"></span>
        </div>
        <div>
          <span class="text-gray-500 font-bold block">Trạng thái:</span>
          <span id="detail_status"></span>
        </div>
        <div>
          <span class="text-gray-500 font-bold block">Kho xảy ra:</span>
          <span id="detail_warehouse" class="text-gray-800"></span>
        </div>
        <div>
          <span class="text-gray-500 font-bold block">Loại hàng:</span>
          <span id="detail_product_type" class="text-gray-800"></span>
        </div>
      </div>

      <div class="p-3 bg-gray-50 border border-gray-200 rounded space-y-1">
        <div><strong class="text-gray-600">Lô hàng:</strong> <span id="detail_batch" class="font-bold text-gray-900"></span></div>
        <div><strong class="text-gray-600">Sự cố:</strong> <span id="detail_incident" class="font-bold text-red-700"></span></div>
        <div><strong class="text-gray-600">Số lượng ảnh hưởng:</strong> <span id="detail_qty" class="font-bold text-gray-900"></span></div>
        <div><strong class="text-gray-600">Mô tả sự cố:</strong> <span id="detail_desc" class="text-gray-700"></span></div>
      </div>

      <div class="p-3 bg-blue-50 border border-blue-200 rounded space-y-1">
        <div class="font-bold text-blue-900">Hướng xử lý:</div>
        <div id="detail_solution" class="font-bold text-blue-800"></div>
        <div id="detail_solution_note" class="text-blue-700 italic"></div>
      </div>

      <div id="detail_completion_box" class="p-3 bg-emerald-50 border border-emerald-200 rounded space-y-1 hidden">
        <div class="font-bold text-emerald-900">Báo cáo hoàn thành thực tế:</div>
        <div id="detail_completion_note" class="text-emerald-800"></div>
      </div>

      <div id="detail_rejection_box" class="p-3 bg-amber-50 border border-amber-200 rounded space-y-1 hidden">
        <div class="font-bold text-amber-900">Lý do yêu cầu xử lý lại từ Quản lý:</div>
        <div id="detail_rejection_note" class="text-amber-800"></div>
      </div>
    </div>

    <div class="modal-box-footer">
      <button type="button" class="btn-secondary" onclick="closeDetailModal()">Đóng</button>
    </div>
  </div>
</div>

<script>
  // Dropdown người dùng & sidebar toggle
  const drop = document.getElementById('userDrop');
  function toggleDrop() {
    drop.style.display = drop.style.display === 'none' || drop.style.display === '' ? 'block' : 'none';
  }
  document.addEventListener('click', (e) => {
    if (!document.getElementById('userDropWrap').contains(e.target)) {
      drop.style.display = 'none';
    }
  });

  // Thông báo Dropdown
  const notifDrop = document.getElementById('notifDrop');
  function toggleNotifDrop() {
    if (notifDrop) {
      notifDrop.classList.toggle('hidden');
    }
  }
  document.addEventListener('click', (e) => {
    const notifWrap = document.getElementById('notifWrap');
    if (notifWrap && !notifWrap.contains(e.target)) {
      if (notifDrop) notifDrop.classList.add('hidden');
    }
  });

  function toggleSidebar() {
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('overlay');
    sb.classList.toggle('open');
    ov.style.display = sb.classList.contains('open') ? 'block' : 'none';
  }
  function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlay').style.display = 'none';
  }

  // Modal Tạo báo cáo
  function openCreateModal() {
    document.getElementById('modalCreate').classList.add('active');
  }
  function closeCreateModal() {
    document.getElementById('modalCreate').classList.remove('active');
  }

  // Modal Báo hoàn thành
  function openCompleteModal(inc) {
    document.getElementById('complete_incident_id').value = inc.id;
    document.getElementById('complete_info_title').textContent = 'Mã sự cố: ' + inc.id + ' — Lô hàng: ' + inc.batch_code + ' (' + inc.batch_name + ')';
    document.getElementById('complete_info_solution').textContent = 'Hướng xử lý: ' + (inc.solution || 'Chưa có');
    document.getElementById('modalComplete').classList.add('active');
  }
  function closeCompleteModal() {
    document.getElementById('modalComplete').classList.remove('active');
  }

  function formatDateVN(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length === 3) {
      return parts[2] + '/' + parts[1] + '/' + parts[0];
    }
    return dateStr;
  }

  // Modal Chi tiết
  function openDetailModal(inc) {
    document.getElementById('detail_id').textContent = inc.id;
    document.getElementById('detail_date').textContent = formatDateVN(inc.report_date);
    document.getElementById('detail_status').innerHTML = '<span class="font-bold">' + inc.status + '</span>';
    document.getElementById('detail_warehouse').textContent = inc.warehouse_name;
    document.getElementById('detail_product_type').textContent = inc.product_type;
    document.getElementById('detail_batch').textContent = inc.batch_code + ' - ' + inc.batch_name;
    document.getElementById('detail_incident').textContent = inc.incident_name;
    document.getElementById('detail_qty').textContent = Number(inc.affected_quantity).toLocaleString('vi-VN') + ' ' + inc.unit;
    document.getElementById('detail_desc').textContent = inc.description || 'Không có mô tả chi tiết';

    document.getElementById('detail_solution').textContent = inc.solution ? inc.solution : 'Chưa có hướng xử lý';
    document.getElementById('detail_solution_note').textContent = inc.solution_note ? ('Chỉ đạo: ' + inc.solution_note) : '';

    const compBox = document.getElementById('detail_completion_box');
    if (inc.completion_note) {
      compBox.classList.remove('hidden');
      document.getElementById('detail_completion_note').textContent = inc.completion_note;
    } else {
      compBox.classList.add('hidden');
    }

    const rejBox = document.getElementById('detail_rejection_box');
    if (inc.rejection_note) {
      rejBox.classList.remove('hidden');
      document.getElementById('detail_rejection_note').textContent = inc.rejection_note;
    } else {
      rejBox.classList.add('hidden');
    }

    document.getElementById('modalDetail').classList.add('active');
  }
  function closeDetailModal() {
    document.getElementById('modalDetail').classList.remove('active');
  }

  let currentReportTab = 'all';
  let currentIncidentSort = { field: 'date', dir: 'desc' };

  function updateSortButtonsUI() {
    const btnId = document.getElementById('btnSortId');
    const btnDate = document.getElementById('btnSortDate');
    if (!btnId || !btnDate) return;

    const resetBtn = (btn) => {
      btn.style.borderColor = '';
      btn.style.color = '';
      btn.style.fontWeight = '';
      const icon = btn.querySelector('i');
      if (icon) icon.className = 'fa-solid fa-sort text-slate-400 text-[11px]';
    };
    resetBtn(btnId);
    resetBtn(btnDate);

    const activeBtn = currentIncidentSort.field === 'id' ? btnId : btnDate;
    activeBtn.style.borderColor = '#1565C0';
    activeBtn.style.color = '#1565C0';
    activeBtn.style.fontWeight = '600';
    const activeIcon = activeBtn.querySelector('i');
    if (activeIcon) {
      activeIcon.className = currentIncidentSort.dir === 'asc'
        ? 'fa-solid fa-arrow-up-short-wide text-[11px]'
        : 'fa-solid fa-arrow-down-wide-short text-[11px]';
    }
  }

  function toggleIncidentSort(field) {
    if (currentIncidentSort.field === field) {
      currentIncidentSort.dir = currentIncidentSort.dir === 'asc' ? 'desc' : 'asc';
    } else {
      currentIncidentSort.field = field;
      currentIncidentSort.dir = field === 'id' ? 'asc' : 'desc';
    }
    updateSortButtonsUI();

    const tbody = document.querySelector('#reportTable tbody');
    if (!tbody) return;
    const rows = Array.from(tbody.querySelectorAll('tr[data-id-num]'));
    if (rows.length === 0) return;

    rows.sort((a, b) => {
      const idA = Number(a.dataset.idNum || 0);
      const idB = Number(b.dataset.idNum || 0);
      let cmp = 0;
      if (currentIncidentSort.field === 'id') {
        cmp = idA - idB;
      } else {
        const tsA = Number(a.dataset.reportTs || 0);
        const tsB = Number(b.dataset.reportTs || 0);
        cmp = tsA !== tsB ? (tsA - tsB) : (idA - idB);
      }
      return currentIncidentSort.dir === 'asc' ? cmp : -cmp;
    });

    rows.forEach((r) => tbody.appendChild(r));
  }
  function switchReportTab(status, btnEl) {
    currentReportTab = status;
    document.querySelectorAll('.amis-tab').forEach(function (t) {
      t.classList.remove('active');
    });
    if (btnEl) btnEl.classList.add('active');
    filterReportTable();
  }

  function filterReportTable() {
    const q = (document.getElementById('reportSearchInput')?.value || '').trim().toLowerCase();
    const typeVal = document.getElementById('reportTypeFilter')?.value || 'all';
    const rows = document.querySelectorAll('#reportTable tbody tr[data-status]');
    let visible = 0;

    rows.forEach(function (tr) {
      const rowStatus = tr.getAttribute('data-status') || '';
      const rowType = tr.getAttribute('data-type') || '';
      const rowText = (tr.textContent || '').toLowerCase();

      const matchTab = (currentReportTab === 'all' || rowStatus === currentReportTab);
      const matchType = (typeVal === 'all' || rowType === typeVal);
      const matchQuery = (!q || rowText.includes(q));

      if (matchTab && matchType && matchQuery) {
        tr.style.display = '';
        visible++;
      } else {
        tr.style.display = 'none';
      }
    });

    const countEl = document.getElementById('reportVisibleCount');
    if (countEl) countEl.textContent = visible;
  }
</script>
</body>
</html>
