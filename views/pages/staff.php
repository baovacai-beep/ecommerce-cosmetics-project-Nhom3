<?php
declare(strict_types=1);
$statusLabels = ['pending' => 'Chờ xác nhận', 'preparing' => 'Đang chuẩn bị', 'shipping' => 'Đang giao hàng', 'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy'];
$statusTransitions = [
  'pending' => ['preparing', 'cancelled'],
  'preparing' => ['shipping', 'cancelled'],
  'shipping' => ['completed'],
  'completed' => [],
  'cancelled' => [],
];
?>
<main class="php-page-container bm-admin-workspace bm-staff-workspace">
  <aside class="bm-workspace-sidebar" aria-label="Điều hướng nhân viên"><a class="bm-workspace-brand" href="<?= App::e(App::url('')) ?>"><img src="<?= App::e(App::asset('images/logo.jpg')) ?>" alt="BakeMate"><span>KHÔNG GIAN NHÂN VIÊN</span></a>
    <div class="bm-workspace-sidebar-caption">CÔNG VIỆC CỦA BẠN</div>
    <nav class="bm-workspace-menu" aria-label="Các mục nhân viên">
      <a class="bm-side-link is-active" href="#bm-staff-overview"><span class="bm-side-icon">▦</span> Tổng quan</a>
      <a class="bm-side-link" href="#bm-staff-orders"><span class="bm-side-icon">▤</span> Xử lý đơn hàng</a>
      <a class="bm-side-link" href="#bm-staff-stock"><span class="bm-side-icon">◫</span> Kiểm tra tồn kho</a>
      <a class="bm-side-link" href="#bm-staff-contacts"><span class="bm-side-icon">✉</span> Hỗ trợ khách hàng</a>
    </nav>
    <div class="bm-workspace-sidebar-bottom"><span class="bm-workspace-role">NHÂN VIÊN</span><strong><?= App::e($currentUser['full_name'] ?? 'Nhân viên') ?></strong><a href="<?= App::e(App::url('')) ?>">↗ Xem website khách hàng</a></div>
  </aside>
  <div class="bm-workspace-content"><div class="bm-workspace-topline"><div class="bm-workspace-breadcrumb">BAKEMATE <span>/</span> KHU VỰC NHÂN VIÊN</div><div class="bm-workspace-topline-actions"><span class="bm-workspace-dot"></span><span><span class="bm-hide-sm">Phiên làm việc </span>đang hoạt động</span></div></div>
  <header class="bm-workspace-heading" id="bm-staff-overview"><div><span class="bm-eyebrow">STAFF · BÀN LÀM VIỆC NHÂN VIÊN</span><h1>Chào <?= App::e($currentUser['full_name'] ?? 'bạn') ?> <span aria-hidden="true">✦</span></h1><p>Theo dõi đơn hàng, kiểm tra tồn kho và hỗ trợ khách hàng.</p></div><div class="bm-staff-heading-actions"><?php if (!empty($currentUser['role']) && $currentUser['role'] === 'admin'): ?><a href="<?= App::e(App::url('?c=admin&a=index')) ?>" class="btn btn--outline btn--sm">Mở Admin Dashboard</a><?php endif; ?><a href="<?= App::e(App::url('?c=auth&a=logout')) ?>" class="btn btn--outline btn--sm">Đăng xuất</a></div></header>
  <div class="bm-workspace-kpis">
    <div class="php-card bm-kpi"><span style="font-size:12.5px;color:#7c5c46;">Đơn chờ xác nhận</span><div style="font-size:24px;font-weight:800;color:#70452b;"><?= (int) ($stats['pending_orders'] ?? 0) ?></div></div>
    <div class="php-card bm-kpi"><span style="font-size:12.5px;color:#7c5c46;">Tổng đơn hàng</span><div style="font-size:24px;font-weight:800;color:#70452b;"><?= (int) ($stats['total_orders'] ?? 0) ?></div></div>
    <div class="php-card bm-kpi"><span style="font-size:12.5px;color:#7c5c46;">Biến thể sắp hết (&le;10)</span><div style="font-size:24px;font-weight:800;color:#b45309;"><?= (int) ($stats['low_stock_variants'] ?? 0) ?></div></div>
    <div class="php-card bm-kpi"><span style="font-size:12.5px;color:#7c5c46;">Liên hệ mới</span><div style="font-size:24px;font-weight:800;color:#15803d;"><?= (int) ($stats['new_contacts'] ?? 0) ?></div></div>
  </div>

  <section class="php-card bm-staff-section" id="bm-staff-orders" style="margin-bottom:24px;overflow-x:auto;">
    <h2 style="margin:0 0 12px;color:#70452b;font-size:19px;">Đơn hàng cần xử lý</h2>
    <div class="bm-table-tools"><label class="bm-filter-search">⌕ <input type="search" id="bm-staff-order-search" placeholder="Tìm mã đơn, tên khách hàng…" aria-label="Tìm đơn hàng"></label><select class="form-input" id="bm-staff-order-filter" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option><?php foreach ($statusLabels as $code => $label): ?><option value="<?= App::e($code) ?>"><?= App::e($label) ?></option><?php endforeach; ?></select></div>
    <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
      <thead>
        <tr style="background:#fff8ed;color:#70452b;text-align:left;">
          <th style="padding:10px;">Mã đơn</th>
          <th style="padding:10px;">Khách hàng</th>
          <th style="padding:10px;">Tổng tiền</th>
          <th style="padding:10px;">Thanh toán</th>
          <th style="padding:10px;">Trạng thái đơn</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr class="bm-staff-order-row" data-status="<?= App::e($o['status']) ?>" style="border-bottom:1px solid #f0e4d3;">
            <td style="padding:10px;font-weight:700;color:#70452b;">#<?= App::e($o['order_code']) ?></td>
            <td style="padding:10px;"><?= App::e($o['customer_name']) ?> (<?= App::e($o['customer_phone']) ?>)<div style="font-size:12px;color:#7c5c46;"><?= App::e($o['province']) ?></div></td>
            <td style="padding:10px;font-weight:700;"><?= App::e(App::formatCurrency((int) $o['total_amount'])) ?></td>
            <td style="padding:10px;">
              <?= App::e(strtoupper((string) $o['payment_method'])) ?> · <strong><?= App::e($o['payment_status']) ?></strong>
              <?php if ($o['payment_status'] !== 'paid'): ?>
                <button type="button" class="btn btn--outline btn--sm js-staff-verify-pay" data-order-id="<?= (int) $o['id'] ?>" style="margin-left:6px;font-size:11px;">Xác nhận đã thu</button>
              <?php endif; ?>
            </td>
            <td style="padding:10px;">
              <select class="form-input js-staff-order-status" data-order-id="<?= (int) $o['id'] ?>" style="width:auto;">
                <option value="<?= App::e($o['status']) ?>" selected><?= App::e($statusLabels[$o['status']] ?? $o['status']) ?></option>
                <?php foreach (($statusTransitions[$o['status']] ?? []) as $nextStatus): ?>
                  <option value="<?= App::e($nextStatus) ?>"><?= App::e($statusLabels[$nextStatus] ?? $nextStatus) ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <div class="bm-staff-lower-grid">
    <section class="php-card bm-staff-section" id="bm-staff-stock">
      <h2 style="margin:0 0 12px;color:#70452b;font-size:19px;">Cập nhật tồn kho nhanh</h2>
      <div class="bm-table-scroll">
        <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
          <thead>
            <tr style="background:#fff8ed;color:#70452b;text-align:left;">
              <th>Sản phẩm</th>
              <th>Số lượng</th>
              <th style="text-align:right;">Lưu</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice($products, 0, 12) as $p): ?>
              <tr style="border-bottom:1px solid #f0e4d3;">
                <td style="padding:8px;"><?= App::e($p['name']) ?></td>
                <td style="padding:8px;"><input type="number" min="0" value="<?= (int) $p['default_stock_qty'] ?>" class="form-input js-staff-stock-input" data-product-id="<?= (int) $p['id'] ?>" aria-label="Tồn kho <?= App::e($p['name']) ?>"></td>
                <td style="padding:8px;"><button type="button" class="btn btn--primary btn--sm js-staff-stock-save" data-product-id="<?= (int) $p['id'] ?>">Lưu</button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="php-card bm-staff-section" id="bm-staff-contacts">
      <h2 style="margin:0 0 12px;color:#70452b;font-size:19px;">Tin nhắn CSKH</h2>
      <div style="display:grid;gap:10px;">
        <?php if (empty($contacts)): ?>
          <p style="color:#7c5c46;">Chưa có tin nhắn liên hệ nào.</p>
        <?php else: ?>
          <?php foreach ($contacts as $c): ?>
            <div style="border:1px solid #efe3d2;border-radius:10px;padding:12px;">
              <strong><?= App::e($c['full_name']) ?></strong> (<?= App::e($c['email']) ?>) — <span style="color:#c88b52;font-size:12px;font-weight:700;"><?= App::e($c['status']) ?></span>
              <p style="margin:6px 0;font-size:13.5px;"><?= App::e($c['message']) ?></p>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <input type="text" class="form-input js-staff-reply-input" style="flex:1;min-width:190px;" data-id="<?= (int) $c['id'] ?>" value="<?= App::e($c['staff_reply'] ?? '') ?>" placeholder="Ghi chú phản hồi...">
                <button type="button" class="btn btn--primary btn--sm js-staff-reply-btn" data-id="<?= (int) $c['id'] ?>">Hoàn tất</button>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  </div>
  </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const staffFilter = () => { const q=(document.getElementById('bm-staff-order-search')?.value||'').toLocaleLowerCase('vi');const status=document.getElementById('bm-staff-order-filter')?.value||'';document.querySelectorAll('.bm-staff-order-row').forEach(row=>{row.hidden=!(row.textContent.toLocaleLowerCase('vi').includes(q)&&(!status||row.dataset.status===status));}); };
  document.getElementById('bm-staff-order-search')?.addEventListener('input',staffFilter);
  document.getElementById('bm-staff-order-filter')?.addEventListener('change',staffFilter);
  document.querySelectorAll('.bm-staff-workspace .bm-side-link').forEach(link=>link.addEventListener('click',()=>{document.querySelectorAll('.bm-staff-workspace .bm-side-link').forEach(a=>a.classList.toggle('is-active',a===link));}));

  document.querySelectorAll(".js-staff-order-status").forEach((sel) => {
    const initialStatus = sel.options[0]?.value || sel.value;
    sel.addEventListener("change", async () => {
      const nextStatus = sel.value;
      try {
        const res = await window.BakeApp.postJson("staff", "ajaxUpdateOrderStatus", { order_id: Number(sel.dataset.orderId), status: nextStatus });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) {
        sel.value = initialStatus;
        window.BakeApp.showToast(err.message, "error");
      }
    });
  });
  document.querySelectorAll(".js-staff-verify-pay").forEach((b) => {
    b.addEventListener("click", async () => {
      try {
        const res = await window.BakeApp.postJson("staff", "ajaxVerifyPayment", { order_id: Number(b.dataset.orderId) });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
    });
  });
  document.querySelectorAll(".js-staff-stock-save").forEach((b) => {
    b.addEventListener("click", async () => {
      const pid = Number(b.dataset.productId);
      const inp = document.querySelector(`.js-staff-stock-input[data-product-id="${pid}"]`);
      try {
        const res = await window.BakeApp.postJson("staff", "ajaxUpdateStock", { product_id: pid, stock_qty: Number(inp.value || 0) });
        window.BakeApp.showToast(res.message, "success");
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
    });
  });
  document.querySelectorAll(".js-staff-reply-btn").forEach((b) => {
    b.addEventListener("click", async () => {
      const cid = Number(b.dataset.id);
      const inp = document.querySelector(`.js-staff-reply-input[data-id="${cid}"]`);
      try {
        const res = await window.BakeApp.postJson("staff", "ajaxReplyContact", { contact_id: cid, status: "resolved", reply: inp.value });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
    });
  });
});
</script>
