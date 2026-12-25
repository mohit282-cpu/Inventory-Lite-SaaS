<?php
declare(strict_types=1);

// Front Controller — Inventory Lite SaaS (PHP + MySQL)
$config = require __DIR__ . '/config/config.php';

// Security & error settings
if ($config['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// Harden session cookies (HttpOnly, SameSite=Lax, Secure automatically under HTTPS)
session_name($config['app']['session_name']);
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'lifetime' => $config['app']['session_lifetime'],
    'path' => '/',
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simple PSR-4 autoloader for App\*
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/app/' . $rel . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/app/Core/Helpers.php';

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\I18n;
use App\Core\ImageOptimizer;
use App\Core\JobQueue;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Router;
use App\Core\Tracing;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\PlatformService;

Database::configure($config['db']);
Tracing::start();
register_shutdown_function(static function (): void {
    Tracing::finish(current_path());
});

// Baseline security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$router = new Router();

// ==================== Language Switcher ====================
$router->get('/lang/{code}', function (array $params) {
    I18n::setLocale($params['code']);
    if (Auth::check()) {
        Database::execute('UPDATE users SET language = ? WHERE id = ?', [I18n::locale(), Auth::userId()]);
    }
    redirect($_SERVER['HTTP_REFERER'] ?? url('/'));
});

// ==================== Public Routes ====================
$router->get('/', function () {
    if (($_GET['source'] ?? '') === 'pwa') {
        redirect(url(Auth::check() ? '/app/dashboard' : '/auth/login'));
    }
    render('public/home', ['title' => 'Inventory Lite — Simple Stock, Sales & Udhaar Management for Nepal'], 'public');
});

$router->get('/demo', function () {
    render('public/demo', ['title' => 'Live Demo — Inventory Lite Nepal'], 'public');
});

$router->get('/health', function () {
    Database::fetchOne('SELECT 1 AS ok');
    json_response([
        'status' => 'ok',
        'stack' => 'PHP + MySQL',
        'php' => PHP_VERSION,
        'cache_driver' => Cache::driver(),
        'p95_latency_ms' => Tracing::p95Ms(),
        'queue_pending' => JobQueue::pendingCount(),
        'trace_id' => Tracing::traceId(),
        'time' => date('c'),
    ]);
});

// ==================== Auth Routes ====================
$router->get('/auth/login', function () {
    if (Auth::check()) redirect(url('/app/dashboard'));
    render('auth/login', ['title' => 'Sign In — Inventory Lite'], 'auth');
});

$router->get('/sign-in', fn() => redirect(url('/auth/login')));

$router->post('/auth/login', function () {
    RateLimiter::enforce('auth_login', 15, 60);
    Csrf::verifyOrAbort();
    $email = (string) ($_POST['email'] ?? '');
    $pass = (string) ($_POST['password'] ?? '');
    if (Auth::attempt($email, $pass)) {
        if (Auth::isPlatformAdmin() && Auth::businessId() <= 0) {
            redirect(url('/admin/dashboard'));
        }
        redirect(url(Auth::businessId() > 0 ? '/app/dashboard' : '/onboarding'));
    }
    flash('error', 'Invalid email or password.');
    redirect(url('/auth/login'));
});

$router->post('/auth/demo-login', function () {
    Csrf::verifyOrAbort();
    if (Auth::attempt('demo@inventorylite.app', 'demo1234')) {
        flash('success', 'Welcome to the Himalayan Mart demo workspace!');
        redirect(url('/app/dashboard'));
    }
    flash('error', 'Demo account not found. Run: php database/install.php');
    redirect(url('/auth/login'));
});

$router->get('/auth/signup', function () {
    if (Auth::check()) redirect(url('/app/dashboard'));
    render('auth/signup', ['title' => 'Create Account — Inventory Lite'], 'auth');
});

$router->get('/sign-up', fn() => redirect(url('/auth/signup')));

$router->post('/auth/signup', function () {
    RateLimiter::enforce('auth_signup', 10, 60);
    Csrf::verifyOrAbort();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? '')) ?: null;
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        flash('error', 'Please enter a valid name, email, and password (min 6 characters).');
        redirect(url('/auth/signup'));
    }
    $exists = Database::fetchOne('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
    if ($exists) {
        flash('error', 'An account with this email already exists.');
        redirect(url('/auth/signup'));
    }

    $userId = Database::insert(
        'INSERT INTO users (name, email, password_hash, phone) VALUES (?, ?, ?, ?)',
        [$name, $email, app_hash_password($password), $phone]
    );
    Auth::loginById($userId);
    redirect(url('/onboarding'));
});

$router->post('/auth/logout', function () {
    Csrf::verifyOrAbort();
    Auth::logout();
    redirect(url('/'));
});

// ==================== Onboarding ====================
$router->get('/onboarding', function () {
    Auth::requireAuth(false);
    $plans = Database::fetchAll('SELECT * FROM saas_plans WHERE is_active = 1 ORDER BY price_monthly ASC');
    render('auth/onboarding', ['title' => 'Choose Plan & Set Up Business — Inventory Lite', 'plans' => $plans], 'auth');
});

$router->post('/onboarding', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth(false);
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Business name is required.');
        redirect(url('/onboarding'));
    }
    $taxType = in_array($_POST['tax_registration_type'] ?? '', ['NONE', 'PAN', 'VAT'], true) ? $_POST['tax_registration_type'] : 'NONE';
    $pan = trim((string) ($_POST['pan_number'] ?? '')) ?: null;
    $currency = in_array($_POST['currency'] ?? '', ['NPR', 'USD', 'EUR', 'INR'], true) ? $_POST['currency'] : 'NPR';
    $planId = (int) ($_POST['plan_id'] ?? 0);
    $cycle = ($_POST['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';

    $bizId = Database::transaction(function () use ($name, $taxType, $pan, $currency, $planId, $cycle) {
        $id = Database::insert(
            'INSERT INTO businesses (name, owner_id, phone, address, tax_registration_type, pan_number, vat_number, currency)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$name, Auth::userId(), trim((string) ($_POST['phone'] ?? '')) ?: null, trim((string) ($_POST['address'] ?? '')) ?: null, $taxType, $pan, $taxType === 'VAT' ? $pan : null, $currency]
        );
        Database::insert('INSERT INTO business_members (business_id, user_id, role) VALUES (?, ?, ?)', [$id, Auth::userId(), 'owner']);
        Database::execute('UPDATE users SET active_business_id = ?, onboarding_completed = 1 WHERE id = ?', [$id, Auth::userId()]);

        // Record chosen SaaS plan as a 14-day free trial subscription
        $plan = $planId > 0
            ? Database::fetchOne('SELECT * FROM saas_plans WHERE id = ? LIMIT 1', [$planId])
            : Database::fetchOne('SELECT * FROM saas_plans WHERE is_active = 1 ORDER BY price_monthly ASC LIMIT 1');
        if ($plan) {
            $amt = $cycle === 'yearly' ? (float) $plan['price_yearly'] : (float) $plan['price_monthly'];
            Database::insert(
                'INSERT INTO saas_subscriptions (business_id, plan_id, billing_cycle, amount, status, starts_at, ends_at, notes)
                 VALUES (?, ?, ?, ?, "trial", CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), ?)',
                [$id, (int) $plan['id'], $cycle, $amt, '14-day trial started during onboarding']
            );
        }
        return $id;
    });

    Auth::switchBusiness($bizId);
    flash('success', "Welcome to {$name}! Your 14-day free trial workspace is ready.");
    redirect(url('/app/dashboard'));
});

// ==================== Authenticated App Routes ====================
$router->post('/app/switch-business', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth(true);
    Auth::switchBusiness((int) ($_POST['business_id'] ?? 0));
    redirect(url('/app/dashboard'));
});

$router->get('/app', fn() => redirect(url('/app/dashboard')));

$router->get('/app/dashboard', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $metrics = Cache::remember("biz:{$bizId}:dashboard_metrics", 20, fn() => ReportService::dashboardMetrics($bizId));
    $lowStock = ProductService::listProducts($bizId, '', null, true, true);
    $recentSales = Database::fetchAll(
        'SELECT s.*, c.name AS customer_name FROM sales s
         LEFT JOIN customers c ON c.id = s.customer_id
         WHERE s.business_id = ? ORDER BY s.created_at DESC LIMIT 8',
        [$bizId]
    );
    $topDebtors = Database::fetchAll(
        'SELECT * FROM customers WHERE business_id = ? AND total_due > 0 ORDER BY total_due DESC LIMIT 6',
        [$bizId]
    );
    render('app/dashboard', [
        'title' => 'Dashboard — Inventory Lite',
        'metrics' => $metrics,
        'lowStock' => array_slice($lowStock, 0, 6),
        'recentSales' => $recentSales,
        'topDebtors' => $topDebtors,
    ]);
});

// POS & Sales
$router->get('/app/sales/new', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    render('app/pos', [
        'title' => 'POS Terminal — Inventory Lite',
        'products' => ProductService::listProducts($bizId, '', null, false, true),
        'categories' => ProductService::listCategories($bizId),
        'customers' => Database::fetchAll('SELECT * FROM customers WHERE business_id = ? ORDER BY name ASC', [$bizId]),
    ]);
});

$router->post('/app/sales/create', function () {
    Auth::requireAuth();
    $payload = post_json();
    $token = $payload['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!Csrf::verify($token)) {
        json_response(['error' => 'Security token expired. Please refresh the page.'], 419);
    }
    try {
        $result = SaleService::createSale(Auth::businessId(), $payload);
        json_response($result, 201);
    } catch (Throwable $e) {
        json_response(['error' => $e->getMessage()], 400);
    }
});

