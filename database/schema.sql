-- =============================================================================
-- Inventory Lite SaaS — Multi-Tenant MySQL Schema (PHP + MySQL Rebuild)
-- Charset: utf8mb4 / Engine: InnoDB / Strict Foreign Keys & Tenant Isolation
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `inventory_lite_saas`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `inventory_lite_saas`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Users
CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(32) NULL,
  `avatar_url` VARCHAR(255) NULL,
  `account_status` ENUM('ACTIVE','BLOCKED') NOT NULL DEFAULT 'ACTIVE',
  `platform_role` ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  `active_business_id` BIGINT UNSIGNED NULL,
  `onboarding_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `theme` ENUM('light','dark','system') NOT NULL DEFAULT 'light',
  `language` ENUM('en','ne') NOT NULL DEFAULT 'en',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Businesses (Top-level Tenant Entities)
CREATE TABLE IF NOT EXISTS `businesses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(160) NOT NULL,
  `owner_id` BIGINT UNSIGNED NOT NULL,
  `phone` VARCHAR(32) NULL,
  `email` VARCHAR(191) NULL,
  `address` VARCHAR(255) NULL,
  `tax_registration_type` ENUM('NONE','PAN','VAT') NOT NULL DEFAULT 'NONE',
  `pan_number` VARCHAR(32) NULL,
  `vat_number` VARCHAR(32) NULL,
  `vat_rate` DECIMAL(5,2) NOT NULL DEFAULT 13.00,
  `currency` ENUM('NPR','USD','EUR','INR') NOT NULL DEFAULT 'NPR',
  `timezone` VARCHAR(64) NOT NULL DEFAULT 'Asia/Kathmandu',
  `date_format` VARCHAR(32) NOT NULL DEFAULT 'BS_AD',
  `invoice_footer` TEXT NULL,
  `logo_url` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_businesses_owner` (`owner_id`),
  CONSTRAINT `fk_businesses_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Subscriptions (Platform Billing / Plan Entitlements)
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `plan` ENUM('trial','starter','growth','enterprise') NOT NULL DEFAULT 'trial',
  `status` ENUM('trial','active','past_due','suspended','cancelled') NOT NULL DEFAULT 'trial',
  `price_npr` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `max_users` INT UNSIGNED NOT NULL DEFAULT 1,
  `max_products` INT UNSIGNED NOT NULL DEFAULT 0,
  `payment_status` ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `trial_ends_at` DATETIME NULL,
  `current_period_start` DATE NULL,
  `current_period_end` DATE NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subscription_business` (`business_id`),
  CONSTRAINT `fk_subscription_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Business Members (RBAC)
CREATE TABLE IF NOT EXISTS `business_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role` ENUM('owner','admin','staff','auditor') NOT NULL DEFAULT 'staff',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member_business_user` (`business_id`, `user_id`),
  KEY `idx_member_user` (`user_id`),
  CONSTRAINT `fk_members_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Financial Year Sequences (Nepal Shrawan–Ashadh sequential numbering)
CREATE TABLE IF NOT EXISTS `financial_sequences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `document_type` ENUM('SALE','INVOICE','PURCHASE','SALES_RETURN','CREDIT_NOTE','DEBIT_NOTE') NOT NULL,
  `fiscal_year` VARCHAR(16) NOT NULL,
  `next_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seq_biz_type_fy` (`business_id`, `document_type`, `fiscal_year`),
  CONSTRAINT `fk_seq_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_biz_name` (`business_id`, `name`),
  KEY `idx_categories_biz` (`business_id`),
  CONSTRAINT `fk_categories_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Products
CREATE TABLE IF NOT EXISTS `products` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `category_id` BIGINT UNSIGNED NULL,
  `name` VARCHAR(160) NOT NULL,
  `sku` VARCHAR(64) NOT NULL,
  `barcode` VARCHAR(64) NULL,
  `unit` VARCHAR(32) NOT NULL DEFAULT 'pcs',
  `purchase_price` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `selling_price` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` DECIMAL(14,3) NOT NULL DEFAULT 0.000,
  `low_stock_threshold` DECIMAL(14,3) NOT NULL DEFAULT 5.000,
  `image_url` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_biz_sku` (`business_id`, `sku`),
  UNIQUE KEY `uq_products_biz_barcode` (`business_id`, `barcode`),
  KEY `idx_products_biz_name` (`business_id`, `name`),
  KEY `idx_products_biz_cat` (`business_id`, `category_id`),
  KEY `idx_products_biz_active` (`business_id`, `is_active`),
  CONSTRAINT `fk_products_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Stock Movements (Immutable Audit Trail)
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `type` ENUM('stock_in','stock_out','adjustment') NOT NULL,
  `quantity` DECIMAL(14,3) NOT NULL,
  `previous_quantity` DECIMAL(14,3) NOT NULL,
  `new_quantity` DECIMAL(14,3) NOT NULL,
  `reason` VARCHAR(255) NULL,
  `reference_type` VARCHAR(40) NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sm_biz_product` (`business_id`, `product_id`),
  KEY `idx_sm_biz_type` (`business_id`, `type`),
  KEY `idx_sm_biz_created` (`business_id`, `created_at`),
  CONSTRAINT `fk_sm_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Customers
CREATE TABLE IF NOT EXISTS `customers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(32) NULL,
  `email` VARCHAR(191) NULL,
  `address` VARCHAR(255) NULL,
  `pan_number` VARCHAR(32) NULL,
  `total_due` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_customers_biz_name` (`business_id`, `name`),
  KEY `idx_customers_biz_due` (`business_id`, `total_due`),
  CONSTRAINT `fk_customers_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Sales
