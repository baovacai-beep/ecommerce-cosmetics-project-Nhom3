<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Controller.php';

class AuthController extends Controller
{
    private function mergeGuestCartAfterLogin(array $user): void
    {
        if (($user['role'] ?? '') === 'staff') {
            // A Staff session must not inherit a Guest shopping cart, including on a later login.
            unset($_SESSION['bakemate_cart']);
            return;
        }
        $this->model('OrderModel')->mergeGuestCartToDb((int) $user['id']);
    }

    
private function sanitizeRedirect(string $redirect): string
{
    $clean = trim($redirect);

    // Không cho phép giá trị rỗng hoặc ký tự điều khiển.
    if ($clean === '' || preg_match('/[\x00-\x1F\x7F]/', $clean)) {
        return '';
    }

   
    // Chặn backslash và đường dẫn bắt đầu bằng //.
    if (str_contains($clean, '\\') || str_starts_with($clean, '//')) {
        return '';
    }


    // Chặn URL tuyệt đối, URL có giao thức và URL bắt đầu bằng //.
    if (
        str_starts_with($clean, '//')
        || preg_match('/^[a-z][a-z0-9+.-]*:/i', $clean)
    ) {
        return '';
    }

    // Chỉ chấp nhận đường dẫn nội bộ bắt đầu bằng /.
    if (!str_starts_with($clean, '/')) {
        return '';
    }

    // Chặn một số dạng mã hóa có thể làm thay đổi cách hiểu URL.
    if (preg_match('/%(?:2f|5c|0[0-9a-f]|1[0-9a-f]|7f)/i', $clean)) {
        return '';
    }

    // Đảm bảo đường dẫn thuộc ứng dụng BakeMate.
    $base = App::basePath();

    if (
        $base !== ''
        && $clean !== $base
        && !str_starts_with($clean, $base . '/')
    ) {
        return '';
    }

    // Không chuyển hướng vòng lặp về các trang đăng nhập/đăng ký/đăng xuất.
    $lower = strtolower($clean);
    if (
        str_ends_with($lower, '/login')
        || str_ends_with($lower, '/register')
        || str_ends_with($lower, '/logout')
        || preg_match('/[?&]c=auth&a=(?:login|register|logout)(?:&|$)/i', $lower)
    ) {
        return '';
    }

    return $clean;
}

private function normalizeVnPhone(string $raw): string
{
    $clean = preg_replace('/[\s.-]/', '', trim($raw)) ?? '';
    if (str_starts_with($clean, '+84')) {
        $clean = '0' . substr($clean, 3);
    } elseif (str_starts_with($clean, '84') && strlen($clean) === 11) {
        $clean = '0' . substr($clean, 2);
    }
    return $clean;
}


    public function login(): void
    {
        $user = Rbac::currentUser();
        if ($user) {
            $target = $user['role'] === 'admin'
                ? App::url('?c=admin&a=index')
                : ($user['role'] === 'staff' ? App::url('?c=staff&a=index') : App::url(''));
            header('Location: ' . $target);
            exit;
        }

        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $googleClientId = (string) ($integrations['google_oauth']['client_id'] ?? '');

        $this->view('pages/login', [
            'pageTitle' => 'Đăng nhập | BakeMate',
            'activeNav' => '',
            'googleClientId' => $googleClientId,
            'redirect' => $this->sanitizeRedirect((string) ($_GET['redirect'] ?? '')),
        ]);
    }

    public function register(): void
    {
        if (Rbac::currentUser()) {
            header('Location: ' . App::url(''));
            exit;
        }

        $integrations = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'integrations.php';
        $googleClientId = (string) ($integrations['google_oauth']['client_id'] ?? '');

        $this->view('pages/register', [
            'pageTitle' => 'Đăng ký tài khoản | BakeMate',
            'activeNav' => '',
            'googleClientId' => $googleClientId,
        ]);
    }

    public function forgotPassword(): void
    {
        $this->view('pages/forgot-password', [
            'pageTitle' => 'Quên mật khẩu & Xác thực OTP | BakeMate',
            'activeNav' => '',
        ]);
    }

