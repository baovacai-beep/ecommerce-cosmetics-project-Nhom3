<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Model.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'IngredientProduct.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'BakingToolProduct.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'ProductVariantEntity.php';

/**
 * ProductModel
 * Truy vấn danh mục, bộ lọc đa chiều, biến thể quy cách, thông số,
 * đánh giá sản phẩm và thao tác CRUD quản trị trên MySQL PDO.
 */
class ProductModel extends Model
{
    public static function normalizeSearch(string $text): string
    {
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
        ];
        return strtr(mb_strtolower(trim($text), 'UTF-8'), $map);
    }

    public function getFilterMetadata(): array
    {
        $taxonomy = $this->getCategoryHierarchy();
        $brands = $this->db->query('SELECT * FROM brands ORDER BY name ASC')->fetchAll();
        $origins = $this->db->query(
    "SELECT DISTINCT TRIM(origin) AS origin
     FROM products
     WHERE is_hidden = 0
       AND origin IS NOT NULL
       AND TRIM(origin) <> ''
     ORDER BY origin ASC"
)->fetchAll(PDO::FETCH_COLUMN);
        $priceRange = $this->db->query(
            'SELECT COALESCE(MIN(v.price), 0) AS min_price, COALESCE(MAX(v.price), 200000) AS max_price
             FROM product_variants v
             INNER JOIN products p ON p.id = v.product_id
             WHERE v.id = (SELECT v2.id FROM product_variants v2 WHERE v2.product_id = p.id ORDER BY v2.is_default DESC, v2.option_index ASC LIMIT 1)
               AND p.is_hidden = 0'
        )->fetch();

        return [
            ...$taxonomy,
            'brands' => $brands,
            'origins' => $origins,
            'min_price' => (int) ($priceRange['min_price'] ?? 0),
            'max_price' => max(150000, (int) ($priceRange['max_price'] ?? 150000)),
        ];
    }

    public function getCategoryHierarchy(): array
    {
        return [
            'categories' => $this->db->query('SELECT * FROM categories ORDER BY sort_order, id')->fetchAll(),
            'subcategories' => $this->db->query(
                'SELECT s.*, c.name AS category_name FROM subcategories s
                 JOIN categories c ON c.id = s.category_id ORDER BY s.sort_order, s.id'
            )->fetchAll(),
        ];
    }

    public function saveCategory(bool $isGroup, int $id, string $name, int $sortOrder, ?int $parentId, string $description): int
    {
        $name = trim($name);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', self::normalizeSearch($name)), '-');
        $description = trim($description);
        if ($slug === '' || mb_strlen($name) > ($isGroup ? 120 : 100) || mb_strlen($description) > 255) {
            throw new InvalidArgumentException('Tên danh mục hoặc mô tả không hợp lệ.');
        }
        $table = $isGroup ? 'subcategories' : 'categories';
        $this->db->beginTransaction();
        try {
            if ($isGroup) {
                $this->lockCategoryRow('categories', $parentId ?? 0);
            }
            if ($id > 0) {
                $row = $this->lockCategoryRow($table, $id);
                if ($isGroup && (int) $row['category_id'] !== $parentId && $this->categoryHasLink('product_subcategories', 'subcategory_id', $id)) {
                    throw new InvalidArgumentException('Hãy gỡ các sản phẩm khỏi nhóm trước khi đổi danh mục chính.');
                }
                $sql = $isGroup
                    ? 'UPDATE subcategories SET name = ?, sort_order = ?, category_id = ? WHERE id = ?'
                    : 'UPDATE categories SET name = ?, sort_order = ?, description = ? WHERE id = ?';
                $this->db->prepare($sql)->execute([$name, $sortOrder, $isGroup ? $parentId : $description, $id]);
            } else {
                $sql = $isGroup
                    ? 'INSERT INTO subcategories (name, slug, sort_order, category_id) VALUES (?, ?, ?, ?)'
                    : 'INSERT INTO categories (name, slug, sort_order, description) VALUES (?, ?, ?, ?)';
                $this->db->prepare($sql)->execute([$name, $slug, $sortOrder, $isGroup ? $parentId : $description]);
                $id = (int) $this->db->lastInsertId();
            }
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException && (string) $error->getCode() === '23000') {
                throw new InvalidArgumentException('Tên hoặc đường dẫn danh mục đã tồn tại.');
            }
            throw $error;
        }
        return $id;
    }

    public function deleteCategory(bool $isGroup, int $id): void
    {
        $table = $isGroup ? 'subcategories' : 'categories';
        $this->db->beginTransaction();
        try {
            $this->lockCategoryRow($table, $id);
            if ($isGroup && $this->categoryHasLink('product_subcategories', 'subcategory_id', $id)) {
                throw new InvalidArgumentException('Nhóm đang có sản phẩm. Hãy gỡ liên kết trước khi xóa.');
            }
            if (!$isGroup && ($this->categoryHasLink('products', 'category_id', $id) || $this->categoryHasLink('subcategories', 'category_id', $id))) {
                throw new InvalidArgumentException('Danh mục đang chứa sản phẩm hoặc nhóm sản phẩm.');
            }
            $this->db->prepare("DELETE FROM {$table} WHERE id = ?")->execute([$id]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function lockCategoryRow(string $table, int $id): array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE id = ?" . $this->forUpdateSuffix());
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new InvalidArgumentException('Không tìm thấy danh mục hoặc nhóm sản phẩm.');
        }
        return $row;
    }

    private function categoryHasLink(string $table, string $column, int $id): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM {$table} WHERE {$column} = ? LIMIT 1" . $this->forUpdateSuffix());
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }

    public function getCatalog(array $filters = [], bool $includeHidden = false): array
    {
        $sql = "
            SELECT p.*,
                   c.name AS category_name,
                   b.name AS brand_name,
                   v.price AS default_price,
                   v.old_price AS default_old_price,
                   v.stock_qty AS default_stock_qty,
                   v.short_label AS default_variant_label,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            INNER JOIN brands b ON b.id = p.brand_id
            LEFT JOIN product_variants v ON v.id = (
                SELECT v2.id FROM product_variants v2 WHERE v2.product_id = p.id ORDER BY v2.is_default DESC, v2.option_index ASC LIMIT 1
            )
            WHERE 1=1
        ";
        $params = [];

        if (!$includeHidden) {
            $sql .= ' AND p.is_hidden = 0';
        }
        if (!empty($filters['category'])) {
            $cats = is_array($filters['category']) ? $filters['category'] : [$filters['category']];
            $ph = implode(',', array_fill(0, count($cats), '?'));
            $sql .= " AND c.name IN ({$ph})";
            foreach ($cats as $cat) {
                $params[] = trim((string) $cat);
            }
        }
        if (!empty($filters['brand'])) {
            $brands = is_array($filters['brand']) ? $filters['brand'] : [$filters['brand']];
            $ph = implode(',', array_fill(0, count($brands), '?'));
            $sql .= " AND b.name IN ({$ph})";
            foreach ($brands as $br) {
                $params[] = trim((string) $br);
            }
        }
                if (!empty($filters['origin'])) {
            $origins = is_array($filters['origin'])
                ? $filters['origin']
                : [$filters['origin']];

            $origins = array_values(array_filter(
                array_map('trim', $origins),
                static fn(string $value): bool => $value !== ''
            ));

            if ($origins) {
                $ph = implode(',', array_fill(0, count($origins), '?'));
                $sql .= " AND TRIM(p.origin) IN ({$ph})";

                foreach ($origins as $origin) {
                    $params[] = $origin;
                }
            }
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $sql .= ' AND v.price >= ?';
            $params[] = (int) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $sql .= ' AND v.price <= ?';
            $params[] = (int) $filters['max_price'];
        }
        if (!empty($filters['stock']) && is_array($filters['stock'])) {
            $stockConds = [];
            foreach ($filters['stock'] as $st) {
                if ($st === 'in_stock') $stockConds[] = "p.stock_status = 'in_stock'";
                elseif ($st === 'new') $stockConds[] = 'p.is_new = 1';
                elseif ($st === 'sale') $stockConds[] = 'p.on_sale = 1';
                elseif ($st === 'coming_soon') $stockConds[] = "p.stock_status = 'coming_soon'";
            }
            if (!empty($stockConds)) {
                $sql .= ' AND (' . implode(' OR ', $stockConds) . ')';
            }
        }

        $sort = (string) ($filters['sort'] ?? 'featured');
        $orderBy = match ($sort) {
            'price-asc' => ' ORDER BY default_price ASC, p.id ASC',
            'price-desc' => ' ORDER BY default_price DESC, p.id ASC',
            'name-asc' => ' ORDER BY p.name ASC',
            'name-desc' => ' ORDER BY p.name DESC',
            'newest' => ' ORDER BY p.is_new DESC, p.id DESC',
            default => ' ORDER BY p.is_featured DESC, p.id ASC',
        };
        $sql .= $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $subRows = $this->db->query(
            'SELECT ps.product_id, s.id, s.name
             FROM product_subcategories ps
             INNER JOIN subcategories s ON s.id = ps.subcategory_id
             ORDER BY s.sort_order ASC'
        )->fetchAll();
        $subMap = [];
        foreach ($subRows as $sr) {
            $subMap[(int) $sr['product_id']][(int) $sr['id']] = (string) $sr['name'];
        }

        // Lọc từ khóa không phân biệt dấu & subcategory chính xác
        $qNorm = self::normalizeSearch((string) ($filters['q'] ?? ''));
        $subFilter = !empty($filters['sub'])
            ? (is_array($filters['sub']) ? $filters['sub'] : [$filters['sub']])
            : [];

        $result = [];
        foreach ($rows as $row) {
            $productGroups = $subMap[(int) $row['id']] ?? [];
            $subs = array_values($productGroups);
            if ($includeHidden) {
                $row['subcategory_ids'] = array_keys($productGroups);
            }
            $row['subCategories'] = $subs;
            $row['primary_image'] = $row['primary_image'] ?: 'images/logo.jpg';

            if (!empty($subFilter)) {
                $matchedSub = false;
                foreach ($subFilter as $sf) {
                    if (in_array(trim((string) $sf), $subs, true)) {
                        $matchedSub = true;
                        break;
                    }
                }
                if (!$matchedSub) {
                    continue;
                }
            }

            if ($qNorm !== '') {
                $haystack = self::normalizeSearch($row['name'] . ' ' . $row['category_name'] . ' ' . $row['brand_name'] . ' ' . $row['description'] . ' ' . implode(' ', $subs));
                if (!str_contains($haystack, $qNorm)) {
                    continue;
                }
            }

            $result[] = $row;
        }

        return $result;
    }

    public function getFeaturedProducts(int $limit = 4): array
    {
        $all = $this->getCatalog(['sort' => 'featured'], false);
        $featured = array_values(array_filter($all, static fn(array $p): bool => !empty($p['is_featured'])));
        return array_slice($featured, 0, max(0, $limit));
    }

    public function getBestsellingProducts(int $limit = 4): array
    {
        $limit = max(0, min(20, $limit));
        if ($limit === 0) {
            return [];
        }
        $excludeSandboxTx = $this->tableExists('payment_transactions')
            ? " AND NOT EXISTS (SELECT 1 FROM payment_transactions pt WHERE pt.order_id = o.id AND pt.gateway IN ('vnpay_sandbox', 'vnpay_sandbox_ipn', 'vnpay_local_sandbox', 'simulation_fallback'))"
            : '';
        $rows = $this->db->query(
            "SELECT oi.product_id, SUM(oi.quantity) AS sold_quantity
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             INNER JOIN products p ON p.id = oi.product_id
             WHERE o.status = 'completed' AND p.is_hidden = 0
               AND (o.ewallet_provider IS NULL OR UPPER(o.ewallet_provider) NOT IN ('VNPAY_SANDBOX', 'VNPAY_LOCAL_SANDBOX')){$excludeSandboxTx}
             GROUP BY oi.product_id
             ORDER BY sold_quantity DESC, oi.product_id ASC
             LIMIT {$limit}"
        )->fetchAll();
        if (!$rows) {
            return [];
        }
        $catalog = [];
        foreach ($this->getCatalog([], false) as $product) {
            $catalog[(int) $product['id']] = $product;
        }
        $result = [];
        foreach ($rows as $row) {
            $id = (int) $row['product_id'];
            if (isset($catalog[$id])) {
                $result[] = $catalog[$id];
            }
        }
        return $result;
    }

    public function getProductDetailBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT id FROM products WHERE slug = ? AND is_hidden = 0 LIMIT 1');
        $stmt->execute([trim($slug)]);
        $id = (int) $stmt->fetchColumn();
        return $id > 0 ? $this->getProductDetail($id) : null;
    }

    public function getProductDetail(int $productId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN brands b ON b.id = p.brand_id
             WHERE p.id = ? AND p.is_hidden = 0 LIMIT 1'
        );
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }

        $variantsStmt = $this->db->prepare('SELECT * FROM product_variants WHERE product_id = ? ORDER BY option_index ASC');
        $variantsStmt->execute([$productId]);
        $variants = $variantsStmt->fetchAll();

        $imagesStmt = $this->db->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order ASC');
        $imagesStmt->execute([$productId]);
        $images = array_column($imagesStmt->fetchAll(), 'image_path');
        if (empty($images)) {
            $images = ['images/logo.jpg'];
        }

        $specsStmt = $this->db->prepare('SELECT spec_key, spec_value FROM product_specs WHERE product_id = ? ORDER BY sort_order ASC');
        $specsStmt->execute([$productId]);
        $specs = $specsStmt->fetchAll();

        $reviewsStmt = $this->db->prepare(
            "SELECT * FROM product_reviews WHERE product_id = ? AND status = 'approved' ORDER BY id DESC"
        );
        $reviewsStmt->execute([$productId]);
        $reviews = $reviewsStmt->fetchAll();

        // Công thức liên quan chứa sản phẩm này (nguyên liệu hoặc dụng cụ)
        $recStmt = $this->db->prepare(
            'SELECT DISTINCT r.id, r.slug, r.title, r.time_label, r.difficulty, r.image_path,
                    COALESCE(ri.name, rt.name) AS item_usage
             FROM recipes r
             LEFT JOIN recipe_ingredients ri ON ri.recipe_id = r.id AND ri.product_id = ?
             LEFT JOIN recipe_tools rt ON rt.recipe_id = r.id AND rt.product_id = ?
             WHERE (ri.product_id IS NOT NULL OR rt.product_id IS NOT NULL) AND r.is_published = 1
             LIMIT 3'
        );
        $recStmt->execute([$productId, $productId]);
        $relatedRecipes = $recStmt->fetchAll();

        // Sản phẩm liên quan cùng danh mục
        $relStmt = $this->db->prepare(
            'SELECT p.id, p.name, p.stock_status, p.is_perishable, c.name AS category_name,
                    v.price AS default_price, v.old_price AS default_old_price,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN product_variants v ON v.id = (
                 SELECT v2.id FROM product_variants v2 WHERE v2.product_id = p.id ORDER BY v2.is_default DESC, v2.option_index ASC LIMIT 1
             )
             WHERE p.category_id = ? AND p.id <> ? AND p.is_hidden = 0
             ORDER BY p.is_featured DESC, p.id ASC LIMIT 4'
        );
        $relStmt->execute([(int) $product['category_id'], $productId]);
        $relatedProducts = $relStmt->fetchAll();

        // Đa hình OOP Entity lấy hướng dẫn bảo quản
        $entity = $product['category_slug'] === 'dung-cu' || $product['category_name'] === 'Dụng cụ'
            ? new BakingToolProduct($productId, (string) $product['name'], (string) $product['category_name'], false)
            : new IngredientProduct($productId, (string) $product['name'], (string) $product['category_name'], !empty($product['is_perishable']));

        $product['variants'] = $variants;
        $product['images'] = $images;
        $product['specs'] = $specs;
        $product['reviews'] = $reviews;
        $product['related_recipes'] = $relatedRecipes;
        $product['related_products'] = $relatedProducts;
        $product['storage_requirement'] = $entity->getStorageRequirement();

        return $product;
    }

    private function normalizeHalfStarRating(float $rating): float
    {
        $clamped = max(0.5, min(5.0, $rating));
        return round($clamped * 2) / 2;
    }

    private function recalculateProductRating(int $productId, bool $lockRead = false): void
    {
        $stmt = $this->db->prepare(
            "SELECT AVG(rating) AS avg_r FROM product_reviews WHERE product_id = ? AND status = 'approved'"
            . $this->forUpdateSuffix($lockRead)
        );
        $stmt->execute([$productId]);
        $avg = $stmt->fetchColumn();
        $nextRating = ($avg !== false && $avg !== null) ? round((float) $avg, 2) : 0;
        $this->db->prepare('UPDATE products SET rating_avg = ? WHERE id = ?')->execute([$nextRating, $productId]);
    }

    public function getProductReviewEligibility(int $productId): array
    {
        if ($productId <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã sản phẩm không hợp lệ.'];
        }
        $stmt = $this->db->prepare('SELECT id, is_hidden FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'code' => 404, 'message' => 'Sản phẩm không tồn tại.'];
        }
        if (!empty($row['is_hidden'])) {
            return ['ok' => false, 'code' => 403, 'message' => 'Sản phẩm hiện đang tạm ẩn và không thể nhận đánh giá.'];
        }
        return ['ok' => true, 'code' => 200, 'message' => 'OK'];
    }

    public function addReview(int $productId, ?int $userId, string $reviewerName, float $rating, string $comment, ?string $imagePath = null): array
    {
        if ($userId === null || $userId <= 0) {
            return ['ok' => false, 'code' => 401, 'message' => 'Vui lòng đăng nhập để gửi đánh giá.'];
        }
        if ($productId <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã sản phẩm không hợp lệ.'];
        }
        $cleanRating = $this->normalizeHalfStarRating($rating);
        $cleanName = mb_substr(trim($reviewerName), 0, 120, 'UTF-8');
        $cleanComment = mb_substr(trim($comment), 0, 1000, 'UTF-8');

        $this->db->beginTransaction();
        try {
            // Khóa dòng sản phẩm cha trước (cùng thứ tự khóa với ContentModel::setReviewStatus) để tránh deadlock & sai lệch rating_avg
            $prodStmt = $this->db->prepare('SELECT id, is_hidden FROM products WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $prodStmt->execute([$productId]);
            $product = $prodStmt->fetch();
            if (!$product) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Sản phẩm không tồn tại.'];
            }
            if (!empty($product['is_hidden'])) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 403, 'message' => 'Sản phẩm hiện đang tạm ẩn và không thể nhận đánh giá.'];
            }

            $stmt = $this->db->prepare(
                'INSERT INTO product_reviews (product_id, user_id, reviewer_name, rating, comment, image_path, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$productId, $userId, $cleanName, $cleanRating, $cleanComment, $imagePath, 'approved']);
            $id = (int) $this->db->lastInsertId();

            $this->recalculateProductRating($productId, true);

            $rowStmt = $this->db->prepare('SELECT * FROM product_reviews WHERE id = ? LIMIT 1');
            $rowStmt->execute([$id]);
            $review = $rowStmt->fetch() ?: [];

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [
            'ok' => true,
            'code' => 200,
            'review' => $review,
            'message' => 'Cảm ơn bạn đã gửi đánh giá sản phẩm!',
        ];
    }

    public function updateReview(int $reviewId, ?int $userId, float $rating, string $comment): array
    {
        if ($reviewId <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã đánh giá không hợp lệ.'];
        }
        $cleanRating = $this->normalizeHalfStarRating($rating);
        $cleanComment = mb_substr(trim($comment), 0, 1000, 'UTF-8');

        $this->db->beginTransaction();
        try {
            $lookup = $this->db->prepare('SELECT product_id FROM product_reviews WHERE id = ? LIMIT 1');
            $lookup->execute([$reviewId]);
            $productId = $lookup->fetchColumn();
            if ($productId === false) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá.'];
            }

            // Khóa dòng sản phẩm cha trước để đồng bộ thứ tự khóa với ContentModel::setReviewStatus
            $this->db->prepare('SELECT id FROM products WHERE id = ?' . $this->forUpdateSuffix())->execute([(int) $productId]);

            $stmt = $this->db->prepare('SELECT * FROM product_reviews WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $stmt->execute([$reviewId]);
            $existing = $stmt->fetch();
            if (!$existing) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá.'];
            }

            $userOwned = $userId !== null && (int) ($existing['user_id'] ?? 0) === $userId;
            if (!$userOwned) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 403, 'message' => 'Bạn chỉ có thể chỉnh sửa đánh giá do chính mình gửi.'];
            }

            $this->db->prepare('UPDATE product_reviews SET rating = ?, comment = ? WHERE id = ?')
                ->execute([$cleanRating, $cleanComment, $reviewId]);
            $this->recalculateProductRating((int) $existing['product_id'], true);

            $this->db->commit();
            return ['ok' => true, 'code' => 200, 'message' => 'Đã cập nhật đánh giá của bạn.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteReview(int $reviewId, ?int $userId): array
    {
        if ($reviewId <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã đánh giá không hợp lệ.'];
        }

        $this->db->beginTransaction();
        try {
            $lookup = $this->db->prepare('SELECT product_id FROM product_reviews WHERE id = ? LIMIT 1');
            $lookup->execute([$reviewId]);
            $productId = $lookup->fetchColumn();
            if ($productId === false) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá.'];
            }

            // Khóa dòng sản phẩm cha trước để đồng bộ thứ tự khóa với ContentModel::setReviewStatus
            $this->db->prepare('SELECT id FROM products WHERE id = ?' . $this->forUpdateSuffix())->execute([(int) $productId]);

            $stmt = $this->db->prepare('SELECT * FROM product_reviews WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $stmt->execute([$reviewId]);
            $existing = $stmt->fetch();
            if (!$existing) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá.'];
            }

            $userOwned = $userId !== null && (int) ($existing['user_id'] ?? 0) === $userId;
            if (!$userOwned) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 403, 'message' => 'Bạn chỉ có thể xóa đánh giá do chính mình gửi.'];
            }

            $this->db->prepare('DELETE FROM product_reviews WHERE id = ?')->execute([$reviewId]);
            $this->recalculateProductRating((int) $existing['product_id'], true);

            $this->db->commit();
            return ['ok' => true, 'code' => 200, 'message' => 'Đã xóa đánh giá thành công.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function trackRecentlyViewed(int $productId): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $list = $_SESSION['bakemate_recent_products'] ?? [];
        if (!is_array($list)) {
            $list = [];
        }
        $list = array_values(array_filter(array_map('intval', $list), static fn(int $id): bool => $id > 0 && $id !== $productId));
        array_unshift($list, $productId);
        $_SESSION['bakemate_recent_products'] = array_slice($list, 0, 8);
    }

    public function getRecentlyViewed(int $excludeId = 0, int $limit = 4): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['bakemate_recent_products'])) {
            return [];
        }
        $ids = array_values(array_filter(array_map('intval', (array) $_SESSION['bakemate_recent_products']), static fn(int $id): bool => $id > 0 && $id !== $excludeId));
        $ids = array_slice($ids, 0, $limit);
        if (empty($ids)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, b.name AS brand_name,
                    v.price AS default_price, v.old_price AS default_old_price,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN brands b ON b.id = p.brand_id
             LEFT JOIN product_variants v ON v.id = (
                 SELECT v2.id FROM product_variants v2 WHERE v2.product_id = p.id ORDER BY v2.is_default DESC, v2.option_index ASC LIMIT 1
             )
             WHERE p.id IN ({$ph}) AND p.is_hidden = 0"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        $indexed = [];
        foreach ($rows as $r) {
            $indexed[(int) $r['id']] = $r;
        }
        $ordered = [];
        foreach ($ids as $id) {
            if (isset($indexed[$id])) {
                $ordered[] = $indexed[$id];
            }
        }
        return $ordered;
    }

    public function getAdminCatalogWithVariants(): array
    {
        $products = $this->getCatalog([], true);
        if (empty($products)) {
            return [];
        }

        $hasSku = $this->columnExists('product_variants', 'sku');
        $varRows = $this->db->query('SELECT * FROM product_variants ORDER BY product_id ASC, option_index ASC')->fetchAll();
        $varMap = [];
        foreach ($varRows as $vr) {
            $pid = (int) $vr['product_id'];
            $opt = (int) $vr['option_index'];
            if (!$hasSku || empty($vr['sku'])) {
                $vr['sku_display'] = 'BM-' . str_pad((string) $pid, 3, '0', STR_PAD_LEFT) . '-' . $opt;
            } else {
                $vr['sku_display'] = (string) $vr['sku'];
            }
            $vr['sku'] = $hasSku ? (string) ($vr['sku'] ?? '') : '';
            $varMap[$pid][] = $vr;
        }

        $imgRows = $this->db->query('SELECT id, product_id, image_path, sort_order FROM product_images ORDER BY product_id ASC, sort_order ASC')->fetchAll();
        $imgMap = [];
        foreach ($imgRows as $ir) {
            $imgMap[(int) $ir['product_id']][] = (string) $ir['image_path'];
        }

        $specRows = $this->db->query('SELECT product_id, spec_key, spec_value, sort_order FROM product_specs ORDER BY product_id ASC, sort_order ASC, id ASC')->fetchAll();
        $specMap = [];
        foreach ($specRows as $sr) {
            $specMap[(int) $sr['product_id']][] = [
                'spec_key' => (string) $sr['spec_key'],
                'spec_value' => (string) $sr['spec_value'],
            ];
        }

        // Các sản phẩm / biến thể đang được công thức hoặc đơn hàng tham chiếu
        $recipeRefMap = [];
        try {
            foreach ($this->db->query('SELECT DISTINCT product_id, variant_option_index FROM recipe_ingredients WHERE product_id IS NOT NULL')->fetchAll() as $rr) {
                $recipeRefMap[(int) $rr['product_id']][(int) $rr['variant_option_index']] = true;
            }
            foreach ($this->db->query('SELECT DISTINCT product_id, variant_option_index FROM recipe_tools WHERE product_id IS NOT NULL')->fetchAll() as $rr) {
                $recipeRefMap[(int) $rr['product_id']][(int) $rr['variant_option_index']] = true;
            }
        } catch (Throwable) {
        }

        $orderRefMap = [];
        try {
            foreach ($this->db->query('SELECT DISTINCT product_id, option_index FROM order_items WHERE product_id IS NOT NULL')->fetchAll() as $or) {
                $orderRefMap[(int) $or['product_id']][(int) $or['option_index']] = true;
            }
        } catch (Throwable) {
        }

        foreach ($products as &$p) {
            $pid = (int) $p['id'];
            $vars = $varMap[$pid] ?? [];
            $totalStock = 0;
            $minStock = null;
            $skus = [];
            foreach ($vars as &$v) {
                $opt = (int) $v['option_index'];
                $qty = (int) $v['stock_qty'];
                $totalStock += $qty;
                $minStock = $minStock === null ? $qty : min($minStock, $qty);
                $skus[] = $v['sku_display'];
                $v['is_referenced'] = !empty($recipeRefMap[$pid][$opt]) || !empty($orderRefMap[$pid][$opt]);
            }
            unset($v);

            $defaultSku = null;
            foreach ($vars as $dv) {
                if (!empty($dv['is_default'])) {
                    $defaultSku = $dv['sku_display'];
                    break;
                }
            }
            $p['variants'] = $vars;
            $p['images'] = $imgMap[$pid] ?? [$p['primary_image'] ?: 'images/logo.jpg'];
            $p['specs'] = $specMap[$pid] ?? [];
            $p['total_stock_qty'] = $totalStock;
            $p['min_variant_stock'] = $minStock ?? 0;
            $p['sku_list'] = implode(' ', $skus);
            $p['default_sku'] = $defaultSku ?? ($vars[0]['sku_display'] ?? ('BM-' . str_pad((string) $pid, 3, '0', STR_PAD_LEFT) . '-0'));
            $p['has_recipe_link'] = !empty($recipeRefMap[$pid]);
        }
        unset($p);

        return $products;
    }

    public function getAllVariantsForStaff(): array
    {
        $hasSku = $this->columnExists('product_variants', 'sku');
        $skuCol = $hasSku ? 'v.sku,' : "'' AS sku,";
        $sql = "
            SELECT v.id AS variant_id, v.product_id, v.option_index, {$skuCol}
                   v.short_label, v.unit_amount, v.unit_type, v.price, v.old_price, v.stock_qty, v.is_default,
                   p.name AS product_name, p.stock_status, p.is_hidden,
                   c.name AS category_name, b.name AS brand_name,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
            FROM product_variants v
            INNER JOIN products p ON p.id = v.product_id
            INNER JOIN categories c ON c.id = p.category_id
            INNER JOIN brands b ON b.id = p.brand_id
            ORDER BY p.id ASC, v.option_index ASC
        ";
        $rows = $this->db->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $pid = (int) $r['product_id'];
            $opt = (int) $r['option_index'];
            $r['primary_image'] = (string) ($r['primary_image'] ?: 'images/logo.jpg');
            $r['sku_display'] = (!empty($r['sku']))
                ? (string) $r['sku']
                : ('BM-' . str_pad((string) $pid, 3, '0', STR_PAD_LEFT) . '-' . $opt);
        }
        unset($r);
        return $rows;
    }

    public function getProductRecipeWarnings(int $productId): array
    {
        $warnings = [];
        try {
            $stmt = $this->db->prepare(
                'SELECT DISTINCT r.id, r.title FROM recipes r
                 LEFT JOIN recipe_ingredients ri ON ri.recipe_id = r.id AND ri.product_id = ?
                 LEFT JOIN recipe_tools rt ON rt.recipe_id = r.id AND rt.product_id = ?
                 WHERE (ri.product_id IS NOT NULL OR rt.product_id IS NOT NULL) AND r.is_published = 1'
            );
            $stmt->execute([$productId, $productId]);
            foreach ($stmt->fetchAll() as $rec) {
                $warnings[] = (string) $rec['title'];
            }
        } catch (Throwable) {
        }
        return $warnings;
    }

    public function saveAdminProduct(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        $catName = trim((string) ($data['category_name'] ?? 'Nguyên liệu'));
        $brandName = trim((string) ($data['brand_name'] ?? 'BakeMate')) ?: 'BakeMate';

        // Chuẩn hóa danh sách biến thể (hỗ trợ nhiều biến thể hoặc dữ liệu đơn cũ)
        $rawVariants = $data['variants'] ?? null;
        if (!is_array($rawVariants) || empty($rawVariants)) {
            $rawVariants = [[
                'option_index' => 0,
                'sku' => (string) ($data['sku'] ?? ''),
                'short_label' => (string) ($data['packaging_label'] ?? 'Tiêu chuẩn'),
                'unit_amount' => (float) ($data['unit_amount'] ?? 1),
                'unit_type' => (string) ($data['unit_type'] ?? 'sản phẩm'),
                'price' => (int) ($data['price'] ?? 0),
                'old_price' => (int) ($data['old_price'] ?? 0),
                'stock_qty' => (int) ($data['stock_qty'] ?? 0),
                'is_default' => 1,
            ]];
        }

        $hasSkuCol = $this->columnExists('product_variants', 'sku');
        $cleanVariants = [];
        $priceSnapshot = [];
        $seenSkus = [];
        $defaultIdx = 0;

        foreach (array_values($rawVariants) as $idx => $rv) {
            if (!is_array($rv)) {
                continue;
            }
            $optIdx = filter_var($rv['option_index'] ?? $idx, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 255]]);
            $shortLabel = trim((string) ($rv['short_label'] ?? ''));
            $price = filter_var($rv['price'] ?? 0, FILTER_VALIDATE_INT);
            $oldPrice = filter_var(($rv['old_price'] ?? '') === '' ? 0 : $rv['old_price'], FILTER_VALIDATE_INT);
            $stockQty = filter_var($rv['stock_qty'] ?? 0, FILTER_VALIDATE_INT);
            $expectedQty = array_key_exists('expected_stock_qty', $rv) ? filter_var($rv['expected_stock_qty'], FILTER_VALIDATE_INT) : null;
            if ($optIdx === false || $price === false || $price > 4294967295 || $oldPrice === false || $oldPrice < 0 || $oldPrice > 4294967295 ||
                $stockQty === false || $stockQty < 0 || $stockQty > 4294967295 || $expectedQty === false) {
                throw new InvalidArgumentException('Mã biến thể, giá và tồn kho phải là số nguyên trong giới hạn cho phép.');
            }
            if ($oldPrice === 0) {
                $oldPrice = $price;
            }
            if (isset($rv['expected_price'], $rv['expected_old_price'])) {
                $priceSnapshot[$optIdx] = [(int) $rv['expected_price'], (int) $rv['expected_old_price']];
            }
            $unitAmount = (float) ($rv['unit_amount'] ?? 1);
            $unitType = trim((string) ($rv['unit_type'] ?? 'sản phẩm')) ?: 'sản phẩm';
            $sku = strtoupper(trim((string) ($rv['sku'] ?? '')));

            if ($unitAmount <= 0) {
                throw new InvalidArgumentException('Định lượng quy cách biến thể phải lớn hơn 0.');
            }
            $varEntity = new ProductVariantEntity($shortLabel, $price, $oldPrice, $stockQty);

            if ($sku !== '') {
                if (!$hasSkuCol) {
                    throw new InvalidArgumentException('Schema hiện tại chưa hỗ trợ lưu SKU biến thể.');
                }
                if (isset($seenSkus[$sku])) {
                    throw new InvalidArgumentException("Mã SKU \"{$sku}\" bị trùng lặp giữa các biến thể.");
                }
                $seenSkus[$sku] = true;
            }

            if (Model::parseBoolFlag($rv['is_default'] ?? false, false)) {
                $defaultIdx = count($cleanVariants);
            }

            $cleanVariants[] = [
                'option_index' => $optIdx,
                'sku' => $sku !== '' ? $sku : null,
                'short_label' => $varEntity->getShortLabel(),
                'unit_amount' => round($unitAmount, 2),
                'unit_type' => mb_substr($unitType, 0, 30, 'UTF-8'),
                'price' => $varEntity->getPrice(),
                'old_price' => $varEntity->getOldPrice(),
                'stock_qty' => $varEntity->getStockQty(),
                'expected_stock_qty' => $expectedQty,
                'is_default' => 0,
            ];
        }

        if (empty($cleanVariants)) {
            throw new InvalidArgumentException('Sản phẩm phải có ít nhất 1 biến thể quy cách.');
        }

        // Đảm bảo option_index duy nhất và đánh dấu is_default
        $usedOpt = [];
        foreach ($cleanVariants as $i => &$cv) {
            if (isset($usedOpt[$cv['option_index']])) {
                throw new InvalidArgumentException('Mã số biến thể bị trùng.');
            }
            $usedOpt[$cv['option_index']] = $cv['option_index'];
            $cv['is_default'] = ($i === $defaultIdx) ? 1 : 0;
        }
        unset($cv);

        $defaultVar = $cleanVariants[$defaultIdx];
        $isPerishable = Model::parseBoolFlag($data['is_perishable'] ?? false, false) ? 1 : 0;
        $groupIds = $data['subcategory_ids'] ?? null;
        if ($groupIds !== null && (!is_array($groupIds) || !array_is_list($groupIds) || count($groupIds) > 100)) {
            throw new InvalidArgumentException('Danh sách nhóm sản phẩm không hợp lệ.');
        }

        $totalStock = array_sum(array_column($cleanVariants, 'stock_qty'));
        $stockStatus = in_array((string) ($data['stock_status'] ?? ''), ['in_stock', 'out_of_stock', 'coming_soon'], true)
            ? (string) $data['stock_status']
            : ($totalStock > 0 ? 'in_stock' : 'out_of_stock');
        if ($stockStatus !== 'coming_soon') {
            $stockStatus = $totalStock > 0 ? 'in_stock' : 'out_of_stock';
        }

        $isNew = Model::parseBoolFlag($data['is_new'] ?? false, false) ? 1 : 0;
        $onSale = 0;
        foreach ($cleanVariants as $cv) {
            if ($cv['old_price'] > $cv['price']) {
                $onSale = 1;
                break;
            }
        }
        if (Model::parseBoolFlag($data['on_sale'] ?? false, false)) {
            $onSale = 1;
        }
        $isFeatured = Model::parseBoolFlag($data['is_featured'] ?? false, false) ? 1 : 0;
        $isHidden = Model::parseBoolFlag($data['is_hidden'] ?? false, false) ? 1 : 0;
        $description = trim((string) ($data['description'] ?? ''));
        $origin = mb_substr(trim((string) ($data['origin'] ?? 'Việt Nam')) ?: 'Việt Nam', 0, 100, 'UTF-8');
        $unitLabel = mb_substr(trim((string) ($data['unit_label'] ?? '')) ?: ($defaultVar['unit_type'] ?: 'sản phẩm'), 0, 40, 'UTF-8');

        $cleanSpecs = null;
        if (array_key_exists('specs', $data) && is_array($data['specs'])) {
            $cleanSpecs = [];
            foreach ($data['specs'] as $sp) {
                if (!is_array($sp)) {
                    continue;
                }
                $k = mb_substr(trim((string) ($sp['spec_key'] ?? '')), 0, 120, 'UTF-8');
                $v = mb_substr(trim((string) ($sp['spec_value'] ?? '')), 0, 500, 'UTF-8');
                if ($k === '' && $v === '') {
                    continue;
                }
                if ($k === '' || $v === '') {
                    throw new InvalidArgumentException('Mỗi dòng thông số / hướng dẫn phải có đầy đủ tiêu đề và nội dung.');
                }
                $cleanSpecs[] = ['spec_key' => $k, 'spec_value' => $v];
                if (count($cleanSpecs) >= 20) {
                    break;
                }
            }
        }

        $this->db->beginTransaction();
        try {
            if (array_key_exists('category_id', $data)) {
                $category = $this->lockCategoryRow('categories', (int) $data['category_id']);
            } else {
                $catStmt = $this->db->prepare('SELECT * FROM categories WHERE name = ? LIMIT 1' . $this->forUpdateSuffix());
                $catStmt->execute([$catName]);
                $category = $catStmt->fetch();
                if (!$category) {
                    throw new InvalidArgumentException('Danh mục sản phẩm không hợp lệ.');
                }
            }
            $catId = (int) $category['id'];
            $catName = (string) $category['name'];
            $prodEntity = $category['slug'] === 'dung-cu' || $catName === 'Dụng cụ'
                ? new BakingToolProduct($id, $name, $catName, false)
                : new IngredientProduct($id, $name, $catName, $isPerishable === 1);

            $selectedGroups = [];
            foreach ($groupIds ?? [] as $rawGroupId) {
                $groupId = (is_int($rawGroupId) || is_string($rawGroupId)) ? filter_var($rawGroupId, FILTER_VALIDATE_INT) : false;
                if (!$groupId || $groupId < 0) {
                    throw new InvalidArgumentException('Mã nhóm sản phẩm không hợp lệ.');
                }
                $group = $this->lockCategoryRow('subcategories', $groupId);
                if ((int) $group['category_id'] !== $catId) {
                    throw new InvalidArgumentException('Nhóm sản phẩm phải thuộc danh mục chính đã chọn.');
                }
                $selectedGroups[$groupId] = $groupId;
            }
            if ($hasSkuCol && !empty($seenSkus)) {
                $dupStmt = $this->db->prepare('SELECT product_id FROM product_variants WHERE sku = ? AND product_id <> ? LIMIT 1');
                foreach (array_keys($seenSkus) as $skuCheck) {
                    $dupStmt->execute([$skuCheck, $id]);
                    if ($dupStmt->fetch()) {
                        throw new InvalidArgumentException("Mã SKU \"{$skuCheck}\" đã tồn tại ở sản phẩm khác.");
                    }
                }
            }

            $brandStmt = $this->db->prepare('SELECT id FROM brands WHERE name = ? LIMIT 1');
            $brandStmt->execute([$brandName]);
            $brandId = (int) $brandStmt->fetchColumn();
            if ($brandId <= 0) {
                $slugBrand = preg_replace('/[^a-z0-9]+/', '-', self::normalizeSearch($brandName)) . '-' . bin2hex(random_bytes(3));
                $this->db->prepare('INSERT INTO brands (name, slug) VALUES (?, ?)')->execute([$brandName, trim($slugBrand, '-')]);
                $brandId = (int) $this->db->lastInsertId();
            }

            $ownedExistingImages = [];
            if ($id > 0) {
                $oldVars = $this->db->prepare(
                    'SELECT option_index, short_label, stock_qty, price, old_price FROM product_variants WHERE product_id = ? ORDER BY option_index' . $this->forUpdateSuffix()
                );
                $oldVars->execute([$id]);
                $previousVariants = $oldVars->fetchAll();
                $prodExists = $this->db->prepare('SELECT category_id FROM products WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
                $prodExists->execute([$id]);
                $previousCategory = $prodExists->fetchColumn();
                if ($previousCategory === false) {
                    throw new InvalidArgumentException('Không tìm thấy sản phẩm cần chỉnh sửa.');
                }
                if ($groupIds === null && (int) $previousCategory !== $catId) {
                    $groupIds = [];
                }

                $ownedImgStmt = $this->db->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order ASC');
                $ownedImgStmt->execute([$id]);
                $ownedExistingImages = array_values(array_map('strval', array_column($ownedImgStmt->fetchAll(), 'image_path')));

                // Giữ mã biến thể đã được dùng trong dữ liệu vận hành.
                $incoming = array_column($cleanVariants, null, 'option_index');
                $hasStockHistory = $this->tableExists('stock_adjustments');
                foreach ($previousVariants as $ov) {
                    $oldOpt = (int) $ov['option_index'];
                    if (isset($incoming[$oldOpt])) {
                        $expected = $incoming[$oldOpt]['expected_stock_qty'];
                        if ($expected !== null && $expected !== (int) $ov['stock_qty']) {
                            throw new InvalidArgumentException('Tồn kho đã thay đổi. Hãy tải lại sản phẩm trước khi lưu.');
                        }
                        if (isset($priceSnapshot[$oldOpt]) && $priceSnapshot[$oldOpt] !== [(int) $ov['price'], (int) $ov['old_price']]) {
                            throw new InvalidArgumentException('Giá đã thay đổi. Hãy tải lại sản phẩm trước khi lưu.');
                        }
                        continue;
                    }
                    $ordChk = $this->db->prepare('SELECT id FROM order_items WHERE product_id = ? AND option_index = ? LIMIT 1');
                    $ordChk->execute([$id, $oldOpt]);
                    if ($ordChk->fetch()) {
                        throw new InvalidArgumentException("Không thể xóa biến thể \"{$ov['short_label']}\" vì đã phát sinh giao dịch đơn hàng.");
                    }
                    if ((int) $ov['stock_qty'] > 0 || ($hasStockHistory && $this->getStockHistory($id, $oldOpt))) {
                        throw new InvalidArgumentException("Không thể xóa biến thể \"{$ov['short_label']}\" vì còn tồn kho hoặc có lịch sử điều chỉnh.");
                    }
                    foreach (['recipe_ingredients', 'recipe_tools', 'cart_items'] as $table) {
                        $optionColumn = $table === 'cart_items' ? 'option_index' : 'variant_option_index';
                        $reference = $this->db->prepare("SELECT id FROM {$table} WHERE product_id = ? AND {$optionColumn} = ? LIMIT 1");
                        $reference->execute([$id, $oldOpt]);
                        if ($reference->fetch()) {
                            throw new InvalidArgumentException("Không thể xóa biến thể \"{$ov['short_label']}\" đang được dùng trong công thức hoặc giỏ hàng.");
                        }
                    }
                }

                $upd = $this->db->prepare(
                    'UPDATE products SET name = ?, category_id = ?, brand_id = ?, packaging_label = ?, description = ?, origin = ?, unit_label = ?,
                     is_perishable = ?, stock_status = ?, is_new = ?, on_sale = ?, is_featured = ?, is_hidden = ? WHERE id = ?'
                );
                $upd->execute([
                    $prodEntity->getName(),
                    $catId,
                    $brandId,
                    $defaultVar['short_label'],
                    $description,
                    $origin,
                    $unitLabel,
                    $isPerishable,
                    $stockStatus,
                    $isNew,
                    $onSale,
                    $isFeatured,
                    $isHidden,
                    $id,
                ]);
            } else {
                $slug = preg_replace('/[^a-z0-9]+/', '-', self::normalizeSearch($prodEntity->getName())) . '-' . time() . '-' . bin2hex(random_bytes(3));
                $ins = $this->db->prepare(
                    'INSERT INTO products (slug, name, category_id, brand_id, packaging_label, description, origin, unit_label, is_perishable, stock_status, is_new, on_sale, is_featured, is_hidden)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    trim($slug, '-'),
                    $prodEntity->getName(),
                    $catId,
                    $brandId,
                    $defaultVar['short_label'],
                    $description,
                    $origin,
                    $unitLabel,
                    $isPerishable,
                    $stockStatus,
                    $isNew,
                    $onSale,
                    $isFeatured,
                    $isHidden,
                ]);
                $id = (int) $this->db->lastInsertId();
            }

            if ($groupIds !== null) {
                $this->db->prepare('DELETE FROM product_subcategories WHERE product_id = ?')->execute([$id]);
                $linkGroup = $this->db->prepare('INSERT INTO product_subcategories (product_id, subcategory_id) VALUES (?, ?)');
                foreach ($selectedGroups as $groupId) {
                    $linkGroup->execute([$id, $groupId]);
                }
            }

            // Đồng bộ thông số & hướng dẫn sử dụng/bảo quản (nếu biểu mẫu có gửi lên)
            if ($cleanSpecs !== null) {
                $this->db->prepare('DELETE FROM product_specs WHERE product_id = ?')->execute([$id]);
                if (!empty($cleanSpecs)) {
                    $specIns = $this->db->prepare('INSERT INTO product_specs (product_id, spec_key, spec_value, sort_order) VALUES (?, ?, ?, ?)');
                    foreach ($cleanSpecs as $spIdx => $spRow) {
                        $specIns->execute([$id, $spRow['spec_key'], $spRow['spec_value'], $spIdx + 1]);
                    }
                }
            }

            // Đồng bộ biến thể: cập nhật biến thể trùng option_index, thêm mới nếu chưa có, xóa biến thể đã bỏ (đã kiểm tra an toàn ở trên)
            $existingVarStmt = $this->db->prepare('SELECT id, option_index FROM product_variants WHERE product_id = ?');
            $existingVarStmt->execute([$id]);
            $existingVarByOpt = [];
            foreach ($existingVarStmt->fetchAll() as $ev) {
                $existingVarByOpt[(int) $ev['option_index']] = (int) $ev['id'];
            }

            $keptOpts = [];
            foreach ($cleanVariants as $cv) {
                $opt = $cv['option_index'];
                $keptOpts[] = $opt;
                if (isset($existingVarByOpt[$opt])) {
                    if ($hasSkuCol) {
                        $this->db->prepare(
                            'UPDATE product_variants SET sku = ?, short_label = ?, unit_amount = ?, unit_type = ?, price = ?, old_price = ?, stock_qty = ?, is_default = ? WHERE id = ?'
                        )->execute([$cv['sku'], $cv['short_label'], $cv['unit_amount'], $cv['unit_type'], $cv['price'], $cv['old_price'], $cv['stock_qty'], $cv['is_default'], $existingVarByOpt[$opt]]);
                    } else {
                        $this->db->prepare(
                            'UPDATE product_variants SET short_label = ?, unit_amount = ?, unit_type = ?, price = ?, old_price = ?, stock_qty = ?, is_default = ? WHERE id = ?'
                        )->execute([$cv['short_label'], $cv['unit_amount'], $cv['unit_type'], $cv['price'], $cv['old_price'], $cv['stock_qty'], $cv['is_default'], $existingVarByOpt[$opt]]);
                    }
                } else {
                    if ($hasSkuCol) {
                        $this->db->prepare(
                            'INSERT INTO product_variants (product_id, option_index, sku, short_label, unit_amount, unit_type, price, old_price, stock_qty, is_default)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                        )->execute([$id, $opt, $cv['sku'], $cv['short_label'], $cv['unit_amount'], $cv['unit_type'], $cv['price'], $cv['old_price'], $cv['stock_qty'], $cv['is_default']]);
                    } else {
                        $this->db->prepare(
                            'INSERT INTO product_variants (product_id, option_index, short_label, unit_amount, unit_type, price, old_price, stock_qty, is_default)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                        )->execute([$id, $opt, $cv['short_label'], $cv['unit_amount'], $cv['unit_type'], $cv['price'], $cv['old_price'], $cv['stock_qty'], $cv['is_default']]);
                    }
                }
            }

            foreach ($existingVarByOpt as $oldOpt => $oldVarId) {
                if (!in_array($oldOpt, $keptOpts, true)) {
                    $this->db->prepare('DELETE FROM product_variants WHERE id = ?')->execute([$oldVarId]);
                }
            }

            // Quản lý danh sách hình ảnh — từ chối (422) đường dẫn lạ hoặc cấu trúc bộ sưu tập không hợp lệ thay vì âm thầm loại bỏ
            $allowedExistingLookup = array_fill_keys($ownedExistingImages, true);
            $uploadedList = (!empty($data['uploaded_images']) && is_array($data['uploaded_images']))
                ? array_values($data['uploaded_images'])
                : [];
            $hasExplicitOrder = array_key_exists('image_order', $data);
            $hasExplicitExisting = array_key_exists('existing_images', $data);
            $hasExplicitGallery = $hasExplicitOrder || $hasExplicitExisting;
            $finalImages = [];

            if ($hasExplicitOrder) {
                if (!is_array($data['image_order'])) {
                    throw new InvalidArgumentException('Dữ liệu thứ tự bộ sưu tập ảnh không hợp lệ.');
                }
                foreach ($data['image_order'] as $entry) {
                    if (!is_array($entry)) {
                        throw new InvalidArgumentException('Phần tử trong thứ tự bộ sưu tập ảnh không hợp lệ.');
                    }
                    $type = (string) ($entry['type'] ?? '');
                    if ($type === 'existing') {
                        if (!isset($entry['path']) || !is_string($entry['path'])) {
                            throw new InvalidArgumentException('Đường dẫn ảnh hiện có trong bộ sưu tập không hợp lệ.');
                        }
                        $cand = trim($entry['path']);
                        if ($cand === '' || !isset($allowedExistingLookup[$cand])) {
                            throw new InvalidArgumentException('Đường dẫn ảnh không thuộc sản phẩm hiện tại hoặc không hợp lệ.');
                        }
                        $resolved = $cand;
                    } elseif ($type === 'new') {
                        $rawIdx = $entry['index'] ?? null;
                        $nIdx = is_bool($rawIdx) ? false : filter_var($rawIdx, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                        if ($nIdx === false || !isset($uploadedList[(int) $nIdx])) {
                            throw new InvalidArgumentException('Chỉ số ảnh mới tải lên trong thứ tự bộ sưu tập không hợp lệ.');
                        }
                        $resolved = trim((string) $uploadedList[(int) $nIdx]);
                    } else {
                        throw new InvalidArgumentException('Loại mục trong thứ tự bộ sưu tập ảnh không hợp lệ.');
                    }
                    if ($resolved !== '' && !in_array($resolved, $finalImages, true)) {
                        $finalImages[] = $resolved;
                    }
                }
                foreach ($uploadedList as $upImg) {
                    $cleanImg = trim((string) $upImg);
                    if ($cleanImg !== '' && !in_array($cleanImg, $finalImages, true)) {
                        $finalImages[] = $cleanImg;
                    }
                }
            } else {
                if ($hasExplicitExisting) {
                    if (!is_array($data['existing_images'])) {
                        throw new InvalidArgumentException('Dữ liệu danh sách ảnh hiện có không hợp lệ.');
                    }
                    foreach ($data['existing_images'] as $imgP) {
                        if (!is_string($imgP)) {
                            throw new InvalidArgumentException('Đường dẫn ảnh hiện có không hợp lệ.');
                        }
                        $cleanImg = trim($imgP);
                        if ($cleanImg === '' || !isset($allowedExistingLookup[$cleanImg])) {
                            throw new InvalidArgumentException('Đường dẫn ảnh không thuộc sản phẩm hiện tại hoặc không hợp lệ.');
                        }
                        if (!in_array($cleanImg, $finalImages, true)) {
                            $finalImages[] = $cleanImg;
                        }
                    }
                } elseif (!empty($ownedExistingImages)) {
                    $finalImages = $ownedExistingImages;
                }
                foreach ($uploadedList as $upImg) {
                    $cleanImg = trim((string) $upImg);
                    if ($cleanImg !== '' && !in_array($cleanImg, $finalImages, true)) {
                        $finalImages[] = $cleanImg;
                    }
                }
            }

            if (!empty($data['image_path'])) {
                $cleanSingle = trim((string) $data['image_path']);
                if ($cleanSingle !== '') {
                    $allowedSingle = isset($allowedExistingLookup[$cleanSingle]) || ($cleanSingle === 'images/logo.jpg' && empty($ownedExistingImages));
                    if (!$allowedSingle) {
                        throw new InvalidArgumentException('Đường dẫn ảnh đại diện không thuộc sản phẩm hiện tại hoặc không hợp lệ.');
                    }
                    if (!in_array($cleanSingle, $finalImages, true)) {
                        array_unshift($finalImages, $cleanSingle);
                    }
                }
            }

            if (count($finalImages) > 8) {
                throw new InvalidArgumentException('Mỗi sản phẩm lưu tối đa 8 hình ảnh.');
            }

            if (!empty($finalImages)) {
                $this->db->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$id]);
                $imgIns = $this->db->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)');
                foreach ($finalImages as $idxImg => $imgPath) {
                    $imgIns->execute([$id, $imgPath, $idxImg + 1]);
                }
            } elseif ($hasExplicitGallery) {
                $this->db->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$id]);
                $this->db->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, 1)')->execute([$id, 'images/logo.jpg']);
            } else {
                $imgCountStmt = $this->db->prepare('SELECT COUNT(*) FROM product_images WHERE product_id = ?');
                $imgCountStmt->execute([$id]);
                if ((int) $imgCountStmt->fetchColumn() === 0) {
                    $this->db->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, 1)')->execute([$id, 'images/logo.jpg']);
                }
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e instanceof PDOException && (string) $e->getCode() === '23000') {
                throw new InvalidArgumentException('Mã SKU hoặc dữ liệu sản phẩm bị trùng lặp trong hệ thống.');
            }
            throw $e;
        }

        // Lưu ý an toàn: Không xóa vật lý tệp ảnh tải lên cũ ngay trong lúc sửa sản phẩm (tránh ảnh hưởng phiên đồng thời hoặc tham chiếu gián tiếp).
        $warnings = [];
        try {
            if ($isHidden || $totalStock <= 0) {
                $linkedRecipes = $this->getProductRecipeWarnings($id);
                if (!empty($linkedRecipes)) {
                    $warnings[] = 'Lưu ý: Sản phẩm đang liên kết với công thức đang hiển thị (' . implode(', ', $linkedRecipes) . ').';
                }
            }
        } catch (Throwable) {
        }

        return [
            'ok' => true,
            'id' => $id,
            'warnings' => $warnings,
            'message' => 'Đã lưu thông tin sản phẩm thành công!' . (!empty($warnings) ? ' ' . $warnings[0] : ''),
        ];
    }

    public function deleteAdminProduct(int $productId): void
    {
        $this->db->beginTransaction();
        try {
            $variants = $this->db->prepare('SELECT stock_qty FROM product_variants WHERE product_id = ?' . $this->forUpdateSuffix());
            $variants->execute([$productId]);
            $stock = array_sum($variants->fetchAll(PDO::FETCH_COLUMN));
            $this->lockAdminProduct($productId);
            if ($stock > 0) {
                throw new InvalidArgumentException('Sản phẩm vẫn còn tồn kho. Bạn có thể ẩn sản phẩm.');
            }
            $dependencies = [
                'order_items' => 'đơn hàng',
                'recipe_ingredients' => 'công thức',
                'recipe_tools' => 'công thức',
                'stock_adjustments' => 'lịch sử tồn kho',
                'product_reviews' => 'đánh giá',
                'cart_items' => 'giỏ hàng',
                'wishlist_items' => 'danh sách yêu thích',
            ];
            foreach ($dependencies as $table => $label) {
                if ($table === 'stock_adjustments' && !$this->tableExists($table)) {
                    continue;
                }
                if ($this->categoryHasLink($table, 'product_id', $productId)) {
                    throw new InvalidArgumentException("Sản phẩm có dữ liệu {$label}. Bạn có thể ẩn sản phẩm.");
                }
            }
            $this->db->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function saveVariantPromotion(int $productId, int $optionIndex, ?int $regularPrice, ?int $salePrice, int $expectedPrice, int $expectedOldPrice): void
    {
        if ($regularPrice !== null && ($salePrice === null || $salePrice >= $regularPrice)) {
            throw new InvalidArgumentException('Giá ưu đãi phải thấp hơn giá gốc.');
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT id, option_index, price, old_price FROM product_variants WHERE product_id = ? ORDER BY option_index'
                . $this->forUpdateSuffix()
            );
            $stmt->execute([$productId]);
            $variants = array_column($stmt->fetchAll(), null, 'option_index');
            $this->lockAdminProduct($productId);
            $variant = $variants[$optionIndex] ?? null;
            if (!$variant) {
                throw new InvalidArgumentException('Biến thể không thuộc sản phẩm đã chọn.');
            }
            $price = (int) $variant['price'];
            $oldPrice = (int) $variant['old_price'];
            if ($price !== $expectedPrice || $oldPrice !== $expectedOldPrice) {
                throw new InvalidArgumentException('Giá đã thay đổi. Hãy tải lại danh sách trước khi lưu.');
            }
            if ($regularPrice === null) {
                $regularPrice = $salePrice = max($price, $oldPrice);
            }
            $this->db->prepare('UPDATE product_variants SET price = ?, old_price = ? WHERE id = ?')
                ->execute([$salePrice, $regularPrice, $variant['id']]);
            $variants[$optionIndex]['price'] = $salePrice;
            $variants[$optionIndex]['old_price'] = $regularPrice;
            $onSale = (bool) array_filter($variants, static fn(array $row): bool => (int) $row['old_price'] > (int) $row['price']);
            $this->db->prepare('UPDATE products SET on_sale = ? WHERE id = ?')->execute([(int) $onSale, $productId]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    private function lockAdminProduct(int $productId): void
    {
        $stmt = $this->db->prepare('SELECT id FROM products WHERE id = ?' . $this->forUpdateSuffix());
        $stmt->execute([$productId]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('Không tìm thấy sản phẩm.');
        }
    }

    public function toggleVisibility(int $productId): array
    {
        $stmt = $this->db->prepare('SELECT is_hidden FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$productId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'message' => 'Không tìm thấy sản phẩm.'];
        }
        $next = !empty($row['is_hidden']) ? 0 : 1;
        $this->db->prepare('UPDATE products SET is_hidden = ? WHERE id = ?')->execute([$next, $productId]);

        $warning = '';
        if ($next === 1) {
            $linked = $this->getProductRecipeWarnings($productId);
            if (!empty($linked)) {
                $warning = ' Lưu ý: Sản phẩm đang liên kết với công thức: ' . implode(', ', $linked) . '.';
            }
        }

        return [
            'ok' => true,
            'is_hidden' => (bool) $next,
            'message' => ($next ? 'Đã ẩn sản phẩm khỏi cửa hàng.' : 'Đã hiển thị lại sản phẩm.') . $warning,
        ];
    }

    public function getStockHistory(int $productId, int $optionIndex): ?array
    {
        if (!$this->tableExists('stock_adjustments')) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT old_qty, new_qty, note, adjusted_by_name, created_at FROM stock_adjustments
             WHERE product_id = ? AND option_index = ? ORDER BY id DESC LIMIT 50'
        );
        $stmt->execute([$productId, $optionIndex]);
        return $stmt->fetchAll();
    }

    public function updateVariantStock(
        int $productId,
        int $optionIndex,
        int $stockQty,
        ?int $actorId = null,
        string $actorName = '',
        string $note = '',
        ?int $expectedQty = null
    ): array {
        if ($productId <= 0 || $optionIndex < 0 || $optionIndex > 255) {
            return ['ok' => false, 'message' => 'Thông tin sản phẩm hoặc biến thể không hợp lệ.'];
        }
        if ($stockQty < 0 || $stockQty > 4294967295) {
            return ['ok' => false, 'message' => 'Số lượng tồn kho vượt giới hạn cho phép.'];
        }

        $hasHistory = $this->tableExists('stock_adjustments');
        $this->db->beginTransaction();
        try {
            $vStmt = $this->db->prepare(
                'SELECT id, short_label, stock_qty FROM product_variants WHERE product_id = ? AND option_index = ?' . $this->forUpdateSuffix()
            );
            $vStmt->execute([$productId, $optionIndex]);
            $variant = $vStmt->fetch();
            if (!$variant) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy biến thể được chọn để cập nhật tồn kho.'];
            }
            $oldQty = (int) $variant['stock_qty'];
            if ($expectedQty !== null && $expectedQty !== $oldQty) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Tồn kho đã thay đổi. Hãy tải lại danh sách trước khi cập nhật.'];
            }
            $this->db->prepare('UPDATE product_variants SET stock_qty = ? WHERE id = ?')->execute([$stockQty, (int) $variant['id']]);

            $productStmt = $this->db->prepare('SELECT stock_status FROM products WHERE id = ?' . $this->forUpdateSuffix());
            $productStmt->execute([$productId]);
            $currentStatus = (string) $productStmt->fetchColumn();
            $sumStmt = $this->db->prepare('SELECT COALESCE(SUM(stock_qty), 0) FROM product_variants WHERE product_id = ?');
            $sumStmt->execute([$productId]);
            $totalProductStock = (int) $sumStmt->fetchColumn();
            $status = $currentStatus === 'coming_soon' ? $currentStatus : ($totalProductStock > 0 ? 'in_stock' : 'out_of_stock');
            $this->db->prepare("UPDATE products SET stock_status = ? WHERE id = ? AND stock_status <> 'coming_soon'")->execute([$status, $productId]);

            if ($hasHistory) {
                $this->db->prepare(
                    'INSERT INTO stock_adjustments (product_id, variant_id, option_index, old_qty, new_qty, note, adjusted_by, adjusted_by_name)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $productId,
                    (int) $variant['id'],
                    $optionIndex,
                    $oldQty,
                    $stockQty,
                    mb_substr(trim($note), 0, 500, 'UTF-8') ?: null,
                    $actorId,
                    $actorName !== '' ? $actorName : null,
                ]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('ProductModel::updateVariantStock failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'message' => 'Không thể cập nhật tồn kho lúc này. Vui lòng thử lại sau.'];
        }

        return [
            'ok' => true,
            'product_id' => $productId,
            'option_index' => $optionIndex,
            'old_qty' => $oldQty,
            'stock_qty' => $stockQty,
            'product_stock_status' => $status,
            'message' => "Đã cập nhật tồn kho biến thể \"{$variant['short_label']}\": {$oldQty} → {$stockQty}."
                . ($hasHistory ? '' : ' Schema hiện tại chưa lưu lịch sử điều chỉnh.'),
        ];
    }

    /**
     * Nạp toàn bộ danh mục sản phẩm hiển thị (is_hidden = 0) kèm biến thể, tồn kho,
     * thông số kỹ thuật, danh mục phụ và công thức liên quan cho AI Chatbot tư vấn trực tiếp từ DB.
     */
    public function getChatbotProductCatalog(): array
    {
        $rows = $this->db->query(
            "SELECT p.*,
                    c.name AS category_name,
                    b.name AS brand_name,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN brands b ON b.id = p.brand_id
             WHERE p.is_hidden = 0
             ORDER BY p.is_featured DESC, p.id ASC"
        )->fetchAll();

        if (empty($rows)) {
            return [];
        }

        $visibleIds = [];
        foreach ($rows as $row) {
            $visibleIds[(int) $row['id']] = true;
        }

        $variantsByProd = [];
        foreach ($this->db->query('SELECT * FROM product_variants ORDER BY product_id ASC, option_index ASC')->fetchAll() as $v) {
            $pid = (int) ($v['product_id'] ?? 0);
            if (!isset($visibleIds[$pid])) {
                continue;
            }
            $variantsByProd[$pid][] = [
                'id' => (int) ($v['id'] ?? 0),
                'option_index' => (int) ($v['option_index'] ?? 0),
                'sku' => (string) ($v['sku'] ?? ''),
                'short_label' => (string) ($v['short_label'] ?? ''),
                'unit_amount' => (float) ($v['unit_amount'] ?? 1),
                'unit_type' => (string) ($v['unit_type'] ?? 'sản phẩm'),
                'price' => (int) ($v['price'] ?? 0),
                'old_price' => (int) ($v['old_price'] ?? 0),
                'stock_qty' => (int) ($v['stock_qty'] ?? 0),
                'is_default' => !empty($v['is_default']),
            ];
        }

        $specsByProd = [];
        if ($this->tableExists('product_specs')) {
            foreach ($this->db->query('SELECT product_id, spec_key, spec_value FROM product_specs ORDER BY product_id ASC, sort_order ASC')->fetchAll() as $sp) {
                $pid = (int) ($sp['product_id'] ?? 0);
                if (!isset($visibleIds[$pid])) {
                    continue;
                }
                $specsByProd[$pid][] = [
                    'key' => (string) ($sp['spec_key'] ?? ''),
                    'value' => (string) ($sp['spec_value'] ?? ''),
                ];
            }
        }

        $subByProd = [];
        if ($this->tableExists('product_subcategories') && $this->tableExists('subcategories')) {
            foreach ($this->db->query(
                'SELECT ps.product_id, s.name
                 FROM product_subcategories ps
                 INNER JOIN subcategories s ON s.id = ps.subcategory_id
                 ORDER BY s.sort_order ASC'
            )->fetchAll() as $sr) {
                $pid = (int) ($sr['product_id'] ?? 0);
                if (isset($visibleIds[$pid])) {
                    $subByProd[$pid][] = (string) ($sr['name'] ?? '');
                }
            }
        }

        $recipesByProd = [];
        if ($this->tableExists('recipes')) {
            if ($this->tableExists('recipe_ingredients')) {
                foreach ($this->db->query(
                    'SELECT DISTINCT ri.product_id, r.title
                     FROM recipe_ingredients ri
                     INNER JOIN recipes r ON r.id = ri.recipe_id
                     WHERE ri.product_id IS NOT NULL AND r.is_published = 1'
                )->fetchAll() as $rr) {
                    $pid = (int) ($rr['product_id'] ?? 0);
                    if (isset($visibleIds[$pid])) {
                        $recipesByProd[$pid][(string) $rr['title']] = true;
                    }
                }
            }
            if ($this->tableExists('recipe_tools')) {
                foreach ($this->db->query(
                    'SELECT DISTINCT rt.product_id, r.title
                     FROM recipe_tools rt
                     INNER JOIN recipes r ON r.id = rt.recipe_id
                     WHERE rt.product_id IS NOT NULL AND r.is_published = 1'
                )->fetchAll() as $rt) {
                    $pid = (int) ($rt['product_id'] ?? 0);
                    if (isset($visibleIds[$pid])) {
                        $recipesByProd[$pid][(string) $rt['title']] = true;
                    }
                }
            }
        }

        $catalog = [];
        foreach ($rows as $row) {
            $pid = (int) $row['id'];
            $variants = $variantsByProd[$pid] ?? [];
            $minPrice = null;
            $maxPrice = 0;
            $totalStock = 0;
            $hasInStockVariant = false;
            foreach ($variants as $v) {
                $price = (int) $v['price'];
                $stock = (int) $v['stock_qty'];
                if ($minPrice === null || $price < $minPrice) {
                    $minPrice = $price;
                }
                if ($price > $maxPrice) {
                    $maxPrice = $price;
                }
                if ($stock > 0) {
                    $hasInStockVariant = true;
                    $totalStock += $stock;
                }
            }
            $stockStatus = (string) ($row['stock_status'] ?? 'in_stock');
            $hasInStock = ($stockStatus === 'in_stock' && $hasInStockVariant);

            $catalog[] = [
                'id' => $pid,
                'slug' => (string) ($row['slug'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'category_name' => (string) ($row['category_name'] ?? ''),
                'brand_name' => (string) ($row['brand_name'] ?? ''),
                'origin' => (string) ($row['origin'] ?? ''),
                'packaging_label' => (string) ($row['packaging_label'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'is_perishable' => !empty($row['is_perishable']),
                'stock_status' => $stockStatus,
                'has_in_stock' => $hasInStock,
                'is_featured' => !empty($row['is_featured']),
                'is_new' => !empty($row['is_new']),
                'on_sale' => !empty($row['on_sale']),
                'primary_image' => (string) (($row['primary_image'] ?? '') ?: 'images/logo.jpg'),
                'subcategories' => $subByProd[$pid] ?? [],
                'specs' => $specsByProd[$pid] ?? [],
                'related_recipes' => array_keys($recipesByProd[$pid] ?? []),
                'variants' => $variants,
                'min_price' => (int) ($minPrice ?? 0),
                'max_price' => $maxPrice,
                'total_stock_qty' => $totalStock,
                'url' => class_exists('App')
                    ? App::url('?c=product&a=detail&id=' . $pid)
                    : ('index.php?c=product&a=detail&id=' . $pid),
            ];
        }

        return $catalog;
    }
}
