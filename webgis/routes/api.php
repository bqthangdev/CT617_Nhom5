<?php

use App\Http\Controllers\Api\AuthVaNganHangController;
use App\Http\Controllers\Api\QuanLyDiemGiaoDichController;
use App\Http\Controllers\Api\TraCuuVaThongKeController;
use Illuminate\Support\Facades\Route;

// ---------------- Công khai (USER không cần đăng nhập) ----------------
Route::get('/danh-muc', [TraCuuVaThongKeController::class, 'getDanhMucKhoiTao']);
Route::get('/ban-do/diem', [TraCuuVaThongKeController::class, 'getTatCaDiemBanDo']);            // UC10
Route::get('/ban-do/loc', [TraCuuVaThongKeController::class, 'getLocDiemBanDo']);               // UC11
Route::get('/tim-kiem/ban-kinh', [TraCuuVaThongKeController::class, 'getTimKiemBanKinh']);      // UC12.1
Route::get('/tim-kiem/ban-kinh-ngan-hang', [TraCuuVaThongKeController::class, 'getTimKiemBanKinhNH']); // UC12.2
Route::get('/tim-kiem/the-va-phi', [TraCuuVaThongKeController::class, 'getTimKiemTheVaPhi']);   // UC12.3
Route::get('/chi-duong', [TraCuuVaThongKeController::class, 'getChiDuongTiengViet']);           // UC14

Route::post('/auth/dang-nhap', [AuthVaNganHangController::class, 'postDangNhap']);              // UC01
Route::post('/ngan-hang/dang-ky', [AuthVaNganHangController::class, 'postDangKyNganHang']);     // UC04
Route::get('/dia-chi/tu-dong', [AuthVaNganHangController::class, 'getAutoFillDiaChi']);         // UC09 (Bản đồ -> Form)
Route::get('/dia-chi/tim-toa-do', [AuthVaNganHangController::class, 'getTimToaDoTuDiaChi']);    // Đồng bộ 2 chiều (Form -> Bản đồ)

// ---------------- ADMIN + BANK ----------------
Route::middleware('jwt.auth:ADMIN,BANK')->group(function () {
    Route::get('/auth/phien', [AuthVaNganHangController::class, 'getThongTinPhien']);
});

Route::middleware('jwt.auth:ADMIN,BANK_ACTIVE')->group(function () {
    Route::get('/thong-ke/bieu-do-cot', [TraCuuVaThongKeController::class, 'getThongKeBieuDoCotATM']);   // UC03
    Route::get('/thong-ke/choropleth', [TraCuuVaThongKeController::class, 'getBanDoMatDoChoropleth']);   // UC03
});

// ---------------- ADMIN ----------------
Route::middleware('jwt.auth:ADMIN')->prefix('admin')->group(function () {
    Route::get('/ho-so', [AuthVaNganHangController::class, 'getHoSoChoDuyet']);                   // UC02
    Route::put('/ho-so/{nhMa}/phe-duyet', [AuthVaNganHangController::class, 'putPheDuyetHoSo']);  // UC02
});

// ---------------- BANK (UC05: cập nhật & gửi duyệt lại áp dụng cho cả trạng thái 0, 1, 2) ----------------
Route::middleware('jwt.auth:BANK')->prefix('bank')->group(function () {
    Route::match(['put', 'post'], '/ngan-hang/{nhMa}', [AuthVaNganHangController::class, 'putCapNhatNganHang']); // UC05
});

// ---------------- BANK đã phê duyệt hoạt động (UC06..UC08) ----------------
Route::middleware('jwt.auth:BANK_ACTIVE')->prefix('bank')->group(function () {
    Route::get('/pgd', [QuanLyDiemGiaoDichController::class, 'getDanhSachPGD']);                 // UC06
    Route::post('/pgd', [QuanLyDiemGiaoDichController::class, 'postThemPGD']);                   // UC06.1
    Route::put('/pgd/{pgdMa}', [QuanLyDiemGiaoDichController::class, 'putCapNhatPGD']);          // UC06.2
    Route::delete('/pgd/{pgdMa}', [QuanLyDiemGiaoDichController::class, 'deleteXoaPGD']);        // UC06.3

    Route::get('/atm', [QuanLyDiemGiaoDichController::class, 'getDanhSachATM']);                 // UC07
    Route::post('/atm', [QuanLyDiemGiaoDichController::class, 'postThemATM']);                   // UC07.1
    Route::put('/atm/{atmMa}', [QuanLyDiemGiaoDichController::class, 'putCapNhatATM']);          // UC07.2
    Route::delete('/atm/{atmMa}', [QuanLyDiemGiaoDichController::class, 'deleteXoaATM']);        // UC07.3

    Route::get('/the-chap-nhan', [QuanLyDiemGiaoDichController::class, 'getBangChapNhanVaBieuPhi']);       // UC08
    Route::post('/the-chap-nhan', [QuanLyDiemGiaoDichController::class, 'postThemTheVaMucPhi']);          // UC08.1
    Route::put('/the-chap-nhan/{cntMa}', [QuanLyDiemGiaoDichController::class, 'putCapNhatMucPhi']);      // UC08.2
    Route::delete('/the-chap-nhan/{cntMa}', [QuanLyDiemGiaoDichController::class, 'deleteTheChapNhan']);  // UC08.3
});
