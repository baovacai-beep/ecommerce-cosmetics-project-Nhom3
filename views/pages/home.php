<?php
declare(strict_types=1);

$categoryNamesBySlug = array_column($catalogHierarchy['categories'], 'name', 'slug');
$categoryUrl = static fn(string $slug): string => App::url('?c=product&a=catalog'
    . (isset($categoryNamesBySlug[$slug]) ? '&category=' . urlencode($categoryNamesBySlug[$slug]) : ''));

$flipJson = array_map(static function (array $r): array {
    $comboItems = [];
    $comboPrice = 0;
    foreach ($r['ingredients'] as $ing) {
        if (!empty($ing['product_id']) && !empty($ing['variant'])) {
            $qty = max(1, (int) ($ing['packs_needed'] ?? 1));
            $comboItems[] = [
                'product_id' => (int) $ing['product_id'],
                'option_index' => (int) ($ing['option_index'] ?? 0),
                'quantity' => $qty,
            ];
            $comboPrice += ((int) $ing['variant']['price']) * $qty;
        }
    }
    return [
        'id' => (int) $r['id'],
        'slug' => (string) $r['slug'],
        'code' => (string) $r['code'],
        'title' => (string) $r['title'],
        'subtitle' => (string) $r['subtitle'],
        'time' => (string) $r['time_label'],
        'diff' => (string) $r['difficulty'],
        'defaultServings' => (int) $r['default_servings'],
        'image' => App::asset((string) $r['image_path']),
        'ingredients' => array_slice(array_map(static function (array $ing): string {
            $amt = (string) $ing['base_amount'];
            $unit = trim((string) $ing['unit']);
            $sep = preg_match('/^(g|kg|ml|l)$/i', $unit) ? '' : ' ';
            return $amt . $sep . $unit . ' ' . $ing['name'];
        }, $r['ingredients']), 0, 4),
        'steps' => array_slice($r['steps'] ?? [], 0, 3),
        'comboItems' => $comboItems,
        'comboTotal' => $comboPrice,
    ];
}, $flipbookRecipes ?? []);
?>
<!-- 1. Hero Carousel (3 slide, nút chuyển, chỉ báo slide, tự động chuyển & responsive) -->
<section class="hero-carousel" id="hero-carousel" aria-roledescription="carousel" aria-label="Banner nổi bật BakeMate" tabindex="0">
  <div class="hero-carousel__slides">
    <article class="hero-slide is-active" aria-hidden="false" aria-label="Slide 1 trên 3: Bắt đầu hành trình làm bánh – Ngọt ngào cùng BakeMate">
      <div class="hero-slide__bg" style="background-image: url('<?= App::e(App::asset('images/banners/banner-01.webp')) ?>');"></div>
      <div class="hero-slide__overlay"></div>
      <div class="hero-banner__content">
        <span class="hero-banner__badge">NGƯỜI BẠN ĐỒNG HÀNH CÙNG ĐAM MÊ LÀM BÁNH</span>
        <h1 class="hero-banner__title">Bắt đầu hành trình làm bánh – Ngọt ngào cùng BakeMate</h1>
        <p class="hero-banner__desc">
          Từ nguyên liệu chất lượng đến dụng cụ cần thiết, BakeMate giúp bạn chuẩn bị mọi thứ để tự tay tạo nên những chiếc bánh thơm ngon ngay tại nhà.
        </p>
        <div class="hero-banner__actions">
          <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary">Khám phá sản phẩm</a>
          <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--outline">Khám phá công thức</a>
        </div>
      </div>
    </article>

    <article class="hero-slide" aria-hidden="true" aria-label="Slide 2 trên 3: Cần bao nhiêu, chọn bấy nhiêu">
      <div class="hero-slide__bg" style="background-image: url('<?= App::e(App::asset('images/banners/banner-02.jpg')) ?>');"></div>
      <div class="hero-slide__overlay"></div>
      <div class="hero-banner__content">
        <span class="hero-banner__badge">MUA ĐÚNG LƯỢNG – TIẾT KIỆM HƠN</span>
        <h2 class="hero-banner__title">Cần bao nhiêu, chọn bấy nhiêu</h2>
        <p class="hero-banner__desc">
          Linh hoạt lựa chọn định lượng nguyên liệu phù hợp với nhu cầu và quy mô từng mẻ bánh. Hạn chế dư thừa, tối ưu chi phí.
        </p>
        <div class="hero-banner__actions">
          <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary">Chọn nguyên liệu ngay</a>
        </div>
      </div>
    </article>

    <article class="hero-slide" aria-hidden="true" aria-label="Slide 3 trên 3: Đơn hàng đầu tiên giảm ngay 10%">
      <div class="hero-slide__bg" style="background-image: url('<?= App::e(App::asset('images/banners/banner-03.jfif')) ?>');"></div>
      <div class="hero-slide__overlay"></div>
      <div class="hero-banner__content">
        <span class="hero-banner__badge">ƯU ĐÃI DÀNH RIÊNG CHO BẠN MỚI</span>
        <h2 class="hero-banner__title">Đơn hàng đầu tiên giảm ngay 10%</h2>
        <p class="hero-banner__desc">
          Bắt đầu hành trình làm bánh cùng BakeMate và nhận ưu đãi 10% cho đơn hàng đầu tiên với mã CHAOBANMOI.
        </p>
        <div class="hero-banner__actions">
          <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary">Mua sắm ngay</a>
        </div>
      </div>
    </article>
  </div>

  <div class="hero-carousel__controls">
    <button type="button" class="hero-carousel__arrow hero-carousel__prev" aria-label="Banner trước (Phím mũi tên trái)">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    </button>
    <div class="hero-carousel__dots" role="tablist" aria-label="Chọn banner hiển thị">
      <button type="button" class="hero-carousel__dot is-active" role="tab" aria-selected="true" aria-label="Banner 1"></button>
      <button type="button" class="hero-carousel__dot" role="tab" aria-selected="false" aria-label="Banner 2"></button>
      <button type="button" class="hero-carousel__dot" role="tab" aria-selected="false" aria-label="Banner 3"></button>
    </div>
    <button type="button" class="hero-carousel__arrow hero-carousel__next" aria-label="Banner tiếp theo (Phím mũi tên phải)">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
    </button>
  </div>
  <div class="hero-carousel__progress" aria-hidden="true">
    <div class="hero-carousel__progress-fill"></div>
  </div>
