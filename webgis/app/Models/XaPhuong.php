<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class XaPhuong extends Model
{
    protected $table = 'XA_PHUONG';
    protected $primaryKey = 'XP_Ma';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'XP_Ma',
        'XP_Ten',
        'XP_CapHanhChinh',
        'XP_DienTichKm2',
    ];

    protected $hidden = [
        'XP_RanhGioi',
    ];

    public function chuaToaDo(float $viDo, float $kinhDo): bool
    {
        $row = DB::selectOne('
            SELECT ST_Contains(
                "XP_RanhGioi",
                ST_SetSRID(ST_MakePoint(?::double precision, ?::double precision), 4326)
            ) AS inside
            FROM "XA_PHUONG"
            WHERE "XP_Ma" = ?
        ', [$kinhDo, $viDo, $this->XP_Ma]);

        return $row ? (bool) $row->inside : false;
    }

    public function demSoTruATM(?string $nhMa = null): int
    {
        $query = DB::table('TRU_ATM as a')
            ->join('NGAN_HANG as nh', 'nh.NH_Ma', '=', 'a.NH_Ma')
            ->where('a.XP_Ma', $this->XP_Ma)
            ->where('a.ATM_TrangThai', 1)
            ->where('nh.NH_TrangThaiDuyet', 1);

        if (!empty($nhMa)) {
            $query->where('a.NH_Ma', $nhMa);
        }

        return (int) $query->count();
    }

    public function tinhMatDoATMTrenKm2(?string $nhMa = null): float
    {
        $soLuong = $this->demSoTruATM($nhMa);
        $dienTich = max(0.01, (float) $this->XP_DienTichKm2);
        return round($soLuong / $dienTich, 3);
    }

    public function layKhungBaoBBox(): array
    {
        $row = DB::selectOne('
            SELECT
                ST_YMin("XP_RanhGioi") AS min_lat,
                ST_XMin("XP_RanhGioi") AS min_lng,
                ST_YMax("XP_RanhGioi") AS max_lat,
                ST_XMax("XP_RanhGioi") AS max_lng
            FROM "XA_PHUONG"
            WHERE "XP_Ma" = ?
        ', [$this->XP_Ma]);

        if (!$row) {
            return [9.9, 105.6, 10.1, 105.9];
        }

        return [
            (float) $row->min_lat,
            (float) $row->min_lng,
            (float) $row->max_lat,
            (float) $row->max_lng,
        ];
    }

    public function toGeoJSON(int $soLuongATM = 0, array $extraProps = []): array
    {
        $row = DB::selectOne('
            SELECT ST_AsGeoJSON("XP_RanhGioi") AS geojson
            FROM "XA_PHUONG"
            WHERE "XP_Ma" = ?
        ', [$this->XP_Ma]);

        $dienTich = max(0.01, (float) $this->XP_DienTichKm2);

        return [
            'type' => 'Feature',
            'properties' => array_merge([
                'xpMa' => $this->XP_Ma,
                'xpTen' => $this->XP_Ten,
                'xpCapHanhChinh' => $this->XP_CapHanhChinh,
                'xpDienTichKm2' => (float) $this->XP_DienTichKm2,
                'soLuongATM' => $soLuongATM,
                'matDoATMTrenKm2' => round($soLuongATM / $dienTich, 3),
            ], $extraProps),
            'geometry' => $row && $row->geojson ? json_decode($row->geojson, true) : null,
        ];
    }
}
