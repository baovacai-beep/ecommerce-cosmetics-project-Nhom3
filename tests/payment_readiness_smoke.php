<?php
declare(strict_types=1);

// Chạy: C:\xampp\php\php.exe tests/payment_readiness_smoke.php
// Chỉ dùng SQLite trong bộ nhớ, không gọi cổng thanh toán hoặc Hosting.
$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    foreach (['core', 'models', 'models/entities', 'models/interfaces', 'controllers'] as $dir) {
        $path = $root . '/' . $dir . '/' . $class . '.php';
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

class FixtureRedirect extends RuntimeException {}

class FixtureOrderController extends OrderController
{
    public string $viewName = '';
    public array $viewData = [];

    public function __construct(private OrderModel $fixtureModel)
    {
        parent::__construct();
    }

    protected function model(string $modelName, ?PDO $db = null): object
    {
        return $this->fixtureModel;
    }

    protected function view(string $viewName, array $data = [], ?string $layout = 'main'): void
    {
        $this->viewName = $viewName;
        $this->viewData = $data;
    }

    protected function redirect(string $path, int $status = 302): never
    {
        throw new FixtureRedirect($path);
    }
}

function fixtureEnv(array $values): void
{
    foreach ($values as $key => $value) {
        putenv($key . '=' . $value);
    }
}

function check(bool $condition, string $label): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

function snapshot(PDO $db): array
{
    return [
        'orders' => (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
        'stock' => (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn(),
        'coupons' => (int) $db->query('SELECT COALESCE(SUM(used_count), 0) FROM coupons')->fetchColumn(),
        'cart_db' => (int) $db->query('SELECT COUNT(*) FROM cart_items')->fetchColumn(),
        'cart_session' => $_SESSION['bakemate_cart'] ?? [],
        'coupons_session' => $_SESSION['bakemate_coupons'] ?? [],
    ];
}

fixtureEnv([
    'APP_ENV' => 'production',
    'APP_URL' => 'https://bakemate.example',
    'BAKEMATE_LOCAL_DEMO' => '0',
    'VIETQR_BANK_ID' => '',
    'VIETQR_BANK_NAME' => '',
    'VIETQR_BANK_BIN' => '',
    'VIETQR_ACCOUNT_NO' => '',
    'VIETQR_ACCOUNT_NAME' => '',
    'VIETQR_RECEIVER_CONFIRMED' => '0',
    'VNPAY_TMN_CODE' => '',
    'VNPAY_HASH_SECRET' => '',
    'VNPAY_URL' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
]);
$_SESSION = [];
$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
DatabaseBootstrap::importSqliteSchema($db);
$orderModel = new OrderModel($db);
$input = [
    'customer_name' => 'QA Fixture',
    'customer_phone' => '0900000000',
    'province' => 'TP. Hồ Chí Minh',
    'district' => 'Quận 3',
    'ward' => 'Phường Võ Thị Sáu',
    'street_address' => '12 Duong Thu Nghiem',
    'shipping_method' => 'fast',
    'accept_terms' => true,
];
check(($orderModel->addItemToCart(null, 1, 0, 1)['ok'] ?? false) === true, 'guest fixture cart');
$userId = (int) $db->query("SELECT id FROM users WHERE role = 'customer' LIMIT 1")->fetchColumn();
check($userId > 0 && ($orderModel->addItemToCart($userId, 1, 0, 1)['ok'] ?? false) === true, 'customer fixture cart');

$before = snapshot($db);
check(!VietQrBankService::isReady(), 'missing VietQR receiver blocked');
try {
    VietQrBankService::buildPaymentPayload('BM-FIXTURE', 1000);
    throw new RuntimeException('FAIL: unready QR generated');
} catch (DomainException) {
    check(true, 'unready QR generation blocked');
}
foreach ([null, $userId] as $viewer) {
    $result = $orderModel->placeOrder($input + ['payment_method' => 'vietqr'], $viewer);
    check(($result['code'] ?? 0) === 503 && snapshot($db) === $before, 'VietQR direct request has no side effects');
}

fixtureEnv([
    'VIETQR_BANK_ID' => 'MB',
    'VIETQR_BANK_NAME' => 'MB Bank',
    'VIETQR_BANK_BIN' => '970422',
    'VIETQR_ACCOUNT_NO' => '0388889999',
    'VIETQR_ACCOUNT_NAME' => 'BAKEMATE STORE',
    'VIETQR_RECEIVER_CONFIRMED' => '1',
]);
check(!VietQrBankService::isReady(), 'sample receiver rejected even when confirmed');
check(($orderModel->placeOrder($input + ['payment_method' => 'vietqr'], null)['code'] ?? 0) === 503
    && snapshot($db) === $before, 'sample receiver changes nothing');
fixtureEnv(['VIETQR_ACCOUNT_NO' => '12345']);
check(!VietQrBankService::isReady(), 'invalid receiver rejected');

check(!VnPayService::isCheckoutReady($db), 'missing VNPay gateway blocked in production');
foreach ([null, $userId] as $viewer) {
    $result = $orderModel->placeOrder($input + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], $viewer);
    check(($result['code'] ?? 0) === 503 && snapshot($db) === $before, 'VNPay direct request has no side effects');
}
check(($orderModel->placeOrder($input + ['payment_method' => 'ewallet', 'ewallet_provider' => 'MoMo'], null)['code'] ?? 0) === 422
    && snapshot($db) === $before, 'unsupported provider rejected');

fixtureEnv(['VIETQR_ACCOUNT_NO' => '123456789012', 'VIETQR_ACCOUNT_NAME' => 'CONG TY BANH A']);
check(VietQrBankService::isReady(), 'confirmed synthetic receiver ready');
$qr = VietQrBankService::buildPaymentPayload('BM-FIXTURE', 1000);
check(str_contains($qr['qr_image_url'], '123456789012'), 'synthetic QR payload');
$vietResult = $orderModel->placeOrder($input + ['payment_method' => 'vietqr'], null);
check(($vietResult['ok'] ?? false) === true, 'valid VietQR fixture order');

// Một đơn cũ vẫn xem được khi cấu hình nhận tiền bị thu hồi, không in QR.
fixtureEnv(['VIETQR_RECEIVER_CONFIRMED' => '0']);
$oldOrder = $orderModel->getOrderByCodeForViewer($vietResult['order_code'], null);
check(is_array($oldOrder), 'existing order remains readable');
$order = $oldOrder;
$vietQr = VietQrBankService::isReady() ? VietQrBankService::buildPaymentPayload($order['order_code'], (int) $order['total_amount']) : null;
$vnpayRetryUrl = '';
$vnpayNotice = '';
$vnpayStatus = '';
$vnpayIsLive = false;
$bankVerifyIsLive = false;
$isLocalDemoMode = false;
$cassoPollSec = 5;
ob_start();
require $root . '/views/pages/order-success.php';
$html = (string) ob_get_clean();
check(str_contains($html, 'Tài khoản nhận VietQR hiện chưa được Shop xác nhận')
    && !str_contains($html, 'img.vietqr.io')
    && !str_contains($html, '123456789012'), 'existing order hides unavailable QR');

fixtureEnv([
    'VNPAY_TMN_CODE' => 'TEST1234',
    'VNPAY_HASH_SECRET' => 'synthetic_fixture_secret_123456',
    'VNPAY_SANDBOX_ENABLED' => '1',
]);
$adminUser = $db->query("SELECT id, email, role FROM users WHERE role = 'admin' LIMIT 1")->fetch();
check(is_array($adminUser) && !VnPayService::isCheckoutReady($db, null), 'VNPay sandbox blocked for guest even when enabled');
check(VnPayService::isCheckoutReady($db, $adminUser) && str_starts_with((string) VnPayService::paymentReturnUrl($adminUser), 'https://bakemate.example/'), 'synthetic VNPay sandbox ready for QA admin');
check(($orderModel->addItemToCart((int) $adminUser['id'], 1, 0, 1)['ok'] ?? false) === true, 'synthetic VNPay fixture cart');
$vnpayOrder = $orderModel->placeOrder($input + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], (int) $adminUser['id']);
check(($vnpayOrder['ok'] ?? false) === true && ($vnpayOrder['payment']['payment_status'] ?? '') === 'pending_verify', 'configured VNPay fixture creates payable order');
$params = ['vnp_TmnCode' => 'TEST1234', 'vnp_TxnRef' => 'BM-FIXTURE', 'vnp_Amount' => '100000', 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00'];
$params['vnp_SecureHash'] = VnPayService::signParams($params, 'synthetic_fixture_secret_123456');
check((VnPayService::verifyReturnParams($params, $db)['valid_sig'] ?? false) === true, 'VNPay signature verification retained');
$params['vnp_Amount'] = '200000';
check((VnPayService::verifyReturnParams($params, $db)['valid_sig'] ?? true) === false, 'tampered VNPay callback rejected');
$vnpayRowStmt = $db->prepare('SELECT id, total_amount FROM orders WHERE order_code = ?');
$vnpayRowStmt->execute([$vnpayOrder['order_code']]);
$vnpayRow = $vnpayRowStmt->fetch();
$tx = ['gateway' => 'vnpay_sandbox_ipn', 'external_tx_id' => 'FIXTURE-VNP-001', 'order_code' => $vnpayOrder['order_code'], 'amount' => (int) $vnpayRow['total_amount']];
check(($orderModel->markOrderPaid((int) $vnpayRow['id'], $tx)['ok'] ?? false) === true, 'synthetic VNPay payment recorded');
check(($orderModel->markOrderPaid((int) $vnpayRow['id'], $tx)['ok'] ?? false) === true
    && (int) $db->query("SELECT COUNT(*) FROM payment_transactions WHERE external_tx_id = 'FIXTURE-VNP-001'")->fetchColumn() === 1, 'duplicate callback remains idempotent');
fixtureEnv(['APP_URL' => 'http://bakemate.example']);
check(!VnPayService::isCheckoutReady($db, $adminUser), 'non-HTTPS callback blocked');

fixtureEnv(['VNPAY_TMN_CODE' => '', 'VNPAY_HASH_SECRET' => '', 'VNPAY_SANDBOX_ENABLED' => '0', 'APP_ENV' => 'local', 'APP_URL' => 'http://localhost', 'BAKEMATE_LOCAL_DEMO' => '1']);
check(VnPayService::isLocalSandboxAllowed($db) && VnPayService::isCheckoutReady($db), 'isolated local demo retained');
check(($orderModel->addItemToCart(null, 1, 0, 1)['ok'] ?? false) === true, 'local demo fixture cart');
$demoOrder = $orderModel->placeOrder($input + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], null);
check(($demoOrder['ok'] ?? false) === true && ($demoOrder['payment']['payment_status'] ?? '') === 'pending_verify', 'local demo order retained');
$demoParams = VnPayService::buildSignedLocalReturnParams('BM-FIXTURE', 5000);
check((VnPayService::verifyReturnParams($demoParams, $db)['valid_sig'] ?? false) === true, 'local sandbox signature retained');
$controller = new FixtureOrderController($orderModel);
$_GET = ['code' => $demoOrder['order_code']];
$controller->vnpaySandbox();
check($controller->viewName === 'pages/vnpay-sandbox'
    && str_contains((string) ($controller->viewData['successUrl'] ?? ''), 'a=vnpayLocalComplete'), 'eligible order reaches isolated local sandbox');

fixtureEnv([
    'APP_ENV' => 'production', 'APP_URL' => 'https://bakemate.example', 'BAKEMATE_LOCAL_DEMO' => '0',
    'VNPAY_TMN_CODE' => 'TEST1234', 'VNPAY_HASH_SECRET' => 'synthetic_fixture_secret_123456',
    'VNPAY_URL' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    'VNPAY_SANDBOX_ENABLED' => '1',
]);
$controller->orderSuccess();
check(($controller->viewData['vnpayRetryEligible'] ?? false) === true
    && ($controller->viewData['vnpayRetryUrl'] ?? 'unexpected') === '', 'local sandbox order stays isolated on production');

fixtureEnv(['VNPAY_URL' => 'https://pay.vnpay.vn/paymentv2/vpcpay.html']);
$controller->orderSuccess();
check(($controller->viewData['vnpayRetryUrl'] ?? 'unexpected') === '', 'local sandbox order never receives live pay.vnpay.vn retry link');

check(($orderModel->addItemToCart(null, 1, 0, 1)['ok'] ?? false) === true, 'live VNPay fixture cart');
$liveOrder = $orderModel->placeOrder($input + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], null);
check(($liveOrder['ok'] ?? false) === true, 'live VNPay fixture order created');
$_GET = ['code' => $liveOrder['order_code']];
$controller->orderSuccess();
check(($controller->viewData['vnpayRetryEligible'] ?? false) === true
    && str_starts_with((string) ($controller->viewData['vnpayRetryUrl'] ?? ''), 'https://pay.vnpay.vn/'), 'eligible pending live order has HTTPS live retry link');

