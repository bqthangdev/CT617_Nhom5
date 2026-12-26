@extends('layouts.app')

@section('content')
<section class="w-full h-full overflow-y-auto bg-slate-100 p-5">
    <div class="max-w-6xl mx-auto bg-white rounded-2xl shadow-sm border border-slate-300/80 overflow-hidden flex flex-col">
        <div class="px-6 py-4 bg-primary-100 text-slate-900 border-t-[3px] border-t-primary-600 border-b border-primary-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-primary-600 text-white flex items-center justify-center shadow-sm">
                    <i data-lucide="landmark" class="w-4 h-4"></i>
                </span>
                <div>
                    <h1 class="text-base font-bold text-slate-900">Đăng ký sử dụng và thông tin Ngân hàng</h1>
                    <p class="text-[11px] text-slate-600">Hồ sơ sau khi gửi sẽ chờ Quản trị viên hệ thống phê duyệt trước khi kích hoạt tài khoản</p>
                </div>
            </div>
            <a href="{{ route('ban-do.index') }}" class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-700 shadow-sm transition">
                ← Quay lại bản đồ
            </a>
        </div>

        <div class="p-5 bg-slate-100 grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-6 bg-white p-5 rounded-xl border border-slate-300/75 shadow-sm space-y-3.5">
                <div id="regErrorMsg" class="hidden text-xs text-red-600 bg-red-50 border border-red-200 rounded-xl p-3"></div>
                <div id="regSuccessMsg" class="hidden text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl p-3.5 space-y-2">
                    <div id="regSuccessText" class="font-medium"></div>
                    <div class="flex gap-2">
                        <a href="{{ route('auth.login') }}" class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">Đi tới trang Đăng nhập</a>
                        <a href="{{ route('ban-do.index') }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold">Xem bản đồ công khai</a>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mã / Tên viết tắt *</label>
                        <input type="text" id="regShort" placeholder="VD: MBB" class="w-full text-xs uppercase rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tên đầy đủ Ngân hàng *</label>
                        <input type="text" id="regFull" placeholder="VD: Ngân hàng TMCP Quân Đội" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Số điện thoại liên hệ *</label>
                        <input type="text" id="regPhone" placeholder="VD: 02923888999" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Số nhà trụ sở</label>
                        <input type="text" id="regHouse" placeholder="VD: Số 45" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tên đường</label>
                        <input type="text" id="regStreet" placeholder="Nhập tên đường hoặc chạm bản đồ" class="w-full text-xs rounded-xl border border-slate-300/90 bg-white px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Phường / Xã</label>
                        <select id="regWard" title="Chọn Phường/Xã hoặc chạm bản đồ để đồng bộ 2 chiều" class="w-full text-xs rounded-xl border border-slate-300/90 bg-white text-slate-800 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15"></select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Họ tên người đại diện *</label>
                        <input type="text" id="regRepName" placeholder="VD: Nguyễn Văn A" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email liên hệ *</label>
                        <input type="email" id="regRepEmail" placeholder="VD: cantho@bank.vn" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tên đăng nhập đại diện *</label>
                        <input type="text" id="regUsername" placeholder="VD: mbbank_cantho" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mật khẩu * (≥ 6 ký tự)</label>
                        <input type="password" id="regPassword" value="Bank@123" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 pt-1">
                    <div class="p-2.5 rounded-xl border border-slate-300/80 bg-slate-50/50 flex items-center gap-2.5">
                        <div id="regPreviewPgd" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0 p-1"></div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-700">Biểu tượng PGD</div>
                            <label class="text-[11px] text-primary-600 cursor-pointer hover:underline">
                                Chọn tệp ảnh
                                <input type="file" id="regFilePgd" accept=".svg,.png,.jpg,.jpeg,.webp" class="hidden" onchange="webgisApp.previewUploadedIcon(this, 'regPreviewPgd')">
                            </label>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-xl border border-slate-300/80 bg-slate-50/50 flex items-center gap-2.5">
                        <div id="regPreviewAtm" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0 p-1"></div>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-700">Biểu tượng ATM</div>
                            <label class="text-[11px] text-primary-600 cursor-pointer hover:underline">
                                Chọn tệp ảnh
                                <input type="file" id="regFileAtm" accept=".svg,.png,.jpg,.jpeg,.webp" class="hidden" onchange="webgisApp.previewUploadedIcon(this, 'regPreviewAtm')">
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 bg-white p-4 rounded-xl border border-slate-300/75 shadow-sm flex flex-col">
                <p id="regGeoHint" class="text-xs text-slate-600 mb-2">Chạm lên bản đồ để chọn vị trí trụ sở — Tên đường và Phường/Xã sẽ tự động điền</p>
                <div id="regMap" class="w-full h-80 lg:flex-1 lg:min-h-[480px] rounded-xl border border-slate-300/80 z-10"></div>
                <input type="hidden" id="regLat" value="10.0342000">
                <input type="hidden" id="regLng" value="105.7876000">
            </div>
        </div>

        <div class="px-6 py-3.5 bg-[#EEF3F8] border-t border-slate-300/80 flex items-center justify-between gap-2.5 shrink-0">
            <a href="{{ route('auth.login') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">Đã có tài khoản? Đăng nhập</a>
            <div class="flex gap-2.5">
                <a href="{{ route('ban-do.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-sm">Hủy</a>
                <button onclick="webgisApp.submitRegisterBank()" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm transition">Gửi đăng ký</button>
            </div>
        </div>
    </div>
</section>
@endsection
