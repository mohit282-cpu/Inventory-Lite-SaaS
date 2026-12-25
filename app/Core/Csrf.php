<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf" value="' . $token . '">';
    }

    public static function verify(?string $submitted = null): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if ($sessionToken === '') {
            return false;
        }
        $candidate = $submitted ?? ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        return is_string($candidate) && hash_equals($sessionToken, $candidate);
    }

    public static function verifyOrAbort(): void
    {
        if (!self::verify()) {
            if (is_ajax()) {
                json_response(['error' => 'Invalid or expired security token. Please refresh the page.'], 419);
            }
            flash('error', 'Security token expired. Please try again.');
            redirect($_SERVER['HTTP_REFERER'] ?? url('/'));
        }
    }
}
