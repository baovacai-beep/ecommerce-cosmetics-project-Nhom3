<?php
declare(strict_types=1);
$roleLabel = match ((string) ($profileUser['role'] ?? 'customer')) {
    'admin' => 'Quản trị viên',
    'staff' => 'Nhân viên',
    default => 'Thành viên BakeMate',
};
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Tài khoản của tôi</li>
    </ul>
  </nav>

  <div class="cart-page__header">
    <div>
      <h1 class="cart-page__title">Tài khoản &amp; Sổ địa chỉ</h1>
      <p class="cart-page__subtitle">Quản lý thông tin cá nhân, bảo mật mật khẩu và địa chỉ giao nhận của bạn tại BakeMate.</p>
    </div>
    <span class="cart-page__count-pill"><?= App::e($roleLabel) ?></span>
  </div>

  <div class="account-layout">
    <aside class="account-sidebar" aria-label="Điều hướng tài khoản">
      <div class="account-sidebar__head">
        <div class="account-sidebar__avatar" aria-hidden="true">
          <?= App::e(mb_strtoupper(mb_substr(trim((string) ($profileUser['full_name'] ?? 'B')), 0, 1, 'UTF-8'), 'UTF-8')) ?>
        </div>
        <div style="min-width:0;">
          <strong class="js-profile-display-name" style="display:block;color:#70452b;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= App::e($profileUser['full_name']) ?></strong>
          <span style="display:block;font-size:12.5px;color:#7c5c46;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= App::e($profileUser['email']) ?></span>
        </div>
      </div>

      <nav class="account-sidebar__nav">
        <a href="#section-profile-info" class="account-sidebar__link is-active">Thông tin cá nhân</a>
        <a href="#section-profile-addresses" class="account-sidebar__link">Sổ địa chỉ giao hàng (<?= count($addresses ?? []) ?>)</a>
        <a href="#section-profile-recipes" class="account-sidebar__link">Công thức yêu thích (<span id="profile-fav-rec-nav-count"><?= count($favoriteRecipes ?? []) ?></span>)</a>
        <a href="#section-profile-password" class="account-sidebar__link">Đổi mật khẩu</a>
        <a href="<?= App::e(App::url('?c=order&a=orders')) ?>" class="account-sidebar__link">Đơn hàng của tôi</a>
        <a href="<?= App::e(App::url('?c=product&a=wishlist')) ?>" class="account-sidebar__link">Sản phẩm yêu thích</a>
        <a href="<?= App::e(App::url('?c=auth&a=logout')) ?>" class="account-sidebar__link account-sidebar__link--danger">Đăng xuất</a>
      </nav>
    </aside>

    <div class="account-main">
      <div class="account-two-col">
        <section class="php-card" id="section-profile-info">
          <h2 style="margin:0 0 12px;color:#70452b;font-size:18px;">Thông tin cá nhân</h2>
          <form id="profile-info-form" style="display:grid;gap:12px;">
            <div>
              <label for="prof-email" class="form-label">Email đăng nhập</label>
              <input id="prof-email" type="email" class="form-input" value="<?= App::e($profileUser['email']) ?>" disabled>
            </div>
            <div>
              <label for="prof-name" class="form-label">Họ và tên <span class="required-mark">*</span></label>
              <input id="prof-name" name="full_name" type="text" class="form-input" value="<?= App::e($profileUser['full_name']) ?>" minlength="2" maxlength="120" required>
            </div>
            <div>
              <label for="prof-phone" class="form-label">Số điện thoại (10 số Việt Nam)</label>
              <input id="prof-phone" name="phone" type="tel" class="form-input" value="<?= App::e($profileUser['phone'] ?? '') ?>" placeholder="0912345678">
            </div>
            <button type="submit" class="btn btn--primary">Cập nhật hồ sơ</button>
          </form>
        </section>

        <section class="php-card" id="section-profile-password">
          <h2 style="margin:0 0 12px;color:#70452b;font-size:18px;">Đổi mật khẩu</h2>
          <form id="profile-pass-form" style="display:grid;gap:12px;">
            <div>
              <label for="p-cur" class="form-label">Mật khẩu hiện tại <span class="required-mark">*</span></label>
              <input id="p-cur" name="current_password" type="password" class="form-input" required>
            </div>
            <div>
              <label for="p-new" class="form-label">Mật khẩu mới (tối thiểu 8 ký tự) <span class="required-mark">*</span></label>
              <input id="p-new" name="new_password" type="password" minlength="8" class="form-input" required>
            </div>
            <div>
              <label for="p-conf" class="form-label">Xác nhận mật khẩu mới <span class="required-mark">*</span></label>
              <input id="p-conf" name="confirm_password" type="password" minlength="8" class="form-input" required>
            </div>
            <button type="submit" class="btn btn--primary">Cập nhật mật khẩu</button>
          </form>
        </section>
      </div>

      <section class="php-card" id="section-profile-addresses" style="margin-top:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
          <div>
            <h2 style="margin:0;color:#70452b;font-size:18px;">Sổ địa chỉ giao hàng</h2>
            <p style="margin:4px 0 0;font-size:13px;color:#7c5c46;">Chọn địa chỉ mặc định để tự động điền nhanh ở trang Thanh toán.</p>
          </div>
          <button type="button" class="btn btn--primary btn--sm" id="btn-toggle-add-address">+ Thêm địa chỉ mới</button>
        </div>

        <form id="profile-add-address-form" class="profile-address-form" hidden>
          <div class="contact-form-row-2">
            <div>
              <label for="pa-name" class="form-label">Người nhận <span class="required-mark">*</span></label>
              <input id="pa-name" name="recipient_name" type="text" class="form-input" value="<?= App::e($profileUser['full_name']) ?>" required>
            </div>
            <div>
              <label for="pa-phone" class="form-label">Số điện thoại <span class="required-mark">*</span></label>
              <input id="pa-phone" name="phone" type="tel" class="form-input" value="<?= App::e($profileUser['phone'] ?? '') ?>" placeholder="0912345678" required>
            </div>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px;">
            <div>
              <label for="pa-prov" class="form-label">Tỉnh / Thành phố <span class="required-mark">*</span></label>
              <select id="pa-prov" name="province" class="form-input" required></select>
            </div>
            <div>
              <label for="pa-dist" class="form-label">Quận / Huyện <span class="required-mark">*</span></label>
              <select id="pa-dist" name="district" class="form-input" required></select>
            </div>
            <div>
              <label for="pa-ward" class="form-label">Phường / Xã <span class="required-mark">*</span></label>
              <select id="pa-ward" name="ward" class="form-input" required></select>
            </div>
          </div>
          <div>
            <label for="pa-street" class="form-label">Số nhà, tên đường <span class="required-mark">*</span></label>
            <input id="pa-street" name="street_address" type="text" class="form-input" placeholder="Ví dụ: 59C Nguyễn Đình Chiểu" minlength="4" required>
          </div>
          <div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;">
            <button type="button" class="btn btn--outline-dark btn--sm" id="btn-cancel-add-address">Hủy</button>
            <button type="submit" class="btn btn--primary btn--sm">Lưu địa chỉ</button>
          </div>
        </form>

        <?php if (empty($addresses)): ?>
          <p style="color:#7c5c46;font-size:14px;margin:0;">Chưa có địa chỉ nào được lưu. Nhấn <strong>+ Thêm địa chỉ mới</strong> ở trên để lưu địa chỉ nhận hàng của bạn.</p>
        <?php else: ?>
          <div class="profile-address-grid">
            <?php foreach ($addresses as $ad):
              $isDef = !empty($ad['is_default']);
            ?>
              <article class="profile-address-card <?= $isDef ? 'is-default' : '' ?>">
                <div class="profile-address-card__top">
                  <div>
                    <strong style="color:#70452b;"><?= App::e($ad['recipient_name']) ?></strong>
                    <span style="color:#7c5c46;font-size:13px;"> · <?= App::e($ad['phone']) ?></span>
                  </div>
                  <?php if ($isDef): ?>
                    <span class="profile-address-badge">Mặc định</span>
                  <?php endif; ?>
                </div>
                <p style="margin:8px 0 12px;font-size:13.5px;color:#4a2d1b;line-height:1.55;">
                  <?= App::e($ad['street_address'] . ', ' . $ad['ward'] . ', ' . $ad['district'] . ', ' . $ad['province']) ?>
                </p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <?php if (!$isDef): ?>
                    <button type="button" class="btn btn--outline-dark btn--sm js-addr-set-default" data-id="<?= (int) $ad['id'] ?>">Đặt làm mặc định</button>
                  <?php endif; ?>
                  <button type="button" class="btn btn--outline btn--sm js-addr-delete" data-id="<?= (int) $ad['id'] ?>" style="color:#b91c1c;border-color:#fca5a5;">Xóa</button>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section class="php-card" id="section-profile-recipes" style="margin-top:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
          <div>
            <h2 style="margin:0;color:#70452b;font-size:18px;">Công thức yêu thích</h2>
            <p style="margin:4px 0 0;font-size:13px;color:#7c5c46;">Danh sách công thức đã lưu đồng bộ trực tiếp với Trang chủ Flipbook và Thư viện công thức.</p>
          </div>
          <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--outline-dark btn--sm">Khám phá công thức &rarr;</a>
        </div>

        <?php $favRecs = $favoriteRecipes ?? []; ?>
        <p id="profile-fav-recipes-empty" style="color:#7c5c46;font-size:14px;margin:0;" <?= !empty($favRecs) ? 'hidden' : '' ?>>
          Bạn chưa lưu công thức yêu thích nào. Hãy nhấn biểu tượng trái tim trên công thức để lưu lại tại đây.
        </p>
        <?php if (!empty($favRecs)): ?>
          <div class="profile-fav-recipes-grid" id="profile-fav-recipes-grid">
            <?php foreach ($favRecs as $fr):
              $frUrl = App::url('?c=recipe&a=detail&id=' . urlencode((string) $fr['slug']));
            ?>
              <article class="profile-fav-recipe-card" data-recipe-id="<?= (int) $fr['id'] ?>">
                <a href="<?= App::e($frUrl) ?>" class="profile-fav-recipe-card__thumb">
                  <img src="<?= App::e(App::asset((string) $fr['image_path'])) ?>" alt="<?= App::e($fr['title']) ?>" loading="lazy">
                </a>
                <div class="profile-fav-recipe-card__body">
                  <a href="<?= App::e($frUrl) ?>" class="profile-fav-recipe-card__title"><?= App::e($fr['title']) ?></a>
                  <span class="profile-fav-recipe-card__meta">&#9733; <?= App::e($fr['rating_avg'] ?? '4.8') ?> &middot; <?= App::e($fr['time_label']) ?> &middot; <?= App::e($fr['difficulty']) ?></span>
                  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                    <a href="<?= App::e($frUrl) ?>" class="btn btn--primary btn--sm">Mở công thức</a>
                    <button type="button" class="btn btn--outline btn--sm js-recipe-fav-btn is-active" data-recipe-id="<?= (int) $fr['id'] ?>" style="color:#b91c1c;border-color:#fca5a5;">Bỏ lưu</button>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const LOCATIONS = <?= $locationsJson ?? '{}' ?>;
  const provEl = document.getElementById("pa-prov");
  const distEl = document.getElementById("pa-dist");
  const wardEl = document.getElementById("pa-ward");
  const addForm = document.getElementById("profile-add-address-form");

  function fillWards(province, district) {
    if (!wardEl) return;
    const wards = (LOCATIONS[province] && LOCATIONS[province][district] && LOCATIONS[province][district].wards) || [];
    wardEl.innerHTML = wards.map((w) => `<option value="${window.BakeApp.escapeHtml(w)}">${window.BakeApp.escapeHtml(w)}</option>`).join("");
  }
  function fillDistricts(province) {
    if (!distEl) return;
    const dists = Object.keys(LOCATIONS[province] || {});
    distEl.innerHTML = dists.map((d) => `<option value="${window.BakeApp.escapeHtml(d)}">${window.BakeApp.escapeHtml(d)}</option>`).join("");
    if (dists.length) fillWards(province, dists[0]);
  }
  if (provEl) {
    const provs = Object.keys(LOCATIONS || {});
    provEl.innerHTML = provs.map((p) => `<option value="${window.BakeApp.escapeHtml(p)}">${window.BakeApp.escapeHtml(p)}</option>`).join("");
    if (provs.length) fillDistricts(provs[0]);
    provEl.addEventListener("change", () => fillDistricts(provEl.value));
    distEl?.addEventListener("change", () => fillWards(provEl.value, distEl.value));
  }

  document.getElementById("btn-toggle-add-address")?.addEventListener("click", () => {
    if (!addForm) return;
    addForm.hidden = !addForm.hidden;
    if (!addForm.hidden) document.getElementById("pa-street")?.focus();
  });
  document.getElementById("btn-cancel-add-address")?.addEventListener("click", () => {
    if (addForm) addForm.hidden = true;
  });

  document.getElementById("profile-info-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(this).entries());
    try {
      const res = await window.BakeApp.postJson("auth", "ajaxUpdateProfile", payload);
      if (payload.full_name) {
        document.querySelectorAll(".js-account-name, .js-profile-display-name").forEach((el) => {
          el.textContent = String(payload.full_name).trim();
        });
      }
      window.BakeApp.showToast(res.message, "success");
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });

  document.getElementById("profile-pass-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postJson("auth", "ajaxChangePassword", Object.fromEntries(new FormData(this).entries()));
      this.reset();
      window.BakeApp.showToast(res.message, "success");
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });

  addForm?.addEventListener("submit", async function (e) {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postJson("order", "ajaxSaveAddress", Object.fromEntries(new FormData(this).entries()));
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });

  document.querySelectorAll(".js-addr-set-default").forEach((btn) => {
    btn.addEventListener("click", async () => {
      try {
        const res = await window.BakeApp.postJson("auth", "ajaxSetDefaultAddress", { address_id: Number(btn.dataset.id) });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) {
        window.BakeApp.showToast(err.message, "error");
      }
    });
  });

  document.querySelectorAll(".js-addr-delete").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const ok = await window.BakeApp.showConfirm("Bạn chắc chắn muốn xóa địa chỉ này khỏi sổ địa chỉ?", "Xóa địa chỉ");
      if (!ok) return;
      try {
        const res = await window.BakeApp.postJson("auth", "ajaxDeleteAddress", { address_id: Number(btn.dataset.id) });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) {
        window.BakeApp.showToast(err.message, "error");
      }
    });
  });
});
</script>
