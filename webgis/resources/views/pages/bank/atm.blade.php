@extends('layouts.bank')

@section('bank_content')
<div id="bankView-atm" class="w-full flex-1 flex flex-col gap-4 min-h-0">
    <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div>
            <div class="flex items-center gap-2.5">
                <h2 class="text-lg font-bold text-slate-900">Trụ ATM</h2>
                <span id="bankAtmCountBadge" class="text-xs font-medium text-slate-500"></span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Có thể thêm nhiều trụ ATM khác nhau tại cùng một địa điểm đặt máy</p>
        </div>
        <button onclick="webgisApp.openAtmModal()" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Thêm Trụ ATM
        </button>
    </div>

    <div class="flex-1 min-h-[480px] grid grid-cols-1 xl:grid-cols-12 gap-5">
        <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-300/75 overflow-hidden shadow-sm flex flex-col min-h-[420px]">
            <div class="flex-1 overflow-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 bg-slate-100 z-10">
                        <tr class="border-b border-slate-300/80 text-[11px] font-semibold text-slate-600 uppercase">
                            <th class="py-3 px-4">Số hiệu máy</th>
                            <th class="py-3 px-4">Địa điểm đặt máy</th>
                            <th class="py-3 px-4 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="bankAtmTable" class="divide-y divide-slate-100 text-xs"></tbody>
                </table>
            </div>
        </div>
        <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-300/75 shadow-sm flex flex-col overflow-hidden min-h-[420px]">
            <div class="flex items-center justify-between px-4 py-2.5 bg-slate-100 border-b border-slate-300/80 shrink-0">
                <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary-600"></i>
                    Bản đồ cụm &amp; vị trí Trụ ATM
                </span>
                <span class="text-[11px] text-slate-500">Chạm dòng bên trái để định vị</span>
            </div>
            <div class="p-3 flex-1 flex flex-col">
                <div id="bankAtmOverviewMap" class="w-full flex-1 min-h-[380px] rounded-xl border border-slate-200 z-10"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('modals')
<!-- MODAL THÊM / SỬA TRỤ ATM (UC07.1, UC07.2 + UC09) -->
<div id="atmModal" class="hidden fixed inset-0 bg-slate-900/35 backdrop-blur-[2px] z-50 flex items-center justify-center p-4">
    <div class="modal-card bg-slate-100 rounded-2xl max-w-6xl w-[94vw] max-h-[94vh] flex flex-col shadow-2xl border border-slate-300/80 overflow-hidden">
        <div class="px-6 py-3.5 bg-primary-100 text-slate-900 border-t-[3px] border-t-primary-600 border-b border-primary-200 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-primary-600 text-white flex items-center justify-center shadow-sm"><i data-lucide="credit-card" class="w-4 h-4"></i></span>
                <h3 id="atmModalTitle" class="text-base font-bold text-slate-900">Thêm Trụ ATM</h3>
            </div>
            <button onclick="webgisApp.closeModal('atmModal')" class="p-1.5 rounded-lg bg-white/85 hover:bg-white text-slate-600 hover:text-slate-900 border border-slate-300/70 shadow-sm transition"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <div class="p-5 bg-slate-100 overflow-y-auto grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-5 bg-white p-4 rounded-xl border border-slate-300/75 shadow-sm space-y-3">
                <input type="hidden" id="atmFormId">
                <div id="atmQuickPgdWrap">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Chọn nhanh theo Phòng giao dịch</label>
                    <select id="atmQuickPgdSelect" onchange="webgisApp.applyPgdCoordsToAtm(this.value)" class="w-full text-xs rounded-xl border border-slate-300/90 bg-white px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15"></select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Số hiệu máy ATM *</label>
                        <input type="text" id="atmFormCode" placeholder="VD: VCB-CT-09" class="w-full text-xs font-semibold rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Số nhà</label>
                        <input type="text" id="atmFormHouse" placeholder="Số 01" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mô tả vị trí đặt máy</label>
                    <input type="text" id="atmFormDesc" placeholder="VD: Sảnh trước siêu thị, Cabin 02..." class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tên đường *</label>
                    <input type="text" id="atmFormStreet" placeholder="Nhập tên đường hoặc chạm bản đồ" class="w-full text-xs rounded-xl border border-slate-300/90 bg-white px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Phường / Xã *</label>
                    <select id="atmFormWard" title="Chọn Phường/Xã hoặc chạm bản đồ để đồng bộ 2 chiều" class="w-full text-xs rounded-xl border border-slate-300/90 bg-white text-slate-800 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15"></select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vĩ độ</label>
                        <input type="number" step="0.00001" id="atmFormLat" onchange="webgisApp.syncAtmCoordsFromInput()" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kinh độ</label>
                        <input type="number" step="0.00001" id="atmFormLng" onchange="webgisApp.syncAtmCoordsFromInput()" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                    </div>
                </div>
            </div>
            <div class="lg:col-span-7 bg-white p-4 rounded-xl border border-slate-300/75 shadow-sm flex flex-col">
                <p id="atmGeoHint" class="text-xs text-slate-600 mb-1.5">Chạm lên bản đồ để chọn vị trí đặt Trụ ATM</p>
                <div id="atmFormMap" class="w-full h-80 lg:h-[460px] rounded-xl border border-slate-300/80 z-10"></div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-[#EEF3F8] border-t border-slate-300/80 flex flex-wrap justify-between items-center gap-2 shrink-0">
            <button id="atmAddAnotherBtn" onclick="webgisApp.saveAtmModal(true)" class="px-3.5 py-2 rounded-xl bg-white hover:bg-primary-50 border border-primary-300 text-primary-700 text-xs font-semibold shadow-sm transition">
                + Thêm tiếp trụ ATM tại cùng vị trí này
            </button>
            <div class="flex gap-2.5">
                <button onclick="webgisApp.closeModal('atmModal')" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-700 shadow-sm">Hủy</button>
                <button onclick="webgisApp.saveAtmModal(false)" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm">Lưu thông tin</button>
            </div>
        </div>
    </div>
</div>
@endsection
