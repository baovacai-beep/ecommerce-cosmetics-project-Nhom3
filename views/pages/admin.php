<?php
declare(strict_types=1);

/**
 * ============================================================================
 * BAKEMATE E-COMMERCE SYSTEM - ADMIN DASHBOARD VIEW (8 TABS)
 * Project: BakeMate (bakemate-ecommerce-project)
 * Module: Feature Admin Dashboard 8 Tabs (feature/admin-dashboard)
 * Author: Tran Thi Bao Ngoc (Bao Ngoc - Admin / PM / Data Lead)
 * Description:
 *   Giao diện Trung tâm Quản trị toàn diện gồm 4 thẻ KPI chỉ số & 8 tab nghiệp vụ:
 *   - Tab 1: Đơn hàng & Duyệt yêu cầu hủy đơn hoàn kho tự động (F17, F23)
 *   - Tab 2: Quản lý Sản phẩm & Kho hàng (F14, F16)
 *   - Tab 3: Quản lý Công thức làm bánh (F15)
 *   - Tab 4: Quản lý Voucher & Khuyến mãi (F22)
 *   - Tab 5: Quản trị Bài viết Blog CMS
 *   - Tab 6: Kiểm duyệt Đánh giá sản phẩm (F21)
 *   - Tab 7: Quản lý Tài khoản, Phân quyền Super Admin & Security Logs (NFR04, NFR05)
 *   - Tab 8: Xử lý Liên hệ & Phản hồi từ Khách hàng
 * ============================================================================
 */

