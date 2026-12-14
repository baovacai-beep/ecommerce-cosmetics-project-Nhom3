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

$_SESSION = [];
$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
DatabaseBootstrap::importSqliteSchema($db);
$orderModel = new OrderModel($db);
$contentModel = new ContentModel($db);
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

// 2. Kiểm soát truy cập VNPay Sandbox cho QA/demo
setEnvMap([
    'VNPAY_URL' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
    'VNPAY_SANDBOX_ENABLED' => '0',
    'VNPAY_SANDBOX_ALLOWED_EMAILS' => '',
]);
assertPass(!VnPayService::isCheckoutReady($db, $adminUser), '3a. VNPay sandbox fail-closed when VNPAY_SANDBOX_ENABLED=0');

setEnvMap(['VNPAY_SANDBOX_ENABLED' => '1']);
assertPass(!VnPayService::isCheckoutReady($db, null), '3b. guest blocked from VNPay sandbox');
assertPass(!VnPayService::isCheckoutReady($db, $customerUser), '3c. non-allowlisted customer blocked from VNPay sandbox');
assertPass(VnPayService::isCheckoutReady($db, $adminUser) && VnPayService::isCheckoutReady($db, $staffUser), '3d. admin & staff allowed for VNPay sandbox QA');

setEnvMap(['VNPAY_SANDBOX_ALLOWED_EMAILS' => 'other@example.com, ' . $customerUser['email']]);
assertPass(VnPayService::isCheckoutReady($db, $customerUser), '3e. explicitly allowlisted QA customer allowed for VNPay sandbox');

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

// Tạo 1 đơn VNPay Sandbox bằng tài khoản QA được phép
assertPass(($orderModel->addItemToCart((int) $adminUser['id'], 1, 2, 1)['ok'] ?? false) === true, '4a. QA cart add');
$vnpOrder = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'ewallet', 'ewallet_provider' => 'VNPAY'], (int) $adminUser['id']);
assertPass(($vnpOrder['ok'] ?? false) === true, '4b. QA VNPay Sandbox order created');
$orderCode = (string) $vnpOrder['order_code'];
$orderRow = $orderModel->getOrderByCode($orderCode);
assertPass(is_array($orderRow) && $orderRow['payment_status'] === 'pending_verify', '4c. order starts as pending_verify');
$orderAmount = (int) $orderRow['total_amount'];

