<?php
declare(strict_types=1);
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('?c=order&a=cart')) ?>">Giỏ hàng</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Cổng thanh toán VNPay Sandbox</li>
    </ul>
  </nav>

  <div class="order-success-card vnpay-sandbox-card">
    <div class="vnpay-sandbox-card__head">
      <span class="order-success-card__badge vnpay-sandbox-card__badge">VNPAY-QR SANDBOX</span>
      <span class="payment-badge payment-badge--logo" aria-label="VNPAY-QR">
        <svg width="86" height="22" viewBox="0 0 104 24" fill="none" aria-hidden="true">
          <path d="M2 5L8.2 18.5L11.6 11.2L8.4 5H2Z" fill="#E61E2A"/>
          <path d="M8.2 18.5L14.8 5H19.2L12.4 18.5H8.2Z" fill="#005BAA"/>
          <text x="22" y="16.6" font-family="Be Vietnam Pro, Arial, sans-serif" font-size="12.5" font-weight="800" fill="#E61E2A">VN</text>
          <text x="41.5" y="16.6" font-family="Be Vietnam Pro, Arial, sans-serif" font-size="12.5" font-weight="800" fill="#005BAA">PAY</text>
          <rect x="71" y="5" width="29" height="14" rx="3" fill="#005BAA"/>
          <text x="85.5" y="15.2" text-anchor="middle" font-family="Be Vietnam Pro, Arial, sans-serif" font-size="9.5" font-weight="800" fill="#FFFFFF">QR</text>
        </svg>
      </span>
    </div>

    <h1 class="cart-page__title" style="margin-bottom:8px;">Xác nhận thanh toán VNPay-QR</h1>
    <p style="font-size:14.5px;color:#5c402d;line-height:1.6;">
      Đơn hàng <strong class="order-code">#<?= App::e($order['order_code']) ?></strong> đang chờ xác thực qua cổng VNPay Sandbox (chế độ mô phỏng cục bộ khi chưa gắn <code>VNPAY_TMN_CODE</code> trong <code>.env</code>).
    </p>

    <div class="order-success-panel" style="margin:18px 0;">
      <div class="vietqr-detail-list" style="margin-bottom:0;">
        <div class="vietqr-detail-row">
          <span>Mã tham chiếu (vnp_TxnRef)</span>
          <span class="vietqr-detail-row__val"><?= App::e($order['order_code']) ?></span>
        </div>
        <div class="vietqr-detail-row">
          <span>Ngân hàng thử nghiệm</span>
          <span class="vietqr-detail-row__val">NCB (Sandbox Test)</span>
        </div>
        <div class="vietqr-detail-row">
          <span>Người nhận</span>
          <span class="vietqr-detail-row__val"><?= App::e($order['customer_name']) ?> (<?= App::e($order['customer_phone']) ?>)</span>
        </div>
      </div>
      <div class="order-confirmation__total" style="margin-top:12px;padding-top:12px;border-top:1px dashed #dfd0bc;">
        <span>Số tiền thanh toán:</span>
        <strong><?= App::e(App::formatCurrency((int) $order['total_amount'])) ?></strong>
      </div>
    </div>

    <div class="order-confirmation__actions" style="margin-top:18px;">
      <a href="<?= App::e($successUrl) ?>" id="btn-vnpay-sim-success" class="btn btn--primary">
        Xác nhận thanh toán thành công (Code 00)
      </a>
      <a href="<?= App::e($cancelUrl) ?>" id="btn-vnpay-sim-cancel" class="btn btn--outline-dark">
        Hủy giao dịch (Code 24)
      </a>
    </div>
  </div>
</main>
