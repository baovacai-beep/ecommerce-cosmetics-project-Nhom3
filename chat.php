<?php
declare(strict_types=1);

/**
 * Endpoint Chatbot BakeMate:
 * POST {"message": "..."} -> {"reply": "...", "mode": "huggingface|gemini|gemini_fallback|local_catalog|local_fallback", "provider_used": "..."}
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/core/Env.php';
Env::load(__DIR__ . '/.env');
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Model.php';
require_once __DIR__ . '/models/ContentModel.php';
require_once __DIR__ . '/core/ChatbotService.php';

function chatOut(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    chatOut(405, ['error' => 'Chỉ nhận POST.']);
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (is_array($input) && !empty($input['reset'])) {
    unset($_SESSION['chat_previous_id'], $_SESSION['chat_history']);
    chatOut(200, ['ok' => true, 'reset' => true]);
}

$message = is_array($input) && is_string($input['message'] ?? null) ? trim($input['message']) : '';
if ($message === '' || mb_strlen($message, 'UTF-8') > 4000) {
    chatOut(400, ['error' => 'Tin nhắn trống hoặc quá dài.']);
}

$service = new ChatbotService(__DIR__);
$cfg = $service->getEffectiveConfig();
if (empty($cfg['enabled'])) {
    chatOut(403, [
        'error' => 'Trợ lý AI hiện đang tạm tắt bởi Quản trị viên.',
        'mode' => 'disabled',
    ]);
}

// Giới hạn 12 tin nhắn/phút cho mỗi phiên
$now = time();
$hits = array_values(array_filter($_SESSION['chat_hits'] ?? [], static fn($t): bool => (int) $t > ($now - 60)));
if (count($hits) >= 12) {
    chatOut(429, ['error' => 'Bạn hỏi nhanh quá, chờ một chút nhé.']);
}
$hits[] = $now;
$_SESSION['chat_hits'] = $hits;

$history = is_array($_SESSION['chat_history'] ?? null) ? $_SESSION['chat_history'] : [];
$previousId = isset($_SESSION['chat_previous_id']) && is_string($_SESSION['chat_previous_id'])
    ? $_SESSION['chat_previous_id']
    : null;

$result = $service->reply($message, $history, $previousId, $cfg);

if (empty($result['ok'])) {
    chatOut((int) ($result['status'] ?? 500), [
        'error' => (string) ($result['error'] ?? 'Không thể trả lời lúc này.'),
        'mode' => (string) ($result['mode'] ?? 'error'),
    ]);
}

$replyText = (string) ($result['reply'] ?? '');
$history[] = ['role' => 'user', 'content' => $message];
$history[] = ['role' => 'assistant', 'content' => $replyText];
$_SESSION['chat_history'] = array_slice($history, -8);

if (!empty($result['previous_interaction_id'])) {
    $_SESSION['chat_previous_id'] = (string) $result['previous_interaction_id'];
} else {
    unset($_SESSION['chat_previous_id']);
}

chatOut(200, [
    'reply' => $replyText,
    'mode' => (string) ($result['mode'] ?? 'local_catalog'),
    'provider_used' => (string) ($result['provider_used'] ?? 'local'),
    'model_used' => (string) ($result['model_used'] ?? ''),
]);
