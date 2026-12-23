<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class ProductController extends Controller
{
    private function sanitizeCatalogFilters(array $source): array
    {
        $category = $source['category'] ?? [];
        if (!is_array($category)) {
            $category = $category !== '' ? [$category] : [];
        }

        $sub = $source['sub'] ?? [];
        if (!is_array($sub)) {
            $sub = $sub !== '' ? [$sub] : [];
        }

        $brand = $source['brand'] ?? [];
        if (!is_array($brand)) {
            $brand = $brand !== '' ? [$brand] : [];
        }
        $origin = $source['origin'] ?? [];
        if (!is_array($origin)) {
            $origin = $origin !== '' ? [$origin] : [];
        }
        $stock = $source['stock'] ?? [];
        if (!is_array($stock)) {
            $stock = $stock !== '' ? [$stock] : [];
        }

        $minPrice = $source['min_price'] ?? '';
        if ($minPrice !== '' && is_numeric($minPrice)) {
            $minPrice = max(0, (int) $minPrice);
        } else {
            $minPrice = '';
        }

        $maxPrice = $source['max_price'] ?? '';
        if ($maxPrice !== '' && is_numeric($maxPrice)) {
            $maxPrice = max(0, (int) $maxPrice);
        } else {
            $maxPrice = '';
        }

        $allowedSorts = ['featured', 'price-asc', 'price-desc', 'name-asc', 'name-desc', 'newest'];
        $sort = trim((string) ($source['sort'] ?? 'featured'));
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'featured';
        }

        return [
            'q' => trim((string) ($source['q'] ?? '')),
            'category' => array_values(array_filter(array_map('trim', $category))),
            'sub' => array_values(array_filter(array_map('trim', $sub))),
            'brand' => array_values(array_filter(array_map('trim', $brand))),
            'origin' => array_values(array_filter(array_map('trim', $origin))),
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'stock' => array_values(array_filter(array_map('trim', $stock))),
            'sort' => $sort,
        ];
    }

    public function catalog(): void
    {
        $productModel = $this->model('ProductModel');
        $contentModel = $this->model('ContentModel');
        $user = Rbac::currentUser();

        $filters = $this->sanitizeCatalogFilters($_GET);

        $meta = $productModel->getFilterMetadata();
        $products = $productModel->getCatalog($filters, false);
        $recentProducts = $productModel->getRecentlyViewed(0, 4);
        $wishlistIds = $contentModel->getWishlistIds($user ? (int) $user['id'] : null);

        $this->view('pages/products', [
            'pageTitle' => 'Sản phẩm làm bánh | BakeMate',
            'activeNav' => 'products',
            'filterMeta' => $meta,
            'products' => $products,
            'filters' => $filters,
            'recentProducts' => $recentProducts,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function detail(): void
    {
        $productModel = $this->model('ProductModel');
        $contentModel = $this->model('ContentModel');
        $user = Rbac::currentUser();

        $id = (int) ($_GET['id'] ?? 0);
        $slug = trim((string) ($_GET['slug'] ?? ''));

        $product = null;
        if ($id > 0) {
            $product = $productModel->getProductDetail($id);
        } elseif ($slug !== '') {
            $product = $productModel->getProductDetailBySlug($slug);
        }

        if ($product) {
            $productModel->trackRecentlyViewed((int) $product['id']);
        }
        $recentProducts = $productModel->getRecentlyViewed($product ? (int) $product['id'] : $id, 4);
        $wishlistIds = $contentModel->getWishlistIds($user ? (int) $user['id'] : null);

        $this->view('pages/product-detail', [
            'pageTitle' => ($product ? $product['name'] : 'Sản phẩm không tồn tại') . ' | BakeMate',
            'activeNav' => 'products',
            'product' => $product,
            'recentProducts' => $recentProducts,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function wishlist(): void
    {
        $contentModel = $this->model('ContentModel');
        $recipeModel = $this->model('RecipeModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $products = $contentModel->getWishlistProducts($uid);
        $wishlistIds = $contentModel->getWishlistIds($uid);
        $favoriteRecipes = $recipeModel->getFavoriteRecipes($uid);

        $this->view('pages/wishlist', [
            'pageTitle' => 'Danh sách yêu thích | BakeMate',
            'activeNav' => '',
            'products' => $products,
            'wishlistIds' => $wishlistIds,
            'favoriteRecipes' => $favoriteRecipes,
        ]);
    }

    public function ajaxFilter(): void
    {
        $productModel = $this->model('ProductModel');
        $contentModel = $this->model('ContentModel');
        $user = Rbac::currentUser();

        $filters = $this->sanitizeCatalogFilters($_GET);
        $products = $productModel->getCatalog($filters, false);
        $wishlistIds = $contentModel->getWishlistIds($user ? (int) $user['id'] : null);

        $this->jsonResponse('success', 200, [
            'products' => $products,
            'count' => count($products),
            'wishlist_ids' => $wishlistIds,
        ], 'Tải danh sách sản phẩm thành công.');
    }

    public function ajaxQuickSearch(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q === '') {
            $this->jsonResponse('success', 200, ['items' => [], 'recipes' => []], 'OK');
        }
        $productModel = $this->model('ProductModel');
        $recipeModel = $this->model('RecipeModel');
        $matched = array_slice($productModel->getCatalog(['q' => $q], false), 0, 5);
        $items = array_map(static fn(array $p): array => [
            'id' => (int) $p['id'],
            'name' => (string) $p['name'],
            'price' => (int) $p['default_price'],
            'image' => (string) $p['primary_image'],
            'category' => (string) $p['category_name'],
        ], $matched);
        $matchedRecipes = array_slice($recipeModel->getAllRecipes(['q' => $q], false), 0, 3);
        $recipes = array_map(static fn(array $r): array => [
            'id' => (int) $r['id'],
            'slug' => (string) $r['slug'],
            'title' => (string) $r['title'],
            'time_label' => (string) $r['time_label'],
            'difficulty' => (string) $r['difficulty'],
            'image' => (string) $r['image_path'],
        ], $matchedRecipes);
        $this->jsonResponse('success', 200, ['items' => $items, 'recipes' => $recipes], 'OK');
    }

    private function parseStrictPositiveInt(mixed $raw): ?int
    {
        if (is_bool($raw) || $raw === null) {
            return null;
        }
        $val = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $val !== false ? (int) $val : null;
    }

    private function parseStrictRating(mixed $raw): ?float
    {
        if (is_bool($raw) || !is_numeric($raw)) {
            return null;
        }
        $num = (float) $raw;
        if (!is_finite($num) || $num < 0.5 || $num > 5.0) {
            return null;
        }
        return $num;
    }

    public function ajaxToggleWishlist(): void
    {
        $this->requirePostJson();
        $user = Rbac::requireRolesJson(['customer']);
        $in = $this->jsonInput();
        $productId = $this->parseStrictPositiveInt($in['product_id'] ?? null);
        if ($productId === null) {
            $this->jsonResponse('error', 400, [], 'Mã sản phẩm không hợp lệ.');
        }

        $contentModel = $this->model('ContentModel');
        $res = $contentModel->toggleWishlist((int) $user['id'], $productId);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 400), [], (string) ($res['message'] ?? 'Không thể cập nhật danh sách yêu thích.'));
        }
        $this->jsonResponse('success', 200, $res, (string) $res['message']);
    }

    public function ajaxSubmitReview(): void
    {
        $this->requirePostJson();
        $user = Rbac::requireRolesJson(['customer', 'admin']);
        $src = !empty($_POST) ? $_POST : $this->jsonInput();
        $productId = $this->parseStrictPositiveInt($src['product_id'] ?? null);
        $name = trim((string) ($src['reviewer_name'] ?? ($user['full_name'] ?? '')));
        $rating = $this->parseStrictRating($src['rating'] ?? 5.0);
        $comment = trim((string) ($src['comment'] ?? ''));

        if ($productId === null) {
            $this->jsonResponse('error', 422, [], 'Mã sản phẩm không hợp lệ.');
        }
        if ($rating === null) {
            $this->jsonResponse('error', 422, [], 'Điểm đánh giá phải nằm trong khoảng từ 0.5 đến 5.0 sao.');
        }
        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120 || mb_strlen($comment, 'UTF-8') < 4 || mb_strlen($comment, 'UTF-8') > 1000) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập tên (2–120 ký tự) và nội dung đánh giá (4–1.000 ký tự).');
        }

        $productModel = $this->model('ProductModel');
        $eligibility = $productModel->getProductReviewEligibility($productId);
        if (empty($eligibility['ok'])) {
            $this->jsonResponse('error', (int) ($eligibility['code'] ?? 403), [], (string) $eligibility['message']);
        }

        $imagePath = null;
        if (!empty($_FILES['review_image']['name'])) {
            $up = UploadService::storeImage($_FILES['review_image'], 'reviews');
            if (!$up['ok']) {
                $this->jsonResponse('error', 422, [], $up['error']);
            }
            $imagePath = $up['path'];
        }

        $res = $productModel->addReview($productId, (int) $user['id'], $name, $rating, $comment, $imagePath);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 403), [], (string) ($res['message'] ?? 'Không thể gửi đánh giá sản phẩm.'));
        }
        $this->jsonResponse('success', 200, ['review' => $res['review']], (string) $res['message']);
    }

    public function ajaxUpdateReview(): void
    {
        $this->requirePostJson();
        $user = Rbac::requireRolesJson(['customer', 'admin']);
        $in = $this->jsonInput();
        $reviewId = $this->parseStrictPositiveInt($in['review_id'] ?? null);
        $rating = $this->parseStrictRating($in['rating'] ?? 5.0);
        $comment = trim((string) ($in['comment'] ?? ''));
        if ($reviewId === null || $rating === null || mb_strlen($comment, 'UTF-8') < 4 || mb_strlen($comment, 'UTF-8') > 1000) {
            $this->jsonResponse('error', 422, [], 'Mã đánh giá, điểm sao (0.5–5.0) hoặc nội dung (4–1.000 ký tự) không hợp lệ.');
        }

        $res = $this->model('ProductModel')->updateReview($reviewId, (int) $user['id'], $rating, $comment);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 403), [], $res['message']);
        }
        $this->jsonResponse('success', 200, [], $res['message']);
    }

    public function ajaxDeleteReview(): void
    {
        $this->requirePostJson();
        $user = Rbac::requireRolesJson(['customer', 'admin']);
        $in = $this->jsonInput();
        $reviewId = $this->parseStrictPositiveInt($in['review_id'] ?? null);
        if ($reviewId === null) {
            $this->jsonResponse('error', 400, [], 'Mã đánh giá không hợp lệ.');
        }

        $res = $this->model('ProductModel')->deleteReview($reviewId, (int) $user['id']);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 403), [], $res['message']);
        }
        $this->jsonResponse('success', 200, [], $res['message']);
    }

    public function ajaxClearRecent(): void
    {
        $this->requirePostJson();
        unset($_SESSION['bakemate_recent_products']);
        $this->jsonResponse('success', 200, [], 'Đã xóa lịch sử sản phẩm đã xem gần đây.');
    }
}
