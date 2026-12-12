<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || getenv('BAKEMATE_C05_MYSQL_FIXTURE') !== '1') {
    exit(2);
}

// Run only against the isolated MariaDB fixture on 127.0.0.1:13307.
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
function checkAccessMysql(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

$port = filter_var(getenv('BAKEMATE_C05_MYSQL_PORT') ?: '13307', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1024, 'max_range' => 65535]]);
if ($port === false) { exit(2); }
$db = new PDO("mysql:host=127.0.0.1;port={$port};charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$fixtureName = 'bm_c05_access_fixture_20261213';
try {
    DatabaseBootstrap::importSchema($db, $fixtureName);
    $content = new ContentModel($db);
    $products = new ProductModel($db);
    $_SESSION['bakemate_wishlist'] = [1];
    checkAccessMysql($content->getWishlistIds(null) === [], 'Guest wishlist hidden on MariaDB');
    checkAccessMysql(empty($content->toggleWishlist(null, 1)['ok']), 'Guest wishlist write denied on MariaDB');
    $content->mergeGuestWishlistToDb(1);
    checkAccessMysql($content->getWishlistIds(1) === [], 'legacy Guest wishlist not merged on MariaDB');
    $content->toggleWishlist(1, 1);
    checkAccessMysql($content->getWishlistIds(1) === [1], 'Customer wishlist write works on MariaDB');
    checkAccessMysql(($products->addReview(1, null, 'Guest', 5, 'Guest review')['code'] ?? 0) === 401, 'Guest review denied on MariaDB');
    $db->exec("INSERT INTO product_reviews (product_id, user_id, reviewer_name, rating, comment, status) VALUES (1, 2, 'Owner', 5, 'Original', 'approved')");
    $reviewId = (int) $db->lastInsertId();
    $_SESSION['bakemate_my_reviews'] = [$reviewId];
    checkAccessMysql(($products->updateReview($reviewId, 1, 4, 'Changed')['code'] ?? 0) === 403, 'Session cannot override review ownership on MariaDB');
    checkAccessMysql(!empty($products->updateReview($reviewId, 2, 4, 'Owner update')['ok']), 'review owner can edit on MariaDB');
} finally {
    $db->exec("DROP DATABASE IF EXISTS `{$fixtureName}`");
}
