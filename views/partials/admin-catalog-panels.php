<section class="js-admin-panel" data-panel="categories" hidden>
  <header class="bm-workspace-heading"><div><h1>Danh mục và nhóm sản phẩm</h1></div>
    <div class="bm-actions-cell">
      <button type="button" class="btn btn--primary btn--sm js-admin-new-category" data-kind="category">Thêm danh mục</button>
      <button type="button" class="btn btn--outline btn--sm js-admin-new-category" data-kind="group">Thêm nhóm</button>
    </div>
  </header>
  <div class="php-card">
    <div class="bm-table-tools">
      <label class="bm-filter-search"><input type="search" id="admin-taxonomy-search" placeholder="Tìm danh mục hoặc nhóm" aria-label="Tìm danh mục hoặc nhóm"></label>
      <select id="admin-taxonomy-kind" class="form-input" aria-label="Loại danh mục"><option value="">Tất cả</option><option value="category">Danh mục chính</option><option value="group">Nhóm sản phẩm</option></select>
    </div>
    <div class="bm-table-scroll"><table>
      <thead><tr><th>Tên</th><th>Loại</th><th>Danh mục chính</th><th>Thứ tự</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach (['category' => $categories, 'group' => $subcategories] as $kind => $entries): ?>
          <?php foreach ($entries as $entry): ?>
            <tr class="js-admin-taxonomy-row" data-kind="<?= $kind ?>" data-search="<?= App::e(mb_strtolower($entry['name'] . ' ' . ($entry['category_name'] ?? ''))) ?>">
              <td><strong><?= App::e($entry['name']) ?></strong></td><td><?= $kind === 'group' ? 'Nhóm sản phẩm' : 'Danh mục chính' ?></td>
              <td><?= App::e($entry['category_name'] ?? '—') ?></td><td><?= (int) $entry['sort_order'] ?></td>
              <td><div class="bm-actions-cell">
                <button type="button" class="btn btn--outline btn--sm js-admin-edit-category" data-entry="<?= App::e(json_encode($entry + ['kind' => $kind], JSON_UNESCAPED_UNICODE)) ?>">Sửa</button>
                <button type="button" class="btn btn--outline btn--sm js-admin-delete-category" data-kind="<?= $kind ?>" data-id="<?= (int) $entry['id'] ?>" data-name="<?= App::e($entry['name']) ?>">Xóa</button>
              </div></td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <div id="admin-taxonomies-empty" class="bm-empty-state" hidden>Không tìm thấy danh mục hoặc nhóm phù hợp.</div>
    <div id="admin-taxonomies-pager" class="bm-pagination"></div>
  </div>
</section>

<section class="js-admin-panel" data-panel="promotions" hidden>
  <header class="bm-workspace-heading"><div><h1>Ưu đãi sản phẩm</h1><p>Đặt giá ưu đãi theo SKU. Khi kết thúc, giá bán trở về giá gốc.</p></div></header>
  <div class="php-card">
    <div class="bm-table-tools">
      <label class="bm-filter-search"><input type="search" id="admin-promotion-search" placeholder="Tìm theo tên sản phẩm hoặc SKU" aria-label="Tìm ưu đãi"></label>
      <select id="admin-promotion-state" class="form-input" aria-label="Trạng thái ưu đãi"><option value="">Tất cả quy cách</option><option value="active">Đang ưu đãi</option><option value="inactive">Chưa có ưu đãi</option></select>
    </div>
    <div class="bm-table-scroll"><table>
      <thead><tr><th>Sản phẩm</th><th>SKU</th><th>Quy cách</th><th>Giá gốc</th><th>Giá bán</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($products as $product): ?>
          <?php foreach ($product['variants'] as $variant):
            $activePromotion = (int) $variant['old_price'] > (int) $variant['price'];
            $promotion = [
                'product_id' => (int) $product['id'], 'option_index' => (int) $variant['option_index'],
                'expected_price' => (int) $variant['price'], 'expected_old_price' => (int) $variant['old_price'],
                'regular_price' => max((int) $variant['price'], (int) $variant['old_price']),
                'sale_price' => $activePromotion ? (int) $variant['price'] : '',
                'label' => $product['name'] . ' · ' . $variant['sku_display'],
            ];
            $promotionJson = App::e(json_encode($promotion, JSON_UNESCAPED_UNICODE));
          ?>
            <tr class="js-admin-promotion-row" data-state="<?= $activePromotion ? 'active' : 'inactive' ?>" data-search="<?= App::e(mb_strtolower($promotion['label'] . ' ' . $variant['short_label'])) ?>">
              <td><strong><?= App::e($product['name']) ?></strong><?= $product['is_hidden'] ? ' <span class="bm-badge bm-badge--gray">Đã ẩn</span>' : '' ?></td>
              <td><code class="bm-sku"><?= App::e($variant['sku_display']) ?></code></td><td><?= App::e($variant['short_label']) ?></td>
              <td><?= App::e(App::formatCurrency($promotion['regular_price'])) ?></td><td><?= App::e(App::formatCurrency($promotion['expected_price'])) ?></td>
              <td><span class="bm-badge bm-badge--<?= $activePromotion ? 'green' : 'gray' ?>"><?= $activePromotion ? 'Đang ưu đãi' : 'Chưa có ưu đãi' ?></span></td>
              <td><div class="bm-actions-cell"><button type="button" class="btn btn--outline btn--sm js-admin-edit-promotion" data-promotion="<?= $promotionJson ?>"><?= $activePromotion ? 'Sửa' : 'Thêm ưu đãi' ?></button>
                <?php if ($activePromotion): ?><button type="button" class="btn btn--outline btn--sm js-admin-end-promotion" data-promotion="<?= $promotionJson ?>">Kết thúc</button><?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <div id="admin-promotions-empty" class="bm-empty-state" hidden>Không tìm thấy quy cách phù hợp.</div>
    <div id="admin-promotions-pager" class="bm-pagination"></div>
  </div>
</section>
