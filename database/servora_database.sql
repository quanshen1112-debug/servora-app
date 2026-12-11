-- =====================================================================
-- SERVORA DATABASE v2 (with refund requests + live support chat)  (MySQL 8 / MariaDB 10.4+, InnoDB, utf8mb4)
--
-- HOW TO IMPORT (phpMyAdmin):
--   1. Create an empty database (for example "servora") or pick your existing one.
--   2. Click the database -> "Import" tab -> choose this file -> "Import".
--
-- WARNING: this file first DROPS the 20 tables below (if they exist) and
-- rebuilds them, so it replaces everything in those tables.
--
-- Demo logins (password for every account: password)
--   admin@servora.test (admin)   aina@servora.test (customer)
--   faizal@servora.test (provider)   suspended@servora.test (suspended)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+08:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `support_messages`;
DROP TABLE IF EXISTS `support_tickets`;
DROP TABLE IF EXISTS `message_flags`;
DROP TABLE IF EXISTS `wallet_transactions`;
DROP TABLE IF EXISTS `withdrawals`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `conversations`;
DROP TABLE IF EXISTS `provider_skills`;
DROP TABLE IF EXISTS `provider_profiles`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `failed_jobs`;
DROP TABLE IF EXISTS `job_batches`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `cache_locks`;
DROP TABLE IF EXISTS `cache`;
DROP TABLE IF EXISTS `migrations`;

-- ---------------------------------------------------------------
-- Laravel system tables
-- ---------------------------------------------------------------

CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- ---------------------------------------------------------------
-- Module 1: accounts
-- ---------------------------------------------------------------

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer' COMMENT 'admin | customer | provider',
  `phone` varchar(30) DEFAULT NULL,
  `state` varchar(40) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = active, 0 = suspended',
  `suspension_reason` varchar(255) DEFAULT NULL,
  `wallet_balance` int unsigned NOT NULL DEFAULT '0' COMMENT 'Servora wallet, in RM',
  `bank_name` varchar(60) DEFAULT NULL,
  `bank_account_name` varchar(100) DEFAULT NULL,
  `bank_account_number` text COMMENT 'encrypted by the app',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Module 2: provider profile and skills
-- ---------------------------------------------------------------