$router->get('/app/sales', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $search = trim((string) ($_GET['q'] ?? ''));
    $status = trim((string) ($_GET['status'] ?? ''));
    $sql = 'SELECT s.*, c.name AS customer_name, i.id AS invoice_id, i.invoice_number
            FROM sales s
            LEFT JOIN customers c ON c.id = s.customer_id
            LEFT JOIN invoices i ON i.sale_id = s.id
            WHERE s.business_id = ?';
    $params = [$bizId];
    if ($search !== '') {
        $like = '%' . $search . '%';
        $sql .= ' AND (s.sale_number LIKE ? OR c.name LIKE ?)';
        array_push($params, $like, $like);
    }
    if (in_array($status, ['completed', 'cancelled'], true)) {
        $sql .= ' AND s.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY s.created_at DESC LIMIT 100';
    render('app/sales', [
        'title' => 'Sales & Invoices — Inventory Lite',
        'sales' => Database::fetchAll($sql, $params),
        'search' => $search,
        'status' => $status,
    ]);
});

$router->get('/app/sales/{id}', function (array $params) {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $id = (int) $params['id'];
    $sale = Database::fetchOne(
        'SELECT s.*, c.name AS customer_name FROM sales s
         LEFT JOIN customers c ON c.id = s.customer_id
         WHERE s.id = ? AND s.business_id = ? LIMIT 1',
        [$id, $bizId]
    );
    if (!$sale) {
        http_response_code(404);
        render('public/not_found', ['title' => 'Sale Not Found']);
        return;
    }
    render('app/sale_detail', [
        'title' => $sale['sale_number'] . ' — Inventory Lite',
        'sale' => $sale,
        'items' => Database::fetchAll('SELECT * FROM sale_items WHERE sale_id = ? AND business_id = ?', [$id, $bizId]),
        'invoice' => Database::fetchOne('SELECT * FROM invoices WHERE sale_id = ? AND business_id = ? LIMIT 1', [$id, $bizId]),
        'payments' => Database::fetchAll('SELECT * FROM payments WHERE sale_id = ? AND business_id = ? ORDER BY payment_date DESC', [$id, $bizId]),
    ]);
});

$router->post('/app/sales/{id}/cancel', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    try {
        SaleService::cancelSale(Auth::businessId(), (int) $params['id'], (string) ($_POST['reason'] ?? ''));
        flash('success', 'Sale cancelled, stock restored, and invoice voided.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/app/sales/' . (int) $params['id']));
});

$router->post('/app/sales/{id}/return', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $saleId = (int) $params['id'];
    try {
        SaleService::createReturn(
            Auth::businessId(),
            $saleId,
            0.0,
            (string) ($_POST['refund_method'] ?? 'cash'),
            (string) ($_POST['reason'] ?? ''),
            [[
                'sale_item_id' => (int) ($_POST['sale_item_id'] ?? 0),
                'quantity' => (float) ($_POST['quantity'] ?? 0),
            ]]
        );
        flash('success', 'Sales return processed and stock restored.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/app/sales/' . $saleId));
});

// Invoices
$router->get('/app/invoices', function () {
    Auth::requireAuth();
    $invoices = Database::fetchAll(
        'SELECT i.*, s.total, s.vat_amount, c.name AS customer_name
         FROM invoices i
         INNER JOIN sales s ON s.id = i.sale_id
         LEFT JOIN customers c ON c.id = s.customer_id
         WHERE i.business_id = ? ORDER BY i.issue_date DESC LIMIT 100',
        [Auth::businessId()]
    );
    render('app/invoices', ['title' => 'Tax Invoices — Inventory Lite', 'invoices' => $invoices]);
});

$router->get('/app/invoices/{id}', function (array $params) {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $invoice = Database::fetchOne('SELECT * FROM invoices WHERE id = ? AND business_id = ? LIMIT 1', [(int) $params['id'], $bizId]);
    if (!$invoice) {
        http_response_code(404);
        render('public/not_found', ['title' => 'Invoice Not Found']);
        return;
    }
    $sale = Database::fetchOne(
        'SELECT s.*, c.name AS customer_name, c.phone AS customer_phone, c.pan_number AS customer_pan
         FROM sales s LEFT JOIN customers c ON c.id = s.customer_id
         WHERE s.id = ? AND s.business_id = ? LIMIT 1',
        [(int) $invoice['sale_id'], $bizId]
    );
    render('app/invoice_print', [
        'title' => $invoice['invoice_number'] . ' — Tax Invoice',
        'invoice' => $invoice,
        'sale' => $sale,
        'items' => Database::fetchAll('SELECT * FROM sale_items WHERE sale_id = ? AND business_id = ?', [(int) $invoice['sale_id'], $bizId]),
    ]);
});

// Customers & Udhaar
$router->get('/app/customers', function () {
    Auth::requireAuth();
    $customers = Database::fetchAll('SELECT * FROM customers WHERE business_id = ? ORDER BY name ASC', [Auth::businessId()]);
    render('app/customers', ['title' => 'Customers — Inventory Lite', 'customers' => $customers]);
});

$router->post('/app/customers', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name === '') {
        flash('error', 'Customer name is required.');
        redirect(url('/app/customers'));
    }
    $id = Database::insert(
        'INSERT INTO customers (business_id, name, phone, email, address, pan_number) VALUES (?, ?, ?, ?, ?, ?)',
        [Auth::businessId(), $name, trim((string) ($_POST['phone'] ?? '')) ?: null, trim((string) ($_POST['email'] ?? '')) ?: null, trim((string) ($_POST['address'] ?? '')) ?: null, trim((string) ($_POST['pan_number'] ?? '')) ?: null]
    );
    Auth::audit('customer', $id, $name, 'CREATE');
    flash('success', "Customer \"{$name}\" added.");
    redirect(url('/app/customers'));
});

$router->get('/app/customers/{id}', function (array $params) {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $id = (int) $params['id'];
    $customer = Database::fetchOne('SELECT * FROM customers WHERE id = ? AND business_id = ? LIMIT 1', [$id, $bizId]);
    if (!$customer) {
        http_response_code(404);
        render('public/not_found', ['title' => 'Customer Not Found']);
        return;
    }
    render('app/customer_detail', [
        'title' => $customer['name'] . ' — Udhaar Ledger',
        'customer' => $customer,
        'sales' => Database::fetchAll('SELECT * FROM sales WHERE business_id = ? AND customer_id = ? ORDER BY created_at DESC', [$bizId, $id]),
        'payments' => Database::fetchAll('SELECT * FROM payments WHERE business_id = ? AND customer_id = ? ORDER BY payment_date DESC', [$bizId, $id]),
    ]);
});

$router->post('/app/customers/{id}/payment', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    $custId = (int) $params['id'];
    try {
        SaleService::recordCustomerPayment(
            Auth::businessId(),
            $custId,
            (float) ($_POST['amount'] ?? 0),
            (string) ($_POST['payment_method'] ?? 'cash'),
            null,
            '',
            trim((string) ($_POST['notes'] ?? ''))
        );
        flash('success', 'Udhaar payment recorded successfully.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/app/customers/' . $custId));
});

$router->get('/app/credit', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $debtors = Database::fetchAll('SELECT * FROM customers WHERE business_id = ? AND total_due > 0 ORDER BY total_due DESC', [$bizId]);
    $totalDue = array_sum(array_map(fn($c) => (float) $c['total_due'], $debtors));
    render('app/credit', ['title' => 'Receivables / Udhaar — Inventory Lite', 'debtors' => $debtors, 'totalDue' => $totalDue]);
});

// Inventory
$router->get('/app/products', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $q = trim((string) ($_GET['q'] ?? ''));
    $catId = !empty($_GET['category_id']) ? (int) $_GET['category_id'] : null;
    render('app/products', [
        'title' => 'Products — Inventory Lite',
        'products' => ProductService::listProducts($bizId, $q, $catId),
        'categories' => ProductService::listCategories($bizId),
        'search' => $q,
        'categoryId' => $catId,
    ]);
});

$router->post('/app/products', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    try {
        ProductService::createProduct(Auth::businessId(), $_POST);
        flash('success', 'Product created successfully.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/app/products'));
});

$router->get('/app/categories', function () {
    Auth::requireAuth();
    render('app/categories', [
        'title' => 'Categories — Inventory Lite',
        'categories' => ProductService::listCategories(Auth::businessId()),
    ]);
});

$router->post('/app/categories', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name !== '') {
        try {
            Database::insert('INSERT INTO categories (business_id, name, description) VALUES (?, ?, ?)', [Auth::businessId(), $name, trim((string) ($_POST['description'] ?? '')) ?: null]);
            flash('success', "Category \"{$name}\" added.");
        } catch (Throwable) {
            flash('error', 'Category name already exists.');
        }
    }
    redirect(url('/app/categories'));
});

$router->get('/app/stock', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $movements = Database::fetchAll(
        'SELECT sm.*, p.name AS product_name, p.sku FROM stock_movements sm
         INNER JOIN products p ON p.id = sm.product_id
         WHERE sm.business_id = ? ORDER BY sm.created_at DESC LIMIT 100',
        [$bizId]
    );
    render('app/stock', [
        'title' => 'Stock Management — Inventory Lite',
        'movements' => $movements,
        'products' => ProductService::listProducts($bizId),
    ]);
});

$router->post('/app/stock/adjust', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    try {
        ProductService::adjustStock(
            Auth::businessId(),
            (int) ($_POST['product_id'] ?? 0),
            (string) ($_POST['type'] ?? 'stock_in'),
            (float) ($_POST['quantity'] ?? 0),
            trim((string) ($_POST['reason'] ?? ''))
        );
        flash('success', 'Stock updated and logged.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/app/stock'));
});

// Purchasing
$router->get('/app/suppliers', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $suppliers = Database::fetchAll('SELECT * FROM suppliers WHERE business_id = ? ORDER BY name ASC', [Auth::businessId()]);
    render('app/suppliers', ['title' => 'Suppliers — Inventory Lite', 'suppliers' => $suppliers]);
});

