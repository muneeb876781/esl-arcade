-- ============================================================
-- Game Hub — PRODUCTION database schema
-- Laravel 10 · MySQL 8.0+ / MariaDB 10.6+ · utf8mb4
--
-- Safe to import into a new, empty database:
--   * no DROP TABLE  (running it again never deletes data)
--   * no sample API key, no default admin password
--   * fills the `migrations` table, so `php artisan migrate`
--     afterwards only runs future migrations
--
-- HOW TO USE
--   1. Create the database (or use the one your host created):
--        CREATE DATABASE game_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   2. Import this file INTO that database:
--        mysql -u USER -p game_hub < game_hub_production.sql
--      (phpMyAdmin: select the database first, then Import)
--   3. Create the admin login (pick ONE):
--        a) php artisan db:seed --force
--           uses ADMIN_EMAIL and ADMIN_PASSWORD from .env
--        b) or run the INSERT at the bottom of this file after
--           replacing the email and the password hash
--   4. Log in at /admin and create API keys under "API keys".
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Laravel 10 default tables
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Game Hub tables
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `games` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text,
  `category` varchar(50) DEFAULT NULL,
  `orientation` enum('portrait','landscape') NOT NULL DEFAULT 'portrait',
  `thumbnail` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `current_version` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int NOT NULL DEFAULT 0,
  `plays_count` bigint unsigned NOT NULL DEFAULT 0,
  `likes_count` bigint unsigned NOT NULL DEFAULT 0,
  `earning_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `min_seconds` int unsigned DEFAULT NULL,
  `lower_is_better` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `games_slug_unique` (`slug`),
  KEY `games_category_index` (`category`),
  KEY `games_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `game_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `engine` varchar(20) NOT NULL DEFAULT 'html5',
  `compression` varchar(20) DEFAULT NULL,
  `upload_path` varchar(255) NOT NULL,
  `single_file` tinyint(1) NOT NULL DEFAULT 0,
  `has_bridge_calls` tinyint(1) NOT NULL DEFAULT 0,
  `file_count` int unsigned NOT NULL DEFAULT 0,
  `size_bytes` bigint unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_versions_game_id_version_unique` (`game_id`,`version`),
  KEY `game_versions_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `game_versions_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_versions_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_clients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` varchar(16) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `api_key` varchar(64) NOT NULL,
  `allowed_origins` text,
  `all_games` tinyint(1) NOT NULL DEFAULT 1,
  `api_fields` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `identifier_label` varchar(60) NOT NULL DEFAULT 'Mobile number',
  `identifier_type` varchar(10) NOT NULL DEFAULT 'msisdn',
  `identifier_pattern` varchar(150) DEFAULT NULL,
  `app_url` varchar(255) DEFAULT NULL,
  `signup_url` varchar(500) DEFAULT NULL,
  `otp_send_url` varchar(255) DEFAULT NULL,
  `otp_verify_url` varchar(255) DEFAULT NULL,
  `credit_url` varchar(255) DEFAULT NULL,
  `app_secret` varchar(80) DEFAULT NULL,
  `handoff_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `login_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `convert_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `coin_name` varchar(40) NOT NULL DEFAULT 'coins',
  `rate_credits` int unsigned NOT NULL DEFAULT 100,
  `rate_coins` int unsigned NOT NULL DEFAULT 10,
  `min_credits` int unsigned NOT NULL DEFAULT 100,
  `max_credits_day` int unsigned DEFAULT NULL,
  `otp_on_convert` tinyint(1) NOT NULL DEFAULT 1,
  `session_only` tinyint(1) NOT NULL DEFAULT 1,
  `guest_mode` varchar(10) NOT NULL DEFAULT 'free',
  `guest_minutes` smallint unsigned NOT NULL DEFAULT 5,
  `etx_web_key` varchar(100) DEFAULT NULL,
  `etx_server_key` text DEFAULT NULL,
  `arcade_name` varchar(60) DEFAULT NULL,
  `arcade_host` varchar(150) DEFAULT NULL,
  `arcade_logo` varchar(255) DEFAULT NULL,
  `theme_mode` varchar(10) NOT NULL DEFAULT 'light',
  `theme_accent` varchar(7) DEFAULT NULL,
  `theme_on_accent` varchar(7) DEFAULT NULL,
  `theme_highlight` varchar(7) DEFAULT NULL,
  `theme_bg` varchar(7) DEFAULT NULL,
  `theme_card` varchar(7) DEFAULT NULL,
  `theme_header` varchar(7) DEFAULT NULL,
  `theme_header_text` varchar(7) DEFAULT NULL,
  `theme_font` varchar(40) DEFAULT NULL,
  `theme_caps` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_clients_public_id_unique` (`public_id`),
  UNIQUE KEY `api_clients_arcade_host_unique` (`arcade_host`),
  UNIQUE KEY `api_clients_api_key_unique` (`api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `game_likes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint unsigned NOT NULL,
  `visitor_id` varchar(120) NOT NULL,
  `api_client_id` bigint unsigned DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_likes_game_id_visitor_id_unique` (`game_id`,`visitor_id`),
  KEY `game_likes_api_client_id_foreign` (`api_client_id`),
  CONSTRAINT `game_likes_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_likes_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `game_play_stats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `api_client_id` bigint unsigned NOT NULL DEFAULT 0,
  `plays` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_play_stats_game_date_client_unique` (`game_id`,`date`,`api_client_id`),
  KEY `game_play_stats_date_index` (`date`),
  KEY `game_play_stats_api_client_id_index` (`api_client_id`),
  CONSTRAINT `game_play_stats_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `api_client_game` (
  `api_client_id` bigint unsigned NOT NULL,
  `game_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`api_client_id`,`game_id`),
  KEY `api_client_game_game_id_foreign` (`game_id`),
  CONSTRAINT `api_client_game_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `api_client_game_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Migrations log (tells Laravel these tables already exist)
-- ------------------------------------------------------------

-- ------------------------------------------------------------
-- Players, credits and conversions
-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `players` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` varchar(16) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `players_public_id_unique` (`public_id`),
  UNIQUE KEY `players_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `player_wallets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint unsigned NOT NULL,
  `app_id` bigint unsigned NOT NULL DEFAULT 0,
  `credits` bigint unsigned NOT NULL DEFAULT 0,
  `lifetime_earned` bigint unsigned NOT NULL DEFAULT 0,
  `lifetime_converted` bigint unsigned NOT NULL DEFAULT 0,
  `last_active_on` date DEFAULT NULL,
  `streak_days` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `player_wallets_player_id_app_id_unique` (`player_id`,`app_id`),
  KEY `player_wallets_app_id_credits_index` (`app_id`,`credits`),
  CONSTRAINT `player_wallets_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `player_identities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint unsigned NOT NULL,
  `api_client_id` bigint unsigned NOT NULL,
  `identifier` varchar(150) NOT NULL,
  `return_url` varchar(500) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `player_identities_api_client_id_identifier_unique` (`api_client_id`,`identifier`),
  UNIQUE KEY `player_identities_player_id_api_client_id_unique` (`player_id`,`api_client_id`),
  CONSTRAINT `player_identities_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `player_identities_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `credit_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint unsigned NOT NULL,
  `app_id` bigint unsigned NOT NULL DEFAULT 0,
  `type` varchar(20) NOT NULL,
  `amount` bigint NOT NULL,
  `balance_after` bigint unsigned NOT NULL,
  `reward_rule_id` bigint unsigned DEFAULT NULL,
  `play_session_id` bigint unsigned DEFAULT NULL,
  `conversion_id` bigint unsigned DEFAULT NULL,
  `admin_id` bigint unsigned DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `credit_transactions_player_id_created_at_index` (`player_id`,`created_at`),
  KEY `credit_transactions_type_created_at_index` (`type`,`created_at`),
  KEY `credit_transactions_player_id_app_id_created_at_index` (`player_id`,`app_id`,`created_at`),
  CONSTRAINT `credit_transactions_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `play_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `token` varchar(40) NOT NULL,
  `game_id` bigint unsigned NOT NULL,
  `player_id` bigint unsigned DEFAULT NULL,
  `visitor` varchar(64) DEFAULT NULL,
  `api_client_id` bigint unsigned DEFAULT NULL,
  `active_seconds` int unsigned NOT NULL DEFAULT 0,
  `score` bigint DEFAULT NULL,
  `credits` int unsigned NOT NULL DEFAULT 0,
  `preview_credits` int unsigned NOT NULL DEFAULT 0,
  `counted` tinyint(1) NOT NULL DEFAULT 0,
  `flag` varchar(100) DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `last_beat_at` timestamp NULL DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `play_sessions_token_unique` (`token`),
  KEY `play_sessions_player_id_started_at_index` (`player_id`,`started_at`),
  KEY `play_sessions_visitor_started_at_index` (`visitor`,`started_at`),
  KEY `play_sessions_game_id_ended_at_index` (`game_id`,`ended_at`),
  CONSTRAINT `play_sessions_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `play_sessions_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reward_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `public_id` varchar(16) DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `amount` int unsigned NOT NULL DEFAULT 0,
  `metric` varchar(30) DEFAULT NULL,
  `target` int unsigned DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `every_minutes` int unsigned DEFAULT NULL,
  `multiplier` decimal(5,2) DEFAULT NULL,
  `game_id` bigint unsigned DEFAULT NULL,
  `daily_cap` int unsigned DEFAULT NULL,
  `days` varchar(20) DEFAULT NULL,
  `time_from` time DEFAULT NULL,
  `time_to` time DEFAULT NULL,
  `audience` varchar(20) NOT NULL DEFAULT 'all',
  `audience_client_id` bigint unsigned DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reward_rules_public_id_unique` (`public_id`),
  KEY `reward_rules_game_id_foreign` (`game_id`),
  CONSTRAINT `reward_rules_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reward_claims` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint unsigned NOT NULL,
  `app_id` bigint unsigned NOT NULL DEFAULT 0,
  `reward_rule_id` bigint unsigned NOT NULL,
  `period` varchar(40) NOT NULL,
  `credits` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reward_claims_wallet_unique` (`player_id`,`app_id`,`reward_rule_id`,`period`),
  KEY `reward_claims_reward_rule_id_foreign` (`reward_rule_id`),
  CONSTRAINT `reward_claims_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reward_claims_reward_rule_id_foreign` FOREIGN KEY (`reward_rule_id`) REFERENCES `reward_rules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `otp_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `token` varchar(40) NOT NULL,
  `api_client_id` bigint unsigned NOT NULL,
  `player_id` bigint unsigned DEFAULT NULL,
  `identifier` varchar(150) NOT NULL,
  `purpose` varchar(20) NOT NULL,
  `app_request_id` varchar(100) DEFAULT NULL,
  `payload` text,
  `attempts` tinyint unsigned NOT NULL DEFAULT 0,
  `expires_at` timestamp NULL DEFAULT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `otp_requests_token_unique` (`token`),
  KEY `otp_requests_api_client_id_foreign` (`api_client_id`),
  KEY `otp_requests_player_id_foreign` (`player_id`),
  CONSTRAINT `otp_requests_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `otp_requests_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `conversions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint unsigned NOT NULL,
  `api_client_id` bigint unsigned NOT NULL,
  `wallet_app_id` bigint unsigned NOT NULL DEFAULT 0,
  `identifier` varchar(150) NOT NULL,
  `credits` bigint unsigned NOT NULL,
  `coins` bigint unsigned NOT NULL,
  `rate_credits` int unsigned NOT NULL,
  `rate_coins` int unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `attempts` tinyint unsigned NOT NULL DEFAULT 0,
  `response` text,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `conversions_api_client_id_foreign` (`api_client_id`),
  KEY `conversions_status_created_at_index` (`status`,`created_at`),
  KEY `conversions_player_id_created_at_index` (`player_id`,`created_at`),
  CONSTRAINT `conversions_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversions_player_id_foreign` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `economy_settings` (
  `key` varchar(50) NOT NULL,
  `value` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- starter rewards, only into an empty table (change them in Admin > Economy)
INSERT INTO `reward_rules` (`type`, `name`, `description`, `amount`, `metric`, `target`, `every_minutes`, `daily_cap`, `audience`, `is_active`, `sort_order`, `created_at`, `updated_at`)
SELECT * FROM (
SELECT 'signup' AS `type`, 'Welcome bonus' AS `name`, 'For creating your account' AS `description`, 50 AS `amount`, NULL AS `metric`, NULL AS `target`, NULL AS `every_minutes`, NULL AS `daily_cap`, 'all' AS `audience`, 1 AS `is_active`, 0 AS `sort_order`, NOW() AS `created_at`, NOW() AS `updated_at`
UNION ALL SELECT 'link_app', 'App linked', 'For linking an app account', 20, NULL, NULL, NULL, NULL, 'all', 1, 1, NOW(), NOW()
UNION ALL SELECT 'daily_login', 'Daily visit', 'For your first visit today', 10, NULL, NULL, NULL, NULL, 'all', 1, 2, NOW(), NOW()
UNION ALL SELECT 'streak', 'Streak bonus', 'Grows each day you come back', 5, NULL, 7, NULL, NULL, 'all', 1, 3, NOW(), NOW()
UNION ALL SELECT 'play_time', 'Play time', '1 credit for every 2 minutes played', 1, NULL, NULL, 2, 60, 'all', 1, 4, NOW(), NOW()
UNION ALL SELECT 'match', 'Match finished', 'For each finished match', 3, NULL, NULL, NULL, 30, 'all', 1, 5, NOW(), NOW()
UNION ALL SELECT 'discovery', 'New game', 'First time you play a game', 10, NULL, NULL, NULL, 30, 'all', 1, 6, NOW(), NOW()
UNION ALL SELECT 'personal_best', 'New best', 'For beating your best score', 5, NULL, NULL, NULL, 25, 'all', 1, 7, NOW(), NOW()
UNION ALL SELECT 'daily_goal', 'Play 5 matches', 'Finish 5 matches today', 25, 'matches', 5, NULL, NULL, 'all', 1, 8, NOW(), NOW()
UNION ALL SELECT 'daily_goal', 'Play for 20 minutes', 'Play 20 minutes today', 20, 'minutes', 20, NULL, NULL, 'all', 1, 9, NOW(), NOW()
UNION ALL SELECT 'daily_goal', 'Try 3 different games', 'Play 3 different games today', 20, 'games', 3, NULL, NULL, 'all', 1, 10, NOW(), NOW()
UNION ALL SELECT 'milestone', '100 matches', 'Finish 100 matches in total', 200, 'matches', 100, NULL, NULL, 'all', 1, 11, NOW(), NOW()
) AS r WHERE NOT EXISTS (SELECT 1 FROM `reward_rules`);

-- ------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2014_10_12_000000_create_users_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2014_10_12_000000_create_users_table');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2014_10_12_100000_create_password_reset_tokens_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2014_10_12_100000_create_password_reset_tokens_table');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2019_08_19_000000_create_failed_jobs_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2019_08_19_000000_create_failed_jobs_table');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2019_12_14_000001_create_personal_access_tokens_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2019_12_14_000001_create_personal_access_tokens_table');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_30_000001_create_games_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_30_000001_create_games_table');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_30_000002_create_game_versions_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_30_000002_create_game_versions_table');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_30_000003_create_api_clients_table', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_30_000003_create_api_clients_table');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_30_000004_add_stats_and_access_rules', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_30_000004_add_stats_and_access_rules');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_30_000005_add_client_to_play_stats', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_30_000005_add_client_to_play_stats');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_01_000006_add_engine_to_game_versions', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_01_000006_add_engine_to_game_versions');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_03_000007_create_players_and_economy', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_03_000007_create_players_and_economy');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_03_000008_add_default_rewards', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_03_000008_add_default_rewards');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_04_000009_add_app_wallets_and_arcades', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_04_000009_add_app_wallets_and_arcades');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_04_000010_add_header_colours_to_api_clients', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_04_000010_add_header_colours_to_api_clients');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_04_000011_add_public_ids', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_04_000011_add_public_ids');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_04_000012_normalize_identifiers', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_04_000012_normalize_identifiers');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_04_000013_add_session_only_to_api_clients', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_04_000013_add_session_only_to_api_clients');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_04_000014_add_return_url_to_player_identities', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_04_000014_add_return_url_to_player_identities');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_07_000015_add_signup_and_guest_rules_to_api_clients', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_07_000015_add_signup_and_guest_rules_to_api_clients');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_07_000016_add_engagetrax_keys_to_api_clients', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_07_000016_add_engagetrax_keys_to_api_clients');
INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_12_09_000017_add_api_fields_to_api_clients', 1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_12_09_000017_add_api_fields_to_api_clients');

-- random public ids (used in URLs) for rows added above
UPDATE `players` SET `public_id` = LOWER(SUBSTRING(MD5(CONCAT(RAND(), `id`)), 1, 12)) WHERE `public_id` IS NULL;
UPDATE `api_clients` SET `public_id` = LOWER(SUBSTRING(MD5(CONCAT(RAND(), `id`)), 1, 12)) WHERE `public_id` IS NULL;
UPDATE `reward_rules` SET `public_id` = LOWER(SUBSTRING(MD5(CONCAT(RAND(), `id`)), 1, 12)) WHERE `public_id` IS NULL;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- OPTIONAL: admin login without artisan (step 3b)
--   1) make a password hash on any machine with PHP:
--        php -r "echo password_hash('YourStrongPassword', PASSWORD_BCRYPT), PHP_EOL;"
--   2) put your email + that hash below, remove the "-- " and run it
-- ------------------------------------------------------------
-- INSERT INTO `users` (`name`, `email`, `password`, `created_at`, `updated_at`)
-- VALUES ('Admin', 'you@yourcompany.pk', '$2y$12$PASTE_THE_HASH_HERE', NOW(), NOW());
