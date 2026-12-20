-- =============================================================================
-- Update: 0-3 day dispatch, customization removed
-- =============================================================================
-- 1. Changes the live announcement bar text (it is stored in the database, so
--    the code change alone does not update it). You can also edit it yourself
--    in Admin > Settings.
-- 2. Removes the unused "customization_days" setting.
-- Old orders keep their customization_notes / is_customized values; the site
-- no longer reads or writes them. Safe to run more than once. Run it once on
-- the live database (e.g. in DBeaver).
-- =============================================================================
UPDATE `settings`
   SET `setting_value` = 'No COD | Ready to Ship in 0-3 Days'
 WHERE `setting_key` = 'announcement_bar_right';

DELETE FROM `settings` WHERE `setting_key` = 'customization_days';
