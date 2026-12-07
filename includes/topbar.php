<?php
/**
 * Render thanh menu nằm ngang phía trên (Topbar) dùng chung cho toàn hệ thống
 * Bố cục basic giống mẫu: Logo Kho hàng + Tên đơn vị | Thanh tìm kiếm | Nút thông báo | Logo nhân viên (NV)
 */
function renderTopbar($breadcrumbs = [], $branchLabel = null) {
    // Lấy thông tin người đang đăng nhập để chuẩn bị tên, kho và thông báo trên thanh đầu trang.
    $user = getCurrentUser();
    if (!$user) return;

    $initials = getUserInitials($user['name']);
    $unreadCount = getUnreadNotificationCount($user['role'], $user['id']);
    $branchText = $branchLabel ?? ($user['warehouse_name'] ?? 'Toàn hệ thống');

    $notifications = [];
    try {
        $db = getDB();
        $notifStmt = $db->prepare("
            SELECT ma_thong_bao AS id, vai_tro_nhan AS recipient_role, ma_nguoi_nhan AS recipient_id,
               ma_su_co AS incident_id, tieu_de AS title, noi_dung AS message, da_doc AS is_read, ngay_tao AS created_at
        FROM notifications
            WHERE (vai_tro_nhan = ? AND ma_nguoi_nhan IS NULL) OR ma_nguoi_nhan = ?
            ORDER BY ngay_tao DESC LIMIT 5
        ");
        $notifStmt->execute([$user['role'], $user['id']]);
        $notifications = $notifStmt->fetchAll();
    } catch (Exception $e) {
        $notifications = [];
    }
    ?>
    <header id="topbar">
      <button onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded hover:bg-slate-100 text-[#1E293B]" type="button" aria-label="Mở menu">
        <i class="fa-solid fa-bars text-base"></i>
      </button>

      <!-- Logo & Tên kho/đơn vị giống mẫu -->
      <a href="<?= appUrl('/pages/dashboard.php') ?>" class="topbar-logo" style="text-decoration: none;">
        <span class="topbar-logo-mark">▦</span>
        <span>Kho hàng</span>
      </a>

      <div class="hidden sm:flex items-center gap-1.5 text-[13px] text-slate-500 min-w-0">
        <span class="truncate max-w-[200px]"><?= htmlspecialchars($branchText) ?></span>
        <?php foreach ($breadcrumbs as $idx => $bc): ?>
          <span class="text-slate-300">/</span>
          <?php if (!empty($bc['url']) && $idx < count($breadcrumbs) - 1): ?>
            <a href="<?= htmlspecialchars($bc['url']) ?>" class="text-slate-500 hover:text-[#1565C0] truncate">
              <?= htmlspecialchars($bc['label']) ?>
            </a>
          <?php else: ?>
            <span class="breadcrumb-label truncate"><?= htmlspecialchars($bc['label']) ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>

      <!-- Thanh tìm kiếm -->
      <div class="topbar-search-wrap hidden md:flex flex-1 max-w-sm ml-auto">
        <i class="fa-solid fa-magnifying-glass topbar-search-icon"></i>
        <input
          type="search"
          id="topbarSearchInput"
          class="topbar-search-input"
          aria-label="Tìm kiếm"
          autocomplete="off"
        />
      </div>

      <!-- Nhóm bên phải: Nút thông báo & Logo nhân viên (vd: Nguyễn Văn B -> NV) -->
      <div class="flex items-center gap-2.5 ml-auto md:ml-0">
        <!-- Nút thông báo -->
        <div class="relative" id="notifWrap">
          <button class="bell-btn" onclick="toggleNotifDrop()" type="button" title="Thông báo hệ thống" aria-label="Thông báo">
            <i class="fa-regular fa-bell text-sm"></i>
            <?php if ($unreadCount > 0): ?>
              <span class="bell-dot"></span>
            <?php endif; ?>
          </button>

          <div id="notifDrop" class="hidden absolute right-0 top-full mt-2 w-96 max-w-[92vw] bg-white border border-slate-200 rounded-md z-50 p-3.5 shadow-md">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5 mb-2.5">
              <span class="text-sm font-bold text-[#1E293B] uppercase">Thông báo hệ thống</span>
              <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-[#1565C0]"><?= $unreadCount ?> mới</span>
            </div>
            <?php if (empty($notifications)): ?>
              <p class="text-sm text-slate-500 py-4 text-center">Không có thông báo mới</p>
            <?php else: ?>
              <div class="space-y-2.5 max-h-72 overflow-y-auto">
                <?php foreach ($notifications as $n):
                    $incidentPage = match ($user['role']) {
                        'staff' => 'report.php',
                        'manager' => 'handle.php',
                        default => null,
                    };
                    $incidentLink = $incidentPage && !empty($n['incident_id'])
                        ? appUrl('/pages/incidents/') . $incidentPage . '?id=' . rawurlencode($n['incident_id'])
                        : null;
                ?>
                  <div class="p-3 bg-slate-50 border border-slate-100 rounded">
                    <div class="flex items-center justify-between gap-2">
                      <?php if ($incidentLink): ?>
                        <a class="text-sm font-bold text-blue-700 hover:underline" href="<?= htmlspecialchars($incidentLink) ?>"><?= htmlspecialchars($n['title']) ?></a>
                      <?php else: ?>
                        <p class="text-sm font-bold text-[#1E293B]"><?= htmlspecialchars($n['title']) ?></p>
                      <?php endif; ?>
                      <span class="text-xs text-slate-400 whitespace-nowrap"><?= date('H:i d/m', strtotime($n['created_at'])) ?></span>
                    </div>
                    <p class="text-[13.5px] leading-relaxed text-slate-600 mt-1"><?= htmlspecialchars($n['message']) ?></p>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Logo nhân viên (vd: Nguyễn Văn B -> NV) -->
        <div class="relative" id="userDropWrap">
          <button id="userDropBtn" onclick="toggleDrop()" type="button" class="flex items-center gap-2 px-2 py-1 rounded border border-transparent hover:border-slate-200 hover:bg-slate-50">
            <div class="kv-avatar w-7 h-7 text-xs flex-shrink-0" title="<?= htmlspecialchars($user['name']) ?>"><?= htmlspecialchars($initials) ?></div>
            <div class="hidden sm:block text-left leading-tight">
              <p class="text-xs font-bold text-[#1E293B] whitespace-nowrap"><?= htmlspecialchars($user['name']) ?></p>
            </div>
            <i class="fa-solid fa-chevron-down text-slate-400 hidden sm:block text-[10px]"></i>
          </button>

          <div id="userDrop">
            <div class="user-drop-header">
              <div class="flex items-center gap-2.5">
                <div class="kv-avatar w-9 h-9 text-sm flex-shrink-0"><?= htmlspecialchars($initials) ?></div>
                <div class="min-w-0">
                  <p class="text-sm font-bold text-[#1E293B] truncate"><?= htmlspecialchars($user['name']) ?></p>
                  <p class="text-xs text-slate-500 truncate">@<?= htmlspecialchars($user['username']) ?></p>
                  <span class="<?= getRoleBadgeClass($user['role']) ?> inline-block mt-1">
                    <?= getRoleLabel($user['role']) ?>
                  </span>
                </div>
              </div>
            </div>
            <div class="user-drop-body">
              <a href="<?= appUrl('/auth/logout.php') ?>" class="user-drop-logout">
                <i class="fa-solid fa-arrow-right-from-bracket text-xs w-4 text-center"></i>
                <span>Đăng xuất</span>
              </a>
            </div>
          </div>
        </div>
      </div>
    </header>

    <script>
      (function () {
        if (typeof window.toggleDrop !== 'function') {
          window.toggleDrop = function () {
            const d = document.getElementById('userDrop');
            if (d) d.style.display = (d.style.display === 'none' || d.style.display === '') ? 'block' : 'none';
          };
        }
        if (typeof window.toggleNotifDrop !== 'function') {
          window.toggleNotifDrop = function () {
            const nd = document.getElementById('notifDrop');
            if (nd) nd.classList.toggle('hidden');
          };
        }
        if (typeof window.toggleSidebar !== 'function') {
          window.toggleSidebar = function () {
            const sb = document.getElementById('sidebar');
            const ov = document.getElementById('overlay');
            if (sb) sb.classList.toggle('open');
            if (ov && sb) ov.style.display = sb.classList.contains('open') ? 'block' : 'none';
          };
        }
        if (typeof window.closeSidebar !== 'function') {
          window.closeSidebar = function () {
            const sb = document.getElementById('sidebar');
            const ov = document.getElementById('overlay');
            if (sb) sb.classList.remove('open');
            if (ov) ov.style.display = 'none';
          };
        }

        document.addEventListener('click', function (e) {
          const uw = document.getElementById('userDropWrap');
          const ud = document.getElementById('userDrop');
          if (uw && ud && !uw.contains(e.target)) ud.style.display = 'none';

          const nw = document.getElementById('notifWrap');
          const nd = document.getElementById('notifDrop');
          if (nw && nd && !nw.contains(e.target)) nd.classList.add('hidden');
        });

        const searchInput = document.getElementById('topbarSearchInput');
        if (searchInput) {
          document.addEventListener('keydown', function (e) {
            if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA' && document.activeElement.tagName !== 'SELECT') {
              e.preventDefault();
              searchInput.focus();
            } else if (e.key === 'Escape' && document.activeElement === searchInput) {
              searchInput.value = '';
              searchInput.dispatchEvent(new Event('input'));
              searchInput.blur();
            }
          });

          searchInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            const rows = document.querySelectorAll('.custom-table tbody tr, table tbody tr');
            rows.forEach(function (tr) {
              if (tr.querySelector('td[colspan]')) return;
              const text = (tr.textContent || '').toLowerCase();
              tr.style.display = (!q || text.includes(q)) ? '' : 'none';
            });
            const cards = document.querySelectorAll('.info-card');
            if (rows.length === 0 && cards.length > 0) {
              cards.forEach(function (card) {
                const text = (card.textContent || '').toLowerCase();
                card.style.display = (!q || text.includes(q)) ? '' : 'none';
              });
            }
          });
        }
      })();
    </script>
    <?php
}
