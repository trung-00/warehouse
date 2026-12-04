<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/dashboard_data.php';
// Yêu cầu đăng nhập trước khi đọc dữ liệu trang tổng quan.
requireLogin();
$user = getCurrentUser();
$initials = getUserInitials($user['name']);
$unreadCount = getUnreadNotificationCount($user['role'], $user['id']);

// Lấy danh sách thông báo mới nhất cho user
$notifications = [];
$cards = [
    'low_stock'           => [],
    'over_stock'          => [],
    'expiring_soon'       => [],
    'expired'             => [],
    'assigned_warehouses' => [],
];
$asOfTime = date('H:i');
$managedWarehouses = [];

// Nạp thông báo và dữ liệu cho các thẻ thống kê theo phạm vi tài khoản.
try {
    $db = getDB();
    $notifStmt = $db->prepare("
        SELECT * FROM notifications 
        WHERE recipient_role = ? OR recipient_id = ?
        ORDER BY created_at DESC LIMIT 5
    ");
    $notifStmt->execute([$user['role'], $user['id']]);
    $notifications = $notifStmt->fetchAll();

    $cards = getAllDashboardCards($db, $user);
    if ($user['role'] === 'manager') {
        $managedWarehouses = getManagedWarehousesList($db);
    }
} catch (Exception $e) {
    $notifications = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trang chủ — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<?php $activePage = 'dashboard'; require __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Màn mờ mobile khi mở menu -->
<div id="overlay" onclick="closeSidebar()"></div>

<!-- ═══════════════ MAIN WRAPPER ═══════════════ -->
<div id="main-wrap">

  <!-- Thanh topbar -->
  <?php renderTopbar([['label' => 'Trang chủ']]); ?>

  <!-- ─── Nội dung chính: Dashboard 5 thẻ ─── -->
  <main class="dashboard-main dashboard-main-wide">

    <div class="flex flex-wrap items-center justify-between gap-3 mb-3.5">
      <h1 class="dash-section-title" style="margin-bottom: 0;">Tổng quan</h1>
      <?php if ($user['role'] === 'manager' && !empty($managedWarehouses)): ?>
      <div class="flex items-center gap-2">
        <label for="dashboardWarehouseFilter" class="text-xs font-semibold text-slate-600">Lọc theo kho:</label>
        <select id="dashboardWarehouseFilter" class="amis-filter-select" onchange="onDashboardWarehouseChange()">
          <option value="all">Tất cả kho (<?= count($managedWarehouses) ?> kho)</option>
          <?php foreach ($managedWarehouses as $wh): ?>
            <option value="<?= htmlspecialchars($wh['id']) ?>">
              <?= htmlspecialchars($wh['id'] . ' - ' . $wh['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
    </div>

    <!-- 4 thẻ đầu tiên: 2 cột × 2 hàng -->
    <section class="dash-cards-grid">

      <!-- Thẻ 1: Tồn kho dưới mức tối thiểu -->
      <article class="dash-card" data-card="low_stock">
        <div class="dash-card-header">
          <h2 class="dash-card-title">Tồn kho dưới mức tối thiểu</h2>
          <button type="button" class="dash-icon-reload" title="Tải lại" onclick="reloadDashboardCard('low_stock')">
            <i class="fa-solid fa-rotate-right"></i>
          </button>
        </div>
        <div class="dash-card-body">
          <table class="dash-table">
            <thead>
              <tr>
                <th>Tên hàng hóa</th>
                <th>Loại hàng hóa</th>
                <th>Kho</th>
                <th class="col-num">Số lượng tồn</th>
                <th class="col-num">Số lượng tồn tối thiểu</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($cards['low_stock'])): ?>
              <tr>
                <td colspan="5" class="dash-empty-row">Không có mặt hàng nào dưới mức tồn tối thiểu.</td>
              </tr>
              <?php else: ?>
                <?php foreach (array_slice($cards['low_stock'], 0, 5) as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['TenHangHoa']) ?></td>
                  <td><?= htmlspecialchars($row['LoaiHang']) ?></td>
                  <td><?= htmlspecialchars($row['TenKho']) ?></td>
                  <td class="col-num dash-num-danger"><?= number_format((int)$row['SoLuongTon']) ?></td>
                  <td class="col-num dash-num-danger"><?= number_format((int)$row['TonToiThieu']) ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="dash-card-footer">
          <div class="dash-footer-left">
            <span>Số liệu tính đến: <span class="dash-updated-time"><?= htmlspecialchars($asOfTime) ?></span></span>
            <button type="button" class="dash-text-reload" onclick="reloadDashboardCard('low_stock')">Tải lại</button>
          </div>
          <button type="button" class="dash-toggle-btn<?= count($cards['low_stock']) > 5 ? '' : ' hidden' ?>" onclick="toggleCardExpand('low_stock')">
            Xem thêm (<?= max(0, count($cards['low_stock']) - 5) ?>)
          </button>
        </div>
      </article>

      <!-- Thẻ 2: Tồn kho vượt mức tối đa -->
      <article class="dash-card" data-card="over_stock">
        <div class="dash-card-header">
          <h2 class="dash-card-title">Tồn kho vượt mức tối đa</h2>
          <button type="button" class="dash-icon-reload" title="Tải lại" onclick="reloadDashboardCard('over_stock')">
            <i class="fa-solid fa-rotate-right"></i>
          </button>
        </div>
        <div class="dash-card-body">
          <table class="dash-table">
            <thead>
              <tr>
                <th>Tên hàng hóa</th>
                <th>Loại hàng hóa</th>
                <th>Kho</th>
                <th class="col-num">Số lượng tồn</th>
                <th class="col-num">Số lượng tồn tối đa</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($cards['over_stock'])): ?>
              <tr>
                <td colspan="5" class="dash-empty-row">Không có mặt hàng nào vượt mức tồn tối đa.</td>
              </tr>
              <?php else: ?>
                <?php foreach (array_slice($cards['over_stock'], 0, 5) as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['TenHangHoa']) ?></td>
                  <td><?= htmlspecialchars($row['LoaiHang']) ?></td>
                  <td><?= htmlspecialchars($row['TenKho']) ?></td>
                  <td class="col-num dash-num-danger"><?= number_format((int)$row['SoLuongTon']) ?></td>
                  <td class="col-num dash-num-danger"><?= number_format((int)$row['TonToiDa']) ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="dash-card-footer">
          <div class="dash-footer-left">
            <span>Số liệu tính đến: <span class="dash-updated-time"><?= htmlspecialchars($asOfTime) ?></span></span>
            <button type="button" class="dash-text-reload" onclick="reloadDashboardCard('over_stock')">Tải lại</button>
          </div>
          <button type="button" class="dash-toggle-btn<?= count($cards['over_stock']) > 5 ? '' : ' hidden' ?>" onclick="toggleCardExpand('over_stock')">
            Xem thêm (<?= max(0, count($cards['over_stock']) - 5) ?>)
          </button>
        </div>
      </article>

      <!-- Thẻ 3: Hàng hóa sắp hết hạn trong 30 ngày -->
      <article class="dash-card" data-card="expiring_soon">
        <div class="dash-card-header">
          <h2 class="dash-card-title">Hàng hóa sắp hết hạn trong 30 ngày</h2>
          <button type="button" class="dash-icon-reload" title="Tải lại" onclick="reloadDashboardCard('expiring_soon')">
            <i class="fa-solid fa-rotate-right"></i>
          </button>
        </div>
        <div class="dash-card-body">
          <table class="dash-table dash-table-compact">
            <thead>
              <tr>
                <th>Tên hàng hóa</th>
                <th>Loại hàng hóa</th>
                <th>Kho</th>
                <th>Hạn sử dụng</th>
                <th class="col-nowrap">Mã lô</th>
                <th class="col-num">Số lượng</th>
                <th>Đơn vị tính</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($cards['expiring_soon'])): ?>
              <tr>
                <td colspan="7" class="dash-empty-row">Không có lô hàng nào sắp hết hạn trong 30 ngày.</td>
              </tr>
              <?php else: ?>
                <?php foreach (array_slice($cards['expiring_soon'], 0, 5) as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['TenHangHoa']) ?></td>
                  <td><?= htmlspecialchars($row['LoaiHang']) ?></td>
                  <td><?= htmlspecialchars($row['TenKho']) ?></td>
                  <td class="col-nowrap"><?= htmlspecialchars($row['HanSuDung']) ?></td>
                  <td class="col-nowrap"><?= htmlspecialchars($row['MaLo']) ?></td>
                  <td class="col-num"><?= number_format((int)$row['SoLuong']) ?></td>
                  <td class="col-nowrap"><?= htmlspecialchars($row['DonViTinh']) ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="dash-card-footer">
          <div class="dash-footer-left">
            <span>Số liệu tính đến: <span class="dash-updated-time"><?= htmlspecialchars($asOfTime) ?></span></span>
            <button type="button" class="dash-text-reload" onclick="reloadDashboardCard('expiring_soon')">Tải lại</button>
          </div>
          <button type="button" class="dash-toggle-btn<?= count($cards['expiring_soon']) > 5 ? '' : ' hidden' ?>" onclick="toggleCardExpand('expiring_soon')">
            Xem thêm (<?= max(0, count($cards['expiring_soon']) - 5) ?>)
          </button>
        </div>
      </article>

      <!-- Thẻ 4: Hàng hóa hết hạn sử dụng -->
      <article class="dash-card" data-card="expired">
        <div class="dash-card-header">
          <h2 class="dash-card-title">Hàng hóa hết hạn sử dụng</h2>
          <button type="button" class="dash-icon-reload" title="Tải lại" onclick="reloadDashboardCard('expired')">
            <i class="fa-solid fa-rotate-right"></i>
          </button>
        </div>
        <div class="dash-card-body">
          <table class="dash-table dash-table-compact">
            <thead>
              <tr>
                <th>Tên hàng hóa</th>
                <th>Loại hàng hóa</th>
                <th>Kho</th>
                <th>Hạn sử dụng</th>
                <th class="col-nowrap">Mã lô</th>
                <th class="col-num">Số lượng</th>
                <th>Đơn vị tính</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($cards['expired'])): ?>
              <tr>
                <td colspan="7" class="dash-empty-row">Không có lô hàng nào đã hết hạn sử dụng.</td>
              </tr>
              <?php else: ?>
                <?php foreach (array_slice($cards['expired'], 0, 5) as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['TenHangHoa']) ?></td>
                  <td><?= htmlspecialchars($row['LoaiHang']) ?></td>
                  <td><?= htmlspecialchars($row['TenKho']) ?></td>
                  <td class="col-nowrap"><?= htmlspecialchars($row['HanSuDung']) ?></td>
                  <td class="col-nowrap"><?= htmlspecialchars($row['MaLo']) ?></td>
                  <td class="col-num"><?= number_format((int)$row['SoLuong']) ?></td>
                  <td class="col-nowrap"><?= htmlspecialchars($row['DonViTinh']) ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="dash-card-footer">
          <div class="dash-footer-left">
            <span>Số liệu tính đến: <span class="dash-updated-time"><?= htmlspecialchars($asOfTime) ?></span></span>
            <button type="button" class="dash-text-reload" onclick="reloadDashboardCard('expired')">Tải lại</button>
          </div>
          <button type="button" class="dash-toggle-btn<?= count($cards['expired']) > 5 ? '' : ' hidden' ?>" onclick="toggleCardExpand('expired')">
            Xem thêm (<?= max(0, count($cards['expired']) - 5) ?>)
          </button>
        </div>
      </article>

    </section>

    <!-- Thẻ 5: Kho phụ trách -->
    <section>
      <article class="dash-card" data-card="assigned_warehouses">
        <div class="dash-card-header">
          <h2 class="dash-card-title">Kho phụ trách</h2>
          <button type="button" class="dash-icon-reload" title="Tải lại" onclick="reloadDashboardCard('assigned_warehouses')">
            <i class="fa-solid fa-rotate-right"></i>
          </button>
        </div>
        <div class="dash-card-summary">
          Tổng số kho đang phụ trách: <strong id="assigned-count"><?= count($cards['assigned_warehouses']) ?></strong> kho
        </div>
        <div class="dash-card-body">
          <table class="dash-table">
            <thead>
              <tr>
                <th>Tên kho</th>
                <th>Loại kho</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($cards['assigned_warehouses'])): ?>
              <tr>
                <td colspan="2" class="dash-empty-row">Chưa được phân công kho phụ trách.</td>
              </tr>
              <?php else: ?>
                <?php foreach (array_slice($cards['assigned_warehouses'], 0, 5) as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['TenKho']) ?></td>
                  <td><?= htmlspecialchars($row['LoaiKho']) ?></td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="dash-card-footer">
          <div class="dash-footer-left">
            <span>Số liệu tính đến: <span class="dash-updated-time"><?= htmlspecialchars($asOfTime) ?></span></span>
            <button type="button" class="dash-text-reload" onclick="reloadDashboardCard('assigned_warehouses')">Tải lại</button>
          </div>
          <button type="button" class="dash-toggle-btn<?= count($cards['assigned_warehouses']) > 5 ? '' : ' hidden' ?>" onclick="toggleCardExpand('assigned_warehouses')">
            Xem thêm (<?= max(0, count($cards['assigned_warehouses']) - 5) ?>)
          </button>
        </div>
      </article>
    </section>

  </main>
