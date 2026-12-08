<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class DichVuDanDuongTiengViet
{
    private string $routingEngineUrl;
    private string $ngonNguMacDinh = 'vi';
    private string $provider;
    private string $mapboxToken;
    private string $valhallaEndpoint;

    public const PHUONG_TIEN_HOP_LE = ['xe_may', 'o_to', 'di_bo'];

    public function __construct()
    {
        $this->provider = (string) config('gis.routing.provider', 'osrm');
        $this->mapboxToken = (string) config('gis.routing.mapbox_token', '');
        $this->routingEngineUrl = (string) config('gis.routing.osrm_endpoint', 'https://router.project-osrm.org');
        $this->valhallaEndpoint = (string) config('gis.routing.valhalla_endpoint', 'https://valhalla1.openstreetmap.de/route');
        $this->ngonNguMacDinh = (string) config('gis.routing.default_language', 'vi');
    }

    public function timLoTrinh(
        float $tuLat,
        float $tuLng,
        float $denLat,
        float $denLng,
        string $phuongTien = 'xe_may'
    ): array {
        $mode = $this->chuanHoaPhuongTien($phuongTien);

        // 1. Ưu tiên MapBox nếu có cấu hình token hợp lệ
        if ($this->provider === 'mapbox' && $this->mapboxToken !== '') {
            $mapboxResult = $this->goiMapbox($tuLat, $tuLng, $denLat, $denLng, $mode);
            if ($mapboxResult !== null) {
                return $mapboxResult;
            }
        }

        // 2. Động cơ chính: Valhalla OSM (hỗ trợ riêng motor_scooter / auto / pedestrian + chỉ dẫn tiếng Việt + Polyline6 10cm)
        $valhallaResult = $this->goiValhalla($tuLat, $tuLng, $denLat, $denLng, $mode);
        if ($valhallaResult !== null) {
            return $valhallaResult;
        }

        // 3. Dự phòng 1: OSRM (ưu tiên cụm routing.openstreetmap.de đúng profile, rồi router.project-osrm.org)
        $osrmResult = $this->goiOsrm($tuLat, $tuLng, $denLat, $denLng, $mode);
        if ($osrmResult !== null) {
            return $osrmResult;
        }

        // 4. Fallback cuối cùng khi mất kết nối mạng hoàn toàn
        return $this->taoLoTrinhDuPhong($tuLat, $tuLng, $denLat, $denLng, $mode);
    }

    private function chuanHoaPhuongTien(string $phuongTien): string
    {
        $val = strtolower(trim($phuongTien));
        return match ($val) {
            'o_to', 'oto', 'car', 'driving', 'auto' => 'o_to',
            'di_bo', 'dibo', 'foot', 'walking', 'pedestrian' => 'di_bo',
            default => 'xe_may',
        };
    }

    private function tenHienThiPhuongTien(string $mode): string
    {
        return match ($mode) {
            'o_to' => 'Ô tô',
            'di_bo' => 'Đi bộ',
            default => 'Xe máy',
        };
    }

    private function goiMapbox(float $tuLat, float $tuLng, float $denLat, float $denLng, string $mode): ?array
    {
        $profile = match ($mode) {
            'di_bo' => 'walking',
            default => 'driving',
        };

        try {
            $url = sprintf(
                'https://api.mapbox.com/directions/v5/mapbox/%s/%F,%F;%F,%F',
                $profile,
                $tuLng,
                $tuLat,
                $denLng,
                $denLat
            );
            $res = Http::timeout(10)->get($url, [
                'access_token' => $this->mapboxToken,
                'geometries' => 'geojson',
                'overview' => 'full',
                'steps' => 'true',
                'language' => $this->ngonNguMacDinh,
            ]);
            if ($res->successful() && !empty($res->json('routes.0'))) {
                return $this->chuanHoaLoTrinhOsrm($res->json('routes.0'), 'mapbox', $tuLat, $tuLng, $denLat, $denLng, $mode);
            }
        } catch (Throwable $e) {
            // Tiếp tục sang động cơ kế tiếp
        }

        return null;
    }

    private function goiValhalla(float $tuLat, float $tuLng, float $denLat, float $denLng, string $mode): ?array
    {
        $costing = match ($mode) {
            'o_to' => 'auto',
            'di_bo' => 'pedestrian',
            default => 'motor_scooter',
        };

        $payload = [
            'locations' => [
                ['lat' => $tuLat, 'lon' => $tuLng, 'type' => 'break', 'search_cutoff' => 2500],
                ['lat' => $denLat, 'lon' => $denLng, 'type' => 'break', 'search_cutoff' => 2500],
            ],
            'costing' => $costing,
            'language' => 'vi-VN',
            'directions_options' => [
                'units' => 'kilometers',
                'language' => 'vi-VN',
            ],
        ];

        if ($costing === 'motor_scooter') {
            $payload['costing_options'] = [
                'motor_scooter' => [
                    'top_speed' => 45,
                    'use_primary' => 0.7,
                ],
            ];
        }

        try {
            $res = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'CT617-WebGIS-CanTho/1.0',
                    'Accept' => 'application/json',
                ])
                ->post($this->valhallaEndpoint, $payload);

            $leg = $res->json('trip.legs.0');
            if ($res->successful() && is_array($leg) && !empty($leg['shape'])) {
                return $this->chuanHoaLoTrinhValhalla($leg, $tuLat, $tuLng, $denLat, $denLng, $mode);
            }
        } catch (Throwable $e) {
            // Chuyển sang dự phòng OSRM
        }

        return null;
    }

    private function goiOsrm(float $tuLat, float $tuLng, float $denLat, float $denLng, string $mode): ?array
    {
        $candidates = [];
        if ($mode === 'di_bo') {
            $candidates[] = [
                'url' => sprintf('https://routing.openstreetmap.de/routed-foot/route/v1/foot/%F,%F;%F,%F', $tuLng, $tuLat, $denLng, $denLat),
                'source' => 'osrm-foot',
                'nativeMode' => true,
            ];
        } else {
            $candidates[] = [
                'url' => sprintf('https://routing.openstreetmap.de/routed-car/route/v1/driving/%F,%F;%F,%F', $tuLng, $tuLat, $denLng, $denLat),
                'source' => 'osrm-car',
                'nativeMode' => ($mode === 'o_to'),
            ];
        }

        $candidates[] = [
            'url' => sprintf('%s/route/v1/driving/%F,%F;%F,%F', rtrim($this->routingEngineUrl, '/'), $tuLng, $tuLat, $denLng, $denLat),
            'source' => 'osrm',
            'nativeMode' => ($mode === 'o_to'),
        ];

        foreach ($candidates as $cand) {
            try {
                $res = Http::timeout(8)
                    ->withHeaders(['User-Agent' => 'CT617-WebGIS-CanTho/1.0'])
                    ->get($cand['url'], [
                        'overview' => 'full',
                        'geometries' => 'geojson',
                        'steps' => 'true',
                        'continue_straight' => 'default',
                    ]);

                if ($res->successful() && $res->json('code') === 'Ok' && !empty($res->json('routes.0'))) {
                    return $this->chuanHoaLoTrinhOsrm(
                        $res->json('routes.0'),
                        $cand['source'],
                        $tuLat,
                        $tuLng,
                        $denLat,
                        $denLng,
                        $mode,
                        $cand['nativeMode']
                    );
                }
            } catch (Throwable $e) {
                continue;
            }
        }

        return null;
    }

    private function chuanHoaLoTrinhValhalla(
        array $leg,
        float $tuLat,
        float $tuLng,
        float $denLat,
        float $denLng,
        string $mode
    ): array {
        $coords = $this->giaiMaPolyline6((string) $leg['shape']);
        $distMet = (float) (($leg['summary']['length'] ?? 0) * 1000.0);
        $durationSec = (float) ($leg['summary']['time'] ?? 0);

        // Hiệu chỉnh nhẹ thời gian thực tế cho xe máy nội ô nếu Valhalla trả quá nhanh/chậm
        if ($mode === 'xe_may' && $distMet > 0) {
            $minSec = ($distMet / 1000.0) / 38.0 * 3600.0;
            $durationSec = max($durationSec, $minSec);
        }

        $rawManeuvers = $leg['maneuvers'] ?? [];
        $cacBuoc = [];
        $moTaList = [];

        foreach ($rawManeuvers as $i => $mv) {
            $stepMet = (int) round(((float) ($mv['length'] ?? 0)) * 1000.0);
            $stepSec = (int) round((float) ($mv['time'] ?? 0));
            $streetNames = $mv['street_names'] ?? [];
            $tenDuong = is_array($streetNames) && !empty($streetNames) ? implode(', ', $streetNames) : '';

            $instruction = trim((string) ($mv['instruction'] ?? ''));
            $instruction = rtrim($instruction, '. ');
            if ($instruction === '') {
                $instruction = $tenDuong !== '' ? ('Đi tiếp theo ' . $tenDuong) : 'Tiếp tục di chuyển';
            }
            if ($stepMet >= 5 && !str_contains($instruction, ' m') && !str_contains($instruction, ' km')) {
                $instruction .= sprintf(' (%s)', $this->formatKhoangCach($stepMet));
            }

            $beginIdx = isset($mv['begin_shape_index']) ? (int) $mv['begin_shape_index'] : null;
            $viTri = ($beginIdx !== null && isset($coords[$beginIdx])) ? $coords[$beginIdx] : null;

            $moTaList[] = $instruction;
            $cacBuoc[] = [
                'thuTu' => $i + 1,
                'moTaTiengViet' => $instruction,
                'tenDuong' => $tenDuong,
                'khoangCachMet' => $stepMet,
                'thoiGianGiay' => $stepSec,
                'viTri' => $viTri,
            ];
        }

        $phut = max(1, (int) round($durationSec / 60));
        $tenPT = $this->tenHienThiPhuongTien($mode);
        $tomTatDau = sprintf(
            'Lộ trình bằng %s dài %s, thời gian dự kiến khoảng %d phút: ',
            mb_strtolower($tenPT, 'UTF-8'),
            $this->formatKhoangCach($distMet),
            $phut
        );

        $firstPt = !empty($coords) ? [$coords[0][1], $coords[0][0]] : [$tuLat, $tuLng];
        $lastPt = !empty($coords) ? [$coords[count($coords) - 1][1], $coords[count($coords) - 1][0]] : [$denLat, $denLng];

        return [
            'nguon' => 'valhalla',
            'phuongTien' => $mode,
            'tenPhuongTien' => $tenPT,
            'laUocLuong' => false,
            'khoangCachMet' => (int) round($distMet),
            'khoangCachKm' => round($distMet / 1000.0, 2),
            'thoiGianGiay' => (int) round($durationSec),
            'thoiGianPhut' => $phut,
            'diemXuatPhat' => [$tuLat, $tuLng],
            'diemDich' => [$denLat, $denLng],
            'diemBamDuongDau' => $firstPt,
            'diemBamDuongCuoi' => $lastPt,
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => $coords,
            ],
            'cacBuocChiDan' => $cacBuoc,
            'doanVanMoTaTiengViet' => $tomTatDau . implode(' → ', $moTaList) . '.',
        ];
    }

    private function chuanHoaLoTrinhOsrm(
        array $route,
        string $nguon,
        float $tuLat,
        float $tuLng,
        float $denLat,
        float $denLng,
        string $mode,
        bool $nativeMode = true
    ): array {
        $distMet = (float) ($route['distance'] ?? 0);
        $durationSec = (float) ($route['duration'] ?? 0);

        // Nếu dự phòng OSRM driving cho chế độ đi bộ hoặc xe máy, hiệu chỉnh thời gian thực tế
        if (!$nativeMode && $distMet > 0) {
            if ($mode === 'di_bo') {
                $durationSec = ($distMet / 1000.0) / 4.8 * 3600.0;
            } elseif ($mode === 'xe_may') {
                $durationSec = max($durationSec * 1.15, ($distMet / 1000.0) / 30.0 * 3600.0);
            }
        }

        $rawSteps = $route['legs'][0]['steps'] ?? [];

        // Ghép toàn bộ đỉnh chi tiết từ từng step để giữ trọn độ chính xác theo lòng đường
        $coords = [];
        foreach ($rawSteps as $step) {
            $stepCoords = $step['geometry']['coordinates'] ?? [];
            foreach ($stepCoords as $pt) {
                if (!is_array($pt) || count($pt) < 2) {
                    continue;
                }
                $last = !empty($coords) ? $coords[count($coords) - 1] : null;
                if ($last === null || abs($last[0] - $pt[0]) > 1e-7 || abs($last[1] - $pt[1]) > 1e-7) {
                    $coords[] = [(float) $pt[0], (float) $pt[1]];
                }
            }
        }
        if (count($coords) < 2) {
            $coords = $route['geometry']['coordinates'] ?? [];
        }

        $moTaList = $this->taoMoTaTiengViet($rawSteps, $mode);
        $cacBuoc = [];
        foreach ($rawSteps as $i => $step) {
            $cacBuoc[] = [
                'thuTu' => $i + 1,
                'moTaTiengViet' => $moTaList[$i] ?? '',
                'tenDuong' => (string) ($step['name'] ?? ''),
                'khoangCachMet' => (int) round((float) ($step['distance'] ?? 0)),
                'thoiGianGiay' => (int) round((float) ($step['duration'] ?? 0)),
                'viTri' => $step['maneuver']['location'] ?? null,
            ];
        }

        $phut = max(1, (int) round($durationSec / 60));
        $tenPT = $this->tenHienThiPhuongTien($mode);
        $tomTatDau = sprintf(
            'Lộ trình bằng %s dài %s, thời gian di chuyển dự kiến khoảng %d phút: ',
            mb_strtolower($tenPT, 'UTF-8'),
            $this->formatKhoangCach($distMet),
            $phut
        );

        $firstPt = !empty($coords) ? [$coords[0][1], $coords[0][0]] : [$tuLat, $tuLng];
        $lastPt = !empty($coords) ? [$coords[count($coords) - 1][1], $coords[count($coords) - 1][0]] : [$denLat, $denLng];

        return [
            'nguon' => $nguon,
            'phuongTien' => $mode,
            'tenPhuongTien' => $tenPT,
            'laUocLuong' => false,
            'khoangCachMet' => (int) round($distMet),
            'khoangCachKm' => round($distMet / 1000.0, 2),
            'thoiGianGiay' => (int) round($durationSec),
            'thoiGianPhut' => $phut,
            'diemXuatPhat' => [$tuLat, $tuLng],
            'diemDich' => [$denLat, $denLng],
            'diemBamDuongDau' => $firstPt,
            'diemBamDuongCuoi' => $lastPt,
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => $coords,
            ],
            'cacBuocChiDan' => $cacBuoc,
            'doanVanMoTaTiengViet' => $tomTatDau . implode(' → ', $moTaList) . '.',
        ];
    }

    private function taoLoTrinhDuPhong(float $tuLat, float $tuLng, float $denLat, float $denLng, string $mode): array
    {
        $distKm = $this->haversineKm($tuLat, $tuLng, $denLat, $denLng);
        $distMet = (int) round($distKm * 1000);
        $speedKmh = match ($mode) {
            'di_bo' => 4.8,
            'o_to' => 35.0,
            default => 30.0,
        };
        $durationSec = max(60, (int) round(($distKm / $speedKmh) * 3600));
        $phut = max(1, (int) ceil($durationSec / 60));
        $tenPT = $this->tenHienThiPhuongTien($mode);

        return [
            'nguon' => 'fallback',
            'phuongTien' => $mode,
            'tenPhuongTien' => $tenPT,
            'laUocLuong' => true,
            'khoangCachMet' => $distMet,
            'khoangCachKm' => round($distKm, 2),
            'thoiGianGiay' => $durationSec,
            'thoiGianPhut' => $phut,
            'diemXuatPhat' => [$tuLat, $tuLng],
            'diemDich' => [$denLat, $denLng],
            'diemBamDuongDau' => [$tuLat, $tuLng],
            'diemBamDuongCuoi' => [$denLat, $denLng],
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => [
                    [$tuLng, $tuLat],
                    [$denLng, $denLat],
                ],
            ],
            'cacBuocChiDan' => [
                [
                    'thuTu' => 1,
                    'moTaTiengViet' => sprintf('Xuất phát từ vị trí hiện tại, di chuyển bằng %s hướng về điểm giao dịch (%s)', mb_strtolower($tenPT, 'UTF-8'), $this->formatKhoangCach($distMet)),
                    'tenDuong' => '',
                    'khoangCachMet' => $distMet,
                    'thoiGianGiay' => $durationSec,
                ],
                [
                    'thuTu' => 2,
                    'moTaTiengViet' => 'Đến điểm giao dịch ngân hàng / trụ ATM đã chọn',
                    'tenDuong' => '',
                    'khoangCachMet' => 0,
                    'thoiGianGiay' => 0,
                ],
            ],
            'doanVanMoTaTiengViet' => sprintf(
                'Tạm thời không kết nối được máy chủ bản đồ dẫn đường. Quãng đường ước tính theo đường chim bay khoảng %s (%d phút %s).',
                $this->formatKhoangCach($distMet),
                $phut,
                mb_strtolower($tenPT, 'UTF-8')
            ),
        ];
    }

    /**
     * Giải mã chuẩn Polyline6 của Valhalla (độ chính xác 1e-6 ≈ 11cm) -> danh sách [lng, lat] GeoJSON.
     */
    private function giaiMaPolyline6(string $encoded): array
    {
        $len = strlen($encoded);
        $index = 0;
        $lat = 0;
        $lng = 0;
        $coords = [];

        while ($index < $len) {
            $b = 0;
            $shift = 0;
            $result = 0;
            do {
                if ($index >= $len) {
                    break;
                }
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20);
            $dlat = ($result & 1) ? ~($result >> 1) : ($result >> 1);
            $lat += $dlat;

            $shift = 0;
            $result = 0;
            do {
                if ($index >= $len) {
                    break;
                }
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1f) << $shift;
                $shift += 5;
            } while ($b >= 0x20);
            $dlng = ($result & 1) ? ~($result >> 1) : ($result >> 1);
            $lng += $dlng;

            $coords[] = [round($lng / 1e6, 6), round($lat / 1e6, 6)];
        }

        return $coords;
    }

    public function taoMoTaTiengViet(array $cacBuoc, string $mode = 'xe_may'): array
    {
        $ketQua = [];
        foreach ($cacBuoc as $step) {
            $maneuver = $step['maneuver'] ?? [];
            $type = (string) ($maneuver['type'] ?? 'continue');
            $mod = (string) ($maneuver['modifier'] ?? '');
            $exit = isset($maneuver['exit']) ? (int) $maneuver['exit'] : null;
            $duong = trim((string) ($step['name'] ?? $step['ref'] ?? ''));
            $m = (float) ($step['distance'] ?? 0);

            $ketQua[] = $this->dichChiDanManeuver($type, $mod, $duong, $m, $exit, $mode);
        }
        return $ketQua;
    }

    private function dichChiDanManeuver(string $type, string $mod, string $duong, float $m, ?int $exit = null, string $mode = 'xe_may'): string
    {
        $duongTxt = $duong !== '' ? 'vào ' . $duong : 'theo tuyến đường hiện tại';
        $trenDuongTxt = $duong !== '' ? 'trên ' . $duong : 'thẳng theo đường hiện tại';
        $kcTxt = $m >= 5 ? sprintf(' (%s)', $this->formatKhoangCach($m)) : '';
        $dongTuDi = $mode === 'di_bo' ? 'đi bộ' : 'đi';

        $huongMap = [
            'left' => 'Rẽ trái',
            'sharp left' => 'Rẽ ngoặt sang trái',
            'slight left' => 'Chếch nhẹ sang trái',
            'right' => 'Rẽ phải',
            'sharp right' => 'Rẽ ngoặt sang phải',
            'slight right' => 'Chếch nhẹ sang phải',
            'straight' => 'Đi thẳng',
            'uturn' => $mode === 'di_bo' ? 'Quay lại' : 'Quay đầu xe',
        ];
        $huong = $huongMap[$mod] ?? 'Tiếp tục di chuyển';

        switch ($type) {
            case 'depart':
                return sprintf('Khởi hành từ vị trí của bạn, %s %s%s', $dongTuDi, $trenDuongTxt, $kcTxt);

            case 'arrive':
                if ($mod === 'left') {
                    return 'Đến điểm đích (nằm ở phía bên trái)';
                }
                if ($mod === 'right') {
                    return 'Đến điểm đích (nằm ở phía bên phải)';
                }
                return 'Đã đến điểm giao dịch đích';

            case 'roundabout':
            case 'rotary':
            case 'roundabout turn':
                $loiRa = $exit ? sprintf(' và ra ở lối thứ %d', $exit) : '';
                $vaoDuong = $duong !== '' ? ' vào ' . $duong : '';
                return sprintf('Đi vào vòng xuyến%s%s%s', $loiRa, $vaoDuong, $kcTxt);

            case 'exit roundabout':
            case 'exit rotary':
                return sprintf('Rời vòng xuyến %s%s', $duongTxt, $kcTxt);

            case 'fork':
                $phia = str_contains($mod, 'left') ? 'nhánh bên trái' : 'nhánh bên phải';
                return sprintf('Tại ngã ba/phân làn, đi theo %s %s%s', $phia, $duongTxt, $kcTxt);

            case 'merge':
                return sprintf('Nhập làn %s%s', $duongTxt, $kcTxt);

            case 'new name':
            case 'continue':
                if ($mod !== '' && $mod !== 'straight' && isset($huongMap[$mod])) {
                    return sprintf('%s %s%s', $huong, $duongTxt, $kcTxt);
                }
                return sprintf('Đi tiếp %s%s', $trenDuongTxt, $kcTxt);

            case 'end of road':
                return sprintf('Đến cuối đường, %s %s%s', mb_strtolower($huong, 'UTF-8'), $duongTxt, $kcTxt);

            case 'turn':
            case 'on ramp':
            case 'off ramp':
            default:
                return sprintf('%s %s%s', $huong, $duongTxt, $kcTxt);
        }
    }

    private function formatKhoangCach(float $met): string
    {
        if ($met >= 1000) {
            return number_format($met / 1000.0, 2, ',', '.') . ' km';
        }
        return (int) round($met) . ' m';
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    }
}
