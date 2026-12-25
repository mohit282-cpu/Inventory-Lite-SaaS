<?php
declare(strict_types=1);

/**
 * Non-destructive Migration & Demo Seeder for 3Click Accounting Features
 * Adds: products.expiry_date, accounts, vouchers, quotations, quotation_items, other_incomes
 * Usage: php database/migrate_3click.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$config = require __DIR__ . '/../config/config.php';
$db = $config['db'];

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']),
    $db['user'],
    $db['pass'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

// 1. Extend products.expiry_date if missing
$col = $pdo->query("SHOW COLUMNS FROM products LIKE 'expiry_date'")->fetch();
if (!$col) {
    $pdo->exec("ALTER TABLE products ADD COLUMN `expiry_date` DATE NULL AFTER `low_stock_threshold`");
    echo "Added products.expiry_date column.\n";
}

// 2. Extend financial_sequences document_type enum to include VOUCHER & QUOTATION
$pdo->exec("ALTER TABLE financial_sequences MODIFY COLUMN `document_type` ENUM('SALE','INVOICE','PURCHASE','SALES_RETURN','CREDIT_NOTE','DEBIT_NOTE','VOUCHER','QUOTATION') NOT NULL");

// 3. Create accounts (Cash / Bank / Digital Wallet)
$pdo->exec("
CREATE TABLE IF NOT EXISTS `accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `type` ENUM('cash','bank','wallet') NOT NULL DEFAULT 'cash',
  `account_number` VARCHAR(64) NULL,
  `bank_name` VARCHAR(120) NULL,
  `opening_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `current_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_accounts_biz` (`business_id`),
  CONSTRAINT `fk_accounts_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 4. Create vouchers (Payment, Receipt, Journal, Contra)
$pdo->exec("
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `voucher_number` VARCHAR(48) NOT NULL,
  `voucher_type` ENUM('PAYMENT','RECEIPT','JOURNAL','CONTRA') NOT NULL,
  `voucher_date` DATE NOT NULL,
  `account_id` BIGINT UNSIGNED NULL,
  `to_account_id` BIGINT UNSIGNED NULL,
  `party_name` VARCHAR(160) NULL,
  `category` VARCHAR(80) NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `tds_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `net_amount` DECIMAL(14,2) NOT NULL,
  `reference_number` VARCHAR(80) NULL,
  `narration` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vouchers_biz_num` (`business_id`, `voucher_number`),
  KEY `idx_vouchers_biz_type` (`business_id`, `voucher_type`),
  KEY `idx_vouchers_biz_date` (`business_id`, `voucher_date`),
  CONSTRAINT `fk_vouchers_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vouchers_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vouchers_to_account` FOREIGN KEY (`to_account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 5. Create quotations & quotation_items
$pdo->exec("
CREATE TABLE IF NOT EXISTS `quotations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `quotation_number` VARCHAR(48) NOT NULL,
  `customer_id` BIGINT UNSIGNED NULL,
  `quote_date` DATE NOT NULL,
  `valid_until` DATE NULL,
  `subtotal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `vat_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `vat_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('DRAFT','SENT','ACCEPTED','CONVERTED','REJECTED') NOT NULL DEFAULT 'DRAFT',
  `converted_sale_id` BIGINT UNSIGNED NULL,
  `notes` TEXT NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quotes_biz_num` (`business_id`, `quotation_number`),
  KEY `idx_quotes_biz` (`business_id`),
  CONSTRAINT `fk_quotes_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_quotes_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS `quotation_items` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `quotation_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NULL,
  `product_name_snapshot` VARCHAR(160) NOT NULL,
  `quantity` DECIMAL(14,3) NOT NULL,
  `unit_price` DECIMAL(14,2) NOT NULL,
  `total` DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_qi_quote` (`quotation_id`),
  CONSTRAINT `fk_qi_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_qi_quote` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 6. Create other_incomes (non-sales income with TDS/VAT)
$pdo->exec("
CREATE TABLE IF NOT EXISTS `other_incomes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `income_date` DATE NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `tds_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `vat_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'bank_transfer',
  `notes` VARCHAR(255) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_incomes_biz_date` (`business_id`, `income_date`),
  CONSTRAINT `fk_incomes_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

echo "3Click Accounting tables ready.\n";

// Seed default accounts/vouchers/quotes/income for first business if empty
$biz = $pdo->query("SELECT id FROM businesses ORDER BY id ASC LIMIT 1")->fetch();
if (!$biz) {
    exit(0);
}
$bizId = (int) $biz['id'];
$user = $pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetch();
$userId = $user ? (int) $user['id'] : null;

$acctCount = (int) $pdo->query("SELECT COUNT(*) FROM accounts WHERE business_id = {$bizId}")->fetchColumn();
if ($acctCount === 0) {
    $ins = $pdo->prepare("INSERT INTO accounts (business_id, name, type, account_number, bank_name, opening_balance, current_balance) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $ins->execute([$bizId, 'Cash in Hand', 'cash', null, 'Main Counter', 45000, 52400]);
    $cashId = (int) $pdo->lastInsertId();
    $ins->execute([$bizId, 'Nabil Bank Current', 'bank', '01201017500123', 'Nabil Bank Ltd.', 185000, 172500]);
    $bankId = (int) $pdo->lastInsertId();
    $ins->execute([$bizId, 'eSewa Merchant Wallet', 'wallet', '9841234567', 'eSewa', 12000, 18500]);
    $ins->execute([$bizId, 'Khalti Merchant Wallet', 'wallet', '9841234567', 'Khalti', 8500, 9600]);

    // Seed sample vouchers
    $vIns = $pdo->prepare("INSERT INTO vouchers (business_id, voucher_number, voucher_type, voucher_date, account_id, to_account_id, party_name, category, amount, tds_amount, net_amount, narration, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $vIns->execute([$bizId, 'VCH-83/84-0001', 'CONTRA', date('Y-m-d', strtotime('-6 days')), $cashId, $bankId, 'Internal Transfer', 'Bank Deposit', 20000, 0, 20000, 'Cash deposited to Nabil Bank', $userId]);
    $vIns->execute([$bizId, 'VCH-83/84-0002', 'PAYMENT', date('Y-m-d', strtotime('-4 days')), $bankId, null, 'Building Landlord', 'Rent', 25000, 2500, 22500, 'Monthly rent with 10% TDS deducted', $userId]);
    $vIns->execute([$bizId, 'VCH-83/84-0003', 'RECEIPT', date('Y-m-d', strtotime('-2 days')), $cashId, null, 'Scrap Carton Buyer', 'Other Income', 1800, 0, 1800, 'Cash received for empty packaging boxes', $userId]);

    // Seed sample other income
    $pdo->prepare("INSERT INTO other_incomes (business_id, title, category, income_date, amount, tds_amount, vat_amount, payment_method, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([$bizId, 'Delivery Service Fee', 'Service Income', date('Y-m-d', strtotime('-3 days')), 3500, 52.50, 0, 'eSewa', 'Home delivery charges collected', $userId]);

    // Seed sample quotation
    $cust = $pdo->query("SELECT id FROM customers WHERE business_id = {$bizId} ORDER BY id ASC LIMIT 1")->fetch();
    $prod = $pdo->query("SELECT id, name, selling_price FROM products WHERE business_id = {$bizId} ORDER BY id ASC LIMIT 1")->fetch();
    if ($prod) {
        $sub = (float) $prod['selling_price'] * 5;
        $vat = round($sub * 0.13, 2);
        $pdo->prepare("INSERT INTO quotations (business_id, quotation_number, customer_id, quote_date, valid_until, subtotal, discount, vat_enabled, vat_amount, total, status, notes, created_by) VALUES (?, ?, ?, ?, ?, ?, 0, 1, ?, ?, 'SENT', ?, ?)")
            ->execute([$bizId, 'QT-83/84-0001', $cust ? (int) $cust['id'] : null, date('Y-m-d'), date('Y-m-d', strtotime('+15 days')), $sub, $vat, $sub + $vat, 'Bulk festive supply quotation', $userId]);
        $qid = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO quotation_items (business_id, quotation_id, product_id, product_name_snapshot, quantity, unit_price, total) VALUES (?, ?, ?, ?, 5, ?, ?)")
            ->execute([$bizId, $qid, $prod['id'], $prod['name'], $prod['selling_price'], $sub]);
    }

    // Set sample expiry dates on 2 products so expiry alerts are visibly demonstrated
    $pdo->exec("UPDATE products SET expiry_date = DATE_ADD(CURDATE(), INTERVAL 18 DAY) WHERE business_id = {$bizId} AND sku = 'JUI-1L'");
    $pdo->exec("UPDATE products SET expiry_date = DATE_SUB(CURDATE(), INTERVAL 4 DAY) WHERE business_id = {$bizId} AND sku = 'BIS-100G'");

    echo "Seeded 3Click demo accounts, vouchers, income, quotation, and expiry dates.\n";
}
