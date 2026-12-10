<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'Model.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'core' . DIRECTORY_SEPARATOR . 'OtpPolicy.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'Customer.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'Staff.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'entities' . DIRECTORY_SEPARATOR . 'Admin.php';

/**
 * UserModel
 * Quản lý xác thực, khóa đăng nhập sai, OTP khôi phục mật khẩu,
 * force-logout bằng token_version, sổ địa chỉ và nhật ký bảo mật.
 */
class UserModel extends Model
{
    public function findByEmail(string $email): ?array
    {
        $clean = strtolower(trim($email));
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function normalizePhone(string $phone): string
    {
        $clean = preg_replace('/[\s.-]/', '', trim($phone)) ?? '';
        if (str_starts_with($clean, '+84')) {
            $clean = '0' . substr($clean, 3);
        } elseif (str_starts_with($clean, '84') && strlen($clean) === 11) {
            $clean = '0' . substr($clean, 2);
        }
        return $clean;
    }

    public function findByEmailOrPhone(string $identifier): ?array
    {
        $raw = trim($identifier);
        $cleanEmail = strtolower($raw);
        $cleanPhone = $this->normalizePhone($raw);
        if ($cleanPhone !== '' && preg_match('/^[0-9+]{8,15}$/', $cleanPhone)) {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? OR (phone IS NOT NULL AND phone <> '' AND phone = ?) LIMIT 1");
            $stmt->execute([$cleanEmail, $cleanPhone]);
        } else {
            $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$cleanEmail]);
        }
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function buildEntity(array $row): User
    {
        $id = (int) ($row['id'] ?? 0);
        $name = (string) ($row['full_name'] ?? 'Khách hàng');
        $email = (string) ($row['email'] ?? 'guest@bakemate.vn');
        $phone = (string) ($row['phone'] ?? '');
        $role = (string) ($row['role'] ?? 'customer');

        return match ($role) {
            'admin' => new Admin($id, $name, $email, $phone),
            'staff' => new Staff($id, $name, $email, $phone),
            default => new Customer($id, $name, $email, $phone),
        };
    }

    public function logSecurity(?int $userId, ?string $email, string $eventType, string $detail): void
    {
        $ip = Rbac::normalizeIp($_SERVER['REMOTE_ADDR'] ?? '');
        $ua = Rbac::normalizeUa($_SERVER['HTTP_USER_AGENT'] ?? '');
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            'INSERT INTO security_logs (user_id, email, event_type, ip_address, user_agent, detail, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $email, $eventType, $ip, $ua, mb_substr($detail, 0, 500, 'UTF-8'), $now]);
    }

