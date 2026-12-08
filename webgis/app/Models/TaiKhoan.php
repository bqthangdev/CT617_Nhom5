<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Hash;

class TaiKhoan extends Model
{
    protected $table = 'TAI_KHOAN';
    protected $primaryKey = 'TK_Ma';
    public $timestamps = false;

    protected $fillable = [
        'TK_TenDangNhap',
        'TK_MatKhau',
        'TK_HoTen',
        'TK_Email',
        'TK_SoDienThoai',
        'TK_VaiTro',
        'TK_TrangThai',
        'TK_NgayTao',
    ];

    protected $hidden = [
        'TK_MatKhau',
    ];

    public function nganHang(): HasOne
    {
        return $this->hasOne(NganHang::class, 'TK_Ma', 'TK_Ma');
    }

    public function xacThucMatKhau(string $mkThuan): bool
    {
        return Hash::check($mkThuan, $this->TK_MatKhau);
    }

    public function maHoaMatKhau(string $mkThuan): string
    {
        return Hash::make($mkThuan);
    }

    public function kichHoatTaiKhoan(): void
    {
        $this->TK_TrangThai = 1;
        $this->save();
    }

    public function khoaHoacTuChoi(): void
    {
        $this->TK_TrangThai = 2;
        $this->save();
    }

    public function kiemTraQuyen(string $vaiTro): bool
    {
        return strtoupper($this->TK_VaiTro) === strtoupper($vaiTro) && (int) $this->TK_TrangThai === 1;
    }
}
