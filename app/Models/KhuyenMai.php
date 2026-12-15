<?php
namespace App\Models;

use App\Core\Model;

class KhuyenMai extends Model
{
    public function hieuLuc(?string $today = null): bool
    {
        $today ??= date('Y-m-d');
        return $this->ngayBatDau <= $today && $today <= $this->ngayKetThuc;
    }
}