    public function registerCustomer(string $fullName, string $email, string $phone, string $password): array
    {
        $cleanEmail = strtolower(trim($email));
        $cleanPhone = $this->normalizePhone($phone);
        $dbPhone = $cleanPhone !== '' ? $cleanPhone : null;

        if ($this->findByEmail($cleanEmail)) {
            return ['ok' => false, 'message' => 'Email này đã được đăng ký. Vui lòng đăng nhập hoặc dùng email khác.'];
        }
        if ($dbPhone !== null) {
            $pCheck = $this->db->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
            $pCheck->execute([$dbPhone]);
            if ($pCheck->fetch()) {
                return ['ok' => false, 'message' => 'Số điện thoại này đã được đăng ký. Vui lòng dùng số khác hoặc đăng nhập.'];
            }
        }

        // Luôn validate bằng OOP Entity
        new Customer(0, $fullName, $cleanEmail, $cleanPhone);

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, is_super_admin, token_version) VALUES (?, ?, ?, ?, ?, 0, 1)'
        );
        $stmt->execute([trim($fullName), $cleanEmail, $dbPhone, $hash, 'customer']);
        $newId = (int) $this->db->lastInsertId();

        $user = $this->findById($newId);
        $this->logSecurity($newId, $cleanEmail, 'register', 'Đăng ký tài khoản khách hàng mới.');
        return ['ok' => true, 'user' => $user, 'message' => 'Đăng ký tài khoản thành công!'];
    }

    private function isIpOtpRateLimited(int $maxPerWindow = 10, int $windowSec = 900): bool
    {
        $ip = Rbac::normalizeIp($_SERVER['REMOTE_ADDR'] ?? '');
        if ($ip === '') {
            return false;
        }
        $cutoff = date('Y-m-d H:i:s', time() - $windowSec);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM security_logs WHERE ip_address = ? AND event_type IN ('register_otp_requested', 'otp_requested') AND created_at >= ?"
        );
        $stmt->execute([$ip, $cutoff]);
        return (int) $stmt->fetchColumn() >= $maxPerWindow;
    }

    private function countRecentEmailOtps(string $cleanEmail, string $purpose, int $windowSec = 900): int
    {
        // Dùng cooldown_until (được PHP ghi cùng múi giờ) để so sánh chính xác trên cả SQLite và MariaDB
        $cooldownCutoff = date('Y-m-d H:i:s', time() - $windowSec + 60);
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM otp_tokens WHERE email = ? AND purpose = ? AND cooldown_until >= ?'
        );
        $stmt->execute([$cleanEmail, $purpose, $cooldownCutoff]);
        return (int) $stmt->fetchColumn();
    }

    public function authenticate(string $identifier, string $password): array
    {
        $user = $this->findByEmailOrPhone($identifier);
        $cleanEmail = $user ? strtolower((string) $user['email']) : strtolower(trim($identifier));

        if (!$user) {
            return ['ok' => false, 'code' => 401, 'message' => 'Email/SĐT hoặc mật khẩu không chính xác.'];
        }

        if (!empty($user['lock_until']) && strtotime((string) $user['lock_until']) > time()) {
            $remainMin = (int) ceil((strtotime((string) $user['lock_until']) - time()) / 60);
            return [
                'ok' => false,
                'code' => 429,
                'message' => "Tài khoản đang tạm khóa để bảo vệ an toàn. Vui lòng thử lại sau {$remainMin} phút hoặc liên hệ Quản trị viên.",
            ];
        }

        $userId = (int) $user['id'];
        $expectedVersion = (int) ($user['token_version'] ?? 1);
        $passwordMatched = password_verify($password, (string) $user['password_hash']);

        if (!$passwordMatched) {
            $lockedNow = false;
            $alreadyLocked = false;
            $attempts = 0;
            $remainMin = 30;
            $maxAttempts = 5;

            $this->db->beginTransaction();
            try {
                $sel = $this->db->prepare('SELECT id, failed_attempts, lock_until FROM users WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
                $sel->execute([$userId]);
                $fresh = $sel->fetch();
                if (!$fresh) {
                    $this->db->rollBack();
                    return ['ok' => false, 'code' => 401, 'message' => 'Email/SĐT hoặc mật khẩu không chính xác.'];
                }

                // Không ghi đè khóa 30 ngày do Admin đặt bằng khóa tạm 30 phút
                if (!empty($fresh['lock_until']) && strtotime((string) $fresh['lock_until']) > time()) {
                    $alreadyLocked = true;
                    $remainMin = (int) ceil((strtotime((string) $fresh['lock_until']) - time()) / 60);
                    $this->db->commit();
                } else {
                    $attempts = (int) $fresh['failed_attempts'] + 1;
                    if ($attempts >= $maxAttempts) {
                        $lockUntil = date('Y-m-d H:i:s', time() + 1800);
                        $this->db->prepare('UPDATE users SET failed_attempts = ?, lock_until = ? WHERE id = ?')
                            ->execute([$attempts, $lockUntil, $userId]);
                        $lockedNow = true;
                    } else {
                        $this->db->prepare('UPDATE users SET failed_attempts = ? WHERE id = ?')
                            ->execute([$attempts, $userId]);
                    }
                    $this->db->commit();
                }
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }

            if ($alreadyLocked) {
                return [
                    'ok' => false,
                    'code' => 429,
                    'message' => "Tài khoản đang tạm khóa để bảo vệ an toàn. Vui lòng thử lại sau {$remainMin} phút hoặc liên hệ Quản trị viên.",
                ];
            }
            if ($lockedNow) {
                $this->logSecurity($userId, $cleanEmail, 'account_locked', "Sai mật khẩu {$attempts} lần liên tiếp — tự động khóa 30 phút.");
                return [
                    'ok' => false,
                    'code' => 429,
                    'message' => 'Bạn đã nhập sai mật khẩu quá 5 lần. Tài khoản tạm khóa 30 phút.',
                ];
            }

            $this->logSecurity($userId, $cleanEmail, 'login_failed', "Đăng nhập thất bại lần {$attempts}/{$maxAttempts}.");
            return ['ok' => false, 'code' => 401, 'message' => 'Email/SĐT hoặc mật khẩu không chính xác.'];
        }

        // Xác thực lại khóa và token_version nguyên tử dưới khóa FOR UPDATE để không xóa nhầm khóa Admin đặt đồng thời
        $this->db->beginTransaction();
        try {
            $sel = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1' . $this->forUpdateSuffix());
            $sel->execute([$userId]);
            $fresh = $sel->fetch();
            if (!$fresh) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 401, 'message' => 'Email/SĐT hoặc mật khẩu không chính xác.'];
            }
            if (!empty($fresh['lock_until']) && strtotime((string) $fresh['lock_until']) > time()) {
                $remainMin = (int) ceil((strtotime((string) $fresh['lock_until']) - time()) / 60);
                $this->db->rollBack();
                return [
                    'ok' => false,
                    'code' => 429,
                    'message' => "Tài khoản đang tạm khóa để bảo vệ an toàn. Vui lòng thử lại sau {$remainMin} phút hoặc liên hệ Quản trị viên.",
                ];
            }
            if ((int) ($fresh['token_version'] ?? 0) !== $expectedVersion) {
                $this->db->rollBack();
                return [
                    'ok' => false,
                    'code' => 409,
                    'message' => 'Trạng thái bảo mật của tài khoản vừa thay đổi. Vui lòng đăng nhập lại.',
                ];
            }

            $now = date('Y-m-d H:i:s');
            $this->db->prepare(
                'UPDATE users SET failed_attempts = 0, lock_until = NULL WHERE id = ? AND (lock_until IS NULL OR lock_until <= ?) AND token_version = ?'
            )->execute([$userId, $now, $expectedVersion]);

            $fresh['failed_attempts'] = 0;
            $fresh['lock_until'] = null;
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        if (($fresh['role'] ?? '') === 'admin' || ($fresh['role'] ?? '') === 'staff') {
            $this->logSecurity($userId, $cleanEmail, 'privileged_login', 'Đăng nhập khu vực điều hành (' . $fresh['role'] . ').');
        }

        return ['ok' => true, 'user' => $fresh, 'message' => 'Đăng nhập thành công!'];
    }

    /**
     * Xác thực và phân quyền đăng nhập Google nguyên tử (FOR UPDATE):
     *  - Tôn trọng tuyệt đối trạng thái khóa hiện hành (không bao giờ ghi đè khóa Admin đặt đồng thời).
     *  - Chặn tự động liên kết email không thuộc miền Google quản trị (hd / gmail) vào tài khoản admin/staff có sẵn.
     */
    public function authorizeGoogleLogin(string $email, string $fullName, bool $isGoogleManaged, string $googleSub): array
    {
        $cleanEmail = strtolower(trim($email));
        $cleanName = mb_substr(trim($fullName), 0, 120, 'UTF-8');
        if ($cleanName === '') {
            $cleanName = strstr($cleanEmail, '@', true) ?: 'Khách hàng Google';
        }
        if (trim($googleSub) === '') {
            return ['ok' => false, 'code' => 401, 'message' => 'Thiếu mã định danh tài khoản Google (sub).'];
        }

        $isNewUser = false;
        $user = null;

        $this->db->beginTransaction();
        try {
            $sel = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1' . $this->forUpdateSuffix());
            $sel->execute([$cleanEmail]);
            $existing = $sel->fetch();

            if ($existing) {
                if (!empty($existing['lock_until']) && strtotime((string) $existing['lock_until']) > time()) {
                    $remainMin = (int) ceil((strtotime((string) $existing['lock_until']) - time()) / 60);
                    $this->db->rollBack();
                    $this->logSecurity(
                        (int) $existing['id'],
                        $cleanEmail,
                        'google_login_blocked_locked',
                        'Từ chối đăng nhập bằng Google do tài khoản đang bị khóa.'
                    );
                    return [
                        'ok' => false,
                        'code' => 429,
                        'message' => "Tài khoản đang tạm khóa để bảo vệ an toàn. Vui lòng thử lại sau {$remainMin} phút hoặc liên hệ Quản trị viên.",
                    ];
                }

                $role = (string) ($existing['role'] ?? 'customer');
                if (in_array($role, ['admin', 'staff'], true) && !$isGoogleManaged) {
                    $this->db->rollBack();
                    $this->logSecurity(
                        (int) $existing['id'],
                        $cleanEmail,
                        'google_privileged_blocked_unmanaged',
                        'Từ chối tự động liên kết Google cho tài khoản điều hành có email không thuộc miền quản trị Google.'
                    );
                    return [
                        'ok' => false,
                        'code' => 403,
                        'message' => 'Tài khoản quản trị/nhân viên sử dụng tên miền riêng chưa xác thực miền Google Workspace (hd) không thể đăng nhập qua Google. Vui lòng đăng nhập bằng mật khẩu.',
                    ];
                }

                $now = date('Y-m-d H:i:s');
                $expectedVersion = (int) ($existing['token_version'] ?? 1);
                $this->db->prepare(
                    'UPDATE users SET failed_attempts = 0, lock_until = NULL WHERE id = ? AND (lock_until IS NULL OR lock_until <= ?) AND token_version = ?'
                )->execute([(int) $existing['id'], $now, $expectedVersion]);

                $existing['failed_attempts'] = 0;
                $existing['lock_until'] = null;
                $user = $existing;
            } else {
                new Customer(0, $cleanName, $cleanEmail, '');
                $randomPassword = bin2hex(random_bytes(16));
                $hash = password_hash($randomPassword, PASSWORD_BCRYPT);
                $ins = $this->db->prepare(
                    'INSERT INTO users (full_name, email, phone, password_hash, role, is_super_admin, token_version) VALUES (?, ?, NULL, ?, ?, 0, 1)'
                );
                $ins->execute([$cleanName, $cleanEmail, $hash, 'customer']);
                $newId = (int) $this->db->lastInsertId();
                $reSel = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                $reSel->execute([$newId]);
                $user = $reSel->fetch();
                $isNewUser = true;
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        if (!$user) {
            return ['ok' => false, 'code' => 500, 'message' => 'Không thể khởi tạo phiên tài khoản từ Google.'];
        }

        if ($isNewUser) {
            $this->logSecurity((int) $user['id'], $cleanEmail, 'register', 'Tạo tài khoản khách hàng mới qua Google OAuth.');
        } elseif (in_array((string) ($user['role'] ?? ''), ['admin', 'staff'], true)) {
            $this->logSecurity(
                (int) $user['id'],
                $cleanEmail,
                'privileged_login',
                'Đăng nhập khu vực điều hành qua Google (' . (string) $user['role'] . ').'
            );
        }

        return ['ok' => true, 'code' => 200, 'user' => $user, 'message' => 'Đăng nhập bằng tài khoản Google thành công!'];
    }

    public function createRegisterOtp(string $email, string $fullName = ''): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($this->isIpOtpRateLimited(10, 900)) {
            return ['ok' => false, 'code' => 429, 'message' => 'Thiết bị của bạn đã yêu cầu OTP quá nhiều lần. Vui lòng thử lại sau ít phút.'];
        }

        $otpCode = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = password_hash($otpCode, PASSWORD_BCRYPT);
        $otpRowId = 0;

        $lockName = 'bm_reg_otp_' . sha1($cleanEmail);
        $acquiredMysqlLock = false;
        try {
            if ($this->isMysql()) {
                $lk = $this->db->prepare('SELECT GET_LOCK(?, 3)');
                $lk->execute([$lockName]);
                $acquiredMysqlLock = ((int) $lk->fetchColumn()) === 1;
                if (!$acquiredMysqlLock) {
                    return ['ok' => false, 'code' => 429, 'message' => 'Yêu cầu gửi OTP cho email này đang được xử lý. Vui lòng chờ giây lát.'];
                }
            }

            $this->db->beginTransaction();
            try {
                $uCheck = $this->db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1' . $this->forUpdateSuffix());
                $uCheck->execute([$cleanEmail]);
                if ($uCheck->fetch()) {
                    $this->db->rollBack();
                    return ['ok' => false, 'code' => 409, 'message' => 'Email này đã có tài khoản trên hệ thống. Vui lòng đăng nhập.'];
                }

                $lastOtp = $this->db->prepare(
                    "SELECT id, cooldown_until FROM otp_tokens WHERE email = ? AND purpose = 'register' ORDER BY id DESC LIMIT 1" . $this->forUpdateSuffix()
                );
                $lastOtp->execute([$cleanEmail]);
                $row = $lastOtp->fetch();
                if ($row && !empty($row['cooldown_until']) && strtotime((string) $row['cooldown_until']) > time()) {
                    $rem = strtotime((string) $row['cooldown_until']) - time();
                    $this->db->rollBack();
                    return ['ok' => false, 'code' => 429, 'message' => "Vui lòng đợi {$rem} giây trước khi yêu cầu mã OTP mới."];
                }

                if ($this->countRecentEmailOtps($cleanEmail, 'register', 900) >= 5) {
                    $this->db->rollBack();
                    return ['ok' => false, 'code' => 429, 'message' => 'Email này đã đạt giới hạn nhận OTP tạm thời. Vui lòng thử lại sau 15 phút.'];
                }

                $expiresAt = date('Y-m-d H:i:s', time() + OtpPolicy::REGISTER_TTL_SECONDS);
                $cooldownUntil = date('Y-m-d H:i:s', time() + 60);
                $stmt = $this->db->prepare(
                    "INSERT INTO otp_tokens (email, otp_hash, purpose, expires_at, cooldown_until) VALUES (?, ?, 'register', ?, ?)"
                );
                $stmt->execute([$cleanEmail, $otpHash, $expiresAt, $cooldownUntil]);
                $otpRowId = (int) $this->db->lastInsertId();
                $this->db->commit();
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }
        } finally {
            if ($acquiredMysqlLock) {
                try {
                    $rel = $this->db->prepare('SELECT RELEASE_LOCK(?)');
                    $rel->execute([$lockName]);
                } catch (Throwable) {
                }
            }
        }

        $mailRes = Mailer::sendOtp($cleanEmail, $otpCode, trim($fullName), 'register', $this->db);
        $previewAllowed = in_array(
            (string) ($mailRes['mode'] ?? ''),
            ['local_preview', 'local_fallback'],
            true
        );

        if (empty($mailRes['sent']) && !$previewAllowed) {
            if ($otpRowId > 0) {
                $this->db->prepare('DELETE FROM otp_tokens WHERE id = ?')->execute([$otpRowId]);
            }
            return [
                'ok' => false,
                'code' => 503,
                'message' => (string) ($mailRes['message'] ?? 'Dịch vụ gửi email OTP tạm thời không khả dụng.'),
            ];
        }

        // Vô hiệu hóa mọi mã OTP đăng ký cũ hơn ngay khi phát hành mã mới thành công
        if ($otpRowId > 0) {
            $this->db->prepare(
                "UPDATE otp_tokens SET is_used = 1 WHERE email = ? AND purpose = 'register' AND id < ? AND is_used = 0"
            )->execute([$cleanEmail, $otpRowId]);
        }

        $this->logSecurity(null, $cleanEmail, 'register_otp_requested', 'Yêu cầu cấp mã OTP xác thực đăng ký tài khoản.');
        return [
            'ok' => true,
            'code' => 200,
            'message' => (string) ($mailRes['message'] ?? 'Mã OTP đã được gửi.'),
            'dev_otp_preview' => (string) ($mailRes['dev_otp_preview'] ?? ''),
        ];
    }

    public function registerCustomerWithOtp(string $fullName, string $email, string $phone, string $password, string $otpCode): array
    {
        $cleanName = trim($fullName);
        $cleanEmail = strtolower(trim($email));
        $cleanPhone = $this->normalizePhone($phone);
        $dbPhone = $cleanPhone !== '' ? $cleanPhone : null;
        $cleanOtp = trim($otpCode);

        // Kiểm tra cấu trúc OOP Entity trước khi tiêu thụ OTP
        new Customer(0, $cleanName, $cleanEmail, $cleanPhone);

        $this->db->beginTransaction();
        try {
            $eCheck = $this->db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1' . $this->forUpdateSuffix());
            $eCheck->execute([$cleanEmail]);
            if ($eCheck->fetch()) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 409, 'message' => 'Email này đã được đăng ký. Vui lòng đăng nhập hoặc dùng email khác.'];
            }
            if ($dbPhone !== null) {
                $pCheck = $this->db->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1' . $this->forUpdateSuffix());
                $pCheck->execute([$dbPhone]);
                if ($pCheck->fetch()) {
                    $this->db->rollBack();
                    return ['ok' => false, 'code' => 409, 'message' => 'Số điện thoại này đã được đăng ký. Vui lòng dùng số khác hoặc đăng nhập.'];
                }
            }

            // Chỉ xét bản ghi OTP mới nhất của (email, 'register') — không hồi sinh mã cũ khi mã mới đã dùng
            $otpStmt = $this->db->prepare(
                "SELECT * FROM otp_tokens WHERE email = ? AND purpose = 'register' ORDER BY id DESC LIMIT 1" . $this->forUpdateSuffix()
            );
            $otpStmt->execute([$cleanEmail]);
            $tokenRow = $otpStmt->fetch();

            if (!$tokenRow || (int) ($tokenRow['is_used'] ?? 1) !== 0) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 422, 'message' => 'Chưa có yêu cầu gửi mã OTP cho email này hoặc mã đã được sử dụng. Vui lòng bấm "Nhận mã OTP".'];
            }
            if (strtotime((string) $tokenRow['expires_at']) < time()) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP đã hết hạn (5 phút). Vui lòng nhấn nhận mã mới.'];
            }
            if ((int) ($tokenRow['attempts'] ?? 0) >= 5) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 429, 'message' => 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã mới.'];
            }

            if (!password_verify($cleanOtp, (string) $tokenRow['otp_hash'])) {
                $this->db->prepare('UPDATE otp_tokens SET attempts = attempts + 1 WHERE id = ?')->execute([(int) $tokenRow['id']]);
                $this->db->commit();
                return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP không chính xác. Vui lòng kiểm tra lại email.'];
            }

            $consume = $this->db->prepare('UPDATE otp_tokens SET is_used = 1 WHERE id = ? AND is_used = 0');
            $consume->execute([(int) $tokenRow['id']]);
            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP đã được sử dụng. Vui lòng yêu cầu mã mới.'];
            }
            $this->db->prepare("UPDATE otp_tokens SET is_used = 1 WHERE email = ? AND purpose = 'register' AND is_used = 0")
                ->execute([$cleanEmail]);

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins = $this->db->prepare(
                'INSERT INTO users (full_name, email, phone, password_hash, role, is_super_admin, token_version) VALUES (?, ?, ?, ?, ?, 0, 1)'
            );
            $ins->execute([$cleanName, $cleanEmail, $dbPhone, $hash, 'customer']);
            $newId = (int) $this->db->lastInsertId();

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $user = $this->findById($newId);
        $this->logSecurity($newId, $cleanEmail, 'register', 'Đăng ký tài khoản khách hàng mới qua xác thực OTP email.');
        return ['ok' => true, 'code' => 200, 'user' => $user, 'message' => 'Đăng ký tài khoản thành công!'];
    }

    public function createOtp(string $email): array
    {
        $cleanEmail = strtolower(trim($email));
        if ($this->isIpOtpRateLimited(10, 900)) {
            return ['ok' => false, 'code' => 429, 'message' => 'Thiết bị của bạn đã yêu cầu OTP quá nhiều lần. Vui lòng thử lại sau ít phút.'];
        }

        $otpCode = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = password_hash($otpCode, PASSWORD_BCRYPT);
        $otpRowId = 0;
        $user = null;

        // Khóa dòng tài khoản + OTP mới nhất để chống 2 request song song vượt cooldown 60 giây
        $this->db->beginTransaction();
        try {
            $uStmt = $this->db->prepare('SELECT id, full_name, email FROM users WHERE email = ? LIMIT 1' . $this->forUpdateSuffix());
            $uStmt->execute([$cleanEmail]);
            $user = $uStmt->fetch();
            if (!$user) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Không tìm thấy tài khoản gắn với email này.'];
            }

            $stmt = $this->db->prepare(
                "SELECT id, cooldown_until FROM otp_tokens WHERE email = ? AND purpose = 'forgot_password' ORDER BY id DESC LIMIT 1" . $this->forUpdateSuffix()
            );
            $stmt->execute([$cleanEmail]);
            $last = $stmt->fetch();
            if ($last && !empty($last['cooldown_until']) && strtotime((string) $last['cooldown_until']) > time()) {
                $wait = strtotime((string) $last['cooldown_until']) - time();
                $this->db->rollBack();
                return ['ok' => false, 'code' => 429, 'message' => "Vui lòng chờ {$wait} giây trước khi yêu cầu gửi lại mã OTP."];
            }

            if ($this->countRecentEmailOtps($cleanEmail, 'forgot_password', 900) >= 5) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 429, 'message' => 'Tài khoản đã đạt giới hạn nhận OTP tạm thời. Vui lòng thử lại sau 15 phút.'];
            }

            $expiresAt = date('Y-m-d H:i:s', time() + OtpPolicy::FORGOT_PASSWORD_TTL_SECONDS);
            $cooldownUntil = date('Y-m-d H:i:s', time() + 60);
            $ins = $this->db->prepare(
                "INSERT INTO otp_tokens (email, otp_hash, purpose, expires_at, cooldown_until) VALUES (?, ?, 'forgot_password', ?, ?)"
            );
            $ins->execute([$cleanEmail, $otpHash, $expiresAt, $cooldownUntil]);
            $otpRowId = (int) $this->db->lastInsertId();
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $mailRes = Mailer::sendOtp($cleanEmail, $otpCode, (string) $user['full_name'], 'forgot_password', $this->db);

        // Không báo cấp OTP thành công nếu gửi mail thất bại ngoài chế độ Demo cục bộ.
        $previewAllowed = in_array(
            (string) ($mailRes['mode'] ?? ''),
            ['local_preview', 'local_fallback'],
            true
        );

        if (empty($mailRes['sent']) && !$previewAllowed) {
            if ($otpRowId > 0) {
                $this->db->prepare('DELETE FROM otp_tokens WHERE id = ?')->execute([$otpRowId]);
            }
            return [
                'ok' => false,
                'code' => 503,
                'message' => (string) ($mailRes['message'] ?? 'Dịch vụ gửi OTP tạm thời không khả dụng.'),
            ];
        }

        // Vô hiệu hóa mọi mã OTP khôi phục cũ hơn ngay khi phát hành mã mới thành công
        if ($otpRowId > 0) {
            $this->db->prepare(
                "UPDATE otp_tokens SET is_used = 1 WHERE email = ? AND purpose = 'forgot_password' AND id < ? AND is_used = 0"
            )->execute([$cleanEmail, $otpRowId]);
        }

        $this->logSecurity((int) $user['id'], $cleanEmail, 'otp_requested', 'Yêu cầu cấp mã OTP khôi phục mật khẩu.');

        return [
            'ok' => true,
            'code' => 200,
            'message' => $mailRes['message'],
            'dev_otp_preview' => $mailRes['dev_otp_preview'] ?? '',
        ];
    }

    public function verifyOtp(string $email, string $otpCode): array
    {
        $cleanEmail = strtolower(trim($email));
        // Chỉ xét mã OTP mới nhất — tránh hồi sinh mã cũ chưa dùng sau khi mã mới đã tiêu thụ
        $stmt = $this->db->prepare(
            "SELECT * FROM otp_tokens WHERE email = ? AND purpose = 'forgot_password' ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([$cleanEmail]);
        $row = $stmt->fetch();

        if (!$row || (int) ($row['is_used'] ?? 1) !== 0) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP không tồn tại hoặc đã được sử dụng.'];
        }
        if (strtotime((string) $row['expires_at']) < time()) {
            return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP đã hết hạn (quá 10 phút). Vui lòng gửi lại mã mới.'];
        }
        if ((int) $row['attempts'] >= 5) {
            return ['ok' => false, 'code' => 429, 'message' => 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã OTP mới.'];
        }
        if (!password_verify(trim($otpCode), (string) $row['otp_hash'])) {
            $this->db->prepare('UPDATE otp_tokens SET attempts = attempts + 1 WHERE id = ?')->execute([(int) $row['id']]);
            return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP không chính xác.'];
        }

        return ['ok' => true, 'code' => 200, 'otp_id' => (int) $row['id'], 'message' => 'Xác thực OTP thành công.'];
    }

    public function resetPasswordWithOtp(string $email, string $otpCode, string $newPassword): array
    {
        $cleanEmail = strtolower(trim($email));
        $cleanOtp = trim($otpCode);
        $preservedActiveLock = false;

        $this->db->beginTransaction();
        try {
            $userStmt = $this->db->prepare('SELECT id, email, lock_until FROM users WHERE email = ? LIMIT 1' . $this->forUpdateSuffix());
            $userStmt->execute([$cleanEmail]);
            $user = $userStmt->fetch();
            if (!$user) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 404, 'message' => 'Tài khoản không tồn tại.'];
            }

            // Chỉ xét bản ghi OTP mới nhất của (email, 'forgot_password')
            $otpStmt = $this->db->prepare(
                "SELECT * FROM otp_tokens WHERE email = ? AND purpose = 'forgot_password' ORDER BY id DESC LIMIT 1" . $this->forUpdateSuffix()
            );
            $otpStmt->execute([$cleanEmail]);
            $row = $otpStmt->fetch();

            if (!$row || (int) ($row['is_used'] ?? 1) !== 0) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP không tồn tại hoặc đã được sử dụng.'];
            }
            if (strtotime((string) $row['expires_at']) < time()) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP đã hết hạn (quá 10 phút). Vui lòng gửi lại mã mới.'];
            }
            if ((int) $row['attempts'] >= 5) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 429, 'message' => 'Bạn đã nhập sai OTP quá 5 lần. Vui lòng yêu cầu mã OTP mới.'];
            }
            if (!password_verify($cleanOtp, (string) $row['otp_hash'])) {
                $this->db->prepare('UPDATE otp_tokens SET attempts = attempts + 1 WHERE id = ?')->execute([(int) $row['id']]);
                $this->db->commit();
                return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP không chính xác.'];
            }

            $consume = $this->db->prepare('UPDATE otp_tokens SET is_used = 1 WHERE id = ? AND is_used = 0');
            $consume->execute([(int) $row['id']]);
            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return ['ok' => false, 'code' => 422, 'message' => 'Mã OTP đã được sử dụng. Vui lòng yêu cầu mã mới.'];
            }
            $this->db->prepare("UPDATE otp_tokens SET is_used = 1 WHERE email = ? AND purpose = 'forgot_password' AND is_used = 0")
                ->execute([$cleanEmail]);

            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $now = date('Y-m-d H:i:s');
            $preservedActiveLock = !empty($user['lock_until']) && strtotime((string) $user['lock_until']) > time();

            if ($preservedActiveLock) {
                // Đổi mật khẩu và thu hồi toàn bộ phiên cũ nhưng GIỮ NGUYÊN trạng thái khóa hiện hành (chống vượt khóa Admin bằng OTP)
                $this->db->prepare(
                    'UPDATE users SET password_hash = ?, token_version = token_version + 1 WHERE id = ?'
                )->execute([$newHash, (int) $user['id']]);
            } else {
                $this->db->prepare(
                    'UPDATE users SET password_hash = ?, token_version = token_version + 1, failed_attempts = 0, lock_until = NULL WHERE id = ? AND (lock_until IS NULL OR lock_until <= ?)'
                )->execute([$newHash, (int) $user['id'], $now]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $detail = $preservedActiveLock
            ? 'Đặt lại mật khẩu qua OTP và thu hồi phiên cũ (giữ nguyên trạng thái khóa hiện hành).'
            : 'Đặt lại mật khẩu qua OTP và thu hồi toàn bộ phiên cũ (Force Logout).';
        $this->logSecurity((int) $user['id'], $cleanEmail, 'password_reset', $detail);

        $msg = $preservedActiveLock
            ? 'Đặt lại mật khẩu thành công và đã thu hồi các phiên cũ. Lưu ý: tài khoản vẫn đang bị khóa theo quyết định bảo mật hiện hành.'
            : 'Đặt lại mật khẩu thành công! Toàn bộ phiên cũ đã được đăng xuất để bảo vệ tài khoản.';

        return [
            'ok' => true,
            'code' => 200,
            'lock_preserved' => $preservedActiveLock,
            'message' => $msg,
        ];
    }

    public function updateProfile(int $userId, string $fullName, string $phone): array
    {
        $cleanName = trim($fullName);
        $cleanPhone = $this->normalizePhone($phone);
        $dbPhone = $cleanPhone !== '' ? $cleanPhone : null;

        if ($dbPhone !== null) {
            $pCheck = $this->db->prepare('SELECT id FROM users WHERE phone = ? AND id <> ? LIMIT 1');
            $pCheck->execute([$dbPhone, $userId]);
            if ($pCheck->fetch()) {
                return ['ok' => false, 'message' => 'Số điện thoại này đã được sử dụng bởi tài khoản khác.'];
            }
        }

        $stmt = $this->db->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?');
        $stmt->execute([$cleanName, $dbPhone, $userId]);
        return ['ok' => true, 'message' => 'Đã cập nhật thông tin cá nhân thành công!'];
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        $user = $this->findById($userId);
        if (!$user || !password_verify($currentPassword, (string) $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Mật khẩu hiện tại không chính xác.'];
        }
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ?, token_version = token_version + 1 WHERE id = ?');
        $stmt->execute([$newHash, $userId]);
        $updated = $this->findById($userId);
        if ($updated) {
            Rbac::loginUser($updated);
        }
        $this->logSecurity($userId, (string) $user['email'], 'password_change', 'Người dùng tự đổi mật khẩu.');
        return ['ok' => true, 'message' => 'Đổi mật khẩu thành công!'];
    }

    public function getAddresses(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function saveAddress(int $userId, array $data): array
    {
        $province = trim((string) ($data['province'] ?? ''));
        $district = trim((string) ($data['district'] ?? ''));
        $zoneType = ShippingService::resolveZone($province, $district);
        $wantDefault = !empty($data['is_default']);

        $this->db->beginTransaction();
        try {
            // Khóa dòng user và toàn bộ địa chỉ của user theo thứ tự id tăng dần để tránh tranh chấp mặc định
            $this->db->prepare('SELECT id FROM users WHERE id = ?' . $this->forUpdateSuffix())->execute([$userId]);
            $existingStmt = $this->db->prepare('SELECT id, is_default FROM user_addresses WHERE user_id = ? ORDER BY id ASC' . $this->forUpdateSuffix());
            $existingStmt->execute([$userId]);
            $existingRows = $existingStmt->fetchAll();

            $hasDefault = false;
            foreach ($existingRows as $er) {
                if (!empty($er['is_default'])) {
                    $hasDefault = true;
                    break;
                }
            }
            $isDefault = ($wantDefault || empty($existingRows) || !$hasDefault) ? 1 : 0;

            if ($isDefault) {
                $this->db->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
            }

            $stmt = $this->db->prepare(
                'INSERT INTO user_addresses (user_id, recipient_name, phone, province, district, ward, street_address, zone_type, is_default)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                trim((string) ($data['recipient_name'] ?? '')),
                $this->normalizePhone((string) ($data['phone'] ?? '')),
                $province,
                $district,
                trim((string) ($data['ward'] ?? '')),
                trim((string) ($data['street_address'] ?? '')),
                $zoneType,
                $isDefault,
            ]);

            $newId = (int) $this->db->lastInsertId();
            $rowStmt = $this->db->prepare('SELECT * FROM user_addresses WHERE id = ? LIMIT 1');
            $rowStmt->execute([$newId]);
            $saved = $rowStmt->fetch() ?: [];

            $this->db->commit();
            return $saved;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateAddress(int $userId, int $addressId, array $data): ?array
    {
        if ($userId <= 0 || $addressId <= 0) {
            return null;
        }
        $province = trim((string) ($data['province'] ?? ''));
        $district = trim((string) ($data['district'] ?? ''));
        $zoneType = ShippingService::resolveZone($province, $district);
        $wantDefault = !empty($data['is_default']);

        $this->db->beginTransaction();
        try {
            // Khóa dòng user và toàn bộ địa chỉ của user theo thứ tự id tăng dần đồng nhất với save/setDefault/delete
            $this->db->prepare('SELECT id FROM users WHERE id = ?' . $this->forUpdateSuffix())->execute([$userId]);
            $existingStmt = $this->db->prepare('SELECT id, is_default FROM user_addresses WHERE user_id = ? ORDER BY id ASC' . $this->forUpdateSuffix());
            $existingStmt->execute([$userId]);
            $existingRows = $existingStmt->fetchAll();

            $targetRow = null;
            $hasOtherDefault = false;
            foreach ($existingRows as $er) {
                if ((int) $er['id'] === $addressId) {
                    $targetRow = $er;
                } elseif (!empty($er['is_default'])) {
                    $hasOtherDefault = true;
                }
            }
            if ($targetRow === null) {
                $this->db->rollBack();
                return null;
            }

            $wasDefault = !empty($targetRow['is_default']);
            // Luôn đảm bảo có đúng 1 địa chỉ mặc định nếu sổ địa chỉ không rỗng
            $isDefault = ($wantDefault || ($wasDefault && !$hasOtherDefault) || !$hasOtherDefault) ? 1 : 0;

            if ($isDefault === 1) {
                $this->db->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
            }

            $stmt = $this->db->prepare(
                'UPDATE user_addresses
                 SET recipient_name = ?, phone = ?, province = ?, district = ?, ward = ?, street_address = ?, zone_type = ?, is_default = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                trim((string) ($data['recipient_name'] ?? '')),
                $this->normalizePhone((string) ($data['phone'] ?? '')),
                $province,
                $district,
                trim((string) ($data['ward'] ?? '')),
                trim((string) ($data['street_address'] ?? '')),
                $zoneType,
                $isDefault,
                $addressId,
                $userId,
            ]);

            $rowStmt = $this->db->prepare('SELECT * FROM user_addresses WHERE id = ? AND user_id = ? LIMIT 1');
            $rowStmt->execute([$addressId, $userId]);
            $updated = $rowStmt->fetch();

            $this->db->commit();
            return is_array($updated) ? $updated : null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function setDefaultAddress(int $userId, int $addressId): bool
    {
        if ($userId <= 0 || $addressId <= 0) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $this->db->prepare('SELECT id FROM users WHERE id = ?' . $this->forUpdateSuffix())->execute([$userId]);
            $allStmt = $this->db->prepare('SELECT id FROM user_addresses WHERE user_id = ? ORDER BY id ASC' . $this->forUpdateSuffix());
            $allStmt->execute([$userId]);
            $ownedIds = array_map('intval', array_column($allStmt->fetchAll(), 'id'));
            if (!in_array($addressId, $ownedIds, true)) {
                $this->db->rollBack();
                return false;
            }
            $this->db->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
            $this->db->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$addressId, $userId]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteAddress(int $userId, int $addressId): bool
    {
        if ($userId <= 0 || $addressId <= 0) {
            return false;
        }
        $this->db->beginTransaction();
        try {
            $this->db->prepare('SELECT id FROM users WHERE id = ?' . $this->forUpdateSuffix())->execute([$userId]);
            $allStmt = $this->db->prepare('SELECT id, is_default FROM user_addresses WHERE user_id = ? ORDER BY id ASC' . $this->forUpdateSuffix());
            $allStmt->execute([$userId]);
            $rows = $allStmt->fetchAll();

            $target = null;
            foreach ($rows as $r) {
                if ((int) $r['id'] === $addressId) {
                    $target = $r;
                    break;
                }
            }
            if ($target === null) {
                $this->db->rollBack();
                return false;
            }

            $this->db->prepare('DELETE FROM user_addresses WHERE id = ? AND user_id = ?')->execute([$addressId, $userId]);

            // Đảm bảo luôn tồn tại đúng 1 địa chỉ mặc định nếu còn ít nhất 1 địa chỉ
            $remaining = array_values(array_filter($rows, static fn(array $r): bool => (int) $r['id'] !== $addressId));
            if (!empty($remaining)) {
                $hasDef = false;
                foreach ($remaining as $rem) {
                    if (!empty($rem['is_default'])) {
                        $hasDef = true;
                        break;
                    }
                }
                if (!$hasDef) {
                    $fallbackId = (int) end($remaining)['id'];
                    $this->db->prepare('UPDATE user_addresses SET is_default = 0 WHERE user_id = ?')->execute([$userId]);
                    $this->db->prepare('UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?')->execute([$fallbackId, $userId]);
                }
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getAddressByIdForUser(int $userId, int $addressId): ?array
    {
        if ($userId <= 0 || $addressId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT * FROM user_addresses WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$addressId, $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function getAllUsers(): array
    {
        return $this->db->query(
            'SELECT id, full_name, email, phone, role, failed_attempts, lock_until, created_at FROM users ORDER BY id DESC'
        )->fetchAll();
    }

    public function getSecurityLogs(int $limit = 100): array
    {
        $stmt = $this->db->prepare('SELECT * FROM security_logs ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getSecurityLogsFiltered(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = '1=1';
        $params = [];

        $eventType = trim((string) ($filters['event_type'] ?? ''));
        if ($eventType !== '' && $eventType !== 'all') {
            $where .= ' AND event_type = ?';
            $params[] = $eventType;
        }
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where .= ' AND created_at >= ?';
            $params[] = $dateFrom . ' 00:00:00';
        }
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where .= ' AND created_at <= ?';
            $params[] = $dateTo . ' 23:59:59';
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $kw = '%' . $q . '%';
            $where .= " AND (COALESCE(email, '') LIKE ? OR detail LIKE ? OR COALESCE(ip_address, '') LIKE ?)";
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }

        $cntStmt = $this->db->prepare("SELECT COUNT(*) FROM security_logs WHERE {$where}");
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();

        $cleanPerPage = max(5, min(100, $perPage));
        $totalPages = max(1, (int) ceil($total / $cleanPerPage));
        $cleanPage = max(1, min($totalPages, $page));
        $offset = ($cleanPage - 1) * $cleanPerPage;

        $sql = "SELECT * FROM security_logs WHERE {$where} ORDER BY id DESC LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $i => $val) {
            $stmt->bindValue($i + 1, $val);
        }
        $stmt->bindValue(count($params) + 1, $cleanPerPage, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $cleanPage,
            'per_page' => $cleanPerPage,
            'total_pages' => $totalPages,
        ];
    }

    public function toggleLock(int $targetUserId, int $actorId): array
    {
        if ($targetUserId === $actorId) {
            return ['ok' => false, 'message' => 'Không thể tự khóa tài khoản đang đăng nhập.'];
        }
        $this->db->beginTransaction();
        try {
            $admins = $this->db->query(
                "SELECT id, lock_until FROM users WHERE role = 'admin' ORDER BY id" . $this->forUpdateSuffix()
            )->fetchAll();
            $now = date('Y-m-d H:i:s');
            $activeAdminIds = [];
            foreach ($admins as $admin) {
                if (!$admin['lock_until'] || $admin['lock_until'] <= $now) {
                    $activeAdminIds[] = (int) $admin['id'];
                }
            }
            if (!in_array($actorId, $activeAdminIds, true)) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Tài khoản thao tác không còn quyền quản trị.'];
            }
            $stmt = $this->db->prepare('SELECT email, role, lock_until FROM users WHERE id = ?' . $this->forUpdateSuffix());
            $stmt->execute([$targetUserId]);
            $target = $stmt->fetch();
            if (!$target) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không tìm thấy tài khoản.'];
            }
            $email = (string) $target['email'];
            if ($target['lock_until'] && $target['lock_until'] > $now) {
                $this->db->prepare('UPDATE users SET failed_attempts = 0, lock_until = NULL WHERE id = ?')->execute([$targetUserId]);
                $this->logSecurity($actorId, $email, 'admin_unlock', 'Mở khóa tài khoản ' . $email);
                $this->db->commit();
                return ['ok' => true, 'locked' => false, 'message' => 'Đã mở khóa tài khoản thành công.'];
            }
            if ($target['role'] === 'admin' && count($activeAdminIds) <= 1) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Không thể khóa Quản trị viên cuối cùng còn hoạt động trên hệ thống.'];
            }
            $lockUntil = date('Y-m-d H:i:s', time() + 86400 * 30);
            $this->db->prepare('UPDATE users SET lock_until = ?, token_version = token_version + 1 WHERE id = ?')->execute([$lockUntil, $targetUserId]);
            $this->logSecurity($actorId, $email, 'admin_lock', 'Khóa tài khoản ' . $email . ' đến ' . date('d/m/Y H:i', strtotime($lockUntil)));
            $this->db->commit();
            return ['ok' => true, 'locked' => true, 'lock_until' => $lockUntil, 'message' => 'Đã khóa tài khoản trong 30 ngày và đăng xuất mọi phiên hoạt động.'];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function createPrivilegedAccount(string $fullName, string $email, string $phone, string $password, string $role, ?int $actorId = null): array
    {
        $cleanEmail = strtolower(trim($email));
        $cleanPhone = $this->normalizePhone($phone);
        $dbPhone = $cleanPhone !== '' ? $cleanPhone : null;

        if ($this->findByEmail($cleanEmail)) {
            return ['ok' => false, 'message' => 'Email này đã tồn tại trên hệ thống.'];
        }
        if ($dbPhone !== null) {
            if (!preg_match('/^(0[35789])[0-9]{8}$/', $dbPhone)) {
                return ['ok' => false, 'message' => 'Số điện thoại không đúng định dạng Việt Nam (10 chữ số).'];
            }
            $pCheck = $this->db->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
            $pCheck->execute([$dbPhone]);
            if ($pCheck->fetch()) {
                return ['ok' => false, 'message' => 'Số điện thoại này đã tồn tại trên hệ thống.'];
            }
        }
        if (!in_array($role, ['staff', 'admin'], true)) {
            return ['ok' => false, 'message' => 'Vai trò chỉ có thể là Staff hoặc Admin.'];
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, is_super_admin, token_version) VALUES (?, ?, ?, ?, ?, 0, 1)'
        );
        $stmt->execute([trim($fullName), $cleanEmail, $dbPhone, $hash, $role]);
        $id = (int) $this->db->lastInsertId();
        $roleLabel = $role === 'admin' ? 'Quản trị viên' : 'Nhân viên';
        $this->logSecurity($actorId ?: $id, $cleanEmail, 'create_privileged', "Quản trị viên đã tạo tài khoản {$roleLabel}: {$cleanEmail}");
        return ['ok' => true, 'message' => "Đã tạo tài khoản {$roleLabel} thành công!"];
    }
}
