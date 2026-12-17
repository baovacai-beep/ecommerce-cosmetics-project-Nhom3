<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Model.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'ProductModel.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'RecipeEntity.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'IngredientPackagingCalculator.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'ToolPackagingCalculator.php';

/**
 * RecipeModel
 * Truy vấn thư viện công thức, quy đổi định lượng theo khẩu phần,
 * ghép quy cách đóng gói (PackagingCalculatorInterface) và lưu Pantry Memory.
 */
class RecipeModel extends Model
{
    public function getAllRecipes(array $filters = [], bool $includeUnpublished = false): array
    {
        $sql = 'SELECT * FROM recipes WHERE 1=1';
        if (!$includeUnpublished) {
            $sql .= ' AND is_published = 1';
        }
        $sql .= ' ORDER BY id ASC';
        $rows = $this->db->query($sql)->fetchAll();

        $qNorm = ProductModel::normalizeSearch((string) ($filters['q'] ?? ''));
        $tagFilter = trim((string) ($filters['tag'] ?? ''));
        $diffFilter = trim((string) ($filters['difficulty'] ?? ''));
        $timeFilter = (int) ($filters['max_minutes'] ?? 0);

        $result = [];
        foreach ($rows as $row) {
            $tags = json_decode((string) ($row['tags_json'] ?? '[]'), true);
            $row['tags'] = is_array($tags) ? $tags : [];

            if ($tagFilter !== '' && $tagFilter !== 'Tất cả') {
                if ($row['category'] !== $tagFilter && !in_array($tagFilter, $row['tags'], true)) {
                    continue;
                }
            }
            if ($diffFilter !== '' && $diffFilter !== 'Tất cả' && $row['difficulty'] !== $diffFilter) {
                continue;
            }
            if ($timeFilter > 0) {
                $totalMins = $this->extractTotalMinutes((string) $row['time_label'], (int) $row['bake_minutes']);
                if ($timeFilter === 30 && $totalMins > 35) continue;
                if ($timeFilter === 60 && ($totalMins < 36 || $totalMins > 65)) continue;
                if ($timeFilter === 61 && $totalMins <= 65) continue;
            }
            if ($qNorm !== '') {
                $hay = ProductModel::normalizeSearch($row['title'] . ' ' . $row['subtitle'] . ' ' . $row['category'] . ' ' . implode(' ', $row['tags']));
                if (!str_contains($hay, $qNorm)) {
                    continue;
                }
            }
            $result[] = $row;
        }

        $sort = trim((string) ($filters['sort'] ?? 'default'));
        if ($sort === 'rating-desc') {
            usort($result, static fn(array $a, array $b): int => ((float) ($b['rating_avg'] ?? 0) <=> (float) ($a['rating_avg'] ?? 0)) ?: ((int) $a['id'] <=> (int) $b['id']));
        } elseif ($sort === 'time-asc') {
            usort($result, fn(array $a, array $b): int => ($this->extractTotalMinutes((string) $a['time_label'], (int) $a['bake_minutes']) <=> $this->extractTotalMinutes((string) $b['time_label'], (int) $b['bake_minutes'])) ?: ((int) $a['id'] <=> (int) $b['id']));
        } elseif ($sort === 'easy-first') {
            $diffRank = ['Dễ' => 1, 'Trung bình' => 2, 'Khó' => 3];
            usort($result, static fn(array $a, array $b): int => (($diffRank[(string) ($a['difficulty'] ?? '')] ?? 9) <=> ($diffRank[(string) ($b['difficulty'] ?? '')] ?? 9)) ?: ((int) $a['id'] <=> (int) $b['id']));
        }
        return $result;
    }

    public function countPublishedRecipes(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM recipes WHERE is_published = 1')->fetchColumn();
    }

    private function extractTotalMinutes(string $timeLabel, int $bakeMinutes): int
    {
        if (preg_match('/(\d+)/', $timeLabel, $m)) {
            return (int) $m[1];
        }
        return $bakeMinutes;
    }

