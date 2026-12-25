<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

final class PlatformService
{
    public const PLANS = [
        'trial' => ['name' => 'Trial', 'price' => 0, 'max_users' => 1, 'max_products' => 0, 'blurb' => '14-day full-featured trial'],
        'starter' => ['name' => 'Starter', 'price' => 699, 'max_users' => 1, 'max_products' => 0, 'blurb' => 'Single-shop operations'],
        'growth' => ['name' => 'Growth', 'price' => 1499, 'max_users' => 5, 'max_products' => 0, 'blurb' => 'Growing shops & multi-user teams'],
        'enterprise' => ['name' => 'Enterprise', 'price' => 2999, 'max_users' => 20, 'max_products' => 0, 'blurb' => 'Multi-branch & wholesale operations'],
    ];

    public const STATUSES = ['trial', 'active', 'past_due', 'suspended', 'cancelled'];

    public static function planLabel(string $plan): string
    {
        return self::PLANS[$plan]['name'] ?? ucfirst($plan);
    }

    public static function planPrice(string $plan): float
    {
        return (float) (self::PLANS[$plan]['price'] ?? 0);
    }

    public static function stats(): array
    {
        $businesses = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM businesses')['c'] ?? 0);
        $users = (int) (Database::fetchOne('SELECT COUNT(*) AS c FROM users')['c'] ?? 0);
        $mrrRow = Database::fetchOne(
            "SELECT COALESCE(SUM(price_npr), 0) AS total FROM subscriptions WHERE status IN ('active','trial')"
        );
        $statusRows = Database::fetchAll('SELECT status, COUNT(*) AS c FROM subscriptions GROUP BY status');
        $status = ['trial' => 0, 'active' => 0, 'past_due' => 0, 'suspended' => 0, 'cancelled' => 0];
        foreach ($statusRows as $row) {
            $status[$row['status']] = (int) $row['c'];
        }
        $planRows = Database::fetchAll('SELECT plan, COUNT(*) AS c FROM subscriptions GROUP BY plan');
        $plans = array_fill_keys(array_keys(self::PLANS), 0);
        foreach ($planRows as $row) {
            if (isset($plans[$row['plan']])) {
                $plans[$row['plan']] = (int) $row['c'];
            }
        }

        $actionsToday = (int) (Database::fetchOne(
            "SELECT COUNT(*) AS c FROM platform_actions WHERE DATE(created_at) = CURDATE()"
        )['c'] ?? 0);
        $newBusinesses = (int) (Database::fetchOne(
            'SELECT COUNT(*) AS c FROM businesses WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)'
        )['c'] ?? 0);

        return [
            'businesses' => $businesses,
            'users' => $users,
            'mrr' => (float) ($mrrRow['total'] ?? 0),
            'status' => $status,
            'plans' => $plans,
            'suspended' => $status['suspended'] + $status['past_due'],
            'actions_today' => $actionsToday,
            'new_businesses_30d' => $newBusinesses,
        ];
    }

    public static function tenants(
        string $search = '',
        string $plan = '',
        string $status = '',
        int $page = 1,
        int $perPage = 25
    ): array {
        $where = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(b.name LIKE ? OR b.email LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if (isset(self::PLANS[$plan])) {
            $where[] = 's.plan = ?';
            $params[] = $plan;
        }
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 's.status = ?';
            $params[] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $countRow = Database::fetchOne(
            "SELECT COUNT(*) AS c
             FROM businesses b
             INNER JOIN users u ON u.id = b.owner_id
             LEFT JOIN subscriptions s ON s.business_id = b.id
             {$whereSql}",
            $params
        );
        $total = (int) ($countRow['c'] ?? 0);
        $page = max(1, $page);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            "SELECT b.id, b.name, b.email, b.phone, b.created_at,
                    u.id AS owner_id, u.name AS owner_name, u.email AS owner_email,
                    s.plan, s.status, s.price_npr, s.max_users, s.max_products, s.trial_ends_at,
                    (SELECT COUNT(*) FROM business_members bm WHERE bm.business_id = b.id) AS user_count,
                    (SELECT COUNT(*) FROM sales sa WHERE sa.business_id = b.id) AS sales_count,
                    (SELECT COALESCE(SUM(sa.total), 0) FROM sales sa
                     WHERE sa.business_id = b.id AND sa.status != 'cancelled') AS revenue
             FROM businesses b
             INNER JOIN users u ON u.id = b.owner_id
             LEFT JOIN subscriptions s ON s.business_id = b.id
             {$whereSql}
             ORDER BY b.created_at DESC, b.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ];
    }

