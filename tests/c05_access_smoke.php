<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Isolated SQLite checks for the C05.2 ownership and legacy Session rules.
$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $path = $root . '/' . $dir . '/' . $class . '.php';
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

function checkAccess(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
DatabaseBootstrap::importSqliteSchema($db);

foreach (['product.wishlist', 'order.checkout', 'order.orderSuccess', 'order.orders'] as $route) {
    checkAccess(!in_array('guest', Rbac::PAGE_PERMISSIONS[$route], true), $route . ' denies Guest');
}
checkAccess(in_array('guest', Rbac::PAGE_PERMISSIONS['order.cart'], true), 'Guest cart remains available');
checkAccess(!in_array('staff', Rbac::PAGE_PERMISSIONS['order.checkout'], true), 'Staff cannot place customer orders');
checkAccess(in_array('admin', Rbac::PAGE_PERMISSIONS['order.checkout'], true), 'Admin COD role remains available');
checkAccess(Rbac::PAGE_PERMISSIONS['product.wishlist'] === ['customer'], 'product wishlist is Customer-only');

$orders = new OrderModel($db);
$_SESSION['bakemate_cart'] = [];
checkAccess(!empty($orders->addItemToCart(null, 1, 0, 2)['ok']), 'Guest can add to cart');
$orders->mergeGuestCartToDb(4);
checkAccess(!isset($_SESSION['bakemate_cart']) && (int) $db->query('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = 4')->fetchColumn() === 2, 'Guest cart transfers to Customer on login');
$insertOrder = $db->prepare("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, status) VALUES (?, ?, 'QA', '0900000000', 'HCM', 'Q1', 'P1', 'Test', 'pending')");
$insertOrder->execute(['QA-C05-CUST', 4]);
$insertOrder->execute(['QA-C05-OTHER', 1]);
checkAccess(count($orders->getOrdersForViewer(4, 'QA-C05-CUST')) === 1 && $orders->getOrdersForViewer(4, 'QA-C05-OTHER') === [], 'Customer sees only own order list');
checkAccess($orders->getOrderByCodeForViewer('QA-C05-OTHER', 4) === null, 'Customer cannot open another account order');

$_SESSION['bakemate_wishlist'] = [1];
$content = new ContentModel($db);
checkAccess($content->getWishlistIds(null) === [], 'legacy Guest wishlist is not displayed');
checkAccess(empty($content->toggleWishlist(null, 1)['ok']), 'Guest wishlist write rejected');
$content->mergeGuestWishlistToDb(1);
checkAccess(!isset($_SESSION['bakemate_wishlist']), 'legacy Guest wishlist is discarded on login');
checkAccess($content->getWishlistIds(1) === [], 'legacy Guest wishlist was not imported');
$content->toggleWishlist(1, 1);
checkAccess($content->getWishlistIds(1) === [1], 'authenticated wishlist still works');

$products = new ProductModel($db);
checkAccess(($products->addReview(1, null, 'Guest', 5, 'Guest review')['code'] ?? 0) === 401, 'Guest review rejected before insert');
$db->prepare("INSERT INTO product_reviews (product_id, user_id, reviewer_name, rating, comment, status) VALUES (1, 2, 'Owner', 5, 'Original', 'approved')")->execute();
$reviewId = (int) $db->lastInsertId();
$_SESSION['bakemate_my_reviews'] = [$reviewId];
checkAccess(($products->updateReview($reviewId, 1, 4, 'Changed')['code'] ?? 0) === 403, 'legacy Session cannot edit another account review');
checkAccess(($products->deleteReview($reviewId, 1)['code'] ?? 0) === 403, 'legacy Session cannot delete another account review');
checkAccess(!empty($products->updateReview($reviewId, 2, 4, 'Owner update')['ok']), 'review owner can still edit');
checkAccess((int) $db->query('SELECT COUNT(*) FROM product_reviews')->fetchColumn() === 1, 'review count unchanged by denied writes');