fixtureEnv(['APP_URL' => 'http://bakemate.example']);
$beforeRetry = snapshot($db);
try {
    $controller->vnpaySandbox();
    throw new RuntimeException('FAIL: non-HTTPS retry accepted');
} catch (FixtureRedirect $redirect) {
    check(str_contains($redirect->getMessage(), 'vnpay=error') && snapshot($db) === $beforeRetry, 'non-HTTPS retry blocked without DB changes');
}
$controller->orderSuccess();
check(($controller->viewData['vnpayRetryEligible'] ?? false) === true
    && ($controller->viewData['vnpayRetryUrl'] ?? 'unexpected') === '', 'non-HTTPS callback hides retry link');

$db->prepare("UPDATE orders SET status = 'cancelled' WHERE order_code = ?")->execute([$liveOrder['order_code']]);
try {
    $controller->vnpaySandbox();
    throw new RuntimeException('FAIL: cancelled order retry accepted');
} catch (FixtureRedirect $redirect) {
    check(!str_contains($redirect->getMessage(), 'vnpay=error'), 'cancelled order retry denied');
}
$controller->orderSuccess();
check(($controller->viewData['vnpayRetryEligible'] ?? true) === false
    && ($controller->viewData['vnpayRetryUrl'] ?? 'unexpected') === '', 'cancelled order has no payment prompt');

