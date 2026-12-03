-- ============================================================
-- TNZ Play upgrade 9: app players signed out when they close the browser (per API key)
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-8.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `api_clients`
  ADD COLUMN `session_only` tinyint(1) NOT NULL DEFAULT 1 AFTER `otp_on_convert`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_04_000013_add_session_only_to_api_clients', 10);
