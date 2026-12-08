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
