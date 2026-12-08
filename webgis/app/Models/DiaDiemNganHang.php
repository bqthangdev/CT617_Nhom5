<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

abstract class DiaDiemNganHang extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $keyType = 'string';

    abstract protected function colSoNha(): string;
    abstract protected function colTenDuong(): string;
    abstract protected function colViDo(): string;
    abstract protected function colKinhDo(): string;
    abstract protected function colTrangThai(): string;

    abstract public function layIconHienThi(): string;
    abstract public function layThongTinPopup(): string;
    abstract public function toGeoJSONFeature(): array;

    public function xaPhuong(): BelongsTo
    {
        return $this->belongsTo(XaPhuong::class, 'XP_Ma', 'XP_Ma');
    }

    public function layToaDo(): array
    {
        return [
            'lat' => (float) $this->getAttribute($this->colViDo()),
            'lng' => (float) $this->getAttribute($this->colKinhDo()),
        ];
    }

    public function capNhatViTriVaDiaChi(float $viDo, float $kinhDo, array $diaChi, XaPhuong $xp): void
    {
        $this->setAttribute($this->colViDo(), round($viDo, 7));
        $this->setAttribute($this->colKinhDo(), round($kinhDo, 7));
        if (array_key_exists('soNha', $diaChi) && $diaChi['soNha'] !== null) {
            $this->setAttribute($this->colSoNha(), $diaChi['soNha']);
        }
        if (!empty($diaChi['tenDuong'])) {
            $this->setAttribute($this->colTenDuong(), $diaChi['tenDuong']);
        }
        $this->setAttribute('XP_Ma', $xp->XP_Ma);
    }

    public function tinhKhoangCachKm(float $lat, float $lng): float
    {
        $pos = $this->layToaDo();
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat - $pos['lat']);
        $dLng = deg2rad($lng - $pos['lng']);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($pos['lat'])) * cos(deg2rad($lat)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
        return round($earthRadiusKm * $c, 3);
    }

    public function layDiaChiDayDu(): string
    {
        $soNha = trim((string) $this->getAttribute($this->colSoNha()));
        $tenDuong = trim((string) $this->getAttribute($this->colTenDuong()));
        $xpTen = $this->relationLoaded('xaPhuong') && $this->xaPhuong
            ? $this->xaPhuong->XP_Ten
            : optional(XaPhuong::find($this->getAttribute('XP_Ma')))->XP_Ten;

        $streetPart = trim(($soNha !== '' ? $soNha . ' ' : '') . $tenDuong);
        $parts = array_filter([$streetPart, $xpTen, 'TP. Cần Thơ']);
        return implode(', ', $parts);
    }
}
