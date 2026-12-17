<?php
declare(strict_types=1);
$defaultAddr = $addresses[0] ?? null;
$initAddrId = $defaultAddr && !empty($defaultAddr['id']) ? (int) $defaultAddr['id'] : 0;
$initName = (string) ($defaultAddr['recipient_name'] ?? ($currentUser['full_name'] ?? ''));
$initPhone = (string) ($defaultAddr['phone'] ?? ($currentUser['phone'] ?? ''));
$initProvince = (string) ($defaultAddr['province'] ?? 'TP. Hồ Chí Minh');
$initDistrict = (string) ($defaultAddr['district'] ?? 'Quận 3');
$initWard = (string) ($defaultAddr['ward'] ?? 'Phường Võ Thị Sáu');
$initStreet = (string) ($defaultAddr['street_address'] ?? '');
$vnpayLive = !empty($vnpayIsLive);
$vnpayAvailable = !empty($vnpayReady);
$vietQrAvailable = !empty($vietQrReady);
$bankLive = !empty($bankVerifyIsLive);
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('?c=order&a=cart')) ?>">Giỏ hàng</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Thanh toán</li>
    </ul>
  </nav>

  <div class="cart-page__header">
    <div>
      <h1 class="cart-page__title">Thanh toán đơn hàng</h1>
      <p class="cart-page__subtitle">Xác nhận địa chỉ giao nhận, chọn gói vận chuyển phù hợp, áp dụng ưu đãi và hoàn tất đặt hàng.</p>
    </div>
    <span class="cart-page__count-pill"><?= (int) ($summary['selected_count'] ?? 0) ?> sản phẩm được chọn</span>
  </div>

  <nav class="checkout-progress" aria-label="Tiến trình đặt hàng">
    <div class="checkout-progress__step is-done">
      <span class="checkout-progress__num">1</span>
      <span>Giỏ hàng</span>
    </div>
    <div class="checkout-progress__step is-active" aria-current="step">
      <span class="checkout-progress__num">2</span>
      <span>Thông tin &amp; Thanh toán</span>
    </div>
    <div class="checkout-progress__step">
      <span class="checkout-progress__num">3</span>
      <span>Hoàn tất đơn hàng</span>
    </div>
  </nav>

  <?php if (empty($summary['items'])): ?>
    <section class="cart-empty">
      <h2 class="cart-empty__title">Bạn chưa có sản phẩm nào cần thanh toán</h2>
      <p class="cart-empty__desc">Hãy chọn nguyên liệu hoặc combo công thức trong giỏ hàng trước khi tiến hành thanh toán nhé.</p>
      <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:12px;">
        <a href="<?= App::e(App::url('?c=order&a=cart')) ?>" class="btn btn--primary">Quay lại giỏ hàng</a>
        <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--outline-dark">Khám phá sản phẩm</a>
        <a href="<?= App::e(App::url('?c=order&a=orders')) ?>" class="btn btn--outline-dark">Xem đơn hàng đã đặt</a>
      </div>
    </section>
  <?php else: ?>
    <section class="checkout-address-banner" style="flex-wrap:wrap;" aria-label="Địa chỉ nhận hàng">
      <div style="flex:1;min-width:250px;">
        <div class="checkout-address-banner__title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
          </svg>
          <span>Địa Chỉ Nhận Hàng</span>
        </div>
        <div id="active-address-display" class="checkout-address-banner__meta">
          <?= $initName !== '' ? App::e($initName . ($initPhone !== '' ? ' (' . $initPhone . ')' : '') . ' — ') : '' ?>
          <?= App::e(trim(($initStreet !== '' ? $initStreet . ', ' : '') . $initWard . ', ' . $initDistrict . ', ' . $initProvince, ', ')) ?>
        </div>
        <div id="co-address-mode-note" style="font-size:12px;color:#8c6f5a;margin-top:4px;">
          <?= $initAddrId > 0 ? 'Đang dùng địa chỉ từ sổ địa chỉ đã lưu.' : 'Địa chỉ giao hàng nhập tay cho đơn này (không thay đổi sổ địa chỉ).' ?>
        </div>
      </div>
      <button type="button" id="btn-open-addr-modal" class="btn btn--outline-dark" style="white-space:nowrap;">
        Chọn / Quản lý địa chỉ (<span id="co-addr-btn-count"><?= count($addresses ?? []) ?></span>)
      </button>
    </section>

    <form id="checkout-form" class="cart-layout" novalidate>
      <input type="hidden" id="co-selected-address-id" name="selected_address_id" value="<?= $initAddrId > 0 ? $initAddrId : '' ?>">

      <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="cart-items-panel">
          <div class="cart-panel__head">
            <h2 class="cart-panel__title">Thông tin người nhận &amp; Giao hàng</h2>
          </div>

          <?php if (!empty($summary['has_perishable'])): ?>
            <div class="checkout-perishable-alert" style="margin-bottom:14px;">
              Đơn hàng có <strong>hàng tươi bảo quản lạnh</strong> (Bơ/Whipping Cream/Trứng). Hệ thống chỉ cho phép <strong>Hỏa tốc (2h)</strong> hoặc <strong>Lấy tại cửa hàng</strong> trong nội thành TP.HCM và kiểm tra lại phía máy chủ.
            </div>
          <?php endif; ?>

          <div style="display:grid;gap:14px;">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
              <div class="form-group" style="margin:0;">
                <label for="co-name" class="form-label">Họ và tên người nhận <span class="required-mark">*</span></label>
                <input id="co-name" name="customer_name" type="text" class="form-input" value="<?= App::e($initName) ?>" required>
              </div>
              <div class="form-group" style="margin:0;">
                <label for="co-phone" class="form-label">Số điện thoại (10 số VN) <span class="required-mark">*</span></label>
                <input id="co-phone" name="customer_phone" type="tel" class="form-input" value="<?= App::e($initPhone) ?>" required>
              </div>
            </div>
            <div class="form-group" style="margin:0;">
              <label for="co-email" class="form-label">Email nhận hóa đơn</label>
              <input id="co-email" name="customer_email" type="email" class="form-input" value="<?= App::e($currentUser['email'] ?? '') ?>">
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;">
              <div class="form-group" style="margin:0;">
                <label for="co-province" class="form-label">Tỉnh / Thành phố <span class="required-mark">*</span></label>
                <select id="co-province" name="province" class="form-input" required></select>
              </div>
              <div class="form-group" style="margin:0;">
                <label for="co-district" class="form-label">Quận / Huyện <span class="required-mark">*</span></label>
                <select id="co-district" name="district" class="form-input" required></select>
              </div>
              <div class="form-group" style="margin:0;">
                <label for="co-ward" class="form-label">Phường / Xã <span class="required-mark">*</span></label>
                <select id="co-ward" name="ward" class="form-input" required></select>
              </div>
            </div>

            <div class="form-group" style="margin:0;">
              <label for="co-street" class="form-label">Số nhà, tên đường cụ thể <span class="required-mark">*</span></label>
              <input id="co-street" name="street_address" type="text" class="form-input" value="<?= App::e($initStreet) ?>" placeholder="Ví dụ: 59C Nguyễn Đình Chiểu" required>
            </div>
          </div>
        </div>

        <div class="cart-items-panel">
          <div class="cart-panel__head" style="margin-bottom:10px;">
            <h2 class="cart-panel__title">Phương thức vận chuyển</h2>
            <span id="checkout-zone-badge" class="cart-page__count-pill"><?= App::e($initProvince) ?></span>
          </div>
          <p style="font-size:12.5px;color:var(--accent-sub);margin:0 0 12px;line-height:1.55;">
            Biểu phí vận chuyển tĩnh nội bộ BakeMate theo khu vực nhận hàng (không tính phí trực tuyến từ API đơn vị vận chuyển): nội thành TP.HCM (Nhận tại cửa hàng 0 ₫, Giao nhanh 20.000 ₫, Hỏa tốc 2h 40.000 ₫); ngoại thành &amp; tỉnh khác (GHN 30.000 ₫, GHTK 20.000 ₫).
          </p>
          <div id="co-perishable-block" class="checkout-perishable-alert is-blocked" hidden style="margin-bottom:12px;"></div>
          <div id="co-ship-preview-error" role="alert" aria-live="assertive" hidden style="margin-bottom:12px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:10px;border:1px solid #fca5a5;background:#fef2f2;color:#991b1b;font-size:13px;line-height:1.45;">
              <span id="co-ship-preview-error-text">Không thể cập nhật phí vận chuyển. Vui lòng thử lại trước khi đặt hàng.</span>
              <button type="button" id="btn-retry-ship-preview" class="btn btn--outline-dark btn--sm">Tải lại phí giao hàng</button>
            </div>
          </div>
          <div id="co-shipping-methods" style="display:flex;flex-direction:column;gap:10px;" aria-busy="false"></div>
        </div>

        <div class="cart-items-panel">
          <div class="cart-panel__head" style="margin-bottom:12px;">
            <h2 class="cart-panel__title">Lời nhắn &amp; Phương thức thanh toán</h2>
          </div>

          <div class="form-group">
            <label for="co-note" class="form-label">Lời nhắn cho Shop</label>
            <textarea id="co-note" name="note" rows="2" class="form-input" placeholder="Ví dụ: Giao giờ hành chính, đóng gói riêng kem lạnh..."></textarea>
          </div>

          <div class="payment-method-box" style="margin-top:8px;">
            <span class="form-label">Phương thức thanh toán</span>
            <label class="payment-option" style="margin-bottom:8px;">
              <input type="radio" name="payment_method" value="cod" checked>
              <span>
                <strong>Thanh toán khi nhận hàng (COD)</strong>
                <small>Kiểm tra đủ quy cách sản phẩm trước khi thanh toán tiền mặt.</small>
              </span>
            </label>
            <label class="payment-option" style="margin-bottom:8px;">
              <input type="radio" name="payment_method" value="vietqr" <?= $vietQrAvailable ? '' : 'disabled' ?>>
              <span>
                <strong>
                  Chuyển khoản ngân hàng (VietQR)
                  <span class="pay-mode-pill <?= $vietQrAvailable && $bankLive ? 'is-live' : 'is-demo' ?>">
                    <?= !$vietQrAvailable ? 'Tạm chưa khả dụng' : ($bankLive ? 'Đối soát tự động' : 'Xác nhận thủ công') ?>
                  </span>
                </strong>
                <small>
                  <?= !$vietQrAvailable
                    ? 'Shop chưa xác nhận tài khoản nhận chuyển khoản. Vui lòng chọn COD.'
                    : ($bankLive
                      ? 'Hiển thị mã QR thanh toán và tự động đối soát giao dịch ngân hàng.'
                      : 'Hiển thị mã QR thanh toán; Nhân viên xác nhận giao dịch thủ công.') ?>
                </small>
              </span>
            </label>
            <label class="payment-option">
              <input type="radio" name="payment_method" value="ewallet" <?= $vnpayAvailable ? '' : 'disabled' ?>>
              <span>
                <strong>
                  <?= !empty($vnpayIsSandbox) ? 'VNPay Sandbox – Thanh toán thử nghiệm, không dùng tiền thật' : 'Cổng thanh toán VNPAY' ?>
                  <span class="pay-mode-pill <?= $vnpayLive && empty($vnpayIsSandbox) ? 'is-live' : 'is-demo' ?>">
                    <?= !$vnpayAvailable ? 'Tạm chưa khả dụng' : (!empty($vnpayIsSandbox) ? 'VNPay Sandbox (QA/Demo)' : 'Cổng đã cấu hình') ?>
                  </span>
                </strong>
                <small>
                  <?= !$vnpayAvailable
                    ? 'Cổng VNPay chưa sẵn sàng. Vui lòng chọn COD.'
                    : (!empty($vnpayIsSandbox)
                      ? 'VNPay Sandbox – Thanh toán thử nghiệm, không dùng tiền thật. Trạng thái chỉ cập nhật sau khi xác thực IPN và không tính vào doanh thu thực tế.'
                      : 'Chuyển sang cổng VNPAY; trạng thái thanh toán được xác nhận qua IPN.') ?>
                </small>
              </span>
            </label>
            <div id="co-ewallet-wrap" hidden style="padding:8px 0 0 26px;">
              <select name="ewallet_provider" class="form-input" style="max-width:240px;">
                <option value="VNPAY">Cổng VNPAY-QR</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <aside class="cart-summary-panel">
        <div class="cart-summary-card" style="position:sticky;top:24px;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:2px solid var(--secondary-color);padding-bottom:10px;margin-bottom:14px;">
            <h2 style="font-size:18px;font-weight:700;color:var(--primary-color);margin:0;">Đơn hàng (<?= (int) $summary['selected_count'] ?> món)</h2>
            <a href="<?= App::e(App::url('?c=order&a=cart')) ?>" style="font-size:13px;font-weight:700;color:var(--accent-cta);">Chỉnh sửa giỏ &rarr;</a>
          </div>

          <div style="display:grid;gap:10px;max-height:240px;overflow-y:auto;margin-bottom:14px;border-bottom:1px solid #f0e4d3;padding-bottom:12px;">
            <?php foreach ($summary['items'] as $it): ?>
              <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:13.5px;">
                <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                  <?php if (!empty($it['image'])): ?>
                    <img src="<?= App::e(App::asset($it['image'])) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--secondary-color);flex-shrink:0;">
                  <?php endif; ?>
                  <div style="min-width:0;">
                    <strong style="color:var(--text-color);display:block;"><?= App::e($it['name']) ?></strong>
                    <div style="font-size:12px;color:var(--accent-sub);"><?= App::e($it['variant_label']) ?> &times; <?= (int) $it['quantity'] ?></div>
                  </div>
                </div>
                <strong style="color:var(--primary-color);white-space:nowrap;"><?= App::e(App::formatCurrency((int) $it['line_total'])) ?></strong>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Ô áp dụng / gỡ mã ưu đãi ngay tại Checkout -->
          <div class="cart-coupon" style="margin-bottom:14px;">
            <label for="co-coupon-input" class="cart-coupon__label">Mã ưu đãi (tối đa 1 mã hàng + 1 mã ship)</label>
            <div class="cart-coupon__row">
              <input type="text" id="co-coupon-input" class="form-input cart-coupon__input" placeholder="CHAOBANMOI / FREESHIP20">
              <button type="button" id="co-coupon-apply" class="btn btn--primary cart-coupon__btn">Áp dụng</button>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
              <button type="button" class="price-preset-btn js-co-quick-voucher" data-code="CHAOBANMOI" style="font-size:11.5px;padding:4px 10px;">+ CHAOBANMOI</button>
              <button type="button" class="price-preset-btn js-co-quick-voucher" data-code="FREESHIP20" style="font-size:11.5px;padding:4px 10px;">+ FREESHIP20</button>
            </div>
            <p id="co-coupon-msg" style="font-size:12px;margin:6px 0 0;color:var(--accent-sub);"></p>
            <div id="co-coupon-tags" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;"></div>
          </div>

          <div class="cart-summary-row">
            <span>Tạm tính</span>
            <strong id="co-subtotal"><?= App::e(App::formatCurrency((int) $summary['selected_subtotal'])) ?></strong>
          </div>
          <div class="cart-summary-row">
            <span>Phí vận chuyển</span>
            <strong id="co-ship-fee"><?= App::e(App::formatCurrency((int) $summary['shipping_fee'])) ?></strong>
          </div>
          <div class="cart-summary-row cart-summary-row--discount">
            <span>Giảm giá áp dụng</span>
            <strong id="co-discount">&minus;<?= App::e(App::formatCurrency((int) $summary['discount_product'] + (int) $summary['discount_shipping'])) ?></strong>
          </div>
          <div class="cart-summary-row cart-summary-row--total">
            <span>Tổng thanh toán</span>
            <strong id="co-total"><?= App::e(App::formatCurrency((int) $summary['total_amount'])) ?></strong>
          </div>

          <label class="checkout-terms-check">
            <input type="checkbox" id="co-accept-terms" name="accept_terms" value="1" required>
            <span>Tôi đã kiểm tra thông tin đơn hàng và đồng ý với <a href="#" class="js-policy-trigger" data-policy="shipping">Chính sách giao hàng &amp; Bảo quản</a> và <a href="#" class="js-policy-trigger" data-policy="returns">Chính sách đổi trả</a> của BakeMate. <span class="required-mark">*</span></span>
          </label>

          <div id="co-submit-error" role="alert" aria-live="assertive" hidden style="margin-top:12px;padding:10px 12px;border-radius:10px;border:1px solid #fca5a5;background:#fef2f2;color:#991b1b;font-size:13px;line-height:1.45;"></div>

          <button type="submit" id="btn-place-order" class="btn btn--primary btn--checkout btn--full" style="margin-top:14px;">Xác nhận đặt hàng</button>
        </div>
      </aside>
    </form>
  <?php endif; ?>
