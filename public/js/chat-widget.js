(() => {
  if (document.getElementById("cb-root")) return;

  const css = `
  #cb-root{--c:#70452b;--c2:#c88b52;--cta:#f59e0b;--bg:#fff8ed;--border:#eadbc6;font-family:'Be Vietnam Pro',sans-serif;font-size:14px;line-height:1.5}
  #cb-root *{box-sizing:border-box;margin:0;padding:0}
  #cb-toggle,#cb-panel{position:fixed;right:16px;z-index:9999}
  #cb-toggle{bottom:20px;display:inline-flex;align-items:center;gap:8px;padding:12px 18px;border:1px solid rgba(242,217,166,0.45);border-radius:999px;background:linear-gradient(135deg,#875334,#70452b);color:#fff8ed;font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer;box-shadow:0 10px 26px rgba(74,46,25,.28);transition:transform .2s cubic-bezier(.22,1,.36,1),box-shadow .2s ease}
  #cb-toggle:hover{transform:translateY(-2px);box-shadow:0 14px 32px rgba(74,46,25,.34)}
  #cb-toggle:active{transform:scale(.97)}
  #cb-panel{bottom:78px;width:min(410px,calc(100vw - 32px));height:min(580px,calc(100vh - 104px));display:flex;flex-direction:column;overflow:hidden;background:var(--bg);color:#4a2e19;border:1px solid var(--border);border-radius:18px;box-shadow:0 20px 50px rgba(60,35,20,.26);animation:cbPopIn .22s cubic-bezier(.22,1,.36,1)}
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
  #cb-log .cb-msg{max-width:92%;padding:10px 13px;border-radius:16px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:13.5px}
  #cb-log .cb-bot{align-self:flex-start;background:#fff;border:1px solid #eadbc6;border-bottom-left-radius:4px}
  #cb-log .cb-user{align-self:flex-end;background:#70452b;color:#fff8ed;border-bottom-right-radius:4px;max-width:84%}
  #cb-log .cb-name{display:block;font-size:11px;font-weight:700;color:var(--c2);margin-bottom:3px}
  .cb-recs{margin-top:10px;padding-top:9px;border-top:1px dashed #eadbc6;display:flex;flex-direction:column;gap:8px;white-space:normal}
  .cb-recs-title{font-size:11.5px;font-weight:700;color:#70452b;letter-spacing:.01em}
  .cb-rec-card{display:flex;gap:10px;align-items:flex-start;padding:8px;border:1px solid #eadbc6;border-radius:12px;background:#fffaf2;min-width:0}
  .cb-rec-thumb{width:54px;height:54px;border-radius:8px;object-fit:cover;border:1px solid #eadbc6;flex-shrink:0;background:#fff}
  .cb-rec-body{flex:1;min-width:0;display:flex;flex-direction:column;gap:3px}
  .cb-rec-name{font-size:12.5px;font-weight:700;color:#4a2e19;line-height:1.3;overflow-wrap:anywhere}
  .cb-rec-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px;font-size:11.5px;color:#7c5c46}
  .cb-rec-price{font-weight:700;color:#70452b}
  .cb-rec-old{text-decoration:line-through;opacity:.65;font-size:11px}
  .cb-rec-stock{padding:1px 6px;border-radius:999px;background:#dcfce7;color:#166534;font-size:10.5px;font-weight:600}
  .cb-rec-reason{font-size:11.5px;color:#5c3d28;line-height:1.35;overflow-wrap:anywhere}
  .cb-rec-actions{margin-top:3px;display:flex;align-items:center;gap:8px}
  .cb-rec-link{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:999px;background:var(--cta);color:#4a2e19;font-size:11.5px;font-weight:700;text-decoration:none;transition:background-color .15s ease,color .15s ease}
  .cb-rec-link:hover{background:#d97706;color:#fff}
  #cb-form{display:flex;gap:8px;padding:10px 12px;border-top:1px solid var(--border);background:#fff}
  #cb-input{flex:1;min-width:0;padding:9px 14px;border:1.5px solid #e6d3c0;border-radius:999px;background:var(--bg);color:inherit;font:inherit;font-size:13.5px;outline:none;transition:border-color .18s ease}
  #cb-input:focus{border-color:var(--cta)}
  #cb-send{padding:0 16px;border:0;border-radius:999px;background:var(--cta);color:#4a2e19;font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer;transition:background-color .18s ease,transform .15s ease}
  #cb-send:hover{background:#d97706;color:#fff}
  #cb-send:disabled{opacity:.55;cursor:default}
  @media (max-width:768px){
    #cb-toggle{bottom:14px;right:12px;width:44px;height:44px;padding:0;justify-content:center;gap:0;box-shadow:0 8px 20px rgba(74,46,25,.26)}
    #cb-toggle span{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    #cb-panel{right:12px;bottom:68px;width:calc(100vw - 24px);height:min(500px,calc(100vh - 96px))}
    .cb-rec-thumb{width:46px;height:46px}
  }`;

  const root = document.createElement("div");
  root.id = "cb-root";
  root.innerHTML = `
    <style>${css}</style>
    <button type="button" id="cb-toggle" aria-label="Hỏi làm bánh" title="Hỏi làm bánh" aria-expanded="false" aria-controls="cb-panel">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <span>Hỏi làm bánh</span>
    </button>
    <div id="cb-panel" hidden role="dialog" aria-label="Trợ lý tư vấn làm bánh BakeMate">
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
    const val = String(rawPath || "images/logo.jpg").trim();
    if (!val || /^(javascript|data|vbscript):/i.test(val) || /^https?:\/\//i.test(val)) {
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
      const card = document.createElement("div");
      card.className = "cb-rec-card";

      const img = document.createElement("img");
      img.className = "cb-rec-thumb";
      img.alt = String(item.name || "Sản phẩm BakeMate");
      img.loading = "lazy";
      img.src = resolveSafeImageUrl(item.image);
      img.addEventListener("error", () => {
        if (!img.dataset.fallbackApplied) {
          img.dataset.fallbackApplied = "1";
          img.src = fallbackLogoUrl();
        }
      });
      card.appendChild(img);

      const body = document.createElement("div");
      body.className = "cb-rec-body";

      const nameEl = document.createElement("div");
      nameEl.className = "cb-rec-name";
      nameEl.textContent = String(item.name || "");
      body.appendChild(nameEl);

      const meta = document.createElement("div");
      meta.className = "cb-rec-meta";

      const variantLabel = String(item.variant_label || "").trim();
      if (variantLabel) {
        const varSpan = document.createElement("span");
        varSpan.textContent = variantLabel;
        meta.appendChild(varSpan);
      }

      const priceSpan = document.createElement("span");
      priceSpan.className = "cb-rec-price";
      priceSpan.textContent = formatVnd(item.price);
      meta.appendChild(priceSpan);

      if (Number(item.old_price || 0) > Number(item.price || 0)) {
        const oldSpan = document.createElement("span");
        oldSpan.className = "cb-rec-old";
        oldSpan.textContent = formatVnd(item.old_price);
        meta.appendChild(oldSpan);
      }

      if (Number(item.stock_qty || 0) > 0) {
        const stkSpan = document.createElement("span");
        stkSpan.className = "cb-rec-stock";
        stkSpan.textContent = "Còn " + String(Number(item.stock_qty));
        meta.appendChild(stkSpan);
      }
      body.appendChild(meta);

      const reasonText = String(item.reason || "").trim();
      if (reasonText) {
        const reasonEl = document.createElement("div");
        reasonEl.className = "cb-rec-reason";
        reasonEl.textContent = reasonText;
        body.appendChild(reasonEl);
      }

      const actions = document.createElement("div");
      actions.className = "cb-rec-actions";
      const link = document.createElement("a");
      link.className = "cb-rec-link";
      link.href = safeUrl;
      link.textContent = "Xem sản phẩm";
      actions.appendChild(link);
      body.appendChild(actions);

      card.appendChild(body);
      wrap.appendChild(card);
    }

    containerMsgEl.appendChild(wrap);
  }

  const add = (isUser, text) => {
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
    $("cb-log").appendChild(msg);
    scroll();
    return { msg, body };
  };

  add(false, WELCOME_TEXT);

  function togglePanel(open) {
    const panel = $("cb-panel");
    const toggle = $("cb-toggle");
    const nextState = typeof open === "boolean" ? open : panel.hidden;
    panel.hidden = !nextState;
    toggle.setAttribute("aria-expanded", nextState ? "true" : "false");
    if (nextState) $("cb-input").focus();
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
        pending.body.textContent = data.reply || "Xin lỗi, hiện chưa có phản hồi phù hợp.";
        if (Array.isArray(data.recommendations) && data.recommendations.length > 0) {
          appendRecommendations(pending.msg, data.recommendations);
        }
      } else {
        pending.body.textContent = data.error || "Không thể trả lời lúc này.";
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
