<?php
declare(strict_types=1);

/**
 * CLI Database Installer & Demo Seeder for Inventory Lite SaaS (PHP + MySQL)
 * Usage: php database/install.php [--fresh]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script must be run from the command line.\n");
}

$config = require __DIR__ . '/../config/config.php';
$db = $config['db'];
$fresh = in_array('--fresh', $argv, true);

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=%s', $db['host'], $db['port'], $db['charset']),
        $db['user'],
        $db['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    if ($fresh) {
        $pdo->exec("DROP DATABASE IF EXISTS `{$db['name']}`");
        echo "Dropped existing database `{$db['name']}`.\n";
    }

    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Could not read database/schema.sql');
    }
    $schema = str_replace('`inventory_lite_saas`', '`' . $db['name'] . '`', $schema);

    // Execute schema SQL statements
    $pdo->exec($schema);
    $pdo->exec("USE `{$db['name']}`");
    echo "Schema applied successfully to `{$db['name']}`.\n";

    require __DIR__ . '/migrate_platform_admin.php';
    $migration = runPlatformMigration($pdo);
    if ($migration['trial_subscriptions'] > 0) {
        echo "Backfilled {$migration['trial_subscriptions']} trial subscription(s).\n";
    }

    $demoExists = (bool) $pdo->query("SELECT id FROM users WHERE email = 'demo@inventorylite.app' LIMIT 1")->fetchColumn();
    if ($demoExists) {
        echo "Demo data already exists. Skipping demo seed (pass --fresh to reset).\n";
    } else {
        echo "Seeding demo Nepal business data...\n";
    $pdo->beginTransaction();

    // 1. Demo User (demo@inventorylite.app / demo1234)
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, phone, onboarding_completed, language)
         VALUES (?, ?, ?, ?, 1, ?)'
    );
    $stmt->execute([
        'Aarav Shrestha',
        'demo@inventorylite.app',
        password_hash('demo1234', PASSWORD_DEFAULT),
        '9841234567',
        'en',
    ]);
    $userId = (int) $pdo->lastInsertId();

    // 2. Demo Business (Himalayan Mart Pvt. Ltd.)
    $stmt = $pdo->prepare(
        'INSERT INTO businesses (name, owner_id, phone, email, address, tax_registration_type, pan_number, vat_number, vat_rate, currency, invoice_footer)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 13.00, ?, ?)'
    );
    $stmt->execute([
        'Himalayan Mart Pvt. Ltd.',
        $userId,
        '01-4422334',
        'info@himalayanmart.com.np',
        'New Baneshwor, Kathmandu, Nepal',
        'VAT',
        '601234567',
        '601234567',
        'NPR',
        'Thank you for shopping with Himalayan Mart! Goods once sold cannot be returned without bill.',
    ]);
    $bizId = (int) $pdo->lastInsertId();

    $pdo->prepare('UPDATE users SET active_business_id = ? WHERE id = ?')->execute([$bizId, $userId]);
    $pdo->prepare('INSERT INTO business_members (business_id, user_id, role) VALUES (?, ?, ?)')->execute([$bizId, $userId, 'owner']);

    // 3. Financial Sequences for FY 2083/84
    $fy = '2083/84';
    foreach (['SALE' => 6, 'INVOICE' => 6, 'PURCHASE' => 3, 'SALES_RETURN' => 1] as $type => $next) {
        $pdo->prepare(
            'INSERT INTO financial_sequences (business_id, document_type, fiscal_year, next_number) VALUES (?, ?, ?, ?)'
        )->execute([$bizId, $type, $fy, $next]);
    }

    // 4. Categories
    $catIds = [];
    $categories = [
        ['Groceries & Staples', 'Rice, dal, oil, flour and daily kitchen staples'],
        ['Beverages & Tea', 'Nepali CTC tea, coffee, juices and cold drinks'],
        ['Snacks & Instant Foods', 'Wai Wai, biscuits, chips and packaged snacks'],
        ['Personal Care', 'Soaps, shampoos, toothpaste and hygiene essentials'],
        ['Household', 'Detergents, dishwash and cleaning supplies'],
    ];
    $catStmt = $pdo->prepare('INSERT INTO categories (business_id, name, description) VALUES (?, ?, ?)');
    foreach ($categories as [$name, $desc]) {
        $catStmt->execute([$bizId, $name, $desc]);
        $catIds[$name] = (int) $pdo->lastInsertId();
    }

    // 5. Products
    $products = [
        ['Groceries & Staples', 'Thakali Basmati Rice 25kg', 'RICE-25KG', '890100100001', 'bag', 2650, 3150, 18, 5],
        ['Groceries & Staples', 'Musuro Dal (Red Lentil) 1kg', 'DAL-1KG', '890100100002', 'kg', 165, 210, 42, 10],
        ['Groceries & Staples', 'Dhara Mustard Oil 1L', 'OIL-1L', '890100100003', 'ltr', 285, 340, 26, 8],
        ['Groceries & Staples', 'Gyan Chakki Atta 5kg', 'ATTA-5KG', '890100100004', 'bag', 390, 460, 4, 8],
        ['Beverages & Tea', 'Tokla Gold Tea 500g', 'TEA-500G', '890100100005', 'pkt', 260, 320, 30, 10],
        ['Beverages & Tea', 'Nescafe Classic Jar 100g', 'COF-100G', '890100100006', 'pcs', 440, 530, 14, 5],
        ['Beverages & Tea', 'Real Mango Juice 1L', 'JUI-1L', '890100100007', 'pcs', 140, 180, 3, 10],
        ['Snacks & Instant Foods', 'Wai Wai Chicken Noodles (Carton)', 'WW-CTN', '890100100008', 'ctn', 590, 680, 22, 6],
        ['Snacks & Instant Foods', 'Nebico Glucose Biscuits 100g', 'BIS-100G', '890100100009', 'pkt', 22, 30, 85, 20],
        ['Personal Care', 'Dettol Original Soap 100g', 'DET-100G', '890100100010', 'pcs', 48, 65, 48, 12],
        ['Personal Care', 'Colgate Strong Teeth 150g', 'COL-150G', '890100100011', 'pcs', 115, 150, 2, 8],
        ['Household', 'Surf Excel Matic 1kg', 'SURF-1KG', '890100100012', 'pkt', 260, 320, 15, 5],
    ];
    $prodIds = [];
    $prodStmt = $pdo->prepare(
        'INSERT INTO products (business_id, category_id, name, sku, barcode, unit, purchase_price, selling_price, stock_quantity, low_stock_threshold)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $smStmt = $pdo->prepare(
        'INSERT INTO stock_movements (business_id, product_id, type, quantity, previous_quantity, new_quantity, reason, reference_type, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($products as [$cat, $name, $sku, $bar, $unit, $buy, $sell, $qty, $low]) {
        $prodStmt->execute([$bizId, $catIds[$cat], $name, $sku, $bar, $unit, $buy, $sell, $qty, $low]);
        $pid = (int) $pdo->lastInsertId();
        $prodIds[$sku] = ['id' => $pid, 'name' => $name, 'unit' => $unit, 'buy' => $buy, 'sell' => $sell];
        $smStmt->execute([$bizId, $pid, 'stock_in', $qty, 0, $qty, 'Opening stock balance', 'opening', $userId]);
    }

    // 6. Customers (including Udhaar balances)
    $customers = [
        ['Sita Devi Karki', '9851112233', 'sita.karki@gmail.com', 'Koteshwor, Kathmandu', '302445511', 4250.00],
        ['Ramesh Bahadur Thapa', '9849876543', null, 'Baneshwor Height, Kathmandu', null, 1850.00],
        ['Bikash Gurung (Everest Cafe)', '9801234567', 'everestcafe@gmail.com', 'Jhamsikhel, Lalitpur', '609887766', 8420.00],
        ['Anita Maharjan', '9813456789', null, 'Patan Durbar Square, Lalitpur', null, 0.00],
        ['Walk-in / Cash Customer', '9800000000', null, 'Kathmandu', null, 0.00],
    ];
    $custIds = [];
    $custStmt = $pdo->prepare(
        'INSERT INTO customers (business_id, name, phone, email, address, pan_number, total_due)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($customers as $c) {
        $custStmt->execute([$bizId, $c[0], $c[1], $c[2], $c[3], $c[4], $c[5]]);
        $custIds[] = (int) $pdo->lastInsertId();
    }

    // 7. Suppliers
    $suppliers = [
        ['Kalimati Wholesale Traders', '01-4271122', 'orders@kalimatitraders.com.np', 'Kalimati, Kathmandu', '600112233', 65000.00, 50000.00, 15000.00],
        ['CG Foods Distributor KTM', '01-5522331', 'sales@cgdistributor.com.np', 'Satdobato, Lalitpur', '600445566', 42000.00, 42000.00, 0.00],
        ['Everest FMCG Suppliers', '01-4499008', null, 'Chabahil, Kathmandu', '600778899', 28500.00, 20000.00, 8500.00],
    ];
    $supIds = [];
    $supStmt = $pdo->prepare(
        'INSERT INTO suppliers (business_id, name, phone, email, address, pan_vat_number, total_purchases, total_paid, outstanding_payable)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($suppliers as $s) {
        $supStmt->execute([$bizId, $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7]]);
        $supIds[] = (int) $pdo->lastInsertId();
    }

    // 8. Sample Purchases
    $pdo->prepare(
        'INSERT INTO purchases (business_id, supplier_id, purchase_number, supplier_invoice_number, purchase_date, subtotal, discount, vat_amount, total, paid_amount, due_amount, payment_method, status, created_by)
         VALUES (?, ?, ?, ?, ?, 57522.12, 0, 7477.88, 65000.00, 50000.00, 15000.00, ?, ?, ?)'
    )->execute([$bizId, $supIds[0], 'PUR-83/84-0001', 'KWT-1029', date('Y-m-d', strtotime('-14 days')), 'bank_transfer', 'completed', $userId]);
    $pur1 = (int) $pdo->lastInsertId();
    $pdo->prepare(
        'INSERT INTO purchase_items (business_id, purchase_id, product_id, product_name_snapshot, quantity, purchase_price, total)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([$bizId, $pur1, $prodIds['RICE-25KG']['id'], 'Thakali Basmati Rice 25kg', 20, 2650, 53000]);

    $pdo->prepare(
        'INSERT INTO purchases (business_id, supplier_id, purchase_number, supplier_invoice_number, purchase_date, subtotal, discount, vat_amount, total, paid_amount, due_amount, payment_method, status, created_by)
         VALUES (?, ?, ?, ?, ?, 37168.14, 0, 4831.86, 42000.00, 42000.00, 0.00, ?, ?, ?)'
    )->execute([$bizId, $supIds[1], 'PUR-83/84-0002', 'CG-8821', date('Y-m-d', strtotime('-7 days')), 'eSewa', 'completed', $userId]);

    // 9. Sample Sales + Invoices + Payments (spanning the last 7 days for rich charts)
    $sampleSales = [
        ['SALE-83/84-0001', 'INV-83/84-0001', $custIds[2], -6, [['RICE-25KG', 2], ['OIL-1L', 4]], 0, true, 'bank_transfer', 8000.00],
        ['SALE-83/84-0002', 'INV-83/84-0002', $custIds[0], -5, [['RICE-25KG', 1], ['DAL-1KG', 3], ['TEA-500G', 2]], 100, true, 'credit', 650.00],
        ['SALE-83/84-0003', 'INV-83/84-0003', $custIds[3], -3, [['WW-CTN', 2], ['COF-100G', 2], ['DET-100G', 6]], 0, true, 'eSewa', null],
        ['SALE-83/84-0004', 'INV-83/84-0004', $custIds[1], -2, [['ATTA-5KG', 2], ['SURF-1KG', 2], ['COL-150G', 3]], 50, false, 'full_udhaar', 0.00],
        ['SALE-83/84-0005', 'INV-83/84-0005', $custIds[4], 0, [['WW-CTN', 1], ['TEA-500G', 3], ['BIS-100G', 10]], 0, true, 'cash', null],
    ];

    foreach ($sampleSales as [$sNum, $iNum, $custId, $dayOffset, $items, $disc, $vatOn, $method, $paidOverride]) {
        $dt = date('Y-m-d H:i:s', strtotime("{$dayOffset} days 11:30:00"));
        $subtotal = 0;
        foreach ($items as [$sku, $qty]) {
            $subtotal += $prodIds[$sku]['sell'] * $qty;
        }
        $taxable = max(0, $subtotal - $disc);
        $vat = $vatOn ? round($taxable * 0.13, 2) : 0.00;
        $total = round($taxable + $vat, 2);
        $paid = $paidOverride === null ? $total : min($paidOverride, $total);
        $due = round(max(0, $total - $paid), 2);

        $pdo->prepare(
            'INSERT INTO sales (business_id, customer_id, sale_number, fiscal_year, subtotal, discount_type, discount_value, discount_amount, taxable_amount, vat_enabled, vat_rate, vat_amount, total, paid_amount, due_amount, payment_method, status, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $bizId, $custId, $sNum, $fy, $subtotal, 'fixed', $disc, $disc, $taxable,
            $vatOn ? 1 : 0, $vatOn ? 13.00 : 0.00, $vat, $total, $paid, $due,
            $method, 'completed', $userId, $dt,
        ]);
        $saleId = (int) $pdo->lastInsertId();

        foreach ($items as [$sku, $qty]) {
            $p = $prodIds[$sku];
            $lineTotal = $p['sell'] * $qty;
            $pdo->prepare(
                'INSERT INTO sale_items (business_id, sale_id, product_id, product_name_snapshot, unit_snapshot, quantity, unit_cost_snapshot, unit_price, discount, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
            )->execute([$bizId, $saleId, $p['id'], $p['name'], $p['unit'], $qty, $p['buy'], $p['sell'], $lineTotal]);
        }

        $pdo->prepare(
            'INSERT INTO invoices (business_id, sale_id, invoice_number, fiscal_year, status, issue_date)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$bizId, $saleId, $iNum, $fy, 'ISSUED', $dt]);

        if ($paid > 0) {
            $payMethod = in_array($method, ['credit', 'full_udhaar'], true) ? 'cash' : $method;
            $pdo->prepare(
                'INSERT INTO payments (business_id, customer_id, sale_id, amount, payment_method, payment_date, notes, created_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$bizId, $custId, $saleId, $paid, $payMethod, $dt, "Payment for {$sNum}", $userId, $dt]);
        }
    }

    // 10. Expenses
    $expenses = [
        ['Shop Rent (Poush)', 'Rent', 'Monthly ground floor shop rent - New Baneshwor', 25000, date('Y-m-d', strtotime('-10 days')), 'bank_transfer'],
        ['NEA Electricity Bill', 'Utilities', 'Commercial meter electricity charges', 3850, date('Y-m-d', strtotime('-5 days')), 'eSewa'],
        ['Delivery Tempo Fare', 'Transport', 'Kalimati to Baneshwor rice transport', 1200, date('Y-m-d', strtotime('-3 days')), 'cash'],
        ['Internet (WorldLink)', 'Utilities', 'Monthly fiber broadband', 1600, date('Y-m-d', strtotime('-1 days')), 'Khalti'],
    ];
    $expStmt = $pdo->prepare(
        'INSERT INTO expenses (business_id, title, category, description, amount, expense_date, payment_method, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($expenses as $e) {
        $expStmt->execute([$bizId, $e[0], $e[1], $e[2], $e[3], $e[4], $e[5], $userId]);
    }

    // 11. Store Assets
    $assets = [
        ['POS Thermal Printer 80mm', 'XPR-80-2026', 'IT Equipment', 12500, date('Y-m-d', strtotime('-90 days')), 'ACTIVE'],
        ['Barcode Scanner USB', 'BSC-9921', 'IT Equipment', 4200, date('Y-m-d', strtotime('-90 days')), 'ACTIVE'],
        ['Display Glass Rack (Set of 4)', 'RCK-004', 'Furniture', 38000, date('Y-m-d', strtotime('-120 days')), 'ACTIVE'],
    ];
    $assetStmt = $pdo->prepare(
        'INSERT INTO store_assets (business_id, name, serial_number, category, cost, purchase_date, status, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($assets as $a) {
        $assetStmt->execute([$bizId, $a[0], $a[1], $a[2], $a[3], $a[4], $a[5], $userId]);
    }

    // 12. Audit Log entry
    $pdo->prepare(
        'INSERT INTO audit_logs (business_id, entity_type, entity_id, entity_number, action, changes, performed_by, performed_by_name, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $bizId, 'business', $bizId, 'HIMALAYAN-MART', 'CREATE',
        json_encode(['note' => 'Demo workspace initialized with Nepal VAT & FY 2083/84 data']),
        $userId, 'Aarav Shrestha', '127.0.0.1',
    ]);

    $pdo->commit();
    echo "Demo data seeded successfully!\n";
    }

    $demoBusinessStmt = $pdo->prepare(
        "SELECT id FROM businesses WHERE owner_id = (SELECT id FROM users WHERE email = 'demo@inventorylite.app' LIMIT 1) LIMIT 1"
    );
    $demoBusinessStmt->execute();
    $demoBusinessId = $demoBusinessStmt->fetchColumn();
    if ($demoBusinessId) {
        ensureSubscription($pdo, (int) $demoBusinessId, 'growth', 'active', 5, false);
    }

    seedSampleTenants($pdo);
    echo "Platform admin: admin@inventorylite.app / admin1234\n";
    echo "Demo login: demo@inventorylite.app / demo1234\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Installer error: ' . $e->getMessage() . "\n");
    exit(1);
}
