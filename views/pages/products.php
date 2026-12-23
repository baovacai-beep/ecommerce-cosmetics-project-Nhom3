<?php
declare(strict_types=1);

$selectedCats = is_array($filters['category'] ?? null) ? $filters['category'] : (empty($filters['category']) ? [] : [$filters['category']]);
$selectedSubs = is_array($filters['sub'] ?? null) ? $filters['sub'] : (empty($filters['sub']) ? [] : [$filters['sub']]);
$selectedBrands = is_array($filters['brand'] ?? null) ? $filters['brand'] : (empty($filters['brand']) ? [] : [$filters['brand']]);
$selectedOrigins = is_array($filters['origin'] ?? null) ? $filters['origin'] : (empty($filters['origin']) ? [] : [$filters['origin']]);
$selectedStocks = is_array($filters['stock'] ?? null) ? $filters['stock'] : [];
$minBound = 0;
$maxBound = max(150000, (int) ($filterMeta['max_price'] ?? 150000));
$curMin = is_numeric($filters['min_price'] ?? '') ? (int) $filters['min_price'] : $minBound;
$curMax = is_numeric($filters['max_price'] ?? '') ? (int) $filters['max_price'] : $maxBound;

$subByCat = [];
foreach ($filterMeta['subcategories'] as $sc) {
    $subByCat[$sc['category_name']][] = $sc['name'];
}

$activeHeading = 'Tất cả sản phẩm';
$breadcrumbLeaf = 'Sản phẩm';
if (!empty($filters['q'])) {
    $activeHeading = 'Kết quả tìm kiếm: "' . (string) $filters['q'] . '"';
} elseif (count($selectedSubs) === 1) {
    $activeHeading = (string) $selectedSubs[0];
    $breadcrumbLeaf = (string) $selectedSubs[0];
} elseif (count($selectedCats) === 1) {
    $activeHeading = (string) $selectedCats[0];
    $breadcrumbLeaf = (string) $selectedCats[0];
}

