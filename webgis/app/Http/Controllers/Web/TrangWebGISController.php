<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DichVuXacThucVaNganHang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class TrangWebGISController extends Controller
{
    public function __construct(private DichVuXacThucVaNganHang $authService)
    {
    }

    /**
     * Trang Bản đồ WebGIS công khai (UC10, UC11, UC12, UC13, UC14).
     */
    public function banDoCongKhai(): View
    {
        return view('pages.public-map', [
            'pageId' => 'public-map',
            'pageTitle' => 'Cần Thơ BankMap - Tra cứu Ngân hàng, PGD & Trụ ATM TP. Cần Thơ',
        ]);
    }

    /**
     * Trang Đăng nhập hệ thống (UC01).
     */
    public function formDangNhap(Request $request): View|RedirectResponse
    {
        $phien = $request->attributes->get('web_phien');
        if ($phien) {
            return $this->chuyenHuongTheoVaiTro($phien['taiKhoan']['vaiTro'] ?? '');
        }

        return view('pages.login', [
            'pageId' => 'login',
            'pageTitle' => 'Đăng nhập hệ thống - Cần Thơ BankMap',
        ]);
    }

    /**
     * Xử lý đăng nhập MPA (UC01) -> lưu phiên Laravel Session & chuyển trang theo vai trò.
     */
    public function xuLyDangNhap(Request $request): RedirectResponse
    {
        $tenDangNhap = trim((string) $request->input('tenDangNhap', ''));
        $matKhau = (string) $request->input('matKhau', '');

        if ($tenDangNhap === '' || $matKhau === '') {
            return back()
                ->withInput(['tenDangNhap' => $tenDangNhap])
                ->withErrors(['login' => 'Vui lòng nhập đầy đủ Tên đăng nhập và Mật khẩu.']);
        }

        try {
            $ketQua = $this->authService->dangNhap($tenDangNhap, $matKhau);
        } catch (RuntimeException $e) {
            return back()
                ->withInput(['tenDangNhap' => $tenDangNhap])
                ->withErrors(['login' => $e->getMessage()]);
        }

        $request->session()->regenerate();
        $request->session()->put('webgis_jwt', $ketQua['token']);

        $role = $ketQua['taiKhoan']['vaiTro'] ?? '';
        $flashMsg = $role === 'ADMIN'
            ? 'Đăng nhập Quản trị viên hệ thống thành công.'
            : 'Chào mừng đại diện ' . ($ketQua['nganHang']['nhTenVietTat'] ?? '') . '.';

        return $this->chuyenHuongTheoVaiTro($role)->with('success', $flashMsg);
    }

    /**
     * Đăng xuất phiên Laravel Session & quay về trang Bản đồ công khai.
     */
    public function xuLyDangXuat(Request $request): RedirectResponse
    {
        $request->session()->forget('webgis_jwt');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('ban-do.index')
            ->with('success', 'Đã đăng xuất khỏi tài khoản.');
    }

    /**
     * Trang Đăng ký sử dụng & thông tin Ngân hàng kèm bản đồ (UC04 + UC09).
     */
    public function formDangKy(Request $request): View|RedirectResponse
    {
        $phien = $request->attributes->get('web_phien');
        if ($phien) {
            return $this->chuyenHuongTheoVaiTro($phien['taiKhoan']['vaiTro'] ?? '');
        }

        return view('pages.register', [
            'pageId' => 'register',
            'pageTitle' => 'Đăng ký Ngân hàng - Cần Thơ BankMap',
        ]);
    }

    // =========================================================================
    // CỔNG ĐẠI DIỆN NGÂN HÀNG (BANK - UC05, UC06, UC07, UC08, UC03)
    // =========================================================================

    public function bankPgd(): View
    {
        return view('pages.bank.pgd', [
            'pageId' => 'bank-pgd',
            'pageTitle' => 'Quản lý Phòng giao dịch - Cần Thơ BankMap',
        ]);
    }

    public function bankAtm(): View
    {
        return view('pages.bank.atm', [
            'pageId' => 'bank-atm',
            'pageTitle' => 'Quản lý Trụ ATM - Cần Thơ BankMap',
        ]);
    }

    public function bankFees(): View
    {
        return view('pages.bank.fees', [
            'pageId' => 'bank-fees',
            'pageTitle' => 'Thẻ chấp nhận & Biểu phí - Cần Thơ BankMap',
        ]);
    }

    public function bankInfo(): View
    {
        return view('pages.bank.info', [
            'pageId' => 'bank-info',
            'pageTitle' => 'Thông tin Ngân hàng - Cần Thơ BankMap',
        ]);
    }

    public function bankStats(): View
    {
        return view('pages.bank.stats', [
            'pageId' => 'bank-stats',
            'pageTitle' => 'Thống kê & Bản đồ mật độ Ngân hàng - Cần Thơ BankMap',
        ]);
    }

    // =========================================================================
    // CỔNG QUẢN TRỊ VIÊN HỆ THỐNG (ADMIN - UC02, UC03)
    // =========================================================================

    public function adminApproval(): View
    {
        return view('pages.admin.approval', [
            'pageId' => 'admin-approval',
            'pageTitle' => 'Phê duyệt Ngân hàng - Quản trị Cần Thơ BankMap',
        ]);
    }

    public function adminStats(): View
    {
        return view('pages.admin.stats', [
            'pageId' => 'admin-stats',
            'pageTitle' => 'Thống kê & Bản đồ mật độ toàn TP. Cần Thơ - Quản trị',
        ]);
    }

    private function chuyenHuongTheoVaiTro(string $role): RedirectResponse
    {
        if (strtoupper($role) === 'ADMIN') {
            return redirect()->route('admin.approval');
        }
        return redirect()->route('bank.pgd');
    }
}
