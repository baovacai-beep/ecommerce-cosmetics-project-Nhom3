<?php
declare(strict_types=1);
$items = $summary['items'] ?? [];
$totalQtyCount = (int) ($summary['total_count'] ?? 0);
?>
<main class="page-container cart-page">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Giỏ hàng</li>
    </ul>
  </nav>

  <div class="cart-page__header">
    <div>
      <h1 class="cart-page__title">Giỏ hàng BakeMate của bạn</h1>
      <p class="cart-page__subtitle">Tick chọn từng sản phẩm lẻ hoặc chọn nguyên nhóm combo Recipe-to-Cart để đặt hàng nhanh chóng.</p>
    </div>
    <span class="cart-page__count-pill" id="cart-header-pill">
      <?= $totalQtyCount ?> sản phẩm · Đã chọn <?= (int) ($summary['selected_count'] ?? 0) ?>
    </span>
  </div>

  <div id="cart-root"></div>

  <?php if (!empty($crossSellProducts)): ?>
    <section class="related-products-section cart-cross-sell" style="margin-top:40px;" aria-labelledby="cart-cross-sell-heading">
      <div class="home-section-head">
        <div>
          <h2 class="home-section-head__title" id="cart-cross-sell-heading">Gợi ý mua thêm cho căn bếp của bạn</h2>
          <p class="home-section-head__sub">Thêm nhanh nguyên liệu &amp; dụng cụ thiết yếu để tối ưu phí giao hàng và đạt mức ưu đãi FREESHIP20.</p>
        </div>
        <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="home-section-head__link">Xem tất cả sản phẩm &rarr;</a>
      </div>
      <div class="product-grid" id="cart-cross-sell-grid">
        <?php foreach ($crossSellProducts as $p): ?>
          <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const root = document.getElementById("cart-root");
  const headerPill = document.getElementById("cart-header-pill");
  const catalogUrl = <?= json_encode(App::url('?c=product&a=catalog'), JSON_UNESCAPED_SLASHES) ?>;
  const recipesUrl = <?= json_encode(App::url('?c=recipe&a=index'), JSON_UNESCAPED_SLASHES) ?>;
  const checkoutUrl = <?= json_encode(App::url('?c=order&a=checkout'), JSON_UNESCAPED_SLASHES) ?>;
  const role = <?= json_encode(Rbac::currentRole()) ?>;
  const isGuest = role === "guest";
  const canCheckout = role === "customer" || role === "admin";
  const loginUrl = <?= json_encode(App::url('?c=auth&a=login&redirect=' . urlencode(App::url('?c=order&a=checkout'))), JSON_UNESCAPED_SLASHES) ?>;
  const detailBase = <?= json_encode(App::url('?c=product&a=detail&id='), JSON_UNESCAPED_SLASHES) ?>;

  root?.addEventListener("click", (event) => {
    const checkoutLink = event.target.closest(".btn--checkout");
    if (!checkoutLink || !isGuest) return;
    event.preventDefault();
    window.BakeApp.showToast("Bạn cần đăng nhập để tiếp tục", "warning");
    setTimeout(() => { window.location.href = loginUrl; }, 900);
  });

  let currentSummary = <?= json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  let couponFeedback = { text: "Hỗ trợ cộng dồn 1 mã giảm tiền hàng + 1 mã Freeship (CHAOBANMOI áp dụng cho đơn đầu tiên).", isError: false };

  function renderCartRow(it, groupKey) {
    const esc = window.BakeApp.escapeHtml;
    const fmt = window.BakeApp.formatPrice;
    const detailHref = detailBase + encodeURIComponent(it.product_id);
    const imgHref = window.BakeApp.assetUrl(it.image || "images/logo.jpg");
    const stockMax = Math.min(99, Math.max(1, Number(it.stock_qty || 99)));
    return `
      <div class="cart-item">
        <div class="cart-item__cell cart-item__product">
          <input type="checkbox" class="js-cart-item-check"
                 aria-label="Chọn ${esc(it.name)}"
                 data-product-id="${Number(it.product_id)}"
                 data-option-index="${Number(it.option_index)}"
                 data-group="${esc(groupKey)}"
                 ${it.is_selected ? "checked" : ""}>
          <a href="${esc(detailHref)}" class="cart-item__thumb-link">
            <img src="${esc(imgHref)}" alt="${esc(it.name)}" class="cart-item__img">
          </a>
          <div class="cart-item__meta">
            <a href="${esc(detailHref)}" class="cart-item__name">${esc(it.name)}</a>
            <span class="cart-item__category">
              Quy cách: ${esc(it.variant_label)}${it.is_perishable ? " · Tươi lạnh (Nội thành HCM)" : ""} · Kho: ${Number(it.stock_qty || 0)}
            </span>
          </div>
        </div>
        <div class="cart-item__cell cart-item__price">${fmt(it.unit_price)}</div>
        <div class="cart-item__cell cart-item__qty-cell">
          <div class="cart-qty-control">
            <button type="button" class="qty-btn js-cart-qty-minus"
                    aria-label="Giảm số lượng"
                    data-product-id="${Number(it.product_id)}"
                    data-option-index="${Number(it.option_index)}"
                    data-group="${esc(groupKey)}"
                    data-qty="${Number(it.quantity)}">&minus;</button>
            <input type="number" min="0" max="${stockMax}" value="${Number(it.quantity)}"
                   class="qty-input js-cart-qty-input"
                   aria-label="Số lượng ${esc(it.name)}"
                   data-product-id="${Number(it.product_id)}"
                   data-option-index="${Number(it.option_index)}"
                   data-group="${esc(groupKey)}">
            <button type="button" class="qty-btn js-cart-qty-plus"
                    aria-label="Tăng số lượng"
                    data-product-id="${Number(it.product_id)}"
                    data-option-index="${Number(it.option_index)}"
                    data-group="${esc(groupKey)}"
                    data-qty="${Number(it.quantity)}">+</button>
          </div>
        </div>
        <div class="cart-item__cell cart-item__subtotal"><strong>${fmt(it.line_total)}</strong></div>
        <div class="cart-item__cell">
          <button type="button" class="btn-remove-item js-cart-remove"
                  data-product-id="${Number(it.product_id)}"
                  data-option-index="${Number(it.option_index)}"
                  data-group="${esc(groupKey)}">Xóa</button>
        </div>
      </div>
    `;
  }

  function renderCart(summary) {
    currentSummary = summary || { items: [], retail_items: [], combo_groups: [], total_count: 0, selected_count: 0 };
    const esc = window.BakeApp.escapeHtml;
    const fmt = window.BakeApp.formatPrice;
    const items = currentSummary.items || [];
    const retailItems = currentSummary.retail_items || [];
    const comboGroups = currentSummary.combo_groups || [];
    const totalCount = Number(currentSummary.total_count || 0);
    const selectedCount = Number(currentSummary.selected_count || 0);
    const selectedLineCount = Number(currentSummary.selected_line_count || 0);

    window.BakeApp.updateBadges(totalCount, undefined);
    if (headerPill) {
      headerPill.textContent = `${totalCount} sản phẩm · Đã chọn ${selectedCount}`;
    }
    if (!root) return;

    if (!items.length) {
      root.innerHTML = `
        <section class="cart-empty">
          <span class="cart-empty__icon" aria-hidden="true">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>
              <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
            </svg>
          </span>
          <h2 class="cart-empty__title">Giỏ hàng BakeMate đang trống</h2>
          <p class="cart-empty__desc">Hãy khám phá nguyên liệu, dụng cụ làm bánh chất lượng hoặc chọn nhanh trọn bộ combo từ Thư viện công thức.</p>
          <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
            <a href="${esc(catalogUrl)}" class="btn btn--primary">Mua nguyên liệu</a>
            <a href="${esc(recipesUrl)}" class="btn btn--outline-dark">Chọn theo công thức</a>
          </div>
        </section>
      `;
      return;
    }

    let groupsHtml = "";
    if (retailItems.length) {
      groupsHtml += `
        <div class="cart-group--standalone">
          <div class="cart-group__header">
            <label class="cart-group__title-wrap" style="cursor:pointer;">
              <input type="checkbox" class="js-cart-group-check" data-group="" ${currentSummary.retail_all_selected ? "checked" : ""} aria-label="Chọn tất cả sản phẩm mua lẻ">
              <span class="cart-group__badge">Mua lẻ</span>
              <h3 class="cart-group__title">Nguyên liệu &amp; Dụng cụ chọn lẻ</h3>
            </label>
            <span class="cart-group__subtotal">${retailItems.length} dòng</span>
          </div>
          <div class="cart-group__items">
            ${retailItems.map((it) => renderCartRow(it, "")).join("")}
          </div>
        </div>
      `;
    }

    comboGroups.forEach((grp) => {
      const grpItems = grp.items || [];
      const grpSubtotal = grpItems.reduce((acc, g) => acc + Number(g.line_total || 0), 0);
      groupsHtml += `
        <div class="cart-group--recipe">
          <div class="cart-group__header">
            <label class="cart-group__title-wrap" style="cursor:pointer;">
              <input type="checkbox" class="js-cart-group-check" data-group="${esc(grp.recipe_group_id)}" ${grp.all_selected ? "checked" : ""} aria-label="Chọn cả combo ${esc(grp.title)}">
              <span class="cart-group__badge">Recipe-to-Cart</span>
              <h3 class="cart-group__title">${esc(grp.title)}</h3>
            </label>
            <div class="cart-group__meta">
              <span class="cart-group__subtotal">Tổng combo: <strong>${fmt(grpSubtotal)}</strong></span>
              <button type="button" class="btn-remove-combo js-remove-combo" data-group="${esc(grp.recipe_group_id)}">Xóa cả combo</button>
            </div>
          </div>
          <div class="cart-group__items">
            ${grpItems.map((it) => renderCartRow(it, grp.recipe_group_id)).join("")}
          </div>
        </div>
      `;
    });

    const couponDetails = currentSummary.coupon_details || {};
    const couponTags = Object.entries(couponDetails).map(([scope, cInfo]) => `
      <span class="cart-coupon-pill">
        ${esc(cInfo.code)}
        <button type="button" class="js-remove-coupon" data-scope="${esc(scope)}" aria-label="Gỡ mã ${esc(cInfo.code)}">&times;</button>
      </span>
    `).join("");

    const rejectedMap = currentSummary.coupon_rejected || {};
    const rejectedAlerts = Object.values(rejectedMap).map((msg) => `
      <p style="margin:6px 0 0;font-size:12px;color:#b91c1c;font-weight:600;">${esc(msg)}</p>
    `).join("");

    root.innerHTML = `
      <div class="cart-layout">
        <section class="cart-items-panel">
          <div class="cart-panel__head">
            <h2 class="cart-panel__title">Danh sách sản phẩm</h2>
            <span class="cart-page__count-pill">Đã chọn ${selectedCount} sản phẩm</span>
          </div>

          <div class="cart-select-toolbar">
            <label style="display:inline-flex;align-items:center;gap:8px;font-weight:700;color:var(--primary-color);cursor:pointer;">
              <input type="checkbox" id="cart-select-all" ${currentSummary.all_selected ? "checked" : ""}>
              <span>Chọn tất cả (${items.length} dòng)</span>
            </label>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <button type="button" class="btn btn--outline-dark btn--sm" id="btn-cart-remove-selected" ${selectedLineCount === 0 ? "disabled" : ""}>
                Xóa món đã chọn (${selectedLineCount})
              </button>
              <button type="button" class="btn-clear-cart" id="btn-cart-clear-all">Xóa tất cả</button>
            </div>
          </div>

          <div class="cart-grid-head" aria-hidden="true">
            <span>Sản phẩm</span>
            <span>Đơn giá</span>
            <span>Số lượng</span>
            <span>Thành tiền</span>
            <span>Thao tác</span>
          </div>

          <div class="cart-groups-list">${groupsHtml}</div>

          <div class="cart-panel__footer">
            <a href="${esc(catalogUrl)}" class="btn btn--outline-dark">&larr; Mua thêm nguyên liệu</a>
            <a href="${esc(recipesUrl)}" class="btn btn--outline-dark">Xem thêm công thức</a>
          </div>
        </section>

        <aside class="cart-summary-panel">
          <div class="cart-summary-card" style="position:sticky;top:24px;">
            <h2 class="cart-summary-card__title">Tóm tắt đơn hàng</h2>

            <div class="cart-coupon">
              <p class="cart-coupon__label">Mã ưu đãi BakeMate (cộng dồn 2 mã)</p>
              ${canCheckout ? `
              <form id="cart-coupon-form" class="cart-coupon__row">
                <input type="text" id="cart-coupon-input" class="form-input cart-coupon__input" placeholder="Nhập CHAOBANMOI hoặc FREESHIP20">
                <button type="submit" class="btn btn--primary cart-coupon__btn">Áp dụng</button>
              </form>
              <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                <button type="button" class="price-preset-btn js-cart-quick-voucher" data-code="CHAOBANMOI" style="font-size:11.5px;padding:4px 10px;">+ CHAOBANMOI (Đơn đầu -10%)</button>
                <button type="button" class="price-preset-btn js-cart-quick-voucher" data-code="FREESHIP20" style="font-size:11.5px;padding:4px 10px;">+ FREESHIP20 (Từ 200K)</button>
              </div>
              <p id="cart-coupon-msg" style="font-size:12.5px;margin:8px 0 0;color:${couponFeedback.isError ? "#b91c1c" : "var(--accent-sub)"};">${esc(couponFeedback.text)}</p>
              ${rejectedAlerts}
              ${couponTags ? `<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;">${couponTags}</div>` : ""}
              ` : isGuest
                ? `<p class="cart-coupon__notice">Bạn cần đăng nhập để áp dụng mã ưu đãi. <a href="${esc(loginUrl)}">Đăng nhập và tiếp tục Checkout</a></p>`
                : `<p class="cart-coupon__notice">Tài khoản nhân viên không sử dụng mã ưu đãi để đặt hàng.</p>`}
            </div>

            <div class="cart-summary-row">
              <span>Tạm tính (món đã chọn)</span>
              <strong>${fmt(currentSummary.selected_subtotal)}</strong>
            </div>
            <div class="cart-summary-row">
              <span>Phí vận chuyển tạm tính</span>
              <strong>${fmt(currentSummary.shipping_fee)}</strong>
            </div>
            ${Number(currentSummary.discount_product || 0) > 0 ? `
              <div class="cart-summary-row cart-summary-row--discount">
                <span>Giảm giá đơn hàng</span>
                <strong>&minus;${fmt(currentSummary.discount_product)}</strong>
              </div>` : ""}
            ${Number(currentSummary.discount_shipping || 0) > 0 ? `
              <div class="cart-summary-row cart-summary-row--discount">
                <span>Giảm phí vận chuyển</span>
                <strong>&minus;${fmt(currentSummary.discount_shipping)}</strong>
              </div>` : ""}
            <div class="cart-summary-row cart-summary-row--total">
              <span>Tổng dự kiến</span>
              <strong id="cart-total-amount">${fmt(currentSummary.total_amount)}</strong>
            </div>
            <p style="font-size:12px;color:#7c5c46;margin:6px 0 0;line-height:1.5;">
              Phí giao hàng cuối cùng được tính theo khu vực (biểu cước nội bộ cố định) ở bước Thanh toán.
            </p>

            <div style="margin-top:16px;display:grid;gap:10px;">
              ${selectedCount > 0
                ? (canCheckout || isGuest
                  ? `<a href="${esc(checkoutUrl)}" class="btn btn--primary btn--checkout btn--full">Tiến hành thanh toán (${selectedCount} món)</a>`
                  : `<button type="button" class="btn btn--primary btn--checkout btn--full" disabled>Tài khoản nhân viên không thể đặt hàng</button>`)
                : `<button type="button" class="btn btn--primary btn--checkout btn--full" disabled>Tick chọn ít nhất 1 món để thanh toán</button>`}
              <a href="${esc(catalogUrl)}" class="btn btn--outline-dark btn--full">Tiếp tục mua sắm</a>
            </div>
          </div>
        </aside>
      </div>
    `;
  }

  async function updateQty(pid, opt, grp, newQty) {
    if (newQty <= 0) {
      const ok = await window.BakeApp.showConfirm("Bạn có muốn xóa sản phẩm này khỏi giỏ hàng?", "Xóa sản phẩm");
      if (!ok) { renderCart(currentSummary); return; }
    }
    try {
      const res = await window.BakeApp.postJson("order", "ajaxCartUpdate", { product_id: pid, option_index: opt, recipe_group_id: grp, quantity: newQty });
      renderCart(res.data.summary);
      if (res.message) window.BakeApp.showToast(res.message, "info");
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
      renderCart(currentSummary);
    }
  }

  async function applyCouponCode(code) {
    if (!canCheckout) return;
    try {
      const res = await window.BakeApp.postJson("order", "ajaxApplyCoupon", { code });
      couponFeedback = { text: res.message || "Đã áp dụng mã ưu đãi.", isError: false };
      renderCart(res.data.summary);
      window.BakeApp.showToast(res.message, "success");
    } catch (err) {
      couponFeedback = { text: err.message, isError: true };
      const msgEl = document.getElementById("cart-coupon-msg");
      if (msgEl) { msgEl.textContent = err.message; msgEl.style.color = "#b91c1c"; }
      window.BakeApp.showToast(err.message, "error");
    }
  }

  // Event delegation cho toàn bộ tương tác trong giỏ (không reload trang)
  root?.addEventListener("click", async (e) => {
    const minus = e.target.closest(".js-cart-qty-minus");
    if (minus) {
      await updateQty(Number(minus.dataset.productId), Number(minus.dataset.optionIndex), minus.dataset.group || "", Number(minus.dataset.qty) - 1);
      return;
    }
    const plus = e.target.closest(".js-cart-qty-plus");
    if (plus) {
      await updateQty(Number(plus.dataset.productId), Number(plus.dataset.optionIndex), plus.dataset.group || "", Number(plus.dataset.qty) + 1);
      return;
    }
    const rem = e.target.closest(".js-cart-remove");
    if (rem) {
      const ok = await window.BakeApp.showConfirm("Xác nhận bỏ sản phẩm này khỏi giỏ hàng?", "Xóa sản phẩm");
      if (!ok) return;
      try {
        const res = await window.BakeApp.postJson("order", "ajaxCartRemove", { product_id: Number(rem.dataset.productId), option_index: Number(rem.dataset.optionIndex), recipe_group_id: rem.dataset.group || "" });
        renderCart(res.data.summary);
        window.BakeApp.showToast(res.message, "success");
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
      return;
    }
    const remCombo = e.target.closest(".js-remove-combo");
    if (remCombo) {
      const ok = await window.BakeApp.showConfirm("Xóa toàn bộ sản phẩm trong combo công thức này?", "Xóa combo");
      if (!ok) return;
      try {
        const res = await window.BakeApp.postJson("order", "ajaxCartRemoveCombo", { recipe_group_id: remCombo.dataset.group || "" });
        renderCart(res.data.summary);
        window.BakeApp.showToast(res.message, "success");
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
      return;
    }
    if (e.target.closest("#btn-cart-remove-selected")) {
      const ok = await window.BakeApp.showConfirm("Bạn chắc chắn muốn xóa tất cả các sản phẩm đang được tick chọn?", "Xóa món đã chọn");
      if (!ok) return;
      try {
        const res = await window.BakeApp.postJson("order", "ajaxCartRemoveSelected", {});
        renderCart(res.data.summary);
        window.BakeApp.showToast(res.message, "success");
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
      return;
    }
    if (e.target.closest("#btn-cart-clear-all")) {
      const ok = await window.BakeApp.showConfirm("Bạn chắc chắn muốn xóa toàn bộ sản phẩm khỏi giỏ hàng?", "Xóa toàn bộ giỏ hàng");
      if (!ok) return;
      try {
        const res = await window.BakeApp.postJson("order", "ajaxCartClear", {});
        renderCart(res.data.summary);
        window.BakeApp.showToast(res.message, "success");
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
      return;
    }
    const qv = e.target.closest(".js-cart-quick-voucher");
    if (qv) {
      const code = qv.dataset.code || "";
      const inp = document.getElementById("cart-coupon-input");
      if (inp) inp.value = code;
      await applyCouponCode(code);
      return;
    }
    const remC = e.target.closest(".js-remove-coupon");
    if (remC) {
      try {
        const res = await window.BakeApp.postJson("order", "ajaxRemoveCoupon", { scope: remC.dataset.scope || "all" });
        couponFeedback = { text: "Đã gỡ mã ưu đãi.", isError: false };
        renderCart(res.data.summary);
        window.BakeApp.showToast(res.message, "info");
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
    }
  });

  root?.addEventListener("change", async (e) => {
    if (e.target && e.target.id === "cart-select-all") {
      try {
        const res = await window.BakeApp.postJson("order", "ajaxCartSelect", { targets: ["ALL"], selected: e.target.checked });
        renderCart(res.data.summary);
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
      return;
    }
    const grpCb = e.target.closest(".js-cart-group-check");
    if (grpCb) {
      try {
        const res = await window.BakeApp.postJson("order", "ajaxCartSelectGroup", { recipe_group_id: grpCb.dataset.group || "", selected: grpCb.checked });
        renderCart(res.data.summary);
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
      return;
    }
    const itemCb = e.target.closest(".js-cart-item-check");
    if (itemCb) {
      try {
        const res = await window.BakeApp.postJson("order", "ajaxCartSelect", {
          targets: [{ product_id: Number(itemCb.dataset.productId), option_index: Number(itemCb.dataset.optionIndex), recipe_group_id: itemCb.dataset.group || "" }],
          selected: itemCb.checked
        });
        renderCart(res.data.summary);
      } catch (err) { window.BakeApp.showToast(err.message, "error"); }
      return;
    }
    const qtyInp = e.target.closest(".js-cart-qty-input");
    if (qtyInp) {
      await updateQty(Number(qtyInp.dataset.productId), Number(qtyInp.dataset.optionIndex), qtyInp.dataset.group || "", parseInt(qtyInp.value, 10) || 0);
    }
  });

  root?.addEventListener("submit", async (e) => {
    if (e.target && e.target.id === "cart-coupon-form") {
      e.preventDefault();
      const inp = document.getElementById("cart-coupon-input");
      await applyCouponCode((inp ? inp.value : "").trim());
    }
  });

  // Cập nhật ngay giỏ hàng nếu người dùng thêm nhanh từ mục Gợi ý mua thêm
  document.getElementById("cart-cross-sell-grid")?.addEventListener("click", (e) => {
    if (e.target.closest(".js-quick-add-cart")) {
      window.setTimeout(() => { window.location.reload(); }, 450);
    }
  });

  renderCart(currentSummary);
});
</script>