</section>

<main class="site-main">
  <!-- 2. Khám phá thế giới BakeMate (3 thẻ danh mục chính + 1 thẻ nổi bật Combo bên dưới) -->
  <section class="products-section category-discovery home-intro-section" aria-labelledby="discovery-heading">
    <div class="category-discovery__header">
      <span class="category-discovery__eyebrow">KHÁM PHÁ THẾ GIỚI BAKEMATE</span>
      <h2 class="products-section__title" id="discovery-heading">Mọi thứ bạn cần để làm bánh tại nhà</h2>
      <p class="products-section__desc">Từ nguyên liệu, dụng cụ đến phụ kiện và các combo được chuẩn bị theo công thức, BakeMate mang đến những lựa chọn cần thiết để bạn thỏa sức sáng tạo trong căn bếp của mình.</p>
    </div>

    <div class="category-grid-3">
      <!-- Thẻ 1: Nguyên liệu làm bánh -->
      <a href="<?= App::e($categoryUrl('nguyen-lieu')) ?>" class="category-card" aria-label="Nguyên liệu làm bánh">
        <div class="category-card__image-wrap">
          <img src="<?= App::e(App::asset('images/categories/baking-ingredients.webp')) ?>" alt="Nguyên liệu làm bánh" class="category-card__img" loading="lazy">
          <span class="category-card__scrim" aria-hidden="true"></span>
        </div>
        <div class="category-card__body">
          <h3 class="category-card__title">Nguyên liệu làm bánh</h3>
          <p class="category-card__desc">Bột mì, đường tinh luyện, bơ lạt, kem tươi, cacao, matcha và nguyên liệu tạo cấu trúc chuẩn vị.</p>
          <span class="category-card__link">Khám phá nguyên liệu &rarr;</span>
        </div>
      </a>

      <!-- Thẻ 2: Dụng cụ làm bánh -->
      <a href="<?= App::e($categoryUrl('dung-cu')) ?>" class="category-card" aria-label="Dụng cụ làm bánh">
        <div class="category-card__image-wrap">
          <img src="<?= App::e(App::asset('images/categories/baking-tools.webp')) ?>" alt="Dụng cụ làm bánh" class="category-card__img" loading="lazy">
          <span class="category-card__scrim" aria-hidden="true"></span>
        </div>
        <div class="category-card__body">
          <h3 class="category-card__title">Dụng cụ làm bánh</h3>
          <p class="category-card__desc">Khuôn bánh chống dính, cân điện tử, dụng cụ trộn, rây bột, máy đánh trứng và bàn xoay trang trí.</p>
          <span class="category-card__link">Khám phá dụng cụ &rarr;</span>
        </div>
      </a>

      <!-- Thẻ 3: Phụ kiện & đóng gói -->
      <a href="<?= App::e($categoryUrl('phu-kien-dong-goi')) ?>" class="category-card" aria-label="Phụ kiện & đóng gói">
        <div class="category-card__image-wrap">
          <img src="<?= App::e(App::asset('images/categories/baking-accessories.jfif')) ?>" alt="Phụ kiện và đóng gói bánh" class="category-card__img" loading="lazy">
          <span class="category-card__scrim" aria-hidden="true"></span>
        </div>
        <div class="category-card__body">
          <h3 class="category-card__title">Phụ kiện &amp; đóng gói</h3>
          <p class="category-card__desc">Hộp cupcake, túi giấy kraft, đế bánh kem, khay đựng bánh, nến, topper, sticker và ruy băng trang trí.</p>
          <span class="category-card__link">Khám phá phụ kiện &rarr;</span>
        </div>
      </a>
    </div>

    <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="category-combo-featured" aria-label="Combo nguyên liệu theo công thức">
      <div class="category-combo-featured__media">
        <img src="<?= App::e(App::asset('images/categories/baking-recipe-combo.jpg')) ?>" alt="Combo nguyên liệu theo công thức" class="category-combo-featured__img" loading="lazy">
      </div>
      <div class="category-combo-featured__body">
        <span class="category-discovery__eyebrow" style="margin-bottom:0;">GIẢI PHÁP TIỆN LỢI</span>
        <h3 class="category-combo-featured__title">Combo nguyên liệu theo công thức</h3>
        <p class="category-combo-featured__desc">Các combo nguyên liệu được lựa chọn và định lượng sẵn theo từng công thức, giúp bạn tiết kiệm thời gian chuẩn bị và dễ dàng bắt tay vào làm những món bánh yêu thích.</p>
        <span class="btn btn--primary">Khám phá combo &rarr;</span>
      </div>
    </a>

    <div class="home-intro-cta">
      <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary">Xem tất cả sản phẩm</a>
      <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--outline-dark">Khám phá Công thức &amp; Chọn combo</a>
    </div>
  </section>

  <!-- Sản phẩm nổi bật được quản trị viên chọn -->
  <section class="home-favorites-section" aria-labelledby="favorites-heading">
    <div class="home-section-head">
      <div>
        <h2 class="home-section-head__title" id="favorites-heading">Sản phẩm nổi bật</h2>
        <p class="home-section-head__sub">Chọn lựa những nguyên liệu và dụng cụ phù hợp cho chiếc bánh hoàn hảo.</p>
      </div>
      <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="home-section-head__link">Xem tất cả sản phẩm &rarr;</a>
    </div>

    <div class="product-grid">
      <?php foreach ($featuredProducts as $p): ?>
        <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <?php if (empty($featuredProducts)): ?>
      <p>Hiện chưa có sản phẩm nổi bật.</p>
    <?php endif; ?>
  </section>

  <section class="home-favorites-section" aria-labelledby="bestsellers-heading">
    <div class="home-section-head">
      <div>
        <h2 class="home-section-head__title" id="bestsellers-heading">Sản phẩm bán chạy</h2>
        <p class="home-section-head__sub">Dựa trên số lượng sản phẩm trong các đơn đã hoàn tất.</p>
      </div>
      <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="home-section-head__link">Xem tất cả sản phẩm &rarr;</a>
    </div>
    <?php if (empty($bestsellingProducts)): ?>
      <p>Chưa có sản phẩm bán chạy từ các đơn đã hoàn tất.</p>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($bestsellingProducts as $p): ?>
          <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- 4. Flipbook 3D (Hiệu ứng lật trang 3D, nút điều hướng, hỗ trợ di động & phương án hiển thị thay thế khi không hỗ trợ 3D) -->
  <section class="recipe-flipbook-section" aria-labelledby="flipbook-heading">
    <div class="home-section-head">
      <div>
        <h2 class="home-section-head__title" id="flipbook-heading">Công thức gợi ý</h2>
        <p class="home-section-head__sub">Mỗi công thức là một hành trình sáng tạo, bắt đầu từ những điều giản đơn.</p>
      </div>
      <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="home-section-head__link">Xem tất cả công thức &rarr;</a>
    </div>

    <div class="recipe-flipbook-wrap" id="recipe-flipbook" tabindex="0" aria-label="Sách lật công thức làm bánh BakeMate"></div>
  </section>

  <!-- 5. Góc Blog làm bánh (3 bài viết mới nhất từ Baking Journal) -->
  <?php if (!empty($latestPosts)): ?>
    <section class="home-blog-section" aria-labelledby="home-blog-heading">
      <div class="home-section-head">
        <div>
          <h2 class="home-section-head__title" id="home-blog-heading">Blog &amp; Kinh nghiệm làm bánh</h2>
          <p class="home-section-head__sub">Mẹo chọn nguyên liệu chuẩn vị, kỹ thuật nướng bánh và bí quyết thành công ngay từ lần đầu.</p>
        </div>
        <a href="<?= App::e(App::url('?c=home&a=blog')) ?>" class="home-section-head__link">Xem tất cả Blog &rarr;</a>
      </div>
      <div class="blog-grid">
        <?php foreach ($latestPosts as $post):
          $postUrl = App::url('?c=home&a=blogDetail&id=' . urlencode((string) $post['slug']));
        ?>
          <article class="blog-card">
            <a href="<?= App::e($postUrl) ?>" class="blog-card__media" aria-label="<?= App::e($post['title']) ?>">
              <img src="<?= App::e(App::asset((string) $post['image_path'])) ?>" alt="<?= App::e($post['title']) ?>" class="blog-card__img" loading="lazy">
              <span class="blog-card__category"><?= App::e($post['category']) ?></span>
            </a>
            <div class="blog-card__body">
              <div>
                <div class="blog-card__meta">
                  <span><?= App::e($post['read_time']) ?></span>
                  <?php if (!empty($post['difficulty'])): ?>
                    <span>&middot;</span>
                    <span>Độ khó: <?= App::e($post['difficulty']) ?></span>
                  <?php endif; ?>
                </div>
                <h3 class="blog-card__title">
                  <a href="<?= App::e($postUrl) ?>"><?= App::e($post['title']) ?></a>
                </h3>
                <p class="blog-card__excerpt"><?= App::e($post['excerpt']) ?></p>
              </div>
              <div class="blog-card__bottom" style="display:flex;flex-direction:row;justify-content:space-between;align-items:center;border-top:1px solid #f0e4d3;padding-top:10px;font-size:12.5px;color:#7c5c46;">
                <span><?= App::e($post['published_at_label']) ?></span>
                <a href="<?= App::e($postUrl) ?>" class="blog-card__readmore">Đọc tiếp <span class="blog-card__arrow" aria-hidden="true">&rarr;</span></a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- 6. Giới thiệu nhanh về BakeMate -->
  <section class="home-about-band" aria-labelledby="home-about-heading">
    <div class="home-about-band__content">
      <span class="category-discovery__eyebrow" style="margin-bottom:6px;">CÂU CHUYỆN BAKEMATE</span>
      <h2 id="home-about-heading" class="home-about-band__title">Một chút nguyên liệu, thật nhiều niềm vui trong căn bếp của bạn</h2>
      <p class="home-about-band__desc">BakeMate kết nối công thức chuẩn vị với nguyên liệu và dụng cụ đúng quy cách, giúp người mới bắt đầu cũng như thợ bánh tại nhà chuẩn bị gọn nhẹ, tiết kiệm và luôn trọn vẹn cảm hứng.</p>
      <div class="home-about-band__actions">
        <a href="<?= App::e(App::url('?c=home&a=about')) ?>" class="btn btn--primary">Tìm hiểu về BakeMate</a>
        <a href="<?= App::e(App::url('?c=home&a=contact')) ?>" class="btn btn--outline-dark">Liên hệ tư vấn</a>
      </div>
    </div>
    <div class="home-about-band__media">
      <img src="<?= App::e(App::asset('images/about-story.jpg')) ?>" alt="Căn bếp làm bánh ấm cúng cùng BakeMate" loading="lazy">
    </div>
  </section>