$quickCardDetails = [
    'Nguyên liệu' => ['Nguyên liệu làm bánh', 'Bột mì, đường, bơ lạt, kem tươi, cacao & matcha'],
    'Dụng cụ' => ['Dụng cụ làm bánh', 'Khuôn nướng, cân điện tử, phới lồng & spatula'],
    'Phụ kiện & Đóng gói' => ['Phụ kiện & đóng gói', 'Hộp bánh, túi kraft, đế bánh & đồ trang trí'],
];
$catQuickCards = [];
foreach ($filterMeta['categories'] as $category) {
    [$label, $description] = $quickCardDetails[$category['name']] ?? [$category['name'], $category['description']];
    $catQuickCards[] = [
        'key' => $category['name'],
        'label' => $label,
        'desc' => $description ?? '',
        'img' => $category['image_path'] ?: 'images/logo.jpg',
    ];
}
$initialPerPage = 12;
$initialTotal = count($products);
$initialPages = max(1, (int) ceil($initialTotal / $initialPerPage));
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list" id="catalog-breadcrumb-list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <?php if ($breadcrumbLeaf !== 'Sản phẩm'): ?>
        <li class="breadcrumb__item"><a href="<?= App::e(App::url('?c=product&a=catalog')) ?>">Sản phẩm</a></li>
        <li class="breadcrumb__separator">/</li>
        <li class="breadcrumb__item active" id="catalog-breadcrumb-leaf"><?= App::e($breadcrumbLeaf) ?></li>
      <?php else: ?>
        <li class="breadcrumb__item active" id="catalog-breadcrumb-leaf">Sản phẩm</li>
      <?php endif; ?>
    </ul>
  </nav>

  <!-- 3 thẻ danh mục chính giúp lọc nhanh -->
  <section class="catalog-quick-cats" aria-label="Chọn nhanh danh mục chính">
    <?php foreach ($catQuickCards as $qc):
      $isCardActive = count($selectedCats) === 1 && $selectedCats[0] === $qc['key'] && empty($selectedSubs);
    ?>
      <button type="button"
              class="catalog-quick-cat js-quick-cat-card <?= $isCardActive ? 'is-active' : '' ?>"
              data-category="<?= App::e($qc['key']) ?>"
              aria-pressed="<?= $isCardActive ? 'true' : 'false' ?>">
        <img src="<?= App::e(App::asset($qc['img'])) ?>" alt="<?= App::e($qc['label']) ?>" class="catalog-quick-cat__img" loading="lazy">
        <div class="catalog-quick-cat__body">
          <strong><?= App::e($qc['label']) ?></strong>
          <span><?= App::e($qc['desc']) ?></span>
        </div>
      </button>
    <?php endforeach; ?>
  </section>

  <div class="products-layout" id="san-pham-noi-bat">
    <!-- BỘ LỌC BÊN TRÁI (SIDEBAR) -->
    <aside class="products-sidebar is-mobile-hidden" id="products-sidebar" aria-label="Bộ lọc sản phẩm">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:14px;">
        <h2 class="products-sidebar__title" style="margin:0;border-bottom:none;padding-bottom:0;">Bộ lọc sản phẩm</h2>
        <div style="display:flex;align-items:center;gap:8px;">
          <button type="button" class="products-sidebar__reset-link" id="btn-reset-filters">Đặt lại</button>
          <button type="button" class="btn btn--outline-dark btn--sm mobile-filter-close js-mobile-filter-close" aria-label="Đóng bộ lọc">Đóng</button>
        </div>
      </div>

      <div style="margin-bottom:14px;">
        <label for="catalog-search-input" class="visually-hidden">Tìm kiếm theo tên</label>
        <input id="catalog-search-input" type="search" class="filter-price-input" style="width:100%;" placeholder="Tìm bột mì, bơ, khuôn..." value="<?= App::e($filters['q'] ?? '') ?>">
      </div>

      <?php foreach ($filterMeta['categories'] as $cat):
        $cname = (string) $cat['name'];
        $subs = $subByCat[$cname] ?? [];
        $hasActiveSub = count(array_intersect($selectedSubs, $subs)) > 0;
        $isExpanded = in_array($cname, $selectedCats, true) || $hasActiveSub || ($cname === 'Nguyên liệu' && empty($selectedCats) && empty($selectedSubs));
      ?>
        <div class="filter-group <?= $isExpanded ? '' : 'is-collapsed' ?>">
          <button type="button" class="filter-group__head js-filter-acc-toggle" aria-expanded="<?= $isExpanded ? 'true' : 'false' ?>">
            <span><?= App::e($cname) ?></span>
            <span class="js-acc-sign"><?= $isExpanded ? '−' : '+' ?></span>
          </button>
          <div class="filter-group__body">
            <label class="filter-check">
              <input type="checkbox" class="js-filter-cat" value="<?= App::e($cname) ?>" <?= in_array($cname, $selectedCats, true) ? 'checked' : '' ?>>
              <span>Tất cả <?= App::e($cname) ?></span>
            </label>
            <?php foreach ($subs as $subName): ?>
              <label class="filter-check">
                <input type="checkbox" class="js-filter-sub" value="<?= App::e($subName) ?>" <?= in_array($subName, $selectedSubs, true) ? 'checked' : '' ?>>
                <span><?= App::e($subName) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <!-- Khoảng giá (Dual-handle Slider khớp CSS style.css) -->
      <div class="filter-group">
        <button type="button" class="filter-group__head js-filter-acc-toggle" aria-expanded="true">
          <span>Khoảng giá</span>
          <span class="js-acc-sign">−</span>
        </button>
        <div class="filter-group__body">
          <div class="price-slider-readout" aria-live="polite">
            <span id="price-readout-min"><?= App::e(App::formatCurrency($curMin)) ?></span>
            <span>–</span>
            <span id="price-readout-max"><?= App::e(App::formatCurrency($curMax)) ?></span>
          </div>
          <div class="price-slider-track-wrap">
            <div class="price-slider-rail" aria-hidden="true">
              <div class="price-slider-fill" id="price-slider-fill"></div>
            </div>
            <input type="range" id="price-slider-min" class="price-slider-input price-slider-input--min" min="0" max="<?= $maxBound ?>" step="1000" value="<?= $curMin ?>" aria-label="Kéo chọn giá tối thiểu">
            <input type="range" id="price-slider-max" class="price-slider-input price-slider-input--max" min="0" max="<?= $maxBound ?>" step="1000" value="<?= $curMax ?>" aria-label="Kéo chọn giá tối đa">
          </div>
          <div class="filter-price-inputs-grid">
            <div class="filter-price-field">
              <label for="price-min-input" class="filter-price-field__label">Tối thiểu (₫)</label>
              <input id="price-min-input" type="number" class="filter-price-input" min="0" max="<?= $maxBound ?>" step="1000" value="<?= $curMin ?>" aria-label="Giá tối thiểu">
            </div>
            <div class="filter-price-field">
              <label for="price-max-input" class="filter-price-field__label">Tối đa (₫)</label>
              <input id="price-max-input" type="number" class="filter-price-input" min="0" max="<?= $maxBound ?>" step="1000" value="<?= $curMax ?>" aria-label="Giá tối đa">
            </div>
          </div>
          <div class="price-quick-presets" role="group" aria-label="Chọn nhanh khoảng giá">
            <button type="button" class="price-preset-btn js-price-preset <?= ($curMin === 0 && $curMax === $maxBound) ? 'is-active' : '' ?>" data-min="0" data-max="<?= $maxBound ?>">Tất cả</button>
            <button type="button" class="price-preset-btn js-price-preset <?= ($curMin === 0 && $curMax === 50000) ? 'is-active' : '' ?>" data-min="0" data-max="50000">Dưới 50K</button>
            <button type="button" class="price-preset-btn js-price-preset <?= ($curMin === 50000 && $curMax === 100000) ? 'is-active' : '' ?>" data-min="50000" data-max="100000">50K – 100K</button>
            <button type="button" class="price-preset-btn js-price-preset <?= ($curMin === 100000 && $curMax === $maxBound) ? 'is-active' : '' ?>" data-min="100000" data-max="<?= $maxBound ?>">Trên 100K</button>
          </div>
        </div>
      </div>

      <!-- Trạng thái & Ưu đãi -->
      <div class="filter-group <?= !empty($selectedStocks) ? '' : 'is-collapsed' ?>">
        <button type="button" class="filter-group__head js-filter-acc-toggle" aria-expanded="<?= !empty($selectedStocks) ? 'true' : 'false' ?>">
          <span>Trạng thái &amp; Ưu đãi</span>
          <span class="js-acc-sign"><?= !empty($selectedStocks) ? '−' : '+' ?></span>
        </button>
        <div class="filter-group__body">
          <label class="filter-check">
            <input type="checkbox" class="js-filter-stock" value="in_stock" <?= in_array('in_stock', $selectedStocks, true) ? 'checked' : '' ?>>
            <span>Còn hàng sẵn kho</span>
          </label>
          <label class="filter-check">
            <input type="checkbox" class="js-filter-stock" value="sale" <?= in_array('sale', $selectedStocks, true) ? 'checked' : '' ?>>
            <span>Đang giảm giá</span>
          </label>
          <label class="filter-check">
            <input type="checkbox" class="js-filter-stock" value="new" <?= in_array('new', $selectedStocks, true) ? 'checked' : '' ?>>
            <span>Sản phẩm mới</span>
          </label>
          <label class="filter-check">
            <input type="checkbox" class="js-filter-stock" value="coming_soon" <?= in_array('coming_soon', $selectedStocks, true) ? 'checked' : '' ?>>
            <span>Sắp mở bán</span>
          </label>
        </div>
      </div>

      <!-- Thương hiệu -->
      <div class="filter-group <?= !empty($selectedBrands) ? '' : 'is-collapsed' ?>">
        <button type="button" class="filter-group__head js-filter-acc-toggle" aria-expanded="<?= !empty($selectedBrands) ? 'true' : 'false' ?>">
          <span>Thương hiệu</span>
          <span class="js-acc-sign"><?= !empty($selectedBrands) ? '−' : '+' ?></span>
        </button>
        <div class="filter-group__body">
          <?php foreach ($filterMeta['brands'] as $br): ?>
            <label class="filter-check">
              <input type="checkbox" class="js-filter-brand" value="<?= App::e($br['name']) ?>" <?= in_array($br['name'], $selectedBrands, true) ? 'checked' : '' ?>>
              <span><?= App::e($br['name']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
              <!-- Xuất xứ -->
      <div class="filter-group <?= !empty($selectedOrigins) ? '' : 'is-collapsed' ?>">
        <button type="button" class="filter-group__head js-filter-acc-toggle" aria-expanded="<?= !empty($selectedOrigins) ? 'true' : 'false' ?>">
          <span>Xuất xứ</span>
          <span class="js-acc-sign"><?= !empty($selectedOrigins) ? '−' : '+' ?></span>
        </button>
        <div class="filter-group__body">
          <?php foreach (($filterMeta['origins'] ?? []) as $origin): ?>
            <label class="filter-check">
              <input type="checkbox" class="js-filter-origin" value="<?= App::e($origin) ?>" <?= in_array($origin, $selectedOrigins, true) ? 'checked' : '' ?>>
              <span><?= App::e($origin) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    </aside>

    <!-- CỘT PHẢI: HEADER SẮP XẾP + CHIPS + LƯỚI SẢN PHẨM + PHÂN TRANG -->
    <section aria-label="Danh sách sản phẩm">
      <div class="products-main-header">
        <div>
          <h1 class="products-main-header__title" id="products-page-heading"><?= App::e($activeHeading) ?></h1>
          <p id="product-count-label" class="products-main-header__sub" aria-live="polite">
            Hiển thị <strong><?= $initialTotal ?></strong> sản phẩm
          </p>
        </div>

        <div class="products-sort-wrap">
          <button type="button" class="btn btn--outline-dark mobile-filter-toggle js-mobile-filter-toggle" aria-controls="products-sidebar" aria-expanded="false">Bộ lọc</button>
          <label class="visually-hidden" for="catalog-sort-select">Sắp xếp sản phẩm</label>
          <select id="catalog-sort-select" class="products-sort-select">
            <option value="featured" <?= ($filters['sort'] ?? '') === 'featured' ? 'selected' : '' ?>>Sắp xếp: Mặc định</option>
            <option value="price-asc" <?= ($filters['sort'] ?? '') === 'price-asc' ? 'selected' : '' ?>>Giá: Thấp đến cao</option>
            <option value="price-desc" <?= ($filters['sort'] ?? '') === 'price-desc' ? 'selected' : '' ?>>Giá: Cao đến thấp</option>
            <option value="name-asc" <?= ($filters['sort'] ?? '') === 'name-asc' ? 'selected' : '' ?>>Tên: A - Z</option>
            <option value="name-desc" <?= ($filters['sort'] ?? '') === 'name-desc' ? 'selected' : '' ?>>Tên: Z - A</option>
            <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
          </select>
        </div>
      </div>

      <div class="catalog-active-chips" id="catalog-active-chips" hidden></div>

      <div id="catalog-filter-error" role="alert" aria-live="assertive" hidden style="margin:0 0 14px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;border-radius:12px;border:1px solid #fca5a5;background:#fef2f2;color:#991b1b;font-size:13.5px;line-height:1.45;">
          <span id="catalog-filter-error-text">Không thể tải bộ lọc sản phẩm. Bộ lọc và dữ liệu hiện tại vẫn được giữ nguyên.</span>
          <button type="button" class="btn btn--outline-dark btn--sm" id="btn-retry-catalog-filter">Thử lại</button>
        </div>
      </div>

      <div class="product-grid" id="catalog-product-grid" aria-busy="false">
        <?php if (empty($products)): ?>
          <div class="no-products-message" style="grid-column:1 / -1;">
            <strong>Không tìm thấy sản phẩm nào phù hợp</strong>
            <p>Hãy thử từ khóa khác, nới rộng khoảng giá hoặc nhấn "Đặt lại" để xem toàn bộ danh mục của BakeMate.</p>
            <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary" style="margin-top:12px;">Xóa bộ lọc và xem tất cả</a>
          </div>
        <?php else: ?>
          <?php foreach (array_slice($products, 0, $initialPerPage) as $p): ?>
            <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <nav class="bm-pagination" id="catalog-pagination" aria-label="Phân trang sản phẩm" <?= $initialPages <= 1 ? 'hidden' : '' ?>></nav>
    </section>
  </div>

  <?php if (!empty($recentProducts)): ?>
    <section class="recent-viewed-section" id="recent-viewed-section">
      <div class="home-section-head">
        <div>
          <h2 class="home-section-head__title">Sản phẩm đã xem gần đây</h2>
        </div>
        <button type="button" class="btn btn--outline btn--sm js-clear-recent">Xóa lịch sử</button>
      </div>
      <div class="recent-viewed-grid">
        <?php foreach ($recentProducts as $p): ?>
          <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const maxBound = <?= (int) $maxBound ?>;
  const PER_PAGE = 12;
  const minInput = document.getElementById("price-min-input");
  const maxInput = document.getElementById("price-max-input");
  const sliderMin = document.getElementById("price-slider-min");
  const sliderMax = document.getElementById("price-slider-max");
  const fill = document.getElementById("price-slider-fill");
  const readMin = document.getElementById("price-readout-min");
  const readMax = document.getElementById("price-readout-max");
  const searchInput = document.getElementById("catalog-search-input");
  const sortSelect = document.getElementById("catalog-sort-select");
  const grid = document.getElementById("catalog-product-grid");
  const countLabel = document.getElementById("product-count-label");
  const headingEl = document.getElementById("products-page-heading");
  const chipsWrap = document.getElementById("catalog-active-chips");
  const paginationWrap = document.getElementById("catalog-pagination");
  const sidebar = document.getElementById("products-sidebar");

  let allLoadedItems = <?= json_encode(array_values($products), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  let currentWishIds = <?= json_encode(array_values($wishlistIds ?? []), JSON_UNESCAPED_UNICODE) ?>;
  const canWishlist = <?= json_encode(Rbac::currentRole() === 'customer') ?>;
  let currentPage = 1;

  const mobileFilterToggle = document.querySelector(".js-mobile-filter-toggle");
  const mobileFilterClose = document.querySelector(".js-mobile-filter-close");
  const filterErrorBox = document.getElementById("catalog-filter-error");
  const filterErrorText = document.getElementById("catalog-filter-error-text");
  const retryFilterBtn = document.getElementById("btn-retry-catalog-filter");

  function isMobileFilterMode() {
    return Boolean(mobileFilterToggle && window.getComputedStyle(mobileFilterToggle).display !== "none");
  }

  function setMobileFilterOpen(open, restoreFocus) {
    if (!sidebar) return;
    sidebar.classList.toggle("is-mobile-hidden", !open);
    if (mobileFilterToggle) {
      mobileFilterToggle.setAttribute("aria-expanded", open ? "true" : "false");
    }
    if (open) {
      if (mobileFilterClose) mobileFilterClose.focus();
    } else if (restoreFocus && mobileFilterToggle) {
      mobileFilterToggle.focus();
    }
  }

  mobileFilterToggle?.addEventListener("click", () => {
    const nextOpen = sidebar ? sidebar.classList.contains("is-mobile-hidden") : false;
    setMobileFilterOpen(nextOpen, false);
  });
  mobileFilterClose?.addEventListener("click", () => {
    setMobileFilterOpen(false, true);
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && sidebar && !sidebar.classList.contains("is-mobile-hidden") && isMobileFilterMode()) {
      e.preventDefault();
      setMobileFilterOpen(false, true);
    }
  });

  document.querySelectorAll(".js-filter-acc-toggle").forEach((btn) => {
    btn.addEventListener("click", function () {
      const grp = btn.closest(".filter-group");
      if (!grp) return;
      const collapsed = grp.classList.toggle("is-collapsed");
      btn.setAttribute("aria-expanded", collapsed ? "false" : "true");
      const sign = btn.querySelector(".js-acc-sign");
      if (sign) sign.textContent = collapsed ? "+" : "−";
    });
  });

  function updateSliderVisual() {
    if (!sliderMin || !sliderMax || !fill) return;
    const minV = Number(sliderMin.value);
    const maxV = Number(sliderMax.value);
    const leftPct = (minV / maxBound) * 100;
    const rightPct = 100 - (maxV / maxBound) * 100;
    fill.style.left = leftPct + "%";
    fill.style.right = rightPct + "%";
    if (readMin) readMin.textContent = window.BakeApp.formatPrice(minV);
    if (readMax) readMax.textContent = window.BakeApp.formatPrice(maxV);
  }

  function collectParams() {
    return {
      q: searchInput ? searchInput.value.trim() : "",
      sort: sortSelect ? sortSelect.value : "featured",
      min_price: minInput ? Number(minInput.value || 0) : 0,
      max_price: maxInput ? Number(maxInput.value || maxBound) : maxBound,
      category: Array.from(document.querySelectorAll(".js-filter-cat:checked")).map((c) => c.value),
      sub: Array.from(document.querySelectorAll(".js-filter-sub:checked")).map((c) => c.value),
      brand: Array.from(document.querySelectorAll(".js-filter-brand:checked")).map((c) => c.value),
            origin: Array.from(document.querySelectorAll(".js-filter-origin:checked")).map((c) => c.value),
      stock: Array.from(document.querySelectorAll(".js-filter-stock:checked")).map((c) => c.value)
    };
  }

  function syncQuickCatHighlight(params) {
    document.querySelectorAll(".js-quick-cat-card").forEach((card) => {
      const cat = card.getAttribute("data-category");
      const active = params.category.length === 1 && params.category[0] === cat && params.sub.length === 0;
      card.classList.toggle("is-active", active);
      card.setAttribute("aria-pressed", active ? "true" : "false");
    });
  }

  function renderHeadingAndChips(params) {
    if (headingEl) {
      if (params.q) headingEl.textContent = 'Kết quả tìm kiếm: "' + params.q + '"';
      else if (params.sub.length === 1) headingEl.textContent = params.sub[0];
      else if (params.category.length === 1) headingEl.textContent = params.category[0];
      else headingEl.textContent = "Tất cả sản phẩm";
    }
    if (!chipsWrap) return;
    const stockLabels = { in_stock: "Còn hàng", sale: "Đang giảm giá", new: "Mới", coming_soon: "Sắp mở bán" };
    const chips = [];
    if (params.q) chips.push({ label: "Từ khóa: " + params.q, clear: () => { if (searchInput) searchInput.value = ""; } });
    params.category.forEach((v) => chips.push({ label: v, clear: () => { const el = document.querySelector(`.js-filter-cat[value="${CSS.escape(v)}"]`); if (el) el.checked = false; } }));
    params.sub.forEach((v) => chips.push({ label: v, clear: () => { const el = document.querySelector(`.js-filter-sub[value="${CSS.escape(v)}"]`); if (el) el.checked = false; } }));
    params.brand.forEach((v) => chips.push({ label: "Hãng: " + v, clear: () => { const el = document.querySelector(`.js-filter-brand[value="${CSS.escape(v)}"]`); if (el) el.checked = false; } }));
      params.origin.forEach((v) => chips.push({ label: "Xuất xứ: " + v, clear: () => { const el = document.querySelector(`.js-filter-origin[value="${CSS.escape(v)}"]`); if (el) el.checked = false; } }));
    params.stock.forEach((v) => chips.push({ label: stockLabels[v] || v, clear: () => { const el = document.querySelector(`.js-filter-stock[value="${CSS.escape(v)}"]`); if (el) el.checked = false; } }));
    if (params.min_price > 0 || params.max_price < maxBound) {
      chips.push({
        label: window.BakeApp.formatPrice(params.min_price) + " – " + window.BakeApp.formatPrice(params.max_price),
        clear: () => {
          if (minInput) minInput.value = 0;
          if (maxInput) maxInput.value = maxBound;
          if (sliderMin) sliderMin.value = 0;
          if (sliderMax) sliderMax.value = maxBound;
          updateSliderVisual();
        }
      });
    }
    if (!chips.length) {
      chipsWrap.hidden = true;
      chipsWrap.innerHTML = "";
      return;
    }
    const esc = window.BakeApp.escapeHtml;
    chipsWrap.innerHTML = chips.map((ch, i) => `
      <span class="catalog-chip">
        ${esc(ch.label)}
        <button type="button" class="catalog-chip__remove" data-chip-idx="${i}" aria-label="Bỏ lọc ${esc(ch.label)}">&times;</button>
      </span>
    `).join("") + `<button type="button" class="catalog-chip__clear-all" id="btn-clear-all-chips">Xóa tất cả bộ lọc</button>`;
    chipsWrap.hidden = false;
    chipsWrap.querySelectorAll(".catalog-chip__remove").forEach((b) => {
      b.addEventListener("click", () => {
        const idx = Number(b.getAttribute("data-chip-idx"));
        if (chips[idx]) {
          chips[idx].clear();
          runAjaxFilter();
        }
      });
    });
    document.getElementById("btn-clear-all-chips")?.addEventListener("click", () => {
      window.location.href = window.BakeApp.apiUrl("product", "catalog");
    });
  }

  function renderProductCardHtml(p) {
    const esc = window.BakeApp.escapeHtml;
    const fmt = window.BakeApp.formatPrice;
    const pid = Number(p.id);
    const price = Number(p.default_price || 0);
    const oldPrice = Number(p.default_old_price || price);
    const imgUrl = esc(window.BakeApp.assetUrl(p.primary_image || "images/logo.jpg"));
    const detailUrl = esc(window.BakeApp.apiUrl("product", "detail", { id: pid }));
    const isWish = currentWishIds.includes(pid);
    let tagHtml = "";
    if (Number(p.is_perishable) === 1) tagHtml = '<span class="product-card__tag product-card__tag--cold">Tươi lạnh</span>';
    else if (p.stock_status === "coming_soon" || p.stock_status === "out_of_stock") tagHtml = '<span class="product-card__tag product-card__tag--soon">Hết hàng</span>';
    else if (Number(p.is_new) === 1) tagHtml = '<span class="product-card__tag product-card__tag--new">Mới</span>';
    else if (oldPrice > price) tagHtml = `<span class="product-card__tag product-card__tag--sale">-${Math.round(((oldPrice - price) / Math.max(1, oldPrice)) * 100)}%</span>`;

    const actionBtn = (p.stock_status === "coming_soon" || p.stock_status === "out_of_stock")
      ? `<button type="button" class="btn btn--outline-dark btn--full" disabled>Hết hàng</button>`
      : `<button type="button" class="btn btn--primary btn--full js-quick-add-cart" data-product-id="${pid}" data-option-index="0">Thêm vào giỏ</button>`;

    return `
      <article class="product-card" data-product-id="${pid}">
        <a href="${detailUrl}" class="product-card__image-link" style="position:relative;">
          <div class="product-card__image-wrap">
            <img src="${imgUrl}" alt="${esc(p.name)}" class="product-card__image" loading="lazy">
          </div>
          ${tagHtml}
        </a>
        <div class="product-card__content">
          <div class="product-card__top-meta" style="margin-top:0;margin-bottom:6px;">
            <span class="product-card__category" style="margin-bottom:0;">${esc(p.category_name)}</span>
            ${canWishlist ? `<button type="button" class="wishlist-heart-btn js-wishlist-toggle ${isWish ? "is-active" : ""}" data-product-id="${pid}" aria-label="${isWish ? "Bỏ yêu thích" : "Thêm vào yêu thích"}">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="${isWish ? "currentColor" : "none"}" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            </button>` : ""}
          </div>
          <h3 class="product-card__title"><a href="${detailUrl}" style="color:inherit;text-decoration:none;">${esc(p.name)}</a></h3>
          <p class="product-card__pack" style="margin:0 0 8px;font-size:12.5px;color:#7c5c46;">${esc(p.packaging_label || p.default_variant_label || "")}</p>
          <div class="product-card__price-row">
            <span class="product-card__price">${fmt(price)}</span>
            ${oldPrice > price ? `<span class="product-card__old-price">${fmt(oldPrice)}</span>` : ""}
          </div>
          <div class="product-card__actions" style="margin-top:auto;display:grid;gap:8px;padding-top:10px;">
            ${actionBtn}
            <a href="${detailUrl}" class="btn btn--outline-dark btn--full">Xem chi tiết</a>
          </div>
        </div>
      </article>
    `;
  }

  function renderPage(page, scrollToGrid) {
    const total = allLoadedItems.length;
    const totalPages = Math.max(1, Math.ceil(total / PER_PAGE));
    currentPage = Math.max(1, Math.min(totalPages, page));
    const startIdx = (currentPage - 1) * PER_PAGE;
    const slice = allLoadedItems.slice(startIdx, startIdx + PER_PAGE);

    if (countLabel) {
      if (total === 0) {
        countLabel.innerHTML = "Hiển thị <strong>0</strong> sản phẩm";
      } else if (totalPages > 1) {
        countLabel.innerHTML = `Hiển thị <strong>${startIdx + 1}–${startIdx + slice.length}</strong> / <strong>${total}</strong> sản phẩm`;
      } else {
        countLabel.innerHTML = `Hiển thị <strong>${total}</strong> sản phẩm`;
      }
    }

    if (grid) {
      if (!slice.length) {
        grid.innerHTML = `
          <div class="no-products-message" style="grid-column:1 / -1;text-align:center;padding:48px 20px;">
            <strong style="display:block;font-size:18px;margin-bottom:8px;color:#70452b;">Không tìm thấy sản phẩm nào phù hợp</strong>
            <p style="margin:0 0 16px;color:#7c5c46;">Hãy thử từ khóa khác, nới rộng khoảng giá hoặc nhấn đặt lại bộ lọc.</p>
            <button type="button" class="btn btn--primary" id="btn-reset-filters-empty">Xóa bộ lọc và xem tất cả</button>
          </div>
        `;
        document.getElementById("btn-reset-filters-empty")?.addEventListener("click", () => {
          window.location.href = window.BakeApp.apiUrl("product", "catalog");
        });
      } else {
        grid.innerHTML = slice.map(renderProductCardHtml).join("");
      }
    }

    if (paginationWrap) {
      if (totalPages <= 1) {
        paginationWrap.hidden = true;
        paginationWrap.innerHTML = "";
      } else {
        let html = `<button type="button" class="bm-page-btn" data-page="${currentPage - 1}" ${currentPage <= 1 ? "disabled" : ""}>&larr; Trước</button>`;
        for (let i = 1; i <= totalPages; i++) {
          html += `<button type="button" class="bm-page-btn ${i === currentPage ? "is-active" : ""}" data-page="${i}" aria-current="${i === currentPage ? "page" : "false"}">${i}</button>`;
        }
        html += `<button type="button" class="bm-page-btn" data-page="${currentPage + 1}" ${currentPage >= totalPages ? "disabled" : ""}>Sau &rarr;</button>`;
        paginationWrap.innerHTML = html;
        paginationWrap.hidden = false;
        paginationWrap.querySelectorAll(".bm-page-btn").forEach((b) => {
          b.addEventListener("click", () => {
            const p = Number(b.getAttribute("data-page"));
            if (!b.disabled && p !== currentPage) renderPage(p, true);
          });
        });
      }
    }

    if (scrollToGrid && grid) {
      document.getElementById("san-pham-noi-bat")?.scrollIntoView({ behavior: "smooth", block: "start" });
    }
  }

  let debounceTimer = null;
  let latestFilterRequest = 0;
  let activeFilterController = null;

  function showFilterError(message) {
    if (filterErrorText) {
      filterErrorText.textContent = message || "Không thể tải bộ lọc sản phẩm. Bộ lọc và dữ liệu hiện tại vẫn được giữ nguyên.";
    }
    if (filterErrorBox) filterErrorBox.hidden = false;
  }

  function clearFilterError() {
    if (filterErrorBox) filterErrorBox.hidden = true;
  }

  retryFilterBtn?.addEventListener("click", () => {
    runAjaxFilter();
  });

  function scheduleFilter() {
    if (debounceTimer) clearTimeout(debounceTimer);
    debounceTimer = setTimeout(runAjaxFilter, 180);
  }

  async function runAjaxFilter() {
    const params = collectParams();
    const reqId = ++latestFilterRequest;

    if (activeFilterController) {
      try { activeFilterController.abort(); } catch (_) {}
    }
    const controller = typeof AbortController !== "undefined" ? new AbortController() : null;
    activeFilterController = controller;

    clearFilterError();
    if (grid) {
      grid.style.opacity = "0.55";
      grid.style.pointerEvents = "none";
      grid.setAttribute("aria-busy", "true");
    }

    try {
      const res = await fetch(window.BakeApp.apiUrl("product", "ajaxFilter", params), {
        headers: {
          "Accept": "application/json",
          "X-Requested-With": "XMLHttpRequest"
        },
        signal: controller ? controller.signal : undefined
      });
      let json = null;
      try {
        json = await res.json();
      } catch (_) {
        json = null;
      }

      if (reqId !== latestFilterRequest) return;

      if (!res.ok || !json || json.status !== "success" || !json.data || !Array.isArray(json.data.products)) {
        const errMsg = (json && json.message)
          ? json.message
          : ("Không thể tải danh sách sản phẩm (HTTP " + res.status + "). Dữ liệu hiện tại vẫn được giữ nguyên.");
        throw new Error(errMsg);
      }

      allLoadedItems = json.data.products;
      currentWishIds = Array.isArray(json.data.wishlist_ids) ? json.data.wishlist_ids : [];
      syncQuickCatHighlight(params);
      renderHeadingAndChips(params);

      try {
        const nextUrl = window.BakeApp.apiUrl("product", "catalog", {
          q: params.q || undefined,
          sort: params.sort !== "featured" ? params.sort : undefined,
          min_price: params.min_price > 0 ? params.min_price : undefined,
          max_price: params.max_price < maxBound ? params.max_price : undefined,
          category: params.category.length ? params.category : undefined,
          sub: params.sub.length ? params.sub : undefined,
          brand: params.brand.length ? params.brand : undefined,
          origin: params.origin.length ? params.origin : undefined,
          stock: params.stock.length ? params.stock : undefined
        });
        window.history.replaceState({}, "", nextUrl);
      } catch (_) {}

      clearFilterError();
      renderPage(1, false);
    } catch (e) {
      if (e && e.name === "AbortError") return;
      if (reqId !== latestFilterRequest) return;
      const msg = (e && e.message && e.message !== "Failed to fetch")
        ? e.message
        : "Mất kết nối khi tải bộ lọc sản phẩm. Bộ lọc và dữ liệu hiện tại vẫn được giữ nguyên.";
      showFilterError(msg);
      window.BakeApp.showToast(msg, "error");
    } finally {
      if (reqId === latestFilterRequest) {
        if (grid) {
          grid.style.opacity = "1";
          grid.style.pointerEvents = "auto";
          grid.setAttribute("aria-busy", "false");
        }
        if (activeFilterController === controller) {
          activeFilterController = null;
        }
      }
    }
  }

  document.querySelectorAll(".js-quick-cat-card").forEach((card) => {
    card.addEventListener("click", () => {
      const cat = card.getAttribute("data-category");
      const alreadyOnly = card.classList.contains("is-active");
      document.querySelectorAll(".js-filter-cat, .js-filter-sub").forEach((cb) => { cb.checked = false; });
      if (!alreadyOnly && cat) {
        const target = document.querySelector(`.js-filter-cat[value="${CSS.escape(cat)}"]`);
        if (target) {
          target.checked = true;
          const grp = target.closest(".filter-group");
          if (grp) {
            grp.classList.remove("is-collapsed");
            const head = grp.querySelector(".js-filter-acc-toggle");
            if (head) head.setAttribute("aria-expanded", "true");
            const sign = grp.querySelector(".js-acc-sign");
            if (sign) sign.textContent = "−";
          }
        }
      }
      runAjaxFilter();
    });
  });

  function syncFromSliders(changedMin) {
    let minV = Number(sliderMin.value);
    let maxV = Number(sliderMax.value);
    if (minV > maxV) {
      if (changedMin) { maxV = minV; sliderMax.value = maxV; }
      else { minV = maxV; sliderMin.value = minV; }
    }
    minInput.value = minV;
    maxInput.value = maxV;
    updateSliderVisual();
    scheduleFilter();
  }

  if (sliderMin) sliderMin.addEventListener("input", () => syncFromSliders(true));
  if (sliderMax) sliderMax.addEventListener("input", () => syncFromSliders(false));
  if (minInput) minInput.addEventListener("input", () => {
    const v = Math.max(0, Math.min(Number(minInput.value || 0), Number(maxInput.value || maxBound)));
    sliderMin.value = v;
    updateSliderVisual();
    scheduleFilter();
  });
  if (maxInput) maxInput.addEventListener("input", () => {
    const v = Math.min(maxBound, Math.max(Number(maxInput.value || maxBound), Number(minInput.value || 0)));
    sliderMax.value = v;
    updateSliderVisual();
    scheduleFilter();
  });

  document.querySelectorAll(".js-price-preset").forEach((btn) => {
    btn.addEventListener("click", () => {
      document.querySelectorAll(".js-price-preset").forEach((b) => b.classList.remove("is-active"));
      btn.classList.add("is-active");
      const mn = Number(btn.getAttribute("data-min") || 0);
      const mx = Number(btn.getAttribute("data-max") || maxBound);
      sliderMin.value = mn;
      sliderMax.value = mx;
      minInput.value = mn;
      maxInput.value = mx;
      updateSliderVisual();
      runAjaxFilter();
    });
  });

 document.querySelectorAll(".js-filter-cat, .js-filter-sub, .js-filter-brand, .js-filter-origin, .js-filter-stock").forEach((cb) => {
    cb.addEventListener("change", runAjaxFilter);
  });
  if (searchInput) searchInput.addEventListener("input", scheduleFilter);
  if (sortSelect) sortSelect.addEventListener("change", runAjaxFilter);

  document.getElementById("btn-reset-filters")?.addEventListener("click", () => {
    window.location.href = window.BakeApp.apiUrl("product", "catalog");
  });

  document.querySelectorAll(".js-clear-recent").forEach((b) => {
    b.addEventListener("click", async () => {
      await window.BakeApp.postJson("product", "ajaxClearRecent", {});
      document.getElementById("recent-viewed-section")?.remove();
    });
  });

  document.addEventListener("bakemate:wishlist-changed", (e) => {
    const detail = e && e.detail;
    if (detail && Array.isArray(detail.ids)) {
      currentWishIds = detail.ids.map(Number);
    }
  });

  updateSliderVisual();
  renderHeadingAndChips(collectParams());
  if (allLoadedItems.length > PER_PAGE) {
    renderPage(1, false);
  }
});
</script>
