<?php

use App\Http\Controllers\Web\TrangWebGISController;
use Illuminate\Support\Facades\Route;

// ---------------- Trang công khai (USER không cần đăng nhập) ----------------
Route::middleware('web.auth:OPTIONAL')->group(function () {
    Route::get('/', [TrangWebGISController::class, 'banDoCongKhai'])->name('ban-do.index');
    Route::get('/dang-nhap', [TrangWebGISController::class, 'formDangNhap'])->name('auth.login');
    Route::post('/dang-nhap', [TrangWebGISController::class, 'xuLyDangNhap'])->name('auth.login.submit');
    Route::post('/dang-xuat', [TrangWebGISController::class, 'xuLyDangXuat'])->name('auth.logout');
    Route::get('/dang-ky', [TrangWebGISController::class, 'formDangKy'])->name('auth.register');
});

// ---------------- Cổng Đại diện Ngân hàng (BANK - UC05 cho mọi trạng thái 0/1/2) ----------------
Route::middleware('web.auth:BANK')->prefix('ngan-hang')->name('bank.')->group(function () {
    Route::get('/', function (\Illuminate\Http\Request $request) {
        $phien = $request->attributes->get('web_phien');
        $duyet = (int) ($phien['nganHang']['trangThaiDuyet'] ?? 0);
        return $duyet === 1 ? redirect()->route('bank.pgd') : redirect()->route('bank.info');
    })->name('home');
    Route::get('/thong-tin', [TrangWebGISController::class, 'bankInfo'])->name('info');
});

// ---------------- Chức năng vận hành mạng lưới (BANK đã được phê duyệt hoạt động - UC03, UC06..UC08) ----------------
Route::middleware('web.auth:BANK_ACTIVE')->prefix('ngan-hang')->name('bank.')->group(function () {
    Route::get('/phong-giao-dich', [TrangWebGISController::class, 'bankPgd'])->name('pgd');
    Route::get('/tru-atm', [TrangWebGISController::class, 'bankAtm'])->name('atm');
    Route::get('/the-va-bieu-phi', [TrangWebGISController::class, 'bankFees'])->name('fees');
    Route::get('/thong-ke', [TrangWebGISController::class, 'bankStats'])->name('stats');
});

// ---------------- Cổng Quản trị viên hệ thống (ADMIN - UC02, UC03) ----------------
Route::middleware('web.auth:ADMIN')->prefix('quan-tri')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.approval'))->name('home');
    Route::get('/phe-duyet', [TrangWebGISController::class, 'adminApproval'])->name('approval');
    Route::get('/thong-ke', [TrangWebGISController::class, 'adminStats'])->name('stats');
});

// ---------------- Dự phòng biểu tượng upload trên container ephemeral (Render Free) ----------------
Route::get('/uploads/icons/{file}', function (string $file) {
    $safeName = basename($file);
    $fullPath = public_path('uploads/icons/' . $safeName);
    if (is_file($fullPath)) {
        return response()->file($fullPath);
    }

    $isAtm = str_contains(strtolower($safeName), 'atm');
    $rawCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', explode('_', pathinfo($safeName, PATHINFO_FILENAME))[0] ?? 'NH'));
    $code = htmlspecialchars(substr($rawCode !== '' ? $rawCode : 'NH', 0, 5), ENT_QUOTES, 'UTF-8');

    if ($isAtm) {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="50" viewBox="0 0 40 50">'
            . '<path d="M20 48 C20 48 37 30.5 37 18.5 A17 17 0 1 0 3 18.5 C3 30.5 20 48 20 48 Z" fill="#1d4ed8" stroke="#ffffff" stroke-width="2.2"/>'
            . '<circle cx="20" cy="18.5" r="12.5" fill="#ffffff"/>'
            . '<text x="20" y="16.5" text-anchor="middle" font-family="Arial, sans-serif" font-weight="900" font-size="8.2" fill="#1d4ed8">' . $code . '</text>'
            . '<rect x="9.5" y="19.5" width="21" height="9" rx="3" fill="#f59e0b"/>'
            . '<text x="20" y="26.3" text-anchor="middle" font-family="Arial, sans-serif" font-weight="900" font-size="7.2" fill="#ffffff">ATM</text>'
            . '</svg>';
    } else {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="44" height="52" viewBox="0 0 44 52">'
            . '<path d="M22 50 L14 39 H7 A5 5 0 0 1 2 34 V8 A5 5 0 0 1 7 3 H37 A5 5 0 0 1 42 8 V34 A5 5 0 0 1 37 39 H30 Z" fill="#1d4ed8" stroke="#ffffff" stroke-width="2.2"/>'
            . '<rect x="5" y="6" width="34" height="12" rx="2.5" fill="#0f172a" opacity="0.35"/>'
            . '<text x="22" y="15" text-anchor="middle" font-family="Arial, sans-serif" font-weight="900" font-size="9" fill="#ffffff">' . $code . '</text>'
            . '<polygon points="22,20 11,25 33,25" fill="#ffffff"/>'
            . '<rect x="13" y="26" width="3" height="7" fill="#ffffff"/>'
            . '<rect x="20.5" y="26" width="3" height="7" fill="#ffffff"/>'
            . '<rect x="28" y="26" width="3" height="7" fill="#ffffff"/>'
            . '<rect x="10" y="33.5" width="24" height="2.5" rx="1" fill="#ffffff"/>'
            . '</svg>';
    }

    return response($svg, 200, [
        'Content-Type' => 'image/svg+xml; charset=UTF-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->where('file', '[A-Za-z0-9._-]+');
