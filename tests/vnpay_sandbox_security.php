<?php
declare(strict_types=1);

// Chạy: C:\xampp\php\php.exe tests/vnpay_sandbox_security.php
// Chỉ dùng SQLite trong bộ nhớ và credentials giả lập (KHÔNG dùng secret thật, KHÔNG gọi mạng ngoài).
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

class VnpayTestRedirect extends RuntimeException {}
class VnpayTestIpnResponse extends RuntimeException
{
    public function __construct(public array $payload)
    {
        parent::__construct(json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}');
    }
}

class TestableOrderController extends OrderController
{
    public string $viewName = '';
    public array $viewData = [];
    public ?array $mockUser = null;

    public function __construct(private OrderModel $fixtureModel)
    {
        parent::__construct();
    }

    protected function resolveCurrentUser(): ?array
    {
        return $this->mockUser;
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
        throw new VnpayTestRedirect($path);
    }

    protected function emitVnpayIpnJson(array $payload): never
    {
        throw new VnpayTestIpnResponse($payload);
    }
}

function setEnvMap(array $values): void
{
    foreach ($values as $key => $value) {
        putenv($key . '=' . $value);
    }
}

function assertPass(bool $cond, string $label): void
{
    if (!$cond) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

function invokeIpn(TestableOrderController $controller, array $query): array
{
    $_GET = $query;
    try {
        $controller->vnpayIpn();
        throw new RuntimeException('FAIL: vnpayIpn did not emit JSON');
    } catch (VnpayTestIpnResponse $res) {
        return $res->payload;
    }
}

function invokeReturn(TestableOrderController $controller, array $query): string
{
    $_GET = $query;
    try {
        $controller->vnpayReturn();
        throw new RuntimeException('FAIL: vnpayReturn did not redirect');
    } catch (VnpayTestRedirect $redir) {
        return $redir->getMessage();
    }
}

function invokeLocalComplete(TestableOrderController $controller, array $query): string
{
    $_GET = $query;
    try {
        $controller->vnpayLocalComplete();
        throw new RuntimeException('FAIL: vnpayLocalComplete did not redirect');
    } catch (VnpayTestRedirect $redir) {
        return $redir->getMessage();
    }
}

$_SESSION = [];
$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
DatabaseBootstrap::importSqliteSchema($db);
$orderModel = new OrderModel($db);
$contentModel = new ContentModel($db);
$productModel = new ProductModel($db);
$controller = new TestableOrderController($orderModel);

$fakeTmn = 'SYNTH001';
$fakeSecret = 'synthetic_vnpay_hash_secret_for_local_unit_test_only';

$adminUser = $db->query("SELECT id, email, role FROM users WHERE role = 'admin' LIMIT 1")->fetch();
$staffUser = $db->query("SELECT id, email, role FROM users WHERE role = 'staff' LIMIT 1")->fetch();
$customerUser = $db->query("SELECT id, email, role FROM users WHERE role = 'customer' LIMIT 1")->fetch();
assertPass(is_array($adminUser) && is_array($staffUser) && is_array($customerUser), 'loaded synthetic fixture users');

// 1. URL Sandbox mới (sandbox.vnpaytest.vn) & tên miền cũ được chấp nhận; URL giả mạo bị từ chối
setEnvMap([
    'APP_ENV' => 'production',
    'APP_URL' => 'https://bakemate.example',
    'BAKEMATE_LOCAL_DEMO' => '0',
    'VNPAY_TMN_CODE' => $fakeTmn,
    'VNPAY_HASH_SECRET' => $fakeSecret,
    'VNPAY_URL' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    'VNPAY_SANDBOX_ENABLED' => '0',
    'VNPAY_SANDBOX_ALLOWED_EMAILS' => '',
]);

assertPass(VnPayService::isConfigured() && VnPayService::isSandboxUrl(), '1a. new sandbox.vnpaytest.vn URL accepted and recognized as sandbox');
assertPass(VnPayService::ipnGatewayName() === 'vnpay_sandbox_ipn', '1b. sandbox IPN uses distinct vnpay_sandbox_ipn gateway');

setEnvMap(['VNPAY_URL' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html']);
assertPass(VnPayService::isConfigured() && VnPayService::isSandboxUrl(), '1c. legacy sandbox.vnpayment.vn URL retained as sandbox');

setEnvMap(['VNPAY_URL' => 'https://pay.vnpay.vn/paymentv2/vpcpay.html']);
assertPass(VnPayService::isConfigured() && !VnPayService::isSandboxUrl() && VnPayService::ipnGatewayName() === 'vnpay_ipn', '1d. live pay.vnpay.vn URL recognized as non-sandbox');

$spoofedUrls = [
    'http://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    'https://evil-vnpaytest.vn/paymentv2/vpcpay.html',
    'https://sandbox.vnpaytest.vn.evil.com/paymentv2/vpcpay.html',
    'https://attacker.vnpaytest.vn/paymentv2/vpcpay.html',
    'https://sandbox.vnpaytest.vn/evil/redirect',
    'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html?next=https://evil.com',
    'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html#frag',
    'https://user:pass@sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    'https://sandbox.vnpaytest.vn:8443/paymentv2/vpcpay.html',
];
foreach ($spoofedUrls as $badUrl) {
    setEnvMap(['VNPAY_URL' => $badUrl]);
    assertPass(!VnPayService::isConfigured() && !VnPayService::isSandboxUrl(), '2. spoofed/invalid URL rejected: ' . $badUrl);
}

// 2. RBAC C05 Matrix & kiểm soát truy cập VNPay Sandbox
setEnvMap([
    'VNPAY_URL' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    'VNPAY_SANDBOX_ENABLED' => '0',
    'VNPAY_SANDBOX_ALLOWED_EMAILS' => '',
]);
assertPass(!VnPayService::isCheckoutReady($db, $adminUser), '3a. VNPay sandbox fail-closed when VNPAY_SANDBOX_ENABLED=0');

setEnvMap([
    'VNPAY_SANDBOX_ENABLED' => '1',
    'VNPAY_SANDBOX_ALLOWED_EMAILS' => $staffUser['email'],
]);
assertPass(!VnPayService::isCheckoutReady($db, null), '3b. guest blocked from VNPay sandbox');
assertPass(!VnPayService::isCheckoutReady($db, $customerUser), '3c. non-allowlisted customer blocked from VNPay sandbox');
assertPass(!VnPayService::isUserAllowedForSandbox($staffUser) && !VnPayService::isCheckoutReady($db, $staffUser) && VnPayService::paymentReturnUrl($staffUser) === null, '3d. staff strictly blocked from VNPay sandbox even if email is listed');
assertPass(VnPayService::isCheckoutReady($db, $adminUser), '3e. admin allowed for controlled VNPay sandbox QA');
assertPass(
    !in_array('staff', Rbac::PAGE_PERMISSIONS['order.checkout'] ?? [], true)
    && !in_array('staff', Rbac::PAGE_PERMISSIONS['order.vnpaySandbox'] ?? [], true)
    && !in_array('staff', Rbac::PAGE_PERMISSIONS['order.vnpayLocalComplete'] ?? [], true)
    && !in_array('staff', Rbac::PAGE_PERMISSIONS['order.vnpayReturn'] ?? [], true),
    '3f. RBAC denies staff on checkout, vnpaySandbox, vnpayLocalComplete, vnpayReturn'
);

setEnvMap(['VNPAY_SANDBOX_ALLOWED_EMAILS' => 'other@example.com, ' . $customerUser['email']]);
assertPass(VnPayService::isCheckoutReady($db, $customerUser), '3g. explicitly allowlisted QA customer allowed for VNPay sandbox');

$checkoutInput = [
    'customer_name' => 'QA VNPay Tester',
    'customer_phone' => '0900000001',
    'province' => 'TP. Hồ Chí Minh',
    'district' => 'Quận 3',
    'ward' => 'Phường Võ Thị Sáu',
    'street_address' => '59C Nguyen Dinh Chieu',
    'shipping_method' => 'pickup',
    'accept_terms' => true,
];

// Staff bị chặn tuyệt đối ở backend placeOrder (kể cả khi tự gọi trực tiếp)
$orderModel->addItemToCart((int) $staffUser['id'], 1, 2, 1);
$staffOrderAttempt = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], (int) $staffUser['id']);
assertPass(($staffOrderAttempt['ok'] ?? true) === false && (int) ($staffOrderAttempt['code'] ?? 0) === 403, '3h. staff denied by OrderModel::placeOrder with 403');
$db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([(int) $staffUser['id']]);

// 3. Ngưỡng thanh toán tối thiểu 5.000 VND (KHÔNG tự tăng số tiền bằng max())
assertPass(
    VnPayService::buildPaymentUrl('BM-MIN-TEST', 4999, 'https://bakemate.example/index.php?c=order&a=vnpayReturn', '127.0.0.1') === '',
    '4a. buildPaymentUrl rejects amount < 5,000 VND without silently inflating'
);
$minOkUrl = VnPayService::buildPaymentUrl('BM-MIN-TEST', 5000, 'https://bakemate.example/index.php?c=order&a=vnpayReturn', '127.0.0.1');
assertPass(str_contains($minOkUrl, 'vnp_Amount=500000'), '4b. buildPaymentUrl accepts exact 5,000 VND as vnp_Amount=500000');

// Tạo 1 biến thể giá 3.000 VND trong bộ nhớ SQLite để kiểm thử placeOrder từ chối < 5.000 VND
$db->prepare('UPDATE product_variants SET price = 3000 WHERE product_id = 1 AND option_index = 0')->execute();
$stockLowBefore = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 0, 1)['ok'] ?? false) === true, '4c. low-price cart item added');
$lowOrderAttempt = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], (int) $customerUser['id']);
$stockLowAfter = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 0')->fetchColumn();
assertPass(
    ($lowOrderAttempt['ok'] ?? true) === false
    && str_contains((string) ($lowOrderAttempt['message'] ?? ''), '5.000')
    && $stockLowAfter === $stockLowBefore
    && (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 0,
    '4d. OrderModel::placeOrder rejects VNPay total < 5,000 VND with zero order and zero stock change'
);
$db->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([(int) $customerUser['id']]);
$db->prepare('UPDATE product_variants SET price = 52000 WHERE product_id = 1 AND option_index = 0')->execute();

// 4. Tạo đơn VNPay Sandbox bằng QA Customer được phép -> gắn ewallet_provider=VNPAY_SANDBOX theo từng đơn
$_SESSION['bakemate_auth_user'] = $customerUser;
assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 2, 1)['ok'] ?? false) === true, '5a. QA customer cart add');
$vnpOrder = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], (int) $customerUser['id']);
assertPass(($vnpOrder['ok'] ?? false) === true, '5b. QA customer VNPay Sandbox order created');
$orderCode = (string) $vnpOrder['order_code'];
$orderRow = $orderModel->getOrderByCode($orderCode);
assertPass(
    is_array($orderRow)
    && $orderRow['payment_status'] === 'pending_verify'
    && ($orderRow['ewallet_provider'] ?? '') === VnPayService::PROVIDER_SANDBOX
    && VnPayService::isSandboxOrder($orderRow),
    '5c. order permanently bound to ewallet_provider=VNPAY_SANDBOX'
);
$orderAmount = (int) $orderRow['total_amount'];

