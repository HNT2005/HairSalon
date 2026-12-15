<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Models\NguoiDung;
use App\Repositories\NguoiDungRepository;

/** UC01 Đăng ký, UC02 Đăng nhập. */
class AuthService
{
    private NguoiDungRepository $users;
    public function __construct() { $this->users = new NguoiDungRepository(); }

    public static function normalizePhone(string $p): string { return preg_replace('/[\s.\-]/', '', $p); }

    public static function validPhone(string $p): bool { return (bool)preg_match('/^0\d{9}$/', $p); }

    public static function validEmail(string $e): bool { return (bool)filter_var($e, FILTER_VALIDATE_EMAIL) && strlen($e) <= 100; }

    public function register(string $name, string $phone, string $email, string $password, string $confirm): int
    {
        $name = trim($name);
        $phone = self::normalizePhone($phone);
        if (mb_strlen($name) < 2) throw new BusinessException('Họ tên phải có ít nhất 2 ký tự.');
        if (!self::validPhone($phone)) throw new BusinessException('Số điện thoại phải gồm 10 chữ số, bắt đầu bằng 0.');
        $email = trim($email);
        if (!self::validEmail($email)) throw new BusinessException('Email không hợp lệ. Chúng tôi dùng email để gửi xác nhận và nhắc lịch hẹn.');
        if (strlen($password) < 6) throw new BusinessException('Mật khẩu phải có ít nhất 6 ký tự.');
        if ($password !== $confirm) throw new BusinessException('Mật khẩu nhập lại không khớp.');
        if ($this->users->findByPhone($phone)) throw new BusinessException('Số điện thoại đã được đăng ký. Hãy đăng nhập hoặc dùng số khác.');
        return $this->users->createCustomer($name, $phone, password_hash($password, PASSWORD_DEFAULT), $email);
    }

    /** @return array{id:int,name:string,role:string} */
    public function login(string $phone, string $password): array
    {
        $phone = self::normalizePhone($phone);
        $u = $this->users->findByPhone($phone);
        $generic = 'Số điện thoại hoặc mật khẩu không đúng.';
        if (!$u) throw new BusinessException($generic);
        if ($u->isLocked()) throw new BusinessException('Tài khoản đang bị tạm khóa do nhập sai nhiều lần. Vui lòng liên hệ quản lý.');
        if (!password_verify($password, $u->matKhauHash)) {
            $n = $this->users->increaseFailures((int)$u->maND);
            $max = (int)config('rules.max_login_failures');
            if ($n >= $max) {
                $this->users->setStatus((int)$u->maND, NguoiDung::TAM_KHOA);
                throw new BusinessException("Bạn đã nhập sai $max lần. Tài khoản bị tạm khóa.");
            }
            throw new BusinessException($generic . ' (còn ' . ($max - $n) . ' lần thử)');
        }
        $this->users->resetFailures((int)$u->maND);
        return ['id' => (int)$u->maND, 'name' => $u->hoTen, 'role' => $u->role()];
    }

    public function homeFor(string $role): string
    {
        return match ($role) {
            'LeTan' => '/le-tan', 'ThoCatToc' => '/tho', 'QuanLy' => '/quan-ly', default => '/',
        };
    }
}
