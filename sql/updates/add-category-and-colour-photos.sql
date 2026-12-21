-- =============================================================================
-- Update: Co-ord Sets category + colour-tagged product photos
-- =============================================================================
-- 1. Adds "Co-ord Sets" under Girls Wear, and a "Unisex Kids" section with
--    "Sweatshirt & Jogger Sets". Unisex products are listed under both Girls
--    Wear and Boys Wear in the shop. Rows that already exist are skipped.
-- 2. Adds a `color` column to product_images, so each gallery photo can be
--    linked to the colour it shows (Admin › Products › edit › Gallery).
--    The product page then switches photo when a shopper picks that colour.
-- Run it once on the live database (e.g. in DBeaver). Running it a second
-- time only reports that the column already exists; nothing is changed.
-- =============================================================================

INSERT IGNORE INTO `categories` (`parent_id`, `name`, `slug`, `sort_order`)
SELECT `id`, 'Co-ord Sets', 'girls-coord-sets', 6
  FROM `categories`
 WHERE `slug` = 'girls-wear'
 LIMIT 1;

INSERT IGNORE INTO `categories` (`name`, `slug`, `sort_order`)
VALUES ('Unisex Kids', 'unisex-wear', 5);

INSERT IGNORE INTO `categories` (`parent_id`, `name`, `slug`, `sort_order`)
SELECT `id`, 'Sweatshirt & Jogger Sets', 'unisex-sweatshirt-sets', 1
  FROM `categories`
 WHERE `slug` = 'unisex-wear'
 LIMIT 1;

ALTER TABLE `product_images`
  ADD COLUMN `color` VARCHAR(60) NULL DEFAULT NULL
  COMMENT 'Variant colour this photo shows (matches product_variants.color)'
  AFTER `alt_text`;
