<?php
// Khai báo liên kết quản lý kho và hàng hóa cho menu bên trái.
$management = [
    ['warehouses', 'warehouses/manage_warehouses.php', 'Quản lý danh sách kho', 'warehouse'],
    ['shelves', 'shelves/manage_shelves.php', 'Quản lý kệ kho', 'boxes-stacked'],
    ['goods', 'goods/manage_goods.php', 'Quản lý hàng hóa', 'box'],
];
$dispatchLinks = [
    ['dispatch-out', 'dispatch/requests.php?type=xuat', 'Xuất kho', 'arrow-up-from-bracket'],
    ['dispatch-in', 'dispatch/requests.php?type=nhap', 'Nhập kho', 'file-import'],
];
$productionLinks = [
    ['raw-outbound', 'production/outbound_requests.php', 'Xuất kho nguyên liệu', 'file-export'],
    ['finished-inbound', 'production/inbound_requests.php', 'Nhập kho thành phẩm', 'file-import'],
];
// Chuẩn bị liên kết riêng cho từng vai trò để chọn mục cần hiển thị.
$roleLinks = [
    'manager' => [
        ['stock-limits', 'stock_limits/set_stock_limits.php', 'Thiết lập định mức tồn kho', 'sliders'],
        ['lookup', 'reports/warehouse_vouchers.php', 'Tra cứu phiếu xuất/nhập kho', 'magnifying-glass'],
        ['stock-lookup', 'goods/stock_lookup.php', 'Tra cứu hàng tồn kho', 'magnifying-glass'],
        ['finished-inbound', 'production/inbound_requests.php', 'Yêu cầu nhập kho thành phẩm', 'file-import'],
        ['warnings', 'goods/warnings.php', 'Xem cảnh báo hàng hóa', 'triangle-exclamation'],
        ['inventory-explain', 'inventory/explain.php', 'Giải trình chênh lệch', 'scale-unbalanced-flip'],
        ['incident-handle', 'incidents/handle.php', 'Xử lý sự cố', 'screwdriver-wrench'],
    ],
    'staff' => [
        ['warehouse-requests', 'warehouse_requests.php', 'Xem yêu cầu xuất/nhập kho', 'magnifying-glass'],
        ['inbound-receipt', 'receipts/create.php', 'Lập phiếu nhập kho', 'file-import'],
        ['export', 'export/requests.php', 'Lập phiếu xuất kho', 'file-invoice'],
        ['incident-report', 'incidents/report.php', 'Báo cáo sự cố', 'triangle-exclamation'],
        ['defective-goods', 'goods/defective_products.php', 'Xem thành phẩm lỗi', 'box-open'],
    ],
    'production' => [
        ['production-request-tracking', 'production/request_tracking.php', 'Theo dõi trạng thái yêu cầu kho', 'list-check'],
    ],
    'planner' => [['production-plan', 'production_plan/plan_production.php', 'Lập kế hoạch sản xuất', 'calendar-days']],
    'inspector' => [
        ['inspection', 'inspection/inspection_reports.php', 'Lập biên bản kiểm định', 'clipboard-check'],
        ['stock-receipts', 'inspection/stock_receipts.php', 'Xem phiếu nhập kho', 'file-invoice'],
    ],
    'director' => [
        ['warehouse-statistics', 'reports/warehouse_statistics.php', 'Báo cáo thống kê', 'chart-column'],
        ['inventory-plan-create', 'inventory/plan_create.php', 'Lập kế hoạch kiểm kê', 'calendar-check'],
        ['inventory-review', 'inventory/audit_reports.php', 'Phê duyệt chênh lệch kiểm kê', 'clipboard-check'],
    ],
    'stocktaking' => [
        ['inventory-plans', 'inventory/plans.php', 'Xem danh sách kiểm kê', 'list-check'],
        ['inventory-create', 'inventory/create.php', 'Lập biên bản kiểm kê', 'clipboard-check'],
    ],
    'admin' => [['accounts', 'accounts/manage_accounts.php', 'Quản lý tài khoản', 'users-gear']],
];
$renderLink = static function ($item, $nested = false) use ($activePage) {
    [$key, $route, $label, $icon] = $item;
    $url = $route === null ? '#' : appUrl('/pages/') . $route;
    $active = $activePage === $key;
    ?>
    <a href="<?= htmlspecialchars($url) ?>" class="nav-item<?= $nested ? ' nav-subitem' : '' ?><?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
      <i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i>
      <span><?= htmlspecialchars($label) ?></span>
    </a>
    <?php
};
$renderFlyout = static function ($key, $label, $icon, $links) use ($activePage) {
    $current = in_array($activePage, array_column($links, 0), true);
    ?>
    <button type="button" id="<?= $key ?>-toggle" data-sidebar-flyout
            class="nav-item nav-group-toggle<?= $current ? ' nav-group-current' : '' ?>"
            aria-controls="<?= $key ?>-links" aria-expanded="false">
      <i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i>
      <span><?= $label ?></span>
      <i class="fa-solid fa-chevron-right nav-arrow" aria-hidden="true"></i>
    </button>
    <?php
};
?>
<aside id="sidebar">
  <div class="sidebar-brand">
    <img src="<?= appUrl('/assets/images/logo-icon.svg') ?>" alt="" class="w-8 h-8 flex-shrink-0">
    <div class="sidebar-title">Quản Lý Kho</div>
  </div>
  <nav class="sidebar-nav" aria-label="Menu chức năng">
    <?php $renderLink(['dashboard', 'dashboard.php', 'Trang chủ', 'house']); ?>
    <?php if ($user['role'] === 'manager'): ?>
      <?php
      $renderFlyout('management', 'Quản lý', 'layer-group', $management);
      $renderFlyout('dispatch', 'Điều phối yêu cầu', 'arrows-up-down', $dispatchLinks);
      ?>
    <?php elseif ($user['role'] === 'production'): ?>
      <?php $renderFlyout('production-requests', 'Lập yêu cầu', 'file-pen', $productionLinks); ?>
    <?php endif; ?>
    <?php foreach ($roleLinks[$user['role']] ?? [] as $item) $renderLink($item); ?>
  </nav>
  <?php if ($user['role'] === 'manager'): ?>
    <nav class="nav-submenu" id="management-links" aria-label="Chức năng quản lý" hidden>
      <?php foreach ($management as $item) $renderLink($item, true); ?>
    </nav>
    <nav class="nav-submenu" id="dispatch-links" aria-label="Điều phối yêu cầu" hidden>
      <?php foreach ($dispatchLinks as $item) $renderLink($item, true); ?>
    </nav>
  <?php elseif ($user['role'] === 'production'): ?>
    <nav class="nav-submenu" id="production-requests-links" aria-label="Lập yêu cầu" hidden>
      <?php foreach ($productionLinks as $item) $renderLink($item, true); ?>
    </nav>
  <?php endif; ?>
  <div class="sidebar-footer">
    <a href="<?= appUrl('/auth/logout.php') ?>" class="nav-item sidebar-logout-btn">
      <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
      <span>Đăng xuất</span>
    </a>
  </div>
</aside>
<script src="<?= htmlspecialchars(appUrl('/assets/js/auto_filters.js')) ?>" defer></script>
<?php if (in_array($user['role'], ['manager', 'production'], true)): ?>
  <script src="<?= htmlspecialchars(appUrl('/assets/js/sidebar.js')) ?>" defer></script>
<?php endif; ?>
