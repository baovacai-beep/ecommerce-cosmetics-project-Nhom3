/* BakeMate · Logic giao diện Bàn làm việc Nhân viên (Staff) */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    const app = window.BakeApp;
    const ws = window.BakeWorkspace;
    if (!app || !ws) return;

    ws.initSidebarCollapse("bm-staff-workspace", "bm_staff_sidebar_collapsed");
    ws.bindModalCloseButtons();

    const breadcrumbCur = document.getElementById("bm-staff-breadcrumb-cur");

    function switchStaffPanel(key) {
      document.querySelectorAll(".js-staff-tab-btn").forEach((btn) => {
        const active = btn.dataset.tab === key;
        btn.classList.toggle("is-active", active);
        btn.setAttribute("aria-current", active ? "page" : "false");
        if (active && breadcrumbCur) {
          breadcrumbCur.textContent = btn.dataset.title || "Tổng quan";
        }
      });
      document.querySelectorAll(".js-staff-panel").forEach((panel) => {
        panel.hidden = panel.dataset.panel !== key;
      });
      document.querySelector(".bm-workspace-content")?.scrollTo({ top: 0 });
    }

    document.querySelectorAll(".js-staff-tab-btn").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (btn.dataset.tab) switchStaffPanel(btn.dataset.tab);
      });
    });

    // Điều hướng nhanh từ Dashboard KPI / card
    document.querySelectorAll(".js-staff-goto").forEach((btn) => {
      btn.addEventListener("click", () => {
        const target = btn.dataset.target || "overview";
        switchStaffPanel(target);
        if (btn.dataset.orderStatus !== undefined) {
          const sel = document.getElementById("staff-order-status");
          if (sel) {
            sel.value = btn.dataset.orderStatus;
            filterOrders(1);
          }
        }
        if (btn.dataset.stockLevel !== undefined) {
          const sel = document.getElementById("staff-stock-level");
          if (sel) {
            sel.value = btn.dataset.stockLevel;
            filterStock(1);
          }
        }
        if (btn.dataset.contactStatus !== undefined) {
          const sel = document.getElementById("staff-contact-status");
          if (sel) {
            sel.value = btn.dataset.contactStatus;
            filterContacts(1);
          }
        }
      });
    });

    // 1. Bộ lọc + phân trang Đơn hàng
    const orderRows = Array.from(document.querySelectorAll(".js-staff-order-row"));
    const orderState = { page: 1 };
    const orderPager = document.getElementById("staff-orders-pager");
    const orderEmpty = document.getElementById("staff-orders-empty");

    function filterOrders(resetPage) {
      if (resetPage) orderState.page = 1;
      const q = (document.getElementById("staff-order-search")?.value || "").trim().toLocaleLowerCase("vi");
      const st = document.getElementById("staff-order-status")?.value || "";
      const pay = document.getElementById("staff-order-pay")?.value || "";
      const matched = orderRows.filter((row) => {
        const okQ = !q || (row.dataset.search || "").includes(q);
        const okSt = !st || row.dataset.status === st;
        const okPay = !pay || row.dataset.pay === pay;
        return okQ && okSt && okPay;
      });
      if (orderEmpty) orderEmpty.hidden = matched.length > 0;
      ws.paginateItems(matched, orderRows, orderState, orderPager, 12);
    }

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

    // Chuyển trạng thái đơn hàng
    document.querySelectorAll(".js-staff-order-status").forEach((sel) => {
      let currentStatus = sel.value;
      sel.addEventListener("change", async () => {
        const nextStatus = sel.value;
        const orderCode = sel.dataset.code || "";
        if (nextStatus === "cancelled") {
          const ok = await app.showConfirm(
            `Bạn chắc chắn muốn hủy trực tiếp đơn #${orderCode} và hoàn tồn kho?`,
            "Xác nhận hủy đơn"
          );
          if (!ok) {
            sel.value = currentStatus;
            return;
          }
        }
        try {
          const res = await app.postJson("staff", "ajaxUpdateOrderStatus", {
            order_id: Number(sel.dataset.orderId),
            status: nextStatus,
          });
          app.showToast(res.message, "success");
          window.location.reload();
        } catch (err) {
          sel.value = currentStatus;
          app.showToast(err.message, "error");
        }
      });
    });

    // Xác nhận đã thu tiền
    document.querySelectorAll(".js-staff-verify-pay").forEach((btn) => {
      btn.addEventListener("click", async () => {
        if (btn.disabled) return;
        const amount = btn.dataset.amount || "";
        const code = btn.dataset.code || "";
        ws.setButtonLoading(btn, true, "Đang lưu...");
        try {
          const message = btn.dataset.method === "vietqr"
            ? `Xác nhận đã đối chiếu sao kê và nhận đủ ${amount} cho đơn #${code}?`
            : `Xác nhận đã thu đủ ${amount} tiền COD cho đơn #${code}?`;
          if (!await app.showConfirm(message, "Xác nhận thanh toán")) return;
          const res = await app.postJson("staff", "ajaxVerifyPayment", {
            order_id: Number(btn.dataset.orderId),
          });
          app.showToast(res.message, "success");
          window.location.reload();
        } catch (err) {
          app.showToast(err.message, "error");
        } finally {
          ws.setButtonLoading(btn, false);
        }
      });
    });

    // Xem chi tiết đơn hàng
    document.querySelectorAll(".js-staff-order-detail").forEach((btn) => {
      btn.addEventListener("click", async () => {
        const oid = Number(btn.dataset.orderId);
        const body = document.getElementById("staff-order-modal-body");
        const title = document.getElementById("staff-order-modal-title");
        if (body) body.innerHTML = `<div class="bm-empty-state">Đang tải chi tiết đơn hàng...</div>`;
        ws.openModal("staff-order-modal");
        try {
          const res = await app.getJson("staff", "ajaxOrderDetail", { order_id: oid });
          const order = res.data?.order;
          if (!order) throw new Error("Không tìm thấy đơn hàng.");
          if (title) title.textContent = `Chi tiết đơn hàng #${order.order_code}`;
          if (body) body.innerHTML = ws.renderOrderDetailHtml(order);
        } catch (err) {
          if (body) body.innerHTML = `<div class="bm-empty-state" style="color:#b91c1c;">${app.escapeHtml(err.message)}</div>`;
        }
      });
    });

    // 2. Bộ lọc + phân trang Tồn kho biến thể
    const stockRows = Array.from(document.querySelectorAll(".js-staff-stock-row"));
    const stockState = { page: 1 };
    const stockPager = document.getElementById("staff-stock-pager");
    const stockEmpty = document.getElementById("staff-stock-empty");

    function filterStock(resetPage) {
      if (resetPage) stockState.page = 1;
      const q = (document.getElementById("staff-stock-search")?.value || "").trim().toLocaleLowerCase("vi");
      const cat = document.getElementById("staff-stock-category")?.value || "";
      const lvl = document.getElementById("staff-stock-level")?.value || "";
      const matched = stockRows.filter((row) => {
        const okQ = !q || (row.dataset.search || "").includes(q);
        const okCat = !cat || row.dataset.category === cat;
        const okLvl = !lvl || row.dataset.level === lvl;
        return okQ && okCat && okLvl;
      });
      if (stockEmpty) stockEmpty.hidden = matched.length > 0;
      ws.paginateItems(matched, stockRows, stockState, stockPager, 15);
    }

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

    // Modal cập nhật tồn kho đúng biến thể
    const stockForm = document.getElementById("staff-stock-form");
    const oldQtyEl = document.getElementById("ss-old-qty");
    const newQtyEl = document.getElementById("ss-new-qty");
    const diffPreviewEl = document.getElementById("ss-diff-preview");

    function syncStockDiffPreview() {
      const oldV = Number(oldQtyEl?.textContent || 0);
      const newV = newQtyEl?.value === "" ? oldV : Number(newQtyEl.value);
      if (diffPreviewEl) {
        diffPreviewEl.textContent = `${oldV} → ${Number.isNaN(newV) ? "?" : newV}`;
      }
    }
    newQtyEl?.addEventListener("input", syncStockDiffPreview);
    ws.attachDirtyTracking(stockForm);

    document.addEventListener("click", (e) => {
      const btn = e.target.closest(".js-staff-open-stock");
      if (!btn || !stockForm) return;
      stockForm.reset();
      document.getElementById("ss-product-id").value = btn.dataset.productId || "0";
      document.getElementById("ss-option-index").value = btn.dataset.optionIndex || "0";
      document.getElementById("ss-prod-name").textContent = btn.dataset.name || "—";
      document.getElementById("ss-variant-label").textContent = btn.dataset.variant || "—";
      document.getElementById("ss-sku").textContent = btn.dataset.sku || "—";
      if (oldQtyEl) oldQtyEl.textContent = btn.dataset.stock || "0";
      if (newQtyEl) newQtyEl.value = btn.dataset.stock || "0";
      syncStockDiffPreview();
      ws.markFormDirty(stockForm, false);
      ws.openModal("staff-stock-modal");
    });

    stockForm?.addEventListener("submit", async (e) => {
      e.preventDefault();
      const pid = Number(document.getElementById("ss-product-id")?.value || 0);
      const optIdx = Number(document.getElementById("ss-option-index")?.value || 0);
      const rawQty = document.getElementById("ss-new-qty")?.value ?? "";
      const qty = Number(rawQty);
      const note = (document.getElementById("ss-note")?.value || "").trim();

      if (rawQty === "" || !Number.isInteger(qty) || qty < 0) {
        app.showToast("Số lượng tồn kho phải là số nguyên không âm (>= 0).", "error");
        return;
      }

      const submitBtn = document.getElementById("ss-submit-btn");
      if (submitBtn.disabled) return;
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

        // Cập nhật đồng bộ trên bảng tồn kho, nút bấm, KPI và bảng cảnh báo Tổng quan
        const row = document.querySelector(`.js-staff-stock-row[data-product-id="${pid}"][data-option-index="${optIdx}"]`);
        if (row) {
          row.dataset.level = qty <= 0 ? "out" : (qty <= 10 ? "low" : "in");
          const cell = row.querySelector(".js-stock-badge-cell");
          if (cell) cell.innerHTML = ws.stockBadge(qty, res.data.product_stock_status);
          const editBtn = row.querySelector(".js-staff-open-stock");
          if (editBtn) editBtn.dataset.stock = String(qty);
        }
        document.querySelectorAll(`.js-staff-open-stock[data-product-id="${pid}"][data-option-index="${optIdx}"]`).forEach((b) => {
          b.dataset.stock = String(qty);
        });
        syncOverviewLowStock();
        filterStock(false);
      } catch (err) {
        app.showToast(err.message, "error");
      } finally {
        stockForm.removeAttribute("aria-busy");
        ws.setButtonLoading(submitBtn, false);
      }
    });

    function syncOverviewLowStock() {
      const lowRows = stockRows.filter((r) => r.dataset.level === "low");
      const lowCount = lowRows.length;
      const kpiEl = document.getElementById("staff-kpi-low-stock");
      if (kpiEl) kpiEl.textContent = String(lowCount);
      const navBadge = document.getElementById("staff-nav-low-stock");
      if (navBadge) {
        navBadge.textContent = String(lowCount);
        navBadge.hidden = lowCount <= 0;
      }
      const wrap = document.getElementById("staff-overview-low-stock-wrap");
      if (!wrap) return;
      if (lowCount === 0) {
        wrap.innerHTML = '<div class="bm-empty-state">Không có biến thể nào còn từ 1 đến 10 sản phẩm.</div>';
        return;
      }
      const items = lowRows.slice(0, 8).map((r) => {
        const b = r.querySelector(".js-staff-open-stock");
        return {
          pid: b?.dataset.productId || "0",
          opt: b?.dataset.optionIndex || "0",
          name: b?.dataset.name || "",
          variant: b?.dataset.variant || "",
          sku: b?.dataset.sku || "",
          stock: Number(b?.dataset.stock || 0),
        };
      });
      wrap.innerHTML = `
        <div class="bm-table-scroll">
          <table>
            <thead><tr><th>Sản phẩm &amp; Quy cách</th><th>Tồn</th><th style="text-align:right;">Cập nhật</th></tr></thead>
            <tbody>
              ${items.map((lv) => `
                <tr>
                  <td>
                    <strong>${ws.escapeHtml(lv.name)}</strong>
                    <div style="font-size:12px;color:#8c6f5a;">${ws.escapeHtml(lv.sku)} · ${ws.escapeHtml(lv.variant)}</div>
                  </td>
                  <td><span class="bm-badge bm-badge--${lv.stock <= 0 ? "red" : "amber"}">${lv.stock}</span></td>
                  <td style="text-align:right;">
                    <button type="button" class="btn btn--outline btn--sm js-staff-open-stock"
                      data-product-id="${ws.escapeHtml(lv.pid)}"
                      data-option-index="${ws.escapeHtml(lv.opt)}"
                      data-name="${ws.escapeHtml(lv.name)}"
                      data-variant="${ws.escapeHtml(lv.variant)}"
                      data-sku="${ws.escapeHtml(lv.sku)}"
                      data-stock="${lv.stock}">Nhập kho</button>
                  </td>
                </tr>
              `).join("")}
            </tbody>
          </table>
        </div>`;
    }

    // 3. Bộ lọc + phân trang Hỗ trợ khách hàng
    const contactRows = Array.from(document.querySelectorAll(".js-staff-contact-row"));
    const contactState = { page: 1 };
    const contactPager = document.getElementById("staff-contacts-pager");
    const contactEmpty = document.getElementById("staff-contacts-empty");

    function filterContacts(resetPage) {
      if (resetPage) contactState.page = 1;
      const q = (document.getElementById("staff-contact-search")?.value || "").trim().toLocaleLowerCase("vi");
      const st = document.getElementById("staff-contact-status")?.value || "";
      const matched = contactRows.filter((row) => {
        const okQ = !q || (row.dataset.search || "").includes(q);
        const okSt = !st || row.dataset.status === st;
        return okQ && okSt;
      });
      if (contactEmpty) contactEmpty.hidden = matched.length > 0;
      ws.paginateItems(matched, contactRows, contactState, contactPager, 12);
    }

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

    const contactForm = document.getElementById("staff-contact-form");
    ws.attachDirtyTracking(contactForm);

    document.querySelectorAll(".js-staff-open-contact").forEach((btn) => {
      btn.addEventListener("click", () => {
        const c = JSON.parse(btn.dataset.contact || "{}");
        document.getElementById("sc-contact-id").value = c.id || 0;
        document.getElementById("sc-name").textContent = c.full_name || "—";
        document.getElementById("sc-email").textContent = c.email || "—";
        document.getElementById("sc-phone").textContent = c.phone || "Không có";
        document.getElementById("sc-topic").textContent = c.topic || "—";
        document.getElementById("sc-time").textContent = ws.formatDateTime(c.created_at);
        document.getElementById("sc-message").textContent = c.message || "";
        document.getElementById("sc-status").value = c.status === "new" ? "resolved" : (c.status || "resolved");
        document.getElementById("sc-reply").value = c.staff_reply || "";
        const hInfo = document.getElementById("sc-handled-info");
        if (hInfo) {
          hInfo.textContent = c.handled_by_name
            ? `Đã xử lý bởi: ${c.handled_by_name}${c.handled_at ? " lúc " + ws.formatDateTime(c.handled_at) : ""}`
            : "";
        }
        ws.markFormDirty(contactForm, false);
        ws.openModal("staff-contact-modal");
      });
    });

    contactForm?.addEventListener("submit", async (e) => {
      e.preventDefault();
      const submitBtn = document.getElementById("sc-submit-btn");
      ws.setButtonLoading(submitBtn, true, "Đang lưu...");
      contactForm.setAttribute("aria-busy", "true");
      try {
        const res = await app.postJson("staff", "ajaxReplyContact", {
          contact_id: Number(document.getElementById("sc-contact-id").value),
          status: document.getElementById("sc-status").value,
          reply: document.getElementById("sc-reply").value,
        });
        ws.markFormDirty(contactForm, false);
        await ws.closeModal("staff-contact-modal", true);
        app.showToast(res.message, "success");
        window.location.reload();
      } catch (err) {
        app.showToast(err.message, "error");
      } finally {
        contactForm.removeAttribute("aria-busy");
        ws.setButtonLoading(submitBtn, false);
      }
    });
  });
})();
