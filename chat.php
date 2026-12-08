<?php
declare(strict_types=1);

/**
 * Endpoint Chatbot BakeMate:
 * POST {"message": "..."} -> {"reply": "...", "mode": "huggingface|gemini|gemini_fallback|local_catalog|local_fallback", "provider_used": "..."}
 * Bảo vệ bằng Session dùng chung (BAKEMATESESSID), CSRF Token, kiểm tra Same-Origin, giới hạn kích thước payload và rate-limit.
 */
require_once __DIR__ . '/core/Env.php';
Env::load(__DIR__ . '/.env');
require_once __DIR__ . '/core/App.php';
require_once __DIR__ . '/core/Csrf.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Model.php';
require_once __DIR__ . '/models/ContentModel.php';
require_once __DIR__ . '/core/ChatbotService.php';

App::initSession();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function chatOut(int $code, array $body): never
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    chatOut(405, ['error' => 'Chỉ nhận POST.']);
}

$rawBody = App::getRawBody();
if (strlen($rawBody) > 16384) {
    chatOut(413, ['error' => 'Dữ liệu yêu cầu vượt quá giới hạn cho phép (16KB).']);
}

// Kiểm tra Same-Origin khi trình duyệt gửi kèm Origin
$originHeader = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
if ($originHeader !== '') {
    $parsedOrigin = parse_url($originHeader);
    $originHost = strtolower((string) ($parsedOrigin['host'] ?? ''));
    $originPort = isset($parsedOrigin['port']) ? (int) $parsedOrigin['port'] : null;

    $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $parsedServer = parse_url('http://' . $rawHost);
    $serverHost = strtolower((string) ($parsedServer['host'] ?? ''));
    $serverPort = isset($parsedServer['port']) ? (int) $parsedServer['port'] : null;

    $defaultOriginPort = strtolower((string) ($parsedOrigin['scheme'] ?? '')) === 'https' ? 443 : 80;
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $defaultServerPort = $isHttps ? 443 : 80;

    if (
        $originHost === ''
        || $serverHost === ''
        || $originHost !== $serverHost
        || ($originPort ?? $defaultOriginPort) !== ($serverPort ?? $defaultServerPort)
    ) {
        chatOut(403, ['error' => 'Nguồn yêu cầu không hợp lệ (Origin mismatch).']);
    }
}

if (!Csrf::verifyRequest()) {
    chatOut(403, ['error' => 'Phiên làm việc hết hạn hoặc mã CSRF không hợp lệ. Vui lòng tải lại trang.']);
}

$input = json_decode($rawBody, true);
if (!is_array($input)) {
    chatOut(400, ['error' => 'Dữ liệu JSON không hợp lệ.']);
}

// Giới hạn 12 yêu cầu/phút cho mỗi phiên (bao gồm cả reset)
$now = time();
$hits = array_values(array_filter($_SESSION['chat_hits'] ?? [], static fn($t): bool => (int) $t > ($now - 60)));
if (count($hits) >= 12) {
    chatOut(429, ['error' => 'Bạn gửi yêu cầu quá nhanh, vui lòng chờ một chút nhé.']);
}
$hits[] = $now;
$_SESSION['chat_hits'] = $hits;

if (!empty($input['reset'])) {
    unset($_SESSION['chat_previous_id'], $_SESSION['chat_history']);
    chatOut(200, ['ok' => true, 'reset' => true]);
}

$message = is_string($input['message'] ?? null) ? trim($input['message']) : '';
if ($message === '' || mb_strlen($message, 'UTF-8') > 1500) {
    chatOut(400, ['error' => 'Tin nhắn trống hoặc vượt quá 1.500 ký tự.']);
}

$service = new ChatbotService(__DIR__);
$cfg = $service->getEffectiveConfig();
if (empty($cfg['enabled'])) {
    chatOut(403, [
        'error' => 'Trợ lý AI hiện đang tạm tắt bởi Quản trị viên.',
        'mode' => 'disabled',
    ]);
}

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
