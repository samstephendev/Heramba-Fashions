-- =============================================================================
-- Update: phone number + PIN login (customers no longer need an email)
-- =============================================================================
-- 1. Adds users.pin_hash (the hashed 4-digit login PIN).
-- 2. Lets users.email be empty, because customers sign up with phone only.
-- The site makes both changes by itself the first time the login popup is
-- used, so running this is optional. Run it once on the live database
-- (e.g. in DBeaver). Step 1 fails with "Duplicate column name" if the column
-- is already there, which is harmless: then run step 2 on its own.
-- =============================================================================
ALTER TABLE `users`
  ADD COLUMN `pin_hash` VARCHAR(255) NULL DEFAULT NULL
  COMMENT 'Hashed 4-digit login PIN (phone + PIN login)'
  AFTER `password_hash`;

ALTER TABLE `users`
  MODIFY `email` VARCHAR(255) NULL DEFAULT NULL;
