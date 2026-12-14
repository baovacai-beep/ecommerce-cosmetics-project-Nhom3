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
$contactStatusLabels = [
    'new' => ['label' => 'Mới tiếp nhận', 'color' => 'amber'],
    'in_progress' => ['label' => 'Đang xử lý', 'color' => 'blue'],
    'resolved' => ['label' => 'Đã xử lý', 'color' => 'green'],
];

$pendingOrdersList = array_values(array_filter($orders, static fn(array $o): bool => in_array((string) ($o['status'] ?? ''), ['pending', 'preparing'], true)));
$lowStockList = array_values(array_filter($variants, static fn(array $v): bool => (int) $v['stock_qty'] > 0 && (int) $v['stock_qty'] <= 10));
$pendingOrderCount = (int) ($staffStats['pending_orders'] ?? 0);
$preparingOrderCount = (int) ($staffStats['preparing_orders'] ?? 0);
$lowStockCount = (int) ($staffStats['low_stock_variants'] ?? 0);
$newContactCount = (int) ($staffStats['new_contacts'] ?? 0);
$stockGroups = [];
foreach ($variants as $variant) {
    $stockGroups[(int) $variant['product_id']][] = $variant;
}
$isStaffOnlyRole = (($currentUser['role'] ?? 'staff') === 'staff');
?>
<main class="php-page-container bm-admin-workspace bm-staff-workspace" id="bm-staff-workspace" data-user-role="<?= App::e($currentUser['role'] ?? 'staff') ?>">
  <aside class="bm-workspace-sidebar" aria-label="Điều hướng nhân viên BakeMate">
    <div class="bm-workspace-brand-row">
      <a class="bm-workspace-brand js-staff-brand-home" href="<?= App::e(App::url('?c=staff&a=index')) ?>">
        <img src="<?= App::e(App::asset('images/logo.jpg')) ?>" alt="BakeMate">
        <span>KHÔNG GIAN NHÂN VIÊN</span>
      </a>
      <button type="button" class="bm-sidebar-toggle" id="bm-sidebar-toggle" title="Thu gọn / mở rộng menu" aria-label="Thu gọn menu">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
    </div>

    <nav class="bm-workspace-menu" aria-label="Chức năng nhân viên">
      <div class="bm-nav-group-label">Vận hành</div>
      <button type="button" class="bm-side-link js-staff-tab-btn is-active" data-tab="overview" data-title="Tổng quan" aria-current="page">
        <span class="bm-side-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg></span>
        <span class="bm-side-label">Tổng quan</span>
      </button>
      <button type="button" class="bm-side-link js-staff-tab-btn" data-tab="orders" data-title="Xử lý đơn hàng" aria-current="false">
        <span class="bm-side-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="8" y="2" rx="1"/></svg></span>
        <span class="bm-side-label">Xử lý đơn hàng</span>
        <span class="bm-nav-count" id="staff-nav-pending-orders"<?= $pendingOrderCount > 0 ? '' : ' hidden' ?>><?= $pendingOrderCount ?></span>
      </button>
      <button type="button" class="bm-side-link js-staff-tab-btn" data-tab="stock" data-title="Sản phẩm &amp; Tồn kho" aria-current="false">
        <span class="bm-side-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg></span>
        <span class="bm-side-label">Sản phẩm &amp; Tồn kho</span>
        <span class="bm-nav-count" id="staff-nav-low-stock"<?= $lowStockCount > 0 ? '' : ' hidden' ?>><?= $lowStockCount ?></span>
      </button>
      <button type="button" class="bm-side-link js-staff-tab-btn" data-tab="contacts" data-title="Hỗ trợ khách hàng" aria-current="false">
        <span class="bm-side-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
        <span class="bm-side-label">Hỗ trợ khách hàng</span>
        <span class="bm-nav-count" id="staff-nav-new-contacts"<?= $newContactCount > 0 ? '' : ' hidden' ?>><?= $newContactCount ?></span>
      </button>
    </nav>

    <div class="bm-workspace-sidebar-bottom">
      <span class="bm-workspace-role"><?= ($currentUser['role'] ?? '') === 'admin' ? 'Quản trị viên' : 'Nhân viên' ?></span>
      <strong><?= App::e($currentUser['full_name'] ?? 'Nhân viên') ?></strong>
      <div class="bm-sidebar-bottom-links">
        <a href="<?= App::e(App::url('')) ?>">Xem cửa hàng</a>
        <a href="<?= App::e(App::url('?c=auth&a=logout')) ?>" style="color:#b91c1c;">Đăng xuất</a>
      </div>
    </div>
  </aside>

  <div class="bm-workspace-content">
    <div class="bm-workspace-topline">
      <div class="bm-workspace-breadcrumb">
        BakeMate <span>/</span> Nhân viên <span>/</span> <strong id="bm-staff-breadcrumb-cur">Tổng quan</strong>
      </div>
      <div class="bm-workspace-topline-actions">
        <button type="button" class="btn btn--outline btn--sm" id="staff-refresh-workspace">Làm mới dữ liệu</button>
        <span class="bm-workspace-dot"></span>
        <span><?= App::e($currentUser['full_name'] ?? 'Nhân viên') ?></span>
        <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
          <a href="<?= App::e(App::url('?c=admin&a=index')) ?>" class="btn btn--outline btn--sm">Khu vực Quản trị</a>
        <?php endif; ?>
        <a href="<?= App::e(App::url('')) ?>" class="btn btn--outline btn--sm">Xem cửa hàng</a>
        <a href="<?= App::e(App::url('?c=auth&a=logout')) ?>" class="btn btn--outline btn--sm" style="color:#b91c1c;border-color:#fca5a5;">Đăng xuất</a>
      </div>
    </div>

    <!-- PANEL 1: TỔNG QUAN -->
    <section class="js-staff-panel" data-panel="overview">
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Bàn làm việc vận hành</span>
          <h1>Bàn làm việc nhân viên</h1>
          <p>Xin chào <?= App::e($currentUser['full_name'] ?? 'bạn') ?>. Theo dõi đơn hàng cần xử lý, tồn kho biến thể và yêu cầu hỗ trợ.</p>
        </div>
      </header>

      <div class="bm-workspace-kpis" aria-label="Chỉ số vận hành">
        <button type="button" class="bm-kpi is-clickable js-staff-goto" data-target="orders" data-order-status="pending">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Đơn chờ xác nhận</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></span></div>
          <strong id="staff-kpi-pending"><?= $pendingOrderCount ?></strong>
          <small>Nhấn để lọc đơn chờ xác nhận</small>
        </button>
        <button type="button" class="bm-kpi is-clickable js-staff-goto" data-target="orders" data-order-status="preparing">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Đơn đang chuẩn bị</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/></svg></span></div>
          <strong id="staff-kpi-preparing"><?= $preparingOrderCount ?></strong>
          <small><span id="staff-kpi-awaiting-dispatch"><?= (int) $staffStats['awaiting_dispatch_qty'] ?></span> sản phẩm chờ bàn giao</small>
        </button>
        <button type="button" class="bm-kpi is-clickable js-staff-goto" data-target="stock" data-stock-level="low">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Biến thể sắp hết (&le;10)</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></span></div>
          <strong id="staff-kpi-low-stock" style="color:#b45309;"><?= $lowStockCount ?></strong>
          <small>Nhấn để cập nhật tồn kho</small>
        </button>
        <button type="button" class="bm-kpi is-clickable js-staff-goto" data-target="contacts" data-contact-status="new">
          <div class="bm-kpi-head"><span class="bm-kpi-label">Liên hệ mới</span><span class="bm-kpi-symbol"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span></div>
          <strong id="staff-kpi-new-contacts" style="color:#15803d;"><?= $newContactCount ?></strong>
          <small>Nhấn để phản hồi khách hàng</small>
        </button>
      </div>

      <div class="bm-staff-lower-grid">
        <div class="php-card">
          <div class="bm-panel-head">
            <h2 class="bm-card-title">Đơn hàng cần xử lý</h2>
            <button type="button" class="btn btn--outline btn--sm js-staff-goto" data-target="orders" data-order-status="">Xem tất cả →</button>
          </div>
          <div id="staff-overview-orders-wrap">
          <?php if (empty($pendingOrdersList)): ?>
            <div class="bm-empty-state">Hiện không có đơn hàng chờ xác nhận hoặc đang chuẩn bị.</div>
          <?php else: ?>
            <div class="bm-table-scroll">
              <table>
                <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr></thead>
                <tbody>
                  <?php foreach (array_slice($pendingOrdersList, 0, 8) as $po): ?>
                    <tr>
                      <td><button type="button" class="btn btn--outline btn--sm js-staff-order-detail" data-order-id="<?= (int) $po['id'] ?>">#<?= App::e($po['order_code']) ?></button></td>
                      <td><strong><?= App::e($po['customer_name']) ?></strong><div style="font-size:12px;color:#8c6f5a;"><?= App::e($po['customer_phone']) ?></div></td>
                      <td><span class="bm-badge bm-badge--<?= $statusBadgeColors[$po['status']] ?? 'gray' ?>"><?= App::e($statusLabels[$po['status']] ?? $po['status']) ?></span></td>
                      <td style="text-align:right;"><button type="button" class="btn btn--primary btn--sm js-staff-order-detail" data-order-id="<?= (int) $po['id'] ?>">Chi tiết</button></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
          </div>
        </div>

        <div class="php-card">
          <div class="bm-panel-head">
            <h2 class="bm-card-title">Cảnh báo tồn kho (&le; 10)</h2>
            <button type="button" class="btn btn--outline btn--sm js-staff-goto" data-target="stock" data-stock-level="low">Mở kho biến thể →</button>
          </div>
          <div id="staff-overview-low-stock-wrap">
          <?php if (empty($lowStockList)): ?>
              <div class="bm-empty-state">Không có biến thể nào còn từ 1 đến 10 sản phẩm.</div>
          <?php else: ?>
            <div class="bm-table-scroll">
              <table>
                <thead><tr><th>Sản phẩm &amp; Quy cách</th><th>Tồn</th><th style="text-align:right;">Cập nhật</th></tr></thead>
                <tbody>
                  <?php foreach (array_slice($lowStockList, 0, 8) as $lv): ?>
                    <tr>
                      <td>
                        <strong><?= App::e($lv['product_name']) ?></strong>
                        <div style="font-size:12px;color:#8c6f5a;"><?= App::e($lv['sku_display']) ?> · <?= App::e($lv['short_label']) ?></div>
                      </td>
                      <td><span class="bm-badge bm-badge--<?= (int) $lv['stock_qty'] <= 0 ? 'red' : 'amber' ?>"><?= (int) $lv['stock_qty'] ?></span></td>
                      <td style="text-align:right;">
                        <button type="button" class="btn btn--outline btn--sm js-staff-open-stock"
                          data-product-id="<?= (int) $lv['product_id'] ?>"
                          data-option-index="<?= (int) $lv['option_index'] ?>"
                          data-name="<?= App::e($lv['product_name']) ?>"
                          data-variant="<?= App::e($lv['short_label']) ?>"
                          data-sku="<?= App::e($lv['sku_display']) ?>"
                          data-stock="<?= (int) $lv['stock_qty'] ?>">Nhập kho</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- PANEL 2: XỬ LÝ ĐƠN HÀNG -->
    <section class="js-staff-panel" data-panel="orders" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Nghiệp vụ đơn hàng</span>
          <h1>Xử lý đơn hàng</h1>
          <p>Cập nhật tiến trình xử lý đơn và xác nhận thu tiền cho các đơn đủ điều kiện.</p>
        </div>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="staff-order-search" placeholder="Tìm mã đơn, tên hoặc SĐT khách hàng..." aria-label="Tìm đơn hàng">
          </label>
          <select id="staff-order-status" class="form-input" aria-label="Lọc trạng thái đơn hàng">
            <option value="">Tất cả trạng thái đơn</option>
            <?php foreach ($statusLabels as $code => $lbl): ?>
              <option value="<?= App::e($code) ?>"><?= App::e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="staff-order-pay" class="form-input" aria-label="Lọc trạng thái thanh toán">
            <option value="">Tất cả thanh toán</option>
            <option value="paid">Đã thanh toán</option>
            <option value="unpaid">Chưa thanh toán</option>
            <option value="pending_verify">Chờ đối soát</option>
          </select>
          <button type="button" id="staff-orders-reset" class="btn btn--outline btn--sm" hidden>Đặt lại lọc</button>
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
                <th>Trạng thái đơn</th>
                <th style="text-align:right;">Thao tác</th>
              </tr>
            </thead>
            <tbody id="staff-orders-tbody">
              <?php foreach ($orders as $o):
                $pInfo = $payStatusLabels[$o['payment_status']] ?? ['label' => $o['payment_status'], 'color' => 'gray'];
                $isSandboxOrder = VnPayService::isSandboxOrder($o);
                $pmLabel = $isSandboxOrder
                    ? 'VNPay Sandbox (Thử nghiệm – không tiền thật)'
                    : ($payMethodLabels[$o['payment_method']] ?? strtoupper((string) $o['payment_method']));
                $hasPendingCancel = (($o['cancel_request']['status'] ?? '') === 'pending');
                $nextList = $statusTransitions[$o['status']] ?? [];
                if ($isSandboxOrder) {
                    $nextList = array_values(array_filter($nextList, static fn(string $st): bool => $st === 'cancelled'));
                } elseif ($isStaffOnlyRole && $hasPendingCancel) {
                    $nextList = array_values(array_filter($nextList, static fn(string $st): bool => $st !== 'cancelled'));
                }
              ?>
                <tr class="js-staff-order-row"
                    data-order-id="<?= (int) $o['id'] ?>"
                    data-code="<?= App::e($o['order_code']) ?>"
                    data-method="<?= App::e($o['payment_method']) ?>"
                    data-amount="<?= App::e(App::formatCurrency((int) $o['total_amount'])) ?>"
                    data-status="<?= App::e($o['status']) ?>"
                    data-pay="<?= App::e($o['payment_status']) ?>"
                    data-pending-cancel="<?= $hasPendingCancel ? '1' : '0' ?>"
                    data-search="<?= App::e(mb_strtolower($o['order_code'] . ' ' . $o['customer_name'] . ' ' . $o['customer_phone'], 'UTF-8')) ?>">
                  <td><button type="button" class="btn btn--outline btn--sm js-staff-order-detail" data-order-id="<?= (int) $o['id'] ?>"><strong>#<?= App::e($o['order_code']) ?></strong></button></td>
                  <td><?= App::e(date('d/m/Y H:i', strtotime((string) $o['created_at']))) ?></td>
                  <td>
                    <strong><?= App::e($o['customer_name']) ?></strong>
                    <div style="font-size:12px;color:#8c6f5a;"><?= App::e($o['customer_phone']) ?> · <?= App::e($o['province']) ?></div>
                  </td>
                  <td><strong><?= App::e(App::formatCurrency((int) $o['total_amount'])) ?></strong></td>
                  <td class="js-staff-order-pay-cell">
                    <div style="font-size:12px;color:#6f5440;margin-bottom:3px;"><?= App::e($pmLabel) ?></div>
                    <span class="bm-badge bm-badge--<?= $pInfo['color'] ?>"><?= App::e($pInfo['label']) ?></span>
                  </td>
                  <td class="js-staff-order-status-cell">
                    <?php if (empty($nextList)): ?>
                      <span class="bm-badge bm-badge--<?= $statusBadgeColors[$o['status']] ?? 'gray' ?>"><?= App::e($statusLabels[$o['status']] ?? $o['status']) ?></span>
                    <?php else: ?>
                      <select class="form-input js-staff-order-status" data-order-id="<?= (int) $o['id'] ?>" data-code="<?= App::e($o['order_code']) ?>" aria-label="Cập nhật trạng thái đơn #<?= App::e($o['order_code']) ?>" style="min-height:34px;padding:4px 8px;">
                        <option value="<?= App::e($o['status']) ?>" selected><?= App::e($statusLabels[$o['status']] ?? $o['status']) ?></option>
                        <?php foreach ($nextList as $ns): ?>
                          <option value="<?= App::e($ns) ?>"><?= App::e($statusLabels[$ns] ?? $ns) ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php endif; ?>
                    <?php if ($hasPendingCancel): ?>
                      <div class="bm-cancel-pending-note">Có yêu cầu hủy từ khách · Chờ Quản trị viên duyệt</div>
                    <?php endif; ?>
                  </td>
                  <td class="js-staff-order-actions-cell">
                    <div class="bm-actions-cell">
                      <?php if (OrderModel::canManuallyConfirmPayment($o)): ?>
                        <button type="button" class="btn btn--accent btn--sm js-staff-verify-pay" data-order-id="<?= (int) $o['id'] ?>" data-code="<?= App::e($o['order_code']) ?>" data-method="<?= App::e($o['payment_method']) ?>" data-amount="<?= App::e(App::formatCurrency((int) $o['total_amount'])) ?>">Xác nhận đã thu</button>
                      <?php endif; ?>
                      <button type="button" class="btn btn--outline btn--sm js-staff-order-detail" data-order-id="<?= (int) $o['id'] ?>">Chi tiết</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="staff-orders-empty" class="bm-empty-state" hidden>Không tìm thấy đơn hàng nào khớp bộ lọc.</div>
        <div id="staff-orders-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 3: SẢN PHẨM & TỒN KHO (KHÔNG GIỚI HẠN 12 SP) -->
    <section class="js-staff-panel" data-panel="stock" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Quản lý kho hàng theo biến thể</span>
          <h1>Sản phẩm &amp; Tồn kho</h1>
          <p>Theo dõi đầy đủ tất cả quy cách đóng gói và cập nhật chính xác số lượng tồn kho từng biến thể.</p>
        </div>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="staff-stock-search" placeholder="Tìm theo tên sản phẩm, mã SKU hoặc quy cách..." aria-label="Tìm tồn kho">
          </label>
          <select id="staff-stock-category" class="form-input" aria-label="Lọc danh mục">
            <option value="">Tất cả danh mục</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= App::e($cat['name']) ?>"><?= App::e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="staff-stock-level" class="form-input" aria-label="Lọc tình trạng tồn kho">
            <option value="">Tất cả tình trạng tồn</option>
            <option value="in">Còn hàng (&gt; 10)</option>
            <option value="low">Sắp hết hàng (1–10)</option>
            <option value="out">Hết hàng (0)</option>
          </select>
          <button type="button" id="staff-stock-reset" class="btn btn--outline btn--sm" hidden>Đặt lại lọc</button>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Sản phẩm</th>
                <th>SKU</th>
                  <th>Quy cách</th>
                <th>Danh mục</th>
                <th>Số lượng tồn</th>
                <th style="text-align:right;">Thao tác</th>
              </tr>
            </thead>
            <tbody id="staff-stock-tbody">
              <?php foreach ($stockGroups as $productId => $productVariants):
                $mainVariant = $productVariants[0];
                foreach ($productVariants as $variant) {
                    if ($variant['is_default']) {
                        $mainVariant = $variant;
                        break;
                    }
                }
              ?>
                <tr class="js-staff-stock-group" data-product-id="<?= $productId ?>">
                  <td><div class="bm-product-info">
                    <img src="<?= App::e(App::asset($mainVariant['primary_image'])) ?>" alt="" loading="lazy">
                    <span><strong><?= App::e($mainVariant['product_name']) ?></strong><small><?= App::e($mainVariant['brand_name']) ?><?= $mainVariant['is_hidden'] ? ' · Đã ẩn' : ' · Đang hiển thị' ?></small></span>
                  </div></td>
                  <td><code class="bm-sku"><?= App::e($mainVariant['sku_display']) ?></code></td>
                  <td><?= count($productVariants) ?> quy cách</td><td><?= App::e($mainVariant['category_name']) ?></td>
                  <td><strong class="js-staff-group-total"><?= array_sum(array_column($productVariants, 'stock_qty')) ?></strong> tổng tồn</td>
                  <td><div class="bm-actions-cell"><button type="button" class="btn btn--outline btn--sm js-staff-expand-stock" aria-expanded="false">Biến thể (<?= count($productVariants) ?>)</button></div></td>
                </tr>
                <?php foreach ($productVariants as $v):
                $qty = (int) ($v['stock_qty'] ?? 0);
                $prodStockStatus = (string) ($v['stock_status'] ?? 'in_stock');
                $level = $qty <= 0 ? 'out' : ($qty <= 10 ? 'low' : 'in');
                if ($prodStockStatus === 'coming_soon') {
                    $badgeColor = 'blue';
                    $badgeText = 'Sắp mở bán';
                } else {
                    $badgeColor = $qty <= 0 ? 'red' : ($qty <= 10 ? 'amber' : 'green');
                    $badgeText = $qty <= 0 ? "Hết hàng (0)" : ($qty <= 10 ? "Sắp hết ({$qty})" : "Còn hàng ({$qty})");
                }
              ?>
                <tr class="js-staff-stock-row"
                    data-product-id="<?= (int) $v['product_id'] ?>"
                    data-option-index="<?= (int) $v['option_index'] ?>"
                    data-category="<?= App::e($v['category_name']) ?>"
                    data-level="<?= $level ?>"
                    data-stock-status="<?= App::e($prodStockStatus) ?>"
                    data-search="<?= App::e(mb_strtolower($v['product_name'] . ' ' . $v['sku_display'] . ' ' . $v['short_label'] . ' ' . $v['brand_name'], 'UTF-8')) ?>" hidden>
                  <td>
                    <?= App::e($v['unit_amount'] . ' ' . $v['unit_type']) ?>
                    <?php if ($v['is_default']): ?><span class="bm-badge bm-badge--blue">Mặc định</span><?php endif; ?>
                  </td>
                  <td><code class="bm-sku"><?= App::e($v['sku_display']) ?></code></td>
                  <td><?= App::e($v['short_label']) ?></td>
                  <td><?= App::e($v['category_name']) ?></td>
                  <td class="js-stock-badge-cell"><span class="bm-badge bm-badge--<?= $badgeColor ?>"><?= App::e($badgeText) ?></span></td>
                  <td>
                    <div class="bm-actions-cell">
                      <button type="button" class="btn btn--outline btn--sm js-staff-stock-history"
                        data-product-id="<?= (int) $v['product_id'] ?>"
                        data-option-index="<?= (int) $v['option_index'] ?>"
                        data-name="<?= App::e($v['product_name']) ?>"
                        data-variant="<?= App::e($v['short_label']) ?>"
                        data-sku="<?= App::e($v['sku_display']) ?>">Lịch sử</button>
                      <button type="button" class="btn btn--primary btn--sm js-staff-open-stock"
                        data-product-id="<?= (int) $v['product_id'] ?>"
                        data-option-index="<?= (int) $v['option_index'] ?>"
                        data-name="<?= App::e($v['product_name']) ?>"
                        data-variant="<?= App::e($v['short_label']) ?>"
                        data-sku="<?= App::e($v['sku_display']) ?>"
                        data-stock="<?= $qty ?>">Cập nhật kho</button>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="staff-stock-empty" class="bm-empty-state" hidden>Không tìm thấy biến thể sản phẩm nào phù hợp.</div>
        <div id="staff-stock-pager" class="bm-pagination"></div>
      </div>
    </section>

    <!-- PANEL 4: HỖ TRỢ KHÁCH HÀNG -->
    <section class="js-staff-panel" data-panel="contacts" hidden>
      <header class="bm-workspace-heading">
        <div>
          <span class="bm-eyebrow">Chăm sóc khách hàng</span>
          <h1>Hỗ trợ khách hàng</h1>
          <p>Tiếp nhận, ghi nhận phản hồi và cập nhật trạng thái xử lý yêu cầu liên hệ.</p>
        </div>
      </header>

      <div class="php-card">
        <div class="bm-table-tools">
          <label class="bm-filter-search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="search" id="staff-contact-search" placeholder="Tìm theo tên, email hoặc chủ đề..." aria-label="Tìm liên hệ">
          </label>
          <select id="staff-contact-status" class="form-input" aria-label="Lọc trạng thái liên hệ">
            <option value="">Tất cả trạng thái</option>
            <option value="new">Mới tiếp nhận</option>
            <option value="in_progress">Đang xử lý</option>
            <option value="resolved">Đã xử lý</option>
          </select>
          <button type="button" id="staff-contacts-reset" class="btn btn--outline btn--sm" hidden>Đặt lại lọc</button>
        </div>

        <div class="bm-table-scroll">
          <table>
            <thead>
              <tr>
                <th>Thời gian</th>
                <th>Khách hàng</th>
                <th>Chủ đề</th>
                <th>Trạng thái</th>
                <th style="text-align:right;">Thao tác</th>
              </tr>
            </thead>
            <tbody id="staff-contacts-tbody">
              <?php foreach ($contacts as $c):
                $cs = $contactStatusLabels[$c['status']] ?? ['label' => $c['status'], 'color' => 'gray'];
              ?>
                <tr class="js-staff-contact-row"
                    data-contact-id="<?= (int) $c['id'] ?>"
                    data-status="<?= App::e($c['status']) ?>"
                    data-search="<?= App::e(mb_strtolower($c['full_name'] . ' ' . $c['email'] . ' ' . $c['topic'], 'UTF-8')) ?>">
                  <td><?= App::e(date('d/m/Y H:i', strtotime((string) $c['created_at']))) ?></td>
                  <td>
                    <strong><?= App::e($c['full_name']) ?></strong>
                    <div style="font-size:12px;color:#8c6f5a;"><?= App::e($c['email']) ?><?= !empty($c['phone']) ? ' · ' . App::e($c['phone']) : '' ?></div>
                  </td>
                  <td><?= App::e($c['topic']) ?></td>
                  <td class="js-staff-contact-status-cell">
                    <span class="bm-badge bm-badge--<?= $cs['color'] ?>"><?= App::e($cs['label']) ?></span>
                    <?php if (!empty($c['handled_by_name'])): ?>
                      <div style="font-size:11px;color:#8c6f5a;margin-top:2px;">Bởi: <?= App::e($c['handled_by_name']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:right;">
                    <button type="button" class="btn btn--outline btn--sm js-staff-open-contact"
                      data-contact='<?= App::e(json_encode($c, JSON_UNESCAPED_UNICODE)) ?>'>Chi tiết</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div id="staff-contacts-empty" class="bm-empty-state" hidden>Không có tin nhắn liên hệ nào phù hợp.</div>
        <div id="staff-contacts-pager" class="bm-pagination"></div>
      </div>
    </section>
  </div>
</main>

<!-- Modal Chi tiết đơn hàng (Staff) -->
<div class="bm-ws-modal-backdrop" id="staff-order-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--lg" role="dialog" aria-modal="true" aria-labelledby="staff-order-modal-title">
    <div class="bm-ws-modal__head">
      <h3 id="staff-order-modal-title">Chi tiết đơn hàng</h3>
      <button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button>
    </div>
    <div class="bm-ws-modal__body" id="staff-order-modal-body">Đang tải dữ liệu...</div>
    <div class="bm-ws-modal__foot">
      <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng</button>
    </div>
  </div>
</div>

<!-- Modal Cập nhật tồn kho biến thể (Staff) -->
<div class="bm-ws-modal-backdrop" id="staff-stock-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true" aria-labelledby="staff-stock-modal-title">
    <div class="bm-ws-modal__head">
      <h3 id="staff-stock-modal-title">Cập nhật tồn kho biến thể</h3>
      <button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button>
    </div>
    <form id="staff-stock-form" novalidate>
      <div class="bm-ws-modal__body">
        <input type="hidden" id="ss-product-id" name="product_id">
        <input type="hidden" id="ss-option-index" name="option_index">
        <div class="bm-detail-box">
          <div>Sản phẩm: <strong id="ss-prod-name">—</strong></div>
          <div>SKU: <code id="ss-sku">—</code> · Quy cách: <strong id="ss-variant-label">—</strong></div>
          <div>Số lượng tồn hiện tại: <strong id="ss-old-qty">0</strong></div>
        </div>
        <div class="bm-field">
          <label>Kiểu điều chỉnh nhanh</label>
          <div style="display:flex;gap:8px;flex-wrap:wrap;" id="ss-mode-group" role="group" aria-label="Kiểu điều chỉnh tồn kho">
            <button type="button" class="btn btn--primary btn--sm js-ss-mode-btn is-active" data-mode="set">Đặt số lượng (=)</button>
            <button type="button" class="btn btn--outline btn--sm js-ss-mode-btn" data-mode="add">Nhập thêm (+)</button>
            <button type="button" class="btn btn--outline btn--sm js-ss-mode-btn" data-mode="sub">Xuất / Giảm (&minus;)</button>
          </div>
        </div>
        <div class="bm-field" id="ss-delta-wrap" hidden>
          <label for="ss-delta-qty" id="ss-delta-label">Số lượng nhập thêm</label>
          <input type="number" id="ss-delta-qty" class="form-input" min="1" max="1000000" step="1" placeholder="Nhập số lượng thay đổi...">
        </div>
        <div class="bm-field">
          <label for="ss-new-qty">Số lượng tồn kho sau điều chỉnh <span class="bm-req">*</span></label>
          <input type="number" id="ss-new-qty" name="stock_qty" class="form-input" min="0" max="4294967295" step="1" required aria-describedby="ss-new-qty-error">
          <div id="ss-new-qty-error" class="bm-field-error" role="alert" hidden></div>
        </div>
        <div class="bm-field">
          <label for="ss-note">Ghi chú điều chỉnh (lý do nhập / xuất / kiểm kê)</label>
          <textarea id="ss-note" name="note" class="form-input" rows="2" maxlength="500" placeholder="Ví dụ: Nhập thêm lô hàng mới từ nhà cung cấp..." aria-describedby="ss-note-error"></textarea>
          <div id="ss-note-error" class="bm-field-error" role="alert" hidden></div>
        </div>
        <div class="bm-detail-box" style="background:#fff8ed;border-color:#fde68a;">
          Xác nhận điều chỉnh: <strong id="ss-diff-preview">0 → 0</strong>
        </div>
      </div>
      <div class="bm-ws-modal__foot">
        <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy bỏ</button>
        <button type="submit" class="btn btn--primary btn--sm" id="ss-submit-btn">Xác nhận cập nhật kho</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Lịch sử điều chỉnh tồn kho biến thể (Staff) -->
<div class="bm-ws-modal-backdrop" id="staff-stock-history-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--lg" role="dialog" aria-modal="true" aria-labelledby="staff-stock-history-title">
    <div class="bm-ws-modal__head">
      <h3 id="staff-stock-history-title">Lịch sử điều chỉnh tồn kho</h3>
      <button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button>
    </div>
    <div class="bm-ws-modal__body" id="staff-stock-history-body">Đang tải lịch sử tồn kho...</div>
    <div class="bm-ws-modal__foot">
      <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng</button>
    </div>
  </div>
</div>

<!-- Modal Hộp thoại hỗ trợ khách hàng 2 chiều & Ghi chú nội bộ (Staff) -->
<div class="bm-ws-modal-backdrop" id="staff-contact-modal" hidden>
  <div class="bm-ws-modal bm-ws-modal--lg" role="dialog" aria-modal="true" aria-labelledby="staff-contact-modal-title">
    <div class="bm-ws-modal__head">
      <h3 id="staff-contact-modal-title">Hộp thoại hỗ trợ khách hàng</h3>
      <button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button>
    </div>
    <div class="bm-ws-modal__body">
      <div class="bm-detail-box" style="display:grid;gap:4px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
          <div>Khách hàng: <strong id="sc-name">—</strong> (<span id="sc-email">—</span>)</div>
          <div style="display:flex;align-items:center;gap:8px;">
            <span id="sc-current-status">—</span>
            <button type="button" class="btn btn--outline btn--sm" id="sc-refresh-btn">Làm mới</button>
          </div>
        </div>
        <div>Điện thoại: <span id="sc-phone">—</span> · Chủ đề: <strong id="sc-topic">—</strong></div>
        <div>Thời gian gửi: <span id="sc-time">—</span></div>
        <div id="sc-handled-info" style="font-size:12px;color:#8c6f5a;"></div>
      </div>

      <div class="bm-support-chat" aria-label="Lịch sử trò chuyện hỗ trợ khách hàng">
        <div class="bm-support-chat__bar">
          <strong style="font-size:13px;color:#70452b;">Hội thoại với khách hàng (trái: Khách · phải: Nhân viên / Admin)</strong>
          <span id="sc-chat-sync-state" style="font-size:11.5px;color:#8c6f5a;"></span>
        </div>
        <div id="sc-chat-messages" class="bm-support-chat__messages" aria-live="polite"></div>
        <div id="sc-guest-notice" class="bm-support-chat__notice" hidden>
          Yêu cầu này do khách chưa đăng nhập gửi nên không có hộp thư 2 chiều trên web. Vui lòng liên hệ qua SĐT/Email và lưu ghi chú nội bộ bên dưới.
        </div>
        <form id="staff-contact-chat-form" class="bm-support-chat__compose" novalidate>
          <textarea id="sc-chat-input" class="form-input" rows="2" maxlength="2000" placeholder="Nhập tin nhắn gửi trực tiếp cho khách hàng..." aria-label="Tin nhắn gửi cho khách hàng"></textarea>
          <button type="submit" class="btn btn--primary btn--sm" id="sc-chat-send-btn">Gửi tin nhắn</button>
        </form>
      </div>

      <form id="staff-contact-form" class="bm-support-internal-box" novalidate>
        <input type="hidden" id="sc-contact-id" name="contact_id">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
          <strong style="font-size:13.5px;color:#70452b;">Trạng thái xử lý &amp; Ghi chú nội bộ</strong>
          <span style="font-size:11.5px;color:#b45309;font-weight:600;">Chỉ Admin/Staff thấy — không hiển thị cho khách</span>
        </div>
        <div class="bm-form-grid">
          <div class="bm-field">
            <label for="sc-status">Trạng thái xử lý <span class="bm-req">*</span></label>
            <select id="sc-status" name="status" class="form-input" aria-describedby="sc-status-error">
              <option value="new">Mới tiếp nhận</option>
              <option value="in_progress">Đang xử lý</option>
              <option value="resolved">Đã xử lý</option>
            </select>
            <div id="sc-status-error" class="bm-field-error" role="alert" hidden></div>
          </div>
          <div class="bm-field">
            <label for="sc-reply">Ghi chú nội bộ</label>
            <textarea id="sc-reply" name="reply" class="form-input" rows="2" maxlength="2000" placeholder="Ghi chú xử lý nội bộ (không gửi cho khách)..." aria-describedby="sc-reply-error"></textarea>
            <div id="sc-reply-error" class="bm-field-error" role="alert" hidden></div>
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px;">
          <button type="submit" class="btn btn--outline btn--sm" id="sc-submit-btn">Lưu trạng thái &amp; ghi chú nội bộ</button>
        </div>
      </form>
    </div>
    <div class="bm-ws-modal__foot">
      <button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Đóng hộp thoại</button>
    </div>
  </div>
</div>

<script defer src="<?= App::e(App::asset('js/workspace-common.js')) ?>"></script>
<script defer src="<?= App::e(App::asset('js/staff-workspace.js')) ?>"></script>