foreach ([$vnpayOrder['order_code'] => 'paid', $vietResult['order_code'] => 'other method'] as $retryCode => $label) {
    $_GET = ['code' => $retryCode];
    try {
        $controller->vnpaySandbox();
        throw new RuntimeException('FAIL: ' . $label . ' retry accepted');
    } catch (FixtureRedirect $redirect) {
        check(
            str_contains($redirect->getMessage(), 'orderSuccess') || str_contains($redirect->getMessage(), 'c=order&a=orders'),
            $label . ' order retry denied'
        );
    }
}
$_GET = [];
fixtureEnv(['APP_ENV' => 'local', 'APP_URL' => 'http://localhost', 'VNPAY_TMN_CODE' => '', 'VNPAY_HASH_SECRET' => '', 'BAKEMATE_LOCAL_DEMO' => '0']);
check(!VnPayService::isCheckoutReady($db), 'local demo opt-in required');

// COD không phụ thuộc vào các tích hợp thanh toán; giao dịch SQLite cô lập vẫn trừ tồn kho và xóa món được chọn.
$preCod = snapshot($db);
$cod = $orderModel->placeOrder($input + ['payment_method' => 'cod'], $userId);
$postCod = snapshot($db);
check(($cod['ok'] ?? false) === true && $postCod['orders'] === $preCod['orders'] + 1
    && $postCod['stock'] === $preCod['stock'] - 1 && $postCod['coupons'] === $preCod['coupons']
    && $postCod['cart_db'] === $preCod['cart_db'] - 1, 'COD keeps order, stock and cart behavior');