$router->post('/app/suppliers', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name !== '') {
        $id = Database::insert(
            'INSERT INTO suppliers (business_id, name, phone, email, address, pan_vat_number) VALUES (?, ?, ?, ?, ?, ?)',
            [Auth::businessId(), $name, trim((string) ($_POST['phone'] ?? '')) ?: null, trim((string) ($_POST['email'] ?? '')) ?: null, trim((string) ($_POST['address'] ?? '')) ?: null, trim((string) ($_POST['pan_vat_number'] ?? '')) ?: null]
        );
        Auth::audit('supplier', $id, $name, 'CREATE');
        flash('success', "Supplier \"{$name}\" added.");
    }
    redirect(url('/app/suppliers'));
});

$router->post('/app/suppliers/payment', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    try {
        PurchaseService::recordSupplierPayment(
            Auth::businessId(),
            (int) ($_POST['supplier_id'] ?? 0),
            (float) ($_POST['amount'] ?? 0),
            (string) ($_POST['payment_method'] ?? 'bank_transfer'),
            '',
            trim((string) ($_POST['notes'] ?? ''))
        );
        flash('success', 'Supplier payment recorded.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/app/suppliers'));
});

$router->get('/app/purchases', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $bizId = Auth::businessId();
    $purchases = Database::fetchAll(
        'SELECT p.*, s.name AS supplier_name FROM purchases p
         INNER JOIN suppliers s ON s.id = p.supplier_id
         WHERE p.business_id = ? ORDER BY p.purchase_date DESC, p.id DESC LIMIT 100',
        [$bizId]
    );
    render('app/purchases', [
        'title' => 'Purchases — Inventory Lite',
        'purchases' => $purchases,
        'suppliers' => Database::fetchAll('SELECT * FROM suppliers WHERE business_id = ? ORDER BY name ASC', [$bizId]),
        'products' => ProductService::listProducts($bizId),
    ]);
});

$router->post('/app/purchases', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    try {
        PurchaseService::createPurchase(Auth::businessId(), [
            'supplier_id' => (int) ($_POST['supplier_id'] ?? 0),
            'supplier_invoice_number' => $_POST['supplier_invoice_number'] ?? '',
            'purchase_date' => $_POST['purchase_date'] ?? date('Y-m-d'),
            'paid_amount' => (float) ($_POST['paid_amount'] ?? 0),
            'vat_enabled' => !empty($_POST['vat_enabled']),
            'items' => [[
                'product_id' => (int) ($_POST['product_id'] ?? 0),
                'quantity' => (float) ($_POST['quantity'] ?? 0),
                'purchase_price' => (float) ($_POST['purchase_price'] ?? 0),
            ]],
        ]);
        flash('success', 'Purchase recorded and stock replenished.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/app/purchases'));
});

// Expenses & Assets
$router->get('/app/expenses', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $expenses = Database::fetchAll('SELECT * FROM expenses WHERE business_id = ? ORDER BY expense_date DESC, id DESC LIMIT 100', [Auth::businessId()]);
    $total = array_sum(array_map(fn($e) => (float) $e['amount'], $expenses));
    render('app/expenses', ['title' => 'Expenses — Inventory Lite', 'expenses' => $expenses, 'totalExpenses' => $total]);
});

$router->post('/app/expenses', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $amount = (float) ($_POST['amount'] ?? 0);
    $title = trim((string) ($_POST['title'] ?? ''));
    if ($title !== '' && $amount > 0) {
        $id = Database::insert(
            'INSERT INTO expenses (business_id, title, category, description, amount, expense_date, payment_method, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [Auth::businessId(), $title, trim((string) ($_POST['category'] ?? 'Other')), trim((string) ($_POST['description'] ?? '')) ?: null, $amount, $_POST['expense_date'] ?? date('Y-m-d'), $_POST['payment_method'] ?? 'cash', Auth::userId()]
        );
        Auth::audit('expense', $id, $title, 'CREATE', ['amount' => $amount]);
        flash('success', 'Expense recorded.');
    }
    redirect(url('/app/expenses'));
});

$router->get('/app/assets', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $assets = Database::fetchAll('SELECT * FROM store_assets WHERE business_id = ? ORDER BY id DESC', [Auth::businessId()]);
    render('app/assets', ['title' => 'Store Assets — Inventory Lite', 'assets' => $assets]);
});

$router->post('/app/assets', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name !== '') {
        Database::insert(
            'INSERT INTO store_assets (business_id, name, serial_number, category, cost, purchase_date, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [Auth::businessId(), $name, trim((string) ($_POST['serial_number'] ?? '')) ?: null, trim((string) ($_POST['category'] ?? 'Equipment')), (float) ($_POST['cost'] ?? 0), $_POST['purchase_date'] ?: null, Auth::userId()]
        );
        flash('success', 'Store asset added.');
    }
    redirect(url('/app/assets'));
});

// ==================== 3Click Accounting Modules ====================
// Vouchers & Cash/Bank Accounts
$router->get('/app/vouchers', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $bizId = Auth::businessId();
    $type = trim((string) ($_GET['type'] ?? ''));
    $sql = 'SELECT v.*, a.name AS account_name, ta.name AS to_account_name
            FROM vouchers v
            LEFT JOIN accounts a ON a.id = v.account_id
            LEFT JOIN accounts ta ON ta.id = v.to_account_id
            WHERE v.business_id = ?';
    $params = [$bizId];
    if (in_array($type, ['PAYMENT', 'RECEIPT', 'JOURNAL', 'CONTRA'], true)) {
        $sql .= ' AND v.voucher_type = ?';
        $params[] = $type;
    }
    $sql .= ' ORDER BY v.voucher_date DESC, v.id DESC LIMIT 100';
    render('app/vouchers', [
        'title' => 'Vouchers & Cash/Bank — Inventory Lite',
        'accounts' => Database::fetchAll('SELECT * FROM accounts WHERE business_id = ? ORDER BY type ASC, name ASC', [$bizId]),
        'vouchers' => Database::fetchAll($sql, $params),
        'filterType' => $type,
    ]);
});

$router->post('/app/accounts', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $name = trim((string) ($_POST['name'] ?? ''));
    $bal = (float) ($_POST['opening_balance'] ?? 0);
    if ($name !== '') {
        Database::insert(
            'INSERT INTO accounts (business_id, name, type, account_number, bank_name, opening_balance, current_balance)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [Auth::businessId(), $name, $_POST['type'] ?? 'bank', trim((string) ($_POST['account_number'] ?? '')) ?: null, trim((string) ($_POST['bank_name'] ?? '')) ?: null, $bal, $bal]
        );
        flash('success', "Account \"{$name}\" added.");
    }
    redirect(url('/app/vouchers'));
});

$router->post('/app/vouchers', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $bizId = Auth::businessId();
    $vType = in_array($_POST['voucher_type'] ?? '', ['PAYMENT', 'RECEIPT', 'JOURNAL', 'CONTRA'], true) ? $_POST['voucher_type'] : 'PAYMENT';
    $amount = max(0, (float) ($_POST['amount'] ?? 0));
    $tds = max(0, (float) ($_POST['tds_amount'] ?? 0));
    $net = max(0, round($amount - $tds, 2));
    $acctId = !empty($_POST['account_id']) ? (int) $_POST['account_id'] : null;
    $toAcctId = !empty($_POST['to_account_id']) ? (int) $_POST['to_account_id'] : null;

    if ($amount <= 0) {
        flash('error', 'Amount must be greater than zero.');
        redirect(url('/app/vouchers'));
    }

    Database::transaction(function () use ($bizId, $vType, $amount, $tds, $net, $acctId, $toAcctId) {
        $fy = \App\Core\BsDate::currentFiscalYear($_POST['voucher_date'] ?? null);
        $vNum = Database::nextSequence($bizId, 'VOUCHER', $fy, 'VCH');
        $vid = Database::insert(
            'INSERT INTO vouchers (business_id, voucher_number, voucher_type, voucher_date, account_id, to_account_id, party_name, category, amount, tds_amount, net_amount, narration, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$bizId, $vNum, $vType, $_POST['voucher_date'] ?? date('Y-m-d'), $acctId, $vType === 'CONTRA' ? $toAcctId : null, trim((string) ($_POST['party_name'] ?? '')) ?: null, trim((string) ($_POST['category'] ?? '')) ?: null, $amount, $tds, $net, trim((string) ($_POST['narration'] ?? '')) ?: null, Auth::userId()]
        );
        if ($acctId) {
            if ($vType === 'PAYMENT' || $vType === 'CONTRA') {
                Database::execute('UPDATE accounts SET current_balance = current_balance - ? WHERE id = ? AND business_id = ?', [$net, $acctId, $bizId]);
            } elseif ($vType === 'RECEIPT') {
                Database::execute('UPDATE accounts SET current_balance = current_balance + ? WHERE id = ? AND business_id = ?', [$net, $acctId, $bizId]);
            }
        }
        if ($vType === 'CONTRA' && $toAcctId) {
            Database::execute('UPDATE accounts SET current_balance = current_balance + ? WHERE id = ? AND business_id = ?', [$net, $toAcctId, $bizId]);
        }
        Auth::audit('voucher', $vid, $vNum, 'CREATE', ['type' => $vType, 'amount' => $amount, 'tds' => $tds]);
    });
    flash('success', 'Voucher posted and account balances updated.');
    redirect(url('/app/vouchers'));
});

// Quotations / Estimates + One-Click Convert to Sale
$router->get('/app/quotations', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $quotes = Database::fetchAll(
        'SELECT q.*, c.name AS customer_name FROM quotations q
         LEFT JOIN customers c ON c.id = q.customer_id
         WHERE q.business_id = ? ORDER BY q.id DESC LIMIT 100',
        [$bizId]
    );
    render('app/quotations', [
        'title' => 'Quotations & Estimates — Inventory Lite',
        'quotations' => $quotes,
        'customers' => Database::fetchAll('SELECT * FROM customers WHERE business_id = ? ORDER BY name ASC', [$bizId]),
        'products' => ProductService::listProducts($bizId, '', null, false, true),
    ]);
});

