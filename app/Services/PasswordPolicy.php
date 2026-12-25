<?php

namespace App\Services;

/** The single rule for new passwords, for company users and platform administrators. */
class PasswordPolicy
{
    public const MIN_LENGTH = 12;

    /** Bcrypt ignores everything after this many bytes. */
    public const MAX_BYTES = 72;

    public static function accepts(mixed $password): bool
    {
        return is_string($password) &&
            mb_strlen($password) >= self::MIN_LENGTH &&
            strlen($password) <= self::MAX_BYTES;
    }
}
