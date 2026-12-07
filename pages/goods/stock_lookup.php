<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/topbar.php';
requireManager();

$user = getCurrentUser();
$activePage = 'stock-lookup';
$title = 'Tra cứu hàng tồn kho';
$path = appUrl('/pages/goods/stock_lookup.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$kinds = ['nguyen_lieu' => 'Kho nguyên liệu', 'thanh_pham' => 'Kho thành phẩm'];
$goodsKinds = ['nguyen_lieu' => 'Nguyên liệu', 'thanh_pham' => 'Thành phẩm'];
$kind = is_string($_GET['type'] ?? null) && isset($kinds[$_GET['type']]) ? $_GET['type'] : '';
$onlyAvailable = ($_GET['only'] ?? '1') !== '0';
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 150) : '';
$rows = [];
$error = '';

try {
    $scope = $kind === '' ? '' : ' AND w.loai_kho = ?';
    $values = $kind === '' ? [] : [$kind];
    $conditions = ["h.LoaiHang IN ('Nguyên liệu', 'Thành phẩm')"];
    if ($kind !== '') {
        $conditions[] = 'h.LoaiHang = ?';
        $values[] = $goodsKinds[$kind];
    }
    if ($q !== '') {
        $conditions[] = "(h.MaHangHoa LIKE ? ESCAPE '!' OR
            REPLACE(LOWER(h.TenHangHoa), 'đ', 'd') COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!')";
        $keyword = str_replace('đ', 'd', mb_strtolower(preg_replace('/\s+/u', ' ', $q) ?? $q));
        $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        array_push($values, $pattern, $pattern);
    }
    if ($onlyAvailable) $conditions[] = 'COALESCE(balance.quantity, 0) > 0';

    // Cộng tồn của các kho nguyên liệu và thành phẩm. Danh mục vẫn có hàng chưa phát sinh tồn.
    $sql = "SELECT h.MaHangHoa AS code, h.TenHangHoa AS name, h.LoaiHang AS kind,
                   h.DonViTinh AS unit, COALESCE(balance.quantity, 0) AS quantity
            FROM hang_hoa h LEFT JOIN (
                SELECT t.MaHangHoa, SUM(t.SoLuongTon) AS quantity
                FROM ton_kho t JOIN danh_muc_kho w ON w.ma_kho = t.MaKho
                WHERE w.loai_kho IN ('nguyen_lieu', 'thanh_pham') $scope
                GROUP BY t.MaHangHoa
            ) balance ON balance.MaHangHoa = h.MaHangHoa
            WHERE " . implode(' AND ', $conditions) . ' ORDER BY h.MaHangHoa';
    $statement = getDB()->prepare($sql);
    $statement->execute($values);
    $rows = $statement->fetchAll();
} catch (PDOException $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Không thể tải danh sách hàng tồn kho. Vui lòng thử lại.';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $escape($title) ?> — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/dashboard.css')) ?>">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/stock_lookup.css')) ?>">
  <script src="<?= $escape(appUrl('/assets/js/live_plan_filter.js') . '?v=' . filemtime(__DIR__ . '/../../assets/js/live_plan_filter.js')) ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]]); ?>
  <main class="dashboard-main dashboard-main-wide stock-lookup">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <section class="table-card" aria-labelledby="stock-lookup-list">
      <header class="table-card-header">
        <h2 id="stock-lookup-list" class="table-card-title">Danh sách hàng tồn kho</h2>
      </header>
      <form class="stock-lookup-filters" method="get" action="<?= $escape($path) ?>" role="search" aria-label="Bộ lọc hàng tồn kho"
            autocomplete="off" data-live-plan-filter data-result-id="stock-lookup-results" data-message-id="stock-lookup-filter-error">
        <label class="stock-lookup-field">
          <span>Mã hoặc tên hàng hóa</span>
          <span class="stock-lookup-search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" name="q" class="form-control" maxlength="150" value="<?= $escape($q) ?>">
          </span>
        </label>
        <label class="stock-lookup-field">
          <span>Loại kho</span>
          <select name="type" class="form-control">
            <option value="">Tất cả kho</option>
            <?php foreach ($kinds as $key => $label): ?>
              <option value="<?= $key ?>" <?= $kind === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <input type="hidden" name="only" value="0">
        <label class="stock-lookup-check">
          <input type="checkbox" name="only" value="1" <?= $onlyAvailable ? 'checked' : '' ?>>
          Chỉ hiển thị hàng hóa còn tồn
        </label>
        <noscript><button type="submit" class="btn-primary">Lọc</button></noscript>
      </form>
      <p id="stock-lookup-filter-error" class="stock-lookup-error" role="alert" hidden></p>
      <div id="stock-lookup-results">
        <?php if ($error): ?>
          <p class="stock-lookup-error" role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>
        <div class="overflow-x-auto">
          <table class="custom-table stock-lookup-table">
            <colgroup>
              <col style="width:17%"><col style="width:32%"><col style="width:19%"><col style="width:15%"><col style="width:17%">
            </colgroup>
            <thead>
              <tr><th scope="col">Mã hàng hóa</th><th scope="col">Tên hàng hóa</th><th scope="col">Loại hàng hóa</th>
                <th scope="col">Đơn vị tính</th><th scope="col" class="stock-lookup-number">Số lượng tồn</th></tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $row): ?>
                <tr>
                  <td><?= $escape($row['code']) ?></td><td><?= $escape($row['name']) ?></td><td><?= $escape($row['kind']) ?></td>
                  <td><?= $escape($row['unit']) ?></td>
                  <td class="stock-lookup-number<?= $row['quantity'] > 0 ? ' stock-lookup-positive' : '' ?>"><?= number_format((int)$row['quantity'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$rows): ?>
                <tr><td colspan="5" class="stock-lookup-empty"><?= $error ? 'Dữ liệu chưa hiển thị.' : 'Không tìm thấy dữ liệu phù hợp' ?></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="stock-lookup-total" role="status">Tổng số: <?= count($rows) ?> hàng hóa</div>
      </div>
      <footer class="stock-lookup-close"><a class="btn-primary" href="<?= $escape(appUrl('/pages/dashboard.php')) ?>">Đóng</a></footer>
    </section>
  </main>
</div>
</body>
</html>
