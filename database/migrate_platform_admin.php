<?php
declare(strict_types=1);

/**
 * Idempotent platform-admin migration & seeder for Inventory Lite SaaS.
 *
 * Adds:
 *  - users.platform_role (customer | admin)
 *  - subscriptions (plan, status, limits, billing period)
 *  - platform_actions (cross-tenant audit trail)
 *
 * Usage: php database/migrate_platform_admin.php
 */

function platform_plan_prices(): array
{
    return [
        'trial' => 0.0,
        'starter' => 699.0,
        'growth' => 1499.0,
        'enterprise' => 2999.0,
    ];
}

function ensurePlatformAdmin(PDO $pdo): void
{
    $stmt = $pdo->prepare('SELECT id, platform_role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute(['admin@inventorylite.app']);
    $row = $stmt->fetch();

    if ($row) {
        if (($row['platform_role'] ?? 'customer') !== 'admin') {
            $pdo->prepare("UPDATE users SET platform_role = 'admin' WHERE id = ?")
                ->execute([(int) $row['id']]);
        }
        return;
    }

    $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, phone, platform_role, onboarding_completed)
         VALUES (?, ?, ?, ?, 'admin', 1)"
    )->execute([
        'Platform Admin',
        'admin@inventorylite.app',
        password_hash('admin1234', PASSWORD_DEFAULT),
        '9800000000',
    ]);
}

function ensureSubscription(
    PDO $pdo,
    int $businessId,
    string $plan,
    string $status,
    int $maxUsers,
    bool $isTrial = false
): void {
    $prices = platform_plan_prices();
    if (!isset($prices[$plan])) {
        $plan = 'trial';
    }
    $trialEnds = (new DateTime('+14 days'))->format('Y-m-d H:i:s');
    $periodStart = (new DateTime('-30 days'))->format('Y-m-d');
    $periodEnd = (new DateTime('+30 days'))->format('Y-m-d');

    $check = $pdo->prepare('SELECT id FROM subscriptions WHERE business_id = ? LIMIT 1');
    $check->execute([$businessId]);
    if ($check->fetch()) {
        $pdo->prepare(
            'UPDATE subscriptions
             SET plan = ?, status = ?, price_npr = ?, max_users = ?, trial_ends_at = ?
             WHERE business_id = ?'
        )->execute([$plan, $status, $prices[$plan], $maxUsers, $isTrial ? $trialEnds : null, $businessId]);
        return;
    }

    $pdo->prepare(
        'INSERT INTO subscriptions
            (business_id, plan, status, price_npr, max_users, payment_status, trial_ends_at, current_period_start, current_period_end)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $businessId,
        $plan,
        $status,
        $prices[$plan],
        $maxUsers,
        $isTrial ? 'unpaid' : 'paid',
        $isTrial ? $trialEnds : null,
        $periodStart,
        $periodEnd,
    ]);
}

function ensureSampleTenant(
    PDO $pdo,
    string $name,
    string $ownerName,
    string $email,
    string $plan,
    string $status,
    int $maxUsers,
    bool $isTrial
): int {
    $biz = $pdo->prepare('SELECT id, owner_id FROM businesses WHERE name = ? LIMIT 1');
    $biz->execute([$name]);
    $row = $biz->fetch();

    if ($row) {
        $businessId = (int) $row['id'];
        $ownerId = (int) $row['owner_id'];
    } else {
        $user = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $user->execute([$email]);
        $userRow = $user->fetch();

        if ($userRow) {
            $ownerId = (int) $userRow['id'];
        } else {
            $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, phone, onboarding_completed)
                 VALUES (?, ?, ?, ?, 1)'
            )->execute([$ownerName, $email, password_hash('demo1234', PASSWORD_DEFAULT), '9800000000']);
            $ownerId = (int) $pdo->lastInsertId();
        }

        $pdo->prepare(
            "INSERT INTO businesses (name, owner_id, phone, email, address, tax_registration_type, currency)
             VALUES (?, ?, ?, ?, ?, 'NONE', 'NPR')"
        )->execute([$name, $ownerId, '9800000000', $email, $name . ', Kathmandu, Nepal']);
        $businessId = (int) $pdo->lastInsertId();

        $pdo->prepare('INSERT INTO business_members (business_id, user_id, role) VALUES (?, ?, ?)')
            ->execute([$businessId, $ownerId, 'owner']);
    }

    ensureSubscription($pdo, $businessId, $plan, $status, $maxUsers, $isTrial);

    $productCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE business_id = ' . $businessId)->fetchColumn();
    if ($productCount === 0) {
        $pdo->prepare(
            "INSERT INTO products (business_id, name, sku, unit, purchase_price, selling_price, stock_quantity, low_stock_threshold)
             VALUES (?, ?, 'ITEM-001', 'pcs', 100.00, 150.00, 25.000, 5.000)"
        )->execute([$businessId, $name . ' — Signature Item']);
    }

    return $businessId;
}

