<?php
use App\Core\Session;

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    }
    return $b;
}
function url(string $path = ''): string { return base_path() . '/' . ltrim($path, '/'); }
function asset(string $path): string { return base_path() . '/assets/' . ltrim($path, '/'); }

function money($v): string { return number_format((float)$v, 0, ',', '.') . 'đ'; }
function fmt_dt(?string $s): string { return $s ? date('H:i d/m/Y', strtotime($s)) : ''; }
function fmt_time(?string $s): string { return $s ? date('H:i', strtotime($s)) : ''; }
function fmt_date(?string $s): string { return $s ? date('d/m/Y', strtotime($s)) : ''; }

function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(Session::csrf()) . '">'; }
function old(string $k, $default = '') { return Session::oldInput($k, $default); }

function config(string $key, $default = null)
{
    static $cfg = null;
    $cfg ??= require APP_PATH . '/Config/config.php';
    $v = $cfg;
    foreach (explode('.', $key) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) return $default;
        $v = $v[$p];
    }
    return $v;
}

function role_label(string $role): string
{
    return [
        'KhachHang' => 'Khách hàng', 'LeTan' => 'Lễ tân',
        'ThoCatToc' => 'Thợ cắt tóc', 'QuanLy' => 'Quản lý',
    ][$role] ?? $role;
}

function badge(string $text, string $kind = 'muted'): string
{
    return '<span class="badge badge-' . e($kind) . '">' . e($text) . '</span>';
}
