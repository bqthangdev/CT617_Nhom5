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

    /**
     * Đồng bộ chiều Form -> Bản đồ (Forward Geocoding + PostGIS ST_PointOnSurface):
     * Tìm tọa độ từ Số nhà, Tên đường, Phường/Xã và đối chiếu đa giác 103 xã/phường TP. Cần Thơ.
     */
    public function timToaDoTuDiaChi(?string $soNha, ?string $tenDuong, ?string $xpMa): array
    {
        $soNha = trim((string) $soNha);
        $tenDuong = trim((string) $tenDuong);
        $xpMa = trim((string) $xpMa);

        $xpRow = null;
        $wardBbox = null;
        if ($xpMa !== '') {
            $xpRow = DB::selectOne('
                SELECT
                    "XP_Ma",
                    "XP_Ten",
                    "XP_CapHanhChinh",
                    ST_Y(ST_PointOnSurface("XP_RanhGioi")) AS lat,
                    ST_X(ST_PointOnSurface("XP_RanhGioi")) AS lng,
                    ST_XMin("XP_RanhGioi") AS min_lng,
                    ST_YMin("XP_RanhGioi") AS min_lat,
                    ST_XMax("XP_RanhGioi") AS max_lng,
                    ST_YMax("XP_RanhGioi") AS max_lat
                FROM "XA_PHUONG"
                WHERE "XP_Ma" = ?
                LIMIT 1
            ', [$xpMa]);

            if ($xpRow) {
                $wardBbox = [
                    'minLng' => (float) $xpRow->min_lng,
                    'minLat' => (float) $xpRow->min_lat,
                    'maxLng' => (float) $xpRow->max_lng,
                    'maxLat' => (float) $xpRow->max_lat,
                ];
            }
        }

        // Nếu người dùng có nhập Tên đường (hoặc Số nhà + Tên đường) -> tìm qua Forward Geocoder
        if ($tenDuong !== '') {
            $xpTen = $xpRow ? (string) $xpRow->XP_Ten : '';
            $streetPart = $soNha !== '' ? ($soNha . ' ' . $tenDuong) : $tenDuong;

            $queries = [];
            if ($xpTen !== '') {
                $queries[] = [$streetPart . ', ' . $xpTen . ', Cần Thơ, Việt Nam', $wardBbox];
                if ($soNha !== '') {
                    $queries[] = [$tenDuong . ', ' . $xpTen . ', Cần Thơ, Việt Nam', $wardBbox];
                }
            }
            // Luôn có truy vấn theo toàn TP. Cần Thơ vì tên xã/phường mới (v5.2.0) có thể khác tên cũ trên OSM
            $queries[] = [$streetPart . ', Cần Thơ, Việt Nam', null];
            if ($soNha !== '') {
                $queries[] = [$tenDuong . ', Cần Thơ, Việt Nam', null];
            }

            $bestFallback = null;
            foreach ($queries as [$q, $bbox]) {
                $candidates = $this->dichVuViTri->forwardGeocode($q, $bbox);
                foreach ($candidates as $cand) {
                    $lat = (float) $cand['viDo'];
                    $lng = (float) $cand['kinhDo'];
                    $xpFound = $this->xacDinhXaPhuongTuToaDo($lat, $lng);
                    if (!$xpFound) {
                        continue;
                    }
                    $hit = [
                        'timThay' => true,
                        'timThayChinhXac' => true,
                        'nguon' => $cand['provider'] ?? 'nominatim',
                        'zoom' => $soNha !== '' ? 17 : 16,
                        'viDo' => round($lat, 7),
                        'kinhDo' => round($lng, 7),
                        'xpMa' => $xpFound->XP_Ma,
                        'xpTen' => $xpFound->XP_Ten,
                        'goiYDayDu' => $cand['displayName'] ?? '',
                        'thongBao' => sprintf(
                            'Đã định vị ghim tại %s, %s, TP. Cần Thơ',
                            $streetPart,
                            $xpFound->XP_Ten
                        ),
                    ];
                    // Ưu tiên tuyệt đối ứng viên nằm đúng trong Phường/Xã người dùng đang chọn
                    if (!$xpRow || $xpFound->XP_Ma === $xpRow->XP_Ma) {
                        return $hit;
                    }
                    if ($bestFallback === null) {
                        $bestFallback = $hit;
                    }
                }
                // Nếu đã tìm thấy ứng viên hợp lệ trong TP. Cần Thơ ở lượt truy vấn chính thì trả ngay
                if ($bestFallback !== null && $bbox === null) {
                    return $bestFallback;
                }
            }

            if ($bestFallback !== null) {
                return $bestFallback;
            }
        }

        // Fallback về điểm tâm nội bộ (ST_PointOnSurface) của Phường/Xã đã chọn
        if ($xpRow) {
            $lat = round((float) $xpRow->lat, 7);
            $lng = round((float) $xpRow->lng, 7);
            $msg = $tenDuong !== ''
                ? "Chưa tìm thấy chính xác đường \"{$tenDuong}\" trên bản đồ — đã đưa ghim về {$xpRow->XP_Ten} để bạn kéo tinh chỉnh."
                : "Đã di chuyển ghim đến khu vực {$xpRow->XP_Ten}, TP. Cần Thơ. Nhập tên đường hoặc kéo ghim để tinh chỉnh.";

            return [
                'timThay' => true,
                'timThayChinhXac' => ($tenDuong === ''),
                'nguon' => 'tam_xa_phuong',
                'zoom' => 14,
                'viDo' => $lat,
                'kinhDo' => $lng,
                'xpMa' => $xpRow->XP_Ma,
                'xpTen' => $xpRow->XP_Ten,
                'goiYDayDu' => $xpRow->XP_Ten . ', TP. Cần Thơ',
                'thongBao' => $msg,
            ];
        }

        return [
            'timThay' => false,
            'timThayChinhXac' => false,
            'thongBao' => 'Không tìm thấy tọa độ phù hợp trong địa bàn TP. Cần Thơ. Vui lòng chọn Phường/Xã hoặc chấm trực tiếp trên bản đồ.',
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