$router->post('/app/quotations', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $pid = (int) ($_POST['product_id'] ?? 0);
    $qty = max(0.01, (float) ($_POST['quantity'] ?? 1));
    $disc = max(0, (float) ($_POST['discount'] ?? 0));
    $vatOn = !empty($_POST['vat_enabled']);
    $prod = Database::fetchOne('SELECT id, name, selling_price FROM products WHERE id = ? AND business_id = ? LIMIT 1', [$pid, $bizId]);
    if (!$prod) {
        flash('error', 'Select a valid product.');
        redirect(url('/app/quotations'));
    }
    $sub = round((float) $prod['selling_price'] * $qty, 2);
    $taxable = max(0, $sub - $disc);
    $vat = $vatOn ? round($taxable * 0.13, 2) : 0.0;
    $total = round($taxable + $vat, 2);
    Database::transaction(function () use ($bizId, $prod, $qty, $sub, $disc, $vatOn, $vat, $total) {
        $qNum = Database::nextSequence($bizId, 'QUOTATION', \App\Core\BsDate::currentFiscalYear(), 'QT');
        $qid = Database::insert(
            'INSERT INTO quotations (business_id, quotation_number, customer_id, quote_date, valid_until, subtotal, discount, vat_enabled, vat_amount, total, status, notes, created_by)
             VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$bizId, $qNum, !empty($_POST['customer_id']) ? (int) $_POST['customer_id'] : null, $_POST['valid_until'] ?: null, $sub, $disc, $vatOn ? 1 : 0, $vat, $total, 'SENT', trim((string) ($_POST['notes'] ?? '')) ?: null, Auth::userId()]
        );
        Database::insert(
            'INSERT INTO quotation_items (business_id, quotation_id, product_id, product_name_snapshot, quantity, unit_price, total)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$bizId, $qid, $prod['id'], $prod['name'], $qty, $prod['selling_price'], $sub]
        );
    });
    flash('success', 'Quotation created.');
    redirect(url('/app/quotations'));
});

$router->post('/app/quotations/{id}/convert', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $qid = (int) $params['id'];
    $quote = Database::fetchOne('SELECT * FROM quotations WHERE id = ? AND business_id = ? LIMIT 1', [$qid, $bizId]);
    if (!$quote || $quote['status'] === 'CONVERTED') {
        flash('error', 'Quotation not found or already converted.');
        redirect(url('/app/quotations'));
    }
    $qItems = Database::fetchAll('SELECT * FROM quotation_items WHERE quotation_id = ? AND business_id = ?', [$qid, $bizId]);
    try {
        $res = SaleService::createSale($bizId, [
            'customer_id' => $quote['customer_id'],
            'discount_type' => 'fixed',
            'discount_value' => (float) $quote['discount'],
            'vat_enabled' => (bool) $quote['vat_enabled'],
            'payment_method' => 'cash',
            'notes' => "Converted from {$quote['quotation_number']}",
            'items' => array_map(fn($it) => ['product_id' => (int) $it['product_id'], 'quantity' => (float) $it['quantity'], 'unit_price' => (float) $it['unit_price']], $qItems),
        ]);
        Database::execute('UPDATE quotations SET status = ?, converted_sale_id = ? WHERE id = ? AND business_id = ?', ['CONVERTED', $res['sale_id'], $qid, $bizId]);
        flash('success', "Converted to {$res['sale_number']} & {$res['invoice_number']}!");
        redirect(url('/app/sales/' . $res['sale_id']));
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
        redirect(url('/app/quotations'));
    }
});

// Other Income
$router->get('/app/incomes', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $rows = Database::fetchAll('SELECT * FROM other_incomes WHERE business_id = ? ORDER BY income_date DESC, id DESC LIMIT 100', [Auth::businessId()]);
    $total = array_sum(array_map(fn($r) => (float) $r['amount'], $rows));
    render('app/incomes', ['title' => 'Other Income — Inventory Lite', 'incomes' => $rows, 'totalIncome' => $total]);
});

$router->post('/app/incomes', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $title = trim((string) ($_POST['title'] ?? ''));
    $amount = (float) ($_POST['amount'] ?? 0);
    if ($title !== '' && $amount > 0) {
        $id = Database::insert(
            'INSERT INTO other_incomes (business_id, title, category, income_date, amount, tds_amount, vat_amount, payment_method, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [Auth::businessId(), $title, trim((string) ($_POST['category'] ?? 'Service Income')), $_POST['income_date'] ?? date('Y-m-d'), $amount, max(0, (float) ($_POST['tds_amount'] ?? 0)), max(0, (float) ($_POST['vat_amount'] ?? 0)), $_POST['payment_method'] ?? 'bank_transfer', trim((string) ($_POST['notes'] ?? '')) ?: null, Auth::userId()]
        );
        Auth::audit('other_income', $id, $title, 'CREATE', ['amount' => $amount]);
        flash('success', 'Other income recorded.');
    }
    redirect(url('/app/incomes'));
});

// Financial Reports Center (P&L, Balance Sheet, Trial Balance, VAT Schedules 7-10, Expiry Alerts)
$router->get('/app/reports', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $bizId = Auth::businessId();
    $invVal = (float) (Database::fetchOne('SELECT COALESCE(SUM(stock_quantity * purchase_price), 0) AS v FROM products WHERE business_id = ? AND is_active = 1', [$bizId])['v'] ?? 0);
    $fixedAssets = (float) (Database::fetchOne('SELECT COALESCE(SUM(cost), 0) AS v FROM store_assets WHERE business_id = ? AND status = "ACTIVE"', [$bizId])['v'] ?? 0);
    $payable = (float) (Database::fetchOne('SELECT COALESCE(SUM(outstanding_payable), 0) AS v FROM suppliers WHERE business_id = ?', [$bizId])['v'] ?? 0);
    $otherInc = (float) (Database::fetchOne('SELECT COALESCE(SUM(amount), 0) AS v FROM other_incomes WHERE business_id = ?', [$bizId])['v'] ?? 0);
    $expiring = Database::fetchAll('SELECT * FROM products WHERE business_id = ? AND is_active = 1 AND expiry_date IS NOT NULL AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY expiry_date ASC', [$bizId]);
    render('app/reports', [
        'title' => 'Financial Reports — Inventory Lite',
        'summary' => ReportService::auditSummary($bizId),
        'accounts' => Database::fetchAll('SELECT * FROM accounts WHERE business_id = ?', [$bizId]),
        'inventoryValue' => $invVal,
        'fixedAssets' => $fixedAssets,
        'supplierPayable' => $payable,
        'otherIncome' => $otherInc,
        'expiring' => $expiring,
    ]);
});

// Audit & Compliance (16 Tabs + Filter Bar + Export Center)
$router->get('/app/audit', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $bizId = Auth::businessId();
    $filters = [
        'fiscal_year' => trim((string) ($_GET['fiscal_year'] ?? '')),
        'date_from' => trim((string) ($_GET['date_from'] ?? '')),
        'date_to' => trim((string) ($_GET['date_to'] ?? '')),
        'customer_id' => trim((string) ($_GET['customer_id'] ?? '')),
        'payment_method' => trim((string) ($_GET['payment_method'] ?? '')),
    ];
    $tab = trim((string) ($_GET['tab'] ?? 'overview'));
    $salesRows = Database::fetchAll(
        'SELECT s.*, c.name AS customer_name, i.invoice_number FROM sales s
         LEFT JOIN customers c ON c.id = s.customer_id
         LEFT JOIN invoices i ON i.sale_id = s.id
         WHERE s.business_id = ? ORDER BY s.created_at DESC LIMIT 200',
        [$bizId]
    );
    $purchaseRows = Database::fetchAll(
        'SELECT p.*, s.name AS supplier_name FROM purchases p
         INNER JOIN suppliers s ON s.id = p.supplier_id
         WHERE p.business_id = ? ORDER BY p.purchase_date DESC LIMIT 200',
        [$bizId]
    );
    $payments = Database::fetchAll(
        'SELECT p.*, c.name AS customer_name FROM payments p
         LEFT JOIN customers c ON c.id = p.customer_id
         WHERE p.business_id = ? ORDER BY p.payment_date DESC LIMIT 200',
        [$bizId]
    );
    $returns = Database::fetchAll(
        'SELECT sr.*, s.sale_number FROM sales_returns sr
         LEFT JOIN sales s ON s.id = sr.sale_id
         WHERE sr.business_id = ? ORDER BY sr.return_date DESC LIMIT 100',
        [$bizId]
    );
    render('app/audit', [
        'title' => 'Audit & Compliance — Inventory Lite',
        'tab' => $tab,
        'filters' => $filters,
        'summary' => ReportService::auditSummary($bizId, $filters),
        'seq' => ReportService::sequenceAudit($bizId),
        'salesRows' => $salesRows,
        'purchaseRows' => $purchaseRows,
        'payments' => $payments,
        'returns' => $returns,
        'customers' => Database::fetchAll('SELECT * FROM customers WHERE business_id = ? ORDER BY name ASC', [$bizId]),
        'suppliers' => Database::fetchAll('SELECT * FROM suppliers WHERE business_id = ? ORDER BY name ASC', [$bizId]),
        'products' => ProductService::listProducts($bizId),
        'logs' => Database::fetchAll('SELECT * FROM audit_logs WHERE business_id = ? ORDER BY created_at DESC LIMIT 100', [$bizId]),
    ]);
});

