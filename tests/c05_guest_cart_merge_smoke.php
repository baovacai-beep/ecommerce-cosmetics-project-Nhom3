<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(2);
}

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

function checkCart(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

session_save_path(sys_get_temp_dir());
session_start();
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, stock_status TEXT, is_hidden INTEGER)');
$db->exec('CREATE TABLE product_variants (id INTEGER PRIMARY KEY, product_id INTEGER, option_index INTEGER, stock_qty INTEGER, price INTEGER)');
$db->exec('CREATE TABLE cart_items (id INTEGER PRIMARY KEY, user_id INTEGER, product_id INTEGER, option_index INTEGER, quantity INTEGER, recipe_group_id TEXT, is_selected INTEGER)');
$db->exec("INSERT INTO products VALUES (1, 'QA SKU', 'in_stock', 0)");
$db->exec('INSERT INTO product_variants VALUES (1, 1, 0, 20, 9000)');
(new ReflectionProperty(Database::class, 'instance'))->setValue(null, $db);

$orders = new OrderModel($db);
$auth = new AuthController();
$merge = new ReflectionMethod(AuthController::class, 'mergeGuestCartAfterLogin');

checkCart(!empty($orders->addItemToCart(null, 1, 0, 1)['ok']), 'Guest can add a real cart item');
$merge->invoke($auth, ['id' => 3, 'role' => 'staff']);
checkCart((int) $db->query('SELECT COUNT(*) FROM cart_items WHERE user_id = 3')->fetchColumn() === 0, 'Guest item is not imported into Staff cart');
checkCart(!isset($_SESSION['bakemate_cart']), 'Guest item is discarded after Staff login');

$db->exec('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (4, 1, 0, 2, \'\', 1)');
checkCart(!empty($orders->addItemToCart(null, 1, 0, 1)['ok']), 'Guest can rebuild cart before Customer login');
$merge->invoke($auth, ['id' => 4, 'role' => 'customer']);
checkCart((int) $db->query('SELECT quantity FROM cart_items WHERE user_id = 4')->fetchColumn() === 3, 'Customer cart preserves two existing items and merges one Guest item');
checkCart(!isset($_SESSION['bakemate_cart']), 'Guest cart is cleared after Customer merge');
checkCart(!empty($orders->addItemToCart(4, 1, 0, 1)['ok'])
    && (int) $db->query('SELECT quantity FROM cart_items WHERE user_id = 4')->fetchColumn() === 4,
    'Customer can add another item after login');

checkCart(!empty($orders->addItemToCart(null, 1, 0, 1)['ok']), 'Guest can add before Admin login');
$merge->invoke($auth, ['id' => 1, 'role' => 'admin']);
checkCart((int) $db->query('SELECT quantity FROM cart_items WHERE user_id = 1')->fetchColumn() === 1, 'Admin cart still accepts Guest item');
checkCart(!empty($orders->addItemToCart(1, 1, 0, 1)['ok'])
    && (int) $db->query('SELECT quantity FROM cart_items WHERE user_id = 1')->fetchColumn() === 2,
    'Admin can add another item after login');
