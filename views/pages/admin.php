<?php
declare(strict_types=1);

$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'preparing' => 'Đang chuẩn bị',
    'shipping' => 'Đang giao hàng',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
];
$statusBadgeColors = [
    'pending' => 'amber',
    'preparing' => 'blue',
    'shipping' => 'blue',
    'completed' => 'green',
    'cancelled' => 'red',
];
$statusTransitions = [
    'pending' => ['preparing', 'cancelled'],
    'preparing' => ['shipping', 'cancelled'],
    'shipping' => ['completed'],
    'completed' => [],
    'cancelled' => [],
];
$payStatusLabels = [
    'paid' => ['label' => 'Đã thanh toán', 'color' => 'green'],
    'pending_verify' => ['label' => 'Chờ đối soát', 'color' => 'amber'],
    'unpaid' => ['label' => 'Chưa thanh toán', 'color' => 'gray'],
];
$payMethodLabels = [
    'cod' => 'Tiền mặt (COD)',
    'vietqr' => 'VietQR',
    'ewallet' => 'Ví điện tử',
];
$cancelStatusLabels = [
    'pending' => ['label' => 'Chờ duyệt', 'color' => 'amber'],
    'approved' => ['label' => 'Đã duyệt hủy', 'color' => 'green'],
    'rejected' => ['label' => 'Đã từ chối', 'color' => 'red'],
];
$contactStatusLabels = [
    'new' => ['label' => 'Mới tiếp nhận', 'color' => 'amber'],
    'in_progress' => ['label' => 'Đang xử lý', 'color' => 'blue'],
    'resolved' => ['label' => 'Đã xử lý', 'color' => 'green'],
];
$roleLabels = [
    'admin' => 'Quản trị viên',
    'staff' => 'Nhân viên',
    'customer' => 'Khách hàng',
];
$logEventLabels = [
    'privileged_login' => 'Đăng nhập quản trị',
    'login_failed' => 'Đăng nhập thất bại',
    'account_locked' => 'Khóa tự động',
    'admin_lock' => 'Khóa tài khoản',
    'admin_unlock' => 'Mở khóa tài khoản',
    'create_privileged' => 'Tạo tài khoản nội bộ',
    'register' => 'Đăng ký khách hàng',
    'password_reset' => 'Đặt lại mật khẩu',
    'password_change' => 'Đổi mật khẩu',
    'otp_requested' => 'Yêu cầu OTP',
    'admin_order_status' => 'Cập nhật đơn hàng',
    'admin_payment_verify' => 'Xác nhận thanh toán',
    'admin_cancel_request' => 'Xử lý hủy đơn',
    'admin_save_product' => 'Lưu sản phẩm',
    'admin_toggle_product' => 'Ẩn/hiện sản phẩm',
    'admin_save_category' => 'Lưu danh mục',
    'admin_delete_category' => 'Xóa danh mục',
    'admin_delete_product' => 'Xóa sản phẩm',
    'admin_save_promotion' => 'Cập nhật ưu đãi sản phẩm',
    'admin_stock_adjust' => 'Điều chỉnh tồn kho',
    'admin_save_recipe' => 'Lưu công thức',
    'admin_toggle_recipe' => 'Ẩn/hiện công thức',
    'admin_delete_recipe' => 'Xóa công thức',
    'admin_save_coupon' => 'Lưu voucher',
    'admin_toggle_coupon' => 'Bật/tắt voucher',
    'admin_save_blog' => 'Lưu bài viết',
    'admin_toggle_blog' => 'Ẩn/hiện bài viết',
    'admin_moderate_review' => 'Kiểm duyệt đánh giá',
    'admin_reply_contact' => 'Xử lý liên hệ',
    'admin_chatbot_settings' => 'Cấu hình AI Chatbot',
];

$pendingCancelCount = count(array_filter($cancelRequests ?? [], static fn(array $r): bool => ($r['status'] ?? '') === 'pending'));
$newContactCount = (int) ($stats['new_contacts'] ?? 0);

