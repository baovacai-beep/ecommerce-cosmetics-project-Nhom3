<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Model.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'CodPayment.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'VietQrPayment.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'EWalletPayment.php';

/**
 * OrderModel
 * Quản lý giỏ hàng (Session Guest + DB Customer + merge khi đăng nhập),
 * cộng dồn 2 voucher (product + shipping), đặt hàng ACID trừ tồn kho biến thể,
 * kiểm tra hàng tươi lạnh (is_perishable) phía Server và lịch sử / hủy đơn.
 */
class OrderModel extends Model
{
    public const MAX_QTY = 99;

    private function normalizeGroup(?string $group): string
    {
        return trim((string) $group);
    }

    public function getRawCart(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->db->prepare(
                "SELECT product_id, option_index, quantity, COALESCE(recipe_group_id, '') AS recipe_group_id, is_selected
                 FROM cart_items WHERE user_id = ? ORDER BY id ASC"
            );
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        }
        $sess = $_SESSION['bakemate_cart'] ?? [];
        return is_array($sess) ? array_values($sess) : [];
    }

    private function saveGuestCart(array $items): void
    {
        $_SESSION['bakemate_cart'] = array_values($items);
    }

    public function mergeGuestCartToDb(int $userId): void
    {
        $guestItems = $_SESSION['bakemate_cart'] ?? [];
        if (!is_array($guestItems) || empty($guestItems)) {
            return;
        }
        foreach ($guestItems as $item) {
            $this->addItemToCart(
                $userId,
                (int) ($item['product_id'] ?? 0),
                (int) ($item['option_index'] ?? 0),
                (int) ($item['quantity'] ?? 1),
                (string) ($item['recipe_group_id'] ?? '')
            );
        }
        unset($_SESSION['bakemate_cart']);
    }

    private function getTotalCartQtyForVariant(?int $userId, int $productId, int $optionIndex, ?string $excludeGroup = null): int
    {
        $items = $this->getRawCart($userId);
        $sum = 0;
        foreach ($items as $it) {
            if ((int) ($it['product_id'] ?? 0) !== $productId || (int) ($it['option_index'] ?? 0) !== $optionIndex) {
                continue;
            }
            $itGroup = $this->normalizeGroup($it['recipe_group_id'] ?? '');
            if ($excludeGroup !== null && $itGroup === $excludeGroup) {
                continue;
            }
            $sum += max(0, (int) ($it['quantity'] ?? 0));
        }
        return $sum;
    }

    public function addItemToCart(?int $userId, int $productId, int $optionIndex = 0, int $quantity = 1, ?string $recipeGroupId = null): array
    {
        $qty = max(1, min(self::MAX_QTY, $quantity));
        $group = $this->normalizeGroup($recipeGroupId);

        // Kiểm tra sản phẩm & biến thể hợp lệ trong DB
        $stmt = $this->db->prepare(
            "SELECT p.id, p.name, p.stock_status, v.stock_qty, v.price
             FROM products p
             INNER JOIN product_variants v ON v.product_id = p.id
             WHERE p.id = ? AND v.option_index = ? AND p.is_hidden = 0 LIMIT 1"
        );
        $stmt->execute([$productId, $optionIndex]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'message' => 'Sản phẩm hoặc quy cách đóng gói không tồn tại.'];
        }
        $stockQty = (int) $row['stock_qty'];
        if ($row['stock_status'] === 'coming_soon' || $row['stock_status'] === 'out_of_stock' || $stockQty <= 0) {
            return ['ok' => false, 'message' => 'Sản phẩm hiện đang hết hàng hoặc sắp mở bán.'];
        }

        // Tổng tồn kho biến thể trên toàn bộ giỏ hàng (bao gồm mua lẻ + mọi combo công thức)
        $otherGroupsQty = $this->getTotalCartQtyForVariant($userId, $productId, $optionIndex, $group);
        $maxAllowedForGroup = min(self::MAX_QTY, max(0, $stockQty - $otherGroupsQty));
        if ($maxAllowedForGroup <= 0) {
            return [
                'ok' => false,
                'message' => 'Sản phẩm "' . $row['name'] . '" đã đạt tổng giới hạn tồn kho (' . $stockQty . ') trên toàn bộ giỏ hàng.',
            ];
        }

        if ($userId !== null && $userId > 0) {
            $curStmt = $this->db->prepare(
                "SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? AND option_index = ? AND COALESCE(recipe_group_id, '') = ? LIMIT 1"
            );
            $curStmt->execute([$userId, $productId, $optionIndex, $group]);
            $existing = $curStmt->fetch();
            if ($existing) {
                $curQty = (int) $existing['quantity'];
                $nextQty = min($maxAllowedForGroup, $curQty + $qty);
                if ($nextQty <= $curQty) {
                    return [
                        'ok' => false,
                        'message' => 'Sản phẩm "' . $row['name'] . '" đã đạt giới hạn tồn kho (' . $stockQty . ') trong giỏ hàng.',
                    ];
                }
                $this->db->prepare('UPDATE cart_items SET quantity = ?, is_selected = 1 WHERE id = ?')->execute([$nextQty, (int) $existing['id']]);
            } else {
                $insertQty = min($maxAllowedForGroup, $qty);
                $this->db->prepare(
                    'INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (?, ?, ?, ?, ?, 1)'
                )->execute([$userId, $productId, $optionIndex, $insertQty, $group]);
            }
        } else {
            $items = $this->getRawCart(null);
            $found = false;
            foreach ($items as &$it) {
                if ((int) $it['product_id'] === $productId && (int) $it['option_index'] === $optionIndex && $this->normalizeGroup($it['recipe_group_id'] ?? '') === $group) {
                    $curQty = (int) $it['quantity'];
                    $nextQty = min($maxAllowedForGroup, $curQty + $qty);
                    if ($nextQty <= $curQty) {
                        return [
                            'ok' => false,
                            'message' => 'Sản phẩm "' . $row['name'] . '" đã đạt giới hạn tồn kho (' . $stockQty . ') trong giỏ hàng.',
                        ];
                    }
                    $it['quantity'] = $nextQty;
                    $it['is_selected'] = 1;
                    $found = true;
                    break;
                }
            }
            unset($it);
            if (!$found) {
                $items[] = [
                    'product_id' => $productId,
                    'option_index' => $optionIndex,
                    'quantity' => min($maxAllowedForGroup, $qty),
                    'recipe_group_id' => $group,
                    'is_selected' => 1,
                ];
            }
            $this->saveGuestCart($items);
        }

        return ['ok' => true, 'message' => 'Đã thêm "' . $row['name'] . '" vào giỏ hàng!'];
    }

    public function updateQuantity(?int $userId, int $productId, int $optionIndex, ?string $recipeGroupId, int $newQty): array
    {
        $group = $this->normalizeGroup($recipeGroupId);
        if ($newQty <= 0) {
            return $this->removeItem($userId, $productId, $optionIndex, $group);
        }

        $vStmt = $this->db->prepare('SELECT stock_qty FROM product_variants WHERE product_id = ? AND option_index = ? LIMIT 1');
        $vStmt->execute([$productId, $optionIndex]);
        $stockQty = (int) ($vStmt->fetchColumn() ?: 0);
        if ($stockQty <= 0) {
            return ['ok' => false, 'message' => 'Sản phẩm đã hết tồn kho.'];
        }
        $otherGroupsQty = $this->getTotalCartQtyForVariant($userId, $productId, $optionIndex, $group);
        $maxForGroup = min(self::MAX_QTY, max(0, $stockQty - $otherGroupsQty));
        if ($maxForGroup <= 0) {
            return ['ok' => false, 'message' => "Tổng số lượng biến thể này trên toàn giỏ đã đạt tồn kho tối đa ({$stockQty})."];
        }
        $wasCapped = $newQty > $maxForGroup;
        $clamped = max(1, min($maxForGroup, $newQty));

        if ($userId !== null && $userId > 0) {
            $this->db->prepare(
                "UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ? AND option_index = ? AND COALESCE(recipe_group_id, '') = ?"
            )->execute([$clamped, $userId, $productId, $optionIndex, $group]);
        } else {
            $items = $this->getRawCart(null);
            foreach ($items as &$it) {
                if ((int) $it['product_id'] === $productId && (int) $it['option_index'] === $optionIndex && $this->normalizeGroup($it['recipe_group_id'] ?? '') === $group) {
                    $it['quantity'] = $clamped;
                    break;
                }
            }
            unset($it);
            $this->saveGuestCart($items);
        }

        $msg = $wasCapped
            ? "Đã điều chỉnh về mức tối đa còn lại theo tồn kho ({$clamped})."
            : 'Đã cập nhật số lượng.';
        return ['ok' => true, 'quantity' => $clamped, 'capped' => $wasCapped, 'message' => $msg];
    }

    public function removeItem(?int $userId, int $productId, int $optionIndex, ?string $recipeGroupId): array
    {
        $group = $this->normalizeGroup($recipeGroupId);
        if ($userId !== null && $userId > 0) {
            $this->db->prepare(
                "DELETE FROM cart_items WHERE user_id = ? AND product_id = ? AND option_index = ? AND COALESCE(recipe_group_id, '') = ?"
            )->execute([$userId, $productId, $optionIndex, $group]);
        } else {
            $items = array_values(array_filter(
                $this->getRawCart(null),
                fn(array $it): bool => !((int) $it['product_id'] === $productId && (int) $it['option_index'] === $optionIndex && $this->normalizeGroup($it['recipe_group_id'] ?? '') === $group)
            ));
            $this->saveGuestCart($items);
        }
        return ['ok' => true, 'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.'];
    }

    public function removeComboGroup(?int $userId, string $recipeGroupId): array
    {
        $group = $this->normalizeGroup($recipeGroupId);
        if ($group === '') {
            return ['ok' => false, 'message' => 'Nhóm công thức không hợp lệ.'];
        }
        if ($userId !== null && $userId > 0) {
            $this->db->prepare("DELETE FROM cart_items WHERE user_id = ? AND COALESCE(recipe_group_id, '') = ?")->execute([$userId, $group]);
        } else {
            $items = array_values(array_filter(
                $this->getRawCart(null),
                fn(array $it): bool => $this->normalizeGroup($it['recipe_group_id'] ?? '') !== $group
            ));
            $this->saveGuestCart($items);
        }
        return ['ok' => true, 'message' => 'Đã xóa toàn bộ combo công thức khỏi giỏ hàng.'];
    }

    public function removeSelectedItems(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $stmt = $this->db->prepare('DELETE FROM cart_items WHERE user_id = ? AND is_selected = 1');
            $stmt->execute([$userId]);
            $deleted = $stmt->rowCount();
        } else {
            $before = $this->getRawCart(null);
            $remaining = array_values(array_filter(
                $before,
                static fn(array $it): bool => isset($it['is_selected']) && (int) $it['is_selected'] === 0
            ));
            $deleted = count($before) - count($remaining);
            $this->saveGuestCart($remaining);
        }
        if ($deleted <= 0) {
            return ['ok' => false, 'message' => 'Chưa có sản phẩm nào được chọn để xóa.'];
        }
        return ['ok' => true, 'deleted' => $deleted, 'message' => "Đã xóa {$deleted} dòng sản phẩm đã chọn khỏi giỏ hàng."];
    }

    public function clearCart(?int $userId): array
    {
        if ($userId !== null && $userId > 0) {
            $this->db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$userId]);
        } else {
            $this->saveGuestCart([]);
        }
        unset($_SESSION['bakemate_coupons']);
        return ['ok' => true, 'message' => 'Đã làm trống toàn bộ giỏ hàng.'];
    }

    public function setGroupSelection(?int $userId, string $recipeGroupId, bool $selected): array
    {
        $group = $this->normalizeGroup($recipeGroupId);
        $val = $selected ? 1 : 0;
        if ($userId !== null && $userId > 0) {
            $this->db->prepare(
                "UPDATE cart_items SET is_selected = ? WHERE user_id = ? AND COALESCE(recipe_group_id, '') = ?"
            )->execute([$val, $userId, $group]);
        } else {
            $items = $this->getRawCart(null);
            foreach ($items as &$it) {
                if ($this->normalizeGroup($it['recipe_group_id'] ?? '') === $group) {
                    $it['is_selected'] = $val;
                }
            }
            unset($it);
            $this->saveGuestCart($items);
        }
        return ['ok' => true, 'message' => 'Đã cập nhật chọn nhóm sản phẩm.'];
    }

    public function getCartCrossSellProducts(?int $userId, int $limit = 4): array
    {
        $raw = $this->getRawCart($userId);
        $inCartIds = array_values(array_unique(array_filter(array_map(static fn(array $it): int => (int) ($it['product_id'] ?? 0), $raw), static fn(int $id): bool => $id > 0)));
        $params = [];
        $notInSql = '';
        if (!empty($inCartIds)) {
            $ph = implode(',', array_fill(0, count($inCartIds), '?'));
            $notInSql = " AND p.id NOT IN ({$ph})";
            $params = $inCartIds;
        }
        $sql = "
            SELECT p.id, p.name, p.packaging_label, p.stock_status, p.is_perishable, p.is_new,
                   c.name AS category_name,
                   v.price AS default_price, v.old_price AS default_old_price, v.short_label AS default_variant_label, v.stock_qty AS default_stock_qty,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            INNER JOIN product_variants v ON v.product_id = p.id AND v.option_index = 0
            WHERE p.is_hidden = 0 AND p.stock_status = 'in_stock' AND v.stock_qty > 0 {$notInSql}
            ORDER BY p.is_featured DESC, p.id ASC
            LIMIT " . max(1, min(8, $limit));
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['primary_image'] = (string) ($r['primary_image'] ?: 'images/logo.jpg');
        }
        unset($r);
        return $rows;
    }

    public function setSelection(?int $userId, array $targets, bool $selected): array
    {
        $val = $selected ? 1 : 0;
        if ($userId !== null && $userId > 0) {
            if ($targets === ['ALL']) {
                $this->db->prepare('UPDATE cart_items SET is_selected = ? WHERE user_id = ?')->execute([$val, $userId]);
            } else {
                $stmt = $this->db->prepare(
                    "UPDATE cart_items SET is_selected = ? WHERE user_id = ? AND product_id = ? AND option_index = ? AND COALESCE(recipe_group_id, '') = ?"
                );
                foreach ($targets as $t) {
                    $stmt->execute([$val, $userId, (int) ($t['product_id'] ?? 0), (int) ($t['option_index'] ?? 0), $this->normalizeGroup($t['recipe_group_id'] ?? '')]);
                }
            }
        } else {
            $items = $this->getRawCart(null);
            foreach ($items as &$it) {
                if ($targets === ['ALL']) {
                    $it['is_selected'] = $val;
                    continue;
                }
                foreach ($targets as $t) {
                    if ((int) $it['product_id'] === (int) ($t['product_id'] ?? 0)
                        && (int) $it['option_index'] === (int) ($t['option_index'] ?? 0)
                        && $this->normalizeGroup($it['recipe_group_id'] ?? '') === $this->normalizeGroup($t['recipe_group_id'] ?? '')) {
                        $it['is_selected'] = $val;
                    }
                }
            }
            unset($it);
            $this->saveGuestCart($items);
        }
        return ['ok' => true, 'message' => 'Đã cập nhật lựa chọn sản phẩm.'];
    }

    public function getAppliedCoupons(): array
    {
        $saved = $_SESSION['bakemate_coupons'] ?? ['product' => null, 'shipping' => null];
        return [
            'product' => !empty($saved['product']) ? (string) $saved['product'] : null,
            'shipping' => !empty($saved['shipping']) ? (string) $saved['shipping'] : null,
        ];
    }

    public function isFirstOrderCoupon(string $code): bool
    {
        return strtoupper(trim($code)) === 'CHAOBANMOI';
    }

    public function hasPriorNonCancelledOrder(?int $userId, ?string $email = null, ?string $phone = null): bool
    {
        $conds = [];
        $params = [];
        if ($userId !== null && $userId > 0) {
            $conds[] = 'user_id = ?';
            $params[] = $userId;
        }
        $cleanEmail = strtolower(trim((string) ($email ?? '')));
        if ($cleanEmail !== '' && filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            $conds[] = 'LOWER(customer_email) = ?';
            $params[] = $cleanEmail;
        }
        $cleanPhone = preg_replace('/[\s.-]/', '', trim((string) ($phone ?? ''))) ?? '';
        if ($cleanPhone !== '' && preg_match('/^(0[35789])[0-9]{8}$/', $cleanPhone)) {
            $conds[] = 'customer_phone = ?';
            $params[] = $cleanPhone;
        }
        if (empty($conds)) {
            return false;
        }
        $sql = "SELECT id FROM orders WHERE status <> 'cancelled' AND (" . implode(' OR ', $conds) . ') LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function applyCouponCode(string $rawCode, int $currentSubtotal, ?int $userId = null, ?string $email = null, ?string $phone = null): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return ['ok' => false, 'message' => 'Vui lòng nhập mã ưu đãi.'];
        }
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            'SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND used_count < usage_limit AND (expired_at IS NULL OR expired_at >= ?) LIMIT 1'
        );
        $stmt->execute([$code, $now]);
        $coupon = $stmt->fetch();
        if (!$coupon) {
            return ['ok' => false, 'message' => "Mã giảm giá \"{$code}\" không tồn tại hoặc đã hết hạn."];
        }
        if ($currentSubtotal < (int) $coupon['min_subtotal']) {
            return ['ok' => false, 'message' => 'Đơn hàng chưa đạt mức tối thiểu ' . App::formatCurrency((int) $coupon['min_subtotal']) . ' để áp dụng mã ' . $code . '.'];
        }
        if ($this->isFirstOrderCoupon($code) && $this->hasPriorNonCancelledOrder($userId, $email, $phone)) {
            return ['ok' => false, 'message' => 'Mã CHAOBANMOI chỉ áp dụng cho đơn hàng đầu tiên của khách hàng mới.'];
        }

        $cur = $this->getAppliedCoupons();
        $scope = $coupon['discount_scope'] === 'shipping' ? 'shipping' : 'product';
        $cur[$scope] = $code;
        $_SESSION['bakemate_coupons'] = $cur;
        $guestNote = ($this->isFirstOrderCoupon($code) && ($userId === null || $userId <= 0) && trim((string) $email) === '' && trim((string) $phone) === '')
            ? ' (Sẽ xác minh lại điều kiện đơn đầu tiên ở bước Thanh toán).'
            : '';
        return ['ok' => true, 'coupon' => $coupon, 'message' => "Đã áp dụng mã {$code}: {$coupon['description']}{$guestNote}"];
    }

    public function removeCoupon(string $scope): void
    {
        $cur = $this->getAppliedCoupons();
        if (in_array($scope, ['product', 'shipping'], true)) {
            $cur[$scope] = null;
        } else {
            $cur = ['product' => null, 'shipping' => null];
        }
        $_SESSION['bakemate_coupons'] = $cur;
    }

    public function calculateCouponsDiscount(
        int $subtotal,
        int $shippingFee,
        array $couponCodes,
        bool $lockRows = false,
        ?int $userId = null,
        ?string $email = null,
        ?string $phone = null
    ): array {
        $discountProduct = 0;
        $discountShipping = 0;
        $appliedDetails = [];
        $rejectedReasons = [];

        foreach (['product', 'shipping'] as $scope) {
            $code = $couponCodes[$scope] ?? null;
            if (!$code) {
                continue;
            }
            $couponSql = 'SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND used_count < usage_limit AND (expired_at IS NULL OR expired_at >= ?) LIMIT 1'
                . $this->forUpdateSuffix($lockRows);
            $stmt = $this->db->prepare($couponSql);
            $stmt->execute([$code, date('Y-m-d H:i:s')]);
            $c = $stmt->fetch();
            if (!$c) {
                $rejectedReasons[$scope] = "Mã ưu đãi \"{$code}\" không còn hiệu lực hoặc đã hết lượt sử dụng.";
                continue;
            }
            $actualScope = (($c['discount_scope'] ?? '') === 'shipping') ? 'shipping' : 'product';
            if ($actualScope !== $scope) {
                $expectedLabel = $scope === 'shipping' ? 'giảm phí vận chuyển' : 'giảm giá sản phẩm';
                $rejectedReasons[$scope] = "Mã ưu đãi \"{$code}\" đã thay đổi phạm vi áp dụng và không còn khớp loại {$expectedLabel}. Vui lòng gỡ mã và áp dụng lại.";
                continue;
            }
            if ($subtotal < (int) $c['min_subtotal']) {
                $rejectedReasons[$scope] = "Đơn hàng chưa đạt mức tối thiểu " . App::formatCurrency((int) $c['min_subtotal']) . " cho mã {$code}.";
                continue;
            }
            if ($this->isFirstOrderCoupon((string) $c['code']) && $this->hasPriorNonCancelledOrder($userId, $email, $phone)) {
                $rejectedReasons[$scope] = 'Mã CHAOBANMOI chỉ áp dụng cho đơn hàng đầu tiên của khách hàng mới.';
                continue;
            }
            if ($c['discount_scope'] === 'shipping') {
                $val = $c['discount_type'] === 'percent'
                    ? (int) floor($shippingFee * ((int) $c['discount_value'] / 100))
                    : (int) $c['discount_value'];
                $discountShipping = min($shippingFee, max(0, $val));
            } else {
                $val = $c['discount_type'] === 'percent'
                    ? (int) floor($subtotal * ((int) $c['discount_value'] / 100))
                    : (int) $c['discount_value'];
                $discountProduct = min($subtotal, max(0, $val));
            }
            $appliedDetails[$scope] = $c;
        }

        return [
            'discount_product' => $discountProduct,
            'discount_shipping' => $discountShipping,
            'details' => $appliedDetails,
            'rejected' => $rejectedReasons,
        ];
    }

    public function getCartSummary(?int $userId, bool $onlySelected = false, ?int $overrideShippingFee = null): array
    {
        $rawItems = $this->getRawCart($userId);
        $detailedItems = [];
        $totalCount = 0;
        $selectedCount = 0;
        $selectedSubtotal = 0;
        $allSubtotal = 0;
        $hasPerishable = false;

        // Lấy map tiêu đề công thức để hiển thị header khối Combo nét đứt
        $recipeTitles = [];
        $recRows = $this->db->query('SELECT slug, title, image_path FROM recipes')->fetchAll();
        foreach ($recRows as $r) {
            $recipeTitles[(string) $r['slug']] = $r;
        }

        foreach ($rawItems as $raw) {
            $pid = (int) ($raw['product_id'] ?? 0);
            $optIdx = (int) ($raw['option_index'] ?? 0);
            $qty = max(1, (int) ($raw['quantity'] ?? 1));
            $group = $this->normalizeGroup($raw['recipe_group_id'] ?? '');
            $isSelected = isset($raw['is_selected']) ? ((int) $raw['is_selected'] === 1) : true;

            if ($onlySelected && !$isSelected) {
                continue;
            }

            $stmt = $this->db->prepare(
                "SELECT p.id, p.name, p.is_perishable, p.stock_status, c.name AS category_name,
                        v.short_label, v.price, v.old_price, v.stock_qty,
                        (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image
                 FROM products p
                 INNER JOIN categories c ON c.id = p.category_id
                 INNER JOIN product_variants v ON v.product_id = p.id AND v.option_index = ?
                 WHERE p.id = ? AND p.is_hidden = 0 LIMIT 1"
            );
            $stmt->execute([$optIdx, $pid]);
            $row = $stmt->fetch();
            if (!$row) {
                continue;
            }

            $unitPrice = (int) $row['price'];
            $lineTotal = $unitPrice * $qty;
            $totalCount += $qty;
            $allSubtotal += $lineTotal;

            if ($isSelected) {
                $selectedCount += $qty;
                $selectedSubtotal += $lineTotal;
                if (!empty($row['is_perishable'])) {
                    $hasPerishable = true;
                }
            }

            $detailedItems[] = [
                'product_id' => $pid,
                'option_index' => $optIdx,
                'name' => (string) $row['name'],
                'category_name' => (string) $row['category_name'],
                'variant_label' => (string) $row['short_label'],
                'unit_price' => $unitPrice,
                'old_price' => (int) $row['old_price'],
                'quantity' => $qty,
                'stock_qty' => (int) $row['stock_qty'],
                'line_total' => $lineTotal,
                'is_perishable' => !empty($row['is_perishable']),
                'recipe_group_id' => $group,
                'recipe_meta' => $group !== '' ? ($recipeTitles[$group] ?? ['title' => 'Combo công thức ' . $group, 'image_path' => 'images/about-baking.jpg']) : null,
                'is_selected' => $isSelected,
                'image' => (string) ($row['primary_image'] ?: 'images/logo.jpg'),
            ];
        }

        // Nhóm các item theo retail vs từng recipe_group_id
        $retailItems = [];
        $comboGroups = [];
        foreach ($detailedItems as $it) {
            if ($it['recipe_group_id'] === '') {
                $retailItems[] = $it;
            } else {
                $gid = $it['recipe_group_id'];
                if (!isset($comboGroups[$gid])) {
                    $comboGroups[$gid] = [
                        'recipe_group_id' => $gid,
                        'title' => (string) ($it['recipe_meta']['title'] ?? $gid),
                        'image' => (string) ($it['recipe_meta']['image_path'] ?? 'images/about-baking.jpg'),
                        'items' => [],
                        'combo_total' => 0,
                    ];
                }
                $comboGroups[$gid]['items'][] = $it;
                $comboGroups[$gid]['combo_total'] += $it['line_total'];
            }
        }
        foreach ($comboGroups as &$cg) {
            $cg['all_selected'] = count($cg['items']) > 0 && count($cg['items']) === count(array_filter($cg['items'], static fn(array $x): bool => !empty($x['is_selected'])));
        }
        unset($cg);
        $retailAllSelected = count($retailItems) > 0 && count($retailItems) === count(array_filter($retailItems, static fn(array $x): bool => !empty($x['is_selected'])));

        $shipEst = $selectedSubtotal > 0
            ? ($overrideShippingFee !== null ? $overrideShippingFee : ShippingService::DEFAULT_SHIPPING_FEE)
            : 0;
        $coupons = $this->getAppliedCoupons();
        $disc = $this->calculateCouponsDiscount($selectedSubtotal, $shipEst, $coupons, false, $userId);
        $total = max(0, $selectedSubtotal - $disc['discount_product'] + max(0, $shipEst - $disc['discount_shipping']));

        return [
            'items' => $detailedItems,
            'retail_items' => $retailItems,
            'retail_all_selected' => $retailAllSelected,
            'combo_groups' => array_values($comboGroups),
            'total_count' => $totalCount,
            'selected_count' => $selectedCount,
            'selected_line_count' => count(array_filter($detailedItems, static fn(array $x): bool => !empty($x['is_selected']))),
            'all_selected' => count($detailedItems) > 0 && count($detailedItems) === count(array_filter($detailedItems, static fn(array $x): bool => $x['is_selected'])),
            'all_subtotal' => $allSubtotal,
            'selected_subtotal' => $selectedSubtotal,
            'has_perishable' => $hasPerishable,
            'shipping_fee' => $shipEst,
            'applied_coupons' => $coupons,
            'coupon_details' => $disc['details'],
            'coupon_rejected' => $disc['rejected'] ?? [],
            'discount_product' => $disc['discount_product'],
            'discount_shipping' => $disc['discount_shipping'],
            'total_amount' => $total,
        ];
    }

    private function normalizeCartSnapshotRow(array $row): array
    {
        return [
            'id' => (int) ($row['id'] ?? 0),
            'product_id' => (int) ($row['product_id'] ?? 0),
            'option_index' => (int) ($row['option_index'] ?? 0),
            'quantity' => (int) ($row['quantity'] ?? 0),
            'recipe_group_id' => $this->normalizeGroup($row['recipe_group_id'] ?? ''),
        ];
    }

    public function placeOrder(array $input, ?int $userId): array
    {
        // Chụp snapshot chính xác các dòng giỏ hàng được chọn trước transaction để đối chiếu sau khi khóa
        $expectedCartSnapshot = [];
        if ($userId !== null && $userId > 0) {
            $snapStmt = $this->db->prepare(
                "SELECT id, product_id, option_index, quantity, COALESCE(recipe_group_id, '') AS recipe_group_id
                 FROM cart_items
                 WHERE user_id = ? AND is_selected = 1
                 ORDER BY id ASC"
            );
            $snapStmt->execute([$userId]);
            foreach ($snapStmt->fetchAll() as $sr) {
                $expectedCartSnapshot[] = $this->normalizeCartSnapshotRow($sr);
            }
            if (empty($expectedCartSnapshot)) {
                return ['ok' => false, 'code' => 400, 'message' => 'Vui lòng tick chọn ít nhất 1 sản phẩm trong giỏ hàng trước khi đặt hàng.'];
            }
        }

        $summary = $this->getCartSummary($userId, true);
        if (empty($summary['items'])) {
            return ['ok' => false, 'code' => 400, 'message' => 'Vui lòng tick chọn ít nhất 1 sản phẩm trong giỏ hàng trước khi đặt hàng.'];
        }

        if (Model::parseBoolFlagStrict($input['accept_terms'] ?? null) !== true) {
            return ['ok' => false, 'code' => 422, 'message' => 'Vui lòng xác nhận đồng ý với Điều khoản đặt hàng & Chính sách bảo quản của BakeMate.'];
        }

        // Nếu người dùng đăng nhập chọn địa chỉ theo ID đã lưu, xác minh quyền sở hữu trên DB
        $selectedAddressIdRaw = $input['selected_address_id'] ?? null;
        if ($selectedAddressIdRaw !== null && $selectedAddressIdRaw !== '') {
            $parsedAddrId = filter_var($selectedAddressIdRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($parsedAddrId === false) {
                return ['ok' => false, 'code' => 422, 'message' => 'Mã địa chỉ đã chọn không hợp lệ.'];
            }
            if ($userId !== null && $userId > 0) {
                $addrStmt = $this->db->prepare('SELECT * FROM user_addresses WHERE id = ? AND user_id = ? LIMIT 1');
                $addrStmt->execute([(int) $parsedAddrId, $userId]);
                $ownedAddr = $addrStmt->fetch();
                if (!$ownedAddr) {
                    return ['ok' => false, 'code' => 403, 'message' => 'Địa chỉ đã chọn không thuộc tài khoản của bạn.'];
                }
            }
        }

        $customerName = trim((string) ($input['customer_name'] ?? ''));
        $customerPhone = preg_replace('/[\s.-]/', '', trim((string) ($input['customer_phone'] ?? ''))) ?? '';
        $customerEmail = trim((string) ($input['customer_email'] ?? ''));
        $province = trim((string) ($input['province'] ?? ''));
        $district = trim((string) ($input['district'] ?? ''));
        $ward = trim((string) ($input['ward'] ?? ''));
        $street = trim((string) ($input['street_address'] ?? ''));
        $shipMethodId = trim((string) ($input['shipping_method'] ?? 'fast'));
        $payMethod = trim((string) ($input['payment_method'] ?? 'cod'));
        $ewalletProvider = strtoupper(trim((string) ($input['ewallet_provider'] ?? 'VNPAY')));
        $note = trim((string) ($input['note'] ?? ''));

        if (!in_array($payMethod, ['cod', 'vietqr', 'ewallet'], true)) {
            return ['ok' => false, 'code' => 422, 'message' => 'Phương thức thanh toán không hợp lệ.'];
        }
        if ($payMethod === 'ewallet' && $ewalletProvider !== 'VNPAY') {
            return ['ok' => false, 'code' => 422, 'message' => 'Ví đã chọn chưa được tích hợp. Vui lòng chọn phương thức thanh toán khác.'];
        }
        if ($payMethod === 'vietqr' && !VietQrBankService::isReady()) {
            return ['ok' => false, 'code' => 503, 'message' => 'Chuyển khoản VietQR tạm chưa khả dụng. Vui lòng chọn thanh toán khi nhận hàng.'];
        }
        $actorUser = null;
        if ($userId !== null && $userId > 0) {
            $uStmt = $this->db->prepare('SELECT id, email, role FROM users WHERE id = ? LIMIT 1');
            $uStmt->execute([$userId]);
            $uRow = $uStmt->fetch();
            if (is_array($uRow)) {
                $actorUser = $uRow;
            }
        }
        if (is_array($actorUser) && strtolower(trim((string) ($actorUser['role'] ?? ''))) === 'staff') {
            return ['ok' => false, 'code' => 403, 'message' => 'Tài khoản Nhân viên không được phép đặt mua đơn hàng.'];
        }
        $storedEwalletProvider = null;
        if ($payMethod === 'ewallet') {
            if (!VnPayService::isCheckoutReady($this->db, $actorUser)) {
                return ['ok' => false, 'code' => 503, 'message' => 'Cổng VNPay tạm chưa khả dụng. Vui lòng chọn thanh toán khi nhận hàng.'];
            }
            $storedEwalletProvider = VnPayService::resolveOrderProvider($this->db);
        }

        if (mb_strlen($customerName, 'UTF-8') < 2) {
            return ['ok' => false, 'code' => 422, 'message' => 'Họ tên người nhận phải có ít nhất 2 ký tự.'];
        }
        if (!preg_match('/^(0[35789])[0-9]{8}$/', $customerPhone)) {
            return ['ok' => false, 'code' => 422, 'message' => 'Số điện thoại Việt Nam phải gồm 10 chữ số (bắt đầu 03, 05, 07, 08, 09).'];
        }
        if ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'code' => 422, 'message' => 'Email nhận hóa đơn không đúng định dạng.'];
        }
        if ($province === '' || $district === '' || $ward === '' || mb_strlen($street, 'UTF-8') < 4) {
            return ['ok' => false, 'code' => 422, 'message' => 'Vui lòng chọn đầy đủ Tỉnh/Quận/Phường và nhập địa chỉ nhận hàng cụ thể.'];
        }

        $zoneType = ShippingService::resolveZone($province, $district);
        $shipCheck = ShippingService::calculateShippingFee($zoneType, $shipMethodId, $summary['has_perishable']);
        if (!$shipCheck['valid']) {
            return ['ok' => false, 'code' => 422, 'message' => $shipCheck['reason']];
        }

        $orderCode = 'BM-' . strtoupper(bin2hex(random_bytes(6)));
        $shippingFee = (int) $shipCheck['fee'];

        $this->db->beginTransaction();
        try {
            // Đọc và khóa các dòng giỏ hàng được chọn ngay trong transaction để chống race condition tạo đơn trùng.
            $lockedCartIds = [];
            if ($userId !== null && $userId > 0) {
                $cartStmt = $this->db->prepare(
                    "SELECT id, product_id, option_index, quantity, COALESCE(recipe_group_id, '') AS recipe_group_id
                     FROM cart_items
                     WHERE user_id = ? AND is_selected = 1
                     ORDER BY id ASC" . $this->forUpdateSuffix()
                );
                $cartStmt->execute([$userId]);
                $lockedCartRows = $cartStmt->fetchAll();
                if (empty($lockedCartRows)) {
                    throw new DomainException('Giỏ hàng của bạn vừa được xử lý ở một yêu cầu khác hoặc không còn sản phẩm được chọn. Vui lòng kiểm tra mục Đơn hàng của tôi trước khi đặt lại.');
                }

                $lockedCartSnapshot = [];
                $itemsToOrder = [];
                foreach ($lockedCartRows as $cr) {
                    $normRow = $this->normalizeCartSnapshotRow($cr);
                    if ($normRow['id'] <= 0 || $normRow['quantity'] <= 0) {
                        throw new DomainException('Dữ liệu giỏ hàng không hợp lệ. Vui lòng tải lại giỏ hàng và thử lại.');
                    }
                    $lockedCartSnapshot[] = $normRow;
                    $lockedCartIds[] = $normRow['id'];
                    $itemsToOrder[] = [
                        'product_id' => $normRow['product_id'],
                        'option_index' => $normRow['option_index'],
                        'quantity' => $normRow['quantity'],
                        'recipe_group_id' => $normRow['recipe_group_id'],
                        'name' => '',
                    ];
                }

                // Đối chiếu đầy đủ tập dòng (ID, sản phẩm, biến thể, combo, số lượng) giữa snapshot trước transaction và dữ liệu sau khi khóa
                if ($lockedCartSnapshot !== $expectedCartSnapshot) {
                    throw new DomainException('Giỏ hàng của bạn vừa thay đổi trong lúc đặt hàng (thêm/xóa sản phẩm, thay đổi số lượng hoặc lựa chọn). Vui lòng tải lại giỏ hàng và kiểm tra lại trước khi xác nhận.');
                }
            } else {
                $itemsToOrder = $summary['items'];
            }

            // Gom tổng số lượng theo từng biến thể (product_id, option_index) từ dữ liệu đã khóa và khóa theo thứ tự xác định
            $variantNeeds = [];
            foreach ($itemsToOrder as $it) {
                $pid = (int) $it['product_id'];
                $optIdx = (int) $it['option_index'];
                $qty = (int) $it['quantity'];
                $vKey = $pid . ':' . $optIdx;
                if (!isset($variantNeeds[$vKey])) {
                    $variantNeeds[$vKey] = ['product_id' => $pid, 'option_index' => $optIdx, 'total_qty' => 0, 'name' => (string) ($it['name'] ?? '')];
                }
                $variantNeeds[$vKey]['total_qty'] += $qty;
            }
            uksort($variantNeeds, static function (string $a, string $b): int {
                [$ap, $ao] = array_map('intval', explode(':', $a));
                [$bp, $bo] = array_map('intval', explode(':', $b));
                return ($ap <=> $bp) ?: ($ao <=> $bo);
            });

            $variantRowsByKey = [];
            foreach ($variantNeeds as $vKey => $need) {
                $vStmt = $this->db->prepare(
                    'SELECT pv.id, pv.price, pv.stock_qty, pv.short_label, p.name, p.is_perishable, p.is_hidden, p.stock_status
                     FROM product_variants pv
                     INNER JOIN products p ON p.id = pv.product_id
                     WHERE pv.product_id = ? AND pv.option_index = ?' . $this->forUpdateSuffix()
                );
                $vStmt->execute([$need['product_id'], $need['option_index']]);
                $vRow = $vStmt->fetch();
                if (!$vRow || !empty($vRow['is_hidden']) || (string) $vRow['stock_status'] !== 'in_stock' || (int) $vRow['stock_qty'] < $need['total_qty']) {
                    throw new DomainException('Sản phẩm "' . ($vRow['name'] ?? $need['name']) . '" không đủ số lượng tồn kho (cần tổng ' . $need['total_qty'] . ').');
                }

                $deduct = $this->db->prepare('UPDATE product_variants SET stock_qty = stock_qty - ? WHERE id = ? AND stock_qty >= ?');
                $deduct->execute([$need['total_qty'], (int) $vRow['id'], $need['total_qty']]);
                if ($deduct->rowCount() !== 1) {
                    throw new DomainException('Không thể trừ tồn kho cho "' . $vRow['name'] . '".');
                }
                $variantRowsByKey[$vKey] = $vRow;
            }

            $verifiedSubtotal = 0;
            $verifiedHasPerishable = false;
            $lockedItems = [];
            foreach ($itemsToOrder as $it) {
                $pid = (int) $it['product_id'];
                $optIdx = (int) $it['option_index'];
                $qty = (int) $it['quantity'];
                $vRow = $variantRowsByKey[$pid . ':' . $optIdx];
                $unitPrice = (int) $vRow['price'];
                $lineTotal = $unitPrice * $qty;
                $verifiedSubtotal += $lineTotal;
                if (!empty($vRow['is_perishable'])) {
                    $verifiedHasPerishable = true;
                }
                $lockedItems[] = [
                    'product_id' => $pid,
                    'product_name' => (string) $vRow['name'],
                    'variant_label' => (string) $vRow['short_label'],
                    'option_index' => $optIdx,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'recipe_group_id' => $it['recipe_group_id'] !== '' ? $it['recipe_group_id'] : null,
                    'is_perishable' => !empty($vRow['is_perishable']) ? 1 : 0,
                ];
            }

            // Tái kiểm tra điều kiện hàng tươi lạnh phía server sau khi khóa sản phẩm
            $recheckShip = ShippingService::calculateShippingFee($zoneType, $shipMethodId, $verifiedHasPerishable);
            if (!$recheckShip['valid']) {
                throw new DomainException($recheckShip['reason']);
            }
            $shippingFee = (int) $recheckShip['fee'];

            // Tính lại khuyến mãi hoàn toàn phía Server (tái kiểm tra điều kiện đơn đầu tiên CHAOBANMOI)
            $coupons = $this->getAppliedCoupons();
            $disc = $this->calculateCouponsDiscount($verifiedSubtotal, $shippingFee, $coupons, true, $userId, $customerEmail, $customerPhone);
            if (!empty($disc['rejected'])) {
                $firstReason = (string) reset($disc['rejected']);
                throw new InvalidArgumentException($firstReason . ' Vui lòng gỡ mã không hợp lệ trước khi đặt hàng.');
            }
            $finalTotal = max(0, $verifiedSubtotal - $disc['discount_product'] + max(0, $shippingFee - $disc['discount_shipping']));

            if ($payMethod === 'ewallet' && $finalTotal < VnPayService::MIN_AMOUNT_VND) {
                throw new InvalidArgumentException('Cổng thanh toán VNPay yêu cầu giá trị thanh toán tối thiểu ' . App::formatCurrency(VnPayService::MIN_AMOUNT_VND) . '. Vui lòng tăng số lượng hoặc chọn COD.');
            }

            // Đa hình PaymentMethodInterface
            $paymentStrategy = match ($payMethod) {
                'vietqr' => new VietQrPayment(),
                'ewallet' => new EWalletPayment((string) ($storedEwalletProvider ?? $ewalletProvider)),
                default => new CodPayment(),
            };
            $paymentResult = $paymentStrategy->pay($orderCode, $finalTotal);

            $ordStmt = $this->db->prepare(
                'INSERT INTO orders (order_code, user_id, customer_name, customer_phone, customer_email, province, district, ward, street_address,
                                     zone_type, shipping_method, shipping_method_label, shipping_fee, payment_method, ewallet_provider, payment_status,
                                     product_coupon_code, shipping_coupon_code, subtotal, discount_product, discount_shipping, total_amount, note, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ordStmt->execute([
                $orderCode,
                $userId,
                $customerName,
                $customerPhone,
                $customerEmail !== '' ? $customerEmail : null,
                $province,
                $district,
                $ward,
                $street,
                $zoneType,
                $recheckShip['method_id'],
                $recheckShip['method_name'],
                $shippingFee,
                $paymentStrategy->getMethodCode(),
                $payMethod === 'ewallet' ? ($storedEwalletProvider ?? $ewalletProvider) : null,
                $paymentResult['payment_status'],
                isset($disc['details']['product']) ? $disc['details']['product']['code'] : null,
                isset($disc['details']['shipping']) ? $disc['details']['shipping']['code'] : null,
                $verifiedSubtotal,
                $disc['discount_product'],
                $disc['discount_shipping'],
                $finalTotal,
                $note !== '' ? $note : null,
                'pending',
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, variant_label, option_index, unit_price, quantity, line_total, recipe_group_id, is_perishable)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($lockedItems as $li) {
                $itemStmt->execute([
                    $orderId,
                    $li['product_id'],
                    $li['product_name'],
                    $li['variant_label'],
                    $li['option_index'],
                    $li['unit_price'],
                    $li['quantity'],
                    $li['line_total'],
                    $li['recipe_group_id'],
                    $li['is_perishable'],
                ]);
            }

            foreach (['product', 'shipping'] as $sc) {
                if (isset($disc['details'][$sc]['id'])) {
                    $couponUpdate = $this->db->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ? AND used_count < usage_limit');
                    $couponUpdate->execute([(int) $disc['details'][$sc]['id']]);
                    if ($couponUpdate->rowCount() !== 1) {
                        throw new DomainException('Mã ưu đãi vừa hết lượt sử dụng. Vui lòng thử lại đơn hàng.');
                    }
                }
            }

            // Xóa chính xác các dòng giỏ hàng đã khóa để tạo đơn; không xóa nhầm dòng vừa thêm hoặc không chọn
            if ($userId !== null && $userId > 0) {
                $placeholders = implode(',', array_fill(0, count($lockedCartIds), '?'));
                $delCart = $this->db->prepare(
                    "DELETE FROM cart_items WHERE user_id = ? AND is_selected = 1 AND id IN ({$placeholders})"
                );
                $delCart->execute(array_merge([$userId], $lockedCartIds));
                if ($delCart->rowCount() !== count($lockedCartIds)) {
                    throw new DomainException('Giỏ hàng của bạn vừa thay đổi trong quá trình đặt hàng. Vui lòng kiểm tra mục Đơn hàng của tôi hoặc tải lại giỏ hàng.');
                }
            } else {
                $remaining = array_values(array_filter(
                    $this->getRawCart(null),
                    static fn(array $it): bool => isset($it['is_selected']) && (int) $it['is_selected'] === 0
                ));
                $this->saveGuestCart($remaining);
            }

            $this->db->commit();
        } catch (DomainException|InvalidArgumentException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'code' => 409, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrderModel::placeOrder failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'code' => 500, 'message' => 'Không thể xử lý đơn hàng lúc này. Vui lòng thử lại sau.'];
        }

        // Lưu phiên đơn vừa đặt cho Guest xem lại hóa đơn & theo dõi đơn
        unset($_SESSION['bakemate_coupons']);
        $_SESSION['bakemate_last_order_code'] = $orderCode;
        $tracked = $_SESSION['bakemate_guest_orders'] ?? [];
        $tracked[] = $orderCode;
        $_SESSION['bakemate_guest_orders'] = array_values(array_unique($tracked));

        return [
            'ok' => true,
            'code' => 200,
            'order_code' => $orderCode,
            'payment' => $paymentResult,
            'message' => $paymentResult['message'],
        ];
    }

    public function getOrderByCode(string $orderCode): ?array
    {
        $clean = strtoupper(ltrim(trim($orderCode), '#'));
        if ($clean === '') {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE order_code = ? LIMIT 1');
        $stmt->execute([$clean]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        $itemsStmt = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
        $itemsStmt->execute([(int) $order['id']]);
        $order['items'] = $itemsStmt->fetchAll();

        $cancelStmt = $this->db->prepare('SELECT * FROM order_cancel_requests WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $cancelStmt->execute([(int) $order['id']]);
        $order['cancel_request'] = $cancelStmt->fetch() ?: null;

        return $order;
    }

    /**
     * Chỉ cho phép chủ đơn hoặc khách vãng lai có mã đơn trong session xem hóa đơn.
     * Không dùng riêng mã đơn làm cơ chế phân quyền.
     */
    public function getOrderByCodeForViewer(string $orderCode, ?int $userId): ?array
    {
        $order = $this->getOrderByCode($orderCode);
        if (!$order) {
            return null;
        }

        if ($userId !== null && $userId > 0) {
            return (int) ($order['user_id'] ?? 0) === $userId ? $order : null;
        }

        $guestCodes = $_SESSION['bakemate_guest_orders'] ?? [];
        $isTrackedGuestOrder = is_array($guestCodes)
            && in_array((string) $order['order_code'], $guestCodes, true);

        return empty($order['user_id']) && $isTrackedGuestOrder ? $order : null;
    }

    public function getOrdersForViewer(?int $userId, string $searchCode = '', string $statusFilter = 'all'): array
    {
        $params = [];
        if ($userId !== null && $userId > 0) {
            $sql = 'SELECT * FROM orders WHERE user_id = ?';
            $params[] = $userId;
        } else {
            $guestCodes = $_SESSION['bakemate_guest_orders'] ?? [];
            // Khách vãng lai chỉ được tìm trong các đơn đã phát sinh trên session hiện tại.
            // Không thêm mã nhập từ URL trực tiếp vào danh sách được phép truy cập.
            $guestCodes = array_values(array_unique(array_filter(
                is_array($guestCodes) ? $guestCodes : [],
                static fn($code): bool => is_string($code) && preg_match('/^BM-[A-F0-9]{6,12}$/', $code) === 1
            )));
            if (empty($guestCodes)) {
                return [];
            }
            $ph = implode(',', array_fill(0, count($guestCodes), '?'));
            $sql = "SELECT * FROM orders WHERE order_code IN ({$ph})";
            $params = $guestCodes;
        }

        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $sql .= ' AND status = ?';
            $params[] = $statusFilter;
        }
        if ($searchCode !== '') {
            $cleanLike = '%' . strtoupper(ltrim(trim($searchCode), '#')) . '%';
            $sql .= ' AND (order_code LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)';
            $params[] = $cleanLike;
            $params[] = '%' . trim($searchCode) . '%';
            $params[] = '%' . trim($searchCode) . '%';
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        foreach ($orders as &$ord) {
            $iStmt = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
            $iStmt->execute([(int) $ord['id']]);
            $ord['items'] = $iStmt->fetchAll();
            $cStmt = $this->db->prepare('SELECT * FROM order_cancel_requests WHERE order_id = ? ORDER BY id DESC LIMIT 1');
            $cStmt->execute([(int) $ord['id']]);
            $ord['cancel_request'] = $cStmt->fetch() ?: null;
        }
        unset($ord);
        return $orders;
    }

    private function recordOrderLog(int $orderId, ?string $fromStatus, string $toStatus, string $note = '', ?array $actor = null): void
    {
        if (!$this->tableExists('order_status_logs')) {
            return;
        }
        try {
            $this->db->prepare(
                'INSERT INTO order_status_logs (order_id, from_status, to_status, note, actor_id, actor_name, actor_role) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $orderId,
                $fromStatus,
                $toStatus,
                mb_substr(trim($note), 0, 500, 'UTF-8') ?: null,
                $actor ? (int) ($actor['id'] ?? 0) ?: null : null,
                $actor ? (string) ($actor['full_name'] ?? 'Hệ thống') : 'Hệ thống',
                $actor ? (string) ($actor['role'] ?? '') : 'system',
            ]);
        } catch (Throwable) {
            // Không chặn luồng chính nếu log phụ trợ gặp lỗi
        }
    }

    public function getAllOrders(string $statusFilter = 'all', string $search = ''): array
    {
        return $this->getFilteredOrders([
            'status' => $statusFilter,
            'q' => $search,
        ]);
    }

    public function getFilteredOrders(array $filters = []): array
    {
        $sql = 'SELECT * FROM orders WHERE 1=1';
        $params = [];

        $statusFilter = trim((string) ($filters['status'] ?? 'all'));
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $sql .= ' AND status = ?';
            $params[] = $statusFilter;
        }
        $payStatus = trim((string) ($filters['payment_status'] ?? ''));
        if ($payStatus !== '' && $payStatus !== 'all') {
            $sql .= ' AND payment_status = ?';
            $params[] = $payStatus;
        }
        $payMethod = trim((string) ($filters['payment_method'] ?? ''));
        if ($payMethod !== '' && $payMethod !== 'all') {
            $sql .= ' AND payment_method = ?';
            $params[] = $payMethod;
        }
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $sql .= ' AND created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $sql .= ' AND created_at <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $kw = '%' . $search . '%';
            $sql .= ' AND (order_code LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)';
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }

        $sql .= ' ORDER BY id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();
        if (empty($orders)) {
            return [];
        }

        $recipeTitles = [];
        try {
            foreach ($this->db->query('SELECT slug, title FROM recipes')->fetchAll() as $r) {
                $recipeTitles[(string) $r['slug']] = (string) $r['title'];
            }
        } catch (Throwable) {
        }

        $imgMap = [];
        try {
            foreach ($this->db->query(
                'SELECT p.id, (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS primary_image FROM products p'
            )->fetchAll() as $pr) {
                $imgMap[(int) $pr['id']] = (string) ($pr['primary_image'] ?: 'images/logo.jpg');
            }
        } catch (Throwable) {
        }

        foreach ($orders as &$ord) {
            $iStmt = $this->db->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
            $iStmt->execute([(int) $ord['id']]);
            $items = $iStmt->fetchAll();
            foreach ($items as &$it) {
                $pid = (int) ($it['product_id'] ?? 0);
                $it['image'] = $imgMap[$pid] ?? 'images/logo.jpg';
                $rg = trim((string) ($it['recipe_group_id'] ?? ''));
                $it['recipe_title'] = $rg !== '' ? ($recipeTitles[$rg] ?? ('Combo ' . $rg)) : '';
            }
            unset($it);
            $ord['items'] = $items;

            $cStmt = $this->db->prepare('SELECT * FROM order_cancel_requests WHERE order_id = ? ORDER BY id DESC LIMIT 1');
            $cStmt->execute([(int) $ord['id']]);
            $ord['cancel_request'] = $cStmt->fetch() ?: null;
        }
        unset($ord);
        return $orders;
    }

    public function getOrderDetailAdmin(int $orderId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $recipeTitles = [];
        try {
            foreach ($this->db->query('SELECT slug, title FROM recipes')->fetchAll() as $r) {
                $recipeTitles[(string) $r['slug']] = (string) $r['title'];
            }
        } catch (Throwable) {
        }

        $iStmt = $this->db->prepare(
            'SELECT oi.*, (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.sort_order ASC LIMIT 1) AS image
             FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.id ASC'
        );
        $iStmt->execute([$orderId]);
        $items = $iStmt->fetchAll();
        foreach ($items as &$it) {
            $it['image'] = (string) ($it['image'] ?: 'images/logo.jpg');
            $rg = trim((string) ($it['recipe_group_id'] ?? ''));
            $it['recipe_title'] = $rg !== '' ? ($recipeTitles[$rg] ?? ('Combo ' . $rg)) : '';
        }
        unset($it);
        $order['items'] = $items;

        $cStmt = $this->db->prepare('SELECT * FROM order_cancel_requests WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $cStmt->execute([$orderId]);
        $order['cancel_request'] = $cStmt->fetch() ?: null;

        $order['payment_transactions'] = [];
        if ($this->tableExists('payment_transactions')) {
            $txStmt = $this->db->prepare('SELECT id, gateway, external_tx_id, amount, description, paid_at, created_at FROM payment_transactions WHERE order_id = ? ORDER BY id DESC');
            $txStmt->execute([$orderId]);
            $order['payment_transactions'] = $txStmt->fetchAll();
        }

        $order['status_logs'] = [];
        if ($this->tableExists('order_status_logs')) {
            $logStmt = $this->db->prepare('SELECT * FROM order_status_logs WHERE order_id = ? ORDER BY id DESC');
            $logStmt->execute([$orderId]);
            $order['status_logs'] = $logStmt->fetchAll();
        }

        return $order;
    }

    private function restoreOrderStockInTx(int $orderId): void
    {
        $itemsStmt = $this->db->prepare(
            'SELECT product_id, option_index, quantity FROM order_items WHERE order_id = ? ORDER BY product_id ASC, option_index ASC'
        );
        $itemsStmt->execute([$orderId]);
        foreach ($itemsStmt->fetchAll() as $it) {
            if (!empty($it['product_id'])) {
                $variant = $this->db->prepare('UPDATE product_variants SET stock_qty = stock_qty + ? WHERE product_id = ? AND option_index = ?');
                $variant->execute([(int) $it['quantity'], (int) $it['product_id'], (int) $it['option_index']]);
                if ($variant->rowCount() > 0) {
                    $this->db->prepare("UPDATE products SET stock_status = 'in_stock' WHERE id = ? AND stock_status = 'out_of_stock'")
                        ->execute([(int) $it['product_id']]);
                }
            }
        }
    }

    /**
     * Hoàn đúng 1 lượt dùng voucher cho đơn chưa thanh toán khi chuyển sang trạng thái cancelled.
     * Phải được gọi bên trong transaction sau khi đã khóa bản ghi orders và kiểm tra chưa cancelled.
     */
    private function restoreOrderCouponsInTx(array $order): int
    {
        $paymentStatus = strtolower(trim((string) ($order['payment_status'] ?? 'unpaid')));
        if ($paymentStatus === 'paid') {
            return 0;
        }

        $restored = 0;
        $targets = [
            'product' => strtoupper(trim((string) ($order['product_coupon_code'] ?? ''))),
            'shipping' => strtoupper(trim((string) ($order['shipping_coupon_code'] ?? ''))),
        ];

        foreach ($targets as $scope => $code) {
            if ($code === '') {
                continue;
            }
            $sel = $this->db->prepare(
                'SELECT id, used_count FROM coupons WHERE code = ? AND discount_scope = ? LIMIT 1' . $this->forUpdateSuffix()
            );
            $sel->execute([$code, $scope]);
            $coupon = $sel->fetch();
            if (!$coupon || (int) ($coupon['used_count'] ?? 0) <= 0) {
                continue;
            }
            $upd = $this->db->prepare(
                'UPDATE coupons SET used_count = used_count - 1 WHERE id = ? AND used_count > 0'
            );
            $upd->execute([(int) $coupon['id']]);
            if ($upd->rowCount() === 1) {
                $restored++;
            }
        }

        return $restored;
    }

    public function updateOrderStatus(int $orderId, string $newStatus, ?array $actor = null, string $note = ''): array
    {
        $allowedTransitions = [
            'pending' => ['preparing', 'cancelled'],
            'preparing' => ['shipping', 'cancelled'],
            'shipping' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];
        if (!array_key_exists($newStatus, $allowedTransitions)) {
            return ['ok' => false, 'message' => 'Trạng thái đơn hàng không hợp lệ.'];
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ?' . $this->forUpdateSuffix());
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'];
            }

            $currentStatus = (string) $order['status'];
            if ($newStatus === $currentStatus) {
                $this->db->commit();
                return [
                    'ok' => true,
                    'status' => $newStatus,
                    'payment_status' => (string) ($order['payment_status'] ?? 'unpaid'),
                    'can_manual_confirm' => self::canManuallyConfirmPayment($order),
                    'message' => 'Đơn hàng đã ở trạng thái này.',
                ];
            }
            if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không thể chuyển trạng thái đơn hàng ngược bước hoặc bỏ qua quy trình 4 bước.'];
            }
            if ($newStatus !== 'cancelled' && class_exists('VnPayService') && VnPayService::isSandboxOrder($order)) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Đơn hàng VNPay Sandbox (thử nghiệm) không được phép đưa vào quy trình chuẩn bị hoặc giao hàng thực tế; chỉ được phép hủy để hoàn kho.'];
            }

            if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
                $actorRole = strtolower(trim((string) ($actor['role'] ?? '')));
                if ($actorRole === 'staff') {
                    $pendingCancelStmt = $this->db->prepare(
                        "SELECT id FROM order_cancel_requests WHERE order_id = ? AND status = 'pending' LIMIT 1" . $this->forUpdateSuffix()
                    );
                    $pendingCancelStmt->execute([$orderId]);
                    if ($pendingCancelStmt->fetch()) {
                        $this->db->rollBack();
                        return [
                            'ok' => false,
                            'message' => 'Đơn hàng đang có yêu cầu hủy từ khách hàng chờ Quản trị viên xét duyệt. Nhân viên không có quyền duyệt hoặc hủy thay yêu cầu này.',
                        ];
                    }
                }
                $this->restoreOrderStockInTx($orderId);
                $this->restoreOrderCouponsInTx($order);
                $this->db->prepare(
                    "UPDATE order_cancel_requests SET status = 'approved', admin_note = COALESCE(NULLIF(admin_note, ''), ?) WHERE order_id = ? AND status = 'pending'"
                )->execute([
                    $note !== '' ? $note : 'Đơn hàng đã được hủy trực tiếp.',
                    $orderId,
                ]);
            }

            // Không tự động gán payment_status = paid khi hoàn tất giao hàng;
            // trạng thái thanh toán được xác nhận độc lập qua giao dịch hoặc xác nhận thu tiền.
            $this->db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$newStatus, $orderId]);
            $this->recordOrderLog($orderId, $currentStatus, $newStatus, $note !== '' ? $note : 'Cập nhật trạng thái đơn hàng', $actor);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrderModel::updateOrderStatus failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'message' => 'Không thể cập nhật trạng thái đơn hàng lúc này. Vui lòng thử lại sau.'];
        }

        $updatedOrder = [
            'status' => $newStatus,
            'payment_status' => (string) ($order['payment_status'] ?? 'unpaid'),
            'payment_method' => (string) ($order['payment_method'] ?? 'cod'),
        ];

        return [
            'ok' => true,
            'status' => $newStatus,
            'payment_status' => $updatedOrder['payment_status'],
            'can_manual_confirm' => self::canManuallyConfirmPayment($updatedOrder),
            'message' => 'Đã cập nhật trạng thái đơn hàng thành công.',
        ];
    }

    private function ensurePaymentTransactionsTable(): void
    {
        if ($this->isMysql()) {
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS payment_transactions (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    order_id INT UNSIGNED NOT NULL,
                    gateway VARCHAR(30) NOT NULL,
                    external_tx_id VARCHAR(120) NOT NULL UNIQUE,
                    amount INT UNSIGNED NOT NULL DEFAULT 0,
                    description VARCHAR(500) NULL,
                    raw_payload TEXT NULL,
                    paid_at DATETIME NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT fk_ptx_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } else {
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS payment_transactions (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    order_id INTEGER NOT NULL,
                    gateway TEXT NOT NULL,
                    external_tx_id TEXT NOT NULL UNIQUE,
                    amount INTEGER NOT NULL DEFAULT 0,
                    description TEXT NULL,
                    raw_payload TEXT NULL,
                    paid_at TEXT NULL,
                    created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
                )'
            );
        }
    }

    public function getUsedExternalTransactionIds(): array
    {
        try {
            $this->ensurePaymentTransactionsTable();
            $rows = $this->db->query('SELECT external_tx_id FROM payment_transactions')->fetchAll();
            $used = [];
            foreach ($rows as $row) {
                $tid = trim((string) ($row['external_tx_id'] ?? ''));
                if ($tid !== '') {
                    $used[$tid] = true;
                }
            }
            return $used;
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getPendingVietQrOrders(int $ttlHours = 24): array
    {
        // So sánh với đồng hồ DB vì cột created_at do DB tự tạo (khác múi giờ PHP trên Hosting).
        $hours = max(1, $ttlHours);
        $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $cutoff = $driver === 'sqlite'
            ? $this->db->query("SELECT datetime('now', '-" . $hours . " hours')")->fetchColumn()
            : $this->db->query('SELECT DATE_SUB(NOW(), INTERVAL ' . $hours . ' HOUR)')->fetchColumn();
        $stmt = $this->db->prepare(
            "SELECT * FROM orders
             WHERE payment_method = 'vietqr'
               AND payment_status != 'paid'
               AND status != 'cancelled'
               AND created_at >= ?
             ORDER BY id DESC"
        );
        $stmt->execute([$cutoff]);
        return $stmt->fetchAll();
    }

    public static function canManuallyConfirmPayment(array $order): bool
    {
        if ($order['status'] === 'cancelled' || $order['payment_status'] === 'paid') {
            return false;
        }
        return match ($order['payment_method']) {
            'cod' => in_array($order['status'], ['shipping', 'completed'], true),
            'vietqr' => $order['payment_status'] === 'pending_verify',
            default => false,
        };
    }

    private static function gatewayProviderFamily(string $gateway): string
    {
        return match ($gateway) {
            'sepay_live', 'sepay_webhook' => 'sepay',
            'casso_live', 'casso_webhook', 'casso_vietqr' => 'casso',
            'vnpay', 'vnpay_ipn' => 'vnpay',
            'vnpay_sandbox', 'vnpay_sandbox_ipn' => 'vnpay_sandbox',
            'vnpay_local_sandbox' => 'vnpay_local_sandbox',
            'simulation_fallback' => 'simulation_fallback',
            default => '',
        };
    }

    public function markOrderPaid(int $orderId, ?array $txRecord = null, ?array $actor = null): array
    {
        if ($orderId <= 0) {
            return ['ok' => false, 'message' => 'Mã đơn hàng không hợp lệ.'];
        }

        $isManual = ($txRecord === null);
        $extId = '';
        $gateway = '';
        $txAmount = null;
        $recordOrderCode = '';

        if (!$isManual) {
            $rawExtId = $txRecord['external_tx_id'] ?? null;
            if (!is_scalar($rawExtId) || is_bool($rawExtId)) {
                return ['ok' => false, 'message' => 'Mã giao dịch từ cổng thanh toán không đúng định dạng.'];
            }
            $extId = trim((string) $rawExtId);
            if ($extId === '' || $extId === '0' || mb_strlen($extId, 'UTF-8') > 120) {
                return ['ok' => false, 'message' => 'Thiếu mã giao dịch hợp lệ từ cổng thanh toán.'];
            }

            $rawGateway = $txRecord['gateway'] ?? null;
            if (!is_scalar($rawGateway) || is_bool($rawGateway)) {
                return ['ok' => false, 'message' => 'Cổng thanh toán không hợp lệ.'];
            }
            $gateway = strtolower(trim((string) $rawGateway));
            $bankGateways = ['sepay_live', 'sepay_webhook', 'casso_live', 'casso_webhook', 'casso_vietqr', 'simulation_fallback'];
            $vnpayGateways = ['vnpay', 'vnpay_ipn', 'vnpay_sandbox', 'vnpay_sandbox_ipn', 'vnpay_local_sandbox'];
            $demoGateways = ['simulation_fallback', 'vnpay_local_sandbox'];
            $remoteSandboxGateways = ['vnpay_sandbox', 'vnpay_sandbox_ipn'];
            if (!in_array($gateway, array_merge($bankGateways, $vnpayGateways), true)) {
                return ['ok' => false, 'message' => 'Cổng thanh toán không hợp lệ hoặc không được hỗ trợ đối soát tự động.'];
            }
            if (in_array($gateway, $demoGateways, true) && (!class_exists('App') || !App::isLocalDemoMode($this->db))) {
                return ['ok' => false, 'message' => 'Cổng thanh toán mô phỏng bị vô hiệu hóa ngoài môi trường Demo cục bộ được bật chủ động.'];
            }
            if (in_array($gateway, $remoteSandboxGateways, true)
                && (!class_exists('VnPayService') || !VnPayService::isConfigured() || !VnPayService::isSandboxUrl() || !VnPayService::isSandboxEnabled())) {
                return ['ok' => false, 'message' => 'Cổng VNPay Sandbox chưa được kích hoạt hợp lệ.'];
            }

            $rawOrderCode = $txRecord['order_code'] ?? null;
            if (!is_scalar($rawOrderCode) || is_bool($rawOrderCode)) {
                return ['ok' => false, 'message' => 'Thiếu mã đơn hàng đối chiếu hợp lệ từ cổng thanh toán.'];
            }
            $recordOrderCode = trim((string) $rawOrderCode);
            if ($recordOrderCode === '') {
                return ['ok' => false, 'message' => 'Thiếu mã đơn hàng đối chiếu hợp lệ từ cổng thanh toán.'];
            }

            $txAmount = Model::parseStrictVndAmount($txRecord['amount'] ?? null, true);
            if ($txAmount === null) {
                return ['ok' => false, 'message' => 'Số tiền giao dịch không hợp lệ (phải là số nguyên VND không âm trong giới hạn hệ thống).'];
            }
            if (!$this->tableExists('payment_transactions')) {
                $this->ensurePaymentTransactionsTable();
            }
        }

        $startedTx = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $startedTx = true;
        }

        try {
            $check = $this->db->prepare('SELECT id, order_code, total_amount, status, payment_method, ewallet_provider, payment_status FROM orders WHERE id = ?' . $this->forUpdateSuffix());
            $check->execute([$orderId]);
            $order = $check->fetch();
            if (!$order) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'];
            }

            if ($order['status'] === 'cancelled') {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => 'Không thể xác nhận đã thu tiền cho đơn hàng đã hủy.'];
            }
            if ($isManual && $order['payment_status'] !== 'paid' && !self::canManuallyConfirmPayment($order)) {
                if ($startedTx) {
                    $this->db->rollBack();
                }
                return ['ok' => false, 'message' => 'Đơn hàng chưa đủ điều kiện xác nhận thu tiền thủ công.'];
            }

            if (!$isManual) {
                $orderTotal = (int) $order['total_amount'];
                $orderMethod = strtolower((string) ($order['payment_method'] ?? ''));
                $orderProvider = strtolower(trim((string) ($order['ewallet_provider'] ?? '')));
                $isVnpayGateway = str_starts_with($gateway, 'vnpay');

                if (strcasecmp($recordOrderCode, (string) $order['order_code']) !== 0) {
                    if ($startedTx) {
                        $this->db->rollBack();
                    }
                    return ['ok' => false, 'message' => 'Mã đơn hàng trong giao dịch thanh toán không khớp với đơn hàng cần xác nhận.'];
                }

                if ($isVnpayGateway) {
                    $expectedProvider = match ($gateway) {
                        'vnpay_local_sandbox' => 'vnpay_local_sandbox',
                        'vnpay_sandbox', 'vnpay_sandbox_ipn' => 'vnpay_sandbox',
                        default => 'vnpay',
                    };
                    if ($orderMethod !== 'ewallet' || $orderProvider !== $expectedProvider) {
                        if ($startedTx) {
                            $this->db->rollBack();
                        }
                        return ['ok' => false, 'message' => 'Đơn hàng ví điện tử không khớp chế độ cổng VNPay (Sandbox/Live) của giao dịch.'];
                    }
                    if ($txAmount !== $orderTotal) {
                        if ($startedTx) {
                            $this->db->rollBack();
                        }
                        return ['ok' => false, 'message' => 'Số tiền giao dịch VNPay phải khớp chính xác tổng giá trị đơn hàng.'];
                    }
                } else {
                    if ($orderMethod !== 'vietqr') {
                        if ($startedTx) {
                            $this->db->rollBack();
                        }
                        return ['ok' => false, 'message' => 'Phương thức thanh toán của đơn hàng không khớp đối soát chuyển khoản VietQR.'];
                    }
                    if ($orderTotal > 0 && $txAmount < $orderTotal) {
                        if ($startedTx) {
                            $this->db->rollBack();
                        }
                        return ['ok' => false, 'message' => 'Số tiền giao dịch không đủ so với tổng giá trị đơn hàng.'];
                    }
                }

                $dupStmt = $this->db->prepare('SELECT order_id, gateway FROM payment_transactions WHERE external_tx_id = ? LIMIT 1');
                $dupStmt->execute([$extId]);
                $dupRow = $dupStmt->fetch();
                if ($dupRow) {
                    if ((int) $dupRow['order_id'] !== $orderId) {
                        if ($startedTx) {
                            $this->db->rollBack();
                        }
                        return ['ok' => false, 'message' => 'Mã giao dịch ngân hàng ' . $extId . ' đã được sử dụng cho một đơn hàng khác.'];
                    }
                    $existingFamily = self::gatewayProviderFamily(strtolower(trim((string) ($dupRow['gateway'] ?? ''))));
                    $incomingFamily = self::gatewayProviderFamily($gateway);
                    if ($existingFamily === '' || $existingFamily !== $incomingFamily) {
                        if ($startedTx) {
                            $this->db->rollBack();
                        }
                        return ['ok' => false, 'message' => 'Mã giao dịch ' . $extId . ' xung đột cổng thanh toán đã ghi nhận trước đó.'];
                    }
                    if ($order['payment_status'] !== 'paid') {
                        $this->db->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?")->execute([$orderId]);
                    }
                    if ($startedTx) {
                        $this->db->commit();
                    }
                    return ['ok' => true, 'message' => 'Đơn hàng đã được xác nhận thanh toán trước đó.'];
                }

                $ins = $this->db->prepare(
                    'INSERT INTO payment_transactions (order_id, gateway, external_tx_id, amount, description, raw_payload, paid_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                try {
                    $ins->execute([
                        $orderId,
                        $gateway,
                        $extId,
                        $txAmount,
                        mb_substr(trim((string) ($txRecord['description'] ?? '')), 0, 500, 'UTF-8') ?: null,
                        isset($txRecord['raw_payload']) ? (string) $txRecord['raw_payload'] : null,
                        !empty($txRecord['paid_at']) ? (string) $txRecord['paid_at'] : date('Y-m-d H:i:s'),
                    ]);
                } catch (PDOException $dupEx) {
                    if ((string) $dupEx->getCode() === '23000') {
                        if ($startedTx) {
                            $this->db->rollBack();
                        }
                        return ['ok' => false, 'message' => 'Mã giao dịch ' . $extId . ' đã được ghi nhận bởi tiến trình khác.'];
                    }
                    throw $dupEx;
                }
            }

            if ($order['payment_status'] === 'paid' && $isManual) {
                if ($startedTx) {
                    $this->db->commit();
                }
                return ['ok' => true, 'message' => 'Đơn hàng đã được xác nhận thanh toán trước đó.'];
            }

            $this->db->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?")->execute([$orderId]);
            $this->recordOrderLog(
                $orderId,
                (string) $order['status'],
                (string) $order['status'],
                !$isManual ? ('Xác nhận thanh toán tự động (' . $extId . ')') : 'Xác nhận đã thu tiền đơn hàng',
                $actor
            );
            if ($startedTx) {
                $this->db->commit();
            }
            return ['ok' => true, 'message' => 'Đã xác nhận thanh toán cho đơn hàng.'];
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrderModel::markOrderPaid failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'message' => 'Không thể xác nhận thanh toán lúc này. Vui lòng thử lại sau.'];
        }
    }

    public function requestCancelOrder(int $orderId, ?int $userId, string $reason): array
    {
        if ($orderId <= 0) {
            return ['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'];
        }

        $this->db->beginTransaction();
        try {
            // Luôn khóa hàng orders trước để đồng nhất thứ tự khóa với updateOrderStatus và handleCancelRequest
            $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ?' . $this->forUpdateSuffix());
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy đơn hàng.'];
            }
            if ($userId !== null && (int) $order['user_id'] !== $userId) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Bạn không có quyền gửi yêu cầu hủy đơn hàng này.'];
            }
            if ($userId === null) {
                $guestCodes = $_SESSION['bakemate_guest_orders'] ?? [];
                if (!empty($order['user_id']) || !is_array($guestCodes) || !in_array((string) $order['order_code'], $guestCodes, true)) {
                    $this->db->rollBack();
                    return ['ok' => false, 'message' => 'Bạn không có quyền gửi yêu cầu hủy đơn hàng này.'];
                }
            }
            if (!in_array((string) $order['status'], ['pending', 'preparing'], true)) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Đơn hàng đang giao, đã hoàn tất hoặc đã hủy nên không thể gửi yêu cầu hủy.'];
            }

            $pendingStmt = $this->db->prepare(
                "SELECT id FROM order_cancel_requests WHERE order_id = ? AND status = 'pending' LIMIT 1" . $this->forUpdateSuffix()
            );
            $pendingStmt->execute([$orderId]);
            if ($pendingStmt->fetch()) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Đơn hàng đã có yêu cầu hủy đang chờ xử lý.'];
            }

            $ins = $this->db->prepare('INSERT INTO order_cancel_requests (order_id, user_id, reason, status) VALUES (?, ?, ?, ?)');
            $ins->execute([$orderId, $userId, trim($reason) ?: 'Khách hàng gửi yêu cầu hủy trực tuyến', 'pending']);
            $this->db->commit();
            return ['ok' => true, 'message' => 'Đã gửi yêu cầu hủy đơn tới nhân viên BakeMate.'];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrderModel::requestCancelOrder failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'message' => 'Không thể gửi yêu cầu hủy đơn lúc này. Vui lòng thử lại sau.'];
        }
    }

    public function handleCancelRequest(int $requestId, string $decision, string $adminNote = '', ?array $actor = null): array
    {
        if ($requestId <= 0) {
            return ['ok' => false, 'message' => 'Không tìm thấy yêu cầu hủy đơn.'];
        }
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return ['ok' => false, 'message' => 'Quyết định xử lý yêu cầu hủy không hợp lệ.'];
        }
        $cleanNote = trim($adminNote);
        if ($decision === 'reject' && $cleanNote === '') {
            return ['ok' => false, 'message' => 'Vui lòng nhập lý do từ chối yêu cầu hủy đơn trước khi xác nhận.'];
        }

        // Tra cứu order_id không khóa trước, sau đó luôn khóa orders -> order_cancel_requests để tránh đảo thứ tự khóa (AB-BA deadlock)
        $lookup = $this->db->prepare('SELECT order_id FROM order_cancel_requests WHERE id = ? LIMIT 1');
        $lookup->execute([$requestId]);
        $orderId = (int) $lookup->fetchColumn();
        if ($orderId <= 0) {
            return ['ok' => false, 'message' => 'Không tìm thấy yêu cầu hủy đơn.'];
        }

        $this->db->beginTransaction();
        try {
            $ordStmt = $this->db->prepare('SELECT * FROM orders WHERE id = ?' . $this->forUpdateSuffix());
            $ordStmt->execute([$orderId]);
            $order = $ordStmt->fetch();
            if (!$order) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy đơn hàng liên quan.'];
            }

            $stmt = $this->db->prepare('SELECT * FROM order_cancel_requests WHERE id = ? AND order_id = ?' . $this->forUpdateSuffix());
            $stmt->execute([$requestId, $orderId]);
            $req = $stmt->fetch();
            if (!$req) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy yêu cầu hủy đơn.'];
            }
            if ((string) $req['status'] !== 'pending') {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Yêu cầu hủy đơn này đã được xử lý trước đó, không thể thao tác lặp lại.'];
            }

            $status = $decision === 'approve' ? 'approved' : 'rejected';
            $prevOrderStatus = (string) $order['status'];

            if ($status === 'rejected' && $prevOrderStatus === 'cancelled') {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Đơn hàng đã bị hủy trước đó nên không thể từ chối yêu cầu hủy.'];
            }

            if ($status === 'approved') {
                if (in_array($prevOrderStatus, ['shipping', 'completed'], true)) {
                    $this->db->rollBack();
                    return ['ok' => false, 'message' => 'Đơn hàng đang giao hoặc đã hoàn tất nên không thể duyệt hủy.'];
                }
                if ($prevOrderStatus !== 'cancelled') {
                    $this->restoreOrderStockInTx($orderId);
                    $this->restoreOrderCouponsInTx($order);
                    $this->db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$orderId]);
                }
            }

            $this->db->prepare('UPDATE order_cancel_requests SET status = ?, admin_note = ? WHERE id = ?')
                ->execute([$status, $cleanNote !== '' ? $cleanNote : null, $requestId]);

            $logNote = $status === 'approved'
                ? ('Duyệt yêu cầu hủy #' . $requestId . ($prevOrderStatus !== 'cancelled' ? ' và hoàn tồn kho' : ' (đơn đã hủy trước đó)') . ($cleanNote !== '' ? ': ' . $cleanNote : ''))
                : ('Từ chối yêu cầu hủy #' . $requestId . ': ' . $cleanNote);
            $this->recordOrderLog($orderId, $prevOrderStatus, $status === 'approved' ? 'cancelled' : $prevOrderStatus, $logNote, $actor);
            $this->db->commit();

            return [
                'ok' => true,
                'message' => $status === 'approved'
                    ? ($prevOrderStatus !== 'cancelled' ? 'Đã duyệt yêu cầu hủy đơn và hoàn tồn kho.' : 'Đã cập nhật duyệt yêu cầu hủy (đơn đã hủy trước đó).')
                    : 'Đã từ chối yêu cầu hủy đơn.',
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('OrderModel::handleCancelRequest failed [' . get_class($e) . ' code=' . (string) $e->getCode() . ']');
            return ['ok' => false, 'message' => 'Không thể xử lý yêu cầu hủy đơn lúc này. Vui lòng thử lại sau.'];
        }
    }
}
