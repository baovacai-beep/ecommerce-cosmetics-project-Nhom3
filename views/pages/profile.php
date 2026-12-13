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
        <a href="#section-profile-addresses" class="account-sidebar__link">Sổ địa chỉ giao hàng (<span id="profile-addr-nav-count"><?= count($addresses ?? []) ?></span>)</a>
        <a href="#section-profile-support" class="account-sidebar__link">Hộp thư hỗ trợ (<span id="profile-support-nav-count"><?= count($myContacts ?? []) ?></span>)</a>
        <a href="#section-profile-recipes" class="account-sidebar__link">Công thức yêu thích (<span id="profile-fav-rec-nav-count"><?= count($favoriteRecipes ?? []) ?></span>)</a>
        <a href="#section-profile-password" class="account-sidebar__link">Đổi mật khẩu</a>
        <?php if (in_array($currentUser['role'] ?? '', ['customer', 'admin'], true)): ?>
          <a href="<?= App::e(App::url('?c=order&a=orders')) ?>" class="account-sidebar__link">Đơn hàng của tôi</a>
        <?php endif; ?>
        <?php if (($currentUser['role'] ?? '') === 'customer'): ?>
          <a href="<?= App::e(App::url('?c=product&a=wishlist')) ?>" class="account-sidebar__link">Sản phẩm yêu thích</a>
        <?php endif; ?>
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
          <input type="hidden" id="pa-id" name="address_id" value="0">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
            <strong id="pa-form-heading" style="color:#70452b;font-size:15px;">Thêm địa chỉ giao hàng mới</strong>
            <span id="pa-form-mode-hint" style="font-size:12px;color:#7c5c46;">Điền đầy đủ thông tin nhận hàng bên dưới.</span>
          </div>
          <div class="contact-form-row-2">
            <div>
              <label for="pa-name" class="form-label">Người nhận <span class="required-mark">*</span></label>
              <input id="pa-name" name="recipient_name" type="text" class="form-input" value="<?= App::e($profileUser['full_name']) ?>" minlength="2" maxlength="120" required>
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
            <input id="pa-street" name="street_address" type="text" class="form-input" placeholder="Ví dụ: 59C Nguyễn Đình Chiểu" minlength="4" maxlength="255" required>
          </div>
          <label style="display:inline-flex;align-items:center;gap:8px;font-size:13.5px;color:#5c402d;cursor:pointer;">
            <input type="checkbox" id="pa-default" name="is_default" value="1">
            <span>Đặt làm địa chỉ giao hàng mặc định</span>
          </label>
          <div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;">
            <button type="button" class="btn btn--outline-dark btn--sm" id="btn-cancel-add-address">Hủy</button>
            <button type="submit" class="btn btn--primary btn--sm" id="btn-submit-profile-address">Lưu địa chỉ</button>
          </div>
        </form>

        <div id="profile-addresses-container">
          <?php if (empty($addresses)): ?>
            <p style="color:#7c5c46;font-size:14px;margin:0;">Chưa có địa chỉ nào được lưu. Nhấn <strong>+ Thêm địa chỉ mới</strong> ở trên để lưu địa chỉ nhận hàng của bạn.</p>
          <?php else: ?>
            <div class="profile-address-grid">
              <?php foreach ($addresses as $ad):
                $isDef = !empty($ad['is_default']);
                $zoneLabel = ((string) ($ad['zone_type'] ?? '') === 'hcm') ? 'Nội thành TP.HCM' : 'Ngoại thành / Tỉnh khác';
              ?>
                <article class="profile-address-card <?= $isDef ? 'is-default' : '' ?>" data-address-id="<?= (int) $ad['id'] ?>">
                  <div class="profile-address-card__top">
                    <div>
                      <strong style="color:#70452b;"><?= App::e($ad['recipient_name']) ?></strong>
                      <span style="color:#7c5c46;font-size:13px;"> · <?= App::e($ad['phone']) ?></span>
                    </div>
                    <?php if ($isDef): ?>
                      <span class="profile-address-badge">Mặc định</span>
                    <?php endif; ?>
                  </div>
                  <p style="margin:8px 0 6px;font-size:13.5px;color:#4a2d1b;line-height:1.55;">
                    <?= App::e($ad['street_address'] . ', ' . $ad['ward'] . ', ' . $ad['district'] . ', ' . $ad['province']) ?>
                  </p>
                  <div style="font-size:12px;color:#8c6f5a;margin-bottom:10px;">Khu vực giao: <strong><?= App::e($zoneLabel) ?></strong></div>
                  <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn btn--outline-dark btn--sm js-addr-edit" data-id="<?= (int) $ad['id'] ?>">Sửa</button>
                    <?php if (!$isDef): ?>
                      <button type="button" class="btn btn--outline-dark btn--sm js-addr-set-default" data-id="<?= (int) $ad['id'] ?>">Đặt làm mặc định</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn--outline btn--sm js-addr-delete" data-id="<?= (int) $ad['id'] ?>" style="color:#b91c1c;border-color:#fca5a5;">Xóa</button>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <section class="php-card" id="section-profile-support" style="margin-top:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
          <div>
            <h2 style="margin:0;color:#70452b;font-size:18px;">Hộp thư hỗ trợ khách hàng</h2>
            <p style="margin:4px 0 0;font-size:13px;color:#7c5c46;">Xem phản hồi trực tiếp từ nhân viên BakeMate và tiếp tục trao đổi về đơn hàng hoặc nguyên liệu (tách biệt với AI Chatbot Hỏi làm bánh).</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn--outline-dark btn--sm" id="btn-refresh-my-contacts">Làm mới</button>
            <a href="<?= App::e(App::url('?c=home&a=contact#contact-form')) ?>" class="btn btn--primary btn--sm">+ Gửi yêu cầu hỗ trợ</a>
          </div>
        </div>

        <div id="profile-support-list-wrap">
          <?php
            $myContactsList = $myContacts ?? [];
            $supportStMap = [
              'new' => ['label' => 'Mới tiếp nhận', 'cls' => 'new'],
              'in_progress' => ['label' => 'Đang xử lý', 'cls' => 'in_progress'],
              'resolved' => ['label' => 'Đã xử lý', 'cls' => 'resolved'],
            ];
          ?>
          <?php if (empty($myContactsList)): ?>
            <p style="color:#7c5c46;font-size:14px;margin:0;">Bạn chưa có yêu cầu hỗ trợ nào. Hãy nhấn <strong>+ Gửi yêu cầu hỗ trợ</strong> để nhắn tin trực tiếp với nhân viên BakeMate.</p>
          <?php else: ?>
            <div class="support-ticket-list">
              <?php foreach ($myContactsList as $ct):
                $st = $supportStMap[$ct['status'] ?? 'new'] ?? ['label' => (string) ($ct['status'] ?? 'Mới tiếp nhận'), 'cls' => 'new'];
                $preview = !empty($ct['last_message_text']) ? (string) $ct['last_message_text'] : (string) ($ct['message'] ?? '');
                $lastTime = !empty($ct['last_message_at']) ? (string) $ct['last_message_at'] : (string) ($ct['created_at'] ?? '');
                $msgCount = (int) ($ct['message_count'] ?? 0);
              ?>
                <article class="support-ticket-card" data-contact-id="<?= (int) $ct['id'] ?>">
                  <div class="support-ticket-card__meta">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                      <h3 class="support-ticket-card__title">#<?= (int) $ct['id'] ?> · <?= App::e($ct['topic']) ?></h3>
                      <span class="support-status-pill support-status-pill--<?= App::e($st['cls']) ?>"><?= App::e($st['label']) ?></span>
                    </div>
                    <div style="font-size:12px;color:#8c6f5a;">Cập nhật: <?= App::e(date('d/m/Y H:i', strtotime($lastTime))) ?> · <?= $msgCount ?> phản hồi</div>
                    <p class="support-ticket-card__preview"><?= App::e($preview) ?></p>
                  </div>
                  <button type="button" class="btn btn--primary btn--sm js-open-support-chat" data-id="<?= (int) $ct['id'] ?>">Mở hội thoại</button>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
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

