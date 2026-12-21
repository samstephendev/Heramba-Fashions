<?php
/**
 * ContactModel — Heramba Fashion
 * =================================
 * Handles newsletter subscriptions and contact inquiries.
 */

declare(strict_types=1);

class ContactModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = db();
    }

    private static bool $subscriberPhoneChecked = false;

    /**
     * Subscribe a mobile number to offers and new-arrival updates.
     * Accepts a 10-digit Indian mobile number, with or without +91.
     */
    public function subscribe(string $phone): array
    {
        $mobile = preg_replace('/\D/', '', $phone) ?? '';
        if (strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
            $mobile = substr($mobile, 2);
        } elseif (strlen($mobile) === 11 && str_starts_with($mobile, '0')) {
            $mobile = substr($mobile, 1);
        }
        if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
            return ['ok' => false, 'error' => 'Please enter a valid 10-digit mobile number.'];
        }

        try {
            $this->ensureSubscriberPhoneColumn();
            $stmt = $this->db->prepare(
                'INSERT INTO subscribers (phone, created_at)
                 VALUES (:phone, NOW())
                 ON DUPLICATE KEY UPDATE id = id'
            );
            $stmt->execute([':phone' => $mobile]);
            return ['ok' => true, 'message' => 'Thanks for joining! Offers are on the way.'];
        } catch (PDOException $e) {
            error_log('[ContactModel] subscribe error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Unable to save subscription. Please try again.'];
        }
    }

    /**
     * One-time database update, done by the site itself (same as
     * sql/updates/add-subscriber-phone.sql):
     *   - add subscribers.phone (unique)
     *   - allow subscribers.email to be empty (signup now takes a phone number)
     */
    private function ensureSubscriberPhoneColumn(): void
    {
        if (self::$subscriberPhoneChecked) {
            return;
        }
        $stmt = $this->db->query(
            "SELECT COLUMN_NAME, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscribers'
               AND COLUMN_NAME IN ('phone', 'email')"
        );
        $cols = [];
        foreach ($stmt->fetchAll() as $c) {
            $cols[$c['COLUMN_NAME']] = $c['IS_NULLABLE'];
        }
        if (!isset($cols['phone'])) {
            $this->db->exec(
                "ALTER TABLE `subscribers`
                   ADD COLUMN `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `email`,
                   ADD UNIQUE KEY `uq_subscribers_phone` (`phone`)"
            );
        }
        if (($cols['email'] ?? 'YES') === 'NO') {
            $this->db->exec("ALTER TABLE `subscribers` MODIFY `email` VARCHAR(255) NULL DEFAULT NULL");
        }
        self::$subscriberPhoneChecked = true;
    }

    /**
     * Submit an inquiry via Contact Us form.
     */
    public function sendMessage(string $name, string $email, ?string $phone, ?string $subject, string $message): array
    {
        $cleanName    = Sanitize::string($name, 120);
        $cleanEmail   = Sanitize::email($email);
        $cleanPhone   = Sanitize::phone($phone ?? '');
        $cleanSubject = Sanitize::string($subject ?? 'General Inquiry', 200);
        $cleanMessage = Sanitize::string($message, 3000);

        if (empty($cleanName) || !$cleanEmail || empty($cleanMessage)) {
            return ['ok' => false, 'error' => 'Please fill in all required fields with valid details.'];
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO messages (name, email, phone, subject, message, is_read, created_at)
                 VALUES (:name, :email, :phone, :subject, :msg, 0, NOW())'
            );
            $stmt->execute([
                ':name'    => $cleanName,
                ':email'   => $cleanEmail,
                ':phone'   => $cleanPhone,
                ':subject' => $cleanSubject,
                ':msg'     => $cleanMessage,
            ]);
            return ['ok' => true, 'message' => 'Thank you! Your message has been received. Our team will get back to you shortly.'];
        } catch (PDOException $e) {
            error_log('[ContactModel] sendMessage error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Unable to send your message right now. Please message us on WhatsApp for immediate help!'];
        }
    }
}
