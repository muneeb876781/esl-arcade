-- ============================================================
-- TNZ Play upgrade 5: one wallet per app + each app's own arcade (look, games)
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-4.
-- (Or just run: php artisan migrate)
-- Existing balances move into each player's TNZ Play wallet (app_id 0).
-- ============================================================
USE `game_hub`;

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

INSERT INTO `player_wallets` (`player_id`, `app_id`, `credits`, `lifetime_earned`, `lifetime_converted`, `last_active_on`, `streak_days`, `created_at`, `updated_at`)
  SELECT `id`, 0, `credits`, `lifetime_earned`, `lifetime_converted`, `last_active_on`, `streak_days`, NOW(), NOW() FROM `players`;

ALTER TABLE `players`
  DROP COLUMN `credits`,
  DROP COLUMN `lifetime_earned`,
  DROP COLUMN `lifetime_converted`,
  DROP COLUMN `last_active_on`,
  DROP COLUMN `streak_days`;

ALTER TABLE `credit_transactions`
  ADD COLUMN `app_id` bigint unsigned NOT NULL DEFAULT 0 AFTER `player_id`,
  ADD KEY `credit_transactions_player_id_app_id_created_at_index` (`player_id`,`app_id`,`created_at`);

ALTER TABLE `reward_claims`
  ADD COLUMN `app_id` bigint unsigned NOT NULL DEFAULT 0 AFTER `player_id`,
  ADD UNIQUE KEY `reward_claims_wallet_unique` (`player_id`,`app_id`,`reward_rule_id`,`period`);
ALTER TABLE `reward_claims`
  DROP INDEX `reward_claims_player_id_reward_rule_id_period_unique`;

ALTER TABLE `conversions`
  ADD COLUMN `wallet_app_id` bigint unsigned NOT NULL DEFAULT 0 AFTER `api_client_id`;

ALTER TABLE `api_clients`
  ADD COLUMN `arcade_name` varchar(60) DEFAULT NULL,
  ADD COLUMN `arcade_host` varchar(150) DEFAULT NULL,
  ADD COLUMN `arcade_logo` varchar(255) DEFAULT NULL,
  ADD COLUMN `theme_mode` varchar(10) NOT NULL DEFAULT 'light',
  ADD COLUMN `theme_accent` varchar(7) DEFAULT NULL,
  ADD COLUMN `theme_on_accent` varchar(7) DEFAULT NULL,
  ADD COLUMN `theme_highlight` varchar(7) DEFAULT NULL,
  ADD COLUMN `theme_bg` varchar(7) DEFAULT NULL,
  ADD COLUMN `theme_card` varchar(7) DEFAULT NULL,
  ADD COLUMN `theme_font` varchar(40) DEFAULT NULL,
  ADD COLUMN `theme_caps` tinyint(1) NOT NULL DEFAULT 0,
  ADD UNIQUE KEY `api_clients_arcade_host_unique` (`arcade_host`);

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_04_000009_add_app_wallets_and_arcades', 6);
