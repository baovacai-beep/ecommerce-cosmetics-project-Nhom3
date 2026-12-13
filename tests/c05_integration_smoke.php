<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $file = $root . '/' . $dir . '/' . $class . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
function checkIntegrated(bool $ok, string $label): void {
    if (!$ok) { throw new RuntimeException('FAIL: ' . $label); }
    echo 'PASS: ' . $label . PHP_EOL;
}

$mysql = getenv('BAKEMATE_C05_DRIVER') === 'mysql';
$fixture = 'bm_c05_integration_fixture';
if ($mysql) {
    if (getenv('BAKEMATE_C05_MYSQL_FIXTURE') !== '1') { exit(2); }
    $port = filter_var(getenv('BAKEMATE_C05_MYSQL_PORT'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1024, 'max_range' => 65535]]);
    if ($port === false) { exit(2); }
    $db = new PDO("mysql:host=127.0.0.1;port={$port};charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    DatabaseBootstrap::importSchema($db, $fixture);
} else {
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    DatabaseBootstrap::importSqliteSchema($db);
}

try {
    $products = new ProductModel($db);
    $content = new ContentModel($db);
    $orders = new OrderModel($db);
    $categoryId = $products->saveCategory(false, 0, 'QA Integration Category', 88, null, 'Fixture');
    $groupId = $products->saveCategory(true, 0, 'QA Integration Group', 88, $categoryId, '');
    checkIntegrated($categoryId > 0 && $groupId > 0, 'Admin category and group created');
    $products->saveCategory(true, $groupId, 'QA Integration Updated', 89, $categoryId, '');
    checkIntegrated((string) $db->query('SELECT name FROM subcategories WHERE id = ' . $groupId)->fetchColumn() === 'QA Integration Updated', 'Admin group update');
    try { $products->saveCategory(true, 0, 'Invalid Parent', 1, 999999, ''); checkIntegrated(false, 'invalid parent rejected'); }
    catch (InvalidArgumentException) { checkIntegrated(true, 'invalid parent rejected'); }
    try { $products->deleteCategory(false, $categoryId); checkIntegrated(false, 'category link protected'); }
    catch (InvalidArgumentException) { checkIntegrated(true, 'category link protected'); }
    $db->prepare('INSERT INTO product_subcategories (product_id, subcategory_id) VALUES (1, ?)')->execute([$groupId]);
    try { $products->deleteCategory(true, $groupId); checkIntegrated(false, 'group product link protected'); }
    catch (InvalidArgumentException) { checkIntegrated(true, 'group product link protected'); }
    try { $products->deleteAdminProduct(1); checkIntegrated(false, 'stocked product deletion protected'); }
    catch (InvalidArgumentException) { checkIntegrated(true, 'stocked product deletion protected'); }

    $variantStmt = $db->query('SELECT price, old_price FROM product_variants WHERE product_id = 1 AND option_index = 0');
    $variant = $variantStmt->fetch();
    $regular = max((int) $variant['price'], (int) $variant['old_price']) + 1000;
    $sale = $regular - 500;
    $products->saveVariantPromotion(1, 0, $regular, $sale, (int) $variant['price'], (int) $variant['old_price']);
    $after = $db->query('SELECT price, old_price FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetch();
    checkIntegrated((int) $after['price'] === $sale && (int) $after['old_price'] === $regular, 'SKU promotion saved');
    try { $products->saveVariantPromotion(1, 0, $regular + 100, $sale, (int) $variant['price'], (int) $variant['old_price']); checkIntegrated(false, 'stale SKU price rejected'); }
    catch (InvalidArgumentException) { checkIntegrated(true, 'stale SKU price rejected'); }

    $_SESSION['bakemate_cart'] = [];
    checkIntegrated(!empty($orders->addItemToCart(null, 1, 0, 2, 'qa-recipe')['ok']), 'Guest recipe combo enters cart');
    $orders->mergeGuestCartToDb(4);
    checkIntegrated(!isset($_SESSION['bakemate_cart']) && (int) $db->query('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = 4 AND recipe_group_id = ' . $db->quote('qa-recipe'))->fetchColumn() === 2, 'Recipe combo survives Customer login');

    $contactId = $content->saveContact(['full_name' => 'QA Fixture', 'email' => 'qa@example.test', 'topic' => 'QA', 'message' => 'Fixture support chat'], 4);
    checkIntegrated($content->getContactThreadForCustomer($contactId, 1) === null, 'Customer cannot read another support thread');
    checkIntegrated(!empty($content->addContactMessage($contactId, ['id' => 4, 'role' => 'customer', 'full_name' => 'QA Customer'], 'Customer message', true)['ok']), 'Customer chat message stored');
    checkIntegrated(!empty($content->addContactMessage($contactId, ['id' => 3, 'role' => 'staff', 'full_name' => 'QA Staff'], 'Staff reply')['ok']), 'Staff chat reply stored');
    $content->updateContact($contactId, 'in_progress', 'Internal only', 3);
    $thread = $content->getContactThreadForCustomer($contactId, 4);
    checkIntegrated(count($thread['messages'] ?? []) === 2 && !array_key_exists('staff_reply', $thread['contact'] ?? []), 'Customer sees both chat messages, not internal note');

    $today = date('Y-m-d');
    $db->prepare("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, status, payment_status, total_amount, created_at) VALUES ('QA-INT-PAID', 4, 'QA', '0900000000', 'HCM', 'Q1', 'P1', 'Test', 'completed', 'paid', 10000, ?)")->execute([$today . ' 12:00:00']);
    $orderId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, variant_label, unit_price, quantity, line_total) VALUES (?, 1, 'Fixture', 'Default', 1000, 2, 2000)")->execute([$orderId]);
    $stats = $content->getDashboardStats('custom', $today, $today);
    checkIntegrated((int) ($stats['paid_revenue'] ?? 0) === 10000, 'Dashboard custom date includes paid revenue');
    checkIntegrated(array_map('intval', array_column($products->getBestsellingProducts(), 'id')) === [1], 'Bestsellers use completed order');
} finally {
    if ($mysql) { $db->exec("DROP DATABASE IF EXISTS `{$fixture}`"); }
}
