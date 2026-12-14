<?php
declare(strict_types=1);

// Fixture không dùng API key thật, không gọi mạng hoặc database.
require dirname(__DIR__) . '/core/Env.php';
require dirname(__DIR__) . '/core/ChatbotService.php';

$service = new ChatbotService(dirname(__DIR__), static function (): array {
    return ['status' => 429, 'body' => '{}'];
});
$reply = $service->reply('Thanh toán VietQR được không?', [], null, [
    'enabled' => true,
    'provider' => 'gemini',
    'gemini_key' => 'fixture-only',
    'gemini_model' => 'fixture-model',
], '{}');
if (($reply['provider_used'] ?? '') !== 'local' || ($reply['mode'] ?? '') !== 'local_fallback') {
    throw new RuntimeException('Gemini quota fallback failed');
}
if (str_contains((string) ($reply['reply'] ?? ''), '24/7')) {
    throw new RuntimeException('Fallback claims unconditional bank reconciliation');
}
$context = $service->buildCompactKnowledgeContext('voucher', '{}');
if (str_contains($context, '300.000') || str_contains($context, 'VNPay Sandbox')) {
    throw new RuntimeException('Gemini context contains stale payment or voucher claims');
}
echo "Gemini recovery fallback: PASS\n";
