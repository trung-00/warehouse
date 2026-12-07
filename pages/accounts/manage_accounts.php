<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/accounts.php';
requireAdmin();

$user = getCurrentUser();
$activePage = 'accounts';
$path = appUrl('/pages/accounts/manage_accounts.php');
$e = static fn ($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$dateLabel = static fn ($value) => date('d/m/Y', strtotime($value));
$text = static fn ($value) => is_string($value) ? trim($value) : '';
$departments = array_unique(ACCOUNT_DEPARTMENTS);
$statusLabels = ['1' => 'Hoạt động', '0' => 'Ngừng hoạt động'];
$filters = [
    'q' => mb_substr($text($_GET['q'] ?? null), 0, 100),
    'role' => $text($_GET['role'] ?? null),
    'department' => $text($_GET['department'] ?? null),
    'status' => $text($_GET['status'] ?? null),
];
$query = array_filter($filters, static fn ($value) => $value !== '');
$url = static function (string $view = '', string $id = '') use ($path, $query): string {
    $params = $query;
    if ($view !== '') {
        $params['view'] = $view;
    }
    if ($id !== '') {
        $params['id'] = $id;
    }
    return $params ? $path . '?' . http_build_query($params) : $path;
};
$view = $text($_GET['view'] ?? null);
$id = mb_substr($text($_GET['id'] ?? null), 0, 20);
$_SESSION['accounts_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['accounts_csrf'];
$notice = $_SESSION['accounts_notice'] ?? '';
unset($_SESSION['accounts_notice']);
$emptyForm = ['full_name' => '', 'username' => '', 'role' => '', 'warehouse_id' => '', 'is_active' => '1'];
$form = $emptyForm;
$error = '';
$accounts = $warehouses = [];
$target = null;

try {
    $db = getDB();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!hash_equals($csrf, $text($_POST['csrf'] ?? null))) {
                http_response_code(403);
                throw new DomainException('Phiên thao tác đã hết hạn. Vui lòng tải lại trang.');
            }
            $action = $text($_POST['action'] ?? null);
            if ($action !== $view) {
                http_response_code(400);
                throw new DomainException('Thao tác không hợp lệ.');
            }
            foreach ($emptyForm as $key => $default) {
                $form[$key] = $text($_POST[$key] ?? null);
            }
            // Vai trò và trạng thái của chính quản trị viên được khóa trên biểu mẫu.
            if ($view === 'edit' && $id === $user['id']) {
                $form['role'] = 'admin';
                $form['is_active'] = '1';
            }
            $input = $form;
            foreach (['password', 'confirm_password'] as $key) {
                $input[$key] = is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
            }
            $_SESSION['accounts_notice'] = saveManagedAccount($db, $user['id'], $action, $id, $input);
            header('Location: ' . $url(), true, 303);
            exit;
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            http_response_code(500);
            $error = 'Không thể lưu thay đổi tài khoản. Vui lòng thử lại.';
        }
    }
    $accounts = $db->query("
        SELECT u.ma_tai_khoan AS id, u.ten_nhan_vien AS full_name, u.ten_dang_nhap AS username,
               u.vai_tro AS role, u.dang_hoat_dong AS is_active, u.ma_kho AS warehouse_id,
               u.ngay_tao AS created_at, w.ten_kho AS warehouse_name
        FROM tai_khoan AS u
        LEFT JOIN danh_muc_kho AS w ON w.ma_kho = u.ma_kho
        WHERE u.vai_tro <> 'purchaser'
        ORDER BY u.ngay_tao, u.ma_tai_khoan
    ")->fetchAll();
    if (in_array($view, ['edit', 'deactivate'], true)) {
        $target = array_column($accounts, null, 'id')[$id] ?? null;
        if (!$target) {
            http_response_code(404);
            $error = 'Tài khoản không tồn tại.';
            $view = '';
        }
    }
    if ($view === 'add' || $view === 'edit') {
        $warehouses = $db->query('SELECT ma_kho AS id, ten_kho AS name FROM danh_muc_kho ORDER BY ten_kho, ma_kho')->fetchAll();
        if ($target && ($_SERVER['REQUEST_METHOD'] === 'GET' || $form === $emptyForm)) {
            $form = $target;
            $form['is_active'] = (int)$target['is_active'] === 1 ? '1' : '0';
        }
    }
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'Không thể tải danh sách tài khoản. Vui lòng thử lại.';
}

