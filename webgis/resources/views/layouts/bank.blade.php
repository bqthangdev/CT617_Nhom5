@extends('layouts.app')

@section('content')
@php
    $nh = $phienWeb['nganHang'] ?? null;
    $bankMenuItems = [
        ['route' => 'bank.pgd', 'icon' => 'building-2', 'label' => 'Phòng giao dịch'],
        ['route' => 'bank.atm', 'icon' => 'credit-card', 'label' => 'Trụ ATM'],
        ['route' => 'bank.fees', 'icon' => 'receipt', 'label' => 'Thẻ chấp nhận & Biểu phí'],
        ['route' => 'bank.info', 'icon' => 'info', 'label' => 'Thông tin Ngân hàng'],
        ['route' => 'bank.stats', 'icon' => 'bar-chart-3', 'label' => 'Thống kê & Bản đồ mật độ'],
    ];
@endphp

<section class="w-full h-full flex bg-slate-100">
    <!-- Sidebar trái (điều hướng MPA thực qua Laravel Named Routes) -->
    <aside class="w-60 bg-white border-r border-slate-300/75 flex flex-col justify-between shrink-0">
        <div class="p-4 space-y-4 overflow-y-auto">
            <!-- Ngân hàng hiện tại -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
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
            </div>

            <!-- Menu 5 trang độc lập -->
            <nav class="space-y-1">
                @foreach ($bankMenuItems as $item)
                    @php $active = request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="bank-menu-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold transition-colors duration-75 {{ $active ? 'bg-primary-50 text-primary-700 border border-primary-200/80 shadow-sm' : 'text-slate-600 hover:bg-slate-100 border border-transparent' }}">
                        <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                        <span class="truncate">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </aside>

    <!-- Nội dung chính từng trang Ngân hàng -->
    <div class="flex-1 overflow-y-auto p-5 flex flex-col min-w-0">
        @yield('bank_content')
    </div>
</section>
@endsection
