-- ---------------------------------------------------------------------------
-- Rides: free trial, rider-set pricing, and rider offers.
--
-- Three changes, all additive. Nothing existing is dropped or renamed, and
-- every new column has a default, so the running code keeps working until
-- the new code is deployed on top.
--
--   1. Riders get three free trips before they must buy a package, and a
--      counter to spend them from.
--   2. Riders carry their own base fare and per-km rate, used to price the
--      offers they send.
--   3. ride_offers holds what a rider has offered to carry a passenger for.
--      The passenger picks one; the fare on the trip becomes that offer's.
--
-- Safe to run twice: every statement is guarded.
-- ---------------------------------------------------------------------------

-- --------------------------------------------------------------- 1. riders

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'riders'
        AND COLUMN_NAME = 'free_rides_used') = 0,
    'ALTER TABLE `riders`
       ADD COLUMN `free_rides_used` INT NOT NULL DEFAULT 0 AFTER `total_trips`',
    'SELECT ''riders.free_rides_used already present''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'riders'
        AND COLUMN_NAME = 'base_fare') = 0,
    'ALTER TABLE `riders`
       ADD COLUMN `base_fare` DECIMAL(12,2) NULL DEFAULT NULL AFTER `free_rides_used`,
       ADD COLUMN `per_km`    DECIMAL(12,2) NULL DEFAULT NULL AFTER `base_fare`,
       ADD COLUMN `pricing_set_at` TIMESTAMP NULL DEFAULT NULL AFTER `per_km`',
    'SELECT ''riders pricing columns already present''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Riders already carrying passengers have had their free trips: the trial is
-- for somebody starting out, not a refund to everyone already working.
UPDATE `riders` SET `free_rides_used` = LEAST(`total_trips`, 3)
 WHERE `free_rides_used` = 0 AND `total_trips` > 0;

-- ----------------------------------------------------------------- 2. rides

SET @sql := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rides'
        AND COLUMN_NAME = 'estimate_fare') = 0,
    'ALTER TABLE `rides`
       ADD COLUMN `estimate_fare` DECIMAL(12,2) NULL DEFAULT NULL AFTER `fare`,
       ADD COLUMN `accepted_offer_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `estimate_fare`',
    'SELECT ''rides offer columns already present''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Trips booked before offers existed were charged the estimate, so the two
-- figures are the same for them. Without this, old trips would read as
-- though no estimate was ever held.
UPDATE `rides` SET `estimate_fare` = `fare` WHERE `estimate_fare` IS NULL;

-- --------------------------------------------------------- 3. ride_offers

CREATE TABLE IF NOT EXISTS `ride_offers` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ride_id`    BIGINT UNSIGNED NOT NULL,
  `rider_id`   BIGINT UNSIGNED NOT NULL,
  `fare`       DECIMAL(12,2) NOT NULL,
  `note`       VARCHAR(255) NULL DEFAULT NULL,
  -- 0 pending, 1 accepted, 2 declined, 3 withdrawn, 4 expired
  `status`     TINYINT(1) NOT NULL DEFAULT 0,
  `eta_min`    INT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  -- One offer per rider per trip: a rider changes their price by editing
  -- the offer they already sent, so the passenger sees one figure each.
  UNIQUE KEY `ride_offers_ride_rider_unique` (`ride_id`, `rider_id`),
  KEY `ride_offers_ride_status_idx` (`ride_id`, `status`),
  KEY `ride_offers_rider_status_idx` (`rider_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------- 4. settings
-- Defaults only. An admin changing these later is not overwritten, because
-- each row is inserted only when the option is missing.

INSERT INTO `static_options` (`option_name`, `option_value`, `created_at`, `updated_at`)
SELECT * FROM (SELECT 'ride_free_trial_rides' AS n, '3' AS v, NOW() AS c, NOW() AS u) AS d
WHERE NOT EXISTS (SELECT 1 FROM `static_options` WHERE `option_name` = 'ride_free_trial_rides');

INSERT INTO `static_options` (`option_name`, `option_value`, `created_at`, `updated_at`)
SELECT * FROM (SELECT 'ride_rider_pricing_enabled' AS n, '1' AS v, NOW() AS c, NOW() AS u) AS d
WHERE NOT EXISTS (SELECT 1 FROM `static_options` WHERE `option_name` = 'ride_rider_pricing_enabled');

-- How far an offer may stray from the platform estimate, as a multiplier.
-- Stops a rider offering to carry somebody for one shilling, or for ten
-- times the going rate when nobody else is around.
INSERT INTO `static_options` (`option_name`, `option_value`, `created_at`, `updated_at`)
SELECT * FROM (SELECT 'ride_offer_min_multiplier' AS n, '0.60' AS v, NOW() AS c, NOW() AS u) AS d
WHERE NOT EXISTS (SELECT 1 FROM `static_options` WHERE `option_name` = 'ride_offer_min_multiplier');

INSERT INTO `static_options` (`option_name`, `option_value`, `created_at`, `updated_at`)
SELECT * FROM (SELECT 'ride_offer_max_multiplier' AS n, '1.60' AS v, NOW() AS c, NOW() AS u) AS d
WHERE NOT EXISTS (SELECT 1 FROM `static_options` WHERE `option_name` = 'ride_offer_max_multiplier');

-- ------------------------------------------------------------------ report

SELECT 'riders'             AS table_name, COUNT(*) AS rows_now FROM `riders`
UNION ALL SELECT 'rides',       COUNT(*) FROM `rides`
UNION ALL SELECT 'ride_offers', COUNT(*) FROM `ride_offers`
UNION ALL SELECT 'new options', COUNT(*) FROM `static_options`
  WHERE `option_name` IN ('ride_free_trial_rides','ride_rider_pricing_enabled',
                          'ride_offer_min_multiplier','ride_offer_max_multiplier');
