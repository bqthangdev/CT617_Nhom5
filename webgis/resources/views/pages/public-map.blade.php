@extends('layouts.app')

@section('content')
<section id="workspace-PUBLIC" class="w-full h-full relative flex">
    <!-- Bảng điều khiển nổi bên trái (368px) -->
    <aside id="publicPanel" class="absolute top-3 left-3 bottom-3 w-[368px] max-w-[calc(100vw-24px)] bg-white rounded-2xl shadow-xl border border-slate-300/80 z-30 flex flex-col overflow-hidden transition-all duration-200">
        <!-- Header bảng điều khiển & 2 Tab chính -->
        <div class="p-3 bg-slate-100 border-b border-slate-200 flex items-center gap-2 shrink-0">
            <div class="flex-1 grid grid-cols-2 bg-slate-200/80 border border-slate-300/50 p-1 rounded-xl">
                <button onclick="webgisApp.switchPublicTab('filter')" id="pubTabBtn-filter" class="py-1.5 rounded-lg text-xs font-semibold transition bg-white text-primary-600 shadow-sm flex items-center justify-center gap-1.5">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    Bộ lọc
                </button>
                <button onclick="webgisApp.switchPublicTab('search')" id="pubTabBtn-search" class="py-1.5 rounded-lg text-xs font-semibold transition text-slate-600 hover:text-slate-900 flex items-center justify-center gap-1.5">
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    Tìm quanh đây
                </button>
            </div>
            <button onclick="webgisApp.togglePublicPanel()" class="p-2 rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition" title="Thu gọn bảng">
                <i data-lucide="panel-left-close" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Nội dung cuộn -->
        <div class="flex-1 overflow-y-auto p-4 space-y-5">

            <!-- TAB 1: BỘ LỌC (UC10, UC11.1, UC11.2, UC11.3) -->
            <div id="pubTab-filter" class="space-y-5">
                <!-- Loại điểm giao dịch (UC11.2) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-semibold text-slate-700">Loại điểm giao dịch</label>
                        <span id="filterSummaryBadge" class="text-[11px] font-semibold text-primary-700 bg-primary-50 border border-primary-200/80 px-2.5 py-0.5 rounded-full tabular-nums">Đang tải...</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1 bg-slate-200/75 border border-slate-300/50 p-1 rounded-xl">
                        <button onclick="webgisApp.setPointTypeFilter('ALL')" id="ptBtn-ALL" class="pt-btn py-1.5 rounded-lg text-xs font-semibold bg-white text-primary-600 shadow-sm transition">Tất cả</button>
                        <button onclick="webgisApp.setPointTypeFilter('PGD')" id="ptBtn-PGD" class="pt-btn py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Phòng giao dịch</button>
                        <button onclick="webgisApp.setPointTypeFilter('ATM')" id="ptBtn-ATM" class="pt-btn py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Trụ ATM</button>
                    </div>
                </div>

                <!-- Ngân hàng (UC11.1) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-semibold text-slate-700">Ngân hàng</label>
                        <div class="text-[11px] space-x-2">
                            <button onclick="webgisApp.selectAllBanks(true)" class="text-primary-600 font-semibold hover:underline">Chọn tất cả</button>
                            <span class="text-slate-300">•</span>
                            <button onclick="webgisApp.selectAllBanks(false)" class="text-slate-500 hover:text-slate-800 hover:underline">Bỏ chọn</button>
                        </div>
                    </div>
                    <div id="publicBankFilterList" class="space-y-1.5 max-h-52 overflow-y-auto pr-0.5"></div>
                </div>

                <!-- Khu vực hành chính (UC11.3) -->
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Khu vực hành chính</label>
                    <div class="grid grid-cols-5 gap-2">
                        <select id="filterAdminLevel" onchange="webgisApp.onAdminLevelChange()" class="col-span-2 w-full text-xs rounded-xl border border-slate-300/90 px-2.5 py-2 bg-white text-slate-700 focus:border-primary-600 outline-none">
                            <option value="ALL">Tất cả cấp</option>
                            <option value="Phường">Phường</option>
                            <option value="Xã">Xã</option>
                        </select>
                        <select id="filterWardSelect" onchange="webgisApp.applyPublicFilters()" class="col-span-3 w-full text-xs rounded-xl border border-slate-300/90 px-2.5 py-2 bg-white text-slate-700 focus:border-primary-600 outline-none">
                            <option value="ALL">Tất cả Phường/Xã</option>
                        </select>
                    </div>
                </div>

                <!-- Đặt lại -->
                <button onclick="webgisApp.resetPublicFilters()" class="w-full py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-300/80 text-slate-700 text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    Đặt lại bộ lọc
                </button>
            </div>

            <!-- TAB 2: TÌM QUANH ĐÂY (UC12.1, UC12.2, UC12.3, UC13) -->
            <div id="pubTab-search" class="hidden space-y-4">
                <!-- Vị trí xuất phát (UC13) -->
                <div class="space-y-1.5">
                    <div class="grid grid-cols-2 gap-2">
                        <button onclick="webgisApp.layViTriHienTai()" class="py-2.5 px-3 rounded-xl bg-primary-50 hover:bg-primary-100 border border-primary-200/80 text-primary-700 text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                            <i data-lucide="locate-fixed" class="w-3.5 h-3.5"></i>
                            Vị trí GPS
                        </button>
                        <button id="btnPickUserOrigin" onclick="webgisApp.togglePickUserOrigin()" class="py-2.5 px-3 rounded-xl bg-white hover:bg-slate-50 border border-slate-300/90 text-slate-700 text-xs font-semibold flex items-center justify-center gap-1.5 transition">
                            <i data-lucide="mouse-pointer-click" class="w-3.5 h-3.5"></i>
                            Chấm bản đồ
                        </button>
                    </div>
                    <p id="userPosCoordLabel" class="text-[11px] text-slate-500 text-center">Chưa chọn vị trí — bấm "Vị trí GPS" hoặc "Chấm bản đồ"</p>
                </div>

                <!-- 3 chế độ tìm kiếm bán kính -->
                <div class="grid grid-cols-3 gap-1 bg-slate-200/75 border border-slate-300/50 p-1 rounded-xl">
                    <button onclick="webgisApp.setSearchMode('ALL')" id="smBtn-ALL" class="sm-btn py-1.5 rounded-lg text-xs font-semibold bg-white text-primary-600 shadow-sm transition">Tất cả</button>
                    <button onclick="webgisApp.setSearchMode('BANK')" id="smBtn-BANK" class="sm-btn py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Ngân hàng</button>
                    <button onclick="webgisApp.setSearchMode('CARD')" id="smBtn-CARD" class="sm-btn py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition">Thẻ &amp; Phí</button>
                </div>

                <!-- Bán kính R -->
                <div class="space-y-2 p-3 rounded-xl bg-slate-50 border border-slate-200/90">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-700">Bán kính tìm kiếm</label>
                        <span class="text-xs font-bold text-primary-700 bg-primary-50 border border-primary-200/80 px-2 py-0.5 rounded-md tabular-nums"><span id="radiusLabel">2.0</span> km</span>
                    </div>
                    <input type="range" id="radiusSlider" min="0.5" max="20" step="0.5" value="2" oninput="webgisApp.updateRadiusValue(this.value)" class="w-full accent-primary-600 cursor-pointer">
                    <div class="flex gap-1.5">
                        <button onclick="webgisApp.updateRadiusValue(1)" data-radius="1" class="radius-quick-btn flex-1 py-1 rounded-lg border border-slate-300/80 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition">1 km</button>
                        <button onclick="webgisApp.updateRadiusValue(2)" data-radius="2" class="radius-quick-btn flex-1 py-1 rounded-lg border border-primary-500 bg-primary-50 text-[11px] font-semibold text-primary-700 shadow-sm transition">2 km</button>
                        <button onclick="webgisApp.updateRadiusValue(5)" data-radius="5" class="radius-quick-btn flex-1 py-1 rounded-lg border border-slate-300/80 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition">5 km</button>
                        <button onclick="webgisApp.updateRadiusValue(10)" data-radius="10" class="radius-quick-btn flex-1 py-1 rounded-lg border border-slate-300/80 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition">10 km</button>
                    </div>
                </div>

                <!-- Tùy chọn theo Ngân hàng (UC12.2) -->
                <div id="searchBankField" class="hidden">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Chọn Ngân hàng</label>
                    <select id="searchBankSelect" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 bg-white outline-none focus:border-primary-600"></select>
                </div>

                <!-- Tùy chọn theo Thẻ & Phí (UC12.3) -->
                <div id="searchCardFields" class="hidden space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Thẻ ATM của ngân hàng phát hành</label>
                        <select id="searchCardIssuer" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 bg-white outline-none focus:border-primary-600"></select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Loại giao dịch</label>
                            <select id="searchTxType" class="w-full text-xs rounded-xl border border-slate-300/90 px-2.5 py-2 bg-white outline-none focus:border-primary-600"></select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Phí tối đa (VNĐ)</label>
                            <input type="number" id="searchMaxFee" min="0" step="100" placeholder="Không giới hạn" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 bg-white outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                        </div>
                    </div>
                </div>

                <!-- Nút tìm kiếm -->
                <div class="flex gap-2">
                    <button onclick="webgisApp.runNearbySearch()" class="flex-1 py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm flex items-center justify-center gap-1.5 transition">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        Tìm kiếm
                    </button>
                    <button onclick="webgisApp.clearNearbySearch()" class="px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-300/90 text-slate-700 text-xs font-semibold transition">
                        Xóa
                    </button>
                </div>

                <!-- Danh sách kết quả -->
                <div id="nearbyResultsList" class="space-y-2.5 pt-1"></div>
            </div>
        </div>
    </aside>

    <!-- Nút mở lại bảng khi thu gọn -->
    <button id="openPublicPanelBtn" onclick="webgisApp.togglePublicPanel()" class="hidden absolute top-3 left-3 z-30 bg-white hover:bg-slate-50 text-slate-800 px-3.5 py-2.5 rounded-xl shadow-lg border border-slate-300/80 text-xs font-semibold items-center gap-2 transition">
        <i data-lucide="panel-left-open" class="w-4 h-4 text-primary-600"></i>
        <span>Mở tìm kiếm &amp; bộ lọc</span>
    </button>

    <!-- Bảng Chỉ đường tiếng Việt nổi bên phải (UC14) -->
    <aside id="directionsPanel" class="hidden absolute top-3 right-3 w-[360px] max-w-[90vw] max-h-[calc(100%-24px)] bg-white rounded-2xl shadow-2xl border border-slate-300/80 z-30 flex flex-col overflow-hidden">
        <div class="p-4 border-b border-primary-900/30 flex items-start justify-between gap-2 bg-primary-800 text-white">
            <div class="flex items-start gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="navigation" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0">
                    <div class="text-[11px] text-primary-100 font-medium">Chỉ đường đến</div>
                    <h3 id="dirDestName" class="text-sm font-bold leading-snug mt-0.5 truncate"></h3>
                    <p id="dirDestAddr" class="text-xs text-primary-100/95 truncate mt-0.5"></p>
                </div>
            </div>
            <button onclick="webgisApp.closeDirections()" class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white transition shrink-0" title="Đóng">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Bộ chuyển phương tiện di chuyển: Xe máy / Ô tô / Đi bộ -->
        <div class="px-4 pt-3 pb-2 bg-slate-100 border-b border-slate-200/80">
            <div class="grid grid-cols-3 gap-1 bg-slate-200/80 border border-slate-300/60 p-1 rounded-xl">
                <button type="button" onclick="webgisApp.setRouteMode('xe_may')" id="dirModeBtn-xe_may" class="dir-mode-btn py-1.5 px-2 rounded-lg text-[11.5px] font-semibold bg-white text-primary-700 shadow-sm transition flex items-center justify-center gap-1.5">
                    <i data-lucide="bike" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>Xe máy</span>
                </button>
                <button type="button" onclick="webgisApp.setRouteMode('o_to')" id="dirModeBtn-o_to" class="dir-mode-btn py-1.5 px-2 rounded-lg text-[11.5px] font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5">
                    <i data-lucide="car" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>Ô tô</span>
                </button>
                <button type="button" onclick="webgisApp.setRouteMode('di_bo')" id="dirModeBtn-di_bo" class="dir-mode-btn py-1.5 px-2 rounded-lg text-[11.5px] font-semibold text-slate-600 hover:text-slate-900 transition flex items-center justify-center gap-1.5">
                    <i data-lucide="footprints" class="w-3.5 h-3.5 shrink-0"></i>
                    <span>Đi bộ</span>
                </button>
            </div>
        </div>

        <div class="px-4 py-3 bg-slate-100 border-b border-slate-200 grid grid-cols-2 gap-3 shrink-0">
            <div class="bg-white rounded-xl border border-slate-200/90 px-3 py-2">
                <span class="text-[10.5px] font-medium text-slate-500 block">Tổng quãng đường</span>
                <span id="dirTotalDist" class="text-sm font-bold text-slate-900 tabular-nums">0 km</span>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/90 px-3 py-2">
                <span class="text-[10.5px] font-medium text-slate-500 block">Thời gian dự kiến</span>
                <span id="dirTotalTime" class="text-sm font-bold text-primary-700 tabular-nums">0 phút</span>
            </div>
        </div>
        <div id="dirStepsList" class="flex-1 overflow-y-auto p-3.5 space-y-2 bg-white"></div>
    </aside>

    <!-- Nút chuyển kiểu bản đồ nền Google Maps -->
    <div class="absolute bottom-5 left-1/2 -translate-x-1/2 md:left-auto md:translate-x-0 md:right-14 z-20 bg-white/95 backdrop-blur-sm rounded-xl shadow-lg border border-slate-300/80 p-1 flex items-center gap-1">
        <button onclick="webgisApp.setBasemap('gmap')" id="bmBtn-gmap" class="bm-btn px-3 py-1.5 rounded-lg text-[11px] font-semibold bg-primary-600 text-white shadow-sm transition">Google Bản đồ</button>
        <button onclick="webgisApp.setBasemap('gsat')" id="bmBtn-gsat" class="bm-btn px-3 py-1.5 rounded-lg text-[11px] font-semibold text-slate-600 hover:bg-slate-100 transition">Google Vệ tinh</button>
    </div>

    <!-- Bản đồ chính tràn màn hình -->
    <div id="publicMap" class="absolute inset-0 z-10"></div>
</section>
@endsection