// Dữ liệu sản phẩm rút gọn phục vụ chọn liên kết công thức
$linkableProducts = array_map(static function (array $p): array {
    return [
        'id' => (int) $p['id'],
        'name' => (string) $p['name'],
        'category_name' => (string) $p['category_name'],
        'is_hidden' => !empty($p['is_hidden']),
        'stock_status' => (string) ($p['stock_status'] ?? 'in_stock'),
        'variants' => array_map(static fn(array $v): array => [
            'option_index' => (int) $v['option_index'],
            'short_label' => (string) $v['short_label'],
            'unit_amount' => (float) $v['unit_amount'],
            'unit_type' => (string) $v['unit_type'],
            'price' => (int) $v['price'],
            'stock_qty' => (int) $v['stock_qty'],
        ], $p['variants'] ?? []),
    ];
}, $products ?? []);
?>
<main class="php-page-container bm-admin-workspace" id="bm-admin-workspace">
  <aside class="bm-workspace-sidebar" aria-label="Điều hướng quản trị BakeMate">
    <div class="bm-workspace-brand-row">
      <a class="bm-workspace-brand" href="<?= App::e(App::url('?c=admin&a=index')) ?>">
        <img src="<?= App::e(App::asset('images/logo.jpg')) ?>" alt="BakeMate">
        <span>HỆ THỐNG QUẢN TRỊ</span>
      </a>
      <button type="button" class="bm-sidebar-toggle" id="bm-sidebar-toggle" title="Thu gọn / mở rộng menu" aria-label="Thu gọn menu">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>

    <nav class="bm-workspace-menu" aria-label="Các chức năng Admin">
      <?php
      $menuGroups = [
          'Tổng quan' => [
              ['key' => 'overview', 'label' => 'Tổng quan', 'icon' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>'],
          ],
          'Vận hành cửa hàng' => [
              ['key' => 'categories', 'label' => 'Danh mục', 'icon' => '<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>'],
              ['key' => 'promotions', 'label' => 'Ưu đãi sản phẩm', 'icon' => '<path d="M4 4h8l8 8-8 8-8-8Z"/><circle cx="8" cy="8" r="1"/>'],
              ['key' => 'orders', 'label' => 'Đơn hàng', 'count' => $pendingCancelCount, 'icon' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="8" y="2" rx="1"/>'],
              ['key' => 'products', 'label' => 'Sản phẩm & Tồn kho', 'icon' => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>'],
              ['key' => 'coupons', 'label' => 'Ưu đãi & Voucher', 'icon' => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M9 9h.01"/><path d="M15 15h.01"/><path d="m15 9-6 6"/>'],
          ],
          'Quản lý nội dung' => [
              ['key' => 'recipes', 'label' => 'Công thức làm bánh', 'icon' => '<path d="M12 2a4 4 0 0 0-4 4v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2h-2V6a4 4 0 0 0-4-4Z"/><path d="M8 14h8"/><path d="M8 18h5"/>'],
              ['key' => 'blog', 'label' => 'Bài viết & Blog', 'icon' => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>'],
          ],
          'Chăm sóc khách hàng' => [
              ['key' => 'reviews', 'label' => 'Đánh giá sản phẩm', 'icon' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>'],
              ['key' => 'contacts', 'label' => 'Tin nhắn liên hệ', 'count' => $newContactCount, 'icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
              ['key' => 'chatbot', 'label' => 'AI Chatbot', 'icon' => '<path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>'],
          ],
          'Quản trị hệ thống' => [
              ['key' => 'users', 'label' => 'Tài khoản', 'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
              ['key' => 'security-logs', 'label' => 'Nhật ký bảo mật', 'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="M12 8v4"/><path d="M12 16h.01"/>'],
          ],
      ];
      foreach ($menuGroups as $groupTitle => $items): ?>
        <div class="bm-nav-group-label"><?= App::e($groupTitle) ?></div>
        <?php foreach ($items as $item):
          $isFirst = $item['key'] === 'overview';
        ?>
          <button type="button"
                  class="bm-side-link js-admin-tab-btn <?= $isFirst ? 'is-active' : '' ?>"
                  data-tab="<?= App::e($item['key']) ?>"
                  data-title="<?= App::e($item['label']) ?>"
                  aria-current="<?= $isFirst ? 'page' : 'false' ?>">
            <span class="bm-side-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?= $item['icon'] ?></svg>
            </span>
            <span class="bm-side-label"><?= App::e($item['label']) ?></span>
            <?php if (!empty($item['count'])): ?>
              <span class="bm-nav-count"><?= (int) $item['count'] ?></span>
            <?php endif; ?>
          </button>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>

    <div class="bm-workspace-sidebar-bottom">
      <span class="bm-workspace-role">Quản trị viên</span>
      <strong><?= App::e($currentUser['full_name'] ?? 'Quản trị viên') ?></strong>
      <div class="bm-sidebar-bottom-links">
        <a href="<?= App::e(App::url('')) ?>">Xem cửa hàng</a>
        <a href="<?= App::e(App::url('?c=auth&a=logout')) ?>" style="color:#b91c1c;">Đăng xuất</a>
      </div>
    </div>
  </aside>

  <div class="bm-workspace-content">
    <div class="bm-workspace-topline">
      <div class="bm-workspace-breadcrumb">
        BakeMate <span>/</span> Quản trị <span>/</span> <strong id="bm-admin-breadcrumb-cur">Tổng quan</strong>
      </div>
      <div class="bm-workspace-topline-actions">
        <button type="button" class="btn btn--outline btn--sm" id="admin-refresh-workspace">Làm mới dữ liệu</button>
        <span class="bm-workspace-dot"></span>
        <a href="<?= App::e(App::url('?c=auth&a=profile')) ?>" title="Thông tin tài khoản"><?= App::e($currentUser['full_name'] ?? 'Quản trị viên') ?></a>
        <a href="<?= App::e(App::url('?c=staff&a=index')) ?>" class="btn btn--outline btn--sm">Khu vực nhân viên</a>
        <a href="<?= App::e(App::url('')) ?>" class="btn btn--outline btn--sm">Xem cửa hàng</a>
        <a href="<?= App::e(App::url('?c=auth&a=logout')) ?>" class="btn btn--outline btn--sm" style="color:#b91c1c;border-color:#fca5a5;">Đăng xuất</a>
      </div>
    </div>

    <!-- PANEL 1: TỔNG QUAN -->
    <section class="js-admin-panel" data-panel="overview">
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Báo cáo &amp; Vận hành</span>
          <h1>Tổng quan cửa hàng</h1>
          <p>Xin chào, <?= App::e($currentUser['full_name'] ?? 'Quản trị viên') ?>. Theo dõi doanh thu đã thanh toán và các công việc cần xử lý.</p>
        </div>
      </header>

      <div class="bm-dash-filter-bar">
        <div class="bm-range-pills" role="group" aria-label="Bộ lọc thời gian">
          <button type="button" class="bm-range-pill js-dash-range" data-range="today">Hôm nay</button>
          <button type="button" class="bm-range-pill js-dash-range" data-range="7d">7 ngày</button>
          <button type="button" class="bm-range-pill js-dash-range" data-range="30d">30 ngày</button>
          <button type="button" class="bm-range-pill js-dash-range is-active" data-range="all">Tất cả</button>
        </div>
        <div class="bm-custom-date-wrap">
          <input type="date" id="dash-date-from" class="form-input" style="min-height:34px;" aria-label="Từ ngày">
          <span>→</span>
          <input type="date" id="dash-date-to" class="form-input" style="min-height:34px;" aria-label="Đến ngày">
          <button type="button" id="dash-date-apply" class="btn btn--outline btn--sm">Áp dụng</button>
        </div>
      </div>

      <div class="bm-workspace-kpis" aria-label="Chỉ số kinh doanh">
        <div class="bm-kpi">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Doanh thu đã thanh toán</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="2" x2="12" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span></div>
          <strong id="kpi-paid-revenue"><?= App::e(App::formatCurrency((int) ($stats['paid_revenue'] ?? 0))) ?></strong>
          <small id="kpi-paid-orders-sub"><?= (int) ($stats['paid_orders_count'] ?? 0) ?> đơn đã thanh toán &amp; không hủy</small>
        </div>
        <button type="button" class="bm-kpi is-clickable js-admin-goto" data-target="orders">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Tổng đơn hàng</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg></span></div>
          <strong id="kpi-total-orders"><?= (int) ($stats['total_orders'] ?? 0) ?></strong>
          <small id="kpi-pending-orders-sub"><?= (int) ($stats['pending_orders'] ?? 0) ?> đơn chờ xác nhận</small>
        </button>
        <button type="button" class="bm-kpi is-clickable js-admin-goto" data-target="products">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Sản phẩm đang kinh doanh</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/></svg></span></div>
          <strong id="kpi-active-products"><?= (int) ($stats['active_products'] ?? 0) ?></strong>
          <small id="kpi-public-recipes"><?= (int) ($stats['total_recipes'] ?? 0) ?> công thức đang công khai</small>
        </button>
        <button type="button" class="bm-kpi is-clickable js-admin-goto" data-target="users" data-user-role="customer">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Tổng số khách hàng</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></span></div>
          <strong id="kpi-total-customers"><?= (int) ($stats['total_customers'] ?? 0) ?></strong>
          <small>Tài khoản khách hàng trên hệ thống</small>
        </button>
      </div>

      <div class="bm-workspace-kpis" aria-label="Doanh số và chuẩn bị giao">
        <div class="bm-kpi"><span class="bm-kpi-label">Sản phẩm chờ bàn giao</span><strong id="kpi-awaiting-dispatch"><?= (int) $stats['awaiting_dispatch_qty'] ?></strong><small>Đơn đang chuẩn bị</small></div>
        <div class="bm-kpi"><span class="bm-kpi-label">Số lượng đã bán</span><strong id="kpi-sold-qty"><?= (int) $stats['sold_qty'] ?></strong><small>Đơn đã thanh toán</small></div>
        <div class="bm-kpi"><span class="bm-kpi-label">Giá trị đơn trung bình</span><strong id="kpi-average-order"><?= App::e(App::formatCurrency($stats['average_paid_order'])) ?></strong><small>Đơn đã thanh toán</small></div>
      </div>
      <p id="dash-previous-period" class="bm-card-sub" hidden></p>

      <div class="bm-overview-grid">
        <div class="php-card">
          <h2 class="bm-card-title">Biểu đồ doanh thu đã thanh toán</h2>
          <p class="bm-card-sub">Thống kê theo ngày từ các đơn hàng đã thanh toán và không bị hủy.</p>
          <div class="bm-chart-box" id="dash-revenue-chart">
            <?php
            $series = $stats['revenue_series'] ?? [];
            $maxRev = 1;
            foreach ($series as $pt) {
                $maxRev = max($maxRev, (int) ($pt['revenue'] ?? 0));
            }
            ?>
            <?php if (empty($series)): ?>
              <div class="bm-empty-state">Chưa có dữ liệu đơn hàng trong khoảng thời gian đã chọn.</div>
            <?php else: ?>
              <div class="bm-bar-chart">
                <?php foreach ($series as $pt):
                  $rev = (int) ($pt['revenue'] ?? 0);
                  $pct = (int) round(($rev / $maxRev) * 100);
                  $lbl = date('d/m', strtotime((string) $pt['day_key']));
                ?>
                  <div class="bm-bar-col" title="<?= App::e($lbl . ': ' . App::formatCurrency($rev) . ' (' . (int) $pt['orders_count'] . ' đơn)') ?>">
                    <span class="bm-bar-val"><?= $rev > 0 ? App::e(number_format($rev / 1000, 0) . 'k') : '0' ?></span>
                    <div class="bm-bar-track"><div class="bm-bar-fill" style="height:<?= $pct ?>%;"></div></div>
                    <span class="bm-bar-lbl"><?= App::e($lbl) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="php-card">
          <h2 class="bm-card-title">Công việc cần xử lý</h2>
          <p class="bm-card-sub">Nhấn vào từng mục để mở danh sách đã lọc tương ứng.</p>
          <div class="bm-quick-list">
            <button type="button" class="bm-quick-item js-admin-goto" data-target="orders" data-order-status="pending">
              <span><strong>Đơn chờ xác nhận</strong><small>Kiểm tra và xác nhận đơn mới</small></span>
              <span class="bm-quick-count" id="todo-pending-orders"><?= (int) ($stats['pending_orders'] ?? 0) ?></span>
            </button>
            <button type="button" class="bm-quick-item js-admin-goto" data-target="orders" data-order-subtab="cancel-requests">
              <span><strong>Yêu cầu hủy đơn</strong><small>Duyệt hủy &amp; hoàn kho hoặc từ chối</small></span>
              <span class="bm-quick-count" id="todo-cancel-reqs"><?= $pendingCancelCount ?></span>
            </button>
            <button type="button" class="bm-quick-item js-admin-goto" data-target="products" data-product-stock="low">
              <span><strong>Biến thể sắp hết hàng</strong><small>Quy cách còn 1–10 sản phẩm</small></span>
              <span class="bm-quick-count" id="todo-low-stock"><?= (int) ($stats['low_stock_variants'] ?? 0) ?></span>
            </button>
            <button type="button" class="bm-quick-item js-admin-goto" data-target="contacts" data-contact-status="new">
              <span><strong>Tin nhắn liên hệ mới</strong><small>Yêu cầu cần phản hồi khách hàng</small></span>
              <span class="bm-quick-count" id="todo-new-contacts"><?= $newContactCount ?></span>
            </button>
          </div>
        </div>
      </div>

      <div class="bm-overview-grid bm-analytics-grid">
        <section class="php-card"><h2 class="bm-card-title">Số đơn theo ngày</h2><div class="bm-chart-box" id="dash-order-chart"></div></section>
        <section class="php-card"><h2 class="bm-card-title">Trạng thái đơn hàng</h2><div id="dash-status-chart"></div></section>
        <section class="php-card"><h2 class="bm-card-title">Sản phẩm bán chạy</h2><div id="dash-top-products"></div></section>
        <section class="php-card"><h2 class="bm-card-title">Giá trị hàng theo danh mục</h2><p class="bm-card-sub">Theo danh mục hiện tại, trước voucher và phí giao hàng.</p><div id="dash-category-chart"></div></section>
      </div>

      <div class="php-card">
        <div class="bm-panel-head">
          <div>
            <h2 class="bm-card-title">Đơn hàng gần đây</h2>
            <p class="bm-card-sub" style="margin-bottom:0;">Nhấn vào mã đơn để xem chi tiết đầy đủ.</p>
          </div>
          <button type="button" class="btn btn--outline btn--sm js-admin-goto" data-target="orders">Quản lý đơn hàng →</button>
        </div>
        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr><th>Mã đơn</th><th>Khách hàng</th><th>Thời gian</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th></tr>
            </thead>
            <tbody id="dash-recent-orders-tbody">
              <?php $recOrders = $stats['recent_orders'] ?? []; ?>
              <?php if (empty($recOrders)): ?>
                <tr><td colspan="6" class="bm-empty-state">Chưa có đơn hàng nào trong khoảng thời gian này.</td></tr>
              <?php else: ?>
                <?php foreach ($recOrders as $ro):
                  $ps = $payStatusLabels[$ro['payment_status']] ?? ['label' => $ro['payment_status'], 'color' => 'gray'];
                ?>
                  <tr>
                    <td><button type="button" class="btn btn--outline btn--sm js-admin-order-detail" data-order-id="<?= (int) $ro['id'] ?>"><strong>#<?= App::e($ro['order_code']) ?></strong></button></td>
                    <td><strong><?= App::e($ro['customer_name']) ?></strong><div style="font-size:12px;color:#8c6f5a;"><?= App::e($ro['customer_phone']) ?></div></td>
                    <td><?= App::e(date('d/m/Y H:i', strtotime((string) $ro['created_at']))) ?></td>
                    <td><strong><?= App::e(App::formatCurrency((int) $ro['total_amount'])) ?></strong></td>
                    <td><span class="bm-badge bm-badge--<?= $ps['color'] ?>"><?= App::e($ps['label']) ?></span></td>
                    <td><span class="bm-badge bm-badge--<?= $statusBadgeColors[$ro['status']] ?? 'gray' ?>"><?= App::e($statusLabels[$ro['status']] ?? $ro['status']) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- PANEL 2: ĐƠN HÀNG -->
    <section class="js-admin-panel" data-panel="orders" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Vận hành cửa hàng</span>
          <h1>Quản lý đơn hàng</h1>
          <p>Tra cứu, xử lý trạng thái đơn hàng, xác nhận thu tiền và duyệt yêu cầu hủy đơn.</p>
        </div>
      </header>

      <div class="bm-subtabs" role="tablist">
        <button type="button" class="bm-subtab-btn is-active js-order-subtab" data-subtab="all-orders">Tất cả đơn hàng (<?= count($orders) ?>)</button>
        <button type="button" class="bm-subtab-btn js-order-subtab" data-subtab="cancel-requests">Yêu cầu hủy đơn<?php if ($pendingCancelCount > 0): ?> <span class="bm-badge bm-badge--amber"><?= $pendingCancelCount ?></span><?php endif; ?></button>
      </div>

      <div class="php-card js-order-subpanel" data-subpanel="all-orders">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-order-search" placeholder="Tìm mã đơn, tên hoặc SĐT khách hàng..." aria-label="Tìm đơn hàng">
          </label>
          <select id="admin-order-status" class="form-input" aria-label="Lọc trạng thái đơn">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($statusLabels as $sk => $sl): ?>
              <option value="<?= App::e($sk) ?>"><?= App::e($sl) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="admin-order-pay-status" class="form-input" aria-label="Lọc trạng thái thanh toán">
            <option value="">Tất cả thanh toán</option>
            <option value="paid">Đã thanh toán</option>
            <option value="unpaid">Chưa thanh toán</option>
            <option value="pending_verify">Chờ đối soát</option>
          </select>
          <select id="admin-order-pay-method" class="form-input" aria-label="Lọc phương thức thanh toán">
            <option value="">Tất cả phương thức</option>
            <option value="cod">Tiền mặt (COD)</option>
            <option value="vietqr">VietQR</option>
            <option value="ewallet">Ví điện tử</option>
          </select>
          <input type="date" id="admin-order-from" class="form-input" aria-label="Từ ngày">
          <input type="date" id="admin-order-to" class="form-input" aria-label="Đến ngày">
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Mã đơn</th>
                <th>Ngày đặt</th>
                <th>Khách hàng</th>
                <th>Tổng tiền</th>
                <th>Thanh toán</th>
                <th>Trạng thái</th>
                <th style="text-align:right;">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o):
                $pInfo = $payStatusLabels[$o['payment_status']] ?? ['label' => $o['payment_status'], 'color' => 'gray'];
                $isSandboxOrder = VnPayService::isSandboxOrder($o);
                $pmLabel = $isSandboxOrder
                    ? 'VNPay Sandbox (Thử nghiệm – không tiền thật)'
                    : ($payMethodLabels[$o['payment_method']] ?? strtoupper((string) $o['payment_method']));
                $nextList = $statusTransitions[$o['status']] ?? [];
                if ($isSandboxOrder) {
                    $nextList = array_values(array_filter($nextList, static fn(string $st): bool => $st === 'cancelled'));
                }
                $dateIso = substr((string) ($o['created_at'] ?? ''), 0, 10);
              ?>
                <tr class="js-admin-order-row"
                    data-status="<?= App::e($o['status']) ?>"
                    data-pay-status="<?= App::e($o['payment_status']) ?>"
                    data-pay-method="<?= App::e($o['payment_method']) ?>"
                    data-date="<?= App::e($dateIso) ?>"
                    data-search="<?= App::e(mb_strtolower($o['order_code'] . ' ' . $o['customer_name'] . ' ' . $o['customer_phone'], 'UTF-8')) ?>">
                  <td><button type="button" class="btn btn--outline btn--sm js-admin-order-detail" data-order-id="<?= (int) $o['id'] ?>"><strong>#<?= App::e($o['order_code']) ?></strong></button></td>
                  <td><?= App::e(date('d/m/Y H:i', strtotime((string) $o['created_at']))) ?></td>
                  <td>
                    <strong><?= App::e($o['customer_name']) ?></strong>
                    <div style="font-size:12px;color:#8c6f5a;"><?= App::e($o['customer_phone']) ?> · <?= App::e($o['province']) ?></div>
                  </td>
                  <td style="white-space:nowrap;"><strong><?= App::e(App::formatCurrency((int) $o['total_amount'])) ?></strong></td>
                  <td>
                    <div style="font-size:12px;color:#6f5440;margin-bottom:3px;"><?= App::e($pmLabel) ?></div>
                    <span class="bm-badge bm-badge--<?= $pInfo['color'] ?>"><?= App::e($pInfo['label']) ?></span>
                  </td>
                  <td>
                    <?php if (empty($nextList)): ?>
                      <span class="bm-badge bm-badge--<?= $statusBadgeColors[$o['status']] ?? 'gray' ?>"><?= App::e($statusLabels[$o['status']] ?? $o['status']) ?></span>
                    <?php else: ?>
                      <select class="form-input js-admin-order-status" data-order-id="<?= (int) $o['id'] ?>" data-code="<?= App::e($o['order_code']) ?>" style="min-height:34px;padding:4px 8px;">
                        <option value="<?= App::e($o['status']) ?>" selected><?= App::e($statusLabels[$o['status']] ?? $o['status']) ?></option>
                        <?php foreach ($nextList as $ns): ?>
                          <option value="<?= App::e($ns) ?>"><?= App::e($statusLabels[$ns] ?? $ns) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="bm-actions-cell">
                      <?php if (OrderModel::canManuallyConfirmPayment($o)): ?>
                        <button type="button" class="btn btn--accent btn--sm js-admin-verify-pay" data-order-id="<?= (int) $o['id'] ?>" data-code="<?= App::e($o['order_code']) ?>" data-method="<?= App::e($o['payment_method']) ?>" data-amount="<?= App::e(App::formatCurrency((int) $o['total_amount'])) ?>">Xác nhận thu</button>
                      <?php endif; ?>
                      <button type="button" class="btn btn--outline btn--sm js-admin-order-detail" data-order-id="<?= (int) $o['id'] ?>">Chi tiết</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-orders-empty" class="bm-empty-state" hidden>Không tìm thấy đơn hàng nào phù hợp.</div>
        <div id="admin-orders-pager" class="bm-pagination"></div>
      </div>

      <div class="php-card js-order-subpanel" data-subpanel="cancel-requests" hidden>
        <?php if (empty($cancelRequests)): ?>
          <div class="bm-empty-state">Hiện chưa có yêu cầu hủy đơn nào từ khách hàng.</div>
        <?php else: ?>
          <div class="bm-table-scroll">
            <table>
              <thead>
                <tr><th>Mã đơn</th><th>Khách hàng</th><th>Thời gian gửi</th><th>Lý do hủy</th><th>Trạng thái YC</th><th style="text-align:right;">Thao tác</th></tr>
              </thead>
              <tbody>
                <?php foreach ($cancelRequests as $cr):
                  $cs = $cancelStatusLabels[$cr['status']] ?? ['label' => $cr['status'], 'color' => 'gray'];
                ?>
                  <tr>
                    <td><button type="button" class="btn btn--outline btn--sm js-admin-order-detail" data-order-id="<?= (int) $cr['order_id'] ?>"><strong>#<?= App::e($cr['order_code']) ?></strong></button></td>
                    <td><strong><?= App::e($cr['customer_name']) ?></strong><div style="font-size:12px;color:#8c6f5a;"><?= App::e($cr['customer_phone'] ?? '') ?></div></td>
                    <td><?= App::e(date('d/m/Y H:i', strtotime((string) $cr['created_at']))) ?></td>
                    <td>
                      <?= App::e($cr['reason']) ?>
                      <?php if (!empty($cr['admin_note'])): ?>
                        <div style="font-size:12px;color:#70452b;">Phản hồi: <?= App::e($cr['admin_note']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td><span class="bm-badge bm-badge--<?= $cs['color'] ?>"><?= App::e($cs['label']) ?></span></td>
                    <td>
                      <div class="bm-actions-cell">
                        <button type="button" class="btn btn--outline btn--sm js-admin-order-detail" data-order-id="<?= (int) $cr['order_id'] ?>">Xem đơn</button>
                        <?php if ($cr['status'] === 'pending'): ?>
                          <button type="button" class="btn btn--primary btn--sm js-admin-cancel-approve" data-id="<?= (int) $cr['id'] ?>" data-code="<?= App::e($cr['order_code']) ?>" data-paid="<?= ($cr['payment_status'] ?? '') === 'paid' ? '1' : '0' ?>">Chấp nhận</button>
                          <button type="button" class="btn btn--danger btn--sm js-admin-cancel-reject" data-id="<?= (int) $cr['id'] ?>" data-code="<?= App::e($cr['order_code']) ?>">Từ chối</button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- PANEL 3: SẢN PHẨM & TỒN KHO -->
    <section class="js-admin-panel" data-panel="products" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Vận hành cửa hàng</span>
          <h1>Sản phẩm &amp; Tồn kho</h1>
          <p>Quản lý danh mục sản phẩm, nhiều biến thể quy cách, mã SKU, giá bán và tồn kho.</p>
        </div>
        <button type="button" class="btn btn--primary btn--sm" id="btn-admin-new-prod">+ Thêm sản phẩm</button>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-prod-search" placeholder="Tìm theo tên, SKU hoặc thương hiệu..." aria-label="Tìm sản phẩm">
          </label>
          <select id="admin-prod-category" class="form-input" aria-label="Lọc danh mục">
            <option value="">Tất cả danh mục</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= App::e($cat['name']) ?>"><?= App::e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="admin-prod-stock" class="form-input" aria-label="Lọc tồn kho">
            <option value="">Tất cả tồn kho</option>
            <option value="in">Còn hàng</option>
            <option value="low">Sắp hết hàng (&le; 10)</option>
            <option value="out">Hết hàng (0)</option>
            <option value="coming_soon">Sắp mở bán</option>
          </select>
          <select id="admin-prod-vis" class="form-input" aria-label="Lọc hiển thị">
            <option value="">Tất cả hiển thị</option>
            <option value="visible">Đang hiển thị</option>
            <option value="hidden">Đã ẩn</option>
          </select>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Sản phẩm</th>
                <th>SKU</th>
                <th>Danh mục</th>
                <th>Giá bán</th>
                <th>Tồn kho</th>
                <th>Trạng thái</th>
                <th style="text-align:right;">Thao tác</th>
              </tr>
            </thead>
            <tbody id="admin-products-tbody">
              <?php foreach ($products as $p):
                $totStk = (int) ($p['total_stock_qty'] ?? 0);
                $hasLowStock = (bool) array_filter($p['variants'] ?? [], static fn(array $v): bool =>
                    (int) $v['stock_qty'] > 0 && (int) $v['stock_qty'] <= 10);
                $stkState = ($p['stock_status'] === 'coming_soon') ? 'coming_soon' : ($totStk <= 0 ? 'out' : ($hasLowStock ? 'low' : 'in'));
                $stkBadgeColor = $stkState === 'coming_soon' ? 'blue' : ($stkState === 'out' ? 'red' : ($stkState === 'low' ? 'amber' : 'green'));
                $stkBadgeText = $stkState === 'coming_soon' ? 'Sắp mở bán' : ($stkState === 'out' ? 'Hết hàng' : ($stkState === 'low' ? 'Có biến thể sắp hết' : 'Còn hàng'));
                $visVal = !empty($p['is_hidden']) ? 'hidden' : 'visible';
                $varCount = count($p['variants'] ?? []);
              ?>
                <tr class="js-admin-prod-row"
                    data-prod-id="<?= (int) $p['id'] ?>"
                    data-category="<?= App::e($p['category_name']) ?>"
                    data-stock="<?= $stkState ?>"
                    data-has-low-stock="<?= $hasLowStock ? '1' : '0' ?>"
                    data-vis="<?= $visVal ?>"
                    data-search="<?= App::e(mb_strtolower($p['name'] . ' ' . $p['brand_name'] . ' ' . ($p['sku_list'] ?? ''), 'UTF-8')) ?>">
                  <td>
                    <div class="bm-product-info">
                      <img src="<?= App::e(App::asset((string) ($p['primary_image'] ?? 'images/logo.jpg'))) ?>" alt="" loading="lazy">
                      <span>
                        <strong><?= App::e($p['name']) ?></strong>
                        <small><?= App::e($p['brand_name']) ?> · <?= $varCount ?> quy cách<?= !empty($p['has_recipe_link']) ? ' · Có liên kết công thức' : '' ?></small>
                      </span>
                    </div>
                  </td>
                  <td><code class="bm-sku"><?= App::e($p['default_sku'] ?? '') ?></code></td>
                  <td><?= App::e($p['category_name']) ?><?php if ($p['subCategories']): ?><div class="bm-card-sub"><?= App::e(implode(', ', $p['subCategories'])) ?></div><?php endif; ?></td>
                  <td><strong><?= App::e(App::formatCurrency((int) $p['default_price'])) ?></strong></td>
                  <td><strong><?= $totStk ?></strong> tổng tồn<div><span class="bm-badge bm-badge--<?= $stkBadgeColor ?>"><?= App::e($stkBadgeText) ?></span></div></td>
                  <td>
                    <span class="bm-badge bm-badge--<?= !empty($p['is_hidden']) ? 'gray' : 'green' ?>">
                      <?= !empty($p['is_hidden']) ? 'Đã ẩn' : 'Đang hiển thị' ?>
                    </span>
                  </td>
                  <td>
                    <div class="bm-actions-cell">
                      <button type="button" class="btn btn--outline btn--sm js-admin-toggle-vars" data-prod-id="<?= (int) $p['id'] ?>">Biến thể (<?= $varCount ?>)</button>
                      <button type="button" class="btn btn--outline btn--sm js-admin-edit-prod" data-prod='<?= App::e(json_encode($p, JSON_UNESCAPED_UNICODE)) ?>'>Sửa</button>
                      <button type="button" class="btn btn--outline btn--sm js-admin-hide-prod" data-id="<?= (int) $p['id'] ?>" data-hidden="<?= !empty($p['is_hidden']) ? '1' : '0' ?>" data-recipe-link="<?= !empty($p['has_recipe_link']) ? '1' : '0' ?>" data-name="<?= App::e($p['name']) ?>"><?= !empty($p['is_hidden']) ? 'Hiện lại' : 'Ẩn' ?></button>
                      <button type="button" class="btn btn--outline btn--sm js-admin-delete-prod" data-id="<?= (int) $p['id'] ?>" data-name="<?= App::e($p['name']) ?>">Xóa</button>
                    </div>
                  </td>
                </tr>
                <tr class="bm-variant-subrow js-admin-var-subrow" data-parent-prod="<?= (int) $p['id'] ?>" hidden>
                  <td colspan="7">
                    <div class="bm-table-scroll">
                      <table>
                        <thead><tr><th>SKU</th><th>Quy cách</th><th>Định lượng</th><th>Giá bán</th><th>Giá gốc</th><th>Tồn kho</th><th style="text-align:right;">Cập nhật kho</th></tr></thead>
                        <tbody>
                          <?php foreach (($p['variants'] ?? []) as $vr): ?>
                            <tr>
                              <td><code class="bm-sku"><?= App::e($vr['sku_display'] ?? '') ?></code></td>
                              <td><strong><?= App::e($vr['short_label']) ?></strong><?= !empty($vr['is_default']) ? ' <span class="bm-badge bm-badge--blue">Mặc định</span>' : '' ?></td>
                              <td><?= App::e($vr['unit_amount'] . ' ' . $vr['unit_type']) ?></td>
                              <td><?= App::e(App::formatCurrency((int) $vr['price'])) ?></td>
                              <td><?= App::e(App::formatCurrency((int) $vr['old_price'])) ?></td>
                              <td>
                                <?php $variantQty = (int) $vr['stock_qty']; ?>
                                <span class="bm-badge bm-badge--<?= $p['stock_status'] === 'coming_soon' ? 'blue' : ($variantQty === 0 ? 'red' : ($variantQty <= 10 ? 'amber' : 'green')) ?>">
                                  <?= $p['stock_status'] === 'coming_soon' ? 'Sắp mở bán' : ($variantQty === 0 ? 'Hết hàng' : ($variantQty <= 10 ? 'Sắp hết' : 'Còn hàng')) ?>
                                </span>
                                <input type="number" min="0" step="1" required aria-label="Tồn kho mới" class="form-input js-admin-quick-stock-inp" value="<?= (int) $vr['stock_qty'] ?>" style="width:88px;min-height:32px;">
                              </td>
                              <td style="text-align:right;">
                                <input type="text" class="form-input js-admin-quick-stock-note" maxlength="500" placeholder="Ghi chú" aria-label="Ghi chú điều chỉnh tồn kho">
                                <button type="button" class="btn btn--primary btn--sm js-admin-quick-stock-save"
                                  data-product-id="<?= (int) $p['id'] ?>"
                                  data-option-index="<?= (int) $vr['option_index'] ?>">Lưu kho</button>
                                <button type="button" class="btn btn--outline btn--sm js-admin-stock-history"
                                  data-product-id="<?= (int) $p['id'] ?>"
                                  data-option-index="<?= (int) $vr['option_index'] ?>"
                                  data-variant-label="<?= App::e($vr['short_label']) ?>">Lịch sử</button>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-prods-empty" class="bm-empty-state" hidden>Không tìm thấy sản phẩm nào phù hợp.</div>
        <div id="admin-prods-pager" class="bm-pagination"></div>
      </div>
    </section>

    <?php require dirname(__DIR__) . '/partials/admin-catalog-panels.php'; ?>

    <!-- PANEL 4: ƯU ĐÃI & VOUCHER -->
    <section class="js-admin-panel" data-panel="coupons" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Vận hành cửa hàng</span>
          <h1>Ưu đãi &amp; Voucher</h1>
          <p>Tạo mới, chỉnh sửa điều kiện áp dụng, giới hạn lượt dùng và thời hạn hiệu lực.</p>
        </div>
        <button type="button" class="btn btn--primary btn--sm" id="btn-admin-new-coupon">+ Tạo voucher</button>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-coupon-search" placeholder="Tìm theo mã hoặc mô tả chương trình..." aria-label="Tìm voucher">
          </label>
          <select id="admin-coupon-filter" class="form-input" aria-label="Lọc trạng thái voucher">
            <option value="">Tất cả trạng thái</option>
            <option value="active">Đang hoạt động</option>
            <option value="inactive">Đã tắt</option>
            <option value="expired">Hết hạn</option>
          </select>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr><th>Mã</th><th>Loại giảm giá</th><th>Giá trị</th><th>Đơn tối thiểu</th><th>Lượt dùng</th><th>Thời hạn</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr>
            </thead>
            <tbody>
              <?php foreach ($coupons as $cp):
                $isExpired = !empty($cp['expired_at']) && strtotime((string) $cp['expired_at']) < time();
                $cState = $isExpired ? 'expired' : (!empty($cp['is_active']) ? 'active' : 'inactive');
                $cBadge = $cState === 'active' ? ['Đang hoạt động', 'green'] : ($cState === 'expired' ? ['Hết hạn', 'red'] : ['Đã tắt', 'gray']);
                $scopeTxt = $cp['discount_scope'] === 'shipping' ? 'Phí vận chuyển' : 'Tiền hàng';
                $typeTxt = $cp['discount_type'] === 'percent' ? ($cp['discount_value'] . '%') : App::formatCurrency((int) $cp['discount_value']);
              ?>
                <tr class="js-admin-coupon-row"
                    data-state="<?= $cState ?>"
                    data-search="<?= App::e(mb_strtolower($cp['code'] . ' ' . $cp['description'], 'UTF-8')) ?>">
                  <td><strong><?= App::e($cp['code']) ?></strong><div style="font-size:12px;color:#8c6f5a;"><?= App::e($cp['description']) ?></div></td>
                  <td><?= App::e($scopeTxt) ?> (<?= $cp['discount_type'] === 'percent' ? 'Theo %' : 'Cố định' ?>)</td>
                  <td style="white-space:nowrap;"><strong><?= App::e($typeTxt) ?></strong></td>
                  <td style="white-space:nowrap;"><?= App::e(App::formatCurrency((int) $cp['min_subtotal'])) ?></td>
                  <td><?= (int) $cp['used_count'] ?> / <?= (int) $cp['usage_limit'] ?></td>
                  <td><?= !empty($cp['expired_at']) ? App::e(date('d/m/Y H:i', strtotime((string) $cp['expired_at']))) : 'Không giới hạn' ?></td>
                  <td><span class="bm-badge bm-badge--<?= $cBadge[1] ?>"><?= App::e($cBadge[0]) ?></span></td>
                  <td>
                    <div class="bm-actions-cell">
                      <button type="button" class="btn btn--outline btn--sm js-admin-edit-coupon" data-coupon='<?= App::e(json_encode($cp, JSON_UNESCAPED_UNICODE)) ?>'>Sửa</button>
                      <button type="button" class="btn btn--outline btn--sm js-admin-toggle-coupon" data-id="<?= (int) $cp['id'] ?>"><?= !empty($cp['is_active']) ? 'Tắt mã' : 'Bật mã' ?></button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-coupons-empty" class="bm-empty-state" hidden>Không có mã ưu đãi nào phù hợp.</div>
        <div id="admin-coupons-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 5: CÔNG THỨC LÀM BÁNH -->
    <section class="js-admin-panel" data-panel="recipes" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Quản lý nội dung &amp; Smart Recipe-to-Cart</span>
          <h1>Quản lý công thức làm bánh</h1>
          <p>Quản lý công thức, nguyên liệu, dụng cụ liên kết sản phẩm và kiểm thử quy đổi khẩu phần.</p>
        </div>
        <button type="button" class="btn btn--primary btn--sm" id="btn-admin-new-recipe">+ Thêm công thức</button>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-recipe-search" placeholder="Tìm theo tên công thức..." aria-label="Tìm công thức">
          </label>
          <select id="admin-recipe-cat" class="form-input" aria-label="Lọc danh mục công thức">
            <option value="">Tất cả danh mục</option>
            <option value="Bánh ngọt">Bánh ngọt</option>
            <option value="Bánh kem">Bánh kem</option>
            <option value="Bánh quy">Bánh quy</option>
            <option value="Bánh mì">Bánh mì</option>
            <option value="Tráng miệng">Tráng miệng</option>
          </select>
          <select id="admin-recipe-diff" class="form-input" aria-label="Lọc độ khó">
            <option value="">Tất cả độ khó</option>
            <option value="Dễ">Dễ</option>
            <option value="Trung bình">Trung bình</option>
            <option value="Khó">Khó</option>
          </select>
          <select id="admin-recipe-pub" class="form-input" aria-label="Lọc trạng thái công khai">
            <option value="">Tất cả trạng thái</option>
            <option value="1">Đang công khai</option>
            <option value="0">Đã ẩn</option>
          </select>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr><th>Công thức</th><th>Danh mục</th><th>Khẩu phần chuẩn</th><th>Thời gian &amp; Độ khó</th><th>Liên kết SP</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr>
            </thead>
            <tbody>
              <?php foreach ($recipes as $rc):
                $warns = $rc['link_warnings'] ?? [];
                $ingCnt = (int) ($rc['ingredients_count'] ?? 0);
                $linkedCnt = (int) ($rc['linked_ingredients_count'] ?? 0);
              ?>
                <tr class="js-admin-recipe-row"
                    data-cat="<?= App::e($rc['category']) ?>"
                    data-diff="<?= App::e($rc['difficulty']) ?>"
                    data-pub="<?= !empty($rc['is_published']) ? '1' : '0' ?>"
                    data-search="<?= App::e(mb_strtolower($rc['title'] . ' ' . $rc['category'], 'UTF-8')) ?>">
                  <td>
                    <div class="bm-product-info">
                      <img src="<?= App::e(App::asset((string) ($rc['image_path'] ?? 'images/about-baking.jpg'))) ?>" alt="" loading="lazy">
                      <span>
                        <strong><?= App::e($rc['title']) ?></strong>
                        <small><?= $ingCnt ?> nguyên liệu · <?= (int) ($rc['tools_count'] ?? 0) ?> dụng cụ · <?= (int) ($rc['steps_count'] ?? 0) ?> bước</small>
                      </span>
                    </div>
                  </td>
                  <td><?= App::e($rc['category']) ?></td>
                  <td><?= (int) $rc['default_servings'] ?> <?= App::e($rc['servings_unit']) ?></td>
                  <td><?= App::e($rc['time_label']) ?> · <?= App::e($rc['difficulty']) ?></td>
                  <td>
                    <?php if (empty($warns)): ?>
                      <span class="bm-badge bm-badge--green">Đủ liên kết (<?= $linkedCnt ?>/<?= $ingCnt ?>)</span>
                    <?php else: ?>
                      <span class="bm-badge bm-badge--amber" title="<?= App::e(implode(' | ', $warns)) ?>">Cảnh báo (<?= count($warns) ?>)</span>
                      <div style="font-size:11.5px;color:#b45309;margin-top:2px;"><?= App::e($warns[0]) ?></div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="bm-badge bm-badge--<?= !empty($rc['is_published']) ? 'green' : 'gray' ?>">
                      <?= !empty($rc['is_published']) ? 'Công khai' : 'Đã ẩn' ?>
                    </span>
                  </td>
                  <td>
                    <div class="bm-actions-cell">
                      <button type="button" class="btn btn--outline btn--sm js-admin-edit-recipe" data-id="<?= (int) $rc['id'] ?>">Sửa</button>
                      <a class="btn btn--outline btn--sm" href="<?= App::e(App::url('?c=recipe&a=detail&id=' . (int) $rc['id'])) ?>" target="_blank" rel="noopener">Xem trước</a>
                      <button type="button" class="btn btn--outline btn--sm js-admin-preview-recipe" data-id="<?= (int) $rc['id'] ?>">Thử Recipe-to-Cart</button>
                      <button type="button" class="btn btn--outline btn--sm js-admin-toggle-recipe" data-id="<?= (int) $rc['id'] ?>" data-pub="<?= !empty($rc['is_published']) ? '1' : '0' ?>"><?= !empty($rc['is_published']) ? 'Ẩn' : 'Hiện lại' ?></button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-recipes-empty" class="bm-empty-state" hidden>Không tìm thấy công thức nào phù hợp.</div>
        <div id="admin-recipes-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 6: BÀI VIẾT BLOG -->
    <section class="js-admin-panel" data-panel="blog" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Quản lý nội dung</span>
          <h1>Quản lý bài viết</h1>
          <p>Soạn thảo, chỉnh sửa ảnh đại diện, xem trước và quản lý trạng thái công khai bài viết Blog.</p>
        </div>
        <button type="button" class="btn btn--primary btn--sm" id="btn-admin-new-blog">+ Viết bài mới</button>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-blog-search" placeholder="Tìm theo tiêu đề bài viết..." aria-label="Tìm bài viết">
          </label>
          <select id="admin-blog-cat" class="form-input" aria-label="Lọc danh mục bài viết">
            <option value="">Tất cả danh mục</option>
            <option value="Bí quyết làm bánh">Bí quyết làm bánh</option>
            <option value="Hiểu về nguyên liệu">Hiểu về nguyên liệu</option>
            <option value="Kỹ thuật & dụng cụ">Kỹ thuật &amp; dụng cụ</option>
            <option value="Cảm hứng vào bếp">Cảm hứng vào bếp</option>
            <option value="Kiến thức làm bánh">Kiến thức làm bánh</option>
          </select>
          <select id="admin-blog-pub" class="form-input" aria-label="Lọc trạng thái bài viết">
            <option value="">Tất cả trạng thái</option>
            <option value="1">Đang công khai</option>
            <option value="0">Đã ẩn</option>
          </select>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr><th>Bài viết</th><th>Danh mục</th><th>Ngày đăng</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr>
            </thead>
            <tbody>
              <?php foreach ($blogPosts as $bp): ?>
                <tr class="js-admin-blog-row"
                    data-cat="<?= App::e($bp['category']) ?>"
                    data-pub="<?= !empty($bp['is_published']) ? '1' : '0' ?>"
                    data-search="<?= App::e(mb_strtolower($bp['title'] . ' ' . $bp['category'], 'UTF-8')) ?>">
                  <td>
                    <div class="bm-product-info">
                      <img src="<?= App::e(App::asset((string) ($bp['image_path'] ?? 'images/about-baking.jpg'))) ?>" alt="" loading="lazy">
                      <span><strong><?= App::e($bp['title']) ?></strong><small><?= App::e($bp['author']) ?> · <?= App::e($bp['read_time']) ?></small></span>
                    </div>
                  </td>
                  <td><?= App::e($bp['category']) ?></td>
                  <td><?= App::e($bp['published_at_label'] ?? '') ?></td>
                  <td>
                    <span class="bm-badge bm-badge--<?= !empty($bp['is_published']) ? 'green' : 'gray' ?>">
                      <?= !empty($bp['is_published']) ? 'Công khai' : 'Đã ẩn' ?>
                    </span>
                  </td>
                  <td>
                    <div class="bm-actions-cell">
                      <button type="button" class="btn btn--outline btn--sm js-admin-edit-blog" data-post='<?= App::e(json_encode($bp, JSON_UNESCAPED_UNICODE)) ?>'>Sửa</button>
                      <a class="btn btn--outline btn--sm" href="<?= App::e(App::url('?c=home&a=blogDetail&id=' . (int) $bp['id'])) ?>" target="_blank" rel="noopener">Xem trước</a>
                      <button type="button" class="btn btn--outline btn--sm js-admin-toggle-blog" data-id="<?= (int) $bp['id'] ?>" data-pub="<?= !empty($bp['is_published']) ? '1' : '0' ?>"><?= !empty($bp['is_published']) ? 'Ẩn' : 'Hiện lại' ?></button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-blog-empty" class="bm-empty-state" hidden>Không tìm thấy bài viết nào phù hợp.</div>
        <div id="admin-blog-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 7: ĐÁNH GIÁ SẢN PHẨM -->
    <section class="js-admin-panel" data-panel="reviews" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Chăm sóc khách hàng</span>
          <h1>Đánh giá sản phẩm</h1>
          <p>Kiểm duyệt hiển thị đánh giá của khách hàng. Không cho phép chỉnh sửa nội dung hoặc số sao đánh giá.</p>
        </div>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-review-search" placeholder="Tìm theo tên sản phẩm, người đánh giá hoặc nội dung..." aria-label="Tìm đánh giá">
          </label>
          <select id="admin-review-product" class="form-input" aria-label="Lọc sản phẩm">
            <option value="">Tất cả sản phẩm</option>
            <?php foreach ($products as $product): ?>
              <option value="<?= (int) $product['id'] ?>"><?= App::e($product['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="admin-review-rating" class="form-input" aria-label="Lọc số sao">
            <option value="">Tất cả số sao</option>
            <option value="5">5 sao</option>
            <option value="4">4 sao</option>
            <option value="3">3 sao</option>
            <option value="2">2 sao</option>
            <option value="1">1 sao</option>
          </select>
          <select id="admin-review-status" class="form-input" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="approved">Đang hiển thị</option>
            <option value="hidden">Đã ẩn</option>
          </select>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead><tr><th>Sản phẩm</th><th>Khách hàng</th><th>Số sao</th><th>Nội dung</th><th>Thời gian</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($reviews as $rv):
                $starBucket = (int) floor((float) $rv['rating']);
              ?>
                <tr class="js-admin-review-row"
                    data-product="<?= (int) $rv['product_id'] ?>"
                    data-rating="<?= $starBucket ?>"
                    data-status="<?= App::e($rv['status']) ?>"
                    data-search="<?= App::e(mb_strtolower($rv['product_name'] . ' ' . $rv['reviewer_name'] . ' ' . $rv['comment'], 'UTF-8')) ?>">
                  <td><strong><?= App::e($rv['product_name']) ?></strong></td>
                  <td><?= App::e($rv['reviewer_name']) ?></td>
                  <td style="white-space:nowrap;"><strong><?= App::e($rv['rating']) ?> / 5 ★</strong></td>
                  <td style="max-width:280px;"><?= App::e(mb_strimwidth((string) $rv['comment'], 0, 80, '...', 'UTF-8')) ?></td>
                  <td><?= App::e(date('d/m/Y H:i', strtotime((string) $rv['created_at']))) ?></td>
                  <td><span class="bm-badge bm-badge--<?= $rv['status'] === 'approved' ? 'green' : 'gray' ?>"><?= $rv['status'] === 'approved' ? 'Đang hiển thị' : 'Đã ẩn' ?></span></td>
                  <td>
                    <div class="bm-actions-cell">
                      <button type="button" class="btn btn--outline btn--sm js-admin-view-review" data-review='<?= App::e(json_encode($rv, JSON_UNESCAPED_UNICODE)) ?>'>Chi tiết</button>
                      <button type="button" class="btn btn--outline btn--sm js-admin-mod-review" data-id="<?= (int) $rv['id'] ?>" data-status="<?= $rv['status'] === 'approved' ? 'hidden' : 'approved' ?>"><?= $rv['status'] === 'approved' ? 'Ẩn' : 'Hiện lại' ?></button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-reviews-empty" class="bm-empty-state" hidden>Chưa có đánh giá nào phù hợp bộ lọc.</div>
        <div id="admin-reviews-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 8: TIN NHẮN LIÊN HỆ -->
    <section class="js-admin-panel" data-panel="contacts" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Chăm sóc khách hàng</span>
          <h1>Tin nhắn liên hệ</h1>
          <p>Theo dõi, ghi nhận nội dung phản hồi và lịch sử người xử lý các liên hệ từ khách hàng.</p>
        </div>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-contact-search" placeholder="Tìm theo tên, email hoặc chủ đề..." aria-label="Tìm liên hệ">
          </label>
          <select id="admin-contact-status" class="form-input" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="new">Mới tiếp nhận</option>
            <option value="in_progress">Đang xử lý</option>
            <option value="resolved">Đã xử lý</option>
          </select>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead><tr><th>Thời gian</th><th>Khách hàng</th><th>Chủ đề</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($contacts as $c):
                $cs = $contactStatusLabels[$c['status']] ?? ['label' => $c['status'], 'color' => 'gray'];
              ?>
                <tr class="js-admin-contact-row"
                    data-status="<?= App::e($c['status']) ?>"
                    data-search="<?= App::e(mb_strtolower($c['full_name'] . ' ' . $c['email'] . ' ' . $c['topic'], 'UTF-8')) ?>">
                  <td><?= App::e(date('d/m/Y H:i', strtotime((string) $c['created_at']))) ?></td>
                  <td><strong><?= App::e($c['full_name']) ?></strong><div style="font-size:12px;color:#8c6f5a;"><?= App::e($c['email']) ?></div></td>
                  <td><?= App::e($c['topic']) ?></td>
                  <td>
                    <span class="bm-badge bm-badge--<?= $cs['color'] ?>"><?= App::e($cs['label']) ?></span>
                    <?php if (!empty($c['handled_by_name'])): ?>
                      <div style="font-size:11.5px;color:#8c6f5a;margin-top:2px;">Xử lý: <?= App::e($c['handled_by_name']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:right;">
                    <button type="button" class="btn btn--outline btn--sm js-admin-open-contact" data-contact='<?= App::e(json_encode($c, JSON_UNESCAPED_UNICODE)) ?>'>Chi tiết</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-contacts-empty" class="bm-empty-state" hidden>Không có tin nhắn liên hệ nào phù hợp.</div>
        <div id="admin-contacts-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 9: CẤU HÌNH AI CHATBOT -->
    <?php
      $cb = is_array($chatbotSettings ?? null) ? $chatbotSettings : [];
      $cbEnabled = !empty($cb['enabled']);
      $cbProvider = (string) ($cb['provider'] ?? 'auto');
      $cbFallbackGemini = !isset($cb['fallback_to_gemini']) || !empty($cb['fallback_to_gemini']);
      $cbHfReady = !empty($cb['hf_configured']);
      $cbGemReady = !empty($cb['gemini_configured']);
    ?>
    <section class="js-admin-panel" data-panel="chatbot" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Chăm sóc khách hàng</span>
          <h1>Cấu hình AI Chatbot</h1>
          <p>Quản lý trạng thái hoạt động, nhà cung cấp AI được hỗ trợ, mô hình và hướng dẫn trả lời.</p>
        </div>
        <span id="admin-cb-status-pill" class="bm-badge bm-badge--<?= $cbEnabled ? 'green' : 'red' ?>">
          <?= $cbEnabled ? 'Chatbot đang bật' : 'Chatbot đang tắt' ?>
        </span>
      </header>

      <div class="php-card" style="display:grid;gap:16px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <span class="bm-badge bm-badge--<?= $cbHfReady ? 'green' : 'amber' ?>">Hugging Face: <?= $cbHfReady ? 'Đã cấu hình (.env)' : 'Chưa cấu hình (.env)' ?></span>
          <span class="bm-badge bm-badge--<?= $cbGemReady ? 'green' : 'amber' ?>">Google Gemini: <?= $cbGemReady ? 'Đã cấu hình (.env)' : 'Chưa cấu hình (.env)' ?></span>
        </div>

        <form id="admin-chatbot-form" style="display:grid;gap:14px;">
          <label style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid var(--bm-line);border-radius:10px;background:var(--bm-cream);cursor:pointer;">
            <span>
              <strong style="display:block;">Bật bong bóng trợ lý AI trên trang khách hàng</strong>
              <small style="color:var(--bm-quiet);">Tắt công tắc này sẽ ẩn widget chat và tạm dừng endpoint tư vấn.</small>
            </span>
            <input type="checkbox" id="admin-cb-enabled" name="enabled" value="1" <?= $cbEnabled ? 'checked' : '' ?> style="width:20px;height:20px;accent-color:#70452b;">
          </label>

          <div>
            <strong style="display:block;margin-bottom:8px;">Nhà cung cấp AI chính</strong>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:10px;">
              <?php
                $providerOptions = [
                    'auto' => ['title' => 'Tự động (Khuyên dùng)', 'desc' => 'Ưu tiên Hugging Face trước; tự động chuyển sang nhà cung cấp dự phòng khi cần.'],
                    'huggingface' => ['title' => 'Chỉ Hugging Face', 'desc' => 'Gọi Hugging Face Inference; quay về kho dữ liệu nội bộ nếu lỗi.'],
                    'gemini' => ['title' => 'Chỉ Google Gemini', 'desc' => 'Sử dụng trực tiếp mô hình Gemini đã cấu hình bên dưới.'],
                    'local' => ['title' => 'Chỉ dữ liệu nội bộ', 'desc' => 'Không gọi API bên ngoài, tra cứu trực tiếp công thức & sản phẩm BakeMate.'],
                ];
              ?>
              <?php foreach ($providerOptions as $pval => $pinfo): ?>
                <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:1.5px solid <?= $cbProvider === $pval ? '#70452b' : '#eadbc6' ?>;border-radius:10px;background:#fff;cursor:pointer;">
                  <input type="radio" name="provider" value="<?= App::e($pval) ?>" <?= $cbProvider === $pval ? 'checked' : '' ?> style="margin-top:3px;accent-color:#70452b;">
                  <span>
                    <strong style="display:block;font-size:13.5px;"><?= App::e($pinfo['title']) ?></strong>
                    <small style="color:var(--bm-quiet);line-height:1.4;display:block;margin-top:2px;"><?= App::e($pinfo['desc']) ?></small>
                  </span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <input type="checkbox" id="admin-cb-fallback-gemini" name="fallback_to_gemini" value="1" <?= $cbFallbackGemini ? 'checked' : '' ?> style="width:17px;height:17px;accent-color:#70452b;">
            <span>Tự động dự phòng sang Google Gemini khi Hugging Face hết hạn mức hoặc lỗi (chế độ Tự động)</span>
          </label>

          <div class="bm-form-grid">
            <div class="bm-field">
              <label for="admin-cb-hf-model">Mô hình Hugging Face</label>
              <input id="admin-cb-hf-model" name="hf_model" class="form-input" value="<?= App::e((string) ($cb['hf_model'] ?? 'Qwen/Qwen2.5-7B-Instruct:fastest')) ?>">
            </div>
            <div class="bm-field">
              <label for="admin-cb-gemini-model">Mô hình Google Gemini</label>
              <input id="admin-cb-gemini-model" name="gemini_model" class="form-input" value="<?= App::e((string) ($cb['gemini_model'] ?? 'gemini-3.5-flash-lite')) ?>">
            </div>
          </div>

          <div class="bm-field">
            <label for="admin-cb-note">Hướng dẫn hệ thống bổ sung cho AI</label>
            <textarea id="admin-cb-note" name="system_note" class="form-input" rows="2" maxlength="500" placeholder="Ví dụ: Tuần này nhắc khách mã CHAOBANMOI giảm 10% đơn đầu."><?= App::e((string) ($cb['system_note'] ?? '')) ?></textarea>
          </div>

          <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <button type="submit" id="admin-cb-save-btn" class="btn btn--primary btn--sm">Lưu cấu hình</button>
            <small id="admin-cb-updated" style="color:var(--bm-quiet);"><?= !empty($cb['updated_at']) ? 'Cập nhật gần nhất: ' . App::e((string) $cb['updated_at']) : '' ?></small>
          </div>
        </form>

        <div style="padding-top:14px;border-top:1px solid var(--bm-line);">
          <strong style="display:block;margin-bottom:8px;">Kiểm tra kết nối và phản hồi thực tế</strong>
          <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
            <input id="admin-cb-test-input" class="form-input" style="flex:1;min-width:240px;" value="Bột mì số 8 giá bao nhiêu và làm bánh gì ngon?" placeholder="Nhập câu hỏi thử nghiệm...">
            <button type="button" id="admin-cb-test-btn" class="btn btn--outline btn--sm">Kiểm tra chatbot</button>
          </div>
          <div id="admin-cb-test-output" hidden style="padding:12px 14px;border-radius:10px;border:1px solid var(--bm-line);background:var(--bm-cream);font-size:13.5px;white-space:pre-wrap;"></div>
        </div>
      </div>
    </section>

    <!-- PANEL 10: QUẢN LÝ TÀI KHOẢN -->
    <section class="js-admin-panel" data-panel="users" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Quản trị hệ thống</span>
          <h1>Quản lý tài khoản</h1>
          <p>Quản lý tài khoản Quản trị viên, Nhân viên và Khách hàng. Mọi Quản trị viên đều có quyền quản trị đầy đủ.</p>
        </div>
        <button type="button" class="btn btn--primary btn--sm" id="btn-admin-new-user">+ Thêm tài khoản</button>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-user-search" placeholder="Tìm theo họ tên, email hoặc số điện thoại..." aria-label="Tìm tài khoản">
          </label>
          <select id="admin-user-role" class="form-input" aria-label="Lọc vai trò">
            <option value="">Tất cả vai trò</option>
            <option value="admin">Quản trị viên</option>
            <option value="staff">Nhân viên</option>
            <option value="customer">Khách hàng</option>
          </select>
          <select id="admin-user-status" class="form-input" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="active">Đang hoạt động</option>
            <option value="locked">Đang khóa</option>
          </select>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead><tr><th>Họ tên</th><th>Email / SĐT</th><th>Vai trò</th><th>Ngày tạo</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr></thead>
            <tbody>
              <?php foreach ($users as $u):
                $isLocked = !empty($u['lock_until']) && strtotime((string) $u['lock_until']) > time();
                $isSelf = (int) $u['id'] === (int) ($currentUser['id'] ?? 0);
                $roleColor = $u['role'] === 'admin' ? 'blue' : ($u['role'] === 'staff' ? 'amber' : 'gray');
              ?>
                <tr class="js-admin-user-row"
                    data-role="<?= App::e($u['role']) ?>"
                    data-state="<?= $isLocked ? 'locked' : 'active' ?>"
                    data-search="<?= App::e(mb_strtolower($u['full_name'] . ' ' . $u['email'] . ' ' . ($u['phone'] ?? ''), 'UTF-8')) ?>">
                  <td><strong><?= App::e($u['full_name']) ?></strong><?= $isSelf ? ' <span class="bm-badge bm-badge--green">Bạn</span>' : '' ?></td>
                  <td>
                    <div><?= App::e($u['email']) ?></div>
                    <div style="font-size:12px;color:#8c6f5a;"><?= App::e($u['phone'] ?: 'Chưa có SĐT') ?></div>
                  </td>
                  <td><span class="bm-badge bm-badge--<?= $roleColor ?>"><?= App::e($roleLabels[$u['role']] ?? $u['role']) ?></span></td>
                  <td><?= App::e(date('d/m/Y', strtotime((string) $u['created_at']))) ?></td>
                  <td>
                    <?php if ($isLocked): ?>
                      <span class="bm-badge bm-badge--red">Đang khóa</span>
                      <div style="font-size:11.5px;color:#b91c1c;margin-top:2px;">Đến: <?= App::e(date('d/m/Y H:i', strtotime((string) $u['lock_until']))) ?></div>
                    <?php else: ?>
                      <span class="bm-badge bm-badge--green">Hoạt động</span>
                      <?php if ((int) ($u['failed_attempts'] ?? 0) > 0): ?>
                        <div style="font-size:11.5px;color:#8c6f5a;">Sai MK: <?= (int) $u['failed_attempts'] ?>/5</div>
                      <?php endif; ?>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:right;">
                    <?php if ($isSelf): ?>
                      <span style="font-size:12px;color:#8c6f5a;">Đang đăng nhập</span>
                    <?php else: ?>
                      <button type="button"
                              class="btn btn--<?= $isLocked ? 'outline' : 'danger' ?> btn--sm js-admin-lock-user"
                              data-id="<?= (int) $u['id'] ?>"
                              data-locked="<?= $isLocked ? '1' : '0' ?>"
                              data-name="<?= App::e($u['full_name']) ?>">
                        <?= $isLocked ? 'Mở khóa' : 'Khóa tài khoản' ?>
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-users-empty" class="bm-empty-state" hidden>Không tìm thấy tài khoản nào phù hợp.</div>
        <div id="admin-users-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 11: NHẬT KÝ BẢO MẬT -->
    <section class="js-admin-panel" data-panel="security-logs" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Quản trị hệ thống</span>
          <h1>Nhật ký bảo mật</h1>
          <p>Tra cứu đầy đủ các sự kiện xác thực và thao tác quản trị quan trọng. Nhật ký chỉ đọc, không thể chỉnh sửa.</p>
        </div>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="admin-log-search" placeholder="Tìm theo email, IP hoặc nội dung sự kiện..." aria-label="Tìm nhật ký">
          </label>
          <select id="admin-log-type" class="form-input" aria-label="Lọc loại sự kiện">
            <option value="all">Tất cả sự kiện</option>
            <?php foreach ($logEventLabels as $ek => $el): ?>
              <option value="<?= App::e($ek) ?>"><?= App::e($el) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="date" id="admin-log-from" class="form-input" aria-label="Từ ngày">
          <input type="date" id="admin-log-to" class="form-input" aria-label="Đến ngày">
          <button type="button" id="admin-log-filter-btn" class="btn btn--outline btn--sm">Lọc nhật ký</button>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead><tr><th>Thời gian</th><th>Tài khoản liên quan</th><th>Loại sự kiện</th><th>Nội dung</th><th>IP</th><th style="text-align:right;">Chi tiết</th></tr></thead>
            <tbody id="admin-logs-tbody">
              <?php foreach (($securityLogsData['items'] ?? []) as $lg):
                $evLbl = $logEventLabels[$lg['event_type']] ?? $lg['event_type'];
              ?>
                <tr>
                  <td><?= App::e(date('d/m/Y H:i:s', strtotime((string) $lg['created_at']))) ?></td>
                  <td><?= App::e($lg['email'] ?? '—') ?></td>
                  <td><span class="bm-badge bm-badge--blue"><?= App::e($evLbl) ?></span></td>
                  <td><?= App::e($lg['detail']) ?></td>
                  <td><code><?= App::e($lg['ip_address'] ?? '—') ?></code></td>
                  <td style="text-align:right;"><button type="button" class="btn btn--outline btn--sm js-admin-view-log" data-log='<?= App::e(json_encode($lg, JSON_UNESCAPED_UNICODE)) ?>'>Xem</button></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="admin-logs-pager" class="bm-pagination"></div>
      </div>
    </section>
  </div>
</main>

<!-- Bootstrap JSON an toàn cho Recipe Linking & Logs -->
<script id="bm-admin-bootstrap-data" type="application/json"><?= json_encode([
    'products' => $linkableProducts,
    'subcategories' => $subcategories,
    'dashboard' => $stats,
    'securityLogs' => $securityLogsData ?? ['items' => [], 'total' => 0, 'page' => 1, 'total_pages' => 1],
    'logEventLabels' => $logEventLabels,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>

<!-- MODALS -->
<?php require dirname(__DIR__) . '/partials/admin-catalog-modals.php'; ?>
<div class="bm-ws-modal-backdrop" id="admin-stock-history-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true" aria-labelledby="admin-stock-history-title">
    <div class="bm-ws-modal__head">
      <h3 id="admin-stock-history-title">Lịch sử điều chỉnh tồn kho</h3>
      <button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button>
    </div>
    <div class="bm-ws-modal__body" id="admin-stock-history-body"></div>
  </div>
</div>

<!-- 1. Chi tiết đơn hàng -->
<div class="bm-ws-modal-backdrop" id="admin-order-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--lg" role="dialog" aria-modal="true" aria-labelledby="admin-order-modal-title">
    <div class="bm-ws-modal__head"><h3 id="admin-order-modal-title">Chi tiết đơn hàng</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <div class="bm-ws-modal__body" id="admin-order-modal-body">Đang tải...</div>
    <div class="bm-ws-modal__foot"><button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng</button></div>
  </div>
</div>

<!-- 2. Từ chối yêu cầu hủy đơn (bắt buộc nhập lý do) -->
<div class="bm-ws-modal-backdrop" id="admin-cancel-reject-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true" aria-labelledby="admin-cancel-reject-title">
    <div class="bm-ws-modal__head"><h3 id="admin-cancel-reject-title">Từ chối yêu cầu hủy đơn</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <form id="admin-cancel-reject-form">
      <div class="bm-ws-modal__body">
        <input type="hidden" id="acr-request-id">
        <p style="margin:0;">Đơn hàng: <strong id="acr-order-code">—</strong></p>
        <div class="bm-field">
          <label for="acr-reason">Lý do từ chối <span class="bm-req">*</span></label>
          <textarea id="acr-reason" class="form-input" rows="3" required placeholder="Nhập phản hồi để khách hàng theo dõi trên lịch sử đơn hàng..."></textarea>
        </div>
      </div>
      <div class="bm-ws-modal__foot">
        <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy bỏ</button>
        <button type="submit" class="btn btn--danger btn--sm" id="acr-submit-btn">Xác nhận từ chối</button>
      </div>
    </form>
  </div>
</div>

<!-- 3. Thêm / Sửa Sản phẩm (nhiều biến thể & hình ảnh) -->
<div class="bm-ws-modal-backdrop" id="admin-product-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--xl" role="dialog" aria-modal="true" aria-labelledby="admin-prod-modal-title">
    <div class="bm-ws-modal__head"><h3 id="admin-prod-modal-title">Thêm sản phẩm mới</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <form id="admin-prod-form" enctype="multipart/form-data">
      <div class="bm-ws-modal__body">
        <input type="hidden" id="ap-id" name="id" value="0">

        <div class="bm-form-section">
          <h4 class="bm-form-section__title">1. Thông tin cơ bản</h4>
          <div class="bm-form-grid">
            <div class="bm-field"><label for="ap-name">Tên sản phẩm <span class="bm-req">*</span></label><input type="text" id="ap-name" name="name" class="form-input" required></div>
            <div class="bm-field">
              <label for="ap-cat">Danh mục <span class="bm-req">*</span></label>
              <select id="ap-cat" name="category_id" class="form-input" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>"><?= App::e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <fieldset class="bm-field" id="ap-group-fieldset" aria-describedby="ap-group-empty"><legend>Nhóm sản phẩm</legend><div id="ap-group-list" class="bm-group-options"></div><p id="ap-group-empty" class="bm-card-sub" hidden>Danh mục này chưa có nhóm sản phẩm.</p></fieldset>
            <div class="bm-field"><label for="ap-brand">Thương hiệu</label><input type="text" id="ap-brand" name="brand_name" class="form-input" value="BakeMate"></div>
            <div class="bm-field"><label for="ap-origin">Xuất xứ</label><input type="text" id="ap-origin" name="origin" class="form-input" value="Việt Nam"></div>
            <div class="bm-field"><label for="ap-unit-label">Đơn vị tính (hiển thị tồn kho)</label><input type="text" id="ap-unit-label" name="unit_label" class="form-input" maxlength="40" value="gói" placeholder="VD: gói, túi, hộp, cái, chai"></div>
          </div>
          <div class="bm-field"><label for="ap-desc">Mô tả chi tiết sản phẩm</label><textarea id="ap-desc" name="description" class="form-input" rows="3"></textarea></div>
        </div>

        <div class="bm-form-section">
          <div class="bm-panel-head" style="margin-bottom:0;">
            <h4 class="bm-form-section__title">2. Thông số kỹ thuật &amp; Hướng dẫn sử dụng / bảo quản</h4>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="btn btn--outline btn--sm js-ap-preset-spec" data-key="Hướng dẫn sử dụng">+ HDSD</button>
              <button type="button" class="btn btn--outline btn--sm js-ap-preset-spec" data-key="Hướng dẫn bảo quản">+ Bảo quản</button>
              <button type="button" class="btn btn--outline btn--sm" id="btn-ap-add-spec">+ Thêm dòng</button>
            </div>
          </div>
          <div id="ap-specs-list" class="bm-row-editor"></div>
          <p class="bm-card-sub">Hiển thị trong bảng “Thông số kỹ thuật &amp; Hướng dẫn bảo quản” ở trang chi tiết sản phẩm.</p>
        </div>

        <div class="bm-form-section">
          <h4 class="bm-form-section__title">3. Bộ sưu tập hình ảnh sản phẩm</h4>
          <div id="ap-existing-images" class="bm-img-thumbs bm-img-gallery-editor"></div>
          <div class="bm-field">
            <label for="ap-files">Tải thêm ảnh mới (JPG, PNG, WEBP · tối đa 3MB/ảnh · tổng 6MB/lần tải · tối đa 8 ảnh/sản phẩm)</label>
            <input type="file" id="ap-files" name="product_images[]" accept="image/jpeg,image/png,image/webp" multiple class="form-input">
          </div>
          <p class="bm-card-sub">Ảnh đầu tiên là ảnh đại diện trên cửa hàng. Có thể chọn “Ảnh chính”, đổi thứ tự hoặc xóa ảnh trước khi lưu.</p>
        </div>

        <div class="bm-form-section">
          <div class="bm-panel-head" style="margin-bottom:0;">
            <h4 class="bm-form-section__title">4. Biến thể, Quy cách, Giá bán &amp; Tồn kho</h4>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="btn btn--outline btn--sm" id="btn-ap-open-stock-table" hidden>Mở điều chỉnh tồn kho (có lịch sử)</button>
              <button type="button" class="btn btn--outline btn--sm" id="btn-ap-add-variant">+ Thêm biến thể</button>
            </div>
          </div>
          <div id="ap-variants-list" class="bm-row-editor"></div>
          <p class="bm-card-sub">Tồn kho biến thể đã lưu được khóa chỉ đọc tại đây để bắt buộc ghi nhận lịch sử điều chỉnh trong bảng tồn kho.</p>
        </div>

        <div class="bm-form-section">
          <h4 class="bm-form-section__title">5. Thuộc tính &amp; Hiển thị</h4>
          <div class="bm-form-grid">
            <div class="bm-field">
              <label for="ap-status">Trạng thái kinh doanh</label>
              <select id="ap-status" name="stock_status" class="form-input">
                <option value="in_stock">Đang kinh doanh (tự động theo tồn)</option>
                <option value="coming_soon">Sắp mở bán</option>
              </select>
            </div>
            <div class="bm-field" style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;padding-top:18px;">
              <label><input type="checkbox" id="ap-perish" name="is_perishable" value="1"> Hàng tươi lạnh</label>
              <label><input type="checkbox" id="ap-new" name="is_new" value="1"> Sản phẩm mới</label>
              <label><input type="checkbox" id="ap-feat" name="is_featured" value="1"> Nổi bật</label>
              <label><input type="checkbox" id="ap-hidden" name="is_hidden" value="1"> Tạm ẩn khỏi cửa hàng</label>
            </div>
          </div>
        </div>
      </div>
      <div class="bm-ws-modal__foot">
        <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy bỏ</button>
        <button type="submit" class="btn btn--primary btn--sm" id="ap-submit-btn">Lưu sản phẩm</button>
      </div>
    </form>
  </div>
</div>

<!-- 4. Tạo / Sửa Voucher -->
<div class="bm-ws-modal-backdrop" id="admin-coupon-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true" aria-labelledby="admin-coupon-modal-title">
    <div class="bm-ws-modal__head"><h3 id="admin-coupon-modal-title">Tạo voucher mới</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <form id="admin-coupon-form">
      <div class="bm-ws-modal__body">
        <input type="hidden" id="ac-id" name="id" value="0">
        <div class="bm-form-grid">
          <div class="bm-field"><label for="ac-code">Mã giảm giá <span class="bm-req">*</span></label><input type="text" id="ac-code" name="code" class="form-input" placeholder="VD: TET20" required></div>
          <div class="bm-field"><label for="ac-scope">Phạm vi áp dụng</label><select id="ac-scope" name="discount_scope" class="form-input"><option value="product">Giảm tiền hàng</option><option value="shipping">Giảm phí vận chuyển</option></select></div>
          <div class="bm-field"><label for="ac-type">Hình thức giảm</label><select id="ac-type" name="discount_type" class="form-input"><option value="percent">Theo phần trăm (%)</option><option value="fixed">Số tiền cố định (đ)</option></select></div>
          <div class="bm-field"><label for="ac-val">Giá trị giảm <span class="bm-req">*</span></label><input type="number" id="ac-val" name="discount_value" class="form-input" min="1" required></div>
          <div class="bm-field"><label for="ac-min">Giá trị đơn tối thiểu (đ)</label><input type="number" id="ac-min" name="min_subtotal" class="form-input" min="0" value="0"></div>
          <div class="bm-field"><label for="ac-limit">Giới hạn lượt sử dụng <span class="bm-req">*</span></label><input type="number" id="ac-limit" name="usage_limit" class="form-input" min="1" value="100" required></div>
          <div class="bm-field"><label for="ac-exp">Thời hạn hiệu lực (tùy chọn)</label><input type="datetime-local" id="ac-exp" name="expired_at" class="form-input"></div>
          <div class="bm-field" style="display:flex;align-items:center;padding-top:20px;"><label><input type="checkbox" id="ac-active" name="is_active" value="1" checked> Kích hoạt voucher</label></div>
        </div>
        <div class="bm-field"><label for="ac-desc">Mô tả chương trình <span class="bm-req">*</span></label><input type="text" id="ac-desc" name="description" class="form-input" required></div>
      </div>
      <div class="bm-ws-modal__foot">
        <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy bỏ</button>
        <button type="submit" class="btn btn--primary btn--sm" id="ac-submit-btn">Lưu voucher</button>
      </div>
    </form>
  </div>
</div>

<!-- 5. Tạo / Sửa Công thức làm bánh -->
<div class="bm-ws-modal-backdrop" id="admin-recipe-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--xl" role="dialog" aria-modal="true" aria-labelledby="admin-recipe-modal-title">
    <div class="bm-ws-modal__head"><h3 id="admin-recipe-modal-title">Thêm công thức mới</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <form id="admin-recipe-form" enctype="multipart/form-data">
      <div class="bm-ws-modal__body">
        <input type="hidden" id="ar-id" value="0">
        <input type="hidden" id="ar-image-path" value="images/about-baking.jpg">

        <div class="bm-form-section">
          <h4 class="bm-form-section__title">1. Thông tin chung</h4>
          <div class="bm-form-grid">
            <div class="bm-field"><label for="ar-title">Tên công thức <span class="bm-req">*</span></label><input type="text" id="ar-title" class="form-input" required></div>
            <div class="bm-field">
              <label for="ar-cat">Danh mục bánh</label>
              <select id="ar-cat" class="form-input">
                <option value="Bánh ngọt">Bánh ngọt</option>
                <option value="Bánh kem">Bánh kem</option>
                <option value="Bánh quy">Bánh quy</option>
                <option value="Bánh mì">Bánh mì</option>
                <option value="Tráng miệng">Tráng miệng</option>
              </select>
            </div>
            <div class="bm-field">
              <label for="ar-diff">Độ khó</label>
              <select id="ar-diff" class="form-input"><option value="Dễ">Dễ</option><option value="Trung bình">Trung bình</option><option value="Khó">Khó</option></select>
            </div>
            <div class="bm-field"><label for="ar-serv">Khẩu phần chuẩn <span class="bm-req">*</span></label><input type="number" id="ar-serv" class="form-input" min="1" value="4" required></div>
            <div class="bm-field"><label for="ar-serv-unit">Đơn vị khẩu phần</label><input type="text" id="ar-serv-unit" class="form-input" value="khẩu phần" placeholder="VD: chiếc, ổ, khẩu phần"></div>
            <div class="bm-field"><label for="ar-prep">Thời gian chuẩn bị (phút)</label><input type="number" id="ar-prep" class="form-input" min="0" value="15"></div>
            <div class="bm-field"><label for="ar-bake">Thời gian thực hiện / nướng (phút) <span class="bm-req">*</span></label><input type="number" id="ar-bake" class="form-input" min="1" value="30" required></div>
            <div class="bm-field"><label for="ar-image-file">Ảnh thành phẩm</label><input type="file" id="ar-image-file" accept="image/jpeg,image/png,image/webp" class="form-input"></div>
          </div>
          <div class="bm-field"><label for="ar-sub">Mô tả công thức</label><textarea id="ar-sub" class="form-input" rows="2"></textarea></div>
          <label><input type="checkbox" id="ar-pub" checked> Công khai công thức trên cửa hàng</label>
        </div>

        <div class="bm-form-section">
          <div class="bm-panel-head" style="margin-bottom:0;">
            <h4 class="bm-form-section__title">2. Danh sách nguyên liệu &amp; Sản phẩm liên kết</h4>
            <button type="button" class="btn btn--outline btn--sm" id="btn-ar-add-ing">+ Thêm nguyên liệu</button>
          </div>
          <div id="ar-ingredients-list" class="bm-row-editor"></div>
        </div>

        <div class="bm-form-section">
          <div class="bm-panel-head" style="margin-bottom:0;">
            <h4 class="bm-form-section__title">3. Danh sách dụng cụ</h4>
            <button type="button" class="btn btn--outline btn--sm" id="btn-ar-add-tool">+ Thêm dụng cụ</button>
          </div>
          <div id="ar-tools-list" class="bm-row-editor"></div>
        </div>

        <div class="bm-form-section">
          <div class="bm-panel-head" style="margin-bottom:0;">
            <h4 class="bm-form-section__title">4. Các bước thực hiện</h4>
            <button type="button" class="btn btn--outline btn--sm" id="btn-ar-add-step">+ Thêm bước</button>
          </div>
          <div id="ar-steps-list" class="bm-row-editor"></div>
        </div>
      </div>
      <div class="bm-ws-modal__foot">
        <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy bỏ</button>
        <button type="submit" class="btn btn--primary btn--sm" id="ar-submit-btn">Lưu công thức</button>
      </div>
    </form>
  </div>
</div>

<!-- 6. Xem trước & Kiểm tra Smart Recipe-to-Cart -->
<div class="bm-ws-modal-backdrop" id="admin-recipe-preview-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--lg" role="dialog" aria-modal="true" aria-labelledby="admin-recipe-prev-title">
    <div class="bm-ws-modal__head"><h3 id="admin-recipe-prev-title">Kiểm tra Smart Recipe-to-Cart</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <div class="bm-ws-modal__body">
      <div class="bm-dash-filter-bar" style="margin-bottom:0;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <label for="arp-servings" style="font-weight:700;">Khẩu phần thử nghiệm:</label>
          <input type="number" id="arp-servings" class="form-input" min="1" max="50" value="4" style="width:90px;min-height:36px;">
          <span id="arp-servings-unit">khẩu phần</span>
          <button type="button" id="arp-run-btn" class="btn btn--primary btn--sm">Tính quy đổi</button>
        </div>
        <div id="arp-cost-summary" style="font-weight:700;color:#70452b;"></div>
      </div>
      <div id="arp-body">Đang tải...</div>
    </div>
    <div class="bm-ws-modal__foot"><button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng</button></div>
  </div>
</div>

<!-- 7. Tạo / Sửa Blog -->
<div class="bm-ws-modal-backdrop" id="admin-blog-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--lg" role="dialog" aria-modal="true" aria-labelledby="admin-blog-modal-title">
    <div class="bm-ws-modal__head"><h3 id="admin-blog-modal-title">Viết bài Blog mới</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <form id="admin-blog-form" enctype="multipart/form-data">
      <div class="bm-ws-modal__body">
        <input type="hidden" id="ab-id" name="id" value="0">
        <input type="hidden" id="ab-image-path" name="image_path" value="images/about-baking.jpg">
        <div class="bm-form-grid">
          <div class="bm-field"><label for="ab-title">Tiêu đề bài viết <span class="bm-req">*</span></label><input type="text" id="ab-title" name="title" class="form-input" required></div>
          <div class="bm-field">
            <label for="ab-cat">Danh mục</label>
            <select id="ab-cat" name="category" class="form-input">
              <option value="Bí quyết làm bánh">Bí quyết làm bánh</option>
              <option value="Hiểu về nguyên liệu">Hiểu về nguyên liệu</option>
              <option value="Kỹ thuật & dụng cụ">Kỹ thuật &amp; dụng cụ</option>
              <option value="Cảm hứng vào bếp">Cảm hứng vào bếp</option>
              <option value="Kiến thức làm bánh">Kiến thức làm bánh</option>
            </select>
          </div>
          <div class="bm-field"><label for="ab-read-time">Thời gian đọc</label><input type="text" id="ab-read-time" name="read_time" class="form-input" value="5 phút đọc"></div>
          <div class="bm-field"><label for="ab-image-file">Ảnh đại diện bài viết</label><input type="file" id="ab-image-file" name="blog_image" accept="image/jpeg,image/png,image/webp" class="form-input"></div>
        </div>
        <div class="bm-field"><label for="ab-excerpt">Tóm tắt bài viết <span class="bm-req">*</span></label><textarea id="ab-excerpt" name="excerpt" class="form-input" rows="2" required></textarea></div>
        <div class="bm-field" id="ab-simple-content"><label for="ab-steps">Nội dung bài viết (mỗi dòng 1 đoạn)</label><textarea id="ab-steps" name="steps_text" class="form-input" rows="6"></textarea></div>
        <div id="ab-structured-content" class="bm-row-editor" hidden></div>
        <label><input type="checkbox" id="ab-pub" name="is_published" value="1" checked> Công khai bài viết</label>
      </div>
      <div class="bm-ws-modal__foot">
        <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy bỏ</button>
        <button type="submit" class="btn btn--primary btn--sm" id="ab-submit-btn">Lưu bài viết</button>
      </div>
    </form>
  </div>
</div>

<!-- 9. Chi tiết đánh giá -->
<div class="bm-ws-modal-backdrop" id="admin-review-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true"><div class="bm-ws-modal__head"><h3>Chi tiết đánh giá sản phẩm</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div><div class="bm-ws-modal__body" id="arv-body"></div><div class="bm-ws-modal__foot"><button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng</button></div></div>
</div>

<!-- 10. Hộp thoại hỗ trợ khách hàng 2 chiều & Ghi chú nội bộ (Admin) -->
<div class="bm-ws-modal-backdrop" id="admin-contact-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--lg" role="dialog" aria-modal="true" aria-labelledby="admin-contact-modal-title">
    <div class="bm-ws-modal__head">
      <h3 id="admin-contact-modal-title">Hộp thoại hỗ trợ khách hàng</h3>
      <button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button>
    </div>
    <div class="bm-ws-modal__body">
      <div class="bm-detail-box" style="display:grid;gap:4px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
          <div>Khách hàng: <strong id="acnt-name">—</strong> (<span id="acnt-email">—</span>)</div>
          <div style="display:flex;align-items:center;gap:8px;">
            <span id="acnt-status-pill"></span>
            <button type="button" class="btn btn--outline btn--sm" id="acnt-refresh-btn">Làm mới</button>
          </div>
        </div>
        <div>Điện thoại: <span id="acnt-phone">—</span> · Chủ đề: <strong id="acnt-topic">—</strong></div>
        <div>Thời gian gửi: <span id="acnt-time">—</span></div>
        <div id="acnt-handled" style="font-size:12px;color:#8c6f5a;"></div>
      </div>

      <div class="bm-support-chat" aria-label="Lịch sử trò chuyện hỗ trợ khách hàng">
        <div class="bm-support-chat__bar">
          <strong style="font-size:13px;color:#70452b;">Hội thoại với khách hàng (trái: Khách · phải: Nhân viên / Admin)</strong>
          <span id="acnt-chat-sync-state" style="font-size:11.5px;color:#8c6f5a;"></span>
        </div>
        <div id="acnt-chat-messages" class="bm-support-chat__messages" aria-live="polite"></div>
        <div id="acnt-guest-notice" class="bm-support-chat__notice" hidden>
          Yêu cầu này do khách chưa đăng nhập gửi nên không có hộp thư 2 chiều trên web. Vui lòng liên hệ qua SĐT/Email và lưu ghi chú nội bộ bên dưới.
        </div>
        <form id="admin-contact-chat-form" class="bm-support-chat__compose" novalidate>
          <textarea id="acnt-chat-input" class="form-input" rows="2" maxlength="2000" placeholder="Nhập tin nhắn gửi trực tiếp cho khách hàng..." aria-label="Tin nhắn gửi cho khách hàng"></textarea>
          <button type="submit" class="btn btn--primary btn--sm" id="acnt-chat-send-btn">Gửi tin nhắn</button>
        </form>
      </div>

      <form id="admin-contact-form" class="bm-support-internal-box">
        <input type="hidden" id="acnt-id">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
          <strong style="font-size:13.5px;color:#70452b;">Trạng thái xử lý &amp; Ghi chú nội bộ</strong>
          <span style="font-size:11.5px;color:#b45309;font-weight:600;">Chỉ Admin/Staff thấy — không hiển thị cho khách</span>
        </div>
        <div class="bm-form-grid">
          <div class="bm-field">
            <label for="acnt-status">Trạng thái yêu cầu</label>
            <select id="acnt-status" class="form-input">
              <option value="new">Mới tiếp nhận</option>
              <option value="in_progress">Đang xử lý</option>
              <option value="resolved">Đã xử lý</option>
            </select>
          </div>
          <div class="bm-field">
            <label for="acnt-reply">Ghi chú nội bộ</label>
            <textarea id="acnt-reply" class="form-input" rows="2" maxlength="2000" placeholder="Ghi chú bàn giao nội bộ giữa nhân viên và quản trị viên..."></textarea>
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px;">
          <button type="submit" class="btn btn--outline btn--sm" id="acnt-submit-btn">Lưu trạng thái &amp; ghi chú nội bộ</button>
        </div>
      </form>
    </div>
    <div class="bm-ws-modal__foot">
      <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng hộp thoại</button>
    </div>
  </div>
</div>

<!-- 11. Thêm tài khoản nội bộ -->
<div class="bm-ws-modal-backdrop" id="admin-user-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true" aria-labelledby="admin-user-modal-title">
    <div class="bm-ws-modal__head"><h3 id="admin-user-modal-title">Thêm tài khoản nội bộ</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div>
    <form id="admin-create-priv-form">
      <div class="bm-ws-modal__body">
        <div class="bm-field"><label for="au-name">Họ và tên <span class="bm-req">*</span></label><input type="text" id="au-name" name="full_name" class="form-input" minlength="2" required></div>
        <div class="bm-form-grid">
          <div class="bm-field"><label for="au-email">Email <span class="bm-req">*</span></label><input type="email" id="au-email" name="email" class="form-input" required></div>
          <div class="bm-field"><label for="au-phone">Số điện thoại</label><input type="tel" id="au-phone" name="phone" class="form-input" placeholder="09xxxxxxxx"></div>
        </div>
        <div class="bm-field">
          <label for="au-role">Vai trò <span class="bm-req">*</span></label>
          <select id="au-role" name="role" class="form-input">
            <option value="staff">Nhân viên (Staff)</option>
            <option value="admin">Quản trị viên (Admin)</option>
          </select>
        </div>
        <div class="bm-form-grid">
          <div class="bm-field"><label for="au-pass">Mật khẩu khởi tạo (&ge; 8 ký tự) <span class="bm-req">*</span></label><input type="password" id="au-pass" name="password" class="form-input" minlength="8" required></div>
          <div class="bm-field"><label for="au-pass2">Xác nhận mật khẩu <span class="bm-req">*</span></label><input type="password" id="au-pass2" name="confirm_password" class="form-input" minlength="8" required></div>
        </div>
      </div>
      <div class="bm-ws-modal__foot">
        <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy bỏ</button>
        <button type="submit" class="btn btn--primary btn--sm" id="au-submit-btn">Tạo tài khoản</button>
      </div>
    </form>
  </div>
</div>

<!-- 12. Chi tiết Nhật ký bảo mật -->
<div class="bm-ws-modal-backdrop" id="admin-log-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true"><div class="bm-ws-modal__head"><h3>Chi tiết sự kiện bảo mật</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close">&times;</button></div><div class="bm-ws-modal__body" id="alg-body"></div><div class="bm-ws-modal__foot"><button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng</button></div></div>
</div>

<script defer src="<?= App::e(App::asset('js/workspace-common.js')) ?>"></script>
<script defer src="<?= App::e(App::asset('js/admin-workspace.js')) ?>"></script>
