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
      </div>
      <button type="button" id="btn-open-addr-modal" class="btn btn--outline-dark" style="white-space:nowrap;">
        Chọn / Thêm địa chỉ (<?= count($addresses ?? []) ?>)
      </button>
    </section>

    <form id="checkout-form" class="cart-layout">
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
          <div id="co-shipping-methods" style="display:flex;flex-direction:column;gap:10px;"></div>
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
              <input type="radio" name="payment_method" value="vietqr">
              <span>
                <strong>
                  Chuyển khoản ngân hàng (VietQR MB Bank)
                  <span class="pay-mode-pill <?= $bankLive ? 'is-live' : 'is-demo' ?>">
                    <?= $bankLive ? 'Đối soát tự động (Live)' : 'Chế độ kiểm thử / Đối soát thủ công' ?>
                  </span>
                </strong>
                <small>
                  <?= $bankLive
                    ? 'Hiển thị mã QR thanh toán và tự động đối soát giao dịch ngân hàng.'
                    : 'Hiển thị mã QR minh họa; trạng thái thanh toán được xác nhận thủ công bởi Nhân viên hoặc trong chế độ kiểm thử cục bộ.' ?>
                </small>
              </span>
            </label>
            <label class="payment-option">
              <input type="radio" name="payment_method" value="ewallet">
              <span>
                <strong>
                  Cổng thanh toán VNPAY
                  <span class="pay-mode-pill <?= $vnpayLive ? 'is-live' : 'is-demo' ?>">
                    <?= $vnpayLive ? 'Cổng thực đã cấu hình' : 'VNPay Sandbox (Chế độ Demo)' ?>
                  </span>
                </strong>
                <small>
                  <?= $vnpayLive
                    ? 'Chuyển sang cổng VNPAY và cập nhật trạng thái sau khi xác thực chữ ký trả về.'
                    : 'Chế độ giả lập VNPay Sandbox nội bộ phục vụ kiểm thử, không trừ tiền thật.' ?>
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

          <button type="submit" id="btn-place-order" class="btn btn--primary btn--checkout btn--full" style="margin-top:14px;">Xác nhận đặt hàng</button>
        </div>
      </aside>
    </form>
  <?php endif; ?>
</main>

