<?php
declare(strict_types=1);
?>
<main class="page-container" id="order-success-root">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('?c=order&a=cart')) ?>">Giỏ hàng</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Hoàn tất đơn hàng</li>
    </ul>
  </nav>

  <nav class="checkout-progress" aria-label="Tiến trình đặt hàng">
    <div class="checkout-progress__step is-done">
      <span class="checkout-progress__num">1</span>
      <span>Giỏ hàng</span>
    </div>
    <div class="checkout-progress__step is-done">
      <span class="checkout-progress__num">2</span>
      <span>Thông tin &amp; Thanh toán</span>
    </div>
    <div class="checkout-progress__step is-done" aria-current="step">
      <span class="checkout-progress__num">3</span>
      <span>Hoàn tất đơn hàng</span>
    </div>
  </nav>

  <?php if (!$order): ?>
    <div class="order-success-card" style="text-align:center;">
      <h1 class="cart-page__title" style="margin-bottom:10px;">Không tìm thấy hóa đơn đơn hàng</h1>
      <p class="cart-empty__desc">Mã đơn không tồn tại hoặc bạn không có quyền xem hóa đơn này.</p>
      <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:12px;">
        <a href="<?= App::e(App::url('?c=order&a=orders')) ?>" class="btn btn--primary">Tra cứu đơn hàng</a>
        <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--outline-dark">Khám phá sản phẩm</a>
      </div>
    </div>
  <?php else: ?>
    <div class="order-success-card">
      <span class="order-success-card__badge">Đặt hàng thành công</span>
      <h1 class="cart-page__title" style="margin-bottom:6px;">Cảm ơn <?= App::e($order['customer_name']) ?> đã đặt hàng tại BakeMate!</h1>
      <p style="font-size:14.5px;color:#5c402d;line-height:1.6;">
        Mã đơn hàng của bạn là <strong class="order-code">#<?= App::e($order['order_code']) ?></strong>
        <?php if (!empty($order['created_at'])): ?> &middot; Đặt lúc <strong><?= App::e($order['created_at']) ?></strong><?php endif; ?>.
      </p>

      <?php if (!empty($orderIsVnpaySandbox) || (class_exists('VnPayService') && VnPayService::isSandboxOrder($order))): ?>
        <div class="vnpay-alert" style="margin-top:10px;">
          <strong>VNPay Sandbox – Thanh toán thử nghiệm, không dùng tiền thật.</strong>
          Đơn thử nghiệm này không được tính vào doanh thu thực tế và không đưa vào quy trình giao hàng thật.
        </div>
      <?php endif; ?>

      <?php if (!empty($vnpayNotice)): ?>
        <div class="vnpay-alert <?= ($vnpayStatus ?? '') === 'success' ? 'is-success' : '' ?>">
          <?= App::e($vnpayNotice) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($vnpayRetryUrl)): ?>
        <div class="vnpay-retry-banner">
          <div>
            <strong style="display:block;font-size:15px;color:var(--primary-color);margin-bottom:2px;">
              <?= !empty($vnpayIsSandbox) ? 'VNPay Sandbox – Thanh toán thử nghiệm, không dùng tiền thật' : 'Đơn hàng đang chờ thanh toán qua cổng VNPay' ?>
            </strong>
            <span style="font-size:13px;color:#5c402d;">
              <?= !empty($vnpayIsSandbox)
                ? 'Mở cổng VNPay Sandbox (không dùng tiền thật). Đơn hàng chỉ chuyển Đã thanh toán sau khi xác thực IPN từ VNPay.'
                : 'Mở cổng VNPay để xác nhận giao dịch an toàn theo mã đơn hàng.' ?>
            </span>
          </div>
          <a href="<?= App::e($vnpayRetryUrl) ?>" class="btn btn--primary btn--sm">
            <?= !empty($vnpayIsSandbox) ? 'Thanh toán thử nghiệm VNPay Sandbox &rarr;' : 'Thanh toán ngay qua VNPay &rarr;' ?>
          </a>
        </div>
      <?php endif; ?>

      <?php if (!empty($vnpayRetryEligible) && empty($vnpayRetryUrl)): ?>
        <div class="vnpay-alert">Cổng VNPay hiện chưa khả dụng. Đơn hàng vẫn được giữ nguyên; vui lòng liên hệ Shop để được hỗ trợ, không thanh toán qua đường dẫn khác.</div>
      <?php endif; ?>

      <?php if ($order['payment_method'] === 'vietqr' && $order['status'] !== 'cancelled'
          && $order['payment_status'] === 'pending_verify' && !$vietQr): ?>
        <div class="vnpay-alert">Tài khoản nhận VietQR hiện chưa được Shop xác nhận. Đơn hàng vẫn được giữ nguyên; vui lòng liên hệ Shop, không chuyển tiền theo mã QR cũ.</div>
      <?php endif; ?>

      <?php if ($vietQr): ?>
        <div class="payment-extra-box" style="margin-top:16px;">
          <div class="vietqr-box vietqr-box--refined">
            <div class="vietqr-qr-frame">
              <img src="<?= App::e($vietQr['qr_image_url']) ?>" alt="Mã VietQR thanh toán" class="vietqr-qr-frame__img">
              <span class="vietqr-qr-frame__caption">Quét bằng App Ngân hàng</span>
            </div>

            <div class="vietqr-info-col">
              <strong class="vietqr-info-col__title">
                Chuyển khoản VietQR
                <span class="pay-mode-pill <?= !empty($bankVerifyIsLive) ? 'is-live' : 'is-demo' ?>">
                  <?= !empty($bankVerifyIsLive) ? 'Đối soát tự động' : 'Xác nhận thủ công' ?>
                </span>
              </strong>
              <div class="vietqr-detail-list">
                <div class="vietqr-detail-row">
                  <span>Ngân hàng</span>
                  <span class="vietqr-detail-row__val"><?= App::e($vietQr['bank_name']) ?> (<?= App::e($vietQr['bank_id']) ?> &middot; <?= App::e($vietQr['bank_bin']) ?>)</span>
                </div>
                <div class="vietqr-detail-row">
                  <span>Số tài khoản</span>
                  <span class="vietqr-detail-row__val">
                    <strong id="qr-acc-no"><?= App::e($vietQr['account_no']) ?></strong>
                    <button type="button" class="vietqr-copy-btn js-copy-text" data-copy="<?= App::e($vietQr['account_no']) ?>">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                      Copy STK
                    </button>
                  </span>
                </div>
                <div class="vietqr-detail-row">
                  <span>Chủ tài khoản</span>
                  <span class="vietqr-detail-row__val"><?= App::e($vietQr['account_name']) ?></span>
                </div>
                <div class="vietqr-detail-row">
                  <span>Số tiền cần chuyển</span>
                  <span class="vietqr-detail-row__val vietqr-detail-row__amount"><?= App::e(App::formatCurrency((int) $vietQr['amount'])) ?></span>
                </div>
                <div class="vietqr-detail-row">
                  <span>Nội dung CK</span>
                  <span class="vietqr-detail-row__val">
                    <strong id="qr-memo-text"><?= App::e($vietQr['transfer_memo']) ?></strong>
                    <button type="button" class="vietqr-copy-btn js-copy-text" data-copy="<?= App::e($vietQr['transfer_memo']) ?>">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                      Copy nội dung
                    </button>
                  </span>
                </div>
              </div>

              <div class="vietqr-actions-row">
                <span id="qr-pay-status" class="order-status-pill" style="background:<?= $order['payment_status'] === 'paid' ? '#dcfce7' : '#fef3c7' ?>;color:<?= $order['payment_status'] === 'paid' ? '#15803d' : '#92400e' ?>;">
                  Trạng thái: <?= $order['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chờ xác nhận' ?>
                </span>
                <?php if ($order['payment_status'] !== 'paid' && !empty($bankVerifyIsLive)): ?>
                  <button type="button" class="btn btn--primary btn--sm" id="btn-verify-vietqr" data-code="<?= App::e($order['order_code']) ?>">Tôi đã chuyển khoản — Kiểm tra ngay</button>
                <?php endif; ?>
              </div>

              <?php if ($order['payment_status'] !== 'paid' && !empty($bankVerifyIsLive)): ?>
                <div class="vietqr-poll-box">
                  <span id="qr-live-dot" class="vietqr-live-dot" aria-hidden="true"></span>
                  <p id="qr-poll-hint" class="vietqr-poll-hint">
                    Hệ thống đang tự động kiểm tra giao dịch ngân hàng mỗi <?= (int) ($cassoPollSec ?? 5) ?> giây. Chuyển khoản đúng nội dung trên, trạng thái sẽ tự động chuyển sang <strong>Đã thanh toán</strong>.
                  </p>
                </div>
              <?php elseif ($order['payment_status'] !== 'paid'): ?>
                <p class="vietqr-poll-hint">Nhân viên sẽ xác nhận chuyển khoản thủ công. Đơn hàng chưa được đánh dấu đã thanh toán.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="order-success-grid">
        <div class="order-success-panel">
          <h2 style="font-size:16px;font-weight:800;color:var(--primary-color);margin-bottom:10px;">Thông tin nhận hàng &amp; giao vận</h2>
          <p><strong>Người nhận:</strong> <?= App::e($order['customer_name']) ?> (<?= App::e($order['customer_phone']) ?>)</p>
          <p><strong>Địa chỉ:</strong> <?= App::e($order['street_address'] . ', ' . $order['ward'] . ', ' . $order['district'] . ', ' . $order['province']) ?></p>
          <p><strong>Vận chuyển:</strong> <?= App::e($order['shipping_method_label']) ?> (biểu cước nội bộ)</p>
          <p><strong>Thanh toán:</strong>
            <?php
              $pmName = match ((string) ($order['payment_method'] ?? 'cod')) {
                  'vietqr' => 'Chuyển khoản VietQR',
                  'ewallet' => (!empty($orderIsVnpaySandbox) || (class_exists('VnPayService') && VnPayService::isSandboxOrder($order)))
                      ? 'VNPay Sandbox – Thanh toán thử nghiệm, không dùng tiền thật'
                      : ('Cổng thanh toán VNPay' . (!empty($vnpayIsLive) ? '' : ' (tạm chưa khả dụng)')),
                  default => 'Thanh toán khi nhận hàng (COD)',
              };
              echo App::e($pmName);
            ?>
          </p>
          <p><strong>Trạng thái thanh toán:</strong>
            <?php
              $psText = $order['payment_status'] === 'paid'
                ? 'Đã thanh toán'
                : ($order['payment_status'] === 'pending_verify' ? 'Chờ xác nhận thanh toán' : 'Chưa thanh toán (thu khi nhận hàng)');
              echo App::e($psText);
            ?>
          </p>
          <?php if (!empty($order['note'])): ?>
            <p><strong>Lời nhắn cho Shop:</strong> <?= App::e($order['note']) ?></p>
          <?php endif; ?>
        </div>

        <div class="order-success-panel">
          <h2 style="font-size:16px;font-weight:800;color:var(--primary-color);margin-bottom:10px;">Chi tiết đơn hàng (<?= count($order['items']) ?> dòng)</h2>
          <ul class="order-confirmation__list" style="margin-bottom:10px;">
            <?php foreach ($order['items'] as $it): ?>
              <li>
                <span><?= App::e($it['product_name']) ?> (<?= App::e($it['variant_label']) ?>) &times; <?= (int) $it['quantity'] ?></span>
                <strong><?= App::e(App::formatCurrency((int) $it['line_total'])) ?></strong>
              </li>
            <?php endforeach; ?>
          </ul>
          <p style="display:flex;justify-content:space-between;margin:4px 0;">
            <span>Tạm tính:</span><strong><?= App::e(App::formatCurrency((int) $order['subtotal'])) ?></strong>
          </p>
          <p style="display:flex;justify-content:space-between;margin:4px 0;">
            <span>Phí giao hàng:</span><strong><?= App::e(App::formatCurrency((int) $order['shipping_fee'])) ?></strong>
          </p>
          <p style="display:flex;justify-content:space-between;margin:4px 0;color:#15803d;">
            <span>Giảm giá:</span><strong>&minus;<?= App::e(App::formatCurrency((int) $order['discount_product'] + (int) $order['discount_shipping'])) ?></strong>
          </p>
          <div class="order-confirmation__total" style="margin-top:10px;padding-top:10px;border-top:1px dashed #dfd0bc;">
            <span>Tổng thanh toán:</span>
            <strong><?= App::e(App::formatCurrency((int) $order['total_amount'])) ?></strong>
          </div>
        </div>
      </div>

      <div class="order-confirmation__actions">
        <a href="<?= App::e(App::url('?c=order&a=orders')) ?>" class="btn btn--primary">Theo dõi đơn hàng &rarr;</a>
        <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--outline-dark">Tiếp tục mua sắm</a>
        <a href="<?= App::e(App::url('')) ?>" class="btn btn--outline-dark">Về trang chủ</a>
      </div>
    </div>
  <?php endif; ?>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".js-copy-text").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const text = btn.dataset.copy || "";
      if (!text) return;
      try {
        await navigator.clipboard.writeText(text);
        window.BakeApp.showToast("Đã sao chép: " + text, "success");
      } catch (e) {
        window.BakeApp.showToast("Vui lòng sao chép thủ công: " + text, "info");
      }
    });
  });

  const verifyBtn = document.getElementById("btn-verify-vietqr");
  const badge = document.getElementById("qr-pay-status");
  const pollHint = document.getElementById("qr-poll-hint");
  const liveDot = document.getElementById("qr-live-dot");
  if (!verifyBtn) return;

  const orderCode = verifyBtn.dataset.code || "";
  const pollIntervalMs = Math.max(4000, <?= (int) ($cassoPollSec ?? 5) ?> * 1000);
  let pollTimer = null;
  let isChecking = false;

  function markPaidUi(message) {
    if (pollTimer) {
      clearInterval(pollTimer);
      pollTimer = null;
    }
    if (badge) {
      badge.textContent = "Trạng thái: Đã thanh toán";
      badge.style.background = "#dcfce7";
      badge.style.color = "#15803d";
    }
    if (liveDot) {
      liveDot.classList.add("is-paid");
    }
    if (pollHint) {
      pollHint.textContent = message || "Giao dịch ngân hàng đã được xác nhận tự động.";
      pollHint.style.color = "#15803d";
    }
    verifyBtn.remove();
  }

  async function checkVietQr(isManual) {
    if (isChecking || !orderCode) return;
    isChecking = true;
    if (isManual) {
      verifyBtn.disabled = true;
      verifyBtn.textContent = "Đang kiểm tra MB Bank...";
    }
    try {
      const res = await window.BakeApp.postJson("order", "ajaxVerifyVietQr", {
        order_code: orderCode,
        manual: Boolean(isManual)
      });
      markPaidUi(res.message);
      window.BakeApp.showToast(res.message, "success");
    } catch (err) {
      if (isManual) {
        window.BakeApp.showToast(err.message, "info");
      } else if (pollHint && err && err.message) {
        pollHint.textContent = err.message;
      }
    } finally {
      isChecking = false;
      if (document.body.contains(verifyBtn)) {
        verifyBtn.disabled = false;
        verifyBtn.textContent = "Tôi đã chuyển khoản — Kiểm tra ngay";
      }
    }
  }

  verifyBtn.addEventListener("click", () => checkVietQr(true));

  // Tự động kiểm tra đối soát Casso định kỳ khi tab đang mở
  pollTimer = setInterval(() => {
    if (document.visibilityState === "visible") {
      checkVietQr(false);
    }
  }, pollIntervalMs);
});
</script>
