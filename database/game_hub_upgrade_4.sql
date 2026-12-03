-- ============================================================
-- TNZ Play upgrade 4: players, credits, rewards and conversions
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1, 2 and 3.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `api_clients`
  ADD COLUMN `identifier_label` varchar(60) NOT NULL DEFAULT 'Mobile number',
  ADD COLUMN `identifier_pattern` varchar(150) DEFAULT NULL,
  ADD COLUMN `app_url` varchar(255) DEFAULT NULL,
  ADD COLUMN `otp_send_url` varchar(255) DEFAULT NULL,
  ADD COLUMN `otp_verify_url` varchar(255) DEFAULT NULL,
  ADD COLUMN `credit_url` varchar(255) DEFAULT NULL,
  ADD COLUMN `app_secret` varchar(80) DEFAULT NULL,
  ADD COLUMN `handoff_enabled` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `login_enabled` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `convert_enabled` tinyint(1) NOT NULL DEFAULT 0,
  ADD COLUMN `coin_name` varchar(40) NOT NULL DEFAULT 'coins',
  ADD COLUMN `rate_credits` int unsigned NOT NULL DEFAULT 100,
  ADD COLUMN `rate_coins` int unsigned NOT NULL DEFAULT 10,
  ADD COLUMN `min_credits` int unsigned NOT NULL DEFAULT 100,
  ADD COLUMN `max_credits_day` int unsigned DEFAULT NULL,
  ADD COLUMN `otp_on_convert` tinyint(1) NOT NULL DEFAULT 1;

ALTER TABLE `games`
  ADD COLUMN `earning_enabled` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN `min_seconds` int unsigned DEFAULT NULL,
  ADD COLUMN `lower_is_better` tinyint(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `players` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `credits` bigint unsigned NOT NULL DEFAULT 0,
  `lifetime_earned` bigint unsigned NOT NULL DEFAULT 0,
  `lifetime_converted` bigint unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `last_active_on` date DEFAULT NULL,
  `streak_days` int unsigned NOT NULL DEFAULT 0,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `players_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `player_identities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint unsigned NOT NULL,
  `api_client_id` bigint unsigned NOT NULL,
  `identifier` varchar(150) NOT NULL,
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
  KEY `reward_rules_game_id_foreign` (`game_id`),
  CONSTRAINT `reward_rules_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reward_claims` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `player_id` bigint unsigned NOT NULL,
  `reward_rule_id` bigint unsigned NOT NULL,
  `period` varchar(40) NOT NULL,
  `credits` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reward_claims_player_id_reward_rule_id_period_unique` (`player_id`,`reward_rule_id`,`period`),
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

INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2026_12_03_000007_create_players_and_economy', 5),
('2026_12_03_000008_add_default_rewards', 5);
