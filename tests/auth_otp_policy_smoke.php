<?php
declare(strict_types=1);

// Chạy bằng PHP CLI với SQLite trong bộ nhớ; không gửi email thật.
$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    foreach (['core', 'models', 'models/entities'] as $dir) {
        $path = $root . '/' . $dir . '/' . $class . '.php';
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

function check(bool $ok, string $label): void
{
    if (!$ok) {
        throw new RuntimeException($label);
    }
    echo "PASS {$label}\n";
}

$durations = [];
Mailer::setTransport(static function ($to, $subject, $html, $alt, $purpose) use (&$durations): array {
    preg_match('/Mã có hiệu lực trong vòng <strong>(\d+) phút<\/strong>/', $html, $match);
    $durations[$purpose] = (int) ($match[1] ?? 0);
    return ['sent' => true];
});
Mailer::sendOtp('qa@example.test', '000000', '', 'register');
Mailer::sendOtp('qa@example.test', '000000', '', 'forgot_password');
check(OtpPolicy::REGISTER_TTL_SECONDS === 300 && $durations['register'] === 5, 'register TTL/email 5 minutes');
check(OtpPolicy::FORGOT_PASSWORD_TTL_SECONDS === 600 && $durations['forgot_password'] === 10, 'reset TTL/email 10 minutes');

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE otp_tokens (id INTEGER PRIMARY KEY, email TEXT, otp_hash TEXT, purpose TEXT, expires_at TEXT, attempts INTEGER DEFAULT 0, is_used INTEGER DEFAULT 0)');
$model = new UserModel($db);
$email = 'qa@example.test';
$hash = password_hash('123456', PASSWORD_BCRYPT);
$insert = $db->prepare("INSERT INTO otp_tokens (email, otp_hash, purpose, expires_at, is_used) VALUES (?, ?, 'forgot_password', ?, ?)");
$insert->execute([$email, $hash, date('Y-m-d H:i:s', time() + 600), 0]);
check($model->verifyOtp($email, '000000')['ok'] === false, 'wrong OTP rejected');
check($model->verifyOtp($email, '123456')['ok'] === true, 'valid OTP accepted');
$db->exec('UPDATE otp_tokens SET is_used = 1 WHERE id = 1');
check($model->verifyOtp($email, '123456')['ok'] === false, 'used OTP rejected');
$insert->execute([$email, $hash, date('Y-m-d H:i:s', time() - 1), 0]);
check($model->verifyOtp($email, '123456')['ok'] === false, 'expired OTP rejected');
$insert->execute([$email, $hash, date('Y-m-d H:i:s', time() + 600), 0]);
check($model->verifyOtp($email, '123456')['ok'] === true, 'latest resent OTP accepted');
Mailer::setTransport(null);