</div>

<script>
  const DASHBOARD_PREVIEW_LIMIT = 5;
  const DASHBOARD_CARDS_DATA = <?= json_encode($cards, JSON_UNESCAPED_UNICODE) ?>;
  const DASHBOARD_EXPANDED = {};

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatNumber(val) {
    const num = Number(val ?? 0);
    return Number.isFinite(num) ? num.toLocaleString('en-US') : '0';
  }

  function renderCardRows(cardKey, rows) {
    if (!Array.isArray(rows) || rows.length === 0) {
      const emptyMessages = {
        low_stock: [5, 'Không có mặt hàng nào dưới mức tồn tối thiểu.'],
        over_stock: [5, 'Không có mặt hàng nào vượt mức tồn tối đa.'],
        expiring_soon: [7, 'Không có lô hàng nào sắp hết hạn trong 30 ngày.'],
        expired: [7, 'Không có lô hàng nào đã hết hạn sử dụng.'],
        assigned_warehouses: [2, 'Chưa được phân công kho phụ trách.']
      };
      const [colspan, msg] = emptyMessages[cardKey] || [1, 'Không có dữ liệu.'];
      return `<tr><td colspan="${colspan}" class="dash-empty-row">${escapeHtml(msg)}</td></tr>`;
    }

    if (cardKey === 'low_stock') {
      return rows.map((r) => `
        <tr>
          <td>${escapeHtml(r.TenHangHoa)}</td>
          <td>${escapeHtml(r.LoaiHang)}</td>
          <td>${escapeHtml(r.TenKho)}</td>
          <td class="col-num dash-num-danger">${formatNumber(r.SoLuongTon)}</td>
          <td class="col-num dash-num-danger">${formatNumber(r.TonToiThieu)}</td>
        </tr>
      `).join('');
    }

    if (cardKey === 'over_stock') {
      return rows.map((r) => `
        <tr>
          <td>${escapeHtml(r.TenHangHoa)}</td>
          <td>${escapeHtml(r.LoaiHang)}</td>
          <td>${escapeHtml(r.TenKho)}</td>
          <td class="col-num dash-num-danger">${formatNumber(r.SoLuongTon)}</td>
          <td class="col-num dash-num-danger">${formatNumber(r.TonToiDa)}</td>
        </tr>
      `).join('');
    }

    if (cardKey === 'expiring_soon' || cardKey === 'expired') {
      return rows.map((r) => `
        <tr>
          <td>${escapeHtml(r.TenHangHoa)}</td>
          <td>${escapeHtml(r.LoaiHang)}</td>
          <td>${escapeHtml(r.TenKho)}</td>
          <td class="col-nowrap">${escapeHtml(r.HanSuDung)}</td>
          <td class="col-nowrap">${escapeHtml(r.MaLo)}</td>
          <td class="col-num">${formatNumber(r.SoLuong)}</td>
          <td class="col-nowrap">${escapeHtml(r.DonViTinh)}</td>
        </tr>
      `).join('');
    }

    if (cardKey === 'assigned_warehouses') {
      return rows.map((r) => `
        <tr>
          <td>${escapeHtml(r.TenKho)}</td>
          <td>${escapeHtml(r.LoaiKho)}</td>
        </tr>
      `).join('');
    }

    return '';
  }

  function applyCardRender(cardKey) {
    const cardEl = document.querySelector(`.dash-card[data-card="${cardKey}"]`);
    if (!cardEl) return;

    const allRows = Array.isArray(DASHBOARD_CARDS_DATA[cardKey]) ? DASHBOARD_CARDS_DATA[cardKey] : [];
    const isExpanded = Boolean(DASHBOARD_EXPANDED[cardKey]);
    const visibleRows = isExpanded ? allRows : allRows.slice(0, DASHBOARD_PREVIEW_LIMIT);

    const tbody = cardEl.querySelector('tbody');
    if (tbody) {
      tbody.innerHTML = renderCardRows(cardKey, visibleRows);
    }

    const toggleBtn = cardEl.querySelector('.dash-toggle-btn');
    if (toggleBtn) {
      if (allRows.length > DASHBOARD_PREVIEW_LIMIT) {
        toggleBtn.classList.remove('hidden');
        toggleBtn.textContent = isExpanded
          ? 'Thu gọn'
          : `Xem thêm (${allRows.length - DASHBOARD_PREVIEW_LIMIT})`;
      } else {
        toggleBtn.classList.add('hidden');
      }
    }

    if (cardKey === 'assigned_warehouses') {
      const countEl = document.getElementById('assigned-count');
      if (countEl) {
        countEl.textContent = String(allRows.length);
      }
    }
  }

  function toggleCardExpand(cardKey) {
    DASHBOARD_EXPANDED[cardKey] = !DASHBOARD_EXPANDED[cardKey];
    applyCardRender(cardKey);
  }

  function getSelectedWarehouseId() {
    const sel = document.getElementById('dashboardWarehouseFilter');
    return sel ? sel.value : 'all';
  }

  async function onDashboardWarehouseChange() {
    const warehouseId = getSelectedWarehouseId();
    const sel = document.getElementById('dashboardWarehouseFilter');
    if (sel) sel.disabled = true;

    try {
      const url = '/warehouse/api/dashboard_cards.php?card=all&warehouse_id=' + encodeURIComponent(warehouseId);
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const data = await res.json();
      if (!res.ok || !data.success || !data.cards) {
        throw new Error(data.message || 'Không thể lọc dữ liệu theo kho.');
      }

      Object.keys(data.cards).forEach((cardKey) => {
        DASHBOARD_CARDS_DATA[cardKey] = Array.isArray(data.cards[cardKey]) ? data.cards[cardKey] : [];
        applyCardRender(cardKey);
        const timeEl = document.querySelector(`.dash-card[data-card="${cardKey}"] .dash-updated-time`);
        if (timeEl && data.updated_at) {
          timeEl.textContent = data.updated_at;
        }
      });
    } catch (err) {
      alert(err.message || 'Lỗi khi lọc dữ liệu theo kho.');
    } finally {
      if (sel) sel.disabled = false;
    }
  }

  async function reloadDashboardCard(cardKey) {
    const cardEl = document.querySelector(`.dash-card[data-card="${cardKey}"]`);
    if (!cardEl) return;

    const buttons = cardEl.querySelectorAll('.dash-icon-reload, .dash-text-reload');
    const icon = cardEl.querySelector('.dash-icon-reload i');
    buttons.forEach((b) => { b.disabled = true; });
    if (icon) icon.classList.add('fa-spin');

    try {
      const warehouseId = getSelectedWarehouseId();
      const url = '/warehouse/api/dashboard_cards.php?card=' + encodeURIComponent(cardKey)
        + '&warehouse_id=' + encodeURIComponent(warehouseId);
      const res = await fetch(url, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        throw new Error(data.message || 'Không thể tải lại dữ liệu.');
      }

      DASHBOARD_CARDS_DATA[cardKey] = Array.isArray(data.rows) ? data.rows : [];
      applyCardRender(cardKey);

      const timeEl = cardEl.querySelector('.dash-updated-time');
      if (timeEl && data.updated_at) {
        timeEl.textContent = data.updated_at;
      }
    } catch (err) {
      alert(err.message || 'Lỗi khi tải lại dữ liệu.');
    } finally {
      buttons.forEach((b) => { b.disabled = false; });
      if (icon) icon.classList.remove('fa-spin');
    }
  }
  // Đóng/mở Dropdown thông tin user
  const drop = document.getElementById('userDrop');
  function toggleDrop() {
    drop.style.display = drop.style.display === 'none' || drop.style.display === '' ? 'block' : 'none';
  }
  document.addEventListener('click', (e) => {
    if (!document.getElementById('userDropWrap').contains(e.target)) {
      drop.style.display = 'none';
    }
    if (!document.getElementById('notifWrap').contains(e.target)) {
      document.getElementById('notifDrop').classList.add('hidden');
    }
  });

  function toggleNotifDrop() {
    const nd = document.getElementById('notifDrop');
    nd.classList.toggle('hidden');
  }

  // Đóng/mở sidebar trên thiết bị di động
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
</script>
</body>
</html>
