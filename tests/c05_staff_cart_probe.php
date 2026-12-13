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

$role = (string) ($argv[1] ?? '');
$target = (string) ($argv[2] ?? '');
if (!in_array($role, ['guest', 'customer', 'staff', 'admin'], true)
    || !in_array($target, ['add', 'update', 'remove', 'removeCombo', 'select', 'selectGroup', 'removeSelected', 'clear', 'recipe'], true)) {
    exit(2);
}

session_save_path(sys_get_temp_dir());
session_start();
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'C05 isolated probe';

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, full_name TEXT, email TEXT, phone TEXT, role TEXT, token_version INTEGER, lock_until TEXT)');
$db->exec('CREATE TABLE cart_items (id INTEGER PRIMARY KEY)');
$db->exec("INSERT INTO users (id, full_name, email, phone, role, token_version) VALUES
    (1, 'QA Admin', 'admin@example.invalid', '', 'admin', 1),
    (3, 'QA Staff', 'staff@example.invalid', '', 'staff', 1),
    (4, 'QA Customer', 'customer@example.invalid', '', 'customer', 1)");
$property = new ReflectionProperty(Database::class, 'instance');
$property->setValue(null, $db);

if ($role !== 'guest') {
    $id = ['customer' => 4, 'staff' => 3, 'admin' => 1][$role];
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    Rbac::loginUser($stmt->fetch());
}

$_SERVER['HTTP_X_CSRF_TOKEN'] = Csrf::token();
$_POST = [
    'product_id' => 1,
    'option_index' => 0,
    'quantity' => 1,
    'recipe_group_id' => 'qa-c05-probe',
    'selected' => true,
    'targets' => ['ALL'],
    'items' => [['product_id' => 1, 'option_index' => 0, 'quantity' => 1]],
];

register_shutdown_function(static function () use ($db, $role): void {
    $rows = (int) $db->query('SELECT COUNT(*) FROM cart_items')->fetchColumn();
    $guestItems = count((array) ($_SESSION['bakemate_cart'] ?? []));
    fwrite(STDERR, "cart_rows={$rows};guest_items={$guestItems};role={$role}" . PHP_EOL);
});

if ($role !== 'staff') {
    Rbac::requireCartActorJson();
    echo json_encode(['status' => 'allowed', 'role' => $role]);
    exit;
}

if ($target === 'recipe') {
    (new RecipeController())->ajaxAddComboToCart();
}
$actions = [
    'add' => 'ajaxCartAdd',
    'update' => 'ajaxCartUpdate',
    'remove' => 'ajaxCartRemove',
    'removeCombo' => 'ajaxCartRemoveCombo',
    'select' => 'ajaxCartSelect',
    'selectGroup' => 'ajaxCartSelectGroup',
    'removeSelected' => 'ajaxCartRemoveSelected',
    'clear' => 'ajaxCartClear',
];
(new OrderController())->{$actions[$target]}();
