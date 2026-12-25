<?php
declare(strict_types=1);

use App\Core\BsDate;
use App\Core\I18n;

function app_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (PHP_SAPI === 'cli-server') {
        $base = '';
        return $base;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (str_ends_with($script, '/index.php')) {
        $dir = substr($script, 0, -strlen('/index.php'));
    } else {
        $dir = dirname($script);
    }
    $dir = trim(str_replace('\\', '/', $dir), '/');
    $base = $dir === '' ? '' : '/' . $dir;
    return $base;
}

function url(string $path = '/'): string
{
    $path = '/' . ltrim($path, '/');
    $base = app_base_path();
    if ($path === '/') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . $path;
}

function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|int|string|null $amount, string $currency = 'NPR'): string
{
    $num = (float) ($amount ?? 0);
    $symbol = match ($currency) {
        'USD' => '$',
        'EUR' => '€',
        'INR' => '₹',
        default => 'Rs. ',
    };
    $negative = $num < 0 ? '-' : '';
    $abs = abs($num);
    // Format with 2 decimals, standard grouping
    return $negative . $symbol . number_format($abs, 2);
}

function qty(float|int|string|null $val): string
{
    $n = (float) ($val ?? 0);
    return floor($n) == $n ? number_format($n, 0) : rtrim(rtrim(number_format($n, 3), '0'), '.');
}

function platform_action_badge(string $action): string
{
    return match (true) {
        str_contains($action, 'subscription') => 'badge-amber',
        str_contains($action, 'user.role') => 'badge-slate',
        str_contains($action, 'user.status') => 'badge-red',
        default => 'badge-blue',
    };
}

function bs_date(?string $date = null, string $style = 'short'): string
{
    return BsDate::format($date, $style);
}

function t(string $key, ?string $fallback = null): string
{
    return I18n::t($key, $fallback);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_ajax(): bool
{
    return (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
        || str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
}

function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function consume_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

function current_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = app_base_path();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    $uri = '/' . trim($uri, '/');
    return $uri === '/' ? '/' : $uri;
}

function is_active(string $prefix, bool $exact = false): bool
{
    $cur = current_path();
    if ($exact) {
        return $cur === $prefix;
    }
    return $cur === $prefix || str_starts_with($cur, rtrim($prefix, '/') . '/');
}

function render(string $view, array $data = [], string $layout = 'app'): void
{
    extract($data, EXTR_SKIP);
    $viewFile = dirname(__DIR__, 2) . '/views/' . ltrim($view, '/') . '.php';
    if (!is_file($viewFile)) {
        http_response_code(500);
        echo 'View not found: ' . e($view);
        return;
    }
    ob_start();
    require $viewFile;
    $content = ob_get_clean();

    if ($layout === 'none') {
        echo $content;
        return;
    }
    $layoutFile = dirname(__DIR__, 2) . '/views/layouts/' . $layout . '.php';
    if (is_file($layoutFile)) {
        require $layoutFile;
    } else {
        echo $content;
    }
}

function post_json(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function app_hash_password(string $password): string
{
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_hash($password, $algo);
}

function paginate_meta(int $total, int $page = 1, int $perPage = 25): array
{
    $perPage = max(1, min(100, $perPage));
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($pages, $page));
    return [
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => $pages,
        'offset' => ($page - 1) * $perPage,
    ];
}
