-- ============================================================
-- TNZ Play upgrade 11: app sign-up page + guest rules per app arcade
--   signup_url    : "Sign in" in the app's arcade opens this page on the app (it calls /api/handoff)
--   guest_mode    : free | timed (guest_minutes a day) | gate (sign up first)
-- Run this ONLY if you set up with the SQL files and already ran upgrades 1-10.
-- (Or just run: php artisan migrate)
-- ============================================================
USE `game_hub`;

ALTER TABLE `api_clients`
  ADD COLUMN `signup_url` varchar(500) DEFAULT NULL AFTER `app_url`,
  ADD COLUMN `guest_mode` varchar(10) NOT NULL DEFAULT 'free' AFTER `session_only`,
  ADD COLUMN `guest_minutes` smallint unsigned NOT NULL DEFAULT 5 AFTER `guest_mode`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_12_07_000015_add_signup_and_guest_rules_to_api_clients', 12);
