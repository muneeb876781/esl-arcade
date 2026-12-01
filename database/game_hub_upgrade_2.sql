-- ============================================================
-- Game Hub upgrade 2: plays per app (for signed launch links)
-- Run this ONLY if you set up with the SQL files and already ran game_hub_upgrade.sql.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `game_play_stats`
  ADD COLUMN `api_client_id` bigint unsigned NOT NULL DEFAULT 0 AFTER `date`,
  ADD UNIQUE KEY `game_play_stats_game_date_client_unique` (`game_id`,`date`,`api_client_id`),
  ADD KEY `game_play_stats_api_client_id_index` (`api_client_id`);

ALTER TABLE `game_play_stats` DROP INDEX `game_play_stats_game_id_date_unique`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_30_000005_add_client_to_play_stats', 3);
