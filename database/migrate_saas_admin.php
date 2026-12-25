<?php
declare(strict_types=1);

/**
 * Non-destructive Migration & Seeder for Super Admin SaaS Control Panel
 * Usage: php database/migrate_saas_admin.php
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

// 1. Add users.is_super_admin and users.last_login_at
if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'is_super_admin'")->fetch()) {
    $pdo->exec("ALTER TABLE users ADD COLUMN `is_super_admin` TINYINT(1) NOT NULL DEFAULT 0 AFTER `account_status`");
    echo "Added users.is_super_admin column.\n";
}
if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'last_login_at'")->fetch()) {
    $pdo->exec("ALTER TABLE users ADD COLUMN `last_login_at` DATETIME NULL AFTER `updated_at`");
    echo "Added users.last_login_at column.\n";
}

// 2. Add businesses.status (active / suspended)
if (!$pdo->query("SHOW COLUMNS FROM businesses LIKE 'status'")->fetch()) {
    $pdo->exec("ALTER TABLE businesses ADD COLUMN `status` ENUM('active','suspended') NOT NULL DEFAULT 'active' AFTER `currency`");
    echo "Added businesses.status column.\n";
}

// 3. Create saas_plans
$pdo->exec("
CREATE TABLE IF NOT EXISTS `saas_plans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(64) NOT NULL,
  `price_monthly` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `price_yearly` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `max_users` INT UNSIGNED NOT NULL DEFAULT 3,
  `max_products` INT UNSIGNED NOT NULL DEFAULT 500,
  `max_businesses` INT UNSIGNED NOT NULL DEFAULT 1,
  `description` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saas_plans_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 4. Create saas_subscriptions
$pdo->exec("
CREATE TABLE IF NOT EXISTS `saas_subscriptions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `plan_id` BIGINT UNSIGNED NOT NULL,
  `billing_cycle` ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly',
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('trial','active','past_due','suspended','cancelled') NOT NULL DEFAULT 'trial',
  `starts_at` DATE NOT NULL,
  `ends_at` DATE NOT NULL,
  `notes` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_subs_biz` (`business_id`),
  KEY `idx_subs_status` (`status`),
  CONSTRAINT `fk_subs_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_subs_plan` FOREIGN KEY (`plan_id`) REFERENCES `saas_plans` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 5. Create saas_payments
$pdo->exec("
CREATE TABLE IF NOT EXISTS `saas_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_id` BIGINT UNSIGNED NOT NULL,
  `subscription_id` BIGINT UNSIGNED NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_method` ENUM('eSewa','Khalti','bank_transfer','cash','card','other') NOT NULL DEFAULT 'eSewa',
  `reference_number` VARCHAR(96) NULL,
  `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('paid','pending','refunded') NOT NULL DEFAULT 'paid',
  `notes` VARCHAR(255) NULL,
  `recorded_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_saas_pay_biz` (`business_id`),
  CONSTRAINT `fk_saas_pay_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_saas_pay_sub` FOREIGN KEY (`subscription_id`) REFERENCES `saas_subscriptions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

// 6. Create saas_announcements
$pdo->exec("
CREATE TABLE IF NOT EXISTS `saas_announcements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(140) NOT NULL,
  `message` VARCHAR(500) NOT NULL,
  `level` ENUM('info','success','warning') NOT NULL DEFAULT 'info',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
");

echo "SaaS Admin tables ready.\n";

// Seed Super Admin account: admin@inventorylite.app / admin1234
$adminCheck = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$adminCheck->execute(['admin@inventorylite.app']);
$adminRow = $adminCheck->fetch();
if (!$adminRow) {
    $pdo->prepare("INSERT INTO users (name, email, password_hash, phone, is_super_admin, onboarding_completed, language) VALUES (?, ?, ?, ?, 1, 1, 'en')")
        ->execute(['Super Admin', 'admin@inventorylite.app', password_hash('admin1234', PASSWORD_DEFAULT), '9800000001']);
    $adminId = (int) $pdo->lastInsertId();
    echo "Created Super Admin: admin@inventorylite.app / admin1234\n";
} else {
    $adminId = (int) $adminRow['id'];
    $pdo->prepare("UPDATE users SET is_super_admin = 1 WHERE id = ?")->execute([$adminId]);
}

// Seed default SaaS plans
$planCount = (int) $pdo->query("SELECT COUNT(*) FROM saas_plans")->fetchColumn();
if ($planCount === 0) {
    $pIns = $pdo->prepare("INSERT INTO saas_plans (name, slug, price_monthly, price_yearly, max_users, max_products, max_businesses, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $pIns->execute(['Starter', 'starter', 699, 6990, 2, 500, 1, 'Single-counter retail & kirana shops']);
    $pIns->execute(['Business', 'business', 1499, 14990, 5, 5000, 2, 'Full VAT, purchasing, vouchers & team RBAC']);
    $pIns->execute(['Enterprise', 'enterprise', 2999, 29990, 25, 50000, 10, 'Multi-branch wholesale & priority support']);
    echo "Seeded 3 SaaS pricing plans.\n";
}

$bizPlan = $pdo->query("SELECT id, price_monthly FROM saas_plans WHERE slug = 'business' LIMIT 1")->fetch();
$bizRow = $pdo->query("SELECT id FROM businesses ORDER BY id ASC LIMIT 1")->fetch();
if ($bizPlan && $bizRow) {
    $subCheck = (int) $pdo->query("SELECT COUNT(*) FROM saas_subscriptions WHERE business_id = {$bizRow['id']}")->fetchColumn();
    if ($subCheck === 0) {
        $pdo->prepare("INSERT INTO saas_subscriptions (business_id, plan_id, billing_cycle, amount, status, starts_at, ends_at, notes) VALUES (?, ?, 'monthly', ?, 'active', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), ?)")
            ->execute([$bizRow['id'], $bizPlan['id'], $bizPlan['price_monthly'], 'Initial Business plan subscription']);
        $subId = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO saas_payments (business_id, subscription_id, amount, payment_method, reference_number, status, notes, recorded_by) VALUES (?, ?, ?, 'eSewa', 'ESW-SAAS-1001', 'paid', 'Monthly subscription payment', ?)")
            ->execute([$bizRow['id'], $subId, $bizPlan['price_monthly'], $adminId]);
        echo "Seeded initial tenant subscription & SaaS payment.\n";
    }
}

$annCount = (int) $pdo->query("SELECT COUNT(*) FROM saas_announcements")->fetchColumn();
if ($annCount === 0) {
    $pdo->prepare("INSERT INTO saas_announcements (title, message, level, is_active) VALUES (?, ?, 'info', 1)")
        ->execute(['Welcome to Inventory Lite SaaS v2', 'FY 2083/84 VAT schedules, Vouchers & Quotations are now live!']);
    echo "Seeded welcome announcement.\n";
}