CREATE TABLE IF NOT EXISTS `sales` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NULL,
  `sale_number` VARCHAR(48) NOT NULL,
  `fiscal_year` VARCHAR(16) NOT NULL,
  `idempotency_key` VARCHAR(96) NULL,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `discount_type` ENUM('fixed','percentage') NOT NULL DEFAULT 'fixed',
  `discount_value` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `taxable_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `vat_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `vat_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `vat_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `change_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('cash','eSewa','Khalti','bank_transfer','card','credit','full_udhaar','other') NOT NULL DEFAULT 'cash',
  `status` ENUM('completed','cancelled','refunded','partial_return','returned') NOT NULL DEFAULT 'completed',
  `notes` TEXT NULL,
  `due_date` DATE NULL,
  `cancelled_at` DATETIME NULL,
  `cancel_reason` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sales_biz_number` (`business_id`, `sale_number`),
  UNIQUE KEY `uq_sales_biz_idem` (`business_id`, `idempotency_key`),
  KEY `idx_sales_biz_customer` (`business_id`, `customer_id`),
  KEY `idx_sales_biz_status` (`business_id`, `status`),
  KEY `idx_sales_biz_created` (`business_id`, `created_at`),
  CONSTRAINT `fk_sales_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Sale Items (Snapshots preserve historical pricing/names)
CREATE TABLE IF NOT EXISTS `sale_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NULL,
  `product_name_snapshot` VARCHAR(160) NOT NULL,
  `unit_snapshot` VARCHAR(32) NOT NULL DEFAULT 'pcs',
  `quantity` DECIMAL(14,3) NOT NULL,
  `unit_cost_snapshot` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `unit_price` DECIMAL(14,2) NOT NULL,
  `discount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_si_biz_sale` (`business_id`, `sale_id`),
  KEY `idx_si_biz_product` (`business_id`, `product_id`),
  CONSTRAINT `fk_si_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_si_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_si_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Invoices
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `invoice_number` VARCHAR(48) NOT NULL,
  `fiscal_year` VARCHAR(16) NOT NULL,
  `status` ENUM('ISSUED','LOCKED','VOIDED') NOT NULL DEFAULT 'ISSUED',
  `issue_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `due_date` DATE NULL,
  `voided_at` DATETIME NULL,
  `void_reason` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_biz_number` (`business_id`, `invoice_number`),
  UNIQUE KEY `uq_invoices_biz_sale` (`business_id`, `sale_id`),
  KEY `idx_invoices_biz_date` (`business_id`, `issue_date`),
  CONSTRAINT `fk_invoices_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invoices_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Customer Payments (Udhaar collections & sale payments)
CREATE TABLE IF NOT EXISTS `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NULL,
  `sale_id` BIGINT UNSIGNED NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `payment_method` ENUM('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'cash',
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reference_number` VARCHAR(96) NULL,
  `notes` VARCHAR(255) NULL,
  `status` ENUM('POSTED','VOIDED') NOT NULL DEFAULT 'POSTED',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_biz_customer` (`business_id`, `customer_id`),
  KEY `idx_payments_biz_sale` (`business_id`, `sale_id`),
  KEY `idx_payments_biz_date` (`business_id`, `payment_date`),
  CONSTRAINT `fk_payments_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Sales Returns
