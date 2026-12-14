<?php
declare(strict_types=1);
?>
<main class="auth-main">
  <section class="auth-card" aria-labelledby="fp-heading">
    <div class="auth-card__head">
      <div class="auth-logo-badge">BakeMate</div>
      <h1 class="auth-card__title" id="fp-heading">Khôi phục mật khẩu (OTP)</h1>
      <p class="auth-card__subtitle">Xác thực 3 bước qua Email &amp; thu hồi mọi phiên đăng nhập cũ (Force Logout)</p>
    </div>

    <div id="fp-stepper" aria-label="Tiến trình khôi phục mật khẩu" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:18px;font-size:12px;font-weight:700;text-align:center;">
      <div class="fp-step-pill" data-step="1" style="padding:7px 6px;border-radius:999px;background:#70452b;color:#fff8ed;">1. Email</div>
      <div class="fp-step-pill" data-step="2" style="padding:7px 6px;border-radius:999px;background:#f5efe6;color:#7c5c46;">2. Mã OTP</div>
      <div class="fp-step-pill" data-step="3" style="padding:7px 6px;border-radius:999px;background:#f5efe6;color:#7c5c46;">3. Mật khẩu mới</div>
    </div>

    <div id="fp-alert" role="alert" aria-live="polite" hidden style="margin-bottom:16px;padding:12px 14px;border-radius:10px;font-size:13.5px;font-weight:500;"></div>

    <form id="fp-step1" class="checkout-form" novalidate>
      <div class="form-group">
        <label for="fp-email" class="form-label">Bước 1: Nhập Email tài khoản <span class="required-mark">*</span></label>
        <input id="fp-email" type="email" class="auth-input" required placeholder="khachhang@bakemate.vn">
      </div>
      <button type="submit" class="auth-btn-primary">Gửi mã OTP</button>
    </form>

    <form id="fp-step2" class="checkout-form" hidden novalidate>
      <div id="fp-otp-preview" style="padding:10px 12px;border-radius:8px;background:#fff8ed;border:1px dashed #c88b52;font-size:13px;color:#70452b;margin-bottom:12px;"></div>
      <div class="form-group">
        <label for="fp-otp" class="form-label">Bước 2: Nhập mã OTP (6 chữ số) <span class="required-mark">*</span></label>
        <input id="fp-otp" type="text" maxlength="6" inputmode="numeric" placeholder="Nhập 6 chữ số" class="auth-input" required>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;font-size:12.5px;color:#7c5c46;">
        <span>Chưa nhận được mã?</span>
        <button type="button" id="fp-resend-otp" style="background:none;border:none;color:#b45309;font-weight:700;cursor:pointer;padding:0;">Gửi lại OTP</button>
      </div>
      <button type="submit" class="auth-btn-primary">Xác thực OTP</button>
    </form>

    <form id="fp-step3" class="checkout-form" hidden novalidate>
      <div class="form-group">
        <label for="fp-newpass" class="form-label">Bước 3: Mật khẩu mới (tối thiểu 8 ký tự) <span class="required-mark">*</span></label>
        <div class="auth-password-wrap">
          <input id="fp-newpass" type="password" minlength="8" class="auth-input" required>
          <button type="button" class="auth-eye-btn js-toggle-pass" data-target="fp-newpass" aria-label="Hiện/ẩn mật khẩu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <div id="fp-pass-strength" style="font-size:12px;margin-top:4px;color:#7c5c46;"></div>
      </div>
      <div class="form-group">
        <label for="fp-confpass" class="form-label">Xác nhận mật khẩu mới <span class="required-mark">*</span></label>
        <div class="auth-password-wrap">
          <input id="fp-confpass" type="password" minlength="8" class="auth-input" required>
          <button type="button" class="auth-eye-btn js-toggle-pass" data-target="fp-confpass" aria-label="Hiện/ẩn mật khẩu">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <div id="fp-pass-match" style="font-size:12px;margin-top:4px;color:#7c5c46;"></div>
      </div>
      <button type="submit" class="auth-btn-primary">Đổi mật khẩu &amp; Đăng xuất phiên cũ</button>
    </form>

    <p style="text-align:center;font-size:13.5px;color:#6b4e3b;margin-top:18px;">
      <a href="<?= App::e(App::url('?c=auth&a=login')) ?>" style="color:#70452b;font-weight:700;">&larr; Quay lại Đăng nhập</a>
    </p>
  </section>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".js-toggle-pass").forEach((btn) => {
    btn.addEventListener("click", () => {
      const inp = document.getElementById(btn.dataset.target);
      if (inp) inp.type = inp.type === "password" ? "text" : "password";
    });
  });

  const alertEl = document.getElementById("fp-alert");
  const s1 = document.getElementById("fp-step1");
  const s2 = document.getElementById("fp-step2");
  const s3 = document.getElementById("fp-step3");
  const resendBtn = document.getElementById("fp-resend-otp");
  const newPassEl = document.getElementById("fp-newpass");
  const confPassEl = document.getElementById("fp-confpass");
  let curEmail = "";
  let curOtp = "";
  let resendTimer = null;

  function setStepIndicator(activeStep) {
    document.querySelectorAll("#fp-stepper .fp-step-pill").forEach((pill) => {
      const stepNum = Number(pill.dataset.step || 1);
      if (stepNum < activeStep) {
        pill.style.background = "#dcfce7";
        pill.style.color = "#15803d";
      } else if (stepNum === activeStep) {
        pill.style.background = "#70452b";
        pill.style.color = "#fff8ed";
      } else {
        pill.style.background = "#f5efe6";
        pill.style.color = "#7c5c46";
      }
    });
  }

  function startResendCooldown() {
    if (!resendBtn) return;
    if (resendTimer) clearInterval(resendTimer);
    let sec = 60;
    resendBtn.disabled = true;
    resendBtn.style.opacity = "0.6";
    resendBtn.textContent = `Gửi lại (${sec}s)`;
    resendTimer = setInterval(() => {
      sec--;
      if (sec <= 0) {
        clearInterval(resendTimer);
        resendTimer = null;
        resendBtn.disabled = false;
        resendBtn.style.opacity = "1";
        resendBtn.textContent = "Gửi lại OTP";
      } else {
        resendBtn.textContent = `Gửi lại (${sec}s)`;
      }
    }, 1000);
  }

  function setAlert(msg, isErr) {
    if (!alertEl) return;
    alertEl.hidden = false;
    alertEl.style.background = isErr ? "#fef2f2" : "#dcfce7";
    alertEl.style.color = isErr ? "#b91c1c" : "#15803d";
    alertEl.textContent = msg;
  }

  function updatePasswordHelpers() {
    const strengthEl = document.getElementById("fp-pass-strength");
    const matchEl = document.getElementById("fp-pass-match");
    const v = newPassEl ? newPassEl.value : "";
    const c = confPassEl ? confPassEl.value : "";
    if (strengthEl) {
      if (!v) { strengthEl.textContent = ""; }
      else {
        let score = 0;
        if (v.length >= 8) score++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
        if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v) && v.length >= 10) score++;
        if (v.length < 8 || score <= 1) { strengthEl.textContent = "Độ mạnh: Yếu (tối thiểu 8 ký tự)"; strengthEl.style.color = "#b91c1c"; }
        else if (score === 2) { strengthEl.textContent = "Độ mạnh: Trung bình"; strengthEl.style.color = "#b45309"; }
        else { strengthEl.textContent = "Độ mạnh: Mạnh"; strengthEl.style.color = "#15803d"; }
      }
    }
    if (matchEl) {
      if (!c) { matchEl.textContent = ""; }
      else if (v === c) { matchEl.textContent = "Mật khẩu xác nhận khớp."; matchEl.style.color = "#15803d"; }
      else { matchEl.textContent = "Mật khẩu xác nhận chưa khớp."; matchEl.style.color = "#b91c1c"; }
    }
  }
  newPassEl?.addEventListener("input", updatePasswordHelpers);
  confPassEl?.addEventListener("input", updatePasswordHelpers);

  s1.addEventListener("submit", async (e) => {
    e.preventDefault();
    curEmail = document.getElementById("fp-email").value.trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(curEmail)) {
      setAlert("Vui lòng nhập địa chỉ email hợp lệ.", true);
      return;
    }
    const btn = s1.querySelector('button[type="submit"]');
    const orig = btn ? btn.textContent : "Gửi mã OTP";
    if (btn) { btn.disabled = true; btn.textContent = "Đang gửi mã..."; }
    try {
      const res = await window.BakeApp.postJson("auth", "ajaxSendOtp", { email: curEmail });
      setAlert(res.message, false);
      s1.hidden = true;
      s2.hidden = false;
      setStepIndicator(2);
      startResendCooldown();
      const pv = document.getElementById("fp-otp-preview");
      if (pv) {
        pv.textContent = res.data && res.data.dev_otp_preview
          ? "Chế độ Demo cục bộ — Mã OTP thử nghiệm của bạn là: " + res.data.dev_otp_preview
          : "Vui lòng kiểm tra hộp thư email để lấy mã OTP 6 chữ số (hiệu lực 10 phút).";
      }
    } catch (err) {
      setAlert(err.message, true);
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = orig; }
    }
  });

  resendBtn?.addEventListener("click", async () => {
    if (!curEmail || resendBtn.disabled) return;
    resendBtn.disabled = true;
    resendBtn.textContent = "Đang gửi lại...";
    try {
      const res = await window.BakeApp.postJson("auth", "ajaxSendOtp", { email: curEmail });
      setAlert(res.message, false);
      const pv = document.getElementById("fp-otp-preview");
      if (pv && res.data && res.data.dev_otp_preview) {
        pv.textContent = "Chế độ Demo cục bộ — Mã OTP mới của bạn là: " + res.data.dev_otp_preview;
      }
      startResendCooldown();
    } catch (err) {
      setAlert(err.message, true);
      resendBtn.disabled = false;
      resendBtn.textContent = "Gửi lại OTP";
    }
  });

  s2.addEventListener("submit", async (e) => {
    e.preventDefault();
    curOtp = document.getElementById("fp-otp").value.trim();
    if (!/^\d{6}$/.test(curOtp)) {
      setAlert("Vui lòng nhập đầy đủ mã OTP gồm 6 chữ số.", true);
      return;
    }
    const btn = s2.querySelector('button[type="submit"]');
    const orig = btn ? btn.textContent : "Xác thực OTP";
    if (btn) { btn.disabled = true; btn.textContent = "Đang xác thực..."; }
    try {
      const res = await window.BakeApp.postJson("auth", "ajaxVerifyOtp", { email: curEmail, otp_code: curOtp });
      setAlert(res.message, false);
      s2.hidden = true;
      s3.hidden = false;
      setStepIndicator(3);
    } catch (err) {
      setAlert(err.message, true);
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = orig; }
    }
  });

  s3.addEventListener("submit", async (e) => {
    e.preventDefault();
    const np = newPassEl ? newPassEl.value : "";
    const cp = confPassEl ? confPassEl.value : "";
    if (np.length < 8 || np !== cp) {
      setAlert("Mật khẩu mới tối thiểu 8 ký tự và phải khớp xác nhận.", true);
      return;
    }
    const btn = s3.querySelector('button[type="submit"]');
    const orig = btn ? btn.textContent : "Đổi mật khẩu & Đăng xuất phiên cũ";
    if (btn) { btn.disabled = true; btn.textContent = "Đang cập nhật..."; }
    try {
      const res = await window.BakeApp.postJson("auth", "ajaxResetPassword", {
        email: curEmail,
        otp_code: curOtp,
        new_password: np,
        confirm_password: cp
      });
      window.BakeApp.showToast(res.message, "success");
      window.location.href = res.data.redirect_url;
    } catch (err) {
      setAlert(err.message, true);
      if (btn) { btn.disabled = false; btn.textContent = orig; }
    }
  });
});
</script>