    public function getRecipeDetail(string|int $idOrSlug, ?int $targetServings = null, ?int $userId = null): ?array
    {
        $val = trim((string) $idOrSlug);
        $stmt = ctype_digit($val)
            ? $this->db->prepare('SELECT * FROM recipes WHERE id = ? LIMIT 1')
            : $this->db->prepare('SELECT * FROM recipes WHERE slug = ? LIMIT 1');
        $stmt->execute([ctype_digit($val) ? (int) $val : $val]);
        $recipe = $stmt->fetch();
        if (!$recipe) {
            return null;
        }

        $rid = (int) $recipe['id'];
        $recipeEntity = new RecipeEntity($rid, (string) $recipe['title'], max(1, (int) $recipe['default_servings']));
        $servings = ($targetServings !== null && $targetServings >= 1)
            ? min(50, $targetServings)
            : $recipeEntity->getDefaultServings();

        $stepsStmt = $this->db->prepare('SELECT instruction FROM recipe_steps WHERE recipe_id = ? ORDER BY step_order ASC');
        $stepsStmt->execute([$rid]);
        $steps = array_column($stepsStmt->fetchAll(), 'instruction');

        $tipsStmt = $this->db->prepare('SELECT tip_text FROM recipe_tips WHERE recipe_id = ? ORDER BY tip_order ASC');
        $tipsStmt->execute([$rid]);
        $tips = array_column($tipsStmt->fetchAll(), 'tip_text');

        $ingStmt = $this->db->prepare('SELECT * FROM recipe_ingredients WHERE recipe_id = ? ORDER BY sort_order ASC');
        $ingStmt->execute([$rid]);
        $rawIngredients = $ingStmt->fetchAll();

        $toolStmt = $this->db->prepare('SELECT * FROM recipe_tools WHERE recipe_id = ? ORDER BY sort_order ASC');
        $toolStmt->execute([$rid]);
        $rawTools = $toolStmt->fetchAll();

        $pantryKeys = $this->getUserPantryKeys($userId, $rid);
        $ingCalc = new IngredientPackagingCalculator();
        $toolCalc = new ToolPackagingCalculator();

        $ingredients = [];
        $estimatedIngredientsCost = 0;
        $productCounts = [];
        foreach ($rawIngredients as $rawIng) {
            if (!empty($rawIng['product_id'])) {
                $pidCountKey = (int) $rawIng['product_id'];
                $productCounts[$pidCountKey] = ($productCounts[$pidCountKey] ?? 0) + 1;
            }
        }

        foreach ($rawIngredients as $ing) {
            $scaledAmount = $recipeEntity->scaleAmount((float) $ing['base_amount'], $servings);
            $prodId = !empty($ing['product_id']) ? (int) $ing['product_id'] : null;
            $optIndex = (int) ($ing['variant_option_index'] ?? 0);
            if ($prodId !== null) {
                $key = ($productCounts[$prodId] ?? 0) > 1
                    ? ('ing_' . $prodId . '_row_' . (int) $ing['id'])
                    : ('ing_' . $prodId);
            } else {
                $key = 'ing_free_' . (int) $ing['id'];
            }
            $inPantry = in_array($key, $pantryKeys, true);

            $variant = null;
            $packsNeeded = 0;
            $surplus = 0.0;
            $productInfo = null;
            $availabilityNote = '';

            if ($prodId !== null) {
                $pStmt = $this->db->prepare(
                    "SELECT p.id, p.name, p.stock_status, p.is_perishable,
                            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
                     FROM products p WHERE p.id = ? AND p.is_hidden = 0 LIMIT 1"
                );
                $pStmt->execute([$prodId]);
                $productInfo = $pStmt->fetch() ?: null;

                if ($productInfo === null) {
                    $availabilityNote = 'Sản phẩm liên kết không còn khả dụng.';
                } elseif ($productInfo['stock_status'] !== 'in_stock') {
                    $availabilityNote = $productInfo['stock_status'] === 'coming_soon'
                        ? 'Sản phẩm đang được chuẩn bị mở bán.'
                        : 'Sản phẩm hiện đã hết hàng.';
                } else {
                    $vStmt = $this->db->prepare('SELECT * FROM product_variants WHERE product_id = ? ORDER BY option_index ASC');
                    $vStmt->execute([$prodId]);
                    $variants = $vStmt->fetchAll();

                    $chosen = null;
                    foreach ($variants as $candidate) {
                        if ((int) $candidate['option_index'] === $optIndex) {
                            $chosen = $candidate;
                            break;
                        }
                    }

                    // Tôn trọng quy cách được cấu hình cho nguyên liệu; chỉ tính khi biến thể đủ tồn kho.
                    if ($chosen !== null && (float) ($ing['package_amount'] ?? 0) > 0) {
                        $chosen['unit_amount'] = (float) $ing['package_amount'];
                        $calc = $ingCalc->calculateRequiredPacks($scaledAmount, [$chosen]);
                    } else {
                        $calc = $ingCalc->calculateRequiredPacks($scaledAmount, $variants);
                    }

                    $packsNeeded = (int) $calc['packs'];
                    $variant = $calc['variant'];
                    $surplus = (float) $calc['surplus'];

                    if ($variant === null) {
                        $availabilityNote = 'Không có quy cách đóng gói còn đủ tồn kho cho định lượng này.';
                    }
                }
            } else {
                $availabilityNote = trim((string) ($ing['note'] ?? ''));
                if ($availabilityNote === '') {
                    $availabilityNote = 'Nguyên liệu chưa được liên kết với sản phẩm trong cửa hàng.';
                }
            }

            $purchaseAvailable = $productInfo !== null
                && $productInfo['stock_status'] === 'in_stock'
                && $variant !== null
                && $packsNeeded > 0;

            if ($purchaseAvailable && !$inPantry) {
                $estimatedIngredientsCost += ((int) $variant['price']) * $packsNeeded;
            }

            $ingredients[] = [
                'id' => (int) $ing['id'],
                'key' => $key,
                'name' => (string) $ing['name'],
                'base_amount' => (float) $ing['base_amount'],
                'scaled_amount' => $scaledAmount,
                'unit' => (string) $ing['unit'],
                'product_id' => $prodId,
                'product' => $productInfo,
                'variant' => $variant,
                'option_index' => $variant ? (int) $variant['option_index'] : $optIndex,
                'packs_needed' => $packsNeeded,
                'surplus' => $surplus,
                'note' => (string) ($ing['note'] ?? ''),
                'availability_note' => $availabilityNote,
                'purchase_available' => $purchaseAvailable,
                'stock_qty' => $variant ? (int) ($variant['stock_qty'] ?? 0) : 0,
                'in_pantry' => $inPantry,
            ];
        }

        $tools = [];
        $estimatedToolsCost = 0;
        foreach ($rawTools as $tool) {
            $prodId = !empty($tool['product_id']) ? (int) $tool['product_id'] : 0;
            $preferredOptionIndex = (int) ($tool['variant_option_index'] ?? 0);
            $toolQty = max(1, (int) ($tool['quantity'] ?? 1));
            $productInfo = null;
            if ($prodId > 0) {
                $pStmt = $this->db->prepare(
                    "SELECT p.id, p.name, p.stock_status,
                            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
                     FROM products p WHERE p.id = ? AND p.is_hidden = 0 LIMIT 1"
                );
                $pStmt->execute([$prodId]);
                $productInfo = $pStmt->fetch() ?: null;
            }

            $variant = null;
            $availabilityNote = '';
            if ($prodId <= 0) {
                $availabilityNote = 'Dụng cụ chưa liên kết sản phẩm trong cửa hàng.';
            } elseif ($productInfo === null) {
                $availabilityNote = 'Dụng cụ liên kết không còn khả dụng.';
            } elseif ($productInfo['stock_status'] !== 'in_stock') {
                $availabilityNote = $productInfo['stock_status'] === 'coming_soon'
                    ? 'Dụng cụ đang được chuẩn bị mở bán.'
                    : 'Dụng cụ hiện đã hết hàng.';
            } else {
                $vStmt = $this->db->prepare('SELECT * FROM product_variants WHERE product_id = ? ORDER BY option_index ASC');
                $vStmt->execute([$prodId]);
                $variants = $vStmt->fetchAll();

                // Ưu tiên đúng biến thể được cấu hình; nếu biến thể đó hết hàng,
                // calculator chỉ có thể chọn một biến thể khác còn tồn kho của cùng sản phẩm.
                usort($variants, static function (array $a, array $b) use ($preferredOptionIndex): int {
                    $priorityA = (int) $a['option_index'] === $preferredOptionIndex ? 0 : (!empty($a['is_default']) ? 1 : 2);
                    $priorityB = (int) $b['option_index'] === $preferredOptionIndex ? 0 : (!empty($b['is_default']) ? 1 : 2);
                    return $priorityA <=> $priorityB;
                });

                $eligibleVariants = array_filter($variants, static fn(array $item): bool => (int) $item['stock_qty'] >= $toolQty);
                $calc = $toolCalc->calculateRequiredPacks(1, $eligibleVariants);
                $variant = $calc['variant'];
                if ($variant === null) {
                    $availabilityNote = 'Không có quy cách dụng cụ nào đủ tồn kho.';
                }
            }

            $purchaseAvailable = $productInfo !== null
                && $productInfo['stock_status'] === 'in_stock'
                && $variant !== null;
            if ($purchaseAvailable) {
                $estimatedToolsCost += ((int) $variant['price']) * $toolQty;
            }

            $tools[] = [
                'id' => (int) $tool['id'],
                'name' => (string) $tool['name'],
                'product_id' => $prodId,
                'quantity' => $toolQty,
                'product' => $productInfo,
                'variant' => $variant,
                'option_index' => $variant ? (int) $variant['option_index'] : $preferredOptionIndex,
                'description' => (string) ($tool['description'] ?? ''),
                'availability_note' => $availabilityNote,
                'purchase_available' => $purchaseAvailable,
                'stock_qty' => $variant ? (int) ($variant['stock_qty'] ?? 0) : 0,
            ];
        }

        $tags = json_decode((string) ($recipe['tags_json'] ?? '[]'), true);
        $recipe['tags'] = is_array($tags) ? $tags : [];
        $recipe['current_servings'] = $servings;
        $recipe['steps'] = $steps;
        $recipe['tips'] = $tips;
        $recipe['ingredients'] = $ingredients;
        $recipe['tools'] = $tools;
        $recipe['estimated_ingredients_cost'] = $estimatedIngredientsCost;
        $recipe['estimated_tools_cost'] = $estimatedToolsCost;
        $recipe['reviews'] = $this->getRecipeReviews($rid);
        $recipe['is_favorite'] = in_array($rid, $this->getFavoriteRecipeIds($userId), true);

        return $recipe;
    }