CREATE TABLE IF NOT EXISTS `sales_returns` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `return_number` VARCHAR(48) NOT NULL,
  `sale_id` BIGINT UNSIGNED NOT NULL,
  `customer_id` BIGINT UNSIGNED NULL,
  `total_refund` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `refund_method` ENUM('cash','credit_adjustment','bank_transfer','digital_wallet','other') NOT NULL DEFAULT 'cash',
  `reason` VARCHAR(255) NOT NULL,
  `return_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sr_biz_num` (`business_id`, `return_number`),
  KEY `idx_sr_biz_sale` (`business_id`, `sale_id`),
  CONSTRAINT `fk_sr_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sr_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Sales Return Items
CREATE TABLE IF NOT EXISTS `sales_return_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `sales_return_id` BIGINT UNSIGNED NOT NULL,
  `sale_item_id` BIGINT UNSIGNED NULL,
  `product_id` BIGINT UNSIGNED NULL,
  `product_name_snapshot` VARCHAR(160) NOT NULL,
  `quantity` DECIMAL(14,3) NOT NULL,
  `unit_price` DECIMAL(14,2) NOT NULL,
  `total` DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sri_return` (`sales_return_id`),
  CONSTRAINT `fk_sri_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sri_return` FOREIGN KEY (`sales_return_id`) REFERENCES `sales_returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Suppliers
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(32) NULL,
  `email` VARCHAR(191) NULL,
  `address` VARCHAR(255) NULL,
  `pan_vat_number` VARCHAR(32) NULL,
  `notes` TEXT NULL,
  `status` ENUM('active','archived') NOT NULL DEFAULT 'active',
  `total_purchases` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_paid` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `outstanding_payable` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_suppliers_biz_name` (`business_id`, `name`),
  CONSTRAINT `fk_suppliers_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Purchases
CREATE TABLE IF NOT EXISTS `purchases` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `purchase_number` VARCHAR(48) NOT NULL,
  `supplier_invoice_number` VARCHAR(64) NULL,
  `purchase_date` DATE NOT NULL,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `vat_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('cash','eSewa','Khalti','bank_transfer','card','credit','other') NOT NULL DEFAULT 'cash',
  `status` ENUM('completed','pending','cancelled') NOT NULL DEFAULT 'completed',
  `notes` TEXT NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_purchases_biz_num` (`business_id`, `purchase_number`),
  KEY `idx_purchases_biz_supplier` (`business_id`, `supplier_id`),
  KEY `idx_purchases_biz_date` (`business_id`, `purchase_date`),
  CONSTRAINT `fk_purchases_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_purchases_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_purchases_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Purchase Items
CREATE TABLE IF NOT EXISTS `purchase_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `purchase_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NULL,
  `product_name_snapshot` VARCHAR(160) NOT NULL,
  `quantity` DECIMAL(14,3) NOT NULL,
  `purchase_price` DECIMAL(14,2) NOT NULL,
  `total` DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pi_biz_purchase` (`business_id`, `purchase_id`),
  CONSTRAINT `fk_pi_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pi_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Supplier Payments
CREATE TABLE IF NOT EXISTS `supplier_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `purchase_id` BIGINT UNSIGNED NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `payment_method` ENUM('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'cash',
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reference_number` VARCHAR(96) NULL,
  `notes` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sp_biz_supplier` (`business_id`, `supplier_id`),
  CONSTRAINT `fk_sp_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sp_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sp_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sp_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Expenses
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `expense_date` DATE NOT NULL,
  `payment_method` ENUM('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'cash',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_expenses_biz_date` (`business_id`, `expense_date`),
  KEY `idx_expenses_biz_cat` (`business_id`, `category`),
  CONSTRAINT `fk_expenses_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_expenses_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Store Assets
CREATE TABLE IF NOT EXISTS `store_assets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `serial_number` VARCHAR(80) NULL,
  `category` VARCHAR(80) NULL,
  `cost` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `purchase_date` DATE NULL,
  `status` ENUM('ACTIVE','MAINTENANCE','DISPOSED') NOT NULL DEFAULT 'ACTIVE',
  `notes` TEXT NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assets_biz` (`business_id`),
  CONSTRAINT `fk_assets_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assets_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Audit Logs (Immutable Compliance Trail)
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `entity_type` VARCHAR(48) NOT NULL,
  `entity_id` BIGINT UNSIGNED NULL,
  `entity_number` VARCHAR(64) NULL,
  `action` ENUM('CREATE','UPDATE','DELETE','VOID','REVERSE','EXPORT','PAYMENT','STOCK') NOT NULL,
  `changes` TEXT NULL,
  `performed_by` BIGINT UNSIGNED NULL,
  `performed_by_name` VARCHAR(120) NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_biz_created` (`business_id`, `created_at`),
  KEY `idx_audit_biz_entity` (`business_id`, `entity_type`),
  CONSTRAINT `fk_audit_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Platform Admin Actions (Cross-Tenant Audit Trail)
CREATE TABLE IF NOT EXISTS `platform_actions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_user_id` BIGINT UNSIGNED NULL,
  `actor_name` VARCHAR(120) NULL,
  `action` VARCHAR(64) NOT NULL,
  `target_type` VARCHAR(48) NOT NULL,
  `target_id` BIGINT UNSIGNED NULL,
  `target_name` VARCHAR(160) NULL,
  `details` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_platform_actions_created` (`created_at`),
  KEY `idx_platform_actions_target` (`target_type`, `target_id`),
  CONSTRAINT `fk_platform_actions_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. Contact / Newsletter Leads (Public Landing Page)
CREATE TABLE IF NOT EXISTS `leads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('contact','subscribe') NOT NULL DEFAULT 'contact',
  `name` VARCHAR(120) NULL,
  `email` VARCHAR(191) NOT NULL,
  `phone` VARCHAR(32) NULL,
  `message` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