$statusLabels = ['pending' => 'Chờ xác nhận', 'preparing' => 'Đang chuẩn bị', 'shipping' => 'Đang giao hàng', 'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy'];
$pendingCancelCount = count($cancelRequests ?? []);
$newContactCount = (int) ($stats['new_contacts'] ?? 0);
?>
<main class="php-page-container bm-admin-workspace" id="bm-admin-workspace">
  <aside class="bm-workspace-sidebar" aria-label="Điều hướng quản trị BakeMate">
    <a class="bm-workspace-brand" href="<?= App::e(App::url('')) ?>"><img src="<?= App::e(App::asset('images/logo.jpg')) ?>" alt="BakeMate"><span>QUẢN TRỊ HỆ THỐNG</span></a>
    <div class="bm-workspace-sidebar-caption">KHÔNG GIAN LÀM VIỆC</div>
    <nav class="bm-workspace-menu" aria-label="Các chức năng Admin">
      <?php foreach ([
        'overview' => ['icon' => '▦', 'label' => 'Tổng quan'],
        'orders' => ['icon' => '▤', 'label' => 'Đơn hàng', 'count' => $pendingCancelCount],
        'products' => ['icon' => '◫', 'label' => 'Sản phẩm & kho'],
        'recipes' => ['icon' => '♧', 'label' => 'Công thức làm bánh'],
        'coupons' => ['icon' => '◇', 'label' => 'Ưu đãi & voucher'],
        'blog' => ['icon' => '▣', 'label' => 'Bài viết & Blog'],
        'reviews' => ['icon' => '☆', 'label' => 'Đánh giá sản phẩm'],
        'contacts' => ['icon' => '✉', 'label' => 'Tin nhắn liên hệ', 'count' => $newContactCount],
        'chatbot' => ['icon' => '◎', 'label' => 'AI Chatbot'],
        'users' => ['icon' => '♙', 'label' => 'Tài khoản & bảo mật'],
      ] as $navKey => $navData): ?>
        <?php if ($navKey === 'users' && empty($currentUser['is_super_admin'])) continue; ?>
        <button type="button" class="bm-side-link js-admin-tab-btn <?= $navKey === 'overview' ? 'is-active' : '' ?>" data-tab="<?= App::e($navKey) ?>" aria-current="<?= $navKey === 'overview' ? 'page' : 'false' ?>">
          <span class="bm-side-icon" aria-hidden="true"><?= App::e($navData['icon']) ?></span><span><?= App::e($navData['label']) ?></span>
          <?php if (!empty($navData['count'])): ?><span class="bm-nav-count"><?= (int) $navData['count'] ?></span><?php endif; ?>
        </button>
      <?php endforeach; ?>
    </nav>
    <div class="bm-workspace-sidebar-bottom">
      <span class="bm-workspace-role"><?= !empty($currentUser['is_super_admin']) ? 'Super Admin' : 'Admin' ?></span>
      <strong><?= App::e($currentUser['full_name'] ?? 'Quản trị viên') ?></strong>
      <a href="<?= App::e(App::url('')) ?>">↗ Xem website khách hàng</a>
    </div>
  </aside>
  <div class="bm-workspace-content">
    <div class="bm-workspace-topline"><div class="bm-workspace-breadcrumb">BAKEMATE <span>/</span> HỆ THỐNG QUẢN TRỊ</div><div class="bm-workspace-topline-actions"><span class="bm-workspace-dot"></span><span><span class="bm-hide-sm">Phiên làm việc </span>đang hoạt động</span> <a href="<?= App::e(App::url('?c=auth&a=logout')) ?>">Đăng xuất ↗</a></div></div>
  <header class="bm-workspace-heading">
    <div><span class="bm-eyebrow"><?= !empty($currentUser['is_super_admin']) ? 'SUPER ADMIN · TOÀN QUYỀN HỆ THỐNG' : 'ADMIN · QUẢN LÝ KINH DOANH' ?></span>
      <h1>Xin chào, <?= App::e($currentUser['full_name'] ?? 'Quản trị viên') ?> <span aria-hidden="true">✦</span></h1>
      <p>Theo dõi hoạt động cửa hàng và quản lý mọi công việc tại một nơi.</p>
    </div>
    <a class="btn btn--outline btn--sm" href="<?= App::e(App::url('')) ?>">↗ Xem cửa hàng</a>
  </header>
  <!-- Dữ liệu thống kê lấy từ Backend hiện tại -->
  <div class="bm-workspace-kpis" aria-label="Chỉ số cửa hàng">
    <div class="bm-kpi"><span class="bm-kpi-symbol">↗</span><span class="bm-kpi-label">Tổng doanh thu</span><strong><?= App::e(App::formatCurrency((int) ($stats['total_revenue'] ?? 0))) ?></strong><small>Giá trị theo thống kê hệ thống</small></div>
    <div class="bm-kpi"><span class="bm-kpi-symbol">▤</span><span class="bm-kpi-label">Tổng đơn hàng</span><strong><?= (int) ($stats['total_orders'] ?? 0) ?></strong><small><?= (int) ($stats['pending_orders'] ?? 0) ?> đơn chờ xác nhận</small></div>
    <div class="bm-kpi"><span class="bm-kpi-symbol">◫</span><span class="bm-kpi-label">Sản phẩm đang bán</span><strong><?= (int) ($stats['active_products'] ?? 0) ?></strong><small><?= (int) ($stats['total_recipes'] ?? 0) ?> công thức làm bánh</small></div>
    <div class="bm-kpi"><span class="bm-kpi-symbol">♙</span><span class="bm-kpi-label">Tài khoản khách hàng</span><strong><?= (int) ($stats['total_users'] ?? 0) ?></strong><small><?= (int) ($stats['new_contacts'] ?? 0) ?> liên hệ mới</small></div>
  </div>
  <section class="bm-overview-grid js-admin-panel" data-panel="overview">
    <div class="bm-overview-main php-card">
      <div class="bm-section-kicker">CÔNG VIỆC TRONG NGÀY</div><h2>Tổng quan vận hành</h2>
      <p>Truy cập nhanh các công việc cần theo dõi, số liệu được lấy từ dữ liệu thực của BakeMate.</p>
      <div class="bm-quick-list">
        <button class="bm-quick-item js-admin-goto" type="button" data-target="orders"><span class="bm-quick-icon">▤</span><span><strong>Kiểm tra đơn hàng</strong><small><?= (int) ($stats['pending_orders'] ?? 0) ?> đơn chờ xác nhận</small></span><b>→</b></button>
        <button class="bm-quick-item js-admin-goto" type="button" data-target="products"><span class="bm-quick-icon">◫</span><span><strong>Quản lý sản phẩm và tồn kho</strong><small>Kiểm tra thông tin, giá bán và tồn kho</small></span><b>→</b></button>
        <button class="bm-quick-item js-admin-goto" type="button" data-target="recipes"><span class="bm-quick-icon">♧</span><span><strong>Cập nhật công thức</strong><small>Quản lý nguyên liệu và Recipe-to-Cart</small></span><b>→</b></button>
        <button class="bm-quick-item js-admin-goto" type="button" data-target="contacts"><span class="bm-quick-icon">✉</span><span><strong>Phản hồi khách hàng</strong><small><?= $newContactCount ?> tin nhắn mới</small></span><b>→</b></button>
      </div>
    </div>
    <div class="bm-overview-aside">
      <div class="bm-welcome-tile"><span>BAKEMATE · CÙNG LÀM BÁNH</span><h3>Quản lý cửa hàng nhẹ nhàng hơn mỗi ngày.</h3><p>Đơn hàng, sản phẩm và công thức đều được quản lý trong cùng hệ thống.</p><span class="bm-welcome-art" aria-hidden="true">✳</span></div>
      <div class="bm-overview-notice php-card"><div class="bm-section-kicker">CẦN CHÚ Ý</div><strong><?= $pendingCancelCount ?> yêu cầu hủy đơn</strong><p>Kiểm tra các yêu cầu đang chờ duyệt và cập nhật đơn hàng theo đúng quy trình.</p><button class="btn btn--outline btn--sm js-admin-goto" type="button" data-target="orders">Xem yêu cầu →</button></div>
    </div>
  </section>

  <!-- Tabs Navigation (8 Tabs) -->
  <div class="bm-legacy-tabs" hidden>
    <?php foreach([
        'orders' => ['label' => 'Đơn hàng & Hủy đơn', 'badge' => $pendingCancelCount, 'badgeColor' => '#dc2626'],
        'products' => ['label' => 'Sản phẩm & Kho', 'badge' => 0, 'badgeColor' => ''],
        'recipes' => ['label' => 'Công thức (F15)', 'badge' => 0, 'badgeColor' => ''],
        'coupons' => ['label' => 'Voucher (F22)', 'badge' => 0, 'badgeColor' => ''],
        'blog' => ['label' => 'Blog CMS', 'badge' => 0, 'badgeColor' => ''],
        'reviews' => ['label' => 'Đánh giá (F21)', 'badge' => 0, 'badgeColor' => ''],
        'users' => ['label' => 'Tài khoản & Logs', 'badge' => 0, 'badgeColor' => ''],
        'contacts' => ['label' => 'Liên hệ', 'badge' => $newContactCount, 'badgeColor' => '#d97706'],
        'chatbot' => ['label' => 'AI Chatbot', 'badge' => 0, 'badgeColor' => ''],
    ] as $tk => $tinfo): ?>
      <button type="button" class="btn btn--sm <?= $tk === 'orders' ? 'btn--primary' : 'btn--outline' ?> js-admin-tab-btn" data-tab="<?= $tk ?>">
        <?= App::e($tinfo['label']) ?>
        <?php if (!empty($tinfo['badge'])): ?>
          <span style="display:inline-block;padding:2px 7px;font-size:11px;border-radius:999px;background:<?= $tinfo['badgeColor'] ?>;color:#fff;margin-left:5px;font-weight:700;"><?= (int) $tinfo['badge'] ?></span>
        <?php endif; ?>
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Tab 1: Orders + Cancel Requests -->
  <section class="php-card js-admin-panel" data-panel="orders" hidden>
    <h2 style="margin:0 0 12px;color:#70452b;">Quản lý Đơn hàng</h2>
    <div class="bm-table-tools"><label class="bm-filter-search">⌕ <input id="bm-order-search" type="search" placeholder="Tìm mã đơn, khách hàng, số điện thoại…" aria-label="Tìm đơn hàng"></label><select id="bm-order-filter" class="form-input" aria-label="Lọc trạng thái đơn hàng"><option value="">Tất cả trạng thái</option><?php foreach ($statusLabels as $k => $label): ?><option value="<?= App::e($k) ?>"><?= App::e($label) ?></option><?php endforeach; ?></select></div>
    <?php if (!empty($cancelRequests)): ?>
      <div style="background:#fff8ed;border:1px solid #e6c9a2;border-radius:10px;padding:12px;margin-bottom:16px;">
        <strong style="color:#b45309;">Yêu cầu hủy đơn cần duyệt (<?= count($cancelRequests) ?>):</strong>
        <?php foreach ($cancelRequests as $cr): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #f0e4d3;font-size:13.5px;">
            <span>Đơn <strong>#<?= App::e($cr['order_code']) ?></strong> (<?= App::e($cr['customer_name']) ?>): <?= App::e($cr['reason']) ?> — <strong><?= App::e($cr['status']) ?></strong></span>
            <?php if ($cr['status'] === 'pending'): ?>
              <div style="display:flex;gap:6px;">
                <button type="button" class="btn btn--primary btn--sm js-admin-cancel-decision" data-id="<?= (int) $cr['id'] ?>" data-decision="approve">Duyệt hủy &amp; Hoàn kho</button>
                <button type="button" class="btn btn--outline btn--sm js-admin-cancel-decision" data-id="<?= (int) $cr['id'] ?>" data-decision="reject">Từ chối</button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div style="overflow-x:auto;">
      <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
        <thead>
          <tr style="background:#fff8ed;color:#70452b;text-align:left;">
            <th style="padding:10px;">Mã đơn</th>
            <th style="padding:10px;">Khách hàng</th>
            <th style="padding:10px;">Tổng tiền</th>
            <th style="padding:10px;">Trạng thái</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr class="bm-order-row" data-status="<?= App::e($o['status']) ?>" style="border-bottom:1px solid #f0e4d3;">
              <td style="padding:10px;font-weight:700;">#<?= App::e($o['order_code']) ?></td>
              <td style="padding:10px;"><?= App::e($o['customer_name']) ?> · <?= App::e($o['customer_phone']) ?><div style="font-size:12px;color:#7c5c46;"><?= App::e($o['street_address'] . ', ' . $o['province']) ?></div></td>
              <td style="padding:10px;font-weight:700;"><?= App::e(App::formatCurrency((int) $o['total_amount'])) ?></td>
              <td style="padding:10px;">
                <select class="form-input js-admin-order-status" data-order-id="<?= (int) $o['id'] ?>" style="width:auto;">
                  <?php foreach ($statusLabels as $sk => $sl): ?>
                    <option value="<?= $sk ?>" <?= $o['status'] === $sk ? 'selected' : '' ?>><?= App::e($sl) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Tab 2: Products CRUD -->
  <section class="php-card js-admin-panel" data-panel="products" hidden>
    <div class="bm-panel-head">
      <h2 style="margin:0;color:#70452b;">Quản lý Sản phẩm &amp; Tồn kho</h2>
      <button type="button" class="btn btn--primary btn--sm" id="btn-admin-new-prod">+ Thêm sản phẩm mới</button>
    </div>

    <form id="admin-prod-form" enctype="multipart/form-data" hidden style="background:#fff8ed;border:1px solid #e6c9a2;border-radius:12px;padding:16px;margin-bottom:18px;display:grid;gap:10px;">
      <input type="hidden" name="id" id="ap-id" value="0">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;">
        <input type="text" name="name" id="ap-name" class="form-input" placeholder="Tên sản phẩm *" required>
        <select name="category_name" id="ap-cat" class="form-input">
          <option value="Nguyên liệu">Nguyên liệu</option>
          <option value="Dụng cụ">Dụng cụ</option>
          <option value="Phụ kiện & Đóng gói">Phụ kiện &amp; Đóng gói</option>
        </select>
        <input type="text" name="brand_name" id="ap-brand" class="form-input" placeholder="Thương hiệu" value="BakeMate">
        <input type="text" name="packaging_label" id="ap-pack" class="form-input" placeholder="Quy cách (vd: Gói 500g)" value="Tiêu chuẩn">
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
        <input type="number" name="price" id="ap-price" class="form-input" placeholder="Giá bán (đ) *" min="1000" required>
        <input type="number" name="old_price" id="ap-old-price" class="form-input" placeholder="Giá gốc (đ)" min="1000">
        <input type="number" name="stock_qty" id="ap-stock" class="form-input" placeholder="Tồn kho" min="0" value="50">
        <select name="stock_status" id="ap-status" class="form-input">
          <option value="in_stock">Còn hàng</option>
          <option value="out_of_stock">Hết hàng</option>
          <option value="coming_soon">Sắp mở bán</option>
        </select>
      </div>
      <textarea name="description" id="ap-desc" class="form-input" rows="2" placeholder="Mô tả sản phẩm..."></textarea>
      <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:center;">
        <label><input type="checkbox" name="is_perishable" id="ap-perish" value="1"> Hàng tươi lạnh</label>
        <label><input type="checkbox" name="is_new" id="ap-new" value="1"> Sản phẩm mới</label>
        <label><input type="checkbox" name="is_featured" id="ap-feat" value="1"> Nổi bật</label>
        <input type="file" name="product_image" accept="image/jpeg,image/png,image/webp" class="form-input" style="max-width:260px;">
      </div>
      <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn--primary btn--sm">Lưu sản phẩm</button>
        <button type="button" class="btn btn--outline btn--sm" id="btn-admin-cancel-prod">Đóng</button>
      </div>
    </form>

    <div class="bm-table-tools"><label class="bm-filter-search">⌕ <input id="bm-product-search" type="search" placeholder="Tìm tên sản phẩm, danh mục…" aria-label="Tìm sản phẩm"></label><select class="form-input" id="bm-product-category" aria-label="Lọc danh mục"><option value="">Tất cả danh mục</option><option value="Nguyên liệu">Nguyên liệu</option><option value="Dụng cụ">Dụng cụ</option><option value="Phụ kiện">Phụ kiện &amp; Đóng gói</option></select></div>
    <div style="overflow-x:auto;">
      <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
        <thead>
          <tr style="background:#fff8ed;color:#70452b;text-align:left;">
            <th style="padding:10px;">ID</th>
            <th style="padding:10px;">Sản phẩm</th>
            <th style="padding:10px;">Danh mục</th>
            <th style="padding:10px;">Giá</th>
            <th style="padding:10px;">Kho</th>
            <th style="padding:10px;">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr class="bm-product-row" data-category="<?= App::e($p['category_name']) ?>" style="border-bottom:1px solid #f0e4d3;<?= !empty($p['is_hidden']) ? 'opacity:0.55;' : '' ?>">
              <td style="padding:10px;">#<?= (int) $p['id'] ?></td>
              <td style="padding:10px;font-weight:700;color:#70452b;"><div class="bm-product-info"><img src="<?= App::e(App::asset((string) ($p['primary_image'] ?? 'images/logo.jpg'))) ?>" alt="" loading="lazy"><span><strong><?= App::e($p['name']) ?></strong><small><?= App::e($p['brand_name'] ?? '') ?> · <?= App::e($p['packaging_label'] ?? '') ?></small></span></div></td>
              <td style="padding:10px;"><?= App::e($p['category_name']) ?></td>
              <td style="padding:10px;"><?= App::e(App::formatCurrency((int) $p['default_price'])) ?></td>
              <td style="padding:10px;"><?= (int) $p['default_stock_qty'] ?></td>
              <td style="padding:10px;display:flex;gap:6px;">
                <button type="button" class="btn btn--outline btn--sm js-admin-edit-prod"
                        data-prod='<?= App::e(json_encode([
                            'id' => (int) $p['id'],
                            'name' => $p['name'],
                            'category_name' => $p['category_name'],
                            'brand_name' => $p['brand_name'],
                            'packaging_label' => $p['packaging_label'],
                            'price' => (int) $p['default_price'],
                            'old_price' => (int) $p['default_old_price'],
                            'stock_qty' => (int) $p['default_stock_qty'],
                            'stock_status' => $p['stock_status'],
                            'description' => $p['description'],
                            'is_perishable' => !empty($p['is_perishable']),
                            'is_new' => !empty($p['is_new']),
                            'is_featured' => !empty($p['is_featured']),
                        ], JSON_UNESCAPED_UNICODE)) ?>'>Sửa</button>
                <button type="button" class="btn btn--outline btn--sm js-admin-hide-prod" data-id="<?= (int) $p['id'] ?>"><?= !empty($p['is_hidden']) ? 'Hiện lại' : 'Ẩn SP' ?></button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Tab 3: Recipes CRUD (F15) -->
  <section class="php-card js-admin-panel" data-panel="recipes" hidden>
    <h2 style="margin:0 0 12px;color:#70452b;">Quản lý Công thức làm bánh (F15)</h2>
    <form id="admin-recipe-form" style="background:#fff8ed;border-radius:12px;padding:14px;margin-bottom:16px;display:grid;gap:10px;">
      <input type="hidden" name="id" id="ar-id" value="0">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
        <input type="text" name="title" id="ar-title" class="form-input" placeholder="Tên công thức mới *" required>
        <input type="text" name="category" id="ar-cat" class="form-input" value="Bánh ngọt" placeholder="Danh mục">
        <input type="number" name="default_servings" id="ar-serv" class="form-input" min="1" value="4" placeholder="Số phần gốc">
        <input type="number" name="bake_minutes" id="ar-mins" class="form-input" min="5" value="35" placeholder="Phút nướng">
      </div>
      <input type="text" name="subtitle" id="ar-sub" class="form-input" placeholder="Mô tả ngắn công thức">
      <textarea name="steps_text" id="ar-steps" class="form-input" rows="3" placeholder="Mỗi dòng 1 bước hướng dẫn làm bánh..."></textarea>
      <label><input type="checkbox" name="is_published" value="1" checked> Công khai công thức</label>
      <div><button type="submit" class="btn btn--primary btn--sm">Lưu công thức</button></div>
    </form>

    <div class="bm-table-scroll">
    <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
      <tbody>
        <?php foreach ($recipes as $rc): ?>
          <tr style="border-bottom:1px solid #f0e4d3;">
            <td style="padding:8px;font-weight:700;color:#70452b;"><?= App::e($rc['title']) ?></td>
            <td style="padding:8px;"><?= App::e($rc['category']) ?> · <?= (int) $rc['default_servings'] ?> phần</td>
            <td style="padding:8px;text-align:right;">
              <button type="button" class="btn btn--outline btn--sm js-admin-del-recipe" data-id="<?= (int) $rc['id'] ?>">Xóa</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>

  <!-- Tab 4: Coupons (F22) -->
  <section class="php-card js-admin-panel" data-panel="coupons" hidden>
    <h2 style="margin:0 0 12px;color:#70452b;">Quản lý Mã khuyến mãi (F22)</h2>
    <form id="admin-coupon-form" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;background:#fff8ed;padding:14px;border-radius:10px;margin-bottom:16px;">
      <input type="text" name="code" class="form-input" placeholder="Mã (vd: TET20)" required>
      <select name="discount_scope" class="form-input"><option value="product">Giảm tiền hàng</option><option value="shipping">Freeship</option></select>
      <select name="discount_type" class="form-input"><option value="percent">Theo %</option><option value="fixed">Số tiền cố định (đ)</option></select>
      <input type="number" name="discount_value" class="form-input" placeholder="Giá trị giảm" min="1" required>
      <input type="number" name="min_subtotal" class="form-input" placeholder="Đơn tối thiểu" min="0" value="0">
      <input type="text" name="description" class="form-input" placeholder="Mô tả ưu đãi" required>
      <button type="submit" class="btn btn--primary btn--sm">Lưu Voucher</button>
    </form>
    <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
      <tbody>
        <?php foreach ($coupons as $cp): ?>
          <tr style="border-bottom:1px solid #f0e4d3;">
            <td style="padding:8px;font-weight:800;color:#70452b;"><?= App::e($cp['code']) ?></td>
            <td style="padding:8px;"><?= App::e($cp['description']) ?></td>
            <td style="padding:8px;">Đã dùng: <?= (int) $cp['used_count'] ?> / <?= (int) $cp['usage_limit'] ?></td>
            <td style="padding:8px;"><button type="button" class="btn btn--outline btn--sm js-admin-toggle-coupon" data-id="<?= (int) $cp['id'] ?>"><?= !empty($cp['is_active']) ? 'Đang bật' : 'Đang tắt' ?></button></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <!-- Tab 5: Blog CMS -->
  <section class="php-card js-admin-panel" data-panel="blog" hidden>
    <h2 style="margin:0 0 12px;color:#70452b;">Quản lý Bài viết Blog</h2>
    <form id="admin-blog-form" style="display:grid;gap:10px;background:#fff8ed;padding:14px;border-radius:10px;margin-bottom:16px;">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;">
        <input type="text" name="title" class="form-input" placeholder="Tiêu đề bài viết *" required>
        <select name="category" class="form-input">
          <option value="Kiến thức làm bánh">Kiến thức làm bánh</option>
          <option value="Nguyên liệu làm bánh">Nguyên liệu làm bánh</option>
          <option value="Dụng cụ làm bánh">Dụng cụ làm bánh</option>
          <option value="Công thức làm bánh">Công thức làm bánh</option>
          <option value="Mẹo & kinh nghiệm">Mẹo &amp; kinh nghiệm</option>
        </select>
      </div>
      <textarea name="excerpt" class="form-input" rows="2" placeholder="Tóm tắt bài viết *" required></textarea>
      <textarea name="steps_text" class="form-input" rows="2" placeholder="Nội dung từng đoạn (mỗi dòng 1 đoạn)..."></textarea>
      <div><button type="submit" class="btn btn--primary btn--sm">Đăng bài Blog mới</button></div>
    </form>
    <?php foreach ($blogPosts as $bp): ?>
      <div style="padding:8px 0;border-bottom:1px solid #f0e4d3;font-size:13.5px;">
        <strong><?= App::e($bp['title']) ?></strong> · <span style="color:#7c5c46;"><?= App::e($bp['category']) ?></span>
      </div>
    <?php endforeach; ?>
  </section>

  <!-- Tab 6: Reviews Moderation (F21) -->
  <section class="php-card js-admin-panel" data-panel="reviews" hidden>
    <h2 style="margin:0 0 12px;color:#70452b;">Kiểm duyệt Đánh giá sản phẩm (F21)</h2>
    <?php if (empty($reviews)): ?>
      <p style="color:#7c5c46;">Chưa có đánh giá nào được gửi từ khách hàng.</p>
    <?php else: ?>
      <?php foreach ($reviews as $rv): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f0e4d3;font-size:13.5px;">
          <div>
            <strong><?= App::e($rv['reviewer_name']) ?></strong> đánh giá <strong><?= App::e($rv['product_name']) ?></strong> (<?= (int) $rv['rating'] ?>/5):
            <div style="color:#4a2d1b;"><?= App::e($rv['comment']) ?></div>
          </div>
          <button type="button" class="btn btn--outline btn--sm js-admin-mod-review" data-id="<?= (int) $rv['id'] ?>" data-status="<?= $rv['status'] === 'approved' ? 'hidden' : 'approved' ?>">
            <?= $rv['status'] === 'approved' ? 'Ẩn đánh giá' : 'Hiện lại' ?>
          </button>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- Tab 7: Users & Security Logs -->
  <section class="php-card js-admin-panel" data-panel="users" hidden>
    <h2 style="margin:0 0 12px;color:#70452b;">Tài khoản &amp; Nhật ký bảo mật</h2>

    <?php if (!empty($currentUser['is_super_admin'])): ?>
      <form id="admin-create-priv-form" style="background:#fff8ed;padding:14px;border-radius:10px;margin-bottom:16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
        <input type="text" name="full_name" class="form-input" placeholder="Họ tên *" required>
        <input type="email" name="email" class="form-input" placeholder="Email *" required>
        <input type="tel" name="phone" class="form-input" placeholder="Số điện thoại">
        <input type="password" name="password" class="form-input" placeholder="Mật khẩu (>=8 ký tự) *" minlength="8" required>
        <select name="role" class="form-input"><option value="staff">Nhân viên (Staff)</option><option value="admin">Quản trị viên (Admin)</option></select>
        <button type="submit" class="btn btn--primary btn--sm">Cấp tài khoản</button>
      </form>
    <?php endif; ?>

    <div class="bm-table-scroll" style="margin-bottom:20px;">
    <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
      <thead>
        <tr style="background:#fff8ed;color:#70452b;text-align:left;">
          <th>Tài khoản</th>
          <th>Vai trò</th>
          <th>Trạng thái</th>
          <th style="text-align:right;">Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u):
          $isLocked = !empty($u['lock_until']) && strtotime((string) $u['lock_until']) > time();
        ?>
          <tr style="border-bottom:1px solid #f0e4d3;">
            <td style="padding:8px;"><strong><?= App::e($u['full_name']) ?></strong><div style="font-size:12px;color:#7c5c46;"><?= App::e($u['email']) ?></div></td>
            <td style="padding:8px;"><?= App::e(strtoupper((string) $u['role'])) ?><?= !empty($u['is_super_admin']) ? ' (SUPER)' : '' ?></td>
            <td style="padding:8px;">Sai: <?= (int) $u['failed_attempts'] ?> <?= $isLocked ? '<strong style="color:#b91c1c;">Đang khóa</strong>' : 'Hoạt động' ?></td>
            <td style="padding:8px;text-align:right;"><button type="button" class="btn btn--outline btn--sm js-admin-lock-user" data-id="<?= (int) $u['id'] ?>"><?= $isLocked ? 'Mở khóa' : 'Khóa' ?></button></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>

    <h3 style="margin:0 0 8px;color:#70452b;font-size:16px;">Security Logs gần nhất</h3>
    <div style="max-height:220px;overflow-y:auto;font-size:12.5px;border:1px solid #f0e4d3;border-radius:8px;padding:10px;">
      <?php foreach ($securityLogs as $lg): ?>
        <div style="padding:5px 0;border-bottom:1px dashed #f0e4d3;">
          <strong>[<?= App::e($lg['event_type']) ?>]</strong> <?= App::e($lg['email'] ?? '') ?> — <?= App::e($lg['detail']) ?> (<?= App::e($lg['created_at']) ?>)
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Tab 8: Contacts -->
  <section class="php-card js-admin-panel" data-panel="contacts" hidden>
    <h2 style="margin:0 0 12px;color:#70452b;">Tin nhắn Liên hệ từ Khách hàng</h2>
    <?php if (empty($contacts)): ?>
      <p style="color:#7c5c46;">Chưa có tin nhắn liên hệ nào.</p>
    <?php else: ?>
      <?php foreach ($contacts as $c): ?>
        <div style="border:1px solid #efe3d2;border-radius:10px;padding:12px;margin-bottom:10px;">
          <strong><?= App::e($c['full_name']) ?></strong> (<?= App::e($c['email']) ?>) · Chủ đề: <?= App::e($c['topic']) ?> · Trạng thái: <strong><?= App::e($c['status']) ?></strong>
          <p style="margin:6px 0;font-size:13.5px;"><?= App::e($c['message']) ?></p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <input type="text" class="form-input js-admin-cnt-reply" style="flex:1;min-width:200px;" data-id="<?= (int) $c['id'] ?>" value="<?= App::e($c['staff_reply'] ?? '') ?>" placeholder="Ghi chú phản hồi...">
            <button type="button" class="btn btn--primary btn--sm js-admin-cnt-btn" data-id="<?= (int) $c['id'] ?>">Đánh dấu Đã xử lý</button>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <!-- TAB 9: AI CHATBOT SETTINGS -->
  <?php
    $cb = is_array($chatbotSettings ?? null) ? $chatbotSettings : [];
    $cbEnabled = !empty($cb['enabled']);
    $cbProvider = (string) ($cb['provider'] ?? 'auto');
    $cbFallbackGemini = !isset($cb['fallback_to_gemini']) || !empty($cb['fallback_to_gemini']);
    $cbHfReady = !empty($cb['hf_configured']);
    $cbGemReady = !empty($cb['gemini_configured']);
  ?>
  <section class="php-card js-admin-panel" data-panel="chatbot" hidden>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
      <div>
        <h2 style="font-size:18px;font-weight:800;margin:0 0 4px;">Điều khiển Trợ lý AI Chatbot (Hugging Face &amp; Gemini 3.5 Flash)</h2>
        <p style="font-size:13px;color:var(--bm-muted);margin:0;">Quản lý bật/tắt bong bóng chat ngoài trang và chọn AI trả lời. Ở chế độ Tự động, hệ thống ưu tiên Hugging Face trước; chỉ chuyển sang Gemini 3.5 Flash khi Hugging Face hết hạn mức hoặc lỗi.</p>
      </div>
      <span id="admin-cb-status-pill" style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;font-size:12.5px;font-weight:700;background:<?= $cbEnabled ? '#ecfdf5' : '#fef2f2' ?>;color:<?= $cbEnabled ? '#15803d' : '#b91c1c' ?>;border:1px solid <?= $cbEnabled ? '#bbf7d0' : '#fecaca' ?>;">
        <?= $cbEnabled ? 'Chatbot đang BẬT' : 'Chatbot đang TẮT' ?>
      </span>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
      <span style="font-size:12.5px;padding:5px 10px;border-radius:8px;background:#fffaf3;border:1px solid #eadbc6;">
        Hugging Face Token (<code>HF_API_TOKEN</code>):
        <strong style="color:<?= $cbHfReady ? '#15803d' : '#b45309' ?>;"><?= $cbHfReady ? 'Đã cấu hình (.env)' : 'Chưa có key (.env)' ?></strong>
      </span>
      <span style="font-size:12.5px;padding:5px 10px;border-radius:8px;background:#fffaf3;border:1px solid #eadbc6;">
        Gemini Key (<code>GEMINI_API_KEY</code>):
        <strong style="color:<?= $cbGemReady ? '#15803d' : '#b45309' ?>;"><?= $cbGemReady ? 'Đã cấu hình (.env)' : 'Chưa có key (.env)' ?></strong>
      </span>
    </div>

    <form id="admin-chatbot-form" style="display:grid;gap:14px;">
      <label style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #eadbc6;border-radius:12px;background:#fffaf3;cursor:pointer;">
        <span>
          <strong style="display:block;font-size:14px;">Bật bong bóng Chatbot AI trên trang khách hàng</strong>
          <small style="color:var(--bm-muted);">Tắt công tắc này sẽ ẩn nút "Hỏi làm bánh" ở ngoài cửa hàng và tạm dừng API <code>/chat.php</code>.</small>
        </span>
        <input type="checkbox" id="admin-cb-enabled" name="enabled" value="1" <?= $cbEnabled ? 'checked' : '' ?> style="width:20px;height:20px;accent-color:#70452b;">
      </label>

      <div>
        <strong style="display:block;font-size:14px;margin-bottom:8px;">Chọn AI trả lời chính</strong>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">
          <?php
            $providerOptions = [
                'auto' => ['title' => 'Tự động (Khuyên dùng)', 'desc' => 'Ưu tiên Hugging Face trước (cất Gemini nếu HF trả lời). Tự động chuyển Gemini 3.5 Flash khi HF hết hạn mức.'],
                'huggingface' => ['title' => 'Chỉ Hugging Face', 'desc' => 'Chỉ gọi Hugging Face Inference. Nếu lỗi hoặc hết hạn mức sẽ trả lời từ kho nội bộ, không gọi Gemini.'],
                'gemini' => ['title' => 'Chỉ Gemini 3.5 Flash', 'desc' => 'Dùng trực tiếp Gemini 3.5 Flash (ngữ cảnh tinh gọn, trả lời ngắn đúng trọng tâm).'],
                'local' => ['title' => 'Chỉ Dữ liệu nội bộ', 'desc' => 'Tắt gọi AI bên ngoài, tra cứu trực tiếp công thức & giá bán từ dữ liệu BakeMate.'],
            ];
          ?>
          <?php foreach ($providerOptions as $pval => $pinfo): ?>
            <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:1.5px solid <?= $cbProvider === $pval ? '#70452b' : '#eadbc6' ?>;border-radius:12px;background:#fff;cursor:pointer;">
              <input type="radio" name="provider" value="<?= App::e($pval) ?>" <?= $cbProvider === $pval ? 'checked' : '' ?> style="margin-top:3px;accent-color:#70452b;">
              <span>
                <strong style="display:block;font-size:13.5px;"><?= App::e($pinfo['title']) ?></strong>
                <small style="color:var(--bm-muted);line-height:1.45;display:block;margin-top:2px;"><?= App::e($pinfo['desc']) ?></small>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <label style="display:flex;align-items:center;gap:10px;font-size:13.5px;cursor:pointer;">
        <input type="checkbox" id="admin-cb-fallback-gemini" name="fallback_to_gemini" value="1" <?= $cbFallbackGemini ? 'checked' : '' ?> style="width:17px;height:17px;accent-color:#70452b;">
        <span>Tự động dự phòng sang <strong>Gemini 3.5 Flash</strong> khi Hugging Face hết hạn mức / báo lỗi (áp dụng ở chế độ Tự động)</span>
      </label>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;">
        <div>
          <label for="admin-cb-hf-model" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:4px;">Model Hugging Face Router</label>
          <input id="admin-cb-hf-model" name="hf_model" class="form-input" value="<?= App::e((string) ($cb['hf_model'] ?? 'Qwen/Qwen2.5-7B-Instruct:fastest')) ?>" placeholder="Qwen/Qwen2.5-7B-Instruct:fastest">
        </div>
        <div>
          <label for="admin-cb-gemini-model" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:4px;">Model Gemini Backup</label>
          <input id="admin-cb-gemini-model" name="gemini_model" class="form-input" value="<?= App::e((string) ($cb['gemini_model'] ?? 'gemini-3.5-flash-lite')) ?>" placeholder="gemini-3.5-flash-lite">
        </div>
      </div>

      <div>
        <label for="admin-cb-note" style="display:block;font-size:12.5px;font-weight:700;margin-bottom:4px;">Ghi chú nhanh cho AI (Khuyến mãi / Giao hàng mới)</label>
        <textarea id="admin-cb-note" name="system_note" class="form-input" rows="2" maxlength="500" placeholder="Ví dụ: Tuần này ưu tiên nhắc khách mã CHAOBANMOI giảm 10% tối đa 50k."><?= App::e((string) ($cb['system_note'] ?? '')) ?></textarea>
      </div>

      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <button type="submit" id="admin-cb-save-btn" class="btn btn--primary">Lưu cấu hình AI Chatbot</button>
        <?php if (!empty($cb['updated_at'])): ?>
          <small style="color:var(--bm-muted);">Cập nhật gần nhất: <?= App::e((string) $cb['updated_at']) ?></small>
        <?php endif; ?>
      </div>
    </form>

    <div style="margin-top:18px;padding-top:16px;border-top:1px solid #eadbc6;">
      <strong style="display:block;font-size:14px;margin-bottom:8px;">Kiểm tra nhanh câu trả lời AI theo chế độ đang chọn</strong>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
        <input id="admin-cb-test-input" class="form-input" style="flex:1;min-width:240px;" value="Bột mì số 8 giá bao nhiêu và làm bánh gì ngon?" placeholder="Nhập câu hỏi thử nghiệm...">
        <button type="button" id="admin-cb-test-btn" class="btn btn--outline">Kiểm tra AI ngay</button>
      </div>
      <div id="admin-cb-test-output" hidden style="padding:12px 14px;border-radius:10px;border:1px solid #eadbc6;background:#fffaf3;font-size:13.5px;white-space:pre-wrap;"></div>
    </div>
  </section>
