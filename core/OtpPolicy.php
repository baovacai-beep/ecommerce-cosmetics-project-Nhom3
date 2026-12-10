<?php
declare(strict_types=1);

final class OtpPolicy
{
    public const REGISTER_TTL_SECONDS = 300;
    public const FORGOT_PASSWORD_TTL_SECONDS = 600;

    public static function ttlSeconds(string $purpose): int
    {
        return $purpose === 'register'
            ? self::REGISTER_TTL_SECONDS
            : self::FORGOT_PASSWORD_TTL_SECONDS;
    }
}