    public static function tenant(int $id): ?array
    {
        $business = Database::fetchOne(
            'SELECT b.*, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone
             FROM businesses b
             INNER JOIN users u ON u.id = b.owner_id
             WHERE b.id = ? LIMIT 1',
            [$id]
        );
        if (!$business) {
            return null;
        }

        $subscription = Database::fetchOne('SELECT * FROM subscriptions WHERE business_id = ? LIMIT 1', [$id])
            ?? [
                'plan' => 'trial',
                'status' => 'trial',
                'price_npr' => 0,
                'max_users' => 1,
                'max_products' => 0,
                'payment_status' => 'unpaid',
                'trial_ends_at' => null,
                'current_period_start' => null,
                'current_period_end' => null,
            ];

        $members = Database::fetchAll(
            'SELECT u.id, u.name, u.email, u.account_status, bm.role
             FROM business_members bm
             INNER JOIN users u ON u.id = bm.user_id
             WHERE bm.business_id = ?
             ORDER BY bm.id ASC',
            [$id]
        );

        $counts = Database::fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM business_members WHERE business_id = ?) AS users,
                (SELECT COUNT(*) FROM products WHERE business_id = ?) AS products,
                (SELECT COUNT(*) FROM customers WHERE business_id = ?) AS customers,
                (SELECT COUNT(*) FROM sales WHERE business_id = ?) AS sales,
                (SELECT COALESCE(SUM(total), 0) FROM sales WHERE business_id = ? AND status != \'cancelled\') AS revenue,
                (SELECT COUNT(*) FROM purchases WHERE business_id = ?) AS purchases,
                (SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE business_id = ?) AS expenses,
                (SELECT COUNT(*) FROM invoices WHERE business_id = ?) AS invoices',
            [$id, $id, $id, $id, $id, $id, $id, $id]
        );

        $audit = Database::fetchAll(
            'SELECT * FROM audit_logs WHERE business_id = ? ORDER BY created_at DESC LIMIT 20',
            [$id]
        );
        $actions = Database::fetchAll(
            "SELECT * FROM platform_actions
             WHERE target_type = 'business' AND target_id = ?
             ORDER BY created_at DESC LIMIT 20",
            [$id]
        );

