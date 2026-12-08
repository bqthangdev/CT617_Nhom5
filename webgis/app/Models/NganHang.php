<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NganHang extends DiaDiemNganHang
{
    protected $table = 'NGAN_HANG';
    protected $primaryKey = 'NH_Ma';

    protected $fillable = [
        'NH_Ma',
        'NH_TenVietTat',
        'NH_TenDayDu',
        'NH_SoNha',
        'NH_TenDuong',
        'NH_SoDienThoai',
        'NH_ViDo',
        'NH_KinhDo',
        'NH_IconPGD',
        'NH_IconATM',
        'NH_TrangThaiDuyet',
        'NH_LyDoTuChoi',
        'NH_NgayDangKy',
        'XP_Ma',
        'TK_Ma',
    ];

    protected function colSoNha(): string { return 'NH_SoNha'; }
    protected function colTenDuong(): string { return 'NH_TenDuong'; }
    protected function colViDo(): string { return 'NH_ViDo'; }
    protected function colKinhDo(): string { return 'NH_KinhDo'; }
    protected function colTrangThai(): string { return 'NH_TrangThaiDuyet'; }

    public function taiKhoan(): BelongsTo
    {
        return $this->belongsTo(TaiKhoan::class, 'TK_Ma', 'TK_Ma');
    }

    public function phongGiaoDichs(): HasMany
    {
        return $this->hasMany(PhongGiaoDich::class, 'NH_Ma', 'NH_Ma');
    }

    public function truATMs(): HasMany
    {
        return $this->hasMany(TruATM::class, 'NH_Ma', 'NH_Ma');
    }

    public function chapNhanThes(): HasMany
    {
        return $this->hasMany(ChapNhanThe::class, 'NH_Ma_ChuQuan', 'NH_Ma');
    }

    public function dangKyHoSo(array $nh, XaPhuong $xp): bool
    {
        $this->fill($nh);
        $this->XP_Ma = $xp->XP_Ma;
        $this->NH_TrangThaiDuyet = 0;
        $this->NH_LyDoTuChoi = null;
        return $this->save();
    }

    public function capNhatThongTin(array $nh): bool
    {
        $this->fill($nh);
        return $this->save();
    }

    public function pheDuyet(): void
    {
        $this->NH_TrangThaiDuyet = 1;
        $this->NH_LyDoTuChoi = null;
        $this->save();
    }

    public function tuChoiDuyet(string $lyDo): void
    {
        $this->NH_TrangThaiDuyet = 2;
        $this->NH_LyDoTuChoi = $lyDo;
        $this->save();
    }

    public function layDanhSachTheChapNhan(): Collection
    {
        return $this->chapNhanThes()
            ->where('CNT_TrangThai', 1)
            ->with(['nganHangPhatHanh', 'bieuPhis.loaiGiaoDich'])
            ->get();
    }

    public function kiemTraChapNhanThe(string $nhPH, string $lgdMa, ?float $phiMax = null): ?BieuPhiGiaoDich
    {
        if ($this->NH_Ma === $nhPH) {
            $noiMang = new BieuPhiGiaoDich([
                'CNT_Ma' => 0,
                'LGD_Ma' => $lgdMa,
                'BP_MucPhi' => 0,
            ]);
            return ($phiMax === null || $noiMang->thoaManMucPhiToiDa($phiMax)) ? $noiMang : null;
        }

        $cnt = ChapNhanThe::where('NH_Ma_ChuQuan', $this->NH_Ma)
            ->where('NH_Ma_PhatHanh', $nhPH)
            ->where('CNT_TrangThai', 1)
            ->first();

        if (!$cnt) {
            return null;
        }

        $bp = $cnt->layBieuPhiTheoLoai($lgdMa);
        if (!$bp) {
            return null;
        }

        return ($phiMax === null || $bp->thoaManMucPhiToiDa($phiMax)) ? $bp : null;
    }

    public function layIconHienThi(): string
    {
        return (string) $this->NH_IconPGD;
    }

    public function layThongTinPopup(): string
    {
        return sprintf(
            '<strong>%s (%s)</strong><br/>Trụ sở: %s<br/>SĐT: %s',
            e($this->NH_TenDayDu),
            e($this->NH_TenVietTat),
            e($this->layDiaChiDayDu()),
            e($this->NH_SoDienThoai)
        );
    }

    public function toGeoJSONFeature(): array
    {
        $pos = $this->layToaDo();
        return [
            'type' => 'Feature',
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [$pos['lng'], $pos['lat']],
            ],
            'properties' => [
                'loaiDiem' => 'TRU_SO',
                'id' => $this->NH_Ma,
                'nhMa' => $this->NH_Ma,
                'nhTenVietTat' => $this->NH_TenVietTat,
                'nhTenDayDu' => $this->NH_TenDayDu,
                'soDienThoai' => $this->NH_SoDienThoai,
                'diaChi' => $this->layDiaChiDayDu(),
                'xpMa' => $this->XP_Ma,
                'xpTen' => optional($this->xaPhuong)->XP_Ten,
                'iconUrl' => $this->layIconHienThi(),
                'popupHtml' => $this->layThongTinPopup(),
            ],
        ];
    }
}