<!-- Modal chọn nhanh địa chỉ đã lưu hoặc thêm địa chỉ mới -->
<div class="bm-modal-backdrop" id="addr-modal" hidden>
  <div class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="addr-modal-title" style="max-width:560px;">
    <div class="bm-modal__head">
      <h3 id="addr-modal-title">Chọn hoặc thêm địa chỉ nhận hàng</h3>
      <button type="button" class="bm-modal__close" id="btn-close-addr-modal" aria-label="Đóng">&times;</button>
    </div>
    <div class="bm-modal__body" style="display:grid;gap:16px;max-height:74vh;overflow-y:auto;">
      <div id="co-saved-addr-list-wrap"></div>

      <div style="border-top:1px dashed #e2cdb2;padding-top:14px;">
        <strong style="display:block;color:#70452b;margin-bottom:10px;font-size:14.5px;">+ Thêm địa chỉ nhận hàng mới</strong>
        <form id="addr-modal-form" style="display:grid;gap:10px;">
          <input type="text" id="m-name" class="form-input" placeholder="Họ và tên người nhận *" required>
          <input type="tel" id="m-phone" class="form-input" placeholder="Số điện thoại (09...) *" required>
          <select id="m-prov" class="form-input" required></select>
          <select id="m-dist" class="form-input" required></select>
          <select id="m-ward" class="form-input" required></select>
          <input type="text" id="m-street" class="form-input" placeholder="Số nhà, tên đường... *" required>
          <button type="submit" class="btn btn--primary">Lưu &amp; Áp dụng địa chỉ mới</button>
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

  function updateBannerMeta() {
    if (!bannerMetaEl || !provEl || !distEl || !wardEl) return;
    const nm = (nameEl?.value || "").trim();
    const ph = (phoneEl?.value || "").trim();
    const st = (streetEl?.value || "").trim();
    const prefix = nm ? (ph ? `${nm} (${ph}) — ` : `${nm} — `) : "";
    const parts = [st, wardEl.value, distEl.value, provEl.value].filter(Boolean);
    bannerMetaEl.textContent = prefix + parts.join(", ");
    if (zoneBadgeEl && provEl.value) zoneBadgeEl.textContent = provEl.value;
  }

  function fillCascade(pSel, dSel, wSel, defP, defD, defW, onSync) {
    if (!pSel || !dSel || !wSel) return;
    const provs = Object.keys(LOCATIONS);
    pSel.innerHTML = provs.map((p) => `<option value="${window.BakeApp.escapeHtml(p)}">${window.BakeApp.escapeHtml(p)}</option>`).join("");
    if (defP && LOCATIONS[defP]) pSel.value = defP;

    const updateDist = () => {
      const dists = Object.keys(LOCATIONS[pSel.value] || {});
      dSel.innerHTML = dists.map((d) => `<option value="${window.BakeApp.escapeHtml(d)}">${window.BakeApp.escapeHtml(d)}</option>`).join("");
      if (defD && dists.includes(defD)) dSel.value = defD;
      updateWard();
    };
    const updateWard = () => {
      const wards = ((LOCATIONS[pSel.value] || {})[dSel.value] || {}).wards || [];
      wSel.innerHTML = wards.map((w) => `<option value="${window.BakeApp.escapeHtml(w)}">${window.BakeApp.escapeHtml(w)}</option>`).join("");
      if (defW && wards.includes(defW)) wSel.value = defW;
    };
    if (!pSel.dataset.cascadeBound) {
      pSel.addEventListener("change", () => { if (selectedAddrIdEl) selectedAddrIdEl.value = ""; updateDist(); if (onSync) onSync(); });
      dSel.addEventListener("change", () => { if (selectedAddrIdEl) selectedAddrIdEl.value = ""; updateWard(); if (onSync) onSync(); });
      wSel.addEventListener("change", () => { if (selectedAddrIdEl) selectedAddrIdEl.value = ""; if (onSync) onSync(); });
      pSel.dataset.cascadeBound = "1";
    }
    updateDist();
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

  let selectedShipMethod = "fast";
  async function refreshShippingPreview() {
    updateBannerMeta();
    if (!provEl || !distEl) return;
    try {
      const url = window.BakeApp.apiUrl("order", "ajaxShippingPreview", {
        province: provEl.value,
        district: distEl.value,
        shipping_method: selectedShipMethod
      });
      const res = await fetch(url);
      const json = await res.json();
      const d = json.data || {};
      if (blockBox) {
        blockBox.hidden = !d.blocked;
        blockBox.textContent = d.reason || "";
      }
      if (placeBtn) placeBtn.disabled = Boolean(d.blocked);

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
    } catch (_) {}
  }

  function applySavedAddress(addr) {
    if (!addr) return;
    if (nameEl) nameEl.value = addr.recipient_name || "";
    if (phoneEl) phoneEl.value = addr.phone || "";
    if (streetEl) streetEl.value = addr.street_address || "";
    if (selectedAddrIdEl) selectedAddrIdEl.value = addr.id ? String(addr.id) : "";
    fillCascade(provEl, distEl, wardEl, addr.province, addr.district, addr.ward, refreshShippingPreview);
    refreshShippingPreview();
  }

  function renderSavedAddresses() {
    if (!savedAddrWrap) return;
    const esc = window.BakeApp.escapeHtml;
    if (!SAVED_ADDRESSES.length) {
      savedAddrWrap.innerHTML = `<p style="margin:0;font-size:13.5px;color:#7c5c46;">Chưa có địa chỉ đã lưu. Hãy thêm địa chỉ nhận hàng bên dưới.</p>`;
      return;
    }
    const curId = selectedAddrIdEl ? selectedAddrIdEl.value : "";
    savedAddrWrap.innerHTML = `
      <strong style="display:block;color:#70452b;margin-bottom:8px;font-size:14.5px;">Chọn nhanh từ sổ địa chỉ (${SAVED_ADDRESSES.length})</strong>
      <div style="display:grid;gap:8px;">
        ${SAVED_ADDRESSES.map((a, idx) => `
          <div class="profile-address-card ${String(a.id) === curId ? "is-default" : ""}" style="padding:12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
              <div>
                <strong style="color:#70452b;">${esc(a.recipient_name)}</strong>
                <span style="font-size:12.5px;color:#7c5c46;"> · ${esc(a.phone)}</span>
                ${Number(a.is_default) === 1 ? ' <span class="profile-address-badge">Mặc định</span>' : ""}
              </div>
              <button type="button" class="btn btn--primary btn--sm js-pick-saved-addr" data-idx="${idx}">Chọn địa chỉ này</button>
            </div>
            <p style="margin:6px 0 0;font-size:13px;color:#4a2d1b;">${esc([a.street_address, a.ward, a.district, a.province].filter(Boolean).join(", "))}</p>
          </div>
        `).join("")}
      </div>
    `;
    savedAddrWrap.querySelectorAll(".js-pick-saved-addr").forEach((b) => {
      b.addEventListener("click", () => {
        const idx = Number(b.dataset.idx);
        const picked = SAVED_ADDRESSES[idx];
        if (picked) {
          applySavedAddress(picked);
          if (addrModal) addrModal.hidden = true;
          window.BakeApp.showToast("Đã áp dụng địa chỉ nhận hàng đã lưu.", "success");
        }
      });
    });
  }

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
    refreshShippingPreview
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
  fillCascade(document.getElementById("m-prov"), document.getElementById("m-dist"), document.getElementById("m-ward"), "TP. Hồ Chí Minh", "Quận 3", "Phường Võ Thị Sáu");
  document.getElementById("btn-open-addr-modal")?.addEventListener("click", () => {
    renderSavedAddresses();
    if (addrModal) addrModal.hidden = false;
  });
  document.getElementById("btn-close-addr-modal")?.addEventListener("click", () => { if (addrModal) addrModal.hidden = true; });
  addrModal?.addEventListener("click", (e) => { if (e.target === addrModal) addrModal.hidden = true; });
  document.getElementById("addr-modal-form")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postJson("order", "ajaxSaveAddress", {
        recipient_name: document.getElementById("m-name").value,
        phone: document.getElementById("m-phone").value,
        province: document.getElementById("m-prov").value,
        district: document.getElementById("m-dist").value,
        ward: document.getElementById("m-ward").value,
        street_address: document.getElementById("m-street").value
      });
      const a = res.data.address;
      SAVED_ADDRESSES.forEach((x) => { x.is_default = 0; });
      SAVED_ADDRESSES.unshift(a);
      applySavedAddress(a);
      renderSavedAddresses();
      if (addrModal) addrModal.hidden = true;
      window.BakeApp.showToast(res.message, "success");
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });

  const form = document.getElementById("checkout-form");
  if (form) {
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      if (termsEl && !termsEl.checked) {
        window.BakeApp.showToast("Vui lòng tích đồng ý với Điều khoản đặt hàng & Chính sách bảo quản trước khi đặt hàng.", "warning");
        termsEl.focus();
        return;
      }
      const fd = new FormData(form);
      const payload = Object.fromEntries(fd.entries());
      payload.shipping_method = selectedShipMethod;
      payload.accept_terms = Boolean(termsEl && termsEl.checked);
      try {
        placeBtn.disabled = true;
        const res = await window.BakeApp.postJson("order", "ajaxPlaceOrder", payload);
        window.location.href = res.data.redirect_url;
      } catch (err) {
        placeBtn.disabled = false;
        window.BakeApp.showToast(err.message, "error");
      }
    });
  }
});
</script>