        return [
            'business' => $business,
            'subscription' => $subscription,
            'members' => $members,
            'counts' => $counts,
            'audit' => $audit,
            'actions' => $actions,
        ];
    }

    public static function users(
        string $search = '',
        string $status = '',
        string $platform = '',
        int $page = 1,
        int $perPage = 25
    ): array {
        $where = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if (in_array($status, ['ACTIVE', 'BLOCKED'], true)) {
            $where[] = 'u.account_status = ?';
            $params[] = $status;
        }
        if (in_array($platform, ['admin', 'customer'], true)) {
            $where[] = 'u.platform_role = ?';
            $params[] = $platform;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $countRow = Database::fetchOne(
            "SELECT COUNT(*) AS c FROM users u {$whereSql}",
            $params
        );
        $total = (int) ($countRow['c'] ?? 0);
        $page = max(1, $page);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            "SELECT u.id, u.name, u.email, u.phone, u.account_status, u.platform_role, u.created_at,
                    (SELECT COUNT(*) FROM business_members bm WHERE bm.user_id = u.id) AS membership_count,
                    (SELECT b.name FROM business_members bm
                     INNER JOIN businesses b ON b.id = bm.business_id
                     WHERE bm.user_id = u.id ORDER BY bm.id LIMIT 1) AS primary_business
             FROM users u
             {$whereSql}
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ];
    }

    public static function actions(
        string $search = '',
        string $action = '',
        int $page = 1,
        int $perPage = 25
    ): array {
        $where = [];
        $params = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(pa.actor_name LIKE ? OR pa.target_name LIKE ? OR pa.target_type LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($action !== '') {
            $where[] = 'pa.action = ?';
            $params[] = $action;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $countRow = Database::fetchOne(
            "SELECT COUNT(*) AS c FROM platform_actions pa {$whereSql}",
            $params
        );
        $total = (int) ($countRow['c'] ?? 0);
        $page = max(1, $page);
        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $rows = Database::fetchAll(
            "SELECT pa.*, u.email AS actor_email
             FROM platform_actions pa
             LEFT JOIN users u ON u.id = pa.actor_user_id
             {$whereSql}
             ORDER BY pa.created_at DESC, pa.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ];
    }

    public static function attentionTenants(): array
    {
        return Database::fetchAll(
            "SELECT b.id, b.name, s.plan, s.status, s.price_npr
             FROM businesses b
             INNER JOIN subscriptions s ON s.business_id = b.id
             WHERE s.status IN ('suspended', 'past_due')
             ORDER BY CASE s.status WHEN 'suspended' THEN 0 ELSE 1 END, b.created_at DESC
             LIMIT 20"
        );
    }

    public static function recentActions(int $limit = 8): array
    {
        return Database::fetchAll(
            'SELECT * FROM platform_actions ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(100, $limit))
        );
    }

    public static function updateSubscription(int $businessId, array $input): string
    {
        $business = Database::fetchOne('SELECT name FROM businesses WHERE id = ? LIMIT 1', [$businessId]);
        if (!$business) {
            throw new \RuntimeException('Tenant not found.');
        }

        $planKey = (string) ($input['plan'] ?? 'trial');
        if (!isset(self::PLANS[$planKey])) {
            throw new \RuntimeException('Invalid plan selected.');
        }
        $status = (string) ($input['status'] ?? 'trial');
        if (!in_array($status, self::STATUSES, true)) {
            throw new \RuntimeException('Invalid subscription status.');
        }

        $maxUsers = max(1, min(1000, (int) ($input['max_users'] ?? self::PLANS[$planKey]['max_users'])));
        $maxProducts = max(0, min(1000000, (int) ($input['max_products'] ?? 0)));
        $price = self::PLANS[$planKey]['price'];
        $trialEnds = $planKey === 'trial' ? date('Y-m-d H:i:s', strtotime('+14 days')) : null;

        $existing = Database::fetchOne('SELECT id FROM subscriptions WHERE business_id = ? LIMIT 1', [$businessId]);
        if ($existing) {
            Database::execute(
                'UPDATE subscriptions
                 SET plan = ?, status = ?, price_npr = ?, max_users = ?, max_products = ?, trial_ends_at = ?
                 WHERE id = ?',
                [$planKey, $status, $price, $maxUsers, $maxProducts, $trialEnds, (int) $existing['id']]
            );
        } else {
            Database::insert(
                'INSERT INTO subscriptions
                    (business_id, plan, status, price_npr, max_users, max_products, payment_status, current_period_start, current_period_end)
                 VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY))',
                [$businessId, $planKey, $status, $price, $maxUsers, $maxProducts, $status === 'trial' ? 'unpaid' : 'paid']
            );
        }

        return (string) $business['name'];
    }

    public static function setStatus(int $businessId, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new \RuntimeException('Invalid subscription status.');
        }
        $affected = Database::execute('UPDATE subscriptions SET status = ? WHERE business_id = ?', [$status, $businessId]);
        if ($affected === 0) {
            Database::insert(
                'INSERT INTO subscriptions
                    (business_id, plan, status, price_npr, max_users, payment_status, current_period_start, current_period_end)
                 VALUES (?, ?, ?, 0, 1, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY))',
                [$businessId, $status, $status === 'trial' ? 'unpaid' : 'paid']
            );
        }
    }

    public static function logAction(
        ?int $actorUserId,
        string $actorName,
        string $action,
        string $targetType,
        ?int $targetId,
        ?string $targetName,
        array $details = []
    ): void {
        Database::insert(
            'INSERT INTO platform_actions
                (actor_user_id, actor_name, action, target_type, target_id, target_name, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $actorUserId ?: null,
                $actorName,
                $action,
                $targetType,
                $targetId,
                $targetName,
                $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]
        );
    }
}