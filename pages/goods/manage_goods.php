<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/goods.php';
// Chỉ quản lý kho được mở danh mục hàng hóa.
requireManager();

$user = getCurrentUser();
$activePage = 'goods';
$url = '/warehouse/pages/goods/manage_goods.php';
// Đổi các ký tự đặc biệt để dữ liệu đưa vào HTML hiển thị đúng dưới dạng chữ.
$escape = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$goodsUrl = static fn ($params) => $url . '?' . http_build_query($params);
$types = ['thanh_pham' => 'Thành phẩm', 'nguyen_lieu' => 'Nguyên liệu'];
$states = ['1' => 'Đang kinh doanh', '0' => 'Ngừng kinh doanh'];
// Đọc mode trên URL để chọn danh sách, thêm, sửa hoặc xem chi tiết.
$mode = goodsRequestValue($_GET, 'mode');
if (!in_array($mode, ['add', 'edit', 'view'], true)) $mode = 'list';
$code = goodsRequestValue($_GET, 'code');
$location = goodsRequestValue($_GET, 'warehouse');
$_SESSION['goods_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['goods_csrf'];
$notice = $_SESSION['goods_notice'] ?? '';
unset($_SESSION['goods_notice']);
$error = '';
$offerStop = false;
$rows = $warehouses = $form = [];
// Các giá trị từ URL được dùng để lọc danh sách hàng.
$q = goodsRequestValue($_GET, 'q');
$typeFilter = goodsRequestValue($_GET, 'type');
$warehouseFilter = goodsRequestValue($_GET, 'warehouse_filter');
$statusFilter = goodsRequestValue($_GET, 'active');

try {
    $db = getDB();
    $warehouses = array_column($db->query('SELECT w.id, w.name, w.type FROM warehouses w INNER JOIN kho k ON k.MaKho = w.id ORDER BY w.id')->fetchAll(), null, 'id');
    $sql = 'SELECT h.MaHangHoa AS code, h.TenHangHoa AS name, h.LoaiHang AS type_name, h.DonViTinh AS unit,
        h.DungTich AS capacity, h.DangKinhDoanh AS active, t.MaKho AS warehouse, COALESCE(t.SoLuongTon, 0) AS stock,
        COALESCE(t.NgaySanXuatDanhMuc, l.NgaySanXuat) AS made, COALESCE(t.HanSuDungDanhMuc, l.HanSuDung) AS expiry
        FROM hanghoa h LEFT JOIN tonkho t ON t.MaHangHoa = h.MaHangHoa
        LEFT JOIN lohang l ON l.MaLo = (SELECT ll.MaLo FROM lohang ll
            WHERE ll.MaHangHoa = t.MaHangHoa AND ll.MaKho = t.MaKho
            ORDER BY (ll.SoLuongTon > 0) DESC, ll.HanSuDung, ll.MaLo LIMIT 1)';
    // Với chế độ danh sách, lấy dữ liệu rồi lọc theo các tiêu chí đã chọn.
    if ($mode === 'list') {
        $rows = $db->query($sql . ' ORDER BY h.MaHangHoa, t.MaKho')->fetchAll();
        $rows = array_filter($rows, static function ($row) use ($q, $types, $typeFilter, $warehouseFilter, $statusFilter) {
            return ($q === '' || mb_stripos($row['code'] . ' ' . $row['name'], $q) !== false)
                && ($typeFilter === '' || ($types[$typeFilter] ?? null) === $row['type_name'])
                && ($warehouseFilter === '' || $warehouseFilter === $row['warehouse'])
                && ($statusFilter === '' || $statusFilter === (string)$row['active']);
        });
    } elseif ($mode === 'add') {
        $form = ['active' => '1'];
    } else {
        $stmt = $db->prepare($sql . " WHERE h.MaHangHoa = ? AND COALESCE(t.MaKho, '') = ?");
        $stmt->execute([$code, $location]);
        $form = $stmt->fetch();
        if (!$form) {
            http_response_code(404);
            throw new DomainException('Không tìm thấy hàng hóa tại kho đã chọn.');
        }
        $form['type'] = array_search($form['type_name'], $types, true) ?: '';
        if ($form['capacity'] === null && preg_match('/\b\d+(?:[.,]\d+)?\s*(?:ml|l|lít|kg|g)\b/ui', $form['name'], $capacity)) {
            $form['capacity'] = $capacity[0];
        }
    }

    // POST là thao tác thay đổi dữ liệu. Kiểm tra mã CSRF trong phiên trước khi lưu hoặc xóa.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($csrf, goodsRequestValue($_POST, 'csrf'))) {
            http_response_code(403);
            throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng thử lại.');
        }
        $action = goodsRequestValue($_POST, 'action');
        // Nhánh Lưu lấy các trường form rồi gọi saveGoods() trong includes/goods.php để ghi.
        if ($action === 'save' && in_array($mode, ['add', 'edit'], true)) {
            $form = array_replace($form, array_intersect_key($_POST, array_flip(['name', 'unit', 'type', 'warehouse', 'capacity', 'made', 'expiry', 'active'])));
            saveGoods($db, $mode === 'add' ? null : $code, $location === '' ? null : $location, $_POST, $warehouses, $types);
            $_SESSION['goods_notice'] = $mode === 'add' ? 'Đã thêm hàng hóa.' : 'Đã cập nhật hàng hóa.';
        } elseif ($mode === 'view' && $action === 'delete') {
            if (!deleteGoods($db, $code)) {
                $offerStop = true;
                throw new DomainException('Hàng hóa còn tồn hoặc có lịch sử giao dịch. Bạn có thể chuyển sang Ngừng kinh doanh để giữ lịch sử.');
            }
            $_SESSION['goods_notice'] = 'Đã xóa hàng hóa.';
        } elseif ($mode === 'view' && $action === 'stop') {
            $stmt = $db->prepare('UPDATE hanghoa SET DangKinhDoanh = 0 WHERE MaHangHoa = ?');
            $stmt->execute([$code]);
            $_SESSION['goods_notice'] = 'Đã chuyển hàng hóa sang Ngừng kinh doanh.';
        } else {
            throw new DomainException('Thao tác không hợp lệ.');
        }
        header('Location: ' . $url, true, 303);
        exit;
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    $error = 'Không thể xử lý dữ liệu hàng hóa. Vui lòng thử lại.';
}
$title = ['list' => 'Quản lý hàng hóa', 'add' => 'Thêm hàng hóa', 'edit' => 'Cập nhật hàng hóa', 'view' => 'Chi tiết hàng hóa'][$mode];
$value = static fn ($key) => goodsRequestValue(array_map(static fn ($v) => is_scalar($v) ? (string)$v : '', $form), $key);
$inputClass = 'w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 disabled:bg-slate-50';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $escape($title) ?> — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($mode === 'list' ? [['label' => $title]] : [['label' => 'Quản lý hàng hóa', 'url' => $url], ['label' => $title]], null, ''); ?>
  <main class="dashboard-main dashboard-main-wide">
    <h1 class="dash-section-title"><?= $escape($title) ?></h1>
    <?php if ($error): ?><p role="alert" class="mb-4 rounded bg-red-50 p-3 text-sm text-red-700"><?= $escape($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p role="status" class="mb-4 rounded bg-green-50 p-3 text-sm text-green-700"><?= $escape($notice) ?></p><?php endif; ?>
    <?php if ($mode === 'list'): ?>
      <section class="table-card">
        <form method="get" class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
          <label class="min-w-[180px] flex-1 text-sm font-semibold">Mã hoặc tên hàng hóa
            <input class="<?= $inputClass ?>" name="q" type="search" value="<?= $escape($q) ?>">
          </label>
          <label class="text-sm font-semibold">Loại hàng hóa
            <select class="<?= $inputClass ?>" name="type">
              <option value="">Tất cả</option>
              <?php foreach ($types as $key => $label): ?><option value="<?= $key ?>"<?= $key === $typeFilter ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="text-sm font-semibold">Kho
            <select class="<?= $inputClass ?>" name="warehouse_filter">
              <option value="">Tất cả</option>
              <?php foreach ($warehouses as $key => $warehouse): ?><option value="<?= $escape($key) ?>"<?= $key === $warehouseFilter ? ' selected' : '' ?>><?= $escape($warehouse['name']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="text-sm font-semibold">Trạng thái
            <select class="<?= $inputClass ?>" name="active">
              <option value="">Tất cả</option>
              <?php foreach ($states as $key => $label): ?><option value="<?= $key ?>"<?= (string)$key === $statusFilter ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
            </select>
          </label>
          <button class="btn-secondary">Tìm kiếm</button>
          <a class="btn-primary" href="<?= $escape($goodsUrl(['mode' => 'add'])) ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> Thêm</a>
        </form>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead><tr><th>Mã hàng hóa</th><th>Tên hàng hóa</th><th>Dung tích</th><th>Loại hàng hóa</th><th>Kho</th><th>Số lượng tồn kho</th><th>Trạng thái</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
              <?php
              $capacity = $row['capacity'];
              if ($capacity === null && preg_match('/\b\d+(?:[.,]\d+)?\s*(?:ml|l|lít|kg|g)\b/ui', $row['name'], $match)) $capacity = $match[0];
              ?>
              <tr>
                <td><a class="font-semibold text-blue-700 hover:underline" href="<?= $escape($goodsUrl(['mode' => 'view', 'code' => $row['code'], 'warehouse' => $row['warehouse'] ?? ''])) ?>"><?= $escape($row['code']) ?></a></td>
                <td><?= $escape($row['name']) ?></td><td><?= $escape($capacity ?? '—') ?></td>
                <td><?= $escape($row['type_name']) ?></td><td><?= $escape($warehouses[$row['warehouse']]['name'] ?? ($row['warehouse'] ?? '—')) ?></td>
                <td><?= number_format((int)$row['stock'], 0, ',', '.') ?></td>
                <td class="font-semibold <?= $row['active'] ? 'text-green-700' : 'text-red-700' ?>"><?= $states[$row['active']] ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-slate-500">Không tìm thấy hàng hóa.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php elseif ($form): ?>
      <?php $readOnly = $mode === 'view'; ?>
      <form method="post" class="table-card" id="goodsForm">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <div class="grid gap-4 p-4 md:grid-cols-2">
          <?php if ($code !== ''): ?><label class="text-sm font-semibold">Mã hàng hóa<input class="<?= $inputClass ?>" value="<?= $escape($code) ?>" readonly></label><?php endif; ?>
          <?php foreach (['name' => 'Tên hàng hóa', 'type' => 'Loại hàng hóa', 'warehouse' => 'Kho', 'capacity' => 'Dung tích', 'unit' => 'Đơn vị tính', 'made' => 'Ngày sản xuất', 'expiry' => 'Hạn sử dụng', 'active' => 'Trạng thái'] as $key => $label): ?>
            <label class="text-sm font-semibold" for="goods-<?= $key ?>"><?= $label ?>
            <?php if (in_array($key, ['type', 'warehouse', 'active'], true)): ?>
              <select id="goods-<?= $key ?>" name="<?= $key ?>" class="<?= $inputClass ?>" required<?= $readOnly ? ' disabled' : '' ?>>
                <?php if ($key !== 'active'): ?><option value=""></option><?php endif; ?>
                <?php foreach ($key === 'type' ? $types : ($key === 'active' ? $states : array_column($warehouses, 'name', 'id')) as $option => $text): ?>
                  <option value="<?= $escape($option) ?>"<?= $value($key) === (string)$option ? ' selected' : '' ?><?= $key === 'warehouse' ? ' data-kind="' . $escape($warehouses[$option]['type']) . '"' : '' ?>><?= $escape($text) ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <input id="goods-<?= $key ?>" class="<?= $inputClass ?>" name="<?= $key ?>" value="<?= $escape($value($key)) ?>" type="<?= in_array($key, ['made', 'expiry'], true) ? 'date' : 'text' ?>"<?= $key === 'unit' ? ' list="goodsUnits" maxlength="50"' : '' ?><?= $key === 'name' ? ' maxlength="150"' : '' ?><?= $key === 'capacity' ? ' maxlength="30"' : '' ?> <?= $readOnly ? 'disabled' : 'required' ?>>
              <?php if ($key === 'capacity' && !$readOnly): ?><span class="text-xs font-normal text-slate-500">Ví dụ 330 ml hoặc 1,5 L.</span><?php endif; ?>
            <?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
        <datalist id="goodsUnits"><option value="Chai"><option value="Lon"><option value="Thùng"><option value="Cái"><option value="Kg"><option value="Lít"></datalist>
        <div class="flex flex-wrap gap-2 border-t border-slate-200 p-4">
          <?php if ($readOnly): ?>
            <a class="btn-primary" href="<?= $escape($goodsUrl(['mode' => 'edit', 'code' => $code, 'warehouse' => $location])) ?>">Sửa</a>
            <?php if ($offerStop): ?>
              <button name="action" value="stop" class="btn-primary">Chuyển sang Ngừng kinh doanh</button>
            <?php else: ?>
              <button name="action" value="delete" class="btn-secondary text-red-700" onclick="return confirm('Bạn có chắc muốn xóa hàng hóa này?')">Xóa</button>
            <?php endif; ?>
          <?php else: ?>
            <button name="action" value="save" class="btn-primary"><?= $mode === 'add' ? 'Lưu' : 'Cập nhật' ?></button>
          <?php endif; ?>
          <a class="btn-secondary" href="<?= $url ?>"><?= $readOnly ? 'Quay lại' : 'Hủy' ?></a>
        </div>
      </form>
    <?php endif; ?>
  </main>
</div>
<script>
  const goodsType = document.getElementById('goods-type');
  const goodsWarehouse = document.getElementById('goods-warehouse');
  if (goodsType && !goodsType.disabled) {
    const originalWarehouse = <?= json_encode($location, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    function filterGoodsWarehouses() {
      for (const option of goodsWarehouse.options) {
        option.disabled = Boolean(option.value && option.dataset.kind !== goodsType.value
          && !(option.value === originalWarehouse && option.dataset.kind === 'loi'));
        option.hidden = option.disabled;
      }
      if (goodsWarehouse.selectedOptions[0]?.disabled) goodsWarehouse.value = '';
    }
    goodsType.addEventListener('change', filterGoodsWarehouses);
    filterGoodsWarehouses();
  }
</script>
</body>
</html>
