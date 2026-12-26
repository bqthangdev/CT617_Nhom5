<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class DichVuNominatimMapBox
{
    private string $provider;
    private string $apiEndpoint;
    private string $apiKey;

    public function __construct()
    {
        $this->provider = (string) config('gis.geocoding.provider', 'nominatim');
        $this->apiKey = (string) config('gis.geocoding.mapbox_token', '');
        $this->apiEndpoint = $this->provider === 'mapbox' && $this->apiKey !== ''
            ? 'https://api.mapbox.com/geocoding/v5/mapbox.places'
            : (string) config('gis.geocoding.nominatim_endpoint', 'https://nominatim.openstreetmap.org');
    }

    public function reverseGeocode(float $viDo, float $kinhDo): array
    {
        try {
            if ($this->provider === 'mapbox' && $this->apiKey !== '') {
                $url = sprintf('%s/%s,%s.json', rtrim($this->apiEndpoint, '/'), $kinhDo, $viDo);
                $response = Http::timeout(8)->get($url, [
                    'access_token' => $this->apiKey,
                    'language' => 'vi',
                    'types' => 'address,street,poi',
                ]);
                if ($response->successful()) {
                    return $this->chuanHoaKetQuaAPI($response->json() ?? []);
                }
            }

            $response = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'CT617-WebGIS-CanTho/1.0 (Can Tho University; contact: admin@webgis.cantho.gov.vn)',
                    'Accept-Language' => 'vi,en;q=0.8',
                ])
                ->get(rtrim($this->apiEndpoint, '/') . '/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $viDo,
                    'lon' => $kinhDo,
                    'zoom' => 18,
                    'addressdetails' => 1,
                ]);

            if ($response->successful()) {
                return $this->chuanHoaKetQuaAPI($response->json() ?? []);
            }
        } catch (Throwable $e) {
            // Fallback gracefully when external geocoding is offline or rate-limited
        }

        return [
            'soNha' => '',
            'tenDuong' => '',
            'displayName' => '',
            'provider' => $this->provider,
        ];
    }

    public function trichXuatTenDuong(float $viDo, float $kinhDo): string
    {
        $res = $this->reverseGeocode($viDo, $kinhDo);
        return (string) ($res['tenDuong'] ?? '');
    }

    /**
     * Forward Geocoding (Địa chỉ -> Danh sách tọa độ ứng viên trong khung bao TP. Cần Thơ).
     * Hỗ trợ MapBox và OpenStreetMap Nominatim.
     */
    public function forwardGeocode(string $diaChi, ?array $bbox = null): array
    {
        $query = trim($diaChi);
        if ($query === '') {
            return [];
        }

        // Khung bao TP. Cần Thơ mặc định: [minLng, minLat, maxLng, maxLat]
        $minLng = $bbox['minLng'] ?? 105.20;
        $minLat = $bbox['minLat'] ?? 9.20;
        $maxLng = $bbox['maxLng'] ?? 106.35;
        $maxLat = $bbox['maxLat'] ?? 10.40;

        try {
            if ($this->provider === 'mapbox' && $this->apiKey !== '') {
                $url = sprintf('%s/%s.json', rtrim($this->apiEndpoint, '/'), rawurlencode($query));
                $response = Http::timeout(8)->get($url, [
                    'access_token' => $this->apiKey,
                    'language' => 'vi',
                    'country' => 'vn',
                    'bbox' => sprintf('%s,%s,%s,%s', $minLng, $minLat, $maxLng, $maxLat),
                    'limit' => 5,
                ]);
                if ($response->successful()) {
                    $features = $response->json('features') ?? [];
                    $results = [];
                    foreach ($features as $f) {
                        $coords = $f['center'] ?? null;
                        if (is_array($coords) && count($coords) >= 2) {
                            $results[] = [
                                'viDo' => (float) $coords[1],
                                'kinhDo' => (float) $coords[0],
                                'displayName' => (string) ($f['place_name_vi'] ?? $f['place_name'] ?? ''),
                                'provider' => 'mapbox',
                            ];
                        }
                    }
                    if (!empty($results)) {
                        return $results;
                    }
                }
            }

            $response = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'CT617-WebGIS-CanTho/1.0 (Can Tho University; contact: admin@webgis.cantho.gov.vn)',
                    'Accept-Language' => 'vi,en;q=0.8',
                ])
                ->get(rtrim($this->apiEndpoint, '/') . '/search', [
                    'format' => 'jsonv2',
                    'q' => $query,
                    'countrycodes' => 'vn',
                    'viewbox' => sprintf('%s,%s,%s,%s', $minLng, $maxLat, $maxLng, $minLat),
                    'bounded' => 1,
                    'limit' => 6,
                    'addressdetails' => 1,
                ]);

            if ($response->successful()) {
                $items = $response->json();
                if (is_array($items)) {
                    $results = [];
                    foreach ($items as $it) {
                        if (isset($it['lat'], $it['lon'])) {
                            $results[] = [
                                'viDo' => (float) $it['lat'],
                                'kinhDo' => (float) $it['lon'],
                                'displayName' => (string) ($it['display_name'] ?? ''),
                                'provider' => 'nominatim',
                            ];
                        }
                    }
                    return $results;
                }
            }
        } catch (Throwable $e) {
            // Fallback gracefully when external geocoding is offline or rate-limited
        }

        return [];
    }

    private function chuanHoaKetQuaAPI(array $jsonRaw): array
    {
        // MapBox format
        if (isset($jsonRaw['features']) && is_array($jsonRaw['features'])) {
            $first = $jsonRaw['features'][0] ?? [];
            return [
                'soNha' => (string) ($first['address'] ?? ''),
                'tenDuong' => (string) ($first['text_vi'] ?? $first['text'] ?? ''),
                'displayName' => (string) ($first['place_name_vi'] ?? $first['place_name'] ?? ''),
                'provider' => 'mapbox',
            ];
        }

        // OpenStreetMap Nominatim format
        $addr = $jsonRaw['address'] ?? [];
        $tenDuong = $addr['road']
            ?? $addr['pedestrian']
            ?? $addr['residential']
            ?? $addr['highway']
            ?? $addr['Path']
            ?? $addr['quarter']
            ?? $addr['hamlet']
            ?? '';

        $soNha = $addr['house_number'] ?? '';

        return [
            'soNha' => trim((string) $soNha),
            'tenDuong' => trim((string) $tenDuong),
            'displayName' => (string) ($jsonRaw['display_name'] ?? ''),
            'provider' => 'nominatim',
        ];
    }
}
