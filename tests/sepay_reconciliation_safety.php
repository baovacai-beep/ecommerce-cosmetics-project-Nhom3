<?php
declare(strict_types=1);

// Chỉ dùng dữ liệu giả; không gọi SePay hoặc thay đổi database.
date_default_timezone_set('Asia/Ho_Chi_Minh');
putenv('VIETQR_ACCOUNT_NO=1234567890');
$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    foreach (['core', 'models'] as $dir) {
        $path = $root . '/' . $dir . '/' . $class . '.php';
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

$created = date('Y-m-d H:i:s', time() - 3600);
$validTime = date('Y-m-d H:i:s', time() - 1800);
$oldTime = date('Y-m-d H:i:s', time() - 7200);
$base = [
    'id' => '1', 'account_number' => '1234567890', 'amount_in' => '9000.00',
    'transaction_content' => 'THANH TOAN BMQA001', 'transaction_date' => $validTime,
];
$records = SePayService::normalizeTransactions([
    $base,
    array_replace($base, ['id' => '2', 'account_number' => '9999999999']),
    array_replace($base, ['id' => '3', 'account_number' => null]),
    array_replace($base, ['id' => '4', 'amount_in' => '0.00']),
    array_replace($base, ['id' => '5', 'transaction_date' => 'invalid']),
    array_replace($base, ['id' => '6', 'transaction_date' => $oldTime]),
    array_replace($base, ['id' => '7', 'amount_in' => '9000.01']),
    array_replace($base, ['id' => '8', 'transaction_date' => date('Y-m-d H:i:s', time() + 3600)]),
]);
if (count($records) !== 3) {
    throw new RuntimeException('Account, amount or date filtering failed');
}
$eligible = SePayService::filterForOrder($records, $created, 24, 420);
if (count($eligible) !== 1 || $eligible[0]['tid'] !== 'SEPAY-1') {
    throw new RuntimeException('Order time window failed');
}
$matched = CassoService::matchOrderTransaction($eligible, 'QA001', 9000);
if (($matched['transaction_id'] ?? '') !== 'SEPAY-1') {
    throw new RuntimeException('Order matching failed');
}
if (CassoService::matchOrderTransaction($eligible, 'QA001', 9000, ['SEPAY-1']) !== null) {
    throw new RuntimeException('Duplicate transaction guard failed');
}
if (SePayService::filterForOrder($records, '', 24, 420) !== []) {
    throw new RuntimeException('Missing order date must fail closed');
}
$dbCreated = gmdate('Y-m-d H:i:s', time() - 3600 + 3600); // Cùng thời điểm, phiên DB UTC+1.
if (count(SePayService::filterForOrder($records, $dbCreated, 24, 60)) !== 1) {
    throw new RuntimeException('Database timezone offset handling failed');
}
$sqlite = new PDO('sqlite::memory:');
if (SePayService::dbOffsetMinutes($sqlite) !== 0 || SePayService::dbOffsetMinutes(null) !== null) {
    throw new RuntimeException('Database timezone detection failed');
}
$webhook = SePayService::extractWebhookTransactions(json_encode([
    'id' => '9', 'accountNumber' => '1234567890', 'transferType' => 'in',
    'transferAmount' => 9000, 'content' => 'THANH TOAN BMQA001',
    'transactionDate' => $validTime,
]));
if (count($webhook) !== 1 || count(SePayService::filterForOrder($webhook, $created, 24, 420)) !== 1) {
    throw new RuntimeException('Webhook format failed');
}
if (SePayService::extractWebhookTransactions(json_encode([
    'id' => '10', 'accountNumber' => '1234567890', 'transferType' => 'out',
    'transferAmount' => 9000, 'content' => 'THANH TOAN BMQA001',
    'transactionDate' => $validTime,
])) !== []) {
    throw new RuntimeException('Outgoing webhook must be rejected');
}
echo "SePay reconciliation safety: PASS\n";