$router->get('/app/audit/export/{type}', function (array $params) {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $bizId = Auth::businessId();
    $type = $params['type'];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z]/', '', $type) . '-export-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');

    if ($type === 'purchases') {
        fputcsv($out, ['Purchase #', 'Supplier Inv', 'Supplier', 'Date (BS)', 'Subtotal', 'VAT', 'Total', 'Paid', 'Due', 'Status']);
        foreach (Database::fetchAll('SELECT p.*, s.name AS supplier_name FROM purchases p INNER JOIN suppliers s ON s.id = p.supplier_id WHERE p.business_id = ? ORDER BY p.purchase_date ASC', [$bizId]) as $r) {
            fputcsv($out, [$r['purchase_number'], $r['supplier_invoice_number'], $r['supplier_name'], bs_date($r['purchase_date']), $r['subtotal'], $r['vat_amount'], $r['total'], $r['paid_amount'], $r['due_amount'], $r['status']]);
        }
    } elseif ($type === 'customers') {
        fputcsv($out, ['Name', 'Phone', 'Email', 'Address', 'PAN', 'Total Udhaar Due']);
        foreach (Database::fetchAll('SELECT * FROM customers WHERE business_id = ? ORDER BY name ASC', [$bizId]) as $r) {
            fputcsv($out, [$r['name'], $r['phone'], $r['email'], $r['address'], $r['pan_number'], $r['total_due']]);
        }
    } elseif ($type === 'suppliers') {
        fputcsv($out, ['Name', 'Phone', 'PAN/VAT', 'Total Purchases', 'Total Paid', 'Payable']);
        foreach (Database::fetchAll('SELECT * FROM suppliers WHERE business_id = ? ORDER BY name ASC', [$bizId]) as $r) {
            fputcsv($out, [$r['name'], $r['phone'], $r['pan_vat_number'], $r['total_purchases'], $r['total_paid'], $r['outstanding_payable']]);
        }
    } elseif ($type === 'products') {
        fputcsv($out, ['Name', 'SKU', 'Category', 'Unit', 'Cost Price', 'Selling Price', 'Stock Qty', 'Valuation']);
        foreach (ProductService::listProducts($bizId) as $r) {
            fputcsv($out, [$r['name'], $r['sku'], $r['category_name'], $r['unit'], $r['purchase_price'], $r['selling_price'], $r['stock_quantity'], round((float) $r['stock_quantity'] * (float) $r['purchase_price'], 2)]);
        }
    } elseif ($type === 'expenses') {
        fputcsv($out, ['Date (BS)', 'Title', 'Category', 'Method', 'Amount', 'Description']);
        foreach (Database::fetchAll('SELECT * FROM expenses WHERE business_id = ? ORDER BY expense_date ASC', [$bizId]) as $r) {
            fputcsv($out, [bs_date($r['expense_date']), $r['title'], $r['category'], $r['payment_method'], $r['amount'], $r['description']]);
        }
    } else {
        fputcsv($out, ['Sale #', 'Invoice #', 'FY', 'Date (AD)', 'Date (BS)', 'Customer', 'Subtotal', 'Discount', 'Taxable', 'VAT', 'Total', 'Paid', 'Due', 'Method', 'Status']);
        foreach (Database::fetchAll('SELECT s.*, i.invoice_number, c.name AS customer FROM sales s LEFT JOIN invoices i ON i.sale_id = s.id LEFT JOIN customers c ON c.id = s.customer_id WHERE s.business_id = ? ORDER BY s.created_at ASC', [$bizId]) as $r) {
            fputcsv($out, [$r['sale_number'], $r['invoice_number'], $r['fiscal_year'], $r['created_at'], bs_date($r['created_at']), $r['customer'] ?? 'Walk-in', $r['subtotal'], $r['discount_amount'], $r['taxable_amount'], $r['vat_amount'], $r['total'], $r['paid_amount'], $r['due_amount'], $r['payment_method'], $r['status']]);
        }
    }
    fclose($out);
    exit;
});

// Keep backwards-compatible redirect for old sales export URL
$router->get('/app/audit/export-sales', fn() => redirect(url('/app/audit/export/sales')));

// Settings
$router->get('/app/settings', function () {
    Auth::requireRole(['owner', 'admin']);
    $members = Database::fetchAll(
        'SELECT u.name, u.email, bm.role FROM business_members bm
         INNER JOIN users u ON u.id = bm.user_id
         WHERE bm.business_id = ? ORDER BY bm.id ASC',
        [Auth::businessId()]
    );
    render('app/settings', ['title' => 'Settings — Inventory Lite', 'members' => $members]);
});

$router->post('/app/settings', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $bizId = Auth::businessId();
    $taxType = in_array($_POST['tax_registration_type'] ?? '', ['NONE', 'PAN', 'VAT'], true) ? $_POST['tax_registration_type'] : 'NONE';
    $pan = trim((string) ($_POST['pan_number'] ?? '')) ?: null;
    Database::execute(
        'UPDATE businesses SET name = ?, phone = ?, email = ?, address = ?, tax_registration_type = ?, pan_number = ?, vat_number = ?, vat_rate = ?, invoice_footer = ?
         WHERE id = ?',
        [
            trim((string) ($_POST['name'] ?? 'Business')),
            trim((string) ($_POST['phone'] ?? '')) ?: null,
            trim((string) ($_POST['email'] ?? '')) ?: null,
            trim((string) ($_POST['address'] ?? '')) ?: null,
            $taxType, $pan, $taxType === 'VAT' ? $pan : null,
            max(0, min(50, (float) ($_POST['vat_rate'] ?? 13.0))),
            trim((string) ($_POST['invoice_footer'] ?? '')) ?: null,
            $bizId,
        ]
    );
    Auth::audit('business', $bizId, null, 'UPDATE', ['tax_mode' => $taxType]);
    flash('success', 'Business settings updated.');
    redirect(url('/app/settings'));
});

$router->post('/app/settings/calendar', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $fmt = in_array($_POST['date_format'] ?? '', ['BS_AD', 'BS_ONLY'], true) ? $_POST['date_format'] : 'BS_AD';
    Database::execute('UPDATE businesses SET date_format = ? WHERE id = ?', [$fmt, Auth::businessId()]);
    flash('success', 'Nepal dual calendar preferences saved.');
    redirect(url('/app/settings?tab=business'));
});

$router->post('/app/settings/account', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth(true);
    $action = (string) ($_POST['action'] ?? 'profile');
    if ($action === 'password') {
        $cur = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $cfm = (string) ($_POST['confirm_password'] ?? '');
        $u = Database::fetchOne('SELECT password_hash FROM users WHERE id = ? LIMIT 1', [Auth::userId()]);
        if (!$u || !password_verify($cur, (string) $u['password_hash'])) {
            flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6 || $new !== $cfm) {
            flash('error', 'New passwords must match and be at least 6 characters.');
        } else {
            Database::execute('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), Auth::userId()]);
            flash('success', 'Password updated successfully.');
        }
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name !== '') {
            Database::execute('UPDATE users SET name = ?, phone = ? WHERE id = ?', [$name, trim((string) ($_POST['phone'] ?? '')) ?: null, Auth::userId()]);
            flash('success', 'Profile updated.');
        }
    }
    redirect(url('/app/settings?tab=account'));
});

// ==================== Platform Admin ====================
$router->get('/admin', fn() => redirect(url('/admin/dashboard')));

$router->get('/admin/dashboard', function () {
    Auth::requirePlatformAdmin();
    render('admin/dashboard', [
        'title' => 'Platform Overview — Inventory Lite Admin',
        'stats' => PlatformService::stats(),
        'attention' => PlatformService::attentionTenants(),
        'recentActions' => PlatformService::recentActions(8),
    ], 'admin');
});

$router->get('/admin/tenants', function () {
    Auth::requirePlatformAdmin();
    $filters = [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'plan' => (string) ($_GET['plan'] ?? ''),
        'status' => (string) ($_GET['status'] ?? ''),
        'page' => max(1, (int) ($_GET['page'] ?? 1)),
    ];
    $result = PlatformService::tenants($filters['q'], $filters['plan'], $filters['status'], $filters['page']);
    render('admin/tenants', [
        'title' => 'Tenants — Inventory Lite Admin',
        'result' => $result,
        'filters' => $filters,
        'plans' => PlatformService::PLANS,
        'statuses' => PlatformService::STATUSES,
    ], 'admin');
});

$router->get('/admin/tenants/{id}', function (array $params) {
    Auth::requirePlatformAdmin();
    $tenant = PlatformService::tenant((int) $params['id']);
    if (!$tenant) {
        http_response_code(404);
        render('public/not_found', ['title' => 'Tenant Not Found'], 'admin');
        return;
    }
    render('admin/tenant', [
        'title' => $tenant['business']['name'] . ' — Tenant',
        'tenant' => $tenant,
        'plans' => PlatformService::PLANS,
        'statuses' => PlatformService::STATUSES,
    ], 'admin');
});

$router->post('/admin/tenants/{id}/subscription', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $businessId = (int) $params['id'];
    try {
        $name = PlatformService::updateSubscription($businessId, $_POST);
        PlatformService::logAction(
            Auth::userId(),
            (string) Auth::user()['name'],
            'subscription.update',
            'business',
            $businessId,
            $name,
            [
                'plan' => (string) ($_POST['plan'] ?? ''),
                'status' => (string) ($_POST['status'] ?? ''),
                'max_users' => (int) ($_POST['max_users'] ?? 0),
                'max_products' => (int) ($_POST['max_products'] ?? 0),
            ]
        );
        flash('success', 'Subscription updated for "' . $name . '".');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/admin/tenants/' . $businessId));
});

$router->post('/admin/tenants/{id}/status', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $businessId = (int) $params['id'];
    try {
        $tenant = PlatformService::tenant($businessId);
        if (!$tenant) {
            throw new RuntimeException('Tenant not found.');
        }
        $status = in_array($_POST['status'] ?? '', PlatformService::STATUSES, true)
            ? (string) $_POST['status']
            : 'active';
        PlatformService::setStatus($businessId, $status);
        PlatformService::logAction(
            Auth::userId(),
            (string) Auth::user()['name'],
            'subscription.status',
            'business',
            $businessId,
            $tenant['business']['name'],
            ['status' => $status]
        );
        flash('success', 'Subscription status updated for "' . $tenant['business']['name'] . '".');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/admin/tenants/' . $businessId));
});