    public function getFavoriteRecipeIds(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            if (!$this->tableExists('recipe_favorites')) {
                return [];
            }
            $stmt = $this->db->prepare('SELECT recipe_id FROM recipe_favorites WHERE user_id = ? ORDER BY id DESC');
            $stmt->execute([$userId]);
            return array_map('intval', array_column($stmt->fetchAll(), 'recipe_id'));
        }
        $sess = $_SESSION['bakemate_favorite_recipes'] ?? [];
        return is_array($sess) ? array_values(array_unique(array_filter(array_map('intval', $sess), static fn(int $id): bool => $id > 0))) : [];
    }

    public function mergeGuestRecipeFavoritesToDb(int $userId): void
    {
        if ($userId <= 0 || !$this->tableExists('recipe_favorites')) {
            return;
        }
        $guestIds = $_SESSION['bakemate_favorite_recipes'] ?? [];
        if (!is_array($guestIds) || empty($guestIds)) {
            return;
        }
        $stmt = $this->db->prepare($this->insertIgnoreVerb() . ' recipe_favorites (user_id, recipe_id) VALUES (?, ?)');
        foreach ($guestIds as $rid) {
            $cleanId = (int) $rid;
            if ($cleanId > 0) {
                try {
                    $stmt->execute([$userId, $cleanId]);
                } catch (Throwable) {
                }
            }
        }
        unset($_SESSION['bakemate_favorite_recipes']);
    }

    public function toggleFavoriteRecipe(?int $userId, int $recipeId): array
    {
        if ($recipeId <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã công thức không hợp lệ.'];
        }
        $chk = $this->db->prepare('SELECT id, slug, title FROM recipes WHERE id = ? AND is_published = 1 LIMIT 1');
        $chk->execute([$recipeId]);
        $rec = $chk->fetch();
        if (!$rec) {
            return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy công thức đang hiển thị.'];
        }

        $ids = $this->getFavoriteRecipeIds($userId);
        $added = !in_array($recipeId, $ids, true);

        if ($userId !== null && $userId > 0) {
            if (!$this->tableExists('recipe_favorites')) {
                return ['ok' => false, 'code' => 503, 'message' => 'Bảng lưu công thức yêu thích chưa được khởi tạo.'];
            }
            if ($added) {
                $this->db->prepare($this->insertIgnoreVerb() . ' recipe_favorites (user_id, recipe_id) VALUES (?, ?)')->execute([$userId, $recipeId]);
            } else {
                $this->db->prepare('DELETE FROM recipe_favorites WHERE user_id = ? AND recipe_id = ?')->execute([$userId, $recipeId]);
            }
        } else {
            if ($added) {
                array_unshift($ids, $recipeId);
            } else {
                $ids = array_values(array_filter($ids, static fn(int $id): bool => $id !== $recipeId));
            }
            $_SESSION['bakemate_favorite_recipes'] = array_values(array_unique($ids));
        }

        $nextIds = $this->getFavoriteRecipeIds($userId);
        return [
            'ok' => true,
            'code' => 200,
            'added' => $added,
            'recipe_id' => $recipeId,
            'slug' => (string) $rec['slug'],
            'count' => count($nextIds),
            'ids' => $nextIds,
            'message' => $added
                ? 'Đã lưu "' . $rec['title'] . '" vào công thức yêu thích!'
                : 'Đã bỏ "' . $rec['title'] . '" khỏi công thức yêu thích.',
        ];
    }

    public function getFavoriteRecipes(?int $userId): array
    {
        $ids = $this->getFavoriteRecipeIds($userId);
        if (empty($ids)) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT * FROM recipes WHERE id IN ({$ph}) AND is_published = 1");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int) $row['id']] = $row;
        }
        $ordered = [];
        foreach ($ids as $rid) {
            if (isset($indexed[$rid])) {
                $ordered[] = $indexed[$rid];
            }
        }
        return $ordered;
    }

    public function getRecipeReviews(int $recipeId): array
    {
        if ($recipeId <= 0 || !$this->tableExists('recipe_reviews')) {
            return [];
        }
        $stmt = $this->db->prepare("SELECT * FROM recipe_reviews WHERE recipe_id = ? AND status = 'approved' ORDER BY id DESC");
        $stmt->execute([$recipeId]);
        return $stmt->fetchAll();
    }

    private function normalizeHalfStarRating(float $rating): float
    {
        $clamped = max(0.5, min(5.0, $rating));
        return round($clamped * 2) / 2;
    }

    private function recalculateRecipeRating(int $recipeId, bool $lockRead = false): void
    {
        $stmt = $this->db->prepare(
            "SELECT AVG(rating) FROM recipe_reviews WHERE recipe_id = ? AND status = 'approved'"
            . $this->forUpdateSuffix($lockRead)
        );
        $stmt->execute([$recipeId]);
        $avg = $stmt->fetchColumn();
        if ($avg !== false && $avg !== null) {
            $this->db->prepare('UPDATE recipes SET rating_avg = ? WHERE id = ?')->execute([round((float) $avg, 2), $recipeId]);
        }
    }

    public function addRecipeReview(int $recipeId, ?int $userId, string $reviewerName, float $rating, string $comment, ?string $imagePath = null): array
    {
        if ($recipeId <= 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã công thức không hợp lệ.'];
        }
        if (!$this->tableExists('recipe_reviews')) {
            return ['ok' => false, 'code' => 503, 'message' => 'Bảng đánh giá công thức chưa được khởi tạo.'];
        }
        $cleanRating = $this->normalizeHalfStarRating($rating);
        $cleanName = mb_substr(trim($reviewerName), 0, 120, 'UTF-8');
        $cleanComment = mb_substr(trim($comment), 0, 1000, 'UTF-8');

        $this->db->beginTransaction();
        try {
            $rStmt = $this->db->prepare('SELECT id, is_published FROM recipes WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $rStmt->execute([$recipeId]);
            $rec = $rStmt->fetch();
            if (!$rec) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Công thức không tồn tại.'];
            }
            if (empty($rec['is_published'])) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 403, 'message' => 'Công thức hiện đang tạm ẩn và không thể nhận đánh giá.'];
            }

            $ins = $this->db->prepare(
                'INSERT INTO recipe_reviews (recipe_id, user_id, reviewer_name, rating, comment, image_path, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$recipeId, $userId, $cleanName, $cleanRating, $cleanComment, $imagePath, 'approved']);
            $id = (int) $this->db->lastInsertId();

            $this->recalculateRecipeRating($recipeId, true);

            $rowStmt = $this->db->prepare('SELECT * FROM recipe_reviews WHERE id = ? LIMIT 1');
            $rowStmt->execute([$id]);
            $review = $rowStmt->fetch() ?: [];

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        if (session_status() === PHP_SESSION_ACTIVE && $id > 0) {
            $_SESSION['bakemate_my_recipe_reviews'][] = $id;
        }
        return [
            'ok' => true,
            'code' => 200,
            'review' => $review,
            'message' => 'Cảm ơn bạn đã chia sẻ đánh giá công thức cùng BakeMate!',
        ];
    }

    public function updateRecipeReview(int $reviewId, ?int $userId, float $rating, string $comment): array
    {
        if ($reviewId <= 0 || !$this->tableExists('recipe_reviews')) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã đánh giá công thức không hợp lệ.'];
        }
        $cleanRating = $this->normalizeHalfStarRating($rating);
        $cleanComment = mb_substr(trim($comment), 0, 1000, 'UTF-8');

        $this->db->beginTransaction();
        try {
            $lookup = $this->db->prepare('SELECT recipe_id FROM recipe_reviews WHERE id = ? LIMIT 1');
            $lookup->execute([$reviewId]);
            $recipeId = $lookup->fetchColumn();
            if ($recipeId === false) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá công thức.'];
            }

            $this->db->prepare('SELECT id FROM recipes WHERE id = ?' . $this->forUpdateSuffix())->execute([(int) $recipeId]);
            $stmt = $this->db->prepare('SELECT * FROM recipe_reviews WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $stmt->execute([$reviewId]);
            $existing = $stmt->fetch();
            if (!$existing) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá công thức.'];
            }

            $sessionOwned = session_status() === PHP_SESSION_ACTIVE && in_array($reviewId, array_map('intval', (array) ($_SESSION['bakemate_my_recipe_reviews'] ?? [])), true);
            $userOwned = $userId !== null && (int) ($existing['user_id'] ?? 0) === $userId;
            if (!$userOwned && !$sessionOwned) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 403, 'message' => 'Bạn chỉ có thể chỉnh sửa đánh giá công thức của chính mình.'];
            }

            $this->db->prepare('UPDATE recipe_reviews SET rating = ?, comment = ? WHERE id = ?')->execute([$cleanRating, $cleanComment, $reviewId]);
            $this->recalculateRecipeRating((int) $existing['recipe_id'], true);
            $this->db->commit();
            return ['ok' => true, 'code' => 200, 'message' => 'Đã cập nhật đánh giá công thức của bạn.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteRecipeReview(int $reviewId, ?int $userId): array
    {
        if ($reviewId <= 0 || !$this->tableExists('recipe_reviews')) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã đánh giá công thức không hợp lệ.'];
        }
        $this->db->beginTransaction();
        try {
            $lookup = $this->db->prepare('SELECT recipe_id FROM recipe_reviews WHERE id = ? LIMIT 1');
            $lookup->execute([$reviewId]);
            $recipeId = $lookup->fetchColumn();
            if ($recipeId === false) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá công thức.'];
            }

            $this->db->prepare('SELECT id FROM recipes WHERE id = ?' . $this->forUpdateSuffix())->execute([(int) $recipeId]);
            $stmt = $this->db->prepare('SELECT * FROM recipe_reviews WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $stmt->execute([$reviewId]);
            $existing = $stmt->fetch();
            if (!$existing) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy đánh giá công thức.'];
            }

            $sessionOwned = session_status() === PHP_SESSION_ACTIVE && in_array($reviewId, array_map('intval', (array) ($_SESSION['bakemate_my_recipe_reviews'] ?? [])), true);
            $userOwned = $userId !== null && (int) ($existing['user_id'] ?? 0) === $userId;
            if (!$userOwned && !$sessionOwned) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 403, 'message' => 'Bạn chỉ có thể xóa đánh giá công thức của chính mình.'];
            }

            $this->db->prepare('DELETE FROM recipe_reviews WHERE id = ?')->execute([$reviewId]);
            $this->recalculateRecipeRating((int) $existing['recipe_id'], true);
            $this->db->commit();
            return ['ok' => true, 'code' => 200, 'message' => 'Đã xóa đánh giá công thức thành công.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getUserPantryKeys(?int $userId, int $recipeId): array
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->db->prepare('SELECT ingredient_key FROM user_pantry WHERE user_id = ? AND recipe_id = ?');
            $stmt->execute([$userId, $recipeId]);
            return array_column($stmt->fetchAll(), 'ingredient_key');
        }
        $sess = $_SESSION['bakemate_pantry'] ?? [];
        return is_array($sess[$recipeId] ?? null) ? $sess[$recipeId] : [];
    }

    public function setPantryItem(?int $userId, int $recipeId, string $ingredientKey, bool $owned): void
    {
        $cleanKey = substr(trim($ingredientKey), 0, 120);
        if ($userId !== null && $userId > 0) {
            if ($owned) {
                $stmt = $this->db->prepare($this->insertIgnoreVerb() . ' user_pantry (user_id, recipe_id, ingredient_key) VALUES (?, ?, ?)');
                $stmt->execute([$userId, $recipeId, $cleanKey]);
            } else {
                $stmt = $this->db->prepare('DELETE FROM user_pantry WHERE user_id = ? AND recipe_id = ? AND ingredient_key = ?');
                $stmt->execute([$userId, $recipeId, $cleanKey]);
            }
            return;
        }
        $sess = $_SESSION['bakemate_pantry'] ?? [];
        $cur = is_array($sess[$recipeId] ?? null) ? $sess[$recipeId] : [];
        if ($owned) {
            if (!in_array($cleanKey, $cur, true)) {
                $cur[] = $cleanKey;
            }
        } else {
            $cur = array_values(array_filter($cur, static fn(string $k): bool => $k !== $cleanKey));
        }
        $sess[$recipeId] = $cur;
        $_SESSION['bakemate_pantry'] = $sess;
    }

    public function getAdminRecipesWithLinkHealth(): array
    {
        $recipes = $this->getAllRecipes([], true);
        if (empty($recipes)) {
            return [];
        }

        $prodMap = [];
        foreach ($this->db->query('SELECT id, name, is_hidden, stock_status FROM products')->fetchAll() as $pr) {
            $prodMap[(int) $pr['id']] = $pr;
        }
        $varStockMap = [];
        foreach ($this->db->query('SELECT product_id, option_index, stock_qty FROM product_variants')->fetchAll() as $vr) {
            $varStockMap[(int) $vr['product_id']][(int) $vr['option_index']] = (int) $vr['stock_qty'];
        }

        $ingByRec = [];
        foreach ($this->db->query('SELECT * FROM recipe_ingredients ORDER BY recipe_id ASC, sort_order ASC')->fetchAll() as $ing) {
            $ingByRec[(int) $ing['recipe_id']][] = $ing;
        }
        $toolByRec = [];
        foreach ($this->db->query('SELECT * FROM recipe_tools ORDER BY recipe_id ASC, sort_order ASC')->fetchAll() as $tl) {
            $toolByRec[(int) $tl['recipe_id']][] = $tl;
        }
        $stepCountMap = [];
        foreach ($this->db->query('SELECT recipe_id, COUNT(*) AS cnt FROM recipe_steps GROUP BY recipe_id')->fetchAll() as $sc) {
            $stepCountMap[(int) $sc['recipe_id']] = (int) $sc['cnt'];
        }

        foreach ($recipes as &$rc) {
            $rid = (int) $rc['id'];
            $ings = $ingByRec[$rid] ?? [];
            $tls = $toolByRec[$rid] ?? [];
            $warnings = [];
            $linkedCount = 0;

            if (empty($ings)) {
                $warnings[] = 'Chưa khai báo nguyên liệu cho công thức.';
            }

            foreach ($ings as $ing) {
                $ingName = (string) $ing['name'];
                if ((float) ($ing['base_amount'] ?? 0) <= 0 || trim((string) ($ing['unit'] ?? '')) === '') {
                    $warnings[] = "Nguyên liệu \"{$ingName}\" có định lượng hoặc đơn vị chưa hợp lệ.";
                }
                $pid = !empty($ing['product_id']) ? (int) $ing['product_id'] : 0;
                $opt = (int) ($ing['variant_option_index'] ?? 0);
                if ($pid <= 0) {
                    $warnings[] = "Nguyên liệu \"{$ingName}\" chưa liên kết sản phẩm.";
                    continue;
                }
                $linkedCount++;
                $prod = $prodMap[$pid] ?? null;
                if (!$prod || !empty($prod['is_hidden'])) {
                    $warnings[] = "Sản phẩm liên kết cho \"{$ingName}\" đang bị ẩn hoặc không tồn tại.";
                } elseif ((string) $prod['stock_status'] !== 'in_stock' || (($varStockMap[$pid][$opt] ?? 0) <= 0)) {
                    $warnings[] = "Sản phẩm liên kết cho \"{$ingName}\" hiện hết hàng.";
                }
            }

            foreach ($tls as $tl) {
                $tlName = (string) $tl['name'];
                $pid = !empty($tl['product_id']) ? (int) $tl['product_id'] : 0;
                $opt = (int) ($tl['variant_option_index'] ?? 0);
                if ($pid > 0) {
                    $prod = $prodMap[$pid] ?? null;
                    if (!$prod || !empty($prod['is_hidden'])) {
                        $warnings[] = "Dụng cụ \"{$tlName}\" có sản phẩm liên kết đang bị ẩn.";
                    } elseif ((string) $prod['stock_status'] !== 'in_stock' || (($varStockMap[$pid][$opt] ?? 0) <= 0)) {
                        $warnings[] = "Dụng cụ \"{$tlName}\" hiện hết hàng.";
                    }
                }
            }

            $rc['ingredients_count'] = count($ings);
            $rc['linked_ingredients_count'] = $linkedCount;
            $rc['tools_count'] = count($tls);
            $rc['steps_count'] = $stepCountMap[$rid] ?? 0;
            $rc['link_warnings'] = $warnings;
            $rc['prep_minutes'] = isset($rc['prep_minutes']) ? (int) $rc['prep_minutes'] : max(0, $this->extractTotalMinutes((string) ($rc['time_label'] ?? ''), (int) ($rc['bake_minutes'] ?? 30)) - (int) ($rc['bake_minutes'] ?? 30));
        }
        unset($rc);

        return $recipes;
    }

    public function getRecipeForAdminEdit(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM recipes WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $recipe = $stmt->fetch();
        if (!$recipe) {
            return null;
        }

        $stepsStmt = $this->db->prepare('SELECT instruction FROM recipe_steps WHERE recipe_id = ? ORDER BY step_order ASC');
        $stepsStmt->execute([$id]);
        $recipe['steps'] = array_column($stepsStmt->fetchAll(), 'instruction');

        $tipsStmt = $this->db->prepare('SELECT tip_text FROM recipe_tips WHERE recipe_id = ? ORDER BY tip_order ASC');
        $tipsStmt->execute([$id]);
        $recipe['tips'] = array_column($tipsStmt->fetchAll(), 'tip_text');

        $ingStmt = $this->db->prepare('SELECT * FROM recipe_ingredients WHERE recipe_id = ? ORDER BY sort_order ASC');
        $ingStmt->execute([$id]);
        $recipe['ingredients'] = $ingStmt->fetchAll();

        $toolStmt = $this->db->prepare('SELECT * FROM recipe_tools WHERE recipe_id = ? ORDER BY sort_order ASC');
        $toolStmt->execute([$id]);
        $recipe['tools'] = $toolStmt->fetchAll();

        $recipe['prep_minutes'] = isset($recipe['prep_minutes'])
            ? (int) $recipe['prep_minutes']
            : max(0, $this->extractTotalMinutes((string) ($recipe['time_label'] ?? ''), (int) ($recipe['bake_minutes'] ?? 30)) - (int) ($recipe['bake_minutes'] ?? 30));

        return $recipe;
    }

    public function saveAdminRecipe(array $data): array
    {
        $id = (int) ($data['id'] ?? 0);
        $title = trim((string) ($data['title'] ?? ''));
        $servings = (int) ($data['default_servings'] ?? 4);
        new RecipeEntity($id, $title, $servings);

        $subtitle = trim((string) ($data['subtitle'] ?? ''));
        $category = trim((string) ($data['category'] ?? 'Bánh ngọt')) ?: 'Bánh ngọt';
        $difficulty = trim((string) ($data['difficulty'] ?? 'Dễ')) ?: 'Dễ';
        $prepMinutes = max(0, (int) ($data['prep_minutes'] ?? 15));
        $bakeMinutes = max(1, (int) ($data['bake_minutes'] ?? 30));
        $totalMins = $prepMinutes + $bakeMinutes;
        $timeLabel = trim((string) ($data['time_label'] ?? ''));
        if ($timeLabel === '') {
            $timeLabel = $totalMins . ' phút';
        }
        $servingsUnit = trim((string) ($data['servings_unit'] ?? 'khẩu phần')) ?: 'khẩu phần';
        $yieldLabel = trim((string) ($data['yield_label'] ?? ($servings . ' ' . $servingsUnit)));
        $author = trim((string) ($data['author'] ?? 'BakeMate Studio')) ?: 'BakeMate Studio';
        $imagePath = trim((string) ($data['image_path'] ?? 'images/about-baking.jpg')) ?: 'images/about-baking.jpg';
        $isPublished = Model::parseBoolFlag($data['is_published'] ?? false, false) ? 1 : 0;
        $tagsJson = json_encode([$category], JSON_UNESCAPED_UNICODE);

        // Steps: hỗ trợ mảng `steps` hoặc chuỗi `steps_text`
        $steps = [];
        if (isset($data['steps']) && is_array($data['steps'])) {
            foreach ($data['steps'] as $st) {
                $clean = trim((string) $st);
                if ($clean !== '') {
                    $steps[] = $clean;
                }
            }
        } else {
            $steps = array_values(array_filter(array_map('trim', explode("\n", (string) ($data['steps_text'] ?? '')))));
        }

        // Tips: hỗ trợ mảng `tips` hoặc chuỗi `tips_text`
        $tips = [];
        if (isset($data['tips']) && is_array($data['tips'])) {
            foreach ($data['tips'] as $tp) {
                $clean = trim((string) $tp);
                if ($clean !== '') {
                    $tips[] = $clean;
                }
            }
        } elseif (isset($data['tips_text'])) {
            $tips = array_values(array_filter(array_map('trim', explode("\n", (string) $data['tips_text']))));
        }

        // Ingredients
        $hasIngredientsPayload = array_key_exists('ingredients', $data) && is_array($data['ingredients']);
        $cleanIngredients = [];
        if ($hasIngredientsPayload) {
            foreach ($data['ingredients'] as $ing) {
                if (!is_array($ing)) {
                    continue;
                }
                $ingName = trim((string) ($ing['name'] ?? ''));
                $baseAmt = (float) ($ing['base_amount'] ?? 0);
                $unit = trim((string) ($ing['unit'] ?? ''));
                if ($ingName === '' && $baseAmt <= 0) {
                    continue;
                }
                if ($ingName === '' || $baseAmt <= 0 || $unit === '') {
                    throw new InvalidArgumentException('Mỗi nguyên liệu phải có tên, định lượng > 0 và đơn vị hợp lệ.');
                }
                $prodId = !empty($ing['product_id']) ? (int) $ing['product_id'] : null;
                $optIdx = max(0, (int) ($ing['variant_option_index'] ?? 0));
                $pkgAmt = (float) ($ing['package_amount'] ?? 0);
                if ($prodId !== null && $pkgAmt <= 0) {
                    $vStmt = $this->db->prepare('SELECT unit_amount FROM product_variants WHERE product_id = ? AND option_index = ? LIMIT 1');
                    $vStmt->execute([$prodId, $optIdx]);
                    $pkgAmt = (float) ($vStmt->fetchColumn() ?: 0);
                }
                $cleanIngredients[] = [
                    'id' => (int) ($ing['id'] ?? 0),
                    'name' => mb_substr($ingName, 0, 180, 'UTF-8'),
                    'base_amount' => round($baseAmt, 2),
                    'unit' => mb_substr($unit, 0, 40, 'UTF-8'),
                    'product_id' => $prodId,
                    'variant_option_index' => $optIdx,
                    'package_amount' => round(max(0.0, $pkgAmt), 2),
                    'note' => trim((string) ($ing['note'] ?? '')) ?: ($prodId === null ? 'Chưa liên kết sản phẩm' : null),
                ];
            }
        }

        // Tools
        $hasToolsPayload = array_key_exists('tools', $data) && is_array($data['tools']);
        $cleanTools = [];
        if ($hasToolsPayload) {
            foreach ($data['tools'] as $tl) {
                if (!is_array($tl)) {
                    continue;
                }
                $tlName = trim((string) ($tl['name'] ?? ''));
                if ($tlName === '') {
                    continue;
                }
                $prodId = !empty($tl['product_id']) ? (int) $tl['product_id'] : null;
                $optIdx = max(0, (int) ($tl['variant_option_index'] ?? 0));
                $qty = max(1, (int) ($tl['quantity'] ?? 1));
                $cleanTools[] = [
                    'name' => mb_substr($tlName, 0, 180, 'UTF-8'),
                    'product_id' => $prodId,
                    'variant_option_index' => $optIdx,
                    'quantity' => $qty,
                    'description' => trim((string) ($tl['description'] ?? '')) ?: null,
                ];
            }
        }

        $hasPrepCol = $this->columnExists('recipes', 'prep_minutes');
        $hasToolQtyCol = $this->columnExists('recipe_tools', 'quantity');
        if (!$hasToolQtyCol) {
            foreach ($cleanTools as $tool) {
                if ($tool['product_id'] === null || $tool['quantity'] !== 1) {
                    throw new InvalidArgumentException('Schema hiện tại chỉ hỗ trợ dụng cụ đã liên kết với số lượng 1.');
                }
            }
        }

        $this->db->beginTransaction();
        try {
            if ($id > 0) {
                $existingRecipe = $this->db->prepare('SELECT category, tags_json FROM recipes WHERE id = ?' . $this->forUpdateSuffix());
                $existingRecipe->execute([$id]);
                $existing = $existingRecipe->fetch();
                if (!$existing) {
                    throw new InvalidArgumentException('Không tìm thấy công thức cần chỉnh sửa.');
                }
                $existingTags = json_decode((string) $existing['tags_json'], true);
                if (is_array($existingTags)) {
                    $tags = array_filter($existingTags, static fn($tag): bool => $tag !== $existing['category']);
                    $tagsJson = json_encode(array_values(array_unique([$category, ...$tags])), JSON_UNESCAPED_UNICODE);
                }
                if ($hasPrepCol) {
                    $this->db->prepare(
                        'UPDATE recipes SET title = ?, subtitle = ?, category = ?, tags_json = ?, bake_minutes = ?, prep_minutes = ?, time_label = ?,
                         difficulty = ?, default_servings = ?, servings_unit = ?, yield_label = ?, image_path = ?, author = ?, is_published = ? WHERE id = ?'
                    )->execute([$title, $subtitle, $category, $tagsJson, $bakeMinutes, $prepMinutes, $timeLabel, $difficulty, $servings, $servingsUnit, $yieldLabel, $imagePath, $author, $isPublished, $id]);
                } else {
                    $this->db->prepare(
                        'UPDATE recipes SET title = ?, subtitle = ?, category = ?, tags_json = ?, bake_minutes = ?, time_label = ?,
                         difficulty = ?, default_servings = ?, servings_unit = ?, yield_label = ?, image_path = ?, author = ?, is_published = ? WHERE id = ?'
                    )->execute([$title, $subtitle, $category, $tagsJson, $bakeMinutes, $timeLabel, $difficulty, $servings, $servingsUnit, $yieldLabel, $imagePath, $author, $isPublished, $id]);
                }

                if (array_key_exists('steps', $data) || array_key_exists('steps_text', $data)) {
                    $this->db->prepare('DELETE FROM recipe_steps WHERE recipe_id = ?')->execute([$id]);
                    $sStmt = $this->db->prepare('INSERT INTO recipe_steps (recipe_id, step_order, instruction) VALUES (?, ?, ?)');
                    foreach ($steps as $idx => $st) {
                        $sStmt->execute([$id, $idx + 1, $st]);
                    }
                }
                if (array_key_exists('tips', $data) || array_key_exists('tips_text', $data)) {
                    $this->db->prepare('DELETE FROM recipe_tips WHERE recipe_id = ?')->execute([$id]);
                    $tStmt = $this->db->prepare('INSERT INTO recipe_tips (recipe_id, tip_order, tip_text) VALUES (?, ?, ?)');
                    foreach ($tips as $idx => $tp) {
                        $tStmt->execute([$id, $idx + 1, $tp]);
                    }
                }
            } else {
                $slug = 'recipe-' . preg_replace('/[^a-z0-9]+/', '-', ProductModel::normalizeSearch($title)) . '-' . time() . '-' . bin2hex(random_bytes(3));
                $code = 'RECIPE NO. ' . str_pad((string) random_int(10, 99), 2, '0', STR_PAD_LEFT);
                if ($hasPrepCol) {
                    $this->db->prepare(
                        'INSERT INTO recipes (slug, code, title, subtitle, category, tags_json, bake_minutes, prep_minutes, time_label, difficulty, default_servings, servings_unit, yield_label, image_path, author, is_published)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([trim($slug, '-'), $code, $title, $subtitle, $category, $tagsJson, $bakeMinutes, $prepMinutes, $timeLabel, $difficulty, $servings, $servingsUnit, $yieldLabel, $imagePath, $author, $isPublished]);
                } else {
                    $this->db->prepare(
                        'INSERT INTO recipes (slug, code, title, subtitle, category, tags_json, bake_minutes, time_label, difficulty, default_servings, servings_unit, yield_label, image_path, author, is_published)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([trim($slug, '-'), $code, $title, $subtitle, $category, $tagsJson, $bakeMinutes, $timeLabel, $difficulty, $servings, $servingsUnit, $yieldLabel, $imagePath, $author, $isPublished]);
                }
                $id = (int) $this->db->lastInsertId();

                $sStmt = $this->db->prepare('INSERT INTO recipe_steps (recipe_id, step_order, instruction) VALUES (?, ?, ?)');
                foreach ($steps as $idx => $st) {
                    $sStmt->execute([$id, $idx + 1, $st]);
                }
                $tStmt = $this->db->prepare('INSERT INTO recipe_tips (recipe_id, tip_order, tip_text) VALUES (?, ?, ?)');
                foreach ($tips as $idx => $tp) {
                    $tStmt->execute([$id, $idx + 1, $tp]);
                }
            }

            if ($hasIngredientsPayload) {
                $ingredientIds = $this->db->prepare('SELECT id FROM recipe_ingredients WHERE recipe_id = ?');
                $ingredientIds->execute([$id]);
                $remaining = array_fill_keys($ingredientIds->fetchAll(PDO::FETCH_COLUMN), true);
                $ingIns = $this->db->prepare(
                    'INSERT INTO recipe_ingredients (sort_order, name, base_amount, unit, product_id, variant_option_index, package_amount, note, recipe_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ingUpdate = $this->db->prepare(
                    'UPDATE recipe_ingredients SET sort_order = ?, name = ?, base_amount = ?, unit = ?,
                    product_id = ?, variant_option_index = ?, package_amount = ?, note = ? WHERE recipe_id = ? AND id = ?'
                );
                foreach ($cleanIngredients as $idx => $ci) {
                    $fields = [
                        $idx + 1,
                        $ci['name'],
                        $ci['base_amount'],
                        $ci['unit'],
                        $ci['product_id'],
                        $ci['variant_option_index'],
                        $ci['package_amount'],
                        $ci['note'],
                        $id,
                    ];
                    if ($ci['id'] === 0) {
                        $ingIns->execute($fields);
                    } elseif (isset($remaining[$ci['id']])) {
                        $ingUpdate->execute([...$fields, $ci['id']]);
                        unset($remaining[$ci['id']]);
                    } else {
                        throw new InvalidArgumentException('Nguyên liệu đã thay đổi. Hãy tải lại công thức và lưu lại.');
                    }
                }
                $deleteIngredient = $this->db->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ? AND id = ?');
                foreach (array_keys($remaining) as $ingredientId) {
                    $deleteIngredient->execute([$id, $ingredientId]);
                }
            }

            if ($hasToolsPayload) {
                $this->db->prepare('DELETE FROM recipe_tools WHERE recipe_id = ?')->execute([$id]);
                foreach ($cleanTools as $idx => $ct) {
                    if ($hasToolQtyCol) {
                        $this->db->prepare(
                            'INSERT INTO recipe_tools (recipe_id, sort_order, name, product_id, quantity, variant_option_index, description)
                             VALUES (?, ?, ?, ?, ?, ?, ?)'
                        )->execute([$id, $idx + 1, $ct['name'], $ct['product_id'], $ct['quantity'], $ct['variant_option_index'], $ct['description']]);
                    } else {
                        $this->db->prepare(
                            'INSERT INTO recipe_tools (recipe_id, sort_order, name, product_id, variant_option_index, description)
                             VALUES (?, ?, ?, ?, ?, ?)'
                        )->execute([$id, $idx + 1, $ct['name'], $ct['product_id'], $ct['variant_option_index'], $ct['description']]);
                    }
                }
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
        return ['ok' => true, 'id' => $id, 'message' => 'Đã lưu công thức thành công!'];
    }

    public function toggleRecipeVisibility(int $id): array
    {
        $stmt = $this->db->prepare('SELECT is_published FROM recipes WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'message' => 'Không tìm thấy công thức.'];
        }
        $next = !empty($row['is_published']) ? 0 : 1;
        $this->db->prepare('UPDATE recipes SET is_published = ? WHERE id = ?')->execute([$next, $id]);
        return [
            'ok' => true,
            'is_published' => (bool) $next,
            'message' => $next ? 'Đã hiển thị công thức trên cửa hàng.' : 'Đã ẩn công thức khỏi cửa hàng.',
        ];
    }

    public function deleteRecipe(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM recipes WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Nạp danh sách công thức đang hiển thị (is_published = 1) kèm định lượng nguyên liệu,
     * dụng cụ, các bước thực hiện và mẹo cho AI Chatbot tư vấn theo khẩu phần & tồn kho thực.
     */
    public function getChatbotRecipeCatalog(): array
    {
        $recipes = $this->db->query('SELECT * FROM recipes WHERE is_published = 1 ORDER BY id ASC')->fetchAll();
        if (empty($recipes)) {
            return [];
        }

        $pubIds = [];
        foreach ($recipes as $rec) {
            $pubIds[(int) $rec['id']] = true;
        }

        $ingsByRec = [];
        if ($this->tableExists('recipe_ingredients')) {
            foreach ($this->db->query('SELECT * FROM recipe_ingredients ORDER BY recipe_id ASC, sort_order ASC')->fetchAll() as $ing) {
                $rid = (int) ($ing['recipe_id'] ?? 0);
                if (!isset($pubIds[$rid])) {
                    continue;
                }
                $ingsByRec[$rid][] = [
                    'name' => (string) ($ing['name'] ?? ''),
                    'base_amount' => (float) ($ing['base_amount'] ?? 0),
                    'unit' => (string) ($ing['unit'] ?? ''),
                    'product_id' => !empty($ing['product_id']) ? (int) $ing['product_id'] : null,
                    'variant_option_index' => (int) ($ing['variant_option_index'] ?? 0),
                    'package_amount' => (float) ($ing['package_amount'] ?? 0),
                    'note' => (string) ($ing['note'] ?? ''),
                ];
            }
        }

        $toolsByRec = [];
        if ($this->tableExists('recipe_tools')) {
            foreach ($this->db->query('SELECT * FROM recipe_tools ORDER BY recipe_id ASC, sort_order ASC')->fetchAll() as $tl) {
                $rid = (int) ($tl['recipe_id'] ?? 0);
                if (!isset($pubIds[$rid])) {
                    continue;
                }
                $toolsByRec[$rid][] = [
                    'name' => (string) ($tl['name'] ?? ''),
                    'product_id' => !empty($tl['product_id']) ? (int) $tl['product_id'] : null,
                    'quantity' => max(1, (int) ($tl['quantity'] ?? 1)),
                    'variant_option_index' => (int) ($tl['variant_option_index'] ?? 0),
                    'description' => (string) ($tl['description'] ?? ''),
                ];
            }
        }

        $stepsByRec = [];
        if ($this->tableExists('recipe_steps')) {
            foreach ($this->db->query('SELECT recipe_id, instruction FROM recipe_steps ORDER BY recipe_id ASC, step_order ASC')->fetchAll() as $st) {
                $rid = (int) ($st['recipe_id'] ?? 0);
                if (isset($pubIds[$rid])) {
                    $stepsByRec[$rid][] = (string) ($st['instruction'] ?? '');
                }
            }
        }

        $tipsByRec = [];
        if ($this->tableExists('recipe_tips')) {
            foreach ($this->db->query('SELECT recipe_id, tip_text FROM recipe_tips ORDER BY recipe_id ASC, tip_order ASC')->fetchAll() as $tp) {
                $rid = (int) ($tp['recipe_id'] ?? 0);
                if (isset($pubIds[$rid])) {
                    $tipsByRec[$rid][] = (string) ($tp['tip_text'] ?? '');
                }
            }
        }

        $result = [];
        foreach ($recipes as $rec) {
            $rid = (int) $rec['id'];
            $tags = json_decode((string) ($rec['tags_json'] ?? '[]'), true);
            $result[] = [
                'id' => $rid,
                'slug' => (string) ($rec['slug'] ?? ''),
                'title' => (string) ($rec['title'] ?? ''),
                'subtitle' => (string) ($rec['subtitle'] ?? ''),
                'category' => (string) ($rec['category'] ?? ''),
                'tags' => is_array($tags) ? $tags : [],
                'time_label' => (string) ($rec['time_label'] ?? ''),
                'difficulty' => (string) ($rec['difficulty'] ?? ''),
                'default_servings' => max(1, (int) ($rec['default_servings'] ?? 1)),
                'servings_unit' => (string) ($rec['servings_unit'] ?? ''),
                'yield_label' => (string) ($rec['yield_label'] ?? ''),
                'ingredients' => $ingsByRec[$rid] ?? [],
                'tools' => $toolsByRec[$rid] ?? [],
                'steps' => $stepsByRec[$rid] ?? [],
                'tips' => $tipsByRec[$rid] ?? [],
                'url' => class_exists('App')
                    ? App::url('?c=recipe&a=detail&slug=' . urlencode((string) ($rec['slug'] ?? '')))
                    : ('index.php?c=recipe&a=detail&slug=' . urlencode((string) ($rec['slug'] ?? ''))),
            ];
        }

        return $result;
    }
}
