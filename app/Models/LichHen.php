<?php
namespace App\Models;

use App\Core\Model;

class LichHen extends Model
{
    const DA_XAC_NHAN = 'DaXacNhan';
    const DA_DEN = 'DaDen';
    const DANG_THUC_HIEN = 'DangThucHien';
    const HOAN_THANH = 'HoanThanh';
    const DA_HUY = 'DaHuy';
    const VANG_MAT = 'VangMat';

    /** Các trạng thái đang chiếm khung giờ của thợ. */
    const CHIEM_GIO = [self::DA_XAC_NHAN, self::DA_DEN, self::DANG_THUC_HIEN, self::HOAN_THANH];

    const NHAN = [
        self::DA_XAC_NHAN => 'Đã xác nhận', self::DA_DEN => 'Đã đến',
        self::DANG_THUC_HIEN => 'Đang thực hiện', self::HOAN_THANH => 'Hoàn thành',
        self::DA_HUY => 'Đã hủy', self::VANG_MAT => 'Vắng mặt',
    ];
    const MAU = [
        self::DA_XAC_NHAN => 'info', self::DA_DEN => 'warn', self::DANG_THUC_HIEN => 'warn',
        self::HOAN_THANH => 'ok', self::DA_HUY => 'muted', self::VANG_MAT => 'bad',
    ];

    public function nhan(): string { return self::NHAN[$this->trangThai] ?? (string)$this->trangThai; }
    public function mau(): string { return self::MAU[$this->trangThai] ?? 'muted'; }
}
