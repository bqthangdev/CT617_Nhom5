@extends('layouts.app')

@section('content')
@php
    $nh = $phienWeb['nganHang'] ?? null;
    $trangThaiDuyet = (int) ($nh['trangThaiDuyet'] ?? 0);
    $isBankActive = ($trangThaiDuyet === 1);
    $bankMenuItems = [
        ['route' => 'bank.pgd', 'icon' => 'building-2', 'label' => 'Phòng giao dịch', 'requireActive' => true],
        ['route' => 'bank.atm', 'icon' => 'credit-card', 'label' => 'Trụ ATM', 'requireActive' => true],
        ['route' => 'bank.fees', 'icon' => 'receipt', 'label' => 'Thẻ chấp nhận & Biểu phí', 'requireActive' => true],
        ['route' => 'bank.info', 'icon' => 'info', 'label' => 'Thông tin Ngân hàng', 'requireActive' => false],
        ['route' => 'bank.stats', 'icon' => 'bar-chart-3', 'label' => 'Thống kê & Bản đồ mật độ', 'requireActive' => true],
    ];
@endphp

<section class="w-full h-full flex bg-slate-100">
    <!-- Sidebar trái (điều hướng MPA thực qua Laravel Named Routes) -->
    <aside class="w-60 bg-white border-r border-slate-300/75 flex flex-col justify-between shrink-0">
        <div class="p-4 space-y-4 overflow-y-auto">
            <!-- Ngân hàng hiện tại -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2">
                <div class="flex items-center gap-2.5">
                    <div id="bankSidebarIcon" class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0 p-1">
                        @if (!empty($nh['iconPGD']))
                            <img src="{{ $nh['iconPGD'] }}" alt="{{ $nh['nhTenVietTat'] ?? 'Bank' }}" class="w-8 h-8 object-contain">
                        @else
                            <i data-lucide="landmark" class="w-5 h-5 text-primary-600"></i>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div id="bankSidebarName" class="text-xs font-bold text-slate-900 truncate">{{ $nh['nhTenVietTat'] ?? 'Ngân hàng' }}</div>
                        <div class="text-[11px] text-slate-500">Đại diện Ngân hàng</div>
                    </div>
                </div>
                <div id="bankSidebarStatusWrap">
                    @if ($trangThaiDuyet === 2)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-red-50 text-red-700 border border-red-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Bị từ chối – Cần bổ sung
                        </span>
                    @elseif ($trangThaiDuyet === 0)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Đang chờ phê duyệt
                        </span>
                    @endif
                </div>
            </div>

            <!-- Menu 5 trang độc lập -->
            <nav class="space-y-1">
                @foreach ($bankMenuItems as $item)
                    @php
                        $active = request()->routeIs($item['route']);
                        $locked = $item['requireActive'] && !$isBankActive;
                    @endphp
                    @if ($locked)
                        <div title="Mở khóa sau khi Quản trị viên phê duyệt hồ sơ Ngân hàng"
                             class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs font-medium text-slate-400 bg-slate-50/70 border border-transparent cursor-not-allowed select-none">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0 opacity-60"></i>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>
                            <i data-lucide="lock" class="w-3.5 h-3.5 shrink-0 opacity-60"></i>
                        </div>
                    @else
                        <a href="{{ route($item['route']) }}"
                           class="bank-menu-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold transition-colors duration-75 {{ $active ? 'bg-primary-50 text-primary-700 border border-primary-200/80 shadow-sm' : 'text-slate-600 hover:bg-slate-100 border border-transparent' }}">
                            <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>

            @if (!$isBankActive)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-500 leading-relaxed">
                    Các phân hệ quản lý PGD, Trụ ATM, Biểu phí và Thống kê sẽ tự động mở ngay khi Quản trị viên phê duyệt hồ sơ.
                </div>
            @endif
        </div>
    </aside>

    <!-- Nội dung chính từng trang Ngân hàng -->
    <div class="flex-1 overflow-y-auto p-5 flex flex-col min-w-0">
        @yield('bank_content')
    </div>
</section>
@endsection
