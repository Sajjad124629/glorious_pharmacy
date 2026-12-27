-- Offline POS Sync Support SQL for Pharmacy Database
-- Run this SQL directly on your online MySQL / phpMyAdmin database.

ALTER TABLE `transactions`
  ADD COLUMN `offline_sale_uuid` VARCHAR(64) NULL AFTER `invoice_token`,
  ADD COLUMN `offline_invoice_no` VARCHAR(64) NULL AFTER `offline_sale_uuid`,
  ADD COLUMN `is_offline_synced` TINYINT(1) NOT NULL DEFAULT 0 AFTER `offline_invoice_no`,
  ADD COLUMN `synced_at` TIMESTAMP NULL DEFAULT NULL AFTER `is_offline_synced`,
  ADD UNIQUE KEY `transactions_offline_sale_uuid_unique` (`offline_sale_uuid`),
  ADD KEY `transactions_offline_invoice_no_index` (`offline_invoice_no`);

ALTER TABLE `contacts`
  ADD COLUMN `offline_contact_uuid` VARCHAR(64) NULL AFTER `contact_id`,
  ADD UNIQUE KEY `contacts_offline_contact_uuid_unique` (`offline_contact_uuid`);

CREATE TABLE IF NOT EXISTS `offline_sync_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` INT UNSIGNED NOT NULL,
  `location_id` INT UNSIGNED NULL DEFAULT NULL,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `transaction_id` INT UNSIGNED NULL DEFAULT NULL,
  `offline_sale_uuid` VARCHAR(64) NOT NULL,
  `offline_invoice_no` VARCHAR(64) NULL DEFAULT NULL,
  `server_invoice_no` VARCHAR(64) NULL DEFAULT NULL,
  `device_id` VARCHAR(64) NULL DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'synced',
  `has_negative_stock` TINYINT(1) NOT NULL DEFAULT 0,
  `negative_stock_details` LONGTEXT NULL,
  `error_message` TEXT NULL,
  `offline_created_at` TIMESTAMP NULL DEFAULT NULL,
  `synced_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `offline_sync_logs_business_id_index` (`business_id`),
  KEY `offline_sync_logs_location_id_index` (`location_id`),
  KEY `offline_sync_logs_user_id_index` (`user_id`),
  KEY `offline_sync_logs_transaction_id_index` (`transaction_id`),
  KEY `offline_sync_logs_offline_sale_uuid_index` (`offline_sale_uuid`),
  KEY `offline_sync_logs_has_negative_stock_index` (`has_negative_stock`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
