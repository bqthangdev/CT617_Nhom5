@extends('layouts.app')

@section('content')
<section class="w-full h-full flex bg-slate-100">
    <!-- Sidebar trái (điều hướng MPA thực qua Laravel Named Routes) -->
    <aside class="w-60 bg-white border-r border-slate-300/75 p-4 space-y-4 shrink-0">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
            <div class="text-xs font-bold text-slate-900">Quản trị viên</div>
            <div class="text-[11px] text-slate-500">Quản lý hệ thống TP. Cần Thơ</div>
        </div>
        <nav class="space-y-1">
            @php $approvalActive = request()->routeIs('admin.approval'); @endphp
            <a href="{{ route('admin.approval') }}"
               class="admin-menu-btn w-full flex items-center justify-between gap-2 px-2.5 py-2.5 rounded-xl text-xs font-semibold transition-colors duration-75 {{ $approvalActive ? 'bg-primary-50 text-primary-700 border border-primary-200/80 shadow-sm' : 'text-slate-600 hover:bg-slate-100 border border-transparent' }}">
                <span class="flex items-center gap-2 min-w-0">
                    <i data-lucide="check-square" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Phê duyệt Ngân hàng</span>
                </span>
                <span id="adminPendingCount" class="px-1.5 py-0.5 min-w-[22px] text-center rounded-full bg-primary-600 text-[10.5px] font-bold text-white tabular-nums shrink-0">{{ $adminPendingCount ?? 0 }}</span>
            </a>

            @php $statsActive = request()->routeIs('admin.stats'); @endphp
            <a href="{{ route('admin.stats') }}"
               class="admin-menu-btn w-full flex items-center gap-2.5 px-2.5 py-2.5 rounded-xl text-xs font-semibold transition-colors duration-75 {{ $statsActive ? 'bg-primary-50 text-primary-700 border border-primary-200/80 shadow-sm' : 'text-slate-600 hover:bg-slate-100 border border-transparent' }}">
                <i data-lucide="bar-chart-3" class="w-4 h-4 shrink-0"></i>
                <span class="truncate">Thống kê &amp; Bản đồ mật độ</span>
            </a>
        </nav>
    </aside>

    <!-- Nội dung chính từng trang Quản trị viên -->
    <div class="flex-1 overflow-y-auto p-5 flex flex-col min-w-0">
        @yield('admin_content')
    </div>
</section>
@endsection