</main>

<!-- Modal chọn nhanh, chỉnh sửa hoặc thêm địa chỉ nhận hàng -->
<div class="bm-modal-backdrop" id="addr-modal" hidden>
  <div class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="addr-modal-title" style="max-width:600px;">
    <div class="bm-modal__head">
      <h3 id="addr-modal-title">Sổ địa chỉ nhận hàng</h3>
      <button type="button" class="bm-modal__close" id="btn-close-addr-modal" aria-label="Đóng">&times;</button>
    </div>
    <div class="bm-modal__body" style="display:grid;gap:16px;max-height:76vh;overflow-y:auto;">
      <?php if (empty($isLoggedIn)): ?>
        <div style="font-size:12.5px;color:#7c5c46;background:#fff8ed;border:1px solid #eadbc6;border-radius:8px;padding:8px 10px;">
          Bạn đang mua hàng với tư cách khách vãng lai: các địa chỉ lưu tại đây chỉ tồn tại trong phiên trình duyệt hiện tại.
        </div>
      <?php endif; ?>

      <div id="co-saved-addr-list-wrap"></div>

      <div id="addr-modal-form-wrap" style="border-top:1px dashed #e2cdb2;padding-top:14px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
          <strong id="m-form-title" style="color:#70452b;font-size:14.5px;">+ Thêm địa chỉ nhận hàng mới</strong>
          <button type="button" id="btn-cancel-edit-modal-addr" class="btn btn--outline-dark btn--sm" hidden>Hủy sửa</button>
        </div>
        <form id="addr-modal-form" style="display:grid;gap:10px;">
          <input type="hidden" id="m-addr-id" value="0">
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;">
            <input type="text" id="m-name" class="form-input" placeholder="Họ và tên người nhận *" minlength="2" maxlength="120" required>
            <input type="tel" id="m-phone" class="form-input" placeholder="Số điện thoại (09...) *" required>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:8px;">
            <select id="m-prov" class="form-input" required></select>
            <select id="m-dist" class="form-input" required></select>
            <select id="m-ward" class="form-input" required></select>
          </div>
          <input type="text" id="m-street" class="form-input" placeholder="Số nhà, tên đường cụ thể... *" minlength="4" maxlength="255" required>
          <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;color:#5c402d;cursor:pointer;">
            <input type="checkbox" id="m-default" value="1">
            <span>Đặt làm địa chỉ giao hàng mặc định</span>
          </label>
          <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
            <button type="submit" id="m-submit-btn" class="btn btn--primary">Lưu &amp; Áp dụng địa chỉ mới</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const LOCATIONS = <?= $locationsJson ?? '{}' ?>;
  let SAVED_ADDRESSES = <?= $addressesJson ?? '[]' ?>;
  const provEl = document.getElementById("co-province");
  const distEl = document.getElementById("co-district");
  const wardEl = document.getElementById("co-ward");
  const nameEl = document.getElementById("co-name");
  const phoneEl = document.getElementById("co-phone");
  const emailEl = document.getElementById("co-email");
  const streetEl = document.getElementById("co-street");
  const selectedAddrIdEl = document.getElementById("co-selected-address-id");
  const addrModeNoteEl = document.getElementById("co-address-mode-note");
  const addrBtnCountEl = document.getElementById("co-addr-btn-count");
  const bannerMetaEl = document.getElementById("active-address-display");
  const zoneBadgeEl = document.getElementById("checkout-zone-badge");
  const shipWrap = document.getElementById("co-shipping-methods");
  const blockBox = document.getElementById("co-perishable-block");
  const placeBtn = document.getElementById("btn-place-order");
  const termsEl = document.getElementById("co-accept-terms");
  const couponTagsWrap = document.getElementById("co-coupon-tags");
  const couponMsgEl = document.getElementById("co-coupon-msg");
  const couponInputEl = document.getElementById("co-coupon-input");
  const savedAddrWrap = document.getElementById("co-saved-addr-list-wrap");

  function setSelectOptionsWithFallback(sel, list, preferred) {
    if (!sel) return "";
    const esc = window.BakeApp.escapeHtml;
    const opts = Array.isArray(list) ? [...list] : [];
    const pref = String(preferred || "").trim();
    if (pref && !opts.includes(pref)) {
      opts.unshift(pref);
    }
    sel.innerHTML = opts.map((v) => `<option value="${esc(v)}">${esc(v)}</option>`).join("");
    if (pref && opts.includes(pref)) {
      sel.value = pref;
    } else if (opts.length) {
      sel.value = opts[0];
    }
    return sel.value || "";
  }

  function updateAddressModeNote() {
    if (!addrModeNoteEl) return;
    const curId = selectedAddrIdEl ? String(selectedAddrIdEl.value || "") : "";
    addrModeNoteEl.textContent = curId
      ? "Đang dùng địa chỉ từ sổ địa chỉ đã lưu."
      : "Địa chỉ giao hàng nhập tay cho đơn này (không thay đổi sổ địa chỉ).";
  }

  function updateBannerMeta() {
    if (!bannerMetaEl || !provEl || !distEl || !wardEl) return;
    const nm = (nameEl?.value || "").trim();
    const ph = (phoneEl?.value || "").trim();
    const st = (streetEl?.value || "").trim();
    const prefix = nm ? (ph ? `${nm} (${ph}) — ` : `${nm} — `) : "";
    const parts = [st, wardEl.value, distEl.value, provEl.value].filter(Boolean);
    bannerMetaEl.textContent = prefix + parts.join(", ");
    if (zoneBadgeEl && provEl.value) zoneBadgeEl.textContent = provEl.value;
    updateAddressModeNote();
  }

  function fillCascade(pSel, dSel, wSel, defP, defD, defW, onSync, clearSelectedOnUserChange = false) {
    if (!pSel || !dSel || !wSel) return;
    const provs = Object.keys(LOCATIONS || {});
    const chosenProv = setSelectOptionsWithFallback(pSel, provs, defP || provs[0] || "");

    const populateWards = (prefWard = "") => {
      const wards = ((LOCATIONS[pSel.value] || {})[dSel.value] || {}).wards || [];
      setSelectOptionsWithFallback(wSel, wards, prefWard);
    };
    const populateDistricts = (prefDist = "", prefWard = "") => {
      const dists = Object.keys(LOCATIONS[pSel.value] || {});
      setSelectOptionsWithFallback(dSel, dists, prefDist);
      populateWards(prefWard);
    };

    if (!pSel.dataset.cascadeBound) {
      pSel.addEventListener("change", () => {
        if (clearSelectedOnUserChange && selectedAddrIdEl) selectedAddrIdEl.value = "";
        populateDistricts("", "");
        if (onSync) onSync();
      });
      dSel.addEventListener("change", () => {
        if (clearSelectedOnUserChange && selectedAddrIdEl) selectedAddrIdEl.value = "";
        populateWards("");
        if (onSync) onSync();
      });
      wSel.addEventListener("change", () => {
        if (clearSelectedOnUserChange && selectedAddrIdEl) selectedAddrIdEl.value = "";
        if (onSync) onSync();
      });
      pSel.dataset.cascadeBound = "1";
    }
    if (chosenProv) pSel.value = chosenProv;
    populateDistricts(defD || "", defW || "");
  }

  function renderCouponTags(summary) {
    if (!couponTagsWrap) return;
    const details = (summary && summary.coupon_details) || {};
    const esc = window.BakeApp.escapeHtml;
    couponTagsWrap.innerHTML = Object.entries(details).map(([scope, cInfo]) => `
      <span class="cart-coupon-pill">
        ${esc(cInfo.code)}
        <button type="button" class="js-co-remove-coupon" data-scope="${esc(scope)}" aria-label="Gỡ mã ${esc(cInfo.code)}">&times;</button>
      </span>
    `).join("");
  }

  const shipPreviewErrorBox = document.getElementById("co-ship-preview-error");
  const shipPreviewErrorText = document.getElementById("co-ship-preview-error-text");
  const retryShipPreviewBtn = document.getElementById("btn-retry-ship-preview");
  const submitErrorBox = document.getElementById("co-submit-error");
  const defaultPlaceBtnText = placeBtn ? placeBtn.textContent.trim() : "Xác nhận đặt hàng";

  let selectedShipMethod = "fast";
  let isSubmitting = false;
  let shippingPreviewState = "loading"; // loading | ready | blocked | error
  let latestShipRequest = 0;
  let activeShipController = null;

  function syncPlaceOrderButton() {
    if (!placeBtn) return;
    if (isSubmitting) {
      placeBtn.disabled = true;
      placeBtn.setAttribute("aria-busy", "true");
      placeBtn.textContent = "Đang xử lý đơn hàng...";
      return;
    }
    placeBtn.setAttribute("aria-busy", "false");
    if (shippingPreviewState === "loading") {
      placeBtn.disabled = true;
      placeBtn.textContent = "Đang tính phí giao hàng...";
      return;
    }
    placeBtn.textContent = defaultPlaceBtnText;
    placeBtn.disabled = shippingPreviewState !== "ready";
  }

  function clearCheckoutError() {
    if (submitErrorBox) {
      submitErrorBox.hidden = true;
      submitErrorBox.innerHTML = "";
    }
  }

  function showCheckoutError(message, includeOrdersLink = false) {
    if (!submitErrorBox) return;
    const esc = window.BakeApp.escapeHtml;
    const ordersUrl = window.BakeApp.apiUrl("order", "orders");
    submitErrorBox.innerHTML = `<span>${esc(message)}</span>` + (
      includeOrdersLink
        ? ` <a href="${esc(ordersUrl)}" style="font-weight:700;color:#7f1d1d;text-decoration:underline;white-space:nowrap;">Kiểm tra Đơn hàng của tôi &rarr;</a>`
        : ""
    );
    submitErrorBox.hidden = false;
  }

  retryShipPreviewBtn?.addEventListener("click", () => {
    refreshShippingPreview();
  });

  async function refreshShippingPreview() {
    updateBannerMeta();
    if (!provEl || !distEl) return;

    const reqId = ++latestShipRequest;
    if (activeShipController) {
      try { activeShipController.abort(); } catch (_) {}
    }
    const controller = typeof AbortController !== "undefined" ? new AbortController() : null;
    activeShipController = controller;

    shippingPreviewState = "loading";
    if (shipPreviewErrorBox) shipPreviewErrorBox.hidden = true;
    if (shipWrap) shipWrap.setAttribute("aria-busy", "true");
    syncPlaceOrderButton();

    try {
      const url = window.BakeApp.apiUrl("order", "ajaxShippingPreview", {
        province: provEl.value,
        district: distEl.value,
        shipping_method: selectedShipMethod
      });
      const res = await fetch(url, {
        headers: {
          "Accept": "application/json",
          "X-Requested-With": "XMLHttpRequest"
        },
        signal: controller ? controller.signal : undefined
      });
      let json = null;
      try {
        json = await res.json();
      } catch (_) {
        json = null;
      }
      if (reqId !== latestShipRequest) return;

      if (!res.ok || !json || json.status !== "success" || !json.data) {
        const msg = (json && json.message)
          ? json.message
          : ("Không thể cập nhật phí vận chuyển (HTTP " + res.status + "). Vui lòng tải lại trước khi đặt hàng.");
        throw new Error(msg);
      }

      const d = json.data;
      if (blockBox) {
        blockBox.hidden = !d.blocked;
        blockBox.textContent = d.reason || "";
      }
      shippingPreviewState = d.blocked ? "blocked" : "ready";

      if (shipWrap) {
        const methods = d.methods || [];
        selectedShipMethod = d.selected_method || (methods[0] ? methods[0].id : "fast");
        shipWrap.innerHTML = methods.map((m) => `
          <label class="shipping-method-card ${m.id === selectedShipMethod ? "is-selected" : ""}">
            <span style="display:flex;align-items:center;gap:10px;">
              <input type="radio" name="shipping_method" value="${window.BakeApp.escapeHtml(m.id)}" ${m.id === selectedShipMethod ? "checked" : ""}>
              <span>
                <strong style="color:var(--text-color);">${window.BakeApp.escapeHtml(m.name)}</strong>
                <div style="font-size:12px;color:var(--accent-sub);">${window.BakeApp.escapeHtml(m.eta)}</div>
              </span>
            </span>
            <strong style="color:var(--primary-color);white-space:nowrap;">${m.fee === 0 ? "Miễn phí" : window.BakeApp.formatPrice(m.fee)}</strong>
          </label>
        `).join("");
        shipWrap.querySelectorAll('input[name="shipping_method"]').forEach((r) => {
          r.addEventListener("change", () => { selectedShipMethod = r.value; refreshShippingPreview(); });
        });
      }

      if (d.summary) {
        const s = d.summary;
        const subEl = document.getElementById("co-subtotal");
        if (subEl) subEl.textContent = window.BakeApp.formatPrice(s.selected_subtotal);
        document.getElementById("co-ship-fee").textContent = window.BakeApp.formatPrice(s.shipping_fee);
        document.getElementById("co-discount").textContent = "−" + window.BakeApp.formatPrice((s.discount_product || 0) + (s.discount_shipping || 0));
        document.getElementById("co-total").textContent = window.BakeApp.formatPrice(s.total_amount);
        renderCouponTags(s);
      }
      if (shipPreviewErrorBox) shipPreviewErrorBox.hidden = true;
      syncPlaceOrderButton();
    } catch (err) {
      if (err && err.name === "AbortError") return;
      if (reqId !== latestShipRequest) return;
      shippingPreviewState = "error";
      const msg = (err && err.message && err.message !== "Failed to fetch")
        ? err.message
        : "Không thể kết nối để xác nhận phí vận chuyển. Vui lòng bấm Tải lại phí giao hàng trước khi đặt đơn.";
      if (shipPreviewErrorText) shipPreviewErrorText.textContent = msg;
      if (shipPreviewErrorBox) shipPreviewErrorBox.hidden = false;
      syncPlaceOrderButton();
    } finally {
      if (reqId === latestShipRequest) {
        if (shipWrap) shipWrap.setAttribute("aria-busy", "false");
        if (activeShipController === controller) {
          activeShipController = null;
        }
      }
    }
  }

  const mAddrIdEl = document.getElementById("m-addr-id");
  const mNameEl = document.getElementById("m-name");
  const mPhoneEl = document.getElementById("m-phone");
  const mProvEl = document.getElementById("m-prov");
  const mDistEl = document.getElementById("m-dist");
  const mWardEl = document.getElementById("m-ward");
  const mStreetEl = document.getElementById("m-street");
  const mDefaultEl = document.getElementById("m-default");
  const mFormTitleEl = document.getElementById("m-form-title");
  const mSubmitBtnEl = document.getElementById("m-submit-btn");
  const mCancelEditBtnEl = document.getElementById("btn-cancel-edit-modal-addr");

  function resetModalAddrForm(mode = "add", addr = null) {
    if (mode === "edit" && addr) {
      if (mAddrIdEl) mAddrIdEl.value = String(addr.id);
      if (mNameEl) mNameEl.value = addr.recipient_name || "";
      if (mPhoneEl) mPhoneEl.value = addr.phone || "";
      if (mStreetEl) mStreetEl.value = addr.street_address || "";
      if (mDefaultEl) mDefaultEl.checked = Number(addr.is_default) === 1;
      fillCascade(mProvEl, mDistEl, mWardEl, addr.province || "", addr.district || "", addr.ward || "", null, false);
      if (mFormTitleEl) mFormTitleEl.textContent = "Chỉnh sửa địa chỉ đã lưu";
      if (mSubmitBtnEl) mSubmitBtnEl.textContent = "Lưu thay đổi";
      if (mCancelEditBtnEl) mCancelEditBtnEl.hidden = false;
    } else {
      if (mAddrIdEl) mAddrIdEl.value = "0";
      if (mNameEl) mNameEl.value = "";
      if (mPhoneEl) mPhoneEl.value = "";
      if (mStreetEl) mStreetEl.value = "";
      if (mDefaultEl) mDefaultEl.checked = SAVED_ADDRESSES.length === 0;
      fillCascade(mProvEl, mDistEl, mWardEl, "TP. Hồ Chí Minh", "Quận 3", "Phường Võ Thị Sáu", null, false);
      if (mFormTitleEl) mFormTitleEl.textContent = "+ Thêm địa chỉ nhận hàng mới";
      if (mSubmitBtnEl) mSubmitBtnEl.textContent = "Lưu & Áp dụng địa chỉ mới";
      if (mCancelEditBtnEl) mCancelEditBtnEl.hidden = true;
    }
  }

  function applySavedAddress(addr) {
    if (!addr) return;
    if (nameEl) nameEl.value = addr.recipient_name || "";
    if (phoneEl) phoneEl.value = addr.phone || "";
    if (streetEl) streetEl.value = addr.street_address || "";
    if (selectedAddrIdEl) selectedAddrIdEl.value = addr.id ? String(addr.id) : "";
    fillCascade(provEl, distEl, wardEl, addr.province, addr.district, addr.ward, refreshShippingPreview, true);
    refreshShippingPreview();
  }

  function syncAddressCountBadge() {
    if (addrBtnCountEl) addrBtnCountEl.textContent = String(SAVED_ADDRESSES.length);
  }

  function renderSavedAddresses() {
    syncAddressCountBadge();
    if (!savedAddrWrap) return;
    const esc = window.BakeApp.escapeHtml;
    if (!SAVED_ADDRESSES.length) {
      savedAddrWrap.innerHTML = `<p style="margin:0;font-size:13.5px;color:#7c5c46;">Chưa có địa chỉ đã lưu. Bạn có thể thêm địa chỉ bên dưới hoặc nhập trực tiếp địa chỉ giao hàng cho đơn này.</p>`;
      return;
    }
    const curId = selectedAddrIdEl ? String(selectedAddrIdEl.value || "") : "";
    savedAddrWrap.innerHTML = `
      <strong style="display:block;color:#70452b;margin-bottom:8px;font-size:14.5px;">Sổ địa chỉ đã lưu (${SAVED_ADDRESSES.length})</strong>
      <div style="display:grid;gap:8px;">
        ${SAVED_ADDRESSES.map((a) => {
          const isSelected = String(a.id) === curId;
          const isDef = Number(a.is_default) === 1;
          const zoneLabel = String(a.zone_type || "") === "hcm" ? "Nội thành TP.HCM" : "Ngoại thành / Tỉnh khác";
          return `
            <div class="profile-address-card ${isSelected ? "is-default" : ""}" style="padding:12px;" data-addr-id="${Number(a.id)}">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;flex-wrap:wrap;">
                <div>
                  <strong style="color:#70452b;">${esc(a.recipient_name)}</strong>
                  <span style="font-size:12.5px;color:#7c5c46;"> · ${esc(a.phone)}</span>
                  ${isDef ? ' <span class="profile-address-badge">Mặc định</span>' : ""}
                  ${isSelected ? ' <span class="profile-address-badge" style="background:#dbeafe;color:#1d4ed8;">Đang chọn</span>' : ""}
                </div>
                <button type="button" class="btn btn--primary btn--sm js-pick-saved-addr" data-id="${Number(a.id)}">${isSelected ? "Đang áp dụng" : "Chọn"}</button>
              </div>
              <p style="margin:6px 0 4px;font-size:13px;color:#4a2d1b;">${esc([a.street_address, a.ward, a.district, a.province].filter(Boolean).join(", "))}</p>
              <div style="font-size:11.5px;color:#8c6f5a;margin-bottom:8px;">Khu vực giao: <strong>${esc(zoneLabel)}</strong></div>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <button type="button" class="btn btn--outline-dark btn--sm js-edit-saved-addr" data-id="${Number(a.id)}">Sửa</button>
                ${!isDef ? `<button type="button" class="btn btn--outline-dark btn--sm js-default-saved-addr" data-id="${Number(a.id)}">Đặt mặc định</button>` : ""}
                <button type="button" class="btn btn--outline btn--sm js-delete-saved-addr" data-id="${Number(a.id)}" style="color:#b91c1c;border-color:#fca5a5;">Xóa</button>
              </div>
            </div>
          `;
        }).join("")}
      </div>
    `;
  }

  savedAddrWrap?.addEventListener("click", async (e) => {
    const pickBtn = e.target.closest(".js-pick-saved-addr");
    if (pickBtn) {
      const id = Number(pickBtn.dataset.id);
      const picked = SAVED_ADDRESSES.find((a) => Number(a.id) === id);
      if (picked) {
        applySavedAddress(picked);
        renderSavedAddresses();
        closeAddrModal(true);
        window.BakeApp.showToast("Đã áp dụng địa chỉ nhận hàng đã lưu.", "success");
      }
      return;
    }

    const editBtn = e.target.closest(".js-edit-saved-addr");
    if (editBtn) {
      const id = Number(editBtn.dataset.id);
      const target = SAVED_ADDRESSES.find((a) => Number(a.id) === id);
      if (target) {
        resetModalAddrForm("edit", target);
        document.getElementById("addr-modal-form-wrap")?.scrollIntoView({ behavior: "smooth", block: "nearest" });
        mNameEl?.focus();
      }
      return;
    }

    const defBtn = e.target.closest(".js-default-saved-addr");
    if (defBtn) {
      const id = Number(defBtn.dataset.id);
      defBtn.disabled = true;
      try {
        const res = await window.BakeApp.postJson("order", "ajaxSetDefaultAddress", { address_id: id });
        if (Array.isArray(res.data?.addresses)) {
          SAVED_ADDRESSES = res.data.addresses;
        }
        renderSavedAddresses();
        window.BakeApp.showToast(res.message, "success");
      } catch (err) {
        window.BakeApp.showToast(err.message, "error");
      } finally {
        defBtn.disabled = false;
      }
      return;
    }

    const delBtn = e.target.closest(".js-delete-saved-addr");
    if (delBtn) {
      const id = Number(delBtn.dataset.id);
      const ok = await window.BakeApp.showConfirm("Bạn chắc chắn muốn xóa địa chỉ này khỏi sổ địa chỉ?", "Xóa địa chỉ");
      if (!ok) return;
      delBtn.disabled = true;
      try {
        const res = await window.BakeApp.postJson("order", "ajaxDeleteAddress", { address_id: id });
        if (Array.isArray(res.data?.addresses)) {
          SAVED_ADDRESSES = res.data.addresses;
        }
        if (Number(mAddrIdEl?.value || 0) === id) {
          resetModalAddrForm("add");
        }
        const curSelectedId = Number(selectedAddrIdEl?.value || 0);
        if (curSelectedId === id) {
          const fallback = SAVED_ADDRESSES.find((a) => Number(a.is_default) === 1) || SAVED_ADDRESSES[0] || null;
          if (fallback) {
            applySavedAddress(fallback);
          } else {
            if (selectedAddrIdEl) selectedAddrIdEl.value = "";
            if (streetEl) streetEl.value = "";
            updateBannerMeta();
            refreshShippingPreview();
          }
        }
        renderSavedAddresses();
        window.BakeApp.showToast(res.message, "success");
      } catch (err) {
        window.BakeApp.showToast(err.message, "error");
      } finally {
        delBtn.disabled = false;
      }
    }
  });

  async function applyCheckoutCoupon(code) {
    try {
      const res = await window.BakeApp.postJson("order", "ajaxApplyCoupon", {
        code,
        customer_email: emailEl ? emailEl.value.trim() : "",
        customer_phone: phoneEl ? phoneEl.value.trim() : ""
      });
      if (couponMsgEl) { couponMsgEl.textContent = res.message; couponMsgEl.style.color = "#15803d"; }
      window.BakeApp.showToast(res.message, "success");
      await refreshShippingPreview();
    } catch (err) {
      if (couponMsgEl) { couponMsgEl.textContent = err.message; couponMsgEl.style.color = "#b91c1c"; }
      window.BakeApp.showToast(err.message, "error");
    }
  }

  document.getElementById("co-coupon-apply")?.addEventListener("click", () => {
    applyCheckoutCoupon((couponInputEl ? couponInputEl.value : "").trim());
  });
  document.querySelectorAll(".js-co-quick-voucher").forEach((b) => {
    b.addEventListener("click", () => {
      const code = b.dataset.code || "";
      if (couponInputEl) couponInputEl.value = code;
      applyCheckoutCoupon(code);
    });
  });
  couponTagsWrap?.addEventListener("click", async (e) => {
    const rm = e.target.closest(".js-co-remove-coupon");
    if (!rm) return;
    try {
      const res = await window.BakeApp.postJson("order", "ajaxRemoveCoupon", { scope: rm.dataset.scope || "all" });
      if (couponMsgEl) { couponMsgEl.textContent = res.message; couponMsgEl.style.color = "var(--accent-sub)"; }
      window.BakeApp.showToast(res.message, "info");
      await refreshShippingPreview();
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });

  [nameEl, phoneEl, streetEl].forEach((inp) => {
    if (inp) inp.addEventListener("input", () => {
      if (selectedAddrIdEl) selectedAddrIdEl.value = "";
      updateBannerMeta();
    });
  });

  fillCascade(
    provEl,
    distEl,
    wardEl,
    <?= json_encode($initProvince) ?>,
    <?= json_encode($initDistrict) ?>,
    <?= json_encode($initWard) ?>,
    refreshShippingPreview,
    true
  );
  refreshShippingPreview();
  renderSavedAddresses();

  document.querySelectorAll('input[name="payment_method"]').forEach((r) => {
    r.addEventListener("change", () => {
      const ew = document.getElementById("co-ewallet-wrap");
      if (ew) ew.hidden = r.value !== "ewallet";
    });
  });

  const addrModal = document.getElementById("addr-modal");
  const openAddrModalBtn = document.getElementById("btn-open-addr-modal");
  const closeAddrModalBtn = document.getElementById("btn-close-addr-modal");
  let lastAddrTrigger = null;

  resetModalAddrForm("add");
  openAddrModalBtn?.addEventListener("click", () => {
    lastAddrTrigger = document.activeElement || openAddrModalBtn;
    resetModalAddrForm("add");
    renderSavedAddresses();
    if (addrModal) {
      addrModal.hidden = false;
      closeAddrModalBtn?.focus();
    }
  });
  const closeAddrModal = (restoreFocus = true) => {
    resetModalAddrForm("add");
    if (addrModal) addrModal.hidden = true;
    if (restoreFocus) {
      const target = (lastAddrTrigger && document.contains(lastAddrTrigger)) ? lastAddrTrigger : openAddrModalBtn;
      target?.focus();
    }
  };
  closeAddrModalBtn?.addEventListener("click", () => closeAddrModal(true));
  addrModal?.addEventListener("click", (e) => { if (e.target === addrModal) closeAddrModal(true); });
  document.addEventListener("keydown", (e) => {
    if (e.key !== "Escape" || !addrModal || addrModal.hidden) return;
    const confirmModal = document.getElementById("bm-confirm-modal");
    if (confirmModal && !confirmModal.hidden) return;
    e.preventDefault();
    closeAddrModal(true);
  });
  mCancelEditBtnEl?.addEventListener("click", () => resetModalAddrForm("add"));

  document.getElementById("addr-modal-form")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const editId = Number(mAddrIdEl?.value || 0);
    const payload = {
      recipient_name: mNameEl?.value || "",
      phone: mPhoneEl?.value || "",
      province: mProvEl?.value || "",
      district: mDistEl?.value || "",
      ward: mWardEl?.value || "",
      street_address: mStreetEl?.value || "",
      is_default: Boolean(mDefaultEl?.checked),
    };
    if (mSubmitBtnEl) mSubmitBtnEl.disabled = true;
    try {
      let res;
      if (editId > 0) {
        payload.address_id = editId;
        res = await window.BakeApp.postJson("order", "ajaxUpdateAddress", payload);
      } else {
        res = await window.BakeApp.postJson("order", "ajaxSaveAddress", payload);
      }
      const saved = res.data?.address || null;
      if (Array.isArray(res.data?.addresses)) {
        SAVED_ADDRESSES = res.data.addresses;
      }
      const curSelectedId = Number(selectedAddrIdEl?.value || 0);
      if (saved && (editId === 0 || curSelectedId === editId)) {
        applySavedAddress(saved);
      }
      resetModalAddrForm("add");
      renderSavedAddresses();
      if (editId === 0 && addrModal) {
        closeAddrModal(true);
      }
      window.BakeApp.showToast(res.message, "success");
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    } finally {
      if (mSubmitBtnEl) mSubmitBtnEl.disabled = false;
    }
  });

  const form = document.getElementById("checkout-form");
  if (form) {
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (isSubmitting) return;
      clearCheckoutError();

      if (nameEl && nameEl.value.trim().length < 2) {
        const msg = "Vui lòng nhập họ tên người nhận (ít nhất 2 ký tự).";
        showCheckoutError(msg, false);
        window.BakeApp.showToast(msg, "warning");
        nameEl.focus();
        return;
      }
      if (phoneEl && !phoneEl.value.trim()) {
        const msg = "Vui lòng nhập số điện thoại người nhận.";
        showCheckoutError(msg, false);
        window.BakeApp.showToast(msg, "warning");
        phoneEl.focus();
        return;
      }
      if (streetEl && streetEl.value.trim().length < 4) {
        const msg = "Vui lòng nhập số nhà, tên đường cụ thể (ít nhất 4 ký tự).";
        showCheckoutError(msg, false);
        window.BakeApp.showToast(msg, "warning");
        streetEl.focus();
        return;
      }
      if (termsEl && !termsEl.checked) {
        const msg = "Vui lòng tích đồng ý với Điều khoản đặt hàng & Chính sách bảo quản trước khi đặt hàng.";
        showCheckoutError(msg, false);
        window.BakeApp.showToast(msg, "warning");
        termsEl.focus();
        return;
      }
      if (shippingPreviewState !== "ready") {
        const msg = shippingPreviewState === "loading"
          ? "Hệ thống đang tính phí vận chuyển theo địa chỉ mới. Vui lòng chờ hoàn tất rồi xác nhận đặt hàng."
          : "Phí vận chuyển chưa được xác nhận hoặc khu vực hiện không hỗ trợ giao hàng. Vui lòng kiểm tra lại trước khi đặt đơn.";
        showCheckoutError(msg, false);
        window.BakeApp.showToast(msg, "warning");
        return;
      }

      const fd = new FormData(form);
      const payload = Object.fromEntries(fd.entries());
      payload.shipping_method = selectedShipMethod;
      payload.accept_terms = Boolean(termsEl && termsEl.checked);

      isSubmitting = true;
      syncPlaceOrderButton();

      try {
        const res = await fetch(window.BakeApp.apiUrl("order", "ajaxPlaceOrder"), {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "X-CSRF-Token": (window.BAKEMATE_PHP && window.BAKEMATE_PHP.csrfToken) || ""
          },
          body: JSON.stringify(payload)
        });

        let json = null;
        try {
          json = await res.json();
        } catch (_) {
          json = null;
        }

        if (res.ok && json && json.status === "success" && json.data && json.data.redirect_url) {
          window.location.href = json.data.redirect_url;
          return;
        }

        if (!json || res.status >= 500) {
          const uncertainMsg = (json && json.message)
            ? (json.message + " Nếu bạn đã gửi yêu cầu, hãy kiểm tra mục Đơn hàng của tôi trước khi đặt lại để tránh trùng đơn.")
            : "Mất phản hồi từ máy chủ sau khi gửi yêu cầu đặt hàng. Đơn hàng có thể đã được ghi nhận — vui lòng kiểm tra mục Đơn hàng của tôi trước khi đặt lại.";
          showCheckoutError(uncertainMsg, true);
          window.BakeApp.showToast(uncertainMsg, "error");
          isSubmitting = false;
          syncPlaceOrderButton();
          return;
        }

        const errMsg = json.message || "Không thể đặt hàng lúc này. Vui lòng kiểm tra lại thông tin.";
        showCheckoutError(errMsg, res.status === 409);
        window.BakeApp.showToast(errMsg, "error");
        isSubmitting = false;
        syncPlaceOrderButton();
      } catch (_) {
        const networkMsg = "Kết nối bị gián đoạn sau khi gửi yêu cầu đặt hàng. Hệ thống không tự gửi lại để tránh trùng đơn — vui lòng kiểm tra mục Đơn hàng của tôi trước khi đặt lại.";
        showCheckoutError(networkMsg, true);
        window.BakeApp.showToast(networkMsg, "error");
        isSubmitting = false;
        syncPlaceOrderButton();
      }
    });
  }
});
</script>
