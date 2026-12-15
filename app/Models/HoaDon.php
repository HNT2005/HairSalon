<?php
namespace App\Models;

use App\Core\Model;

class HoaDon extends Model
{
    const CHO_THANH_TOAN = 'ChoThanhToan';
    const DA_THANH_TOAN = 'DaThanhToan';

    public function daThanhToan(): bool { return $this->trangThai === self::DA_THANH_TOAN; }
    public function nhan(): string { return $this->daThanhToan() ? 'Đã thanh toán' : 'Chờ thanh toán'; }
}