$router->post('/admin/tenants/{id}/impersonate', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $businessId = (int) $params['id'];
    $business = Database::fetchOne('SELECT id, name FROM businesses WHERE id = ? LIMIT 1', [$businessId]);
    if (!$business) {
        flash('error', 'Tenant not found.');
        redirect(url('/admin/tenants'));
    }
    if (Auth::impersonateBusiness($businessId)) {
        PlatformService::logAction(
            Auth::userId(),
            (string) Auth::user()['name'],
            'tenant.impersonate',
            'business',
            $businessId,
            $business['name']
        );
        flash('success', 'Viewing "' . $business['name'] . '" as platform administrator.');
        redirect(url('/app/dashboard'));
    }
    flash('error', 'Unable to impersonate that workspace.');
    redirect(url('/admin/tenants/' . $businessId));
});

$router->post('/admin/exit-impersonation', function () {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    if (empty($_SESSION['impersonating_business_id'])) {
        redirect(url('/admin/dashboard'));
    }
    $impersonated = (int) $_SESSION['impersonating_business_id'];
    $business = Database::fetchOne('SELECT name FROM businesses WHERE id = ? LIMIT 1', [$impersonated]);
    Auth::exitImpersonation();
    PlatformService::logAction(
        Auth::userId(),
        (string) Auth::user()['name'],
        'tenant.exit_impersonation',
        'business',
        $impersonated,
        $business['name'] ?? null
    );
    flash('success', 'Returned to the platform console.');
    redirect(url('/admin/dashboard'));
});

$router->get('/admin/users', function () {
    Auth::requirePlatformAdmin();
    $filters = [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'status' => in_array($_GET['status'] ?? '', ['ACTIVE', 'BLOCKED'], true) ? (string) $_GET['status'] : '',
        'platform' => in_array($_GET['platform'] ?? '', ['admin', 'customer'], true) ? (string) $_GET['platform'] : '',
        'page' => max(1, (int) ($_GET['page'] ?? 1)),
    ];
    $result = PlatformService::users($filters['q'], $filters['status'], $filters['platform'], $filters['page']);
    render('admin/users', [
        'title' => 'Users — Inventory Lite Admin',
        'result' => $result,
        'filters' => $filters,
    ], 'admin');
});

$router->post('/admin/users/{id}/status', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $userId = (int) $params['id'];
    try {
        if ($userId === Auth::userId() && ($_POST['status'] ?? '') === 'BLOCKED') {
            throw new RuntimeException('You cannot block your own account.');
        }
        $target = Database::fetchOne('SELECT id, name, account_status FROM users WHERE id = ? LIMIT 1', [$userId]);
        if (!$target) {
            throw new RuntimeException('User not found.');
        }
        $status = ($_POST['status'] ?? '') === 'BLOCKED' ? 'BLOCKED' : 'ACTIVE';
        Database::execute('UPDATE users SET account_status = ? WHERE id = ?', [$status, $userId]);
        PlatformService::logAction(
            Auth::userId(),
            (string) Auth::user()['name'],
            'user.status',
            'user',
            $userId,
            $target['name'],
            ['status' => $status, 'previous' => $target['account_status']]
        );
        flash('success', 'User "' . $target['name'] . '" updated.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/admin/users'));
});

$router->post('/admin/users/{id}/role', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $userId = (int) $params['id'];
    try {
        $role = in_array($_POST['platform_role'] ?? '', ['admin', 'customer'], true)
            ? (string) $_POST['platform_role']
            : 'customer';
        if ($userId === Auth::userId() && $role === 'customer') {
            throw new RuntimeException('You cannot remove your own platform administrator access.');
        }
        $target = Database::fetchOne('SELECT id, name, platform_role FROM users WHERE id = ? LIMIT 1', [$userId]);
        if (!$target) {
            throw new RuntimeException('User not found.');
        }
        if ($target['platform_role'] === 'admin' && $role === 'customer') {
            $admins = (int) Database::fetchOne(
                "SELECT COUNT(*) AS c FROM users WHERE platform_role = 'admin'"
            )['c'];
            if ($admins <= 1) {
                throw new RuntimeException('At least one platform administrator must remain.');
            }
        }
        Database::execute('UPDATE users SET platform_role = ? WHERE id = ?', [$role, $userId]);
        PlatformService::logAction(
            Auth::userId(),
            (string) Auth::user()['name'],
            'user.role',
            'user',
            $userId,
            $target['name'],
            ['platform_role' => $role, 'previous' => $target['platform_role']]
        );
        flash('success', 'Platform role updated for "' . $target['name'] . '".');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect(url('/admin/users'));
});

$router->get('/admin/actions', function () {
    Auth::requirePlatformAdmin();
    $filters = [
        'q' => trim((string) ($_GET['q'] ?? '')),
        'action' => (string) ($_GET['action'] ?? ''),
        'page' => max(1, (int) ($_GET['page'] ?? 1)),
    ];
    $result = PlatformService::actions($filters['q'], $filters['action'], $filters['page']);
    $actions = Database::fetchAll('SELECT DISTINCT action FROM platform_actions ORDER BY action ASC');
    render('admin/actions', [
        'title' => 'Platform Audit Trail — Inventory Lite Admin',
        'result' => $result,
        'filters' => $filters,
        'actions' => $actions,
    ], 'admin');
});

// ==================== SaaS Plans, Billing & Announcements ====================
$router->get('/admin/plans', function () {
    Auth::requirePlatformAdmin();
    $plans = Database::fetchAll(
        'SELECT p.*, (SELECT COUNT(*) FROM saas_subscriptions s WHERE s.plan_id = p.id AND s.status IN ("trial","active")) AS tenant_count
         FROM saas_plans p ORDER BY p.price_monthly ASC'
    );
    render('admin/plans', ['title' => 'SaaS Plans & Pricing — Platform Admin', 'plans' => $plans], 'admin');
});

$router->post('/admin/plans', function () {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $name = trim((string) ($_POST['name'] ?? ''));
    $slug = strtolower(preg_replace('/[^a-z0-9\-]/', '', (string) ($_POST['slug'] ?? '')));
    if ($name !== '' && $slug !== '') {
        try {
            Database::insert(
                'INSERT INTO saas_plans (name, slug, price_monthly, price_yearly, max_users, max_products, max_businesses, description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$name, $slug, (float) ($_POST['price_monthly'] ?? 0), (float) ($_POST['price_yearly'] ?? 0), max(1, (int) ($_POST['max_users'] ?? 5)), max(1, (int) ($_POST['max_products'] ?? 1000)), max(1, (int) ($_POST['max_businesses'] ?? 1)), trim((string) ($_POST['description'] ?? '')) ?: null]
            );
            flash('success', "Plan \"{$name}\" created.");
        } catch (Throwable) {
            flash('error', 'Plan slug already exists.');
        }
    }
    redirect(url('/admin/plans'));
});

$router->post('/admin/plans/{id}/toggle', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    Database::execute('UPDATE saas_plans SET is_active = 1 - is_active WHERE id = ?', [(int) $params['id']]);
    flash('success', 'Plan visibility updated.');
    redirect(url('/admin/plans'));
});

$router->get('/admin/payments', function () {
    Auth::requirePlatformAdmin();
    $payments = Database::fetchAll(
        'SELECT sp.*, b.name AS business_name FROM saas_payments sp
         INNER JOIN businesses b ON b.id = sp.business_id
         ORDER BY sp.paid_at DESC LIMIT 100'
    );
    $totalRev = array_sum(array_map(fn($p) => (float) $p['amount'], $payments));
    $businesses = Database::fetchAll('SELECT id, name FROM businesses ORDER BY name ASC');
    render('admin/payments', [
        'title' => 'SaaS Billing & Payments — Platform Admin',
        'payments' => $payments,
        'totalRevenue' => $totalRev,
        'businesses' => $businesses,
    ], 'admin');
});

$router->post('/admin/payments', function () {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $bizId = (int) ($_POST['business_id'] ?? 0);
    $amt = (float) ($_POST['amount'] ?? 0);
    if ($bizId > 0 && $amt > 0) {
        Database::insert(
            'INSERT INTO saas_payments (business_id, amount, payment_method, reference_number, status, notes, recorded_by)
             VALUES (?, ?, ?, ?, "paid", ?, ?)',
            [$bizId, $amt, $_POST['payment_method'] ?? 'eSewa', trim((string) ($_POST['reference_number'] ?? '')) ?: null, trim((string) ($_POST['notes'] ?? '')) ?: null, Auth::userId()]
        );
        flash('success', 'SaaS subscription payment recorded.');
    }
    redirect(url('/admin/payments'));
});

$router->get('/admin/announcements', function () {
    Auth::requirePlatformAdmin();
    $rows = Database::fetchAll('SELECT * FROM saas_announcements ORDER BY id DESC');
    render('admin/announcements', ['title' => 'Global Announcements — Platform Admin', 'announcements' => $rows], 'admin');
});

$router->post('/admin/announcements', function () {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $title = trim((string) ($_POST['title'] ?? ''));
    $msg = trim((string) ($_POST['message'] ?? ''));
    $level = in_array($_POST['level'] ?? '', ['info', 'success', 'warning'], true) ? $_POST['level'] : 'info';
    if ($title !== '' && $msg !== '') {
        Database::insert('INSERT INTO saas_announcements (title, message, level, is_active) VALUES (?, ?, ?, 1)', [$title, $msg, $level]);
        flash('success', 'Global announcement published to all tenants.');
    }
    redirect(url('/admin/announcements'));
});

$router->post('/admin/announcements/{id}/toggle', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    Database::execute('UPDATE saas_announcements SET is_active = 1 - is_active WHERE id = ?', [(int) $params['id']]);
    flash('success', 'Announcement status toggled.');
    redirect(url('/admin/announcements'));
});

$router->post('/admin/announcements/{id}/delete', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    Database::execute('DELETE FROM saas_announcements WHERE id = ?', [(int) $params['id']]);
    flash('success', 'Announcement deleted.');
    redirect(url('/admin/announcements'));
});

