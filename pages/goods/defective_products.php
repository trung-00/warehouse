<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/warehouse_codes.php';
requireStaff();

$user = getCurrentUser();
$activePage = 'defective-goods';
$title = 'Xem thành phẩm lỗi';
$path = appUrl('/pages/goods/defective_products.php');
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$param = static fn ($key, $limit) => is_string($_GET[$key] ?? null) ? mb_substr(trim($_GET[$key]), 0, $limit) : '';
$number = static fn ($value) => number_format((int)$value, 0, ',', '.');
$query = $param('q', 120);
$code = $param('id', 20);
$warehouse = $param('kho', 20);
$requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$pageSize = 10;
$db = getDB();
$assigned = $db->prepare("SELECT 1 FROM danh_muc_kho w JOIN kho k ON k.MaKho = w.ma_kho
    WHERE k.NhanVienPhuTrach = ? AND w.loai_kho = 'loi' LIMIT 1");
$assigned->execute([$user['id']]);
$hasDefectWarehouse = (bool)$assigned->fetchColumn();
$warehouseLabel = $hasDefectWarehouse ? 'Kho thành phẩm lỗi' : $user['warehouse_name'];

// Người phụ trách kho lỗi xem toàn bộ lô tại kho đó. Nhân viên khác xem theo kho nguồn.
// Khôi phục kho nguồn từ mã sự cố nếu lô cách ly cũ chưa lưu kho nguồn.
$source = "
    FROM (
        SELECT l.MaHangHoa, l.MaKho, SUM(l.SoLuongTon) AS SoLuongTon,
               GROUP_CONCAT(DISTINCT origin.ten_kho ORDER BY origin.ten_kho SEPARATOR ', ') AS origin_names
        FROM lo_hang l
        JOIN danh_muc_kho destination ON destination.ma_kho = l.MaKho AND destination.loai_kho = 'loi'
        JOIN kho k ON k.MaKho = destination.ma_kho
        LEFT JOIN su_co i ON l.ma_kho_nguon IS NULL
            AND i.ma_su_co = CASE WHEN RIGHT(l.MaLo, 3) = '-CL' THEN LEFT(l.MaLo, CHAR_LENGTH(l.MaLo) - 3)
                                  WHEN LEFT(l.MaLo, 3) = 'CL-' THEN SUBSTRING(l.MaLo, 4) END
            AND i.thao_tac_ton_kho = 'move' AND i.trang_thai = 'Hoàn thành'
        LEFT JOIN danh_muc_kho origin ON origin.ma_kho = COALESCE(l.ma_kho_nguon, i.ma_kho)
        WHERE (k.NhanVienPhuTrach = ? OR origin.ma_kho = ?) AND l.SoLuongTon > 0
        GROUP BY l.MaHangHoa, l.MaKho
    ) stock
    JOIN danh_muc_kho w ON w.ma_kho = stock.MaKho
    JOIN hang_hoa h ON h.MaHangHoa = stock.MaHangHoa
    WHERE h.LoaiHang = 'Thành phẩm'
";
$filters = '';
$scopeBindings = [$user['id'], $user['warehouse_id']];
$bindings = $scopeBindings;
if ($query !== '') {
    $filters = "
        AND (LOCATE(?, h.MaHangHoa) > 0
             OR REPLACE(LOWER(h.TenHangHoa), 'đ', 'd') COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!')
    ";
    $nameQuery = str_replace('đ', 'd', mb_strtolower($query));
    $codeQuery = mb_strtoupper($query);
    if (str_starts_with($codeQuery, 'TPL-')) {
        $codeQuery = substr($codeQuery, 4);
    } elseif (str_starts_with($codeQuery, 'TPL')) {
        $codeQuery = 'TP' . substr($codeQuery, 3);
    }
    $bindings[] = $codeQuery;
    $bindings[] = '%' . strtr($nameQuery, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

$count = $db->prepare('SELECT COUNT(*) ' . $source . $filters);
$count->execute($bindings);
$total = (int)$count->fetchColumn();
$lastPage = max(1, (int)ceil($total / $pageSize));
$page = min($requestedPage, $lastPage);
$offset = ($page - 1) * $pageSize;
$columns = 'h.MaHangHoa, h.TenHangHoa, h.LoaiHang, h.DonViTinh, h.DungTich, w.ma_kho, w.ten_kho, stock.SoLuongTon, stock.origin_names';
$list = $db->prepare("SELECT {$columns} {$source} {$filters} ORDER BY h.MaHangHoa, w.ma_kho LIMIT {$pageSize} OFFSET {$offset}");
$list->execute($bindings);
$products = $list->fetchAll();

$selected = null;
if ($code !== '') {
    $details = $db->prepare("SELECT {$columns} {$source} AND h.MaHangHoa = ? AND w.ma_kho = ?");
    $details->execute([...$scopeBindings, $code, $warehouse]);
    $selected = $details->fetch() ?: null;
    if (!$selected) http_response_code(404);
}

$params = $query === '' ? [] : ['q' => $query];
$url = static fn (array $values) => $path . ($values ? '?' . http_build_query($values) : '');
$pageUrl = static fn (int $target) => $url($params + ($target > 1 ? ['page' => $target] : []));
$visiblePages = array_unique(array_merge([1], range(max(1, $page - 2), min($lastPage, $page + 2)), [$lastPage]));
$formatDetail = static fn ($product) => [
    'MaThanhPhamLoi' => defectiveProductCode($product['MaHangHoa']),
    'MaHangHoa' => $product['MaHangHoa'],
    'TenHangHoa' => $product['TenHangHoa'],
    'LoaiHang' => $product['LoaiHang'],
    'DonViTinh' => $product['DonViTinh'],
    'DungTich' => $product['DungTich'] ?: '—',
    'kho_nguon' => $product['origin_names'] ?? '—',
    'ten_kho' => $product['ten_kho'],
    'SoLuongTon' => $number($product['SoLuongTon']),
];
$detailLabels = [
    'MaThanhPhamLoi' => 'Mã thành phẩm lỗi',
    'MaHangHoa' => 'Mã hàng gốc',
    'TenHangHoa' => 'Tên hàng hóa',
    'LoaiHang' => 'Loại hàng hóa',
    'DonViTinh' => 'Đơn vị tính',
    'DungTich' => 'Dung tích',
    'kho_nguon' => 'Kho nguồn',
    'ten_kho' => 'Kho cách ly',
    'SoLuongTon' => 'Số lượng tồn tại kho thành phẩm lỗi',
];
$selectedFields = $selected ? $formatDetail($selected) : [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $escape($title) ?> — Quản lý kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= $escape(appUrl('/assets/css/dashboard.css')) ?>">
  <script src="<?= $escape(appUrl('/assets/js/defective_products.js')) ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar([['label' => $title]], $warehouseLabel); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <?php if ($code !== '' && !$selected): ?>
      <p class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">Không tìm thấy thành phẩm lỗi từ kho bạn phụ trách.</p>
    <?php endif; ?>
    <section class="table-card" aria-labelledby="defective-heading">
      <header class="table-card-header">
        <h2 class="table-card-title" id="defective-heading">Danh sách thành phẩm lỗi</h2>
        <span class="text-xs text-slate-600"><?= $escape($user['warehouse_id'] || $hasDefectWarehouse ? 'Kho phụ trách · ' . $warehouseLabel : 'Tài khoản chưa được phân công kho') ?></span>
      </header>
      <form method="get" action="<?= $escape($path) ?>" class="flex flex-wrap items-end gap-2.5 px-4 pt-4">
        <label for="defective-query" class="grid w-full gap-1 text-xs text-slate-600 sm:max-w-lg">
          Mã thành phẩm lỗi, mã hàng gốc hoặc tên hàng
          <span class="relative">
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-500" aria-hidden="true"></i>
            <input id="defective-query" type="search" name="q" maxlength="120" value="<?= $escape($query) ?>"
                   class="w-full rounded border border-slate-300 py-2 pl-8 pr-3 text-[13px] text-slate-800">
          </span>
        </label>
        <button type="submit" class="btn-primary">Tìm kiếm</button>
      </form>
      <p class="px-4 py-3 text-xs text-slate-600">Hiển thị <?= $number($total) ?> mặt hàng</p>
      <div class="overflow-x-auto">
        <table class="custom-table min-w-[580px]">
          <thead><tr>
            <th scope="col">Mã thành phẩm lỗi</th><th scope="col">Tên hàng hóa</th><th scope="col">Đơn vị tính</th>
            <th scope="col" class="text-right">Số lượng tồn</th><th scope="col" class="text-right">Thao tác</th>
          </tr></thead>
          <tbody>
            <?php foreach ($products as $product): ?>
              <tr>
                <td><?= $escape(defectiveProductCode($product['MaHangHoa'])) ?></td><td><?= $escape($product['TenHangHoa']) ?></td>
                <td><?= $escape($product['DonViTinh']) ?></td><td class="text-right tabular-nums"><?= $number($product['SoLuongTon']) ?></td>
                <td class="text-right">
                  <a class="btn-primary whitespace-nowrap"
                     href="<?= $escape($url($params + ['page' => $page, 'id' => $product['MaHangHoa'], 'kho' => $product['ma_kho']])) ?>"
                     data-defective-product="<?= $escape(json_encode($formatDetail($product), JSON_THROW_ON_ERROR)) ?>"
                     aria-label="<?= $escape('Xem chi tiết ' . $product['TenHangHoa'] . ' (' . $product['MaHangHoa'] . ')') ?>">Xem chi tiết</a>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?>
              <tr><td colspan="5" class="!p-6 !text-center text-slate-500"><?= $query === '' ? 'Chưa có thành phẩm lỗi trong phạm vi phụ trách.' : 'Không tìm thấy thành phẩm phù hợp.' ?></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if ($total): ?>
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
          <span>Hiển thị <?= $number($offset + 1) ?>–<?= $number($offset + count($products)) ?> trên <?= $number($total) ?> mặt hàng</span>
          <?php if ($lastPage > 1): ?>
            <nav class="flex flex-wrap items-center gap-1.5" aria-label="Trang thành phẩm lỗi">
              <?php if ($page > 1): ?>
                <a href="<?= $escape($pageUrl($page - 1)) ?>" class="btn-secondary">‹ Trước</a>
              <?php else: ?><span class="btn-secondary opacity-45" aria-disabled="true">‹ Trước</span><?php endif; ?>
              <?php $previousPage = 0; foreach ($visiblePages as $target): ?>
                <?php if ($target > $previousPage + 1): ?><span>…</span><?php endif; ?>
                <?php if ($target === $page): ?>
                  <span class="btn-primary" aria-current="page"><?= $target ?></span>
                <?php else: ?>
                  <a href="<?= $escape($pageUrl($target)) ?>" class="btn-secondary" aria-label="Trang <?= $target ?>"><?= $target ?></a>
                <?php endif; ?>
              <?php $previousPage = $target; endforeach; ?>
              <?php if ($page < $lastPage): ?>
                <a href="<?= $escape($pageUrl($page + 1)) ?>" class="btn-secondary">Sau ›</a>
              <?php else: ?><span class="btn-secondary opacity-45" aria-disabled="true">Sau ›</span><?php endif; ?>
            </nav>
          <?php endif; ?>
        </footer>
      <?php endif; ?>
    </section>

    <dialog id="defective-detail" aria-labelledby="defective-detail-heading"
            class="fixed inset-0 m-auto max-h-[90vh] w-[92vw] max-w-lg overflow-y-auto rounded-md border border-slate-300 bg-white p-0 text-slate-800 shadow-lg backdrop:bg-slate-900/50"
            <?= $selected ? 'open data-selected' : '' ?>>
      <header class="table-card-header bg-[#1565C0]">
        <h2 class="table-card-title !text-white" id="defective-detail-heading">Chi tiết thành phẩm lỗi</h2>
      </header>
      <dl class="grid grid-cols-2 gap-x-4 gap-y-3 p-4 text-[13px]">
        <?php foreach ($detailLabels as $field => $label): ?>
          <dt class="text-slate-600"><?= $escape($label) ?></dt>
          <dd class="break-words" data-detail-field="<?= $escape($field) ?>"><?= $escape($selectedFields[$field] ?? '') ?></dd>
        <?php endforeach; ?>
      </dl>
      <footer class="flex justify-end border-t border-slate-200 p-4">
        <a class="btn-secondary" id="defective-detail-close" href="<?= $escape($pageUrl($page)) ?>">Đóng</a>
      </footer>
    </dialog>
  </main>
</div>
</body>
</html>