$payUrl = VnPayService::buildPaymentUrl($orderCode, $orderAmount, (string) VnPayService::paymentReturnUrl($adminUser), '127.0.0.1');
assertPass(str_starts_with($payUrl, 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html?'), '4d. payment URL targets new sandbox.vnpaytest.vn');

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

// 3. Merchant không khớp bị từ chối
$wrongTmn = $buildSigned(['vnp_TmnCode' => 'OTHER999']);
assertPass((VnPayService::verifyReturnParams($wrongTmn, $db)['valid_sig'] ?? true) === false, '5a. mismatched vnp_TmnCode rejected by verifyReturnParams');
$ipnWrongTmn = invokeIpn($controller, $wrongTmn);
assertPass(($ipnWrongTmn['RspCode'] ?? '') === '97', '5b. mismatched vnp_TmnCode rejected by IPN with RspCode=97');
$retWrongTmn = invokeReturn($controller, $wrongTmn);
assertPass(str_contains($retWrongTmn, 'vnpay=invalid'), '5c. mismatched vnp_TmnCode rejected by Return URL');

// 4. Chữ ký sai bị từ chối
$badSig = $buildSigned();
$badSig['vnp_SecureHash'] = str_repeat('a', 128);
$ipnBadSig = invokeIpn($controller, $badSig);
assertPass(($ipnBadSig['RspCode'] ?? '') === '97', '6a. invalid HMAC-SHA512 rejected by IPN with RspCode=97');
$retBadSig = invokeReturn($controller, $badSig);
assertPass(str_contains($retBadSig, 'vnpay=invalid'), '6b. invalid HMAC-SHA512 rejected by Return URL');

// 5. Số tiền sai bị từ chối
$wrongAmt = $buildSigned(['vnp_Amount' => (string) (($orderAmount + 1000) * 100)]);
$ipnWrongAmt = invokeIpn($controller, $wrongAmt);
assertPass(($ipnWrongAmt['RspCode'] ?? '') === '04', '7a. mismatched amount rejected by IPN with RspCode=04');
$retWrongAmt = invokeReturn($controller, $wrongAmt);
assertPass(str_contains($retWrongAmt, 'vnpay=error'), '7b. mismatched amount rejected by Return URL');

// 6. Return URL hợp lệ KHÔNG tự ý đánh dấu đơn đã thanh toán
$validParams = $buildSigned();
$retBeforeIpn = invokeReturn($controller, $validParams);
$rowAfterRet = $orderModel->getOrderByCode($orderCode);
assertPass(
    str_contains($retBeforeIpn, 'vnpay=pending_ipn')
    && ($rowAfterRet['payment_status'] ?? '') === 'pending_verify'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 0,
    '8. Return URL displays pending_ipn and NEVER marks order paid in DB'
);

// 7. IPN thất bại / hủy (mã 24) không đánh dấu đơn paid
$cancelIpn = invokeIpn($controller, $buildSigned(['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02', 'vnp_TransactionNo' => '0']));
$rowAfterCancelIpn = $orderModel->getOrderByCode($orderCode);
assertPass(
    ($cancelIpn['RspCode'] ?? '') === '00'
    && ($rowAfterCancelIpn['payment_status'] ?? '') === 'pending_verify'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 0,
    '9. failed/cancelled IPN returns RspCode=00 without marking order paid'
);

// 8. IPN hợp lệ cập nhật DB đúng 1 giao dịch với gateway=vnpay_sandbox_ipn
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
    '10a. valid IPN marks order paid with gateway=vnpay_sandbox_ipn'
);

// Return URL sau khi IPN đã chốt paid hiển thị success
$retAfterIpn = invokeReturn($controller, $validParams);
assertPass(str_contains($retAfterIpn, 'vnpay=success'), '10b. Return URL displays success once DB already updated by IPN');

// 9. IPN trùng lặp không ghi nhận thanh toán hai lần
$dupIpn = invokeIpn($controller, $validParams);
assertPass(
    ($dupIpn['RspCode'] ?? '') === '02'
    && (int) $db->query('SELECT COUNT(*) FROM payment_transactions')->fetchColumn() === 1,
    '11. duplicate IPN returns RspCode=02 with strictly 1 payment_transactions row'
);

// 10. Giao dịch VNPay Sandbox KHÔNG được tính vào doanh thu thực tế; đơn VietQR/COD thật vẫn tính bình thường
$statsAfterSandbox = $contentModel->getDashboardStats('all');
assertPass((int) $statsAfterSandbox['paid_revenue'] === 0 && (int) $statsAfterSandbox['paid_orders_count'] === 0, '12a. VNPay Sandbox paid order excluded from real paid_revenue');

// Kiểm tra COD & VietQR vẫn hoạt động bình thường và được tính doanh thu thực tế
setEnvMap([
    'VIETQR_BANK_ID' => 'MB',
    'VIETQR_BANK_NAME' => 'MB Bank',
    'VIETQR_BANK_BIN' => '970422',
    'VIETQR_ACCOUNT_NO' => '123456789012',
    'VIETQR_ACCOUNT_NAME' => 'CONG TY BANH A',
    'VIETQR_RECEIVER_CONFIRMED' => '1',
]);
assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 2, 1)['ok'] ?? false) === true, '12b. customer cart add for COD');
$codRes = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'cod'], (int) $customerUser['id']);
assertPass(($codRes['ok'] ?? false) === true, '12c. COD unaffected');

assertPass(($orderModel->addItemToCart((int) $customerUser['id'], 1, 2, 1)['ok'] ?? false) === true, '12d. customer cart add for VietQR');
$vqrRes = $orderModel->placeOrder($checkoutInput + ['payment_method' => 'vietqr'], (int) $customerUser['id']);
assertPass(($vqrRes['ok'] ?? false) === true, '12e. VietQR unaffected');
$vqrRow = $orderModel->getOrderByCode((string) $vqrRes['order_code']);
$vqrPaid = $orderModel->markOrderPaid((int) $vqrRow['id'], [
    'gateway' => 'sepay_live',
    'order_code' => (string) $vqrRow['order_code'],
    'external_tx_id' => 'SEPAY-SYNTH-9001',
    'amount' => (int) $vqrRow['total_amount'],
]);
assertPass(($vqrPaid['ok'] ?? false) === true, '12f. VietQR real payment recorded');
$statsAfterReal = $contentModel->getDashboardStats('all');
assertPass(
    (int) $statsAfterReal['paid_revenue'] === (int) $vqrRow['total_amount']
    && (int) $statsAfterReal['paid_orders_count'] === 1,
    '12g. real VietQR payment counted in paid_revenue while Sandbox order stays excluded'
);

echo "ALL_VNPAY_SANDBOX_SECURITY_TESTS_PASSED" . PHP_EOL;