$payUrl = VnPayService::buildPaymentUrl($orderCode, $orderAmount, (string) VnPayService::paymentReturnUrl($customerUser), '127.0.0.1');
assertPass(str_starts_with($payUrl, 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html?'), '5d. payment URL targets new sandbox.vnpaytest.vn');

// Helper tạo bộ tham số VNPay ký HMAC-SHA512 hợp lệ
$buildSigned = static function (array $overrides = []) use ($fakeTmn, $fakeSecret, $orderCode, $orderAmount): array {
    $p = array_merge([
        'vnp_TmnCode' => $fakeTmn,
        'vnp_TxnRef' => $orderCode,
        'vnp_Amount' => (string) ($orderAmount * 100),
        'vnp_ResponseCode' => '00',
        'vnp_TransactionStatus' => '00',
        'vnp_TransactionNo' => '14999901',
        'vnp_BankCode' => 'NCB',
        'vnp_PayDate' => '20261214180000',
    ], $overrides);
    $p['vnp_SecureHash'] = VnPayService::signParams($p, $fakeSecret);
    return $p;
};

// 5. Merchant không khớp, chữ ký sai, số tiền sai bị từ chối
$wrongTmn = $buildSigned(['vnp_TmnCode' => 'OTHER999']);
assertPass((VnPayService::verifyReturnParams($wrongTmn, $db)['valid_sig'] ?? true) === false, '6a. mismatched vnp_TmnCode rejected by verifyReturnParams');
$ipnWrongTmn = invokeIpn($controller, $wrongTmn);
assertPass(($ipnWrongTmn['RspCode'] ?? '') === '97', '6b. mismatched vnp_TmnCode rejected by IPN with RspCode=97');
$retWrongTmn = invokeReturn($controller, $wrongTmn);
assertPass(str_contains($retWrongTmn, 'vnpay=invalid'), '6c. mismatched vnp_TmnCode rejected by Return URL');

$badSig = $buildSigned();
$badSig['vnp_SecureHash'] = str_repeat('a', 128);
$ipnBadSig = invokeIpn($controller, $badSig);
assertPass(($ipnBadSig['RspCode'] ?? '') === '97', '7a. invalid HMAC-SHA512 rejected by IPN with RspCode=97');
$retBadSig = invokeReturn($controller, $badSig);
assertPass(str_contains($retBadSig, 'vnpay=invalid'), '7b. invalid HMAC-SHA512 rejected by Return URL');

$wrongAmt = $buildSigned(['vnp_Amount' => (string) (($orderAmount + 1000) * 100)]);
$ipnWrongAmt = invokeIpn($controller, $wrongAmt);
assertPass(($ipnWrongAmt['RspCode'] ?? '') === '04', '8a. mismatched amount rejected by IPN with RspCode=04');
$retWrongAmt = invokeReturn($controller, $wrongAmt);
assertPass(str_contains($retWrongAmt, 'vnpay=error'), '8b. mismatched amount rejected by Return URL');

// 6. Pending Sandbox callback khi VNPAY_SANDBOX_ENABLED=0 bị chặn an toàn (fail-closed)
$validParams = $buildSigned();
setEnvMap(['VNPAY_SANDBOX_ENABLED' => '0']);
$ipnWhenDisabled = invokeIpn($controller, $validParams);
$retWhenDisabled = invokeReturn($controller, $validParams);
assertPass(
    ($ipnWhenDisabled['RspCode'] ?? '') === '99'
    && str_contains($retWhenDisabled, 'vnpay=error')
    && str_contains(urldecode($retWhenDisabled), 'VNPAY_SANDBOX_ENABLED=0')
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 0,
    '9a. pending Sandbox callback rejected fail-closed when VNPAY_SANDBOX_ENABLED=0'
);

// Chuyển VNPAY_URL sang Live pay.vnpay.vn không thể chốt đơn VNPAY_SANDBOX thành giao dịch thật
setEnvMap(['VNPAY_URL' => 'https://pay.vnpay.vn/paymentv2/vpcpay.html', 'VNPAY_SANDBOX_ENABLED' => '1']);
$ipnModeMismatch = invokeIpn($controller, $validParams);
assertPass(
    ($ipnModeMismatch['RspCode'] ?? '') === '99'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 0,
    '9b. Live callback mode cannot settle a VNPAY_SANDBOX order'
);
setEnvMap(['VNPAY_URL' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html', 'VNPAY_SANDBOX_ENABLED' => '1']);

// 7. Return URL hợp lệ KHÔNG tự ý đánh dấu đơn đã thanh toán
$retBeforeIpn = invokeReturn($controller, $validParams);
$rowAfterRet = $orderModel->getOrderByCode($orderCode);
assertPass(
    str_contains($retBeforeIpn, 'vnpay=pending_ipn')
    && ($rowAfterRet['payment_status'] ?? '') === 'pending_verify'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 0,
    '10. Return URL displays pending_ipn and NEVER marks order paid in DB'
);

// 8. IPN thất bại / hủy (mã 24) không đánh dấu đơn paid
$cancelIpn = invokeIpn($controller, $buildSigned(['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02', 'vnp_TransactionNo' => '0']));
$rowAfterCancelIpn = $orderModel->getOrderByCode($orderCode);
assertPass(
    ($cancelIpn['RspCode'] ?? '') === '00'
    && ($rowAfterCancelIpn['payment_status'] ?? '') === 'pending_verify'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 0,
    '11. failed/cancelled IPN returns RspCode=00 without marking order paid'
);

// 9. IPN hợp lệ cập nhật DB đúng 1 giao dịch với gateway=vnpay_sandbox_ipn
$okIpn = invokeIpn($controller, $validParams);
$rowAfterIpn = $orderModel->getOrderByCode($orderCode);
$txRow = $db->query("SELECT gateway, external_tx_id, amount FROM payment_transactions WHERE order_id = " . (int) $orderRow['id'])->fetch();
assertPass(
    ($okIpn['RspCode'] ?? '') === '00'
    && ($rowAfterIpn['payment_status'] ?? '') === 'paid'
    && is_array($txRow)
    && $txRow['gateway'] === 'vnpay_sandbox_ipn'
    && $txRow['external_tx_id'] === '14999901'
    && (int) $txRow['amount'] === $orderAmount,
    '12a. valid IPN marks order paid with gateway=vnpay_sandbox_ipn'
);

$retAfterIpn = invokeReturn($controller, $validParams);
assertPass(str_contains($retAfterIpn, 'vnpay=success'), '12b. Return URL displays success once DB already updated by IPN');

$dupIpn = invokeIpn($controller, $validParams);
assertPass(
    ($dupIpn['RspCode'] ?? '') === '02'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 1,
    '12c. duplicate IPN returns RspCode=02 with strictly 1 payment_transactions row'
);

// 10. Cô lập đơn Sandbox sau khi paid: chặn giao hàng, loại khỏi doanh thu + sản phẩm bán chạy, giữ nhãn thử nghiệm vĩnh viễn
foreach (['preparing', 'shipping', 'completed'] as $blockedStatus) {
    $resMove = $orderModel->updateOrderStatus((int) $orderRow['id'], $blockedStatus);
    assertPass(($resMove['ok'] ?? true) === false, '13a. Sandbox order blocked from entering real fulfillment status: ' . $blockedStatus);
}

// Kiểm tra nhãn Sandbox vẫn hiển thị sau khi đơn đã paid kể cả khi tắt VNPAY_SANDBOX_ENABLED=0
setEnvMap(['VNPAY_SANDBOX_ENABLED' => '0']);
$order = $orderModel->getOrderByCode($orderCode);
$vietQr = null;
$vnpayRetryUrl = '';
$vnpayRetryEligible = false;
$vnpayNotice = '';
$vnpayStatus = 'success';
$vnpayIsLive = false;
$orderIsVnpaySandbox = VnPayService::isSandboxOrder($order);
$bankVerifyIsLive = false;
$isLocalDemoMode = false;
$cassoPollSec = 5;
ob_start();
require $root . '/views/pages/order-success.php';
$paidSandboxHtml = (string) ob_get_clean();
assertPass(
    str_contains($paidSandboxHtml, 'VNPay Sandbox – Thanh toán thử nghiệm, không dùng tiền thật'),
    '13b. paid Sandbox order retains permanent Sandbox warning label even after Sandbox is disabled'
);

// Kiểm tra loại trừ khỏi doanh thu Dashboard VÀ ProductModel::getBestsellingProducts
$statsAfterSandbox = $contentModel->getDashboardStats('all');
$bestsellersAfterSandbox = $productModel->getBestsellingProducts(20);
assertPass(
    (int) $statsAfterSandbox['paid_revenue'] === 0
    && (int) $statsAfterSandbox['paid_orders_count'] === 0
    && count($statsAfterSandbox['top_products'] ?? []) === 0,
    '13c. paid Sandbox order excluded from ContentModel::getDashboardStats()'
);
assertPass(
    count($bestsellersAfterSandbox) === 0,
    '13d. paid Sandbox order excluded from ProductModel::getBestsellingProducts()'
);

// Kể cả khi DB có status=completed bất thường cho đơn Sandbox, getBestsellingProducts vẫn loại trừ
$db->prepare("UPDATE orders SET status = 'completed' WHERE id = ?")->execute([(int) $orderRow['id']]);
assertPass(
    count($productModel->getBestsellingProducts(20)) === 0,
    '13e. Sandbox order stays excluded from ProductModel::getBestsellingProducts() even if status=completed'
);
$db->prepare("UPDATE orders SET status = 'pending' WHERE id = ?")->execute([(int) $orderRow['id']]);

// Đơn Sandbox vẫn được phép hủy để hoàn kho
$stockBeforeCancel = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 2')->fetchColumn();
$cancelSandbox = $orderModel->updateOrderStatus((int) $orderRow['id'], 'cancelled');
$stockAfterCancel = (int) $db->query('SELECT stock_qty FROM product_variants WHERE product_id = 1 AND option_index = 2')->fetchColumn();
assertPass(
    ($cancelSandbox['ok'] ?? false) === true && $stockAfterCancel === $stockBeforeCancel + 1,
    '13f. Sandbox order can still be cancelled to restore stock'
);

// 11. COD & VietQR thật không bị ảnh hưởng và vẫn tính doanh thu + bestsellers
setEnvMap([
    'VIETQR_BANK_ID' => 'MB',
    'VIETQR_BANK_NAME' => 'MB Bank',
    'VIETQR_BANK_BIN' => '970422',
    'VIETQR_ACCOUNT_NO' => '123456789012',
    'VIETQR_ACCOUNT_NAME' => 'CONG TY BANH A',
    'VIETQR_RECEIVER_CONFIRMED' => '1',
]);
assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 2, 1)['ok'] ?? false) === true, '14a. customer cart add for COD');
$codRes = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'cod'], (int) $customerUser['id']);
assertPass(($codRes['ok'] ?? false) === true, '14b. COD unaffected');

assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 2, 1)['ok'] ?? false) === true, '14c. customer cart add for VietQR');
$vqrRes = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'vietqr'], (int) $customerUser['id']);
assertPass(($vqrRes['ok'] ?? false) === true, '14d. VietQR unaffected');
$vqrRow = $orderModel->getOrderByCode((string) $vqrRes['order_code']);
$vqrPaid = $orderModel->markOrderPaid((int) $vqrRow['id'], [
    'gateway' => 'sepay_live',
    'order_code' => (string) $vqrRow['order_code'],
    'external_tx_id' => 'SEPAY-SYNTH-9001',
    'amount' => (int) $vqrRow['total_amount'],
]);
assertPass(($vqrPaid['ok'] ?? false) === true, '14e. VietQR real payment recorded');
$statsAfterReal = $contentModel->getDashboardStats('all');
assertPass(
    (int) $statsAfterReal['paid_revenue'] === (int) $vqrRow['total_amount']
    && (int) $statsAfterReal['paid_orders_count'] === 1,
    '14f. real VietQR payment counted in paid_revenue while Sandbox order stays excluded'
);
assertPass(($orderModel->updateOrderStatus((int) $vqrRow['id'], 'preparing')['ok'] ?? false) === true, '14g. real VietQR order can enter preparing');
assertPass(($orderModel->updateOrderStatus((int) $vqrRow['id'], 'shipping')['ok'] ?? false) === true, '14h. real VietQR order can enter shipping');
assertPass(($orderModel->updateOrderStatus((int) $vqrRow['id'], 'completed')['ok'] ?? false) === true, '14i. real VietQR order can enter completed');
$bestsellersAfterReal = $productModel->getBestsellingProducts(20);
assertPass(
    count($bestsellersAfterReal) === 1 && (int) ($bestsellersAfterReal[0]['id'] ?? 0) === 1,
    '14j. real completed VietQR order appears in ProductModel::getBestsellingProducts()'
);

