<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$user = getCurrentUser();
// Yêu cầu tài khoản thuộc bộ phận lập kế hoạch sản xuất.
if (!isPlanner()) {
    header('Location: /warehouse/pages/dashboard.php');
    exit;
}

$initials = getUserInitials($user['name']);
$unreadCount = getUnreadNotificationCount($user['role'], $user['id']);

$notifications = [];
$materialStocks = [];

try {
    $db = getDB();
    // Chọn các thông báo gửi cho vai trò hoặc tài khoản đang đăng nhập.
    $notifStmt = $db->prepare("
        SELECT * FROM notifications
        WHERE recipient_role = ? OR recipient_id = ?
        ORDER BY created_at DESC LIMIT 5
    ");
    $notifStmt->execute([$user['role'], $user['id']]);
    $notifications = $notifStmt->fetchAll();

    // Lấy tổng tồn kho thực tế của các nguyên vật liệu tại 5 kho nguyên liệu để liên kết đối chiếu
    $matRows = $db->query("
        SELECT h.MaHangHoa AS code, h.TenHangHoa AS name, h.DonViTinh AS unit, COALESCE(SUM(t.SoLuongTon), 0) AS total_stock
        FROM hanghoa h
        LEFT JOIN tonkho t ON t.MaHangHoa = h.MaHangHoa
        LEFT JOIN warehouses w ON t.MaKho = w.id AND w.type = 'nguyen_lieu'
        WHERE h.MaHangHoa LIKE 'NL%'
        GROUP BY h.MaHangHoa, h.TenHangHoa, h.DonViTinh
        ORDER BY h.MaHangHoa ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Đổi kết quả truy vấn thành mảng theo mã nguyên liệu để tra nhanh khi tính nhu cầu.
    foreach ($matRows as $r) {
        $materialStocks[$r['code']] = [
            'code'  => $r['code'],
            'name'  => $r['name'],
            'unit'  => $r['unit'],
            'total' => (int)$r['total_stock'],
        ];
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
  <title>Lập kế hoạch sản xuất — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="/warehouse/assets/css/dashboard.css">
  <style>
    .pp-toolbar-grid {
      display: grid;
      grid-template-columns: minmax(200px, 2fr) minmax(140px, 1fr) minmax(130px, 1fr) auto;
      gap: 12px;
      align-items: end;
      padding: 14px 16px 10px;
    }
    .pp-quick {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 0 16px 14px;
      flex-wrap: wrap;
      font-size: 12px;
      color: var(--bd-text-muted);
    }
    .pp-chip {
      border: 1px solid #d9dee5;
      background: #fff;
      border-radius: 999px;
      padding: 5px 12px;
      font-size: 12px;
      font-weight: 600;
      color: var(--bd-text);
      cursor: pointer;
    }
    .pp-chip:hover { background: var(--bd-bg); }
    .pp-chip.active {
      border-color: var(--bd-primary);
      color: var(--bd-primary);
      background: #eff6ff;
    }
    .pp-info-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 16px;
      padding: 16px;
    }
    .pp-info-grid small {
      display: block;
      color: var(--bd-text-muted);
      font-size: 12px;
      margin-bottom: 4px;
    }
    .pp-info-grid b {
      font-size: 13.5px;
      color: var(--bd-text);
    }
    .pp-missing td { background: #fef2f2; }
    .pp-short { color: var(--bd-danger); font-weight: 700; background: #fee2e2; }
    .pp-ok { color: var(--bd-success); font-weight: 700; }
    .pp-toast {
      position: fixed;
      top: 68px;
      right: 24px;
      background: var(--bd-success);
      color: #fff;
      padding: 10px 18px;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 600;
      display: none;
      z-index: 80;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }
    .pp-toast.err { background: var(--bd-danger); }
    @media (max-width: 900px) {
      .pp-toolbar-grid { grid-template-columns: 1fr 1fr; }
      .pp-info-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 600px) {
      .pp-toolbar-grid, .pp-info-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<?php $activePage = 'production-plan'; require __DIR__ . '/../../includes/sidebar.php'; ?>

<div id="overlay" onclick="closeSidebar()"></div>

<!-- ═══════════════ MAIN WRAPPER ═══════════════ -->
<div id="main-wrap">
  <?php renderTopbar([['label' => 'Lập kế hoạch sản xuất']], 'Bộ phận lập kế hoạch'); ?>

  <main class="dashboard-main dashboard-main-wide">

    <div class="mb-3 flex items-center justify-between gap-2">
      <button type="button" class="btn-secondary btn-sm" onclick="ppBackAction()">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        Quay lại
      </button>
    </div>

    <!-- Màn 1: Danh sách kế hoạch sản xuất -->
    <div id="planList">
      <section class="table-card">
        <div class="table-card-header">
          <div class="table-card-title">
            <i class="fa-solid fa-calendar-days" style="color: #1565C0;"></i>
            <span>Lập kế hoạch sản xuất</span>
          </div>
          <button type="button" class="btn-primary btn-sm" onclick="openImport()">
            <i class="fa-solid fa-plus text-xs"></i>
            Nhập từ Excel
          </button>
        </div>

        <div class="pp-toolbar-grid">
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Từ khóa tìm kiếm</label>
            <input id="fSearch" class="form-control" placeholder="Mã kế hoạch..." oninput="renderList()">
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Tháng lập</label>
            <select id="fMonth" class="form-control" onchange="periodChanged()">
              <option value="">Tất cả tháng</option>
              <option value="01">Tháng 1</option><option value="02">Tháng 2</option>
              <option value="03">Tháng 3</option><option value="04">Tháng 4</option>
              <option value="05">Tháng 5</option><option value="06">Tháng 6</option>
              <option value="07">Tháng 7</option><option value="08">Tháng 8</option>
              <option value="09">Tháng 9</option><option value="10">Tháng 10</option>
              <option value="11">Tháng 11</option><option value="12">Tháng 12</option>
            </select>
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Năm lập</label>
            <select id="fYear" class="form-control" onchange="periodChanged()">
              <option value="">Tất cả năm</option>
            </select>
          </div>
          <button type="button" class="btn-secondary btn-sm" style="height:35px" onclick="resetFilters()">
            <i class="fa-solid fa-rotate-left text-xs"></i>
            Đặt lại
          </button>
        </div>

        <div class="pp-quick">
          <span>Lọc nhanh:</span>
          <button type="button" class="pp-chip active" data-q="all" onclick="quickRange('all')">Tất cả</button>
          <button type="button" class="pp-chip" data-q="today" onclick="quickRange('today')">Hôm nay</button>
          <button type="button" class="pp-chip" data-q="7d" onclick="quickRange('7d')">7 ngày qua</button>
          <button type="button" class="pp-chip" data-q="month" onclick="quickRange('month')">Tháng này</button>
        </div>
      </section>

      <section class="table-card">
        <div class="table-card-header">
          <div class="table-card-title" id="lsTitle">Danh sách kế hoạch sản xuất</div>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Mã kế hoạch</th>
                <th>Ngày lập</th>
                <th class="text-right">Số lượng</th>
                <th class="text-center">Thao tác</th>
              </tr>
            </thead>
            <tbody id="lsRows"></tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- Màn 2: Chi tiết kế hoạch sản xuất -->
    <div id="planDetail" class="hidden">
      <section class="table-card">
        <div class="table-card-header">
          <div class="table-card-title">1. Thông tin chung kế hoạch</div>
          <div class="flex items-center gap-2">
            <button type="button" class="btn-primary btn-sm hidden" id="dtContinue">Tiếp tục xử lý</button>
            <span id="dtBadge"></span>
          </div>
        </div>
        <div class="pp-info-grid" id="dtInfo"></div>
      </section>

      <section class="table-card">
        <div class="table-card-header">
          <div class="table-card-title">2. Chi tiết thành phẩm</div>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <th id="dtPcodeTh">Mã thành phẩm</th>
                <th>Tên thành phẩm</th>
                <th>Dung tích</th>
                <th class="text-right">Số lượng cần sản xuất</th>
                <th>Đơn vị tính</th>
              </tr>
            </thead>
            <tbody id="dtProducts"></tbody>
          </table>
        </div>
      </section>

      <section class="table-card">
        <div class="table-card-header">
          <div class="table-card-title">3. Chi tiết nguyên vật liệu cần sử dụng</div>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Mã NVL</th>
                <th>Tên nguyên vật liệu</th>
                <th>ĐVT</th>
                <th class="text-right">Số lượng cần dùng</th>
                <th class="text-right">Tồn kho</th>
              </tr>
            </thead>
            <tbody id="dtMats"></tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- Màn 3: Nhập từ Excel -->
    <div id="planImport" class="hidden">
      <section class="table-card">
        <div class="table-card-header">
          <div class="table-card-title">
            <i class="fa-solid fa-file-excel" style="color: #16A34A;"></i>
            <span>1. Dữ liệu từ file Excel</span>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="btn-secondary btn-sm" onclick="downloadTemplate()">
              <i class="fa-solid fa-download text-xs"></i>
              Tải file Excel mẫu
            </button>
            <button type="button" class="btn-primary btn-sm" onclick="document.getElementById('excelFile').click()">
              <i class="fa-solid fa-plus text-xs"></i>
              Import file Excel
            </button>
            <input type="file" id="excelFile" accept=".xlsx,.xls" class="hidden">
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <th>STT</th>
                <th>Tên hàng hóa</th>
                <th class="text-right">Số lượng</th>
                <th>Dung tích</th>
                <th>Đơn vị tính</th>
              </tr>
            </thead>
            <tbody id="excelRows"></tbody>
          </table>
        </div>
        <div id="importMsg" class="p-3 empty:hidden"></div>
      </section>

      <section class="table-card">
        <div class="table-card-header">
          <div class="table-card-title">2. Nguyên vật liệu cần dùng</div>
          <span class="text-xs text-slate-500" id="matInfo"></span>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Mã NVL</th>
                <th>Tên nguyên vật liệu</th>
                <th>ĐVT</th>
                <th class="text-right">Số lượng tồn</th>
                <th class="text-right">Số lượng cần</th>
                <th class="text-right">Số lượng thiếu</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody id="matRows"></tbody>
          </table>
        </div>
        <div id="matMsg" class="p-3 empty:hidden"></div>
      </section>

      <section class="table-card hidden" id="requestPanel">
        <div class="table-card-header">
          <div class="table-card-title">3. Đơn mua hàng <span id="planOrderCode" class="text-xs font-normal text-slate-500 ml-1"></span></div>
          <button type="button" class="btn-secondary btn-sm" onclick="refreshPurchaseStatus()">
            <i class="fa-solid fa-rotate" aria-hidden="true"></i> Cập nhật trạng thái
          </button>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <th>STT</th>
                <th>Nguyên vật liệu</th>
                <th class="text-right">Số lượng cần mua</th>
                <th>ĐVT</th>
                <th>Ngày cần hàng</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody id="requestRows"></tbody>
          </table>
        </div>
      </section>

      <div class="flex flex-wrap items-center justify-end gap-3 mb-4">
        <span class="text-xs font-semibold text-[#DC2626] hidden" id="confirmHint"></span>
        <button type="button" class="btn-primary" id="confirmPlan" onclick="confirmPlan()">
          <i class="fa-solid fa-check text-xs"></i>
          Xác nhận lập kế hoạch sản xuất
        </button>
      </div>

      <section class="table-card hidden" id="historyPanel">
        <div class="table-card-header">
          <div class="table-card-title">4. Lịch sử lập kế hoạch &amp; đơn mua hàng</div>
          <span class="text-xs text-slate-500" id="historyInfo"></span>
        </div>
        <div class="overflow-x-auto">
          <table class="custom-table">
            <thead>
              <tr>
                <th>Mã kế hoạch</th>
                <th>File Excel</th>
                <th>Thời gian import</th>
                <th class="text-right">Số dòng hàng</th>
                <th>Đơn mua hàng</th>
                <th class="text-right">Dòng yêu cầu</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody id="historyRows"></tbody>
          </table>
        </div>
      </section>
    </div>

  </main>
</div>

<!-- Modal Yêu cầu mua hàng -->
<div id="buyModal" class="modal-overlay">
  <div class="modal-box" style="max-width: 520px;">
    <div class="modal-box-header">
      <div class="modal-box-title">Yêu cầu mua hàng</div>
      <button type="button" class="close-btn" onclick="closeBuy()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-box-body space-y-3">
      <div class="grid grid-cols-2 gap-3">
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Mã NVL</label>
          <input id="bCode" class="form-control" readonly>
        </div>
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Tên nguyên vật liệu</label>
          <input id="bName" class="form-control" readonly>
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Số lượng thiếu</label>
          <input id="bShort" class="form-control" readonly>
        </div>
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Số lượng cần mua <span class="required">*</span></label>
          <input id="bQty" type="number" min="0" step="any" class="form-control">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Đơn vị tính</label>
          <input id="bUnit" class="form-control" readonly>
        </div>
        <div class="form-group" style="margin-bottom:0">
          <label class="form-label">Ngày cần hàng <span class="required">*</span></label>
          <input id="bDate" type="date" class="form-control">
        </div>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label class="form-label">Ghi chú</label>
        <textarea id="bNote" rows="2" class="form-control"></textarea>
      </div>
    </div>
    <div class="modal-box-footer">
      <button type="button" class="btn-secondary" onclick="closeBuy()">Hủy</button>
      <button type="button" class="btn-primary" id="submitPurchaseRequest" onclick="submitBuy()">Gửi yêu cầu mua hàng</button>
    </div>
  </div>
</div>

<div id="ppToast" class="pp-toast"></div>

<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
  const DB_MATS = <?= json_encode($materialStocks, JSON_UNESCAPED_UNICODE) ?>;
  const PLANNER_NAME = <?= json_encode($user['name'], JSON_UNESCAPED_UNICODE) ?>;

  // Tồn kho nguyên vật liệu liên kết trực tiếp từ CSDL (NL001..NL020)
  const materials = [
    { code: 'NL002', name: (DB_MATS.NL002 && DB_MATS.NL002.name) || 'Nước tinh khiết', unit: 'Lít', total: ((DB_MATS.NL002 && DB_MATS.NL002.total) || 3500) * 10 },
    { code: 'NL014', name: (DB_MATS.NL014 && DB_MATS.NL014.name) || 'Phôi chai PET 500ml', unit: 'Cái', total: (DB_MATS.NL014 && DB_MATS.NL014.total) || 5000 },
    { code: 'NL016', name: (DB_MATS.NL016 && DB_MATS.NL016.name) || 'Nắp chai nhựa', unit: 'Cái', total: (DB_MATS.NL016 && DB_MATS.NL016.total) || 5000 },
    { code: 'NL017', name: (DB_MATS.NL017 && DB_MATS.NL017.name) || 'Nhãn chai nước tinh khiết', unit: 'Cái', total: (DB_MATS.NL017 && DB_MATS.NL017.total) || 5000 },
    { code: 'NL003', name: (DB_MATS.NL003 && DB_MATS.NL003.name) || 'Đường tinh luyện', unit: 'Kg', total: (DB_MATS.NL003 && DB_MATS.NL003.total) || 4000 },
    { code: 'NL005', name: (DB_MATS.NL005 && DB_MATS.NL005.name) || 'Hương liệu cam', unit: 'Lít', total: (DB_MATS.NL005 && DB_MATS.NL005.total) || 4000 }
  ];

  const SAMPLE = [
    ['Tên hàng hóa', 'Số lượng', 'Dung tích', 'Đơn vị tính'],
    ['Nước tinh khiết 500ml', 1000, '500ml', 'Chai'],
    ['Nước suối 1,5L', 800, '1.5L', 'Chai'],
    ['Nước ngọt cola 330ml', 1200, '330ml', 'Chai'],
    ['Nước ngọt cam 330ml', 1000, '330ml', 'Chai'],
    ['Nước ngọt chanh 1,5L', 600, '1.5L', 'Chai']
  ];

  // 20 kế hoạch sản xuất mẫu liên kết với 20 thành phẩm TP001..TP020
  const SEED_PLANS = [
    ['KHSX1',  '2026-11-25', 'TP001', 'Nước ngọt cola 330ml',      '330ml', 1000],
    ['KHSX2',  '2026-11-25', 'TP002', 'Nước ngọt cola 1,5L',       '1.5L',  800],
    ['KHSX3',  '2026-11-26', 'TP003', 'Nước ngọt cam 330ml',       '330ml', 1200],
    ['KHSX4',  '2026-11-26', 'TP004', 'Nước ngọt cam 1,5L',        '1.5L',  700],
    ['KHSX5',  '2026-11-27', 'TP005', 'Nước ngọt chanh 330ml',     '330ml', 1100],
    ['KHSX6',  '2026-11-27', 'TP006', 'Nước ngọt chanh 1,5L',      '1.5L',  650],
    ['KHSX7',  '2026-11-28', 'TP007', 'Nước ngọt dâu 330ml',       '330ml', 900],
    ['KHSX8',  '2026-11-28', 'TP008', 'Nước ngọt đào 330ml',       '330ml', 950],
    ['KHSX9',  '2026-11-29', 'TP009', 'Nước suối 330ml',           '330ml', 1400],
    ['KHSX10', '2026-11-29', 'TP010', 'Nước suối 500ml',           '500ml', 1500],
    ['KHSX11', '2026-11-30', 'TP011', 'Nước suối 1,5L',            '1.5L',  1000],
    ['KHSX12', '2026-11-30', 'TP012', 'Nước suối bình 5L',         '5L',    550],
    ['KHSX13', '2026-12-01', 'TP013', 'Nước tinh khiết 500ml',     '500ml', 1500],
    ['KHSX14', '2026-12-01', 'TP014', 'Nước tinh khiết 1,5L',      '1.5L',  900],
    ['KHSX15', '2026-12-02', 'TP015', 'Nước tinh khiết bình 19L',  '19L',   500],
    ['KHSX16', '2026-12-02', 'TP016', 'Nước khoáng có ga 330ml',   '330ml', 850],
    ['KHSX17', '2026-12-03', 'TP017', 'Trà xanh 455ml',            '455ml', 1200],
    ['KHSX18', '2026-12-03', 'TP018', 'Trà chanh 455ml',           '455ml', 1100],
    ['KHSX19', '2026-12-04', 'TP019', 'Nước tăng lực 250ml',       '250ml', 750],
    ['KHSX20', '2026-12-04', 'TP020', 'Nước điện giải 500ml',      '500ml', 1050]
  ];

  const STATUS = {
    cho_duyet: { label: 'Chờ duyệt', cls: 'bg-amber-50 text-[#B45309] border-[#F59E0B]/40' },
    da_duyet:  { label: 'Đã duyệt',  cls: 'bg-green-50 text-[#16A34A] border-[#16A34A]/40' }
  };
  const orderStatus = (rs) => (rs.some((r) => r.status === 'cho_duyet') ? 'cho_duyet' : 'da_duyet');
  const stBadge = (s) => `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold border ${STATUS[s].cls}">${STATUS[s].label}</span>`;

  const KEY = 'kho_state_v3';
  function load() {
    try {
      const s = JSON.parse(localStorage.getItem(KEY));
      if (s && Array.isArray(s.plans)) return s;
    } catch (e) {}
    return { plans: [], currentId: null, planSeq: 0 };
  }
  function save() {
    try { localStorage.setItem(KEY, JSON.stringify(S)); } catch (e) {}
  }

  let S = load();
  let computed = [];
  let buyingCode = null;
  let reopenNote = '';
  let planView = 'list';
  let listCache = [];
  let rangeFrom = '';
  let rangeTo = '';
  let purchaseRefresh = null;
  let purchaseSubmitting = false;

  const $ = (id) => document.getElementById(id);
  const pad = (n, l) => String(n).padStart(l, '0');
  const fmt = (n) => Number(n).toLocaleString('vi-VN', { maximumFractionDigits: 2 });
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const norm = (s) => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'D').trim().toLowerCase();
  const isoLocal = (d) => d.getFullYear() + '-' + pad(d.getMonth() + 1, 2) + '-' + pad(d.getDate(), 2);
  const isoToday = () => isoLocal(new Date());
  const dmy = (iso) => {
    if (!iso || iso === '—') return '—';
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
  };
  const curPlan = () => S.plans.find((p) => p.id === S.currentId) || null;

  async function purchaseRequest(body) {
    const options = body ? {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    } : {};
    const response = await fetch('/warehouse/api/purchase_orders.php', options);
    const data = await response.json();
    if (!response.ok) throw new Error(data.message);
    return data;
  }

  function applyPurchaseOrder(plan, order) {
    plan.orderId = order.orderId;
    plan.orderCreated = order.orderCreated;
    plan.requests = order.requests;
    plan.purchaseSynced = true;
  }

  async function sendPurchaseRequests(plan, requests) {
    if (!plan.purchaseKey) {
      plan.purchaseKey = Array.from(crypto.getRandomValues(new Uint8Array(16)), (n) => n.toString(16).padStart(2, '0')).join('');
      save();
    }
    const { order } = await purchaseRequest({ planKey: plan.purchaseKey, planCode: plan.id, fileName: plan.fileName, requests });
    S = load();
    const current = S.plans.find((p) => p.purchaseKey === order.planKey);
    if (current) {
      applyPurchaseOrder(current, order);
      save();
    }
    return order;
  }

  async function refreshPurchaseOrders() {
    S = load();
    if (!S.plans.some((p) => p.purchaseKey || p.requests.length)) return;
    const legacyPlanIds = S.plans.filter((p) => p.requests.length && !p.purchaseSynced).map((p) => p.id);
    for (const id of legacyPlanIds) {
      const plan = S.plans.find((p) => p.id === id);
      if (plan && !plan.purchaseSynced) await sendPurchaseRequests(plan, plan.requests);
    }
    const { orders } = await purchaseRequest();
    const byKey = new Map(orders.map((order) => [order.planKey, order]));
    S = load();
    for (const plan of S.plans) {
      const order = byKey.get(plan.purchaseKey);
      if (order) applyPurchaseOrder(plan, order);
    }
    save();
    if (planView === 'import') renderPlan();
    if (planView === 'list') renderList();
  }

  function syncPurchaseOrders() {
    if (!purchaseRefresh) {
      purchaseRefresh = refreshPurchaseOrders().finally(() => { purchaseRefresh = null; });
    }
    return purchaseRefresh;
  }

  function refreshPurchaseStatus() {
    if (!purchaseSubmitting) syncPurchaseOrders().catch(() => toast('Không thể đồng bộ đơn mua hàng. Vui lòng thử lại.', true));
  }

  function toast(msg, err) {
    const t = $('ppToast');
    t.textContent = msg;
    t.className = 'pp-toast' + (err ? ' err' : '');
    t.style.display = 'block';
    setTimeout(() => { t.style.display = 'none'; }, 3000);
  }

  function hashItems(items) {
    const s = items.map((x) => [norm(x.name), x.qty, norm(x.cap), norm(x.unit)].join('|')).join(';');
    let h = 5381;
    for (let i = 0; i < s.length; i++) h = ((h << 5) + h + s.charCodeAt(i)) | 0;
    return items.length + ':' + (h >>> 0).toString(36);
  }

  function toLiters(v) {
    const s = String(v).trim().toLowerCase().replace(',', '.');
    const n = parseFloat(s);
    if (!isFinite(n) || n <= 0) return 0;
    if (/ml/.test(s)) return n / 1000;
    if (/(l|lit|lít)\s*$/.test(s)) return n;
    return n >= 50 ? n / 1000 : n;
  }

  function downloadTemplate() {
    if (!window.XLSX) { toast('Không tải được thư viện Excel.', true); return; }
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(SAMPLE), 'Kế hoạch sản xuất');
    XLSX.writeFile(wb, 'du_lieu_ke_hoach_san_xuat.xlsx');
  }

  $('excelFile').addEventListener('change', (e) => {
    const f = e.target.files[0];
    if (!f) return;
    if (!window.XLSX) { toast('Không tải được thư viện Excel.', true); return; }
    const r = new FileReader();
    r.onload = (ev) => {
      try {
        const wb = XLSX.read(ev.target.result, { type: 'array' });
        const rows = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { defval: '', raw: true });
        if (!rows.length) { toast('File Excel không có dữ liệu', true); return; }
        const keys = Object.keys(rows[0]);
        const find = (k) => keys.find((x) => norm(x) === k);
        const kName = find('ten hang hoa');
        const kQty = find('so luong');
        const kCap = find('dung tich');
        const kUnit = find('don vi tinh');
        if (!kName || !kQty || !kCap || !kUnit) {
          toast('File thiếu cột: Tên hàng hóa, Số lượng, Dung tích, Đơn vị tính', true);
          return;
        }
        const items = rows.map((x) => ({
          name: String(x[kName]).trim(),
          qty: Number(x[kQty]),
          cap: String(x[kCap]).trim(),
          unit: String(x[kUnit]).trim()
        })).filter((x) => x.name || x.cap || x.qty);

        if (!items.length) { toast('File Excel không có dữ liệu', true); return; }
        S = load();
        const sig = hashItems(items);
        const now = new Date().toLocaleString('vi-VN');
        const old = S.plans.find((p) => p.sig === sig);
        if (old) {
          S.currentId = old.id;
          old.lastImportedAt = now;
          reopenNote = old.orderId
            ? `File này đã được lập kế hoạch (${old.id}). Đơn mua hàng ${old.orderId} đã lưu.`
            : `File này đã được import trước đó (${old.id}).`;
        } else {
          S.planSeq = (S.planSeq || 0) + 1;
          const np = {
            id: 'KHSX' + (20 + S.planSeq),
            sig,
            createdISO: isoToday(),
            fileName: f.name,
            importedAt: now,
            lastImportedAt: now,
            items,
            orderId: null,
            orderCreated: '',
            requests: [],
            confirmed: false
          };
          S.plans.push(np);
          S.currentId = np.id;
          reopenNote = '';
        }
        save();
        renderPlan();
      } catch (err) {
        toast('Không thể đọc file Excel.', true);
      }
      e.target.value = '';
    };
    r.readAsArrayBuffer(f);
  });

  function calcMaterials(items) {
    const valid = items.filter((x) => x.name && x.qty > 0 && toLiters(x.cap));
    const need = { NL002: 0, NL014: 0, NL016: 0, NL017: 0, NL003: 0, NL005: 0 };
    valid.forEach((x) => {
      const l = toLiters(x.cap);
      const sweet = norm(x.name).includes('ngot') || norm(x.name).includes('tra') || norm(x.name).includes('tang luc');
      need.NL002 += x.qty * l;
      need.NL014 += x.qty;
      need.NL016 += x.qty;
      need.NL017 += x.qty;
      if (sweet) {
        need.NL003 += x.qty * l * 0.08;
        need.NL005 += x.qty * l * 0.005;
      }
    });
    return materials.map((m) => {
      const n = Math.round((need[m.code] || 0) * 100) / 100;
      return { ...m, need: n, short: Math.max(0, Math.round((n - m.total) * 100) / 100) };
    }).filter((m) => m.need > 0);
  }

  function renderPlan() {
    const p = curPlan();
    const items = p ? p.items : [];
    const reqs = p ? p.requests : [];
    const errors = [];
    items.forEach((x, i) => {
      if (!x.name || !(x.qty > 0) || !toLiters(x.cap)) errors.push(`Dòng ${i + 1}: dữ liệu không hợp lệ`);
    });

    $('excelRows').innerHTML = items.length
      ? items.map((x, i) => `<tr><td>${i + 1}</td><td>${esc(x.name)}</td><td class="text-right">${isFinite(x.qty) ? fmt(x.qty) : esc(x.qty)}</td><td>${esc(x.cap)}</td><td>${esc(x.unit)}</td></tr>`).join('')
      : '<tr><td colspan="5" class="text-center py-6 text-slate-500">Chưa có dữ liệu Excel</td></tr>';
    $('importMsg').innerHTML = (reopenNote ? `<div class="p-2.5 rounded bg-blue-50 text-[#1565C0] text-xs mb-2">${esc(reopenNote)}</div>` : '')
      + (errors.length ? `<div class="p-2.5 rounded bg-red-50 text-[#DC2626] text-xs">${errors.map(esc).join('<br>')}</div>` : '');

    computed = items.length ? calcMaterials(items) : [];
    const body = $('matRows');
    if (!computed.length) {
      body.innerHTML = '<tr><td colspan="7" class="text-center py-6 text-slate-500">Chưa có dữ liệu nguyên vật liệu</td></tr>';
      $('matInfo').textContent = '';
      $('matMsg').innerHTML = '';
    } else {
      body.innerHTML = computed.map((m) => {
        const lack = m.short > 0;
        const rq = reqs.find((r) => r.code === m.code);
        const action = !lack
          ? '<span class="text-slate-400">—</span>'
          : rq
            ? `${stBadge(rq.status)} <span class="text-xs text-slate-500 ml-1">${p.orderId}</span>`
            : `<button type="button" class="btn-secondary btn-sm text-[#DC2626]" onclick="openBuy('${m.code}')">Yêu cầu mua hàng</button>`;
        return `<tr class="${lack ? 'pp-missing' : ''}"><td>${m.code}</td><td><b>${esc(m.name)}</b></td><td>${esc(m.unit)}</td><td class="text-right"><b>${fmt(m.total)}</b></td><td class="text-right"><b>${fmt(m.need)}</b></td><td class="text-right ${lack ? 'pp-short' : 'pp-ok'}">${fmt(m.short)}</td><td>${action}</td></tr>`;
      }).join('');
      const lacks = computed.filter((m) => m.short > 0);
      $('matInfo').textContent = `${computed.length} NVL · ${lacks.length} thiếu`;
      $('matMsg').innerHTML = (lacks.length
        ? `<div class="p-2.5 rounded bg-red-50 text-[#DC2626] text-xs">Thiếu nguyên vật liệu: ${lacks.map((m) => esc(m.name)).join(', ')}</div>`
        : '<div class="p-2.5 rounded bg-green-50 text-[#16A34A] text-xs">Tồn kho đáp ứng đủ nhu cầu sản xuất.</div>')
        + (p && p.confirmed ? '<div class="p-2.5 rounded bg-green-50 text-[#16A34A] text-xs mt-2 font-semibold">Đã xác nhận lập kế hoạch sản xuất.</div>' : '');
    }

    $('requestPanel').classList.toggle('hidden', !reqs.length);
    $('planOrderCode').textContent = reqs.length ? `${p.orderId} · ${STATUS[orderStatus(reqs)].label}` : '';
    $('requestRows').innerHTML = reqs.map((r, i) => `<tr><td>${i + 1}</td><td>${esc(r.name)}</td><td class="text-right">${fmt(r.qty)}</td><td>${esc(r.unit)}</td><td>${esc(r.need)}</td><td>${stBadge(r.status)}</td></tr>`).join('');
    updateConfirm();
    renderHistory();
  }

  function renderHistory() {
    const ps = [...S.plans].reverse();
    $('historyPanel').classList.toggle('hidden', !ps.length);
    $('historyInfo').textContent = `${ps.length} kế hoạch`;
    $('historyRows').innerHTML = ps.map((p) => {
      const lacks = calcMaterials(p.items).some((m) => m.short > 0);
      const st = p.confirmed
        ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-green-50 text-[#16A34A] border border-[#16A34A]/40">Đã xác nhận</span>'
        : p.orderId
          ? stBadge(orderStatus(p.requests))
          : lacks
            ? stBadge('cho_duyet')
            : '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-green-50 text-[#16A34A] border border-[#16A34A]/40">Đủ NVL</span>';
      return `<tr><td><b>${esc(p.id)}</b></td><td>${esc(p.fileName)}</td><td>${esc(p.importedAt)}</td><td class="text-right">${p.items.length}</td><td>${p.orderId || '—'}</td><td class="text-right">${p.requests.length}</td><td>${st}</td><td><button type="button" class="btn-secondary btn-sm" onclick="viewPlan('${p.id}')">Xem</button></td></tr>`;
    }).join('');
  }

  function viewPlan(id) {
    S = load();
    S.currentId = id;
    save();
    reopenNote = '';
    renderPlan();
  }

  function updateConfirm() {
    const p = curPlan();
    const reqs = p ? p.requests : [];
    const btn = $('confirmPlan');
    const hint = $('confirmHint');
    const unsent = computed.filter((m) => m.short > 0 && !reqs.some((r) => r.code === m.code));
    const open = reqs.filter((r) => r.status !== 'da_duyet');
    let msg = '';
    if (unsent.length) msg = `Còn ${unsent.length} nguyên vật liệu thiếu chưa gửi yêu cầu mua hàng`;
    else if (open.length) msg = `Đơn mua hàng ${p.orderId} chưa được duyệt (${open.length} dòng)`;
    const done = !!(p && p.confirmed);
    btn.disabled = !!msg || done;
    btn.innerHTML = done
      ? '<i class="fa-solid fa-check text-xs"></i> Đã xác nhận kế hoạch sản xuất'
      : '<i class="fa-solid fa-check text-xs"></i> Xác nhận lập kế hoạch sản xuất';
    hint.classList.toggle('hidden', !msg);
    hint.textContent = msg;
  }

  async function confirmPlan() {
    if (purchaseSubmitting) return;
    const planId = S.currentId;
    try {
      await syncPurchaseOrders();
    } catch (err) {
      toast('Không thể kiểm tra trạng thái đơn mua hàng. Vui lòng thử lại.', true);
      return;
    }
    S = load();
    const p = curPlan();
    if (!p) { toast('Vui lòng import file Excel trước khi xác nhận', true); return; }
    if (planId !== p.id || planView !== 'import' || $('confirmPlan').disabled) return;
    p.confirmed = true;
    save();
    renderPlan();
    toast('Lập kế hoạch sản xuất thành công!');
  }

  function openBuy(code) {
    const m = computed.find((x) => x.code === code);
    if (!m) return;
    buyingCode = code;
    $('bCode').value = m.code;
    $('bName').value = m.name;
    $('bShort').value = fmt(m.short);
    $('bUnit').value = m.unit;
    $('bQty').value = m.short;
    $('bNote').value = '';
    const d = new Date();
    d.setDate(d.getDate() + 3);
    $('bDate').value = isoLocal(d);
    $('buyModal').classList.add('active');
  }
  function closeBuy() { $('buyModal').classList.remove('active'); }
  async function submitBuy() {
    if (purchaseSubmitting) return;
    const m = computed.find((x) => x.code === buyingCode);
    const qty = Number($('bQty').value);
    if (!m || !Number.isFinite(qty) || qty <= 0) { toast('Số lượng cần mua phải lớn hơn 0', true); return; }
    if (!$('bDate').value) { toast('Vui lòng chọn ngày cần hàng', true); return; }
    const planId = S.currentId;
    const line = {
      code: m.code,
      name: m.name,
      qty,
      unit: m.unit,
      need: dmy($('bDate').value),
      note: $('bNote').value.trim()
    };
    purchaseSubmitting = true;
    $('submitPurchaseRequest').disabled = true;
    try {
      if (purchaseRefresh) await purchaseRefresh;
      S = load();
      const plan = S.plans.find((p) => p.id === planId);
      if (!plan || plan.confirmed) { closeBuy(); return; }
      const requests = plan.purchaseSynced ? [line] : [...plan.requests, line];
      const order = await sendPurchaseRequests(plan, requests);
      closeBuy();
      renderPlan();
      toast(`Đã gửi ${m.name} trong đơn ${order.orderId}`);
    } catch (err) {
      toast('Không thể gửi yêu cầu mua hàng. Vui lòng thử lại.', true);
    } finally {
      purchaseSubmitting = false;
      $('submitPurchaseRequest').disabled = false;
    }
  }

  function allListRows() {
    const seed = SEED_PLANS.map((r, i) => ({
      kind: 'seed',
      key: i,
      code: r[0],
      date: r[1],
      pcode: r[2],
      name: r[3],
      cap: r[4],
      qty: r[5],
      confirmed: true,
      items: [{ pcode: r[2], name: r[3], cap: r[4], qty: r[5], unit: r[2] === 'TP015' ? 'Bình' : 'Thùng' }]
    }));
    const real = S.plans.map((p) => {
      const names = [...new Set(p.items.map((x) => x.name).filter(Boolean))];
      const caps = [...new Set(p.items.map((x) => x.cap).filter(Boolean))];
      return {
        kind: 'real',
        key: p.id,
        code: p.id,
        date: p.createdISO || isoToday(),
        pcode: '—',
        name: names[0] ? names[0] + (names.length > 1 ? ` (+${names.length - 1})` : '') : '—',
        cap: caps.length > 1 ? 'Nhiều quy cách' : (caps[0] || '—'),
        qty: p.items.reduce((a, x) => a + (x.qty > 0 ? x.qty : 0), 0),
        confirmed: !!p.confirmed,
        items: p.items.map((x) => ({ pcode: '—', name: x.name, cap: x.cap, qty: x.qty, unit: x.unit || '—' }))
      };
    });
    return seed.concat(real);
  }

  function fillYears() {
    const sel = $('fYear');
    if (sel.options.length > 1) return;
    const y = new Date().getFullYear();
    for (let i = y - 2; i <= y + 1; i++) sel.add(new Option('Năm ' + i, String(i)));
  }

  function renderList() {
    fillYears();
    const kw = norm($('fSearch').value);
    const mo = $('fMonth').value;
    const yr = $('fYear').value;
    listCache = allListRows().filter((r) =>
      (!kw || norm(r.code).includes(kw))
      && (!mo || r.date.slice(5, 7) === mo)
      && (!yr || r.date.slice(0, 4) === yr)
      && (!rangeFrom || r.date >= rangeFrom)
      && (!rangeTo || r.date <= rangeTo)
    );
    $('lsTitle').textContent = `Danh sách kế hoạch sản xuất (${listCache.length})`;
    $('lsRows').innerHTML = listCache.length
      ? listCache.map((r, i) => `
        <tr>
          <td class="font-semibold text-[#1565C0]">${esc(r.code)}</td>
          <td>${dmy(r.date)}</td>
          <td class="text-right font-semibold">${fmt(r.qty)}</td>
          <td class="text-center">
            <button type="button" class="btn-secondary btn-sm" onclick="openDetail(${i})">
              <i class="fa-regular fa-eye text-xs"></i>
              Xem chi tiết
            </button>
          </td>
        </tr>`).join('')
      : '<tr><td colspan="4" class="text-center py-8 text-slate-500">Không có kế hoạch nào phù hợp</td></tr>';
  }

  function setChip(q) {
    document.querySelectorAll('.pp-chip').forEach((c) => c.classList.toggle('active', c.dataset.q === q));
  }
  function quickRange(q) {
    const t = new Date();
    rangeFrom = '';
    rangeTo = '';
    fillYears();
    $('fMonth').value = '';
    $('fYear').value = '';
    if (q === 'today') {
      rangeFrom = isoLocal(t);
      rangeTo = isoLocal(t);
    } else if (q === '7d') {
      const a = new Date(t);
      a.setDate(t.getDate() - 6);
      rangeFrom = isoLocal(a);
      rangeTo = isoLocal(t);
    } else if (q === 'month') {
      $('fMonth').value = pad(t.getMonth() + 1, 2);
      $('fYear').value = String(t.getFullYear());
    }
    setChip(q);
    renderList();
  }
  function periodChanged() {
    rangeFrom = '';
    rangeTo = '';
    setChip($('fMonth').value || $('fYear').value ? null : 'all');
    renderList();
  }
  function resetFilters() {
    $('fSearch').value = '';
    quickRange('all');
  }

  function openDetail(i) {
    const r = listCache[i];
    if (!r) return;
    const f = (l, v) => `<div><small>${l}</small><b>${esc(v)}</b></div>`;
    $('dtBadge').innerHTML = r.confirmed
      ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-green-50 text-[#16A34A] border border-[#16A34A]/40">Đã xác nhận</span>'
      : '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-amber-50 text-[#B45309] border border-[#F59E0B]/40">Chờ xử lý</span>';
    $('dtInfo').innerHTML = f('Mã kế hoạch sản xuất', r.code)
      + f('Ngày lập kế hoạch', dmy(r.date))
      + f('Người lập kế hoạch', PLANNER_NAME)
      + f('Trạng thái', r.confirmed ? 'Đã xác nhận' : 'Chờ xử lý');

    const hasCode = r.kind === 'seed';
    $('dtPcodeTh').classList.toggle('hidden', !hasCode);
    $('dtProducts').innerHTML = r.items.map((x) => `
      <tr>
        ${hasCode ? `<td class="font-semibold text-[#1565C0]">${esc(x.pcode)}</td>` : ''}
        <td>${esc(x.name)}</td>
        <td>${esc(x.cap)}</td>
        <td class="text-right font-semibold">${isFinite(x.qty) ? fmt(x.qty) : esc(x.qty)}</td>
        <td>${esc(x.unit)}</td>
      </tr>`).join('');

    const mats = calcMaterials(r.items);
    $('dtMats').innerHTML = mats.length
      ? mats.map((m) => `<tr><td>${m.code}</td><td>${esc(m.name)}</td><td>${esc(m.unit)}</td><td class="text-right">${fmt(m.need)}</td><td class="text-right font-semibold">${fmt(m.total)}</td></tr>`).join('')
      : '<tr><td colspan="5" class="text-center py-6 text-slate-500">Không có nguyên vật liệu</td></tr>';

    const c = $('dtContinue');
    c.classList.toggle('hidden', !(r.kind === 'real' && !r.confirmed));
    c.onclick = () => {
      S = load();
      S.currentId = r.key;
      save();
      reopenNote = '';
      planView = 'import';
      applyPlanView();
      renderPlan();
    };
    planView = 'detail';
    applyPlanView();
  }

  function applyPlanView() {
    $('planList').classList.toggle('hidden', planView !== 'list');
    $('planDetail').classList.toggle('hidden', planView !== 'detail');
    $('planImport').classList.toggle('hidden', planView !== 'import');
    window.scrollTo(0, 0);
  }
  function openImport() {
    S = load();
    S.currentId = null;
    save();
    reopenNote = '';
    planView = 'import';
    applyPlanView();
    renderPlan();
  }
  function ppBackAction() {
    if (planView !== 'list') {
      planView = 'list';
      applyPlanView();
      renderList();
    } else {
      window.location.href = '/warehouse/pages/dashboard.php';
    }
  }

  // Dropdown thông báo, user & sidebar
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
  function toggleNotifDrop() { document.getElementById('notifDrop').classList.toggle('hidden'); }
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

  applyPlanView();
  renderList();
  refreshPurchaseStatus();
  window.addEventListener('focus', refreshPurchaseStatus);
</script>
</body>
</html>
