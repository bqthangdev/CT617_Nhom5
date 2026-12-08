<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DichVuQuanLyMangLuoiPGDVaATM;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class QuanLyDiemGiaoDichController extends Controller
{
    private DichVuQuanLyMangLuoiPGDVaATM $quanLyService;

    public function __construct(DichVuQuanLyMangLuoiPGDVaATM $quanLyService)
    {
        $this->quanLyService = $quanLyService;
    }

    private function layNhMaHienTai(Request $request): string
    {
        return (string) $request->attributes->get('auth_nh_ma');
    }

    // =========================================================================
    // UC06 (UC06.1 - UC06.3): Quản lý Phòng giao dịch
    // =========================================================================
    public function getDanhSachPGD(Request $request): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $ds = $this->quanLyService->layDanhSachPGD($nhMa, true)
            ->map(fn ($p) => $p->toGeoJSONFeature()['properties'])
            ->values();

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $ds,
        ]);
    }

    public function postThemPGD(Request $request): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $validated = $request->validate([
            'pgdTen' => ['required', 'string', 'max:150'],
            'soNha' => ['nullable', 'string', 'max:50'],
            'tenDuong' => ['nullable', 'string', 'max:120'],
            'soDienThoai' => ['required', 'regex:/^[0-9]{9,15}$/'],
            'viDo' => ['required', 'numeric', 'between:9.2,10.4'],
            'kinhDo' => ['required', 'numeric', 'between:105.2,106.35'],
        ], [
            'pgdTen.required' => 'Vui lòng nhập Tên phòng giao dịch.',
            'soDienThoai.regex' => 'Số điện thoại PGD phải gồm 9-15 chữ số.',
            'viDo.required' => 'Vui lòng chấm chọn vị trí Phòng giao dịch trên bản đồ.',
        ]);

        try {
            $pgd = $this->quanLyService->themMoiPGD($nhMa, $validated);
            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Thêm mới Phòng giao dịch thành công.',
                'duLieu' => $pgd->toGeoJSONFeature(),
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['thanhCong' => false, 'thongBao' => $e->getMessage()], 422);
        }
    }

    public function putCapNhatPGD(Request $request, string $pgdMa): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $payload = $request->all();
        if (isset($payload['soDienThoai']) && $payload['soDienThoai'] !== '') {
            $cleanPhone = preg_replace('/\s+/', '', (string) $payload['soDienThoai']);
            if (!preg_match('/^[0-9]{9,15}$/', $cleanPhone)) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Số điện thoại PGD phải gồm 9-15 chữ số.',
                ], 422);
            }
            $payload['soDienThoai'] = $cleanPhone;
        }

        try {
            $pgd = $this->quanLyService->capNhatPGD($pgdMa, $nhMa, $payload);
            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Cập nhật Phòng giao dịch thành công.',
                'duLieu' => $pgd->toGeoJSONFeature(),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['thanhCong' => false, 'thongBao' => $e->getMessage()], 422);
        }
    }

    public function deleteXoaPGD(Request $request, string $pgdMa): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $this->quanLyService->xoaPGD($pgdMa, $nhMa);

        return response()->json([
            'thanhCong' => true,
            'thongBao' => 'Đã thực hiện xóa mềm Phòng giao dịch (PGD_TrangThai = 0) và gỡ khỏi bản đồ hiển thị.',
        ]);
    }

    // =========================================================================
    // UC07 (UC07.1 - UC07.3): Quản lý Trụ ATM
    // =========================================================================
    public function getDanhSachATM(Request $request): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $ds = $this->quanLyService->layDanhSachATM($nhMa, true)
            ->map(fn ($a) => $a->toGeoJSONFeature()['properties'])
            ->values();

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $ds,
        ]);
    }

    public function postThemATM(Request $request): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $lapLai = (bool) $request->boolean('lapLaiViTri', false);

        $rules = [
            'atmSoHieu' => ['required', 'string', 'max:30'],
            'atmMoTaViTri' => ['nullable', 'string', 'max:200'],
        ];
        if ($lapLai) {
            $rules['atmMaMau'] = ['required', 'string'];
        } else {
            $rules['soNha'] = ['nullable', 'string', 'max:50'];
            $rules['tenDuong'] = ['nullable', 'string', 'max:120'];
            $rules['viDo'] = ['required', 'numeric', 'between:9.2,10.4'];
            $rules['kinhDo'] = ['required', 'numeric', 'between:105.2,106.35'];
        }

        $validated = $request->validate($rules, [
            'atmSoHieu.required' => 'Vui lòng nhập Số hiệu trụ ATM.',
            'viDo.required' => 'Vui lòng chọn tọa độ đặt Trụ ATM trên bản đồ.',
        ]);

        try {
            $atm = $this->quanLyService->themMoiTruATM($nhMa, array_merge($request->all(), $validated), $lapLai);
            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Thêm mới Trụ ATM thành công.',
                'duLieu' => $atm->toGeoJSONFeature(),
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['thanhCong' => false, 'thongBao' => $e->getMessage()], 422);
        }
    }

    public function putCapNhatATM(Request $request, string $atmMa): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        try {
            $atm = $this->quanLyService->capNhatTruATM($atmMa, $nhMa, $request->all());
            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Cập nhật Trụ ATM thành công.',
                'duLieu' => $atm->toGeoJSONFeature(),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['thanhCong' => false, 'thongBao' => $e->getMessage()], 422);
        }
    }

    public function deleteXoaATM(Request $request, string $atmMa): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $this->quanLyService->xoaTruATM($atmMa, $nhMa);

        return response()->json([
            'thanhCong' => true,
            'thongBao' => 'Đã thực hiện xóa mềm Trụ ATM (ATM_TrangThai = 0) thành công.',
        ]);
    }

    // =========================================================================
    // UC08 (UC08.1 - UC08.3): Quản lý Thẻ chấp nhận & Biểu phí ngoại mạng
    // =========================================================================
    public function getBangChapNhanVaBieuPhi(Request $request): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        return response()->json([
            'thanhCong' => true,
            'duLieu' => $this->quanLyService->layBangChapNhanVaBieuPhi($nhMa),
        ]);
    }

    public function postThemTheVaMucPhi(Request $request): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $validated = $request->validate([
            'nhMaPhatHanh' => ['required', 'string'],
            'dsPhi' => ['required', 'array', 'min:1'],
            'ghiChu' => ['nullable', 'string', 'max:200'],
        ], [
            'nhMaPhatHanh.required' => 'Vui lòng chọn Ngân hàng phát hành thẻ.',
            'dsPhi.required' => 'Vui lòng nhập mức phí cho các loại giao dịch.',
        ]);

        try {
            $cnt = $this->quanLyService->themTheChapNhanVaMucPhi(
                $nhMa,
                $validated['nhMaPhatHanh'],
                $validated['dsPhi'],
                $validated['ghiChu'] ?? null
            );

            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Thêm thẻ ATM chấp nhận và biểu phí giao dịch thành công.',
                'duLieu' => ['cntMa' => $cnt->CNT_Ma],
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json(['thanhCong' => false, 'thongBao' => $e->getMessage()], 422);
        }
    }

    public function putCapNhatMucPhi(Request $request, int $cntMa): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);

        // Hỗ trợ cập nhật cả bảng phí của 1 liên kết hoặc 1 loại giao dịch cụ thể
        try {
            if ($request->has('dsPhi') && is_array($request->input('dsPhi'))) {
                foreach ($request->input('dsPhi') as $lgdMa => $phiMoi) {
                    $this->quanLyService->capNhatMucPhiGiaoDich($cntMa, $nhMa, (string) $lgdMa, (float) $phiMoi);
                }
            } else {
                $validated = $request->validate([
                    'lgdMa' => ['required', 'string'],
                    'phiMoi' => ['required', 'numeric', 'min:0'],
                ], [
                    'phiMoi.min' => 'Mức phí giao dịch phải là số không âm (VNĐ >= 0).',
                ]);
                $this->quanLyService->capNhatMucPhiGiaoDich(
                    $cntMa,
                    $nhMa,
                    $validated['lgdMa'],
                    (float) $validated['phiMoi']
                );
            }

            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Cập nhật mức phí giao dịch ngoại mạng thành công.',
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['thanhCong' => false, 'thongBao' => $e->getMessage()], 422);
        }
    }

    public function deleteTheChapNhan(Request $request, int $cntMa): JsonResponse
    {
        $nhMa = $this->layNhMaHienTai($request);
        $this->quanLyService->xoaTheChapNhan($cntMa, $nhMa);

        return response()->json([
            'thanhCong' => true,
            'thongBao' => 'Đã thực hiện xóa mềm thẻ chấp nhận (CNT_TrangThai = 0) thành công.',
        ]);
    }
}
