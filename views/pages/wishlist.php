<?php
declare(strict_types=1);
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Danh sách yêu thích</li>
    </ul>
  </nav>

  <div class="cart-page__header">
    <div>
      <h1 class="cart-page__title">Danh sách yêu thích của bạn</h1>
      <p class="cart-page__subtitle">Lưu giữ nguyên liệu và dụng cụ cần mua cho lần làm bánh tiếp theo.</p>
    </div>
    <span class="cart-page__count-pill" id="wishlist-count-pill"><?= count($products ?? []) ?> sản phẩm đã lưu</span>
  </div>

  <?php $hasWishProducts = !empty($products); ?>
  <section class="cart-empty" id="wishlist-empty-state" <?= $hasWishProducts ? 'hidden' : '' ?>>
    <span class="cart-empty__icon" aria-hidden="true">
      <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
      </svg>
    </span>
    <h2 class="cart-empty__title">Bạn chưa lưu sản phẩm yêu thích nào</h2>
    <p class="cart-empty__desc">Nhấn biểu tượng trái tim trên mỗi sản phẩm để lưu vào danh sách yêu thích và mua nhanh khi cần.</p>
    <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
      <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary">Khám phá sản phẩm</a>
      <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--outline-dark">Xem thư viện công thức</a>
    </div>
  </section>

  <?php if ($hasWishProducts): ?>
    <div class="product-grid" id="wishlist-grid">
      <?php foreach ($products as $p): ?>
        <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php $favRecs = $favoriteRecipes ?? []; ?>
  <section class="php-card" id="wishlist-recipes-section" style="margin-top:28px;">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
      <div>
        <h2 style="margin:0;color:#70452b;font-size:20px;">Công thức yêu thích</h2>
        <p style="margin:4px 0 0;font-size:13.5px;color:#7c5c46;">Đồng bộ trực tiếp với Thư viện công thức và trang Hồ sơ cá nhân.</p>
      </div>
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <span class="cart-page__count-pill" id="wishlist-recipe-count-pill"><?= count($favRecs) ?> công thức đã lưu</span>
        <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--outline-dark btn--sm">Khám phá công thức &rarr;</a>
      </div>
    </div>

    <p id="wishlist-recipes-empty" style="color:#7c5c46;font-size:14px;margin:0;" <?= !empty($favRecs) ? 'hidden' : '' ?>>
      Bạn chưa lưu công thức yêu thích nào. Hãy nhấn biểu tượng trái tim trên mỗi công thức để lưu lại tại đây.
    </p>
    <?php if (!empty($favRecs)): ?>
      <div class="profile-fav-recipes-grid" id="wishlist-recipes-grid">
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
</main>