    public function profile(): void
    {
        $user = Rbac::currentUser();
        if (!$user) {
            header('Location: ' . App::url('?c=auth&a=login'));
            exit;
        }
        $userModel = $this->model('UserModel');
        $recipeModel = $this->model('RecipeModel');
        $contentModel = $this->model('ContentModel');
        $addresses = $userModel->getAddresses((int) $user['id']);
        $favoriteRecipes = $recipeModel->getFavoriteRecipes((int) $user['id']);
        $myContacts = $contentModel->getContactsForUser((int) $user['id']);

        $this->view('pages/profile', [
            'pageTitle' => 'Hồ sơ tài khoản | BakeMate',
            'activeNav' => '',
            'profileUser' => $user,
            'addresses' => $addresses,
            'addressesJson' => json_encode(array_values($addresses), JSON_UNESCAPED_UNICODE),
            'favoriteRecipes' => $favoriteRecipes,
            'myContacts' => $myContacts,
            'myContactsJson' => json_encode(array_values($myContacts), JSON_UNESCAPED_UNICODE),
            'locationsJson' => json_encode(ShippingService::VN_LOCATIONS, JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function logout(): void
    {
        Rbac::logoutUser();
        header('Location: ' . App::url(''));
        exit;
    }

    public function ajaxLogin(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $email = trim((string) ($in['identifier'] ?? $in['email'] ?? ''));
        $password = (string) ($in['password'] ?? '');
        $redirect = $this->sanitizeRedirect((string) ($in['redirect'] ?? ''));

        if ($email === '' || $password === '') {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập đầy đủ email/SĐT và mật khẩu.');
        }

        $userModel = $this->model('UserModel');
        $res = $userModel->authenticate($email, $password);
        if (!$res['ok']) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 401), [], $res['message']);
        }

        $user = $res['user'];
        Rbac::loginUser($user);

        // Đồng bộ giỏ hàng, yêu thích sản phẩm & công thức yêu thích từ Guest Session sang DB tài khoản
        try {
            $this->mergeGuestCartAfterLogin($user);
            $contentModel = $this->model('ContentModel');
            $recipeModel = $this->model('RecipeModel');
            $contentModel->mergeGuestWishlistToDb((int) $user['id']);
            $recipeModel->mergeGuestRecipeFavoritesToDb((int) $user['id']);
        } catch (Throwable $e) {
            // Giữ đăng nhập thành công ngay cả khi giỏ tạm không có dữ liệu hợp lệ
        }

        $defaultRedirect = match ($user['role']) {
            'admin' => App::url('?c=admin&a=index'),
            'staff' => App::url('?c=staff&a=index'),
            default => App::url(''),
        };

        $this->jsonResponse('success', 200, [
            'role' => $user['role'],
            'redirect_url' => $redirect !== '' ? $redirect : $defaultRedirect,
        ], 'Đăng nhập thành công! Chào mừng ' . $user['full_name']);
    }

    private function enforceOtpSessionRateLimit(int $maxHits = 5, int $windowSec = 600): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $now = time();
        $hits = array_values(array_filter(
            (array) ($_SESSION['bakemate_otp_send_hits'] ?? []),
            static fn($t): bool => (int) $t > ($now - $windowSec)
        ));
        if (count($hits) >= $maxHits) {
            $this->jsonResponse('error', 429, [], 'Bạn đã yêu cầu mã OTP quá nhiều lần. Vui lòng thử lại sau vài phút.');
        }
        $hits[] = $now;
        $_SESSION['bakemate_otp_send_hits'] = $hits;
    }

