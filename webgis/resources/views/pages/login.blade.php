@extends('layouts.app')

@section('content')
<section class="w-full h-full overflow-y-auto bg-slate-100 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-lg border border-slate-300/80 overflow-hidden">
        <div class="px-6 py-4 bg-primary-100 text-slate-900 border-t-[3px] border-t-primary-600 border-b border-primary-200 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-primary-600 text-white flex items-center justify-center shadow-sm">
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                </span>
                <div>
                    <h1 class="text-sm font-bold text-slate-900">Đăng nhập hệ thống</h1>
                    <p class="text-[11px] text-slate-600">Cổng quản trị liên ngân hàng &amp; Quản trị viên TP. Cần Thơ</p>
                </div>
            </div>
        </div>

        <form method="POST" action="{{ route('auth.login.submit') }}" class="p-6 space-y-4 bg-white">
            @csrf

            @if ($errors->has('login'))
                <div class="text-xs text-red-700 bg-red-50 border border-red-200 rounded-xl p-3">
                    {{ $errors->first('login') }}
                </div>
            @endif

            @if (session('warning'))
                <div class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl p-3">
                    {{ session('warning') }}
                </div>
            @endif

            <div>
                <label for="loginUser" class="block text-xs font-semibold text-slate-700 mb-1">Tên đăng nhập</label>
                <input type="text" id="loginUser" name="tenDangNhap" value="{{ old('tenDangNhap') }}"
                       placeholder="Nhập tên đăng nhập" required autofocus
                       class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2.5 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none"
                       autocomplete="username">
            </div>

            <div>
                <label for="loginPass" class="block text-xs font-semibold text-slate-700 mb-1">Mật khẩu</label>
                <div class="relative">
                    <input type="password" id="loginPass" name="matKhau"
                           placeholder="Nhập mật khẩu" required
                           class="w-full text-xs rounded-xl border border-slate-300/90 pl-3 pr-10 py-2.5 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none"
                           autocomplete="current-password">
                    <button type="button" id="toggleLoginPassBtn"
                            aria-label="Hiện mật khẩu" title="Hiện mật khẩu"
                            onclick="(function(btn){ const inp = document.getElementById('loginPass'); const show = inp.type === 'password'; inp.type = show ? 'text' : 'password'; btn.querySelector('[data-eye=show]').classList.toggle('hidden', show); btn.querySelector('[data-eye=hide]').classList.toggle('hidden', !show); btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'); btn.setAttribute('title', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'); })(this)"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 transition focus:outline-none">
                        <svg data-eye="show" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg data-eye="hide" class="w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                            <path d="m2 2 20 20"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm transition">
                Đăng nhập
            </button>

            <div class="pt-3 border-t border-slate-100 text-[11px] text-slate-500 space-y-2">
                <div>Đăng nhập nhanh (tài khoản mẫu):</div>
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" onclick="webgisApp.fillLogin('vcb_cantho', 'Bank@123')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">vcb_cantho (VCB)</button>
                    <button type="button" onclick="webgisApp.fillLogin('bidv_cantho', 'Bank@123')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium transition">bidv_cantho (BIDV)</button>
                    <button type="button" onclick="webgisApp.fillLogin('admin', 'Admin@123')" class="px-2.5 py-1 rounded-lg bg-primary-50 hover:bg-primary-100 text-primary-700 font-semibold transition">admin (Quản trị)</button>
                    <button type="button" onclick="webgisApp.fillLogin('acb_cantho', 'Bank@123')" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-medium transition">acb_cantho (Chờ duyệt)</button>
                    <button type="button" onclick="webgisApp.fillLogin('namabank_cantho', 'Bank@123')" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 font-medium transition">namabank_cantho (Bị từ chối)</button>
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs">
                <a href="{{ route('ban-do.index') }}" class="text-slate-600 hover:text-slate-900 font-medium">← Quay lại bản đồ</a>
                <a href="{{ route('auth.register') }}" class="text-primary-600 hover:text-primary-700 font-semibold">Đăng ký Ngân hàng mới</a>
            </div>
        </form>
    </div>
</section>
@endsection
