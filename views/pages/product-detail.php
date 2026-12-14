<?php
declare(strict_types=1);
?>
<main class="page-container">
  <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
    <ul class="breadcrumb__list">
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('')) ?>">Trang chủ</a></li>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item"><a href="<?= App::e(App::url('?c=product&a=catalog')) ?>">Sản phẩm</a></li>
      <?php if ($product && !empty($product['category_name'])): ?>
        <li class="breadcrumb__separator">/</li>
        <li class="breadcrumb__item"><a href="<?= App::e(App::url('?c=product&a=catalog&category=' . urlencode((string) $product['category_name']))) ?>"><?= App::e($product['category_name']) ?></a></li>
      <?php endif; ?>
      <li class="breadcrumb__separator">/</li>
      <li class="breadcrumb__item active"><?= App::e($product ? $product['name'] : 'Không tìm thấy') ?></li>
    </ul>
  </nav>

  <?php if (!$product): ?>
    <div class="php-card" style="text-align:center;padding:56px 20px;background:#fff8ed;border:1.5px dashed #c88b52;">
      <h1 style="color:#70452b;margin-top:0;">Sản phẩm không tồn tại hoặc đã ngừng kinh doanh</h1>
      <p style="color:#7c5c46;max-width:520px;margin:0 auto 24px;">Mã sản phẩm bạn truy cập không hợp lệ hoặc mặt hàng đã được cập nhật khỏi danh mục hiện tại.</p>
      <a href="<?= App::e(App::url('?c=product&a=catalog')) ?>" class="btn btn--primary">Quay lại danh sách sản phẩm</a>
    </div>
  <?php else:
    $variants = $product['variants'] ?? [];
    $defVar = $variants[0] ?? ['price' => 0, 'old_price' => 0, 'stock_qty' => 0, 'short_label' => 'Tiêu chuẩn', 'option_index' => 0, 'sku' => ''];
    foreach ($variants as $candVar) {
        if (!empty($candVar['is_default'])) {
            $defVar = $candVar;
            break;
        }
    }
    $defPrice = (int) $defVar['price'];
    $defOld = (int) $defVar['old_price'];
    $defStock = (int) ($defVar['stock_qty'] ?? 0);
    $defSku = !empty($defVar['sku']) ? (string) $defVar['sku'] : ('BM-' . str_pad((string) $product['id'], 3, '0', STR_PAD_LEFT) . '-' . (int) ($defVar['option_index'] ?? 0));
    $defDiscPct = $defOld > $defPrice ? (int) round((($defOld - $defPrice) / max(1, $defOld)) * 100) : 0;
    $isComingSoon = $product['stock_status'] === 'coming_soon';
    $isProductBlocked = $isComingSoon || $product['stock_status'] === 'out_of_stock';
    $canBuyInitial = !$isProductBlocked && $defStock > 0;
    $blockedLabel = $isComingSoon ? 'Sắp mở bán' : 'Hết hàng';
    $isWish = in_array((int) $product['id'], $wishlistIds ?? [], true);
    $unitLabel = (string) ($product['unit_label'] ?? 'gói');

    $reviews = $product['reviews'] ?? [];
    $revTotal = count($reviews);
    $starCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $revWithPhoto = 0;
    foreach ($reviews as $rv) {
        $bucket = max(1, min(5, (int) round((float) ($rv['rating'] ?? 5))));
        $starCounts[$bucket]++;
        if (!empty($rv['image_path'])) {
            $revWithPhoto++;
        }
    }
    $displayReviewTotal = $revTotal > 0 ? $revTotal : (int) ($product['review_count'] ?? 0);
  ?>
    <article class="product-detail">
      <div class="product-detail__gallery">
        <div class="gallery__main-wrap">
          <span class="badge badge--discount" id="badge-discount" style="<?= $defDiscPct > 0 ? '' : 'display:none;' ?>">-<?= $defDiscPct ?>%</span>
          <span class="badge badge--authentic">Chính hãng</span>
          <img id="pd-main-img"
               src="<?= App::e(App::asset((string) $product['images'][0])) ?>"
               alt="<?= App::e($product['name']) ?>"
               class="gallery__main-img gallery__main-img--zoomable"
               title="Nhấn để phóng to hình ảnh">
          <button type="button" class="gallery__zoom-btn" id="pd-btn-zoom" aria-label="Phóng to ảnh sản phẩm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/>
            </svg>
            <span>Phóng to</span>
          </button>
        </div>

        <div class="gallery__thumbs">
          <?php foreach ($product['images'] as $idx => $img): ?>
            <button type="button" class="thumb-btn js-pd-thumb <?= $idx === 0 ? 'active' : '' ?>" data-src="<?= App::e(App::asset((string) $img)) ?>" aria-label="Xem góc ảnh <?= $idx + 1 ?>">
              <img src="<?= App::e(App::asset((string) $img)) ?>" alt="Góc ảnh <?= $idx + 1 ?>">
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="product-detail__info">
        <span class="product-detail__brand">Thương hiệu: <strong><?= App::e($product['brand_name']) ?></strong> | Xuất xứ: <?= App::e($product['origin']) ?></span>
        <div class="pd-title-row">
          <h1 class="product-detail__title"><?= App::e($product['name']) ?></h1>
          <?php if (($currentUser['role'] ?? '') === 'customer'): ?>
          <button type="button" class="wishlist-heart-btn pd-title-wish-btn js-wishlist-toggle <?= $isWish ? 'is-active' : '' ?>" data-product-id="<?= (int) $product['id'] ?>" aria-label="<?= $isWish ? 'Bỏ yêu thích' : 'Thêm vào yêu thích' ?>" title="Yêu thích sản phẩm">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="<?= $isWish ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
            </svg>
          </button>
          <?php endif; ?>
        </div>

        <div class="product-detail__meta">
          <a href="#product-reviews-section" class="meta__rating" style="text-decoration:none;color:inherit;">&#9733;&#9733;&#9733;&#9733;&#9733; <strong><?= App::e($product['rating_avg']) ?></strong> (<?= $displayReviewTotal ?> đánh giá)</a>
          <span class="meta__divider">|</span>
          <span class="meta__sold"><?= $isProductBlocked ? 'Trạng thái: <strong>' . App::e($blockedLabel) . '</strong>' : 'Đã bán <strong>' . App::e($product['sold_count_label']) . '</strong>' ?></span>
          <span class="meta__divider">|</span>
          <span class="meta__code">SKU: <strong id="pd-sku-code"><?= App::e($defSku) ?></strong></span>
          <span class="meta__divider">|</span>
          <span class="meta__category">Danh mục: <strong><?= App::e($product['category_name']) ?></strong></span>
          <span class="meta__divider">|</span>
          <span class="meta__stock <?= $canBuyInitial ? 'in-stock' : 'out-of-stock' ?>" id="pd-stock-pill">
            <?= $canBuyInitial ? ('Còn ' . $defStock . ' ' . App::e($unitLabel)) : App::e($blockedLabel) ?>
          </span>
        </div>

        <div class="price-box">
          <div class="price-box__row">
            <span class="price-box__current" id="pd-price"><?= App::e(App::formatCurrency($defPrice)) ?></span>
            <del class="price-box__original" id="pd-old-price" style="<?= $defOld > $defPrice ? '' : 'display:none;' ?>"><?= App::e(App::formatCurrency($defOld)) ?></del>
            <span class="price-box__tag" id="pd-save-tag" style="<?= $defOld > $defPrice ? '' : 'display:none;' ?>">Tiết kiệm <?= App::e(App::formatCurrency(max(0, $defOld - $defPrice))) ?></span>
          </div>
          <p class="price-box__note">Đơn giá đã bao gồm VAT. Đảm bảo nguyên liệu chuẩn mới &amp; đóng gói an toàn.</p>
        </div>

        <p class="product-detail__desc"><?= App::e($product['description']) ?></p>

        <div class="option-group">
          <label class="option-group__label">Quy cách đóng gói:</label>
          <div class="option-group__pills">
            <?php foreach ($variants as $v):
              $vSku = !empty($v['sku']) ? (string) $v['sku'] : ('BM-' . str_pad((string) $product['id'], 3, '0', STR_PAD_LEFT) . '-' . (int) $v['option_index']);
              $vStock = (int) ($v['stock_qty'] ?? 0);
            ?>
              <label class="pill-radio <?= $vStock <= 0 ? 'is-variant-out' : '' ?>">
                <input type="radio"
                       name="pd_variant"
                       class="js-variant-pill"
                       value="<?= (int) $v['option_index'] ?>"
                       data-option-index="<?= (int) $v['option_index'] ?>"
                       data-price="<?= (int) $v['price'] ?>"
                       data-old-price="<?= (int) $v['old_price'] ?>"
                       data-stock="<?= $vStock ?>"
                       data-sku="<?= App::e($vSku) ?>"
                       <?= (int) $v['option_index'] === (int) $defVar['option_index'] ? 'checked' : '' ?>>
                <span class="pill-radio__btn"><?= App::e($v['short_label']) ?><?= $vStock <= 0 ? ' (Hết)' : '' ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="quantity-group" id="pd-qty-group">
          <label class="quantity-group__label" for="pd-qty-input">Số lượng:</label>
          <div class="quantity-group__control">
            <button type="button" class="qty-btn" id="pd-qty-minus" aria-label="Giảm số lượng" <?= $canBuyInitial ? '' : 'disabled' ?>>−</button>
            <input type="number" id="pd-qty-input" class="qty-input" value="1" min="1" max="<?= max(1, min(99, $defStock)) ?>" <?= $canBuyInitial ? '' : 'disabled' ?>>
            <button type="button" class="qty-btn" id="pd-qty-plus" aria-label="Tăng số lượng" <?= $canBuyInitial ? '' : 'disabled' ?>>+</button>
          </div>
          <span class="quantity-group__hint" id="pd-stock-hint">
            <?= $canBuyInitial ? ('Kho còn ' . $defStock . ' ' . App::e($unitLabel)) : ($isComingSoon ? 'Sản phẩm sắp mở bán' : 'Quy cách này hiện tạm hết hàng') ?>
          </span>
        </div>

        <div class="pd-live-subtotal" id="pd-subtotal-row">
          <span>Tạm tính:</span>
          <strong id="pd-subtotal-value"><?= App::e(App::formatCurrency($defPrice)) ?></strong>
        </div>

        <div class="product-detail__actions">
          <button type="button" class="btn btn--cart" id="pd-btn-add" data-product-id="<?= (int) $product['id'] ?>" <?= $canBuyInitial && ($currentUser['role'] ?? '') !== 'staff' ? '' : 'disabled' ?>>
            <?= ($currentUser['role'] ?? '') === 'staff' ? 'Chỉ khách hàng mua sắm' : ($canBuyInitial ? 'Thêm vào giỏ hàng' : App::e($blockedLabel)) ?>
          </button>
          <button type="button" class="btn btn--buy" id="pd-btn-buy" data-product-id="<?= (int) $product['id'] ?>" <?= $canBuyInitial && ($currentUser['role'] ?? '') !== 'staff' ? '' : 'disabled' ?>>
            <?= ($currentUser['role'] ?? '') === 'staff' ? 'Chỉ khách hàng đặt hàng' : 'Mua ngay' ?>
          </button>
        </div>

        <div class="policy-box">
          <div class="policy-item">
            <span class="policy-item__text">Giao hàng hỏa tốc nội thành TP.HCM trong 2 giờ</span>
          </div>
          <div class="policy-item">
            <span class="policy-item__text">Đổi trả miễn phí trong 48h nếu bao bì ẩm rách hoặc sai quy cách</span>
          </div>
        </div>

        <?php if (!empty($product['is_perishable'])): ?>
          <div id="pd-perishable-notice" class="checkout-perishable-alert" style="margin-top:12px;margin-bottom:0;">
            <strong>Hàng bảo quản lạnh / tươi sống:</strong> Sản phẩm chỉ hỗ trợ <strong>Hỏa tốc (2h)</strong> hoặc <strong>Lấy tại cửa hàng</strong> trong nội thành TP.HCM để giữ trọn độ tươi ngon.
          </div>
        <?php endif; ?>
      </div>
    </article>

    <section class="product-specs-section">
      <h2 class="section-heading">Thông số kỹ thuật &amp; Hướng dẫn bảo quản</h2>
      <div class="specs-table-wrap">
        <table class="specs-table">
          <tbody>
            <tr>
              <th>Chuẩn bảo quản</th>
              <td><?= App::e($product['storage_requirement']) ?></td>
            </tr>
            <?php foreach ($product['specs'] as $sp): ?>
              <tr>
                <th><?= App::e($sp['spec_key']) ?></th>
                <td><?= App::e($sp['spec_value']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="reviews-section" id="product-reviews-section">
      <h2 class="section-heading" style="text-align:left;margin-bottom:14px;">Đánh giá sản phẩm</h2>

      <!-- Tổng hợp sao & phân bổ 5★ → 1★ + Bộ lọc sao -->
      <div class="pd-review-summary">
        <div class="pd-review-summary__score">
          <strong class="pd-review-summary__avg"><?= App::e(number_format((float) $product['rating_avg'], 1)) ?></strong>
          <div class="pd-review-summary__stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
          <span class="pd-review-summary__count"><?= $revTotal ?> bình luận đã duyệt</span>
        </div>
        <div class="pd-review-summary__bars" aria-label="Phân bổ đánh giá theo số sao">
          <?php for ($s = 5; $s >= 1; $s--):
            $cnt = $starCounts[$s];
            $pct = $revTotal > 0 ? (int) round(($cnt / $revTotal) * 100) : 0;
          ?>
            <div class="pd-review-bar-row">
              <span><?= $s ?> &#9733;</span>
              <div class="pd-review-bar-track"><div class="pd-review-bar-fill" style="width:<?= $pct ?>%;"></div></div>
              <span class="pd-review-bar-num"><?= $cnt ?></span>
            </div>
          <?php endfor; ?>
        </div>
        <div class="pd-review-filter-pills" role="group" aria-label="Lọc đánh giá theo số sao">
          <button type="button" class="price-preset-btn js-rev-filter is-active" data-star="all">Tất cả (<?= $revTotal ?>)</button>
          <?php for ($s = 5; $s >= 1; $s--): ?>
            <button type="button" class="price-preset-btn js-rev-filter" data-star="<?= $s ?>"><?= $s ?> sao (<?= $starCounts[$s] ?>)</button>
          <?php endfor; ?>
          <button type="button" class="price-preset-btn js-rev-filter" data-star="photo">Có hình ảnh (<?= $revWithPhoto ?>)</button>
        </div>
      </div>

      <?php if (!$currentUser): ?>
        <p class="php-card" style="background:#fff8ed;margin-bottom:18px;">Vui lòng <a href="<?= App::e(App::url('?c=auth&a=login&redirect=' . urlencode((string) ($_SERVER['REQUEST_URI'] ?? '')))) ?>">đăng nhập</a> để gửi đánh giá.</p>
      <?php elseif (($currentUser['role'] ?? '') === 'staff'): ?>
        <p class="php-card" style="background:#fff8ed;margin-bottom:18px;">Tài khoản nhân viên không gửi đánh giá sản phẩm.</p>
      <?php else: ?>
      <form id="pd-review-form" enctype="multipart/form-data" class="php-card" style="display:grid;gap:12px;background:#fff8ed;margin-bottom:18px;">
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;align-items:end;">
          <div>
            <label for="rev-name" class="form-label">Tên của bạn *</label>
            <input id="rev-name" name="reviewer_name" type="text" class="form-input" value="<?= App::e($currentUser['full_name'] ?? '') ?>" required>
          </div>
          <div>
            <label class="form-label" for="rev-rating-slider">Đánh giá sao (<strong id="rev-rating-readout">5.0</strong> / 5.0 sao) *</label>
            <input type="hidden" id="rev-rating" name="rating" value="5.0">
            <div class="bm-star-picker-wrap">
              <div class="bm-star-picker" id="bm-star-picker" role="slider" aria-label="Chọn số sao từ 0.5 đến 5.0" aria-valuemin="0.5" aria-valuemax="5" aria-valuenow="5" tabindex="0">
                <div class="bm-star-picker__bg" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                <div class="bm-star-picker__fill" id="bm-star-fill" style="width:100%;" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
              </div>
              <input type="range" id="rev-rating-slider" min="0.5" max="5" step="0.5" value="5" class="bm-star-range" aria-label="Thanh kéo chọn 0.5 đến 5 sao">
            </div>
          </div>
        </div>
        <div>
          <label for="rev-comment" class="form-label">Nhận xét thực tế *</label>
          <textarea id="rev-comment" name="comment" class="form-input" rows="3" placeholder="Chia sẻ cảm nhận thực tế về chất lượng nguyên liệu hoặc dụng cụ..." required></textarea>
        </div>
        <div>
          <label for="rev-img" class="form-label">Ảnh thành phẩm (JPG/PNG/WEBP tối đa 3MB, không bắt buộc)</label>
          <input id="rev-img" name="review_image" type="file" accept="image/jpeg,image/png,image/webp" class="form-input">
        </div>
        <div>
          <button type="submit" class="btn btn--primary">Gửi đánh giá</button>
        </div>
      </form>
      <?php endif; ?>

      <div id="pd-reviews-list" style="display:grid;gap:12px;">
        <?php if (empty($reviews)): ?>
          <p style="color:#7c5c46;font-size:14px;">Chưa có bình luận mới — hãy là người đầu tiên chia sẻ thành phẩm!</p>
        <?php else: ?>
          <?php foreach ($reviews as $rv):
            $rvId = (int) $rv['id'];
            $rvRatingFloat = (float) $rv['rating'];
            $rvRating = number_format($rvRatingFloat, 1);
            $rvStarBucket = max(1, min(5, (int) round($rvRatingFloat)));
            $hasPhoto = !empty($rv['image_path']) ? '1' : '0';
            $canEdit = in_array($currentUser['role'] ?? '', ['customer', 'admin'], true) && (int) ($rv['user_id'] ?? 0) === (int) ($currentUser['id'] ?? 0);
          ?>
            <div class="php-card pd-review-item" data-review-id="<?= $rvId ?>" data-star="<?= $rvStarBucket ?>" data-has-photo="<?= $hasPhoto ?>" style="padding:14px;">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;font-size:13px;color:#7c5c46;">
                <strong style="color:#70452b;"><?= App::e($rv['reviewer_name']) ?> · <span class="js-rv-rating"><?= App::e($rvRating) ?></span>/5.0 sao</strong>
                <div style="display:flex;align-items:center;gap:10px;">
                  <span><?= App::e($rv['created_at']) ?></span>
                  <?php if ($canEdit): ?>
                    <button type="button" class="btn btn--outline btn--sm js-rv-edit" data-id="<?= $rvId ?>" data-rating="<?= App::e($rvRating) ?>" data-comment="<?= App::e($rv['comment']) ?>">Sửa</button>
                    <button type="button" class="btn btn--outline btn--sm js-rv-delete" data-id="<?= $rvId ?>" style="color:#b91c1c;border-color:#fca5a5;">Xóa</button>
                  <?php endif; ?>
                </div>
              </div>
              <p class="js-rv-comment" style="margin:6px 0 0;color:#4a2d1b;font-size:14px;"><?= App::e($rv['comment']) ?></p>
              <?php if (!empty($rv['image_path'])): ?>
                <img src="<?= App::e(App::asset((string) $rv['image_path'])) ?>" alt="Ảnh đánh giá" style="margin-top:8px;max-width:140px;border-radius:8px;">
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <p id="pd-reviews-filter-empty" hidden style="color:#7c5c46;font-size:14px;padding:16px;background:#fff8ed;border-radius:10px;text-align:center;">
            Chưa có đánh giá nào khớp bộ lọc sao đã chọn.
          </p>
        <?php endif; ?>
      </div>
    </section>

    <?php if (!empty($product['related_recipes'])): ?>
      <section class="recipe-crosslink-section">
        <div class="section-header-flex">
          <div>
            <h2 class="section-heading">Sản phẩm này dùng cho công thức nào?</h2>
            <p class="section-desc">Khám phá các công thức làm bánh chuẩn vị và tự động gom trọn bộ nguyên liệu cần mua chỉ với 1 click:</p>
          </div>
          <a href="<?= App::e(App::url('?c=recipe&a=index')) ?>" class="link-more">Xem tất cả công thức &rarr;</a>
        </div>
        <div class="recipe-grid">
          <?php foreach ($product['related_recipes'] as $rr): ?>
            <a href="<?= App::e(App::url('?c=recipe&a=detail&id=' . urlencode($rr['slug']))) ?>" class="recipe-card" style="text-decoration:none;">
              <img src="<?= App::e(App::asset($rr['image_path'])) ?>" alt="<?= App::e($rr['title']) ?>" class="recipe-card__img" loading="lazy">
              <div class="recipe-card__body">
                <span class="recipe-card__meta"><?= App::e($rr['time_label']) ?> · <?= App::e($rr['difficulty']) ?></span>
                <h3 class="recipe-card__title"><?= App::e($rr['title']) ?></h3>
                <span class="recipe-card__cta-link">Xem công thức &rarr;</span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if (!empty($product['related_products'])): ?>
      <section class="related-products-section">
        <h2 class="section-heading">Thường được mua cùng</h2>
        <div class="product-grid">
          <?php foreach ($product['related_products'] as $p): ?>
            <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if (!empty($recentProducts)): ?>
      <section class="recent-viewed-section" id="pd-recent-viewed-section">
        <div class="home-section-head">
          <div>
            <h2 class="home-section-head__title">Sản phẩm đã xem gần đây</h2>
          </div>
        </div>
        <div class="recent-viewed-grid">
          <?php foreach ($recentProducts as $p): ?>
            <?php require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'partials' . DIRECTORY_SEPARATOR . 'product-card.php'; ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <!-- Lightbox phóng to ảnh sản phẩm -->
    <div class="bm-modal-backdrop pd-lightbox" id="pd-zoom-modal" hidden>
      <div class="pd-lightbox__box" role="dialog" aria-modal="true" aria-label="Xem phóng to ảnh sản phẩm">
        <button type="button" class="pd-lightbox__close js-zoom-close" aria-label="Đóng ảnh phóng to">&times;</button>
        <img id="pd-zoom-img" src="<?= App::e(App::asset((string) $product['images'][0])) ?>" alt="<?= App::e($product['name']) ?>">
      </div>
    </div>

    <!-- Modal chỉnh sửa đánh giá của bạn -->
    <div class="bm-modal-backdrop" id="pd-edit-review-modal" hidden>
      <div class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="pd-edit-rev-title">
        <div class="bm-modal__head">
          <h3 id="pd-edit-rev-title">Chỉnh sửa đánh giá của bạn</h3>
          <button type="button" class="bm-modal__close js-edit-rev-close" aria-label="Đóng">&times;</button>
        </div>
        <form id="pd-edit-review-form" class="bm-modal__body" style="display:grid;gap:12px;">
          <input type="hidden" id="edit-rev-id" value="">
          <div>
            <label for="edit-rev-rating" class="form-label">Số sao đánh giá</label>
            <select id="edit-rev-rating" class="form-input">
              <?php foreach (['5.0', '4.5', '4.0', '3.5', '3.0', '2.5', '2.0', '1.5', '1.0', '0.5'] as $sv): ?>
                <option value="<?= $sv ?>"><?= $sv ?> / 5.0 sao</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="edit-rev-comment" class="form-label">Nhận xét của bạn *</label>
            <textarea id="edit-rev-comment" class="form-input" rows="3" minlength="4" maxlength="1000" required></textarea>
          </div>
          <div class="bm-modal__actions">
            <button type="button" class="btn btn--outline btn--sm js-edit-rev-close">Hủy</button>
            <button type="submit" class="btn btn--primary btn--sm">Lưu thay đổi</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const mainImg = document.getElementById("pd-main-img");
  const zoomModal = document.getElementById("pd-zoom-modal");
  const zoomImg = document.getElementById("pd-zoom-img");
  const openZoom = () => {
    if (!zoomModal || !zoomImg || !mainImg) return;
    zoomImg.src = mainImg.src;
    zoomModal.hidden = false;
    document.body.style.overflow = "hidden";
  };
  const closeZoom = () => {
    if (!zoomModal) return;
    zoomModal.hidden = true;
    document.body.style.overflow = "";
  };
  mainImg?.addEventListener("click", openZoom);
  document.getElementById("pd-btn-zoom")?.addEventListener("click", openZoom);
  document.querySelectorAll(".js-zoom-close").forEach((b) => b.addEventListener("click", closeZoom));
  zoomModal?.addEventListener("click", (e) => { if (e.target === zoomModal) closeZoom(); });

  document.querySelectorAll(".js-pd-thumb").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (mainImg) mainImg.src = btn.getAttribute("data-src") || "";
      document.querySelectorAll(".js-pd-thumb").forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");
    });
  });

  const isProductBlocked = <?= isset($isProductBlocked) && $isProductBlocked ? 'true' : 'false' ?>;
  const isStaff = <?= json_encode(($currentUser['role'] ?? '') === 'staff') ?>;
  const unitLabel = <?= json_encode($unitLabel ?? 'gói', JSON_UNESCAPED_UNICODE) ?>;
  let selectedOpt = <?= (int) ($defVar['option_index'] ?? 0) ?>;
  let currentPrice = <?= (int) ($defPrice ?? 0) ?>;
  let maxStock = <?= (int) ($defStock ?? 0) ?>;

  const priceEl = document.getElementById("pd-price");
  const oldEl = document.getElementById("pd-old-price");
  const saveEl = document.getElementById("pd-save-tag");
  const discBadgeEl = document.getElementById("badge-discount");
  const skuEl = document.getElementById("pd-sku-code");
  const stockEl = document.getElementById("pd-stock-pill");
  const hintEl = document.getElementById("pd-stock-hint");
  const subtotalEl = document.getElementById("pd-subtotal-value");
  const qtyInput = document.getElementById("pd-qty-input");
  const qtyMinus = document.getElementById("pd-qty-minus");
  const qtyPlus = document.getElementById("pd-qty-plus");
  const addBtn = document.getElementById("pd-btn-add");
  const buyBtn = document.getElementById("pd-btn-buy");

  function updateSubtotalAndControls() {
    const canBuy = !isProductBlocked && maxStock > 0;
    const cap = Math.max(1, Math.min(99, maxStock > 0 ? maxStock : 1));
    let q = parseInt(qtyInput?.value || "1", 10) || 1;
    q = Math.max(1, Math.min(cap, q));
    if (qtyInput) {
      qtyInput.max = String(cap);
      qtyInput.value = String(q);
      qtyInput.disabled = !canBuy;
    }
    if (qtyMinus) qtyMinus.disabled = !canBuy || q <= 1;
    if (qtyPlus) qtyPlus.disabled = !canBuy || q >= cap;
    if (addBtn) {
      addBtn.disabled = !canBuy || isStaff;
      addBtn.textContent = isStaff ? "Chỉ khách hàng mua sắm" : (canBuy ? "Thêm vào giỏ hàng" : "Hết hàng");
    }
    if (buyBtn) buyBtn.disabled = !canBuy || isStaff;
    if (subtotalEl) {
      subtotalEl.textContent = window.BakeApp.formatPrice(currentPrice * q);
    }
    return q;
  }

  document.querySelectorAll(".js-variant-pill").forEach((pill) => {
    pill.addEventListener("change", () => {
      selectedOpt = Number(pill.getAttribute("data-option-index") || 0);
      currentPrice = Number(pill.getAttribute("data-price") || 0);
      const oldPr = Number(pill.getAttribute("data-old-price") || currentPrice);
      maxStock = Number(pill.getAttribute("data-stock") || 0);
      const sku = pill.getAttribute("data-sku") || "";
      const canBuy = !isProductBlocked && maxStock > 0;

      if (priceEl) priceEl.textContent = window.BakeApp.formatPrice(currentPrice);
      if (oldEl) {
        oldEl.textContent = window.BakeApp.formatPrice(oldPr);
        oldEl.style.display = oldPr > currentPrice ? "inline" : "none";
      }
      if (saveEl) {
        saveEl.textContent = "Tiết kiệm " + window.BakeApp.formatPrice(Math.max(0, oldPr - currentPrice));
        saveEl.style.display = oldPr > currentPrice ? "inline-block" : "none";
      }
      if (discBadgeEl) {
        const pct = oldPr > currentPrice ? Math.round(((oldPr - currentPrice) / Math.max(1, oldPr)) * 100) : 0;
        discBadgeEl.textContent = "-" + pct + "%";
        discBadgeEl.style.display = pct > 0 ? "inline-block" : "none";
      }
      if (skuEl && sku) skuEl.textContent = sku;
      if (stockEl) {
        stockEl.textContent = canBuy ? ("Còn " + maxStock + " " + unitLabel) : "Hết hàng";
        stockEl.classList.toggle("in-stock", canBuy);
        stockEl.classList.toggle("out-of-stock", !canBuy);
      }
      if (hintEl) {
        hintEl.textContent = canBuy ? ("Kho còn " + maxStock + " " + unitLabel) : "Quy cách này hiện tạm hết hàng";
      }
      updateSubtotalAndControls();
    });
  });

  qtyMinus?.addEventListener("click", () => {
    if (!qtyInput) return;
    qtyInput.value = String(Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1));
    updateSubtotalAndControls();
  });
  qtyPlus?.addEventListener("click", () => {
    if (!qtyInput) return;
    qtyInput.value = String((parseInt(qtyInput.value, 10) || 1) + 1);
    updateSubtotalAndControls();
  });
  qtyInput?.addEventListener("input", updateSubtotalAndControls);
  updateSubtotalAndControls();

  // Bộ lọc sao đánh giá
  const reviewItems = Array.from(document.querySelectorAll(".pd-review-item"));
  const revEmptyMsg = document.getElementById("pd-reviews-filter-empty");
  document.querySelectorAll(".js-rev-filter").forEach((btn) => {
    btn.addEventListener("click", () => {
      document.querySelectorAll(".js-rev-filter").forEach((b) => b.classList.remove("is-active"));
      btn.classList.add("is-active");
      const filter = btn.getAttribute("data-star") || "all";
      let visible = 0;
      reviewItems.forEach((item) => {
        let show = true;
        if (filter === "photo") show = item.getAttribute("data-has-photo") === "1";
        else if (filter !== "all") show = item.getAttribute("data-star") === filter;
        item.hidden = !show;
        if (show) visible++;
      });
      if (revEmptyMsg) revEmptyMsg.hidden = visible > 0 || reviewItems.length === 0;
    });
  });

  // Thanh chọn sao mượt từng nấc 0.5 sao
  const starPicker = document.getElementById("bm-star-picker");
  const starFill = document.getElementById("bm-star-fill");
  const starHidden = document.getElementById("rev-rating");
  const starReadout = document.getElementById("rev-rating-readout");
  const starSlider = document.getElementById("rev-rating-slider");
  let committedRating = 5.0;
  let isDraggingStars = false;

  function applyStarVisual(val) {
    const snapped = Math.max(0.5, Math.min(5.0, Math.round(Number(val) * 2) / 2));
    if (starFill) starFill.style.width = ((snapped / 5) * 100) + "%";
    if (starReadout) starReadout.textContent = snapped.toFixed(1);
    if (starSlider) starSlider.value = String(snapped);
    if (starPicker) starPicker.setAttribute("aria-valuenow", String(snapped));
    return snapped;
  }

  function calcRatingFromPointer(clientX) {
    if (!starPicker) return committedRating;
    const rect = starPicker.getBoundingClientRect();
    const ratio = Math.max(0.05, Math.min(1, (clientX - rect.left) / Math.max(1, rect.width)));
    return Math.max(0.5, Math.min(5.0, Math.ceil(ratio * 10) / 2));
  }

  if (starPicker) {
    starPicker.addEventListener("pointerdown", (e) => {
      isDraggingStars = true;
      committedRating = applyStarVisual(calcRatingFromPointer(e.clientX));
      if (starHidden) starHidden.value = String(committedRating);
    });
    starPicker.addEventListener("pointermove", (e) => {
      const hoverVal = calcRatingFromPointer(e.clientX);
      applyStarVisual(hoverVal);
      if (isDraggingStars) {
        committedRating = hoverVal;
        if (starHidden) starHidden.value = String(committedRating);
      }
    });
    starPicker.addEventListener("pointerleave", () => {
      isDraggingStars = false;
      applyStarVisual(committedRating);
    });
    window.addEventListener("pointerup", () => { isDraggingStars = false; });
  }
  if (starSlider) {
    starSlider.addEventListener("input", () => {
      committedRating = applyStarVisual(Number(starSlider.value));
      if (starHidden) starHidden.value = String(committedRating);
    });
  }

  // Modal chỉnh sửa đánh giá
  const editRevModal = document.getElementById("pd-edit-review-modal");
  const editRevForm = document.getElementById("pd-edit-review-form");
  const editRevId = document.getElementById("edit-rev-id");
  const editRevRating = document.getElementById("edit-rev-rating");
  const editRevComment = document.getElementById("edit-rev-comment");
  const closeEditModal = () => {
    if (!editRevModal) return;
    editRevModal.hidden = true;
    document.body.style.overflow = "";
  };
  document.querySelectorAll(".js-edit-rev-close").forEach((b) => b.addEventListener("click", closeEditModal));
  editRevModal?.addEventListener("click", (e) => { if (e.target === editRevModal) closeEditModal(); });

  document.querySelectorAll(".js-rv-edit").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (!editRevModal) return;
      if (editRevId) editRevId.value = btn.dataset.id || "";
      if (editRevRating) editRevRating.value = btn.dataset.rating || "5.0";
      if (editRevComment) editRevComment.value = btn.dataset.comment || "";
      editRevModal.hidden = false;
      document.body.style.overflow = "hidden";
      editRevComment?.focus();
    });
  });

  editRevForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postJson("product", "ajaxUpdateReview", {
        review_id: Number(editRevId?.value || 0),
        rating: Number(editRevRating?.value || 5.0),
        comment: (editRevComment?.value || "").trim()
      });
      closeEditModal();
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });

  document.querySelectorAll(".js-rv-delete").forEach((btn) => {
    btn.addEventListener("click", async () => {
      const reviewId = Number(btn.dataset.id);
      const ok = await window.BakeApp.showConfirm("Bạn chắc chắn muốn xóa đánh giá này?", "Xóa đánh giá");
      if (!ok) return;
      try {
        const res = await window.BakeApp.postJson("product", "ajaxDeleteReview", { review_id: reviewId });
        window.BakeApp.showToast(res.message, "success");
        window.location.reload();
      } catch (err) {
        window.BakeApp.showToast(err.message, "error");
      }
    });
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      if (zoomModal && !zoomModal.hidden) closeZoom();
      if (editRevModal && !editRevModal.hidden) closeEditModal();
    }
  });

  async function addAndMaybeGo(goCart) {
    if (isStaff) return;
    if (isProductBlocked || maxStock <= 0) {
      window.BakeApp.showToast("Quy cách này hiện đã hết hàng.", "warning");
      return;
    }
    const pid = Number((addBtn || buyBtn)?.dataset.productId || 0);
    const qty = updateSubtotalAndControls();
    try {
      const res = await window.BakeApp.postJson("order", "ajaxCartAdd", { product_id: pid, option_index: selectedOpt, quantity: qty });
      window.BakeApp.updateBadges(res.data.cart_count);
      window.BakeApp.showToast(res.message, "success");
      if (goCart) {
        <?php if (!$currentUser): ?>
        window.BakeApp.showToast("Bạn cần đăng nhập để tiếp tục", "warning");
        setTimeout(() => { window.location.href = <?= json_encode(App::url('?c=auth&a=login&redirect=' . urlencode(App::url('?c=order&a=checkout'))), JSON_UNESCAPED_SLASHES) ?>; }, 900);
        <?php else: ?>
        window.location.href = window.BakeApp.apiUrl("order", "cart");
        <?php endif; ?>
      }
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  }
  addBtn?.addEventListener("click", () => addAndMaybeGo(false));
  buyBtn?.addEventListener("click", () => addAndMaybeGo(true));

  document.getElementById("pd-review-form")?.addEventListener("submit", async function (e) {
    e.preventDefault();
    try {
      const res = await window.BakeApp.postForm("product", "ajaxSubmitReview", new FormData(this));
      window.BakeApp.showToast(res.message, "success");
      window.location.reload();
    } catch (err) {
      window.BakeApp.showToast(err.message, "error");
    }
  });
});
</script>
