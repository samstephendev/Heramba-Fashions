-- =============================================================================
-- Update: footer "Stay in the Loop" signup takes a mobile number, not an email
-- =============================================================================
-- 1. Adds subscribers.phone (unique).
-- 2. Lets subscribers.email be empty. Older email signups are kept.
-- The site makes both changes by itself the first time someone signs up, so
-- running this is optional. Step 1 fails with "Duplicate column name" if the
-- column is already there, which is harmless: then run step 2 on its own.
-- =============================================================================
ALTER TABLE `subscribers`
  ADD COLUMN `phone` VARCHAR(20) NULL DEFAULT NULL AFTER `email`,
  ADD UNIQUE KEY `uq_subscribers_phone` (`phone`);

ALTER TABLE `subscribers`
  MODIFY `email` VARCHAR(255) NULL DEFAULT NULL;
