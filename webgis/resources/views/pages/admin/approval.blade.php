@extends('layouts.admin')

@section('admin_content')
<div id="adminView-approval" class="w-full flex-1 flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Phê duyệt đăng ký Ngân hàng</h2>
            <p class="text-xs text-slate-500">Kiểm duyệt hồ sơ, vị trí trụ sở chính và bộ biểu tượng của các Ngân hàng đăng ký mới</p>
        </div>
        <div class="flex bg-white p-1 rounded-xl border border-slate-300/80 shadow-sm gap-1">
            <button onclick="webgisApp.setAdminApprovalTab(0)" id="apprTab-0" class="appr-tab px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-primary-600 text-white shadow-sm transition">Chờ duyệt</button>
            <button onclick="webgisApp.setAdminApprovalTab(1)" id="apprTab-1" class="appr-tab px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100/80 transition">Đang hoạt động</button>
            <button onclick="webgisApp.setAdminApprovalTab(2)" id="apprTab-2" class="appr-tab px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-100/80 transition">Đã từ chối</button>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-300/75 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-100 border-b border-slate-300/80 text-[11px] font-semibold text-slate-600 uppercase">
                        <th class="py-3 px-4">Ngân hàng</th>
                        <th class="py-3 px-4">Địa chỉ trụ sở &amp; SĐT</th>
                        <th class="py-3 px-4">Biểu tượng</th>
                        <th class="py-3 px-4">Ngày gửi</th>
                        <th class="py-3 px-4 text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="adminApprovalTable" class="divide-y divide-slate-100 text-xs"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('modals')
<!-- MODAL CHI TIẾT HỒ SƠ NGÂN HÀNG KÈM BẢN ĐỒ TRỤ SỞ (UC02) -->
<div id="bankDetailModal" class="hidden fixed inset-0 bg-slate-900/35 backdrop-blur-[2px] z-50 flex items-center justify-center p-4">
    <div class="modal-card bg-slate-100 rounded-2xl max-w-6xl w-[94vw] max-h-[94vh] flex flex-col shadow-2xl border border-slate-300/80 overflow-hidden">
        <div class="px-6 py-3.5 bg-primary-100 text-slate-900 border-t-[3px] border-t-primary-600 border-b border-primary-200 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-primary-600 text-white flex items-center justify-center shadow-sm"><i data-lucide="file-check-2" class="w-4 h-4"></i></span>
                <h3 class="text-base font-bold text-slate-900">Chi tiết hồ sơ Ngân hàng</h3>
            </div>
            <button onclick="webgisApp.closeModal('bankDetailModal')" class="p-1.5 rounded-lg bg-white/85 hover:bg-white text-slate-600 hover:text-slate-900 border border-slate-300/70 shadow-sm transition"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <div class="p-5 bg-slate-100 overflow-y-auto grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div id="bankDetailContent" class="lg:col-span-5 bg-white p-4 rounded-xl border border-slate-300/75 shadow-sm space-y-4 text-[13px]"></div>
            <div class="lg:col-span-7 bg-white p-4 rounded-xl border border-slate-300/75 shadow-sm flex flex-col">
                <p class="text-xs text-slate-600 mb-2">Vị trí trụ sở chính trên bản đồ</p>
                <div id="adminBankDetailMap" class="w-full h-80 lg:h-[460px] rounded-xl border border-slate-300/80 z-10"></div>
            </div>
        </div>
        <div id="bankDetailActions" class="px-6 py-3.5 bg-[#EEF3F8] border-t border-slate-300/80 flex justify-end gap-2.5 shrink-0"></div>
    </div>
</div>

<!-- MODAL NHẬP LÝ DO TỪ CHỐI (UC02 - NH_LyDoTuChoi) -->
<div id="rejectModal" class="hidden fixed inset-0 bg-slate-900/35 backdrop-blur-[2px] z-50 flex items-center justify-center p-4">
    <div class="modal-card bg-slate-100 rounded-2xl max-w-md w-full shadow-2xl border border-slate-300/80 overflow-hidden">
        <div class="px-5 py-3.5 bg-red-50/95 text-slate-900 border-t-[3px] border-t-red-600 border-b border-red-200 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-lg bg-red-600 text-white flex items-center justify-center shadow-sm"><i data-lucide="alert-circle" class="w-4 h-4"></i></span>
                <h3 class="text-sm font-bold text-slate-900">Từ chối hồ sơ đăng ký</h3>
            </div>
            <button onclick="webgisApp.closeModal('rejectModal')" class="p-1.5 rounded-lg bg-white/85 hover:bg-white text-slate-600 hover:text-slate-900 border border-slate-300/70 shadow-sm transition"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
        <div class="p-5 bg-white space-y-3">
            <input type="hidden" id="rejectBankId">
            <label class="block text-xs font-semibold text-slate-700">Lý do từ chối *</label>
            <textarea id="rejectReason" rows="3" placeholder="Nhập lý do để lưu vào hồ sơ và thông báo cho Ngân hàng..." class="w-full text-xs rounded-xl border border-slate-300/90 p-3 outline-none focus:border-red-500 focus:ring-2 focus:ring-red-500/15"></textarea>
        </div>
        <div class="px-5 py-3.5 bg-[#EEF3F8] border-t border-slate-300/80 flex justify-end gap-2">
            <button onclick="webgisApp.closeModal('rejectModal')" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-700 shadow-sm">Hủy</button>
            <button onclick="webgisApp.confirmReject()" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-semibold shadow-sm">Xác nhận từ chối</button>
        </div>
    </div>
</div>
@endsection
