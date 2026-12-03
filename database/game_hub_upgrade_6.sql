-- ============================================================
-- TNZ Play upgrade 6: header colours for each app's arcade
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-5.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `api_clients`
  ADD COLUMN `theme_header` varchar(7) DEFAULT NULL AFTER `theme_card`,
  ADD COLUMN `theme_header_text` varchar(7) DEFAULT NULL AFTER `theme_header`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_04_000010_add_header_colours_to_api_clients', 7);