    /**
     * Xác thực và đăng nhập/đăng ký bằng Google OAuth (Google Identity Services)
     */
    public function ajaxGoogleLogin(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $credential = trim((string) ($in['credential'] ?? ''));
        $redirect = $this->sanitizeRedirect((string) ($in['redirect'] ?? ''));

        if ($credential === '') {
            $this->jsonResponse('error', 422, [], 'Không nhận được mã xác thực từ Google.');
        }

        $isAccessToken = !empty($in['access_token_mode']);
        $verified = GoogleAuthService::verifyIdentity(
            $isAccessToken ? '' : $credential,
            $isAccessToken ? $credential : ''
        );
        if (empty($verified['ok'])) {
            $this->jsonResponse(
                'error',
                (int) ($verified['code'] ?? 401),
                [],
                (string) ($verified['message'] ?? 'Mã xác thực Google không hợp lệ.')
            );
        }

        $email = (string) $verified['email'];
        $fullName = (string) $verified['full_name'];
        $isGoogleManaged = !empty($verified['is_google_managed']);
        $googleSub = (string) ($verified['sub'] ?? '');

        $userModel = $this->model('UserModel');
        $authRes = $userModel->authorizeGoogleLogin($email, $fullName, $isGoogleManaged, $googleSub);
        if (empty($authRes['ok']) || empty($authRes['user'])) {
            $this->jsonResponse(
                'error',
                (int) ($authRes['code'] ?? 403),
                [],
                (string) ($authRes['message'] ?? 'Không thể xác thực tài khoản bằng Google.')
            );
        }
        $user = $authRes['user'];

        // Đăng nhập vào phiên làm việc
        Rbac::loginUser($user);

        // Đồng bộ giỏ hàng, yêu thích sản phẩm & công thức từ phiên khách vào tài khoản
        try {
            $this->mergeGuestCartAfterLogin($user);
            $contentModel = $this->model('ContentModel');
            $recipeModel = $this->model('RecipeModel');
            $contentModel->mergeGuestWishlistToDb((int) $user['id']);
            $recipeModel->mergeGuestRecipeFavoritesToDb((int) $user['id']);
        } catch (Throwable $e) {
            // Không chặn đăng nhập
        }

        // Điều hướng theo phân quyền đầy đủ (admin, staff, customer) - QA2-AUTH-01
        $role = (string) ($user['role'] ?? 'customer');
        $defaultRedirect = match ($role) {
            'admin' => App::url('?c=admin&a=index'),
            'staff' => App::url('?c=staff&a=index'),
            default => App::url(''),
        };
        $target = $redirect !== '' ? $redirect : $defaultRedirect;

        $this->jsonResponse('success', 200, [
            'redirect_url' => $target,
            'user' => [
                'id' => $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ], 'Đăng nhập bằng tài khoản Google thành công!');
    }

    public function ajaxSendRegisterOtp(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        $fullName = mb_substr(trim((string) ($in['full_name'] ?? '')), 0, 120, 'UTF-8');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập địa chỉ email hợp lệ.');
        }

        $this->enforceOtpSessionRateLimit();

        $userModel = $this->model('UserModel');
        $res = $userModel->createRegisterOtp($email, $fullName);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 503), [], (string) ($res['message'] ?? 'Không thể gửi mã OTP lúc này.'));
        }

        $this->jsonResponse('success', 200, [
            'dev_otp_preview' => (string) ($res['dev_otp_preview'] ?? ''),
        ], (string) $res['message']);
    }

    public function ajaxRegister(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $userModel = $this->model('UserModel');

        if (!TurnstileService::verify((string) ($in['cf_turnstile_response'] ?? ''), null, $userModel->getConnection())) {
            $this->jsonResponse('error', 400, [], 'Xác thực chống bot không thành công.');
        }

        $fullName = trim((string) ($in['full_name'] ?? ''));
        $email = strtolower(trim((string) ($in['email'] ?? '')));
        $phone = trim((string) ($in['phone'] ?? ''));
        $password = (string) ($in['password'] ?? '');
        $confirm = (string) ($in['confirm_password'] ?? '');
        $otpCode = trim((string) ($in['otp_code'] ?? ''));

        if (mb_strlen($fullName, 'UTF-8') < 2 || mb_strlen($fullName, 'UTF-8') > 120) {
            $this->jsonResponse('error', 422, [], 'Họ và tên phải có từ 2 đến 120 ký tự.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse('error', 422, [], 'Địa chỉ email không hợp lệ.');
        }
        $cleanPhone = $this->normalizeVnPhone($phone);
        if ($cleanPhone !== '' && !preg_match('/^(0[35789])[0-9]{8}$/', $cleanPhone)) {
            $this->jsonResponse('error', 422, [], 'Số điện thoại Việt Nam phải gồm 10 chữ số.');
        }
        if (strlen($password) < 8 || strlen($password) > 128) {
            $this->jsonResponse('error', 422, [], 'Mật khẩu phải có từ 8 đến 128 ký tự.');
        }
        if ($password !== $confirm) {
            $this->jsonResponse('error', 422, [], 'Mật khẩu xác nhận không khớp.');
        }
        if (preg_match('/^\d{6}$/', $otpCode) !== 1) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập đủ mã OTP gồm 6 chữ số đã gửi qua email.');
        }
        if (Model::parseBoolFlagStrict($in['accept_terms'] ?? null) !== true) {
            $this->jsonResponse('error', 422, [], 'Vui lòng đồng ý với Điều khoản dịch vụ & Chính sách bảo mật của BakeMate.');
        }

        // Xác thực OTP và tạo tài khoản nguyên tử (FOR UPDATE, không đốt OTP nếu dữ liệu đầu vào lỗi)
        $res = $userModel->registerCustomerWithOtp($fullName, $email, $cleanPhone, $password, $otpCode);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 422), [], (string) ($res['message'] ?? 'Không thể đăng ký tài khoản.'));
        }

        $user = $res['user'];
        Rbac::loginUser($user);
        try {
            $this->mergeGuestCartAfterLogin($user);
            $this->model('ContentModel')->mergeGuestWishlistToDb((int) $user['id']);
            $this->model('RecipeModel')->mergeGuestRecipeFavoritesToDb((int) $user['id']);
        } catch (Throwable $e) {
            // Không chặn kết quả đăng ký mới
        }

        $this->jsonResponse('success', 200, ['redirect_url' => App::url('')], $res['message']);
    }

    public function ajaxSendOtp(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $email = trim((string) ($in['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập email hợp lệ.');
        }

        $this->enforceOtpSessionRateLimit();

        $res = $this->model('UserModel')->createOtp($email);
        if (!$res['ok']) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 400), [], $res['message']);
        }
        $this->jsonResponse('success', 200, ['dev_otp_preview' => $res['dev_otp_preview']], $res['message']);
    }

    public function ajaxVerifyOtp(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $email = trim((string) ($in['email'] ?? ''));
        $otp = trim((string) ($in['otp_code'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/^\d{6}$/', $otp) !== 1) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập email hợp lệ và mã OTP gồm 6 chữ số.');
        }

        $res = $this->model('UserModel')->verifyOtp($email, $otp);
        if (!$res['ok']) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 422), [], $res['message']);
        }
        $this->jsonResponse('success', 200, [], $res['message']);
    }

    public function ajaxResetPassword(): void
    {
        $this->requirePostJson();
        $in = $this->jsonInput();
        $email = trim((string) ($in['email'] ?? ''));
        $otp = trim((string) ($in['otp_code'] ?? ''));
        $password = (string) ($in['new_password'] ?? '');
        $confirm = (string) ($in['confirm_password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/^\d{6}$/', $otp) !== 1) {
            $this->jsonResponse('error', 422, [], 'Email hoặc mã OTP 6 chữ số không hợp lệ.');
        }
        if (strlen($password) < 8 || strlen($password) > 128 || $password !== $confirm) {
            $this->jsonResponse('error', 422, [], 'Mật khẩu mới từ 8 đến 128 ký tự và phải khớp xác nhận.');
        }

        $res = $this->model('UserModel')->resetPasswordWithOtp($email, $otp, $password);
        if (!$res['ok']) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 422), [], $res['message']);
        }
        $this->jsonResponse('success', 200, ['redirect_url' => App::url('?c=auth&a=login')], $res['message']);
    }

    public function ajaxUpdateProfile(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $fullName = trim((string) ($in['full_name'] ?? ''));
        $phone = $this->normalizeVnPhone((string) ($in['phone'] ?? ''));

        if (mb_strlen($fullName, 'UTF-8') < 2) {
            $this->jsonResponse('error', 422, [], 'Họ và tên phải có ít nhất 2 ký tự.');
        }
        if ($phone !== '' && !preg_match('/^(0[35789])[0-9]{8}$/', $phone)) {
            $this->jsonResponse('error', 422, [], 'Số điện thoại không đúng định dạng Việt Nam.');
        }

        $res = $this->model('UserModel')->updateProfile((int) $user['id'], $fullName, $phone);
        if (!$res['ok']) {
            $this->jsonResponse('error', 409, [], $res['message']);
        }
        $this->jsonResponse('success', 200, [], $res['message']);
    }

    public function ajaxChangePassword(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $current = (string) ($in['current_password'] ?? '');
        $newPass = (string) ($in['new_password'] ?? '');
        $confirm = (string) ($in['confirm_password'] ?? '');

        if (strlen($newPass) < 8 || $newPass !== $confirm) {
            $this->jsonResponse('error', 422, [], 'Mật khẩu mới tối thiểu 8 ký tự và phải khớp xác nhận.');
        }

        $res = $this->model('UserModel')->changePassword((int) $user['id'], $current, $newPass);
        if (!$res['ok']) {
            $this->jsonResponse('error', 422, [], $res['message']);
        }
        $this->jsonResponse('success', 200, [], $res['message']);
    }

    private function parseStrictAddressId(mixed $raw): ?int
    {
        if (is_bool($raw) || $raw === null) {
            return null;
        }
        $val = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $val !== false ? (int) $val : null;
    }

    private function validateAddressPayload(array $in, bool $defaultIfMissing = false): array
    {
        $name = trim((string) ($in['recipient_name'] ?? ''));
        $phone = $this->normalizeVnPhone((string) ($in['phone'] ?? ''));
        $province = trim((string) ($in['province'] ?? ''));
        $district = trim((string) ($in['district'] ?? ''));
        $ward = trim((string) ($in['ward'] ?? ''));
        $street = trim((string) ($in['street_address'] ?? ''));

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 120) {
            $this->jsonResponse('error', 422, [], 'Họ và tên người nhận phải từ 2 đến 120 ký tự.');
        }
        if (!preg_match('/^(0[35789])[0-9]{8}$/', $phone)) {
            $this->jsonResponse('error', 422, [], 'Số điện thoại nhận hàng phải gồm 10 chữ số hợp lệ tại Việt Nam.');
        }
        if (
            $province === '' || mb_strlen($province, 'UTF-8') > 100
            || $district === '' || mb_strlen($district, 'UTF-8') > 100
            || $ward === '' || mb_strlen($ward, 'UTF-8') > 100
        ) {
            $this->jsonResponse('error', 422, [], 'Vui lòng chọn đầy đủ Tỉnh/Thành phố, Quận/Huyện và Phường/Xã.');
        }
        if (mb_strlen($street, 'UTF-8') < 4 || mb_strlen($street, 'UTF-8') > 255) {
            $this->jsonResponse('error', 422, [], 'Số nhà, tên đường cụ thể phải từ 4 đến 255 ký tự.');
        }

        $isDefault = array_key_exists('is_default', $in)
            ? Model::parseBoolFlag($in['is_default'], false)
            : $defaultIfMissing;

        return [
            'recipient_name' => $name,
            'phone' => $phone,
            'province' => $province,
            'district' => $district,
            'ward' => $ward,
            'street_address' => $street,
            'is_default' => $isDefault ? 1 : 0,
        ];
    }

    public function ajaxUpdateAddress(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $addrId = $this->parseStrictAddressId($in['address_id'] ?? $in['id'] ?? null);
        if ($addrId === null) {
            $this->jsonResponse('error', 422, [], 'Mã địa chỉ phải là số nguyên dương hợp lệ.');
        }
        $validated = $this->validateAddressPayload($in, false);
        $userModel = $this->model('UserModel');
        $updated = $userModel->updateAddress((int) $user['id'], $addrId, $validated);
        if ($updated === null) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ thuộc tài khoản của bạn.');
        }
        $this->jsonResponse('success', 200, [
            'address' => $updated,
            'addresses' => $userModel->getAddresses((int) $user['id']),
        ], 'Đã cập nhật địa chỉ nhận hàng thành công.');
    }

    public function ajaxSetDefaultAddress(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $addrId = $this->parseStrictAddressId($in['address_id'] ?? null);
        if ($addrId === null) {
            $this->jsonResponse('error', 422, [], 'Mã địa chỉ phải là số nguyên dương hợp lệ.');
        }
        $userModel = $this->model('UserModel');
        $ok = $userModel->setDefaultAddress((int) $user['id'], $addrId);
        if (!$ok) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ thuộc tài khoản của bạn.');
        }
        $this->jsonResponse('success', 200, [
            'addresses' => $userModel->getAddresses((int) $user['id']),
        ], 'Đã đặt làm địa chỉ giao hàng mặc định.');
    }

    public function ajaxDeleteAddress(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $addrId = $this->parseStrictAddressId($in['address_id'] ?? null);
        if ($addrId === null) {
            $this->jsonResponse('error', 422, [], 'Mã địa chỉ phải là số nguyên dương hợp lệ.');
        }
        $userModel = $this->model('UserModel');
        $ok = $userModel->deleteAddress((int) $user['id'], $addrId);
        if (!$ok) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy địa chỉ cần xóa.');
        }
        $this->jsonResponse('success', 200, [
            'addresses' => $userModel->getAddresses((int) $user['id']),
        ], 'Đã xóa địa chỉ khỏi sổ địa chỉ.');
    }

    private function enforceSupportChatRateLimit(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $now = time();
        $hits = array_values(array_filter(
            (array) ($_SESSION['bakemate_support_msg_hits'] ?? []),
            static fn(mixed $ts): bool => is_int($ts) && ($now - $ts) < 60
        ));
        if (count($hits) >= 12) {
            $this->jsonResponse('error', 429, [], 'Bạn gửi tin nhắn quá nhanh. Vui lòng chờ vài giây rồi thử lại.');
        }
        $hits[] = $now;
        $_SESSION['bakemate_support_msg_hits'] = $hits;
    }

    public function ajaxMyContacts(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->jsonResponse('error', 405, [], 'Phương thức HTTP không được hỗ trợ.');
        }
        $contacts = $this->model('ContentModel')->getContactsForUser((int) $user['id']);
        $this->jsonResponse('success', 200, ['contacts' => $contacts], 'OK');
    }

    public function ajaxContactThread(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            $this->jsonResponse('error', 405, [], 'Phương thức HTTP không được hỗ trợ.');
        }
        $contactId = $this->parseStrictAddressId($_GET['contact_id'] ?? null);
        if ($contactId === null) {
            $this->jsonResponse('error', 422, [], 'Mã hội thoại hỗ trợ phải là số nguyên dương hợp lệ.');
        }
        $afterId = filter_var($_GET['after_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $afterId = $afterId !== false ? (int) $afterId : 0;

        $thread = $this->model('ContentModel')->getContactThreadForCustomer($contactId, (int) $user['id'], $afterId, 100);
        if ($thread === null) {
            $this->jsonResponse('error', 404, [], 'Không tìm thấy hội thoại hỗ trợ thuộc tài khoản của bạn.');
        }
        $this->jsonResponse('success', 200, $thread, 'OK');
    }

    public function ajaxSendContactMessage(): void
    {
        $user = Rbac::requireRolesJson(['customer', 'staff', 'admin']);
        $this->requirePostJson();
        $in = $this->jsonInput();
        $contactId = $this->parseStrictAddressId($in['contact_id'] ?? null);
        if ($contactId === null) {
            $this->jsonResponse('error', 422, [], 'Mã hội thoại hỗ trợ phải là số nguyên dương hợp lệ.');
        }
        $message = trim((string) ($in['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > 2000) {
            $this->jsonResponse('error', 422, [], 'Vui lòng nhập nội dung tin nhắn từ 1 đến 2.000 ký tự.');
        }
        $this->enforceSupportChatRateLimit();

        $res = $this->model('ContentModel')->addContactMessage($contactId, $user, $message, true);
        if (empty($res['ok'])) {
            $this->jsonResponse('error', (int) ($res['code'] ?? 422), [], (string) $res['message']);
        }
        $this->jsonResponse('success', 200, [
            'message_item' => $res['message_item'],
            'contact' => $res['contact'],
        ], (string) $res['message']);
    }
}
