@extends('layouts.bank')

@section('bank_content')
<div id="bankView-info" class="w-full flex-1 flex flex-col gap-4 min-h-0">
    <div class="shrink-0">
        <h2 class="text-lg font-bold text-slate-900">Thông tin Ngân hàng</h2>
        <p class="text-xs text-slate-500">Cập nhật hồ sơ trụ sở chính và bộ biểu tượng riêng cho toàn bộ PGD, Trụ ATM trực thuộc</p>
    </div>

    <!-- Banner trạng thái hồ sơ (hiển thị khi hồ sơ đang Chờ duyệt = 0 hoặc Bị từ chối = 2) -->
    <div id="bankApprovalBanner" class="hidden shrink-0 rounded-2xl border p-4 text-xs shadow-sm"></div>
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-stretch pb-4">
        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-300/75 shadow-sm overflow-hidden flex flex-col">
            <div class="px-5 py-3 bg-slate-100 border-b border-slate-300/80 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                    <i data-lucide="landmark" class="w-3.5 h-3.5 text-primary-600"></i>
                    Hồ sơ trụ sở &amp; Bộ biểu tượng
                </span>
                <span id="infoCoordsPill" class="text-[11px] font-mono text-slate-500 bg-white border border-slate-200 px-2 py-0.5 rounded-md tabular-nums"></span>
            </div>
            <div class="p-5 space-y-5">
                <div class="space-y-3.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Thông tin định danh &amp; Liên hệ</div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tên viết tắt</label>
                            <input type="text" id="infoShortName" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 font-semibold text-slate-700 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tên đầy đủ Ngân hàng</label>
                            <input type="text" id="infoFullName" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Số điện thoại liên hệ</label>
                            <input type="text" id="infoPhone" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Số nhà trụ sở</label>
                            <input type="text" id="infoHouse" class="w-full text-xs rounded-xl border border-slate-300/90 px-3 py-2 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Tên đường</label>
                            <input type="text" id="infoStreet" placeholder="Nhập tên đường hoặc chạm bản đồ" class="w-full text-xs rounded-xl border border-slate-300/90 bg-white px-3 py-2 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Phường / Xã</label>
                            <select id="infoWard" title="Chọn Phường/Xã hoặc chạm bản đồ để đồng bộ 2 chiều" class="w-full text-xs rounded-xl border border-slate-300/90 bg-white text-slate-800 px-3 py-2 focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15 outline-none"></select>
                        </div>
                    </div>
                    <input type="hidden" id="infoLat">
                    <input type="hidden" id="infoLng">
                </div>

                <!-- Biểu tượng PGD & ATM -->
                <div class="pt-4 border-t border-slate-200/80 space-y-2.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Biểu tượng hiển thị trên bản đồ</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 rounded-xl border border-slate-300/80 bg-slate-50/70 flex items-center gap-3">
                            <div id="infoPreviewPgd" class="w-11 h-11 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0 p-1 shadow-sm"></div>
                            <div>
                                <div class="text-xs font-semibold text-slate-800">Phòng giao dịch</div>
                                <label class="text-[11px] text-primary-600 font-semibold hover:underline cursor-pointer">
                                    Tải ảnh mới
                                    <input type="file" id="infoFilePgd" accept=".svg,.png,.jpg,.jpeg,.webp" class="hidden" onchange="webgisApp.previewUploadedIcon(this, 'infoPreviewPgd')">
                                </label>
                            </div>
                        </div>
                        <div class="p-3 rounded-xl border border-slate-300/80 bg-slate-50/70 flex items-center gap-3">
                            <div id="infoPreviewAtm" class="w-11 h-11 rounded-lg bg-white border border-slate-200 flex items-center justify-center shrink-0 p-1 shadow-sm"></div>
                            <div>
                                <div class="text-xs font-semibold text-slate-800">Trụ ATM</div>
                                <label class="text-[11px] text-primary-600 font-semibold hover:underline cursor-pointer">
                                    Tải ảnh mới
                                    <input type="file" id="infoFileAtm" accept=".svg,.png,.jpg,.jpeg,.webp" class="hidden" onchange="webgisApp.previewUploadedIcon(this, 'infoPreviewAtm')">
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 bg-slate-100/90 border-t border-slate-200 flex items-center justify-between gap-3">
                <span id="infoSaveHint" class="text-[11px] text-slate-500">Thay đổi biểu tượng sẽ tự động đồng bộ toàn hệ thống</span>
                <button id="infoSaveBtn" onclick="webgisApp.saveBankProfile()" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm transition shrink-0">
                    Lưu thay đổi
                </button>
            </div>
        </div>

        <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-300/75 shadow-sm overflow-hidden flex flex-col min-h-[520px]">
            <div class="px-4 py-3 bg-slate-100 border-b border-slate-300/80 flex items-center justify-between gap-2 shrink-0">
                <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary-600"></i>
                    Vị trí trụ sở chính
                </span>
                <span class="text-[11px] text-slate-500">Chạm bản đồ hoặc kéo ghim để đổi vị trí</span>
            </div>
            <div class="p-3 flex-1 flex flex-col gap-2">
                <div id="infoGeoHint" class="text-[11px] text-slate-500 px-1">Nhập địa chỉ bên trái hoặc chạm/kéo ghim trên bản đồ để đồng bộ 2 chiều.</div>
                <div id="bankInfoMap" class="w-full flex-1 min-h-[430px] rounded-xl border border-slate-200 z-10"></div>
            </div>
        </div>
    </div>
</div>
@endsection
