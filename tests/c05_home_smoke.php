<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Isolated SQLite checks for featured, completed-order bestseller, origin and seed image rules.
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
function checkHome(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
DatabaseBootstrap::importSqliteSchema($db);
$model = new ProductModel($db);
$front = array_values(array_filter($model->getCatalog([], false), static fn(array $p): bool => (int) $p['id'] === 1))[0]['primary_image'] ?? '';
checkHome(str_ends_with((string) $front, 'bot-mi-baker-s-choice-so-8-2.webp'), 'Baker Choice front image is primary in seed');

$db->exec('UPDATE products SET is_featured = 0');
checkHome($model->getFeaturedProducts() === [], 'featured section has honest empty state');
$db->exec('UPDATE products SET is_featured = 1 WHERE id = 1');
checkHome(array_column($model->getFeaturedProducts(), 'id') === [1], 'featured section uses is_featured');

$db->exec('DELETE FROM order_items');
$db->exec('DELETE FROM orders');
checkHome($model->getBestsellingProducts() === [], 'bestsellers empty without completed orders');
$insertOrder = $db->prepare("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, status) VALUES (?, 1, 'QA', '0900000000', 'HCM', 'Q1', 'P1', 'Test', ?)");
$insertItem = $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, variant_label, unit_price, quantity, line_total) VALUES (?, ?, 'Fixture', 'Default', 1000, ?, 1000)");
foreach ([['QA-COMPLETED', 'completed', 1, 3], ['QA-COMPLETED-2', 'completed', 2, 1], ['QA-PENDING', 'pending', 2, 50], ['QA-CANCELLED', 'cancelled', 2, 50]] as [$code, $status, $productId, $quantity]) {
    $insertOrder->execute([$code, $status]);
    $insertItem->execute([(int) $db->lastInsertId(), $productId, $quantity]);
}
checkHome(array_map('intval', array_column($model->getBestsellingProducts(), 'id')) === [1, 2], 'only completed order quantities determine bestseller rank');
$db->exec('UPDATE products SET is_hidden = 1 WHERE id = 1');
checkHome(array_map('intval', array_column($model->getBestsellingProducts(), 'id')) === [2], 'hidden products are excluded');

$combined = $model->getCatalog(['origin' => ['Việt Nam'], 'category' => ['Nguyên liệu']], false);
checkHome($combined !== [] && count($combined) < count($model->getCatalog([], false)), 'origin and category filters combine');
checkHome($model->getCatalog(['origin' => ['not-an-origin']], false) === [], 'origin filter empty state');
