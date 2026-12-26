<?php

namespace App\Http\Middleware;

use App\Models\NganHang;
use App\Models\TaiKhoan;
use App\Services\DichVuXacThucVaNganHang;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class XacThucPhienWebMiddleware
{
    public function __construct(private DichVuXacThucVaNganHang $authService)
    {
    }

    /**
     * Xác thực phiên đăng nhập Laravel Session cho các route MPA (web.php).
     * Nếu không truyền $roles (hoặc truyền 'OPTIONAL'), middleware chỉ chia sẻ trạng thái phiên
     * cho thanh điều hướng mà không chặn khách hàng chưa đăng nhập.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $isOptional = empty($roles) || (count($roles) === 1 && strtoupper($roles[0]) === 'OPTIONAL');
        $phien = $this->docPhienHopLe($request);

        $request->attributes->set('web_phien', $phien);
        View::share('phienWeb', $phien);

        if ($phien && ($phien['taiKhoan']['vaiTro'] ?? '') === 'ADMIN') {
            View::share('adminPendingCount', NganHang::where('NH_TrangThaiDuyet', 0)->count());
        } else {
            View::share('adminPendingCount', 0);
        }

        if ($isOptional) {
            return $next($request);
        }

        if (!$phien) {
            return redirect()
                ->route('auth.login')
                ->with('warning', 'Vui lòng đăng nhập hệ thống để truy cập khu vực này.');
        }

        $allowed = array_map('strtoupper', $roles);
        $currentRole = strtoupper((string) ($phien['taiKhoan']['vaiTro'] ?? ''));
        $bankStatus = (int) ($phien['nganHang']['trangThaiDuyet'] ?? -1);

        $isAuthorized = false;
        foreach ($allowed as $rule) {
            if ($rule === 'BANK_ACTIVE') {
                if ($currentRole === 'BANK' && $bankStatus === 1) {
                    $isAuthorized = true;
                    break;
                }
            } elseif ($rule === $currentRole) {
                $isAuthorized = true;
                break;
            }
        }

        if (!$isAuthorized) {
            // BANK đã đăng nhập nhưng hồ sơ đang Chờ duyệt (0) hoặc Bị từ chối (2) -> tự chuyển về trang Thông tin Ngân hàng (UC05)
            if ($currentRole === 'BANK' && in_array('BANK_ACTIVE', $allowed, true) && $bankStatus !== 1) {
                $msg = $bankStatus === 2
                    ? 'Hồ sơ Ngân hàng của bạn đang bị từ chối. Vui lòng chỉnh sửa và gửi duyệt lại trước khi sử dụng chức năng quản lý mạng lưới.'
                    : 'Hồ sơ Ngân hàng của bạn đang chờ Quản trị viên phê duyệt. Chức năng quản lý mạng lưới sẽ mở ngay sau khi được duyệt.';
                return redirect()->route('bank.info')->with('warning', $msg);
            }
            abort(403, 'Tài khoản của bạn không có quyền truy cập trang này.');
        }

        return $next($request);
    }

    private function docPhienHopLe(Request $request): ?array
    {
        $token = $request->session()->get('webgis_jwt');
        if (!$token || !is_string($token)) {
            return null;
        }

        try {
            $decoded = $this->authService->giaiMaToken($token);
            $tk = TaiKhoan::with('nganHang.xaPhuong')->find($decoded->tkMa ?? null);
            if (!$tk) {
                $request->session()->forget('webgis_jwt');
                return null;
            }

            if ($tk->TK_VaiTro === 'BANK') {
                if (!$tk->nganHang) {
                    $request->session()->forget('webgis_jwt');
                    return null;
                }
            } elseif ((int) $tk->TK_TrangThai !== 1) {
                $request->session()->forget('webgis_jwt');
                return null;
            }

            return [
                'token' => $token,
                'loaiToken' => 'Bearer',
                'taiKhoan' => [
                    'tkMa' => $tk->TK_Ma,
                    'tenDangNhap' => $tk->TK_TenDangNhap,
                    'hoTen' => $tk->TK_HoTen,
                    'email' => $tk->TK_Email,
                    'soDienThoai' => $tk->TK_SoDienThoai,
                    'vaiTro' => $tk->TK_VaiTro,
                    'trangThai' => (int) $tk->TK_TrangThai,
                ],
                'nganHang' => $tk->nganHang ? $this->authService->formatNganHangInfo($tk->nganHang) : null,
            ];
        } catch (Throwable $e) {
            $request->session()->forget('webgis_jwt');
            return null;
        }
    }
}
