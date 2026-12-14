<?php
declare(strict_types=1);
$stepsMap = ['pending' => 0, 'preparing' => 1, 'shipping' => 2, 'completed' => 3];
$labelsMap = ['pending' => 'Chờ xác nhận', 'preparing' => 'Đang chuẩn bị', 'shipping' => 'Đang giao hàng', 'completed' => 'Hoàn tất', 'cancelled' => 'Đã hủy'];
$paymentLabelsMap = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'vietqr' => 'Chuyển khoản VietQR',
    'ewallet' => 'Ví điện tử / VNPay',
];
$cancelStatusLabels = [
    'pending' => 'Đang chờ duyệt hủy',
    'approved' => 'Đã duyệt hủy',
    'rejected' => 'Từ chối yêu cầu hủy',
];
$curStatus = (string) ($statusFilter ?? 'all');
$curQuery = (string) ($searchQuery ?? '');
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Theo dõi đơn hàng</li>
    </ul>
  </nav>

  <div class="cart-page__header">
    <div>
      <h1 class="cart-page__title">Theo dõi &amp; Lịch sử đơn hàng</h1>
      <p class="cart-page__subtitle">Tra cứu nhanh bằng mã đơn hàng (#BM-XXXXXXXXXXXX) hoặc xem toàn bộ đơn gắn với tài khoản của bạn.</p>
    </div>
    <span class="cart-page__count-pill"><?= count($orders) ?> đơn hàng</span>
  </div>

  <div class="blog-toolbar">
    <div class="blog-filters" role="group" aria-label="Lọc theo trạng thái đơn hàng">
      <?php
      $allUrl = '?c=order&a=orders&status=all' . ($curQuery !== '' ? '&q=' . urlencode($curQuery) : '');
      ?>
      <a href="<?= App::e(App::url($allUrl)) ?>" class="blog-filter-btn <?= $curStatus === 'all' ? 'active' : '' ?>" style="text-decoration:none;">Tất cả</a>
      <?php foreach ($labelsMap as $k => $v):
        $stUrl = '?c=order&a=orders&status=' . urlencode($k) . ($curQuery !== '' ? '&q=' . urlencode($curQuery) : '');
      ?>
        <a href="<?= App::e(App::url($stUrl)) ?>" class="blog-filter-btn <?= $curStatus === $k ? 'active' : '' ?>" style="text-decoration:none;"><?= App::e($v) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="blog-search-wrap">
      <form method="get" action="<?= App::e(App::url('index.php')) ?>" class="blog-search-form">
        <input type="hidden" name="c" value="order">
        <input type="hidden" name="a" value="orders">
        <input type="hidden" name="status" value="<?= App::e($curStatus) ?>">
        <input type="search" id="orders-search-input" name="q" value="<?= App::e($curQuery) ?>" class="form-input blog-search-input" placeholder="Nhập mã #BM-... hoặc SĐT...">
        <button type="submit" class="btn btn--primary blog-search-form__btn">Tra cứu</button>
      </form>
    </div>
  </div>

  <?php if (empty($orders)): ?>
    <section class="cart-empty">
      <h2 class="cart-empty__title">Chưa tìm thấy đơn hàng nào</h2>
      <p class="cart-empty__desc">Nếu bạn là khách vãng lai, hãy nhập đúng mã đơn #BM-XXXXXXXXXXXX vào ô tìm kiếm hoặc khám phá nguyên liệu để đặt đơn đầu tiên.</p>
      <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
        <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary">Khám phá sản phẩm</a>
        <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--outline-dark">Chọn combo công thức</a>
      </div>
    </section>
  <?php else: ?>
    <div style="display:grid;gap:18px;">
      <?php foreach ($orders as $ord):
        $st = (string) ($ord['status'] ?? 'pending');
        $pmKey = strtolower((string) ($ord['payment_method'] ?? 'cod'));
        $isOrderVnpaySandbox = class_exists('VnPayService') && VnPayService::isSandboxOrder($ord);
        $pmLabel = $isOrderVnpaySandbox
          ? 'VNPay Sandbox (Thử nghiệm – không tiền thật)'
          : ($paymentLabelsMap[$pmKey] ?? strtoupper($pmKey));
        $activeIdx = $stepsMap[$st] ?? 0;
        $pillStyle = $st === 'cancelled'
          ? 'background-color:#fee2e2;color:#b91c1c;'
          : ($st === 'completed' ? 'background-color:#dcfce7;color:#15803d;' : '');
        $detailHref = App::url('?c=order&a=orderSuccess&code=' . urlencode((string) $ord['order_code']));
      ?>
        <article class="order-history-card" style="background:#ffffff;padding:22px;">
          <div class="order-history-card__top">
            <div>
              <strong class="order-code">#<?= App::e($ord['order_code']) ?></strong>
              <span class="order-history-card__date"><?= App::e($ord['created_at']) ?></span>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <span class="order-status-pill" style="<?= $pillStyle ?>">
                <?= App::e($labelsMap[$st] ?? $st) ?> &middot; <?= App::e($pmLabel) ?>
              </span>
              <span class="order-status-pill" style="background:<?= $ord['payment_status'] === 'paid' ? '#dcfce7' : '#fef3c7' ?>;color:<?= $ord['payment_status'] === 'paid' ? '#15803d' : '#92400e' ?>;">
                <?php
                  $payBadgeText = 'Chưa thanh toán';
                  if ($ord['payment_status'] === 'paid') {
                      $payBadgeText = 'Đã thanh toán';
                  } elseif ($ord['payment_status'] === 'pending_verify') {
                      $payBadgeText = 'Chờ thanh toán';
                  }
                ?>
                <?= App::e($payBadgeText) ?>
              </span>
            </div>
          </div>

          <?php if ($st === 'cancelled'): ?>
            <div style="padding:10px 14px;border-radius:8px;background-color:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:13px;font-weight:700;margin:12px 0;">
              Đơn hàng đã được hủy và tồn kho đã được hoàn lại.
            </div>
          <?php else: ?>
            <div class="order-timeline" aria-label="Tiến trình giao hàng" style="margin:14px 0;">
              <?php foreach (['pending' => 'Chờ xác nhận', 'preparing' => 'Đang chuẩn bị', 'shipping' => 'Đang giao hàng', 'completed' => 'Hoàn tất'] as $sk => $sl):
                $stepNum = $stepsMap[$sk];
                $done = $stepNum <= $activeIdx;
              ?>
                <div class="order-step <?= $done ? 'is-done' : '' ?>">
                  <span class="order-step__dot"><?= $stepNum + 1 ?></span>
                  <div><?= App::e($sl) ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <p class="order-history-card__customer">
            <strong>Giao tới:</strong> <?= App::e($ord['street_address'] . ', ' . $ord['district'] . ', ' . $ord['province']) ?>
          </p>

          <ul style="list-style:none;margin:10px 0 12px;padding:0;font-size:13.5px;">
            <?php foreach ($ord['items'] as $it): ?>
              <li style="display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-bottom:1px dashed #eedfc9;">
                <span><?= App::e($it['product_name']) ?> (<?= App::e($it['variant_label']) ?>) &times; <strong><?= (int) $it['quantity'] ?></strong></span>
                <strong><?= App::e(App::formatCurrency((int) $it['line_total'])) ?></strong>
              </li>
            <?php endforeach; ?>
          </ul>

          <div class="order-history-card__bottom">
            <span><?= count($ord['items']) ?> dòng sản phẩm</span>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
              <strong>Tổng thanh toán: <?= App::e(App::formatCurrency((int) $ord['total_amount'])) ?></strong>
              <a href="<?= App::e($detailHref) ?>" class="btn btn--outline-dark btn--sm">Xem chi tiết</a>
              <?php if (in_array($pmKey, ['vietqr', 'ewallet'], true) && $ord['payment_status'] !== 'paid' && $st !== 'cancelled'): ?>
                <a href="<?= App::e($detailHref) ?>" class="btn btn--primary btn--sm">
                  <?= $pmKey === 'vietqr' ? 'Xem mã QR &rarr;' : 'Thanh toán VNPay &rarr;' ?>
                </a>
              <?php endif; ?>
              <?php if (in_array($st, ['pending', 'preparing'], true) && empty($ord['cancel_request'])): ?>
                <button type="button" class="btn-clear-cart js-req-cancel" data-order-id="<?= (int) $ord['id'] ?>" data-order-code="#<?= App::e($ord['order_code']) ?>">Yêu cầu hủy đơn</button>
              <?php elseif (!empty($ord['cancel_request'])):
                $crStatus = (string) ($ord['cancel_request']['status'] ?? 'pending');
                $crText = $cancelStatusLabels[$crStatus] ?? $crStatus;
              ?>
                <span style="font-size:12.5px;color:#b45309;font-weight:700;"><?= App::e($crText) ?></span>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Modal gửi yêu cầu hủy đơn hàng kèm lý do -->
  <div class="bm-modal-backdrop" id="order-cancel-modal" hidden>
    <div class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="order-cancel-title">
      <div class="bm-modal__head">
        <h3 id="order-cancel-title">Gửi yêu cầu hủy đơn hàng</h3>
        <button type="button" class="bm-modal__close js-cancel-modal-close" aria-label="Đóng">&times;</button>
      </div>
      <form id="order-cancel-form" class="bm-modal__body" style="display:grid;gap:12px;">
        <input type="hidden" id="cancel-order-id" value="">
        <p style="margin:0;font-size:14px;color:#5c402d;">Đơn hàng: <strong id="cancel-order-code-label"></strong></p>
        <div>
          <label for="cancel-reason-preset" class="form-label">Lý do hủy đơn <span class="required-mark">*</span></label>
          <select id="cancel-reason-preset" class="form-input" required>
            <option value="Muốn thay đổi sản phẩm / số lượng trong đơn">Muốn thay đổi sản phẩm / số lượng trong đơn</option>
            <option value="Muốn cập nhật địa chỉ hoặc số điện thoại nhận hàng">Muốn cập nhật địa chỉ hoặc số điện thoại nhận hàng</option>
            <option value="Đặt nhầm phương thức thanh toán hoặc vận chuyển">Đặt nhầm phương thức thanh toán hoặc vận chuyển</option>
            <option value="Không còn nhu cầu mua nữa">Không còn nhu cầu mua nữa</option>
            <option value="other">Lý do khác...</option>
          </select>
        </div>
        <div>
          <label for="cancel-reason-note" class="form-label">Ghi chú thêm (không bắt buộc)</label>
          <textarea id="cancel-reason-note" class="form-input" rows="2" maxlength="300" placeholder="Nhập thêm chi tiết nếu cần..."></textarea>
        </div>
        <div class="bm-modal__actions">
          <button type="button" class="btn btn--outline btn--sm js-cancel-modal-close">Đóng</button>
          <button type="submit" class="btn btn--primary btn--sm">Gửi yêu cầu hủy</button>
        </div>
      </form>
    </div>
  </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const modal = document.getElementById("order-cancel-modal");
  const form = document.getElementById("order-cancel-form");
  const idInput = document.getElementById("cancel-order-id");
  const codeLabel = document.getElementById("cancel-order-code-label");
  const presetEl = document.getElementById("cancel-reason-preset");
  const noteEl = document.getElementById("cancel-reason-note");

  const closeModal = () => {
    if (!modal) return;
    modal.hidden = true;
    document.body.style.overflow = "";
  };

  document.querySelectorAll(".js-cancel-modal-close").forEach((b) => b.addEventListener("click", closeModal));
  modal?.addEventListener("click", (e) => { if (e.target === modal) closeModal(); });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && modal && !modal.hidden) closeModal();
  });

  document.querySelectorAll(".js-req-cancel").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (!modal) return;
      if (idInput) idInput.value = btn.dataset.orderId || "";
      if (codeLabel) codeLabel.textContent = btn.dataset.orderCode || "";
      if (noteEl) noteEl.value = "";
      modal.hidden = false;
      document.body.style.overflow = "hidden";
      presetEl?.focus();
    });
  });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const preset = presetEl ? presetEl.value : "";
    const note = (noteEl ? noteEl.value : "").trim();
    const reason = preset === "other"
      ? (note || "Khách hàng gửi yêu cầu hủy trực tuyến")
      : (note ? preset + " — " + note : preset);
    try {
      const res = await window.BakeApp.postJson("order", "ajaxRequestCancel", {
        order_id: Number(idInput?.value || 0),
        reason
      });
      closeModal();
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });
});
</script>
