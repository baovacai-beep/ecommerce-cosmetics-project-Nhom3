<div class="bm-ws-modal-backdrop" id="admin-category-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true" aria-labelledby="admin-category-title">
    <div class="bm-ws-modal__head"><h3 id="admin-category-title">Danh mục</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button></div>
    <form id="admin-category-form">
      <div class="bm-ws-modal__body">
        <input type="hidden" name="id" value="0">
        <input type="hidden" name="kind" value="category">
        <div class="bm-field"><label for="admin-category-name">Tên</label><input id="admin-category-name" class="form-input" name="name" maxlength="100" required></div>
        <div class="bm-field" id="admin-category-parent-field"><label for="admin-category-parent">Danh mục chính</label>
          <select id="admin-category-parent" class="form-input" name="category_id">
            <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= App::e($cat['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="bm-field" id="admin-category-description-field"><label for="admin-category-description">Mô tả</label><textarea id="admin-category-description" class="form-input" name="description" maxlength="255" rows="3"></textarea></div>
        <div class="bm-field"><label for="admin-category-sort">Thứ tự hiển thị</label><input id="admin-category-sort" class="form-input" name="sort_order" type="number" min="0" max="4294967295" value="1" required></div>
      </div>
      <div class="bm-ws-modal__foot"><button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy</button><button type="submit" class="btn btn--primary btn--sm">Lưu</button></div>
    </form>
  </div>
</div>

<div class="bm-ws-modal-backdrop" id="admin-promotion-modal" hidden>
  <div class="bm-ws-modal" role="dialog" aria-modal="true" aria-labelledby="admin-promotion-title">
    <div class="bm-ws-modal__head"><h3 id="admin-promotion-title">Ưu đãi sản phẩm</h3><button type="button" class="bm-ws-modal__close js-ws-modal-close" aria-label="Đóng">&times;</button></div>
    <form id="admin-promotion-form">
      <div class="bm-ws-modal__body">
        <input type="hidden" name="operation" value="save">
        <input type="hidden" name="product_id"><input type="hidden" name="option_index">
        <input type="hidden" name="expected_price"><input type="hidden" name="expected_old_price">
        <strong id="admin-promotion-product"></strong>
        <div class="bm-field"><label for="admin-promotion-regular">Giá gốc (₫)</label><input id="admin-promotion-regular" class="form-input" name="regular_price" type="number" min="1" max="4294967295" required></div>
        <div class="bm-field"><label for="admin-promotion-sale">Giá ưu đãi (₫)</label><input id="admin-promotion-sale" class="form-input" name="sale_price" type="number" min="1" max="4294967295" required></div>
      </div>
      <div class="bm-ws-modal__foot"><button type="button" class="btn btn--outline btn--sm js-ws-modal-close">Hủy</button><button type="submit" class="btn btn--primary btn--sm">Lưu ưu đãi</button></div>
    </form>
  </div>
</div>
