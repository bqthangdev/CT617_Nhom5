<?php

namespace App\Http\Middleware;

use App\Models\TaiKhoan;
use App\Services\DichVuXacThucVaNganHang;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class XacThucJwtMiddleware
{
    public function __construct(private DichVuXacThucVaNganHang $authService)
    {
    }

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $bearer = $request->bearerToken();
        if (!$bearer) {
            return response()->json([
                'thanhCong' => false,
                'thongBao' => 'Vui lòng đăng nhập hệ thống để thực hiện chức năng này (UC01).',
            ], 401);
        }

        try {
            $decoded = $this->authService->giaiMaToken($bearer);
            $tk = TaiKhoan::with('nganHang')->find($decoded->tkMa ?? null);
            if (!$tk || (int) $tk->TK_TrangThai !== 1) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Phiên đăng nhập không hợp lệ hoặc tài khoản đã ngừng hoạt động.',
                ], 401);
            }

            if (!empty($roles)) {
                $allowed = array_map('strtoupper', $roles);
                if (!in_array(strtoupper($tk->TK_VaiTro), $allowed, true)) {
                    return response()->json([
                        'thanhCong' => false,
                        'thongBao' => 'Tài khoản của bạn không có quyền truy cập chức năng này.',
                    ], 403);
                }
            }

            if ($tk->TK_VaiTro === 'BANK' && (!$tk->nganHang || (int) $tk->nganHang->NH_TrangThaiDuyet !== 1)) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Hồ sơ Ngân hàng chưa được phê duyệt hoạt động.',
                ], 403);
            }

            $request->attributes->set('auth_tk', $tk);
            $request->attributes->set('auth_nh_ma', optional($tk->nganHang)->NH_Ma);
        } catch (Throwable $e) {
            return response()->json([
                'thanhCong' => false,
                'thongBao' => 'Phiên đăng nhập hết hạn hoặc mã xác thực không hợp lệ.',
            ], 401);
        }

        return $next($request);
    }
}