// 12. Khôi phục Local Demo bằng luồng cô lập vnpayLocalComplete & chặn tuyệt đối trên Hosting
setEnvMap([
    'APP_ENV' => 'local',
    'APP_URL' => 'http://localhost',
    'BAKEMATE_LOCAL_DEMO' => '1',
    'VNPAY_TMN_CODE' => '',
    'VNPAY_HASH_SECRET' => '',
    'VNPAY_SANDBOX_ENABLED' => '0',
]);
$_SESSION['bakemate_auth_user'] = $customerUser;
$controller->mockUser = $customerUser;
assertPass(VnPayService::isLocalSandboxAllowed($db), '15a. isolated local demo allowed in local env');
assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 2, 1)['ok'] ?? false) === true, '15b. local demo cart add');
$localOrderRes = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], (int) $customerUser['id']);
assertPass(($localOrderRes['ok'] ?? false) === true, '15c. local demo VNPay order created');
$localOrderCode = (string) $localOrderRes['order_code'];
$localOrderRow = $orderModel->getOrderByCode($localOrderCode);
assertPass(($localOrderRow['ewallet_provider'] ?? '') === VnPayService::PROVIDER_LOCAL_SANDBOX, '15d. local demo order bound to VNPAY_LOCAL_SANDBOX');

