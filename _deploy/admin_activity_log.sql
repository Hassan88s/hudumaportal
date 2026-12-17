-- ============================================================================
--  Admin activity log — so a Super Admin can see what the other admins do.
--  Run this BEFORE uploading the PHP, otherwise every admin request tries to
--  write to a table that is not there yet.
--
--  Rows are a snapshot, not a join: admin_name / admin_email / admin_roles are
--  copied in at write time. An admin who is later renamed or deleted must not
--  change or erase what the log already says about them. admin_id is kept for
--  filtering but carries no foreign key, for the same reason.
--
--  `properties` holds the request payload with passwords, tokens and card
--  fields stripped out before it ever reaches the database. See
--  app/Services/AdminActivityLogger.php — REDACT_KEYS.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

  `admin_id`     BIGINT UNSIGNED NULL DEFAULT NULL,
  `admin_name`   VARCHAR(191) NULL DEFAULT NULL,
  `admin_email`  VARCHAR(191) NULL DEFAULT NULL,
  `admin_roles`  VARCHAR(191) NULL DEFAULT NULL,

  -- login | logout | login_failed | otp_failed | create | update | delete | action
  `event`        VARCHAR(32)  NOT NULL,
  `description`  VARCHAR(255) NULL DEFAULT NULL,

  `route_name`   VARCHAR(191) NULL DEFAULT NULL,
  `method`       VARCHAR(10)  NULL DEFAULT NULL,
  `url`          VARCHAR(512) NULL DEFAULT NULL,

  `ip`           VARCHAR(45)  NULL DEFAULT NULL,
  `user_agent`   VARCHAR(255) NULL DEFAULT NULL,

  `properties`   LONGTEXT NULL DEFAULT NULL,

  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`id`),
  KEY `aal_admin_id_idx`   (`admin_id`),
  KEY `aal_event_idx`      (`event`),
  KEY `aal_created_at_idx` (`created_at`),
  KEY `aal_route_name_idx` (`route_name`),
  -- The log screen's default view is "newest first, for one admin".
  KEY `aal_admin_created_idx` (`admin_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
