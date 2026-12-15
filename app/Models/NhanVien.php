<?php
namespace App\Models;

class NhanVien extends NguoiDung
{
    const VAI_TRO = ['LeTan', 'ThoCatToc', 'QuanLy'];
    public function role(): string { return (string)$this->vaiTro; }
}
