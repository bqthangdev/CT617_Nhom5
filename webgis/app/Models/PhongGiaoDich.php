<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhongGiaoDich extends DiaDiemNganHang
{
    protected $table = 'PHONG_GIAO_DICH';
    protected $primaryKey = 'PGD_Ma';

    protected $fillable = [
        'PGD_Ma',
        'PGD_Ten',
        'PGD_SoNha',
        'PGD_TenDuong',
        'PGD_SoDienThoai',
        'PGD_ViDo',
        'PGD_KinhDo',
        'PGD_TrangThai',
        'NH_Ma',
        'XP_Ma',
    ];

    protected function colSoNha(): string { return 'PGD_SoNha'; }
    protected function colTenDuong(): string { return 'PGD_TenDuong'; }
    protected function colViDo(): string { return 'PGD_ViDo'; }
    protected function colKinhDo(): string { return 'PGD_KinhDo'; }
    protected function colTrangThai(): string { return 'PGD_TrangThai'; }

    public function nganHang(): BelongsTo
    {
        return $this->belongsTo(NganHang::class, 'NH_Ma', 'NH_Ma');
    }

    public static function taoMoiPGD(array $pgd, NganHang $nh, XaPhuong $xp): self
    {
        $instance = new self();
        $instance->fill($pgd);
        $instance->NH_Ma = $nh->NH_Ma;
        $instance->XP_Ma = $xp->XP_Ma;
        $instance->PGD_TrangThai = $pgd['PGD_TrangThai'] ?? 1;
        $instance->save();
        return $instance;
    }

    public function capNhatPGD(array $pgd, ?XaPhuong $xpMoi = null): void
    {
        $this->fill($pgd);
        if ($xpMoi) {
            $this->XP_Ma = $xpMoi->XP_Ma;
        }
        $this->save();
    }

    public function xoaPGD(): bool
    {
        $this->PGD_TrangThai = 0;
        return $this->save();
    }

    public function layIconHienThi(): string
    {
        return $this->nganHang ? (string) $this->nganHang->NH_IconPGD : '/images/icons/vcb_pgd.svg';
    }

    public function layThongTinPopup(): string
    {
        $tenNH = $this->nganHang ? $this->nganHang->NH_TenVietTat : $this->NH_Ma;
        return sprintf(
            '<div class="popup-gd"><span class="badge-pgd">Phòng giao dịch</span> <strong>%s</strong><br/><b>%s</b><br/>Địa chỉ: %s<br/>Điện thoại: %s</div>',
            e($tenNH),
            e($this->PGD_Ten),
            e($this->layDiaChiDayDu()),
            e($this->PGD_SoDienThoai)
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
                'loaiDiem' => 'PGD',
                'id' => $this->PGD_Ma,
                'pgdMa' => $this->PGD_Ma,
                'tenDiem' => $this->PGD_Ten,
                'soNha' => $this->PGD_SoNha,
                'tenDuong' => $this->PGD_TenDuong,
                'soDienThoai' => $this->PGD_SoDienThoai,
                'trangThai' => (int) $this->PGD_TrangThai,
                'viDo' => $pos['lat'],
                'kinhDo' => $pos['lng'],
                'diaChi' => $this->layDiaChiDayDu(),
                'nhMa' => $this->NH_Ma,
                'nhTenVietTat' => optional($this->nganHang)->NH_TenVietTat,
                'nhTenDayDu' => optional($this->nganHang)->NH_TenDayDu,
                'xpMa' => $this->XP_Ma,
                'xpTen' => optional($this->xaPhuong)->XP_Ten,
                'xpCapHanhChinh' => optional($this->xaPhuong)->XP_CapHanhChinh,
                'iconUrl' => $this->layIconHienThi(),
                'popupHtml' => $this->layThongTinPopup(),
            ],
        ];
    }
}
