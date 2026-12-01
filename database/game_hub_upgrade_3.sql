-- ============================================================
-- Game Hub upgrade 3: Unity WebGL games (engine + compression per version)
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1 and 2.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `game_versions`
  ADD COLUMN `engine` varchar(20) NOT NULL DEFAULT 'html5' AFTER `path`,
  ADD COLUMN `compression` varchar(20) DEFAULT NULL AFTER `engine`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_01_000006_add_engine_to_game_versions', 4);
