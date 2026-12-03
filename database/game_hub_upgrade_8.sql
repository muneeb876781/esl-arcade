-- ============================================================
-- TNZ Play upgrade 8: mobile numbers saved as 923xxxxxxxxx
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-7.
--
-- BETTER: run `php artisan migrate` instead. It also MERGES accounts that were made twice
-- for the same number (e.g. 03001234567 and 923001234567). This SQL file can only fix
-- numbers that are not duplicated; the last query lists duplicates it could not merge.
-- ============================================================
USE `game_hub`;

ALTER TABLE `api_clients`
  ADD COLUMN `identifier_type` varchar(10) NOT NULL DEFAULT 'msisdn' AFTER `identifier_label`;

-- 03xxxxxxxxx -> 923xxxxxxxxx, where that number isn't saved already
UPDATE `player_identities` pi
  JOIN `api_clients` c ON c.id = pi.api_client_id AND c.identifier_type = 'msisdn'
  LEFT JOIN `player_identities` other
    ON other.api_client_id = pi.api_client_id AND other.identifier = CONCAT('92', SUBSTRING(pi.identifier, 2))
  SET pi.identifier = CONCAT('92', SUBSTRING(pi.identifier, 2))
  WHERE pi.identifier REGEXP '^03[0-9]{9}$' AND other.id IS NULL;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_04_000012_normalize_identifiers', 9);

-- duplicates left (same number, two accounts): run `php artisan migrate` on a copy, or merge by hand
SELECT pi.api_client_id, pi.identifier, pi.player_id, other.player_id AS duplicate_player_id
  FROM `player_identities` pi
  JOIN `player_identities` other
    ON other.api_client_id = pi.api_client_id AND other.identifier = CONCAT('92', SUBSTRING(pi.identifier, 2))
  WHERE pi.identifier REGEXP '^03[0-9]{9}$';
