<?php
namespace App\Models;

use App\Core\Model;

/** Lớp trừu tượng chứa thông tin chung của người dùng (báo cáo: NguoiDung). */
class NguoiDung extends Model
{
    const HOAT_DONG = 'HoatDong';
    const TAM_KHOA  = 'TamKhoa';

    public function isLocked(): bool { return $this->trangThai === self::TAM_KHOA; }
    public function role(): string { return 'NguoiDung'; }
}
