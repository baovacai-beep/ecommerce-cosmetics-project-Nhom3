<?php
declare(strict_types=1);

$activeTag = (string) ($filters['tag'] ?? 'Tất cả');
$activeDiff = (string) ($filters['difficulty'] ?? 'Tất cả');
$activeTime = (int) ($filters['max_minutes'] ?? 0);
$activeQuery = (string) ($filters['q'] ?? '');
$activeSort = (string) ($filters['sort'] ?? 'default');
$totalCount = (int) ($totalRecipeCount ?? count($recipes ?? []));
$favIds = array_map('intval', (array) ($favoriteRecipeIds ?? []));
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active">Công thức làm bánh</li>
    </ul>
  </nav>

  <section class="recipes-hero">
    <span class="about-eyebrow">BakeMate Baking Journal</span>
    <h1 class="recipes-hero__title">Công thức từ căn bếp BakeMate</h1>
    <p class="recipes-hero__desc">
      Chọn món bánh bạn yêu thích, tự động quy đổi định lượng theo số khẩu phần mong muốn và đưa trọn bộ nguyên liệu chuẩn xác vào giỏ hàng chỉ bằng một lần chạm.
    </p>
  </section>

  <div class="recipes-filter-bar" role="group" aria-label="Lọc công thức theo nhóm bánh">
    <?php foreach ($tagsList as $tag):
      $labelTag = $tag === 'Tất cả' ? ('Tất cả (' . $totalCount . ')') : $tag;
    ?>
      <a href="<?= App::e(App::url('?' . http_build_query([
          'c' => 'recipe',
          'a' => 'index',
          'tag' => $tag,
          'q' => $activeQuery,
          'difficulty' => $activeDiff,
          'max_minutes' => $activeTime,
          'sort' => $activeSort,
      ]))) ?>"
         class="blog-filter-btn <?= $activeTag === $tag ? 'active' : '' ?>"><?= App::e($labelTag) ?></a>
    <?php endforeach; ?>
  </div>

  <form method="get" action="<?= App::e(App::url('index.php')) ?>" class="recipes-controls-panel" aria-label="Tìm kiếm, lọc và sắp xếp công thức">
    <input type="hidden" name="c" value="recipe">
    <input type="hidden" name="a" value="index">
    <input type="hidden" name="tag" value="<?= App::e($activeTag) ?>">

    <div class="recipes-controls-panel__search">
      <label class="visually-hidden" for="recipe-search-input">Tìm công thức theo tên hoặc loại bánh</label>
      <input id="recipe-search-input" type="search" name="q" value="<?= App::e($activeQuery) ?>" class="form-input" placeholder="Tìm công thức (bông lan, brownie, cupcake...)">
      <button type="submit" class="btn btn--primary btn--sm">Tìm</button>
    </div>

    <div class="recipes-controls-panel__right">
      <select id="recipe-filter-diff" name="difficulty" class="form-input" style="width:auto;min-width:138px;" aria-label="Lọc theo độ khó" onchange="this.form.submit()">
        <option value="Tất cả">Độ khó: Tất cả</option>
        <option value="Dễ" <?= $activeDiff === 'Dễ' ? 'selected' : '' ?>>Dễ</option>
        <option value="Trung bình" <?= $activeDiff === 'Trung bình' ? 'selected' : '' ?>>Trung bình</option>
        <option value="Khó" <?= $activeDiff === 'Khó' ? 'selected' : '' ?>>Khó</option>
      </select>
      <select id="recipe-filter-time" name="max_minutes" class="form-input" style="width:auto;min-width:160px;" aria-label="Lọc theo thời gian" onchange="this.form.submit()">
        <option value="0">Thời gian: Tất cả</option>
        <option value="30" <?= $activeTime === 30 ? 'selected' : '' ?>>Nhanh (&le; 35 phút)</option>
        <option value="60" <?= $activeTime === 60 ? 'selected' : '' ?>>Vừa (36 – 60 phút)</option>
        <option value="61" <?= $activeTime === 61 ? 'selected' : '' ?>>Công phu (&gt; 60 phút)</option>
      </select>
      <select id="recipe-sort-select" name="sort" class="form-input" style="width:auto;min-width:165px;" aria-label="Sắp xếp công thức" onchange="this.form.submit()">
        <option value="default" <?= $activeSort === 'default' ? 'selected' : '' ?>>Sắp xếp: Mặc định</option>
        <option value="rating-desc" <?= $activeSort === 'rating-desc' ? 'selected' : '' ?>>Đánh giá cao nhất</option>
        <option value="time-asc" <?= $activeSort === 'time-asc' ? 'selected' : '' ?>>Thời gian nhanh nhất</option>
        <option value="easy-first" <?= $activeSort === 'easy-first' ? 'selected' : '' ?>>Dễ làm nhất trước</option>
      </select>
      <span class="blog-count-pill" id="recipe-count-pill" aria-live="polite" style="align-self:center;"><?= count($recipes) ?> công thức</span>
    </div>
  </form>

  <?php if (empty($recipes)): ?>
    <div class="no-products-message">
      <strong>Không tìm thấy công thức phù hợp với bộ lọc hiện tại</strong>
      <p>Hãy thử từ khóa khác, đổi nhóm bánh, độ khó hoặc đặt lại bộ lọc để xem toàn bộ <?= $totalCount ?> công thức BakeMate.</p>
      <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="btn btn--primary" style="margin-top:12px;">Xem tất cả công thức</a>
    </div>
  <?php else: ?>
    <section aria-label="Danh sách công thức BakeMate">
      <div class="recipes-editorial-grid" id="recipes-grid">
        <?php foreach ($recipes as $r):
          $rid = (int) $r['id'];
          $recUrl = App::url('?c=recipe&a=detail&id=' . urlencode((string) $r['slug']));
          $isFav = in_array($rid, $favIds, true);
        ?>
          <article class="recipe-poster-card" data-recipe-url="<?= App::e($recUrl) ?>" style="cursor:pointer;">
            <img
              src="<?= App::e(App::asset((string) $r['image_path'])) ?>"
              alt="<?= App::e($r['title']) ?>"
              class="recipe-poster-card__img"
              loading="lazy"
            >
            <div class="recipe-poster-card__scrim" aria-hidden="true"></div>
            <span class="recipe-poster-card__badge-corner"><?= App::e($r['difficulty']) ?></span>
            <button type="button"
                    class="recipe-card-fav-btn js-recipe-fav-btn <?= $isFav ? 'is-active' : '' ?>"
                    data-recipe-id="<?= $rid ?>"
                    aria-label="<?= $isFav ? 'Bỏ lưu công thức' : 'Lưu công thức' ?> <?= App::e($r['title']) ?>"
                    title="<?= $isFav ? 'Bỏ lưu công thức' : 'Lưu công thức yêu thích' ?>">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $isFav ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
              </svg>
            </button>
            <div class="recipe-poster-card__body">
              <span class="recipe-poster-card__code"><?= App::e($r['code'] ?: 'BAKING RECIPE') ?></span>
              <h2 class="recipe-poster-card__title"><?= App::e($r['title']) ?></h2>
              <div class="recipe-poster-card__meta">
                <span>&#9733; <?= App::e($r['rating_avg'] ?? '4.8') ?></span>
                <span>&middot;</span>
                <span><?= App::e($r['time_label']) ?></span>
                <span>&middot;</span>
                <span><?= App::e($r['people_label'] ?? '4 người') ?></span>
              </div>
              <a href="<?= App::e($recUrl) ?>" class="recipe-poster-card__cta" style="position:relative;z-index:4;">
                Xem công thức &rarr;
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
