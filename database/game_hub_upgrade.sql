-- ============================================================
-- Game Hub upgrade: plays, likes, featured, API game access
-- Run this ONLY if you already imported the older game_hub.sql.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `games`
  ADD COLUMN `is_featured` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_active`,
  ADD COLUMN `plays_count` bigint unsigned NOT NULL DEFAULT 0 AFTER `sort_order`,
  ADD COLUMN `likes_count` bigint unsigned NOT NULL DEFAULT 0 AFTER `plays_count`;

ALTER TABLE `api_clients`
  ADD COLUMN `all_games` tinyint(1) NOT NULL DEFAULT 1 AFTER `allowed_origins`;

CREATE TABLE `game_likes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint unsigned NOT NULL,
  `visitor_id` varchar(120) NOT NULL,
  `api_client_id` bigint unsigned DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_likes_game_id_visitor_id_unique` (`game_id`,`visitor_id`),
  KEY `game_likes_api_client_id_foreign` (`api_client_id`),
  CONSTRAINT `game_likes_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_likes_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `game_play_stats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `plays` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_play_stats_game_id_date_unique` (`game_id`,`date`),
  KEY `game_play_stats_date_index` (`date`),
  CONSTRAINT `game_play_stats_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `api_client_game` (
  `api_client_id` bigint unsigned NOT NULL,
  `game_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`api_client_id`,`game_id`),
  KEY `api_client_game_game_id_foreign` (`game_id`),
  CONSTRAINT `api_client_game_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `api_client_game_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_30_000004_add_stats_and_access_rules', 2);
