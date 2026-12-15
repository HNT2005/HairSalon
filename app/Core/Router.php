<?php
namespace App\Core;

class Router
{
    private array $routes = [];

    /**
     * @param array|null $roles null = công khai; [] = chỉ cần đăng nhập; ['QuanLy',..] = theo vai trò
     */
    public function add(string $method, string $pattern, array $handler, ?array $roles = null): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $handler, $roles];
    }
    public function get(string $p, array $h, ?array $roles = null): void { $this->add('GET', $p, $h, $roles); }
    public function post(string $p, array $h, ?array $roles = null): void { $this->add('POST', $p, $h, $roles); }

    public function dispatch(Request $req): void
    {
        foreach ($this->routes as [$method, $regex, $handler, $roles]) {
            if ($method !== $req->method || !preg_match($regex, $req->path, $m)) continue;

            $user = Session::user();
            if ($roles !== null) {
                if (!$user) {
                    Session::flash('error', 'Vui lòng đăng nhập để tiếp tục.');
                    header('Location: ' . url('/dang-nhap'));
                    return;
                }
                if ($roles !== [] && !in_array($user['role'], $roles, true)) {
                    $this->error(403, 'Bạn không có quyền truy cập chức năng này.');
                    return;
                }
            }
            if ($method === 'POST' && !Session::checkCsrf($_POST['_csrf'] ?? null)) {
                $this->error(419, 'Phiên làm việc hết hạn hoặc yêu cầu không hợp lệ. Hãy tải lại trang.');
                return;
            }

            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $action] = $handler;
            try {
                (new $class($req))->$action(...array_values($params));
            } catch (BusinessException $e) {
                $this->error(400, $e->getMessage());
            }
            return;
        }
        $this->error(404, 'Không tìm thấy trang bạn yêu cầu.');
    }

    private function error(int $code, string $msg): void
    {
        http_response_code($code);
        echo View::render('errors', ['code' => $code, 'message' => $msg, 'user' => Session::user(), 'title' => "Lỗi $code"]);
    }
}
