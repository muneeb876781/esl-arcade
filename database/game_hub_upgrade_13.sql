-- ============================================================
-- TNZ Play upgrade 13: choose which game fields the games API sends to each app
--   api_fields : JSON list like ["thumbnail","banner","page_url"]; NULL = all fields
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-12.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `api_clients`
  ADD COLUMN `api_fields` json DEFAULT NULL AFTER `all_games`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_09_000017_add_api_fields_to_api_clients', 14);
