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

// ---------------- Cổng Đại diện Ngân hàng (BANK - UC03, UC05..UC08) ----------------
Route::middleware('web.auth:BANK')->prefix('ngan-hang')->name('bank.')->group(function () {
    Route::get('/', fn () => redirect()->route('bank.pgd'))->name('home');
    Route::get('/phong-giao-dich', [TrangWebGISController::class, 'bankPgd'])->name('pgd');
    Route::get('/tru-atm', [TrangWebGISController::class, 'bankAtm'])->name('atm');
    Route::get('/the-va-bieu-phi', [TrangWebGISController::class, 'bankFees'])->name('fees');
    Route::get('/thong-tin', [TrangWebGISController::class, 'bankInfo'])->name('info');
    Route::get('/thong-ke', [TrangWebGISController::class, 'bankStats'])->name('stats');
});

// ---------------- Cổng Quản trị viên hệ thống (ADMIN - UC02, UC03) ----------------
Route::middleware('web.auth:ADMIN')->prefix('quan-tri')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.approval'))->name('home');
    Route::get('/phe-duyet', [TrangWebGISController::class, 'adminApproval'])->name('approval');
    Route::get('/thong-ke', [TrangWebGISController::class, 'adminStats'])->name('stats');
});
