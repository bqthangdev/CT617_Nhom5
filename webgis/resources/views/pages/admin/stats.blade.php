@extends('layouts.admin')

@section('admin_content')
<div id="adminView-stats" class="w-full flex-1 flex flex-col gap-4 min-h-0">
    <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Thống kê &amp; Bản đồ mật độ toàn thành phố</h2>
            <p id="adminStatsSummary" class="text-xs text-slate-500">Tổng hợp trên toàn bộ 103 Phường/Xã thuộc TP. Cần Thơ</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 bg-white p-1.5 rounded-2xl border border-slate-300/80 shadow-sm">
            <select id="adminStatsBankFilter" onchange="webgisApp.renderStatsSection('admin')" class="min-w-[155px] max-w-[200px] text-xs rounded-xl border border-slate-300/80 bg-slate-50 px-3 py-1.5 text-slate-700 font-medium outline-none focus:border-primary-600"></select>
            <select id="adminStatsLevelFilter" onchange="webgisApp.renderStatsSection('admin')" class="min-w-[150px] text-xs rounded-xl border border-slate-300/80 bg-slate-50 px-3 py-1.5 text-slate-700 font-medium outline-none focus:border-primary-600">
                <option value="">Tất cả Phường/Xã</option>
                <option value="Phường">Chỉ Phường</option>
                <option value="Xã">Chỉ Xã</option>
            </select>
            <select id="adminStatsMetric" onchange="webgisApp.onStatsMetricChange('admin')" class="min-w-[165px] text-xs rounded-xl border border-primary-300/80 bg-primary-50 px-3 py-1.5 text-primary-700 font-semibold outline-none">
                <option value="COUNT">Số lượng trụ ATM</option>
                <option value="DENSITY">Mật độ (Trụ / km²)</option>
            </select>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 shrink-0">
        <div class="bg-white rounded-2xl border border-slate-300/75 p-4 shadow-sm hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Tổng số Trụ ATM</div>
                <div id="adminKpiTotalAtm" class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">0</div>
                <div id="adminKpiTotalSub" class="text-[11px] text-slate-500 mt-0.5 truncate">Trong phạm vi đang lọc</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-primary-50 border border-primary-100 text-primary-600 flex items-center justify-center shrink-0">
                <i data-lucide="credit-card" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-300/75 p-4 shadow-sm hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Độ phủ Phường / Xã</div>
                <div id="adminKpiCoverage" class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">0 / 103</div>
                <div class="w-full h-1.5 bg-slate-200/80 rounded-full overflow-hidden mt-1.5">
                    <div id="adminKpiCoverageBar" class="h-full bg-primary-600 rounded-full transition-all duration-300" style="width:0%"></div>
                </div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                <i data-lucide="map-pin" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-300/75 p-4 shadow-sm hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Tập trung nhiều nhất</div>
                <div id="adminKpiTopWard" class="text-sm font-bold text-slate-900 mt-1.5 truncate">--</div>
                <div id="adminKpiTopWardVal" class="text-[11px] font-semibold text-primary-600 mt-0.5 tabular-nums">0 trụ ATM</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 border border-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <i data-lucide="award" class="w-5 h-5"></i>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-300/75 p-4 shadow-sm hover:shadow-md hover:border-slate-300 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wide">Mật độ cao nhất</div>
                <div id="adminKpiPeakDensity" class="text-xl font-bold text-slate-900 mt-1 tabular-nums">0 trụ/km²</div>
                <div id="adminKpiPeakDensityWard" class="text-[11px] text-slate-500 mt-0.5 truncate">--</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                <i data-lucide="layers" class="w-5 h-5"></i>
            </div>
        </div>
    </div>

    <!-- Lưới 12 cột toàn khung -->
    <div class="flex-1 min-h-[480px] grid grid-cols-1 xl:grid-cols-12 gap-4">
        <div class="xl:col-span-6 flex flex-col gap-4 min-h-0">
            <div class="flex-1 min-h-[250px] bg-white rounded-2xl border border-slate-300/75 shadow-sm overflow-hidden flex flex-col">
                <div class="px-4 py-2.5 bg-slate-100 border-b border-slate-300/80 flex items-center justify-between shrink-0">
                    <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i data-lucide="bar-chart-2" class="w-3.5 h-3.5 text-primary-600"></i>
                        Số lượng Trụ ATM theo Phường/Xã
                    </h3>
                </div>
                <div id="adminStatsChartWrap" class="relative flex-1 min-h-[210px] w-full p-3.5"><canvas id="adminStatsChart"></canvas></div>
            </div>

            <div class="h-[225px] shrink-0 bg-white rounded-2xl border border-slate-300/75 shadow-sm flex flex-col overflow-hidden">
                <div class="px-4 py-2.5 border-b border-slate-300/80 flex items-center justify-between shrink-0 bg-slate-100">
                    <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i data-lucide="list-ordered" class="w-3.5 h-3.5 text-primary-600"></i>
                        Chi tiết theo Phường/Xã
                    </h3>
                    <span class="text-[11px] text-primary-700 font-semibold">Chọn dòng để xem trên bản đồ</span>
                </div>
                <div class="flex-1 overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 bg-slate-50 z-10 border-b border-slate-200 text-[10.5px] font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="py-2 px-3">#</th>
                                <th class="py-2 px-3">Phường / Xã</th>
                                <th class="py-2 px-3 text-right">Diện tích</th>
                                <th class="py-2 px-3 text-right">Số ATM</th>
                                <th class="py-2 px-3 text-right">Mật độ/km²</th>
                            </tr>
                        </thead>
                        <tbody id="adminStatsTableBody" class="divide-y divide-slate-100 text-xs"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-300/75 shadow-sm overflow-hidden flex flex-col min-h-[480px]">
            <div class="px-4 py-2.5 bg-slate-100 border-b border-slate-300/80 flex items-center justify-between gap-2 shrink-0">
                <h3 class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                    <i data-lucide="map" class="w-3.5 h-3.5 text-primary-600"></i>
                    Bản đồ mật độ Trụ ATM theo Phường/Xã
                </h3>
                <button onclick="webgisApp.resetChoroplethBounds('admin')" class="px-2.5 py-1 rounded-lg bg-white border border-slate-300/90 hover:bg-slate-50 text-[11px] font-semibold text-slate-700 shadow-sm shrink-0 transition">
                    Toàn TP. Cần Thơ
                </button>
            </div>
            <div class="p-3 flex-1 flex flex-col">
                <div id="adminStatsMap" class="choropleth-map w-full flex-1 min-h-[420px] rounded-xl z-10 border border-slate-200"></div>
            </div>
        </div>
    </div>
</div>
@endsection
