<?php
// Endpoint chatbot: POST {"message": "..."} -> {"reply": "..."}
session_start();
header('Content-Type: application/json; charset=utf-8');

function out(int $code, array $body): void
{
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['error' => 'Chỉ nhận POST.']);

$input = json_decode(file_get_contents('php://input'), true);
$message = is_array($input) && is_string($input['message'] ?? null) ? trim($input['message']) : '';
if ($message === '' || strlen($message) > 4000) out(400, ['error' => 'Tin nhắn trống hoặc quá dài.']);

// Giới hạn 10 tin nhắn/phút cho mỗi phiên
$now = time();
$hits = array_filter($_SESSION['chat_hits'] ?? [], fn($t) => $t > $now - 60);
if (count($hits) >= 10) out(429, ['error' => 'Bạn hỏi nhanh quá, chờ 1 phút nhé.']);
$_SESSION['chat_hits'] = [...$hits, $now];

$configFile = __DIR__ . '/config/gemini.local.php';
$config = is_file($configFile) ? require $configFile : [];
if (empty($config['api_key'])) out(500, ['error' => 'Chưa cấu hình API key.']);

$data = file_get_contents(__DIR__ . '/database/banh.json');
if ($data === false) out(500, ['error' => 'Không đọc được dữ liệu.']);

$system = <<<TXT
Bạn là trợ lý tư vấn làm bánh của cửa hàng.
Quy tắc:
- Chỉ trả lời về làm bánh, nguyên liệu, công thức. Câu hỏi khác thì từ chối lịch sự.
- Công thức, sản phẩm, giá: chỉ lấy từ DỮ LIỆU bên dưới. Không có thì nói là chưa có thông tin, không tự bịa.
- Kiến thức làm bánh chung được phép trả lời, nhưng nói rõ đó là gợi ý chung.
- Trả lời tiếng Việt, ngắn gọn, văn bản thuần (không dùng markdown).

DỮ LIỆU:
$data
TXT;

$body = [
    'model' => $config['model'] ?? 'gemini-3.5-flash-lite',
    'system_instruction' => $system,
    'input' => $message,
];
if (!empty($_SESSION['chat_previous_id'])) {
    $body['previous_interaction_id'] = $_SESSION['chat_previous_id'];
}

$ch = curl_init('https://generativelanguage.googleapis.com/v1beta/interactions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $config['api_key']],
    CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
]);
$raw = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

if ($raw === false || $status !== 200) {
    error_log("Gemini lỗi $status: " . ($raw ?: $curlError));
    unset($_SESSION['chat_previous_id']); // lịch sử có thể đã hết hạn
    if ($status === 429) out(429, ['error' => 'Chatbot đang hết lượt miễn phí, thử lại sau.']);
    out(502, ['error' => 'Chatbot đang lỗi, thử lại nhé.']);
}

$result = json_decode($raw, true);
$reply = '';
foreach ($result['steps'] ?? [] as $step) {
    if (($step['type'] ?? '') !== 'model_output') continue;
    foreach ($step['content'] ?? [] as $part) {
        if (($part['type'] ?? '') === 'text') $reply .= $part['text'];
    }
}
if ($reply === '') {
    error_log("Gemini không trả về chữ: $raw");
    out(502, ['error' => 'Chatbot chưa trả lời được, thử hỏi lại nhé.']);
}

$_SESSION['chat_previous_id'] = $result['id'] ?? null;
out(200, ['reply' => $reply]);