</main>

<script>
(function () {
  "use strict";

  const prefersReducedMotion =
    typeof window !== "undefined" &&
    typeof window.matchMedia === "function" &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ==========================================================================
     1. HERO CAROUSEL CONTROLLER
     3 slide, prev/next, indicators, autoplay 5.5s, keyboard, touch & responsive
     ========================================================================== */
  function initHeroCarousel() {
    const hero = document.getElementById("hero-carousel");
    if (!hero) return;

    const slides = Array.from(hero.querySelectorAll(".hero-slide"));
    const dots = Array.from(hero.querySelectorAll(".hero-carousel__dot"));
    const prevBtn = hero.querySelector(".hero-carousel__prev");
    const nextBtn = hero.querySelector(".hero-carousel__next");
    const progressBar = hero.querySelector(".hero-carousel__progress-fill");

    if (slides.length <= 1) return;

    const AUTOPLAY_DELAY = 5500;
    let activeIdx = 0;
    let timer = null;
    let isHoverPaused = false;
    let isFocusPaused = false;
    let touchStartX = 0;

    function restartProgressBar() {
      if (!progressBar || prefersReducedMotion) return;
      progressBar.style.transition = "none";
      progressBar.style.width = "0%";
      void progressBar.offsetWidth; // Force reflow
      const isPaused = isHoverPaused || isFocusPaused || document.hidden;
      progressBar.style.transition = `width ${AUTOPLAY_DELAY}ms linear`;
      progressBar.style.width = isPaused ? "0%" : "100%";
    }

    function goToSlide(nextIndex) {
      const total = slides.length;
      activeIdx = ((nextIndex % total) + total) % total;

      slides.forEach((slide, idx) => {
        const isActive = idx === activeIdx;
        slide.classList.toggle("is-active", isActive);
        slide.setAttribute("aria-hidden", isActive ? "false" : "true");
      });

      dots.forEach((dot, idx) => {
        const isActive = idx === activeIdx;
        dot.classList.toggle("is-active", isActive);
        dot.setAttribute("aria-selected", isActive ? "true" : "false");
      });

      restartProgressBar();
    }

    function stopAutoplay() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
      if (progressBar) {
        progressBar.style.transition = "none";
        progressBar.style.width = "0%";
      }
    }

    function startAutoplay() {
      stopAutoplay();
      if (prefersReducedMotion || isHoverPaused || isFocusPaused || document.hidden) return;
      restartProgressBar();
      timer = setInterval(() => {
        goToSlide(activeIdx + 1);
      }, AUTOPLAY_DELAY);
    }

    prevBtn?.addEventListener("click", () => {
      goToSlide(activeIdx - 1);
      startAutoplay();
    });

    nextBtn?.addEventListener("click", () => {
      goToSlide(activeIdx + 1);
      startAutoplay();
    });

    dots.forEach((dot, idx) => {
      dot.addEventListener("click", () => {
        goToSlide(idx);
        startAutoplay();
      });
    });

    // Tạm dừng khi hover chuột
    hero.addEventListener("mouseenter", () => {
      isHoverPaused = true;
      stopAutoplay();
    });
    hero.addEventListener("mouseleave", () => {
      isHoverPaused = false;
      startAutoplay();
    });

    // Tạm dừng khi focus phím vào các nút
    hero.addEventListener("focusin", () => {
      isFocusPaused = true;
      stopAutoplay();
    });
    hero.addEventListener("focusout", (e) => {
      if (!hero.contains(e.relatedTarget)) {
        isFocusPaused = false;
        startAutoplay();
      }
    });

    // Thao tác bàn phím ArrowLeft / ArrowRight
    hero.addEventListener("keydown", (e) => {
      if (e.key === "ArrowLeft") {
        e.preventDefault();
        goToSlide(activeIdx - 1);
        startAutoplay();
      } else if (e.key === "ArrowRight") {
        e.preventDefault();
        goToSlide(activeIdx + 1);
        startAutoplay();
      }
    });

    // Hỗ trợ cảm ứng vuốt chạm (Touch Swipe) trên mobile
    hero.addEventListener(
      "touchstart",
      (e) => {
        if (e.touches && e.touches[0]) {
          touchStartX = e.touches[0].clientX;
        }
      },
      { passive: true }
    );

    hero.addEventListener(
      "touchend",
      (e) => {
        if (!e.changedTouches || !e.changedTouches[0]) return;
        const deltaX = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(deltaX) > 45) {
          goToSlide(deltaX < 0 ? activeIdx + 1 : activeIdx - 1);
          startAutoplay();
        }
      },
      { passive: true }
    );

    // Tạm dừng khi ẩn tab trình duyệt
    document.addEventListener("visibilitychange", () => {
      if (document.hidden) {
        stopAutoplay();
      } else {
        startAutoplay();
      }
    });

    goToSlide(0);
    startAutoplay();
  }

  /* ==========================================================================
     2. CATEGORY CAROUSEL CONTROLLER
     6 thẻ danh mục, liên kết sản phẩm, tự động trượt, nút Play/Pause & phím
     ========================================================================== */
  function initCategoryCarousel() {
    const catRoot = document.getElementById("category-carousel");
    const catTrack = document.getElementById("home-category-track");
    const catDots = document.getElementById("category-carousel-dots");
    const catPrev = document.getElementById("category-prev-btn");
    const catNext = document.getElementById("category-next-btn");
    const catToggle = document.getElementById("category-autoplay-btn");

    if (!catRoot || !catTrack) return;

    const cards = Array.from(catTrack.querySelectorAll(".category-card"));
    if (cards.length === 0) return;

    const AUTOPLAY_DELAY = 3800;
    let cIdx = 0;
    let vis = 3;
    let maxIdx = 3;
    let userPaused = false;
    let hoverPaused = false;
    let cTimer = null;
    let touchStartX = 0;

    function computeVis() {
      const w = window.innerWidth;
      if (w <= 640) return 1;
      if (w <= 1024) return 2;
      return 3;
    }

    function buildDots() {
      if (!catDots) return;
      catDots.innerHTML = "";
      const pageCount = maxIdx + 1;
      for (let i = 0; i < pageCount; i++) {
        const dot = document.createElement("button");
        dot.type = "button";
        dot.className = "category-carousel__dot" + (i === cIdx ? " is-active" : "");
        dot.setAttribute("aria-label", "Xem nhóm danh mục " + (i + 1));
        dot.setAttribute("aria-pressed", i === cIdx ? "true" : "false");
        dot.addEventListener("click", () => {
          setIdx(i);
          syncAuto();
        });
        catDots.appendChild(dot);
      }
    }

    function updateCardStates() {
      const spotlightIdx = vis === 3 ? Math.min(cards.length - 1, cIdx + 1) : cIdx;
      cards.forEach((card, idx) => {
        const isInView = idx >= cIdx && idx < cIdx + vis;
        card.classList.toggle("is-in-view", isInView);
        card.classList.toggle("is-spotlight", idx === spotlightIdx);
      });

      if (catDots) {
        Array.from(catDots.children).forEach((d, i) => {
          const isActive = i === cIdx;
          d.classList.toggle("is-active", isActive);
          d.setAttribute("aria-pressed", isActive ? "true" : "false");
        });
      }
    }

    function setIdx(next) {
      const total = maxIdx + 1;
      cIdx = total <= 1 ? 0 : ((next % total) + total) % total;

      const firstCard = cards[0];
      if (firstCard) {
        const comp = window.getComputedStyle(catTrack);
        const gapPx = parseFloat(comp.columnGap || comp.gap || "20") || 20;
        const w = firstCard.getBoundingClientRect().width;
        const offsetPx = cIdx * (w + gapPx);
        catTrack.style.transform = `translate3d(-${offsetPx}px, 0, 0)`;
      }

      updateCardStates();
    }

    function refresh() {
      vis = computeVis();
      maxIdx = Math.max(0, cards.length - vis);
      if (cIdx > maxIdx) cIdx = maxIdx;
      buildDots();
      setIdx(cIdx);
    }

    function stopAuto() {
      if (cTimer) {
        clearInterval(cTimer);
        cTimer = null;
      }
    }

    function syncAuto() {
      stopAuto();
      if (prefersReducedMotion || userPaused || hoverPaused || maxIdx <= 0 || document.hidden) return;
      cTimer = setInterval(() => {
        setIdx(cIdx + 1);
      }, AUTOPLAY_DELAY);
    }

    function updateToggleLabel() {
      if (!catToggle) return;
      catToggle.classList.toggle("is-paused", userPaused);
      catToggle.setAttribute("aria-pressed", userPaused ? "true" : "false");
      catToggle.setAttribute("aria-label", userPaused ? "Bật tự động trượt danh mục" : "Tạm dừng tự động trượt danh mục");

      const icon = catToggle.querySelector(".js-carousel-toggle-icon");
      if (icon) {
        icon.innerHTML = userPaused
          ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 20 12 6 21 6 3"/></svg>'
          : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>';
      }

      const lbl = catToggle.querySelector(".js-carousel-toggle-label");
      if (lbl) {
        lbl.textContent = userPaused ? "Tự động trượt" : "Tạm dừng";
      }
    }

    catPrev?.addEventListener("click", () => {
      setIdx(cIdx - 1);
      syncAuto();
    });

    catNext?.addEventListener("click", () => {
      setIdx(cIdx + 1);
      syncAuto();
    });

    catToggle?.addEventListener("click", () => {
      userPaused = !userPaused;
      updateToggleLabel();
      syncAuto();
    });

    catRoot.addEventListener("mouseenter", () => {
      hoverPaused = true;
      stopAuto();
    });

    catRoot.addEventListener("mouseleave", () => {
      hoverPaused = false;
      syncAuto();
    });

    // Thao tác bàn phím
    catRoot.addEventListener("keydown", (e) => {
      if (e.key === "ArrowLeft") {
        e.preventDefault();
        setIdx(cIdx - 1);
        syncAuto();
      } else if (e.key === "ArrowRight") {
        e.preventDefault();
        setIdx(cIdx + 1);
        syncAuto();
      }
    });

    // Cảm ứng vuốt chạm
    const catViewport = document.getElementById("category-carousel-viewport") || catRoot;
    catViewport.addEventListener(
      "touchstart",
      (e) => {
        if (e.touches && e.touches[0]) touchStartX = e.touches[0].clientX;
      },
      { passive: true }
    );

    catViewport.addEventListener(
      "touchend",
      (e) => {
        if (!e.changedTouches || !e.changedTouches[0]) return;
        const deltaX = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(deltaX) > 40) {
          setIdx(deltaX < 0 ? cIdx + 1 : cIdx - 1);
          syncAuto();
        }
      },
      { passive: true }
    );

    document.addEventListener("visibilitychange", () => {
      if (document.hidden) stopAuto();
      else syncAuto();
    });

    let resizeTimer = null;
    window.addEventListener("resize", () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(refresh, 80);
    });

    refresh();
    updateToggleLabel();
    syncAuto();
  }

  /* ==========================================================================
     3. 3D RECIPE FLIPBOOK CONTROLLER
     Hiệu ứng lật trang 3D, thanh Toolbar, Fallback 2D, Mobile swipe & Add Combo
     ========================================================================== */
  function initRecipeFlipbook() {
    const flipWrap = document.getElementById("recipe-flipbook");
    const FLIP_RECIPES = <?= json_encode($flipJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

    if (!flipWrap || !Array.isArray(FLIP_RECIPES) || FLIP_RECIPES.length === 0) return;

    let fIdx = 0;
    const totalPages = FLIP_RECIPES.length;

    // Kiểm tra khả năng hỗ trợ CSS 3D Transforms trên trình duyệt
    const browserSupports3D = Boolean(
      window.CSS &&
      typeof window.CSS.supports === "function" &&
      window.CSS.supports("transform-style", "preserve-3d")
    );

    // Mặc định kích hoạt chế độ Fallback nếu trình duyệt không hỗ trợ 3D hoặc người dùng bật prefers-reduced-motion
    let isFallbackMode = !browserSupports3D || prefersReducedMotion;
    let isSoundMuted = false;
    let flipFinishTimer = null;
    let audioCtx = null;

    try {
      isSoundMuted = localStorage.getItem("bakemate_flipbook_muted") === "1";
    } catch (e) {}

    function playPageTurnSound() {
      if (isSoundMuted || prefersReducedMotion) return;
      try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        if (!audioCtx) audioCtx = new AudioCtx();
        if (audioCtx.state === "suspended") {
          audioCtx.resume().catch(() => {});
        }
        const now = audioCtx.currentTime;
        const duration = 0.25;
        const sampleRate = audioCtx.sampleRate;
        const length = Math.floor(sampleRate * duration);
        const buffer = audioCtx.createBuffer(1, length, sampleRate);
        const data = buffer.getChannelData(0);
        let lastOut = 0;
        for (let i = 0; i < length; i += 1) {
          const white = Math.random() * 2 - 1;
          lastOut = (lastOut + 0.05 * white) / 1.05;
          data[i] = (white * 0.45 + lastOut * 2.2) * 0.55;
        }

        const noise = audioCtx.createBufferSource();
        noise.buffer = buffer;

        const filter = audioCtx.createBiquadFilter();
        filter.type = "bandpass";
        filter.Q.setValueAtTime(1.1, now);
        filter.frequency.setValueAtTime(2500, now);
        filter.frequency.exponentialRampToValueAtTime(1100, now + 0.14);
        filter.frequency.exponentialRampToValueAtTime(750, now + duration);

        const gain = audioCtx.createGain();
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.linearRampToValueAtTime(0.06, now + 0.035);
        gain.gain.exponentialRampToValueAtTime(0.028, now + 0.11);
        gain.gain.linearRampToValueAtTime(0.075, now + 0.145);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);

        noise.connect(filter);
        filter.connect(gain);
        gain.connect(audioCtx.destination);
        noise.start(now);
        noise.stop(now + duration);
      } catch (e) {}
    }

    // Helper an toàn
    const esc = (val) => {
      if (window.BakeApp && typeof window.BakeApp.escapeHtml === "function") {
        return window.BakeApp.escapeHtml(val);
      }
      return String(val == null ? "" : val)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
    };

    const fmt = (val) => {
      if (window.BakeApp && typeof window.BakeApp.formatPrice === "function") {
        return window.BakeApp.formatPrice(val);
      }
      return Number(val || 0).toLocaleString("vi-VN") + " ₫";
    };

    let serverFavIds = new Set(<?= json_encode(array_map('intval', (array) ($favoriteRecipeIds ?? [])), JSON_UNESCAPED_UNICODE) ?>);

    function buildLeftPageHtml(idx) {
      const r = FLIP_RECIPES[idx];
      const isFav = serverFavIds.has(Number(r.id));
      return `
        <div class="flipbook-page flipbook-page--left">
          <div class="flipbook-photo-wrap">
            <img src="${esc(r.image)}" alt="${esc(r.title)}" onerror="this.onerror=null;this.src='${esc(window.BakeApp ? window.BakeApp.assetUrl('images/about-baking.jpg') : 'public/images/about-baking.jpg')}';">
            <span class="flipbook-bookmark">${esc(r.code || ("TRANG " + (idx + 1)))}</span>
            <button type="button" class="flipbook-wish-btn js-flip-wish ${isFav ? "is-active" : ""}" data-recipe-id="${Number(r.id)}" data-slug="${esc(r.slug)}" aria-label="${isFav ? "Bỏ lưu công thức" : "Lưu công thức"} ${esc(r.title)}">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="${isFav ? "currentColor" : "none"}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            </button>
          </div>
          <div class="flipbook-left-caption">
            <span>Thời gian: <strong>${esc(r.time)}</strong> · Độ khó: <strong>${esc(r.diff)}</strong></span>
            <span>Trang ${idx + 1} / ${totalPages}</span>
          </div>
        </div>
      `;
    }

    function buildRightPageHtml(idx) {
      const r = FLIP_RECIPES[idx];
      const detailUrl = window.BakeApp && typeof window.BakeApp.apiUrl === "function"
        ? window.BakeApp.apiUrl("recipe", "detail", { id: r.slug })
        : `?c=recipe&a=detail&id=${encodeURIComponent(r.slug)}`;
      return `
        <div class="flipbook-page flipbook-page--right">
          <div>
            <p class="flipbook-right__eyebrow">BAKING JOURNAL · KHẨU PHẦN MẶC ĐỊNH ${r.defaultServings} PHẦN</p>
            <h3 class="flipbook-right__title">${esc(r.title)}</h3>
            <p class="flipbook-right__desc">${esc(r.subtitle)}</p>

            <div class="flipbook-ingredients-chips" aria-label="Nguyên liệu chính">
              ${(r.ingredients || []).map((c) => `<span class="flipbook-chip">${esc(c)}</span>`).join("")}
            </div>

            <ol class="flipbook-steps-preview" aria-label="Các bước thực hiện tóm tắt">
              ${(r.steps || []).map((s) => `<li><span>${esc(s)}</span></li>`).join("")}
            </ol>
          </div>

          <div class="flipbook-right__footer">
            <a href="${esc(detailUrl)}" class="btn btn--primary" style="background-color:var(--primary-color);border-color:var(--primary-color);">
              Xem công thức chi tiết &rarr;
            </a>
            <button type="button" class="btn btn--outline-dark js-flip-add-combo" data-idx="${idx}" aria-label="Thêm combo nguyên liệu ${esc(r.title)} vào giỏ hàng" <?= Rbac::currentRole() === 'staff' ? 'disabled' : '' ?>>
              + Combo (${esc(fmt(r.comboTotal))})
            </button>
          </div>
        </div>
      `;
    }

    function renderBook(dirClass, fromIdx) {
      if (flipFinishTimer) {
        clearTimeout(flipFinishTimer);
        flipFinishTimer = null;
      }

      const r = FLIP_RECIPES[fIdx];
      const useRealSheet = Boolean(
        dirClass &&
        typeof fromIdx === "number" &&
        fromIdx !== fIdx &&
        !isFallbackMode &&
        window.innerWidth > 860
      );

      // Cập nhật class Fallback 2D trên container
      flipWrap.classList.toggle("is-fallback-mode", isFallbackMode);

      let leftHtml = buildLeftPageHtml(fIdx);
      let rightHtml = buildRightPageHtml(fIdx);
      let turnSheetHtml = "";

      if (useRealSheet) {
        if (dirClass === "is-turning-next") {
          leftHtml = buildLeftPageHtml(fromIdx);
          rightHtml = buildRightPageHtml(fIdx);
          turnSheetHtml = `
            <div class="flipbook-turn-sheet is-next" aria-hidden="true">
              <div class="flipbook-turn-face flipbook-turn-face--front">${buildRightPageHtml(fromIdx)}</div>
              <div class="flipbook-turn-face flipbook-turn-face--back">${buildLeftPageHtml(fIdx)}</div>
            </div>
          `;
        } else {
          leftHtml = buildLeftPageHtml(fIdx);
          rightHtml = buildRightPageHtml(fromIdx);
          turnSheetHtml = `
            <div class="flipbook-turn-sheet is-prev" aria-hidden="true">
              <div class="flipbook-turn-face flipbook-turn-face--front">${buildLeftPageHtml(fromIdx)}</div>
              <div class="flipbook-turn-face flipbook-turn-face--back">${buildRightPageHtml(fIdx)}</div>
            </div>
          `;
        }
      }

      flipWrap.innerHTML = `
        <div class="recipe-flipbook-toolbar">
          <div class="recipe-flipbook-toolbar__info">
            <span class="recipe-flipbook-toolbar__title">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/><path d="M6 6h10"/><path d="M6 10h10"/></svg>
              Sổ tay công thức làm bánh BakeMate
            </span>
            <span class="flipbook-mode-badge" id="flip-mode-badge">
              ${isFallbackMode ? "Chế độ 2D Tương thích" : "Chế độ 3D Journal"}
            </span>
          </div>

          <div class="recipe-flipbook-toolbar__actions">
            <button type="button" class="flipbook-mode-btn js-flip-sound-toggle" aria-pressed="${isSoundMuted ? "false" : "true"}" aria-label="${isSoundMuted ? "Bật âm thanh lật giấy" : "Tắt âm thanh lật giấy"}">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                ${
                  isSoundMuted
                    ? '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/>'
                    : '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>'
                }
              </svg>
              <span>${isSoundMuted ? "Âm thanh: Tắt" : "Âm thanh: Bật"}</span>
            </button>

            <button type="button" class="flipbook-mode-btn js-flip-mode-toggle" aria-label="Chuyển đổi giữa chế độ sách 3D và giao diện phẳng 2D">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                <line x1="12" y1="22.08" x2="12" y2="12"/>
              </svg>
              <span class="js-flip-mode-label">${isFallbackMode ? "Bật hiệu ứng lật 3D" : "Chuyển chế độ 2D phẳng"}</span>
            </button>
          </div>
        </div>

        <div class="recipe-flipbook-stage" id="flipbook-touch-stage">
          <article class="recipe-flipbook-book ${useRealSheet ? "" : (dirClass || "")}" aria-label="Công thức ${esc(r.title)} - Trang ${fIdx + 1} trên ${totalPages}">
            ${leftHtml}
            ${rightHtml}
            ${turnSheetHtml}
          </article>
        </div>

        <!-- Điều hướng phân trang lật sách -->
        <div class="flipbook-controls">
          <button type="button" class="btn btn--outline-dark js-flip-prev" aria-label="Lật về công thức trước (Phím mũi tên trái)">
            &larr; Trang trước
          </button>

          <div class="flipbook-page-pills" role="tablist" aria-label="Chọn trực tiếp trang công thức">
            ${FLIP_RECIPES.map((rec, i) => `
              <button type="button" class="flipbook-page-pill js-flip-goto ${i === fIdx ? "is-active" : ""}" data-index="${i}" role="tab" aria-selected="${i === fIdx ? "true" : "false"}" aria-label="Lật đến trang ${i + 1}: ${esc(rec.title)}">
                ${i + 1}. ${esc(rec.title)}
              </button>
            `).join("")}
          </div>

          <button type="button" class="btn btn--outline-dark js-flip-next" aria-label="Lật sang công thức tiếp theo (Phím mũi tên phải)">
            Lật trang tiếp &rarr;
          </button>
        </div>
      `;

      // Kết thúc hiệu ứng lật trang thực tế hoặc fallback
      if (useRealSheet) {
        flipFinishTimer = setTimeout(() => {
          flipFinishTimer = null;
          renderBook("");
        }, 670);
      } else if (dirClass) {
        const bookEl = flipWrap.querySelector(".recipe-flipbook-book");
        if (bookEl) {
          flipFinishTimer = setTimeout(() => {
            flipFinishTimer = null;
            bookEl.classList.remove("is-turning-next", "is-turning-prev");
          }, 360);
        }
      }
    }

    function turnPage(nextIdx, forcedDir) {
      const normalized = ((nextIdx % totalPages) + totalPages) % totalPages;
      if (normalized === fIdx) return;
      const fromIdx = fIdx;
      const dirClass = forcedDir || (normalized > fromIdx ? "is-turning-next" : "is-turning-prev");
      fIdx = normalized;
      playPageTurnSound();
      renderBook(dirClass, fromIdx);
    }

    // Lắng nghe sự kiện click trong Flipbook
    flipWrap.addEventListener("click", async (e) => {
      // 0. Bật / tắt âm thanh lật giấy
      if (e.target.closest(".js-flip-sound-toggle")) {
        isSoundMuted = !isSoundMuted;
        try {
          localStorage.setItem("bakemate_flipbook_muted", isSoundMuted ? "1" : "0");
        } catch (err) {}
        renderBook("");
        if (!isSoundMuted) playPageTurnSound();
        return;
      }

      // 1. Chuyển đổi chế độ xem 3D / Fallback 2D
      if (e.target.closest(".js-flip-mode-toggle")) {
        isFallbackMode = !isFallbackMode;
        renderBook("");
        if (window.BakeApp && typeof window.BakeApp.showToast === "function") {
          window.BakeApp.showToast(
            isFallbackMode ? "Đã chuyển sang Chế độ 2D phẳng tương thích." : "Đã bật Chế độ lật sách 3D Journal.",
            "info"
          );
        }
        return;
      }

      // 2. Trang trước
      if (e.target.closest(".js-flip-prev")) {
        turnPage(fIdx - 1, "is-turning-prev");
        return;
      }

      // 3. Trang tiếp theo
      if (e.target.closest(".js-flip-next")) {
        turnPage(fIdx + 1, "is-turning-next");
        return;
      }

      // 4. Bấm trực tiếp vào Pill trang
      const pill = e.target.closest(".js-flip-goto");
      if (pill) {
        const next = Number(pill.dataset.index);
        if (Number.isFinite(next)) {
          turnPage(next);
        }
        return;
      }

      // 5. Yêu thích công thức (Đồng bộ CSDL / Phiên với Recipe Detail & Tài khoản)
      const wishBtn = e.target.closest(".js-flip-wish");
      if (wishBtn) {
        const recipeId = Number(wishBtn.dataset.recipeId || 0);
        if (!recipeId) return;
        wishBtn.disabled = true;
        try {
          const res = await window.BakeApp.postJson("recipe", "ajaxToggleFavorite", { recipe_id: recipeId });
          const isAdded = Boolean(res.data && res.data.added);
          if (isAdded) serverFavIds.add(recipeId);
          else serverFavIds.delete(recipeId);
          wishBtn.classList.toggle("is-active", isAdded);
          const svg = wishBtn.querySelector("svg");
          if (svg) svg.setAttribute("fill", isAdded ? "currentColor" : "none");
          window.BakeApp.showToast(res.message || (isAdded ? "Đã lưu công thức yêu thích!" : "Đã bỏ lưu công thức."), "success");
        } catch (err) {
          window.BakeApp.showToast(err.message || "Không thể cập nhật công thức yêu thích.", "error");
        } finally {
          wishBtn.disabled = false;
        }
        return;
      }

      // 6. Thêm combo nguyên liệu vào giỏ hàng qua AJAX
      const addBtn = e.target.closest(".js-flip-add-combo");
      if (addBtn) {
        const r = FLIP_RECIPES[Number(addBtn.dataset.idx)];
        if (!r || !r.comboItems || r.comboItems.length === 0) {
          if (window.BakeApp && typeof window.BakeApp.showToast === "function") {
            window.BakeApp.showToast("Công thức hiện chưa có sẵn combo nguyên liệu.", "warning");
          }
          return;
        }

        try {
          addBtn.disabled = true;
          const origText = addBtn.textContent;
          addBtn.textContent = "Đang thêm...";

          if (window.BakeApp && typeof window.BakeApp.postJson === "function") {
            const res = await window.BakeApp.postJson("recipe", "ajaxAddComboToCart", {
              recipe_group_id: r.slug,
              items: r.comboItems,
            });
            if (res && res.data && typeof window.BakeApp.updateBadges === "function") {
              window.BakeApp.updateBadges(res.data.cart_count);
            }
            if (window.BakeApp.showToast) {
              window.BakeApp.showToast(res.message || "Đã thêm trọn bộ nguyên liệu vào giỏ hàng!", "success");
            }
          }
          addBtn.textContent = origText;
        } catch (err) {
          if (window.BakeApp && typeof window.BakeApp.showToast === "function") {
            window.BakeApp.showToast(err.message || "Không thể thêm combo vào giỏ hàng lúc này.", "error");
          }
        } finally {
          addBtn.disabled = false;
        }
      }
    });

    // Thao tác bàn phím ArrowLeft / ArrowRight
    flipWrap.addEventListener("keydown", (e) => {
      if (e.key === "ArrowLeft") {
        e.preventDefault();
        turnPage(fIdx - 1, "is-turning-prev");
      } else if (e.key === "ArrowRight") {
        e.preventDefault();
        turnPage(fIdx + 1, "is-turning-next");
      }
    });

    // Hỗ trợ cảm ứng vuốt chạm (Touch Swipe) trên màn hình di động
    let touchStartX = 0;
    flipWrap.addEventListener(
      "touchstart",
      (e) => {
        if (e.touches && e.touches[0]) {
          touchStartX = e.touches[0].clientX;
        }
      },
      { passive: true }
    );

    flipWrap.addEventListener(
      "touchend",
      (e) => {
        if (!e.changedTouches || !e.changedTouches[0]) return;
        const deltaX = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(deltaX) > 45) {
          if (deltaX < 0) {
            turnPage(fIdx + 1, "is-turning-next");
          } else {
            turnPage(fIdx - 1, "is-turning-prev");
          }
        }
      },
      { passive: true }
    );

    renderBook("");
  }

  // Khởi động khi tài liệu sẵn sàng
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => {
      initHeroCarousel();
      initCategoryCarousel();
      initRecipeFlipbook();
    });
  } else {
    initHeroCarousel();
    initCategoryCarousel();
    initRecipeFlipbook();
  }
})();
</script>