function seedSampleTenants(PDO $pdo): void
{
    ensureSampleTenant($pdo, 'Sagar Electronics', 'Sagar Poudel', 'sagar@inventorylite.app', 'starter', 'active', 1, false);
    ensureSampleTenant($pdo, 'Mountain Cafe', 'Tara Gurung', 'tara@inventorylite.app', 'growth', 'trial', 5, true);
    ensureSampleTenant($pdo, 'Prithvi Hardware', 'Bibek Shah', 'bibek@inventorylite.app', 'starter', 'suspended', 1, false);
}

/**
 * @return array{column_added:bool,subscriptions_created:bool,platform_actions_created:bool,platform_admin:int,trial_subscriptions:int}
 */
function runPlatformMigration(PDO $pdo): array
{
    $result = [
        'column_added' => false,
        'subscriptions_created' => false,
        'platform_actions_created' => false,
        'platform_admin' => 0,
        'trial_subscriptions' => 0,
    ];

    $column = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'platform_role'")->fetch();
    if (!$column) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `platform_role` ENUM('customer','admin') NOT NULL DEFAULT 'customer' AFTER `account_status`");
        $result['column_added'] = true;
    }

    if (!$pdo->query("SHOW TABLES LIKE 'subscriptions'")->fetch()) {
        $pdo->exec("
            CREATE TABLE `subscriptions` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $result['subscriptions_created'] = true;
    }

    if (!$pdo->query("SHOW TABLES LIKE 'platform_actions'")->fetch()) {
        $pdo->exec("
            CREATE TABLE `platform_actions` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $result['platform_actions_created'] = true;
    }

    ensurePlatformAdmin($pdo);
    $result['platform_admin'] = 1;

    $missing = $pdo->query(
        'SELECT b.id FROM businesses b LEFT JOIN subscriptions s ON s.business_id = b.id WHERE s.id IS NULL'
    )->fetchAll();
    foreach ($missing as $row) {
        ensureSubscription($pdo, (int) $row['id'], 'trial', 'trial', 1, true);
        $result['trial_subscriptions']++;
    }

    return $result;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $config = require __DIR__ . '/../config/config.php';
    $db = $config['db'];

    try {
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

        $result = runPlatformMigration($pdo);
        echo "Platform migration complete.\n";
        echo '  platform_role column: ' . ($result['column_added'] ? 'added' : 'already present') . "\n";
        echo '  subscriptions table: ' . ($result['subscriptions_created'] ? 'created' : 'already present') . "\n";
        echo '  platform_actions table: ' . ($result['platform_actions_created'] ? 'created' : 'already present') . "\n";
        echo '  platform admin: ready (admin@inventorylite.app / admin1234)' . "\n";
        echo '  trial subscriptions backfilled: ' . $result['trial_subscriptions'] . "\n";
    } catch (Throwable $e) {
        fwrite(STDERR, 'Platform migration failed: ' . $e->getMessage() . "\n");
        exit(1);
    }
}