<!-- Modal Hội thoại hỗ trợ khách hàng (Customer 2 chiều) -->
<div class="bm-modal-backdrop" id="profile-support-chat-modal" hidden>
  <div class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="psc-modal-title" style="max-width:620px;">
    <div class="bm-modal__head">
      <div>
        <h3 id="psc-modal-title" style="margin:0;">Hội thoại hỗ trợ khách hàng</h3>
        <div id="psc-modal-meta" style="font-size:12px;color:#7c5c46;margin-top:2px;"></div>
      </div>
      <div style="display:flex;align-items:center;gap:8px;">
        <button type="button" class="btn btn--outline-dark btn--sm" id="psc-refresh-btn">Làm mới</button>
        <button type="button" class="bm-modal__close" id="btn-close-psc-modal" aria-label="Đóng">&times;</button>
      </div>
    </div>
    <div class="bm-modal__body" style="display:grid;gap:12px;">
      <div class="cust-support-chat">
        <div id="psc-messages" class="cust-support-chat__messages" aria-live="polite"></div>
        <form id="psc-chat-form" class="cust-support-chat__compose" novalidate>
          <textarea id="psc-chat-input" class="form-input" rows="2" maxlength="2000" placeholder="Nhập câu hỏi hoặc phản hồi tiếp cho nhân viên BakeMate..." aria-label="Tin nhắn hỗ trợ"></textarea>
          <button type="submit" class="btn btn--primary btn--sm" id="psc-send-btn">Gửi</button>
        </form>
      </div>
      <div id="psc-sync-note" style="font-size:12px;color:#8c6f5a;text-align:right;"></div>
    </div>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const LOCATIONS = <?= $locationsJson ?? '{}' ?>;
  let PROFILE_ADDRESSES = <?= $addressesJson ?? '[]' ?>;
  const DEFAULT_USER_NAME = <?= json_encode((string) ($profileUser['full_name'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
  const DEFAULT_USER_PHONE = <?= json_encode((string) ($profileUser['phone'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
  const provEl = document.getElementById("pa-prov");
  const distEl = document.getElementById("pa-dist");
  const wardEl = document.getElementById("pa-ward");
  const addForm = document.getElementById("profile-add-address-form");
  const addrIdEl = document.getElementById("pa-id");
  const nameEl = document.getElementById("pa-name");
  const phoneEl = document.getElementById("pa-phone");
  const streetEl = document.getElementById("pa-street");
  const defaultEl = document.getElementById("pa-default");
  const formHeadingEl = document.getElementById("pa-form-heading");
  const formHintEl = document.getElementById("pa-form-mode-hint");
  const submitBtnEl = document.getElementById("btn-submit-profile-address");
  const addrWrap = document.getElementById("profile-addresses-container");
  const addrNavCountEl = document.getElementById("profile-addr-nav-count");

  function setSelectOptions(sel, list, preferred) {
    if (!sel) return "";
    const esc = window.BakeApp.escapeHtml;
    const opts = Array.isArray(list) ? [...list] : [];
    const pref = String(preferred || "").trim();
    if (pref && !opts.includes(pref)) {
      opts.unshift(pref);
    }
    sel.innerHTML = opts.map((v) => `<option value="${esc(v)}">${esc(v)}</option>`).join("");
    if (pref && opts.includes(pref)) {
      sel.value = pref;
    } else if (opts.length) {
      sel.value = opts[0];
    }
    return sel.value || "";
  }

  function fillWards(province, district, preferredWard = "") {
    const wards = (LOCATIONS[province] && LOCATIONS[province][district] && LOCATIONS[province][district].wards) || [];
    return setSelectOptions(wardEl, wards, preferredWard);
  }

  function fillDistricts(province, preferredDistrict = "", preferredWard = "") {
    const dists = Object.keys(LOCATIONS[province] || {});
    const chosenDist = setSelectOptions(distEl, dists, preferredDistrict);
    fillWards(province, chosenDist, preferredWard);
  }

  function fillCascade(province = "", district = "", ward = "") {
    const provs = Object.keys(LOCATIONS || {});
    const chosenProv = setSelectOptions(provEl, provs, province || provs[0] || "");
    fillDistricts(chosenProv, district, ward);
  }

  if (provEl) {
    fillCascade();
    provEl.addEventListener("change", () => fillDistricts(provEl.value));
    distEl?.addEventListener("change", () => fillWards(provEl.value, distEl.value));
  }

  function resetAddressForm(mode = "add", addr = null) {
    if (!addForm) return;
    if (mode === "edit" && addr) {
      if (addrIdEl) addrIdEl.value = String(addr.id);
      if (nameEl) nameEl.value = addr.recipient_name || "";
      if (phoneEl) phoneEl.value = addr.phone || "";
      if (streetEl) streetEl.value = addr.street_address || "";
      if (defaultEl) defaultEl.checked = Number(addr.is_default) === 1;
      fillCascade(addr.province || "", addr.district || "", addr.ward || "");
      if (formHeadingEl) formHeadingEl.textContent = "Chỉnh sửa địa chỉ đã lưu";
      if (formHintEl) formHintEl.textContent = Number(addr.is_default) === 1
        ? "Địa chỉ này đang là mặc định. Thay đổi không ảnh hưởng các đơn hàng đã đặt trước đó."
        : "Cập nhật thông tin và lưu để đồng bộ ngay với trang Thanh toán.";
      if (submitBtnEl) submitBtnEl.textContent = "Lưu thay đổi";
    } else {
      if (addrIdEl) addrIdEl.value = "0";
      if (nameEl) nameEl.value = DEFAULT_USER_NAME;
      if (phoneEl) phoneEl.value = DEFAULT_USER_PHONE;
      if (streetEl) streetEl.value = "";
      if (defaultEl) defaultEl.checked = PROFILE_ADDRESSES.length === 0;
      fillCascade();
      if (formHeadingEl) formHeadingEl.textContent = "Thêm địa chỉ giao hàng mới";
      if (formHintEl) formHintEl.textContent = "Điền đầy đủ thông tin nhận hàng bên dưới.";
      if (submitBtnEl) submitBtnEl.textContent = "Lưu địa chỉ";
    }
  }

  function renderAddresses() {
    if (addrNavCountEl) addrNavCountEl.textContent = String(PROFILE_ADDRESSES.length);
    if (!addrWrap) return;
    const esc = window.BakeApp.escapeHtml;
    if (!PROFILE_ADDRESSES.length) {
      addrWrap.innerHTML = `<p style="color:#7c5c46;font-size:14px;margin:0;">Chưa có địa chỉ nào được lưu. Nhấn <strong>+ Thêm địa chỉ mới</strong> ở trên để lưu địa chỉ nhận hàng của bạn.</p>`;
      return;
    }
    addrWrap.innerHTML = `
      <div class="profile-address-grid">
        ${PROFILE_ADDRESSES.map((ad) => {
          const isDef = Number(ad.is_default) === 1;
          const zoneLabel = String(ad.zone_type || "") === "hcm" ? "Nội thành TP.HCM" : "Ngoại thành / Tỉnh khác";
          const fullAddr = [ad.street_address, ad.ward, ad.district, ad.province].filter(Boolean).join(", ");
          return `
            <article class="profile-address-card ${isDef ? "is-default" : ""}" data-address-id="${Number(ad.id)}">
              <div class="profile-address-card__top">
                <div>
                  <strong style="color:#70452b;">${esc(ad.recipient_name)}</strong>
                  <span style="color:#7c5c46;font-size:13px;"> · ${esc(ad.phone)}</span>
                </div>
                ${isDef ? '<span class="profile-address-badge">Mặc định</span>' : ""}
              </div>
              <p style="margin:8px 0 6px;font-size:13.5px;color:#4a2d1b;line-height:1.55;">${esc(fullAddr)}</p>
              <div style="font-size:12px;color:#8c6f5a;margin-bottom:10px;">Khu vực giao: <strong>${esc(zoneLabel)}</strong></div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn--outline-dark btn--sm js-addr-edit" data-id="${Number(ad.id)}">Sửa</button>
                ${!isDef ? `<button type="button" class="btn btn--outline-dark btn--sm js-addr-set-default" data-id="${Number(ad.id)}">Đặt làm mặc định</button>` : ""}
                <button type="button" class="btn btn--outline btn--sm js-addr-delete" data-id="${Number(ad.id)}" style="color:#b91c1c;border-color:#fca5a5;">Xóa</button>
              </div>
            </article>
          `;
        }).join("")}
      </div>
    `;
  }

  document.getElementById("btn-toggle-add-address")?.addEventListener("click", () => {
    if (!addForm) return;
    const isEditing = Number(addrIdEl?.value || 0) > 0;
    if (!addForm.hidden && !isEditing) {
      addForm.hidden = true;
      return;
    }
    resetAddressForm("add");
    addForm.hidden = false;
    streetEl?.focus();
  });

  document.getElementById("btn-cancel-add-address")?.addEventListener("click", () => {
    if (!addForm) return;
    resetAddressForm("add");
    addForm.hidden = true;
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
    const editId = Number(addrIdEl?.value || 0);
    const payload = {
      recipient_name: nameEl?.value || "",
      phone: phoneEl?.value || "",
      province: provEl?.value || "",
      district: distEl?.value || "",
      ward: wardEl?.value || "",
      street_address: streetEl?.value || "",
      is_default: Boolean(defaultEl?.checked),
    };
    if (submitBtnEl) submitBtnEl.disabled = true;
    try {
      let res;
      if (editId > 0) {
        payload.address_id = editId;
        res = await window.BakeApp.postJson("auth", "ajaxUpdateAddress", payload);
      } else {
        res = await window.BakeApp.postJson("order", "ajaxSaveAddress", payload);
      }
      if (Array.isArray(res.data?.addresses)) {
        PROFILE_ADDRESSES = res.data.addresses;
      }
      renderAddresses();
      resetAddressForm("add");
      addForm.hidden = true;
      window.BakeApp.showToast(res.message, "success");
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    } finally {
      if (submitBtnEl) submitBtnEl.disabled = false;
    }
  });

  addrWrap?.addEventListener("click", async (e) => {
    const editBtn = e.target.closest(".js-addr-edit");
    if (editBtn) {
      const targetId = Number(editBtn.dataset.id);
      const found = PROFILE_ADDRESSES.find((a) => Number(a.id) === targetId);
      if (found && addForm) {
        resetAddressForm("edit", found);
        addForm.hidden = false;
        addForm.scrollIntoView({ behavior: "smooth", block: "nearest" });
        nameEl?.focus();
      }
      return;
    }

    const defBtn = e.target.closest(".js-addr-set-default");
    if (defBtn) {
      defBtn.disabled = true;
      try {
        const res = await window.BakeApp.postJson("auth", "ajaxSetDefaultAddress", { address_id: Number(defBtn.dataset.id) });
        if (Array.isArray(res.data?.addresses)) {
          PROFILE_ADDRESSES = res.data.addresses;
        }
        renderAddresses();
        window.BakeApp.showToast(res.message, "success");
      } catch (err) {
        window.BakeApp.showToast(err.message, "error");
      } finally {
        defBtn.disabled = false;
      }
      return;
    }

    const delBtn = e.target.closest(".js-addr-delete");
    if (delBtn) {
      const delId = Number(delBtn.dataset.id);
      const ok = await window.BakeApp.showConfirm("Bạn chắc chắn muốn xóa địa chỉ này khỏi sổ địa chỉ?", "Xóa địa chỉ");
      if (!ok) return;
      delBtn.disabled = true;
      try {
        const res = await window.BakeApp.postJson("auth", "ajaxDeleteAddress", { address_id: delId });
        if (Array.isArray(res.data?.addresses)) {
          PROFILE_ADDRESSES = res.data.addresses;
        }
        if (Number(addrIdEl?.value || 0) === delId && addForm) {
          resetAddressForm("add");
          addForm.hidden = true;
        }
        renderAddresses();
        window.BakeApp.showToast(res.message, "success");
      } catch (err) {
        window.BakeApp.showToast(err.message, "error");
      } finally {
        delBtn.disabled = false;
      }
    }
  });

  // Hộp thư & Hội thoại hỗ trợ khách hàng 2 chiều
  let MY_CONTACTS = <?= $myContactsJson ?? '[]' ?>;
  const supportListWrap = document.getElementById("profile-support-list-wrap");
  const supportNavCountEl = document.getElementById("profile-support-nav-count");
  const pscModal = document.getElementById("profile-support-chat-modal");
  const pscTitleEl = document.getElementById("psc-modal-title");
  const pscMetaEl = document.getElementById("psc-modal-meta");
  const pscMessagesEl = document.getElementById("psc-messages");
  const pscInputEl = document.getElementById("psc-chat-input");
  const pscSendBtn = document.getElementById("psc-send-btn");
  const pscSyncNoteEl = document.getElementById("psc-sync-note");
  const SUPPORT_STATUS_MAP = {
    new: { label: "Mới tiếp nhận", cls: "new" },
    in_progress: { label: "Đang xử lý", cls: "in_progress" },
    resolved: { label: "Đã xử lý", cls: "resolved" },
  };
  let activeSupportId = 0;
  let supportChatGen = 0;
  let supportServerCursorId = 0;
  let supportPollTimer = null;
  let supportPollInFlight = false;
  let supportPendingRefresh = false;
  let supportSendInFlightGen = 0;
  const supportMessagesMap = new Map();
  const SUPPORT_CHAT_MAX_PAGES = 5;

  function formatSupportDateTime(raw) {
    if (!raw) return "";
    const d = new Date(String(raw).replace(" ", "T"));
    if (Number.isNaN(d.getTime())) return String(raw);
    const pad = (n) => String(n).padStart(2, "0");
    return `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
  }

  function stopSupportPoll() {
    if (supportPollTimer) {
      clearInterval(supportPollTimer);
      supportPollTimer = null;
    }
  }

  function isCurrentSupportChat(reqContactId, reqGen) {
    return reqContactId > 0 && reqContactId === activeSupportId && reqGen === supportChatGen && Boolean(pscModal && !pscModal.hidden);
  }

  function renderCustomerMessagesOrdered(forceScroll = false) {
    if (!pscMessagesEl) return;
    const wasNearBottom = (pscMessagesEl.scrollHeight - pscMessagesEl.scrollTop - pscMessagesEl.clientHeight) < 80;
    const ordered = [...supportMessagesMap.values()].sort((a, b) => Number(a.id || 0) - Number(b.id || 0));
    pscMessagesEl.innerHTML = ordered.map(renderCustomerBubble).join("");
    if (forceScroll || wasNearBottom) {
      pscMessagesEl.scrollTop = pscMessagesEl.scrollHeight;
    }
  }

  function renderMyContactsList() {
    if (supportNavCountEl) supportNavCountEl.textContent = String(MY_CONTACTS.length);
    if (!supportListWrap) return;
    const esc = window.BakeApp.escapeHtml;
    if (!MY_CONTACTS.length) {
      supportListWrap.innerHTML = `<p style="color:#7c5c46;font-size:14px;margin:0;">Bạn chưa có yêu cầu hỗ trợ nào. Hãy nhấn <strong>+ Gửi yêu cầu hỗ trợ</strong> để nhắn tin trực tiếp với nhân viên BakeMate.</p>`;
      return;
    }
    supportListWrap.innerHTML = `
      <div class="support-ticket-list">
        ${MY_CONTACTS.map((ct) => {
          const st = SUPPORT_STATUS_MAP[ct.status] || { label: ct.status || "Mới tiếp nhận", cls: "new" };
          const preview = ct.last_message_text || ct.message || "";
          const lastTime = ct.last_message_at || ct.created_at || "";
          const count = Number(ct.message_count || 0);
          return `
            <article class="support-ticket-card" data-contact-id="${Number(ct.id)}">
              <div class="support-ticket-card__meta">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                  <h3 class="support-ticket-card__title">#${Number(ct.id)} · ${esc(ct.topic || "Hỗ trợ")}</h3>
                  <span class="support-status-pill support-status-pill--${esc(st.cls)}">${esc(st.label)}</span>
                </div>
                <div style="font-size:12px;color:#8c6f5a;">Cập nhật: ${esc(formatSupportDateTime(lastTime))} · ${count} phản hồi</div>
                <p class="support-ticket-card__preview">${esc(preview)}</p>
              </div>
              <button type="button" class="btn btn--primary btn--sm js-open-support-chat" data-id="${Number(ct.id)}">Mở hội thoại</button>
            </article>
          `;
        }).join("")}
      </div>
    `;
  }

  function renderCustomerBubble(item) {
    const esc = window.BakeApp.escapeHtml;
    const isCustomer = String(item.sender_role || "customer") === "customer";
    const who = isCustomer ? "Bạn" : (item.sender_role === "admin" ? `${item.sender_name || "Quản trị viên"} · BakeMate` : `${item.sender_name || "Nhân viên"} · BakeMate`);
    return `
      <div class="cust-chat-msg ${isCustomer ? "cust-chat-msg--customer" : "cust-chat-msg--staff"}" data-msg-id="${Number(item.id || 0)}">
        <div class="cust-chat-msg__meta"><strong>${esc(who)}</strong> &middot; ${esc(formatSupportDateTime(item.created_at))}</div>
        <div class="cust-chat-msg__bubble">${esc(item.message || "")}</div>
      </div>
    `;
  }

  async function refreshMyContactsList() {
    try {
      const res = await window.BakeApp.getJson("auth", "ajaxMyContacts");
      if (Array.isArray(res.data?.contacts)) {
        MY_CONTACTS = res.data.contacts;
        renderMyContactsList();
      }
    } catch (err) {
      window.BakeApp.showToast(err.message || "Không thể tải danh sách hỗ trợ.", "error");
    }
  }

  async function loadCustomerSupportThread(reqContactId, reqGen, incremental = false) {
    if (!pscMessagesEl || !isCurrentSupportChat(reqContactId, reqGen)) {
      if (!pscModal || pscModal.hidden) stopSupportPoll();
      return;
    }
    if (incremental && document.visibilityState !== "visible") return;
    if (supportPollInFlight) {
      supportPendingRefresh = true;
      return;
    }
    supportPollInFlight = true;
    if (!incremental && supportMessagesMap.size === 0) {
      pscMessagesEl.innerHTML = `<div style="text-align:center;color:#7c5c46;padding:24px;font-size:13.5px;">Đang tải hội thoại...</div>`;
    }
    try {
      let fetchAfter = incremental ? supportServerCursorId : 0;
      let hasMore = false;
      let pagesFetched = 0;
      let addedAny = false;
      let resetDone = false;

      while (pagesFetched < SUPPORT_CHAT_MAX_PAGES) {
        const res = await window.BakeApp.getJson("auth", "ajaxContactThread", {
          contact_id: reqContactId,
          after_id: fetchAfter,
        });
        if (!isCurrentSupportChat(reqContactId, reqGen)) return;
        const d = res.data || {};
        const c = d.contact || {};
        const st = SUPPORT_STATUS_MAP[c.status] || { label: c.status || "Mới tiếp nhận", cls: "new" };
        if (pscTitleEl) pscTitleEl.textContent = `#${Number(c.id || reqContactId)} · ${c.topic || "Hỗ trợ khách hàng"}`;
        if (pscMetaEl) pscMetaEl.textContent = `Trạng thái: ${st.label} · Tạo lúc ${formatSupportDateTime(c.created_at)}`;

        if (!incremental && !resetDone) {
          supportMessagesMap.clear();
          supportServerCursorId = 0;
          resetDone = true;
        }
        if (!supportMessagesMap.has(0)) {
          supportMessagesMap.set(0, {
            id: 0,
            sender_role: "customer",
            sender_name: "Bạn",
            message: c.message || "",
            created_at: c.created_at || "",
          });
          addedAny = true;
        }

        const msgs = Array.isArray(d.messages) ? d.messages : [];
        let pageMaxId = fetchAfter;
        for (const m of msgs) {
          const mid = Number(m.id || 0);
          if (mid <= 0) continue;
          if (!supportMessagesMap.has(mid)) addedAny = true;
          supportMessagesMap.set(mid, m);
          if (mid > pageMaxId) pageMaxId = mid;
        }
        if (pageMaxId > supportServerCursorId) {
          supportServerCursorId = pageMaxId;
        }
        fetchAfter = supportServerCursorId;
        hasMore = Boolean(d.has_more);
        pagesFetched++;
        if (!hasMore || msgs.length === 0) break;
      }

      if (!isCurrentSupportChat(reqContactId, reqGen)) return;
      if (!incremental || addedAny) {
        renderCustomerMessagesOrdered(!incremental);
      }
      if (pscSyncNoteEl) {
        pscSyncNoteEl.textContent = hasMore ? "Còn tin nhắn mới hơn — nhấn Làm mới để tải tiếp" : "Đã cập nhật mới nhất";
      }
    } catch (err) {
      if (!isCurrentSupportChat(reqContactId, reqGen)) return;
      if (!incremental && supportMessagesMap.size === 0) {
        pscMessagesEl.innerHTML = `<div style="text-align:center;color:#b91c1c;padding:20px;font-size:13.5px;">${window.BakeApp.escapeHtml(err.message || "Không thể tải hội thoại.")}</div>`;
      }
      if (pscSyncNoteEl) pscSyncNoteEl.textContent = "Lỗi đồng bộ";
    } finally {
      if (reqGen === supportChatGen) {
        supportPollInFlight = false;
        if (supportPendingRefresh && isCurrentSupportChat(reqContactId, reqGen)) {
          supportPendingRefresh = false;
          void loadCustomerSupportThread(reqContactId, reqGen, true);
        }
      }
    }
  }

  function closeCustomerSupportModal() {
    supportChatGen++;
    stopSupportPoll();
    activeSupportId = 0;
    supportServerCursorId = 0;
    supportPollInFlight = false;
    supportPendingRefresh = false;
    supportSendInFlightGen = 0;
    supportMessagesMap.clear();
    if (pscSendBtn) pscSendBtn.disabled = false;
    if (pscModal) pscModal.hidden = true;
  }

  document.getElementById("btn-refresh-my-contacts")?.addEventListener("click", () => void refreshMyContactsList());
  document.getElementById("btn-close-psc-modal")?.addEventListener("click", closeCustomerSupportModal);
  pscModal?.addEventListener("click", (e) => { if (e.target === pscModal) closeCustomerSupportModal(); });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && pscModal && !pscModal.hidden) closeCustomerSupportModal();
  });
  document.getElementById("psc-refresh-btn")?.addEventListener("click", () => {
    if (activeSupportId > 0) {
      void loadCustomerSupportThread(activeSupportId, supportChatGen, supportServerCursorId > 0);
    }
  });

  supportListWrap?.addEventListener("click", (e) => {
    const btn = e.target.closest(".js-open-support-chat");
    if (!btn) return;
    const cid = Number(btn.dataset.id || 0);
    if (cid <= 0) return;
    closeCustomerSupportModal();
    const nextGen = ++supportChatGen;
    activeSupportId = cid;
    if (pscInputEl) pscInputEl.value = "";
    if (pscModal) pscModal.hidden = false;
    void loadCustomerSupportThread(cid, nextGen, false);
    supportPollTimer = setInterval(() => {
      if (!isCurrentSupportChat(cid, nextGen)) {
        stopSupportPoll();
        return;
      }
      void loadCustomerSupportThread(cid, nextGen, true);
    }, 8000);
  });

  document.getElementById("psc-chat-form")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const reqContactId = activeSupportId;
    const reqGen = supportChatGen;
    if (!isCurrentSupportChat(reqContactId, reqGen) || supportSendInFlightGen === reqGen) return;
    const text = (pscInputEl?.value || "").trim();
    if (!text) {
      window.BakeApp.showToast("Vui lòng nhập nội dung tin nhắn.", "error");
      pscInputEl?.focus();
      return;
    }
    supportSendInFlightGen = reqGen;
    if (pscSendBtn) pscSendBtn.disabled = true;
    try {
      const res = await window.BakeApp.postJson("auth", "ajaxSendContactMessage", {
        contact_id: reqContactId,
        message: text,
      });
      void refreshMyContactsList();
      if (!isCurrentSupportChat(reqContactId, reqGen)) return;
      const item = res.data?.message_item;
      if (item && Number(item.id || 0) > 0) {
        // Gộp lạc quan theo ID, KHÔNG tự đẩy supportServerCursorId
        supportMessagesMap.set(Number(item.id), item);
        renderCustomerMessagesOrdered(true);
      }
      if (pscInputEl && pscInputEl.value.trim() === text) pscInputEl.value = "";
      window.BakeApp.showToast(res.message || "Đã gửi tin nhắn.", "success");
      void loadCustomerSupportThread(reqContactId, reqGen, true);
    } catch (err) {
      if (isCurrentSupportChat(reqContactId, reqGen)) {
        window.BakeApp.showToast(err.message || "Không thể gửi tin nhắn.", "error");
      }
    } finally {
      if (reqGen === supportChatGen) {
        supportSendInFlightGen = 0;
        if (pscSendBtn) pscSendBtn.disabled = false;
      }
    }
  });

  pscInputEl?.addEventListener("keydown", (e) => {
    if (e.key === "Enter" && !e.shiftKey) {
      e.preventDefault();
      document.getElementById("psc-chat-form")?.requestSubmit();
    }
  });
});
</script>