$matchingAccounts = array_filter($accounts, static function (array $account) use ($filters): bool {
    $searchable = implode(' ', [$account['id'], $account['full_name'], $account['username']]);
    $status = (int)$account['is_active'] === 1 ? '1' : '0';
    return ($filters['q'] === '' || mb_stripos($searchable, $filters['q']) !== false)
        && ($filters['role'] === '' || $account['role'] === $filters['role'])
        && ($filters['department'] === '' || (ACCOUNT_DEPARTMENTS[$account['role']] ?? '') === $filters['department'])
        && ($filters['status'] === '' || $status === $filters['status']);
});
$activeCount = count(array_filter($matchingAccounts, static fn ($account) => (int)$account['is_active'] === 1));
$showForm = $view === 'add' || $view === 'edit';
$isEdit = $view === 'edit';
$isSelf = $isEdit && $id === $user['id'];
$pageTitle = $showForm ? ($isEdit ? 'Cập nhật tài khoản' : 'Thêm tài khoản mới') : 'Quản lý tài khoản hệ thống';
$wholeStocktake = $form['role'] === 'stocktaking';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $e($pageTitle) ?> — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/dashboard.css') ?>">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/accounts.css') ?>">
</head>
<body>
<?php require __DIR__ . '/../../includes/sidebar.php'; ?>
<div id="overlay" onclick="closeSidebar()"></div>
<div id="main-wrap">
  <?php renderTopbar($showForm ? [['label' => 'Quản lý tài khoản', 'url' => $url()], ['label' => $pageTitle]] : [['label' => 'Quản lý tài khoản']], 'Quản trị viên'); ?>
  <main class="dashboard-main dashboard-main-wide accounts-page">
    <header class="accounts-heading">
      <div>
        <h1 class="dash-section-title"><i class="fa-solid fa-users-gear" aria-hidden="true"></i> <?= $e($pageTitle) ?></h1>
        <p><?= $showForm ? ($isEdit ? 'Cập nhật họ tên, vai trò, kho phụ trách và trạng thái.' : 'Nhập thông tin để cấp tài khoản cho người dùng.') : 'Tra cứu, thêm mới và cập nhật tài khoản người dùng.' ?></p>
      </div>
      <div class="accounts-actions">
        <a href="<?= $e($showForm ? $url() : appUrl('/pages/dashboard.php')) ?>" class="btn-secondary"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại</a>
        <?php if (!$showForm): ?>
          <a href="<?= $e($url('add')) ?>" class="btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> Thêm tài khoản mới</a>
        <?php endif; ?>
      </div>
    </header>
    <?php if ($error): ?><p class="accounts-alert accounts-error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    <?php if ($notice): ?><p class="accounts-alert accounts-success" role="status"><?= $e($notice) ?></p><?php endif; ?>

    <?php if ($showForm): ?>
      <section class="table-card" aria-labelledby="account-form-title">
        <div class="table-card-header">
          <h2 class="table-card-title" id="account-form-title"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Thông tin tài khoản</h2>
        </div>
        <form method="post" action="<?= $e($url($view, $id)) ?>">
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
          <input type="hidden" name="action" value="<?= $e($view) ?>">
          <div class="accounts-fields">
            <?php if ($isEdit): ?>
              <div><span class="block">Mã tài khoản</span><?= $e($target['id']) ?></div>
            <?php endif; ?>
            <label>Họ và tên
              <input class="form-control" name="full_name" value="<?= $e($form['full_name']) ?>" maxlength="100" required>
            </label>
            <label>Tên đăng nhập
              <input class="form-control" name="username" value="<?= $e($target['username'] ?? $form['username']) ?>" maxlength="50" autocomplete="off"<?= $isEdit ? ' readonly' : ' required' ?>>
            </label>
            <?php if ($isEdit): ?>
              <label>Ngày tạo
                <input class="form-control" readonly value="<?= $e($dateLabel($target['created_at'])) ?>">
              </label>
            <?php else: ?>
              <?php foreach (['password' => 'Mật khẩu', 'confirm_password' => 'Xác nhận mật khẩu'] as $key => $label): ?>
                <div>
                  <label for="account-<?= $e($key) ?>"><?= $e($label) ?></label>
                  <div class="accounts-password">
                    <input type="password" class="form-control" id="account-<?= $e($key) ?>" name="<?= $e($key) ?>" maxlength="72" autocomplete="new-password" required>
                    <button class="btn-secondary btn-sm" type="button" data-password="account-<?= $e($key) ?>" aria-controls="account-<?= $e($key) ?>" aria-pressed="false">Hiện</button>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
            <label>Vai trò
              <select class="form-control" id="account-role" name="role"<?= $isSelf ? ' disabled' : ' required' ?>>
                <option value="">Chọn vai trò</option>
                <?php foreach (ACCOUNT_DEPARTMENTS as $role => $department): ?>
                  <option value="<?= $e($role) ?>" data-department="<?= $e($department) ?>"<?= $role === $form['role'] ? ' selected' : '' ?>><?= $e(getRoleLabel($role)) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Bộ phận
              <input class="form-control" id="account-department" readonly value="<?= $e(ACCOUNT_DEPARTMENTS[$form['role']] ?? '') ?>">
            </label>
            <label>Kho phụ trách
              <select class="form-control" id="account-warehouse" name="warehouse_id"
                      data-stocktaking-label="<?= $e(STOCKTAKING_WAREHOUSE_LABEL) ?>"<?= $wholeStocktake || $form['role'] === 'production' ? ' disabled' : ($form['role'] === 'staff' ? ' required' : '') ?>>
                <option value=""<?= $wholeStocktake ? ' selected' : '' ?>><?= $wholeStocktake ? $e(STOCKTAKING_WAREHOUSE_LABEL) : 'Không gán kho' ?></option>
                <?php foreach ($warehouses as $warehouse): ?>
                  <option value="<?= $e($warehouse['id']) ?>"<?= !$wholeStocktake && $warehouse['id'] === $form['warehouse_id'] ? ' selected' : '' ?>><?= $e($warehouse['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Trạng thái
              <select class="form-control" name="is_active"<?= $isSelf ? ' disabled' : ' required' ?>>
                <?php foreach ($statusLabels as $value => $label): ?>
                  <option value="<?= $value ?>"<?= (string)$value === (string)$form['is_active'] ? ' selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <footer class="accounts-footer accounts-actions">
            <a class="btn-secondary" href="<?= $e($url()) ?>">Hủy</a>
            <button class="btn-primary" type="submit">Lưu</button>
          </footer>
        </form>
      </section>
    <?php else: ?>
      <form class="table-card accounts-filters" method="get" action="<?= $e($path) ?>" aria-label="Bộ lọc tài khoản" data-auto-filter>
        <label>Tìm kiếm
          <input class="form-control" name="q" type="search" value="<?= $e($filters['q']) ?>">
        </label>
        <label>Vai trò
          <select class="form-control" name="role">
            <option value="">Tất cả vai trò</option>
            <?php foreach (ACCOUNT_DEPARTMENTS as $role => $department): ?>
              <option value="<?= $e($role) ?>"<?= $role === $filters['role'] ? ' selected' : '' ?>><?= $e(getRoleLabel($role)) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Bộ phận
          <select class="form-control" name="department">
            <option value="">Tất cả bộ phận</option>
            <?php foreach ($departments as $department): ?>
              <option value="<?= $e($department) ?>"<?= $department === $filters['department'] ? ' selected' : '' ?>><?= $e($department) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Trạng thái
          <select class="form-control" name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statusLabels as $value => $label): ?>
              <option value="<?= $value ?>"<?= (string)$value === $filters['status'] ? ' selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="accounts-actions">
          <a class="btn-secondary" href="<?= $e($path) ?>">Xóa lọc</a>
        </div>
      </form>

      <form class="table-card" method="get" action="<?= $e($path) ?>" id="accounts-list" aria-labelledby="account-list-title">
        <?php foreach ($query as $key => $value): ?>
          <input type="hidden" name="<?= $e($key) ?>" value="<?= $e($value) ?>">
        <?php endforeach; ?>
        <div class="table-card-header">
          <h2 class="table-card-title" id="account-list-title"><i class="fa-solid fa-users" aria-hidden="true"></i> Danh sách tài khoản (<?= count($matchingAccounts) ?>)</h2>
          <div class="accounts-actions">
            <button class="btn-secondary btn-sm" type="submit" name="view" value="edit" data-account-selection>Cập nhật</button>
            <button class="btn-secondary btn-sm accounts-danger" type="submit" name="view" value="deactivate" data-account-selection>Ngừng hoạt động</button>
          </div>
        </div>
        <div class="accounts-table-scroll">
          <table class="custom-table">
            <thead>
              <tr><th>Chọn</th><th>Mã tài khoản</th><th>Họ và tên</th><th>Tên đăng nhập</th><th>Vai trò</th><th>Bộ phận</th><th>Trạng thái</th><th>Ngày tạo</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
              <?php foreach ($matchingAccounts as $account): ?>
                <?php
                $isCurrent = $account['id'] === $user['id'];
                $isActive = (int)$account['is_active'] === 1;
                $warehouseName = $account['role'] === 'stocktaking' ? STOCKTAKING_WAREHOUSE_LABEL : $account['warehouse_name'];
                ?>
                <tr>
                  <td><input type="radio" name="id" value="<?= $e($account['id']) ?>" aria-label="Chọn <?= $e($account['username']) ?>" data-can-deactivate="<?= !$isCurrent && $isActive ? '1' : '0' ?>" required></td>
                  <td><?= $e($account['id']) ?></td>
                  <td><?= $e($account['full_name']) ?></td>
                  <td><?= $e($account['username']) ?><?php if ($isCurrent): ?><small class="accounts-current">Đang đăng nhập</small><?php endif; ?></td>
                  <td><span class="<?= $e(getRoleBadgeClass($account['role'])) ?>"><?= $e(getRoleLabel($account['role'])) ?></span></td>
                  <td><?= $e(ACCOUNT_DEPARTMENTS[$account['role']] ?? '—') ?><?php if ($warehouseName): ?><small class="accounts-muted accounts-warehouse"><?= $e($warehouseName) ?></small><?php endif; ?></td>
                  <td><span class="accounts-status <?= $isActive ? 'accounts-status-active' : 'accounts-status-inactive' ?>"><?= $e($statusLabels[(int)$isActive]) ?></span></td>
                  <td><?= $e($dateLabel($account['created_at'])) ?></td>
                  <td>
                    <div class="accounts-actions accounts-row-actions">
                      <a class="btn-secondary btn-sm" href="<?= $e($url('edit', $account['id'])) ?>">Cập nhật</a>
                      <?php if (!$isCurrent && $isActive): ?>
                        <a class="btn-secondary btn-sm accounts-danger" href="<?= $e($url('deactivate', $account['id'])) ?>">Ngừng hoạt động</a>
                      <?php else: ?>
                        <button class="btn-secondary btn-sm" type="button" disabled>Ngừng hoạt động</button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$matchingAccounts): ?><tr><td class="accounts-empty" colspan="9">Không tìm thấy tài khoản phù hợp.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="amis-table-footer"><span>Hiển thị <?= count($matchingAccounts) ?>/<?= count($accounts) ?> tài khoản · <?= $activeCount ?> hoạt động</span></div>
      </form>
    <?php endif; ?>
  </main>
