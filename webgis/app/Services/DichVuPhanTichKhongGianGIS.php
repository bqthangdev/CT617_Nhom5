<?php

namespace App\Services;

use App\Models\DiaDiemNganHang;
use App\Models\TruATM;
use App\Models\XaPhuong;
use Illuminate\Support\Facades\DB;

class DichVuPhanTichKhongGianGIS
{
    private DichVuNominatimMapBox $dichVuViTri;

    public function __construct(DichVuNominatimMapBox $dichVuViTri)
    {
        $this->dichVuViTri = $dichVuViTri;
    }

    public function xacDinhXaPhuongTuToaDo(float $viDo, float $kinhDo): ?XaPhuong
    {
        $row = DB::selectOne('
            SELECT "XP_Ma", "XP_Ten", "XP_CapHanhChinh", "XP_DienTichKm2"
            FROM "XA_PHUONG"
            WHERE ST_Contains(
                "XP_RanhGioi",
                ST_SetSRID(ST_MakePoint(?::double precision, ?::double precision), 4326)
            )
            LIMIT 1
        ', [$kinhDo, $viDo]);

        if (!$row) {
            return null;
        }

        $xp = new XaPhuong([
            'XP_Ma' => $row->XP_Ma,
            'XP_Ten' => $row->XP_Ten,
            'XP_CapHanhChinh' => $row->XP_CapHanhChinh,
            'XP_DienTichKm2' => $row->XP_DienTichKm2,
        ]);
        $xp->exists = true;
        return $xp;
    }

    public function autoFillDiaChiTuViTri(float $viDo, float $kinhDo): array
    {
        $xp = $this->xacDinhXaPhuongTuToaDo($viDo, $kinhDo);
        $geo = $this->dichVuViTri->reverseGeocode($viDo, $kinhDo);
        $tenDuong = $geo['tenDuong'] !== '' ? $geo['tenDuong'] : '';

        if (!$xp) {
            $diaChiGoiY = trim((string) ($geo['displayName'] ?? ''));
            $thongBao = $diaChiGoiY !== ''
                ? "Vị trí hiện tại ({$diaChiGoiY}) nằm ngoài địa bàn 103 xã/phường TP. Cần Thơ. Vui lòng chấm chọn lại trong ranh giới TP. Cần Thơ."
                : 'Tọa độ vừa chọn trên bản đồ nằm ngoài địa bàn TP. Cần Thơ. Vui lòng chấm chọn lại trong ranh giới 103 xã/phường TP. Cần Thơ.';

            return [
                'trongDiaBanCanTho' => false,
                'thongBao' => $thongBao,
                'viDo' => round($viDo, 7),
                'kinhDo' => round($kinhDo, 7),
                'soNha' => $geo['soNha'] ?? '',
                'tenDuong' => $tenDuong,
                'goiYDayDu' => $diaChiGoiY,
            ];
        }

        return [
            'trongDiaBanCanTho' => true,
            'viDo' => round($viDo, 7),
            'kinhDo' => round($kinhDo, 7),
            'soNha' => $geo['soNha'] ?? '',
            'tenDuong' => $tenDuong,
            'xpMa' => $xp->XP_Ma,
            'xpTen' => $xp->XP_Ten,
            'xpCapHanhChinh' => $xp->XP_CapHanhChinh,
            'thanhPho' => 'Thành phố Cần Thơ',
            'nguonTenDuong' => $geo['provider'] ?? 'nominatim',
            'goiYDayDu' => $geo['displayName'] ?? '',
        ];
    }

    public function tinhKhoangCachKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
        return round($earthRadiusKm * $c, 3);
    }

    public function locDiemTrongBanKinh(float $lat, float $lng, float $rKm, iterable $dsDiem): array
    {
        $ketQua = [];
        foreach ($dsDiem as $diem) {
            if ($diem instanceof DiaDiemNganHang) {
                $kc = $diem->tinhKhoangCachKm($lat, $lng);
                if ($kc <= $rKm) {
                    $feat = $diem->toGeoJSONFeature();
                    $feat['properties']['khoangCachKm'] = $kc;
                    $feat['properties']['khoangCachMet'] = (int) round($kc * 1000);
                    $ketQua[] = $feat;
                }
            }
        }

        usort($ketQua, fn ($a, $b) => ($a['properties']['khoangCachKm'] ?? 0) <=> ($b['properties']['khoangCachKm'] ?? 0));
        return $ketQua;
    }

    /**
     * Gom nhóm các Trụ ATM đặt tại cùng một địa điểm (cùng ngân hàng và cùng tọa độ hoặc cách < 5m)
     * để hiển thị huy hiệu số lượng máy & liệt kê đầy đủ từng ATM_SoHieu trên Popup bản đồ.
     */
    public function gomNhomATMCungToaDo(iterable $dsATM): array
    {
        $clusters = [];

        foreach ($dsATM as $atm) {
            if (!($atm instanceof TruATM)) {
                continue;
            }
            $pos = $atm->layToaDo();
            $matchedKey = null;

            foreach ($clusters as $key => $grp) {
                if ($grp['nhMa'] === $atm->NH_Ma) {
                    $distKm = $this->tinhKhoangCachKm($pos['lat'], $pos['lng'], $grp['lat'], $grp['lng']);
                    if ($distKm <= 0.005) { // <= 5 mét: cùng điểm đặt máy
                        $matchedKey = $key;
                        break;
                    }
                }
            }

            if ($matchedKey === null) {
                $clusters[] = [
                    'nhMa' => $atm->NH_Ma,
                    'lat' => $pos['lat'],
                    'lng' => $pos['lng'],
                    'primary' => $atm,
                    'items' => [$atm],
                ];
            } else {
                $clusters[$matchedKey]['items'][] = $atm;
            }
        }

        $features = [];
        foreach ($clusters as $grp) {
            /** @var TruATM $primary */
            $primary = $grp['primary'];
            $items = $grp['items'];
            $feat = $primary->toGeoJSONFeature();

            $danhSachMay = [];
            $soHieuList = [];
            foreach ($items as $item) {
                $soHieuList[] = $item->ATM_SoHieu;
                $danhSachMay[] = [
                    'atmMa' => $item->ATM_Ma,
                    'atmSoHieu' => $item->ATM_SoHieu,
                    'atmMoTaViTri' => $item->ATM_MoTaViTri,
                    'trangThai' => (int) $item->ATM_TrangThai,
                ];
            }

            $feat['properties']['soLuongMay'] = count($items);
            $feat['properties']['danhSachMay'] = $danhSachMay;
            $feat['properties']['tenDiem'] = count($items) > 1
                ? sprintf('Cụm %d Trụ ATM %s (%s)', count($items), optional($primary->nganHang)->NH_TenVietTat ?? $primary->NH_Ma, implode(', ', $soHieuList))
                : 'Trụ ATM ' . $primary->ATM_SoHieu;
            $feat['properties']['popupHtml'] = $primary->layThongTinPopup($items);

            $features[] = $feat;
        }

        return $features;
    }
}
