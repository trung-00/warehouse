<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

// Phân quyền: Quản lý kho chỉ có chức năng xử lý sự cố, không có chức năng báo cáo sự cố
if (!isManager()) {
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

// Xử lý các thao tác POST của Quản lý kho
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // BƯỚC 2b: Quản lý kho chọn hướng xử lý và xác nhận
    // Trạng thái: Chuyển từ "Chờ duyệt" sang "Đang thực hiện"
    // Gửi thông báo cho Nhân viên kho
    if ($action === 'assign_solution') {
        $incident_id   = trim($_POST['incident_id'] ?? '');
        $solution      = trim($_POST['solution'] ?? '');
        $solution_note = trim($_POST['solution_note'] ?? '');

        if (empty($incident_id) || empty($solution)) {
            $_SESSION['flash_error'] = 'Vui lòng chọn hướng xử lý cho sự cố.';
        } else {
            try {
                $stmtCheck = $db->prepare("SELECT * FROM incidents WHERE id = ?");
                $stmtCheck->execute([$incident_id]);
                $inc = $stmtCheck->fetch();

                if (!$inc) {
                    $_SESSION['flash_error'] = 'Không tìm thấy sự cố cần xử lý.';
                } else {
                    $stmtUp = $db->prepare("
                        UPDATE incidents 
                        SET solution = ?, solution_note = ?, status = 'Đang thực hiện', resolved_by = ? 
                        WHERE id = ?
                    ");
                    $stmtUp->execute([$solution, $solution_note, $user['id'], $incident_id]);

                    // Bước 3: Gửi thông báo cho Nhân viên kho
                    addNotification(
                        'staff',
                        $inc['reported_by'],
                        $incident_id,
                        "Hướng xử lý sự cố [$incident_id]",
                        "Quản lý đã duyệt hướng xử lý: '{$solution}'. Vui lòng thực hiện xử lý ngoài thực tế và báo hoàn thành."
                    );

                    $_SESSION['flash_success'] = "Đã xác nhận hướng xử lý cho sự cố $incident_id! Trạng thái chuyển sang: Đang thực hiện.";
                }
            } catch (Exception $e) {
                $_SESSION['flash_error'] = 'Lỗi cập nhật hướng xử lý: ' . $e->getMessage();
            }
        }
        header('Location: /warehouse/pages/incidents/handle.php');
        exit;
    }

    // BƯỚC 7a: Nếu kết quả đạt yêu cầu, quản lý kho xác nhận hoàn thành
    // Trạng thái: Chuyển từ "Chờ xác nhận" sang "Hoàn thành"
    if ($action === 'confirm_completed') {
        $incident_id = trim($_POST['incident_id'] ?? '');

        try {
            $stmtCheck = $db->prepare("SELECT * FROM incidents WHERE id = ?");
            $stmtCheck->execute([$incident_id]);
            $inc = $stmtCheck->fetch();

            if ($inc && $inc['status'] === 'Chờ xác nhận') {
                $stmtUp = $db->prepare("UPDATE incidents SET status = 'Hoàn thành' WHERE id = ?");
                $stmtUp->execute([$incident_id]);

                // Thông báo cho nhân viên
                addNotification(
                    'staff',
                    $inc['reported_by'],
                    $incident_id,
                    "Nghiệm thu hoàn thành [$incident_id]",
                    "Quản lý đã kiểm tra và xác nhận hoàn thành sự cố $incident_id. Cảm ơn bạn!"
                );

                $_SESSION['flash_success'] = "Đã nghiệm thu và xác nhận hoàn thành sự cố $incident_id thành công!";
            } else {
                $_SESSION['flash_error'] = 'Sự cố không ở trạng thái Chờ xác nhận hoặc không tồn tại.';
            }
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Lỗi hệ thống: ' . $e->getMessage();
        }
        header('Location: /warehouse/pages/incidents/handle.php');
        exit;
    }

    // BƯỚC 7b: Nếu kết quả chưa đạt yêu cầu, quản lý kho yêu cầu nhân viên xử lý lại
    // Trạng thái: Chuyển lại về "Đang thực hiện"
    if ($action === 'request_rework') {
        $incident_id    = trim($_POST['incident_id'] ?? '');
        $rejection_note = trim($_POST['rejection_note'] ?? '');

        if (empty($rejection_note)) {
            $_SESSION['flash_error'] = 'Vui lòng nhập lý do chưa đạt và yêu cầu xử lý lại.';
        } else {
            try {
                $stmtCheck = $db->prepare("SELECT * FROM incidents WHERE id = ?");
                $stmtCheck->execute([$incident_id]);
                $inc = $stmtCheck->fetch();

                if ($inc && $inc['status'] === 'Chờ xác nhận') {
                    $stmtUp = $db->prepare("
                        UPDATE incidents 
                        SET status = 'Đang thực hiện', rejection_note = ? 
                        WHERE id = ?
                    ");
                    $stmtUp->execute([$rejection_note, $incident_id]);

                    // Gửi thông báo cho nhân viên
                    addNotification(
                        'staff',
                        $inc['reported_by'],
                        $incident_id,
                        "Yêu cầu xử lý lại sự cố [$incident_id]",
                        "Quản lý chưa nghiệm thu sự cố $incident_id. Lý do: {$rejection_note}. Vui lòng xử lý lại."
                    );

                    $_SESSION['flash_success'] = "Đã gửi yêu cầu xử lý lại tới nhân viên quản lý kho cho sự cố $incident_id!";
                } else {
                    $_SESSION['flash_error'] = 'Sự cố không hợp lệ để yêu cầu xử lý lại.';
                }
            } catch (Exception $e) {
                $_SESSION['flash_error'] = 'Lỗi hệ thống: ' . $e->getMessage();
            }
        }
        header('Location: /warehouse/pages/incidents/handle.php');
        exit;
    }
}

// Lấy danh sách thông báo mới nhất cho Quản lý kho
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

// Lấy danh sách các nhóm sự cố: sắp xếp theo ngày báo cáo giảm dần (mới nhất trước)
try {
    // 1. Chờ duyệt (cần chọn hướng xử lý) - Sự cố vừa được báo cáo xuất hiện ở dòng đầu tiên
    $stmtWaiting = $db->query("
        SELECT i.*, w.name AS warehouse_name, u.full_name AS reporter_name 
        FROM incidents i
        LEFT JOIN warehouses w ON i.warehouse_id = w.id
        LEFT JOIN users u ON i.reported_by = u.id
        WHERE i.status = 'Chờ duyệt'
        ORDER BY i.report_date DESC, i.created_at DESC, CAST(SUBSTRING(i.id, 3) AS UNSIGNED) DESC, i.id DESC
    ");
    $waitingIncidents = $stmtWaiting->fetchAll();

    // 2. Chờ xác nhận (cần kiểm tra kết quả hoàn thành của nhân viên)
    $stmtConfirm = $db->query("
        SELECT i.*, w.name AS warehouse_name, u.full_name AS reporter_name 
        FROM incidents i
        LEFT JOIN warehouses w ON i.warehouse_id = w.id
        LEFT JOIN users u ON i.reported_by = u.id
        WHERE i.status = 'Chờ xác nhận'
        ORDER BY i.report_date DESC, i.updated_at DESC, i.id DESC
    ");
    $confirmIncidents = $stmtConfirm->fetchAll();

    // 3. Toàn bộ danh sách sự cố - Sắp xếp theo ngày báo cáo giảm dần (mới nhất trước)
    $stmtAll = $db->query("
        SELECT i.*, w.name AS warehouse_name, u.full_name AS reporter_name 
        FROM incidents i
        LEFT JOIN warehouses w ON i.warehouse_id = w.id
        LEFT JOIN users u ON i.reported_by = u.id
        ORDER BY i.report_date DESC, i.created_at DESC, CAST(SUBSTRING(i.id, 3) AS UNSIGNED) DESC, i.id DESC
    ");
    $allIncidents = $stmtAll->fetchAll();
} catch (Exception $e) {
    $waitingIncidents = [];
    $confirmIncidents = [];
    $allIncidents = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Xử lý sự cố — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<?php $activePage = 'incident-handle'; require __DIR__ . '/../../includes/sidebar.php'; ?>

<div id="overlay" onclick="closeSidebar()"></div>

<!-- ═══════════════ MAIN WRAPPER ═══════════════ -->
<div id="main-wrap">

  <!-- Topbar -->
  <?php renderTopbar([['label' => 'Xử lý sự cố']], 'Toàn hệ thống (Quản lý)'); ?>

  <!-- Main Content -->
  <main class="dashboard-main dashboard-main-wide">

    <div class="mb-3">
      <button type="button" class="btn-secondary btn-sm" onclick="window.history.length > 1 ? window.history.back() : (window.location.href='/warehouse/pages/dashboard.php')">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        Quay lại
      </button>
    </div>

    <!-- Flash message -->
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

    <!-- Bảng quản lý & xử lý sự cố theo phong cách AMIS Kho hàng -->
    <section class="amis-panel">
      <!-- Tabs điều hướng -->
      <div class="amis-tabs" role="tablist">
        <button type="button" class="amis-tab active" data-pane="pane-waiting" data-count="<?= count($waitingIncidents) ?>" onclick="switchHandleTab('pane-waiting', this)">
          <span>Chờ duyệt hướng xử lý</span>
          <span class="amis-tab-count"><?= count($waitingIncidents) ?></span>
        </button>
        <button type="button" class="amis-tab" data-pane="pane-confirm" data-count="<?= count($confirmIncidents) ?>" onclick="switchHandleTab('pane-confirm', this)">
          <span>Chờ nghiệm thu</span>
          <span class="amis-tab-count"><?= count($confirmIncidents) ?></span>
        </button>
        <button type="button" class="amis-tab" data-pane="pane-all" data-count="<?= count($allIncidents) ?>" onclick="switchHandleTab('pane-all', this)">
          <span>Toàn bộ sự cố</span>
          <span class="amis-tab-count"><?= count($allIncidents) ?></span>
        </button>
      </div>

      <!-- Thanh tìm kiếm & bộ lọc -->
      <div class="amis-toolbar">
        <div class="amis-toolbar-left">
          <div class="amis-search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="handleSearchInput" class="amis-search-input" placeholder="Tìm kiếm mã, kho, lô hàng..." oninput="filterHandleTables()">
          </div>

          <select id="handleTypeFilter" class="amis-filter-select" onchange="filterHandleTables()">
            <option value="all">Loại sự cố: Tất cả</option>
            <option value="Rò rỉ nước">Loại sự cố: Rò rỉ nước</option>
            <option value="Móp méo">Loại sự cố: Móp méo</option>
            <option value="Gần hết hạn">Loại sự cố: Gần hết hạn</option>
            <option value="Hết hạn">Loại sự cố: Hết hạn</option>
          </select>

          <button type="button" id="btnHandleSortId" class="amis-filter-select inline-flex items-center gap-1.5" onclick="toggleHandleSort('id')" title="Sắp xếp theo mã sự cố">
            <span>Mã sự cố</span>
            <i class="fa-solid fa-sort text-slate-400 text-[11px]"></i>
          </button>
          <button type="button" id="btnHandleSortDate" class="amis-filter-select inline-flex items-center gap-1.5" style="border-color:#1565C0;color:#1565C0;font-weight:600;" onclick="toggleHandleSort('date')" title="Sắp xếp theo ngày báo cáo">
            <span>Ngày báo cáo</span>
            <i class="fa-solid fa-arrow-down-wide-short text-[11px]"></i>
          </button>
        </div>

        <div class="amis-toolbar-right">
          <span class="hidden sm:inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-full bg-amber-50 text-[#B45309] border border-[#F59E0B]/30 font-medium">
            Chờ duyệt: <strong><?= count($waitingIncidents) ?></strong>
          </span>
          <span class="hidden sm:inline-flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-full bg-blue-50 text-[#1565C0] border border-[#1565C0]/20 font-medium">
            Chờ nghiệm thu: <strong><?= count($confirmIncidents) ?></strong>
          </span>
          <button type="button" onclick="window.location.reload()" class="amis-icon-btn" title="Làm mới dữ liệu">
            <i class="fa-solid fa-rotate-right text-xs"></i>
          </button>
        </div>
      </div>

      <!-- TAB 1: CHỜ DUYỆT HƯỚNG XỬ LÝ -->
      <div id="pane-waiting" class="amis-tab-pane overflow-x-auto">
        <table class="custom-table">
          <thead>
            <tr>
              <th>Mã sự cố</th>
              <th>Ngày báo cáo</th>
              <th>Kho xảy ra</th>
              <th>Mã - Tên lô hàng</th>
              <th>Tên sự cố</th>
              <th>Số lượng</th>
              <th>Mô tả sự cố</th>
              <th class="text-center" style="min-width: 280px;">Hướng xử lý theo quy định</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($waitingIncidents)): ?>
              <tr>
                <td colspan="8" class="text-center py-8 text-slate-500">
                  <i class="fa-solid fa-circle-check text-[#16A34A] mr-1"></i>
                  Hiện không có sự cố nào đang chờ duyệt hướng xử lý.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($waitingIncidents as $inc): 
                $solutions = getIncidentSolutions($inc['incident_name']);
                $idNum = (int)preg_replace('/\D/', '', $inc['id']);
                $timePart = !empty($inc['created_at']) ? date('H:i:s', strtotime($inc['created_at'])) : '00:00:00';
                $reportTs = (int)strtotime(($inc['report_date'] ?? '1970-01-01') . ' ' . $timePart);
              ?>
                <tr data-type="<?= htmlspecialchars($inc['incident_name']) ?>" data-id-num="<?= $idNum ?>" data-report-ts="<?= $reportTs ?>">
                  <td class="font-semibold text-[#1565C0]"><?= htmlspecialchars($inc['id']) ?></td>

                  <td class="whitespace-nowrap">
                    <div class="text-[#DC2626] font-semibold"><?= date('d/m/Y', strtotime($inc['report_date'])) ?></div>
                    <?php if (!empty($inc['created_at'])): ?>
                      <div class="text-[11px] text-slate-400"><?= date('H:i', strtotime($inc['created_at'])) ?></div>
                    <?php endif; ?>
                  </td>

                  <td class="font-medium text-[#1E293B]"><?= htmlspecialchars($inc['warehouse_name']) ?></td>

                  <td>
                    <div class="font-semibold text-[#1E293B]"><?= htmlspecialchars($inc['batch_code']) ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars($inc['batch_name']) ?></div>
                  </td>

                  <td>
                    <span class="font-semibold text-[#DC2626]"><?= htmlspecialchars($inc['incident_name']) ?></span>
                  </td>

                  <td class="font-semibold text-[#1E293B] whitespace-nowrap">
                    <?= number_format($inc['affected_quantity']) ?> <?= htmlspecialchars($inc['unit']) ?>
                  </td>

                  <td class="text-xs text-slate-600 max-w-xs">
                    <?= htmlspecialchars($inc['description']) ?>
                  </td>

                  <td class="text-center bg-slate-50/70 p-2.5">
                    <form method="POST" action="/warehouse/pages/incidents/handle.php" class="space-y-2 text-left">
                      <input type="hidden" name="action" value="assign_solution">
                      <input type="hidden" name="incident_id" value="<?= htmlspecialchars($inc['id']) ?>">

                      <div>
                        <select name="solution" class="form-control text-xs font-medium" required>
                          <option value="">-- Chọn hướng xử lý --</option>
                          <?php foreach ($solutions as $sol): ?>
                            <option value="<?= htmlspecialchars($sol) ?>" <?= ($inc['solution'] === $sol) ? 'selected' : '' ?>><?= htmlspecialchars($sol) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>

                      <div class="flex items-center gap-1.5">
                        <input type="text" name="solution_note" class="form-control text-xs py-1" placeholder="Ghi chú chỉ đạo (nếu có)">
                        <button type="submit" class="btn-primary btn-sm whitespace-nowrap" title="Xác nhận hướng xử lý và chuyển trạng thái Đang thực hiện">
                          <i class="fa-solid fa-check text-xs"></i>
                          Xác nhận
                        </button>
                      </div>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- TAB 2: CHỜ NGHIỆM THU -->
      <div id="pane-confirm" class="amis-tab-pane overflow-x-auto hidden">
        <table class="custom-table">
          <thead>
            <tr>
              <th>Mã sự cố</th>
              <th>Kho & Người báo</th>
              <th>Lô hàng</th>
              <th>Sự cố & Hướng xử lý đã duyệt</th>
              <th>Kết quả xử lý thực tế</th>
              <th class="text-center" style="min-width: 220px;">Kiểm tra nghiệm thu</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($confirmIncidents)): ?>
              <tr>
                <td colspan="6" class="text-center py-8 text-slate-500">
                  Không có sự cố nào đang chờ nghiệm thu.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($confirmIncidents as $inc): ?>
                <?php
                  $idNum = (int)preg_replace('/\D/', '', $inc['id']);
                  $timePart = !empty($inc['created_at']) ? date('H:i:s', strtotime($inc['created_at'])) : '00:00:00';
                  $reportTs = (int)strtotime(($inc['report_date'] ?? '1970-01-01') . ' ' . $timePart);
                ?>
                <tr data-type="<?= htmlspecialchars($inc['incident_name']) ?>" data-id-num="<?= $idNum ?>" data-report-ts="<?= $reportTs ?>">
                  <td class="font-semibold text-[#1565C0]"><?= htmlspecialchars($inc['id']) ?></td>
                  <td>
                    <div class="font-medium text-[#1E293B]"><?= htmlspecialchars($inc['warehouse_name']) ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars($inc['reporter_name']) ?></div>
                  </td>
                  <td>
                    <div class="font-semibold text-[#1E293B]"><?= htmlspecialchars($inc['batch_code']) ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars($inc['batch_name']) ?></div>
                  </td>
                  <td>
                    <div class="font-semibold text-[#DC2626]"><?= htmlspecialchars($inc['incident_name']) ?></div>
                    <div class="text-xs text-slate-700 font-medium mt-0.5">
                      <?= htmlspecialchars($inc['solution']) ?>
                    </div>
                  </td>
                  <td class="max-w-xs">
                    <div class="p-2 bg-emerald-50 border border-[#16A34A]/25 rounded-md text-xs text-[#16A34A] font-medium">
                      <?= htmlspecialchars($inc['completion_note'] ?: 'Đã xử lý xong ngoài thực tế') ?>
                    </div>
                  </td>
                  <td class="text-center whitespace-nowrap">
                    <form method="POST" action="/warehouse/pages/incidents/handle.php" class="inline-block mr-1">
                      <input type="hidden" name="action" value="confirm_completed">
                      <input type="hidden" name="incident_id" value="<?= htmlspecialchars($inc['id']) ?>">
                      <button type="submit" class="btn-success btn-sm inline-flex items-center gap-1" onclick="return confirm('Bạn xác nhận kết quả xử lý đạt yêu cầu và chuyển sang Hoàn thành?');">
                        <i class="fa-solid fa-circle-check text-xs"></i>
                        Đạt (Hoàn thành)
                      </button>
                    </form>

                    <button type="button" 
                            onclick='openReworkModal(<?= json_encode($inc, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                            class="btn-warning btn-sm inline-flex items-center gap-1">
                      <i class="fa-solid fa-rotate-left text-xs"></i>
                      Chưa đạt (Làm lại)
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- TAB 3: TOÀN BỘ SỰ CỐ -->
      <div id="pane-all" class="amis-tab-pane overflow-x-auto hidden">
        <table class="custom-table">
          <thead>
            <tr>
              <th>Mã sự cố</th>
              <th>Ngày báo cáo</th>
              <th>Loại hàng</th>
              <th>Mã - Tên lô hàng</th>
              <th>Kho xảy ra</th>
              <th>Tên sự cố</th>
              <th>Số lượng</th>
              <th>Hướng xử lý</th>
              <th>Trạng thái</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($allIncidents)): ?>
              <tr>
                <td colspan="9" class="text-center py-8 text-slate-500">Chưa có sự cố nào.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($allIncidents as $inc): ?>
                <?php
                  $idNum = (int)preg_replace('/\D/', '', $inc['id']);
                  $timePart = !empty($inc['created_at']) ? date('H:i:s', strtotime($inc['created_at'])) : '00:00:00';
                  $reportTs = (int)strtotime(($inc['report_date'] ?? '1970-01-01') . ' ' . $timePart);
                ?>
                <tr data-type="<?= htmlspecialchars($inc['incident_name']) ?>" data-id-num="<?= $idNum ?>" data-report-ts="<?= $reportTs ?>">
                  <td class="font-semibold text-[#1565C0]"><?= htmlspecialchars($inc['id']) ?></td>
                  <td class="whitespace-nowrap">
                    <div class="text-[#DC2626] font-semibold"><?= date('d/m/Y', strtotime($inc['report_date'])) ?></div>
                    <?php if (!empty($inc['created_at'])): ?>
                      <div class="text-[11px] text-slate-400"><?= date('H:i', strtotime($inc['created_at'])) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium <?= $inc['product_type'] === 'Thành phẩm' ? 'bg-blue-50 text-[#1565C0]' : 'bg-amber-50 text-[#B45309]' ?>">
                      <?= htmlspecialchars($inc['product_type']) ?>
                    </span>
                  </td>
                  <td>
                    <div class="font-semibold text-[#1E293B]"><?= htmlspecialchars($inc['batch_code']) ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars($inc['batch_name']) ?></div>
                  </td>
                  <td class="font-medium text-slate-700"><?= htmlspecialchars($inc['warehouse_name']) ?></td>
                  <td><span class="font-medium text-[#1E293B]"><?= htmlspecialchars($inc['incident_name']) ?></span></td>
                  <td class="font-semibold text-[#DC2626] whitespace-nowrap"><?= number_format($inc['affected_quantity']) ?> <?= htmlspecialchars($inc['unit']) ?></td>
                  <td class="max-w-xs">
                    <?php if (!empty($inc['solution'])): ?>
                      <div class="font-medium text-[#1E293B] text-xs"><?= htmlspecialchars($inc['solution']) ?></div>
                    <?php else: ?>
                      <span class="text-slate-400 italic text-xs">Chưa có hướng xử lý</span>
                    <?php endif; ?>
                  </td>
                  <td><?= renderStatusBadge($inc['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Chân bảng thống kê giống AMIS -->
      <div class="amis-table-footer">
        <div>Tổng số: <strong id="handleVisibleCount" class="text-[#1E293B]"><?= count($waitingIncidents) ?></strong> sự cố</div>
        <div>Sắp xếp: <strong class="text-[#1565C0]">Mới nhất trước (Giờ Việt Nam)</strong></div>
      </div>
    </section>

  </main>
</div>

<!-- ═══════════════ MODAL YÊU CẦU XỬ LÝ LẠI (BƯỚC 7b) ═══════════════ -->
<div id="modalRework" class="modal-overlay">
  <div class="modal-box">
    <div class="modal-box-header">
      <div class="modal-box-title">
        <i class="fa-solid fa-triangle-exclamation" style="color: #D97706;"></i>
        Yêu cầu nhân viên quản lý kho xử lý lại
      </div>
      <button type="button" class="close-btn" onclick="closeReworkModal()">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <form method="POST" action="/warehouse/pages/incidents/handle.php">
      <input type="hidden" name="action" value="request_rework">
      <input type="hidden" name="incident_id" id="rework_incident_id">

      <div class="modal-box-body space-y-3">
        <div class="p-3 bg-gray-50 border border-gray-200 rounded text-xs space-y-1">
          <div class="font-bold text-gray-800" id="rework_title">Mã sự cố: SC000</div>
          <div class="text-gray-600" id="rework_solution">Hướng xử lý: ...</div>
        </div>

        <div class="form-group">
          <label class="form-label">Lý do chưa đạt yêu cầu & Hướng dẫn làm lại <span class="required">*</span></label>
          <textarea name="rejection_note" rows="4" class="form-control" placeholder="Nhập lý do chưa đạt để nhân viên quản lý kho thực hiện lại (Ví dụ: Chưa dán nhãn phân loại, số lượng cách ly chưa đủ so với số lượng báo cáo...)" required></textarea>
        </div>

        <div class="p-3 bg-amber-50 border border-amber-200 rounded text-xs text-amber-800">
          <i class="fa-solid fa-circle-info mr-1"></i>
          Khi gửi yêu cầu này, sự cố sẽ chuyển trạng thái trở lại <strong>"Đang thực hiện"</strong> và hệ thống sẽ gửi thông báo hướng dẫn cho nhân viên quản lý kho phụ trách.
        </div>
      </div>

      <div class="modal-box-footer">
        <button type="button" class="btn-secondary" onclick="closeReworkModal()">Hủy</button>
        <button type="submit" class="btn-warning">
          <i class="fa-solid fa-rotate-left text-xs"></i>
          Gửi yêu cầu làm lại
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  const drop = document.getElementById('userDrop');
  function toggleDrop() {
    drop.style.display = drop.style.display === 'none' || drop.style.display === '' ? 'block' : 'none';
  }
  document.addEventListener('click', (e) => {
    if (!document.getElementById('userDropWrap').contains(e.target)) {
      drop.style.display = 'none';
    }
  });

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

  function openReworkModal(inc) {
    document.getElementById('rework_incident_id').value = inc.id;
    document.getElementById('rework_title').textContent = 'Mã sự cố: ' + inc.id + ' — Lô hàng: ' + inc.batch_code + ' (' + inc.batch_name + ')';
    document.getElementById('rework_solution').textContent = 'Hướng xử lý: ' + (inc.solution || 'Chưa có');
    document.getElementById('modalRework').classList.add('active');
  }
  function closeReworkModal() {
    document.getElementById('modalRework').classList.remove('active');
  }

  let activeHandlePane = 'pane-waiting';
  function switchHandleTab(paneId, btnEl) {
    activeHandlePane = paneId;
    document.querySelectorAll('.amis-tab').forEach(function (t) {
      t.classList.remove('active');
    });
    if (btnEl) btnEl.classList.add('active');

    document.querySelectorAll('.amis-tab-pane').forEach(function (p) {
      if (p.id === paneId) {
        p.classList.remove('hidden');
      } else {
        p.classList.add('hidden');
      }
    });
    filterHandleTables();
  }

  let currentHandleSort = { field: 'date', dir: 'desc' };

  function toggleHandleSort(field) {
    if (currentHandleSort.field === field) {
      currentHandleSort.dir = currentHandleSort.dir === 'asc' ? 'desc' : 'asc';
    } else {
      currentHandleSort.field = field;
      currentHandleSort.dir = field === 'id' ? 'asc' : 'desc';
    }

    const btnId = document.getElementById('btnHandleSortId');
    const btnDate = document.getElementById('btnHandleSortDate');
    [btnId, btnDate].forEach((b) => {
      if (!b) return;
      b.style.borderColor = '';
      b.style.color = '';
      b.style.fontWeight = '';
      const i = b.querySelector('i');
      if (i) i.className = 'fa-solid fa-sort text-slate-400 text-[11px]';
    });
    const activeBtn = currentHandleSort.field === 'id' ? btnId : btnDate;
    if (activeBtn) {
      activeBtn.style.borderColor = '#1565C0';
      activeBtn.style.color = '#1565C0';
      activeBtn.style.fontWeight = '600';
      const icon = activeBtn.querySelector('i');
      if (icon) {
        icon.className = currentHandleSort.dir === 'asc'
          ? 'fa-solid fa-arrow-up-short-wide text-[11px]'
          : 'fa-solid fa-arrow-down-wide-short text-[11px]';
      }
    }

    document.querySelectorAll('.amis-tab-pane tbody').forEach((tbody) => {
      const rows = Array.from(tbody.querySelectorAll('tr[data-id-num]'));
      if (rows.length === 0) return;
      rows.sort((a, b) => {
        const idA = Number(a.dataset.idNum || 0);
        const idB = Number(b.dataset.idNum || 0);
        let cmp = 0;
        if (currentHandleSort.field === 'id') {
          cmp = idA - idB;
        } else {
          const tsA = Number(a.dataset.reportTs || 0);
          const tsB = Number(b.dataset.reportTs || 0);
          cmp = tsA !== tsB ? (tsA - tsB) : (idA - idB);
        }
        return currentHandleSort.dir === 'asc' ? cmp : -cmp;
      });
      rows.forEach((r) => tbody.appendChild(r));
    });
  }

  function filterHandleTables() {
    const q = (document.getElementById('handleSearchInput')?.value || '').trim().toLowerCase();
    const typeVal = document.getElementById('handleTypeFilter')?.value || 'all';
    const activePaneEl = document.getElementById(activeHandlePane);
    if (!activePaneEl) return;

    const rows = activePaneEl.querySelectorAll('tbody tr[data-type]');
    let visible = 0;

    rows.forEach(function (tr) {
      const rowType = tr.getAttribute('data-type') || '';
      const rowText = (tr.textContent || '').toLowerCase();
      const matchType = (typeVal === 'all' || rowType === typeVal);
      const matchQuery = (!q || rowText.includes(q));

      if (matchType && matchQuery) {
        tr.style.display = '';
        visible++;
      } else {
        tr.style.display = 'none';
      }
    });

    const countEl = document.getElementById('handleVisibleCount');
    if (countEl) countEl.textContent = visible;
  }
</script>
</body>
</html>
