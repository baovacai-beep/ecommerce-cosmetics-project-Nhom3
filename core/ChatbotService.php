<?php
declare(strict_types=1);

/**
 * ChatbotService
 * Điều phối AI Chatbot BakeMate:
 * - Chế độ 'auto' (mặc định): Ưu tiên gọi Hugging Face trước. Nếu Hugging Face trả lời hợp lệ -> dùng luôn & cất Gemini đi.
 *   Nếu Hugging Face hết hạn mức (402/429), lỗi hoặc chưa cấu hình -> tự động chuyển sang Gemini 3.5 Flash (nếu bật dự phòng).
 * - Chế độ 'huggingface' | 'gemini' | 'local' được Admin bật/tắt & chọn trực tiếp trong Dashboard.
 * - Ngữ cảnh tinh gọn (Compact Knowledge Context) giúp Gemini 3.5 Flash trả lời thông minh, đúng trọng tâm và ngắn gọn.
 */
class ChatbotService
{
    private const DEFAULT_HF_MODEL = 'Qwen/Qwen2.5-7B-Instruct:fastest';
    private const DEFAULT_HF_ENDPOINT = 'https://router.huggingface.co/v1/chat/completions';
    private const DEFAULT_GEMINI_MODEL = 'gemini-3.5-flash-lite';
    private const GEMINI_INTERACTIONS_URL = 'https://generativelanguage.googleapis.com/v1beta/interactions';

    private string $rootDir;
    /** @var callable|null */
    private $httpTransport;

    public function __construct(?string $rootDir = null, ?callable $httpTransport = null)
    {
        $this->rootDir = $rootDir ?: dirname(__DIR__);
        $this->httpTransport = $httpTransport;
    }

    /**
     * Đọc cấu hình tổng hợp từ DB (site_settings), config/integrations.php và config/gemini.local.php (tùy chọn).
     */
    public function getEffectiveConfig(?ContentModel $contentModel = null): array
    {
        $integrationsPath = $this->rootDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $integrations = is_file($integrationsPath) ? (array) require $integrationsPath : [];

        $localGeminiPath = $this->rootDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'gemini.local.php';
        $localGemini = is_file($localGeminiPath) ? (array) require $localGeminiPath : [];

        $dbSettings = [
            'enabled' => true,
            'provider' => 'auto',
            'fallback_to_gemini' => true,
            'hf_model' => self::DEFAULT_HF_MODEL,
            'gemini_model' => self::DEFAULT_GEMINI_MODEL,
            'system_note' => '',
            'updated_at' => null,
        ];
        if ($contentModel !== null) {
            $dbSettings = array_merge($dbSettings, $contentModel->getChatbotSettings());
        } elseif (class_exists('ContentModel')) {
            try {
                $dbSettings = array_merge($dbSettings, (new ContentModel())->getChatbotSettings());
            } catch (Throwable) {
                // Giữ mặc định an toàn nếu chưa có DB
            }
        }

        $hfToken = trim((string) ($integrations['huggingface']['api_token'] ?? (class_exists('Env') ? Env::get('HF_API_TOKEN', '') : '')));
        $hfEndpoint = trim((string) ($integrations['huggingface']['endpoint'] ?? self::DEFAULT_HF_ENDPOINT));
        if ($hfEndpoint === '') {
            $hfEndpoint = self::DEFAULT_HF_ENDPOINT;
        }
        $hfModel = trim((string) ($dbSettings['hf_model'] ?? ''));
        if ($hfModel === '') {
            $hfModel = trim((string) ($integrations['huggingface']['model'] ?? self::DEFAULT_HF_MODEL));
        }
        if ($hfModel === '') {
            $hfModel = self::DEFAULT_HF_MODEL;
        }

        $geminiKey = trim((string) ($localGemini['api_key'] ?? ($integrations['gemini']['api_key'] ?? (class_exists('Env') ? Env::get('GEMINI_API_KEY', '') : ''))));
        $geminiModel = trim((string) ($dbSettings['gemini_model'] ?? ''));
        if ($geminiModel === '') {
            $geminiModel = trim((string) ($localGemini['model'] ?? ($integrations['gemini']['model'] ?? self::DEFAULT_GEMINI_MODEL)));
        }
        if ($geminiModel === '') {
            $geminiModel = self::DEFAULT_GEMINI_MODEL;
        }

        return [
            'enabled' => (bool) $dbSettings['enabled'],
            'provider' => (string) $dbSettings['provider'],
            'fallback_to_gemini' => (bool) $dbSettings['fallback_to_gemini'],
            'hf_token' => $hfToken,
            'hf_configured' => $hfToken !== '',
            'hf_model' => $hfModel,
            'hf_endpoint' => $hfEndpoint,
            'gemini_key' => $geminiKey,
            'gemini_configured' => $geminiKey !== '',
            'gemini_model' => $geminiModel,
            'system_note' => trim((string) ($dbSettings['system_note'] ?? '')),
            'updated_at' => $dbSettings['updated_at'] ?? null,
        ];
    }

