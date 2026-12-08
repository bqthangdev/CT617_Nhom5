<?php

namespace App\Services;

use App\Models\LoaiGiaoDich;
use App\Models\NganHang;
use App\Models\PhongGiaoDich;
use App\Models\TruATM;
use App\Models\XaPhuong;
use Illuminate\Support\Facades\DB;

class DichVuTraCuuBanDoVaThongKe
{
    private DichVuPhanTichKhongGianGIS $gisService;
    private DichVuDanDuongTiengViet $danDuongService;

    public function __construct(
        DichVuPhanTichKhongGianGIS $gisService,
        DichVuDanDuongTiengViet $danDuongService
    ) {
        $this->gisService = $gisService;
        $this->danDuongService = $danDuongService;
    }

    public function layDanhMucKhoiTao(): array
    {
        $brandColors = [
            'VCB' => '#006B3F',
            'BIDV' => '#00524E',
            'AGR' => '#9B1C31',
            'CTG' => '#005993',
            'STB' => '#034EA2',
            'TCB' => '#C8102E',
            'ACB' => '#0046AD',
            'VPB' => '#008751',
            'MBB' => '#1D4ED8',
            'MB'  => '#1D4ED8',
        ];
        $fallbackPalette = ['#1D4ED8', '#0F766E', '#7C3AED', '#B45309', '#BE123C', '#0369A1'];

        $nganHangs = NganHang::where('NH_TrangThaiDuyet', 1)
            ->orderBy('NH_TenVietTat')
            ->get([
                'NH_Ma', 'NH_TenVietTat', 'NH_TenDayDu', 'NH_SoNha', 'NH_TenDuong',
                'NH_ViDo', 'NH_KinhDo', 'NH_IconPGD', 'NH_IconATM', 'NH_SoDienThoai', 'XP_Ma',
            ])
            ->values()
            ->map(function ($nh, $idx) use ($brandColors, $fallbackPalette) {
                $nh->mauSac = $brandColors[strtoupper($nh->NH_Ma)] ?? $fallbackPalette[$idx % count($fallbackPalette)];
                return $nh;
            });

        // Danh sách thẻ liên kết đang chấp nhận của từng ngân hàng chủ quản (hiển thị trên Popup ATM)
        $cntRows = DB::select('
            SELECT c."NH_Ma_ChuQuan", ph."NH_TenVietTat"
            FROM "CHAP_NHAN_THE" c
            JOIN "NGAN_HANG" ph ON ph."NH_Ma" = c."NH_Ma_PhatHanh"
            WHERE c."CNT_TrangThai" = 1 AND ph."NH_TrangThaiDuyet" = 1
            ORDER BY ph."NH_TenVietTat"
        ');
        $chapNhanTheMap = [];
        foreach ($cntRows as $r) {
            $chapNhanTheMap[$r->NH_Ma_ChuQuan][] = $r->NH_TenVietTat;
        }

        $xaPhuongs = XaPhuong::orderBy('XP_CapHanhChinh')
            ->orderBy('XP_Ten')
            ->get(['XP_Ma', 'XP_Ten', 'XP_CapHanhChinh', 'XP_DienTichKm2']);

        $loaiGiaoDichs = LoaiGiaoDich::layTatCaLoaiGiaoDich();

        return [
            'nganHangs' => $nganHangs,
            'chapNhanTheMap' => $chapNhanTheMap,
            'xaPhuongs' => $xaPhuongs,
            'loaiGiaoDichs' => $loaiGiaoDichs,
            'canThoConfig' => config('gis.cantho_center'),
        ];
    }

    /**
     * UC10: Xuất GeoJSON toàn bộ Phòng giao dịch & Trụ ATM đang hoạt động (gom cụm ATM cùng điểm).
     */
    public function layTatCaDiemTrenBanDo(): array
    {
        return $this->locDiemTheoDieuKien([]);
    }

    /**
     * UC11 (UC11.1, UC11.2, UC11.3): Lọc đa tiêu chí theo Ngân hàng, Loại điểm GD, và Khu vực hành chính Xã/Phường.
     */
    public function locDiemTheoDieuKien(array $boLoc): array
    {
        $nhMas = $boLoc['nhMas'] ?? null; // array | null (UC11.1)
        $loaiDiem = strtoupper((string) ($boLoc['loaiDiem'] ?? 'ALL')); // ALL | PGD | ATM (UC11.2)
        $xpMa = !empty($boLoc['xpMa']) ? (string) $boLoc['xpMa'] : null; // UC11.3
        $capHC = !empty($boLoc['capHC']) ? (string) $boLoc['capHC'] : null; // Phường | Xã (UC11.3)

        $approvedBankIds = NganHang::where('NH_TrangThaiDuyet', 1)
            ->when(is_array($nhMas), fn ($q) => count($nhMas) > 0 ? $q->whereIn('NH_Ma', $nhMas) : $q->whereRaw('1 = 0'))
            ->pluck('NH_Ma')
            ->all();

        $features = [];

        if (in_array($loaiDiem, ['ALL', 'PGD'], true) && count($approvedBankIds) > 0) {
            $dsPGD = PhongGiaoDich::with(['nganHang', 'xaPhuong'])
                ->where('PGD_TrangThai', 1)
                ->whereIn('NH_Ma', $approvedBankIds)
                ->when($xpMa, fn ($q) => $q->where('XP_Ma', $xpMa))
                ->when($capHC, fn ($q) => $q->whereHas('xaPhuong', fn ($sq) => $sq->where('XP_CapHanhChinh', $capHC)))
                ->get();

            foreach ($dsPGD as $pgd) {
                $features[] = $pgd->toGeoJSONFeature();
            }
        }

        if (in_array($loaiDiem, ['ALL', 'ATM'], true) && count($approvedBankIds) > 0) {
            $dsATM = TruATM::with(['nganHang', 'xaPhuong'])
                ->where('ATM_TrangThai', 1)
                ->whereIn('NH_Ma', $approvedBankIds)
                ->when($xpMa, fn ($q) => $q->where('XP_Ma', $xpMa))
                ->when($capHC, fn ($q) => $q->whereHas('xaPhuong', fn ($sq) => $sq->where('XP_CapHanhChinh', $capHC)))
                ->get();

            $atmFeatures = $this->gisService->gomNhomATMCungToaDo($dsATM);
            $features = array_merge($features, $atmFeatures);
        }

        $ranhGioiXaPhuong = null;
        $khungBao = null;
        if ($xpMa) {
            $xp = XaPhuong::find($xpMa);
            if ($xp) {
                $ranhGioiXaPhuong = $xp->toGeoJSON($xp->demSoTruATM());
                $khungBao = $xp->layKhungBaoBBox();
            }
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'tongSoDiemHienThi' => count($features),
                'ranhGioiXaPhuong' => $ranhGioiXaPhuong,
                'bbox' => $khungBao,
            ],
        ];
    }

