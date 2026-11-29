(() => {
  const css = `
  #cb-root{--c:#8a4b2a;--c2:#b5651d;--bg:#fffaf4;font-family:inherit;font-size:14px;line-height:1.5}
  #cb-root *{box-sizing:border-box;margin:0;padding:0}
  #cb-toggle,#cb-panel{position:fixed;right:20px;z-index:9999}
  #cb-toggle{bottom:20px;display:flex;align-items:center;gap:8px;padding:14px 20px;border:0;border-radius:999px;background:linear-gradient(135deg,var(--c2),var(--c));color:#fff;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;box-shadow:0 8px 24px rgba(138,75,42,.35);transition:transform .15s}
  #cb-toggle:hover{transform:translateY(-2px)}
  #cb-panel{bottom:84px;width:min(370px,calc(100vw - 32px));height:min(520px,calc(100vh - 110px));display:flex;flex-direction:column;overflow:hidden;background:var(--bg);color:#3b2a20;border-radius:18px;box-shadow:0 18px 50px rgba(60,35,20,.25)}
  #cb-panel[hidden]{display:none}
  #cb-head{display:flex;align-items:center;gap:10px;padding:14px 16px;background:linear-gradient(135deg,var(--c2),var(--c));color:#fff}
  #cb-logo{width:38px;height:38px;border-radius:50%;background:#fff;display:grid;place-items:center;font-size:20px}
  #cb-head b{display:block;font-size:15px}
  #cb-head small{opacity:.85;font-size:12px}
  #cb-close{margin-left:auto;background:none;border:0;color:#fff;font-size:22px;cursor:pointer}
  #cb-log{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:10px}
  #cb-log .cb-msg{max-width:85%;padding:10px 14px;border-radius:16px;white-space:pre-wrap;overflow-wrap:anywhere}
  #cb-log .cb-bot{align-self:flex-start;background:#fff;border:1px solid #f0e2d3;border-bottom-left-radius:4px}
  #cb-log .cb-user{align-self:flex-end;background:var(--c2);color:#fff;border-bottom-right-radius:4px}
  #cb-log .cb-name{display:block;font-size:11px;font-weight:700;color:var(--c2);margin-bottom:2px}
  #cb-form{display:flex;gap:8px;padding:12px;border-top:1px solid #f0e2d3;background:#fff}
  #cb-input{flex:1;min-width:0;padding:10px 14px;border:1px solid #e6d3c0;border-radius:999px;background:var(--bg);color:inherit;font:inherit;outline:none}
  #cb-input:focus{border-color:var(--c2)}
  #cb-send{padding:0 18px;border:0;border-radius:999px;background:var(--c2);color:#fff;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer}
  #cb-send:disabled{opacity:.5;cursor:default}`;

  const root = document.createElement("div");
  root.id = "cb-root";
  root.innerHTML = `
    <style>${css}</style>
    <button type="button" id="cb-toggle">🧁 Hỏi làm bánh</button>
    <div id="cb-panel" hidden>
      <div id="cb-head">
        <div id="cb-logo">🧁</div>
        <div><b>BakeMate</b><small>Trợ lý tư vấn làm bánh</small></div>
        <button type="button" id="cb-close" aria-label="Đóng">×</button>
      </div>
      <div id="cb-log" aria-live="polite"></div>
      <form id="cb-form">
        <input id="cb-input" maxlength="1000" autocomplete="off" placeholder="Nhập câu hỏi...">
        <button id="cb-send">Gửi</button>
      </form>
    </div>`;
  document.body.appendChild(root);

  const $ = (id) => document.getElementById(id);
  const scroll = () => ($("cb-log").scrollTop = $("cb-log").scrollHeight);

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
    body.textContent = text; // textContent để tránh XSS
    msg.appendChild(body);
    $("cb-log").appendChild(msg);
    scroll();
    return body;
  };

  add(false, "Chào bạn! Mình có thể giúp gì về công thức, nguyên liệu hay cách làm bánh?");

  $("cb-toggle").onclick = () => {
    $("cb-panel").hidden = !$("cb-panel").hidden;
    if (!$("cb-panel").hidden) $("cb-input").focus();
  };
  $("cb-close").onclick = () => ($("cb-panel").hidden = true);

  $("cb-form").onsubmit = async (e) => {
    e.preventDefault();
    const message = $("cb-input").value.trim();
    if (!message || $("cb-send").disabled) return;
    add(true, message);
    $("cb-input").value = "";
    $("cb-send").disabled = true;
    const pending = add(false, "Đang trả lời...");
    try {
      const res = await fetch("chat.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ message }),
      });
      const data = await res.json();
      pending.textContent = res.ok ? data.reply : data.error;
    } catch {
      pending.textContent = "Không kết nối được máy chủ.";
    } finally {
      $("cb-send").disabled = false;
      scroll();
    }
  };
})();