<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(2);
}

$role = (string) ($argv[1] ?? '');
if (!in_array($role, ['staff', 'customer', 'admin'], true)) {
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

final class C05FakeUserModel
{
    public function __construct(private string $role) {}

    public function authenticate(string $identifier, string $password): array
    {
        return ['ok' => true, 'user' => [
            'id' => ['staff' => 3, 'customer' => 4, 'admin' => 1][$this->role],
            'role' => $this->role,
            'full_name' => 'QA ' . $this->role,
            'email' => $identifier,
            'phone' => '',
            'token_version' => 1,
        ]];
    }
}

final class C05FakeFavoritesModel
{
    public function mergeGuestWishlistToDb(int $userId): void {}
    public function mergeGuestRecipeFavoritesToDb(int $userId): void {}
}

final class C05LoginController extends AuthController
{
    public function __construct(private PDO $fixture, private string $role)
    {
        parent::__construct();
    }

    protected function model(string $modelName, ?PDO $db = null): object
    {
        return match ($modelName) {
            'UserModel' => new C05FakeUserModel($this->role),
            'OrderModel' => new OrderModel($this->fixture),
            'ContentModel', 'RecipeModel' => new C05FakeFavoritesModel(),
            default => throw new RuntimeException('Unexpected model: ' . $modelName),
        };
    }
}

session_save_path(sys_get_temp_dir());
session_start();
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'C05 isolated login probe';
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE products (id INTEGER PRIMARY KEY, name TEXT, stock_status TEXT, is_hidden INTEGER)');
$db->exec('CREATE TABLE product_variants (id INTEGER PRIMARY KEY, product_id INTEGER, option_index INTEGER, stock_qty INTEGER, price INTEGER)');
$db->exec('CREATE TABLE cart_items (id INTEGER PRIMARY KEY, user_id INTEGER, product_id INTEGER, option_index INTEGER, quantity INTEGER, recipe_group_id TEXT, is_selected INTEGER)');
$db->exec("INSERT INTO products VALUES (1, 'QA SKU', 'in_stock', 0)");
$db->exec('INSERT INTO product_variants VALUES (1, 1, 0, 20, 9000)');
if ($role === 'customer') {
    $db->exec("INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (4, 1, 0, 2, '', 1)");
}
$orders = new OrderModel($db);
$result = $orders->addItemToCart(null, 1, 0, 1);
if (empty($result['ok'])) {
    throw new RuntimeException('Guest add failed');
}

$_POST = ['identifier' => 'qa@example.invalid', 'password' => 'fixture-only-password'];
$_SERVER['HTTP_X_CSRF_TOKEN'] = Csrf::token();
register_shutdown_function(static function () use ($db, $role): void {
    $id = ['staff' => 3, 'customer' => 4, 'admin' => 1][$role];
    $stmt = $db->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $stmt->execute([$id]);
    fwrite(STDERR, 'cart_qty=' . $stmt->fetchColumn() . ';guest_cart=' . (isset($_SESSION['bakemate_cart']) ? 'present' : 'cleared') . PHP_EOL);
});

(new C05LoginController($db, $role))->ajaxLogin();
