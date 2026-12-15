<?php
namespace App\Controllers;

use App\Core\{Controller, Session};
use App\Services\AuthService;

class AuthController extends Controller
{
    private AuthService $auth;
    public function __construct($req) { parent::__construct($req); $this->auth = new AuthService(); }

    public function registerForm(): void
    {
        if ($this->user()) $this->redirect($this->auth->homeFor($this->role()));
        $this->view('auth/register', ['title' => 'Đăng ký']);
    }

    public function register(): void
    {
        $this->attempt(function () {
            $id = $this->auth->register($this->req->str('hoTen'), $this->req->str('soDienThoai'), $this->req->str('email'), (string)$this->req->post('matKhau'), (string)$this->req->post('nhapLai'));
            Session::login(['id' => $id, 'name' => $this->req->str('hoTen'), 'role' => 'KhachHang']);
        }, 'Đăng ký thành công! Chào mừng bạn đến với ' . config('app.name') . '.', '/dat-lich', '/dang-ky');
    }

    public function loginForm(): void
    {
        if ($this->user()) $this->redirect($this->auth->homeFor($this->role()));
        $this->view('auth/login', ['title' => 'Đăng nhập']);
    }

    public function login(): void
    {
        $user = null;
        $ok = $this->attempt(function () use (&$user) {
            $user = $this->auth->login($this->req->str('soDienThoai'), (string)$this->req->post('matKhau'));
        });
        if (!$ok) $this->redirect('/dang-nhap');
        Session::login($user);
        $this->redirect($this->auth->homeFor($user['role']));
    }

    public function logout(): void
    {
        Session::logout();
        Session::start();
        $this->flash('ok', 'Bạn đã đăng xuất.');
        $this->redirect('/');
    }
}
