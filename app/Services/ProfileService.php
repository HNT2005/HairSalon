<?php
namespace App\Services;

use App\Core\BusinessException;
use App\Repositories\NguoiDungRepository;

/** Hồ sơ khách hàng: email nhận thông báo. */
class ProfileService
{
    private NguoiDungRepository $users;
    public function __construct() { $this->users = new NguoiDungRepository(); }

    public function get(int $id) { return $this->users->find($id); }

    public function updateEmail(int $id, string $email): void
    {
        $email = trim($email);
        if ($email !== '' && !AuthService::validEmail($email)) throw new BusinessException('Email không hợp lệ.');
        $this->users->setEmail($id, $email !== '' ? $email : null);
    }
}
