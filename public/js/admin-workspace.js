/* BakeMate · Logic giao diện quản trị */
(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", () => {
    const app = window.BakeApp;
    const ws = window.BakeWorkspace;
    const $ = (id) => document.getElementById(id);
    const all = (selector, root = document) => [...root.querySelectorAll(selector)];
    const root = $("bm-admin-workspace");
    if (!root || !app || !ws) return;

    const esc = app.escapeHtml;
    const money = app.formatPrice;
    const dateTime = ws.formatDateTime;
    const get = async (action, query) => (await app.getJson("admin", action, query)).data;
    const value = (id) => $(id).value;
    const setText = (id, text) => { $(id).textContent = text; };
    const fail = (error) => app.showToast(error.message || "Không thể hoàn tất thao tác.", "error");
    const data = (button, key) => JSON.parse(button.dataset[key]);
    const readBootstrap = (doc) => JSON.parse(doc.getElementById("bm-admin-bootstrap-data").textContent);
    let bootstrap = readBootstrap(document);
    let dashboardQuery = { range: "all" };
    let dashboardRequest = 0;
    let logRequest = 0;
    let logPage = 1;
    let recipePreviewId = 0;
    let recipeEdit = {};
    let blogEdit = {};
    let galleryItems = [];
    const MAX_PRODUCT_IMAGES = 8;
    const MAX_IMAGE_BYTES = 3 * 1024 * 1024;
    const MAX_BATCH_BYTES = 6 * 1024 * 1024;
    const ALLOWED_IMAGE_TYPES = new Set(["image/jpeg", "image/png", "image/webp"]);
    const expandedProducts = new Set();
    const saving = new Set();

    ws.initSidebarCollapse(root.id, "bm_admin_sidebar_collapsed");
    ws.bindModalCloseButtons();

    function switchPanel(key) {
      const tab = all(".js-admin-tab-btn", root).find((item) => item.dataset.tab === key);
      if (!tab) return;
      all(".js-admin-tab-btn", root).forEach((item) => {
        const active = item === tab;
        item.classList.toggle("is-active", active);
        item.setAttribute("aria-current", active ? "page" : "false");
      });
      all(".js-admin-panel", root).forEach((panel) => { panel.hidden = panel.dataset.panel !== key; });
      setText("bm-admin-breadcrumb-cur", tab.dataset.title);
    }

    function switchOrderTab(key) {
      all(".js-order-subtab", root).forEach((tab) => {
        const active = tab.dataset.subtab === key;
        tab.classList.toggle("is-active", active);
        tab.setAttribute("aria-pressed", String(active));
      });
      all("[data-subpanel]", root).forEach((panel) => { panel.hidden = panel.dataset.subpanel !== key; });
    }

    const tables = [
      ["orders", "order", "orders", { status: "admin-order-status", payStatus: "admin-order-pay-status", payMethod: "admin-order-pay-method" }, ["admin-order-from", "admin-order-to"]],
      ["products", "prod", "prods", { category: "admin-prod-category", stock: "admin-prod-stock", vis: "admin-prod-vis" }],
      ["categories", "taxonomy", "taxonomies", { kind: "admin-taxonomy-kind" }],
      ["promotions", "promotion", "promotions", { state: "admin-promotion-state" }],
      ["coupons", "coupon", "coupons", { state: "admin-coupon-filter" }],
      ["recipes", "recipe", "recipes", { cat: "admin-recipe-cat", diff: "admin-recipe-diff", pub: "admin-recipe-pub" }],
      ["blog", "blog", "blog", { cat: "admin-blog-cat", pub: "admin-blog-pub" }],
      ["reviews", "review", "reviews", { product: "admin-review-product", rating: "admin-review-rating", status: "admin-review-status" }],
      ["contacts", "contact", "contacts", { status: "admin-contact-status" }],
      ["users", "user", "users", { role: "admin-user-role", state: "admin-user-status" }],
    ].map(([panel, rowName, plural, filters, dates = []]) => ({
      panel, rowName, plural, filters, dates, page: 1,
    }));

    function applyTable(table, resetPage = false) {
      const { rowName, plural, filters, dates } = table;
      const search = value(`admin-${rowName}-search`).trim().toLocaleLowerCase("vi");
      const conditions = Object.entries(filters)
        .filter(([, id]) => $(id))
        .map(([key, id]) => [key, value(id)]);
      const [from, to] = dates.map(value);
      const rows = all(`.js-admin-${rowName}-row`, root);
      const matches = rows.filter(({ dataset: row }) =>
        (!search || row.search.includes(search)) &&
        conditions.every(([key, selected]) => !selected || selected === "all" ||
          (key === "stock" && selected === "low" ? row.hasLowStock === "1" : row[key] === selected)) &&
        (!from || row.date >= from) && (!to || row.date <= to)
      );
      if (resetPage) table.page = 1;
      ws.paginateItems(matches, rows, table, $(`admin-${plural}-pager`), 12);
      $(`admin-${plural}-empty`).hidden = matches.length !== 0;
      const tbody = root.querySelector(`[data-panel="${table.panel}"] tbody`);
      all(":scope > tr:not([class^='js-admin-']):not([data-parent-prod])", tbody)
        .forEach((row) => { row.hidden = true; });
      if (table.panel === "products") {
        const visible = new Set(rows.filter((row) => !row.hidden).map((row) => row.dataset.prodId));
        all(".js-admin-var-subrow", root).forEach((row) => {
          const id = row.dataset.parentProd;
          row.hidden = !visible.has(id) || !expandedProducts.has(id);
          row.previousElementSibling.querySelector(".js-admin-toggle-vars")
            ?.setAttribute("aria-expanded", String(!row.hidden));
        });
      }
    }

    tables.forEach((table) => {
      $(`admin-${table.rowName}-search`).addEventListener("input", () => applyTable(table, true));
      [...Object.values(table.filters), ...table.dates].forEach((id) => {
        $(id)?.addEventListener("change", () => applyTable(table, true));
      });
      $(`admin-${table.plural}-pager`)?.addEventListener("click", (event) => {
        const button = event.target.closest("[data-page]");
        if (!button || button.disabled) return;
        table.page = Number(button.dataset.page);
        applyTable(table);
      });
      applyTable(table);
    });

    function goto(button) {
      const { target, orderSubtab, orderStatus, productStock, userRole, contactStatus } = button.dataset;
      const table = tables.find((item) => item.panel === target);
      if (table) {
        const filterIds = Object.values(table.filters).filter((id) => $(id));
        filterIds.forEach((id) => { $(id).selectedIndex = 0; });
        [`admin-${table.rowName}-search`, ...table.dates].forEach((id) => { $(id).value = ""; });
        if (orderStatus) $("admin-order-status").value = orderStatus;
        if (productStock) $("admin-prod-stock").value = productStock;
        if (userRole) $("admin-user-role").value = userRole;
        if (contactStatus) $("admin-contact-status").value = contactStatus;
        applyTable(table, true);
      }
      if (target === "orders") switchOrderTab(orderSubtab || "all-orders");
      switchPanel(target);
    }

    function renderSeries(container, points, key, format) {
      const scale = Math.max(1, ...points.map((point) => Number(point[key])));
      const columns = points.map((point) => {
        const amount = Number(point[key]);
        const date = point.day_key.split("-").slice(1).reverse().join("/");
        return `<div class="bm-bar-col" title="${esc(`${point.day_key} · ${format(amount)}`)}">
          <span class="bm-bar-val">${esc(format(amount))}</span>
          <div class="bm-bar-track"><div class="bm-bar-fill" style="height:${Math.round(100 * amount / scale)}%"></div></div>
          <span class="bm-bar-lbl">${esc(date)}</span></div>`;
      });
      container.innerHTML = columns.length ? `<div class="bm-bar-chart">${columns.join("")}</div>`
        : '<div class="bm-empty-state">Chưa có dữ liệu đơn hàng trong khoảng thời gian đã chọn.</div>';
    }

    function renderRanking(id, rows, key, format) {
      const scale = Math.max(1, ...rows.map((row) => Number(row[key])));
      $(id).innerHTML = rows.length ? `<ul class="bm-analytics-list">${rows.map((row) =>
        `<li><span>${esc(row.label)}</span><strong>${esc(format(Number(row[key])))}</strong>
          <progress aria-label="${esc(row.label)}" max="${scale}" value="${Number(row[key])}"></progress></li>`
      ).join("")}</ul>` : '<div class="bm-empty-state">Chưa có dữ liệu trong kỳ.</div>';
    }

    function renderAnalytics(stats) {
      setText("kpi-awaiting-dispatch", stats.awaiting_dispatch_qty);
      setText("kpi-sold-qty", stats.sold_qty);
      setText("kpi-average-order", money(stats.average_paid_order));
      renderSeries($("dash-revenue-chart"), stats.revenue_series, "revenue",
        (amount) => amount >= 1000 ? `${Math.round(amount / 1000).toLocaleString("vi-VN")}k` : amount);
      renderSeries($("dash-order-chart"), stats.revenue_series, "orders_count", (amount) => amount);
      renderRanking("dash-status-chart", Object.entries(stats.status_counts).map(([status, count]) => ({
        label: ws.ORDER_STATUS[status]?.label || status, count,
      })), "count", (amount) => `${amount} đơn`);
      renderRanking("dash-top-products", stats.top_products, "quantity", (amount) => `${amount} sản phẩm`);
      renderRanking("dash-category-chart", stats.category_revenue, "revenue", money);
      const previous = stats.previous_period;
      const comparison = $("dash-previous-period");
      comparison.hidden = !previous;
      if (previous) {
        const sign = (amount, format) => `${amount > 0 ? "+" : amount < 0 ? "−" : ""}${format(Math.abs(amount))}`;
        comparison.textContent = `So với kỳ trước cùng độ dài · Doanh thu ${sign(stats.paid_revenue - previous.paid_revenue, money)} · Đơn hàng ${sign(stats.total_orders - previous.total_orders, String)}`;
      }
    }

    async function loadDashboard(query) {
      const request = ++dashboardRequest;
      const chart = $("dash-revenue-chart");
      chart.setAttribute("aria-busy", "true");
      try {
        const { stats } = await get("ajaxDashboardStats", query);
        if (request !== dashboardRequest) return false;
        dashboardQuery = query;
        all(".js-dash-range").forEach((button) => {
          const active = button.dataset.range === query.range;
          button.classList.toggle("is-active", active);
          button.setAttribute("aria-pressed", String(active));
        });
        setText("kpi-paid-revenue", money(stats.paid_revenue));
        setText("kpi-paid-orders-sub", `${stats.paid_orders_count} đơn đã thanh toán và không hủy`);
        setText("kpi-total-orders", stats.total_orders);
        setText("kpi-pending-orders-sub", `${stats.pending_orders} đơn chờ xác nhận`);
        setText("kpi-active-products", stats.active_products);
        setText("kpi-public-recipes", `${stats.total_recipes} công thức đang công khai`);
        setText("kpi-total-customers", stats.total_customers);
        setText("todo-pending-orders", stats.pending_orders);
        setText("todo-cancel-reqs", stats.pending_cancel_requests);
        setText("todo-low-stock", stats.low_stock_variants);
        setText("todo-new-contacts", stats.new_contacts);

        renderAnalytics(stats);
        $("dash-recent-orders-tbody").innerHTML = stats.recent_orders.map((order) => {
          const status = ws.ORDER_STATUS[order.status];
          const payment = ws.PAYMENT_STATUS[order.payment_status];
          return `<tr>
            <td><button type="button" class="btn btn--outline btn--sm js-admin-order-detail" data-order-id="${Number(order.id)}"><strong>#${esc(order.order_code)}</strong></button></td>
            <td><strong>${esc(order.customer_name)}</strong><div>${esc(order.customer_phone)}</div></td><td>${dateTime(order.created_at)}</td>
            <td>${money(order.total_amount)}</td><td>${ws.badge(payment?.label || order.payment_status, payment?.color)}</td>
            <td>${ws.badge(status?.label || order.status, status?.color)}</td>
          </tr>`;
        }).join("") || '<tr><td colspan="6" class="bm-empty-state">Chưa có đơn hàng.</td></tr>';
        return true;
      } catch (error) {
        if (request === dashboardRequest) fail(error);
        return false;
      } finally {
        if (request === dashboardRequest) chart.removeAttribute("aria-busy");
      }
    }

    const logLabel = (log) => bootstrap.logEventLabels[log.event_type] || log.event_type;

    function renderLogs(result) {
      logPage = result.page;
      $("admin-logs-tbody").innerHTML = result.items.map((log, index) => `<tr>
        <td>${dateTime(log.created_at)}</td><td>${esc(log.email || "—")}</td>
        <td>${ws.badge(logLabel(log), "blue")}</td><td>${esc(log.detail || "—")}</td><td><code>${esc(log.ip_address || "—")}</code></td>
        <td><button type="button" class="btn btn--outline btn--sm js-admin-view-log" data-log-index="${index}">Xem</button></td>
      </tr>`).join("") || '<tr><td colspan="6" class="bm-empty-state">Không tìm thấy nhật ký phù hợp.</td></tr>';
      const page = Number(result.page);
      const total = Number(result.total_pages);
      $("admin-logs-pager").innerHTML = result.total
        ? `<span>Trang ${page}/${total} · ${Number(result.total)} sự kiện</span><div class="bm-pagination-btns">
            <button type="button" class="bm-page-btn" data-page="${page - 1}" ${page <= 1 ? "disabled" : ""}>‹ Trước</button>
            <button type="button" class="bm-page-btn" data-page="${page + 1}" ${page >= total ? "disabled" : ""}>Sau ›</button>
          </div>` : "";
      bootstrap.securityLogs = result;
    }

    const logQuery = () => ({
      q: value("admin-log-search"),
      event_type: value("admin-log-type"),
      date_from: value("admin-log-from"),
      date_to: value("admin-log-to"),
    });

    let appliedLogFilters = logQuery();
    async function loadLogs(page, query = appliedLogFilters) {
      const request = ++logRequest;
      const body = $("admin-logs-tbody");
      body.setAttribute("aria-busy", "true");
      try {
        const result = await get("ajaxSecurityLogs", { ...query, page });
        if (request === logRequest) {
          renderLogs(result);
          appliedLogFilters = query;
        }
      } catch (error) {
        if (request === logRequest) fail(error);
      } finally {
        if (request === logRequest) body.removeAttribute("aria-busy");
      }
    }

    function validateDates(from, to, bothRequired = false) {
      if ((bothRequired && (!from || !to)) || (from && to && from > to)) {
        throw new Error("Vui lòng chọn khoảng ngày hợp lệ.");
      }
    }

    const catalogRows = ["#admin-products-tbody", '[data-panel="promotions"] tbody', '[data-panel="recipes"] tbody'];
    const sectionsToRefresh = {
      orders: ['[data-subpanel="all-orders"] tbody', '[data-subpanel="cancel-requests"]', ".js-order-subtab"],
      products: catalogRows,
      promotions: catalogRows,
      categories: ['[data-panel="categories"] tbody', ...catalogRows],
    };

    async function refreshPanel(panel) {
      if (!panel) return;
      await Promise.all([refreshRows(panel), loadDashboard(dashboardQuery), loadLogs(logPage)]);
    }

    async function refreshRows(panel) {
      const response = await fetch(app.apiUrl("admin", "index"), { cache: "no-store" });
      if (!response.ok) throw new Error("Không tải được danh sách mới.");
      const fresh = new DOMParser().parseFromString(await response.text(), "text/html");
      if (!fresh.getElementById(root.id)) throw new Error("Không tải được danh sách mới. Vui lòng kiểm tra phiên đăng nhập.");
      const selectors = sectionsToRefresh[panel] || [`[data-panel="${panel}"] tbody`];
      selectors.forEach((selector) => {
        const current = all(selector, root);
        all(selector, fresh).forEach((node, index) => {
          const target = current[index];
          if (!target) return;
          // Preserve the active tab and its filter controls.
          target.replaceChildren(...node.childNodes);
        });
      });
      if (["products", "promotions", "categories"].includes(panel)) {
        const freshData = readBootstrap(fresh);
        bootstrap.products = freshData.products;
        bootstrap.subcategories = freshData.subcategories;
      }
      const filterSelector = panel === "categories"
        ? '#admin-prod-category, #ap-cat, #admin-category-parent'
        : `[data-panel="${panel}"] select[id]`;
      all(filterSelector, fresh).forEach((select) => {
        const current = $(select.id);
        if (!current || current.type !== "select-one") return;
        const selected = current.value;
        current.replaceChildren(...select.childNodes);
        if ([...current.options].some((option) => option.value === selected)) current.value = selected;
      });
      tables.forEach((table) => applyTable(table));
    }

    async function busy(button, task) {
      if (saving.has(button) || button.disabled) return;
      saving.add(button);
      ws.setButtonLoading(button, true);
      try {
        await task();
      } catch (error) {
        fail(error);
      } finally {
        ws.setButtonLoading(button, false);
        saving.delete(button);
      }
    }

    async function mutate(action, payload, panel) {
      const response = await (payload instanceof FormData
        ? app.postForm("admin", action, payload)
        : app.postJson("admin", action, payload));
      app.showToast(response.message, "success");
      try {
        await refreshPanel(panel);
      } catch (error) {
        app.showToast(`Đã lưu. ${error.message} Hãy tải lại trang để xem kết quả.`, "error");
      }
      return response.data;
    }

    function confirmed(button, message, action, payload, panel) {
      return busy(button, async () => {
        if (await app.showConfirm(message)) await mutate(action, payload, panel);
      });
    }

    function openForm(id, form) {
      ws.markFormDirty(form, false);
      ws.openModal(id);
    }

    function setFormFields(form, record) {
      form.reset();
      for (const field of form.elements) {
        if (!field.name || field.type === "file" || !Object.hasOwn(record, field.name)) continue;
        if (field.type === "checkbox") field.checked = Boolean(Number(record[field.name]));
        else field.value = record[field.name] ?? "";
      }
    }

    function saveForm(id, action, panel, makePayload, afterSave) {
      const form = $(id);
      ws.attachDirtyTracking(form);
      form.addEventListener("submit", (event) => {
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        void busy(button, async () => {
          const payload = makePayload(form);
          form.setAttribute("aria-busy", "true");
          try {
            const result = await mutate(action, payload, panel);
            ws.markFormDirty(form, false);
            const modal = form.closest(".bm-ws-modal-backdrop");
            if (modal) await ws.closeModal(modal.id, true);
            if (id === "admin-create-priv-form") form.reset();
            afterSave?.(result);
          } finally {
            form.removeAttribute("aria-busy");
          }
        });
      });
    }

    function formData(form) {
      const payload = new FormData(form);
      all('input[type="checkbox"][name]', form).forEach((field) => {
        payload.set(field.name, field.checked ? "1" : "0");
      });
      return payload;
    }

    function jsonFields(form) {
      return Object.fromEntries(formData(form));
    }

    const field = (name, label, current, attributes = "") =>
      `<label class="bm-field"><span>${label}</span><input class="form-input" data-field="${name}" value="${esc(current)}" ${attributes}></label>`;

    function editorRow(list, markup) {
      const row = document.createElement("div");
      row.className = "bm-row-item";
      row.innerHTML = markup;
      list.append(row);
      return row;
    }

    const removeRow = '<button type="button" class="btn btn--danger btn--sm" data-editor-action="remove">Xóa dòng</button>';

    function readRow(row) {
      return Object.fromEntries(all("[data-field]", row).map((input) => [
        input.dataset.field,
        input.type === "radio" ? input.checked : input.value,
      ]));
    }

    function clearGalleryItems() {
      for (const item of galleryItems) {
        if (item.type === "new" && item.previewUrl) URL.revokeObjectURL(item.previewUrl);
      }
      galleryItems = [];
    }

    function addPendingFiles(fileList) {
      const files = [...(fileList || [])];
      if (!files.length) return;
      let pendingBytes = galleryItems.reduce((sum, it) => sum + (it.type === "new" ? (it.file?.size || 0) : 0), 0);
      const errors = [];
      let added = 0;

      for (const file of files) {
        if (galleryItems.length >= MAX_PRODUCT_IMAGES) {
          errors.push(`Mỗi sản phẩm lưu tối đa ${MAX_PRODUCT_IMAGES} hình ảnh.`);
          break;
        }
        if (!ALLOWED_IMAGE_TYPES.has(file.type)) {
          errors.push(`“${file.name}” không phải ảnh JPG, PNG hoặc WEBP.`);
          continue;
        }
        if (file.size <= 0 || file.size > MAX_IMAGE_BYTES) {
          errors.push(`“${file.name}” vượt quá giới hạn 3MB/ảnh.`);
          continue;
        }
        if (pendingBytes + file.size > MAX_BATCH_BYTES) {
          errors.push(`Tổng dung lượng ảnh mới trong một lần tải không được vượt quá 6MB.`);
          break;
        }
        pendingBytes += file.size;
        galleryItems.push({ type: "new", file, previewUrl: URL.createObjectURL(file) });
        added++;
      }

      $("ap-files").value = "";
      if (added > 0) {
        ws.markFormDirty($("admin-prod-form"), true);
      }
      renderImages();
      if (errors.length) {
        app.showToast(errors[0], "error");
      }
    }

    function renderImages() {
      const thumbnails = $("ap-existing-images");
      if (!galleryItems.length) {
        thumbnails.innerHTML = `<div style="font-size:12.5px;color:#8c6f5a;">Chưa có hình ảnh nào. Hãy tải ảnh lên bên dưới (ảnh đầu tiên sẽ là ảnh đại diện).</div>`;
        return;
      }
      thumbnails.innerHTML = galleryItems.map((item, index) => {
        const src = item.type === "existing" ? app.assetUrl(item.path) : item.previewUrl;
        const label = item.type === "new" ? `Mới: ${item.file.name}` : `Ảnh sản phẩm ${index + 1}`;
        const isMain = index === 0;
        return `
          <div class="bm-img-thumb bm-img-thumb--card ${isMain ? "is-main" : ""}" data-gallery-idx="${index}">
            <div class="bm-img-thumb__media">
              <img src="${esc(src)}" alt="${esc(label)}">
              ${isMain ? '<span class="bm-img-thumb__badge">Ảnh đại diện</span>' : ""}
              ${item.type === "new" ? '<span class="bm-img-thumb__new">Mới</span>' : ""}
            </div>
            <div class="bm-img-thumb__controls">
              <button type="button" class="bm-img-ctrl-btn" data-gallery-action="left" data-gallery-idx="${index}" ${index === 0 ? "disabled" : ""} title="Chuyển sang trái" aria-label="Chuyển ảnh ${index + 1} sang trái">&larr;</button>
              <button type="button" class="bm-img-ctrl-btn" data-gallery-action="right" data-gallery-idx="${index}" ${index === galleryItems.length - 1 ? "disabled" : ""} title="Chuyển sang phải" aria-label="Chuyển ảnh ${index + 1} sang phải">&rarr;</button>
              ${!isMain ? `<button type="button" class="bm-img-ctrl-btn bm-img-ctrl-btn--main" data-gallery-action="main" data-gallery-idx="${index}" title="Chọn làm ảnh đại diện">Ảnh chính</button>` : ""}
              <button type="button" class="bm-img-ctrl-btn bm-img-ctrl-btn--del" data-gallery-action="remove" data-gallery-idx="${index}" aria-label="Bỏ ảnh ${index + 1}" title="Xóa ảnh">&times;</button>
            </div>
          </div>`;
      }).join("");
    }

    function addProductSpec(spec = {}) {
      editorRow($("ap-specs-list"), `<div class="bm-form-grid">
          ${field("spec_key", "Tên thông số / mục *", spec.spec_key ?? "", 'required maxlength="120" placeholder="VD: Hướng dẫn sử dụng, Bảo quản..."')}
          ${field("spec_value", "Nội dung chi tiết *", spec.spec_value ?? "", 'required maxlength="500" placeholder="VD: Bảo quản nơi khô ráo, thoáng mát..."')}
        </div><div class="bm-actions-cell">${removeRow}</div>`);
    }

    function addVariant(variant = {}) {
      const list = $("ap-variants-list");
      const isNew = variant.option_index == null;
      const optionIndex = isNew ? Number(list.dataset.nextIndex) : Number(variant.option_index);
      if (optionIndex > 255) throw new Error("Sản phẩm đã dùng hết mã số biến thể.");
      list.dataset.nextIndex = String(Math.max(optionIndex + 1, Number(list.dataset.nextIndex)));
      editorRow(list, `<div class="bm-form-grid">
          ${field("short_label", "Tên quy cách *", variant.short_label, 'required maxlength="120"')}
          ${field("sku", "SKU", variant.sku, 'maxlength="64"')}
          ${field("unit_amount", "Định lượng *", variant.unit_amount ?? 1, 'required type="number" min="0.01" step="0.01"')}
          ${field("unit_type", "Đơn vị *", variant.unit_type ?? "sản phẩm", 'required maxlength="30"')}
          ${field("price", "Giá bán *", variant.price, 'required type="number" min="0" step="1"')}
          ${field("old_price", "Giá tham chiếu", variant.old_price, 'type="number" min="0" step="1"')}
          ${field("stock_qty", isNew ? "Số lượng tồn *" : "Tồn kho hiện tại", variant.stock_qty ?? 0,
            `required type="number" min="0" max="4294967295" step="1" ${isNew ? "" : "readonly"}`)}
        </div><div class="bm-actions-cell">
          <input type="hidden" data-field="option_index" value="${optionIndex}">
          ${isNew ? "" : `
            <input type="hidden" data-field="expected_stock_qty" value="${Number(variant.stock_qty)}">
            <input type="hidden" data-field="expected_price" value="${Number(variant.price)}">
            <input type="hidden" data-field="expected_old_price" value="${Number(variant.old_price)}">`}
          <label><input type="radio" name="default_variant" data-field="is_default" ${Number(variant.is_default) || !list.children.length ? "checked" : ""}> Mặc định</label>
          ${isNew ? removeRow : ""}
        </div>`);
    }

    function renderProductGroups(selected = []) {
      const list = $("ap-group-list");
      const groups = bootstrap.subcategories.filter((group) => String(group.category_id) === value("ap-cat"));
      list.innerHTML = groups.map((group) => `<label><input type="checkbox" value="${Number(group.id)}"
        ${selected.includes(Number(group.id)) ? "checked" : ""}> ${esc(group.name)}</label>`).join("");
      $("ap-group-empty").hidden = groups.length !== 0;
    }

    $("ap-cat").addEventListener("change", () => renderProductGroups());

    function openCategory(record) {
      const isGroup = record.kind === "group";
      if (isGroup && !$("admin-category-parent").options.length) {
        throw new Error("Hãy tạo một danh mục chính trước.");
      }
      const form = $("admin-category-form");
      setFormFields(form, record);
      form.elements.namedItem("id").value = record.id ?? 0;
      form.elements.namedItem("kind").value = record.kind;
      $("admin-category-parent-field").hidden = !isGroup;
      $("admin-category-parent").required = isGroup;
      $("admin-category-description-field").hidden = isGroup;
      $("admin-category-name").maxLength = isGroup ? 120 : 100;
      setText("admin-category-title", `${record.id ? "Sửa" : "Thêm"} ${isGroup ? "nhóm sản phẩm" : "danh mục chính"}`);
      openForm("admin-category-modal", form);
    }

    function openPromotion(record) {
      const form = $("admin-promotion-form");
      setFormFields(form, record);
      setText("admin-promotion-product", record.label);
      openForm("admin-promotion-modal", form);
    }

    function openProduct(product = {}) {
      const form = $("admin-prod-form");
      setFormFields(form, product);
      renderProductGroups(product.subcategory_ids || []);
      if (!product.id) {
        $("ap-unit-label").value = "gói";
      } else if (!Object.hasOwn(product, "unit_label") || !product.unit_label) {
        $("ap-unit-label").value = "sản phẩm";
      }
      setText("admin-prod-modal-title", product.id ? "Chỉnh sửa sản phẩm" : "Thêm sản phẩm mới");
      const openStockBtn = $("btn-ap-open-stock-table");
      if (openStockBtn) openStockBtn.hidden = !product.id;

      const specsList = $("ap-specs-list");
      specsList.replaceChildren();
      (product.specs || []).forEach(addProductSpec);

      const list = $("ap-variants-list");
      list.replaceChildren();
      list.dataset.nextIndex = "0";
      const variants = product.variants || [];
      variants.forEach(addVariant);
      if (!variants.length) addVariant();

      clearGalleryItems();
      galleryItems = (product.images || []).filter(Boolean).map((path) => ({ type: "existing", path }));
      renderImages();
      openForm("admin-product-modal", form);
    }

    function openCoupon(coupon = {}) {
      const form = $("admin-coupon-form");
      setFormFields(form, coupon);
      $("ac-exp").value = String(coupon.expired_at || "").replace(" ", "T").slice(0, 16);
      setText("admin-coupon-modal-title", coupon.id ? "Chỉnh sửa voucher" : "Tạo voucher mới");
      openForm("admin-coupon-modal", form);
    }

    const recipeFields = {
      id: "ar-id",
      image_path: "ar-image-path",
      title: "ar-title",
      category: "ar-cat",
      difficulty: "ar-diff",
      default_servings: "ar-serv",
      servings_unit: "ar-serv-unit",
      prep_minutes: "ar-prep",
      bake_minutes: "ar-bake",
      subtitle: "ar-sub",
    };
    const findProduct = (id) => bootstrap.products.find((product) => String(product.id) === String(id));

    function setRecipeVariants(row, selected) {
      const product = findProduct(row.querySelector('[data-field="product_id"]').value);
      const select = row.querySelector('[data-field="variant_option_index"]');
      select.replaceChildren(...(product?.variants || []).map((variant) => new Option(
        `${variant.short_label} · ${variant.unit_amount} ${variant.unit_type} · tồn ${variant.stock_qty}`,
        variant.option_index,
      )));
      if (selected != null && product && ![...select.options].some((option) => option.value === String(selected))) {
        select.add(new Option(`Quy cách cũ (${selected})`, selected));
      }
      if (selected != null) select.value = selected;
      select.disabled = !product;
      const variant = product?.variants.find((item) => String(item.option_index) === select.value);
      row.querySelector(".bm-link-warning").textContent = !product ? "Chưa liên kết sản phẩm."
        : product.is_hidden || product.stock_status !== "in_stock" || !variant?.stock_qty
          ? "Sản phẩm hoặc quy cách liên kết hiện chưa thể mua." : "";
    }

    function addRecipeItem(kind, item = {}) {
      const ingredient = kind === "ingredient";
      const list = $(ingredient ? "ar-ingredients-list" : "ar-tools-list");
      const options = bootstrap.products.map((product) =>
        `<option value="${Number(product.id)}">${esc(product.name)}${product.is_hidden ? " (đã ẩn)" : ""}</option>`
      ).join("");
      const row = editorRow(list, `<div class="bm-form-grid">
        ${ingredient ? `<input type="hidden" data-field="id" value="${Number(item.id || 0)}">` : ""}
        ${field("name", ingredient ? "Tên nguyên liệu *" : "Tên dụng cụ *", item.name, 'required maxlength="180"')}
        ${ingredient
          ? field("base_amount", "Định lượng *", item.base_amount, 'required type="number" min="0.01" step="0.01"') +
            field("unit", "Đơn vị *", item.unit, 'required maxlength="40"') +
            field("package_amount", "Định lượng mỗi gói theo đơn vị nguyên liệu", item.package_amount, 'type="number" min="0" step="0.01"')
          : field("quantity", "Số lượng *", item.quantity ?? 1, 'required type="number" min="1" max="65535" step="1"')}
        <label class="bm-field"><span>Sản phẩm liên kết</span><select class="form-input" data-field="product_id"><option value="">Chưa liên kết</option>${options}</select></label>
        <label class="bm-field"><span>Quy cách liên kết</span><select class="form-input" data-field="variant_option_index"></select></label>
        ${field(ingredient ? "note" : "description", "Ghi chú", ingredient ? item.note : item.description)}
        </div><div class="bm-actions-cell"><small class="bm-link-warning" aria-live="polite"></small>${removeRow}</div>`);
      row.querySelector('[data-field="product_id"]').value = item.product_id || "";
      setRecipeVariants(row, item.variant_option_index);
    }

    function addRecipeStep(step = "") {
      editorRow($("ar-steps-list"), `<label class="bm-field"><span>Hướng dẫn *</span>
        <textarea class="form-input" data-field="instruction" required rows="2">${esc(step)}</textarea></label>
        <div class="bm-actions-cell">
          <button type="button" class="btn btn--outline btn--sm" data-editor-action="up">Lên</button>
          <button type="button" class="btn btn--outline btn--sm" data-editor-action="down">Xuống</button>${removeRow}
        </div>`);
    }

    function openRecipe(recipe = {}) {
      const form = $("admin-recipe-form");
      form.reset();
      recipeEdit = recipe;
      Object.entries(recipeFields).forEach(([key, id]) => {
        if (Object.hasOwn(recipe, key)) $(id).value = recipe[key] ?? "";
      });
      $("ar-pub").checked = !recipe.id || Boolean(Number(recipe.is_published));
      ["ar-ingredients-list", "ar-tools-list", "ar-steps-list"].forEach((id) => $(id).replaceChildren());
      (recipe.ingredients || []).forEach((item) => addRecipeItem("ingredient", item));
      (recipe.tools || []).forEach((item) => addRecipeItem("tool", item));
      (recipe.steps || []).forEach(addRecipeStep);
      setText("admin-recipe-modal-title", recipe.id ? "Chỉnh sửa công thức" : "Thêm công thức mới");
      openForm("admin-recipe-modal", form);
    }

    function recipePayload() {
      const recipe = Object.fromEntries(Object.entries(recipeFields).map(([key, id]) => [key, value(id)]));
      const rows = (id) => [...$(id).children].map(readRow);
      Object.assign(recipe, {
        author: recipeEdit.author,
        is_published: $("ar-pub").checked,
        ingredients: rows("ar-ingredients-list"),
        tools: rows("ar-tools-list"),
        steps: rows("ar-steps-list").map((row) => row.instruction),
      });
      const timingChanged = Number(recipe.prep_minutes) !== Number(recipeEdit.prep_minutes) ||
        Number(recipe.bake_minutes) !== Number(recipeEdit.bake_minutes);
      if (!timingChanged) recipe.time_label = recipeEdit.time_label;
      if (Number(recipe.default_servings) === Number(recipeEdit.default_servings) &&
          recipe.servings_unit === recipeEdit.servings_unit) recipe.yield_label = recipeEdit.yield_label;
      const payload = new FormData();
      payload.set("recipe_json", JSON.stringify(recipe));
      const file = $("ar-image-file").files[0];
      if (file) payload.set("recipe_image", file);
      return payload;
    }

    async function renderRecipePreview() {
      const servings = $("arp-servings");
      if (!servings.reportValidity()) return;
      const id = recipePreviewId;
      const { recipe } = await get("ajaxPreviewRecipeCalc", { recipe_id: id, servings: servings.value });
      if (id !== recipePreviewId || $("admin-recipe-preview-modal").hidden) return;
      setText("admin-recipe-prev-title", `Smart Recipe-to-Cart · ${recipe.title}`);
      setText("arp-servings-unit", recipe.servings_unit);
      setText("arp-cost-summary", `Nguyên liệu ${money(recipe.estimated_ingredients_cost)} · Dụng cụ ${money(recipe.estimated_tools_cost)}`);
      function previewRows(items, ingredient) {
        return items.map((item) => {
          const quantity = ingredient ? `${item.scaled_amount} ${item.unit}` : `${item.quantity} dụng cụ`;
          const purchase = item.purchase_available
            ? `${item.product?.name || ""} · ${item.variant?.short_label || ""} × ${ingredient ? item.packs_needed : item.quantity}`
            : item.availability_note || "Chưa thể mua";
          return `<tr><td>${esc(item.name)}</td><td>${esc(quantity)}</td><td>${esc(purchase)}</td></tr>`;
        }).join("");
      }
      $("arp-body").innerHTML = `<div class="bm-table-scroll"><table>
        <thead><tr><th>Nguyên liệu / Dụng cụ</th><th>Lượng cần</th><th>Quy cách cần mua</th></tr></thead>
        <tbody>${previewRows(recipe.ingredients, true)}${previewRows(recipe.tools, false)}</tbody>
      </table></div>`;
    }

    function openBlog(post = {}) {
      const form = $("admin-blog-form");
      blogEdit = post;
      setFormFields(form, { ...post, steps_text: post.steps?.join("\n") || "" });
      const rich = post.content;
      const editor = $("ab-structured-content");
      editor.replaceChildren();
      const list = (value) => Array.isArray(value) ? value : [];
      const addText = (key, label, text) => {
        if (typeof text !== "string") return;
        editorRow(editor, `<label class="bm-field"><span>${esc(label)}</span>
          <textarea class="form-input" data-blog-field="${esc(key)}" rows="2">${esc(text)}</textarea>
          </label>`);
      };
      if (rich && Object.keys(rich).length) {
        const scalar = { hero_caption: "Chú thích ảnh đại diện", yield_note: "Khẩu phần", intro_title: "Tiêu đề mở đầu", mistakes_title: "Tiêu đề lỗi thường gặp" };
        Object.entries(scalar).forEach(([key, label]) => addText(key, label, rich[key]));
        const paragraphs = { intro_paragraphs: "Mở đầu", tips: "Mẹo", conclusion: "Lời kết" };
        for (const [key, label] of Object.entries(paragraphs)) {
          list(rich[key]).forEach((text, i) => addText(`${key}.${i}`, `${label} · đoạn ${i + 1}`, text));
        }
        list(rich.prep_groups).forEach((group, i) => {
          addText(`prep_groups.${i}.label`, `Chuẩn bị · nhóm ${i + 1}`, group?.label);
          list(group?.items).forEach((text, j) => addText(`prep_groups.${i}.items.${j}`, `Nhóm ${i + 1} · mục ${j + 1}`, text));
        });
        list(rich.step_blocks).forEach((step, i) => {
          addText(`step_blocks.${i}.title`, `Bước ${i + 1} · tiêu đề`, step?.title);
          addText(`step_blocks.${i}.caption`, `Bước ${i + 1} · chú thích ảnh`, step?.caption);
          addText(`step_blocks.${i}.video_label`, `Bước ${i + 1} · nhãn video`, step?.video_label);
          list(step?.paragraphs).forEach((text, j) => addText(`step_blocks.${i}.paragraphs.${j}`, `Bước ${i + 1} · đoạn ${j + 1}`, text));
        });
        list(rich.mistakes).forEach((mistake, i) => {
          addText(`mistakes.${i}.label`, `Lỗi ${i + 1} · tên`, mistake?.label);
          addText(`mistakes.${i}.desc`, `Lỗi ${i + 1} · mô tả`, mistake?.desc);
        });
      }
      editor.hidden = editor.childElementCount === 0;
      $("ab-simple-content").hidden = !editor.hidden;
      setText("admin-blog-modal-title", post.id ? "Chỉnh sửa bài viết" : "Viết bài Blog mới");
      openForm("admin-blog-modal", form);
    }

    function detail(id, container, entries) {
      $(container).innerHTML = entries.map(([label, content]) =>
        `<div class="bm-detail-box"><h4>${esc(label)}</h4><div style="white-space:pre-wrap">${esc(content || "—")}</div></div>`
      ).join("");
      ws.openModal(id);
    }

    let activeAdminContactId = 0;
    let adminChatGen = 0;
    let adminServerCursorId = 0;
    let activeAdminBaseContact = null;
    let adminChatPollTimer = null;
    let adminPollInFlight = false;
    let adminPendingRefresh = false;
    let adminSendInFlightGen = 0;
    const adminChatMessages = new Map();
    const ADMIN_CHAT_MAX_PAGES = 5;

    function stopAdminChatPoll() {
      if (adminChatPollTimer) {
        clearInterval(adminChatPollTimer);
        adminChatPollTimer = null;
      }
    }

    function isCurrentAdminChat(reqContactId, reqGen) {
      const modal = $("admin-contact-modal");
      return reqContactId > 0 && reqContactId === activeAdminContactId && reqGen === adminChatGen && Boolean(modal && !modal.hidden);
    }

    function resetAdminChatState() {
      adminChatGen++;
      activeAdminContactId = 0;
      adminServerCursorId = 0;
      activeAdminBaseContact = null;
      adminPollInFlight = false;
      adminPendingRefresh = false;
      adminSendInFlightGen = 0;
      adminChatMessages.clear();
      stopAdminChatPoll();
      const sendBtn = $("acnt-chat-send-btn");
      if (sendBtn) ws.setButtonLoading(sendBtn, false);
    }

    const adminContactModalEl = $("admin-contact-modal");
    if (adminContactModalEl && typeof MutationObserver !== "undefined") {
      new MutationObserver(() => {
        if (adminContactModalEl.hidden && activeAdminContactId > 0) {
          resetAdminChatState();
        }
      }).observe(adminContactModalEl, { attributes: true, attributeFilter: ["hidden"] });
    }

    function renderAdminChatBubble(item) {
      const isCustomer = String(item.sender_role || "customer") === "customer";
      const roleLabel = item.sender_role === "admin" ? "Quản trị viên" : (item.sender_role === "staff" ? "Nhân viên" : "Khách hàng");
      return `
        <div class="bm-chat-msg ${isCustomer ? "bm-chat-msg--left" : "bm-chat-msg--right"}" data-msg-id="${Number(item.id || 0)}">
          <div class="bm-chat-msg__meta">
            <strong>${esc(item.sender_name || roleLabel)}</strong>
            <span>&middot; ${esc(roleLabel)}</span>
            <span>&middot; ${esc(dateTime(item.created_at))}</span>
          </div>
          <div class="bm-chat-msg__bubble">${esc(item.message || "")}</div>
        </div>
      `;
    }

    function renderAdminChatOrdered(forceScroll = false) {
      const box = $("acnt-chat-messages");
      if (!box) return;
      const wasNearBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 80;
      const ordered = [...adminChatMessages.values()].sort((a, b) => Number(a.id || 0) - Number(b.id || 0));
      box.innerHTML = ordered.map(renderAdminChatBubble).join("");
      if (forceScroll || wasNearBottom) {
        box.scrollTop = box.scrollHeight;
      }
    }

    function applyAdminContactHeader(contact) {
      if (!contact) return;
      activeAdminBaseContact = contact;
      const handled = [contact.handled_by_name, contact.handled_at ? dateTime(contact.handled_at) : ""].filter(Boolean);
      Object.entries({
        "acnt-name": contact.full_name,
        "acnt-email": contact.email,
        "acnt-phone": contact.phone || "Không có",
        "acnt-topic": contact.topic,
        "acnt-time": dateTime(contact.created_at),
        "acnt-handled": handled.length ? `Cập nhật bởi: ${handled.join(" · ")}` : "Chưa có nhân viên xử lý",
      }).forEach(([id, text]) => setText(id, text || "—"));
      const stInfo = ws.CONTACT_STATUS[contact.status] || { label: contact.status || "Mới tiếp nhận", color: "gray" };
      const pillEl = $("acnt-status-pill");
      if (pillEl) pillEl.innerHTML = ws.badge(stInfo.label, stInfo.color);
      $("acnt-status").value = contact.status || "new";

      const canChat = Boolean(contact.is_registered_customer ?? contact.user_id);
      const guestNotice = $("acnt-guest-notice");
      const chatInput = $("acnt-chat-input");
      const chatSendBtn = $("acnt-chat-send-btn");
      if (guestNotice) guestNotice.hidden = canChat;
      if (chatInput) {
        chatInput.disabled = !canChat;
        chatInput.placeholder = canChat
          ? "Nhập tin nhắn gửi trực tiếp cho khách hàng..."
          : "Khách chưa đăng nhập — chỉ lưu ghi chú nội bộ bên dưới.";
      }
      if (chatSendBtn && adminSendInFlightGen !== adminChatGen) {
        chatSendBtn.disabled = !canChat;
      }
    }

    async function loadAdminContactThread(reqContactId, reqGen, incremental = false) {
      const box = $("acnt-chat-messages");
      const syncEl = $("acnt-chat-sync-state");
      if (!box || !isCurrentAdminChat(reqContactId, reqGen)) {
        if ($("admin-contact-modal")?.hidden) stopAdminChatPoll();
        return;
      }
      if (incremental && document.visibilityState !== "visible") return;
      if (adminPollInFlight) {
        adminPendingRefresh = true;
        return;
      }
      adminPollInFlight = true;
      if (!incremental && adminChatMessages.size === 0) {
        box.innerHTML = `<div class="bm-empty-state" style="padding:18px;">Đang tải lịch sử hội thoại...</div>`;
      }
      try {
        let fetchAfter = incremental ? adminServerCursorId : 0;
        let hasMore = false;
        let pagesFetched = 0;
        let addedAny = false;
        let resetDone = false;

        while (pagesFetched < ADMIN_CHAT_MAX_PAGES) {
          const res = await get("ajaxContactThread", {
            contact_id: reqContactId,
            after_id: fetchAfter,
          });
          if (!isCurrentAdminChat(reqContactId, reqGen)) return;

          const contact = res.contact || activeAdminBaseContact;
          applyAdminContactHeader(contact);
          if (!incremental && !resetDone) {
            adminChatMessages.clear();
            adminServerCursorId = 0;
            resetDone = true;
          }
          if (!adminChatMessages.has(0) && contact) {
            adminChatMessages.set(0, {
              id: 0,
              sender_role: "customer",
              sender_name: contact.full_name || "Khách hàng",
              message: contact.message || "",
              created_at: contact.created_at || "",
            });
            addedAny = true;
          }

          const msgs = Array.isArray(res.messages) ? res.messages : [];
          let pageMaxId = fetchAfter;
          for (const m of msgs) {
            const mid = Number(m.id || 0);
            if (mid <= 0) continue;
            if (!adminChatMessages.has(mid)) addedAny = true;
            adminChatMessages.set(mid, m);
            if (mid > pageMaxId) pageMaxId = mid;
          }
          if (pageMaxId > adminServerCursorId) {
            adminServerCursorId = pageMaxId;
          }
          fetchAfter = adminServerCursorId;
          hasMore = Boolean(res.has_more);
          pagesFetched++;
          if (!hasMore || msgs.length === 0) break;
        }

        if (!isCurrentAdminChat(reqContactId, reqGen)) return;
        if (!incremental || addedAny) {
          renderAdminChatOrdered(!incremental);
        }
        if (syncEl) {
          syncEl.textContent = hasMore ? "Còn tin nhắn mới hơn — nhấn Làm mới để tải tiếp" : "Đã đồng bộ";
        }
      } catch (err) {
        if (!isCurrentAdminChat(reqContactId, reqGen)) return;
        if (!incremental && adminChatMessages.size === 0) {
          box.innerHTML = `<div class="bm-empty-state" style="color:#b91c1c;">${esc(err.message || "Không thể tải hội thoại.")}</div>`;
        }
        if (syncEl) syncEl.textContent = "Lỗi tải dữ liệu";
      } finally {
        if (reqGen === adminChatGen) {
          adminPollInFlight = false;
          if (adminPendingRefresh && isCurrentAdminChat(reqContactId, reqGen)) {
            adminPendingRefresh = false;
            void loadAdminContactThread(reqContactId, reqGen, true);
          }
        }
      }
    }

    function openContact(contact) {
      const form = $("admin-contact-form");
      form.reset();
      resetAdminChatState();
      const nextContactId = Number(contact.id || 0);
      const nextGen = ++adminChatGen;
      activeAdminContactId = nextContactId;
      $("acnt-id").value = String(nextContactId);
      $("acnt-reply").value = contact.staff_reply || "";
      const chatInput = $("acnt-chat-input");
      if (chatInput) chatInput.value = "";
      applyAdminContactHeader(contact);
      openForm("admin-contact-modal", form);
      void loadAdminContactThread(nextContactId, nextGen, false);
      adminChatPollTimer = setInterval(() => {
        if (!isCurrentAdminChat(nextContactId, nextGen)) {
          stopAdminChatPoll();
          return;
        }
        void loadAdminContactThread(nextContactId, nextGen, true);
      }, 8000);
    }

    $("acnt-refresh-btn")?.addEventListener("click", () => {
      if (activeAdminContactId > 0) {
        void loadAdminContactThread(activeAdminContactId, adminChatGen, adminServerCursorId > 0);
      }
    });

    $("admin-contact-chat-form")?.addEventListener("submit", async (event) => {
      event.preventDefault();
      const reqContactId = activeAdminContactId;
      const reqGen = adminChatGen;
      if (!isCurrentAdminChat(reqContactId, reqGen) || adminSendInFlightGen === reqGen) return;
      const input = $("acnt-chat-input");
      const sendBtn = $("acnt-chat-send-btn");
      const text = (input?.value || "").trim();
      if (!text) {
        app.showToast("Vui lòng nhập nội dung tin nhắn gửi cho khách hàng.", "error");
        input?.focus();
        return;
      }
      adminSendInFlightGen = reqGen;
      ws.setButtonLoading(sendBtn, true, "Đang gửi...");
      try {
        const res = await app.postJson("admin", "ajaxSendContactMessage", {
          contact_id: reqContactId,
          message: text,
        });
        if (!isCurrentAdminChat(reqContactId, reqGen)) return;
        const item = res.data?.message_item;
        if (item && Number(item.id || 0) > 0) {
          // Chỉ gộp hiển thị lạc quan, KHÔNG tự đẩy adminServerCursorId để tránh bỏ sót tin đến trước đó
          adminChatMessages.set(Number(item.id), item);
          renderAdminChatOrdered(true);
        }
        if (res.data?.contact) applyAdminContactHeader(res.data.contact);
        if (input && input.value.trim() === text) input.value = "";
        app.showToast(res.message || "Đã gửi tin nhắn cho khách hàng.", "success");
        void loadAdminContactThread(reqContactId, reqGen, true);
        void refreshPanel("contacts").catch(() => {});
      } catch (err) {
        if (isCurrentAdminChat(reqContactId, reqGen)) fail(err);
      } finally {
        if (reqGen === adminChatGen) {
          adminSendInFlightGen = 0;
          ws.setButtonLoading(sendBtn, false);
        }
      }
    });

    $("acnt-chat-input")?.addEventListener("keydown", (event) => {
      if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        $("admin-contact-chat-form")?.requestSubmit();
      }
    });

    function chatbotSaved({ settings }) {
      const enabled = settings.enabled;
      const pill = $("admin-cb-status-pill");
      pill.classList.toggle("bm-badge--green", enabled);
      pill.classList.toggle("bm-badge--red", !enabled);
      pill.textContent = enabled ? "Chatbot đang bật" : "Chatbot đang tắt";
      setText("admin-cb-updated", settings.updated_at ? `Cập nhật gần nhất: ${settings.updated_at}` : "");
      all('input[name="provider"]', $("admin-chatbot-form")).forEach((input) => {
        input.closest("label").style.borderColor = input.checked ? "#70452b" : "#eadbc6";
      });
    }

    saveForm("admin-cancel-reject-form", "ajaxHandleCancelRequest", "orders", () => {
      const note = value("acr-reason").trim();
      if (!note) throw new Error("Vui lòng nhập lý do từ chối.");
      return { request_id: value("acr-request-id"), decision: "reject", admin_note: note };
    });

    saveForm("admin-category-form", "ajaxSaveCategory", "categories", jsonFields);
    saveForm("admin-promotion-form", "ajaxSavePromotion", "promotions", (form) => {
      const payload = jsonFields(form);
      if (Number(payload.sale_price) >= Number(payload.regular_price)) {
        throw new Error("Giá ưu đãi phải thấp hơn giá gốc.");
      }
      return payload;
    });
    saveForm("admin-prod-form", "ajaxSaveProduct", "products", (form) => {
      const variants = [...$("ap-variants-list").children].map(readRow);
      if (!variants.length) throw new Error("Cần ít nhất một biến thể.");
      const specs = [...$("ap-specs-list").children].map(readRow).filter((sp) => (sp.spec_key || "").trim() || (sp.spec_value || "").trim());
      const payload = formData(form);
      payload.delete("product_images[]");
      const existingImages = [];
      const imageOrder = [];
      let newIdx = 0;
      for (const item of galleryItems) {
        if (item.type === "existing") {
          existingImages.push(item.path);
          imageOrder.push({ type: "existing", path: item.path });
        } else if (item.type === "new" && item.file) {
          payload.append("product_images[]", item.file);
          imageOrder.push({ type: "new", index: newIdx++ });
        }
      }
      payload.set("variants_json", JSON.stringify(variants));
      payload.set("subcategory_ids_json", JSON.stringify(all("#ap-group-list input:checked").map((input) => Number(input.value))));
      payload.set("specs_json", JSON.stringify(specs));
      payload.set("existing_images_json", JSON.stringify(existingImages));
      payload.set("image_order_json", JSON.stringify(imageOrder));
      return payload;
    }, () => {
      clearGalleryItems();
    });

    saveForm("admin-coupon-form", "ajaxSaveCoupon", "coupons", (form) => {
      const payload = jsonFields(form);
      if (payload.discount_type === "percent" && Number(payload.discount_value) > 100) {
        throw new Error("Mức giảm theo phần trăm tối đa là 100%.");
      }
      return payload;
    });

    saveForm("admin-recipe-form", "ajaxSaveRecipe", "recipes", recipePayload);
    saveForm("admin-blog-form", "ajaxSaveBlogPost", "blog", (form) => {
      const payload = formData(form);
      for (const key of ["author", "difficulty", "recipe_slug"]) {
        if (blogEdit[key] != null) payload.set(key, blogEdit[key]);
      }
      const richFields = all("[data-blog-field]", form);
      if (richFields.length) {
        payload.set("editorial_text", JSON.stringify(Object.fromEntries(
          richFields.map((input) => [input.dataset.blogField, input.value])
        )));
      }
      return payload;
    });
    saveForm("admin-contact-form", "ajaxReplyContact", "contacts", () => ({
      contact_id: value("acnt-id"), status: value("acnt-status"), reply: value("acnt-reply"),
    }), () => {
      resetAdminChatState();
    });
    saveForm("admin-create-priv-form", "ajaxCreatePrivilegedUser", "users", (form) => {
      const payload = jsonFields(form);
      if (payload.password !== payload.confirm_password) {
        $("au-pass2").focus();
        throw new Error("Mật khẩu xác nhận không trùng khớp.");
      }
      return payload;
    });
    saveForm("admin-chatbot-form", "ajaxSaveChatbotSettings", null, jsonFields, (result) => {
      chatbotSaved(result);
      void loadLogs(logPage);
    });

    $("admin-logs-pager").addEventListener("click", (event) => {
      const button = event.target.closest("[data-page]");
      if (button && !button.disabled) void loadLogs(Number(button.dataset.page));
    });

    document.addEventListener("change", async (event) => {
      const input = event.target;
      if (input.id === "ap-files") addPendingFiles(input.files);
      if (input.matches(".js-admin-order-status")) {
        const next = input.value;
        const previous = input.options[0].value;
        input.value = previous;
        if (next === previous) return;
        input.disabled = true;
        try {
          const title = `Đơn #${input.dataset.code}`;
          const message = next === "cancelled"
            ? `${title} sẽ bị hủy và hàng sẽ được hoàn kho. Đơn đã thanh toán cần đối soát hoàn tiền riêng.`
            : `${title} sẽ chuyển sang “${ws.ORDER_STATUS[next].label}”.`;
          if (await app.showConfirm(message)) {
            await mutate("ajaxUpdateOrderStatus", { order_id: input.dataset.orderId, status: next }, "orders");
          }
        } catch (error) {
          fail(error);
        } finally {
          input.disabled = false;
        }
      }
      if (input.matches('[data-field="product_id"], [data-field="variant_option_index"]')) {
        const row = input.closest(".bm-row-item");
        const amount = row.querySelector('[data-field="package_amount"]');
        if (amount) amount.value = "";
        if (input.dataset.field === "product_id") {
          setRecipeVariants(row);
        } else {
          setRecipeVariants(row, input.value);
        }
      }
    });

    const clickActions = {
      ".js-admin-tab-btn": (button) => switchPanel(button.dataset.tab),
      "#admin-refresh-workspace": (button) => busy(button, async () => {
        const active = root.querySelector(".js-admin-panel:not([hidden])").dataset.panel;
        if (active === "overview") {
          if (!await loadDashboard(dashboardQuery)) return;
        }
        else if (active === "security-logs") await loadLogs(logPage);
        else await refreshRows(active);
        app.showToast("Đã tải dữ liệu mới.", "success");
      }),
      ".js-admin-goto": goto,
      ".js-order-subtab": (button) => switchOrderTab(button.dataset.subtab),
      ".js-dash-range": (button) => loadDashboard({ range: button.dataset.range }),
      "#dash-date-apply": () => {
        const date_from = value("dash-date-from");
        const date_to = value("dash-date-to");
        validateDates(date_from, date_to, true);
        return loadDashboard({ range: "custom", date_from, date_to });
      },
      ".js-admin-order-detail": (button) => busy(button, async () => {
        const body = $("admin-order-modal-body");
        body.textContent = "Đang tải thông tin đơn hàng…";
        ws.openModal("admin-order-modal");
        try {
          const { order } = await get("ajaxOrderDetail", { order_id: button.dataset.orderId });
          body.innerHTML = ws.renderOrderDetailHtml(order);
        } catch (error) {
          body.textContent = error.message;
          throw error;
        }
      }),
      ".js-admin-verify-pay": (button) => confirmed(button,
        button.dataset.method === "vietqr"
          ? `Xác nhận đã đối chiếu sao kê và nhận đủ ${button.dataset.amount} cho đơn #${button.dataset.code}?`
          : `Xác nhận đã thu đủ ${button.dataset.amount} tiền COD cho đơn #${button.dataset.code}?`,
        "ajaxVerifyPayment", { order_id: button.dataset.orderId }, "orders"),
      ".js-admin-cancel-approve": (button) => confirmed(button,
        `Chấp nhận hủy đơn #${button.dataset.code} và hoàn hàng vào kho?` +
        (button.dataset.paid === "1" ? " Khoản đã thu cần được đối soát hoàn tiền riêng." : ""),
        "ajaxHandleCancelRequest", { request_id: button.dataset.id, decision: "approve" }, "orders"),
      ".js-admin-cancel-reject": (button) => {
        const form = $("admin-cancel-reject-form");
        form.reset();
        $("acr-request-id").value = button.dataset.id;
        setText("acr-order-code", `#${button.dataset.code}`);
        openForm("admin-cancel-reject-modal", form);
      },
      "#btn-admin-new-prod": () => openProduct(),
      ".js-admin-edit-prod": (button) => openProduct(data(button, "prod")),
      ".js-admin-new-category": (button) => openCategory({ kind: button.dataset.kind }),
      ".js-admin-edit-category": (button) => openCategory(data(button, "entry")),
      ".js-admin-delete-category": (button) => confirmed(button, `Xóa “${button.dataset.name}”?`,
        "ajaxDeleteCategory", { id: button.dataset.id, kind: button.dataset.kind }, "categories"),
      ".js-admin-delete-prod": (button) => confirmed(button, `Xóa sản phẩm “${button.dataset.name}”?`,
        "ajaxDeleteProduct", { product_id: button.dataset.id }, "products"),
      ".js-admin-edit-promotion": (button) => openPromotion(data(button, "promotion")),
      ".js-admin-end-promotion": (button) => confirmed(button, "Kết thúc ưu đãi và khôi phục giá gốc?",
        "ajaxSavePromotion", { ...data(button, "promotion"), operation: "end" }, "promotions"),
      "#btn-ap-add-spec": () => {
        addProductSpec();
        ws.markFormDirty($("admin-prod-form"), true);
      },
      ".js-ap-preset-spec": (button) => {
        addProductSpec({ spec_key: button.dataset.key || "", spec_value: "" });
        ws.markFormDirty($("admin-prod-form"), true);
      },
      "#btn-ap-open-stock-table": async () => {
        const pid = String(value("ap-id") || "");
        if (!pid || pid === "0") return;
        const closed = await ws.closeModal("admin-product-modal", false);
        if (!closed) return;
        expandedProducts.add(pid);
        applyTable(tables.find((table) => table.panel === "products"));
        const subRow = root.querySelector(`.js-admin-var-subrow[data-parent-prod="${pid}"]`);
        subRow?.scrollIntoView({ behavior: "smooth", block: "center" });
      },
      "#btn-ap-add-variant": () => {
        addVariant();
        ws.markFormDirty($("admin-prod-form"), true);
      },
      "[data-gallery-action]": (button) => {
        const idx = Number(button.dataset.galleryIdx);
        const action = button.dataset.galleryAction;
        if (!Number.isInteger(idx) || idx < 0 || idx >= galleryItems.length) return;
        if (action === "remove") {
          const [removed] = galleryItems.splice(idx, 1);
          if (removed?.type === "new" && removed.previewUrl) URL.revokeObjectURL(removed.previewUrl);
        } else if (action === "left" && idx > 0) {
          [galleryItems[idx - 1], galleryItems[idx]] = [galleryItems[idx], galleryItems[idx - 1]];
        } else if (action === "right" && idx < galleryItems.length - 1) {
          [galleryItems[idx], galleryItems[idx + 1]] = [galleryItems[idx + 1], galleryItems[idx]];
        } else if (action === "main" && idx > 0) {
          const [chosen] = galleryItems.splice(idx, 1);
          galleryItems.unshift(chosen);
        }
        renderImages();
        ws.markFormDirty($("admin-prod-form"), true);
      },
      ".js-admin-toggle-vars": (button) => {
        const id = button.dataset.prodId;
        if (expandedProducts.has(id)) expandedProducts.delete(id);
        else expandedProducts.add(id);
        applyTable(tables.find((table) => table.panel === "products"));
      },
      ".js-admin-hide-prod": (button) => confirmed(button,
        `${button.dataset.hidden === "1" ? "Hiện lại" : "Ẩn"} sản phẩm “${button.dataset.name}”?` +
        (button.dataset.hidden === "0" && button.dataset.recipeLink === "1" ? " Công thức liên kết có thể thiếu sản phẩm để mua." : ""),
        "ajaxToggleProductVisibility", { product_id: button.dataset.id }, "products"),
      ".js-admin-quick-stock-save": (button) => {
        const row = button.closest("tr");
        const quantity = row.querySelector(".js-admin-quick-stock-inp");
        const note = row.querySelector(".js-admin-quick-stock-note");
        if (!quantity.reportValidity() || !note.reportValidity()) return;
        return confirmed(button, `Cập nhật tồn kho từ ${quantity.defaultValue} thành ${quantity.value} sản phẩm?`,
          "ajaxUpdateVariantStock", { product_id: button.dataset.productId, option_index: button.dataset.optionIndex,
            stock_qty: quantity.value, expected_qty: quantity.defaultValue, note: note.value }, "products");
      },
      ".js-admin-stock-history": (button) => busy(button, async () => {
        const { history } = await get("ajaxStockHistory", {
          product_id: button.dataset.productId, option_index: button.dataset.optionIndex,
        });
        setText("admin-stock-history-title", `Lịch sử tồn kho · ${button.dataset.variantLabel}`);
        const entries = history === null
          ? [["Lịch sử điều chỉnh", "Schema hiện tại chưa có bảng lịch sử tồn kho."]]
          : history.map((item) => [
            `${item.old_qty} → ${item.new_qty} · ${dateTime(item.created_at)}`,
            [item.adjusted_by_name, item.note].filter(Boolean).join("\n"),
          ]);
        detail("admin-stock-history-modal", "admin-stock-history-body",
          entries.length ? entries : [["Lịch sử điều chỉnh", "Chưa ghi nhận điều chỉnh nào."]]);
      }),
      "#btn-admin-new-coupon": () => openCoupon(),
      ".js-admin-edit-coupon": (button) => openCoupon(data(button, "coupon")),
      ".js-admin-toggle-coupon": (button) => confirmed(button, `${button.textContent.trim()} ưu đãi này?`,
        "ajaxToggleCoupon", { coupon_id: button.dataset.id }, "coupons"),
      "#btn-admin-new-recipe": () => openRecipe(),
      ".js-admin-edit-recipe": (button) => busy(button, async () => {
        const { recipe } = await get("ajaxGetRecipeDetail", { recipe_id: button.dataset.id });
        openRecipe(recipe);
      }),
      "#btn-ar-add-ing": () => {
        addRecipeItem("ingredient");
        ws.markFormDirty($("admin-recipe-form"), true);
      },
      "#btn-ar-add-tool": () => {
        addRecipeItem("tool");
        ws.markFormDirty($("admin-recipe-form"), true);
      },
      "#btn-ar-add-step": () => {
        addRecipeStep();
        ws.markFormDirty($("admin-recipe-form"), true);
      },
      "[data-editor-action]": (button) => {
        const row = button.closest(".bm-row-item");
        const form = row.closest("form");
        const editor = row.parentElement;
        const action = button.dataset.editorAction;
        if (action === "remove") {
          const wasDefault = row.querySelector('[data-field="is_default"]:checked');
          row.remove();
          if (wasDefault) {
            const first = editor.querySelector('[data-field="is_default"]');
            if (first) first.checked = true;
          }
        } else if (action === "up" && row.previousElementSibling) {
          row.previousElementSibling.before(row);
        } else if (action === "down" && row.nextElementSibling) {
          row.nextElementSibling.after(row);
        }
        ws.markFormDirty(form, true);
      },
      ".js-admin-preview-recipe": (button) => busy(button, async () => {
        const { recipe } = await get("ajaxGetRecipeDetail", { recipe_id: button.dataset.id });
        recipePreviewId = recipe.id;
        $("arp-servings").value = Math.min(50, Number(recipe.default_servings));
        setText("arp-servings-unit", recipe.servings_unit);
        setText("arp-cost-summary", "");
        setText("arp-body", "Đang tính quy đổi…");
        ws.openModal("admin-recipe-preview-modal");
        try {
          await renderRecipePreview();
        } catch (error) {
          setText("arp-body", error.message);
          throw error;
        }
      }),
      "#arp-run-btn": (button) => busy(button, renderRecipePreview),
      ".js-admin-toggle-recipe": (button) => confirmed(button,
        `${button.dataset.pub === "1" ? "Ẩn" : "Hiện lại"} công thức này?`,
        "ajaxToggleRecipeVisibility", { recipe_id: button.dataset.id }, "recipes"),
      "#btn-admin-new-blog": () => openBlog(),
      ".js-admin-edit-blog": (button) => openBlog(data(button, "post")),
      ".js-admin-toggle-blog": (button) => confirmed(button,
        `${button.dataset.pub === "1" ? "Ẩn" : "Hiện lại"} bài viết này?`,
        "ajaxToggleBlogVisibility", { post_id: button.dataset.id }, "blog"),
      ".js-admin-view-review": (button) => {
        const review = data(button, "review");
        detail("admin-review-modal", "arv-body", [
          ["Sản phẩm", review.product_name], ["Người đánh giá", review.reviewer_name],
          ["Đánh giá", `${review.rating} / 5 sao`], ["Nội dung", review.comment], ["Ngày gửi", dateTime(review.created_at)],
        ]);
      },
      ".js-admin-mod-review": (button) => confirmed(button, `${button.textContent.trim()} đánh giá này?`,
        "ajaxModerateReview", { review_id: button.dataset.id, status: button.dataset.status }, "reviews"),
      ".js-admin-open-contact": (button) => openContact(data(button, "contact")),
      "#admin-cb-test-btn": (button) => busy(button, async () => {
        const message = value("admin-cb-test-input").trim();
        if (!message) throw new Error("Vui lòng nhập câu hỏi thử nghiệm.");
        const output = $("admin-cb-test-output");
        output.hidden = false;
        output.textContent = "Đang kiểm tra…";
        try {
          const response = await app.postJson("admin", "ajaxTestChatbot", { ...jsonFields($("admin-chatbot-form")), message });
          const result = response.data;
          const providers = { local: "Dữ liệu nội bộ", gemini: "Google Gemini", huggingface: "Hugging Face" };
          output.textContent = [
            `${providers[result.provider_used] || result.provider_used} · ${result.latency_ms} ms`,
            result.model_used, result.fallback_reason, result.reply,
          ].filter(Boolean).join("\n");
        } catch (error) {
          output.textContent = error.message;
          throw error;
        }
      }),
      "#btn-admin-new-user": () => {
        const form = $("admin-create-priv-form");
        form.reset();
        openForm("admin-user-modal", form);
      },
      ".js-admin-lock-user": (button) => confirmed(button,
        button.dataset.locked === "1"
          ? `Mở khóa tài khoản “${button.dataset.name}”?`
          : `Khóa tài khoản “${button.dataset.name}” trong 30 ngày và kết thúc các phiên đăng nhập?`,
        "ajaxToggleUserLock", { user_id: button.dataset.id }, "users"),
      "#admin-log-filter-btn": () => {
        const query = logQuery();
        validateDates(query.date_from, query.date_to);
        return loadLogs(1, query);
      },
      ".js-admin-view-log": (button) => {
        const log = bootstrap.securityLogs.items[Number(button.dataset.logIndex)];
        if (!log) return;
        detail("admin-log-modal", "alg-body", [
          ["Sự kiện", logLabel(log)], ["Thời gian", dateTime(log.created_at)],
          ["Tài khoản liên quan", log.email], ["Địa chỉ IP", log.ip_address], ["Nội dung", log.detail],
        ]);
      },
    };

    document.addEventListener("click", async (event) => {
      for (const [selector, action] of Object.entries(clickActions)) {
        const button = event.target.closest(selector);
        if (!button || button.disabled) continue;
        try {
          await action(button);
        } catch (error) {
          fail(error);
        }
        return;
      }
    });

    renderAnalytics(bootstrap.dashboard);
    renderLogs(bootstrap.securityLogs);
  });
})();