// ==================== Party Ledger, Income & Expense, Recurring, Payroll, Office Docs ====================
$router->get('/app/party-ledger', function () {
    Auth::requireAuth();
    $bizId = Auth::businessId();
    $customers = Database::fetchAll('SELECT * FROM customers WHERE business_id = ? ORDER BY total_due DESC, name ASC', [$bizId]);
    $suppliers = Database::fetchAll('SELECT * FROM suppliers WHERE business_id = ? ORDER BY outstanding_payable DESC, name ASC', [$bizId]);
    render('app/party_ledger', [
        'title' => 'Party Ledger — Inventory Lite',
        'customers' => $customers,
        'suppliers' => $suppliers,
        'totalReceivable' => array_sum(array_map(fn($c) => (float) $c['total_due'], $customers)),
        'totalPayable' => array_sum(array_map(fn($s) => (float) $s['outstanding_payable'], $suppliers)),
    ]);
});

$router->get('/app/income-expense', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $bizId = Auth::businessId();
    $incomes = Database::fetchAll('SELECT * FROM other_incomes WHERE business_id = ? ORDER BY income_date DESC LIMIT 50', [$bizId]);
    $expenses = Database::fetchAll('SELECT * FROM expenses WHERE business_id = ? ORDER BY expense_date DESC LIMIT 50', [$bizId]);
    render('app/income_expense', [
        'title' => 'Income & Expense — Inventory Lite',
        'incomes' => $incomes,
        'expenses' => $expenses,
        'totalIncome' => array_sum(array_map(fn($i) => (float) $i['amount'], $incomes)),
        'totalExpenses' => array_sum(array_map(fn($e) => (float) $e['amount'], $expenses)),
    ]);
});

$router->get('/app/recurring', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $items = Database::fetchAll('SELECT * FROM recurring_transactions WHERE business_id = ? ORDER BY is_active DESC, next_run_date ASC', [Auth::businessId()]);
    render('app/recurring', ['title' => 'Recurring Transactions — Inventory Lite', 'items' => $items]);
});

$router->post('/app/recurring', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $title = trim((string) ($_POST['title'] ?? ''));
    $amt = (float) ($_POST['amount'] ?? 0);
    if ($title !== '' && $amt > 0) {
        Database::insert(
            'INSERT INTO recurring_transactions (business_id, type, title, category, amount, frequency, next_run_date, payment_method, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [Auth::businessId(), ($_POST['type'] ?? 'EXPENSE') === 'INCOME' ? 'INCOME' : 'EXPENSE', $title, trim((string) ($_POST['category'] ?? 'General')), $amt, $_POST['frequency'] ?? 'monthly', $_POST['next_run_date'] ?? date('Y-m-d'), $_POST['payment_method'] ?? 'bank_transfer', trim((string) ($_POST['notes'] ?? '')) ?: null]
        );
        flash('success', 'Recurring rule created.');
    }
    redirect(url('/app/recurring'));
});

$router->post('/app/recurring/{id}/toggle', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    Database::execute('UPDATE recurring_transactions SET is_active = 1 - is_active WHERE id = ? AND business_id = ?', [(int) $params['id'], Auth::businessId()]);
    redirect(url('/app/recurring'));
});

$router->post('/app/recurring/{id}/post', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $bizId = Auth::businessId();
    $rec = Database::fetchOne('SELECT * FROM recurring_transactions WHERE id = ? AND business_id = ? LIMIT 1', [(int) $params['id'], $bizId]);
    if ($rec) {
        Database::transaction(function () use ($bizId, $rec) {
            if ($rec['type'] === 'INCOME') {
                Database::insert('INSERT INTO other_incomes (business_id, title, category, income_date, amount, payment_method, notes, created_by) VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?)', [$bizId, $rec['title'], $rec['category'], $rec['amount'], $rec['payment_method'], 'Recurring auto-post', Auth::userId()]);
            } else {
                Database::insert('INSERT INTO expenses (business_id, title, category, description, amount, expense_date, payment_method, created_by) VALUES (?, ?, ?, ?, ?, CURDATE(), ?, ?)', [$bizId, $rec['title'], $rec['category'], 'Recurring auto-post', $rec['amount'], $rec['payment_method'], Auth::userId()]);
            }
            $interval = match ($rec['frequency']) { 'weekly' => '+7 days', 'quarterly' => '+3 months', 'yearly' => '+1 year', default => '+1 month' };
            $next = date('Y-m-d', strtotime($rec['next_run_date'] . ' ' . $interval));
            Database::execute('UPDATE recurring_transactions SET last_run_date = CURDATE(), next_run_date = ? WHERE id = ? AND business_id = ?', [$next, $rec['id'], $bizId]);
        });
        flash('success', "Posted \"{$rec['title']}\" and advanced next due date.");
    }
    redirect(url('/app/recurring'));
});

$router->get('/app/payroll', function () {
    Auth::requireRole(['owner', 'admin', 'auditor']);
    $bizId = Auth::businessId();
    $employees = Database::fetchAll('SELECT * FROM employees WHERE business_id = ? ORDER BY name ASC', [$bizId]);
    $runs = Database::fetchAll('SELECT pr.*, e.name AS employee_name FROM payroll_runs pr INNER JOIN employees e ON e.id = pr.employee_id WHERE pr.business_id = ? ORDER BY pr.id DESC LIMIT 100', [$bizId]);
    render('app/payroll', [
        'title' => 'Payroll & Salaries — Inventory Lite',
        'employees' => $employees,
        'runs' => $runs,
        'monthlyCommitment' => array_sum(array_map(fn($e) => (float) $e['basic_salary'] + (float) $e['allowance'], $employees)),
        'totalPaid' => array_sum(array_map(fn($r) => (float) $r['net_salary'], $runs)),
    ]);
});

$router->post('/app/payroll/employees', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $name = trim((string) ($_POST['name'] ?? ''));
    if ($name !== '') {
        Database::insert(
            'INSERT INTO employees (business_id, name, designation, phone, pan_number, basic_salary, allowance, joined_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())',
            [Auth::businessId(), $name, trim((string) ($_POST['designation'] ?? '')) ?: null, trim((string) ($_POST['phone'] ?? '')) ?: null, trim((string) ($_POST['pan_number'] ?? '')) ?: null, max(0, (float) ($_POST['basic_salary'] ?? 0)), max(0, (float) ($_POST['allowance'] ?? 0))]
        );
        flash('success', "Employee \"{$name}\" added.");
    }
    redirect(url('/app/payroll'));
});

$router->post('/app/payroll/run', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $bizId = Auth::businessId();
    $emp = Database::fetchOne('SELECT * FROM employees WHERE id = ? AND business_id = ? LIMIT 1', [(int) ($_POST['employee_id'] ?? 0), $bizId]);
    if ($emp) {
        $basic = (float) $emp['basic_salary'];
        $allow = (float) $emp['allowance'];
        $tds = max(0, (float) ($_POST['tds_deduction'] ?? 0));
        $other = max(0, (float) ($_POST['other_deduction'] ?? 0));
        $net = max(0, round($basic + $allow - $tds - $other, 2));
        $month = trim((string) ($_POST['payroll_month'] ?? 'Current Month'));
        Database::insert(
            'INSERT INTO payroll_runs (business_id, employee_id, payroll_month, basic_salary, allowance, tds_deduction, other_deduction, net_salary, status, paid_date, payment_method)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, "PAID", CURDATE(), ?)',
            [$bizId, $emp['id'], $month, $basic, $allow, $tds, $other, $net, $_POST['payment_method'] ?? 'bank_transfer']
        );
        Database::insert(
            'INSERT INTO expenses (business_id, title, category, description, amount, expense_date, payment_method, created_by)
             VALUES (?, ?, "Salaries", ?, ?, CURDATE(), ?, ?)',
            [$bizId, "Salary - {$emp['name']} ({$month})", 'Payroll disbursement', $net, $_POST['payment_method'] ?? 'bank_transfer', Auth::userId()]
        );
        flash('success', "Salary paid to {$emp['name']} and logged to Expenses.");
    }
    redirect(url('/app/payroll'));
});

// Office Documents: Proposal Writer, Official Letterhead, Memo & Notice
$renderOfficeDocs = function (string $docType) {
    Auth::requireAuth();
    $docs = Database::fetchAll('SELECT * FROM office_documents WHERE business_id = ? AND doc_type = ? ORDER BY id DESC LIMIT 100', [Auth::businessId(), $docType]);
    render('app/office_docs', ['title' => ucfirst(strtolower($docType)) . ' — Inventory Lite', 'docType' => $docType, 'docs' => $docs]);
};
$router->get('/app/proposals', fn() => $renderOfficeDocs('PROPOSAL'));
$router->get('/app/letterhead', fn() => $renderOfficeDocs('LETTERHEAD'));
$router->get('/app/memos', fn() => $renderOfficeDocs('MEMO'));

$router->post('/app/documents', function () {
    Csrf::verifyOrAbort();
    Auth::requireAuth();
    $docType = in_array($_POST['doc_type'] ?? '', ['PROPOSAL', 'LETTERHEAD', 'MEMO'], true) ? $_POST['doc_type'] : 'LETTERHEAD';
    $id = Database::insert(
        'INSERT INTO office_documents (business_id, doc_type, ref_number, doc_date, recipient, subject, body, signatory_name, signatory_title, created_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [Auth::businessId(), $docType, trim((string) ($_POST['ref_number'] ?? '')) ?: null, $_POST['doc_date'] ?? date('Y-m-d'), trim((string) ($_POST['recipient'] ?? '')) ?: null, trim((string) ($_POST['subject'] ?? 'Untitled')), trim((string) ($_POST['body'] ?? '')), trim((string) ($_POST['signatory_name'] ?? '')) ?: null, trim((string) ($_POST['signatory_title'] ?? '')) ?: null, Auth::userId()]
    );
    flash('success', 'Document saved.');
    redirect(url('/app/documents/' . $id . '/print'));
});

