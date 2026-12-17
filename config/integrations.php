<?php
declare(strict_types=1);

return [
    'mail' => [
        'host' => (string) Env::get('MAIL_HOST', ''),
        'port' => (int) Env::get('MAIL_PORT', 587),
        'user' => (string) Env::get('MAIL_USER', ''),
        'pass' => (string) Env::get('MAIL_PASS', ''),
        'from' => (string) Env::get('MAIL_FROM', 'support@bakemate.vn'),
        'from_name' => (string) Env::get('MAIL_FROM_NAME', 'BakeMate'),
    ],
    'vietqr' => [
        'bank_id' => (string) Env::get('VIETQR_BANK_ID', ''),
        'bank_name' => (string) Env::get('VIETQR_BANK_NAME', ''),
        'bank_bin' => (string) Env::get('VIETQR_BANK_BIN', ''),
        'account_no' => (string) Env::get('VIETQR_ACCOUNT_NO', ''),
        'account_name' => (string) Env::get('VIETQR_ACCOUNT_NAME', ''),
        'receiver_confirmed' => (string) Env::get('VIETQR_RECEIVER_CONFIRMED', '0'),
        'template' => (string) Env::get('VIETQR_TEMPLATE', 'compact2'),
        'transfer_prefix' => (string) Env::get('VIETQR_TRANSFER_PREFIX', 'BM'),
        'payment_ttl_hours' => max(1, (int) Env::get('VIETQR_PAYMENT_TTL_HOURS', 24)),
    ],
    'sepay' => [
        'api_token' => (string) Env::get('SEPAY_API_TOKEN', ''),
        'api_url' => (string) Env::get('SEPAY_API_URL', 'https://my.sepay.vn/userapi/transactions/list'),
        'webhook_secret' => (string) Env::get('SEPAY_WEBHOOK_SECRET', ''),
        'poll_cache_ttl_sec' => max(0, (int) Env::get('SEPAY_POLL_CACHE_TTL_SEC', 4)),
    ],
    'casso' => [
        'api_base' => rtrim((string) Env::get('CASSO_API_BASE', 'https://oauth.casso.vn/v2'), '/'),
        'api_key' => (string) Env::get('CASSO_API_KEY', ''),
        'webhook_secret' => (string) Env::get('CASSO_WEBHOOK_SECRET', ''),
        'sync_cooldown_sec' => max(5, (int) Env::get('CASSO_SYNC_COOLDOWN_SEC', 15)),
        'manual_sync_cooldown_sec' => max(3, (int) Env::get('CASSO_MANUAL_SYNC_COOLDOWN_SEC', 8)),
        'poll_cache_ttl_sec' => max(0, (int) Env::get('CASSO_POLL_CACHE_TTL_SEC', 4)),
    ],
    'vnpay' => [
        'tmn_code' => (string) Env::get('VNPAY_TMN_CODE', ''),
        'hash_secret' => (string) Env::get('VNPAY_HASH_SECRET', ''),
        'url' => (string) Env::get('VNPAY_URL', 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html'),
        'sandbox_enabled' => (string) Env::get('VNPAY_SANDBOX_ENABLED', '0'),
        'sandbox_allowed_emails' => (string) Env::get('VNPAY_SANDBOX_ALLOWED_EMAILS', ''),
    ],
    'turnstile' => [
        'site_key' => (string) Env::get('TURNSTILE_SITE_KEY', ''),
        'secret_key' => (string) Env::get('TURNSTILE_SECRET_KEY', ''),
    ],
    'google_oauth' => [
        'client_id' => (string) Env::get('GOOGLE_CLIENT_ID', ''),
        'client_secret' => (string) Env::get('GOOGLE_CLIENT_SECRET', ''),
    ],
    'huggingface' => [
        'api_token' => (string) Env::get('HF_API_TOKEN', ''),
        'model' => (string) Env::get('HF_MODEL', 'Qwen/Qwen2.5-7B-Instruct:fastest'),
        'endpoint' => rtrim((string) Env::get('HF_API_URL', 'https://router.huggingface.co/v1/chat/completions'), '/'),
        'max_tokens' => max(300, min(2048, (int) Env::get('HF_MAX_TOKENS', 1100))),
    ],
    'gemini' => [
        'api_key' => (string) Env::get('GEMINI_API_KEY', ''),
        'model' => (string) Env::get('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'max_output_tokens' => max(300, min(2048, (int) Env::get('GEMINI_MAX_OUTPUT_TOKENS', 1400))),
    ],
    'ghn' => [
        'token' => (string) Env::get('GHN_API_TOKEN', ''),
        'shop_id' => (string) Env::get('GHN_SHOP_ID', ''),
    ],
];