</div>

<?php if ($view === 'deactivate' && $target): ?>
  <?php $canDeactivate = $target['id'] !== $user['id'] && (int)$target['is_active'] === 1; ?>
  <dialog class="accounts-dialog" id="account-confirm" aria-labelledby="account-confirm-title" open>
    <div class="table-card-header">
      <h2 class="table-card-title" id="account-confirm-title">Ngừng hoạt động tài khoản</h2>
      <a href="<?= $e($url()) ?>" aria-label="Đóng xác nhận"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
    </div>
    <div class="accounts-confirm-body">
      <p><strong><?= $e($target['full_name']) ?></strong> · <?= $e($target['username']) ?> (<?= $e($target['id']) ?>)</p>
      <p><?= $canDeactivate ? 'Tài khoản sẽ bị khóa đăng nhập. Dữ liệu đã tạo vẫn được giữ lại.' : 'Không thể ngừng hoạt động tài khoản này.' ?></p>
      <?php if ($error): ?><p class="accounts-alert accounts-error" role="alert"><?= $e($error) ?></p><?php endif; ?>
    </div>
    <form method="post" action="<?= $e($url('deactivate', $target['id'])) ?>" class="accounts-footer accounts-actions">
      <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
      <input type="hidden" name="action" value="deactivate">
      <a class="btn-secondary" id="account-confirm-cancel" href="<?= $e($url()) ?>">Hủy</a>
      <button class="btn-primary" type="submit"<?= $canDeactivate ? '' : ' disabled' ?>>Xác nhận</button>
    </form>
  </dialog>
<?php endif; ?>
<script src="<?= appUrl('/assets/js/accounts.js') ?>" defer></script>
</body>
</html>
