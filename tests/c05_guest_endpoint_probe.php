<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

// Run each endpoint in a separate PHP process because JSON guards exit.
$root = dirname(__DIR__);
spl_autoload_register(static function (string $class) use ($root): void {
    foreach (['core', 'models', 'controllers'] as $dir) {
        $path = $root . '/' . $dir . '/' . $class . '.php';
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});
$allowed = [
    'ProductController' => ['ajaxToggleWishlist', 'ajaxSubmitReview', 'ajaxUpdateReview', 'ajaxDeleteReview'],
    'HomeController' => ['ajaxSubmitContact'],
    'OrderController' => ['ajaxPlaceOrder', 'ajaxApplyCoupon', 'ajaxRemoveCoupon', 'ajaxSaveAddress', 'ajaxUpdateAddress', 'ajaxSetDefaultAddress', 'ajaxDeleteAddress', 'ajaxVerifyVietQr', 'ajaxRequestCancel', 'ajaxShippingPreview'],
];
$class = (string) ($argv[1] ?? '');
$action = (string) ($argv[2] ?? '');
if (!in_array($action, $allowed[$class] ?? [], true)) {
    exit(2);
}
session_start();
$_SERVER['REQUEST_METHOD'] = $action === 'ajaxShippingPreview' ? 'GET' : 'POST';
$_SERVER['HTTP_X_CSRF_TOKEN'] = Csrf::token();
(new $class())->$action();
