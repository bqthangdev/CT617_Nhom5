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
            if (!$tk) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Phiên đăng nhập không hợp lệ hoặc tài khoản không tồn tại.',
                ], 401);
            }

            $role = strtoupper((string) $tk->TK_VaiTro);
            $bankStatus = (int) optional($tk->nganHang)->NH_TrangThaiDuyet;

            if ($role !== 'BANK' && (int) $tk->TK_TrangThai !== 1) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Phiên đăng nhập không hợp lệ hoặc tài khoản đã ngừng hoạt động.',
                ], 401);
            }
            if ($role === 'BANK' && !$tk->nganHang) {
                return response()->json([
                    'thanhCong' => false,
                    'thongBao' => 'Tài khoản Đại diện Ngân hàng chưa gắn với hồ sơ Ngân hàng hợp lệ.',
                ], 403);
            }

            if (!empty($roles)) {
                $allowed = array_map('strtoupper', $roles);
                $matched = false;
                $needsActiveBank = false;

                foreach ($allowed as $rule) {
                    if ($rule === 'BANK_ACTIVE') {
                        if ($role === 'BANK') {
                            if ($bankStatus === 1) {
                                $matched = true;
                                break;
                            }
                            $needsActiveBank = true;
                        }
                    } elseif ($rule === $role) {
                        $matched = true;
                        break;
                    }
                }

                if (!$matched) {
                    return response()->json([
                        'thanhCong' => false,
                        'thongBao' => $needsActiveBank
                            ? 'Hồ sơ Ngân hàng chưa được phê duyệt hoạt động. Vui lòng hoàn thiện hồ sơ tại trang Thông tin Ngân hàng.'
                            : 'Tài khoản của bạn không có quyền truy cập chức năng này.',
                    ], 403);
                }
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
