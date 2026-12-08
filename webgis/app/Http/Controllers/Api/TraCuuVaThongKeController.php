<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DichVuTraCuuBanDoVaThongKe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TraCuuVaThongKeController extends Controller
{
    private DichVuTraCuuBanDoVaThongKe $traCuuService;

    public function __construct(DichVuTraCuuBanDoVaThongKe $traCuuService)
    {
        $this->traCuuService = $traCuuService;
    }

    public function getDanhMucKhoiTao(): JsonResponse
    {
        return response()->json([
            'thanhCong' => true,
            'duLieu' => $this->traCuuService->layDanhMucKhoiTao(),
        ]);
    }

    /**
     * UC10: Hiển thị toàn bộ Phòng giao dịch & Trụ ATM trên bản đồ
     */
    public function getTatCaDiemBanDo(): JsonResponse
    {
        return response()->json([
            'thanhCong' => true,
            'duLieu' => $this->traCuuService->layTatCaDiemTrenBanDo(),
        ]);
    }

    /**
     * UC11 (UC11.1, UC11.2, UC11.3): Lọc PGD, Trụ ATM theo Ngân hàng, Loại điểm GD, và Khu vực hành chính Xã/Phường
     */
    public function getLocDiemBanDo(Request $request): JsonResponse
    {
        $nhMas = null;
        if ($request->has('nhMas')) {
            $raw = $request->query('nhMas');
            if (is_array($raw)) {
                $nhMas = array_values(array_filter($raw, fn ($x) => $x !== ''));
            } elseif (is_string($raw)) {
                $nhMas = $raw === '__NONE__' ? [] : array_values(array_filter(explode(',', $raw), fn ($x) => $x !== ''));
            }
        }

        $boLoc = [
            'nhMas' => $nhMas,
            'loaiDiem' => $request->query('loaiDiem', 'ALL'),
            'xpMa' => $request->query('xpMa'),
            'capHC' => $request->query('capHC'),
        ];

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $this->traCuuService->locDiemTheoDieuKien($boLoc),
        ]);
    }

    /**
     * UC12.1: Tìm kiếm PGD, Trụ ATM theo phạm vi bán kính từ vị trí hiện tại
     */
    public function getTimKiemBanKinh(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'rKm' => ['required', 'numeric', 'gt:0', 'max:100'],
        ], [
            'rKm.gt' => 'Vui lòng nhập bán kính tìm kiếm lớn hơn 0.',
        ]);

        $ds = $this->traCuuService->timKiemTheoBanKinh(
            (float) $validated['lat'],
            (float) $validated['lng'],
            (float) $validated['rKm']
        );

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $ds,
            'tongSoKetQua' => count($ds),
        ]);
    }

    /**
     * UC12.2: Tìm kiếm PGD, Trụ ATM theo phạm vi bán kính và thuộc Ngân hàng chỉ định
     */
    public function getTimKiemBanKinhNH(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'rKm' => ['required', 'numeric', 'gt:0', 'max:100'],
            'nhMa' => ['required', 'string'],
        ], [
            'nhMa.required' => 'Vui lòng chọn một Ngân hàng cần tìm.',
            'rKm.gt' => 'Vui lòng nhập bán kính tìm kiếm lớn hơn 0.',
        ]);

        $ds = $this->traCuuService->timKiemTheoBanKinhVaNganHang(
            (float) $validated['lat'],
            (float) $validated['lng'],
            (float) $validated['rKm'],
            $validated['nhMa']
        );

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $ds,
            'tongSoKetQua' => count($ds),
        ]);
    }

    /**
     * UC12.3: Tìm kiếm các Trụ ATM theo phạm vi bán kính, Thẻ ATM hỗ trợ & Mức phí
     */
    public function getTimKiemTheVaPhi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
            'rKm' => ['required', 'numeric', 'gt:0', 'max:100'],
            'nhPH' => ['required', 'string'],
            'lgd' => ['required', 'string'],
            'phiMax' => ['nullable', 'numeric', 'min:0'],
        ], [
            'nhPH.required' => 'Vui lòng chọn Ngân hàng phát hành thẻ ATM đang sử dụng.',
            'lgd.required' => 'Vui lòng chọn Loại giao dịch.',
            'phiMax.min' => 'Mức phí tối đa không được nhỏ hơn 0.',
        ]);

        $phiMax = ($request->filled('phiMax') && $validated['phiMax'] !== null)
            ? (float) $validated['phiMax']
            : null;

        $ds = $this->traCuuService->timKiemTheoBanKinhTheVaPhi(
            (float) $validated['lat'],
            (float) $validated['lng'],
            (float) $validated['rKm'],
            $validated['nhPH'],
            $validated['lgd'],
            $phiMax
        );

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $ds,
            'tongSoKetQua' => count($ds),
        ]);
    }

    /**
     * UC14: Hiển thị đường đi & Mô tả chỉ đường bằng tiếng Việt
     */
    public function getChiDuongTiengViet(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tuLat' => ['required', 'numeric'],
            'tuLng' => ['required', 'numeric'],
            'denLat' => ['required', 'numeric'],
            'denLng' => ['required', 'numeric'],
            'phuongTien' => ['nullable', 'string', 'in:xe_may,o_to,di_bo'],
        ]);

        $phuongTien = (string) ($validated['phuongTien'] ?? 'xe_may');

        $loTrinh = $this->traCuuService->layChiDuongTiengViet(
            (float) $validated['tuLat'],
            (float) $validated['tuLng'],
            (float) $validated['denLat'],
            (float) $validated['denLng'],
            $phuongTien
        );

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $loTrinh,
        ]);
    }

    /**
     * UC03: Thống kê biểu đồ cột số lượng Trụ ATM theo Xã/Phường (ADMIN xem toàn bộ hoặc lọc; BANK chỉ xem của chính ngân hàng mình)
     */
    public function getThongKeBieuDoCotATM(Request $request): JsonResponse
    {
        $resolved = $this->resolveNhMaThongKe($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        $capHC = $request->filled('capHC') ? (string) $request->query('capHC') : null;

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $this->traCuuService->thongKeBieuDoCotATM($resolved, $capHC),
        ]);
    }

    /**
     * UC03: Xuất dữ liệu bản đồ mật độ Choropleth Map + Legend (ADMIN xem toàn bộ hoặc lọc; BANK chỉ xem của chính ngân hàng mình)
     */
    public function getBanDoMatDoChoropleth(Request $request): JsonResponse
    {
        $resolved = $this->resolveNhMaThongKe($request);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }
        $capHC = $request->filled('capHC') ? (string) $request->query('capHC') : null;

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $this->traCuuService->taoDuLieuBanDoMatDoChoropleth($resolved, $capHC),
        ]);
    }

    private function resolveNhMaThongKe(Request $request): string|JsonResponse|null
    {
        $tk = $request->attributes->get('auth_tk');
        $requestedNhMa = $request->filled('nhMa') ? trim((string) $request->query('nhMa')) : null;

        if ($tk && strtoupper((string) $tk->TK_VaiTro) === 'BANK') {
            $authNhMa = (string) $request->attributes->get('auth_nh_ma');
            if ($requestedNhMa !== null && strtoupper($requestedNhMa) !== strtoupper($authNhMa)) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Tài khoản Ngân hàng chỉ được xem thống kê cho chính ngân hàng mình.',
                ], 403);
            }
            return $authNhMa;
        }

        return $requestedNhMa;
    }
}