$_GET = ['code' => $localOrderCode];
$controller->vnpaySandbox();
$localSuccessUrl = (string) ($controller->viewData['successUrl'] ?? '');
assertPass(
    $controller->viewName === 'pages/vnpay-sandbox'
    && str_contains($localSuccessUrl, 'a=vnpayLocalComplete')
    && !str_contains($localSuccessUrl, 'a=vnpayReturn'),
    '15e. local vnpaySandbox points successUrl to dedicated vnpayLocalComplete (NOT read-only vnpayReturn)'
);

parse_str((string) parse_url($localSuccessUrl, PHP_URL_QUERY), $localSuccessQuery);
$localCompleteRedir = invokeLocalComplete($controller, $localSuccessQuery);
$localOrderAfter = $orderModel->getOrderByCode($localOrderCode);
$localTx = $db->query("SELECT gateway, amount FROM payment_transactions WHERE order_id = " . (int) $localOrderRow['id'])->fetch();
assertPass(
    str_contains($localCompleteRedir, 'vnpay=success')
    && ($localOrderAfter['payment_status'] ?? '') === 'paid'
    && is_array($localTx)
    && $localTx['gateway'] === 'vnpay_local_sandbox'
    && (int) $localTx['amount'] === (int) $localOrderRow['total_amount'],
    '15f. vnpayLocalComplete actually marks local order paid with gateway=vnpay_local_sandbox'
);