    /**
     * UC12.1: Tìm kiếm tất cả PGD & Trụ ATM trong bán kính R (km) bằng PostGIS ST_DWithin.
     */
    public function timKiemTheoBanKinh(float $lat, float $lng, float $rKm): array
    {
        return $this->truyVanBanKinhPostGIS($lat, $lng, $rKm, null);
    }

    /**
     * UC12.2: Tìm kiếm PGD & Trụ ATM trong bán kính R (km) và thuộc Ngân hàng chỉ định.
     */
    public function timKiemTheoBanKinhVaNganHang(float $lat, float $lng, float $rKm, string $nhMa): array
    {
        return $this->truyVanBanKinhPostGIS($lat, $lng, $rKm, $nhMa);
    }

    private function truyVanBanKinhPostGIS(float $lat, float $lng, float $rKm, ?string $nhMa): array
    {
        $radiusMeters = max(1.0, $rKm * 1000.0);

        $pgdIds = collect(DB::select('
            SELECT p."PGD_Ma"
            FROM "PHONG_GIAO_DICH" p
            JOIN "NGAN_HANG" nh ON nh."NH_Ma" = p."NH_Ma"
            WHERE p."PGD_TrangThai" = 1
              AND nh."NH_TrangThaiDuyet" = 1
              ' . ($nhMa ? 'AND p."NH_Ma" = :nhMa' : '') . '
              AND ST_DWithin(
                  ST_SetSRID(ST_MakePoint(p."PGD_KinhDo"::double precision, p."PGD_ViDo"::double precision), 4326)::geography,
                  ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography,
                  :rMet
              )
        ', array_filter([
            'lng' => $lng,
            'lat' => $lat,
            'rMet' => $radiusMeters,
            'nhMa' => $nhMa,
        ], fn ($v) => $v !== null)))->pluck('PGD_Ma')->all();

        $atmIds = collect(DB::select('
            SELECT a."ATM_Ma"
            FROM "TRU_ATM" a
            JOIN "NGAN_HANG" nh ON nh."NH_Ma" = a."NH_Ma"
            WHERE a."ATM_TrangThai" = 1
              AND nh."NH_TrangThaiDuyet" = 1
              ' . ($nhMa ? 'AND a."NH_Ma" = :nhMa' : '') . '
              AND ST_DWithin(
                  ST_SetSRID(ST_MakePoint(a."ATM_KinhDo"::double precision, a."ATM_ViDo"::double precision), 4326)::geography,
                  ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography,
                  :rMet
              )
        ', array_filter([
            'lng' => $lng,
            'lat' => $lat,
            'rMet' => $radiusMeters,
            'nhMa' => $nhMa,
        ], fn ($v) => $v !== null)))->pluck('ATM_Ma')->all();

        $ketQua = [];

        if (!empty($pgdIds)) {
            $dsPGD = PhongGiaoDich::with(['nganHang', 'xaPhuong'])->whereIn('PGD_Ma', $pgdIds)->get();
            foreach ($dsPGD as $pgd) {
                $feat = $pgd->toGeoJSONFeature();
                $kc = $pgd->tinhKhoangCachKm($lat, $lng);
                $feat['properties']['khoangCachKm'] = $kc;
                $feat['properties']['khoangCachMet'] = (int) round($kc * 1000);
                $ketQua[] = $feat;
            }
        }

        if (!empty($atmIds)) {
            $dsATM = TruATM::with(['nganHang', 'xaPhuong'])->whereIn('ATM_Ma', $atmIds)->get();
            $clustered = $this->gisService->gomNhomATMCungToaDo($dsATM);
            foreach ($clustered as $feat) {
                $kc = $this->gisService->tinhKhoangCachKm(
                    $lat,
                    $lng,
                    (float) $feat['properties']['viDo'],
                    (float) $feat['properties']['kinhDo']
                );
                $feat['properties']['khoangCachKm'] = $kc;
                $feat['properties']['khoangCachMet'] = (int) round($kc * 1000);
                $ketQua[] = $feat;
            }
        }

        usort($ketQua, fn ($a, $b) => ($a['properties']['khoangCachKm'] ?? 0) <=> ($b['properties']['khoangCachKm'] ?? 0));
        return $ketQua;
    }

    /**
     * UC12.3: Tìm kiếm các Trụ ATM trong bán kính R (km), hỗ trợ thẻ do nhPH phát hành và mức phí <= phiMax.
     * Bao gồm cả Trụ ATM nội mạng (0 VNĐ) và Trụ ATM ngoại mạng liên kết (CNT_TrangThai = 1).
     */
    public function timKiemTheoBanKinhTheVaPhi(
        float $lat,
        float $lng,
        float $rKm,
        string $nhPH,
        string $lgdMa,
        ?float $phiMax = null
    ): array {
        $radiusMeters = max(1.0, $rKm * 1000.0);

        $atmIds = collect(DB::select('
            SELECT a."ATM_Ma"
            FROM "TRU_ATM" a
            JOIN "NGAN_HANG" nh ON nh."NH_Ma" = a."NH_Ma"
            WHERE a."ATM_TrangThai" = 1
              AND nh."NH_TrangThaiDuyet" = 1
              AND ST_DWithin(
                  ST_SetSRID(ST_MakePoint(a."ATM_KinhDo"::double precision, a."ATM_ViDo"::double precision), 4326)::geography,
                  ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography,
                  :rMet
              )
        ', [
            'lng' => $lng,
            'lat' => $lat,
            'rMet' => $radiusMeters,
        ]))->pluck('ATM_Ma')->all();

        if (empty($atmIds)) {
            return [];
        }

        $dsATM = TruATM::with(['nganHang', 'xaPhuong'])->whereIn('ATM_Ma', $atmIds)->get();
        $dsHopLe = [];
        $mucPhiTheoNH = [];

        foreach ($dsATM as $atm) {
            $bp = $atm->kiemTraHoTroTheVaPhi($nhPH, $lgdMa, $phiMax);
            if ($bp !== null) {
                $dsHopLe[] = $atm;
                $mucPhiTheoNH[$atm->NH_Ma] = [
                    'mucPhi' => (float) $bp->BP_MucPhi,
                    'loaiMang' => $atm->NH_Ma === $nhPH ? 'Nội mạng (Miễn phí)' : 'Ngoại mạng liên kết',
                ];
            }
        }

        $clustered = $this->gisService->gomNhomATMCungToaDo($dsHopLe);
        $lgdObj = LoaiGiaoDich::find($lgdMa);

        foreach ($clustered as &$feat) {
            $nhMaCQ = $feat['properties']['nhMa'];
            $kc = $this->gisService->tinhKhoangCachKm(
                $lat,
                $lng,
                (float) $feat['properties']['viDo'],
                (float) $feat['properties']['kinhDo']
            );
            $infoPhi = $mucPhiTheoNH[$nhMaCQ] ?? ['mucPhi' => 0, 'loaiMang' => 'Nội mạng'];
            $feat['properties']['khoangCachKm'] = $kc;
            $feat['properties']['khoangCachMet'] = (int) round($kc * 1000);
            $feat['properties']['mucPhiGiaoDich'] = $infoPhi['mucPhi'];
            $feat['properties']['loaiMangThe'] = $infoPhi['loaiMang'];
            $feat['properties']['lgdMa'] = $lgdMa;
            $feat['properties']['lgdTen'] = optional($lgdObj)->LGD_Ten ?? $lgdMa;
        }
        unset($feat);

        // Nếu không giới hạn phiMax thì ưu tiên mức phí thấp nhất trước, sau đó đến khoảng cách gần nhất (Kịch bản phụ 2a UC12.3)
        usort($clustered, function ($a, $b) use ($phiMax) {
            if ($phiMax === null) {
                $cmpPhi = ($a['properties']['mucPhiGiaoDich'] ?? 0) <=> ($b['properties']['mucPhiGiaoDich'] ?? 0);
                if ($cmpPhi !== 0) {
                    return $cmpPhi;
                }
            }
            return ($a['properties']['khoangCachKm'] ?? 0) <=> ($b['properties']['khoangCachKm'] ?? 0);
        });

        return $clustered;
    }

    public function layChiDuongTiengViet(
        float $tuLat,
        float $tuLng,
        float $denLat,
        float $denLng,
        string $phuongTien = 'xe_may'
    ): array {
        return $this->danDuongService->timLoTrinh($tuLat, $tuLng, $denLat, $denLng, $phuongTien);
    }

    /**
     * UC03: Thống kê biểu đồ cột số lượng Trụ ATM theo đơn vị hành chính Xã/Phường của mỗi ngân hàng.
     */
    public function thongKeBieuDoCotATM(?string $nhMa = null, ?string $capHC = null): array
    {
        $approvedBanks = NganHang::where('NH_TrangThaiDuyet', 1)
            ->when($nhMa, fn ($q) => $q->where('NH_Ma', $nhMa))
            ->orderBy('NH_TenVietTat')
            ->get(['NH_Ma', 'NH_TenVietTat', 'NH_TenDayDu']);

        $xaPhuongs = XaPhuong::when($capHC, fn ($q) => $q->where('XP_CapHanhChinh', $capHC))
            ->orderBy('XP_Ten')
            ->get(['XP_Ma', 'XP_Ten', 'XP_CapHanhChinh', 'XP_DienTichKm2']);

        $rawCounts = DB::select('
            SELECT a."XP_Ma", a."NH_Ma", COUNT(*)::int AS so_luong
            FROM "TRU_ATM" a
            JOIN "NGAN_HANG" nh ON nh."NH_Ma" = a."NH_Ma"
            WHERE a."ATM_TrangThai" = 1
              AND nh."NH_TrangThaiDuyet" = 1
              ' . ($nhMa ? 'AND a."NH_Ma" = :nhMa' : '') . '
            GROUP BY a."XP_Ma", a."NH_Ma"
        ', $nhMa ? ['nhMa' => $nhMa] : []);

        $matrix = [];
        foreach ($rawCounts as $r) {
            $matrix[$r->XP_Ma][$r->NH_Ma] = (int) $r->so_luong;
        }

        $danhSachXaPhuong = [];
        $tongATMTrenDiaBan = 0;

        foreach ($xaPhuongs as $xp) {
            $chiTietNH = [];
            $tongXP = 0;
            foreach ($approvedBanks as $nh) {
                $cnt = $matrix[$xp->XP_Ma][$nh->NH_Ma] ?? 0;
                $chiTietNH[$nh->NH_Ma] = $cnt;
                $tongXP += $cnt;
            }
            $tongATMTrenDiaBan += $tongXP;
            $dienTich = max(0.01, (float) $xp->XP_DienTichKm2);

            $danhSachXaPhuong[] = [
                'xpMa' => $xp->XP_Ma,
                'xpTen' => $xp->XP_Ten,
                'xpCapHanhChinh' => $xp->XP_CapHanhChinh,
                'xpDienTichKm2' => (float) $xp->XP_DienTichKm2,
                'tongSoATM' => $tongXP,
                'matDoATMTrenKm2' => round($tongXP / $dienTich, 3),
                'chiTietTheoNganHang' => $chiTietNH,
            ];
        }

        // Sắp xếp ưu tiên các Xã/Phường có trụ ATM lên đầu trên biểu đồ cột, đồng thời trả đủ cả 103 xã/phường
        usort($danhSachXaPhuong, function ($a, $b) {
            if ($b['tongSoATM'] !== $a['tongSoATM']) {
                return $b['tongSoATM'] <=> $a['tongSoATM'];
            }
            return strcmp($a['xpTen'], $b['xpTen']);
        });

        return [
            'tongSoTruATM' => $tongATMTrenDiaBan,
            'tongSoXaPhuong' => count($danhSachXaPhuong),
            'soXaPhuongCoATM' => count(array_filter($danhSachXaPhuong, fn ($x) => $x['tongSoATM'] > 0)),
            'nganHangs' => $approvedBanks,
            'duLieuXaPhuong' => $danhSachXaPhuong,
        ];
    }

    /**
     * UC03: Tạo GeoJSON Choropleth Map mật độ Trụ ATM theo từng Xã/Phường kèm chi tiết từng Ngân hàng.
     */
    public function taoDuLieuBanDoMatDoChoropleth(?string $nhMa = null, ?string $capHC = null): array
    {
        $thongKe = $this->thongKeBieuDoCotATM($nhMa, $capHC);
        $mapByXP = [];
        foreach ($thongKe['duLieuXaPhuong'] as $item) {
            $mapByXP[$item['xpMa']] = $item;
        }

        $rows = DB::select('
            SELECT "XP_Ma", "XP_Ten", "XP_CapHanhChinh", "XP_DienTichKm2", ST_AsGeoJSON("XP_RanhGioi") AS geojson
            FROM "XA_PHUONG"
            ' . ($capHC ? 'WHERE "XP_CapHanhChinh" = :capHC' : '') . '
            ORDER BY "XP_Ten"
        ', $capHC ? ['capHC' => $capHC] : []);

        $features = [];
        $maxCount = 0;
        $maxDensity = 0.0;

        foreach ($rows as $r) {
            $stat = $mapByXP[$r->XP_Ma] ?? [
                'tongSoATM' => 0,
                'matDoATMTrenKm2' => 0.0,
                'chiTietTheoNganHang' => [],
            ];
            $maxCount = max($maxCount, $stat['tongSoATM']);
            $maxDensity = max($maxDensity, $stat['matDoATMTrenKm2']);

            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'xpMa' => $r->XP_Ma,
                    'xpTen' => $r->XP_Ten,
                    'xpCapHanhChinh' => $r->XP_CapHanhChinh,
                    'xpDienTichKm2' => (float) $r->XP_DienTichKm2,
                    'soLuongATM' => $stat['tongSoATM'],
                    'matDoATMTrenKm2' => $stat['matDoATMTrenKm2'],
                    'chiTietTheoNganHang' => $stat['chiTietTheoNganHang'],
                ],
                'geometry' => json_decode($r->geojson, true),
            ];
        }

        return [
            'type' => 'FeatureCollection',
            'features' => $features,
            'meta' => [
                'maxSoLuongATM' => $maxCount,
                'maxMatDoATMTrenKm2' => $maxDensity,
                'tongSoTruATM' => $thongKe['tongSoTruATM'],
                'nganHangs' => $thongKe['nganHangs'],
            ],
        ];
    }
}
