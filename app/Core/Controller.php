<?php
namespace App\Core;

/** Lớp cơ sở của Controller (tầng điều khiển). */
abstract class Controller
{
    protected Request $req;

    public function __construct(Request $req) { $this->req = $req; }

    protected function view(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        $data += ['user' => Session::user(), 'title' => config('app.name')];
        if (($data['user']['role'] ?? '') === 'KhachHang') {
            $data['unread'] = (new \App\Services\NotificationService())->unread((int)$data['user']['id']);
        }
        echo View::render($view, $data, $layout);
        Session::clearOld();
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function back(string $fallback = '/'): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        header('Location: ' . ($ref ?: url($fallback)));
        exit;
    }

    protected function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function user(): ?array { return Session::user(); }
    protected function userId(): int { return (int)(Session::user()['id'] ?? 0); }
    protected function role(): string { return (string)(Session::user()['role'] ?? ''); }

    protected function flash(string $type, string $msg): void { Session::flash($type, $msg); }

    /** Chạy hành động nghiệp vụ, bắt lỗi nghiệp vụ và báo cho người dùng. */
    protected function attempt(callable $fn, string $okMsg = '', ?string $okRedirect = null, ?string $failRedirect = null): bool
    {
        try {
            $fn();
            if ($okMsg !== '') $this->flash('ok', $okMsg);
            if ($okRedirect !== null) $this->redirect($okRedirect);
            return true;
        } catch (BusinessException $e) {
            $this->flash('error', $e->getMessage());
            Session::keepInput(array_diff_key($this->req->all(), array_flip(['matKhau', 'nhapLai', '_csrf'])));
            if ($failRedirect !== null) $this->redirect($failRedirect);
            return false;
        }
    }
}
