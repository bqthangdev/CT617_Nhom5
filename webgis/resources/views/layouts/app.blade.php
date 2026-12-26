<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Cần Thơ BankMap - Tra cứu Ngân hàng, PGD & Trụ ATM TP. Cần Thơ' }}</title>

    <!-- Font Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        primary: {
                            50: '#F0F6FC',
                            100: '#E0EEF9',
                            200: '#BDD8F2',
                            300: '#90BEE8',
                            500: '#3A82D0',
                            600: '#2E72C6',
                            700: '#255FA8',
                            800: '#255FA8',
                            900: '#1D4B86'
                        }
                    }
                }
            }
        };
    </script>

    <!-- Leaflet 1.9.4 -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    <!-- Chart.js 4.4 -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="stylesheet" href="{{ asset('css/webgis.css') }}?v={{ filemtime(public_path('css/webgis.css')) }}">
</head>
<body class="bg-slate-50 text-slate-800 h-screen flex flex-col">
    @php
        $isLogged = !empty($phienWeb['token']);
        $vaiTro = $isLogged ? strtoupper((string) ($phienWeb['taiKhoan']['vaiTro'] ?? '')) : '';
        $bankApprovalStatus = (int) ($phienWeb['nganHang']['trangThaiDuyet'] ?? 1);
        $portalRoute = $vaiTro === 'ADMIN'
            ? route('admin.approval')
            : ($bankApprovalStatus === 1 ? route('bank.pgd') : route('bank.info'));
        $isInPortal = request()->routeIs('bank.*') || request()->routeIs('admin.*');
        $isPublicMap = request()->routeIs('ban-do.index');
        $accountDisplayName = '';
        $accountRoleLabel = '';
        if ($isLogged) {
            if ($vaiTro === 'ADMIN') {
                $accountDisplayName = $phienWeb['taiKhoan']['hoTen'] ?? 'Quản trị viên';
                $accountRoleLabel = 'Quản trị hệ thống TP. Cần Thơ';
            } else {
                $nhShort = $phienWeb['nganHang']['nhTenVietTat'] ?? '';
                $accountDisplayName = $nhShort ? ($nhShort . ' Cần Thơ') : ($phienWeb['taiKhoan']['hoTen'] ?? 'Đại diện Ngân hàng');
                $accountRoleLabel = $bankApprovalStatus === 1
                    ? 'Đại diện Ngân hàng'
                    : ($bankApprovalStatus === 2 ? 'Hồ sơ bị từ chối' : 'Hồ sơ chờ phê duyệt');
            }
        }
    @endphp

    <!-- ===================================================================== -->
    <!-- THANH ĐIỀU HƯỚNG TRÊN CÙNG (56px) - LARAVEL MPA NAVIGATION            -->
    <!-- ===================================================================== -->
    <header class="h-14 bg-primary-800 border-b border-primary-900/40 text-white px-4 flex items-center justify-between z-40 shrink-0 shadow-sm">
        <!-- Logo & Tên hệ thống -->
        <a href="{{ $isInPortal ? $portalRoute : route('ban-do.index') }}" class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-white text-primary-800 flex items-center justify-center shadow-sm">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M12 21s-7-5.5-7-11a7 7 0 1 1 14 0c0 5.5-7 11-7 11z"/>
                    <circle cx="12" cy="10" r="2.5"/>
                </svg>
            </div>
            <div>
                <span class="font-bold text-base text-white tracking-tight">Cần Thơ BankMap</span>
            </div>
        </a>

        <!-- Khu vực Tài khoản / Chuyển nhanh Bản đồ & Quản trị -->
        <div class="flex items-center gap-2">
            @if (!$isLogged)
                <div class="flex items-center gap-2">
                    @if (!$isPublicMap)
                        <a href="{{ route('ban-do.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-primary-100 hover:text-white hover:bg-white/10 transition flex items-center gap-1.5">
                            <i data-lucide="map" class="w-3.5 h-3.5"></i>
                            <span>Bản đồ công khai</span>
                        </a>
                    @endif
                    <a href="{{ route('auth.register') }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('auth.register') ? 'bg-white text-primary-800 shadow-sm' : 'text-white bg-white/12 hover:bg-white/20 border border-white/25' }}">
                        Đăng ký Ngân hàng
                    </a>
                    <a href="{{ route('auth.login') }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ request()->routeIs('auth.login') ? 'bg-primary-50 text-primary-900 ring-2 ring-white/60 shadow-sm' : 'bg-white hover:bg-primary-50 text-primary-800 shadow-sm' }}">
                        Đăng nhập
                    </a>
                </div>
            @else
                <div class="flex items-center gap-2.5">
                    <div class="flex bg-primary-900/45 p-0.5 rounded-xl border border-white/15">
                        <a href="{{ $portalRoute }}"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition flex items-center gap-1 {{ $isInPortal ? 'bg-white text-primary-800 shadow-sm' : 'text-primary-100 hover:text-white hover:bg-white/10' }}">
                            <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                            <span>Bảng quản lý</span>
                        </a>
                        <a href="{{ route('ban-do.index') }}"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition flex items-center gap-1 {{ $isPublicMap ? 'bg-white text-primary-800 shadow-sm' : 'text-primary-100 hover:text-white hover:bg-white/10' }}">
                            <i data-lucide="map" class="w-3.5 h-3.5"></i>
                            <span>Bản đồ công khai</span>
                        </a>
                    </div>

                    <div class="text-right hidden sm:block pl-1">
                        <div id="headerAccountName" class="text-xs font-semibold text-white leading-tight">{{ $accountDisplayName }}</div>
                        <div id="headerAccountRole" class="text-[11px] text-primary-100">{{ $accountRoleLabel }}</div>
                    </div>

                    <form method="POST" action="{{ route('auth.logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-white bg-white/12 hover:bg-white/20 border border-white/25 transition">
                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                            <span>Đăng xuất</span>
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </header>

    <!-- ===================================================================== -->
    <!-- KHÔNG GIAN LÀM VIỆC CHÍNH CỦA TỪNG TRANG MPA                          -->
    <!-- ===================================================================== -->
    <main class="flex-1 relative overflow-hidden flex">
        @yield('content')
    </main>

    @yield('modals')

    <!-- MODAL XÁC NHẬN XÓA DÙNG CHUNG (UC06.3, UC07.3, UC08.3) -->
    <div id="confirmModal" class="hidden fixed inset-0 bg-slate-900/35 backdrop-blur-[2px] z-50 flex items-center justify-center p-4">
        <div class="modal-card bg-slate-100 rounded-2xl max-w-sm w-full shadow-2xl border border-slate-300/80 overflow-hidden">
            <div class="px-5 py-3 bg-red-50/95 text-slate-900 border-t-[3px] border-t-red-600 border-b border-red-200 flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-lg bg-red-600 text-white flex items-center justify-center shadow-sm"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></span>
                <h4 id="confirmTitle" class="text-sm font-bold text-slate-900">Xác nhận xóa</h4>
            </div>
            <div class="p-5 bg-white">
                <p id="confirmMessage" class="text-xs text-slate-600 leading-relaxed"></p>
            </div>
            <div class="px-5 py-3 bg-[#EEF3F8] border-t border-slate-300/80 flex justify-end gap-2">
                <button onclick="webgisApp.closeModal('confirmModal')" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-700 shadow-sm">Hủy</button>
                <button id="confirmOkBtn" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm">Xác nhận</button>
            </div>
        </div>
    </div>

    <!-- THÔNG BÁO TOAST GỌN NHẸ -->
    <div id="toastBox" class="fixed bottom-5 right-5 z-[9999] space-y-2 pointer-events-none"></div>

    @php
        $webgisPagePayload = [
            'pageId' => $pageId ?? 'public-map',
            'phien' => $phienWeb ?? null,
            'flash' => [
                'success' => session('success'),
                'warning' => session('warning'),
                'error' => session('error'),
            ],
            'routes' => [
                'home' => route('ban-do.index'),
                'login' => route('auth.login'),
                'register' => route('auth.register'),
                'bankPgd' => route('bank.pgd'),
                'adminApproval' => route('admin.approval'),
            ],
        ];
    @endphp
    <script>
        window.GIS_CONFIG = @json(config('gis.cantho_center'));
        window.WEBGIS_PAGE = @json($webgisPagePayload);
    </script>
    <script src="{{ asset('js/DieuKhienBanDoWebGIS.js') }}?v={{ filemtime(public_path('js/DieuKhienBanDoWebGIS.js')) }}"></script>
</body>
</html>
