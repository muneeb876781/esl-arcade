-- ============================================================
-- Game Hub — full MySQL schema + seed (MySQL 8 / MariaDB 10.6+), Laravel 10
--
-- Use EITHER this file OR `php artisan migrate --seed`, not both.
-- This file also fills the `migrations` table, so a later
-- `php artisan migrate` won't try to create these tables again.
--
-- Admin login:  admin@gamehub.local / ChangeMe@123   (change it!)
-- Sample API key for "Jazz ESL" — regenerate it in the admin panel.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `game_hub` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `game_hub`;

-- ------------------------------------------------------------
-- Laravel 10 default tables
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Game Hub tables
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `games`;
CREATE TABLE `games` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text,
  `category` varchar(50) DEFAULT NULL,
  `orientation` enum('portrait','landscape') NOT NULL DEFAULT 'portrait',
  `thumbnail` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `current_version` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int NOT NULL DEFAULT 0,
  `plays_count` bigint unsigned NOT NULL DEFAULT 0,
  `likes_count` bigint unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `games_slug_unique` (`slug`),
  KEY `games_category_index` (`category`),
  KEY `games_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `game_versions`;
CREATE TABLE `game_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `engine` varchar(20) NOT NULL DEFAULT 'html5',
  `compression` varchar(20) DEFAULT NULL,
  `upload_path` varchar(255) NOT NULL,
  `single_file` tinyint(1) NOT NULL DEFAULT 0,
  `has_bridge_calls` tinyint(1) NOT NULL DEFAULT 0,
  `file_count` int unsigned NOT NULL DEFAULT 0,
  `size_bytes` bigint unsigned NOT NULL DEFAULT 0,
  `uploaded_by` bigint unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_versions_game_id_version_unique` (`game_id`,`version`),
  KEY `game_versions_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `game_versions_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  CONSTRAINT `game_versions_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `api_clients`;
CREATE TABLE `api_clients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `api_key` varchar(64) NOT NULL,
  `allowed_origins` text,
  `all_games` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_clients_api_key_unique` (`api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `game_likes`;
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

DROP TABLE IF EXISTS `game_play_stats`;
CREATE TABLE `game_play_stats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `game_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `api_client_id` bigint unsigned NOT NULL DEFAULT 0,
  `plays` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `game_play_stats_game_date_client_unique` (`game_id`,`date`,`api_client_id`),
  KEY `game_play_stats_date_index` (`date`),
  KEY `game_play_stats_api_client_id_index` (`api_client_id`),
  CONSTRAINT `game_play_stats_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `api_client_game`;
CREATE TABLE `api_client_game` (
  `api_client_id` bigint unsigned NOT NULL,
  `game_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`api_client_id`,`game_id`),
  KEY `api_client_game_game_id_foreign` (`game_id`),
  CONSTRAINT `api_client_game_api_client_id_foreign` FOREIGN KEY (`api_client_id`) REFERENCES `api_clients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `api_client_game_game_id_foreign` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Migrations log (so artisan knows these tables exist)
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2014_10_12_000000_create_users_table', 1),
('2014_10_12_100000_create_password_reset_tokens_table', 1),
('2019_08_19_000000_create_failed_jobs_table', 1),
('2019_12_14_000001_create_personal_access_tokens_table', 1),
('2026_11_30_000001_create_games_table', 1),
('2026_11_30_000002_create_game_versions_table', 1),
('2026_11_30_000003_create_api_clients_table', 1),
('2026_11_30_000004_add_stats_and_access_rules', 1),
('2026_11_30_000005_add_client_to_play_stats', 1),
('2026_12_01_000006_add_engine_to_game_versions', 1);

-- ------------------------------------------------------------
-- Seed
-- ------------------------------------------------------------

-- password = ChangeMe@123
INSERT INTO `users` (`name`, `email`, `password`, `created_at`, `updated_at`) VALUES
('Admin', 'admin@gamehub.local', '$2y$12$HMvYjsh4cyZRehOPsUcFGeUj.D7J1pOTeTwzQyDOisCc2kN6aXQh2', NOW(), NOW());

INSERT INTO `api_clients` (`name`, `api_key`, `allowed_origins`, `all_games`, `is_active`, `created_at`, `updated_at`) VALUES
('Jazz ESL', '8955b69088ac504b771dcedc39d3eec718ad0c2fac1f3ec5', 'https://jazzesl.com.pk, https://www.jazzesl.com.pk', 1, 1, NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
