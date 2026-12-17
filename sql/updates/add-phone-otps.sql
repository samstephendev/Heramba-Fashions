-- =============================================================================
-- Update: mobile number (OTP) login
-- =============================================================================
-- Holds the one-time login codes sent by SMS. The site also creates this table
-- by itself the first time a code is requested, so running this is optional.
-- Safe to run more than once.
-- =============================================================================
CREATE TABLE IF NOT EXISTS `phone_otps` (
  `id`         BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `phone`      CHAR(10)         NOT NULL,
  `code_hash`  VARCHAR(255)     NOT NULL,
  `attempts`   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `ip`         VARCHAR(45)      NOT NULL DEFAULT '',
  `expires_at` DATETIME         NOT NULL,
  `used_at`    DATETIME             NULL DEFAULT NULL,
  `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_phone_otps_phone` (`phone`, `created_at`),
  KEY `idx_phone_otps_ip` (`ip`, `created_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='One-time codes for mobile number login';