// Tạo thêm 1 đơn Local Demo pending rồi giả lập chạy trên Hosting production -> vnpayLocalComplete PHẢI bị chặn tuyệt đối
assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 2, 1)['ok'] ?? false) === true, '15g. second local demo cart add');
$localPendingRes = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], (int) $customerUser['id']);
$localPendingCode = (string) $localPendingRes['order_code'];
$localPendingRow = $orderModel->getOrderByCode($localPendingCode);
$localPendingSigned = VnPayService::buildSignedLocalReturnParams($localPendingCode, (int) $localPendingRow['total_amount'], '00');

setEnvMap([
    'APP_ENV' => 'production',
    'APP_URL' => 'https://bakemate.example',
    'BAKEMATE_LOCAL_DEMO' => '0',
    'VNPAY_TMN_CODE' => $fakeTmn,
    'VNPAY_HASH_SECRET' => $fakeSecret,
    'VNPAY_URL' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    'VNPAY_SANDBOX_ENABLED' => '1',
]);
$txCountBeforeHostAttempt = (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn();
$hostBlockedRedir = invokeLocalComplete($controller, $localPendingSigned);
$localPendingAfter = $orderModel->getOrderByCode($localPendingCode);
assertPass(
    str_contains($hostBlockedRedir, 'vnpay=error')
    && ($localPendingAfter['payment_status'] ?? '') === 'pending_verify'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === $txCountBeforeHostAttempt,
    '15h. vnpayLocalComplete strictly blocked on production/Hosting with zero DB changes'
);

// Staff bị chặn tuyệt đối ở cả Controller vnpaySandbox & vnpayLocalComplete
$_SESSION['bakemate_auth_user'] = $staffUser;
$controller->mockUser = $staffUser;
try {
    $_GET = ['code' => $localOrderCode];
    $controller->vnpaySandbox();
    throw new RuntimeException('FAIL: staff allowed in vnpaySandbox');
} catch (VnpayTestRedirect $staffRedir) {
    assertPass(str_contains($staffRedir->getMessage(), 'c=staff&a=index'), '15i. staff blocked by OrderController::vnpaySandbox');
}
try {
    $_GET = $localPendingSigned;
    $controller->vnpayLocalComplete();
    throw new RuntimeException('FAIL: staff allowed in vnpayLocalComplete');
} catch (VnpayTestRedirect $staffLocalRedir) {
    assertPass(str_contains($staffLocalRedir->getMessage(), 'c=staff&a=index'), '15j. staff blocked by OrderController::vnpayLocalComplete');
}
$_SESSION['bakemate_auth_user'] = $customerUser;
$controller->mockUser = $customerUser;

echo "ALL_VNPAY_SANDBOX_SECURITY_TESTS_PASSED" . PHP_EOL;
