(() => {
  if (document.getElementById("cb-root")) return;

  const css = `
  #cb-root{--c:#70452b;--c2:#c88b52;--cta:#f59e0b;--bg:#fff8ed;--border:#eadbc6;font-family:'Be Vietnam Pro',sans-serif;font-size:14px;line-height:1.5}
  #cb-root *{box-sizing:border-box;margin:0;padding:0}
  #cb-toggle,#cb-panel{position:fixed;right:16px;z-index:9999}
  #cb-toggle{bottom:20px;display:inline-flex;align-items:center;gap:8px;padding:12px 18px;border:1px solid rgba(242,217,166,0.45);border-radius:999px;background:linear-gradient(135deg,#875334,#70452b);color:#fff8ed;font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer;box-shadow:0 10px 26px rgba(74,46,25,.28);transition:transform .2s cubic-bezier(.22,1,.36,1),box-shadow .2s ease}
  #cb-toggle:hover{transform:translateY(-2px);box-shadow:0 14px 32px rgba(74,46,25,.34)}
  #cb-toggle:active{transform:scale(.97)}
  #cb-panel{bottom:78px;width:min(380px,calc(100vw - 44px));height:min(530px,calc(100vh - 108px));display:flex;flex-direction:column;overflow:hidden;background:var(--bg);color:#4a2e19;border:1px solid var(--border);border-radius:18px;box-shadow:0 20px 50px rgba(60,35,20,.26);animation:cbPopIn .22s cubic-bezier(.22,1,.36,1)}
  #cb-panel[hidden]{display:none}
  @keyframes cbPopIn{from{opacity:0;transform:translateY(10px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}
  #cb-head{display:flex;align-items:center;gap:10px;padding:14px 16px;background:linear-gradient(135deg,#70452b,#5b361f);color:#fff8ed;border-bottom:2px solid #f2d9a6}
  #cb-logo{width:36px;height:36px;border-radius:50%;background:#fff8ed;color:#70452b;display:grid;place-items:center;flex-shrink:0}
  #cb-head b{display:block;font-size:14.5px;font-weight:700}
  #cb-head small{opacity:.88;font-size:11.5px}
  #cb-close{margin-left:auto;background:none;border:0;color:#fff8ed;font-size:22px;line-height:1;width:30px;height:30px;border-radius:50%;cursor:pointer;display:grid;place-items:center;transition:background-color .15s ease}
  #cb-close:hover{background:rgba(255,255,255,.14)}
  #cb-quick{display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px 0}
  .cb-chip{border:1px solid #e6c9a2;background:#fff;color:#70452b;border-radius:999px;padding:4px 10px;font-size:11.5px;font-weight:600;font-family:inherit;cursor:pointer;transition:background-color .15s ease,border-color .15s ease}
  .cb-chip:hover{background:#f2d9a6;border-color:#c88b52}
  #cb-log{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px}
  #cb-log .cb-msg{max-width:86%;padding:10px 14px;border-radius:16px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:13.5px}
  #cb-log .cb-bot{align-self:flex-start;background:#fff;border:1px solid #eadbc6;border-bottom-left-radius:4px}
  #cb-log .cb-user{align-self:flex-end;background:#70452b;color:#fff8ed;border-bottom-right-radius:4px}
  #cb-log .cb-name{display:block;font-size:11px;font-weight:700;color:var(--c2);margin-bottom:2px}
  #cb-form{display:flex;gap:8px;padding:10px 12px;border-top:1px solid var(--border);background:#fff}
  #cb-input{flex:1;min-width:0;padding:9px 14px;border:1.5px solid #e6d3c0;border-radius:999px;background:var(--bg);color:inherit;font:inherit;font-size:13.5px;outline:none;transition:border-color .18s ease}
  #cb-input:focus{border-color:var(--cta)}
  #cb-send{padding:0 16px;border:0;border-radius:999px;background:var(--cta);color:#4a2e19;font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer;transition:background-color .18s ease,transform .15s ease}
  #cb-send:hover{background:#d97706;color:#fff}
  #cb-send:disabled{opacity:.55;cursor:default}
  @media (max-width:768px){
    #cb-toggle{bottom:14px;right:12px;width:44px;height:44px;padding:0;justify-content:center;gap:0;box-shadow:0 8px 20px rgba(74,46,25,.26)}
    #cb-toggle span{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    #cb-panel{right:12px;bottom:68px;width:calc(100vw - 24px);height:min(480px,calc(100vh - 96px))}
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
        <div><b>Trợ lý BakeMate</b><small>Tư vấn công thức &amp; nguyên liệu</small></div>
        <button type="button" id="cb-close" aria-label="Đóng">&times;</button>
      </div>
      <div id="cb-quick">
        <button type="button" class="cb-chip" data-q="Bột mì số 8 khác gì số 11?">Bột mì số 8 vs 11</button>
        <button type="button" class="cb-chip" data-q="Cách làm Bánh cupcake Matcha">Cupcake Matcha</button>
        <button type="button" class="cb-chip" data-q="Thanh toán VietQR MB Bank như thế nào?">Thanh toán VietQR</button>
      </div>
      <div id="cb-log" aria-live="polite"></div>
      <form id="cb-form">
        <input id="cb-input" maxlength="1000" autocomplete="off" placeholder="Nhập câu hỏi làm bánh...">
        <button type="submit" id="cb-send">Gửi</button>
      </form>
    </div>`;
  document.body.appendChild(root);

  const $ = (id) => document.getElementById(id);
  const scroll = () => {
    const log = $("cb-log");
    if (log) log.scrollTop = log.scrollHeight;
  };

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
    return body;
  };

  add(false, "Chào bạn! Mình có thể tư vấn công thức làm bánh, nguyên liệu, giá bán hoặc cách thanh toán tại BakeMate.");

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
    }
  });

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

  async function sendChatMessage(rawText) {
    const message = String(rawText || "").trim();
    if (!message || $("cb-send").disabled) return;
    add(true, message);
    $("cb-input").value = "";
    $("cb-send").disabled = true;
    const pending = add(false, "Đang tìm thông tin...");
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
      const data = await res.json();
      pending.textContent = res.ok ? (data.reply || "") : (data.error || "Không thể trả lời lúc này.");
    } catch {
      pending.textContent = "Không kết nối được máy chủ.";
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
