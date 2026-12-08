<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChapNhanThe extends Model
{
    protected $table = 'CHAP_NHAN_THE';
    protected $primaryKey = 'CNT_Ma';
    public $timestamps = false;

    protected $fillable = [
        'NH_Ma_ChuQuan',
        'NH_Ma_PhatHanh',
        'CNT_NgayHieuLuc',
        'CNT_TrangThai',
        'CNT_GhiChu',
    ];

    public function nganHangChuQuan(): BelongsTo
    {
        return $this->belongsTo(NganHang::class, 'NH_Ma_ChuQuan', 'NH_Ma');
    }

    public function nganHangPhatHanh(): BelongsTo
    {
        return $this->belongsTo(NganHang::class, 'NH_Ma_PhatHanh', 'NH_Ma');
    }

    public function bieuPhis(): HasMany
    {
        return $this->hasMany(BieuPhiGiaoDich::class, 'CNT_Ma', 'CNT_Ma');
    }

    public static function themTheChapNhan(NganHang $nhCQ, NganHang $nhPH, array $dsPhi, ?string $ghiChu = null): self
    {
        $existing = self::where('NH_Ma_ChuQuan', $nhCQ->NH_Ma)
            ->where('NH_Ma_PhatHanh', $nhPH->NH_Ma)
            ->first();

        if ($existing) {
            $existing->CNT_TrangThai = 1;
            $existing->CNT_NgayHieuLuc = now()->toDateString();
            if ($ghiChu !== null) {
                $existing->CNT_GhiChu = $ghiChu;
            }
            $existing->save();
            $cnt = $existing;
        } else {
            $cnt = self::create([
                'NH_Ma_ChuQuan' => $nhCQ->NH_Ma,
                'NH_Ma_PhatHanh' => $nhPH->NH_Ma,
                'CNT_NgayHieuLuc' => now()->toDateString(),
                'CNT_TrangThai' => 1,
                'CNT_GhiChu' => $ghiChu,
            ]);
        }

        foreach ($dsPhi as $lgdMa => $mucPhi) {
            BieuPhiGiaoDich::capNhatHoacTao($cnt->CNT_Ma, (string) $lgdMa, (float) $mucPhi);
        }

        return $cnt->load(['nganHangPhatHanh', 'bieuPhis.loaiGiaoDich']);
    }

    public function ngungHoacXoaChapNhan(): bool
    {
        $this->CNT_TrangThai = 0;
        return $this->save();
    }

    public function layBieuPhiTheoLoai(string $lgdMa): ?BieuPhiGiaoDich
    {
        return $this->bieuPhis()->where('LGD_Ma', $lgdMa)->first();
    }

    public function kiemTraHopLeKhongTrungNhau(): bool
    {
        if (empty($this->NH_Ma_ChuQuan) || empty($this->NH_Ma_PhatHanh)) {
            return false;
        }
        if ($this->NH_Ma_ChuQuan === $this->NH_Ma_PhatHanh) {
            return false;
        }
        $existsActive = self::where('NH_Ma_ChuQuan', $this->NH_Ma_ChuQuan)
            ->where('NH_Ma_PhatHanh', $this->NH_Ma_PhatHanh)
            ->where('CNT_TrangThai', 1)
            ->when($this->CNT_Ma, fn ($q) => $q->where('CNT_Ma', '<>', $this->CNT_Ma))
            ->exists();

        return !$existsActive;
    }
}