</div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const switchAdminPanel = (key) => {
    document.querySelectorAll('.js-admin-tab-btn').forEach(b => {
      const active = b.dataset.tab === key;
      b.classList.toggle('is-active', active);
      if (b.classList.contains('btn')) {
        b.classList.toggle('btn--primary', active);
        b.classList.toggle('btn--outline', !active);
      }
      b.setAttribute('aria-current', active ? 'page' : 'false');
    });
    document.querySelectorAll('.js-admin-panel').forEach(p => { p.hidden = p.dataset.panel !== key; });
    document.querySelector('.bm-workspace-content')?.scrollIntoView({block:'start', behavior:'smooth'});
  };
  document.querySelectorAll('.js-admin-goto').forEach(b => b.addEventListener('click', () => switchAdminPanel(b.dataset.target)));
  const applyAdminFilters = (type) => {
    const search = (document.getElementById('bm-'+type+'-search')?.value || '').toLocaleLowerCase('vi');
    const filter = document.getElementById(type === 'order' ? 'bm-order-filter':'bm-product-category')?.value || '';
    document.querySelectorAll('.bm-'+type+'-row').forEach(row => {
      const matchText = row.textContent.toLocaleLowerCase('vi').includes(search);
      const matchFilter = !filter || (type === 'order' ? row.dataset.status === filter : (row.dataset.category || '').includes(filter));
      row.hidden = !(matchText && matchFilter);
    });
  };
  ['bm-order-search','bm-order-filter'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('input', () => applyAdminFilters('order'));
      el.addEventListener('change', () => applyAdminFilters('order'));
    }
  });
  ['bm-product-search','bm-product-category'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
      el.addEventListener('input', () => applyAdminFilters('product'));
      el.addEventListener('change', () => applyAdminFilters('product'));
    }
  });

  document.querySelectorAll(".js-admin-tab-btn").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (btn.dataset.tab) {
        switchAdminPanel(btn.dataset.tab);
      }
    });
  });

  document.querySelectorAll(".js-admin-order-status").forEach((sel) => {
    sel.addEventListener("change", async () => {
      try {
        const res = await window.BakeApp.postJson("admin", "ajaxUpdateOrderStatus", { order_id: Number(sel.dataset.orderId), status: sel.value });
        window.BakeApp.showToast(res.message, "success");
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
    });
  });

  document.querySelectorAll(".js-admin-cancel-decision").forEach((b) => {
    b.addEventListener("click", async () => {
      try {
        const res = await window.BakeApp.postJson("admin", "ajaxHandleCancelRequest", { request_id: Number(b.dataset.id), decision: b.dataset.decision });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
    });
  });

  const prodForm = document.getElementById("admin-prod-form");
  document.getElementById("btn-admin-new-prod")?.addEventListener("click", () => {
    prodForm.reset();
    document.getElementById("ap-id").value = "0";
    prodForm.hidden = false;
  });
  document.getElementById("btn-admin-cancel-prod")?.addEventListener("click", () => { prodForm.hidden = true; });
  document.querySelectorAll(".js-admin-edit-prod").forEach((b) => {
    b.addEventListener("click", () => {
      const d = JSON.parse(b.dataset.prod);
      document.getElementById("ap-id").value = d.id;
      document.getElementById("ap-name").value = d.name;
      document.getElementById("ap-cat").value = d.category_name;
      document.getElementById("ap-brand").value = d.brand_name;
      document.getElementById("ap-pack").value = d.packaging_label;
      document.getElementById("ap-price").value = d.price;
      document.getElementById("ap-old-price").value = d.old_price;
      document.getElementById("ap-stock").value = d.stock_qty;
      document.getElementById("ap-status").value = d.stock_status;
      document.getElementById("ap-desc").value = d.description;
      document.getElementById("ap-perish").checked = Boolean(d.is_perishable);
      document.getElementById("ap-new").checked = Boolean(d.is_new);
      document.getElementById("ap-feat").checked = Boolean(d.is_featured);
      prodForm.hidden = false;
    });
  });
  prodForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postForm("admin", "ajaxSaveProduct", new FormData(prodForm));
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) { window.BakeApp.showToast(err.message, "error"); }
  });
  document.querySelectorAll(".js-admin-hide-prod").forEach((b) => {
    b.addEventListener("click", async () => {
      const res = await window.BakeApp.postJson("admin", "ajaxToggleProductVisibility", { product_id: Number(b.dataset.id) });
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    });
  });

  document.getElementById("admin-recipe-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postJson("admin", "ajaxSaveRecipe", Object.fromEntries(new FormData(this).entries()));
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) { window.BakeApp.showToast(err.message, "error"); }
  });
  document.querySelectorAll(".js-admin-del-recipe").forEach((b) => {
    b.addEventListener("click", async () => {
      if (!(await window.BakeApp.showConfirm("Xóa công thức này khỏi CSDL?"))) return;
      await window.BakeApp.postJson("admin", "ajaxDeleteRecipe", { recipe_id: Number(b.dataset.id) });
      window.location.reload();
    });
  });

  document.getElementById("admin-coupon-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postJson("admin", "ajaxSaveCoupon", Object.fromEntries(new FormData(this).entries()));
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) { window.BakeApp.showToast(err.message, "error"); }
  });
  document.querySelectorAll(".js-admin-toggle-coupon").forEach((b) => {
    b.addEventListener("click", async () => {
      await window.BakeApp.postJson("admin", "ajaxToggleCoupon", { coupon_id: Number(b.dataset.id) });
      window.location.reload();
    });
  });

  document.getElementById("admin-blog-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    const res = await window.BakeApp.postJson("admin", "ajaxSaveBlogPost", Object.fromEntries(new FormData(this).entries()));
    window.BakeApp.showToast(res.message, "success");
    window.location.reload();
  });

  document.querySelectorAll(".js-admin-mod-review").forEach((b) => {
    b.addEventListener("click", async () => {
      await window.BakeApp.postJson("admin", "ajaxModerateReview", { review_id: Number(b.dataset.id), status: b.dataset.status });
      window.location.reload();
    });
  });

  document.querySelectorAll(".js-admin-lock-user").forEach((b) => {
    b.addEventListener("click", async () => {
      try {
        const res = await window.BakeApp.postJson("admin", "ajaxToggleUserLock", { user_id: Number(b.dataset.id) });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
    });
  });

  document.getElementById("admin-create-priv-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postJson("admin", "ajaxCreatePrivilegedUser", Object.fromEntries(new FormData(this).entries()));
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) { window.BakeApp.showToast(err.message, "error"); }
  });

  document.querySelectorAll(".js-admin-cnt-btn").forEach((b) => {
    b.addEventListener("click", async () => {
      const id = Number(b.dataset.id);
      const reply = document.querySelector(`.js-admin-cnt-reply[data-id="${id}"]`)?.value || "";
      await window.BakeApp.postJson("admin", "ajaxReplyContact", { contact_id: id, status: "resolved", reply });
      window.location.reload();
    });
  });

  const radioCards = document.querySelectorAll('#admin-chatbot-form input[name="provider"]');
  const syncProviderCardBorders = () => {
    radioCards.forEach((inp) => {
      const card = inp.closest("label");
      if (card) card.style.borderColor = inp.checked ? "#70452b" : "#eadbc6";
    });
  };
  radioCards.forEach((inp) => inp.addEventListener("change", syncProviderCardBorders));

  document.getElementById("admin-chatbot-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    try {
      const enabledEl = document.getElementById("admin-cb-enabled");
      const fallbackEl = document.getElementById("admin-cb-fallback-gemini");
      const providerEl = this.querySelector('input[name="provider"]:checked');
      const payload = {
        enabled: enabledEl ? enabledEl.checked : true,
        provider: providerEl ? providerEl.value : "auto",
        fallback_to_gemini: fallbackEl ? fallbackEl.checked : true,
        hf_model: document.getElementById("admin-cb-hf-model")?.value || "",
        gemini_model: document.getElementById("admin-cb-gemini-model")?.value || "",
        system_note: document.getElementById("admin-cb-note")?.value || "",
      };
      const res = await window.BakeApp.postJson("admin", "ajaxSaveChatbotSettings", payload);
      const data = (res && res.data && typeof res.data === "object") ? res.data : res;
      const settings = data.settings || null;
      const pill = document.getElementById("admin-cb-status-pill");
      if (pill) {
        const on = settings ? Boolean(settings.enabled) : Boolean(payload.enabled);
        pill.textContent = on ? "Chatbot đang BẬT" : "Chatbot đang TẮT";
        pill.style.background = on ? "#ecfdf5" : "#fef2f2";
        pill.style.color = on ? "#15803d" : "#b91c1c";
        pill.style.borderColor = on ? "#bbf7d0" : "#fecaca";
      }
      syncProviderCardBorders();
      window.BakeApp.showToast((res && res.message) || "Đã lưu cấu hình AI Chatbot.", "success");
    } catch (err) {
      window.BakeApp.showToast(err.message || "Không lưu được cấu hình.", "error");
    }
  });

  document.getElementById("admin-cb-test-btn")?.addEventListener("click", async () => {
    const out = document.getElementById("admin-cb-test-output");
    const btn = document.getElementById("admin-cb-test-btn");
    const providerEl = document.querySelector('#admin-chatbot-form input[name="provider"]:checked');
    const fallbackEl = document.getElementById("admin-cb-fallback-gemini");
    if (!out || !btn) return;
    btn.disabled = true;
    out.hidden = false;
    out.textContent = "Đang gọi thử AI...";
    try {
      const res = await window.BakeApp.postJson("admin", "ajaxTestChatbot", {
        message: document.getElementById("admin-cb-test-input")?.value || "",
        provider: providerEl ? providerEl.value : "auto",
        fallback_to_gemini: fallbackEl ? fallbackEl.checked : true,
        hf_model: document.getElementById("admin-cb-hf-model")?.value || "",
        gemini_model: document.getElementById("admin-cb-gemini-model")?.value || "",
        system_note: document.getElementById("admin-cb-note")?.value || "",
      });
      const data = (res && res.data && typeof res.data === "object") ? res.data : res;
      const modeLabel = data.mode || "local_catalog";
      const providerUsed = data.provider_used || "local";
      const latency = typeof data.latency_ms === "number" ? data.latency_ms : (Number(data.latency_ms) || 0);
      const reason = data.fallback_reason ? ` | Lý do chuyển: ${data.fallback_reason}` : "";
      out.textContent = `[Chế độ thực tế: ${modeLabel} | Nguồn: ${providerUsed} | ${latency}ms${reason}]\n\n${data.reply || ""}`;
    } catch (err) {
      out.textContent = "Lỗi kiểm tra: " + (err.message || "Không xác định");
    } finally {
      btn.disabled = false;
    }
  });
});
</script>
