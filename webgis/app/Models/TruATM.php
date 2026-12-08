<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TruATM extends DiaDiemNganHang
{
    protected $table = 'TRU_ATM';
    protected $primaryKey = 'ATM_Ma';

    protected $fillable = [
        'ATM_Ma',
        'ATM_SoHieu',
        'ATM_SoNha',
        'ATM_TenDuong',
        'ATM_MoTaViTri',
        'ATM_ViDo',
        'ATM_KinhDo',
        'ATM_TrangThai',
        'NH_Ma',
        'XP_Ma',
    ];

    protected function colSoNha(): string { return 'ATM_SoNha'; }
    protected function colTenDuong(): string { return 'ATM_TenDuong'; }
    protected function colViDo(): string { return 'ATM_ViDo'; }
    protected function colKinhDo(): string { return 'ATM_KinhDo'; }
    protected function colTrangThai(): string { return 'ATM_TrangThai'; }

    public function nganHang(): BelongsTo
    {
        return $this->belongsTo(NganHang::class, 'NH_Ma', 'NH_Ma');
    }

    public static function taoMoiATM(array $atm, NganHang $nh, XaPhuong $xp): self
    {
        $instance = new self();
        $instance->fill($atm);
        $instance->NH_Ma = $nh->NH_Ma;
        $instance->XP_Ma = $xp->XP_Ma;
        $instance->ATM_TrangThai = $atm['ATM_TrangThai'] ?? 1;
        $instance->save();
        return $instance;
    }

    public function nhanBanViTriCungDiaDiem(string $atmMaMoi, string $soHieuMoi, ?string $moTaMoi = null): self
    {
        $copy = new self([
            'ATM_Ma' => $atmMaMoi,
            'ATM_SoHieu' => $soHieuMoi,
            'ATM_SoNha' => $this->ATM_SoNha,
            'ATM_TenDuong' => $this->ATM_TenDuong,
            'ATM_MoTaViTri' => $moTaMoi ?? $this->ATM_MoTaViTri,
            'ATM_ViDo' => $this->ATM_ViDo,
            'ATM_KinhDo' => $this->ATM_KinhDo,
            'ATM_TrangThai' => 1,
            'NH_Ma' => $this->NH_Ma,
            'XP_Ma' => $this->XP_Ma,
        ]);
        $copy->save();
        return $copy;
    }

    public function capNhatATM(array $atm, ?XaPhuong $xpMoi = null): void
    {
        $this->fill($atm);
        if ($xpMoi) {
            $this->XP_Ma = $xpMoi->XP_Ma;
        }
        $this->save();
    }

    public function xoaATM(): bool
    {
        $this->ATM_TrangThai = 0;
        return $this->save();
    }

    public function kiemTraHoTroTheVaPhi(string $nhPH, string $lgdMa, ?float $phiMax = null): ?BieuPhiGiaoDich
    {
        $nh = $this->relationLoaded('nganHang') && $this->nganHang
            ? $this->nganHang
            : NganHang::find($this->NH_Ma);

        if (!$nh) {
            return null;
        }

        return $nh->kiemTraChapNhanThe($nhPH, $lgdMa, $phiMax);
    }

    public function layIconHienThi(): string
    {
        return $this->nganHang ? (string) $this->nganHang->NH_IconATM : '/images/icons/vcb_atm.svg';
    }

    public function layThongTinPopup(array $dsCungDiem = []): string
    {
        $tenNH = $this->nganHang ? $this->nganHang->NH_TenVietTat : $this->NH_Ma;
        $machines = count($dsCungDiem) > 0 ? $dsCungDiem : [$this];

        $itemsHtml = '';
        foreach ($machines as $m) {
            $soHieu = is_array($m) ? ($m['atmSoHieu'] ?? '') : $m->ATM_SoHieu;
            $moTa = is_array($m) ? ($m['atmMoTaViTri'] ?? '') : $m->ATM_MoTaViTri;
            $itemsHtml .= sprintf(
                '<li><b>%s</b>%s</li>',
                e($soHieu),
                $moTa ? ' — ' . e($moTa) : ''
            );
        }

        return sprintf(
            '<div class="popup-gd"><span class="badge-atm">Trụ ATM (%d máy)</span> <strong>%s</strong><br/>Địa chỉ: %s<ul style="margin:4px 0 0 16px;padding:0;">%s</ul></div>',
            count($machines),
            e($tenNH),
            e($this->layDiaChiDayDu()),
            $itemsHtml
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
                'loaiDiem' => 'ATM',
                'id' => $this->ATM_Ma,
                'atmMa' => $this->ATM_Ma,
                'atmSoHieu' => $this->ATM_SoHieu,
                'tenDiem' => 'Trụ ATM ' . $this->ATM_SoHieu,
                'soNha' => $this->ATM_SoNha,
                'tenDuong' => $this->ATM_TenDuong,
                'atmMoTaViTri' => $this->ATM_MoTaViTri,
                'trangThai' => (int) $this->ATM_TrangThai,
                'viDo' => $pos['lat'],
                'kinhDo' => $pos['lng'],
                'diaChi' => $this->layDiaChiDayDu(),
                'nhMa' => $this->NH_Ma,
                'nhTenVietTat' => optional($this->nganHang)->NH_TenVietTat,
                'nhTenDayDu' => optional($this->nganHang)->NH_TenDayDu,
                'soDienThoai' => optional($this->nganHang)->NH_SoDienThoai,
                'xpMa' => $this->XP_Ma,
                'xpTen' => optional($this->xaPhuong)->XP_Ten,
                'xpCapHanhChinh' => optional($this->xaPhuong)->XP_CapHanhChinh,
                'iconUrl' => $this->layIconHienThi(),
                'soLuongMay' => 1,
                'danhSachMay' => [[
                    'atmMa' => $this->ATM_Ma,
                    'atmSoHieu' => $this->ATM_SoHieu,
                    'atmMoTaViTri' => $this->ATM_MoTaViTri,
                    'trangThai' => (int) $this->ATM_TrangThai,
                ]],
                'popupHtml' => $this->layThongTinPopup(),
            ],
        ];
    }
}
