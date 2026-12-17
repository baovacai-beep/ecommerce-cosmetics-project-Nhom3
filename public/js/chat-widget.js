(() => {
  if (document.getElementById("cb-root")) return;

  const STORAGE_KEY = "bakemate_chat_state_v1";
  const MAX_PERSISTED_MESSAGES = 20;

  const css = `
  #cb-root{--c:#70452b;--c2:#c88b52;--cta:#f59e0b;--bg:#fff8ed;--border:#eadbc6;font-family:'Be Vietnam Pro',sans-serif;font-size:14px;line-height:1.5}
  :where(#cb-root *){box-sizing:border-box;margin:0;padding:0}
  #cb-toggle,#cb-panel{position:fixed;right:16px;z-index:9999}
  #cb-toggle{bottom:20px;display:inline-flex;align-items:center;gap:8px;padding:12px 18px;border:1px solid rgba(242,217,166,0.45);border-radius:999px;background:linear-gradient(135deg,#875334,#70452b);color:#fff8ed;font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer;box-shadow:0 10px 26px rgba(74,46,25,.28);transition:transform .2s cubic-bezier(.22,1,.36,1),box-shadow .2s ease}
  #cb-toggle:hover{transform:translateY(-2px);box-shadow:0 14px 32px rgba(74,46,25,.34)}
  #cb-toggle:active{transform:scale(.97)}
  #cb-badge{display:inline-flex;align-items:center;justify-content:center;min-width:19px;height:19px;padding:0 5px;border-radius:999px;background:#f59e0b;color:#4a2e19;font-size:10.5px;font-weight:800;line-height:1;box-shadow:0 2px 6px rgba(74,46,25,.24)}
  #cb-badge[hidden]{display:none}
  #cb-panel{bottom:78px;width:min(420px,calc(100vw - 32px));height:min(590px,calc(100vh - 104px));display:flex;flex-direction:column;overflow:hidden;background:var(--bg);color:#4a2e19;border:1px solid var(--border);border-radius:18px;box-shadow:0 20px 50px rgba(60,35,20,.26);animation:cbPopIn .22s cubic-bezier(.22,1,.36,1)}
  #cb-panel[hidden]{display:none}
  @keyframes cbPopIn{from{opacity:0;transform:translateY(10px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}
  #cb-head{display:flex;align-items:center;gap:10px;padding:13px 14px;background:linear-gradient(135deg,#70452b,#5b361f);color:#fff8ed;border-bottom:2px solid #f2d9a6}
  #cb-logo{width:36px;height:36px;border-radius:50%;background:#fff8ed;color:#70452b;display:grid;place-items:center;flex-shrink:0}
  #cb-head-meta{min-width:0;flex:1}
  #cb-head b{display:block;font-size:14.5px;font-weight:700;line-height:1.25}
  #cb-head small{display:block;opacity:.88;font-size:11.5px;line-height:1.25}
  #cb-head-actions{display:flex;align-items:center;gap:6px;flex-shrink:0}
  #cb-reset{background:rgba(255,248,237,.14);border:1px solid rgba(242,217,166,.35);color:#fff8ed;font-family:inherit;font-size:11.5px;font-weight:600;padding:4px 9px;border-radius:999px;cursor:pointer;transition:background-color .15s ease}
  #cb-reset:hover{background:rgba(255,248,237,.24)}
  #cb-close{background:none;border:0;color:#fff8ed;font-size:22px;line-height:1;width:30px;height:30px;border-radius:50%;cursor:pointer;display:grid;place-items:center;transition:background-color .15s ease}
  #cb-close:hover{background:rgba(255,255,255,.14)}
  #cb-quick{display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px 6px}
  .cb-chip{border:1px solid #e6c9a2;background:#fff;color:#70452b;border-radius:999px;padding:4px 10px;font-size:11.5px;font-weight:600;font-family:inherit;cursor:pointer;transition:background-color .15s ease,border-color .15s ease}
  .cb-chip:hover{background:#f2d9a6;border-color:#c88b52}
  #cb-log{flex:1;overflow-y:auto;overflow-x:hidden;padding:12px 14px;display:flex;flex-direction:column;gap:10px}
  #cb-log .cb-msg{max-width:94%;padding:10px 13px;border-radius:16px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:13.5px}
  #cb-log .cb-bot{align-self:flex-start;background:#fff;border:1px solid #eadbc6;border-bottom-left-radius:4px}
  #cb-log .cb-user{align-self:flex-end;background:#70452b;color:#fff8ed;border-bottom-right-radius:4px;max-width:84%}
  #cb-log .cb-name{display:block;font-size:11px;font-weight:700;color:var(--c2);margin-bottom:3px}
  #cb-root .cb-recs{margin-top:10px;padding-top:10px;border-top:1px dashed #eadbc6;display:flex;flex-direction:column;gap:10px;white-space:normal}
  #cb-root .cb-recs-title{font-size:11.5px;font-weight:700;color:#70452b;letter-spacing:.01em}
  #cb-root .cb-rec-card{display:grid;grid-template-columns:100px minmax(0,1fr);align-items:stretch;padding:0;overflow:hidden;border:1px solid #eadbc6;border-radius:12px;background:#fffaf2;color:#4a2e19;text-decoration:none;min-width:0;cursor:pointer;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease,background-color .18s ease}
  #cb-root .cb-rec-card:hover{transform:translateY(-1px);border-color:#c88b52;background:#fff;box-shadow:0 8px 20px rgba(112,69,43,.13)}
  #cb-root .cb-rec-card:focus-visible{outline:2px solid var(--cta);outline-offset:2px}
  #cb-root .cb-rec-thumb-wrap{width:100px;min-height:112px;align-self:stretch;overflow:hidden;background:#f7ebd9;border-right:1px solid #f0e2ce;position:relative;padding:0}
  #cb-root .cb-rec-thumb{width:100%;height:100%;object-fit:cover;object-position:center;display:block;transition:transform .22s ease}
  #cb-root .cb-rec-card:hover .cb-rec-thumb{transform:scale(1.04)}
  #cb-root .cb-rec-body{flex:1;min-width:0;display:flex;flex-direction:column;justify-content:space-between;gap:8px;padding:10px 12px 11px 12px}
  #cb-root .cb-rec-info{display:flex;flex-direction:column;gap:3px;min-width:0}
  #cb-root .cb-rec-name{font-size:13px;font-weight:700;color:#4a2e19;line-height:1.32;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere;transition:color .15s ease}
  #cb-root .cb-rec-card:hover .cb-rec-name{color:#70452b}
  #cb-root .cb-rec-variant{font-size:11.5px;font-weight:500;color:#8c674a;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  #cb-root .cb-rec-price-row{display:flex;flex-wrap:wrap;align-items:baseline;gap:6px;line-height:1.25;margin-top:2px}
  #cb-root .cb-rec-price{font-size:14px;font-weight:800;color:#70452b}
  #cb-root .cb-rec-old{text-decoration:line-through;opacity:.62;font-size:11.5px;color:#7c5c46}
  #cb-root .cb-rec-actions{margin-top:2px;display:flex;align-items:center;justify-content:flex-start}
  #cb-root .cb-rec-link{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:33px;padding:7px 13px;border-radius:9px;background:#d97706;color:#fffdf9;font-size:12px;font-weight:700;line-height:1;white-space:nowrap;transition:background-color .18s ease,transform .18s ease}
  #cb-root .cb-rec-link svg{width:13px;height:13px;flex-shrink:0;transition:transform .18s ease}
  #cb-root .cb-rec-card:hover .cb-rec-link{background:#b45309;color:#fff}
  #cb-root .cb-rec-card:hover .cb-rec-link svg{transform:translateX(2px)}
  #cb-form{display:flex;gap:8px;padding:10px 12px;border-top:1px solid var(--border);background:#fff}
  #cb-input{flex:1;min-width:0;padding:9px 14px;border:1.5px solid #e6d3c0;border-radius:999px;background:var(--bg);color:inherit;font:inherit;font-size:13.5px;outline:none;transition:border-color .18s ease}
  #cb-input:focus{border-color:var(--cta)}
  #cb-send{padding:0 16px;border:0;border-radius:999px;background:var(--cta);color:#4a2e19;font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer;transition:background-color .18s ease,transform .15s ease}
  #cb-send:hover{background:#d97706;color:#fff}
  #cb-send:disabled{opacity:.55;cursor:default}
  @media (max-width:768px){
    #cb-toggle{bottom:14px;right:12px;width:46px;height:46px;padding:0;justify-content:center;gap:0;box-shadow:0 8px 20px rgba(74,46,25,.26)}
    #cb-toggle .cb-toggle-label{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    #cb-badge{position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;font-size:10px}
    #cb-panel{right:12px;bottom:68px;width:calc(100vw - 24px);height:min(510px,calc(100vh - 96px))}
    #cb-root .cb-rec-card{grid-template-columns:82px minmax(0,1fr)}
    #cb-root .cb-rec-thumb-wrap{width:82px;min-height:102px}
    #cb-root .cb-rec-body{padding:9px 10px 10px 11px;gap:6px}
    #cb-root .cb-rec-name{font-size:12.5px}
    #cb-root .cb-rec-price{font-size:13px}
    #cb-root .cb-rec-link{min-height:32px;padding:6px 11px;font-size:11.5px}
  }`;

  const root = document.createElement("div");
  root.id = "cb-root";
  root.innerHTML = `
    <style>${css}</style>
    <button type="button" id="cb-toggle" aria-label="Hỏi làm bánh" title="Hỏi làm bánh" aria-expanded="false" aria-controls="cb-panel">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <span class="cb-toggle-label">Hỏi làm bánh</span>
      <span id="cb-badge" hidden aria-label="Tin nhắn trong phiên"></span>
    </button>
    <div id="cb-panel" hidden role="dialog" aria-label="Trợ lý mua sắm &amp; làm bánh BakeMate">
      <div id="cb-head">
        <div id="cb-logo" aria-hidden="true">
          <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2a4 4 0 0 0-4 4c0 1.2.5 2.2 1.3 3H6a2 2 0 0 0-2 2v2c0 1.1.9 2 2 2h12a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2h-3.3c.8-.8 1.3-1.8 1.3-3a4 4 0 0 0-4-4Z"/>
            <path d="M6 15v5a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2v-5"/>
          </svg>
        </div>
        <div id="cb-head-meta">
          <b>Chuyên viên BakeMate</b>
          <small>Tư vấn nguyên liệu, công thức &amp; chọn mua</small>
        </div>
        <div id="cb-head-actions">
          <button type="button" id="cb-reset" title="Bắt đầu hội thoại mới">Mới</button>
          <button type="button" id="cb-close" aria-label="Đóng">&times;</button>
        </div>
      </div>
      <div id="cb-quick">
        <button type="button" class="cb-chip" data-q="So sánh bột mì số 8, số 11 và bột mì đa dụng giúp mình">So sánh bột mì</button>
        <button type="button" class="cb-chip" data-q="Tư vấn nguyên liệu làm bánh bông lan">Nguyên liệu bông lan</button>
        <button type="button" class="cb-chip" data-q="Gợi ý bộ nguyên liệu làm bánh trong ngân sách 200.000đ">Combo 200.000đ</button>
      </div>
      <div id="cb-log" aria-live="polite"></div>
      <form id="cb-form">
        <input id="cb-input" maxlength="1000" autocomplete="off" placeholder="Hỏi nguyên liệu, định lượng, ngân sách...">
        <button type="submit" id="cb-send">Gửi</button>
      </form>
    </div>`;
  document.body.appendChild(root);

  const $ = (id) => document.getElementById(id);
  const WELCOME_TEXT = "Chào bạn! Mình là chuyên viên tư vấn làm bánh BakeMate. Bạn đang muốn làm món bánh gì, cần so sánh nguyên liệu hay tìm combo theo ngân sách nào ạ?";
  let persistedMessages = [];

  const scroll = () => {
    const log = $("cb-log");
    if (log) log.scrollTop = log.scrollHeight;
  };

  function resolveChatEndpoint() {
    if (window.BAKEMATE_PHP && window.BAKEMATE_PHP.baseUrl) {
      return String(window.BAKEMATE_PHP.baseUrl).replace(/\/+$/, "") + "/chat.php";
    }
    return "chat.php";
  }

  function resolveCsrfToken() {
    if (window.BAKEMATE_PHP && window.BAKEMATE_PHP.csrfToken) {
      return String(window.BAKEMATE_PHP.csrfToken);
    }
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? String(meta.getAttribute("content") || "") : "";
  }

  function formatVnd(amount) {
    return Number(amount || 0).toLocaleString("vi-VN") + " ₫";
  }

  function fallbackLogoUrl() {
    const base = (window.BAKEMATE_PHP && window.BAKEMATE_PHP.baseUrl)
      ? String(window.BAKEMATE_PHP.baseUrl).replace(/\/+$/, "") + "/"
      : "/";
    return base + "public/images/logo.jpg";
  }

  function resolveSafeImageUrl(rawPath) {
    const val = String(rawPath || "").trim();
    if (!val || /^\/\//.test(val) || /^(javascript|data|vbscript):/i.test(val) || /^https?:\/\//i.test(val)) {
      return fallbackLogoUrl();
    }
    if (window.BakeApp && typeof window.BakeApp.assetUrl === "function") {
      return window.BakeApp.assetUrl(val);
    }
    const clean = val.replace(/^\/+/, "");
    const normalized = clean.startsWith("public/") ? clean : "public/" + clean;
    const base = (window.BAKEMATE_PHP && window.BAKEMATE_PHP.baseUrl)
      ? String(window.BAKEMATE_PHP.baseUrl).replace(/\/+$/, "") + "/"
      : "/";
    return base + normalized;
  }

  function resolveSafeProductUrl(rawUrl) {
    try {
      const parsed = new URL(String(rawUrl || ""), window.location.origin);
      if (parsed.origin !== window.location.origin) return null;
      const c = parsed.searchParams.get("c");
      const a = parsed.searchParams.get("a");
      const id = parsed.searchParams.get("id");
      if (c === "product" && a === "detail" && /^\d+$/.test(String(id || ""))) {
        return parsed.pathname + parsed.search;
      }
    } catch (_) {}
    return null;
  }

  function sanitizeRecommendationsForStorage(items) {
    if (!Array.isArray(items) || !items.length) return [];
    const safeList = [];
    for (const item of items.slice(0, 3)) {
      if (!item || typeof item !== "object") continue;
      const safeUrl = resolveSafeProductUrl(item.url);
      if (!safeUrl) continue;
      safeList.push({
        product_id: Number(item.product_id || 0),
        name: String(item.name || "").slice(0, 140),
        variant_label: String(item.variant_label || "").slice(0, 80),
        price: Number(item.price || 0),
        old_price: Number(item.old_price || 0),
        stock_qty: Number(item.stock_qty || 0),
        image: String(item.image || "").slice(0, 260),
        reason: String(item.reason || "").slice(0, 160),
        url: safeUrl,
      });
    }
    return safeList;
  }

  function updateHistoryBadge() {
    const badge = $("cb-badge");
    if (!badge) return;
    const userTurnCount = persistedMessages.filter((m) => m && m.isUser).length;
    if (userTurnCount > 0) {
      badge.textContent = String(userTurnCount);
      badge.hidden = false;
    } else {
      badge.textContent = "";
      badge.hidden = true;
    }
  }

  function saveState() {
    try {
      const trimmed = persistedMessages.slice(-MAX_PERSISTED_MESSAGES);
      persistedMessages = trimmed;
      window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
        v: 1,
        messages: trimmed,
      }));
    } catch (_) {}
    updateHistoryBadge();
  }

  function clearSavedState() {
    persistedMessages = [];
    try {
      window.sessionStorage.removeItem(STORAGE_KEY);
    } catch (_) {}
    updateHistoryBadge();
  }

  function loadSavedState() {
    try {
      const raw = window.sessionStorage.getItem(STORAGE_KEY);
      if (!raw) return [];
      const parsed = JSON.parse(raw);
      if (!parsed || !Array.isArray(parsed.messages)) return [];
      const restored = [];
      for (const m of parsed.messages.slice(-MAX_PERSISTED_MESSAGES)) {
        if (!m || typeof m !== "object") continue;
        const text = String(m.text || "").trim();
        if (!text) continue;
        restored.push({
          isUser: Boolean(m.isUser),
          text,
          recommendations: sanitizeRecommendationsForStorage(m.recommendations),
        });
      }
      return restored;
    } catch (_) {
      return [];
    }
  }

  function appendRecommendations(containerMsgEl, items) {
    if (!containerMsgEl || !Array.isArray(items) || !items.length) return;
    const validCards = [];
    for (const item of items.slice(0, 3)) {
      if (!item || typeof item !== "object") continue;
      const safeUrl = resolveSafeProductUrl(item.url);
      if (!safeUrl) continue;
      validCards.push({ item, safeUrl });
    }
    if (!validCards.length) return;

    const wrap = document.createElement("div");
    wrap.className = "cb-recs";

    const title = document.createElement("div");
    title.className = "cb-recs-title";
    title.textContent = "Sản phẩm phù hợp gợi ý cho bạn:";
    wrap.appendChild(title);

    for (const { item, safeUrl } of validCards) {
      const productName = String(item.name || "Sản phẩm BakeMate");
      const card = document.createElement("a");
      card.className = "cb-rec-card";
      card.href = safeUrl;
      card.title = "Xem chi tiết " + productName;
      card.setAttribute("aria-label", "Xem sản phẩm " + productName + " - " + formatVnd(item.price));
      card.addEventListener("click", () => {
        saveState();
      });

      const thumbWrap = document.createElement("div");
      thumbWrap.className = "cb-rec-thumb-wrap";
      const img = document.createElement("img");
      img.className = "cb-rec-thumb";
      img.alt = productName;
      img.loading = "lazy";
      img.src = resolveSafeImageUrl(item.image);
      img.addEventListener("error", () => {
        if (!img.dataset.fallbackApplied) {
          img.dataset.fallbackApplied = "1";
          img.src = fallbackLogoUrl();
        }
      });
      thumbWrap.appendChild(img);
      card.appendChild(thumbWrap);

      const body = document.createElement("div");
      body.className = "cb-rec-body";

      const info = document.createElement("div");
      info.className = "cb-rec-info";

      const nameEl = document.createElement("div");
      nameEl.className = "cb-rec-name";
      nameEl.textContent = productName;
      info.appendChild(nameEl);

      const variantLabel = String(item.variant_label || "").trim();
      if (variantLabel) {
        const varEl = document.createElement("div");
        varEl.className = "cb-rec-variant";
        varEl.textContent = variantLabel;
        info.appendChild(varEl);
      }

      const priceRow = document.createElement("div");
      priceRow.className = "cb-rec-price-row";

      const priceSpan = document.createElement("span");
      priceSpan.className = "cb-rec-price";
      priceSpan.textContent = formatVnd(item.price);
      priceRow.appendChild(priceSpan);

      if (Number(item.old_price || 0) > Number(item.price || 0)) {
        const oldSpan = document.createElement("span");
        oldSpan.className = "cb-rec-old";
        oldSpan.textContent = formatVnd(item.old_price);
        priceRow.appendChild(oldSpan);
      }
      info.appendChild(priceRow);
      body.appendChild(info);

      const actions = document.createElement("div");
      actions.className = "cb-rec-actions";
      const cta = document.createElement("span");
      cta.className = "cb-rec-link";
      const ctaText = document.createElement("span");
      ctaText.textContent = "Xem sản phẩm";
      cta.appendChild(ctaText);
      const arrowSvg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
      arrowSvg.setAttribute("viewBox", "0 0 24 24");
      arrowSvg.setAttribute("fill", "none");
      arrowSvg.setAttribute("stroke", "currentColor");
      arrowSvg.setAttribute("stroke-width", "2.4");
      arrowSvg.setAttribute("stroke-linecap", "round");
      arrowSvg.setAttribute("stroke-linejoin", "round");
      arrowSvg.setAttribute("aria-hidden", "true");
      const pathLine = document.createElementNS("http://www.w3.org/2000/svg", "path");
      pathLine.setAttribute("d", "M5 12h14");
      const pathHead = document.createElementNS("http://www.w3.org/2000/svg", "path");
      pathHead.setAttribute("d", "m13 5 7 7-7 7");
      arrowSvg.appendChild(pathLine);
      arrowSvg.appendChild(pathHead);
      cta.appendChild(arrowSvg);
      actions.appendChild(cta);
      body.appendChild(actions);

      card.appendChild(body);
      wrap.appendChild(card);
    }

    containerMsgEl.appendChild(wrap);
  }

  const add = (isUser, text, recommendations) => {
    const msg = document.createElement("div");
    msg.className = "cb-msg " + (isUser ? "cb-user" : "cb-bot");
    if (!isUser) {
      const name = document.createElement("span");
      name.className = "cb-name";
      name.textContent = "BakeMate";
      msg.appendChild(name);
    }
    const body = document.createElement("span");
    body.textContent = text;
    msg.appendChild(body);
    if (!isUser && Array.isArray(recommendations) && recommendations.length > 0) {
      appendRecommendations(msg, recommendations);
    }
    $("cb-log").appendChild(msg);
    scroll();
    return { msg, body };
  };

  function hydrateConversation() {
    const saved = loadSavedState();
    add(false, WELCOME_TEXT);
    if (saved.length > 0) {
      persistedMessages = saved;
      for (const entry of saved) {
        add(entry.isUser, entry.text, entry.recommendations);
      }
    }
    updateHistoryBadge();
  }

  hydrateConversation();

  function togglePanel(open) {
    const panel = $("cb-panel");
    const toggle = $("cb-toggle");
    const nextState = typeof open === "boolean" ? open : panel.hidden;
    panel.hidden = !nextState;
    toggle.setAttribute("aria-expanded", nextState ? "true" : "false");
    if (nextState) {
      scroll();
      $("cb-input").focus();
    }
  }

  $("cb-toggle").onclick = () => togglePanel();
  $("cb-close").onclick = () => togglePanel(false);
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && !$("cb-panel").hidden) {
      togglePanel(false);
      $("cb-toggle").focus();
    }
  });

  $("cb-reset")?.addEventListener("click", async () => {
    if ($("cb-send").disabled) return;
    $("cb-reset").disabled = true;
    try {
      const csrfToken = resolveCsrfToken();
      const headers = {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      };
      if (csrfToken) headers["X-CSRF-Token"] = csrfToken;
      await fetch(resolveChatEndpoint(), {
        method: "POST",
        credentials: "same-origin",
        headers,
        body: JSON.stringify({ reset: true }),
      }).catch(() => {});
    } finally {
      clearSavedState();
      const log = $("cb-log");
      if (log) log.textContent = "";
      add(false, WELCOME_TEXT);
      $("cb-reset").disabled = false;
      $("cb-input").focus();
    }
  });

  async function sendChatMessage(rawText) {
    const message = String(rawText || "").trim();
    if (!message || $("cb-send").disabled) return;
    add(true, message);
    persistedMessages.push({ isUser: true, text: message, recommendations: [] });
    saveState();

    $("cb-input").value = "";
    $("cb-send").disabled = true;
    const pending = add(false, "Đang phân tích nhu cầu & tra cứu kho BakeMate...");
    try {
      const csrfToken = resolveCsrfToken();
      const headers = {
        "Content-Type": "application/json",
        "X-Requested-With": "XMLHttpRequest",
      };
      if (csrfToken) {
        headers["X-CSRF-Token"] = csrfToken;
      }
      const res = await fetch(resolveChatEndpoint(), {
        method: "POST",
        credentials: "same-origin",
        headers,
        body: JSON.stringify({ message }),
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        const replyText = data.reply || "Xin lỗi, hiện chưa có phản hồi phù hợp.";
        const safeRecs = sanitizeRecommendationsForStorage(data.recommendations);
        pending.body.textContent = replyText;
        if (safeRecs.length > 0) {
          appendRecommendations(pending.msg, safeRecs);
        }
        persistedMessages.push({
          isUser: false,
          text: replyText,
          recommendations: safeRecs,
        });
        saveState();
      } else {
        const errText = data.error || "Không thể trả lời lúc này.";
        pending.body.textContent = errText;
      }
    } catch {
      pending.body.textContent = "Không kết nối được máy chủ. Vui lòng thử lại.";
    } finally {
      $("cb-send").disabled = false;
      scroll();
    }
  }

  $("cb-form").onsubmit = (e) => {
    e.preventDefault();
    sendChatMessage($("cb-input").value);
  };

  root.querySelectorAll(".cb-chip").forEach((chip) => {
    chip.addEventListener("click", () => {
      sendChatMessage(chip.dataset.q || chip.textContent);
    });
  });
})();
