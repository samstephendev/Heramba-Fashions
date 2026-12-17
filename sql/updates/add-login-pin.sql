-- =============================================================================
-- Update: phone number + PIN login
-- =============================================================================
-- Adds users.pin_hash (the hashed 4-digit login PIN). The site also adds this
-- column by itself the first time the login popup is used, so running this is
-- optional. Run it once on the live database (e.g. in DBeaver); it fails with
-- "Duplicate column name" if the column is already there, which is harmless.
-- =============================================================================
ALTER TABLE `users`
  ADD COLUMN `pin_hash` VARCHAR(255) NULL DEFAULT NULL
  COMMENT 'Hashed 4-digit login PIN (phone + PIN login)'
  AFTER `password_hash`;
