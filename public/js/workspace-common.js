/* BakeMate · Tiện ích dùng chung cho không gian làm việc Admin & Staff */
(function () {
  "use strict";

  const app = window.BakeApp || {};
  const esc = app.escapeHtml || ((value) => String(value ?? "").replace(/[&<>"']/g, (character) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
  })[character]));
  const fmtMoney = app.formatPrice || ((v) => Number(v || 0).toLocaleString("vi-VN") + " ₫");
  const assetUrl = app.assetUrl || ((p) => String(p || "images/logo.jpg"));

  const ORDER_STATUS = {
    pending: { label: "Chờ xác nhận", color: "amber" },
    preparing: { label: "Đang chuẩn bị", color: "blue" },
    shipping: { label: "Đang giao hàng", color: "blue" },
    completed: { label: "Hoàn tất", color: "green" },
    cancelled: { label: "Đã hủy", color: "red" },
  };

  const PAYMENT_STATUS = {
    paid: { label: "Đã thanh toán", color: "green" },
    pending_verify: { label: "Chờ đối soát", color: "amber" },
    unpaid: { label: "Chưa thanh toán", color: "gray" },
  };

  const PAYMENT_METHOD = {
    cod: "Tiền mặt (COD)",
    vietqr: "Chuyển khoản VietQR",
    ewallet: "Ví điện tử",
  };

  const CONTACT_STATUS = {
    new: { label: "Mới tiếp nhận", color: "amber" },
    in_progress: { label: "Đang xử lý", color: "blue" },
    resolved: { label: "Đã xử lý", color: "green" },
  };

  const CANCEL_STATUS = {
    pending: { label: "Chờ duyệt", color: "amber" },
    approved: { label: "Đã duyệt hủy", color: "green" },
    rejected: { label: "Đã từ chối", color: "red" },
  };

  const STATUS_TRANSITIONS = {
    pending: ["preparing", "cancelled"],
    preparing: ["shipping", "cancelled"],
    shipping: ["completed"],
    completed: [],
    cancelled: [],
  };

  function badge(text, color) {
    const c = color || "gray";
    return `<span class="bm-badge bm-badge--${esc(c)}">${esc(text)}</span>`;
  }

  function stockBadge(qty, stockStatus) {
    if (stockStatus === "coming_soon") {
      return badge("Sắp mở bán", "blue");
    }
    const n = Number(qty || 0);
    if (n <= 0 || stockStatus === "out_of_stock") {
      return badge(`Hết hàng (${Math.max(0, n)})`, "red");
    }
    if (n <= 10) {
      return badge(`Sắp hết (${n})`, "amber");
    }
    return badge(`Còn hàng (${n})`, "green");
  }

  function formatDateTime(raw) {
    if (!raw) return "—";
    const s = String(raw).replace("T", " ");
    const d = new Date(s.replace(/-/g, "/"));
    if (Number.isNaN(d.getTime())) return esc(raw);
    const pad = (n) => String(n).padStart(2, "0");
    return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
  }

  function setButtonLoading(btn, isLoading, loadingText) {
    if (!btn) return;
    if (isLoading) {
      if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.textContent = loadingText || "Đang xử lý...";
    } else {
      btn.disabled = false;
      if (btn.dataset.origHtml) {
        btn.innerHTML = btn.dataset.origHtml;
      }
    }
  }

  function markFormDirty(form, dirty) {
    if (!form) return;
    form.dataset.bmDirty = dirty ? "1" : "0";
  }

  function attachDirtyTracking(form) {
    if (!form || form.dataset.bmDirtyBound) return;
    form.dataset.bmDirtyBound = "1";
    form.addEventListener("input", () => markFormDirty(form, true));
    form.addEventListener("change", () => markFormDirty(form, true));
  }

  const modalOpenerMap = new WeakMap();
  const FOCUSABLE_SELECTOR = [
    'a[href]:not([tabindex="-1"])',
    'button:not([disabled]):not([tabindex="-1"])',
    'input:not([disabled]):not([type="hidden"]):not([tabindex="-1"])',
    'select:not([disabled]):not([tabindex="-1"])',
    'textarea:not([disabled]):not([tabindex="-1"])',
    '[tabindex]:not([tabindex="-1"])',
  ].join(", ");

  function getFocusableInside(container) {
    if (!container) return [];
    return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
      (node) => !node.closest("[hidden]") && node.offsetParent !== null
    );
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return null;
    if (document.activeElement instanceof HTMLElement && !el.contains(document.activeElement)) {
      modalOpenerMap.set(el, document.activeElement);
    }
    el.hidden = false;
    document.documentElement.classList.add("bm-ws-modal-open");
    const dialog = el.querySelector('[role="dialog"]') || el;
    const scrollArea = dialog.querySelector(".bm-ws-modal__body");
    if (scrollArea) {
      scrollArea.tabIndex = 0;
      scrollArea.scrollTop = 0;
    }
    if (dialog && !dialog.hasAttribute("tabindex")) {
      dialog.setAttribute("tabindex", "-1");
    }
    window.requestAnimationFrame(() => {
      if (el.hidden) return;
      const focusables = getFocusableInside(dialog);
      const firstInput = focusables.find((n) => n.matches("input, select, textarea"));
      const target = firstInput || scrollArea || focusables[0] || dialog;
      if (target && typeof target.focus === "function") {
        target.focus({ preventScroll: true });
      }
    });
    return el;
  }

  async function closeModal(id, force) {
    const el = document.getElementById(id);
    if (!el || el.hidden) return true;
    const confirmation = document.getElementById("bm-confirm-modal");
    if (!force && (el.querySelector('form[aria-busy="true"]') || confirmation?.hidden === false)) return false;
    const dirtyForm = el.querySelector('form[data-bm-dirty="1"]');
    if (!force && dirtyForm) {
      const ok = app.showConfirm
        ? await app.showConfirm("Biểu mẫu có thay đổi chưa lưu. Bạn chắc chắn muốn đóng?", "Cảnh báo chưa lưu")
        : window.confirm("Biểu mẫu có thay đổi chưa lưu. Bạn chắc chắn muốn đóng?");
      if (!ok) {
        return false;
      }
      markFormDirty(dirtyForm, false);
    }
    el.hidden = true;
    const anyOpen = document.querySelector(".bm-ws-modal-backdrop:not([hidden])");
    if (!anyOpen) document.documentElement.classList.remove("bm-ws-modal-open");
    const opener = modalOpenerMap.get(el);
    modalOpenerMap.delete(el);
    if (opener?.isConnected && (!anyOpen || anyOpen.contains(opener))) {
      opener.focus({ preventScroll: true });
    }
    return true;
  }

  function bindModalCloseButtons() {
    document.querySelectorAll(".bm-ws-modal-backdrop").forEach((backdrop) => {
      if (backdrop.dataset.bmBound) return;
      backdrop.dataset.bmBound = "1";
      backdrop.addEventListener("click", (e) => {
        if (e.target === backdrop) {
          closeModal(backdrop.id, false);
        }
      });
      backdrop.querySelectorAll(".js-ws-modal-close").forEach((btn) => {
        btn.addEventListener("click", () => closeModal(backdrop.id, false));
      });
    });
    if (document.body.dataset.bmModalKeysBound) return;
    document.body.dataset.bmModalKeysBound = "1";
    document.addEventListener("keydown", (e) => {
      const confirmation = document.getElementById("bm-confirm-modal");
      if (confirmation && confirmation.hidden === false) return;
      const openModals = Array.from(document.querySelectorAll(".bm-ws-modal-backdrop:not([hidden])"));
      const top = openModals[openModals.length - 1];
      if (!top) return;

      if (e.key === "Escape") {
        e.preventDefault();
        closeModal(top.id, false);
        return;
      }
      if (e.key === "Tab") {
        const dialog = top.querySelector('[role="dialog"]') || top;
        const focusables = getFocusableInside(dialog);
        if (!focusables.length) {
          e.preventDefault();
          dialog.focus({ preventScroll: true });
          return;
        }
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey) {
          if (document.activeElement === first || !dialog.contains(document.activeElement)) {
            e.preventDefault();
            last.focus();
          }
        } else if (document.activeElement === last || !dialog.contains(document.activeElement)) {
          e.preventDefault();
          first.focus();
        }
      }
    });
  }

  function initSidebarCollapse(workspaceId, storageKey) {
    const root = document.getElementById(workspaceId);
    const btn = document.getElementById("bm-sidebar-toggle");
    if (!root || !btn) return;
    try {
      if (window.sessionStorage && window.sessionStorage.getItem(storageKey) === "1") {
        root.classList.add("is-sidebar-collapsed");
      }
    } catch (_) {}
    btn.addEventListener("click", () => {
      root.classList.toggle("is-sidebar-collapsed");
      try {
        if (window.sessionStorage) {
          window.sessionStorage.setItem(storageKey, root.classList.contains("is-sidebar-collapsed") ? "1" : "0");
        }
      } catch (_) {}
    });
  }

  /**
   * Phân trang danh sách các hàng đã qua bộ lọc
   */
  function paginateItems(matchedRows, allRows, state, pagerEl, perPage) {
    const size = perPage || 12;
    const total = matchedRows.length;
    const totalPages = Math.max(1, Math.ceil(total / size));
    state.page = Math.max(1, Math.min(totalPages, state.page || 1));

    const start = (state.page - 1) * size;
    const end = start + size;
    const visibleSet = new Set(matchedRows.slice(start, end));

    allRows.forEach((row) => {
      row.hidden = !visibleSet.has(row);
    });

    if (!pagerEl) return;
    if (total === 0) {
      pagerEl.innerHTML = "";
      return;
    }

    const fromIdx = start + 1;
    const toIdx = Math.min(total, end);
    let btnsHtml = `<button type="button" class="bm-page-btn" data-page="${state.page - 1}" ${state.page <= 1 ? "disabled" : ""}>‹ Trước</button>`;
    const startPage = Math.max(1, state.page - 2);
    const endPage = Math.min(totalPages, startPage + 4);
    for (let p = startPage; p <= endPage; p++) {
      btnsHtml += `<button type="button" class="bm-page-btn ${p === state.page ? "is-active" : ""}" data-page="${p}">${p}</button>`;
    }
    btnsHtml += `<button type="button" class="bm-page-btn" data-page="${state.page + 1}" ${state.page >= totalPages ? "disabled" : ""}>Sau ›</button>`;

    pagerEl.innerHTML = `<span>Hiển thị ${fromIdx}–${toIdx} / ${total} mục</span><div class="bm-pagination-btns">${btnsHtml}</div>`;
  }

  /**
   * Render nội dung chi tiết đơn hàng (dùng chung Admin & Staff)
   */
  function renderOrderDetailHtml(order) {
    const st = ORDER_STATUS[order.status] || { label: order.status, color: "gray" };
    const ps = PAYMENT_STATUS[order.payment_status] || { label: order.payment_status, color: "gray" };
    const pm = PAYMENT_METHOD[order.payment_method] || order.payment_method || "—";
    const pmFull = order.ewallet_provider ? `${pm} (${order.ewallet_provider})` : pm;

    let payNote = "";
    if (order.status === "cancelled" && order.payment_status === "paid") {
      payNote = `<div style="margin-top:6px;font-size:12px;color:#b45309;">Đơn đã hủy sau khi thanh toán — cần đối soát hoàn tiền riêng ngoài hệ thống trước khi xác nhận hoàn tiền.</div>`;
    }

    const items = Array.isArray(order.items) ? order.items : [];
    const retailItems = [];
    const comboMap = new Map();
    items.forEach((it) => {
      const rg = (it.recipe_group_id || "").trim();
      if (!rg) {
        retailItems.push(it);
      } else {
        if (!comboMap.has(rg)) {
          comboMap.set(rg, { title: it.recipe_title || `Combo ${rg}`, items: [] });
        }
        comboMap.get(rg).items.push(it);
      }
    });

    const renderItemRow = (it) => `
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <img src="${esc(assetUrl(it.image || "images/logo.jpg"))}" alt="" style="width:36px;height:36px;border-radius:6px;object-fit:cover;border:1px solid #eadbc6;">
            <div>
              <strong>${esc(it.product_name)}</strong>
              <div style="font-size:12px;color:#8c6f5a;">${esc(it.variant_label)}</div>
            </div>
          </div>
        </td>
        <td>${fmtMoney(it.unit_price)}</td>
        <td>&times; ${Number(it.quantity || 0)}</td>
        <td style="text-align:right;font-weight:700;">${fmtMoney(it.line_total)}</td>
      </tr>`;

    let itemsHtml = "";
    if (comboMap.size > 0) {
      comboMap.forEach((grp) => {
        itemsHtml += `
          <tr style="background:#fff8ed;">
            <td colspan="4" style="font-weight:700;color:#70452b;">Combo công thức: ${esc(grp.title)}</td>
          </tr>
          ${grp.items.map(renderItemRow).join("")}
        `;
      });
    }
    if (retailItems.length > 0) {
      if (comboMap.size > 0) {
        itemsHtml += `<tr style="background:#faf6f0;"><td colspan="4" style="font-weight:700;color:#5d402c;">Sản phẩm mua lẻ</td></tr>`;
      }
      itemsHtml += retailItems.map(renderItemRow).join("");
    }

    const logs = Array.isArray(order.status_logs) ? order.status_logs : [];
    const txs = Array.isArray(order.payment_transactions) ? order.payment_transactions : [];

    return `
      <div class="bm-detail-grid">
        <div class="bm-detail-box">
          <h4>Thông tin đơn hàng</h4>
          <div>Mã đơn: <strong>#${esc(order.order_code)}</strong></div>
          <div>Ngày đặt: <strong>${formatDateTime(order.created_at)}</strong></div>
          <div>Trạng thái: ${badge(st.label, st.color)}</div>
          <div>Vận chuyển: <strong>${esc(order.shipping_method_label || order.shipping_method || "—")}</strong></div>
        </div>
        <div class="bm-detail-box">
          <h4>Thông tin người nhận</h4>
          <div>Họ tên: <strong>${esc(order.customer_name)}</strong></div>
          <div>Số điện thoại: <strong>${esc(order.customer_phone)}</strong></div>
          ${order.customer_email ? `<div>Email: ${esc(order.customer_email)}</div>` : ""}
          <div>Địa chỉ: ${esc([order.street_address, order.ward, order.district, order.province].filter(Boolean).join(", "))}</div>
          ${order.note ? `<div style="margin-top:4px;color:#70452b;">Ghi chú: <em>${esc(order.note)}</em></div>` : ""}
        </div>
        <div class="bm-detail-box">
          <h4>Thanh toán &amp; Chi phí</h4>
          <div>Phương thức: <strong>${esc(pmFull)}</strong></div>
          <div>Trạng thái TT: ${badge(ps.label, ps.color)}</div>
          ${payNote}
          <hr style="border:0;border-top:1px dashed #eadbc6;margin:8px 0;">
          <div style="display:flex;justify-content:space-between;"><span>Tiền hàng:</span><strong>${fmtMoney(order.subtotal)}</strong></div>
          <div style="display:flex;justify-content:space-between;"><span>Giảm tiền hàng${order.product_coupon_code ? ` (${esc(order.product_coupon_code)})` : ""}:</span><span>-${fmtMoney(order.discount_product)}</span></div>
          <div style="display:flex;justify-content:space-between;"><span>Phí vận chuyển:</span><span>${fmtMoney(order.shipping_fee)}</span></div>
          ${Number(order.discount_shipping || 0) > 0 ? `<div style="display:flex;justify-content:space-between;"><span>Giảm vận chuyển${order.shipping_coupon_code ? ` (${esc(order.shipping_coupon_code)})` : ""}:</span><span>-${fmtMoney(order.discount_shipping)}</span></div>` : ""}
          <div style="display:flex;justify-content:space-between;font-size:15px;color:#70452b;margin-top:4px;"><strong>Tổng thanh toán:</strong><strong>${fmtMoney(order.total_amount)}</strong></div>
        </div>
      </div>

      <div class="bm-table-scroll">
        <table>
          <thead><tr><th>Sản phẩm / Biến thể</th><th>Đơn giá</th><th>SL</th><th style="text-align:right;">Thành tiền</th></tr></thead>
          <tbody>${itemsHtml || `<tr><td colspan="4" class="bm-empty-state">Không có dữ liệu sản phẩm.</td></tr>`}</tbody>
        </table>
      </div>

      ${txs.length ? `
        <div class="bm-detail-box">
          <h4>Giao dịch thanh toán ghi nhận</h4>
          ${txs.map((t) => `<div>• <strong>${esc(t.external_tx_id)}</strong> (${esc(t.gateway)}) — ${fmtMoney(t.amount)} · ${formatDateTime(t.paid_at || t.created_at)}</div>`).join("")}
        </div>` : ""}

      ${order.cancel_request ? `
        <div class="bm-detail-box" style="border-color:#fde68a;background:#fffbeb;">
          <h4>Yêu cầu hủy đơn từ khách hàng</h4>
          <div>Trạng thái yêu cầu: ${badge((CANCEL_STATUS[order.cancel_request.status] || { label: order.cancel_request.status }).label, (CANCEL_STATUS[order.cancel_request.status] || {}).color)}</div>
          <div>Lý do khách gửi: <strong>${esc(order.cancel_request.reason)}</strong></div>
          ${order.cancel_request.admin_note ? `<div>Phản hồi quản trị: ${esc(order.cancel_request.admin_note)}</div>` : ""}
        </div>` : ""}

      <div class="bm-detail-box">
        <h4>Lịch sử xử lý</h4>
        ${logs.length
          ? logs.map((lg) => {
              const fromLbl = lg.from_status ? (ORDER_STATUS[lg.from_status]?.label || lg.from_status) : "—";
              const toLbl = ORDER_STATUS[lg.to_status]?.label || lg.to_status;
              return `<div style="padding:4px 0;border-bottom:1px dashed #f2e8da;">
                <strong>${formatDateTime(lg.created_at)}</strong> · ${esc(lg.actor_name || "Hệ thống")} · ${esc(fromLbl)} → <strong>${esc(toLbl)}</strong>
                ${lg.note ? `<div style="font-size:12px;color:#8c6f5a;">${esc(lg.note)}</div>` : ""}
              </div>`;
            }).join("")
          : `<div style="color:#8c6f5a;">Đơn hàng được tạo lúc ${formatDateTime(order.created_at)}. Chưa có nhật ký chuyển trạng thái bổ sung.</div>`}
      </div>
    `;
  }

  window.BakeWorkspace = {
    ORDER_STATUS,
    PAYMENT_STATUS,
    PAYMENT_METHOD,
    CONTACT_STATUS,
    CANCEL_STATUS,
    STATUS_TRANSITIONS,
    badge,
    stockBadge,
    formatDateTime,
    setButtonLoading,
    markFormDirty,
    attachDirtyTracking,
    openModal,
    closeModal,
    bindModalCloseButtons,
    initSidebarCollapse,
    paginateItems,
    renderOrderDetailHtml,
    escapeHtml: esc,
  };
})();
