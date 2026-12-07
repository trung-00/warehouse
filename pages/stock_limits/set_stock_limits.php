<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$user = getCurrentUser();
// Chỉ quản lý kho được mở trang định mức tồn kho.
if (($user['role'] ?? '') !== 'manager') {
    header('Location: ' . appUrl('/pages/dashboard.php'));
    exit;
}

$initials = getUserInitials($user['name']);
$unreadCount = getUnreadNotificationCount($user['role'], $user['id']);

$notifications = [];
$warehousesData = [];

try {
    $db = getDB();
    $notifStmt = $db->prepare("
        SELECT ma_thong_bao AS id, vai_tro_nhan AS recipient_role, ma_nguoi_nhan AS recipient_id,
               ma_su_co AS incident_id, tieu_de AS title, noi_dung AS message, da_doc AS is_read, ngay_tao AS created_at
        FROM thong_bao
        WHERE vai_tro_nhan = ? OR ma_nguoi_nhan = ?
        ORDER BY ngay_tao DESC LIMIT 5
    ");
    $notifStmt->execute([$user['role'], $user['id']]);
    $notifications = $notifStmt->fetchAll();

    // Lấy danh sách kho dùng để chia hàng hóa thành từng nhóm khi hiển thị.
    $whRows = $db->query("
        SELECT ma_kho AS id, ten_kho AS name, loai_kho AS type
        FROM danh_muc_kho
        WHERE loai_kho IN ('nguyen_lieu', 'thanh_pham')
        ORDER BY loai_kho ASC, ma_kho ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $itemStmt = $db->prepare("
        SELECT
            t.MaHangHoa AS ma,
            h.TenHangHoa AS ten,
            h.DonViTinh AS dvt,
            t.SoLuongTon AS ton,
            t.TonToiThieu AS min,
            t.TonToiDa AS max,
            DATE_FORMAT(MIN(l.NgaySanXuat), '%d/%m/%Y') AS nsx,
            DATE_FORMAT(MIN(l.HanSuDung), '%d/%m/%Y') AS hsd,
            DATEDIFF(MIN(l.HanSuDung), CURDATE()) AS days_left
        FROM ton_kho t
        INNER JOIN hang_hoa h ON t.MaHangHoa = h.MaHangHoa
        LEFT JOIN lo_hang l ON l.MaKho = t.MaKho AND l.MaHangHoa = t.MaHangHoa AND l.SoLuongTon > 0
        WHERE t.MaKho = ?
        GROUP BY t.MaHangHoa, h.TenHangHoa, h.DonViTinh, t.SoLuongTon, t.TonToiThieu, t.TonToiDa
        ORDER BY t.MaHangHoa ASC
    ");

    // Đọc hàng của từng kho và chuẩn bị dữ liệu tồn, định mức và hạn sử dụng.
    foreach ($whRows as $wh) {
        $itemStmt->execute([$wh['id']]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as &$it) {
            $it['ton'] = (int)$it['ton'];
            $it['min'] = $it['min'] !== null ? (int)$it['min'] : null;
            $it['max'] = $it['max'] !== null ? (int)$it['max'] : null;
            $daysLeft = $it['days_left'] !== null ? (int)$it['days_left'] : 999;
            if ($daysLeft < 0) {
                $it['tt'] = 'Hết hạn';
            } elseif ($daysLeft < 90) {
                $it['tt'] = 'Sắp hết hạn';
            } else {
                $it['tt'] = 'Còn hạn';
            }
            unset($it['days_left']);
        }
        unset($it);

        $warehousesData[] = [
            'ma'    => $wh['id'],
            'ten'   => $wh['name'],
            'loai'  => $wh['type'] === 'nguyen_lieu' ? 'NL' : 'TP',
            'items' => $items,
        ];
    }
} catch (Exception $e) {
    $notifications = [];
    $warehousesData = [];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Thiết lập định mức tồn kho — Quản Lý Kho</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= appUrl('/assets/css/dashboard.css') ?>">
  <style>
    .sl-crumb {
      padding: 14px 18px 0;
      font-size: 13px;
      color: var(--bd-text-muted);
    }
    .sl-crumb a {
      color: var(--bd-primary);
      cursor: pointer;
      font-weight: 500;
    }
    .sl-crumb a:hover {
      text-decoration: underline;
    }
    .sl-table tbody tr.sl-row {
      cursor: pointer;
    }
    .sl-table tbody tr.sl-row:hover {
      background: #f8fafc;
    }
    .sl-code {
      color: var(--bd-primary);
      font-weight: 600;
    }
    .sl-ok { color: var(--bd-success); font-weight: 500; }
    .sl-warn { color: var(--bd-warning); font-weight: 500; }
    .sl-bad { color: var(--bd-danger); font-weight: 500; }
    .sl-mut { color: var(--bd-text-muted); }

    .sl-form {
      padding: 20px 18px;
      max-width: 760px;
    }
    .sl-form h2 {
      margin: 0 0 16px;
      font-size: 16px;
      font-weight: 600;
      color: var(--bd-text);
    }
    .sl-info {
      display: grid;
      grid-template-columns: 180px 1fr;
      border: 1px solid var(--bd-border);
      border-radius: 6px;
      overflow: hidden;
      margin-bottom: 20px;
      font-size: 13px;
    }
    .sl-info div {
      padding: 9px 14px;
      border-bottom: 1px solid var(--bd-border);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .sl-info div:nth-last-child(-n+2) {
      border-bottom: 0;
    }
    .sl-info .k {
      background: #f8fafc;
      color: var(--bd-text-muted);
      font-weight: 600;
    }
    .sl-fld {
      display: grid;
      grid-template-columns: 180px 260px;
      gap: 8px 0;
      align-items: center;
      margin-bottom: 8px;
      font-size: 13px;
    }
    .sl-fld label {
      font-weight: 600;
      color: var(--bd-text);
    }
    .sl-fld input.err {
      border-color: var(--bd-danger);
    }
    .sl-msg {
      color: var(--bd-danger);
      min-height: 20px;
      margin: 8px 0 16px;
      font-size: 13px;
    }
    .sl-act {
      display: flex;
      gap: 10px;
    }
    .sl-toast {
      position: fixed;
      top: 68px;
      left: 50%;
      transform: translateX(-50%);
      background: var(--bd-success);
      color: #ffffff;
      padding: 10px 20px;
      border-radius: 6px;
      font-size: 13px;
      font-weight: 600;
      display: none;
      z-index: 80;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }
  </style>
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<?php $activePage = 'stock-limits'; require __DIR__ . '/../../includes/sidebar.php'; ?>

<div id="overlay" onclick="closeSidebar()"></div>

<!-- ═══════════════ MAIN WRAPPER ═══════════════ -->
<div id="main-wrap">
  <?php renderTopbar([['label' => 'Thiết lập định mức tồn kho']], 'Toàn hệ thống (Quản lý)'); ?>

  <main class="dashboard-main dashboard-main-wide">
    <div class="mb-3">
      <button type="button" class="btn-secondary btn-sm" onclick="slBackAction()">
        <i class="fa-solid fa-arrow-left text-xs"></i>
        Quay lại
      </button>
    </div>
    <section class="amis-panel">
      <div class="amis-tabs" role="tablist">
        <button type="button" class="amis-tab active">
          <span>Thiết lập định mức tồn kho</span>
        </button>
      </div>
      <div id="slApp"></div>
    </section>
  </main>
</div>

<!-- Modal xác nhận -->
<div class="modal-overlay" id="slOv">
  <div class="modal-box" style="max-width: 440px;">
    <div class="modal-box-header">
      <div class="modal-box-title" id="slDt"></div>
    </div>
    <div class="modal-box-body">
      <p class="text-sm text-slate-600" id="slDp"></p>
    </div>
    <div class="modal-box-footer">
      <button type="button" class="btn-secondary" id="slDn">Quay lại</button>
      <button type="button" class="btn-primary" id="slDy">Xác nhận</button>
    </div>
  </div>
</div>

<div class="sl-toast" id="slToast"></div>

<script>
  const KHO = <?= json_encode($warehousesData, JSON_UNESCAPED_UNICODE) ?>;
  const LOAI = { NL: 'Kho nguyên liệu', TP: 'Kho thành phẩm' };
  const app = document.getElementById('slApp');
  const fmt = (v) => (v == null ? '' : Number(v).toLocaleString('vi-VN'));
  const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const stCls = (t) => (t === 'Còn hạn' ? 'sl-ok' : t === 'Sắp hết hạn' ? 'sl-warn' : 'sl-bad');
  const NA = '<span class="sl-mut">Chưa thiết lập</span>';

  let khoSel = null;
  let itemSel = null;
  let q = '';
  let loaiF = 'all';

  // Bước 1: Danh sách kho
  function viewKho() {
    khoSel = null;
    itemSel = null;
    const rows = KHO.filter((k) =>
      (loaiF === 'all' || k.loai === loaiF) &&
      (k.ma + ' ' + k.ten).toLowerCase().includes(q.toLowerCase())
    );

    app.innerHTML = `
      <div class="amis-toolbar">
        <div class="amis-toolbar-left">
          <div class="amis-search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" class="amis-search-input" id="slQ" aria-label="Tìm kho" value="${esc(q)}">
          </div>
          <select id="slLf" class="amis-filter-select">
            <option value="all">Loại kho: Tất cả</option>
            <option value="NL">Kho nguyên liệu</option>
            <option value="TP">Kho thành phẩm</option>
          </select>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="custom-table sl-table">
          <thead>
            <tr>
              <th>Mã kho</th>
              <th>Tên kho</th>
              <th>Loại kho</th>
              <th>Số mặt hàng</th>
            </tr>
          </thead>
          <tbody>
            ${rows.map((k) => `
              <tr class="sl-row" data-k="${esc(k.ma)}">
                <td class="sl-code">${esc(k.ma)}</td>
                <td>${esc(k.ten)}</td>
                <td>${LOAI[k.loai]}</td>
                <td>${k.items.length}</td>
              </tr>
            `).join('') || '<tr><td colspan="4" class="text-center py-8 text-slate-500">Không tìm thấy kho</td></tr>'}
          </tbody>
        </table>
      </div>
    `;

    document.getElementById('slLf').value = loaiF;
    document.getElementById('slQ').oninput = (e) => {
      q = e.target.value;
      const p = e.target.selectionStart;
      viewKho();
      const n = document.getElementById('slQ');
      n.focus();
      n.setSelectionRange(p, p);
    };
    document.getElementById('slLf').onchange = (e) => {
      loaiF = e.target.value;
      viewKho();
      document.getElementById('slLf').focus();
    };
    app.querySelectorAll('tr[data-k]').forEach((r) => {
      r.onclick = () => {
        khoSel = KHO.find((k) => k.ma === r.dataset.k);
        viewItems();
      };
    });
  }

  // Bước 2: Danh sách nguyên liệu / thành phẩm trong kho (20 dòng)
  function viewItems() {
    const tp = khoSel.loai === 'TP';
    const ten = tp ? 'thành phẩm' : 'nguyên liệu';
    const cols = ['Mã ' + ten, 'Tên ' + ten, 'Đơn vị tính', 'Tình trạng', 'Số lượng tồn']
      .concat(tp ? ['Ngày sản xuất'] : [], ['Hạn sử dụng', 'Mức tối thiểu', 'Mức tối đa']);

    app.innerHTML = `
      <div class="sl-crumb"><a id="slBk">Danh sách kho</a> / ${esc(khoSel.ma)} - ${esc(khoSel.ten)}</div>
      <div class="overflow-x-auto mt-3">
        <table class="custom-table sl-table">
          <thead>
            <tr>${cols.map((c) => `<th>${c}</th>`).join('')}</tr>
          </thead>
          <tbody>
            ${khoSel.items.map((it) => `
              <tr class="sl-row" data-i="${esc(it.ma)}">
                <td class="sl-code">${esc(it.ma)}</td>
                <td>${esc(it.ten)}</td>
                <td>${it.dvt ? esc(it.dvt) : '<span class="sl-mut">-</span>'}</td>
                <td class="${stCls(it.tt)}">${esc(it.tt)}</td>
                <td class="sl-bad font-semibold">${fmt(it.ton)}</td>
                ${tp ? `<td>${esc(it.nsx || '-')}</td>` : ''}
                <td>${esc(it.hsd || '-')}</td>
                <td class="${it.min != null ? 'sl-bad font-semibold' : ''}">${it.min != null ? fmt(it.min) : NA}</td>
                <td class="${it.max != null ? 'sl-bad font-semibold' : ''}">${it.max != null ? fmt(it.max) : NA}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    `;

    document.getElementById('slBk').onclick = viewKho;
    app.querySelectorAll('tr[data-i]').forEach((r) => {
      r.onclick = () => {
        itemSel = khoSel.items.find((i) => i.ma === r.dataset.i);
        viewForm();
      };
    });
  }

  // Bước 3: Nhập định mức tồn kho
  function viewForm() {
    const tp = khoSel.loai === 'TP';
    const it = itemSel;
    const info = [
      ['Kho', `${khoSel.ma} - ${khoSel.ten}`],
      [tp ? 'Mã thành phẩm' : 'Mã nguyên liệu', it.ma],
      [tp ? 'Tên thành phẩm' : 'Tên nguyên liệu', it.ten],
      ['Đơn vị tính', it.dvt || '-'],
      ['Tình trạng', it.tt],
      ['Số lượng tồn', fmt(it.ton)]
    ];
    if (tp) info.push(['Ngày sản xuất', it.nsx || '-']);
    info.push(['Hạn sử dụng', it.hsd || '-']);

    app.innerHTML = `
      <div class="sl-crumb"><a id="slBk">Danh sách kho</a> / <a id="slBk2">${esc(khoSel.ma)} - ${esc(khoSel.ten)}</a> / ${esc(it.ma)}</div>
      <div class="sl-form">
        <div class="sl-info">
          ${info.map(([k, v]) => `<div class="k">${esc(k)}</div><div class="${k === 'Số lượng tồn' ? 'sl-bad font-semibold' : ''}">${esc(v)}</div>`).join('')}
        </div>
        <div class="sl-fld">
          <label for="slMn">Mức tồn kho tối thiểu</label>
          <input id="slMn" class="form-control" inputmode="decimal" value="${it.min ?? ''}">
        </div>
        <div class="sl-fld">
          <label for="slMx">Mức tồn kho tối đa</label>
          <input id="slMx" class="form-control" inputmode="decimal" value="${it.max ?? ''}">
        </div>
        <div class="sl-msg" id="slMsg"></div>
        <div class="sl-act">
          <button type="button" class="btn-primary" id="slSave">Lưu</button>
          <button type="button" class="btn-secondary" id="slCancel">Hủy</button>
        </div>
      </div>
    `;

    document.getElementById('slBk').onclick = viewKho;
    document.getElementById('slBk2').onclick = viewItems;

    document.getElementById('slSave').onclick = () => {
      const mnEl = document.getElementById('slMn');
      const mxEl = document.getElementById('slMx');
      const msgEl = document.getElementById('slMsg');
      const a = mnEl.value.trim().replace(',', '.');
      const b = mxEl.value.trim().replace(',', '.');

      const fail = (t, focusField) => {
        msgEl.textContent = t;
        mnEl.classList.toggle('err', focusField !== 'mx');
        mxEl.classList.toggle('err', focusField !== 'mn');
        (focusField === 'mx' ? mxEl : mnEl).focus();
      };

      mnEl.classList.remove('err');
      mxEl.classList.remove('err');
      const num = /^-?\d+(\.\d+)?$/;
      if (!num.test(a) || !num.test(b)) {
        return fail('Dữ liệu không hợp lệ: mức tồn kho phải là số. Vui lòng nhập lại.');
      }
      if (+a < 0 || +b < 0) {
        return fail('Dữ liệu không hợp lệ: mức tồn kho không được là số âm. Vui lòng nhập lại.');
      }
      if (+a > +b) {
        return fail('Mức tồn kho tối thiểu không được lớn hơn mức tồn kho tối đa.');
      }
      msgEl.textContent = '';

      confirmBox(
        'Xác nhận lưu định mức',
        `Lưu mức tối thiểu ${fmt(+a)} và mức tối đa ${fmt(+b)} (${it.dvt}) cho "${it.ten}" tại ${khoSel.ten}?`,
        'Xác nhận lưu',
        async () => {
          const res = await fetch(<?= json_encode(appUrl('/api/stock_limits.php')) ?>, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({
              ma_kho: khoSel.ma,
              ma_hang_hoa: it.ma,
              ton_toi_thieu: +a,
              ton_toi_da: +b
            })
          });
          const data = await res.json();
          if (!res.ok || !data.success) {
            msgEl.textContent = data.message || 'Không thể lưu định mức tồn kho.';
            return;
          }
          it.min = data.ton_toi_thieu;
          it.max = data.ton_toi_da;
          toast(data.message || 'Thiết lập định mức thành công');
          viewItems();
        }
      );
    };

    document.getElementById('slCancel').onclick = () => {
      confirmBox(
        'Xác nhận hủy',
        'Các thay đổi định mức vừa nhập sẽ bị hủy và định mức hiện tại được giữ nguyên.',
        'Xác nhận',
        viewKho
      );
    };
  }

  function confirmBox(title, body, yesText, fn) {
    const ov = document.getElementById('slOv');
    document.getElementById('slDt').textContent = title;
    document.getElementById('slDp').textContent = body;
    const dy = document.getElementById('slDy');
    dy.textContent = yesText;
    ov.classList.add('active');
    document.getElementById('slDn').onclick = () => ov.classList.remove('active');
    dy.onclick = () => {
      ov.classList.remove('active');
      fn();
    };
  }

  function toast(text) {
    const e = document.getElementById('slToast');
    e.textContent = text;
    e.style.display = 'block';
    setTimeout(() => { e.style.display = 'none'; }, 2500);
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
  function toggleNotifDrop() {
    document.getElementById('notifDrop').classList.toggle('hidden');
  }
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

  function slBackAction() {
    if (itemSel) {
      viewItems();
    } else if (khoSel) {
      viewKho();
    } else {
      window.location.href = <?= json_encode(appUrl('/pages/dashboard.php')) ?>;
    }
  }

  viewKho();
</script>
</body>
</html>
