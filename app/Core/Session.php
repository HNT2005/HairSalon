<?php
namespace App\Core;

class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = $user; // ['id','name','role']
    }
    public static function logout(): void { $_SESSION = []; session_destroy(); }
    public static function user(): ?array { return $_SESSION['user'] ?? null; }

    public static function csrf(): string
    {
        return $_SESSION['_csrf'] ??= bin2hex(random_bytes(16));
    }
    public static function checkCsrf(?string $t): bool
    {
        return is_string($t) && hash_equals($_SESSION['_csrf'] ?? '', $t);
    }

    public static function flash(string $type, string $msg): void { $_SESSION['_flash'][] = [$type, $msg]; }
    public static function pullFlash(): array { $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f; }

    public static function keepInput(array $in): void { $_SESSION['_old'] = $in; }
    public static function oldInput(string $k, $default = '')
    {
        return $_SESSION['_old'][$k] ?? $default;
    }
    public static function clearOld(): void { unset($_SESSION['_old']); }
}
