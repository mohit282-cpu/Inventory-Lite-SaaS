<?php
declare(strict_types=1);

/**
 * Non-destructive Migration & Seeder for 3Click Office, HR & Recurring Modules
 * Tables: recurring_transactions, employees, payroll_runs, office_documents
 * Usage: php database/migrate_office_hr.php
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

// 1. Recurring Transactions
$pdo->exec("
CREATE TABLE IF NOT EXISTS `recurring_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `type` ENUM('EXPENSE','INCOME') NOT NULL DEFAULT 'EXPENSE',
  `title` VARCHAR(160) NOT NULL,
  `category` VARCHAR(80) NOT NULL,
  `amount` DECIMAL(14,2) NOT NULL,
  `frequency` ENUM('weekly','monthly','quarterly','yearly') NOT NULL DEFAULT 'monthly',
  `next_run_date` DATE NOT NULL,
  `last_run_date` DATE NULL,
  `payment_method` ENUM('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'bank_transfer',
  `notes` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rec_biz` (`business_id`),
  CONSTRAINT `fk_rec_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 2. Employees (for Payroll)
$pdo->exec("
CREATE TABLE IF NOT EXISTS `employees` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `designation` VARCHAR(100) NULL,
  `phone` VARCHAR(32) NULL,
  `pan_number` VARCHAR(32) NULL,
  `basic_salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `allowance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `joined_date` DATE NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_emp_biz` (`business_id`),
  CONSTRAINT `fk_emp_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 3. Payroll Runs
$pdo->exec("
CREATE TABLE IF NOT EXISTS `payroll_runs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `employee_id` BIGINT UNSIGNED NOT NULL,
  `payroll_month` VARCHAR(32) NOT NULL,
  `basic_salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `allowance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `tds_deduction` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `other_deduction` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `net_salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('PENDING','PAID') NOT NULL DEFAULT 'PAID',
  `paid_date` DATE NULL,
  `payment_method` ENUM('cash','bank_transfer','eSewa','Khalti','other') NOT NULL DEFAULT 'bank_transfer',
  `notes` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_biz` (`business_id`),
  CONSTRAINT `fk_pay_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 4. Office Documents (Proposal Writer, Official Letterhead, Memo & Notice)
$pdo->exec("
CREATE TABLE IF NOT EXISTS `office_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `doc_type` ENUM('PROPOSAL','LETTERHEAD','MEMO') NOT NULL,
  `ref_number` VARCHAR(64) NULL,
  `doc_date` DATE NOT NULL,
  `recipient` VARCHAR(160) NULL,
  `subject` VARCHAR(255) NOT NULL,
  `body` TEXT NOT NULL,
  `signatory_name` VARCHAR(120) NULL,
  `signatory_title` VARCHAR(120) NULL,
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_biz_type` (`business_id`, `doc_type`),
  CONSTRAINT `fk_doc_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

echo "Office & HR tables ready.\n";

// Seed demo data for first business if empty
$biz = $pdo->query("SELECT id FROM businesses ORDER BY id ASC LIMIT 1")->fetch();
if (!$biz) exit(0);
$bizId = (int) $biz['id'];
$user = $pdo->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetch();
$userId = $user ? (int) $user['id'] : null;

if ((int) $pdo->query("SELECT COUNT(*) FROM recurring_transactions WHERE business_id = {$bizId}")->fetchColumn() === 0) {
    $rIns = $pdo->prepare("INSERT INTO recurring_transactions (business_id, type, title, category, amount, frequency, next_run_date, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $rIns->execute([$bizId, 'EXPENSE', 'Shop Rent (New Baneshwor)', 'Rent', 25000, 'monthly', date('Y-m-01', strtotime('+1 month')), 'bank_transfer', 'Monthly commercial lease']);
    $rIns->execute([$bizId, 'EXPENSE', 'WorldLink Fiber Internet', 'Utilities', 1600, 'monthly', date('Y-m-15', strtotime('+1 month')), 'eSewa', 'Store broadband plan']);
    $rIns->execute([$bizId, 'INCOME', 'Shelf Display Rebate', 'Other Income', 4000, 'quarterly', date('Y-m-01', strtotime('+2 months')), 'bank_transfer', 'Brand placement fee']);
}

if ((int) $pdo->query("SELECT COUNT(*) FROM employees WHERE business_id = {$bizId}")->fetchColumn() === 0) {
    $eIns = $pdo->prepare("INSERT INTO employees (business_id, name, designation, phone, pan_number, basic_salary, allowance, joined_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $eIns->execute([$bizId, 'Prakash Adhikari', 'Store Manager', '9841002233', '109223344', 28000, 4000, '2025-04-14']);
    $emp1 = (int) $pdo->lastInsertId();
    $eIns->execute([$bizId, 'Sunita Lama', 'POS Cashier', '9808112233', '109556677', 18000, 2000, '2025-07-16']);
    $pdo->prepare("INSERT INTO payroll_runs (business_id, employee_id, payroll_month, basic_salary, allowance, tds_deduction, other_deduction, net_salary, status, paid_date, payment_method) VALUES (?, ?, 'Poush 2083', 28000, 4000, 320, 0, 31680, 'PAID', CURDATE(), 'bank_transfer')")
        ->execute([$bizId, $emp1]);
}

if ((int) $pdo->query("SELECT COUNT(*) FROM office_documents WHERE business_id = {$bizId}")->fetchColumn() === 0) {
    $dIns = $pdo->prepare("INSERT INTO office_documents (business_id, doc_type, ref_number, doc_date, recipient, subject, body, signatory_name, signatory_title, created_by) VALUES (?, ?, ?, CURDATE(), ?, ?, ?, 'Aarav Shrestha', 'Managing Director', ?)");
    $dIns->execute([$bizId, 'PROPOSAL', 'PROP-83/84-01', 'Everest Cafe & Bakery, Lalitpur', 'Bulk Grocery Supply Proposal', "We are pleased to submit our wholesale supply proposal for monthly rice, cooking oil, tea, and packaged essentials with complimentary delivery inside Kathmandu Valley.\n\nPayment Terms: Net 15 days via eSewa, Bank Transfer, or Cash.", $userId]);
    $dIns->execute([$bizId, 'LETTERHEAD', 'LTR-83/84-01', 'To Whom It May Concern', 'Account Verification & Business Reference', "This is to certify that our organization maintains active PAN/VAT compliance and conducts regular wholesale and retail operations from New Baneshwor, Kathmandu.", $userId]);
    $dIns->execute([$bizId, 'MEMO', 'MEMO-83/84-01', 'All Store Staff', 'Stock Count & Year-End Closing Notice', "All staff are requested to complete the physical stock verification by the end of Poush 2083 and ensure every POS bill is properly recorded with customer details for Udhaar sales.", $userId]);
}

echo "Seeded Office, HR & Recurring demo records.\n";
