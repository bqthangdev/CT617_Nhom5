@extends('layouts.bank')

@section('bank_content')
<div id="bankView-fees" class="w-full flex-1 flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Thẻ chấp nhận &amp; Biểu phí ngoại mạng</h2>
            <p class="text-xs text-slate-500">Danh sách thẻ ngân hàng khác được chấp nhận giao dịch tại hệ thống ATM của đơn vị</p>
        </div>
        <button onclick="webgisApp.openAddFeeModal()" class="px-4 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            Thêm thẻ chấp nhận
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-300/75 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-300/80 text-[11px] font-semibold text-slate-600 uppercase whitespace-nowrap">
                        <th class="py-3 px-4">Ngân hàng phát hành thẻ</th>
                        <th class="py-3 px-4 text-right">Rút tiền mặt <span class="text-[10px] font-medium text-slate-500 normal-case">(VNĐ)</span></th>
                        <th class="py-3 px-4 text-right">Chuyển khoản <span class="text-[10px] font-medium text-slate-500 normal-case">(VNĐ)</span></th>
                        <th class="py-3 px-4 text-right">Vấn tin số dư <span class="text-[10px] font-medium text-slate-500 normal-case">(VNĐ)</span></th>
                        <th class="py-3 px-4 text-right">In sao kê <span class="text-[10px] font-medium text-slate-500 normal-case">(VNĐ)</span></th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="bankFeesTable" class="divide-y divide-slate-100 text-xs"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('modals')
<!-- MODAL THÊM THẺ CHẤP NHẬN & BIỂU PHÍ (UC08.1) -->
<div id="addFeeModal" class="hidden fixed inset-0 bg-slate-900/35 backdrop-blur-[2px] z-50 flex items-center justify-center p-4">
    <div class="modal-card bg-slate-100 rounded-2xl max-w-lg w-full shadow-2xl border border-slate-300/80 overflow-hidden">
        <div class="px-5 py-3.5 bg-primary-100 text-slate-900 border-t-[3px] border-t-primary-600 border-b border-primary-200 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-primary-600 text-white flex items-center justify-center shadow-sm"><i data-lucide="receipt" class="w-4 h-4"></i></span>
                <h3 class="text-sm font-bold text-slate-900">Thêm thẻ chấp nhận &amp; Biểu phí</h3>
            </div>
            <button onclick="webgisApp.closeModal('addFeeModal')" class="p-1.5 rounded-lg bg-white/85 hover:bg-white text-slate-600 hover:text-slate-900 border border-slate-300/70 shadow-sm transition"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <div class="p-5 bg-white space-y-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ngân hàng phát hành thẻ</label>
                <select id="feeIssuerSelect" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 bg-white outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15"></select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Rút tiền mặt (VNĐ)</label>
                    <input type="number" id="feeNewRut" value="3300" min="0" step="100" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Chuyển khoản (VNĐ)</label>
                    <input type="number" id="feeNewCK" value="5500" min="0" step="100" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Vấn tin số dư (VNĐ)</label>
                    <input type="number" id="feeNewVT" value="550" min="0" step="100" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">In sao kê (VNĐ)</label>
                    <input type="number" id="feeNewSK" value="550" min="0" step="100" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Ghi chú liên minh thẻ</label>
                <input type="text" id="feeNewNote" placeholder="VD: Liên minh thẻ nội địa NAPAS" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15">
            </div>
        </div>
        <div class="px-5 py-3.5 bg-[#EEF3F8] border-t border-slate-300/80 flex justify-end gap-2">
            <button onclick="webgisApp.closeModal('addFeeModal')" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-700 shadow-sm">Hủy</button>
            <button onclick="webgisApp.saveNewFee()" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm">Lưu biểu phí</button>
        </div>
    </div>
</div>
@endsection
