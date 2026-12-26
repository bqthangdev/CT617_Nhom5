<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TaiKhoan;
use App\Services\DichVuPhanTichKhongGianGIS;
use App\Services\DichVuXacThucVaNganHang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class AuthVaNganHangController extends Controller
{
    private DichVuXacThucVaNganHang $authVaNHService;
    private DichVuPhanTichKhongGianGIS $gisService;

    public function __construct(
        DichVuXacThucVaNganHang $authVaNHService,
        DichVuPhanTichKhongGianGIS $gisService
    ) {
        $this->authVaNHService = $authVaNHService;
        $this->gisService = $gisService;
    }

    /**
     * UC01: Đăng nhập hệ thống (ADMIN & BANK)
     */
    public function postDangNhap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tenDangNhap' => ['required', 'string'],
            'matKhau' => ['required', 'string'],
        ], [
            'tenDangNhap.required' => 'Vui lòng nhập Tên đăng nhập.',
            'matKhau.required' => 'Vui lòng nhập Mật khẩu.',
        ]);

        try {
            $data = $this->authVaNHService->dangNhap($validated['tenDangNhap'], $validated['matKhau']);
            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Đăng nhập hệ thống thành công.',
                'duLieu' => $data,
            ]);
        } catch (RuntimeException $e) {
            $code = in_array($e->getCode(), [401, 403], true) ? $e->getCode() : 401;
            return response()->json([
                'thanhCong' => false,
                'thongBao' => $e->getMessage(),
            ], $code);
        }
    }

    public function getThongTinPhien(Request $request): JsonResponse
    {
        /** @var TaiKhoan $tk */
        $tk = $request->attributes->get('auth_tk');
        $tk->load('nganHang.xaPhuong');

        return response()->json([
            'thanhCong' => true,
            'duLieu' => [
                'taiKhoan' => [
                    'tkMa' => $tk->TK_Ma,
                    'tenDangNhap' => $tk->TK_TenDangNhap,
                    'hoTen' => $tk->TK_HoTen,
                    'email' => $tk->TK_Email,
                    'soDienThoai' => $tk->TK_SoDienThoai,
                    'vaiTro' => $tk->TK_VaiTro,
                ],
                'nganHang' => $tk->nganHang ? $this->authVaNHService->formatNganHangInfo($tk->nganHang) : null,
            ],
        ]);
    }

    /**
     * UC04: Đăng ký sử dụng và thông tin Ngân hàng kèm bộ Icon PGD / Icon ATM riêng
     */
    public function postDangKyNganHang(Request $request): JsonResponse
    {
        $payload = $request->all();
        if (isset($payload['nh']) && is_string($payload['nh'])) {
            $decoded = json_decode($payload['nh'], true);
            if (is_array($decoded)) {
                $payload = array_merge($payload, $decoded);
            }
        }

        if (isset($payload['soDienThoai']) && $payload['soDienThoai'] !== '') {
            $cleanPhone = preg_replace('/\s+/', '', (string) $payload['soDienThoai']);
            if (!preg_match('/^[0-9]{9,15}$/', $cleanPhone)) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Số điện thoại liên hệ chỉ gồm 9-15 chữ số.',
                ], 422);
            }
            $payload['soDienThoai'] = $cleanPhone;
        }

        $validator = validator($payload, [
            'nhMa' => ['nullable', 'string', 'max:20', 'alpha_num'],
            'nhTenVietTat' => ['required', 'string', 'max:30'],
            'nhTenDayDu' => ['required', 'string', 'max:150'],
            'soNha' => ['nullable', 'string', 'max:50'],
            'tenDuong' => ['nullable', 'string', 'max:120'],
            'soDienThoai' => ['required', 'regex:/^[0-9]{9,15}$/'],
            'viDo' => ['required', 'numeric', 'between:9.2,10.4'],
            'kinhDo' => ['required', 'numeric', 'between:105.2,106.35'],
            'tenDangNhap' => ['required', 'string', 'min:3', 'max:50'],
            'matKhau' => ['required', 'string', 'min:6'],
            'hoTenDaiDien' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
        ], [
            'nhTenVietTat.required' => 'Vui lòng nhập Tên viết tắt Ngân hàng.',
            'nhTenDayDu.required' => 'Vui lòng nhập Tên đầy đủ Ngân hàng.',
            'soDienThoai.regex' => 'Số điện thoại liên hệ chỉ gồm 9-15 chữ số.',
            'viDo.required' => 'Vui lòng chấm chọn vị trí trụ sở chính trên bản đồ.',
            'tenDangNhap.required' => 'Vui lòng nhập Tên đăng nhập đại diện.',
            'matKhau.min' => 'Mật khẩu tối thiểu 6 ký tự.',
            'email.email' => 'Địa chỉ email không đúng định dạng.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'thanhCong' => false,
                'thongBao' => $validator->errors()->first(),
                'loiChiTiet' => $validator->errors(),
            ], 422);
        }

        try {
            $nh = $this->authVaNHService->dangKyNganHangMoi(
                $payload,
                $request->file('iconPGD'),
                $request->file('iconATM')
            );

            return response()->json([
                'thanhCong' => true,
                'thongBao' => 'Đăng ký hồ sơ Ngân hàng thành công! Hồ sơ đang chờ Quản trị viên phê duyệt — quý vị có thể đăng nhập để theo dõi tiến độ hoặc bổ sung thông tin.',
                'duLieu' => $this->authVaNHService->formatNganHangInfo($nh),
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'thanhCong' => false,
                'thongBao' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * UC02: Xem danh sách hồ sơ Ngân hàng (chờ duyệt / tất cả) - Dành cho ADMIN
     */
    public function getHoSoChoDuyet(Request $request): JsonResponse
    {
        $trangThai = $request->has('trangThai') && $request->query('trangThai') !== ''
            ? (int) $request->query('trangThai')
            : null;

        $ds = $this->authVaNHService->layDanhSachHoSoChoDuyet($trangThai)
            ->map(fn ($nh) => $this->authVaNHService->formatNganHangInfo($nh))
            ->values();

        return response()->json([
            'thanhCong' => true,
            'duLieu' => $ds,
        ]);
    }

    /**
     * UC02: Phê duyệt hoặc Từ chối hồ sơ đăng ký Ngân hàng (lưu NH_LyDoTuChoi)
     */
    public function putPheDuyetHoSo(Request $request, string $nhMa): JsonResponse
    {
        $validated = $request->validate([
            'chapThuan' => ['required', 'boolean'],
            'lyDo' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var TaiKhoan $admin */
        $admin = $request->attributes->get('auth_tk');

        if ($validated['chapThuan']) {
            $this->authVaNHService->pheDuyetHoSoNganHang($nhMa, (int) $admin->TK_Ma);
            return response()->json([
                'thanhCong' => true,
                'thongBao' => "Đã phê duyệt kích hoạt Ngân hàng {$nhMa} và tài khoản đại diện thành công.",
            ]);
        }

        $lyDo = trim((string) ($validated['lyDo'] ?? ''));
        if ($lyDo === '') {
            return response()->json([
                'thanhCong' => false,
                'thongBao' => 'Vui lòng nhập lý do từ chối phê duyệt hồ sơ Ngân hàng.',
            ], 422);
        }

        $this->authVaNHService->tuChoiHoSoNganHang($nhMa, $lyDo);
        return response()->json([
            'thanhCong' => true,
            'thongBao' => "Đã từ chối hồ sơ Ngân hàng {$nhMa} và lưu lý do từ chối vào Cơ sở dữ liệu.",
        ]);
    }

    /**
     * UC05: Cập nhật thông tin Ngân hàng & bộ Icon riêng - Dành cho BANK (chỉ sửa chính ngân hàng mình)
     */
    public function putCapNhatNganHang(Request $request, string $nhMa): JsonResponse
    {
        $authNhMa = (string) $request->attributes->get('auth_nh_ma');
        if ($authNhMa !== $nhMa) {
            return response()->json([
                'thanhCong' => false,
                'thongBao' => 'Bạn chỉ được phép cập nhật thông tin của chính Ngân hàng mình quản lý.',
            ], 403);
        }

        $payload = $request->all();
        if (isset($payload['nh']) && is_string($payload['nh'])) {
            $decoded = json_decode($payload['nh'], true);
            if (is_array($decoded)) {
                $payload = array_merge($payload, $decoded);
            }
        }

        if (isset($payload['soDienThoai']) && $payload['soDienThoai'] !== '') {
            $cleanPhone = preg_replace('/\s+/', '', (string) $payload['soDienThoai']);
            if (!preg_match('/^[0-9]{9,15}$/', $cleanPhone)) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Số điện thoại liên hệ chỉ gồm 9-15 chữ số.',
                ], 422);
            }
            $payload['soDienThoai'] = $cleanPhone;
        }

        try {
            /** @var TaiKhoan $authTk */
            $authTk = $request->attributes->get('auth_tk');
            $truocKhiSua = (int) optional($authTk->nganHang)->NH_TrangThaiDuyet;

            $updated = $this->authVaNHService->capNhatThongTinNganHang(
                $nhMa,
                $payload,
                $request->file('iconPGD'),
                $request->file('iconATM')
            );

            $daGuiDuyetLai = ($truocKhiSua === 2 && (int) $updated->NH_TrangThaiDuyet === 0);
            $thongBao = $daGuiDuyetLai
                ? 'Đã cập nhật thông tin và gửi duyệt lại hồ sơ Ngân hàng thành công!'
                : ((int) $updated->NH_TrangThaiDuyet === 0
                    ? 'Đã cập nhật bổ sung hồ sơ Ngân hàng đang chờ phê duyệt.'
                    : 'Cập nhật thông tin Ngân hàng và đồng bộ biểu tượng thành công.');

            return response()->json([
                'thanhCong' => true,
                'thongBao' => $thongBao,
                'daGuiDuyetLai' => $daGuiDuyetLai,
                'duLieu' => $this->authVaNHService->formatNganHangInfo($updated),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'thanhCong' => false,
                'thongBao' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * UC09: Tự động xác định Địa chỉ hành chính (Tên đường + Xã/Phường) từ tọa độ chọn trên bản đồ
     */
    public function getAutoFillDiaChi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'viDo' => ['required', 'numeric'],
            'kinhDo' => ['required', 'numeric'],
        ]);

        $ketQua = $this->gisService->autoFillDiaChiTuViTri(
            (float) $validated['viDo'],
            (float) $validated['kinhDo']
        );

        return response()->json([
            'thanhCong' => $ketQua['trongDiaBanCanTho'],
            'thongBao' => $ketQua['thongBao'] ?? 'Đã tự động xác định địa chỉ hành chính từ tọa độ.',
            'duLieu' => $ketQua,
        ], $ketQua['trongDiaBanCanTho'] ? 200 : 422);
    }

    /**
     * Đồng bộ 2 chiều (Form địa chỉ -> Tọa độ Pointer trên bản đồ):
     * Tìm tọa độ từ Số nhà, Tên đường, Phường/Xã trong địa bàn TP. Cần Thơ.
     */
    public function getTimToaDoTuDiaChi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'soNha' => ['nullable', 'string', 'max:50'],
            'tenDuong' => ['nullable', 'string', 'max:120'],
            'xpMa' => ['nullable', 'string', 'max:15'],
        ]);

        $ketQua = $this->gisService->timToaDoTuDiaChi(
            $validated['soNha'] ?? null,
            $validated['tenDuong'] ?? null,
            $validated['xpMa'] ?? null
        );

        return response()->json([
            'thanhCong' => (bool) ($ketQua['timThay'] ?? false),
            'thongBao' => $ketQua['thongBao'] ?? 'Đã tìm thấy tọa độ từ địa chỉ.',
            'duLieu' => $ketQua,
        ], !empty($ketQua['timThay']) ? 200 : 404);
    }
}