    /**
     * Xử lý câu hỏi chat theo đúng thứ tự ưu tiên đã cấu hình.
     *
     * @param array<int, array{role: string, content: string}> $history
     */
    public function reply(
        string $message,
        array $history = [],
        ?string $previousInteractionId = null,
        ?array $configOverride = null,
        ?string $rawKbJson = null
    ): array {
        $startedAt = microtime(true);
        $cfg = $configOverride !== null ? array_merge($this->getEffectiveConfig(), $configOverride) : $this->getEffectiveConfig();

        if (empty($cfg['enabled'])) {
            return [
                'ok' => false,
                'status' => 403,
                'error' => 'Trợ lý AI hiện đang tạm tắt bởi Quản trị viên.',
                'mode' => 'disabled',
                'provider_used' => 'none',
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        }

        $kbJson = $rawKbJson;
        if ($kbJson === null) {
            $kbPath = $this->rootDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'banh.json';
            $kbJson = @file_get_contents($kbPath);
            if ($kbJson === false) {
                $kbJson = '{}';
            }
        }

        $provider = (string) ($cfg['provider'] ?? 'auto');
        if (!in_array($provider, ['auto', 'huggingface', 'gemini', 'local'], true)) {
            $provider = 'auto';
        }

        if ($provider === 'local') {
            return [
                'ok' => true,
                'status' => 200,
                'reply' => self::buildLocalBakeMateReply($message, $kbJson),
                'mode' => 'local_catalog',
                'provider_used' => 'local',
                'previous_interaction_id' => null,
                'fallback_reason' => 'admin_local_mode',
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        }

        $context = $this->buildCompactKnowledgeContext($message, $kbJson, (string) ($cfg['system_note'] ?? ''));
        $systemPrompt = $this->buildSystemPrompt($context);
        $fallbackReason = '';

        // 1. Ưu tiên Hugging Face khi provider = 'auto' hoặc 'huggingface'
        if ($provider === 'auto' || $provider === 'huggingface') {
            $hfToken = trim((string) ($cfg['hf_token'] ?? ''));
            if ($hfToken !== '') {
                $hfRes = $this->callHuggingFace($message, $systemPrompt, $history, $cfg);
                if (!empty($hfRes['ok']) && trim((string) ($hfRes['reply'] ?? '')) !== '') {
                    // Hugging Face trả lời tốt -> trả về ngay và "cất Gemini đi"
                    return [
                        'ok' => true,
                        'status' => 200,
                        'reply' => (string) $hfRes['reply'],
                        'mode' => 'huggingface',
                        'provider_used' => 'huggingface',
                        'model_used' => (string) ($cfg['hf_model'] ?? self::DEFAULT_HF_MODEL),
                        'previous_interaction_id' => null,
                        'fallback_reason' => '',
                        'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    ];
                }
                $fallbackReason = (string) ($hfRes['reason'] ?? 'hf_failed');
            } else {
                $fallbackReason = 'hf_unconfigured';
            }

            // Nếu Admin chọn CHỈ Hugging Face thì không chuyển sang Gemini
            if ($provider === 'huggingface') {
                return [
                    'ok' => true,
                    'status' => 200,
                    'reply' => self::buildLocalBakeMateReply($message, $kbJson),
                    'mode' => 'local_fallback',
                    'provider_used' => 'local',
                    'previous_interaction_id' => null,
                    'fallback_reason' => $fallbackReason,
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            }

            if (empty($cfg['fallback_to_gemini'])) {
                return [
                    'ok' => true,
                    'status' => 200,
                    'reply' => self::buildLocalBakeMateReply($message, $kbJson),
                    'mode' => 'local_fallback',
                    'provider_used' => 'local',
                    'previous_interaction_id' => null,
                    'fallback_reason' => $fallbackReason . '_gemini_disabled',
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            }
        }

        // 2. Gemini 3.5 Flash (trực tiếp khi provider='gemini' hoặc dự phòng khi HF hết hạn mức/lỗi trong mode 'auto')
        $geminiKey = trim((string) ($cfg['gemini_key'] ?? ''));
        if ($geminiKey !== '') {
            $gemRes = $this->callGemini($message, $systemPrompt, $history, $previousInteractionId, $cfg);
            if (!empty($gemRes['ok']) && trim((string) ($gemRes['reply'] ?? '')) !== '') {
                $mode = $provider === 'gemini' ? 'gemini' : 'gemini_fallback';
                return [
                    'ok' => true,
                    'status' => 200,
                    'reply' => (string) $gemRes['reply'],
                    'mode' => $mode,
                    'provider_used' => 'gemini',
                    'model_used' => (string) ($cfg['gemini_model'] ?? self::DEFAULT_GEMINI_MODEL),
                    'previous_interaction_id' => $gemRes['interaction_id'] ?? null,
                    'fallback_reason' => $fallbackReason,
                    'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            }
            $gemErr = (string) ($gemRes['reason'] ?? 'gemini_failed');
            $fallbackReason = $fallbackReason !== '' ? ($fallbackReason . '+' . $gemErr) : $gemErr;
        } else {
            $fallbackReason = $fallbackReason !== '' ? ($fallbackReason . '+gemini_unconfigured') : 'gemini_unconfigured';
        }

        // 3. Kho dữ liệu nội bộ (luôn có câu trả lời ngay cả khi mất mạng hoặc hết key)
        $anyAiConfigured = !empty($cfg['hf_token']) || !empty($cfg['gemini_key']);
        return [
            'ok' => true,
            'status' => 200,
            'reply' => self::buildLocalBakeMateReply($message, $kbJson),
            'mode' => $anyAiConfigured ? 'local_fallback' : 'local_catalog',
            'provider_used' => 'local',
            'previous_interaction_id' => null,
            'fallback_reason' => $fallbackReason,
            'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ];
    }

    /**
     * Gọi Hugging Face Router (OpenAI Chat Completions tương thích).
     */
    private function callHuggingFace(string $message, string $systemPrompt, array $history, array $cfg): array
    {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach (array_slice($history, -4) as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $role = ($turn['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $content = trim((string) ($turn['content'] ?? ''));
            if ($content !== '') {
                $messages[] = ['role' => $role, 'content' => mb_substr($content, 0, 600, 'UTF-8')];
            }
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        $payload = [
            'model' => (string) ($cfg['hf_model'] ?? self::DEFAULT_HF_MODEL),
            'messages' => $messages,
            'max_tokens' => 300,
            'temperature' => 0.25,
            'stream' => false,
        ];

        $res = $this->httpPostJson(
            (string) ($cfg['hf_endpoint'] ?? self::DEFAULT_HF_ENDPOINT),
            [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . (string) $cfg['hf_token'],
            ],
            $payload,
            12
        );

        $status = (int) ($res['status'] ?? 0);
        if ($status === 402 || $status === 429) {
            return ['ok' => false, 'reason' => 'hf_quota_exceeded_' . $status];
        }
        if ($status !== 200) {
            return ['ok' => false, 'reason' => 'hf_http_' . $status];
        }

        $data = json_decode((string) ($res['body'] ?? ''), true);
        $rawText = (string) ($data['choices'][0]['message']['content'] ?? '');
        $clean = $this->cleanAiReply($rawText);
        if ($clean === '') {
            return ['ok' => false, 'reason' => 'hf_empty_reply'];
        }

        return ['ok' => true, 'reply' => $clean];
    }

    /**
     * Gọi Google Gemini 3.5 Flash Interactions API (với dự phòng ngữ cảnh nhiều lượt).
     */
    private function callGemini(string $message, string $systemPrompt, array $history, ?string $previousId, array $cfg): array
    {
        $model = (string) ($cfg['gemini_model'] ?? self::DEFAULT_GEMINI_MODEL);
        $inputText = $message;
        if ($previousId === null && !empty($history)) {
            $recentLines = [];
            foreach (array_slice($history, -3) as $turn) {
                if (!is_array($turn)) {
                    continue;
                }
                $label = ($turn['role'] ?? '') === 'assistant' ? 'Trợ lý' : 'Khách';
                $text = trim((string) ($turn['content'] ?? ''));
                if ($text !== '') {
                    $recentLines[] = $label . ': ' . mb_substr($text, 0, 260, 'UTF-8');
                }
            }
            if (!empty($recentLines)) {
                $inputText = "Ngữ cảnh hội thoại gần nhất:\n" . implode("\n", $recentLines) . "\n\nCâu hỏi hiện tại của khách: " . $message;
            }
        }

        $payload = [
            'model' => $model,
            'system_instruction' => $systemPrompt,
            'input' => $inputText,
            'generation_config' => [
                'temperature' => 0.25,
                'max_output_tokens' => 300,
            ],
        ];
        if (!empty($previousId)) {
            $payload['previous_interaction_id'] = $previousId;
        }

        $res = $this->httpPostJson(
            self::GEMINI_INTERACTIONS_URL,
            [
                'Content-Type: application/json',
                'Accept: application/json',
                'x-goog-api-key: ' . (string) $cfg['gemini_key'],
            ],
            $payload,
            15
        );

        $status = (int) ($res['status'] ?? 0);
        if ($status === 429) {
            return ['ok' => false, 'reason' => 'gemini_quota_exceeded_429'];
        }
        if ($status !== 200) {
            return ['ok' => false, 'reason' => 'gemini_http_' . $status];
        }

        $result = json_decode((string) ($res['body'] ?? ''), true);
        $reply = '';
        foreach ($result['steps'] ?? [] as $step) {
            if (($step['type'] ?? '') !== 'model_output') {
                continue;
            }
            foreach ($step['content'] ?? [] as $part) {
                if (($part['type'] ?? '') === 'text') {
                    $reply .= (string) ($part['text'] ?? '');
                }
            }
        }
        // Dự phòng format outputs nếu API trả outputs[].text
        if ($reply === '' && !empty($result['outputs']) && is_array($result['outputs'])) {
            foreach ($result['outputs'] as $out) {
                if (isset($out['text'])) {
                    $reply .= (string) $out['text'];
                }
            }
        }

        $clean = $this->cleanAiReply($reply);
        if ($clean === '') {
            return ['ok' => false, 'reason' => 'gemini_empty_reply'];
        }

        return [
            'ok' => true,
            'reply' => $clean,
            'interaction_id' => $result['id'] ?? null,
        ];
    }

    /**
     * System prompt tối ưu cho Gemini 3.5 Flash & Hugging Face: ngắn, đi thẳng trọng tâm, không rườm rà.
     */
    private function buildSystemPrompt(string $compactContext): string
    {
        return <<<TXT
Bạn là Trợ lý AI của cửa hàng nguyên liệu & công thức làm bánh BakeMate.

YÊU CẦU TRẢ LỜI BẮT BUỘC:
1. Đi thẳng vào câu trả lời ngay câu đầu tiên; KHÔNG chào hỏi dài dòng, KHÔNG lặp lại câu hỏi.
2. Ngắn gọn, súc tích, đúng trọng tâm: tối đa 3–5 câu hoặc tối đa 4 gạch đầu dòng (- ...).
3. Văn bản thuần tiếng Việt 100%: KHÔNG dùng markdown (**đậm**, ## tiêu đề, dấu sao *).
4. Giá bán, quy cách và định lượng công thức PHẢI lấy chính xác từ NGỮ CẢNH CỬA HÀNG bên dưới; không tự bịa số liệu. Nếu thiếu dữ liệu hãy nói rõ chưa có thông tin.
5. Nếu câu hỏi ngoài chủ đề làm bánh / nguyên liệu / thanh toán / đơn hàng BakeMate, từ chối lịch sự trong 1 câu.

NGỮ CẢNH CỬA HÀNG:
{$compactContext}
TXT;
    }

    /**
     * Trích xuất ngữ cảnh tinh gọn (~800–1600 ký tự) thay vì nhồi toàn bộ JSON 700 dòng,
     * giúp AI suy luận nhanh, chính xác và không bị nhiễu.
     */
    public function buildCompactKnowledgeContext(string $message, string $rawJson, string $adminNote = ''): string
    {
        $parts = [];
        $parts[] = 'Chính sách & Thanh toán: BakeMate bán nguyên liệu và dụng cụ làm bánh tại TP.HCM. Chỉ tư vấn các phương thức thanh toán đang được hiển thị là khả dụng ở bước Thanh toán; không khẳng định VietQR, VNPay hoặc đối soát tự động luôn hoạt động. Mã CHAOBANMOI áp dụng cho đơn đầu đủ điều kiện; mã FREESHIP20 có điều kiện và ngưỡng hiển thị tại Giỏ hàng/Thanh toán. Hàng tươi/kem/bơ chỉ giao hỏa tốc nội thành TP.HCM.';
        if ($adminNote !== '') {
            $parts[] = 'Ghi chú mới từ Quản trị viên: ' . $adminNote;
        }

        $kb = json_decode($rawJson, true);
        if (!is_array($kb)) {
            return implode("\n\n", $parts);
        }

        $normMsg = self::normalizeChatText($message);
        $tokens = array_values(array_filter(explode(' ', $normMsg), static fn(string $t): bool => strlen($t) >= 2));
        $stopWords = ['ban', 'cho', 'toi', 'minh', 'hoi', 'cach', 'lam', 'mua', 'gia', 'bao', 'nhieu', 'la', 'gi', 'co', 'khong', 'nhu', 'the', 'nao', 'voi', 've', 'cua', 'duoc', 'the', 'nhe', 'shop'];
        $keywords = array_values(array_diff($tokens, $stopWords));
        if (empty($keywords)) {
            $keywords = $tokens;
        }

        // 1. Mục lục công thức + chi tiết top 2 công thức khớp câu hỏi
        $recipeNames = [];
        $scoredRecipes = [];
        foreach ($kb['cong_thuc'] ?? [] as $rec) {
            if (!is_array($rec)) {
                continue;
            }
            $name = (string) ($rec['ten'] ?? '');
            $recipeNames[] = $name . ' (' . (string) ($rec['thoi_gian'] ?? '') . ', ' . (string) ($rec['do_kho'] ?? '') . ')';
            $hay = self::normalizeChatText($name . ' ' . ($rec['loai'] ?? '') . ' ' . ($rec['mo_ta'] ?? '') . ' ' . implode(' ', (array) ($rec['nguyen_lieu'] ?? [])));
            $score = 0;
            foreach ($keywords as $kw) {
                if (str_contains($hay, $kw)) {
                    $score += strlen($kw) >= 4 ? 3 : 1;
                }
            }
            if ($score > 0) {
                $scoredRecipes[] = ['score' => $score, 'rec' => $rec];
            }
        }
        if (!empty($recipeNames)) {
            $parts[] = '8 công thức trên BakeMate: ' . implode('; ', $recipeNames) . '.';
        }
        usort($scoredRecipes, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        foreach (array_slice($scoredRecipes, 0, 2) as $hit) {
            $r = $hit['rec'];
            $ings = implode('; ', array_slice((array) ($r['nguyen_lieu'] ?? []), 0, 8));
            $steps = implode(' -> ', array_slice((array) ($r['cac_buoc'] ?? []), 0, 5));
            $parts[] = "Chi tiết công thức [{$r['ten']}] ({$r['khau_phan']}, {$r['thoi_gian']}): Nguyên liệu: {$ings}. Các bước: {$steps}.";
        }

        // 2. Top 6 sản phẩm khớp câu hỏi (nếu không khớp cụ thể thì lấy 6 sản phẩm tiêu biểu)
        $scoredProducts = [];
        foreach ($kb['san_pham'] ?? [] as $prod) {
            if (!is_array($prod)) {
                continue;
            }
            $hay = self::normalizeChatText(($prod['ten'] ?? '') . ' ' . ($prod['mo_ta'] ?? ''));
            $score = 0;
            foreach ($keywords as $kw) {
                if (str_contains($hay, $kw)) {
                    $score += strlen($kw) >= 3 ? 3 : 1;
                }
            }
            $scoredProducts[] = ['score' => $score, 'prod' => $prod];
        }
        usort($scoredProducts, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        $topProducts = array_slice($scoredProducts, 0, 6);
        if (!empty($topProducts)) {
            $prodLines = [];
            foreach ($topProducts as $item) {
                $p = $item['prod'];
                $prices = !empty($p['gia']) && is_array($p['gia']) ? implode(' | ', array_slice($p['gia'], 0, 4)) : '';
                $desc = mb_substr((string) ($p['mo_ta'] ?? ''), 0, 90, 'UTF-8');
                $prodLines[] = "- {$p['ten']}: {$prices}" . ($desc !== '' ? " ({$desc})" : '');
            }
            $parts[] = "Sản phẩm liên quan:\n" . implode("\n", $prodLines);
        }

        return implode("\n\n", $parts);
    }

    /**
     * Làm sạch câu trả lời của LLM để hiển thị văn bản thuần gọn đẹp trong chatbox.
     */
    public function cleanAiReply(string $text): string
    {
        $clean = trim($text);
        if ($clean === '') {
            return '';
        }
        $clean = preg_replace('/\*\*(.*?)\*\*/su', '$1', $clean) ?? $clean;
        $clean = preg_replace('/__(.*?)__/su', '$1', $clean) ?? $clean;
        $clean = preg_replace('/^\s{0,3}#{1,6}\s+/mu', '', $clean) ?? $clean;
        $clean = preg_replace('/^\s*\*\s+/mu', '- ', $clean) ?? $clean;
        $clean = str_replace('`', '', $clean);
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;
        return trim($clean);
    }

    /**
     * @param array<int, string> $headers
     * @return array{status: int, body: string, error?: string}
     */
    private function httpPostJson(string $url, array $headers, array $payload, int $timeoutSec): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return ['status' => 0, 'body' => '', 'error' => 'json_encode_failed'];
        }

        if ($this->httpTransport !== null) {
            return (array) call_user_func($this->httpTransport, $url, $headers, $json, $timeoutSec);
        }

        if (!function_exists('curl_init')) {
            return ['status' => 0, 'body' => '', 'error' => 'curl_unavailable'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $json,
        ]);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [
            'status' => $status,
            'body' => $raw === false ? '' : (string) $raw,
            'error' => $err,
        ];
    }

    public static function normalizeChatText(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
        ];
        $noAccent = strtr($lower, $map);
        return trim((string) (preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\s]/', ' ', $noAccent) ?? '') ?? ''));
    }

    /**
     * Kho tri thức nội bộ (zero-dependency fallback khi chưa có API key hoặc mất kết nối).
     */
    public static function buildLocalBakeMateReply(string $message, string $rawJson): string
    {
        $normMsg = self::normalizeChatText($message);
        if (str_contains($normMsg, 'vietqr') || str_contains($normMsg, 'chuyen khoan') || str_contains($normMsg, 'thanh toan') || str_contains($normMsg, 'vnpay')) {
            return "Bạn vui lòng xem các phương thức đang khả dụng ở bước Thanh toán. COD, VietQR hoặc VNPay chỉ chọn được khi hệ thống đã sẵn sàng; trạng thái thanh toán được cập nhật trên đơn hàng sau khi xác nhận hợp lệ.";
        }
        if (str_contains($normMsg, 'ma giam') || str_contains($normMsg, 'voucher') || str_contains($normMsg, 'khuyen mai') || str_contains($normMsg, 'freeship')) {
            return "Bạn có thể kiểm tra mã CHAOBANMOI và FREESHIP20 ở Giỏ hàng hoặc Thanh toán. Điều kiện, ngưỡng đơn và mức giảm hiện hành được hiển thị khi áp dụng mã.";
        }

        $kb = json_decode($rawJson, true);
        if (!is_array($kb)) {
            return "Chào bạn! Bạn có thể hỏi về công thức làm bánh (Bông lan, Matcha Cupcake, Bánh mì hoa cúc, Brownie...) hoặc nguyên liệu/giá bán tại BakeMate.";
        }

        $tokens = array_values(array_filter(explode(' ', $normMsg), static fn(string $t): bool => strlen($t) >= 2));
        $stopWords = ['ban', 'cho', 'toi', 'minh', 'hoi', 'cach', 'lam', 'mua', 'gia', 'bao', 'nhieu', 'la', 'gi', 'co', 'khong', 'nhu', 'the', 'nao', 'voi', 've', 'cua'];
        $keywords = array_values(array_diff($tokens, $stopWords));
        if (empty($keywords)) {
            $keywords = $tokens;
        }

        $wantsPriceOrProduct = str_contains($normMsg, 'gia')
            || str_contains($normMsg, 'bao nhieu')
            || str_contains($normMsg, 'mua ')
            || str_contains($normMsg, 'ban ')
            || str_contains($normMsg, 'quy cach');
        $wantsRecipe = str_contains($normMsg, 'cong thuc')
            || str_contains($normMsg, 'cach lam')
            || str_contains($normMsg, 'nuong')
            || str_contains($normMsg, 'khau phan');

        $matchedProducts = [];
        foreach ($kb['san_pham'] ?? [] as $prod) {
            if (!is_array($prod)) {
                continue;
            }
            $hay = self::normalizeChatText(($prod['ten'] ?? '') . ' ' . ($prod['mo_ta'] ?? ''));
            $score = 0;
            foreach ($keywords as $kw) {
                if (str_contains($hay, $kw)) {
                    $score += strlen($kw) >= 3 ? 2 : 1;
                }
            }
            if ($score >= 2) {
                $matchedProducts[] = ['score' => $score, 'prod' => $prod];
            }
        }
        usort($matchedProducts, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);

        if (($wantsPriceOrProduct || !$wantsRecipe) && !empty($matchedProducts) && ($matchedProducts[0]['score'] >= 4 || $wantsPriceOrProduct)) {
            $lines = [];
            foreach (array_slice($matchedProducts, 0, 3) as $hit) {
                $p = $hit['prod'];
                $prices = !empty($p['gia']) && is_array($p['gia']) ? implode(' | ', array_slice($p['gia'], 0, 4)) : '';
                $lines[] = "- " . ($p['ten'] ?? '') . ($prices !== '' ? " — " . $prices : '');
            }
            return "Sản phẩm phù hợp tại BakeMate:\n" . implode("\n", $lines) . "\nBạn có thể tìm trực tiếp tên sản phẩm trên thanh tìm kiếm để xem tồn kho và đặt mua.";
        }

        $bestRecipe = null;
        $bestRecipeScore = 0;
        foreach ($kb['cong_thuc'] ?? [] as $rec) {
            if (!is_array($rec)) {
                continue;
            }
            $hay = self::normalizeChatText(($rec['ten'] ?? '') . ' ' . ($rec['loai'] ?? '') . ' ' . ($rec['mo_ta'] ?? ''));
            $score = 0;
            foreach ($keywords as $kw) {
                if (str_contains($hay, $kw)) {
                    $score += strlen($kw) >= 4 ? 3 : 1;
                }
            }
            if ($score > $bestRecipeScore) {
                $bestRecipeScore = $score;
                $bestRecipe = $rec;
            }
        }

        if ($bestRecipe && $bestRecipeScore >= 3) {
            $ings = array_slice((array) ($bestRecipe['nguyen_lieu'] ?? []), 0, 5);
            $reply = "Công thức " . ($bestRecipe['ten'] ?? '') . " (" . ($bestRecipe['thoi_gian'] ?? '') . ", độ khó: " . ($bestRecipe['do_kho'] ?? '') . "):\n";
            $reply .= ($bestRecipe['mo_ta'] ?? '') . "\n";
            if (!empty($ings)) {
                $reply .= "Nguyên liệu chính: " . implode('; ', $ings) . ".\n";
            }
            $reply .= "Mở mục Công thức trên website để quy đổi khẩu phần và thêm trọn bộ nguyên liệu vào giỏ hàng.";
            return $reply;
        }

        if (!empty($matchedProducts)) {
            $lines = [];
            foreach (array_slice($matchedProducts, 0, 3) as $hit) {
                $p = $hit['prod'];
                $prices = !empty($p['gia']) && is_array($p['gia']) ? implode(' | ', array_slice($p['gia'], 0, 4)) : '';
                $lines[] = "- " . ($p['ten'] ?? '') . ($prices !== '' ? " — " . $prices : '');
            }
            return "Sản phẩm phù hợp tại BakeMate:\n" . implode("\n", $lines) . "\nBạn có thể tìm trực tiếp tên sản phẩm trên thanh tìm kiếm để xem tồn kho và đặt mua.";
        }

        return "BakeMate hiện có 8 công thức chuẩn định lượng (Bông lan, Cupcake Matcha, Bánh mì hoa cúc, Brownie, Muffin Socola, Mousse Socola, Bánh quy bơ, Pancake) cùng hơn 40 nguyên liệu & dụng cụ làm bánh. Bạn muốn hỏi cụ thể món nào ạ?";
    }
}
