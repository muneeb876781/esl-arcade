-- ============================================================
-- TNZ Play upgrade 10: each player's own link back into their app ("Open Jazz ESL" after converting)
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-9.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `player_identities`
  ADD COLUMN `return_url` varchar(500) DEFAULT NULL AFTER `identifier`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_04_000014_add_return_url_to_player_identities', 11);
