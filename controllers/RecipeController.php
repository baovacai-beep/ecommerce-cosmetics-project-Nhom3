<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class RecipeController extends Controller
{
    private const RECIPE_TAGS = [
        'Tất cả',
        'Bánh ngọt',
        'Bánh kem',
        'Bánh quy',
        'Bánh mì',
        'Tráng miệng',
        'Bánh không cần lò nướng',
    ];

    private const RECIPE_DIFFICULTIES = ['Tất cả', 'Dễ', 'Trung bình', 'Khó'];
    private const RECIPE_TIME_FILTERS = [0, 30, 60, 61];
    private const RECIPE_SORTS = ['default', 'rating-desc', 'time-asc', 'easy-first'];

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

    public function index(): void
    {
        $recipeModel = $this->model('RecipeModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $rawQuery = $_GET['q'] ?? '';
        $rawTag = $_GET['tag'] ?? 'Tất cả';
        $rawDifficulty = $_GET['difficulty'] ?? 'Tất cả';
        $rawMaxMinutes = $_GET['max_minutes'] ?? 0;
        $rawSort = $_GET['sort'] ?? 'default';

        $query = is_string($rawQuery) ? trim($rawQuery) : '';
        $tag = is_string($rawTag) ? trim($rawTag) : 'Tất cả';
        $difficulty = is_string($rawDifficulty) ? trim($rawDifficulty) : 'Tất cả';
        $sort = is_string($rawSort) ? trim($rawSort) : 'default';
        if (!in_array($tag, self::RECIPE_TAGS, true)) {
            $tag = 'Tất cả';
        }
        if (!in_array($difficulty, self::RECIPE_DIFFICULTIES, true)) {
            $difficulty = 'Tất cả';
        }
        if (!in_array($sort, self::RECIPE_SORTS, true)) {
            $sort = 'default';
        }

        $maxMinutes = is_scalar($rawMaxMinutes)
            ? filter_var((string) $rawMaxMinutes, FILTER_VALIDATE_INT)
            : false;
        if ($maxMinutes === false || !in_array($maxMinutes, self::RECIPE_TIME_FILTERS, true)) {
            $maxMinutes = 0;
        }

        $filters = [
            'q' => $query,
            'tag' => $tag,
            'difficulty' => $difficulty,
            'max_minutes' => $maxMinutes,
            'sort' => $sort,
        ];
        $recipes = $recipeModel->getAllRecipes($filters, false);
        $totalRecipeCount = $recipeModel->countPublishedRecipes();
        $favoriteRecipeIds = $recipeModel->getFavoriteRecipeIds($uid);

        $this->view('pages/recipes', [
            'pageTitle' => 'Thư viện Công thức làm bánh | BakeMate',
            'activeNav' => 'recipes',
            'recipes' => $recipes,
            'totalRecipeCount' => $totalRecipeCount,
            'favoriteRecipeIds' => $favoriteRecipeIds,
            'filters' => $filters,
            'tagsList' => self::RECIPE_TAGS,
        ]);
    }

    public function detail(): void
    {
        $recipeModel = $this->model('RecipeModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;

        $idOrSlug = trim((string) ($_GET['id'] ?? $_GET['slug'] ?? ''));
        $rawServings = $_GET['servings'] ?? null;
        $servings = (is_string($rawServings) && preg_match('/^\d+$/D', trim($rawServings)))
            ? (int) trim($rawServings)
            : null;
        $recipe = $idOrSlug !== '' ? $recipeModel->getRecipeDetail($idOrSlug, $servings, $uid) : null;
        if ($recipe && empty($recipe['is_published']) && ($user['role'] ?? '') !== 'admin') {
            $recipe = null;
        }

        $relatedRecipes = [];
        if ($recipe) {
            $relatedSlugsMap = [
                'recipe-bong-lan' => ['recipe-matcha-cupcake', 'recipe-banh-quy-bo', 'recipe-mousse-socola'],
                'recipe-matcha-cupcake' => ['recipe-bong-lan', 'recipe-banh-quy-bo', 'recipe-muffin-socola'],
                'recipe-banh-quy-bo' => ['recipe-bong-lan', 'recipe-matcha-cupcake', 'recipe-brownie'],
                'recipe-hoa-cuc' => ['recipe-bong-lan', 'recipe-banh-quy-bo', 'recipe-muffin-socola'],
                'recipe-muffin-socola' => ['recipe-bong-lan', 'recipe-brownie', 'recipe-pancake'],
                'recipe-brownie' => ['recipe-muffin-socola', 'recipe-mousse-socola', 'recipe-bong-lan'],
                'recipe-mousse-socola' => ['recipe-brownie', 'recipe-muffin-socola', 'recipe-bong-lan'],
                'recipe-pancake' => ['recipe-bong-lan', 'recipe-matcha-cupcake', 'recipe-banh-quy-bo'],
            ];
            $allRecipes = $recipeModel->getAllRecipes();
            $bySlug = [];
            foreach ($allRecipes as $item) {
                $bySlug[(string) ($item['slug'] ?? '')] = $item;
            }
            $wantedSlugs = $relatedSlugsMap[(string) ($recipe['slug'] ?? '')] ?? [];
            foreach ($wantedSlugs as $rSlug) {
                if (isset($bySlug[$rSlug])) {
                    $relatedRecipes[] = $bySlug[$rSlug];
                }
            }
            if (count($relatedRecipes) < 3) {
                $seenIds = array_map(static fn(array $r): int => (int) $r['id'], $relatedRecipes);
                foreach ($allRecipes as $item) {
                    $iid = (int) $item['id'];
                    if ($iid === (int) $recipe['id'] || in_array($iid, $seenIds, true)) {
                        continue;
                    }
                    $relatedRecipes[] = $item;
                    $seenIds[] = $iid;
                    if (count($relatedRecipes) >= 3) {
                        break;
                    }
                }
            }
            $relatedRecipes = array_slice($relatedRecipes, 0, 3);
        }

        $this->view('pages/recipe-detail', [
            'pageTitle' => ($recipe ? $recipe['title'] : 'Công thức không tồn tại') . ' | BakeMate',
            'activeNav' => 'recipes',
            'recipe' => $recipe,
            'relatedRecipes' => $relatedRecipes,
        ]);
    }

    public function ajaxScale(): void
    {
        $idOrSlug = trim((string) ($_GET['id'] ?? ''));
        $rawServings = $_GET['servings'] ?? null;
        $validServings = is_string($rawServings) && preg_match('/^\d+$/D', trim($rawServings));
        $servings = $validServings ? (int) trim($rawServings) : 0;
        if ($idOrSlug === '' || !$validServings || $servings < 1 || $servings > 50) {
            $this->jsonResponse('error', 422, [], 'Số phần bánh phải là số nguyên trong khoảng 1–50.');
        }

        $recipeModel = $this->model('RecipeModel');
        $user = Rbac::currentUser();
        $recipe = $recipeModel->getRecipeDetail($idOrSlug, $servings, $user ? (int) $user['id'] : null);
        if (!$recipe || (empty($recipe['is_published']) && ($user['role'] ?? '') !== 'admin')) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy công thức.');
        }

        $this->jsonResponse('success', 200, [
            'servings' => $recipe['current_servings'],
            'ingredients' => $recipe['ingredients'],
            'tools' => $recipe['tools'],
            'estimated_ingredients_cost' => $recipe['estimated_ingredients_cost'],
            'estimated_tools_cost' => $recipe['estimated_tools_cost'],
        ], 'Đã quy đổi định lượng theo ' . $servings . ' phần.');
    }

    public function ajaxTogglePantry(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $recipeId = (int) ($in['recipe_id'] ?? 0);
        $key = trim((string) ($in['ingredient_key'] ?? ''));
        $owned = array_key_exists('owned', $in) ? Model::parseBoolFlagStrict($in['owned']) : false;

        if ($recipeId <= 0 || $key === '' || $owned === null) {
            $this->jsonResponse('error', 400, [], 'Thông tin nguyên liệu không hợp lệ.');
        }

        $recipeModel = $this->model('RecipeModel');
        $user = Rbac::currentUser();
        $recipe = $recipeModel->getRecipeDetail($recipeId, null, $user ? (int) $user['id'] : null);
        if (!$recipe || (empty($recipe['is_published']) && ($user['role'] ?? '') !== 'admin')) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy công thức.');
        }
        $recipeModel->setPantryItem($user ? (int) $user['id'] : null, $recipeId, $key, $owned);
        $this->jsonResponse('success', 200, ['owned' => $owned], $owned ? 'Đã đánh dấu nguyên liệu sẵn có tại bếp.' : 'Đã bỏ đánh dấu sẵn có.');
    }

    public function ajaxAddComboToCart(): void
    {
        $this->requirePostJson();
        Rbac::requireCartActorJson();
        $in = $this->jsonInput();
        $recipeGroupId = trim((string) ($in['recipe_group_id'] ?? ''));
        $items = $in['items'] ?? [];
        if ($recipeGroupId === '' || !is_array($items) || empty($items)) {
            $this->jsonResponse('error', 400, [], 'Vui lòng chọn ít nhất 1 nguyên liệu hoặc dụng cụ để thêm vào giỏ.');
        }

        $orderModel = $this->model('OrderModel');
        $user = Rbac::currentUser();
        $uid = $user ? (int) $user['id'] : null;
        $addedCount = 0;
        $skipped = [];

        $getGroupQuantity = static function (array $cartItems, int $productId, int $optionIndex, string $groupId): int {
            $quantity = 0;
            foreach ($cartItems as $cartItem) {
                if ((int) ($cartItem['product_id'] ?? 0) === $productId
                    && (int) ($cartItem['option_index'] ?? 0) === $optionIndex
                    && trim((string) ($cartItem['recipe_group_id'] ?? '')) === $groupId) {
                    $quantity += (int) ($cartItem['quantity'] ?? 0);
                }
            }
            return $quantity;
        };

        foreach ($items as $item) {
            if (!is_array($item)) {
                $skipped[] = 'Một mặt hàng có dữ liệu không hợp lệ.';
                continue;
            }

            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
            $optionIndex = filter_var($item['option_index'] ?? 0, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? 1, FILTER_VALIDATE_INT);
            if ($productId === false || $productId <= 0 || $optionIndex === false || $optionIndex < 0 || $quantity === false || $quantity < 1) {
                $skipped[] = 'Một mặt hàng có mã sản phẩm, quy cách hoặc số lượng không hợp lệ.';
                continue;
            }

            $beforeQuantity = $getGroupQuantity($orderModel->getRawCart($uid), $productId, $optionIndex, $recipeGroupId);
            $result = $orderModel->addItemToCart($uid, $productId, $optionIndex, $quantity, $recipeGroupId);
            $afterQuantity = $getGroupQuantity($orderModel->getRawCart($uid), $productId, $optionIndex, $recipeGroupId);
            $actuallyAdded = max(0, $afterQuantity - $beforeQuantity);

            if (!empty($result['ok']) && $actuallyAdded > 0) {
                $addedCount += $actuallyAdded;
                if ($actuallyAdded < $quantity) {
                    $skipped[] = "Chỉ thêm được {$actuallyAdded}/{$quantity} gói của sản phẩm #{$productId} do tồn kho không đủ.";
                }
            } elseif (!empty($result['ok'])) {
                $skipped[] = "Sản phẩm #{$productId} đã đạt giới hạn tồn kho trong combo này.";
            } else {
                $skipped[] = (string) ($result['message'] ?? "Sản phẩm #{$productId} không thể thêm vào giỏ hàng do không còn đủ tồn kho.");
            }
        }

        $summary = $orderModel->getCartSummary($uid);
        if ($addedCount === 0) {
            $this->jsonResponse('error', 409, ['skipped' => $skipped], $skipped[0] ?? 'Không thể thêm các món đã chọn vào giỏ hàng.');
        }

        $message = "Đã thêm {$addedCount} sản phẩm từ combo công thức vào giỏ hàng!";
        if (!empty($skipped)) {
            $message .= ' Một số mặt hàng không thể thêm đủ số lượng hoặc không còn khả dụng.';
        }
        $this->jsonResponse('success', 200, [
            'added_count' => $addedCount,
            'cart_count' => $summary['total_count'],
            'skipped' => $skipped,
        ], $message);
    }

    public function ajaxToggleFavorite(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $recipeModel = $this->model('RecipeModel');

        $recipeId = $this->parseStrictPositiveInt($in['recipe_id'] ?? null);
        if ($recipeId === null) {
            $slug = trim((string) ($in['slug'] ?? ''));
            if ($slug !== '') {
                $detail = $recipeModel->getRecipeDetail($slug);
                if ($detail && !empty($detail['is_published'])) {
                    $recipeId = (int) $detail['id'];
                }
            }
        }
        if ($recipeId === null) {
            $this->jsonResponse('error', 422, [], 'Mã công thức không hợp lệ.');
        }

        $user = Rbac::currentUser();
        $res = $recipeModel->toggleFavoriteRecipe($user ? (int) $user['id'] : null, $recipeId);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 400), [], (string) ($res['message'] ?? 'Không thể cập nhật công thức yêu thích.'));
        }
        $this->jsonResponse('success', 200, $res, (string) $res['message']);
    }

    public function ajaxSubmitReview(): void
    {
        $this->requirePostJson();
        $src = !empty($_POST) ? $_POST : $this->jsonInput();
        $recipeId = $this->parseStrictPositiveInt($src['recipe_id'] ?? null);
        $user = Rbac::currentUser();
        $name = trim((string) ($src['reviewer_name'] ?? ($user['full_name'] ?? '')));
        $rating = $this->parseStrictRating($src['rating'] ?? 5.0);
        $comment = trim((string) ($src['comment'] ?? ''));

        if ($recipeId === null) {
            $this->jsonResponse('error', 422, [], 'Mã công thức không hợp lệ.');
        }
        if ($rating === null) {
            $this->jsonResponse('error', 422, [], 'Điểm đánh giá phải từ 0.5 đến 5.0 sao.');
        }
        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120 || mb_strlen($comment, 'UTF-8') < 4 || mb_strlen($comment, 'UTF-8') > 1000) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập tên (2–120 ký tự) và nội dung chia sẻ (4–1.000 ký tự).');
        }

        $imagePath = null;
        if (!empty($_FILES['review_image']['name'])) {
            $up = UploadService::storeImage($_FILES['review_image'], 'reviews');
            if (!$up['ok']) {
                $this->jsonResponse('error', 422, [], $up['error']);
            }
            $imagePath = $up['path'];
        }

        $res = $this->model('RecipeModel')->addRecipeReview($recipeId, $user ? (int) $user['id'] : null, $name, $rating, $comment, $imagePath);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 403), [], (string) ($res['message'] ?? 'Không thể gửi đánh giá công thức.'));
        }
        $this->jsonResponse('success', 200, ['review' => $res['review']], (string) $res['message']);
    }

    public function ajaxUpdateReview(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $reviewId = $this->parseStrictPositiveInt($in['review_id'] ?? null);
        $rating = $this->parseStrictRating($in['rating'] ?? 5.0);
        $comment = trim((string) ($in['comment'] ?? ''));
        if ($reviewId === null || $rating === null || mb_strlen($comment, 'UTF-8') < 4 || mb_strlen($comment, 'UTF-8') > 1000) {
            $this->jsonResponse('error', 422, [], 'Mã đánh giá, điểm sao (0.5–5.0) hoặc nội dung (4–1.000 ký tự) không hợp lệ.');
        }

        $user = Rbac::currentUser();
        $res = $this->model('RecipeModel')->updateRecipeReview($reviewId, $user ? (int) $user['id'] : null, $rating, $comment);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 403), [], (string) $res['message']);
        }
        $this->jsonResponse('success', 200, [], (string) $res['message']);
    }

    public function ajaxDeleteReview(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $reviewId = $this->parseStrictPositiveInt($in['review_id'] ?? null);
        if ($reviewId === null) {
            $this->jsonResponse('error', 422, [], 'Mã đánh giá công thức không hợp lệ.');
        }

        $user = Rbac::currentUser();
        $res = $this->model('RecipeModel')->deleteRecipeReview($reviewId, $user ? (int) $user['id'] : null);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 403), [], (string) $res['message']);
        }
        $this->jsonResponse('success', 200, [], (string) $res['message']);
    }
}
