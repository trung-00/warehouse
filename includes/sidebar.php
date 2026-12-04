<?php
// Khai báo liên kết quản lý kho và hàng hóa cho menu bên trái.
$management = [
    ['warehouses', 'warehouses/manage_warehouses.php', 'Quản lý danh sách kho', 'warehouse'],
    ['shelves', 'shelves/manage_shelves.php', 'Quản lý kệ kho', 'boxes-stacked'],
    ['goods', 'goods/manage_goods.php', 'Quản lý hàng hóa', 'box'],
    ['stock-limits', 'stock_limits/set_stock_limits.php', 'Thiết lập định mức tồn kho', 'sliders'],
];
// Chuẩn bị liên kết riêng cho từng vai trò để chọn mục cần hiển thị.
$roleLinks = [
    'manager' => [
        ['lookup', null, 'Tra cứu phiếu xuất/nhập kho', 'file-magnifying-glass'],
        ['dispatch', null, 'Điều phối yêu cầu xuất/nhập kho', 'arrows-up-down'],
        ['warnings', null, 'Xem cảnh báo hàng hóa', 'triangle-exclamation'],
        ['inventory-explain', 'inventory/explain.php', 'Giải trình chênh lệch', 'scale-unbalanced-flip'],
        ['incident-handle', 'incidents/handle.php', 'Xử lý sự cố', 'screwdriver-wrench'],
    ],
    'staff' => [
        ['export', 'export/requests.php', 'Lập phiếu xuất kho', 'file-invoice'],
        ['incident-report', 'incidents/report.php', 'Báo cáo sự cố', 'triangle-exclamation'],
    ],
    'planner' => [['production-plan', 'production_plan/plan_production.php', 'Lập kế hoạch sản xuất', 'calendar-days']],
    'purchaser' => [['purchasing', 'purchasing/review_orders.php', 'Mua hàng', 'cart-shopping']],
    'inspector' => [['inspection', 'inspection/inspection_reports.php', 'Kiểm định hàng mua', 'clipboard-check']],
    'director' => [['inventory-review', 'inventory/audit_reports.php', 'Phê duyệt kiểm kê', 'clipboard-check']],
    'stocktaking' => [['inventory-create', 'inventory/create.php', 'Lập biên bản kiểm kê', 'clipboard-check']],
    'admin' => [['accounts', 'accounts/manage_accounts.php', 'Quản lý tài khoản', 'users-gear']],
];
$renderLink = static function ($item, $nested = false) use ($activePage) {
    [$key, $route, $label, $icon] = $item;
    $url = $route === null ? '#' : '/warehouse/pages/' . $route;
    $active = $activePage === $key;
    ?>
    <a href="<?= htmlspecialchars($url) ?>" class="nav-item<?= $nested ? ' nav-subitem' : '' ?><?= $active ? ' active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>>
      <?php if (!$nested): ?><i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i><?php endif; ?>
      <span><?= htmlspecialchars($label) ?></span>
    </a>
    <?php
};
?>
<aside id="sidebar">
  <div class="sidebar-brand">
    <img src="/warehouse/assets/images/logo-icon.svg" alt="" class="w-8 h-8 flex-shrink-0">
    <div class="sidebar-title">Quản Lý Kho</div>
  </div>
  <nav class="sidebar-nav" aria-label="Menu chức năng">
    <?php $renderLink(['dashboard', 'dashboard.php', 'Trang chủ', 'house']); ?>
    <?php if ($user['role'] === 'manager'): ?>
      <details class="nav-group"<?= in_array($activePage, array_column($management, 0), true) ? ' open' : '' ?>>
        <summary class="nav-item nav-group-toggle">
          <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
          <span>Quản lý</span>
          <i class="fa-solid fa-chevron-right nav-arrow" aria-hidden="true"></i>
        </summary>
        <div class="nav-submenu">
          <?php foreach ($management as $item) $renderLink($item, true); ?>
        </div>
      </details>
    <?php endif; ?>
    <?php foreach ($roleLinks[$user['role']] ?? [] as $item) $renderLink($item); ?>
  </nav>
  <div class="sidebar-footer">
    <a href="/warehouse/auth/logout.php" class="nav-item sidebar-logout-btn">
      <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i>
      <span>Đăng xuất</span>
    </a>
  </div>
</aside>
