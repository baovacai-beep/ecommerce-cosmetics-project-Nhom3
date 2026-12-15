<?php
declare(strict_types=1);

/**
 * C09 Quality Enhancement Regression Suite
 *
 * Kiểm thử cô lập (MariaDB tạm + SQLite in-memory + HTTP loopback cô lập):
 *  - C09-BE-01: Chống race condition đặt đơn trùng cùng Customer, tranh SKU cuối,
 *               nhiều dòng + combo + unselected, biến động giỏ, rollback, RBAC HTTP.
 *  - C09-BE-02: Hoàn lượt voucher khi hủy đơn chưa thanh toán (updateOrderStatus &
 *               handleCancelRequest), 2 voucher, hủy lặp, hủy đồng thời, đơn đã paid,
 *               VNPay Sandbox, voucher hết hạn/tắt/xóa/chặn đổi mã, chính sách CHAOBANMOI.
 *  - C09-FE-01 / C09-FE-02: Xác minh hợp đồng markup/JS chống stale response & A11y.
 *
 * Tự động xóa database tạm sau khi chạy; không chạm database thật hay Hosting.
 */

$root = dirname(__DIR__);
require_once $root . '/core/App.php';
require_once $root . '/core/Database.php';
require_once $root . '/core/Model.php';
require_once $root . '/core/ShippingService.php';
require_once $root . '/core/VietQrBankService.php';
require_once $root . '/core/VnPayService.php';
require_once $root . '/models/OrderModel.php';
require_once $root . '/models/ContentModel.php';

// Chế độ worker cho bài test đa tiến trình MariaDB (được spawn bởi chính script này)
if (isset($argv[1]) && in_array($argv[1], ['--worker-place', '--worker-cancel', '--worker-save-coupon'], true)) {
    $mode = $argv[1];
    $dbName = (string) ($argv[2] ?? '');
    $barrierFile = (string) ($argv[3] ?? '');
    $arg4 = (int) ($argv[4] ?? 0);
    $arg5 = (string) ($argv[5] ?? '');
    $arg6 = (string) ($argv[6] ?? '');

    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname={$dbName};charset=utf8mb4",
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Chờ đến khi file barrier xuất hiện để cả 2 tiến trình lao vào transaction cùng thời điểm
    if ($barrierFile !== '' && $barrierFile !== '-') {
        $deadline = microtime(true) + 10.0;
        while (!is_file($barrierFile) && microtime(true) < $deadline) {
            usleep(5000);
        }
    }

    if ($mode === '--worker-place') {
        $orderModel = new OrderModel($pdo);
        $_SESSION = [];
        if ($arg6 !== '') {
            $_SESSION['bakemate_coupons'] = ['product' => $arg6, 'shipping' => null];
        }
        $res = $orderModel->placeOrder([
            'customer_name' => 'QA Concurrent',
            'customer_phone' => '0901234567',
            'customer_email' => 'qa.concurrent@example.com',
            'province' => 'TP. Hồ Chí Minh',
            'district' => 'Quận 3',
            'ward' => 'Phường Võ Thị Sáu',
            'street_address' => '59C Nguyễn Đình Chiểu',
            'shipping_method' => 'pickup',
            'payment_method' => 'cod',
            'accept_terms' => true,
            'note' => 'Worker ' . $arg5,
        ], $arg4);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit(0);
    }

    if ($mode === '--worker-cancel') {
        $orderModel = new OrderModel($pdo);
        $res = $orderModel->updateOrderStatus(
            $arg4,
            'cancelled',
            ['id' => 1, 'name' => 'QA Admin', 'role' => 'admin'],
            'Concurrent cancel ' . $arg5
        );
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit(0);
    }

    if ($mode === '--worker-save-coupon') {
        $contentModel = new ContentModel($pdo);
        $payload = json_decode(base64_decode($arg5, true) ?: '{}', true);
        $res = $contentModel->saveCoupon(is_array($payload) ? $payload : []);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit(0);
    }
    exit(1);
}

$passed = 0;
$failed = 0;
$skipped = 0;

function assertCheck(bool $cond, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}" . ($detail !== '' ? " ({$detail})" : '') . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$label}" . ($detail !== '' ? " ({$detail})" : '') . PHP_EOL;
    }
}

function noteSkip(string $label, string $reason): void
{
    global $skipped;
    $skipped++;
    echo "[SKIP] {$label} ({$reason})" . PHP_EOL;
}

function buildOrderPayload(array $overrides = []): array
{
    return array_merge([
        'customer_name' => 'Khách Hàng QA',
        'customer_phone' => '0908887776',
        'customer_email' => 'qa.customer@example.com',
        'province' => 'TP. Hồ Chí Minh',
        'district' => 'Quận 3',
        'ward' => 'Phường Võ Thị Sáu',
        'street_address' => '59C Nguyễn Đình Chiểu',
        'shipping_method' => 'fast',
        'payment_method' => 'cod',
        'accept_terms' => true,
        'note' => 'QA C09',
    ], $overrides);
}

