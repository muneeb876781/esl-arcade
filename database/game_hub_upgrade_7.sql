-- ============================================================
-- TNZ Play upgrade 7: random public ids in URLs instead of database ids
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-6.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `players` ADD COLUMN `public_id` varchar(16) DEFAULT NULL AFTER `id`, ADD UNIQUE KEY `players_public_id_unique` (`public_id`);
ALTER TABLE `api_clients` ADD COLUMN `public_id` varchar(16) DEFAULT NULL AFTER `id`, ADD UNIQUE KEY `api_clients_public_id_unique` (`public_id`);
ALTER TABLE `reward_rules` ADD COLUMN `public_id` varchar(16) DEFAULT NULL AFTER `id`, ADD UNIQUE KEY `reward_rules_public_id_unique` (`public_id`);

UPDATE `players` SET `public_id` = LOWER(SUBSTRING(MD5(CONCAT(RAND(), `id`)), 1, 12)) WHERE `public_id` IS NULL;
UPDATE `api_clients` SET `public_id` = LOWER(SUBSTRING(MD5(CONCAT(RAND(), `id`)), 1, 12)) WHERE `public_id` IS NULL;
UPDATE `reward_rules` SET `public_id` = LOWER(SUBSTRING(MD5(CONCAT(RAND(), `id`)), 1, 12)) WHERE `public_id` IS NULL;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_04_000011_add_public_ids', 8);
