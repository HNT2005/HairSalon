<?php
namespace App\Core;

class Request
{
    public string $method;
    public string $path;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = base_path();
        if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
        // cho phép gọi /index.php/duong-dan
        $path = preg_replace('#^/index\.php#', '', $path);
        $this->path = '/' . trim($path, '/');
    }

    public function get(string $k, $d = null) { return $_GET[$k] ?? $d; }
    public function post(string $k, $d = null) { return $_POST[$k] ?? $d; }
    public function input(string $k, $d = null) { return $_POST[$k] ?? $_GET[$k] ?? $d; }
    public function str(string $k, string $d = ''): string { return trim((string)$this->input($k, $d)); }
    public function int(string $k, int $d = 0): int { return (int)$this->input($k, $d); }
    public function all(): array { return $_POST; }
    public function arr(string $k): array { $v = $this->input($k, []); return is_array($v) ? $v : []; }
}