function createSqliteSeedDb(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, email TEXT UNIQUE, phone TEXT, password_hash TEXT, role TEXT DEFAULT "customer")');
    $pdo->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)');
    $pdo->exec('CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, name TEXT, is_perishable INTEGER DEFAULT 0, is_hidden INTEGER DEFAULT 0, stock_status TEXT DEFAULT "in_stock")');
    $pdo->exec('CREATE TABLE product_variants (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER, option_index INTEGER, short_label TEXT, price INTEGER, old_price INTEGER, stock_qty INTEGER)');
    $pdo->exec('CREATE TABLE product_images (id INTEGER PRIMARY KEY AUTOINCREMENT, product_id INTEGER, image_path TEXT, sort_order INTEGER DEFAULT 0)');
    $pdo->exec('CREATE TABLE recipes (id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT UNIQUE, title TEXT, image_path TEXT)');
    $pdo->exec('CREATE TABLE coupons (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT UNIQUE, discount_scope TEXT, discount_type TEXT, discount_value INTEGER, min_subtotal INTEGER DEFAULT 0, usage_limit INTEGER DEFAULT 100, used_count INTEGER DEFAULT 0, is_active INTEGER DEFAULT 1, expired_at TEXT NULL, description TEXT)');
    $pdo->exec('CREATE TABLE cart_items (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, product_id INTEGER, option_index INTEGER, quantity INTEGER, recipe_group_id TEXT NULL, is_selected INTEGER DEFAULT 1)');
    $pdo->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, order_code TEXT UNIQUE, user_id INTEGER NULL, customer_name TEXT, customer_phone TEXT, customer_email TEXT NULL, province TEXT, district TEXT, ward TEXT, street_address TEXT, zone_type TEXT, shipping_method TEXT, shipping_method_label TEXT, shipping_fee INTEGER, payment_method TEXT, ewallet_provider TEXT NULL, payment_status TEXT, product_coupon_code TEXT NULL, shipping_coupon_code TEXT NULL, subtotal INTEGER, discount_product INTEGER, discount_shipping INTEGER, total_amount INTEGER, note TEXT NULL, status TEXT DEFAULT "pending", created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
    $pdo->exec('CREATE TABLE order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, product_id INTEGER, product_name TEXT, variant_label TEXT, option_index INTEGER, unit_price INTEGER, quantity INTEGER, line_total INTEGER, recipe_group_id TEXT NULL, is_perishable INTEGER DEFAULT 0)');
    $pdo->exec('CREATE TABLE order_cancel_requests (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, user_id INTEGER NULL, reason TEXT, status TEXT DEFAULT "pending", admin_note TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
    $pdo->exec('CREATE TABLE order_status_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, from_status TEXT NULL, to_status TEXT, note TEXT NULL, actor_id INTEGER NULL, actor_name TEXT NULL, actor_role TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');
    $pdo->exec('CREATE TABLE payment_transactions (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, order_code TEXT NOT NULL, gateway TEXT NOT NULL, external_tx_id TEXT NOT NULL UNIQUE, amount INTEGER NOT NULL, description TEXT NULL, paid_at TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP)');

    $pdo->exec("INSERT INTO users (id, name, email, phone, password_hash, role) VALUES
        (1, 'Admin QA', 'admin.qa@example.com', '0901111111', 'x', 'admin'),
        (2, 'Customer A', 'cust.a@example.com', '0902222222', 'x', 'customer'),
        (3, 'Customer B', 'cust.b@example.com', '0903333333', 'x', 'customer'),
        (4, 'Staff QA', 'staff.qa@example.com', '0904444444', 'x', 'staff')");
    $pdo->exec("INSERT INTO categories (id, name) VALUES (1, 'Bột làm bánh')");
    $pdo->exec("INSERT INTO products (id, category_id, name, is_perishable, is_hidden, stock_status) VALUES
        (1, 1, 'Bột mì số 8', 0, 0, 'in_stock'),
        (2, 1, 'Đường bột làm bánh', 0, 0, 'in_stock'),
        (3, 1, 'Kem tươi lạnh', 1, 0, 'in_stock')");
    $pdo->exec("INSERT INTO product_variants (id, product_id, option_index, short_label, price, old_price, stock_qty) VALUES
        (1, 1, 0, '500g', 25000, 28000, 20),
        (2, 2, 0, '500g', 30000, 32000, 15),
        (3, 3, 0, '250ml', 45000, 50000, 10)");
    $pdo->exec("INSERT INTO recipes (id, slug, title, image_path) VALUES (1, 'recipe-bong-lan', 'Bông lan trứng muối', 'images/about-baking.jpg')");
    $pdo->exec("INSERT INTO coupons (id, code, discount_scope, discount_type, discount_value, min_subtotal, usage_limit, used_count, is_active, expired_at, description) VALUES
        (1, 'CHAOBANMOI', 'product', 'percent', 10, 0, 100, 0, 1, NULL, 'Giảm 10% đơn đầu'),
        (2, 'FREESHIP20', 'shipping', 'fixed', 20000, 0, 100, 0, 1, NULL, 'Miễn phí ship 20K'),
        (3, 'EXPIRED10', 'product', 'fixed', 5000, 0, 10, 0, 1, '2020-01-01 00:00:00', 'Hết hạn'),
        (4, 'ONELIMIT', 'product', 'fixed', 5000, 0, 1, 0, 1, NULL, 'Giới hạn 1 lượt')");

    return $pdo;
}

function runCoreModelSuite(PDO $db, string $driverLabel): void
{
    $orderModel = new OrderModel($db);
    $contentModel = new ContentModel($db);
    $adminActor = ['id' => 1, 'name' => 'Admin QA', 'role' => 'admin'];

    // --- BE-01.3: Nhiều dòng + combo công thức + sản phẩm không được chọn ---
    $_SESSION = [];
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([2]);
    $db->prepare("INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES
        (2, 1, 0, 2, NULL, 1),
        (2, 2, 0, 1, 'recipe-bong-lan', 1),
        (2, 3, 0, 1, NULL, 0)")->execute();

    $stock1Before = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $stock2Before = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 2 AND option_index = 0')->fetchColumn();
    $stock3Before = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 3 AND option_index = 0')->fetchColumn();

    $resCombo = $orderModel->placeOrder(buildOrderPayload(['shipping_method' => 'pickup']), 2);
    $orderRow = $resCombo['ok'] ? $orderModel->getOrderByCode((string) $resCombo['order_code']) : null;
    $remainingCart = $db->query('SELECT product_id, is_selected FROM cart_items WHERE user_id = 2')->fetchAll();
    $stock1After = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $stock2After = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 2 AND option_index = 0')->fetchColumn();
    $stock3After = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 3 AND option_index = 0')->fetchColumn();
    $comboItemHasGroup = false;
    foreach (($orderRow['items'] ?? []) as $oi) {
        if ((int) $oi['product_id'] === 2 && (string) ($oi['recipe_group_id'] ?? '') === 'recipe-bong-lan') {
            $comboItemHasGroup = true;
        }
    }
    assertCheck(
        !empty($resCombo['ok'])
        && count($orderRow['items'] ?? []) === 2
        && $comboItemHasGroup
        && count($remainingCart) === 1
        && (int) $remainingCart[0]['product_id'] === 3
        && (int) $remainingCart[0]['is_selected'] === 0
        && $stock1After === $stock1Before - 2
        && $stock2After === $stock2Before - 1
        && $stock3After === $stock3Before,
        "[{$driverLabel}] BE-01 multi-line + recipe combo preserves unselected item & exact stock"
    );

    // Cancel that order to keep user 2 eligible for first-order coupon test later
    $orderModel->updateOrderStatus((int) $orderRow['id'], 'cancelled', $adminActor, 'Cleanup combo test');

    // --- BE-01.4: Rollback khi tồn kho không đủ ở sản phẩm thứ 2 ---
    $_SESSION = [];
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([2]);
    $db->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (2, 1, 0, 1, NULL, 1), (2, 2, 0, 99, NULL, 1)')->execute();
    $ordersBeforeRb = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stock1PreRb = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $resRbStock = $orderModel->placeOrder(buildOrderPayload(['shipping_method' => 'pickup']), 2);
    $ordersAfterRb = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stock1PostRb = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $cartAfterRb = (int) $db->query('SELECT COUNT(*) FROM cart_items WHERE user_id = 2 AND is_selected = 1')->fetchColumn();
    assertCheck(
        empty($resRbStock['ok'])
        && (int) ($resRbStock['code'] ?? 0) === 409
        && $ordersAfterRb === $ordersBeforeRb
        && $stock1PostRb === $stock1PreRb
        && $cartAfterRb === 2,
        "[{$driverLabel}] BE-01 rollback on insufficient stock leaves orders/stock/cart intact"
    );

    // --- BE-01.5: Rollback khi voucher không hợp lệ ---
    $_SESSION = ['bakemate_coupons' => ['product' => 'EXPIRED10', 'shipping' => null]];
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([2]);
    $db->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (2, 1, 0, 1, NULL, 1)')->execute();
    $stock1PreVoucherRb = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $resRbVoucher = $orderModel->placeOrder(buildOrderPayload(['shipping_method' => 'pickup']), 2);
    $stock1PostVoucherRb = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $cartAfterVoucherRb = (int) $db->query('SELECT COUNT(*) FROM cart_items WHERE user_id = 2 AND is_selected = 1')->fetchColumn();
    assertCheck(
        empty($resRbVoucher['ok'])
        && (int) ($resRbVoucher['code'] ?? 0) === 409
        && $stock1PostVoucherRb === $stock1PreVoucherRb
        && $cartAfterVoucherRb === 1,
        "[{$driverLabel}] BE-01 rollback on expired/invalid voucher leaves stock & cart intact"
    );

    // --- BE-01.6: Staff bị chặn ở tầng Model ---
    $_SESSION = [];
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([4]);
    $db->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (4, 1, 0, 1, NULL, 1)')->execute();
    $resStaff = $orderModel->placeOrder(buildOrderPayload(['shipping_method' => 'pickup']), 4);
    assertCheck(
        empty($resStaff['ok']) && (int) ($resStaff['code'] ?? 0) === 403,
        "[{$driverLabel}] BE-01 staff blocked from placeOrder (403)"
    );
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([4]);

    // --- BE-02.1 + BE-02.4 + BE-02.9: Đặt đơn dùng 2 voucher (CHAOBANMOI + FREESHIP20), hủy trực tiếp, kiểm tra CHAOBANMOI dùng lại được ---
    $_SESSION = [];
    $p1Price = max(1, (int) $db->query('SELECT price FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn());
    $qtyForFreeship = max(2, (int) ceil(200000 / $p1Price));
    $db->prepare('UPDATE product_variants SET stock_qty = ? WHERE product_id = 1 AND option_index = 0')->execute([$qtyForFreeship + 20]);
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([2]);
    $db->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (2, 1, 0, ?, NULL, 1)')->execute([$qtyForFreeship]);
    $subForFreeship = $p1Price * $qtyForFreeship;
    $applyP = $orderModel->applyCouponCode('CHAOBANMOI', $subForFreeship, 2, 'cust.a@example.com', '0902222222');
    $applyS = $orderModel->applyCouponCode('FREESHIP20', $subForFreeship, 2, 'cust.a@example.com', '0902222222');
    $c1Pre = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
    $c2Pre = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();
    $stockBeforeTwo = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();

    $resTwoV = $orderModel->placeOrder(buildOrderPayload([
        'customer_email' => 'cust.a@example.com',
        'customer_phone' => '0902222222',
        'shipping_method' => 'fast',
    ]), 2);
    $ordTwoV = $resTwoV['ok'] ? $orderModel->getOrderByCode((string) $resTwoV['order_code']) : null;
    $c1Mid = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
    $c2Mid = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();

    // Khi đơn đầu đang pending, CHAOBANMOI phải bị từ chối cho khách này
    $applyWhilePending = $orderModel->applyCouponCode('CHAOBANMOI', 50000, 2, 'cust.a@example.com', '0902222222');

    // Hủy trực tiếp qua updateOrderStatus
    $cancelTwoV = $orderModel->updateOrderStatus((int) $ordTwoV['id'], 'cancelled', $adminActor, 'Hủy đơn COD 2 voucher');
    $c1After = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
    $c2After = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();
    $stockAfterTwo = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $payStatusTwo = (string) $db->query('SELECT payment_status FROM orders WHERE id = ' . (int) $ordTwoV['id'])->fetchColumn();

    // Hủy lặp lần 2 cùng luồng -> không hoàn lặp
    $cancelRepeatSame = $orderModel->updateOrderStatus((int) $ordTwoV['id'], 'cancelled', $adminActor, 'Hủy lặp');
    $c1AfterRepeat = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
    $c2AfterRepeat = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();
    $stockAfterRepeat = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();

    // Sau khi hủy đơn đầu, khách hàng mới lại đủ điều kiện CHAOBANMOI
    $applyAfterCancel = $orderModel->applyCouponCode('CHAOBANMOI', 50000, 2, 'cust.a@example.com', '0902222222');
    $_SESSION = [];

    assertCheck(
        !empty($applyP['ok']) && !empty($applyS['ok']) && !empty($resTwoV['ok'])
        && $c1Mid === $c1Pre + 1 && $c2Mid === $c2Pre + 1
        && empty($applyWhilePending['ok'])
        && !empty($cancelTwoV['ok'])
        && $c1After === $c1Pre && $c2After === $c2Pre
        && $stockAfterTwo === $stockBeforeTwo
        && $payStatusTwo === 'unpaid'
        && !empty($cancelRepeatSame['ok'])
        && $c1AfterRepeat === $c1Pre && $c2AfterRepeat === $c2Pre
        && $stockAfterRepeat === $stockBeforeTwo
        && !empty($applyAfterCancel['ok']),
        "[{$driverLabel}] BE-02 dual-voucher cancel + idempotent repeat + CHAOBANMOI first-order re-eligibility"
    );

    // --- BE-02.2 + BE-02.3: handleCancelRequest reject (không hoàn) vs approve (hoàn 1 lượt) + cross-path repeat ---
    $_SESSION = [];
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([2]);
    $db->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (2, 1, 0, 1, NULL, 1)')->execute();
    $orderModel->applyCouponCode('CHAOBANMOI', 25000, 2, 'cust.a@example.com', '0902222222');
    $resReqOrd = $orderModel->placeOrder(buildOrderPayload([
        'customer_email' => 'cust.a@example.com',
        'customer_phone' => '0902222222',
        'shipping_method' => 'pickup',
    ]), 2);
    $ordReq = $orderModel->getOrderByCode((string) $resReqOrd['order_code']);
    $cPreReq = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();

    // Tạo yêu cầu hủy 1 và Admin từ chối -> KHÔNG hoàn lượt
    $db->prepare("INSERT INTO order_cancel_requests (order_id, user_id, reason, status) VALUES (?, 2, 'Đổi ý 1', 'pending')")->execute([(int) $ordReq['id']]);
    $reqId1 = (int) $db->lastInsertId();
    $rejRes = $orderModel->handleCancelRequest($reqId1, 'reject', 'Đơn đang đóng gói', $adminActor);
    $cAfterRej = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
    $stAfterRej = (string) $db->query('SELECT status FROM orders WHERE id = ' . (int) $ordReq['id'])->fetchColumn();

    // Tạo yêu cầu hủy 2 và Admin duyệt -> hoàn đúng 1 lượt
    $db->prepare("INSERT INTO order_cancel_requests (order_id, user_id, reason, status) VALUES (?, 2, 'Đổi ý 2', 'pending')")->execute([(int) $ordReq['id']]);
    $reqId2 = (int) $db->lastInsertId();
    $appRes = $orderModel->handleCancelRequest($reqId2, 'approve', 'Đồng ý hủy', $adminActor);
    $cAfterApp = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
    $stAfterApp = (string) $db->query('SELECT status FROM orders WHERE id = ' . (int) $ordReq['id'])->fetchColumn();

    // Hủy lặp khác luồng: gọi lại updateOrderStatus('cancelled') và tạo req3 duyệt tiếp -> không hoàn lặp
    $orderModel->updateOrderStatus((int) $ordReq['id'], 'cancelled', $adminActor, 'Cross-path check');
    $db->prepare("INSERT INTO order_cancel_requests (order_id, user_id, reason, status) VALUES (?, 2, 'Đổi ý 3', 'pending')")->execute([(int) $ordReq['id']]);
    $reqId3 = (int) $db->lastInsertId();
    $orderModel->handleCancelRequest($reqId3, 'approve', 'Duyệt lại', $adminActor);
    $cAfterCross = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
    $logCount = (int) $db->query('SELECT COUNT(*) FROM order_status_logs WHERE order_id = ' . (int) $ordReq['id'])->fetchColumn();

    assertCheck(
        !empty($rejRes['ok']) && $cAfterRej === $cPreReq && $stAfterRej === 'pending'
        && !empty($appRes['ok']) && $cAfterApp === $cPreReq - 1 && $stAfterApp === 'cancelled'
        && $cAfterCross === $cAfterApp
        && $logCount >= 2,
        "[{$driverLabel}] BE-02 cancel request reject(no restore) / approve(restore 1) / cross-path(no double)"
    );

    // --- BE-02.7: Đơn đã thanh toán thật (paid) & đơn VNPay Sandbox (unpaid vs paid) ---
    $_SESSION = [];
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([3]);
    $db->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (3, 1, 0, 1, NULL, 1)')->execute();
    $orderModel->applyCouponCode('ONELIMIT', 25000, 3, 'cust.b@example.com', '0903333333');
    $resPaidOrd = $orderModel->placeOrder(buildOrderPayload([
        'customer_email' => 'cust.b@example.com',
        'customer_phone' => '0903333333',
        'shipping_method' => 'pickup',
    ]), 3);
    $ordPaid = $orderModel->getOrderByCode((string) $resPaidOrd['order_code']);
    // Đánh dấu paid như đơn đã thanh toán thật
    $db->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?")->execute([(int) $ordPaid['id']]);
    $oneLimitBeforePaidCancel = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'ONELIMIT'")->fetchColumn();
    $stockBeforePaidCancel = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $txBeforePaidCancel = (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn();
    $cancelPaid = $orderModel->updateOrderStatus((int) $ordPaid['id'], 'cancelled', $adminActor, 'Hủy đơn đã thanh toán');
    $oneLimitAfterPaidCancel = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'ONELIMIT'")->fetchColumn();
    $stockAfterPaidCancel = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $payStatusAfterPaidCancel = (string) $db->query('SELECT payment_status FROM orders WHERE id = ' . (int) $ordPaid['id'])->fetchColumn();
    $txAfterPaidCancel = (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn();

    assertCheck(
        !empty($cancelPaid['ok'])
        && $oneLimitBeforePaidCancel === 1
        && $oneLimitAfterPaidCancel === 1
        && $stockAfterPaidCancel === $stockBeforePaidCancel + 1
        && $payStatusAfterPaidCancel === 'paid'
        && $txAfterPaidCancel === $txBeforePaidCancel,
        "[{$driverLabel}] BE-02 paid order cancel restores stock ONLY, does NOT auto-restore voucher or mutate payment_status"
    );

    // Đơn VNPay Sandbox chưa thanh toán (pending_verify) -> hủy hoàn voucher
    $db->prepare("UPDATE coupons SET used_count = 1 WHERE code = 'FREESHIP20'")->execute();
    $db->prepare("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, zone_type, shipping_method, shipping_method_label, shipping_fee, payment_method, ewallet_provider, payment_status, shipping_coupon_code, subtotal, discount_product, discount_shipping, total_amount, status)
        VALUES ('BM-SANDBOX-UNPAID', 3, 'QA SB', '0903333333', 'TP. Hồ Chí Minh', 'Quận 3', 'P1', '59C', 'hcm', 'fast', 'Nhanh', 20000, 'ewallet', 'VNPAY_SANDBOX', 'pending_verify', 'FREESHIP20', 25000, 0, 20000, 25000, 'pending')")->execute();
    $sbUnpaidId = (int) $db->lastInsertId();
    $orderModel->updateOrderStatus($sbUnpaidId, 'cancelled', $adminActor, 'Cancel unpaid sandbox');
    $fsAfterSbUnpaid = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();

    // Đơn VNPay Sandbox đã paid -> hủy KHÔNG tự hoàn voucher và giữ nguyên payment_status=paid
    $db->prepare("UPDATE coupons SET used_count = 1 WHERE code = 'FREESHIP20'")->execute();
    $db->prepare("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, zone_type, shipping_method, shipping_method_label, shipping_fee, payment_method, ewallet_provider, payment_status, shipping_coupon_code, subtotal, discount_product, discount_shipping, total_amount, status)
        VALUES ('BM-SANDBOX-PAID', 3, 'QA SB', '0903333333', 'TP. Hồ Chí Minh', 'Quận 3', 'P1', '59C', 'hcm', 'fast', 'Nhanh', 20000, 'ewallet', 'VNPAY_SANDBOX', 'paid', 'FREESHIP20', 25000, 0, 20000, 25000, 'pending')")->execute();
    $sbPaidId = (int) $db->lastInsertId();
    $orderModel->updateOrderStatus($sbPaidId, 'cancelled', $adminActor, 'Cancel paid sandbox');
    $fsAfterSbPaid = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();
    $sbPaidStatus = (string) $db->query("SELECT payment_status FROM orders WHERE id = {$sbPaidId}")->fetchColumn();

    assertCheck(
        $fsAfterSbUnpaid === 0 && $fsAfterSbPaid === 1 && $sbPaidStatus === 'paid',
        "[{$driverLabel}] BE-02 VNPay Sandbox unpaid restores voucher; paid keeps voucher & payment_status"
    );

    // --- BE-02.8 + BE-02.5: Voucher bị vô hiệu hóa / hết hạn / xóa / chặn đổi mã ---
    $db->prepare("UPDATE coupons SET is_active = 0, used_count = 1 WHERE code = 'EXPIRED10'")->execute();
    $db->prepare("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, zone_type, shipping_method, shipping_method_label, shipping_fee, payment_method, payment_status, product_coupon_code, subtotal, discount_product, discount_shipping, total_amount, status)
        VALUES ('BM-EXP-VOUCHER', 3, 'QA Exp', '0903333333', 'TP. Hồ Chí Minh', 'Quận 3', 'P1', '59C', 'hcm', 'pickup', 'Cửa hàng', 0, 'cod', 'unpaid', 'EXPIRED10', 25000, 5000, 0, 20000, 'pending')")->execute();
    $expOrdId = (int) $db->lastInsertId();
    $orderModel->updateOrderStatus($expOrdId, 'cancelled', $adminActor, 'Cancel with inactive expired voucher');
    $expUsedAfter = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'EXPIRED10'")->fetchColumn();
    $expActiveAfter = (int) $db->query("SELECT is_active FROM coupons WHERE code = 'EXPIRED10'")->fetchColumn();

    // Voucher đã bị xóa trong DB: hủy không báo lỗi và không giảm nhầm voucher khác
    $db->prepare("UPDATE coupons SET used_count = 2 WHERE code = 'CHAOBANMOI'")->execute();
    $db->prepare("INSERT INTO orders (order_code, user_id, customer_name, customer_phone, province, district, ward, street_address, zone_type, shipping_method, shipping_method_label, shipping_fee, payment_method, payment_status, product_coupon_code, subtotal, discount_product, discount_shipping, total_amount, status)
        VALUES ('BM-DELETED-VOUCHER', 3, 'QA Del', '0903333333', 'TP. Hồ Chí Minh', 'Quận 3', 'P1', '59C', 'hcm', 'pickup', 'Cửa hàng', 0, 'cod', 'unpaid', 'GHOSTCODE99', 25000, 5000, 0, 20000, 'pending')")->execute();
    $delVOrdId = (int) $db->lastInsertId();
    $resDelV = $orderModel->updateOrderStatus($delVOrdId, 'cancelled', $adminActor, 'Cancel with deleted voucher');
    $otherCouponUsed = (int) $db->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();

    // ContentModel::saveCoupon() chặn đổi mã/phạm vi voucher đã sử dụng nhưng vẫn cho sửa mô tả
    $oneRow = $db->query("SELECT * FROM coupons WHERE code = 'ONELIMIT'")->fetch();
    $renameBlocked = $contentModel->saveCoupon([
        'id' => (int) $oneRow['id'],
        'code' => 'RENAMED99',
        'discount_scope' => 'product',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'min_subtotal' => 0,
        'usage_limit' => 5,
        'is_active' => 1,
        'description' => 'Try rename',
    ]);
    $scopeChangeBlocked = $contentModel->saveCoupon([
        'id' => (int) $oneRow['id'],
        'code' => 'ONELIMIT',
        'discount_scope' => 'shipping',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'min_subtotal' => 0,
        'usage_limit' => 5,
        'is_active' => 1,
        'description' => 'Try change scope',
    ]);
    $editDescAllowed = $contentModel->saveCoupon([
        'id' => (int) $oneRow['id'],
        'code' => 'ONELIMIT',
        'discount_scope' => 'product',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'min_subtotal' => 0,
        'usage_limit' => 5,
        'is_active' => 1,
        'description' => 'Mô tả mới hợp lệ',
    ]);

    // Chặn tạo voucher mới bằng mã cũ đang có trong lịch sử orders (GHOSTCODE99)
    $recreateHistoricalBlocked = $contentModel->saveCoupon([
        'id' => 0,
        'code' => 'GHOSTCODE99',
        'discount_scope' => 'product',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'min_subtotal' => 0,
        'usage_limit' => 10,
        'is_active' => 1,
        'description' => 'Try reuse deleted historical code',
    ]);
    // Tạo 1 voucher chưa dùng (FRESHUNUSED) rồi thử đổi mã sang mã lịch sử GHOSTCODE99 -> phải bị chặn
    $freshCreated = $contentModel->saveCoupon([
        'id' => 0,
        'code' => 'FRESHUNUSED',
        'discount_scope' => 'product',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'min_subtotal' => 0,
        'usage_limit' => 10,
        'is_active' => 1,
        'description' => 'Unused fresh coupon',
    ]);
    $freshId = (int) $db->query("SELECT id FROM coupons WHERE code = 'FRESHUNUSED'")->fetchColumn();
    $renameToHistoricalBlocked = $contentModel->saveCoupon([
        'id' => $freshId,
        'code' => 'GHOSTCODE99',
        'discount_scope' => 'product',
        'discount_type' => 'fixed',
        'discount_value' => 5000,
        'min_subtotal' => 0,
        'usage_limit' => 10,
        'is_active' => 1,
        'description' => 'Try rename unused to historical code',
    ]);

    assertCheck(
        $expUsedAfter === 0 && $expActiveAfter === 0
        && !empty($resDelV['ok']) && $otherCouponUsed === 2
        && empty($renameBlocked['ok'])
        && empty($scopeChangeBlocked['ok'])
        && !empty($editDescAllowed['ok'])
        && empty($recreateHistoricalBlocked['ok'])
        && !empty($freshCreated['ok'])
        && empty($renameToHistoricalBlocked['ok']),
        "[{$driverLabel}] BE-02 inactive/expired/deleted voucher safety + saveCoupon rename/scope/historical-code reuse guard"
    );

    // --- BE-02.10: Voucher scope mismatch (Admin đổi scope của voucher chưa dùng sau khi Customer đã lưu trong Session) ---
    $contentModel->saveCoupon([
        'id' => 0, 'code' => 'SCOPEP2S', 'discount_scope' => 'product',
        'discount_type' => 'fixed', 'discount_value' => 5000, 'min_subtotal' => 0,
        'usage_limit' => 10, 'is_active' => 1, 'description' => 'Product then switched to shipping',
    ]);
    $contentModel->saveCoupon([
        'id' => 0, 'code' => 'SCOPES2P', 'discount_scope' => 'shipping',
        'discount_type' => 'fixed', 'discount_value' => 5000, 'min_subtotal' => 0,
        'usage_limit' => 10, 'is_active' => 1, 'description' => 'Shipping then switched to product',
    ]);
    $idP2S = (int) $db->query("SELECT id FROM coupons WHERE code = 'SCOPEP2S'")->fetchColumn();
    $idS2P = (int) $db->query("SELECT id FROM coupons WHERE code = 'SCOPES2P'")->fetchColumn();

    // Case 1: Customer áp SCOPEP2S (product), Admin đổi SCOPEP2S -> shipping trước Checkout -> Checkout bị chặn (409), 0 đơn/tồn/lượt
    $_SESSION = [];
    $db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([2]);
    $db->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (2, 1, 0, 1, NULL, 1)')->execute();
    $applyP2S = $orderModel->applyCouponCode('SCOPEP2S', 25000, 2);
    $switchP2S = $contentModel->saveCoupon([
        'id' => $idP2S, 'code' => 'SCOPEP2S', 'discount_scope' => 'shipping',
        'discount_type' => 'fixed', 'discount_value' => 5000, 'min_subtotal' => 0,
        'usage_limit' => 10, 'is_active' => 1, 'description' => 'Switched to shipping',
    ]);
    $ordCountPreS1 = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stockPreS1 = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $resFailP2S = $orderModel->placeOrder(buildOrderPayload(['shipping_method' => 'fast']), 2);
    $ordCountPostS1 = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stockPostS1 = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $usedP2SAfterFail = (int) $db->query("SELECT used_count FROM coupons WHERE id = {$idP2S}")->fetchColumn();

    // Case 2: Customer áp SCOPES2P (shipping), Admin đổi SCOPES2P -> product trước Checkout -> Checkout bị chặn (409), 0 đơn/tồn/lượt
    $_SESSION = [];
    $applyS2P = $orderModel->applyCouponCode('SCOPES2P', 25000, 2);
    $switchS2P = $contentModel->saveCoupon([
        'id' => $idS2P, 'code' => 'SCOPES2P', 'discount_scope' => 'product',
        'discount_type' => 'fixed', 'discount_value' => 5000, 'min_subtotal' => 0,
        'usage_limit' => 10, 'is_active' => 1, 'description' => 'Switched to product',
    ]);
    $resFailS2P = $orderModel->placeOrder(buildOrderPayload(['shipping_method' => 'fast']), 2);
    $ordCountPostS2 = (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stockPostS2 = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
    $usedS2PAfterFail = (int) $db->query("SELECT used_count FROM coupons WHERE id = {$idS2P}")->fetchColumn();

    // Case 3 & 4: Áp lại đúng phạm vi mới (SCOPES2P=product, SCOPEP2S=shipping) -> đặt thành công, hủy đơn hoàn đúng 1 lượt cho cả 2
    $_SESSION = [];
    $reApplyProd = $orderModel->applyCouponCode('SCOPES2P', 25000, 2);
    $reApplyShip = $orderModel->applyCouponCode('SCOPEP2S', 25000, 2);
    $resValidScope = $orderModel->placeOrder(buildOrderPayload(['shipping_method' => 'fast']), 2);
    $validScopeOrd = !empty($resValidScope['ok']) ? $orderModel->getOrderByCode((string) $resValidScope['order_code']) : null;
    $usedProdMid = (int) $db->query("SELECT used_count FROM coupons WHERE id = {$idS2P}")->fetchColumn();
    $usedShipMid = (int) $db->query("SELECT used_count FROM coupons WHERE id = {$idP2S}")->fetchColumn();
    $cancelValidScope = $validScopeOrd ? $orderModel->updateOrderStatus((int) $validScopeOrd['id'], 'cancelled', $adminActor, 'Cancel dual switched-scope order') : ['ok' => false];
    $usedProdRestored = (int) $db->query("SELECT used_count FROM coupons WHERE id = {$idS2P}")->fetchColumn();
    $usedShipRestored = (int) $db->query("SELECT used_count FROM coupons WHERE id = {$idP2S}")->fetchColumn();

    assertCheck(
        !empty($applyP2S['ok']) && !empty($switchP2S['ok'])
        && empty($resFailP2S['ok']) && (int) ($resFailP2S['code'] ?? 0) === 409
        && $ordCountPostS1 === $ordCountPreS1 && $stockPostS1 === $stockPreS1 && $usedP2SAfterFail === 0
        && !empty($applyS2P['ok']) && !empty($switchS2P['ok'])
        && empty($resFailS2P['ok']) && (int) ($resFailS2P['code'] ?? 0) === 409
        && $ordCountPostS2 === $ordCountPreS1 && $stockPostS2 === $stockPreS1 && $usedS2PAfterFail === 0
        && !empty($reApplyProd['ok']) && !empty($reApplyShip['ok']) && !empty($resValidScope['ok'])
        && ($validScopeOrd['product_coupon_code'] ?? '') === 'SCOPES2P'
        && ($validScopeOrd['shipping_coupon_code'] ?? '') === 'SCOPEP2S'
        && $usedProdMid === 1 && $usedShipMid === 1
        && !empty($cancelValidScope['ok'])
        && $usedProdRestored === 0 && $usedShipRestored === 0,
        "[{$driverLabel}] BE-02 voucher scope mismatch rejected (P->S & S->P, 409/rollback) + valid dual-scope order & cancel restore"
    );
}

// =========================================================================
// 1. SQLITE IN-MEMORY SUITE
// =========================================================================
echo "=== 1. SQLite In-Memory Regression ===\n";
$sqliteDb = createSqliteSeedDb();
runCoreModelSuite($sqliteDb, 'SQLite');

// =========================================================================
// 2. ISOLATED MARIADB SUITE (BAO GỒM ĐA TIẾN TRÌNH ĐỒNG THỜI)
// =========================================================================
echo "\n=== 2. Isolated MariaDB + Multi-Process Concurrency ===\n";
$tmpDbName = 'bakemate_c09_reg_' . bin2hex(random_bytes(4));
$mariaRoot = null;
try {
    $mariaRoot = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    $mariaRoot = null;
}

if ($mariaRoot === null) {
    noteSkip('Isolated MariaDB concurrency tests', 'Local MariaDB on 127.0.0.1:3306 unavailable');
} else {
    register_shutdown_function(static function () use ($mariaRoot, $tmpDbName): void {
        try {
            $mariaRoot->exec("DROP DATABASE IF EXISTS `{$tmpDbName}`");
        } catch (Throwable) {
        }
    });

    $mariaRoot->exec("CREATE DATABASE `{$tmpDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $mysqlExe = is_file('C:\\xampp\\mysql\\bin\\mysql.exe') ? 'C:\\xampp\\mysql\\bin\\mysql.exe' : 'mysql';
    $schemaPath = $root . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'bakemate_schema.sql';
    $rawSql = (string) file_get_contents($schemaPath);
    $isolatedSql = preg_replace(
        '/^\s*(CREATE\s+DATABASE|USE)\s+[^;]+;\s*$/mi',
        '',
        $rawSql
    );
    $tmpSqlFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'c09_schema_' . $tmpDbName . '.sql';
    file_put_contents($tmpSqlFile, "USE `{$tmpDbName}`;\n" . $isolatedSql);
    register_shutdown_function(static function () use ($tmpSqlFile): void {
        @unlink($tmpSqlFile);
    });
    $importCmd = sprintf('"%s" -u root -h 127.0.0.1 "%s" < "%s" 2>&1', $mysqlExe, $tmpDbName, $tmpSqlFile);
    $out = [];
    $exitCode = 0;
    exec($importCmd, $out, $exitCode);
    assertCheck($exitCode === 0, 'MariaDB temporary DB imported cleanly from stripped bakemate_schema.sql', $tmpDbName);

    if ($exitCode === 0) {
        $mariaDb = new PDO(
            "mysql:host=127.0.0.1;port=3306;dbname={$tmpDbName};charset=utf8mb4",
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );

        // Chạy bộ test logic chuẩn trên MariaDB thực (dùng schema thật 34 bảng)
        // Thêm coupon phục vụ test vào DB tạm
        $mariaDb->exec("INSERT INTO coupons (code, discount_scope, discount_type, discount_value, min_subtotal, usage_limit, used_count, is_active, expired_at, description) VALUES
            ('EXPIRED10', 'product', 'fixed', 5000, 0, 10, 0, 1, '2020-01-01 00:00:00', 'Hết hạn'),
            ('ONELIMIT', 'product', 'fixed', 5000, 0, 1, 0, 1, NULL, 'Giới hạn 1 lượt')");
        // Đảm bảo users 2, 3, 4 tồn tại với role customer, customer, staff (seed có 1=admin, 2=staff, 3=customer, 4=customer)
        $mariaDb->exec("INSERT INTO users (id, full_name, email, phone, password_hash, role) VALUES
            (901, 'QA Cust A', 'qa.a@example.com', '0902222222', 'x', 'customer'),
            (902, 'QA Cust B', 'qa.b@example.com', '0903333333', 'x', 'customer'),
            (903, 'QA Staff', 'qa.staff@example.com', '0904444444', 'x', 'staff')");

        // Helper chạy 2 worker PHP song song đồng bộ bằng file barrier
        $phpBin = PHP_BINARY;
        $runParallelWorkers = static function (array $cmds, string $barrierFile): array {
            @unlink($barrierFile);
            $procs = [];
            $pipesList = [];
            foreach ($cmds as $idx => $cmd) {
                $desc = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                $p = proc_open($cmd, $desc, $pipes);
                if (is_resource($p)) {
                    fclose($pipes[0]);
                    $procs[$idx] = $p;
                    $pipesList[$idx] = $pipes;
                }
            }
            // Chờ worker khởi động PDO xong rồi thả barrier cùng lúc
            usleep(350000);
            file_put_contents($barrierFile, 'GO');
            $results = [];
            foreach ($procs as $idx => $p) {
                $stdout = stream_get_contents($pipesList[$idx][1]);
                $stderr = stream_get_contents($pipesList[$idx][2]);
                fclose($pipesList[$idx][1]);
                fclose($pipesList[$idx][2]);
                proc_close($p);
                $decoded = json_decode(trim((string) $stdout), true);
                $results[$idx] = is_array($decoded) ? $decoded : ['ok' => false, 'raw' => $stdout, 'err' => $stderr];
            }
            @unlink($barrierFile);
            return $results;
        };

        $barrier = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'c09_barrier_' . bin2hex(random_bytes(4));

        // T1: 2 tiến trình đồng thời CÙNG user_id (901), cùng giỏ hàng, tồn kho 10 -> 9, đúng 1 đơn
        $mariaDb->prepare('UPDATE product_variants SET stock_qty = 10 WHERE product_id = 1 AND option_index = 0')->execute();
        $mariaDb->prepare('DELETE FROM cart_items WHERE user_id = 901')->execute();
        $mariaDb->prepare('DELETE FROM orders WHERE user_id = 901')->execute();
        $mariaDb->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (901, 1, 0, 1, NULL, 1)')->execute();

        $rSame = $runParallelWorkers([
            sprintf('"%s" "%s" --worker-place "%s" "%s" 901 A', $phpBin, __FILE__, $tmpDbName, $barrier),
            sprintf('"%s" "%s" --worker-place "%s" "%s" 901 B', $phpBin, __FILE__, $tmpDbName, $barrier),
        ], $barrier);
        $winsSame = count(array_filter($rSame, static fn(array $r): bool => !empty($r['ok'])));
        $losses409 = count(array_filter($rSame, static fn(array $r): bool => empty($r['ok']) && (int) ($r['code'] ?? 0) === 409));
        $orders901 = (int) $mariaDb->query('SELECT COUNT(*) FROM orders WHERE user_id = 901')->fetchColumn();
        $stockAfterSame = (int) $mariaDb->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
        $cartAfterSame = (int) $mariaDb->query('SELECT COUNT(*) FROM cart_items WHERE user_id = 901')->fetchColumn();

        assertCheck(
            $winsSame === 1 && $losses409 === 1 && $orders901 === 1 && $stockAfterSame === 9 && $cartAfterSame === 0,
            '[MariaDB] BE-01 concurrent same-user placeOrder (2 processes): exactly 1 order, 1x HTTP 409, stock 10->9',
            "wins={$winsSame}, loss409={$losses409}, orders={$orders901}, stock={$stockAfterSame}"
        );

        // T2: 2 Customer khác nhau (901 vs 902) tranh SKU cuối cùng (stock_qty = 1)
        $mariaDb->prepare('UPDATE product_variants SET stock_qty = 1 WHERE product_id = 2 AND option_index = 0')->execute();
        $mariaDb->prepare('DELETE FROM cart_items WHERE user_id IN (901, 902)')->execute();
        $mariaDb->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (901, 2, 0, 1, NULL, 1), (902, 2, 0, 1, NULL, 1)')->execute();

        $rRaceSku = $runParallelWorkers([
            sprintf('"%s" "%s" --worker-place "%s" "%s" 901 U1', $phpBin, __FILE__, $tmpDbName, $barrier),
            sprintf('"%s" "%s" --worker-place "%s" "%s" 902 U2', $phpBin, __FILE__, $tmpDbName, $barrier),
        ], $barrier);
        $winsSku = count(array_filter($rRaceSku, static fn(array $r): bool => !empty($r['ok'])));
        $stockAfterSku = (int) $mariaDb->query('SELECT stock_qty FROM product_variants WHERE product_id = 2 AND option_index = 0')->fetchColumn();

        assertCheck(
            $winsSku === 1 && $stockAfterSku === 0,
            '[MariaDB] BE-01 two customers racing last SKU (stock=1): 1 win, stock=0',
            "wins={$winsSku}, finalStock={$stockAfterSku}"
        );

        // T3: 2 tiến trình hủy đồng thời cùng 1 đơn chưa thanh toán dùng 2 voucher
        $mp1Price = max(1, (int) $mariaDb->query('SELECT price FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn());
        $mQtyFs = max(2, (int) ceil(200000 / $mp1Price));
        $mStockInit = $mQtyFs + 20;
        $mariaDb->prepare('UPDATE product_variants SET stock_qty = ? WHERE product_id = 1 AND option_index = 0')->execute([$mStockInit]);
        $mariaDb->prepare("UPDATE coupons SET used_count = 0 WHERE code IN ('CHAOBANMOI', 'FREESHIP20')")->execute();
        $mariaDb->prepare('DELETE FROM orders WHERE user_id = 902')->execute();
        $mariaDb->prepare('DELETE FROM cart_items WHERE user_id = 902')->execute();
        $mariaDb->prepare('INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (902, 1, 0, ?, NULL, 1)')->execute([$mQtyFs]);
        $_SESSION = [];
        $mOrderModel = new OrderModel($mariaDb);
        $mOrderModel->applyCouponCode('CHAOBANMOI', $mp1Price * $mQtyFs, 902, 'qa.b@example.com', '0903333333');
        $mOrderModel->applyCouponCode('FREESHIP20', $mp1Price * $mQtyFs, 902, 'qa.b@example.com', '0903333333');
        $placedConc = $mOrderModel->placeOrder(buildOrderPayload([
            'customer_email' => 'qa.b@example.com',
            'customer_phone' => '0903333333',
            'shipping_method' => 'fast',
        ]), 902);
        $concOrd = $mOrderModel->getOrderByCode((string) $placedConc['order_code']);
        $concOrdId = (int) $concOrd['id'];
        $cChaoBeforeConc = (int) $mariaDb->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
        $cShipBeforeConc = (int) $mariaDb->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();

        $rCancel = $runParallelWorkers([
            sprintf('"%s" "%s" --worker-cancel "%s" "%s" %d C1', $phpBin, __FILE__, $tmpDbName, $barrier, $concOrdId),
            sprintf('"%s" "%s" --worker-cancel "%s" "%s" %d C2', $phpBin, __FILE__, $tmpDbName, $barrier, $concOrdId),
        ], $barrier);
        $cChaoAfter = (int) $mariaDb->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn();
        $cShipAfter = (int) $mariaDb->query("SELECT used_count FROM coupons WHERE code = 'FREESHIP20'")->fetchColumn();
        $stockConcAfter = (int) $mariaDb->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
        $concStatus = (string) $mariaDb->query("SELECT status FROM orders WHERE id = {$concOrdId}")->fetchColumn();

        assertCheck(
            $cChaoBeforeConc === 1 && $cShipBeforeConc === 1
            && $concStatus === 'cancelled' && $cChaoAfter === 0 && $cShipAfter === 0 && $stockConcAfter === $mStockInit,
            '[MariaDB] BE-02 concurrent dual-cancel restores both vouchers & stock exactly once',
            "pre=({$cChaoBeforeConc},{$cShipBeforeConc}), status={$concStatus}, after=({$cChaoAfter},{$cShipAfter}), stock={$stockConcAfter}/{$mStockInit}"
        );

        // Chạy full suite BE-02 & BE-01 trên MariaDB (map user 2->901,3->902,4->903 không trùng seed)
        $mariaDb->exec("UPDATE product_variants SET stock_qty = 20 WHERE product_id = 1 AND option_index = 0");
        $mariaDb->exec("UPDATE product_variants SET stock_qty = 15 WHERE product_id = 2 AND option_index = 0");
        $mariaDb->exec("UPDATE product_variants SET stock_qty = 10 WHERE product_id = 3 AND option_index = 0");
        $mariaDb->exec("UPDATE coupons SET used_count = 0, is_active = 1 WHERE code IN ('CHAOBANMOI','FREESHIP20','ONELIMIT')");
        $mariaDb->exec("DELETE FROM order_cancel_requests");
        $mariaDb->exec("DELETE FROM orders");
        $mariaDb->exec("UPDATE users SET role = 'customer' WHERE id = 2");
        $mariaDb->exec("UPDATE users SET role = 'customer' WHERE id = 3");
        $mariaDb->exec("UPDATE users SET role = 'staff' WHERE id = 4");
        runCoreModelSuite($mariaDb, 'MariaDB');

        // T4b: Synchronized multi-process Cart Snapshot Consistency (Request A reads snapshot, Request B mutates cart before A acquires FOR UPDATE lock)
        $runSnapshotDriftCase = static function (string $caseName, callable $mutateFn) use ($tmpDbName, $phpBin, $mariaDb): array {
            $mariaDb->exec("DELETE FROM cart_items WHERE user_id = 901");
            $mariaDb->exec("DELETE FROM orders WHERE user_id = 901");
            $mariaDb->exec("UPDATE product_variants SET stock_qty = 20 WHERE product_id = 1 AND option_index = 0");
            $mariaDb->exec("UPDATE product_variants SET stock_qty = 15 WHERE product_id = 2 AND option_index = 0");
            $mariaDb->exec("UPDATE coupons SET used_count = 0 WHERE code = 'CHAOBANMOI'");
            $mariaDb->exec("INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (901, 1, 0, 1, NULL, 1)");

            // Kết nối B giữ khóa FOR UPDATE trên cart_items của user 901 để chặn A ngay sau bước A đọc snapshot trước transaction
            $pdoB = new PDO(
                "mysql:host=127.0.0.1;port=3306;dbname={$tmpDbName};charset=utf8mb4",
                'root',
                '',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            $pdoB->beginTransaction();
            $pdoB->query("SELECT id FROM cart_items WHERE user_id = 901 FOR UPDATE")->fetchAll();

            // Spawn Request A (không cần barrier, lao thẳng vào placeOrder với CHAOBANMOI)
            $cmdA = sprintf('"%s" "%s" --worker-place "%s" "-" 901 SNAP_%s CHAOBANMOI', $phpBin, __FILE__, $tmpDbName, $caseName);
            $procA = proc_open($cmdA, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipesA);
            fclose($pipesA[0]);

            // Chờ chắc chắn Request A đã đọc snapshot không khóa và đang đứng chờ khóa FOR UPDATE trên cart_items (loại trừ chính kết nối quan sát)
            $waitStart = microtime(true);
            $sawLockWait = false;
            while ((microtime(true) - $waitStart) < 5.0) {
                $pl = $mariaDb->query(
                    "SELECT COUNT(*) FROM information_schema.PROCESSLIST
                     WHERE DB = " . $mariaDb->quote($tmpDbName) . "
                       AND ID <> CONNECTION_ID()
                       AND INFO LIKE 'SELECT id, product_id, option_index%FOR UPDATE%'"
                )->fetchColumn();
                if ((int) $pl > 0) {
                    $sawLockWait = true;
                    break;
                }
                usleep(25000);
            }
            if (!$sawLockWait) {
                usleep(500000);
            }

            // Request B thay đổi giỏ hàng rồi commit -> Request A tỉnh dậy lấy khóa và phát hiện lệch snapshot
            $mutateFn($pdoB);
            $pdoB->commit();

            $stdoutA = stream_get_contents($pipesA[1]);
            $stderrA = stream_get_contents($pipesA[2]);
            fclose($pipesA[1]);
            fclose($pipesA[2]);
            proc_close($procA);
            $resA = json_decode(trim((string) $stdoutA), true) ?: ['ok' => false, 'raw' => $stdoutA, 'err' => $stderrA];

            return [
                'resA' => $resA,
                'sawLockWait' => $sawLockWait,
                'orders' => (int) $mariaDb->query('SELECT COUNT(*) FROM orders WHERE user_id = 901')->fetchColumn(),
                'stock1' => (int) $mariaDb->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn(),
                'stock2' => (int) $mariaDb->query('SELECT stock_qty FROM product_variants WHERE product_id = 2 AND option_index = 0')->fetchColumn(),
                'voucherUsed' => (int) $mariaDb->query("SELECT used_count FROM coupons WHERE code = 'CHAOBANMOI'")->fetchColumn(),
                'cartRows' => $mariaDb->query('SELECT product_id, quantity, is_selected FROM cart_items WHERE user_id = 901 ORDER BY id ASC')->fetchAll(),
            ];
        };

        $snapAdd = $runSnapshotDriftCase('ADD', static function (PDO $pdoB): void {
            $pdoB->exec("INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (901, 2, 0, 1, NULL, 1)");
        });
        assertCheck(
            empty($snapAdd['resA']['ok']) && (int) ($snapAdd['resA']['code'] ?? 0) === 409
            && $snapAdd['orders'] === 0 && $snapAdd['stock1'] === 20 && $snapAdd['stock2'] === 15
            && $snapAdd['voucherUsed'] === 0 && count($snapAdd['cartRows']) === 2,
            '[MariaDB] BE-01 snapshot race (B adds item before A locks): A rejected 409, 0 order/stock/voucher, cart preserved',
            'lockWait=' . ($snapAdd['sawLockWait'] ? 'yes' : 'fallback') . ', code=' . (int) ($snapAdd['resA']['code'] ?? 0)
        );

        $snapQty = $runSnapshotDriftCase('QTY', static function (PDO $pdoB): void {
            $pdoB->exec("UPDATE cart_items SET quantity = 3 WHERE user_id = 901 AND product_id = 1");
        });
        assertCheck(
            empty($snapQty['resA']['ok']) && (int) ($snapQty['resA']['code'] ?? 0) === 409
            && $snapQty['orders'] === 0 && $snapQty['stock1'] === 20 && $snapQty['voucherUsed'] === 0
            && count($snapQty['cartRows']) === 1 && (int) $snapQty['cartRows'][0]['quantity'] === 3,
            '[MariaDB] BE-01 snapshot race (B changes qty 1->3 before A locks): A rejected 409, qty=3 preserved',
            'lockWait=' . ($snapQty['sawLockWait'] ? 'yes' : 'fallback') . ', code=' . (int) ($snapQty['resA']['code'] ?? 0)
        );

        $snapSel = $runSnapshotDriftCase('SEL', static function (PDO $pdoB): void {
            $pdoB->exec("UPDATE cart_items SET is_selected = 0 WHERE user_id = 901 AND product_id = 1");
            $pdoB->exec("INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (901, 2, 0, 1, NULL, 1)");
        });
        assertCheck(
            empty($snapSel['resA']['ok']) && (int) ($snapSel['resA']['code'] ?? 0) === 409
            && $snapSel['orders'] === 0 && $snapSel['stock1'] === 20 && $snapSel['stock2'] === 15
            && $snapSel['voucherUsed'] === 0 && count($snapSel['cartRows']) === 2,
            '[MariaDB] BE-01 snapshot race (B switches selection before A locks): A rejected 409, cart preserved',
            'lockWait=' . ($snapSel['sawLockWait'] ? 'yes' : 'fallback') . ', code=' . (int) ($snapSel['resA']['code'] ?? 0)
        );

        // T5: Synchronized multi-process Admin saveCoupon vs Customer Checkout (voucher lock & usage_limit/rename guard)
        $mariaDb->exec("DELETE FROM coupons WHERE code IN ('RACECPN', 'RACECPN2', 'RACELOCK', 'RACELOCK2')");
        $mariaDb->exec("INSERT INTO coupons (code, discount_scope, discount_type, discount_value, min_subtotal, usage_limit, used_count, is_active, description) VALUES
            ('RACECPN', 'product', 'fixed', 5000, 0, 5, 0, 1, 'Race coupon'),
            ('RACELOCK', 'product', 'fixed', 5000, 0, 5, 1, 1, 'Lock wait coupon')");
        $raceCpnId = (int) $mariaDb->query("SELECT id FROM coupons WHERE code = 'RACECPN'")->fetchColumn();
        $raceLockId = (int) $mariaDb->query("SELECT id FROM coupons WHERE code = 'RACELOCK'")->fetchColumn();

        // 5a: Simultaneous barrier race: Customer checkout using RACECPN vs Admin renaming RACECPN -> RACECPN2 (never split-brain)
        $mariaDb->exec("DELETE FROM cart_items WHERE user_id = 901");
        $mariaDb->exec("DELETE FROM orders WHERE user_id = 901");
        $mariaDb->exec("UPDATE product_variants SET stock_qty = 20 WHERE product_id = 1 AND option_index = 0");
        $mariaDb->exec("INSERT INTO cart_items (user_id, product_id, option_index, quantity, recipe_group_id, is_selected) VALUES (901, 1, 0, 1, NULL, 1)");
        $adminRenamePayloadB64 = base64_encode(json_encode([
            'id' => $raceCpnId,
            'code' => 'RACECPN2',
            'discount_scope' => 'shipping',
            'discount_type' => 'fixed',
            'discount_value' => 5000,
            'min_subtotal' => 0,
            'usage_limit' => 5,
            'is_active' => 1,
            'description' => 'Concurrent rename',
        ], JSON_UNESCAPED_UNICODE));
        $rCouponRace = $runParallelWorkers([
            sprintf('"%s" "%s" --worker-place "%s" "%s" 901 CPN RACECPN', $phpBin, __FILE__, $tmpDbName, $barrier),
            sprintf('"%s" "%s" --worker-save-coupon "%s" "%s" 0 "%s"', $phpBin, __FILE__, $tmpDbName, $barrier, $adminRenamePayloadB64),
        ], $barrier);
        $custWon = !empty($rCouponRace[0]['ok']);
        $adminWon = !empty($rCouponRace[1]['ok']);
        $raceRowAfter = $mariaDb->query("SELECT code, discount_scope, used_count FROM coupons WHERE id = {$raceCpnId}")->fetch();
        $raceOrdersAfter = (int) $mariaDb->query("SELECT COUNT(*) FROM orders WHERE product_coupon_code = 'RACECPN'")->fetchColumn();
        $invariantHolds = ($custWon && !$adminWon && $raceRowAfter['code'] === 'RACECPN' && $raceRowAfter['discount_scope'] === 'product' && (int) $raceRowAfter['used_count'] === 1 && $raceOrdersAfter === 1)
            || (!$custWon && $adminWon && $raceRowAfter['code'] === 'RACECPN2' && (int) $raceRowAfter['used_count'] === 0 && $raceOrdersAfter === 0);
        assertCheck(
            $invariantHolds,
            '[MariaDB] BE-02 concurrent Admin saveCoupon vs Customer Checkout maintains strict mutual exclusion (no split-brain)',
            "custWon=" . ($custWon ? '1' : '0') . ", adminWon=" . ($adminWon ? '1' : '0') . ", code={$raceRowAfter['code']}, used={$raceRowAfter['used_count']}"
        );

        // 5b: Deterministic lock-wait: Checkout increments RACELOCK used_count 1->2 while Admin tries to lower usage_limit to 1
        $pdoLockC = new PDO("mysql:host=127.0.0.1;port=3306;dbname={$tmpDbName};charset=utf8mb4", 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdoLockC->beginTransaction();
        $pdoLockC->query("SELECT id, used_count FROM coupons WHERE id = {$raceLockId} FOR UPDATE")->fetch();

        $adminLowerLimitB64 = base64_encode(json_encode([
            'id' => $raceLockId,
            'code' => 'RACELOCK',
            'discount_scope' => 'product',
            'discount_type' => 'fixed',
            'discount_value' => 5000,
            'min_subtotal' => 0,
            'usage_limit' => 1,
            'is_active' => 1,
            'description' => 'Try lower limit below live used_count',
        ], JSON_UNESCAPED_UNICODE));
        $procAdmin = proc_open(
            sprintf('"%s" "%s" --worker-save-coupon "%s" "-" 0 "%s"', $phpBin, __FILE__, $tmpDbName, $adminLowerLimitB64),
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipesAdm
        );
        fclose($pipesAdm[0]);
        usleep(350000);
        // Simulate Checkout committing used_count 1 -> 2
        $pdoLockC->exec("UPDATE coupons SET used_count = 2 WHERE id = {$raceLockId}");
        $pdoLockC->commit();

        $admOut = stream_get_contents($pipesAdm[1]);
        fclose($pipesAdm[1]);
        fclose($pipesAdm[2]);
        proc_close($procAdmin);
        $admRes = json_decode(trim((string) $admOut), true) ?: [];
        $lockRowAfter = $mariaDb->query("SELECT usage_limit, used_count FROM coupons WHERE id = {$raceLockId}")->fetch();
        assertCheck(
            empty($admRes['ok']) && (int) $lockRowAfter['usage_limit'] === 5 && (int) $lockRowAfter['used_count'] === 2,
            '[MariaDB] BE-02 locked saveCoupon blocks lowering usage_limit below concurrently incremented used_count (1 < 2)',
            "limit={$lockRowAfter['usage_limit']}, used={$lockRowAfter['used_count']}"
        );
    }
}

// =========================================================================
// 3. REAL HTTP ENDPOINT CHECK (ISOLATED LOOPBACK SERVER + TEMP MARIADB)
// =========================================================================
echo "\n=== 3. Real HTTP Endpoint RBAC & Order Placement ===\n";
$httpPort = 18096;
$routerScript = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'c09_http_router_' . bin2hex(random_bytes(4)) . '.php';
register_shutdown_function(static function () use ($routerScript): void {
    @unlink($routerScript);
});

if ($mariaRoot === null || !isset($mariaDb)) {
    noteSkip('Real HTTP endpoint check', 'Isolated MariaDB unavailable');
} else {
    $exportedDbName = var_export($tmpDbName, true);
    file_put_contents($routerScript, <<<PHP
<?php
// Isolated QA router: target ONLY temporary MariaDB DB, never localhost db_bakemate or Hosting
\$tmpDb = {$exportedDbName};
putenv('APP_ENV=local');
putenv('APP_DEBUG=0');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
putenv('DB_NAME=' . \$tmpDb);
putenv('DB_USER=root');
putenv('DB_PASS=');
\$_ENV['APP_ENV'] = 'local';
\$_ENV['DB_HOST'] = '127.0.0.1';
\$_ENV['DB_PORT'] = '3306';
\$_ENV['DB_NAME'] = \$tmpDb;
\$_ENV['DB_USER'] = 'root';
\$_ENV['DB_PASS'] = '';
\$uriPath = parse_url(\$_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
\$docRoot = \$_SERVER['DOCUMENT_ROOT'];
if (\$uriPath && \$uriPath !== '/' && is_file(\$docRoot . \$uriPath)) {
    return false;
}
require \$docRoot . DIRECTORY_SEPARATOR . 'index.php';
PHP);

    $nullDev = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    $serverProc = proc_open(
        [PHP_BINARY, '-S', "127.0.0.1:{$httpPort}", '-t', $root, $routerScript],
        [0 => ['file', $nullDev, 'r'], 1 => ['file', $nullDev, 'w'], 2 => ['file', $nullDev, 'w']],
        $srvPipes,
        $root,
        null,
        ['bypass_shell' => true]
    );

    if (is_resource($serverProc)) {
        register_shutdown_function(static function () use ($serverProc): void {
            $status = @proc_get_status($serverProc);
            $pid = is_array($status) ? (int) ($status['pid'] ?? 0) : 0;
            @proc_terminate($serverProc);
            if (PHP_OS_FAMILY === 'Windows' && $pid > 0) {
                @exec("taskkill /F /T /PID {$pid} >NUL 2>&1");
            }
            @proc_close($serverProc);
        });

        $ready = false;
        for ($i = 0; $i < 30; $i++) {
            $fp = @fsockopen('127.0.0.1', $httpPort, $errno, $errstr, 0.2);
            if ($fp) {
                fclose($fp);
                $ready = true;
                break;
            }
            usleep(100000);
        }

        if ($ready) {
            $httpReq = static function (string $method, string $path, string $cookieFile, ?array $jsonBody = null, string $csrf = '') use ($httpPort): array {
                $ch = curl_init("http://127.0.0.1:{$httpPort}{$path}");
                $headers = ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'];
                if ($csrf !== '') {
                    $headers[] = 'X-CSRF-Token: ' . $csrf;
                }
                if ($method === 'POST') {
                    curl_setopt($ch, CURLOPT_POST, true);
                    if ($jsonBody !== null) {
                        $headers[] = 'Content-Type: application/json';
                        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsonBody, JSON_UNESCAPED_UNICODE));
                    }
                }
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => $headers,
                    CURLOPT_COOKIEJAR => $cookieFile,
                    CURLOPT_COOKIEFILE => $cookieFile,
                    CURLOPT_TIMEOUT => 10,
                ]);
                $body = (string) curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                return ['code' => $code, 'body' => $body, 'json' => json_decode($body, true)];
            };

            $extractCsrf = static function (string $html): string {
                if (preg_match('/csrfToken["\']?\s*:\s*["\']([a-f0-9]{32,})["\']/i', $html, $m)) {
                    return $m[1];
                }
                if (preg_match('/name=["\']csrf_token["\']\s+value=["\']([a-f0-9]{32,})["\']/i', $html, $m)) {
                    return $m[1];
                }
                return '';
            };

            $cookieGuest = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'c09_cg_' . bin2hex(random_bytes(3)) . '.txt';
            $cookieStaff = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'c09_cs_' . bin2hex(random_bytes(3)) . '.txt';
            $cookieCust = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'c09_cc_' . bin2hex(random_bytes(3)) . '.txt';
            register_shutdown_function(static function () use ($cookieGuest, $cookieStaff, $cookieCust): void {
                @unlink($cookieGuest);
                @unlink($cookieStaff);
                @unlink($cookieCust);
            });

            $homeResp = $httpReq('GET', '/index.php?c=home&a=index', $cookieGuest);
            $guestCsrf = $extractCsrf($homeResp['body']);
            assertCheck($homeResp['code'] === 200 && $guestCsrf !== '', '[HTTP] Isolated server ready & CSRF issued');

            // Guest gọi ajaxPlaceOrder -> 401
            $guestPlace = $httpReq('POST', '/index.php?c=order&a=ajaxPlaceOrder', $cookieGuest, buildOrderPayload(), $guestCsrf);
            assertCheck($guestPlace['code'] === 401, '[HTTP] Guest blocked on POST ajaxPlaceOrder', 'HTTP ' . $guestPlace['code']);

            // Tạo 2 tài khoản synthetic trong MariaDB tạm để test Staff (403) và Customer (200 -> duplicate 400/409)
            $pwHash = password_hash('QaPass#2026!', PASSWORD_BCRYPT);
            $mariaDb->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)")
                ->execute(['Staff Http', 'staff.http@example.com', '0905551111', $pwHash, 'staff']);
            $mariaDb->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)")
                ->execute(['Cust Http', 'cust.http@example.com', '0905552222', $pwHash, 'customer']);
            $mariaDb->exec("UPDATE product_variants SET stock_qty = 20 WHERE product_id = 1 AND option_index = 0");

            // Login Staff & thử ajaxPlaceOrder -> 403
            $loginPageS = $httpReq('GET', '/index.php?c=auth&a=login', $cookieStaff);
            $csrfS = $extractCsrf($loginPageS['body']);
            $loginS = $httpReq('POST', '/index.php?c=auth&a=ajaxLogin', $cookieStaff, ['email' => 'staff.http@example.com', 'password' => 'QaPass#2026!'], $csrfS);
            $homeS = $httpReq('GET', '/index.php?c=home&a=index', $cookieStaff);
            $csrfS2 = $extractCsrf($homeS['body']) ?: $csrfS;
            $staffPlace = $httpReq('POST', '/index.php?c=order&a=ajaxPlaceOrder', $cookieStaff, buildOrderPayload(), $csrfS2);
            assertCheck($loginS['code'] === 200 && $staffPlace['code'] === 403, '[HTTP] Staff blocked on POST ajaxPlaceOrder', 'HTTP ' . $staffPlace['code']);

            // Login Customer -> thêm giỏ -> đặt hàng COD HTTP 200 -> gửi trùng ngay bị từ chối & chỉ có đúng 1 đơn
            $loginPageC = $httpReq('GET', '/index.php?c=auth&a=login', $cookieCust);
            $csrfC = $extractCsrf($loginPageC['body']);
            $loginC = $httpReq('POST', '/index.php?c=auth&a=ajaxLogin', $cookieCust, ['email' => 'cust.http@example.com', 'password' => 'QaPass#2026!'], $csrfC);
            $cartPageC = $httpReq('GET', '/index.php?c=order&a=cart', $cookieCust);
            $csrfC2 = $extractCsrf($cartPageC['body']) ?: $csrfC;
            $addC = $httpReq('POST', '/index.php?c=order&a=ajaxCartAdd', $cookieCust, ['product_id' => 1, 'option_index' => 0, 'quantity' => 1], $csrfC2);
            $place1 = $httpReq('POST', '/index.php?c=order&a=ajaxPlaceOrder', $cookieCust, buildOrderPayload(['customer_email' => 'cust.http@example.com', 'shipping_method' => 'pickup']), $csrfC2);
            $place2 = $httpReq('POST', '/index.php?c=order&a=ajaxPlaceOrder', $cookieCust, buildOrderPayload(['customer_email' => 'cust.http@example.com', 'shipping_method' => 'pickup']), $csrfC2);
            $httpOrderCount = (int) $mariaDb->query("SELECT COUNT(*) FROM orders WHERE customer_email = 'cust.http@example.com'")->fetchColumn();

            assertCheck(
                $loginC['code'] === 200 && $addC['code'] === 200
                && $place1['code'] === 200 && !empty($place1['json']['data']['order_code'])
                && in_array($place2['code'], [400, 409], true)
                && $httpOrderCount === 1,
                '[HTTP] Customer COD placeOrder succeeds (200) and duplicate POST rejected with 1 order total',
                "p1={$place1['code']}, p2={$place2['code']}, orders={$httpOrderCount}"
            );

            // HTTP 409 Conflict thực tế: khách đã có sản phẩm trong giỏ, tồn kho bị kéo về 0 ngay trước POST ajaxPlaceOrder -> HTTP 409
            $add409 = $httpReq('POST', '/index.php?c=order&a=ajaxCartAdd', $cookieCust, ['product_id' => 1, 'option_index' => 0, 'quantity' => 1], $csrfC2);
            $mariaDb->exec("UPDATE product_variants SET stock_qty = 0 WHERE product_id = 1 AND option_index = 0");
            $place409 = $httpReq('POST', '/index.php?c=order&a=ajaxPlaceOrder', $cookieCust, buildOrderPayload(['customer_email' => 'cust.http@example.com', 'shipping_method' => 'pickup']), $csrfC2);
            $httpOrderCountAfter409 = (int) $mariaDb->query("SELECT COUNT(*) FROM orders WHERE customer_email = 'cust.http@example.com'")->fetchColumn();
            assertCheck(
                $add409['code'] === 200 && $place409['code'] === 409 && $httpOrderCountAfter409 === 1,
                '[HTTP] Customer ajaxPlaceOrder returns explicit HTTP 409 on conflict with 0 extra orders',
                "httpCode={$place409['code']}, orders={$httpOrderCountAfter409}"
            );
        } else {
            noteSkip('Real HTTP endpoint check', 'Built-in PHP server failed to start on loopback');
        }
    }
}

// =========================================================================
// 4. FRONT-END CONTRACT CHECKS (FE-01 & FE-02)
// =========================================================================
echo "\n=== 4. Front-End Robustness & A11y Contract Checks ===\n";
$prodView = (string) file_get_contents($root . '/views/pages/products.php');
$coView = (string) file_get_contents($root . '/views/pages/checkout.php');

assertCheck(
    str_contains($prodView, 'AbortController')
    && str_contains($prodView, 'latestFilterRequest')
    && str_contains($prodView, 'catalog-filter-error')
    && str_contains($prodView, 'btn-retry-catalog-filter')
    && str_contains($prodView, 'aria-busy')
    && str_contains($prodView, 'aria-expanded')
    && str_contains($prodView, 'setMobileFilterOpen'),
    '[FE-01] products.php contains AbortController, request sequence, inline error+Retry, aria-busy & Escape drawer'
);

assertCheck(
    str_contains($coView, 'isSubmitting')
    && str_contains($coView, 'Đang xử lý đơn hàng...')
    && str_contains($coView, 'co-submit-error')
    && str_contains($coView, 'latestShipRequest')
    && str_contains($coView, 'shippingPreviewState')
    && str_contains($coView, 'co-ship-preview-error')
    && str_contains($coView, 'btn-retry-ship-preview')
    && str_contains($coView, 'closeAddrModal'),
    '[FE-02] checkout.php contains isSubmitting, loading text, inline aria-live errors, shipping sequence guard & Escape focus restore'
);

echo "\nSUMMARY: PASS={$passed}, FAIL={$failed}, SKIP={$skipped}\n";
exit($failed > 0 ? 1 : 0);
