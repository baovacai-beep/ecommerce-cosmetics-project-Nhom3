(() => {
  if (document.getElementById("cb-root")) return;

  const STORAGE_KEY = "bakemate_chat_state_v1";
  const GREET_DISMISS_KEY = "bakemate_chat_greet_dismissed_v1";
  const MAX_PERSISTED_MESSAGES = 20;
  const MASCOT_ASSET_VER = "20261217";

  const MASCOT_STATES = {
    idle: "images/chatbot/mascot-idle.webp",
    listening: "images/chatbot/mascot-listening.webp",
    thinking: "images/chatbot/mascot-thinking.webp",
    success: "images/chatbot/mascot-success.webp",
    error: "images/chatbot/mascot-idle.webp",
  };

  const css = `
  #cb-root{--c:#70452b;--c2:#c88b52;--cta:#f59e0b;--bg:#fff8ed;--border:#eadbc6;font-family:'Be Vietnam Pro',sans-serif;font-size:14px;line-height:1.5}
  :where(#cb-root *){box-sizing:border-box;margin:0;padding:0}
  #cb-launcher-wrap{position:fixed;right:16px;bottom:20px;z-index:9999;display:flex;flex-direction:column;align-items:flex-end;gap:8px;pointer-events:none}
  #cb-greeting{position:relative;pointer-events:auto;display:inline-flex;align-items:center;gap:8px;max-width:250px;padding:8px 10px 8px 13px;border-radius:14px;background:#fffdf9;color:#4a2e19;border:1px solid #eadbc6;font-size:12.5px;font-weight:600;line-height:1.35;box-shadow:0 10px 26px rgba(74,46,25,.18);opacity:0;transform:translateY(6px) scale(.97);transition:opacity .26s ease,transform .26s cubic-bezier(.22,1,.36,1)}
  #cb-greeting.is-visible{opacity:1;transform:translateY(0) scale(1)}
  #cb-greeting[hidden]{display:none}
  #cb-greeting::after{content:"";position:absolute;right:24px;bottom:-6px;width:10px;height:10px;background:#fffdf9;border-right:1px solid #eadbc6;border-bottom:1px solid #eadbc6;transform:rotate(45deg)}
  #cb-greeting-text{cursor:pointer}
  #cb-greeting-close{background:none;border:0;color:#8c674a;font-size:15px;line-height:1;width:20px;height:20px;border-radius:50%;cursor:pointer;display:grid;place-items:center;flex-shrink:0;transition:background-color .15s ease,color .15s ease}
  #cb-greeting-close:hover{background:#f7ebd9;color:#4a2e19}
  #cb-toggle{position:relative;pointer-events:auto;display:inline-flex;align-items:center;gap:8px;padding:10px 18px 10px 58px;min-height:46px;border:1px solid rgba(242,217,166,0.52);border-radius:999px;background:linear-gradient(135deg,#875334,#70452b);color:#fff8ed;font-family:inherit;font-size:13.5px;font-weight:700;cursor:pointer;box-shadow:0 10px 26px rgba(74,46,25,.3);transition:transform .2s cubic-bezier(.22,1,.36,1),box-shadow .2s ease}
  #cb-toggle:hover{transform:translateY(-2px);box-shadow:0 14px 32px rgba(74,46,25,.36)}
  #cb-toggle:active{transform:scale(.97)}
  #cb-toggle:focus-visible{outline:2px solid var(--cta);outline-offset:3px}
  #cb-toggle-mascot{position:absolute;left:4px;bottom:0;width:54px;height:54px;object-fit:contain;pointer-events:none;user-select:none;filter:drop-shadow(0 3px 6px rgba(60,35,20,.26));transform-origin:bottom center;animation:cbLauncherIdle 4.2s ease-in-out infinite}
  #cb-toggle:hover #cb-toggle-mascot{animation:cbLauncherWave .65s ease-in-out}
  #cb-badge{display:inline-flex;align-items:center;justify-content:center;min-width:19px;height:19px;padding:0 5px;border-radius:999px;background:#f59e0b;color:#4a2e19;font-size:10.5px;font-weight:800;line-height:1;box-shadow:0 2px 6px rgba(74,46,25,.24)}
  #cb-badge[hidden]{display:none}
  #cb-panel-shell{position:fixed;right:16px;bottom:78px;z-index:9999;width:min(420px,calc(100vw - 32px));height:min(540px,calc(100vh - 196px));opacity:0;transform:translateY(14px) scale(.97);transition:opacity .24s ease,transform .24s cubic-bezier(.22,1,.36,1)}
  #cb-panel-shell.is-open{opacity:1;transform:translateY(0) scale(1)}
  #cb-panel-shell[hidden]{display:none}
  #cb-mascot-stage{position:absolute;top:-110px;left:12px;width:124px;height:124px;z-index:4;pointer-events:none;user-select:none;display:flex;align-items:flex-end;justify-content:center;transition:transform .24s cubic-bezier(.22,1,.36,1),opacity .22s ease}
  #cb-mascot-img{width:100%;height:100%;object-fit:contain;object-position:bottom center;display:block;pointer-events:none;filter:drop-shadow(0 6px 12px rgba(74,46,25,.22));transform-origin:bottom center;will-change:transform}
  #cb-mascot-stage[data-state="idle"] #cb-mascot-img{animation:cbMascotIdle 3.6s ease-in-out infinite}
  #cb-mascot-stage[data-state="listening"] #cb-mascot-img{animation:cbMascotListen 1.8s ease-in-out infinite}
  #cb-mascot-stage[data-state="thinking"] #cb-mascot-img{animation:cbMascotThink 1.9s ease-in-out infinite}
  #cb-mascot-stage[data-state="success"] #cb-mascot-img{animation:cbMascotSuccess .62s cubic-bezier(.22,1,.36,1) 1}
  #cb-mascot-stage[data-state="error"] #cb-mascot-img{animation:cbMascotError .46s ease-in-out 1}
  #cb-mascot-dots{position:absolute;top:10px;right:-14px;display:inline-flex;align-items:center;gap:4px;padding:5px 9px;border-radius:999px;background:#fffdf9;border:1px solid #eadbc6;box-shadow:0 4px 12px rgba(74,46,25,.16);opacity:0;transform:scale(.85);transition:opacity .2s ease,transform .2s ease;pointer-events:none}
  #cb-mascot-stage[data-state="thinking"] #cb-mascot-dots{opacity:1;transform:scale(1)}
  #cb-mascot-dots i{width:5px;height:5px;border-radius:50%;background:#c88b52;display:block;animation:cbDotBounce 1.15s ease-in-out infinite}
  #cb-mascot-dots i:nth-child(2){animation-delay:.16s}
  #cb-mascot-dots i:nth-child(3){animation-delay:.32s}
  #cb-panel{width:100%;height:100%;display:flex;flex-direction:column;overflow:hidden;background:var(--bg);color:#4a2e19;border:1px solid var(--border);border-radius:18px;box-shadow:0 20px 50px rgba(60,35,20,.26)}
  #cb-head{position:relative;z-index:2;display:flex;align-items:center;gap:10px;padding:18px 14px 13px 16px;background:linear-gradient(135deg,#70452b,#5b361f);color:#fff8ed;border-bottom:2px solid #f2d9a6}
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
  #cb-root .cb-chip{border:1px solid #e6c9a2;background:#fff;color:#70452b;border-radius:999px;padding:4px 10px;font-size:11.5px;font-weight:600;font-family:inherit;cursor:pointer;transition:background-color .15s ease,border-color .15s ease}
  #cb-root .cb-chip:hover{background:#f2d9a6;border-color:#c88b52}
  #cb-log{flex:1;overflow-y:auto;overflow-x:hidden;padding:12px 14px;display:flex;flex-direction:column;gap:10px;scroll-behavior:smooth}
  #cb-log .cb-msg{max-width:94%;padding:10px 13px;border-radius:16px;white-space:pre-wrap;overflow-wrap:anywhere;font-size:13.5px;line-height:1.58}
  #cb-log .cb-msg.is-fresh{animation:cbMsgIn .22s cubic-bezier(.22,1,.36,1)}
  #cb-log .cb-bot{align-self:flex-start;background:#fff;border:1px solid #eadbc6;border-bottom-left-radius:4px}
  #cb-log .cb-user{align-self:flex-end;background:#70452b;color:#fff8ed;border-bottom-right-radius:4px;max-width:84%}
  #cb-log .cb-name{display:block;font-size:11px;font-weight:700;color:var(--c2);margin-bottom:3px}
  #cb-root .cb-typing{display:inline-flex;align-items:center;gap:6px;color:#8c674a;font-size:12.5px}
  #cb-root .cb-typing-dots{display:inline-flex;align-items:center;gap:3px}
  #cb-root .cb-typing-dots i{width:5px;height:5px;border-radius:50%;background:#c88b52;display:block;animation:cbDotBounce 1.1s ease-in-out infinite}
  #cb-root .cb-typing-dots i:nth-child(2){animation-delay:.16s}
  #cb-root .cb-typing-dots i:nth-child(3){animation-delay:.32s}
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
  @keyframes cbLauncherIdle{0%,84%,100%{transform:translateY(0) rotate(0deg)}88%{transform:translateY(-3px) rotate(-4deg)}92%{transform:translateY(-1px) rotate(3deg)}96%{transform:translateY(-2px) rotate(-2deg)}}
  @keyframes cbLauncherWave{0%,100%{transform:translateY(0) rotate(0deg)}35%{transform:translateY(-4px) rotate(-6deg)}70%{transform:translateY(-2px) rotate(5deg)}}
  @keyframes cbMascotIdle{0%,100%{transform:translateY(0)}50%{transform:translateY(-3px)}}
  @keyframes cbMascotListen{0%,100%{transform:translateY(-2px) rotate(-2.5deg)}50%{transform:translateY(-4px) rotate(2deg)}}
  @keyframes cbMascotThink{0%,100%{transform:translateY(0) rotate(-1.5deg)}50%{transform:translateY(-4px) rotate(1.5deg)}}
  @keyframes cbMascotSuccess{0%{transform:translateY(0) scale(1)}35%{transform:translateY(-9px) scale(1.06)}70%{transform:translateY(-2px) scale(.99)}100%{transform:translateY(0) scale(1)}}
  @keyframes cbMascotError{0%,100%{transform:translateX(0)}25%{transform:translateX(-4px)}55%{transform:translateX(4px)}80%{transform:translateX(-2px)}}
  @keyframes cbDotBounce{0%,80%,100%{transform:translateY(0);opacity:.45}40%{transform:translateY(-3.5px);opacity:1}}
  @keyframes cbMsgIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:translateY(0)}}
  @media (max-width:768px){
    #cb-launcher-wrap{bottom:14px;right:12px;gap:6px}
    #cb-greeting{max-width:210px;padding:7px 8px 7px 11px;font-size:12px}
    #cb-greeting::after{right:18px}
    #cb-toggle{padding:8px 13px 8px 46px;min-height:42px;font-size:12.5px;box-shadow:0 8px 20px rgba(74,46,25,.28)}
    #cb-toggle-mascot{left:2px;bottom:0;width:44px;height:44px}
    #cb-badge{min-width:18px;height:18px;font-size:10px}
    #cb-panel-shell{right:12px;bottom:64px;width:calc(100vw - 24px);height:min(460px,calc(100vh - 165px))}
    #cb-mascot-stage{top:-58px;left:10px;width:74px;height:74px}
    #cb-mascot-dots{top:4px;right:-10px;padding:4px 7px}
    #cb-root .cb-rec-card{grid-template-columns:82px minmax(0,1fr)}
    #cb-root .cb-rec-thumb-wrap{width:82px;min-height:102px}
    #cb-root .cb-rec-body{padding:9px 10px 10px 11px;gap:6px}
    #cb-root .cb-rec-name{font-size:12.5px}
    #cb-root .cb-rec-price{font-size:13px}
    #cb-root .cb-rec-link{min-height:32px;padding:6px 11px;font-size:11.5px}
  }
  @media (max-width:360px){
    #cb-toggle .cb-toggle-label{display:none}
    #cb-toggle{padding:6px 10px;width:52px;height:48px;justify-content:center}
    #cb-toggle-mascot{left:4px;width:44px;height:44px}
    #cb-badge{position:absolute;top:-5px;right:-4px}
    #cb-mascot-stage{top:-50px;width:64px;height:64px}
  }
  @media (max-height:620px){
    #cb-panel-shell{height:calc(100vh - 140px)}
    #cb-mascot-stage{top:-46px;width:60px;height:60px}
  }
  @media (max-height:480px){
    #cb-mascot-stage{display:none}
  }
  @media (prefers-reduced-motion:reduce){
    #cb-root *, #cb-root *::before, #cb-root *::after{animation:none !important;transition:none !important}
  }`;

  const root = document.createElement("div");
  root.id = "cb-root";

  function fallbackLogoUrl() {
    const base = (window.BAKEMATE_PHP && window.BAKEMATE_PHP.baseUrl)
      ? String(window.BAKEMATE_PHP.baseUrl).replace(/\/+$/, "") + "/"
      : "/";
    return base + "public/images/logo.jpg";
  }

  function resolveSafeImageUrl(rawPath, versionTag) {
    const val = String(rawPath || "").trim();
    if (!val || /^\/\//.test(val) || /^(javascript|data|vbscript):/i.test(val) || /^https?:\/\//i.test(val)) {
      return fallbackLogoUrl();
    }
    let resolved = "";
    if (window.BakeApp && typeof window.BakeApp.assetUrl === "function") {
      resolved = window.BakeApp.assetUrl(val);
    } else {
      const clean = val.replace(/^\/+/, "");
      const normalized = clean.startsWith("public/") ? clean : "public/" + clean;
      const base = (window.BAKEMATE_PHP && window.BAKEMATE_PHP.baseUrl)
        ? String(window.BAKEMATE_PHP.baseUrl).replace(/\/+$/, "") + "/"
        : "/";
      resolved = base + normalized;
    }
    if (versionTag && !resolved.includes("?v=")) {
      resolved += (resolved.includes("?") ? "&" : "?") + "v=" + encodeURIComponent(versionTag);
    }
    return resolved;
  }

  const mascotUrls = {
    idle: resolveSafeImageUrl(MASCOT_STATES.idle, MASCOT_ASSET_VER),
    listening: resolveSafeImageUrl(MASCOT_STATES.listening, MASCOT_ASSET_VER),
    thinking: resolveSafeImageUrl(MASCOT_STATES.thinking, MASCOT_ASSET_VER),
    success: resolveSafeImageUrl(MASCOT_STATES.success, MASCOT_ASSET_VER),
    error: resolveSafeImageUrl(MASCOT_STATES.error, MASCOT_ASSET_VER),
  };

  root.innerHTML = `
    <style>${css}</style>
    <div id="cb-launcher-wrap">
      <div id="cb-greeting" hidden role="status" aria-live="polite">
        <span id="cb-greeting-text">Bạn muốn làm bánh gì hôm nay?</span>
        <button type="button" id="cb-greeting-close" aria-label="Ẩn lời chào">&times;</button>
      </div>
      <button type="button" id="cb-toggle" aria-label="Hỏi làm bánh" title="Hỏi làm bánh cùng Mèo BakeMate" aria-expanded="false" aria-controls="cb-panel">
        <img id="cb-toggle-mascot" alt="" aria-hidden="true" decoding="async" />
        <span class="cb-toggle-label">Hỏi làm bánh</span>
        <span id="cb-badge" hidden aria-label="Tin nhắn trong phiên"></span>
      </button>
    </div>
    <div id="cb-panel-shell" hidden>
      <div id="cb-mascot-stage" data-state="idle" aria-hidden="true">
        <img id="cb-mascot-img" alt="" decoding="async" />
        <span id="cb-mascot-dots"><i></i><i></i><i></i></span>
      </div>
      <div id="cb-panel" role="dialog" aria-label="Trợ lý mua sắm &amp; làm bánh BakeMate">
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
      </div>
    </div>`;
  document.body.appendChild(root);

  const $ = (id) => document.getElementById(id);
  const WELCOME_TEXT = "Chào bạn! Mình là chuyên viên tư vấn làm bánh BakeMate. Bạn đang muốn làm món bánh gì, cần so sánh nguyên liệu hay tìm combo theo ngân sách nào ạ?";
  let persistedMessages = [];
  let currentMascotState = "idle";
  let mascotReturnTimer = null;
  let panelCloseTimer = null;
  let greetShowTimer = null;
  let greetHideTimer = null;
  let preloadedMascots = false;

  const toggleMascotImg = $("cb-toggle-mascot");
  const stageMascotImg = $("cb-mascot-img");
  if (toggleMascotImg) toggleMascotImg.src = mascotUrls.idle;
  if (stageMascotImg) stageMascotImg.src = mascotUrls.idle;

  function preloadMascotSprites() {
    if (preloadedMascots) return;
    preloadedMascots = true;
    for (const key of ["idle", "listening", "thinking", "success"]) {
      const preload = new Image();
      preload.src = mascotUrls[key];
    }
  }

  function clearMascotTimer() {
    if (mascotReturnTimer) {
      clearTimeout(mascotReturnTimer);
      mascotReturnTimer = null;
    }
  }

  function setMascotState(nextState, autoReturnMs) {
    const valid = Object.prototype.hasOwnProperty.call(mascotUrls, nextState) ? nextState : "idle";
    clearMascotTimer();
    currentMascotState = valid;
    const stage = $("cb-mascot-stage");
    const img = $("cb-mascot-img");
    if (stage) {
      stage.setAttribute("data-state", valid);
    }
    if (img && img.src !== mascotUrls[valid]) {
      img.src = mascotUrls[valid];
    }
    if (typeof autoReturnMs === "number" && autoReturnMs > 0) {
      mascotReturnTimer = setTimeout(() => {
        if (currentMascotState === valid) {
          const inp = $("cb-input");
          const hasDraft = inp && document.activeElement === inp && String(inp.value || "").trim() !== "";
          setMascotState(hasDraft ? "listening" : "idle");
        }
      }, autoReturnMs);
    }
  }

  function hideGreeting(rememberDismiss) {
    if (greetShowTimer) {
      clearTimeout(greetShowTimer);
      greetShowTimer = null;
    }
    if (greetHideTimer) {
      clearTimeout(greetHideTimer);
      greetHideTimer = null;
    }
    const g = $("cb-greeting");
    if (g) {
      g.classList.remove("is-visible");
      g.hidden = true;
    }
    if (rememberDismiss) {
      try {
        window.sessionStorage.setItem(GREET_DISMISS_KEY, "1");
      } catch (_) {}
    }
  }

  function scheduleGentleGreeting() {
    let dismissed = false;
    try {
      dismissed = window.sessionStorage.getItem(GREET_DISMISS_KEY) === "1";
    } catch (_) {}
    if (dismissed || persistedMessages.length > 0) return;

    greetShowTimer = setTimeout(() => {
      const shell = $("cb-panel-shell");
      const g = $("cb-greeting");
      if (!g || (shell && !shell.hidden)) return;
      g.hidden = false;
      requestAnimationFrame(() => g.classList.add("is-visible"));
      greetHideTimer = setTimeout(() => {
        hideGreeting(true);
      }, 9000);
    }, 1200);
  }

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

  function createTypingIndicator() {
    const wrap = document.createElement("span");
    wrap.className = "cb-typing";
    const label = document.createElement("span");
    label.textContent = "Đang tra cứu công thức & kho BakeMate";
    const dots = document.createElement("span");
    dots.className = "cb-typing-dots";
    dots.setAttribute("aria-hidden", "true");
    dots.appendChild(document.createElement("i"));
    dots.appendChild(document.createElement("i"));
    dots.appendChild(document.createElement("i"));
    wrap.appendChild(label);
    wrap.appendChild(dots);
    return wrap;
  }

  const add = (isUser, text, recommendations, isFresh) => {
    const msg = document.createElement("div");
    msg.className = "cb-msg " + (isUser ? "cb-user" : "cb-bot") + (isFresh ? " is-fresh" : "");
    if (!isUser) {
      const name = document.createElement("span");
      name.className = "cb-name";
      name.textContent = "BakeMate";
      msg.appendChild(name);
    }
    const body = document.createElement("span");
    if (text === "__TYPING__") {
      body.appendChild(createTypingIndicator());
    } else {
      body.textContent = text;
    }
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
    add(false, WELCOME_TEXT, [], false);
    if (saved.length > 0) {
      persistedMessages = saved;
      for (const entry of saved) {
        add(entry.isUser, entry.text, entry.recommendations, false);
      }
    }
    updateHistoryBadge();
    scheduleGentleGreeting();
  }

  hydrateConversation();

  function togglePanel(open) {
    const shell = $("cb-panel-shell");
    const toggle = $("cb-toggle");
    if (!shell || !toggle) return;
    const isCurrentlyOpen = !shell.hidden && shell.classList.contains("is-open");
    const nextState = typeof open === "boolean" ? open : !isCurrentlyOpen;

    if (panelCloseTimer) {
      clearTimeout(panelCloseTimer);
      panelCloseTimer = null;
    }

    if (nextState) {
      preloadMascotSprites();
      hideGreeting(true);
      shell.hidden = false;
      requestAnimationFrame(() => shell.classList.add("is-open"));
      toggle.setAttribute("aria-expanded", "true");
      if (currentMascotState !== "thinking") {
        setMascotState("idle");
      }
      scroll();
      $("cb-input")?.focus();
    } else {
      shell.classList.remove("is-open");
      toggle.setAttribute("aria-expanded", "false");
      if (currentMascotState !== "thinking") {
        setMascotState("idle");
      }
      const reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      if (reduced) {
        shell.hidden = true;
      } else {
        panelCloseTimer = setTimeout(() => {
          shell.hidden = true;
          panelCloseTimer = null;
        }, 230);
      }
    }
  }

  $("cb-toggle").onclick = () => togglePanel();
  $("cb-close").onclick = () => togglePanel(false);
  $("cb-greeting-text")?.addEventListener("click", () => togglePanel(true));
  $("cb-greeting-close")?.addEventListener("click", (e) => {
    e.stopPropagation();
    hideGreeting(true);
  });

  document.addEventListener("keydown", (e) => {
    const shell = $("cb-panel-shell");
    if (e.key === "Escape" && shell && !shell.hidden) {
      togglePanel(false);
      $("cb-toggle")?.focus();
    }
  });

  const inputEl = $("cb-input");
  const syncListeningState = () => {
    if ($("cb-send")?.disabled || currentMascotState === "thinking") return;
    const hasText = String(inputEl?.value || "").trim().length > 0;
    if (hasText) {
      setMascotState("listening");
    } else if (currentMascotState === "listening") {
      setMascotState("idle");
    }
  };
  inputEl?.addEventListener("input", syncListeningState);
  inputEl?.addEventListener("focus", syncListeningState);
  inputEl?.addEventListener("blur", () => {
    if (currentMascotState === "listening") {
      setMascotState("idle");
    }
  });

  $("cb-reset")?.addEventListener("click", async () => {
    if ($("cb-send").disabled) return;
    $("cb-reset").disabled = true;
    setMascotState("idle");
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
      add(false, WELCOME_TEXT, [], true);
      setMascotState("idle");
      $("cb-reset").disabled = false;
      $("cb-input")?.focus();
    }
  });

  async function sendChatMessage(rawText) {
    const message = String(rawText || "").trim();
    if (!message || $("cb-send").disabled) return;
    preloadMascotSprites();
    add(true, message, [], true);
    persistedMessages.push({ isUser: true, text: message, recommendations: [] });
    saveState();

    $("cb-input").value = "";
    $("cb-send").disabled = true;
    setMascotState("thinking");
    const pending = add(false, "__TYPING__", [], true);

    let outcomeState = "idle";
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
        outcomeState = "success";
      } else {
        const errText = data.error || "Không thể trả lời lúc này. Bạn vui lòng thử lại nhé.";
        pending.body.textContent = errText;
        outcomeState = "error";
      }
    } catch {
      pending.body.textContent = "Không kết nối được máy chủ. Bạn vui lòng kiểm tra mạng và thử lại nhé.";
      outcomeState = "error";
    } finally {
      $("cb-send").disabled = false;
      if (outcomeState === "success") {
        setMascotState("success", 2400);
      } else if (outcomeState === "error") {
        setMascotState("error", 2200);
      } else {
        setMascotState("idle");
      }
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