$router->get('/app/documents/{id}/print', function (array $params) {
    Auth::requireAuth();
    $doc = Database::fetchOne('SELECT * FROM office_documents WHERE id = ? AND business_id = ? LIMIT 1', [(int) $params['id'], Auth::businessId()]);
    if (!$doc) {
        http_response_code(404);
        render('public/not_found', ['title' => 'Document Not Found']);
        return;
    }
    render('app/office_doc_print', ['title' => $doc['subject'] . ' — Print', 'doc' => $doc]);
});

// ==================== Business Branding Uploads (Logo, Stamp, Signature) ====================
$router->post('/app/settings/branding', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $kind = (string) ($_POST['kind'] ?? '');
    $colMap = ['logo' => 'logo_url', 'stamp' => 'stamp_url', 'signature' => 'signature_url'];
    if (!isset($colMap[$kind]) || empty($_FILES['image']['tmp_name'])) {
        flash('error', 'Please select a valid image file.');
        redirect(url('/app/settings?tab=branding'));
    }
    $file = $_FILES['image'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        flash('error', 'Upload failed or file exceeds 2 MB limit.');
        redirect(url('/app/settings?tab=branding'));
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if (!isset($extMap[$mime])) {
        flash('error', 'Only PNG, JPG, and WEBP images are allowed.');
        redirect(url('/app/settings?tab=branding'));
    }
    $dir = __DIR__ . '/assets/uploads/branding';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $bizId = Auth::businessId();
    $baseName = sprintf('biz%d_%s_%s', $bizId, $kind, bin2hex(random_bytes(4)));
    $filename = ImageOptimizer::saveAsWebpIfSupported($file['tmp_name'], $dir, $baseName, $mime);
    if ($filename === null) {
        flash('error', 'Could not save uploaded file.');
        redirect(url('/app/settings?tab=branding'));
    }
    $relPath = 'assets/uploads/branding/' . $filename;
    $col = $colMap[$kind];
    Database::execute("UPDATE businesses SET `{$col}` = ? WHERE id = ?", [$relPath, $bizId]);
    Auth::audit('business', $bizId, $kind, 'UPDATE', ['uploaded' => $relPath]);
    flash('success', ucfirst($kind) . ' uploaded successfully.');
    redirect(url('/app/settings?tab=branding'));
});

$router->post('/app/settings/branding/remove', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $kind = (string) ($_POST['kind'] ?? '');
    $colMap = ['logo' => 'logo_url', 'stamp' => 'stamp_url', 'signature' => 'signature_url'];
    if (isset($colMap[$kind])) {
        $col = $colMap[$kind];
        Database::execute("UPDATE businesses SET `{$col}` = NULL WHERE id = ?", [Auth::businessId()]);
        flash('success', ucfirst($kind) . ' removed.');
    }
    redirect(url('/app/settings?tab=branding'));
});

// ==================== Team & Access Management ====================
$router->get('/app/team', function () {
    Auth::requireRole(['owner', 'admin']);
    $members = Database::fetchAll(
        'SELECT bm.id, bm.user_id, bm.role, bm.created_at, u.name, u.email, u.phone
         FROM business_members bm
         INNER JOIN users u ON u.id = bm.user_id
         WHERE bm.business_id = ?
         ORDER BY FIELD(bm.role, "owner", "admin", "staff", "auditor"), bm.id ASC',
        [Auth::businessId()]
    );
    render('app/team', ['title' => 'Team & Access — Inventory Lite', 'members' => $members]);
});

$router->post('/app/team', function () {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner', 'admin']);
    $bizId = Auth::businessId();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? '')) ?: null;
    $role = in_array($_POST['role'] ?? '', ['admin', 'staff', 'auditor'], true) ? $_POST['role'] : 'staff';
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Valid name and email are required.');
        redirect(url('/app/team'));
    }

    $user = Database::fetchOne('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
    if ($user) {
        $userId = (int) $user['id'];
    } else {
        if (strlen($password) < 6) {
            flash('error', 'Temporary password must be at least 6 characters.');
            redirect(url('/app/team'));
        }
        $userId = Database::insert(
            'INSERT INTO users (name, email, password_hash, phone, active_business_id, onboarding_completed)
             VALUES (?, ?, ?, ?, ?, 1)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone, $bizId]
        );
    }

    $existing = Database::fetchOne('SELECT id FROM business_members WHERE business_id = ? AND user_id = ? LIMIT 1', [$bizId, $userId]);
    if ($existing) {
        flash('warning', 'This user is already a member of your workspace.');
    } else {
        Database::insert('INSERT INTO business_members (business_id, user_id, role) VALUES (?, ?, ?)', [$bizId, $userId, $role]);
        Auth::audit('team', $userId, $email, 'CREATE', ['role' => $role]);
        flash('success', "Added {$name} as {$role}.");
    }
    redirect(url('/app/team'));
});

$router->post('/app/team/{id}/role', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner']);
    $memberId = (int) $params['id'];
    $role = in_array($_POST['role'] ?? '', ['admin', 'staff', 'auditor'], true) ? $_POST['role'] : 'staff';
    Database::execute('UPDATE business_members SET role = ? WHERE id = ? AND business_id = ? AND role != "owner"', [$role, $memberId, Auth::businessId()]);
    flash('success', 'Member role updated.');
    redirect(url('/app/team'));
});

$router->post('/app/team/{id}/remove', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requireRole(['owner']);
    Database::execute('DELETE FROM business_members WHERE id = ? AND business_id = ? AND role != "owner"', [(int) $params['id'], Auth::businessId()]);
    flash('success', 'Member removed from workspace.');
    redirect(url('/app/team'));
});

// ==================== Admin Subscriptions, Leads, System Health & Exports ====================
$router->get('/admin/subscriptions', function () {
    Auth::requirePlatformAdmin();
    $status = trim((string) ($_GET['status'] ?? ''));
    $sql = 'SELECT s.*, b.name AS business_name, p.name AS plan_name
            FROM saas_subscriptions s
            INNER JOIN businesses b ON b.id = s.business_id
            INNER JOIN saas_plans p ON p.id = s.plan_id';
    $params = [];
    if (in_array($status, ['active', 'trial', 'past_due', 'suspended', 'cancelled'], true)) {
        $sql .= ' WHERE s.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY s.ends_at ASC, s.id DESC';
    $subs = Database::fetchAll($sql, $params);
    $counts = [
        'active' => (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM saas_subscriptions WHERE status = "active"')['c'] ?? 0),
        'trial' => (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM saas_subscriptions WHERE status = "trial"')['c'] ?? 0),
        'expiring' => (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM saas_subscriptions WHERE status IN ("active","trial") AND ends_at <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)')['c'] ?? 0),
        'problem' => (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM saas_subscriptions WHERE status IN ("past_due","suspended")')['c'] ?? 0),
    ];
    render('admin/subscriptions', [
        'title' => 'Subscriptions Tracker — Platform Admin',
        'subs' => $subs,
        'counts' => $counts,
        'filterStatus' => $status,
    ], 'admin');
});

$router->post('/admin/subscriptions/{id}/extend', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    $days = max(1, min(730, (int) ($_POST['days'] ?? 30)));
    Database::execute(
        'UPDATE saas_subscriptions SET ends_at = DATE_ADD(GREATEST(ends_at, CURDATE()), INTERVAL ? DAY), status = "active" WHERE id = ?',
        [$days, (int) $params['id']]
    );
    flash('success', "Subscription extended by {$days} days and marked active.");
    redirect(url('/admin/subscriptions'));
});

$router->get('/admin/leads', function () {
    Auth::requirePlatformAdmin();
    $leads = Database::fetchAll('SELECT * FROM leads ORDER BY id DESC LIMIT 200');
    render('admin/leads', ['title' => 'Leads & Inquiries — Platform Admin', 'leads' => $leads], 'admin');
});

$router->post('/admin/leads/{id}/delete', function (array $params) {
    Csrf::verifyOrAbort();
    Auth::requirePlatformAdmin();
    Database::execute('DELETE FROM leads WHERE id = ?', [(int) $params['id']]);
    flash('success', 'Lead deleted.');
    redirect(url('/admin/leads'));
});

$router->get('/admin/settings', function () {
    Auth::requirePlatformAdmin();
    $tables = Database::fetchAll(
        'SELECT table_name, table_rows, ROUND((data_length + index_length) / 1024, 1) AS size_kb
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
         ORDER BY table_name ASC'
    );
    $dbSizeMb = number_format(array_sum(array_map(fn($t) => (float) $t['size_kb'], $tables)) / 1024, 2);
    $gmv = Database::fetchOne('SELECT COALESCE(SUM(total), 0) AS gmv, COUNT(*) AS cnt FROM sales WHERE status != "cancelled"');
    render('admin/settings', [
        'title' => 'System Health & Exports — Platform Admin',
        'tables' => $tables,
        'dbTables' => count($tables),
        'dbSizeMb' => $dbSizeMb,
        'totalGmv' => (float) ($gmv['gmv'] ?? 0),
        'totalBills' => (int) ($gmv['cnt'] ?? 0),
    ], 'admin');
});

$router->get('/admin/export/{type}', function (array $params) {
    Auth::requirePlatformAdmin();
    $type = $params['type'];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="admin-' . preg_replace('/[^a-z]/', '', $type) . '-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($type === 'users') {
        fputcsv($out, ['ID', 'Name', 'Email', 'Phone', 'Status', 'Super Admin', 'Last Login', 'Created']);
        foreach (Database::fetchAll('SELECT id, name, email, phone, account_status, is_super_admin, last_login_at, created_at FROM users ORDER BY id ASC') as $r) {
            fputcsv($out, array_values($r));
        }
    } else {
        fputcsv($out, ['ID', 'Business Name', 'Owner ID', 'Phone', 'Email', 'Address', 'Tax Type', 'PAN/VAT', 'Currency', 'Status', 'Created']);
        foreach (Database::fetchAll('SELECT id, name, owner_id, phone, email, address, tax_registration_type, pan_number, currency, status, created_at FROM businesses ORDER BY id ASC') as $r) {
            fputcsv($out, array_values($r));
        }
    }
    fclose($out);
    exit;
});

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', current_path());
