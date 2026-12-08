<?php
declare(strict_types=1);
$cats = [
    'all' => 'Tất cả',
    'Bí quyết làm bánh' => 'Bí quyết làm bánh',
    'Hiểu về nguyên liệu' => 'Hiểu về nguyên liệu',
    'Kỹ thuật & dụng cụ' => 'Kỹ thuật & dụng cụ',
    'Cảm hứng vào bếp' => 'Cảm hứng vào bếp',
];
$selCat = (string) ($selectedCategory ?? 'all');
$selSort = (string) ($selectedSort ?? 'featured');
$curPage = max(1, (int) ($currentPage ?? 1));
$totPages = max(1, (int) ($totalPages ?? 1));
$totPosts = (int) ($totalPosts ?? count($posts ?? []));
$searchQ = (string) ($searchQuery ?? '');

$showFeatured = $curPage === 1 && ($selCat === 'all' || $selCat === 'Tất cả') && $searchQ === '' && count($posts ?? []) > 1;
$featuredPost = $showFeatured ? $posts[0] : null;
$gridPosts = $showFeatured ? array_slice($posts, 1) : ($posts ?? []);

$buildBlogUrl = static function (array $overrides = []) use ($selCat, $selSort, $searchQ): string {
    $params = array_merge([
        'c' => 'home',
        'a' => 'blog',
        'category' => $selCat,
        'sort' => $selSort,
        'q' => $searchQ,
    ], $overrides);
    $filtered = array_filter($params, static fn($v): bool => $v !== '' && $v !== null);
    return App::url('?' . http_build_query($filtered));
};
?>
<main class="page-container blog-page">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Blog</li>
    </ul>
  </nav>

  <section class="blog-hero">
    <div class="blog-hero__content">
      <span class="about-eyebrow">Góc chia sẻ BakeMate</span>
      <h1 class="blog-hero__title">Blog Kiến Thức &amp; Mẹo Chọn Nguyên Liệu</h1>
      <p class="blog-hero__desc">
        Khám phá hướng dẫn làm bánh chi tiết từng bước, mẹo chọn bột chuẩn vị và thêm trọn bộ nguyên liệu đúng quy cách đóng gói vào giỏ hàng chỉ bằng 1 lần chạm.
      </p>
    </div>
    <div class="blog-hero__voucher">
      <span class="blog-hero__voucher-badge">Tích hợp Recipe-to-Cart</span>
      <p>Đọc bài viết và mở ngay trang <strong>Công thức</strong> để tự động quy đổi định lượng theo số khẩu phần bạn muốn!</p>
    </div>
  </section>

  <!-- Bộ lọc chủ đề, sắp xếp & tìm kiếm bài viết -->
  <section class="blog-toolbar" aria-label="Lọc và sắp xếp bài viết Blog">
    <div class="blog-filters" role="group" aria-label="Lọc theo chủ đề">
      <?php foreach ($cats as $ck => $cl):
        $isActive = ($selCat === $ck || ($selCat === 'Tất cả' && $ck === 'all'));
      ?>
        <a href="<?= App::e($buildBlogUrl(['category' => $ck, 'page' => 1])) ?>"
           class="blog-filter-btn <?= $isActive ? 'active' : '' ?>">
          <?= App::e($cl) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="blog-search-wrap">
      <form method="get" action="<?= App::e(App::url('index.php')) ?>" class="blog-search-form" role="search">
        <input type="hidden" name="c" value="home">
        <input type="hidden" name="a" value="blog">
        <input type="hidden" name="category" value="<?= App::e($selCat) ?>">
        <label class="visually-hidden" for="blog-sort">Sắp xếp bài viết</label>
        <select id="blog-sort" name="sort" class="form-input blog-sort-select" onchange="this.form.submit()" aria-label="Sắp xếp bài viết">
          <option value="featured" <?= $selSort === 'featured' ? 'selected' : '' ?>>Sắp xếp: Nổi bật</option>
          <option value="newest" <?= $selSort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
          <option value="oldest" <?= $selSort === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
        </select>
        <label class="visually-hidden" for="blog-search">Tìm bài viết, công thức</label>
        <input
          type="search"
          id="blog-search"
          name="q"
          value="<?= App::e($searchQ) ?>"
          class="form-input blog-search-input"
          placeholder="Tìm bài viết, mẹo làm bánh..."
          autocomplete="off"
        >
        <button type="submit" class="btn btn--primary blog-search-form__btn">Tìm</button>
      </form>
      <span class="blog-count-pill" id="blog-count" aria-live="polite"><?= $totPosts ?> bài viết</span>
    </div>
  </section>

  <!-- Bài viết nổi bật (Featured Editorial Spotlight) -->
  <?php if ($featuredPost):
    $featUrl = App::url('?c=home&a=blogDetail&id=' . urlencode((string) $featuredPost['slug']));
  ?>
    <section class="blog-featured-card" aria-label="Bài viết nổi bật">
      <a href="<?= App::e($featUrl) ?>" class="blog-featured-card__media" aria-label="<?= App::e($featuredPost['title']) ?>">
        <img src="<?= App::e(App::asset((string) $featuredPost['image_path'])) ?>" alt="<?= App::e($featuredPost['title']) ?>" loading="lazy">
        <span class="blog-card__category"><?= App::e($featuredPost['category']) ?></span>
      </a>
      <div class="blog-featured-card__body">
        <span class="about-eyebrow">BÀI VIẾT NỔI BẬT</span>
        <h2 class="blog-featured-card__title">
          <a href="<?= App::e($featUrl) ?>"><?= App::e($featuredPost['title']) ?></a>
        </h2>
        <p class="blog-featured-card__excerpt"><?= App::e($featuredPost['excerpt']) ?></p>
        <div class="blog-featured-card__meta">
          <span><?= App::e($featuredPost['author'] ?? 'BakeMate Studio') ?></span>
          <span>&middot;</span>
          <span><?= App::e($featuredPost['published_at_label']) ?></span>
          <span>&middot;</span>
          <span><?= App::e($featuredPost['read_time']) ?></span>
        </div>
        <div>
          <a href="<?= App::e($featUrl) ?>" class="btn btn--primary btn--sm">Đọc bài viết &rarr;</a>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <!-- Lưới bài viết Blog -->
  <section aria-label="Danh sách bài viết Blog">
    <?php if (empty($posts)): ?>
      <div class="no-products-message">
        <span class="no-products-message__icon" aria-hidden="true">
          <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
          </svg>
        </span>
        <strong>Không tìm thấy bài viết phù hợp</strong>
        <p>Hãy thử tìm với từ khóa khác (ví dụ: bông lan, bột mì, cacao, brownie) hoặc đặt lại bộ lọc chủ đề.</p>
        <a href="<?= App::e(App::url('?c=home&a=blog')) ?>" class="btn btn--primary" style="margin-top:14px;">Xem tất cả bài viết</a>
      </div>
    <?php else: ?>
      <div class="blog-grid" id="blog-grid">
        <?php foreach ($gridPosts as $post):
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
                  <span class="meta-inline">
                    <svg class="blog-meta-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                    </svg>
                    <?= App::e($post['read_time']) ?>
                  </span>
                  <?php if (!empty($post['difficulty'])): ?>
                    <span>&middot;</span>
                    <span>Độ khó: <?= App::e($post['difficulty']) ?></span>
                  <?php endif; ?>
                </div>
                <h2 class="blog-card__title">
                  <a href="<?= App::e($postUrl) ?>"><?= App::e($post['title']) ?></a>
                </h2>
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

      <?php if ($totPages > 1): ?>
        <nav class="bm-pagination" aria-label="Phân trang Blog">
          <?php if ($curPage > 1): ?>
            <a href="<?= App::e($buildBlogUrl(['page' => $curPage - 1])) ?>" class="bm-page-btn">&larr; Trước</a>
          <?php else: ?>
            <span class="bm-page-btn is-disabled">&larr; Trước</span>
          <?php endif; ?>
          <?php for ($i = 1; $i <= $totPages; $i++): ?>
            <a href="<?= App::e($buildBlogUrl(['page' => $i])) ?>" class="bm-page-btn <?= $i === $curPage ? 'is-active' : '' ?>" <?= $i === $curPage ? 'aria-current="page"' : '' ?>><?= $i ?></a>
          <?php endfor; ?>
          <?php if ($curPage < $totPages): ?>
            <a href="<?= App::e($buildBlogUrl(['page' => $curPage + 1])) ?>" class="bm-page-btn">Sau &rarr;</a>
          <?php else: ?>
            <span class="bm-page-btn is-disabled">Sau &rarr;</span>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <!-- Đăng ký nhận bản tin làm bánh -->
  <section class="blog-newsletter-box" aria-labelledby="blog-newsletter-title">
    <div>
      <span class="about-eyebrow">BẢN TIN BAKING JOURNAL</span>
      <h2 id="blog-newsletter-title" style="margin:6px 0 6px;color:#70452b;font-size:21px;">Nhận công thức mới &amp; mẹo chọn nguyên liệu mỗi tuần</h2>
      <p style="margin:0;color:#6d4e39;font-size:14px;">BakeMate cam kết tôn trọng quyền riêng tư và không gửi thư rác.</p>
    </div>
    <form id="blog-newsletter-form" class="blog-newsletter-form" novalidate>
      <label class="visually-hidden" for="blog-newsletter-email">Địa chỉ email của bạn</label>
      <input type="email" id="blog-newsletter-email" class="form-input" placeholder="Nhập email của bạn (ví dụ: banhngot@email.com)" required>
      <button type="submit" class="btn btn--primary">Đăng ký</button>
      <p id="blog-newsletter-feedback" class="blog-newsletter-feedback" hidden aria-live="polite"></p>
    </form>
  </section>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const nlForm = document.getElementById("blog-newsletter-form");
  const nlInput = document.getElementById("blog-newsletter-email");
  const nlFb = document.getElementById("blog-newsletter-feedback");
  nlForm?.addEventListener("submit", (e) => {
    e.preventDefault();
    const email = (nlInput?.value || "").trim();
    const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    if (!nlFb) return;
    nlFb.hidden = false;
    if (!valid) {
      nlFb.style.color = "#b91c1c";
      nlFb.textContent = "Vui lòng nhập địa chỉ email hợp lệ.";
      nlInput?.focus();
      return;
    }
    nlFb.style.color = "#15803d";
    nlFb.textContent = "Đã ghi nhận email " + email + " cho bản tin BakeMate (chế độ demo giao diện).";
    if (nlInput) nlInput.value = "";
    window.BakeApp.showToast("Đăng ký nhận bản tin thành công!", "success");
  });
});
</script>
