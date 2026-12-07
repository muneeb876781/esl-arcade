-- ============================================================
-- TNZ Play upgrade 12: EngageTrax keys per app arcade
--   etx_web_key    : website key for the script tag in this app's arcade
--   etx_server_key : server key (stored encrypted by the app, so set it in Admin, not here)
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-11.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `api_clients`
  ADD COLUMN `etx_web_key` varchar(100) DEFAULT NULL AFTER `guest_minutes`,
  ADD COLUMN `etx_server_key` text DEFAULT NULL AFTER `etx_web_key`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_07_000016_add_engagetrax_keys_to_api_clients', 13);