CREATE TABLE `skills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `skills_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `provider_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `headline` varchar(120) DEFAULT NULL,
  `bio` text,
  `state` varchar(40) DEFAULT NULL,
  `city` varchar(80) DEFAULT NULL,
  `years_experience` tinyint unsigned NOT NULL DEFAULT '0',
  `photo_path` varchar(255) DEFAULT NULL,
  `license_path` varchar(255) DEFAULT NULL,
  `license_number` varchar(60) DEFAULT NULL,
  `license_verified` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'set by admin: higher price cap',
  `work_days` json DEFAULT NULL,
  `work_from` time NOT NULL DEFAULT '09:00:00',
  `work_to` time NOT NULL DEFAULT '18:00:00',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `response_avg_minutes` int unsigned DEFAULT NULL,
  `response_samples` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_profiles_user_id_unique` (`user_id`),
  KEY `provider_profiles_state_index` (`state`),
  CONSTRAINT `provider_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `provider_skills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `provider_profile_id` bigint unsigned NOT NULL,
  `skill_id` bigint unsigned NOT NULL,
  `price` int unsigned NOT NULL COMMENT 'starting price in RM',
  `level` varchar(20) NOT NULL DEFAULT 'expert' COMMENT 'expert | experienced | learning',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `provider_skills_provider_profile_id_skill_id_unique` (`provider_profile_id`,`skill_id`),
  KEY `provider_skills_skill_id_foreign` (`skill_id`),
  CONSTRAINT `provider_skills_provider_profile_id_foreign` FOREIGN KEY (`provider_profile_id`) REFERENCES `provider_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `provider_skills_skill_id_foreign` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Modules 4 and 5: chat, negotiation and payment status
-- ---------------------------------------------------------------

CREATE TABLE `conversations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint unsigned NOT NULL,
  `provider_id` bigint unsigned NOT NULL,
  `skill_id` bigint unsigned DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'negotiating' COMMENT 'negotiating | deal | completed | cancelled',
  `proposed_price` int unsigned DEFAULT NULL,
  `proposed_time` datetime DEFAULT NULL,
  `proposed_by` bigint unsigned DEFAULT NULL,
  `agreed_price` int unsigned DEFAULT NULL,
  `payment_status` varchar(20) NOT NULL DEFAULT 'unpaid' COMMENT 'unpaid | held | released | refunded',
  `commission_amount` int unsigned DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `released_at` datetime DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `refund_status` varchar(20) DEFAULT NULL COMMENT 'requested | approved | rejected',
  `refund_reason` varchar(500) DEFAULT NULL,
  `refund_requested_at` datetime DEFAULT NULL,
  `refund_reviewed_by` bigint unsigned DEFAULT NULL,
  `refund_reviewed_at` datetime DEFAULT NULL,
  `refund_admin_note` varchar(500) DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `conversations_customer_id_foreign` (`customer_id`),
  KEY `conversations_provider_id_foreign` (`provider_id`),
  KEY `conversations_skill_id_foreign` (`skill_id`),
  KEY `conversations_status_index` (`status`),
  KEY `conversations_proposed_by_foreign` (`proposed_by`),
  KEY `conversations_payment_status_index` (`payment_status`),
  KEY `conversations_refund_status_index` (`refund_status`),
  KEY `conversations_refund_reviewed_by_foreign` (`refund_reviewed_by`),
  CONSTRAINT `conversations_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversations_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `conversations_skill_id_foreign` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE SET NULL,
  CONSTRAINT `conversations_proposed_by_foreign` FOREIGN KEY (`proposed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `conversations_refund_reviewed_by_foreign` FOREIGN KEY (`refund_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `kind` varchar(10) NOT NULL DEFAULT 'text' COMMENT 'text | system',
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_conversation_id_id_index` (`conversation_id`,`id`),
  KEY `messages_sender_id_foreign` (`sender_id`),
  CONSTRAINT `messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Module 7: reviews
-- ---------------------------------------------------------------

CREATE TABLE `reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `customer_id` bigint unsigned NOT NULL,
  `provider_id` bigint unsigned NOT NULL,
  `rating` tinyint unsigned NOT NULL COMMENT 'overall, 1-5',
  `efficiency_rating` tinyint unsigned NOT NULL COMMENT 'work quality / on time, 1-5',
  `comment` text COMMENT 'always shown anonymously',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_conversation_id_unique` (`conversation_id`),
  KEY `reviews_customer_id_foreign` (`customer_id`),
  KEY `reviews_provider_id_index` (`provider_id`),
  CONSTRAINT `reviews_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Module 6: wallet
-- ---------------------------------------------------------------

CREATE TABLE `withdrawals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `amount` int unsigned NOT NULL,
  `bank_name` varchar(60) NOT NULL,
  `account_holder` varchar(100) NOT NULL,
  `account_number` text NOT NULL COMMENT 'encrypted by the app',
  `status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | approved | rejected | cancelled',
  `admin_note` varchar(255) DEFAULT NULL,
  `processed_by` bigint unsigned DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `withdrawals_user_id_foreign` (`user_id`),
  KEY `withdrawals_status_index` (`status`),
  KEY `withdrawals_processed_by_foreign` (`processed_by`),
  CONSTRAINT `withdrawals_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `withdrawals_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wallet_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(30) NOT NULL COMMENT 'topup | payment | refund | earning | withdrawal | withdrawal_refund',
  `amount` int NOT NULL COMMENT 'RM, negative = money out',
  `balance_after` int unsigned NOT NULL,
  `conversation_id` bigint unsigned DEFAULT NULL,
  `withdrawal_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wallet_transactions_user_id_id_index` (`user_id`,`id`),
  KEY `wallet_transactions_conversation_id_foreign` (`conversation_id`),
  KEY `wallet_transactions_withdrawal_id_foreign` (`withdrawal_id`),
  CONSTRAINT `wallet_transactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wallet_transactions_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `wallet_transactions_withdrawal_id_foreign` FOREIGN KEY (`withdrawal_id`) REFERENCES `withdrawals` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Module 8: AI safety checker and customer service
-- ---------------------------------------------------------------

CREATE TABLE `message_flags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `message_id` bigint unsigned NOT NULL,
  `conversation_id` bigint unsigned NOT NULL,
  `risk` varchar(10) NOT NULL COMMENT 'medium | high',
  `reasons` json NOT NULL,
  `source` varchar(20) NOT NULL COMMENT 'keywords | ai | both',
  `status` varchar(20) NOT NULL DEFAULT 'open' COMMENT 'open | dismissed | confirmed',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `message_flags_message_id_unique` (`message_id`),
  KEY `message_flags_conversation_id_foreign` (`conversation_id`),
  KEY `message_flags_risk_index` (`risk`),
  KEY `message_flags_status_index` (`status`),
  KEY `message_flags_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `message_flags_message_id_foreign` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `message_flags_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `message_flags_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `support_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(12) NOT NULL COMMENT 'reference code, e.g. SV-AB12CD',
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(80) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open' COMMENT 'open | answered | closed',
  `reply` text,
  `replied_by` bigint unsigned DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `user_seen_at` datetime DEFAULT NULL COMMENT 'last time the visitor had the chat window open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_tickets_code_unique` (`code`),
  KEY `support_tickets_user_id_foreign` (`user_id`),
  KEY `support_tickets_email_index` (`email`),
  KEY `support_tickets_status_index` (`status`),
  KEY `support_tickets_replied_by_foreign` (`replied_by`),
  CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `support_tickets_replied_by_foreign` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `support_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `support_ticket_id` bigint unsigned NOT NULL,
  `sender_role` varchar(10) NOT NULL COMMENT 'user | admin',
  `sender_id` bigint unsigned DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_messages_support_ticket_id_id_index` (`support_ticket_id`, `id`),
  KEY `support_messages_sender_id_foreign` (`sender_id`),
  CONSTRAINT `support_messages_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `support_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- DEMO DATA (every account uses the password: password)
-- ---------------------------------------------------------------

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_03_000001_add_servora_fields_to_users_table', 1),
(5, '2026_11_03_000002_create_skills_table', 1),
(6, '2026_11_03_000003_create_provider_profiles_table', 1),
(7, '2026_11_03_000004_create_conversations_and_messages_tables', 1),
(8, '2026_11_03_000005_create_reviews_table', 1),
(9, '2026_11_10_000001_add_payment_fields_to_conversations_table', 1),
(10, '2026_11_10_000002_create_wallet_tables', 1),
(11, '2026_11_10_000003_create_message_flags_table', 1),
(12, '2026_11_10_000004_create_support_tickets_table', 1),
(13, '2026_11_16_000001_add_refund_request_to_conversations_table', 1),
(14, '2026_11_16_000002_create_support_messages_table', 1),
(15, '2026_12_01_000001_add_attachments', 1),
(16, '2026_12_03_000001_create_topup_requests_table', 1);

INSERT INTO `skills` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, 'Water pipe repair', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(2, 'Air conditioner repair', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(3, 'House cleaning', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(4, 'Tidying & organizing', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(5, 'Electrical repair', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(6, 'Drain unclogging', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(7, 'Furniture assembly', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(8, 'Painting', '2026-11-15 01:30:00', '2026-11-15 01:30:00');

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `state`, `is_active`, `suspension_reason`, `wallet_balance`, `bank_name`, `bank_account_name`, `bank_account_number`, `created_at`, `updated_at`) VALUES
(1, 'Servora Admin', 'admin@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'admin', '0123456789', 'Kuala Lumpur', 1, NULL, 0, NULL, NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(2, 'Aina Sofea', 'aina@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'customer', '0125988000', 'Johor', 1, NULL, 300, NULL, NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(3, 'Chong Hui Min', 'huimin@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'customer', '0152880483', 'Penang', 1, NULL, 100, NULL, NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(4, 'Priya Nair', 'priya@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'customer', '0177446522', 'Selangor', 1, NULL, 300, NULL, NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(5, 'Farah Dayang', 'farah@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'customer', '0178695681', 'Sarawak', 1, NULL, 380, NULL, NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(6, 'Ahmad Faizal', 'faizal@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0196865468', 'Johor', 1, NULL, 135, 'Maybank', 'Ahmad Faizal', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(7, 'Lim Wei Jie', 'weijie@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0190668968', 'Penang', 1, NULL, 108, 'Maybank', 'Lim Wei Jie', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(8, 'Nurul Aina', 'nurul@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0166453983', 'Johor', 1, NULL, 54, 'Maybank', 'Nurul Aina', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(9, 'Rajesh Kumar', 'rajesh@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0186848884', 'Selangor', 1, NULL, 144, 'Maybank', 'Rajesh Kumar', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(10, 'Jenny Ripin', 'jenny@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0175888073', 'Sarawak', 1, NULL, 104, 'Maybank', 'Jenny Ripin', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(11, 'Hafiz Rahman', 'hafiz@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0188721495', 'Penang', 1, NULL, 63, 'Maybank', 'Hafiz Rahman', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(12, 'Tan Mei Ling', 'meiling@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0142203407', 'Kuala Lumpur', 1, NULL, 180, 'Maybank', 'Tan Mei Ling', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(13, 'Zulkifli Ismail', 'zul@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'provider', '0120834547', 'Sarawak', 1, NULL, 85, 'Maybank', 'Zulkifli Ismail', NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(14, 'Sam Suspended', 'suspended@servora.test', '$2y$10$ea6U2ijSn5pYjf4Ms4aDuuDUkrMqNVxRxFha1jr8Q2n8pKMejX7WG', 'customer', '012-0000000', 'Selangor', 0, 'Flagged chat message: Asks to pay or transfer before the job', 0, NULL, NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00');

INSERT INTO `provider_profiles` (`id`, `user_id`, `headline`, `bio`, `state`, `city`, `years_experience`, `photo_path`, `license_path`, `license_number`, `license_verified`, `work_days`, `work_from`, `work_to`, `is_published`, `response_avg_minutes`, `response_samples`, `created_at`, `updated_at`) VALUES
(1, 6, 'Plumber for leaks, pipes and water heaters', '12 years of experience helping homes in Segamat. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Johor', 'Segamat', 12, NULL, NULL, 'LIC-23452', 1, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 8, 12, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(2, 7, 'Aircond service and electrical repair', '9 years of experience helping homes in George Town. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Penang', 'George Town', 9, NULL, NULL, 'LIC-91459', 1, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 15, 22, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(3, 8, 'Careful home cleaning and tidying', '4 years of experience helping homes in Johor Bahru. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Johor', 'Johor Bahru', 4, NULL, NULL, NULL, 0, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 5, 30, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(4, 9, 'Licensed aircond and plumbing technician', '15 years of experience helping homes in Petaling Jaya. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Selangor', 'Petaling Jaya', 15, NULL, NULL, 'LIC-81802', 1, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 25, 28, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(5, 10, 'Cleaning, tidying and furniture assembly', '6 years of experience helping homes in Kuching. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Sarawak', 'Kuching', 6, NULL, NULL, NULL, 0, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 12, 29, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(6, 11, 'Handyman: pipes, drains and painting', '7 years of experience helping homes in Bayan Lepas. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Penang', 'Bayan Lepas', 7, NULL, NULL, NULL, 0, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 40, 19, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(7, 12, 'Certified electrician', '11 years of experience helping homes in Cheras. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Kuala Lumpur', 'Cheras', 11, NULL, NULL, 'LIC-10332', 1, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 30, 24, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(8, 13, 'Aircond and electrical help in Miri', '5 years of experience helping homes in Miri. I arrive on time, explain the problem clearly and quote a fair price before starting.', 'Sarawak', 'Miri', 5, NULL, NULL, NULL, 0, '["mon", "tue", "wed", "thu", "fri", "sat"]', '08:00:00', '18:00:00', 1, 55, 8, '2026-11-15 01:30:00', '2026-11-15 01:30:00');

INSERT INTO `provider_skills` (`id`, `provider_profile_id`, `skill_id`, `price`, `level`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 150, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(2, 1, 6, 90, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(3, 2, 2, 120, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(4, 2, 5, 130, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(5, 3, 3, 60, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(6, 3, 4, 70, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(7, 4, 2, 160, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(8, 4, 1, 140, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(9, 5, 3, 55, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(10, 5, 4, 65, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(11, 5, 7, 50, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(12, 6, 1, 85, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(13, 6, 6, 70, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(14, 6, 8, 80, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(15, 7, 5, 200, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(16, 7, 2, 180, 'expert', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(17, 8, 2, 95, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(18, 8, 5, 90, 'experienced', '2026-11-15 01:30:00', '2026-11-15 01:30:00');

INSERT INTO `conversations` (`id`, `customer_id`, `provider_id`, `skill_id`, `status`, `proposed_price`, `proposed_time`, `proposed_by`, `agreed_price`, `payment_status`, `commission_amount`, `paid_at`, `released_at`, `refunded_at`, `scheduled_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 2, 6, 1, 'completed', 150, '2026-10-28 01:30:00', 6, 150, 'released', 15, '2026-10-26 06:30:00', '2026-10-28 03:30:00', NULL, '2026-10-28 01:30:00', '2026-10-28 03:30:00', '2026-10-26 01:30:00', '2026-10-26 04:30:00'),
(2, 2, 8, 3, 'completed', 60, '2026-11-09 01:23:00', 8, 60, 'released', 6, '2026-11-07 06:23:00', '2026-11-09 03:23:00', NULL, '2026-11-09 01:23:00', '2026-11-09 03:23:00', '2026-11-07 01:23:00', '2026-11-07 04:23:00'),
(3, 3, 7, 2, 'completed', 120, '2026-10-18 01:16:00', 7, 120, 'released', 12, '2026-10-16 06:16:00', '2026-10-18 03:16:00', NULL, '2026-10-18 01:16:00', '2026-10-18 03:16:00', '2026-10-16 01:16:00', '2026-10-16 04:16:00'),
(4, 3, 11, 6, 'completed', 70, '2026-11-15 01:09:00', 11, 70, 'released', 7, '2026-11-13 06:09:00', '2026-11-15 03:09:00', NULL, '2026-11-15 01:09:00', '2026-11-15 03:09:00', '2026-11-13 01:09:00', '2026-11-13 04:09:00'),
(5, 4, 9, 2, 'completed', 160, '2026-10-15 01:02:00', 9, 160, 'released', 16, '2026-10-13 06:02:00', '2026-10-15 03:02:00', NULL, '2026-10-15 01:02:00', '2026-10-15 03:02:00', '2026-10-13 01:02:00', '2026-10-13 04:02:00'),
(6, 4, 12, 5, 'completed', 200, '2026-10-26 00:55:00', 12, 200, 'released', 20, '2026-10-24 05:55:00', '2026-10-26 02:55:00', NULL, '2026-10-26 00:55:00', '2026-10-26 02:55:00', '2026-10-24 00:55:00', '2026-10-24 03:55:00'),
(7, 5, 10, 4, 'completed', 65, '2026-11-02 00:48:00', 10, 65, 'released', 6, '2026-10-31 05:48:00', '2026-11-02 02:48:00', NULL, '2026-11-02 00:48:00', '2026-11-02 02:48:00', '2026-10-31 00:48:00', '2026-10-31 03:48:00'),
(8, 5, 13, 2, 'completed', 95, '2026-10-21 00:41:00', 13, 95, 'released', 10, '2026-10-19 05:41:00', '2026-10-21 02:41:00', NULL, '2026-10-21 00:41:00', '2026-10-21 02:41:00', '2026-10-19 00:41:00', '2026-10-19 03:41:00'),
(9, 2, 9, 1, 'deal', 140, '2026-10-30 00:34:00', 9, 140, 'held', NULL, '2026-10-28 05:34:00', NULL, NULL, '2026-10-30 00:34:00', NULL, '2026-10-28 00:34:00', '2026-10-28 03:34:00'),
(10, 3, 12, 5, 'deal', 190, '2026-10-24 00:27:00', 12, 190, 'unpaid', NULL, NULL, NULL, NULL, '2026-10-24 00:27:00', NULL, '2026-10-22 00:27:00', '2026-10-22 03:27:00'),
(11, 4, 6, 6, 'negotiating', NULL, NULL, NULL, NULL, 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-22 00:20:00', '2026-10-22 03:20:00'),
(12, 5, 8, 3, 'negotiating', NULL, NULL, NULL, NULL, 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-20 00:13:00', '2026-10-20 03:13:00'),
(13, 2, 7, 5, 'cancelled', NULL, NULL, NULL, NULL, 'unpaid', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-12 00:06:00', '2026-10-12 03:06:00'),
(14, 4, 10, 7, 'completed', 50, '2026-11-10 23:59:00', 10, 50, 'released', 5, '2026-11-09 04:59:00', '2026-11-11 01:59:00', NULL, '2026-11-10 23:59:00', '2026-11-11 01:59:00', '2026-11-08 23:59:00', '2026-11-09 02:59:00'),
(15, 5, 11, 8, 'cancelled', 80, '2026-10-24 23:52:00', 11, 80, 'refunded', NULL, '2026-10-23 04:52:00', NULL, '2026-10-23 23:52:00', '2026-10-24 23:52:00', NULL, '2026-10-22 23:52:00', '2026-10-23 02:52:00');

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `kind`, `body`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'text', 'Hi! I need help with Water pipe repair. Are you free this week?', '2026-10-26 01:30:00', '2026-10-26 01:30:00'),
(2, 1, 6, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-26 01:39:00', '2026-10-26 01:39:00'),
(3, 1, 2, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-26 01:48:00', '2026-10-26 01:48:00'),
(4, 1, 6, 'system', 'Ahmad Faizal proposed RM 150.', '2026-10-26 01:57:00', '2026-10-26 01:57:00'),
(5, 1, 2, 'system', 'Deal agreed: RM 150.', '2026-10-26 02:06:00', '2026-10-26 02:06:00'),
(6, 1, 2, 'system', 'Payment of RM 150 is now held by Servora. The provider can start the job.', '2026-10-26 02:15:00', '2026-10-26 02:15:00'),
(7, 1, 2, 'system', 'Job completed. Servora released RM 135 to the provider (RM 15 Servora commission). The customer can now leave an anonymous review.', '2026-10-26 02:24:00', '2026-10-26 02:24:00'),
(8, 2, 2, 'text', 'Hi! I need help with House cleaning. Are you free this week?', '2026-11-07 01:23:00', '2026-11-07 01:23:00'),
(9, 2, 8, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-11-07 01:32:00', '2026-11-07 01:32:00'),
(10, 2, 2, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-11-07 01:41:00', '2026-11-07 01:41:00'),
(11, 2, 8, 'system', 'Nurul Aina proposed RM 60.', '2026-11-07 01:50:00', '2026-11-07 01:50:00'),
(12, 2, 2, 'system', 'Deal agreed: RM 60.', '2026-11-07 01:59:00', '2026-11-07 01:59:00'),
(13, 2, 2, 'system', 'Payment of RM 60 is now held by Servora. The provider can start the job.', '2026-11-07 02:08:00', '2026-11-07 02:08:00'),
(14, 2, 2, 'system', 'Job completed. Servora released RM 54 to the provider (RM 6 Servora commission). The customer can now leave an anonymous review.', '2026-11-07 02:17:00', '2026-11-07 02:17:00'),
(15, 3, 3, 'text', 'Hi! I need help with Air conditioner repair. Are you free this week?', '2026-10-16 01:16:00', '2026-10-16 01:16:00'),
(16, 3, 7, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-16 01:25:00', '2026-10-16 01:25:00'),
(17, 3, 3, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-16 01:34:00', '2026-10-16 01:34:00'),
(18, 3, 7, 'system', 'Lim Wei Jie proposed RM 120.', '2026-10-16 01:43:00', '2026-10-16 01:43:00'),
(19, 3, 3, 'system', 'Deal agreed: RM 120.', '2026-10-16 01:52:00', '2026-10-16 01:52:00'),
(20, 3, 3, 'system', 'Payment of RM 120 is now held by Servora. The provider can start the job.', '2026-10-16 02:01:00', '2026-10-16 02:01:00'),
(21, 3, 3, 'system', 'Job completed. Servora released RM 108 to the provider (RM 12 Servora commission). The customer can now leave an anonymous review.', '2026-10-16 02:10:00', '2026-10-16 02:10:00'),
(22, 4, 3, 'text', 'Hi! I need help with Drain unclogging. Are you free this week?', '2026-11-13 01:09:00', '2026-11-13 01:09:00'),
(23, 4, 11, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-11-13 01:18:00', '2026-11-13 01:18:00'),
(24, 4, 3, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-11-13 01:27:00', '2026-11-13 01:27:00'),
(25, 4, 11, 'system', 'Hafiz Rahman proposed RM 70.', '2026-11-13 01:36:00', '2026-11-13 01:36:00'),
(26, 4, 3, 'system', 'Deal agreed: RM 70.', '2026-11-13 01:45:00', '2026-11-13 01:45:00'),
(27, 4, 3, 'system', 'Payment of RM 70 is now held by Servora. The provider can start the job.', '2026-11-13 01:54:00', '2026-11-13 01:54:00'),
(28, 4, 3, 'system', 'Job completed. Servora released RM 63 to the provider (RM 7 Servora commission). The customer can now leave an anonymous review.', '2026-11-13 02:03:00', '2026-11-13 02:03:00'),
(29, 5, 4, 'text', 'Hi! I need help with Air conditioner repair. Are you free this week?', '2026-10-13 01:02:00', '2026-10-13 01:02:00'),
(30, 5, 9, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-13 01:11:00', '2026-10-13 01:11:00'),
(31, 5, 4, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-13 01:20:00', '2026-10-13 01:20:00'),
(32, 5, 9, 'system', 'Rajesh Kumar proposed RM 160.', '2026-10-13 01:29:00', '2026-10-13 01:29:00'),
(33, 5, 4, 'system', 'Deal agreed: RM 160.', '2026-10-13 01:38:00', '2026-10-13 01:38:00'),
(34, 5, 4, 'system', 'Payment of RM 160 is now held by Servora. The provider can start the job.', '2026-10-13 01:47:00', '2026-10-13 01:47:00'),
(35, 5, 4, 'system', 'Job completed. Servora released RM 144 to the provider (RM 16 Servora commission). The customer can now leave an anonymous review.', '2026-10-13 01:56:00', '2026-10-13 01:56:00'),
(36, 6, 4, 'text', 'Hi! I need help with Electrical repair. Are you free this week?', '2026-10-24 00:55:00', '2026-10-24 00:55:00'),
(37, 6, 12, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-24 01:04:00', '2026-10-24 01:04:00'),
(38, 6, 4, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-24 01:13:00', '2026-10-24 01:13:00'),
(39, 6, 12, 'system', 'Tan Mei Ling proposed RM 200.', '2026-10-24 01:22:00', '2026-10-24 01:22:00'),
(40, 6, 4, 'system', 'Deal agreed: RM 200.', '2026-10-24 01:31:00', '2026-10-24 01:31:00'),
(41, 6, 4, 'system', 'Payment of RM 200 is now held by Servora. The provider can start the job.', '2026-10-24 01:40:00', '2026-10-24 01:40:00'),
(42, 6, 4, 'system', 'Job completed. Servora released RM 180 to the provider (RM 20 Servora commission). The customer can now leave an anonymous review.', '2026-10-24 01:49:00', '2026-10-24 01:49:00'),
(43, 7, 5, 'text', 'Hi! I need help with Tidying & organizing. Are you free this week?', '2026-10-31 00:48:00', '2026-10-31 00:48:00'),
(44, 7, 10, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-31 00:57:00', '2026-10-31 00:57:00'),
(45, 7, 5, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-31 01:06:00', '2026-10-31 01:06:00'),
(46, 7, 10, 'system', 'Jenny Ripin proposed RM 65.', '2026-10-31 01:15:00', '2026-10-31 01:15:00'),
(47, 7, 5, 'system', 'Deal agreed: RM 65.', '2026-10-31 01:24:00', '2026-10-31 01:24:00'),
(48, 7, 5, 'system', 'Payment of RM 65 is now held by Servora. The provider can start the job.', '2026-10-31 01:33:00', '2026-10-31 01:33:00'),
(49, 7, 5, 'system', 'Job completed. Servora released RM 59 to the provider (RM 6 Servora commission). The customer can now leave an anonymous review.', '2026-10-31 01:42:00', '2026-10-31 01:42:00'),
(50, 8, 5, 'text', 'Hi! I need help with Air conditioner repair. Are you free this week?', '2026-10-19 00:41:00', '2026-10-19 00:41:00'),
(51, 8, 13, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-19 00:50:00', '2026-10-19 00:50:00'),
(52, 8, 5, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-19 00:59:00', '2026-10-19 00:59:00'),
(53, 8, 13, 'system', 'Zulkifli Ismail proposed RM 95.', '2026-10-19 01:08:00', '2026-10-19 01:08:00'),
(54, 8, 5, 'system', 'Deal agreed: RM 95.', '2026-10-19 01:17:00', '2026-10-19 01:17:00'),
(55, 8, 5, 'system', 'Payment of RM 95 is now held by Servora. The provider can start the job.', '2026-10-19 01:26:00', '2026-10-19 01:26:00'),
(56, 8, 5, 'system', 'Job completed. Servora released RM 85 to the provider (RM 10 Servora commission). The customer can now leave an anonymous review.', '2026-10-19 01:35:00', '2026-10-19 01:35:00'),
(57, 9, 2, 'text', 'Hi! I need help with Water pipe repair. Are you free this week?', '2026-10-28 00:34:00', '2026-10-28 00:34:00'),
(58, 9, 9, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-28 00:43:00', '2026-10-28 00:43:00'),
(59, 9, 2, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-28 00:52:00', '2026-10-28 00:52:00'),
(60, 9, 9, 'system', 'Rajesh Kumar proposed RM 140.', '2026-10-28 01:01:00', '2026-10-28 01:01:00'),
(61, 9, 2, 'system', 'Deal agreed: RM 140.', '2026-10-28 01:10:00', '2026-10-28 01:10:00'),
(62, 9, 2, 'system', 'Payment of RM 140 is now held by Servora. The provider can start the job.', '2026-10-28 01:19:00', '2026-10-28 01:19:00'),
(63, 10, 3, 'text', 'Hi! I need help with Electrical repair. Are you free this week?', '2026-10-22 00:27:00', '2026-10-22 00:27:00'),
(64, 10, 12, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-22 00:36:00', '2026-10-22 00:36:00'),
(65, 10, 3, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-22 00:45:00', '2026-10-22 00:45:00'),
(66, 10, 12, 'system', 'Tan Mei Ling proposed RM 190.', '2026-10-22 00:54:00', '2026-10-22 00:54:00'),
(67, 10, 3, 'system', 'Deal agreed: RM 190.', '2026-10-22 01:03:00', '2026-10-22 01:03:00'),
(68, 11, 4, 'text', 'Hi! I need help with Drain unclogging. Are you free this week?', '2026-10-22 00:20:00', '2026-10-22 00:20:00'),
(69, 11, 6, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-22 00:29:00', '2026-10-22 00:29:00'),
(70, 11, 4, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-22 00:38:00', '2026-10-22 00:38:00'),
(71, 12, 5, 'text', 'Hi! I need help with House cleaning. Are you free this week?', '2026-10-20 00:13:00', '2026-10-20 00:13:00'),
(72, 12, 8, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-20 00:22:00', '2026-10-20 00:22:00'),
(73, 12, 5, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-20 00:31:00', '2026-10-20 00:31:00'),
(74, 13, 2, 'text', 'Hi! I need help with Electrical repair. Are you free this week?', '2026-10-12 00:06:00', '2026-10-12 00:06:00'),
(75, 13, 7, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-12 00:15:00', '2026-10-12 00:15:00'),
(76, 13, 2, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-12 00:24:00', '2026-10-12 00:24:00'),
(77, 13, 2, 'system', 'This request was cancelled.', '2026-10-12 00:33:00', '2026-10-12 00:33:00'),
(78, 14, 4, 'text', 'Hi! I need help with Furniture assembly. Are you free this week?', '2026-11-08 23:59:00', '2026-11-08 23:59:00'),
(79, 14, 10, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-11-09 00:08:00', '2026-11-09 00:08:00'),
(80, 14, 4, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-11-09 00:17:00', '2026-11-09 00:17:00'),
(81, 14, 10, 'system', 'Jenny Ripin proposed RM 50.', '2026-11-09 00:26:00', '2026-11-09 00:26:00'),
(82, 14, 4, 'system', 'Deal agreed: RM 50.', '2026-11-09 00:35:00', '2026-11-09 00:35:00'),
(83, 14, 4, 'system', 'Payment of RM 50 is now held by Servora. The provider can start the job.', '2026-11-09 00:44:00', '2026-11-09 00:44:00'),
(84, 14, 4, 'system', 'Job completed. Servora released RM 45 to the provider (RM 5 Servora commission). The customer can now leave an anonymous review.', '2026-11-09 00:53:00', '2026-11-09 00:53:00'),
(85, 15, 5, 'text', 'Hi! I need help with Painting. Are you free this week?', '2026-10-22 23:52:00', '2026-10-22 23:52:00'),
(86, 15, 11, 'text', 'Hello! Yes, I can help. Could you describe the problem or send a photo?', '2026-10-23 00:01:00', '2026-10-23 00:01:00'),
(87, 15, 5, 'text', 'It started two days ago. I live alone so I would like to fix it soon.', '2026-10-23 00:10:00', '2026-10-23 00:10:00'),
(88, 15, 11, 'system', 'Hafiz Rahman proposed RM 80.', '2026-10-23 00:19:00', '2026-10-23 00:19:00'),
(89, 15, 5, 'system', 'Deal agreed: RM 80.', '2026-10-23 00:28:00', '2026-10-23 00:28:00'),
(90, 15, 5, 'system', 'Payment of RM 80 is now held by Servora. The provider can start the job.', '2026-10-23 00:37:00', '2026-10-23 00:37:00'),
(91, 15, 5, 'system', 'This request was cancelled. Servora refunded RM 80 to the customer.', '2026-10-23 00:46:00', '2026-10-23 00:46:00'),
(92, 11, 6, 'text', 'Please transfer RM50 deposit first to my personal account 1122334455667, then WhatsApp me at 012-3456789 to confirm.', '2026-11-14 22:30:00', '2026-11-14 22:30:00'),
(93, 11, 6, 'system', 'Safety reminder: pay only through your Servora wallet. Never transfer money or share bank details, OTP or ID numbers outside Servora. Servora will never ask for them.', '2026-11-14 22:30:01', '2026-11-14 22:30:01'),
(94, 12, 8, 'text', 'Do you live alone at home? Send me your selfie and address, I will come tonight.', '2026-11-14 23:30:00', '2026-11-14 23:30:00'),
(95, 12, 8, 'system', 'Safety reminder: pay only through your Servora wallet. Never transfer money or share bank details, OTP or ID numbers outside Servora. Servora will never ask for them.', '2026-11-14 23:30:01', '2026-11-14 23:30:01');

INSERT INTO `reviews` (`id`, `conversation_id`, `customer_id`, `provider_id`, `rating`, `efficiency_rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 6, 5, 5, 'Fixed the leaking pipe in under an hour and cleaned up after.', '2026-10-29 01:30:00', '2026-10-29 01:30:00'),
(2, 2, 2, 8, 5, 4, 'Very polite and thorough. I felt comfortable having her at home.', '2026-11-10 01:23:00', '2026-11-10 01:23:00'),
(3, 3, 3, 7, 5, 5, 'Aircond is cold again. Explained what was wrong before touching anything.', '2026-10-19 01:16:00', '2026-10-19 01:16:00'),
(4, 4, 3, 11, 3, 3, 'Job done but arrived later than agreed.', '2026-11-16 01:09:00', '2026-11-16 01:09:00'),
(5, 5, 4, 9, 4, 5, 'Professional and quick. A little pricey but worth it.', '2026-10-16 01:02:00', '2026-10-16 01:02:00'),
(6, 6, 4, 12, 5, 5, 'Found the fault in my wiring right away. Very safe and tidy work.', '2026-10-27 00:55:00', '2026-10-27 00:55:00'),
(7, 7, 5, 10, 5, 5, 'My wardrobe has never looked better!', '2026-11-03 00:48:00', '2026-11-03 00:48:00'),
(8, 8, 5, 13, 4, 3, 'Good result, took a bit longer than expected.', '2026-10-22 00:41:00', '2026-10-22 00:41:00'),
(9, 14, 4, 10, 4, 4, 'Assembled my bookshelf neatly.', '2026-11-11 23:59:00', '2026-11-11 23:59:00');

INSERT INTO `wallet_transactions` (`id`, `user_id`, `type`, `amount`, `balance_after`, `conversation_id`, `withdrawal_id`, `description`, `created_at`, `updated_at`) VALUES
(1, 2, 'topup', 150, 150, NULL, NULL, 'Top up via FPX', '2026-10-26 05:30:00', '2026-10-26 05:30:00'),
(2, 2, 'payment', -150, 0, 1, NULL, 'Payment held for Water pipe repair with Ahmad Faizal', '2026-10-26 06:30:00', '2026-10-26 06:30:00'),
(3, 6, 'earning', 135, 135, 1, NULL, 'Earning from Water pipe repair (RM 150 less RM 15 commission)', '2026-10-28 03:30:00', '2026-10-28 03:30:00'),
(4, 2, 'topup', 60, 60, NULL, NULL, 'Top up via FPX', '2026-11-07 05:23:00', '2026-11-07 05:23:00'),
(5, 2, 'payment', -60, 0, 2, NULL, 'Payment held for House cleaning with Nurul Aina', '2026-11-07 06:23:00', '2026-11-07 06:23:00'),
(6, 8, 'earning', 54, 54, 2, NULL, 'Earning from House cleaning (RM 60 less RM 6 commission)', '2026-11-09 03:23:00', '2026-11-09 03:23:00'),
(7, 3, 'topup', 120, 120, NULL, NULL, 'Top up via FPX', '2026-10-16 05:16:00', '2026-10-16 05:16:00'),
(8, 3, 'payment', -120, 0, 3, NULL, 'Payment held for Air conditioner repair with Lim Wei Jie', '2026-10-16 06:16:00', '2026-10-16 06:16:00'),
(9, 7, 'earning', 108, 108, 3, NULL, 'Earning from Air conditioner repair (RM 120 less RM 12 commission)', '2026-10-18 03:16:00', '2026-10-18 03:16:00'),
(10, 3, 'topup', 70, 70, NULL, NULL, 'Top up via FPX', '2026-11-13 05:09:00', '2026-11-13 05:09:00'),
(11, 3, 'payment', -70, 0, 4, NULL, 'Payment held for Drain unclogging with Hafiz Rahman', '2026-11-13 06:09:00', '2026-11-13 06:09:00'),
(12, 11, 'earning', 63, 63, 4, NULL, 'Earning from Drain unclogging (RM 70 less RM 7 commission)', '2026-11-15 03:09:00', '2026-11-15 03:09:00'),
(13, 4, 'topup', 160, 160, NULL, NULL, 'Top up via FPX', '2026-10-13 05:02:00', '2026-10-13 05:02:00'),
(14, 4, 'payment', -160, 0, 5, NULL, 'Payment held for Air conditioner repair with Rajesh Kumar', '2026-10-13 06:02:00', '2026-10-13 06:02:00'),
(15, 9, 'earning', 144, 144, 5, NULL, 'Earning from Air conditioner repair (RM 160 less RM 16 commission)', '2026-10-15 03:02:00', '2026-10-15 03:02:00'),
(16, 4, 'topup', 200, 200, NULL, NULL, 'Top up via FPX', '2026-10-24 04:55:00', '2026-10-24 04:55:00'),
(17, 4, 'payment', -200, 0, 6, NULL, 'Payment held for Electrical repair with Tan Mei Ling', '2026-10-24 05:55:00', '2026-10-24 05:55:00'),
(18, 12, 'earning', 180, 180, 6, NULL, 'Earning from Electrical repair (RM 200 less RM 20 commission)', '2026-10-26 02:55:00', '2026-10-26 02:55:00'),
(19, 5, 'topup', 65, 65, NULL, NULL, 'Top up via FPX', '2026-10-31 04:48:00', '2026-10-31 04:48:00'),
(20, 5, 'payment', -65, 0, 7, NULL, 'Payment held for Tidying & organizing with Jenny Ripin', '2026-10-31 05:48:00', '2026-10-31 05:48:00'),
(21, 10, 'earning', 59, 59, 7, NULL, 'Earning from Tidying & organizing (RM 65 less RM 6 commission)', '2026-11-02 02:48:00', '2026-11-02 02:48:00'),
(22, 5, 'topup', 95, 95, NULL, NULL, 'Top up via FPX', '2026-10-19 04:41:00', '2026-10-19 04:41:00'),
(23, 5, 'payment', -95, 0, 8, NULL, 'Payment held for Air conditioner repair with Zulkifli Ismail', '2026-10-19 05:41:00', '2026-10-19 05:41:00'),
(24, 13, 'earning', 85, 85, 8, NULL, 'Earning from Air conditioner repair (RM 95 less RM 10 commission)', '2026-10-21 02:41:00', '2026-10-21 02:41:00'),
(25, 2, 'topup', 140, 140, NULL, NULL, 'Top up via FPX', '2026-10-28 04:34:00', '2026-10-28 04:34:00'),
(26, 2, 'payment', -140, 0, 9, NULL, 'Payment held for Water pipe repair with Rajesh Kumar', '2026-10-28 05:34:00', '2026-10-28 05:34:00'),
(27, 4, 'topup', 50, 50, NULL, NULL, 'Top up via FPX', '2026-11-09 03:59:00', '2026-11-09 03:59:00'),
(28, 4, 'payment', -50, 0, 14, NULL, 'Payment held for Furniture assembly with Jenny Ripin', '2026-11-09 04:59:00', '2026-11-09 04:59:00'),
(29, 10, 'earning', 45, 104, 14, NULL, 'Earning from Furniture assembly (RM 50 less RM 5 commission)', '2026-11-11 01:59:00', '2026-11-11 01:59:00'),
(30, 5, 'topup', 80, 80, NULL, NULL, 'Top up via FPX', '2026-10-23 03:52:00', '2026-10-23 03:52:00'),
(31, 5, 'payment', -80, 0, 15, NULL, 'Payment held for Painting with Hafiz Rahman', '2026-10-23 04:52:00', '2026-10-23 04:52:00'),
(32, 5, 'refund', 80, 80, 15, NULL, 'Refund: the request was cancelled', '2026-10-23 23:52:00', '2026-10-23 23:52:00'),
(33, 2, 'topup', 300, 300, NULL, NULL, 'Top up via FPX', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(34, 3, 'topup', 100, 100, NULL, NULL, 'Top up via FPX', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(35, 4, 'topup', 300, 300, NULL, NULL, 'Top up via FPX', '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(36, 5, 'topup', 300, 380, NULL, NULL, 'Top up via FPX', '2026-11-15 01:30:00', '2026-11-15 01:30:00');

INSERT INTO `message_flags` (`id`, `message_id`, `conversation_id`, `risk`, `reasons`, `source`, `status`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 92, 11, 'high', '["Asks to pay or transfer before the job", "Asks for a deposit or advance payment", "Mentions transfers or e-wallets", "Shares a bank account number", "Shares a long number (possible bank account)", "Shares a phone number", "Wants to chat outside Servora"]', 'keywords', 'open', NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00'),
(2, 94, 12, 'high', '["Unsafe or inappropriate questions to the customer"]', 'keywords', 'open', NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00');

INSERT INTO `support_tickets` (`id`, `code`, `user_id`, `name`, `email`, `subject`, `message`, `status`, `reply`, `replied_by`, `replied_at`, `created_at`, `updated_at`) VALUES
(1, 'SV-TEST01', 14, 'Sam', 'suspended@servora.test', 'My account is suspended', 'I cannot log in. Why was my account suspended? I think it was a mistake.', 'open', NULL, NULL, NULL, '2026-11-15 01:30:00', '2026-11-15 01:30:00');

INSERT INTO `support_messages` (`support_ticket_id`, `sender_role`, `sender_id`, `body`, `created_at`, `updated_at`)
SELECT `id`, 'user', `user_id`, `message`, `created_at`, `created_at` FROM `support_tickets`;

-- ---------------------------------------------------------------
-- v12: file / photo upload (chat attachments + refund evidence)
-- ---------------------------------------------------------------
ALTER TABLE `messages`
  ADD COLUMN `attachment_path` VARCHAR(255) NULL AFTER `body`,
  ADD COLUMN `attachment_name` VARCHAR(150) NULL AFTER `attachment_path`;

DROP TABLE IF EXISTS `refund_attachments`;
CREATE TABLE `refund_attachments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` BIGINT UNSIGNED NOT NULL,
  `path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `refund_attachments_conversation_id_foreign` (`conversation_id`),
  CONSTRAINT `refund_attachments_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v13: e-wallet QR top up requests
DROP TABLE IF EXISTS `topup_requests`;
CREATE TABLE `topup_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `amount` INT UNSIGNED NOT NULL,
  `method` VARCHAR(20) NOT NULL DEFAULT 'ewallet',
  `proof_path` VARCHAR(255) NOT NULL,
  `proof_name` VARCHAR(150) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `admin_note` VARCHAR(255) NULL DEFAULT NULL,
  `reviewed_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `topup_requests_status_index` (`status`),
  KEY `topup_requests_user_id_foreign` (`user_id`),
  KEY `topup_requests_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `topup_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `topup_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- v5: sample providers, 4-5 more for each state (password: password)
START TRANSACTION;

-- Johor
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Shahrul Osman','provider01@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000001','Johor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','12 years of experience helping homes in Johor Bahru. I arrive on time, explain the problem clearly and quote a fair price before starting.','Johor','Johor Bahru',12,'LIC-70001',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,48,30,NOW(),NOW() FROM users WHERE email='provider01@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,145,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider01@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider01@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Ng Shu Fen','provider02@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000002','Johor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','15 years of experience helping homes in Batu Pahat. I arrive on time, explain the problem clearly and quote a fair price before starting.','Johor','Batu Pahat',15,'LIC-70002',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,19,25,NOW(),NOW() FROM users WHERE email='provider02@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,105,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider02@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider02@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Vijay Subramaniam','provider03@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000003','Johor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','10 years of experience helping homes in Muar. I arrive on time, explain the problem clearly and quote a fair price before starting.','Johor','Muar',10,'LIC-70003',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,59,11,NOW(),NOW() FROM users WHERE email='provider03@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider03@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider03@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Nadia Abdullah','provider04@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000004','Johor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','15 years of experience helping homes in Kluang. I arrive on time, explain the problem clearly and quote a fair price before starting.','Johor','Kluang',15,'LIC-70004',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,48,24,NOW(),NOW() FROM users WHERE email='provider04@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider04@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider04@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Wong Kok Wai','provider05@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000005','Johor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','15 years of experience helping homes in Skudai. I arrive on time, explain the problem clearly and quote a fair price before starting.','Johor','Skudai',15,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,55,30,NOW(),NOW() FROM users WHERE email='provider05@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider05@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider05@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider05@servora.test';

-- Kedah
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Shahrul Salleh','provider06@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000006','Kedah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','15 years of experience helping homes in Alor Setar. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kedah','Alor Setar',15,'LIC-70006',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,19,20,NOW(),NOW() FROM users WHERE email='provider06@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,150,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider06@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,120,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider06@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liew Boon Huat','provider07@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000007','Kedah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','8 years of experience helping homes in Sungai Petani. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kedah','Sungai Petani',8,'LIC-70007',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,47,16,NOW(),NOW() FROM users WHERE email='provider07@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,145,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider07@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,180,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider07@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Ganesh Rao','provider08@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000008','Kedah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','12 years of experience helping homes in Kulim. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kedah','Kulim',12,'LIC-70008',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,12,16,NOW(),NOW() FROM users WHERE email='provider08@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider08@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider08@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Firdaus Hamid','provider09@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000009','Kedah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','12 years of experience helping homes in Langkawi. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kedah','Langkawi',12,'LIC-70009',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,51,19,NOW(),NOW() FROM users WHERE email='provider09@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,155,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider09@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider09@servora.test';

-- Kelantan
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Aiman Ibrahim','provider10@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000010','Kelantan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','4 years of experience helping homes in Kota Bharu. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kelantan','Kota Bharu',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,38,16,NOW(),NOW() FROM users WHERE email='provider10@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider10@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider10@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Yap Mei Yee','provider11@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000011','Kelantan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','11 years of experience helping homes in Pasir Mas. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kelantan','Pasir Mas',11,'LIC-70011',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,22,17,NOW(),NOW() FROM users WHERE email='provider11@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider11@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,170,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider11@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Lakshmi Nathan','provider12@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000012','Kelantan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','10 years of experience helping homes in Tanah Merah. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kelantan','Tanah Merah',10,'LIC-70012',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,20,23,NOW(),NOW() FROM users WHERE email='provider12@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider12@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider12@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Farhana Abdullah','provider13@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000013','Kelantan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','3 years of experience helping homes in Machang. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kelantan','Machang',3,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,32,25,NOW(),NOW() FROM users WHERE email='provider13@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider13@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider13@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Teoh Jia Hao','provider14@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000014','Kelantan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','13 years of experience helping homes in Bachok. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kelantan','Bachok',13,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,32,6,NOW(),NOW() FROM users WHERE email='provider14@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,75,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider14@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider14@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider14@servora.test';

-- Kuala Lumpur
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liyana Osman','provider15@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000015','Kuala Lumpur',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','4 years of experience helping homes in Cheras. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kuala Lumpur','Cheras',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,51,18,NOW(),NOW() FROM users WHERE email='provider15@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider15@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider15@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Ng Chee Keong','provider16@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000016','Kuala Lumpur',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','10 years of experience helping homes in Kepong. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kuala Lumpur','Kepong',10,'LIC-70016',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,50,26,NOW(),NOW() FROM users WHERE email='provider16@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider16@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,190,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider16@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Mahendran Siva','provider17@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000017','Kuala Lumpur',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','5 years of experience helping homes in Bangsar. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kuala Lumpur','Bangsar',5,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,51,20,NOW(),NOW() FROM users WHERE email='provider17@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider17@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider17@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Syafiq Salleh','provider18@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000018','Kuala Lumpur',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','11 years of experience helping homes in Setapak. I arrive on time, explain the problem clearly and quote a fair price before starting.','Kuala Lumpur','Setapak',11,'LIC-70018',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,51,23,NOW(),NOW() FROM users WHERE email='provider18@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,120,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider18@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider18@servora.test';

-- Labuan
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Stella Majalap','provider19@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000019','Labuan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','5 years of experience helping homes in Victoria. I arrive on time, explain the problem clearly and quote a fair price before starting.','Labuan','Victoria',5,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,15,30,NOW(),NOW() FROM users WHERE email='provider19@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider19@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider19@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Irfan Abdullah','provider20@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000020','Labuan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','3 years of experience helping homes in Layang-Layangan. I arrive on time, explain the problem clearly and quote a fair price before starting.','Labuan','Layang-Layangan',3,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,32,25,NOW(),NOW() FROM users WHERE email='provider20@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider20@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider20@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liew Jia Hao','provider21@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000021','Labuan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','9 years of experience helping homes in Rancha-Rancha. I arrive on time, explain the problem clearly and quote a fair price before starting.','Labuan','Rancha-Rancha',9,'LIC-70021',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,57,15,NOW(),NOW() FROM users WHERE email='provider21@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider21@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider21@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Dayang Rosnah','provider22@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000022','Labuan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','4 years of experience helping homes in Batu Arang. I arrive on time, explain the problem clearly and quote a fair price before starting.','Labuan','Batu Arang',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,24,8,NOW(),NOW() FROM users WHERE email='provider22@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider22@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider22@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Shahrul Mansor','provider23@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000023','Labuan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','11 years of experience helping homes in Kiamsam. I arrive on time, explain the problem clearly and quote a fair price before starting.','Labuan','Kiamsam',11,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,49,7,NOW(),NOW() FROM users WHERE email='provider23@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider23@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider23@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider23@servora.test';

-- Melaka
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Syafiq Hassan','provider24@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000024','Melaka',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','7 years of experience helping homes in Melaka City. I arrive on time, explain the problem clearly and quote a fair price before starting.','Melaka','Melaka City',7,'LIC-70024',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,26,9,NOW(),NOW() FROM users WHERE email='provider24@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,115,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider24@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider24@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liew Pei Shan','provider25@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000025','Melaka',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','15 years of experience helping homes in Ayer Keroh. I arrive on time, explain the problem clearly and quote a fair price before starting.','Melaka','Ayer Keroh',15,'LIC-70025',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,35,12,NOW(),NOW() FROM users WHERE email='provider25@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,110,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider25@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,125,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider25@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Suresh Menon','provider26@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000026','Melaka',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','8 years of experience helping homes in Alor Gajah. I arrive on time, explain the problem clearly and quote a fair price before starting.','Melaka','Alor Gajah',8,'LIC-70026',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,37,27,NOW(),NOW() FROM users WHERE email='provider26@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider26@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider26@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Shahrul Razak','provider27@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000027','Melaka',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','12 years of experience helping homes in Jasin. I arrive on time, explain the problem clearly and quote a fair price before starting.','Melaka','Jasin',12,'LIC-70027',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,57,11,NOW(),NOW() FROM users WHERE email='provider27@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,110,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider27@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,75,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider27@servora.test';

-- Negeri Sembilan
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Irfan Salleh','provider28@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000028','Negeri Sembilan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','14 years of experience helping homes in Seremban. I arrive on time, explain the problem clearly and quote a fair price before starting.','Negeri Sembilan','Seremban',14,'LIC-70028',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,20,23,NOW(),NOW() FROM users WHERE email='provider28@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider28@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider28@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Chan Li Ting','provider29@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000029','Negeri Sembilan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','9 years of experience helping homes in Nilai. I arrive on time, explain the problem clearly and quote a fair price before starting.','Negeri Sembilan','Nilai',9,'LIC-70029',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,10,7,NOW(),NOW() FROM users WHERE email='provider29@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider29@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,175,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider29@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Kavitha Raj','provider30@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000030','Negeri Sembilan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','12 years of experience helping homes in Port Dickson. I arrive on time, explain the problem clearly and quote a fair price before starting.','Negeri Sembilan','Port Dickson',12,'LIC-70030',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,54,14,NOW(),NOW() FROM users WHERE email='provider30@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider30@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider30@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Zarina Zainal','provider31@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000031','Negeri Sembilan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','8 years of experience helping homes in Kuala Pilah. I arrive on time, explain the problem clearly and quote a fair price before starting.','Negeri Sembilan','Kuala Pilah',8,'LIC-70031',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,26,6,NOW(),NOW() FROM users WHERE email='provider31@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,115,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider31@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider31@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Teoh Shu Fen','provider32@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000032','Negeri Sembilan',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','4 years of experience helping homes in Senawang. I arrive on time, explain the problem clearly and quote a fair price before starting.','Negeri Sembilan','Senawang',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,60,6,NOW(),NOW() FROM users WHERE email='provider32@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider32@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider32@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider32@servora.test';

-- Pahang
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Azlan Ibrahim','provider33@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000033','Pahang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','6 years of experience helping homes in Kuantan. I arrive on time, explain the problem clearly and quote a fair price before starting.','Pahang','Kuantan',6,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,24,24,NOW(),NOW() FROM users WHERE email='provider33@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider33@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider33@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Tan Chee Keong','provider34@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000034','Pahang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','4 years of experience helping homes in Temerloh. I arrive on time, explain the problem clearly and quote a fair price before starting.','Pahang','Temerloh',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,11,16,NOW(),NOW() FROM users WHERE email='provider34@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider34@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider34@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Sharmila Chandran','provider35@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000035','Pahang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','11 years of experience helping homes in Bentong. I arrive on time, explain the problem clearly and quote a fair price before starting.','Pahang','Bentong',11,'LIC-70035',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,32,6,NOW(),NOW() FROM users WHERE email='provider35@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,75,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider35@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider35@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Aiman Abdullah','provider36@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000036','Pahang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','14 years of experience helping homes in Raub. I arrive on time, explain the problem clearly and quote a fair price before starting.','Pahang','Raub',14,'LIC-70036',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,8,15,NOW(),NOW() FROM users WHERE email='provider36@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider36@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider36@servora.test';

-- Penang
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Firdaus Hassan','provider37@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000037','Penang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','5 years of experience helping homes in George Town. I arrive on time, explain the problem clearly and quote a fair price before starting.','Penang','George Town',5,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,60,26,NOW(),NOW() FROM users WHERE email='provider37@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider37@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider37@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Yap Chee Keong','provider38@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000038','Penang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','3 years of experience helping homes in Bayan Lepas. I arrive on time, explain the problem clearly and quote a fair price before starting.','Penang','Bayan Lepas',3,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,27,13,NOW(),NOW() FROM users WHERE email='provider38@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider38@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider38@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Shanti Devan','provider39@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000039','Penang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','12 years of experience helping homes in Butterworth. I arrive on time, explain the problem clearly and quote a fair price before starting.','Penang','Butterworth',12,'LIC-70039',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,57,12,NOW(),NOW() FROM users WHERE email='provider39@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider39@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider39@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Khairul Mansor','provider40@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000040','Penang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','8 years of experience helping homes in Bukit Mertajam. I arrive on time, explain the problem clearly and quote a fair price before starting.','Penang','Bukit Mertajam',8,'LIC-70040',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,44,6,NOW(),NOW() FROM users WHERE email='provider40@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,200,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider40@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider40@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Tan Kok Wai','provider41@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000041','Penang',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','11 years of experience helping homes in Air Itam. I arrive on time, explain the problem clearly and quote a fair price before starting.','Penang','Air Itam',11,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,13,22,NOW(),NOW() FROM users WHERE email='provider41@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider41@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider41@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider41@servora.test';

-- Perak
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Aiman Osman','provider42@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000042','Perak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','3 years of experience helping homes in Ipoh. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perak','Ipoh',3,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,28,6,NOW(),NOW() FROM users WHERE email='provider42@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider42@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider42@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liew Mei Yee','provider43@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000043','Perak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','15 years of experience helping homes in Taiping. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perak','Taiping',15,'LIC-70043',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,10,15,NOW(),NOW() FROM users WHERE email='provider43@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,180,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider43@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,145,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider43@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Meena Pillai','provider44@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000044','Perak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','11 years of experience helping homes in Teluk Intan. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perak','Teluk Intan',11,'LIC-70044',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,58,26,NOW(),NOW() FROM users WHERE email='provider44@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider44@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider44@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Danial Yusof','provider45@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000045','Perak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','6 years of experience helping homes in Sitiawan. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perak','Sitiawan',6,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,30,17,NOW(),NOW() FROM users WHERE email='provider45@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider45@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,75,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider45@servora.test';

-- Perlis
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Shahrul Abdullah','provider46@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000046','Perlis',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','14 years of experience helping homes in Kangar. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perlis','Kangar',14,'LIC-70046',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,14,19,NOW(),NOW() FROM users WHERE email='provider46@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider46@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider46@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Goh Chee Keong','provider47@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000047','Perlis',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','5 years of experience helping homes in Arau. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perlis','Arau',5,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,20,16,NOW(),NOW() FROM users WHERE email='provider47@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider47@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider47@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Kumaran Velu','provider48@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000048','Perlis',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','14 years of experience helping homes in Padang Besar. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perlis','Padang Besar',14,'LIC-70048',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,56,20,NOW(),NOW() FROM users WHERE email='provider48@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider48@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,75,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider48@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liyana Ibrahim','provider49@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000049','Perlis',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','14 years of experience helping homes in Kuala Perlis. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perlis','Kuala Perlis',14,'LIC-70049',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,29,27,NOW(),NOW() FROM users WHERE email='provider49@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,145,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider49@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider49@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Tan Boon Huat','provider50@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000050','Perlis',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','2 years of experience helping homes in Beseri. I arrive on time, explain the problem clearly and quote a fair price before starting.','Perlis','Beseri',2,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,35,21,NOW(),NOW() FROM users WHERE email='provider50@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider50@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider50@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider50@servora.test';

-- Putrajaya
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Amirul Mansor','provider51@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000051','Putrajaya',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','4 years of experience helping homes in Precinct 8. I arrive on time, explain the problem clearly and quote a fair price before starting.','Putrajaya','Precinct 8',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,24,7,NOW(),NOW() FROM users WHERE email='provider51@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider51@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider51@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Tan Zhi Yang','provider52@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000052','Putrajaya',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','13 years of experience helping homes in Precinct 9. I arrive on time, explain the problem clearly and quote a fair price before starting.','Putrajaya','Precinct 9',13,'LIC-70052',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,52,25,NOW(),NOW() FROM users WHERE email='provider52@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,145,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider52@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider52@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Revathi Gopal','provider53@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000053','Putrajaya',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','2 years of experience helping homes in Precinct 11. I arrive on time, explain the problem clearly and quote a fair price before starting.','Putrajaya','Precinct 11',2,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,54,26,NOW(),NOW() FROM users WHERE email='provider53@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider53@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,75,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider53@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Nadia Osman','provider54@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000054','Putrajaya',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','5 years of experience helping homes in Precinct 15. I arrive on time, explain the problem clearly and quote a fair price before starting.','Putrajaya','Precinct 15',5,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,36,5,NOW(),NOW() FROM users WHERE email='provider54@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider54@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,50,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider54@servora.test';

-- Sabah
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Ronald Gunsalam','provider55@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000055','Sabah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','7 years of experience helping homes in Kota Kinabalu. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sabah','Kota Kinabalu',7,'LIC-70055',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,38,21,NOW(),NOW() FROM users WHERE email='provider55@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider55@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,105,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider55@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liyana Salleh','provider56@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000056','Sabah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','12 years of experience helping homes in Sandakan. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sabah','Sandakan',12,'LIC-70056',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,19,24,NOW(),NOW() FROM users WHERE email='provider56@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider56@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,160,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider56@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Teoh Zhi Yang','provider57@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000057','Sabah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','10 years of experience helping homes in Tawau. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sabah','Tawau',10,'LIC-70057',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,52,5,NOW(),NOW() FROM users WHERE email='provider57@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider57@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider57@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Jeffrey Linggi','provider58@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000058','Sabah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','9 years of experience helping homes in Lahad Datu. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sabah','Lahad Datu',9,'LIC-70058',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,57,16,NOW(),NOW() FROM users WHERE email='provider58@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,200,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider58@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,55,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider58@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Farhana Ibrahim','provider59@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000059','Sabah',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','12 years of experience helping homes in Penampang. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sabah','Penampang',12,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,23,23,NOW(),NOW() FROM users WHERE email='provider59@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider59@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider59@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider59@servora.test';

-- Sarawak
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Angela Ubang','provider60@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000060','Sarawak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','4 years of experience helping homes in Kuching. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sarawak','Kuching',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,51,10,NOW(),NOW() FROM users WHERE email='provider60@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,100,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider60@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider60@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Syafiq Zainal','provider61@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000061','Sarawak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','12 years of experience helping homes in Miri. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sarawak','Miri',12,'LIC-70061',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,14,24,NOW(),NOW() FROM users WHERE email='provider61@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,160,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider61@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider61@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Teoh Boon Huat','provider62@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000062','Sarawak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','15 years of experience helping homes in Sibu. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sarawak','Sibu',15,'LIC-70062',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,41,20,NOW(),NOW() FROM users WHERE email='provider62@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider62@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider62@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Michael Jilan','provider63@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000063','Sarawak',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','15 years of experience helping homes in Bintulu. I arrive on time, explain the problem clearly and quote a fair price before starting.','Sarawak','Bintulu',15,'LIC-70063',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,33,21,NOW(),NOW() FROM users WHERE email='provider63@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,110,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider63@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider63@servora.test';

-- Selangor
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Aisyah Yusof','provider64@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000064','Selangor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','5 years of experience helping homes in Petaling Jaya. I arrive on time, explain the problem clearly and quote a fair price before starting.','Selangor','Petaling Jaya',5,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,48,15,NOW(),NOW() FROM users WHERE email='provider64@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider64@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider64@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Yap Li Ting','provider65@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000065','Selangor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','6 years of experience helping homes in Shah Alam. I arrive on time, explain the problem clearly and quote a fair price before starting.','Selangor','Shah Alam',6,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,57,30,NOW(),NOW() FROM users WHERE email='provider65@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider65@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider65@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Dinesh Maniam','provider66@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000066','Selangor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','8 years of experience helping homes in Subang Jaya. I arrive on time, explain the problem clearly and quote a fair price before starting.','Selangor','Subang Jaya',8,'LIC-70066',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,35,23,NOW(),NOW() FROM users WHERE email='provider66@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,50,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider66@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider66@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Shahrul Ibrahim','provider67@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000067','Selangor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','2 years of experience helping homes in Klang. I arrive on time, explain the problem clearly and quote a fair price before starting.','Selangor','Klang',2,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,14,22,NOW(),NOW() FROM users WHERE email='provider67@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider67@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,65,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider67@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Liew Zhi Yang','provider68@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000068','Selangor',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Handyman for drains, furniture and painting','8 years of experience helping homes in Kajang. I arrive on time, explain the problem clearly and quote a fair price before starting.','Selangor','Kajang',8,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,40,14,NOW(),NOW() FROM users WHERE email='provider68@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider68@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider68@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,95,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider68@servora.test';

-- Terengganu
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Hakim Yusof','provider69@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000069','Terengganu',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Plumber for pipe leaks and blocked drains','12 years of experience helping homes in Kuala Terengganu. I arrive on time, explain the problem clearly and quote a fair price before starting.','Terengganu','Kuala Terengganu',12,'LIC-70069',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,13,7,NOW(),NOW() FROM users WHERE email='provider69@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,120,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Water pipe repair' WHERE u.email='provider69@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,90,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Drain unclogging' WHERE u.email='provider69@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Wong Jia Hao','provider70@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000070','Terengganu',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Aircond service and electrical repair','4 years of experience helping homes in Kemaman. I arrive on time, explain the problem clearly and quote a fair price before starting.','Terengganu','Kemaman',4,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,49,10,NOW(),NOW() FROM users WHERE email='provider70@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Air conditioner repair' WHERE u.email='provider70@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Electrical repair' WHERE u.email='provider70@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Arun Selvam','provider71@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000071','Terengganu',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Home cleaning and tidying','8 years of experience helping homes in Dungun. I arrive on time, explain the problem clearly and quote a fair price before starting.','Terengganu','Dungun',8,'LIC-70071',1,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,41,10,NOW(),NOW() FROM users WHERE email='provider71@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,80,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='House cleaning' WHERE u.email='provider71@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,60,'expert',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Tidying & organizing' WHERE u.email='provider71@servora.test';
INSERT IGNORE INTO users (name,email,password,role,phone,state,is_active,created_at,updated_at) VALUES ('Firdaus Yusof','provider72@servora.test','$2y$10$5W4ITHFeqKqqtDkBfUzBOO7Yvr9Bon4BKX5FrVm3/pLNnVGoBscVu','provider','0100000072','Terengganu',1,NOW(),NOW());
INSERT IGNORE INTO provider_profiles (user_id,headline,bio,state,city,years_experience,license_number,license_verified,work_days,work_from,work_to,is_published,response_avg_minutes,response_samples,created_at,updated_at) SELECT id,'Painting and furniture assembly','2 years of experience helping homes in Besut. I arrive on time, explain the problem clearly and quote a fair price before starting.','Terengganu','Besut',2,NULL,0,'["mon", "tue", "wed", "thu", "fri", "sat"]','08:00:00','18:00:00',1,27,24,NOW(),NOW() FROM users WHERE email='provider72@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,70,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Painting' WHERE u.email='provider72@servora.test';
INSERT IGNORE INTO provider_skills (provider_profile_id,skill_id,price,level,created_at,updated_at) SELECT p.id,s.id,85,'experienced',NOW(),NOW() FROM provider_profiles p JOIN users u ON u.id=p.user_id JOIN skills s ON s.name='Furniture assembly' WHERE u.email='provider72@servora.test';

COMMIT;
