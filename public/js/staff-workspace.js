/* BakeMate · Logic giao diện Bàn làm việc Nhân viên (Staff) */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    const app = window.BakeApp;
    const ws = window.BakeWorkspace;
    if (!app || !ws) return;

    const root = document.getElementById("bm-staff-workspace");
    const userRole = (root?.dataset.userRole || "staff").toLowerCase();
    const isStaffOnlyRole = userRole === "staff";

    ws.initSidebarCollapse("bm-staff-workspace", "bm_staff_sidebar_collapsed");
    ws.bindModalCloseButtons();

    const breadcrumbCur = document.getElementById("bm-staff-breadcrumb-cur");
    const validTabs = new Set(["overview", "orders", "stock", "contacts"]);

    function setFieldError(inputEl, errorId, message) {
      const errEl = document.getElementById(errorId);
      if (inputEl) inputEl.classList.toggle("is-invalid", Boolean(message));
      if (errEl) {
        errEl.textContent = message || "";
        errEl.hidden = !message;
      }
    }

    function clearFormErrors(pairs) {
      pairs.forEach(([inputId, errorId]) => {
        setFieldError(document.getElementById(inputId), errorId, "");
      });
    }

    function switchStaffPanel(key, updateHash) {
      const targetKey = validTabs.has(key) ? key : "overview";
      document.querySelectorAll(".js-staff-tab-btn").forEach((btn) => {
        const active = btn.dataset.tab === targetKey;
        btn.classList.toggle("is-active", active);
        btn.setAttribute("aria-current", active ? "page" : "false");
        if (active && breadcrumbCur) {
          breadcrumbCur.textContent = btn.dataset.title || "Tổng quan";
        }
      });
      document.querySelectorAll(".js-staff-panel").forEach((panel) => {
        panel.hidden = panel.dataset.panel !== targetKey;
      });
      if (updateHash !== false && window.history?.replaceState) {
        window.history.replaceState(null, "", `#${targetKey}`);
      }
      document.querySelector(".bm-workspace-content")?.scrollTo({ top: 0 });
    }

    const initialHash = window.location.hash.replace(/^#/, "");
    if (validTabs.has(initialHash)) {
      switchStaffPanel(initialHash, false);
    }

    window.addEventListener("hashchange", () => {
      const nextHash = window.location.hash.replace(/^#/, "");
      if (validTabs.has(nextHash)) {
        switchStaffPanel(nextHash, false);
      }
    });

    document.querySelector(".js-staff-brand-home")?.addEventListener("click", (e) => {
      e.preventDefault();
      switchStaffPanel("overview");
    });

    document.querySelectorAll(".js-staff-tab-btn").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (btn.dataset.tab) switchStaffPanel(btn.dataset.tab);
      });
    });

    function setNavCount(id, count) {
      const el = document.getElementById(id);
      if (!el) return;
      const n = Math.max(0, Number(count || 0));
      el.textContent = String(n);
      el.hidden = n <= 0;
    }

    function applyStaffStats(stats) {
      if (!stats) return;
      const pending = Math.max(0, Number(stats.pending_orders || 0));
      const preparing = Math.max(0, Number(stats.preparing_orders || 0));
      const lowStock = Math.max(0, Number(stats.low_stock_variants || 0));
      const newContacts = Math.max(0, Number(stats.new_contacts || 0));

      const kPending = document.getElementById("staff-kpi-pending");
      const kPreparing = document.getElementById("staff-kpi-preparing");
      const kLow = document.getElementById("staff-kpi-low-stock");
      const kContacts = document.getElementById("staff-kpi-new-contacts");

      if (kPending) kPending.textContent = String(pending);
      if (kPreparing) kPreparing.textContent = String(preparing);
      document.getElementById("staff-kpi-awaiting-dispatch").textContent = String(stats.awaiting_dispatch_qty || 0);
      if (kLow) kLow.textContent = String(lowStock);
      if (kContacts) kContacts.textContent = String(newContacts);

      setNavCount("staff-nav-pending-orders", pending);
      setNavCount("staff-nav-low-stock", lowStock);
      setNavCount("staff-nav-new-contacts", newContacts);
    }

    function renderOverviewOrders(items) {
      const wrap = document.getElementById("staff-overview-orders-wrap");
      if (!wrap || !Array.isArray(items)) return;
      if (items.length === 0) {
        wrap.innerHTML = '<div class="bm-empty-state">Hiện không có đơn hàng chờ xác nhận hoặc đang chuẩn bị.</div>';
        return;
      }
      wrap.innerHTML = `
        <div class="bm-table-scroll">
          <table>
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Trạng thái</th><th style="text-align:right;">Thao tác</th></tr></thead>
            <tbody>
              ${items.slice(0, 8).map((po) => {
                const st = ws.ORDER_STATUS[po.status] || { label: po.status, color: "gray" };
                return `
                  <tr>
                    <td><button type="button" class="btn btn--outline btn--sm js-staff-order-detail" data-order-id="${Number(po.id)}">#${ws.escapeHtml(po.order_code)}</button></td>
                    <td><strong>${ws.escapeHtml(po.customer_name)}</strong><div style="font-size:12px;color:#8c6f5a;">${ws.escapeHtml(po.customer_phone)}</div></td>
                    <td>${ws.badge(st.label, st.color)}</td>
                    <td style="text-align:right;"><button type="button" class="btn btn--primary btn--sm js-staff-order-detail" data-order-id="${Number(po.id)}">Chi tiết</button></td>
                  </tr>`;
              }).join("")}
            </tbody>
          </table>
        </div>`;
    }

    function renderOverviewLowStockFromItems(items) {
      const wrap = document.getElementById("staff-overview-low-stock-wrap");
      if (!wrap) return;
      if (!Array.isArray(items) || items.length === 0) {
        wrap.innerHTML = '<div class="bm-empty-state">Không có biến thể nào còn từ 1 đến 10 sản phẩm.</div>';
        return;
      }
      wrap.innerHTML = `
        <div class="bm-table-scroll">
          <table>
            <thead><tr><th>Sản phẩm &amp; Quy cách</th><th>Tồn</th><th style="text-align:right;">Cập nhật</th></tr></thead>
            <tbody>
              ${items.slice(0, 8).map((lv) => {
                const qty = Number(lv.stock_qty ?? lv.stock ?? 0);
                return `
                  <tr>
                    <td>
                      <strong>${ws.escapeHtml(lv.product_name ?? lv.name ?? "")}</strong>
                      <div style="font-size:12px;color:#8c6f5a;">${ws.escapeHtml(lv.sku_display ?? lv.sku ?? "")} · ${ws.escapeHtml(lv.short_label ?? lv.variant ?? "")}</div>
                    </td>
                    <td><span class="bm-badge bm-badge--${qty <= 0 ? "red" : "amber"}">${qty}</span></td>
                    <td style="text-align:right;">
                      <button type="button" class="btn btn--outline btn--sm js-staff-open-stock"
                        data-product-id="${Number(lv.product_id ?? lv.pid ?? 0)}"
                        data-option-index="${Number(lv.option_index ?? lv.opt ?? 0)}"
                        data-name="${ws.escapeHtml(lv.product_name ?? lv.name ?? "")}"
                        data-variant="${ws.escapeHtml(lv.short_label ?? lv.variant ?? "")}"
                        data-sku="${ws.escapeHtml(lv.sku_display ?? lv.sku ?? "")}"
                        data-stock="${qty}">Nhập kho</button>
                    </td>
                  </tr>`;
              }).join("")}
            </tbody>
          </table>
        </div>`;
    }

    // Điều hướng nhanh từ Dashboard KPI / card (đặt lại bộ lọc khác để khớp đúng KPI)
    document.querySelectorAll(".js-staff-goto").forEach((btn) => {
      btn.addEventListener("click", () => {
        const target = btn.dataset.target || "overview";
        switchStaffPanel(target);
        if (target === "orders" && btn.dataset.orderStatus !== undefined) {
          const searchEl = document.getElementById("staff-order-search");
          const payEl = document.getElementById("staff-order-pay");
          const stEl = document.getElementById("staff-order-status");
          if (searchEl) searchEl.value = "";
          if (payEl) payEl.value = "";
          if (stEl) stEl.value = btn.dataset.orderStatus;
          filterOrders(true);
        }
        if (target === "stock" && btn.dataset.stockLevel !== undefined) {
          const searchEl = document.getElementById("staff-stock-search");
          const catEl = document.getElementById("staff-stock-category");
          const lvlEl = document.getElementById("staff-stock-level");
          if (searchEl) searchEl.value = "";
          if (catEl) catEl.value = "";
          if (lvlEl) lvlEl.value = btn.dataset.stockLevel;
          filterStock(true);
        }
        if (target === "contacts" && btn.dataset.contactStatus !== undefined) {
          const searchEl = document.getElementById("staff-contact-search");
          const stEl = document.getElementById("staff-contact-status");
          if (searchEl) searchEl.value = "";
          if (stEl) stEl.value = btn.dataset.contactStatus;
          filterContacts(true);
        }
      });
    });

    // 1. Bộ lọc + phân trang Đơn hàng
    const orderState = { page: 1 };
    const orderPager = document.getElementById("staff-orders-pager");
    const orderEmpty = document.getElementById("staff-orders-empty");
    const orderResetBtn = document.getElementById("staff-orders-reset");

    function filterOrders(resetPage) {
      const orderRows = [...document.querySelectorAll(".js-staff-order-row")];
      if (resetPage) orderState.page = 1;
      const q = (document.getElementById("staff-order-search")?.value || "").trim().toLocaleLowerCase("vi");
      const st = document.getElementById("staff-order-status")?.value || "";
      const pay = document.getElementById("staff-order-pay")?.value || "";
      if (orderResetBtn) orderResetBtn.hidden = !(q || st || pay);
      const matched = orderRows.filter((row) => {
        const okQ = !q || (row.dataset.search || "").includes(q);
        const okSt = !st || row.dataset.status === st;
        const okPay = !pay || row.dataset.pay === pay;
        return okQ && okSt && okPay;
      });
      if (orderEmpty) orderEmpty.hidden = matched.length > 0;
      ws.paginateItems(matched, orderRows, orderState, orderPager, 12);
    }

    orderResetBtn?.addEventListener("click", () => {
      const s = document.getElementById("staff-order-search");
      const st = document.getElementById("staff-order-status");
      const p = document.getElementById("staff-order-pay");
      if (s) s.value = "";
      if (st) st.value = "";
      if (p) p.value = "";
      filterOrders(true);
    });

    orderPager?.addEventListener("click", (e) => {
      const btn = e.target.closest(".bm-page-btn");
      if (!btn || btn.disabled) return;
      orderState.page = Number(btn.dataset.page || 1);
      filterOrders(false);
    });
    ["staff-order-search", "staff-order-status", "staff-order-pay"].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener("input", () => filterOrders(true));
        el.addEventListener("change", () => filterOrders(true));
      }
    });
    filterOrders(true);

    function renderOrderRowState(row, nextStatus, nextPayStatus, canManualConfirm) {
      if (!row) return;
      const orderId = Number(row.dataset.orderId || 0);
      const orderCode = row.dataset.code || "";
      const method = row.dataset.method || "cod";
      const amount = row.dataset.amount || "";
      const hasPendingCancel = row.dataset.pendingCancel === "1";

      row.dataset.status = nextStatus;
      row.dataset.pay = nextPayStatus;

      const payCell = row.querySelector(".js-staff-order-pay-cell");
      if (payCell) {
        const pmLabel = ws.PAYMENT_METHOD[method] || method.toUpperCase();
        const pInfo = ws.PAYMENT_STATUS[nextPayStatus] || { label: nextPayStatus, color: "gray" };
        payCell.innerHTML = `<div style="font-size:12px;color:#6f5440;margin-bottom:3px;">${ws.escapeHtml(pmLabel)}</div>${ws.badge(pInfo.label, pInfo.color)}`;
      }

      const statusCell = row.querySelector(".js-staff-order-status-cell");
      if (statusCell) {
        let nextList = Array.isArray(ws.STATUS_TRANSITIONS[nextStatus]) ? [...ws.STATUS_TRANSITIONS[nextStatus]] : [];
        if (isStaffOnlyRole && hasPendingCancel) {
          nextList = nextList.filter((s) => s !== "cancelled");
        }
        const curInfo = ws.ORDER_STATUS[nextStatus] || { label: nextStatus, color: "gray" };
        const pendingNoteHtml = hasPendingCancel && nextStatus !== "cancelled"
          ? '<div class="bm-cancel-pending-note">Có yêu cầu hủy từ khách · Chờ Quản trị viên duyệt</div>'
          : "";
        if (nextList.length === 0) {
          statusCell.innerHTML = `${ws.badge(curInfo.label, curInfo.color)}${pendingNoteHtml}`;
        } else {
          const opts = [nextStatus, ...nextList].map((code, idx) => {
            const lbl = ws.ORDER_STATUS[code]?.label || code;
            return `<option value="${ws.escapeHtml(code)}"${idx === 0 ? " selected" : ""}>${ws.escapeHtml(lbl)}</option>`;
          }).join("");
          statusCell.innerHTML = `
            <select class="form-input js-staff-order-status" data-order-id="${orderId}" data-code="${ws.escapeHtml(orderCode)}" aria-label="Cập nhật trạng thái đơn #${ws.escapeHtml(orderCode)}" style="min-height:34px;padding:4px 8px;">${opts}</select>
            ${pendingNoteHtml}`;
        }
      }

      const actionsCell = row.querySelector(".js-staff-order-actions-cell");
      if (actionsCell) {
        const verifyBtnHtml = canManualConfirm
          ? `<button type="button" class="btn btn--accent btn--sm js-staff-verify-pay" data-order-id="${orderId}" data-code="${ws.escapeHtml(orderCode)}" data-method="${ws.escapeHtml(method)}" data-amount="${ws.escapeHtml(amount)}">Xác nhận đã thu</button>`
          : "";
        actionsCell.innerHTML = `
          <div class="bm-actions-cell">
            ${verifyBtnHtml}
            <button type="button" class="btn btn--outline btn--sm js-staff-order-detail" data-order-id="${orderId}">Chi tiết</button>
          </div>`;
      }
    }

    function syncVariantStocksFromServer(variantStocks) {
      if (!Array.isArray(variantStocks)) return;
      variantStocks.forEach((item) => {
        const pid = Number(item.product_id || 0);
        const optIdx = Number(item.option_index || 0);
        const qty = Number(item.stock_qty || 0);
        const prodStatus = item.stock_status || "in_stock";
        const row = document.querySelector(`.js-staff-stock-row[data-product-id="${pid}"][data-option-index="${optIdx}"]`);
        if (row) {
          row.dataset.level = qty <= 0 ? "out" : (qty <= 10 ? "low" : "in");
          row.dataset.stockStatus = prodStatus;
          const cell = row.querySelector(".js-stock-badge-cell");
          if (cell) cell.innerHTML = ws.stockBadge(qty, prodStatus);
          const editBtn = row.querySelector(".js-staff-open-stock");
          if (editBtn) editBtn.dataset.stock = String(qty);
        }
      });
      filterStock(false);
    }

    // Chuyển trạng thái đơn hàng (delegated, chống bấm đúp, đồng bộ KPI & hoàn kho)
    document.addEventListener("change", async (e) => {
      const sel = e.target.closest(".js-staff-order-status");
      if (!sel || sel.disabled) return;
      const nextStatus = sel.value;
      const previousStatus = sel.options[0]?.value || "";
      if (nextStatus === previousStatus) return;

      const orderId = Number(sel.dataset.orderId || 0);
      const orderCode = sel.dataset.code || "";
      const row = sel.closest(".js-staff-order-row");

      if (nextStatus === "cancelled") {
        const ok = await app.showConfirm(
          `Bạn chắc chắn muốn hủy trực tiếp đơn #${orderCode} và hoàn tồn kho? Đơn đã thanh toán cần đối soát hoàn tiền riêng.`,
          "Xác nhận hủy đơn"
        );
        if (!ok) {
          sel.value = previousStatus;
          return;
        }
      }

      sel.disabled = true;
      try {
        const res = await app.postJson("staff", "ajaxUpdateOrderStatus", {
          order_id: orderId,
          status: nextStatus,
        });
        const data = res.data || {};
        renderOrderRowState(
          row,
          data.status || nextStatus,
          data.payment_status || row?.dataset.pay || "unpaid",
          Boolean(data.can_manual_confirm)
        );
        if (data.stats) applyStaffStats(data.stats);
        if (data.pending_orders) renderOverviewOrders(data.pending_orders);
        if (data.variant_stocks) syncVariantStocksFromServer(data.variant_stocks);
        if (data.low_stock) renderOverviewLowStockFromItems(data.low_stock);
        filterOrders(false);
        app.showToast(res.message, "success");
      } catch (err) {
        sel.value = previousStatus;
        sel.disabled = false;
        app.showToast(err.message, "error");
      }
    });

    // Xác nhận đã thu tiền (hỏi xác nhận TRƯỚC khi chuyển nút sang trạng thái Đang lưu)
    document.addEventListener("click", async (e) => {
      const btn = e.target.closest(".js-staff-verify-pay");
      if (!btn || btn.disabled) return;
      const amount = btn.dataset.amount || "";
      const code = btn.dataset.code || "";
      const method = btn.dataset.method || "cod";
      const message = method === "vietqr"
        ? `Xác nhận đã đối chiếu sao kê và nhận đủ ${amount} cho đơn #${code}?`
        : `Xác nhận đã thu đủ ${amount} tiền COD cho đơn #${code}?`;

      const ok = await app.showConfirm(message, "Xác nhận thanh toán");
      if (!ok) return;

      ws.setButtonLoading(btn, true, "Đang lưu...");
      try {
        const res = await app.postJson("staff", "ajaxVerifyPayment", {
          order_id: Number(btn.dataset.orderId),
        });
        const data = res.data || {};
        const row = btn.closest(".js-staff-order-row");
        renderOrderRowState(row, row?.dataset.status || "shipping", "paid", false);
        if (data.stats) applyStaffStats(data.stats);
        filterOrders(false);
        app.showToast(res.message, "success");
      } catch (err) {
        ws.setButtonLoading(btn, false);
        app.showToast(err.message, "error");
      }
    });

    // Xem chi tiết đơn hàng (delegated — hoạt động cho cả bảng Tổng quan và bảng Đơn hàng)
    document.addEventListener("click", async (e) => {
      const btn = e.target.closest(".js-staff-order-detail");
      if (!btn) return;
      const oid = Number(btn.dataset.orderId);
      const body = document.getElementById("staff-order-modal-body");
      const title = document.getElementById("staff-order-modal-title");
      if (title) title.textContent = "Chi tiết đơn hàng";
      if (body) body.innerHTML = '<div class="bm-empty-state">Đang tải chi tiết đơn hàng...</div>';
      ws.openModal("staff-order-modal");
      try {
        const res = await app.getJson("staff", "ajaxOrderDetail", { order_id: oid });
        const order = res.data?.order;
        if (!order) throw new Error("Không tìm thấy đơn hàng.");
        if (title) title.textContent = `Chi tiết đơn hàng #${order.order_code}`;
        if (body) body.innerHTML = ws.renderOrderDetailHtml(order);
      } catch (err) {
        if (body) body.innerHTML = `<div class="bm-empty-state" style="color:#b91c1c;">${ws.escapeHtml(err.message)}</div>`;
      }
    });

    // 2. Bộ lọc + phân trang Tồn kho biến thể (không giới hạn 12 sản phẩm)
    const stockState = { page: 1 };
    const expandedStock = new Set();
    const stockPager = document.getElementById("staff-stock-pager");
    const stockEmpty = document.getElementById("staff-stock-empty");
    const stockResetBtn = document.getElementById("staff-stock-reset");

    function filterStock(resetPage) {
      if (resetPage) stockState.page = 1;
      const q = (document.getElementById("staff-stock-search")?.value || "").trim().toLocaleLowerCase("vi");
      const cat = document.getElementById("staff-stock-category")?.value || "";
      const lvl = document.getElementById("staff-stock-level")?.value || "";
      if (stockResetBtn) stockResetBtn.hidden = !(q || cat || lvl);
      const groups = [...document.querySelectorAll(".js-staff-stock-group")];
      const variants = [...document.querySelectorAll(".js-staff-stock-row")];
      const byProduct = new Map();
      variants.forEach((row) => {
        const id = row.dataset.productId;
        if (!byProduct.has(id)) byProduct.set(id, []);
        byProduct.get(id).push(row);
      });
      const matched = new Set(variants.filter((row) => {
        const okQ = !q || (row.dataset.search || "").includes(q);
        const okCat = !cat || row.dataset.category === cat;
        const okLvl = !lvl || row.dataset.level === lvl;
        return okQ && okCat && okLvl;
      }));
      const matchedProducts = new Set([...matched].map((row) => row.dataset.productId));
      const matchedGroups = groups.filter((row) => matchedProducts.has(row.dataset.productId));
      if (resetPage && (q || lvl)) {
        matchedProducts.forEach((id) => expandedStock.add(id));
      }
      if (stockEmpty) stockEmpty.hidden = matchedGroups.length > 0;
      ws.paginateItems(matchedGroups, groups, stockState, stockPager, 12);
      groups.forEach((group) => {
        const id = group.dataset.productId;
        const children = byProduct.get(id) || [];
        const expanded = !group.hidden && expandedStock.has(id);
        group.querySelector(".js-staff-expand-stock").setAttribute("aria-expanded", String(expanded));
        group.querySelector(".js-staff-group-total").textContent = String(children.reduce((total, row) =>
          total + Number(row.querySelector(".js-staff-open-stock").dataset.stock), 0));
        children.forEach((row) => { row.hidden = !expanded || !matched.has(row); });
      });
    }

    document.getElementById("staff-stock-tbody").addEventListener("click", (event) => {
      const group = event.target.closest(".js-staff-expand-stock")?.closest(".js-staff-stock-group");
      if (!group) return;
      const id = group.dataset.productId;
      if (expandedStock.has(id)) expandedStock.delete(id);
      else expandedStock.add(id);
      filterStock(false);
    });

    stockResetBtn?.addEventListener("click", () => {
      const s = document.getElementById("staff-stock-search");
      const c = document.getElementById("staff-stock-category");
      const l = document.getElementById("staff-stock-level");
      if (s) s.value = "";
      if (c) c.value = "";
      if (l) l.value = "";
      filterStock(true);
    });

    stockPager?.addEventListener("click", (e) => {
      const btn = e.target.closest(".bm-page-btn");
      if (!btn || btn.disabled) return;
      stockState.page = Number(btn.dataset.page || 1);
      filterStock(false);
    });
    ["staff-stock-search", "staff-stock-category", "staff-stock-level"].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener("input", () => filterStock(true));
        el.addEventListener("change", () => filterStock(true));
      }
    });
    filterStock(true);

    // Modal lịch sử điều chỉnh tồn kho biến thể
    document.addEventListener("click", async (e) => {
      const btn = e.target.closest(".js-staff-stock-history");
      if (!btn) return;
      const pid = Number(btn.dataset.productId || 0);
      const optIdx = Number(btn.dataset.optionIndex || 0);
      const prodName = btn.dataset.name || "Biến thể";
      const variantLabel = btn.dataset.variant || "";
      const sku = btn.dataset.sku || "";
      const titleEl = document.getElementById("staff-stock-history-title");
      const bodyEl = document.getElementById("staff-stock-history-body");

      if (titleEl) titleEl.textContent = `Lịch sử tồn kho · ${prodName} (${variantLabel})`;
      if (bodyEl) bodyEl.innerHTML = '<div class="bm-empty-state">Đang tải lịch sử điều chỉnh tồn kho...</div>';
      ws.openModal("staff-stock-history-modal");

      try {
        const res = await app.getJson("staff", "ajaxStockHistory", {
          product_id: pid,
          option_index: optIdx,
        });
        const history = res.data?.history;
        if (history === null) {
          if (bodyEl) bodyEl.innerHTML = '<div class="bm-empty-state">Cơ sở dữ liệu hiện chưa bật bảng lưu lịch sử điều chỉnh tồn kho.</div>';
          return;
        }
        if (!Array.isArray(history) || history.length === 0) {
          if (bodyEl) {
            bodyEl.innerHTML = `
              <div class="bm-detail-box">Sản phẩm: <strong>${ws.escapeHtml(prodName)}</strong> · SKU: <code>${ws.escapeHtml(sku)}</code> · Quy cách: <strong>${ws.escapeHtml(variantLabel)}</strong></div>
              <div class="bm-empty-state">Chưa có bản ghi điều chỉnh tồn kho nào cho biến thể này.</div>`;
          }
          return;
        }
        if (bodyEl) {
          bodyEl.innerHTML = `
            <div class="bm-detail-box">Sản phẩm: <strong>${ws.escapeHtml(prodName)}</strong> · SKU: <code>${ws.escapeHtml(sku)}</code> · Quy cách: <strong>${ws.escapeHtml(variantLabel)}</strong></div>
            <div class="bm-table-scroll">
              <table>
                <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Thay đổi</th><th>Ghi chú</th></tr></thead>
                <tbody>
                  ${history.map((h) => {
                    const oldQ = Number(h.old_qty || 0);
                    const newQ = Number(h.new_qty || 0);
                    const diff = newQ - oldQ;
                    const diffBadge = diff > 0
                      ? ws.badge(`+${diff}`, "green")
                      : (diff < 0 ? ws.badge(String(diff), "red") : ws.badge("0", "gray"));
                    return `
                      <tr>
                        <td>${ws.formatDateTime(h.created_at)}</td>
                        <td>${ws.escapeHtml(h.adjusted_by_name || "Hệ thống")}</td>
                        <td><strong>${oldQ} → ${newQ}</strong> ${diffBadge}</td>
                        <td>${ws.escapeHtml(h.note || "—")}</td>
                      </tr>`;
                  }).join("")}
                </tbody>
              </table>
            </div>`;
        }
      } catch (err) {
        if (bodyEl) bodyEl.innerHTML = `<div class="bm-empty-state" style="color:#b91c1c;">${ws.escapeHtml(err.message)}</div>`;
      }
    });

    // Modal cập nhật tồn kho đúng biến thể
    const stockForm = document.getElementById("staff-stock-form");
    const oldQtyEl = document.getElementById("ss-old-qty");
    const newQtyEl = document.getElementById("ss-new-qty");
    const deltaWrapEl = document.getElementById("ss-delta-wrap");
    const deltaQtyEl = document.getElementById("ss-delta-qty");
    const deltaLabelEl = document.getElementById("ss-delta-label");
    const noteEl = document.getElementById("ss-note");
    const diffPreviewEl = document.getElementById("ss-diff-preview");
    let stockAdjustMode = "set";

    function syncStockDiffPreview() {
      const oldV = Number(oldQtyEl?.textContent || 0);
      const raw = newQtyEl?.value ?? "";
      const newV = raw === "" ? oldV : Number(raw);
      if (diffPreviewEl) {
        if (Number.isNaN(newV)) {
          diffPreviewEl.textContent = `${oldV} → ?`;
        } else {
          const delta = newV - oldV;
          const deltaTxt = delta > 0 ? ` (+${delta})` : (delta < 0 ? ` (${delta})` : " (không đổi)");
          diffPreviewEl.textContent = `${oldV} → ${newV}${deltaTxt}`;
        }
      }
    }

    function setStockAdjustMode(mode) {
      stockAdjustMode = mode;
      document.querySelectorAll(".js-ss-mode-btn").forEach((b) => {
        const active = b.dataset.mode === mode;
        b.classList.toggle("is-active", active);
        b.classList.toggle("btn--primary", active);
        b.classList.toggle("btn--outline", !active);
      });
      if (deltaWrapEl) deltaWrapEl.hidden = mode === "set";
      if (deltaLabelEl) deltaLabelEl.textContent = mode === "add" ? "Số lượng nhập thêm (+)" : "Số lượng xuất / giảm (−)";
      if (deltaQtyEl) deltaQtyEl.value = "";
      if (newQtyEl) {
        newQtyEl.readOnly = mode !== "set";
        if (mode !== "set") newQtyEl.value = String(Number(oldQtyEl?.textContent || 0));
      }
      setFieldError(newQtyEl, "ss-new-qty-error", "");
      syncStockDiffPreview();
    }

    document.getElementById("ss-mode-group")?.addEventListener("click", (e) => {
      const btn = e.target.closest(".js-ss-mode-btn");
      if (!btn) return;
      setStockAdjustMode(btn.dataset.mode || "set");
      if (stockAdjustMode !== "set") deltaQtyEl?.focus();
    });

    deltaQtyEl?.addEventListener("input", () => {
      const oldV = Number(oldQtyEl?.textContent || 0);
      const rawD = (deltaQtyEl.value || "").trim();
      const d = Number(rawD);
      if (rawD === "" || !/^\d+$/.test(rawD) || d <= 0) {
        if (newQtyEl) newQtyEl.value = String(oldV);
        setFieldError(newQtyEl, "ss-new-qty-error", "");
        syncStockDiffPreview();
        return;
      }
      const next = stockAdjustMode === "add" ? oldV + d : oldV - d;
      if (next < 0) {
        if (newQtyEl) newQtyEl.value = String(next);
        setFieldError(newQtyEl, "ss-new-qty-error", "Không thể giảm tồn kho xuống số âm.");
      } else {
        if (newQtyEl) newQtyEl.value = String(next);
        setFieldError(newQtyEl, "ss-new-qty-error", "");
      }
      syncStockDiffPreview();
    });

    newQtyEl?.addEventListener("input", () => {
      syncStockDiffPreview();
      setFieldError(newQtyEl, "ss-new-qty-error", "");
    });
    noteEl?.addEventListener("input", () => {
      setFieldError(noteEl, "ss-note-error", "");
    });
    ws.attachDirtyTracking(stockForm);

    document.addEventListener("click", (e) => {
      const btn = e.target.closest(".js-staff-open-stock");
      if (!btn || !stockForm) return;
      stockForm.reset();
      clearFormErrors([
        ["ss-new-qty", "ss-new-qty-error"],
        ["ss-note", "ss-note-error"],
      ]);
      document.getElementById("ss-product-id").value = btn.dataset.productId || "0";
      document.getElementById("ss-option-index").value = btn.dataset.optionIndex || "0";
      document.getElementById("ss-prod-name").textContent = btn.dataset.name || "—";
      document.getElementById("ss-variant-label").textContent = btn.dataset.variant || "—";
      document.getElementById("ss-sku").textContent = btn.dataset.sku || "—";
      if (oldQtyEl) oldQtyEl.textContent = btn.dataset.stock || "0";
      if (newQtyEl) newQtyEl.value = btn.dataset.stock || "0";
      setStockAdjustMode("set");
      syncStockDiffPreview();
      ws.markFormDirty(stockForm, false);
      ws.openModal("staff-stock-modal");
    });

    stockForm?.addEventListener("submit", async (e) => {
      e.preventDefault();
      clearFormErrors([
        ["ss-new-qty", "ss-new-qty-error"],
        ["ss-note", "ss-note-error"],
      ]);
      const pid = Number(document.getElementById("ss-product-id")?.value || 0);
      const optIdx = Number(document.getElementById("ss-option-index")?.value || 0);
      const rawQty = (newQtyEl?.value ?? "").trim();
      const qty = Number(rawQty);
      const note = (noteEl?.value || "").trim();

      let valid = true;
      if (rawQty === "" || !/^\d+$/.test(rawQty) || !Number.isInteger(qty) || qty < 0 || qty > 4294967295) {
        setFieldError(newQtyEl, "ss-new-qty-error", "Số lượng tồn kho phải là số nguyên không âm (0 – 4.294.967.295).");
        newQtyEl?.focus();
        valid = false;
      }
      if (note.length > 500) {
        setFieldError(noteEl, "ss-note-error", "Ghi chú điều chỉnh không được vượt quá 500 ký tự.");
        if (valid) noteEl?.focus();
        valid = false;
      }
      if (!valid) return;

      const submitBtn = document.getElementById("ss-submit-btn");
      if (!submitBtn || submitBtn.disabled) return;
      ws.setButtonLoading(submitBtn, true, "Đang cập nhật...");
      stockForm.setAttribute("aria-busy", "true");
      try {
        const res = await app.postJson("staff", "ajaxUpdateStock", {
          product_id: pid,
          option_index: optIdx,
          stock_qty: qty,
          expected_qty: Number(oldQtyEl?.textContent || 0),
          note,
        });
        ws.markFormDirty(stockForm, false);
        await ws.closeModal("staff-stock-modal", true);
        app.showToast(res.message, "success");

        const data = res.data || {};
        const row = document.querySelector(`.js-staff-stock-row[data-product-id="${pid}"][data-option-index="${optIdx}"]`);
        if (row) {
          row.dataset.level = qty <= 0 ? "out" : (qty <= 10 ? "low" : "in");
          row.dataset.stockStatus = data.product_stock_status || row.dataset.stockStatus || "in_stock";
          const cell = row.querySelector(".js-stock-badge-cell");
          if (cell) cell.innerHTML = ws.stockBadge(qty, data.product_stock_status);
          const editBtn = row.querySelector(".js-staff-open-stock");
          if (editBtn) editBtn.dataset.stock = String(qty);
        }
        document.querySelectorAll(`.js-staff-open-stock[data-product-id="${pid}"][data-option-index="${optIdx}"]`).forEach((b) => {
          b.dataset.stock = String(qty);
        });
        if (data.stats) applyStaffStats(data.stats);
        if (data.low_stock) {
          renderOverviewLowStockFromItems(data.low_stock);
        }
        filterStock(false);
      } catch (err) {
        setFieldError(newQtyEl, "ss-new-qty-error", err.message);
        app.showToast(err.message, "error");
      } finally {
        stockForm.removeAttribute("aria-busy");
        ws.setButtonLoading(submitBtn, false);
      }
    });

    // 3. Bộ lọc + phân trang Hỗ trợ khách hàng
    const contactState = { page: 1 };
    const contactPager = document.getElementById("staff-contacts-pager");
    const contactEmpty = document.getElementById("staff-contacts-empty");
    const contactResetBtn = document.getElementById("staff-contacts-reset");

    function filterContacts(resetPage) {
      const contactRows = [...document.querySelectorAll(".js-staff-contact-row")];
      if (resetPage) contactState.page = 1;
      const q = (document.getElementById("staff-contact-search")?.value || "").trim().toLocaleLowerCase("vi");
      const st = document.getElementById("staff-contact-status")?.value || "";
      if (contactResetBtn) contactResetBtn.hidden = !(q || st);
      const matched = contactRows.filter((row) => {
        const okQ = !q || (row.dataset.search || "").includes(q);
        const okSt = !st || row.dataset.status === st;
        return okQ && okSt;
      });
      if (contactEmpty) contactEmpty.hidden = matched.length > 0;
      ws.paginateItems(matched, contactRows, contactState, contactPager, 12);
    }

    contactResetBtn?.addEventListener("click", () => {
      const s = document.getElementById("staff-contact-search");
      const st = document.getElementById("staff-contact-status");
      if (s) s.value = "";
      if (st) st.value = "";
      filterContacts(true);
    });

    contactPager?.addEventListener("click", (e) => {
      const btn = e.target.closest(".bm-page-btn");
      if (!btn || btn.disabled) return;
      contactState.page = Number(btn.dataset.page || 1);
      filterContacts(false);
    });
    ["staff-contact-search", "staff-contact-status"].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener("input", () => filterContacts(true));
        el.addEventListener("change", () => filterContacts(true));
      }
    });
    filterContacts(true);

    const refreshButton = document.getElementById("staff-refresh-workspace");
    refreshButton.addEventListener("click", async () => {
      ws.setButtonLoading(refreshButton, true, "Đang tải...");
      try {
        const response = await fetch(app.apiUrl("staff", "index"), { cache: "no-store" });
        if (!response.ok) throw new Error("Không tải được dữ liệu mới.");
        const fresh = new DOMParser().parseFromString(await response.text(), "text/html");
        if (!fresh.getElementById(root.id)) throw new Error("Không tải được dữ liệu. Vui lòng kiểm tra phiên đăng nhập.");
        for (const id of ["staff-orders-tbody", "staff-stock-tbody", "staff-contacts-tbody", "staff-overview-orders-wrap", "staff-overview-low-stock-wrap"]) {
          const target = document.getElementById(id);
          target.replaceChildren(...fresh.getElementById(id).childNodes);
        }
        const category = document.getElementById("staff-stock-category");
        const selected = category.value;
        category.replaceChildren(...fresh.getElementById(category.id).childNodes);
        if ([...category.options].some((option) => option.value === selected)) category.value = selected;
        applyStaffStats(Object.fromEntries(Object.entries({
          pending_orders: "staff-kpi-pending", preparing_orders: "staff-kpi-preparing",
          awaiting_dispatch_qty: "staff-kpi-awaiting-dispatch", low_stock_variants: "staff-kpi-low-stock",
          new_contacts: "staff-kpi-new-contacts",
        }).map(([key, id]) => [key, fresh.getElementById(id).textContent])));
        filterOrders(false);
        filterStock(false);
        filterContacts(false);
        app.showToast("Đã tải dữ liệu mới.", "success");
      } catch (error) {
        app.showToast(error.message, "error");
      } finally {
        ws.setButtonLoading(refreshButton, false);
      }
    });

    const contactForm = document.getElementById("staff-contact-form");
    const contactChatForm = document.getElementById("staff-contact-chat-form");
    const scStatusEl = document.getElementById("sc-status");
    const scReplyEl = document.getElementById("sc-reply");
    const scChatBoxEl = document.getElementById("sc-chat-messages");
    const scChatInputEl = document.getElementById("sc-chat-input");
    const scChatSendBtn = document.getElementById("sc-chat-send-btn");
    const scGuestNoticeEl = document.getElementById("sc-guest-notice");
    const scSyncStateEl = document.getElementById("sc-chat-sync-state");
    const scModalEl = document.getElementById("staff-contact-modal");
    ws.attachDirtyTracking(contactForm);

    scStatusEl?.addEventListener("change", () => setFieldError(scStatusEl, "sc-status-error", ""));
    scReplyEl?.addEventListener("input", () => setFieldError(scReplyEl, "sc-reply-error", ""));

    let activeStaffContactId = 0;
    let staffChatGen = 0;
    let staffServerCursorId = 0;
    let activeStaffContactData = null;
    let staffChatPollTimer = null;
    let staffPollInFlight = false;
    let staffPendingRefresh = false;
    let staffSendInFlightGen = 0;
    const staffChatMessages = new Map();
    const STAFF_CHAT_MAX_PAGES = 5;

    function stopStaffChatPoll() {
      if (staffChatPollTimer) {
        clearInterval(staffChatPollTimer);
        staffChatPollTimer = null;
      }
    }

    function isCurrentStaffChat(reqContactId, reqGen) {
      return reqContactId > 0 && reqContactId === activeStaffContactId && reqGen === staffChatGen && Boolean(scModalEl && !scModalEl.hidden);
    }

    function resetStaffChatState() {
      staffChatGen++;
      activeStaffContactId = 0;
      staffServerCursorId = 0;
      activeStaffContactData = null;
      staffPollInFlight = false;
      staffPendingRefresh = false;
      staffSendInFlightGen = 0;
      staffChatMessages.clear();
      stopStaffChatPoll();
      if (scChatSendBtn) ws.setButtonLoading(scChatSendBtn, false);
    }

    if (scModalEl && typeof MutationObserver !== "undefined") {
      new MutationObserver(() => {
        if (scModalEl.hidden && activeStaffContactId > 0) {
          resetStaffChatState();
        }
      }).observe(scModalEl, { attributes: true, attributeFilter: ["hidden"] });
    }

    function renderStaffChatBubble(item) {
      const isCustomer = String(item.sender_role || "customer") === "customer";
      const roleLabel = item.sender_role === "admin" ? "Quản trị viên" : (item.sender_role === "staff" ? "Nhân viên" : "Khách hàng");
      return `
        <div class="bm-chat-msg ${isCustomer ? "bm-chat-msg--left" : "bm-chat-msg--right"}" data-msg-id="${Number(item.id || 0)}">
          <div class="bm-chat-msg__meta">
            <strong>${ws.escapeHtml(item.sender_name || roleLabel)}</strong>
            <span>&middot; ${ws.escapeHtml(roleLabel)}</span>
            <span>&middot; ${ws.escapeHtml(ws.formatDateTime(item.created_at))}</span>
          </div>
          <div class="bm-chat-msg__bubble">${ws.escapeHtml(item.message || "")}</div>
        </div>
      `;
    }

    function renderStaffChatOrdered(forceScroll = false) {
      if (!scChatBoxEl) return;
      const wasNearBottom = (scChatBoxEl.scrollHeight - scChatBoxEl.scrollTop - scChatBoxEl.clientHeight) < 80;
      const ordered = [...staffChatMessages.values()].sort((a, b) => Number(a.id || 0) - Number(b.id || 0));
      scChatBoxEl.innerHTML = ordered.map(renderStaffChatBubble).join("");
      if (forceScroll || wasNearBottom) {
        scChatBoxEl.scrollTop = scChatBoxEl.scrollHeight;
      }
    }

    function syncStaffContactRow(updated) {
      if (!updated) return;
      const row = document.querySelector(`.js-staff-contact-row[data-contact-id="${Number(updated.id)}"]`);
      if (row) {
        row.dataset.status = updated.status;
        const stInfo = ws.CONTACT_STATUS[updated.status] || { label: updated.status, color: "gray" };
        const statusCell = row.querySelector(".js-staff-contact-status-cell");
        if (statusCell) {
          statusCell.innerHTML = `
            ${ws.badge(stInfo.label, stInfo.color)}
            ${updated.handled_by_name ? `<div style="font-size:11px;color:#8c6f5a;margin-top:2px;">Bởi: ${ws.escapeHtml(updated.handled_by_name)}</div>` : ""}`;
        }
        const openBtn = row.querySelector(".js-staff-open-contact");
        if (openBtn) {
          openBtn.dataset.contact = JSON.stringify(updated);
        }
      }
    }

    function applyStaffContactHeader(c) {
      if (!c) return;
      activeStaffContactData = c;
      const curSt = ws.CONTACT_STATUS[c.status] || { label: c.status || "Mới tiếp nhận", color: "gray" };
      document.getElementById("sc-contact-id").value = c.id || 0;
      document.getElementById("sc-name").textContent = c.full_name || "—";
      document.getElementById("sc-email").textContent = c.email || "—";
      document.getElementById("sc-phone").textContent = c.phone || "Không có";
      document.getElementById("sc-topic").textContent = c.topic || "—";
      document.getElementById("sc-time").textContent = ws.formatDateTime(c.created_at);
      const curBadgeWrap = document.getElementById("sc-current-status");
      if (curBadgeWrap) curBadgeWrap.innerHTML = ws.badge(curSt.label, curSt.color);
      if (scStatusEl) scStatusEl.value = c.status || "new";
      const hInfo = document.getElementById("sc-handled-info");
      if (hInfo) {
        hInfo.textContent = c.handled_by_name
          ? `Cập nhật bởi: ${c.handled_by_name}${c.handled_at ? " lúc " + ws.formatDateTime(c.handled_at) : ""}`
          : "Chưa có nhân viên xử lý";
      }
      const canChat = Boolean(c.is_registered_customer ?? c.user_id);
      if (scGuestNoticeEl) scGuestNoticeEl.hidden = canChat;
      if (scChatInputEl) {
        scChatInputEl.disabled = !canChat;
        scChatInputEl.placeholder = canChat
          ? "Nhập tin nhắn gửi trực tiếp cho khách hàng..."
          : "Khách chưa đăng nhập — chỉ lưu ghi chú nội bộ bên dưới.";
      }
      if (scChatSendBtn && staffSendInFlightGen !== staffChatGen) {
        scChatSendBtn.disabled = !canChat;
      }
    }

    async function loadStaffContactThread(reqContactId, reqGen, incremental = false) {
      if (!scChatBoxEl || !isCurrentStaffChat(reqContactId, reqGen)) {
        if (!scModalEl || scModalEl.hidden) stopStaffChatPoll();
        return;
      }
      if (incremental && document.visibilityState !== "visible") return;
      if (staffPollInFlight) {
        staffPendingRefresh = true;
        return;
      }
      staffPollInFlight = true;
      if (!incremental && staffChatMessages.size === 0) {
        scChatBoxEl.innerHTML = `<div class="bm-empty-state" style="padding:18px;">Đang tải lịch sử hội thoại...</div>`;
      }
      try {
        let fetchAfter = incremental ? staffServerCursorId : 0;
        let hasMore = false;
        let pagesFetched = 0;
        let addedAny = false;
        let resetDone = false;

        while (pagesFetched < STAFF_CHAT_MAX_PAGES) {
          const res = await app.getJson("staff", "ajaxContactThread", {
            contact_id: reqContactId,
            after_id: fetchAfter,
          });
          if (!isCurrentStaffChat(reqContactId, reqGen)) return;
          const d = res.data || {};
          const contact = d.contact || activeStaffContactData;
          applyStaffContactHeader(contact);
          if (!incremental && !resetDone) {
            staffChatMessages.clear();
            staffServerCursorId = 0;
            resetDone = true;
          }
          if (!staffChatMessages.has(0) && contact) {
            staffChatMessages.set(0, {
              id: 0,
              sender_role: "customer",
              sender_name: contact.full_name || "Khách hàng",
              message: contact.message || "",
              created_at: contact.created_at || "",
            });
            addedAny = true;
          }
          const msgs = Array.isArray(d.messages) ? d.messages : [];
          let pageMaxId = fetchAfter;
          for (const m of msgs) {
            const mid = Number(m.id || 0);
            if (mid <= 0) continue;
            if (!staffChatMessages.has(mid)) addedAny = true;
            staffChatMessages.set(mid, m);
            if (mid > pageMaxId) pageMaxId = mid;
          }
          if (pageMaxId > staffServerCursorId) {
            staffServerCursorId = pageMaxId;
          }
          fetchAfter = staffServerCursorId;
          hasMore = Boolean(d.has_more);
          pagesFetched++;
          if (!hasMore || msgs.length === 0) break;
        }

        if (!isCurrentStaffChat(reqContactId, reqGen)) return;
        if (!incremental || addedAny) {
          renderStaffChatOrdered(!incremental);
        }
        if (scSyncStateEl) {
          scSyncStateEl.textContent = hasMore ? "Còn tin nhắn mới hơn — nhấn Làm mới để tải tiếp" : "Đã đồng bộ";
        }
      } catch (err) {
        if (!isCurrentStaffChat(reqContactId, reqGen)) return;
        if (!incremental && staffChatMessages.size === 0) {
          scChatBoxEl.innerHTML = `<div class="bm-empty-state" style="color:#b91c1c;">${ws.escapeHtml(err.message || "Không thể tải hội thoại.")}</div>`;
        }
        if (scSyncStateEl) scSyncStateEl.textContent = "Lỗi tải dữ liệu";
      } finally {
        if (reqGen === staffChatGen) {
          staffPollInFlight = false;
          if (staffPendingRefresh && isCurrentStaffChat(reqContactId, reqGen)) {
            staffPendingRefresh = false;
            void loadStaffContactThread(reqContactId, reqGen, true);
          }
        }
      }
    }

    document.getElementById("sc-refresh-btn")?.addEventListener("click", () => {
      if (activeStaffContactId > 0) {
        void loadStaffContactThread(activeStaffContactId, staffChatGen, staffServerCursorId > 0);
      }
    });

    document.addEventListener("click", (e) => {
      const btn = e.target.closest(".js-staff-open-contact");
      if (!btn || !contactForm) return;
      clearFormErrors([
        ["sc-status", "sc-status-error"],
        ["sc-reply", "sc-reply-error"],
      ]);
      resetStaffChatState();
      const c = JSON.parse(btn.dataset.contact || "{}");
      const nextContactId = Number(c.id || 0);
      const nextGen = ++staffChatGen;
      activeStaffContactId = nextContactId;
      if (scReplyEl) scReplyEl.value = c.staff_reply || "";
      if (scChatInputEl) scChatInputEl.value = "";
      applyStaffContactHeader(c);
      ws.markFormDirty(contactForm, false);
      ws.openModal("staff-contact-modal");
      void loadStaffContactThread(nextContactId, nextGen, false);
      staffChatPollTimer = setInterval(() => {
        if (!isCurrentStaffChat(nextContactId, nextGen)) {
          stopStaffChatPoll();
          return;
        }
        void loadStaffContactThread(nextContactId, nextGen, true);
      }, 8000);
    });

    contactChatForm?.addEventListener("submit", async (e) => {
      e.preventDefault();
      const reqContactId = activeStaffContactId;
      const reqGen = staffChatGen;
      if (!isCurrentStaffChat(reqContactId, reqGen) || staffSendInFlightGen === reqGen) return;
      const text = (scChatInputEl?.value || "").trim();
      if (!text) {
        app.showToast("Vui lòng nhập nội dung tin nhắn gửi cho khách hàng.", "error");
        scChatInputEl?.focus();
        return;
      }
      staffSendInFlightGen = reqGen;
      ws.setButtonLoading(scChatSendBtn, true, "Đang gửi...");
      try {
        const res = await app.postJson("staff", "ajaxSendContactMessage", {
          contact_id: reqContactId,
          message: text,
        });
        const d = res.data || {};
        if (d.contact) syncStaffContactRow(d.contact);
        if (d.stats) applyStaffStats(d.stats);
        filterContacts(false);

        if (!isCurrentStaffChat(reqContactId, reqGen)) return;
        if (d.message_item && Number(d.message_item.id || 0) > 0) {
          // Gộp lạc quan theo thứ tự ID, không tự đẩy staffServerCursorId
          staffChatMessages.set(Number(d.message_item.id), d.message_item);
          renderStaffChatOrdered(true);
        }
        if (d.contact) applyStaffContactHeader(d.contact);
        if (scChatInputEl && scChatInputEl.value.trim() === text) scChatInputEl.value = "";
        app.showToast(res.message || "Đã gửi tin nhắn hỗ trợ đến khách hàng.", "success");
        void loadStaffContactThread(reqContactId, reqGen, true);
      } catch (err) {
        if (isCurrentStaffChat(reqContactId, reqGen)) {
          app.showToast(err.message || "Không thể gửi tin nhắn.", "error");
        }
      } finally {
        if (reqGen === staffChatGen) {
          staffSendInFlightGen = 0;
          ws.setButtonLoading(scChatSendBtn, false);
        }
      }
    });

    scChatInputEl?.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && !e.shiftKey) {
        e.preventDefault();
        contactChatForm?.requestSubmit();
      }
    });

    contactForm?.addEventListener("submit", async (e) => {
      e.preventDefault();
      clearFormErrors([
        ["sc-status", "sc-status-error"],
        ["sc-reply", "sc-reply-error"],
      ]);
      const contactId = Number(document.getElementById("sc-contact-id")?.value || 0);
      const status = scStatusEl?.value || "resolved";
      const reply = (scReplyEl?.value || "").trim();

      if (!["new", "in_progress", "resolved"].includes(status)) {
        setFieldError(scStatusEl, "sc-status-error", "Vui lòng chọn trạng thái xử lý hợp lệ.");
        scStatusEl?.focus();
        return;
      }
      if (reply.length > 2000) {
        setFieldError(scReplyEl, "sc-reply-error", "Ghi chú nội bộ không được vượt quá 2000 ký tự.");
        scReplyEl?.focus();
        return;
      }

      const submitBtn = document.getElementById("sc-submit-btn");
      if (!submitBtn || submitBtn.disabled) return;
      ws.setButtonLoading(submitBtn, true, "Đang lưu...");
      contactForm.setAttribute("aria-busy", "true");
      try {
        const res = await app.postJson("staff", "ajaxReplyContact", {
          contact_id: contactId,
          status,
          reply,
        });
        ws.markFormDirty(contactForm, false);
        app.showToast(res.message, "success");

        const data = res.data || {};
        if (data.contact) {
          if (Number(data.contact.id || 0) === activeStaffContactId && scModalEl && !scModalEl.hidden) {
            applyStaffContactHeader(data.contact);
          }
          syncStaffContactRow(data.contact);
        }
        if (data.stats) applyStaffStats(data.stats);
        filterContacts(false);
      } catch (err) {
        setFieldError(scReplyEl, "sc-reply-error", err.message);
        app.showToast(err.message, "error");
      } finally {
        contactForm.removeAttribute("aria-busy");
        ws.setButtonLoading(submitBtn, false);
      }
    });
  });
})();
