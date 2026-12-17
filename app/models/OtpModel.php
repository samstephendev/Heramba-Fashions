<?php
/**
 * OtpModel — Heramba Fashion
 * ===========================
 * One-time login codes for mobile number sign-in.
 * Security contract:
 *   - Codes are 6 digits, stored only as password_hash() hashes
 *   - A code expires after OTP_TTL_SECONDS and allows OTP_MAX_TRIES guesses
 *   - Sending is throttled per number (cool-down + hourly cap) and per IP
 *   - Each new code replaces any earlier unused code for that number
 */

declare(strict_types=1);

class OtpModel
{
    public const OTP_TTL_SECONDS      = 300;  // 5 minutes
    public const OTP_MAX_TRIES        = 5;
    public const RESEND_AFTER_SECONDS = 30;
    public const MAX_PER_PHONE_HOUR   = 5;
    public const MAX_PER_IP_HOUR      = 15;

    private PDO $db;

    public function __construct()
    {
        $this->db = db();
        $this->ensureTable();
    }

    /**
     * Create a code for a number and return it, or an error if throttled.
     *
     * @return array{ok:bool, code?:string, error?:string, retry_after?:int}
     */
    public function issue(string $mobile10, string $ip): array
    {
        $ip = substr($ip, 0, 45);

        // Cool-down between sends to the same number
        $stmt = $this->db->prepare(
            'SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age
             FROM phone_otps WHERE phone = :p ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':p' => $mobile10]);
        $age = $stmt->fetchColumn();
        if ($age !== false && (int) $age < self::RESEND_AFTER_SECONDS) {
            $wait = self::RESEND_AFTER_SECONDS - (int) $age;
            return ['ok' => false, 'error' => "Please wait {$wait} seconds before asking for another code.", 'retry_after' => $wait];
        }

        // Hourly caps
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM phone_otps WHERE phone = :p AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
        );
        $stmt->execute([':p' => $mobile10]);
        if ((int) $stmt->fetchColumn() >= self::MAX_PER_PHONE_HOUR) {
            return ['ok' => false, 'error' => 'Too many codes sent to this number. Please try again in an hour, or use email login.'];
        }
        if ($ip !== '') {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM phone_otps WHERE ip = :ip AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
            );
            $stmt->execute([':ip' => $ip]);
            if ((int) $stmt->fetchColumn() >= self::MAX_PER_IP_HOUR) {
                return ['ok' => false, 'error' => 'Too many login codes requested from your network. Please try again later.'];
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Old unused codes for this number stop working
        $this->db->prepare('UPDATE phone_otps SET used_at = NOW() WHERE phone = :p AND used_at IS NULL')
            ->execute([':p' => $mobile10]);

        $this->db->prepare(
            'INSERT INTO phone_otps (phone, code_hash, ip, expires_at)
             VALUES (:p, :h, :ip, DATE_ADD(NOW(), INTERVAL ' . self::OTP_TTL_SECONDS . ' SECOND))'
        )->execute([
            ':p'  => $mobile10,
            ':h'  => password_hash($code, PASSWORD_DEFAULT),
            ':ip' => $ip,
        ]);

        return ['ok' => true, 'code' => $code];
    }

    /** Withdraw the newest code for a number (used when the SMS could not be sent). */
    public function cancelLatest(string $mobile10): void
    {
        $this->db->prepare(
            'DELETE FROM phone_otps WHERE phone = :p AND used_at IS NULL ORDER BY id DESC LIMIT 1'
        )->execute([':p' => $mobile10]);
    }

    /**
     * Check a code. A correct code is consumed and cannot be used again.
     *
     * @return array{ok:bool, error?:string}
     */
    public function verify(string $mobile10, string $code): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, code_hash, attempts, (expires_at > NOW()) AS live
             FROM phone_otps WHERE phone = :p AND used_at IS NULL
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':p' => $mobile10]);
        $row = $stmt->fetch();

        if (!$row || !(int) $row['live']) {
            return ['ok' => false, 'error' => 'This code has expired. Please ask for a new one.'];
        }
        if ((int) $row['attempts'] >= self::OTP_MAX_TRIES) {
            return ['ok' => false, 'error' => 'Too many wrong tries. Please ask for a new code.'];
        }

        $this->db->prepare('UPDATE phone_otps SET attempts = attempts + 1 WHERE id = :id')
            ->execute([':id' => $row['id']]);

        if (!password_verify($code, $row['code_hash'])) {
            $left = self::OTP_MAX_TRIES - ((int) $row['attempts'] + 1);
            return ['ok' => false, 'error' => $left > 0
                ? "That code isn't right. {$left} " . ($left === 1 ? 'try' : 'tries') . ' left.'
                : 'Too many wrong tries. Please ask for a new code.'];
        }

        $this->db->prepare('UPDATE phone_otps SET used_at = NOW() WHERE id = :id')
            ->execute([':id' => $row['id']]);
        return ['ok' => true];
    }

    private function ensureTable(): void
    {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS `phone_otps` (
              `id`         BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
              `phone`      CHAR(10)         NOT NULL,
              `code_hash`  VARCHAR(255)     NOT NULL,
              `attempts`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
              `ip`         VARCHAR(45)      NOT NULL DEFAULT \'\',
              `expires_at` DATETIME         NOT NULL,
              `used_at`    DATETIME             NULL DEFAULT NULL,
              `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_phone_otps_phone` (`phone`, `created_at`),
              KEY `idx_phone_otps_ip` (`ip`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;'
        );
    }
}
