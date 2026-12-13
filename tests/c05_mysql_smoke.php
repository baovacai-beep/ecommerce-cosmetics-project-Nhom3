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
function checkMysql(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

$port = filter_var(getenv('BAKEMATE_C05_MYSQL_PORT') ?: '13307', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1024, 'max_range' => 65535]]);
if ($port === false) { exit(2); }
$db = new PDO("mysql:host=127.0.0.1;port={$port};charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$fixtureName = 'bm_c05_fixture_20261213';
try {
    DatabaseBootstrap::importSchema($db, $fixtureName);
    $products = new ProductModel($db);
    $front = array_values(array_filter($products->getCatalog([], false), static fn(array $p): bool => (int) $p['id'] === 1))[0]['primary_image'] ?? '';
    checkMysql(str_ends_with((string) $front, 'bot-mi-baker-s-choice-so-8-2.webp'), 'seed front image on MariaDB');
    checkMysql($products->getBestsellingProducts() === [], 'no fabricated sales on MariaDB');
    $db->exec("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, status) VALUES ('QA-C05-ONLY', 1, 'QA', '0900000000', 'HCM', 'Q1', 'P1', 'Test', 'completed')");
    $orderId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, variant_label, unit_price, quantity, line_total) VALUES (?, 1, 'Fixture', 'Default', 1000, 2, 2000)")->execute([$orderId]);
    checkMysql(array_map('intval', array_column($products->getBestsellingProducts(), 'id')) === [1], 'completed order drives bestseller on MariaDB');
    $db->exec('UPDATE products SET is_hidden = 1 WHERE id = 1');
    checkMysql($products->getBestsellingProducts() === [], 'hidden product excluded on MariaDB');
    $combined = $products->getCatalog(['origin' => ['Việt Nam'], 'category' => ['Nguyên liệu']], false);
    checkMysql($combined !== [] && count($combined) < count($products->getCatalog([], false)), 'origin and category filters combine on MariaDB');
    checkMysql($products->getCatalog(['origin' => ['not-an-origin']], false) === [], 'origin empty state on MariaDB');
} finally {
    $db->exec("DROP DATABASE IF EXISTS `{$fixtureName}`");
}
