<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static ?array $business = null;
    private static ?array $memberships = null;
    private static bool $loaded = false;

    public static function init(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return;
        }

        $user = Database::fetchOne(
            'SELECT id, name, email, phone, account_status, active_business_id, onboarding_completed, theme, language
             FROM users WHERE id = ? LIMIT 1',
            [$userId]
        );
        if (!$user || $user['account_status'] !== 'ACTIVE') {
            self::logout();
            return;
        }
        self::$user = $user;
        if (!isset($_SESSION['lang']) && !empty($user['language'])) {
            $_SESSION['lang'] = $user['language'];
        }

        self::$memberships = Database::fetchAll(
            'SELECT bm.business_id, bm.role, b.name, b.currency, b.tax_registration_type
             FROM business_members bm
             INNER JOIN businesses b ON b.id = bm.business_id
             WHERE bm.user_id = ?
             ORDER BY bm.id ASC',
            [$userId]
        );

        $activeId = (int) ($_SESSION['active_business_id'] ?? $user['active_business_id'] ?? 0);
        $validIds = array_map(fn($m) => (int) $m['business_id'], self::$memberships);

        if (!in_array($activeId, $validIds, true) && !empty($validIds)) {
            $activeId = $validIds[0];
            $_SESSION['active_business_id'] = $activeId;
        }

        if ($activeId > 0) {
            self::$business = Database::fetchOne(
                'SELECT * FROM businesses WHERE id = ? LIMIT 1',
                [$activeId]
            );
        }
    }

    public static function check(): bool
    {
        self::init();
        return self::$user !== null;
    }

    public static function user(): ?array
    {
        self::init();
        return self::$user;
    }

    public static function business(): ?array
    {
        self::init();
        return self::$business;
    }

    public static function businessId(): int
    {
        self::init();
        return (int) (self::$business['id'] ?? 0);
    }

    public static function userId(): int
    {
        self::init();
        return (int) (self::$user['id'] ?? 0);
    }

    public static function memberships(): array
    {
        self::init();
        return self::$memberships ?? [];
    }

    public static function role(): string
    {
        self::init();
        $bizId = self::businessId();
        foreach (self::$memberships ?? [] as $m) {
            if ((int) $m['business_id'] === $bizId) {
                return (string) $m['role'];
            }
        }
        return 'staff';
    }

    public static function can(array $allowedRoles): bool
    {
        return in_array(self::role(), $allowedRoles, true);
    }

    public static function loginById(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        unset($_SESSION['active_business_id']);
        self::$loaded = false;
        self::init();
    }

    public static function attempt(string $email, string $password): bool
    {
        $email = strtolower(trim($email));
        $user = Database::fetchOne(
            'SELECT id, password_hash, account_status FROM users WHERE email = ? LIMIT 1',
            [$email]
        );
        if (!$user || $user['account_status'] !== 'ACTIVE') {
            return false;
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            return false;
        }
        self::loginById((int) $user['id']);
        return true;
    }

    public static function switchBusiness(int $businessId): bool
    {
        self::init();
        if (!self::$user) {
            return false;
        }
        foreach (self::$memberships ?? [] as $m) {
            if ((int) $m['business_id'] === $businessId) {
                $_SESSION['active_business_id'] = $businessId;
                Database::execute('UPDATE users SET active_business_id = ? WHERE id = ?', [$businessId, self::userId()]);
                self::$loaded = false;
                self::init();
                return true;
            }
        }
        return false;
    }

    public static function logout(): void
    {
        self::$user = null;
        self::$business = null;
        self::$memberships = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function requireAuth(bool $requireBusiness = true): void
    {
        if (!self::check()) {
            if (is_ajax()) {
                json_response(['error' => 'Authentication required'], 401);
            }
            redirect(url('/auth/login'));
        }
        if ($requireBusiness && self::businessId() <= 0) {
            if (is_ajax()) {
                json_response(['error' => 'Onboarding required'], 403);
            }
            redirect(url('/onboarding'));
        }
    }

    public static function requireRole(array $roles): void
    {
        self::requireAuth(true);
        if (!self::can($roles)) {
            if (is_ajax()) {
                json_response(['error' => 'Forbidden: insufficient role permissions'], 403);
            }
            flash('error', 'You do not have permission to access that section.');
            redirect(url('/app/dashboard'));
        }
    }

    public static function audit(string $entityType, ?int $entityId, ?string $entityNumber, string $action, array $changes = []): void
    {
        $bizId = self::businessId();
        if ($bizId <= 0) {
            return;
        }
        Database::insert(
            'INSERT INTO audit_logs (business_id, entity_type, entity_id, entity_number, action, changes, performed_by, performed_by_name, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $bizId,
                $entityType,
                $entityId,
                $entityNumber,
                $action,
                $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null,
                self::userId() ?: null,
                self::$user['name'] ?? 'System',
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]
        );
    }
}
