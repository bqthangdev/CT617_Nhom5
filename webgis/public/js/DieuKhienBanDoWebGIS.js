/**
 * Lớp điều khiển giao diện bản đồ WebGIS trung tâm: DieuKhienBanDoWebGIS
 * Thiết kế theo ui_tham_khao.html ("Cần Thơ BankMap") & ánh xạ 1-1 với Sơ đồ Lớp (Phần 3 SRS).
 * Tích hợp trực tiếp RESTful API Laravel 13 + PostgreSQL/PostGIS (103 Phường/Xã v5.2.0).
 */
class DieuKhienBanDoWebGIS {
    constructor() {
        // 6 thuộc tính chuẩn theo Sơ đồ Lớp (Class Diagram)
        this.leafletMap = null;
        this.layerPGD = L.layerGroup();
        this.layerATM = L.layerGroup();
        this.layerMatDoXP = null;
        this.routingControl = L.layerGroup();
        this.viTriHienTai = null;

        // Các lớp bản đồ bổ trợ trên workspace PUBLIC (Google Maps - không cần API Key)
        this.tileGMap = null;
        this.tileGSat = null;
        this.wardLayer = L.layerGroup();
        this.radiusLayer = L.layerGroup();
        this.userMarker = null;
        this.pickingUserOrigin = false;
        this.pendingOriginAction = null;
        this.pickCallback = null;

        // Trạng thái dẫn đường chủ động (UC14: 3 phương tiện + nhiều tuyến gợi ý + tự động tính lại khi kéo chấm xanh)
        this.routeMode = 'xe_may';
        this.activeRouteTarget = null;
        this.activeRouteBounds = null;
        this.activeRoutes = [];
        this.selectedRouteIndex = 0;
        this._routeReqSeq = 0;

        // Trạng thái danh mục & bộ lọc PUBLIC
        this.danhMuc = { nganHangs: [], chapNhanTheMap: {}, xaPhuongs: [], loaiGiaoDichs: [] };
        this.bankByCode = {};
        this.filterPointType = 'ALL';
        this.selectedBanks = new Set();
        this.searchMode = 'ALL';

        // Trạng thái trang MPA & phiên được cấp từ Laravel Session
        this.pageConfig = window.WEBGIS_PAGE || { pageId: 'public-map', phien: null, flash: {}, routes: {} };
        this.pageId = this.pageConfig.pageId || 'public-map';
        this.currentWorkspace = this.pageId.startsWith('bank-')
            ? 'BANK'
            : (this.pageId.startsWith('admin-') ? 'ADMIN' : 'PUBLIC');
        this.phien = this.pageConfig.phien || null;
        this.adminApprovalTab = 0;
        this.adminHoSoList = [];

        // Dữ liệu quản lý của BANK
        this.bankPgdList = [];
        this.bankAtmList = [];
        this.bankFeeData = { loaiGiaoDichs: [], nganHangKhacs: [], danhSachChapNhan: [] };

        // Các bản đồ phụ & biểu đồ trong BANK / ADMIN / MODALS
        this.bankPgdMap = null;
        this.bankAtmMap = null;
        this.bankInfoMap = null;
        this.bankInfoMarker = null;
        this.pgdFormMap = null;
        this.pgdFormMarker = null;
        this.atmFormMap = null;
        this.atmFormMarker = null;
        this.regMap = null;
        this.regMarker = null;
        this.adminDetailMap = null;
        this.adminDetailMarker = null;

        // Trạng thái đồng bộ 2 chiều Địa chỉ (Form) <-> Ghim bản đồ (Pointer)
        this._addrSyncBound = {};
        this._addrSyncTimers = {};
        this._addrSyncSeq = {};
        this._addrSyncSuppress = {};

        this.statsMaps = { bank: null, admin: null };
        this.statsGeoLayers = { bank: null, admin: null };
        this.statsWardLayers = { bank: {}, admin: {} };
        this.statsLegends = { bank: null, admin: null };
        this.statsHuds = { bank: null, admin: null };
        this.statsCharts = { bank: null, admin: null };
        this.statsCache = { bank: null, admin: null };
    }

    // =========================================================================
    // 1. CÁC PHƯƠNG THỨC CỐT LÕI THEO SƠ ĐỒ LỚP (CLASS DIAGRAM)
    // =========================================================================

    taoLopNenGoogle(lyrs = 'm') {
        return L.tileLayer(`https://{s}.google.com/vt/lyrs=${lyrs}&hl=vi&x={x}&y={y}&z={z}`, {
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
            attribution: '&copy; Google Maps',
            maxZoom: 20
        });
    }

    taoLopNenChinh() {
        return this.taoLopNenGoogle('m');
    }

    taoLopNenVeTinh() {
        return this.taoLopNenGoogle('y');
    }

    taoLopNenSang() {
        return this.taoLopNenGoogle('m');
    }

    lamMoiKichThuocBanDo(mapObj, afterCb = null) {
        if (!mapObj) return;
        const sync = () => {
            mapObj.invalidateSize();
            if (typeof afterCb === 'function') afterCb();
        };
        requestAnimationFrame(() => mapObj.invalidateSize());
        setTimeout(sync, 160);
        setTimeout(() => mapObj.invalidateSize(), 380);
    }

    khoiTaoBanDoCanTho() {
        const cfg = window.GIS_CONFIG || { lat: 10.0342, lng: 105.7876 };
        const centerLat = cfg.lat || 10.0342;
        const centerLng = cfg.lng || 105.7876;

        this.leafletMap = L.map('publicMap', { zoomControl: false }).setView([centerLat, centerLng], 13);
        L.control.zoom({ position: 'bottomright' }).addTo(this.leafletMap);
        this.themNutViTriHienTai(this.leafletMap, {
            id: 'mapLocateBtn',
            position: 'bottomright',
            onClick: () => this.layViTriHienTai()
        });

        this.tileGMap = this.taoLopNenChinh();
        this.tileGSat = this.taoLopNenVeTinh();

        this.tileGMap.addTo(this.leafletMap);

        this.wardLayer.addTo(this.leafletMap);
        this.radiusLayer.addTo(this.leafletMap);
        this.routingControl.addTo(this.leafletMap);
        this.layerPGD.addTo(this.leafletMap);
        this.layerATM.addTo(this.leafletMap);

        // Không tự tạo chấm xanh mặc định lúc vừa mở trang;
        // chấm xanh chỉ hiển thị khi user lấy GPS hoặc tự chấm vị trí trên bản đồ (UC13).
        this.leafletMap.on('click', (e) => {
            if (this.pickingUserOrigin) {
                const pendingAction = this.pendingOriginAction;
                this.pendingOriginAction = null;
                this.togglePickUserOrigin(false, { keepPending: true });
                this.capNhatToaDoNguoiDung(e.latlng.lat, e.latlng.lng, false);
                if (typeof pendingAction === 'function') {
                    pendingAction();
                } else {
                    this.toast('Đã chọn vị trí xuất phát trên bản đồ');
                }
            } else if (this.pickCallback) {
                this.pickCallback(e.latlng.lat, e.latlng.lng);
            }
        });
    }

    /**
     * UC10, UC11: Hiển thị Marker PGD và Trụ ATM theo bộ Icon riêng từng Ngân hàng & gom cụm ATM trùng tọa độ.
     */
    veMarkerDiemGD(dsDiem) {
        this.layerPGD.clearLayers();
        this.layerATM.clearLayers();

        const features = Array.isArray(dsDiem) ? dsDiem : (dsDiem?.features || []);
        features.forEach((feat) => {
            const p = feat.properties || {};
            const coords = feat.geometry?.coordinates || [p.kinhDo, p.viDo];
            const lat = parseFloat(coords[1]);
            const lng = parseFloat(coords[0]);
            if (Number.isNaN(lat) || Number.isNaN(lng)) return;

            const isATM = p.loaiDiem === 'ATM';
            const bank = this.bankByCode[p.nhMa] || { NH_TenVietTat: p.nhTenVietTat || p.nhMa, NH_TenDayDu: p.nhTenDayDu || '', mauSac: '#2563EB' };
            const soMay = parseInt(p.soLuongMay || 1, 10);

            const icon = this.taoDivIconNganHang(isATM ? 'ATM' : 'PGD', bank, p.iconUrl, soMay);
            const popupHtml = isATM ? this.renderAtmPopup(p, bank, lat, lng) : this.renderPgdPopup(p, bank, lat, lng);

            const marker = L.marker([lat, lng], { icon }).bindPopup(popupHtml);
            if (isATM) {
                this.layerATM.addLayer(marker);
            } else {
                this.layerPGD.addLayer(marker);
            }
        });

        const badge = document.getElementById('filterSummaryBadge');
        if (badge) {
            badge.textContent = `${features.length} điểm hiển thị`;
        }
    }

    /**
     * UC09: Gắn sự kiện click trên bản đồ bất kỳ để tự động xác định Tên đường & Phường/Xã từ PostGIS + Nominatim.
     */
    batCheDoChamToaDo(callback, targetMap = null) {
        if (!targetMap || targetMap === this.leafletMap) {
            this.pickCallback = callback;
            return;
        }
        targetMap.off('click');
        targetMap.on('click', (e) => callback(e.latlng.lat, e.latlng.lng));
    }

    /**
     * Nút "Vị trí hiện tại của bạn" kiểu Google Maps dùng chung cho mọi bản đồ trong hệ thống.
     * - Trên bản đồ công khai: đặt/cập nhật chấm xanh vị trí xuất phát (UC13).
     * - Trên bản đồ chấm tọa độ (Đăng ký NH, PGD, ATM, Hồ sơ NH): di chuyển ghim tới GPS & tự động điền địa chỉ (UC09).
     * - Trên bản đồ tổng quan / thống kê / chi tiết: hiển thị chấm xanh GPS và di chuyển khung nhìn tới vị trí hiện tại.
     */
    themNutViTriHienTai(targetMap = null, opts = {}) {
        const mapObj = targetMap || this.leafletMap;
        if (!mapObj) return;
        const self = this;
        const position = opts.position || 'bottomright';
        const title = opts.title || 'Hiển thị vị trí hiện tại của bạn';
        const zoomLevel = opts.zoom || 16;

        const LocateControl = L.Control.extend({
            options: { position },
            onAdd() {
                const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control leaflet-control-locate');
                const btn = L.DomUtil.create('a', '', container);
                if (opts.id) btn.id = opts.id;
                btn.href = '#';
                btn.setAttribute('role', 'button');
                btn.setAttribute('aria-label', title);
                btn.title = title;
                btn.innerHTML = `
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="7"/>
                        <circle cx="12" cy="12" r="2.2" fill="currentColor" stroke="none"/>
                        <line x1="12" y1="2" x2="12" y2="5"/>
                        <line x1="12" y1="19" x2="12" y2="22"/>
                        <line x1="2" y1="12" x2="5" y2="12"/>
                        <line x1="19" y1="12" x2="22" y2="12"/>
                    </svg>
                `;

                L.DomEvent.disableClickPropagation(container);
                L.DomEvent.disableScrollPropagation(container);
                L.DomEvent.on(btn, 'click', (e) => {
                    L.DomEvent.preventDefault(e);
                    if (typeof opts.onClick === 'function') {
                        opts.onClick(btn);
                        return;
                    }
                    self.dinhViTrenBanDoPhu(mapObj, btn, {
                        zoom: zoomLevel,
                        isPicker: Boolean(opts.onLocated),
                        onLocated: opts.onLocated
                    });
                });
                return container;
            }
        });
        new LocateControl().addTo(mapObj);
    }

    /**
     * Lấy tọa độ GPS thực tế từ trình duyệt (tự động thử lại chế độ Wi-Fi/mạng nếu GPS chính xác cao bị timeout trên PC).
     */
    async layToaDoGpsTrinhDuyet() {
        if (!navigator.geolocation) {
            return { ok: false, code: 0, message: 'Trình duyệt hiện tại không hỗ trợ định vị GPS' };
        }
        if (window.isSecureContext === false) {
            return {
                ok: false,
                code: 1,
                message: 'Trình duyệt chặn định vị GPS trên tên miền HTTP không bảo mật (chỉ hỗ trợ HTTPS hoặc http://localhost)'
            };
        }

        const requestPos = (options) => new Promise((resolve, reject) => {
            navigator.geolocation.getCurrentPosition(resolve, reject, options);
        });

        try {
            const pos = await requestPos({ enableHighAccuracy: true, timeout: 6000, maximumAge: 30000 });
            return { ok: true, lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy };
        } catch (err1) {
            // Trên laptop/desktop Windows, enableHighAccuracy=true thường bị TIMEOUT (3) hoặc UNAVAILABLE (2) -> thử lại bằng định vị mạng
            if (err1 && (err1.code === 2 || err1.code === 3)) {
                try {
                    const pos2 = await requestPos({ enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 });
                    return { ok: true, lat: pos2.coords.latitude, lng: pos2.coords.longitude, accuracy: pos2.coords.accuracy };
                } catch (err2) {
                    err1 = err2 || err1;
                }
            }

            let msg = 'Không thể lấy vị trí GPS tự động từ trình duyệt';
            if (err1?.code === 1) {
                msg = 'Trình duyệt đang chặn quyền Vị trí (Location). Hãy bấm biểu tượng ổ khóa trên thanh địa chỉ để cho phép';
            } else if (err1?.code === 2) {
                msg = 'Thiết bị hiện không xác định được vị trí GPS (hãy kiểm tra dịch vụ Location trên Windows)';
            } else if (err1?.code === 3) {
                msg = 'Hết thời gian chờ lấy vị trí GPS từ trình duyệt';
            }
            return { ok: false, code: err1?.code || 0, message: msg };
        }
    }

    /**
     * Xin GPS thực tế của trình duyệt cho các bản đồ phụ (đăng ký, form PGD/ATM, hồ sơ, tổng quan, thống kê).
     */
    async dinhViTrenBanDoPhu(mapObj, btnEl, opts = {}) {
        const setLoading = (flag) => {
            if (btnEl) btnEl.classList.toggle('is-loading', flag);
        };
        const hintSuffix = opts.isPicker ? ' — bạn vẫn có thể chạm trực tiếp lên bản đồ để chọn tọa độ' : '';

        setLoading(true);
        const gps = await this.layToaDoGpsTrinhDuyet();
        setLoading(false);

        if (!gps.ok) {
            this.toast(`${gps.message}${hintSuffix}`);
            return;
        }

        const { lat, lng } = gps;
        if (btnEl) btnEl.classList.add('is-located');
        mapObj.setView([lat, lng], opts.zoom || 16);

        if (typeof opts.onLocated === 'function') {
            const ok = await opts.onLocated(lat, lng, { fromLocate: true });
            if (ok !== false) {
                this.toast('Đã lấy vị trí hiện tại và tự động điền địa chỉ vào biểu mẫu');
            }
            return;
        }

        // Với bản đồ xem tổng quan / thống kê / chi tiết: hiển thị chấm xanh vị trí hiện tại
        if (!mapObj._locateDotMarker) {
            const dotIcon = L.divIcon({ className: 'user-dot-marker', iconSize: [18, 18], iconAnchor: [9, 9] });
            const dot = L.marker([lat, lng], { icon: dotIcon, zIndexOffset: 900 }).addTo(mapObj);
            dot._isLocateDot = true;
            dot.bindTooltip('Vị trí hiện tại của bạn', { direction: 'top', offset: [0, -10] });
            mapObj._locateDotMarker = dot;
        } else {
            mapObj._locateDotMarker.setLatLng([lat, lng]);
            if (!mapObj.hasLayer(mapObj._locateDotMarker)) {
                mapObj._locateDotMarker.addTo(mapObj);
            }
        }
        const outsideNote = this.isInsideCanTho(lat, lng) ? '' : ' (đang ở ngoài địa bàn TP. Cần Thơ)';
        this.toast(`Đã định vị vị trí hiện tại của bạn${outsideNote}`);
    }

    /**
     * UC13: Định vị GPS thực tế qua trình duyệt; không tự gán tọa độ giả định nếu thất bại hoặc ngoài TP. Cần Thơ.
     */
    async layViTriHienTai(opts = {}) {
        const enablePickOnFail = opts.enablePickOnFail !== false;
        const locateBtn = document.getElementById('mapLocateBtn');
        const setLoading = (flag) => {
            if (locateBtn) locateBtn.classList.toggle('is-loading', flag);
        };

        setLoading(true);
        const gps = await this.layToaDoGpsTrinhDuyet();
        setLoading(false);

        if (!gps.ok) {
            this.toast(`${gps.message} — hãy chạm vào bản đồ để chọn điểm xuất phát`);
            if (enablePickOnFail) this.togglePickUserOrigin(true, { silent: true });
            return null;
        }

        const { lat, lng } = gps;
        if (!this.isInsideCanTho(lat, lng)) {
            this.toast(`Vị trí GPS hiện tại (${lat.toFixed(4)}, ${lng.toFixed(4)}) đang ở ngoài TP. Cần Thơ — hãy chạm vào bản đồ để chọn điểm xuất phát`);
            if (enablePickOnFail) this.togglePickUserOrigin(true, { silent: true });
            return null;
        }

        if (this.pickingUserOrigin) {
            this.togglePickUserOrigin(false, { keepPending: true });
        }
        this.capNhatToaDoNguoiDung(lat, lng, true);
        this.toast('Đã xác định vị trí GPS hiện tại của bạn');
        if (!opts.fromEnsure && typeof this.pendingOriginAction === 'function') {
            const pendingAction = this.pendingOriginAction;
            this.pendingOriginAction = null;
            pendingAction();
        }
        return this.viTriHienTai;
    }

    /**
     * Đảm bảo đã có vị trí xuất phát trước khi tìm bán kính (UC12) hoặc chỉ đường (UC14).
     * Nếu đã có (từ GPS hoặc user đã chấm) -> dùng ngay; nếu chưa -> xin GPS, thất bại thì chờ user chấm trên map.
     */
    async damBaoViTriXuatPhat(onPickedCallback = null) {
        if (this.viTriHienTai) {
            return this.viTriHienTai;
        }
        this.toast('Đang yêu cầu vị trí hiện tại của bạn...');
        const pos = await this.layViTriHienTai({ enablePickOnFail: true, fromEnsure: true });
        if (pos) {
            return pos;
        }
        this.pendingOriginAction = typeof onPickedCallback === 'function' ? onPickedCallback : null;
        return null;
    }

    /**
     * UC12: Vẽ vòng tròn bán kính R (km) và hiển thị các điểm thỏa mãn trên bản đồ.
     */
    veVongTronBanKinh(lat, lng, rKm, dsKQ) {
        this.radiusLayer.clearLayers();
        const circle = L.circle([lat, lng], {
            radius: rKm * 1000,
            color: '#2E72C6',
            weight: 2,
            fillColor: '#3A82D0',
            fillOpacity: 0.08
        }).addTo(this.radiusLayer);

        this.veMarkerDiemGD(dsKQ);
        this.leafletMap.fitBounds(circle.getBounds(), { padding: [30, 30] });
    }

    /**
     * UC14: Vẽ nhiều tuyến đường gợi ý (kiểu Google Maps: tuyến chọn nổi xanh dương, tuyến phụ xám bấm chọn trực tiếp),
     * bo mượt góc giao (smoothFactor=0), đường chấm nối lòng đường & bảng hướng dẫn tiếng Việt.
     */
    veTuyenDuongTiengViet(loTrinh, destName = 'Điểm giao dịch', destAddr = '') {
        this.routingControl.clearLayers();
        document.getElementById('dirDestName').textContent = destName;
        document.getElementById('dirDestAddr').textContent = destAddr;
        document.getElementById('directionsPanel').classList.remove('hidden');

        if (loTrinh?.phuongTien) {
            this.capNhatNutPhuongTien(loTrinh.phuongTien);
        }

        if (!loTrinh) return;

        const rawList = (Array.isArray(loTrinh.cacTuyenGoiY) && loTrinh.cacTuyenGoiY.length > 0)
            ? loTrinh.cacTuyenGoiY
            : [loTrinh];

        const prepared = rawList
            .map((rt, idx) => {
                const rawCoords = rt?.geometry?.coordinates || [];
                const routeLatLngs = rawCoords
                    .filter((pt) => Array.isArray(pt) && pt.length >= 2)
                    .map((pt) => [Number(pt[1]), Number(pt[0])]);
                if (routeLatLngs.length < 2) return null;
                const isEstimate = Boolean(rt.laUocLuong);
                const smoothLatLngs = isEstimate ? routeLatLngs : this.lamMuotGocTuyenDuong(routeLatLngs);
                return {
                    ...rt,
                    tuyenIndex: idx,
                    smoothLatLngs
                };
            })
            .filter(Boolean);

        if (!prepared.length) return;

        this.activeRoutes = prepared;
        this.selectedRouteIndex = 0;
        this.renderCacTuyenDuongTrenBanDo(0, { fitAll: true });
    }

    chonTuyenDuong(idx) {
        if (!Array.isArray(this.activeRoutes) || idx < 0 || idx >= this.activeRoutes.length) return;
        if (idx === this.selectedRouteIndex) return;
        this.selectedRouteIndex = idx;
        this.renderCacTuyenDuongTrenBanDo(idx, { fitAll: false });
    }

    /**
     * Tìm điểm đặt nhãn thời gian trên tuyến phụ ở đoạn tách xa tuyến chính nhất để tránh đè nhãn.
     */
    timDiemDatNhanTuyen(targetPts, otherRoutesPts) {
        const n = targetPts.length;
        if (n < 3) return targetPts[Math.floor(n / 2)];
        const startIdx = Math.max(1, Math.floor(n * 0.22));
        const endIdx = Math.min(n - 2, Math.floor(n * 0.78));
        if (!otherRoutesPts || otherRoutesPts.length === 0) {
            return targetPts[Math.floor(n / 2)];
        }

        const sampleStep = Math.max(1, Math.floor((endIdx - startIdx) / 18));
        let bestPt = targetPts[Math.floor(n / 2)];
        let bestScore = -1;

        for (let i = startIdx; i <= endIdx; i += sampleStep) {
            const pt = targetPts[i];
            let minDist = Infinity;
            for (const otherPts of otherRoutesPts) {
                const oStep = Math.max(1, Math.floor(otherPts.length / 25));
                for (let j = 0; j < otherPts.length; j += oStep) {
                    const d = this.khoangCachMet2Diem(pt, otherPts[j]);
                    if (d < minDist) minDist = d;
                }
            }
            if (minDist > bestScore) {
                bestScore = minDist;
                bestPt = pt;
            }
        }
        return bestPt;
    }

    renderCacTuyenDuongTrenBanDo(selectedIdx = 0, opts = {}) {
        this.routingControl.clearLayers();
        const routes = this.activeRoutes || [];
        const active = routes[selectedIdx] || routes[0];
        if (!active) return;

        const mode = active.phuongTien || this.routeMode || 'xe_may';
        const isWalking = mode === 'di_bo';
        const isEstimate = Boolean(active.laUocLuong);
        const hasMulti = routes.length > 1;

        const startPt = Array.isArray(active.diemXuatPhat)
            ? [Number(active.diemXuatPhat[0]), Number(active.diemXuatPhat[1])]
            : (this.viTriHienTai ? [this.viTriHienTai.lat, this.viTriHienTai.lng] : active.smoothLatLngs[0]);
        const destPt = Array.isArray(active.diemDich)
            ? [Number(active.diemDich[0]), Number(active.diemDich[1])]
            : (this.activeRouteTarget ? [this.activeRouteTarget.lat, this.activeRouteTarget.lng] : active.smoothLatLngs[active.smoothLatLngs.length - 1]);

        const bounds = L.latLngBounds([startPt, destPt]);

        // 1. Vẽ các tuyến gợi ý phụ (nằm dưới, màu xám viền trắng, click trực tiếp để chuyển tuyến)
        routes.forEach((rt, idx) => {
            rt.smoothLatLngs.forEach((pt) => bounds.extend(pt));
            if (idx === selectedIdx) return;

            const dashOpts = isWalking ? { dashArray: '2, 11' } : {};
            const casing = L.polyline(rt.smoothLatLngs, {
                color: '#FFFFFF',
                weight: 8.5,
                opacity: 0.92,
                lineCap: 'round',
                lineJoin: 'round',
                smoothFactor: 0,
                interactive: false,
                ...dashOpts
            }).addTo(this.routingControl);

            const altLine = L.polyline(rt.smoothLatLngs, {
                color: '#94A3B8',
                weight: 5,
                opacity: 0.92,
                lineCap: 'round',
                lineJoin: 'round',
                smoothFactor: 0,
                ...dashOpts
            }).addTo(this.routingControl);

            altLine.on('click', (e) => {
                L.DomEvent.stopPropagation(e);
                this.chonTuyenDuong(idx);
            });
            altLine.on('mouseover', () => altLine.setStyle({ color: '#64748B', weight: 5.5 }));
            altLine.on('mouseout', () => altLine.setStyle({ color: '#94A3B8', weight: 5 }));
            if (altLine.getElement()) altLine.getElement().style.cursor = 'pointer';
            void casing;
        });

        // 2. Vẽ đường chấm nối mượt từ vị trí đứng & điểm đích ra lòng đường cho tuyến đang chọn
        const smoothLatLngs = active.smoothLatLngs;
        if (!isEstimate) {
            this.veDuongChamNoiLongDuong(startPt, smoothLatLngs[0]);
            this.veDuongChamNoiLongDuong(destPt, smoothLatLngs[smoothLatLngs.length - 1]);
        }

        // 3. Vẽ tuyến đang chọn nổi trên cùng
        if (isWalking || isEstimate) {
            L.polyline(smoothLatLngs, {
                color: '#FFFFFF',
                weight: 8,
                opacity: 0.9,
                lineCap: 'round',
                lineJoin: 'round',
                smoothFactor: 0,
                dashArray: '2, 11',
                interactive: false
            }).addTo(this.routingControl);

            L.polyline(smoothLatLngs, {
                color: isEstimate ? '#64748B' : '#0284C7',
                weight: 4.5,
                opacity: 0.95,
                lineCap: 'round',
                lineJoin: 'round',
                smoothFactor: 0,
                dashArray: '2, 11'
            }).addTo(this.routingControl);
        } else {
            L.polyline(smoothLatLngs, {
                color: '#1D4B86',
                weight: 10.5,
                opacity: 0.2,
                lineCap: 'round',
                lineJoin: 'round',
                smoothFactor: 0,
                interactive: false
            }).addTo(this.routingControl);

            L.polyline(smoothLatLngs, {
                color: '#FFFFFF',
                weight: 8.2,
                opacity: 0.96,
                lineCap: 'round',
                lineJoin: 'round',
                smoothFactor: 0,
                interactive: false
            }).addTo(this.routingControl);

            L.polyline(smoothLatLngs, {
                color: mode === 'o_to' ? '#1D4ED8' : '#2E72C6',
                weight: 5.2,
                opacity: 0.98,
                lineCap: 'round',
                lineJoin: 'round',
                smoothFactor: 0
            }).addTo(this.routingControl);
        }

        // 4. Khi có >= 2 tuyến gợi ý: gắn nhãn thời gian nổi (pill) trên bản đồ để so sánh & click chọn nhanh
        if (hasMulti) {
            routes.forEach((rt, idx) => {
                const isSelected = idx === selectedIdx;
                const otherPts = routes
                    .filter((_, j) => j !== idx)
                    .map((r) => r.smoothLatLngs);
                const anchorPt = this.timDiemDatNhanTuyen(rt.smoothLatLngs, otherPts);
                const distLabel = (rt.khoangCachMet || 0) < 1000
                    ? `${rt.khoangCachMet} m`
                    : `${Number(rt.khoangCachKm).toFixed(1).replace('.', ',')} km`;
                const pillIcon = L.divIcon({
                    className: 'route-pill-icon',
                    iconSize: [0, 0],
                    iconAnchor: [0, 0],
                    html: `<div class="route-label-pill ${isSelected ? 'is-active' : 'is-alt'}" title="${this.esc(rt.tenTuyenChinh || '')}">${rt.thoiGianPhut} phút • ${distLabel}</div>`
                });
                const pillMarker = L.marker(anchorPt, {
                    icon: pillIcon,
                    zIndexOffset: isSelected ? 750 : 650
                }).addTo(this.routingControl);
                pillMarker.on('click', (e) => {
                    L.DomEvent.stopPropagation(e);
                    this.chonTuyenDuong(idx);
                });
            });
        }

        // Điểm neo đích gọn gàng
        L.circleMarker(destPt, {
            radius: 5.5,
            color: '#FFFFFF',
            weight: 2.5,
            fillColor: '#10B981',
            fillOpacity: 1,
            interactive: false
        }).addTo(this.routingControl);

        // 5. Căn khung bản đồ tránh bảng 2 bên khi mới tải tuyến
        this.activeRouteBounds = bounds;
        if (opts.fitAll) {
            this.canKhungLoTrinhTranhChe(bounds);
        }

        // 6. Cập nhật số liệu & danh sách chỉ dẫn tiếng Việt cho tuyến đang chọn (tuyến gợi ý chỉ hiển thị trên bản đồ)
        const met = active.khoangCachMet || 0;
        document.getElementById('dirTotalDist').textContent = met < 1000 ? `${met} m` : `${active.khoangCachKm} km`;
        document.getElementById('dirTotalTime').textContent = `${active.thoiGianPhut} phút`;

        const steps = active.cacBuocChiDan || [];
        document.getElementById('dirStepsList').innerHTML = steps.map((s, idx) => {
            const isFirst = idx === 0;
            const isLast = idx === steps.length - 1;
            const dotCls = isLast
                ? 'bg-emerald-600 text-white shadow-sm'
                : (isFirst ? 'bg-primary-600 text-white shadow-sm' : 'bg-primary-50 text-primary-700 border border-primary-200');
            const clickAttr = (Array.isArray(s.viTri) && s.viTri.length >= 2)
                ? `onclick="webgisApp.focusMapPoint(${Number(s.viTri[1])}, ${Number(s.viTri[0])})"`
                : '';
            const cursorCls = clickAttr ? 'cursor-pointer' : '';
            return `
                <div ${clickAttr} class="relative flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50/90 hover:bg-primary-50/50 border border-slate-200/80 text-xs transition ${cursorCls}">
                    <span class="w-5 h-5 rounded-full ${dotCls} font-bold text-[10.5px] flex items-center justify-center shrink-0 mt-0.5 tabular-nums">${s.thuTu}</span>
                    <span class="text-slate-700 leading-relaxed">${this.esc(s.moTaTiengViet)}</span>
                </div>
            `;
        }).join('');
    }

    khoangCachMet2Diem(p1, p2) {
        const latRad = ((p1[0] + p2[0]) / 2) * Math.PI / 180;
        const dy = (p2[0] - p1[0]) * 111320;
        const dx = (p2[1] - p1[1]) * 111320 * Math.cos(latRad);
        return Math.hypot(dx, dy);
    }

    /**
     * Khử nhiễu điểm trùng & bo tròn nhẹ góc giao lộ bằng đường cong Bézier bậc 2 (bán kính tối đa ~8m),
     * loại bỏ góc nhọn kỳ lạ tại nút giao mà vẫn bám sát tuyệt đối lòng đường.
     */
    lamMuotGocTuyenDuong(rawPts) {
        if (!Array.isArray(rawPts) || rawPts.length < 3) return rawPts;

        // Bước 1: Lọc bỏ các đỉnh trùng hoặc siêu gần (< 1.2m)
        const pts = [rawPts[0]];
        for (let i = 1; i < rawPts.length - 1; i++) {
            if (this.khoangCachMet2Diem(pts[pts.length - 1], rawPts[i]) >= 1.2) {
                pts.push(rawPts[i]);
            }
        }
        pts.push(rawPts[rawPts.length - 1]);
        if (pts.length < 3) return pts;

        // Bước 2: Bo cong nhẹ các đỉnh ngoặt (> 18°) bằng Bézier bậc 2 (bán kính <= 8m, <= 28% chiều dài cạnh)
        const out = [pts[0]];
        for (let i = 1; i < pts.length - 1; i++) {
            const A = pts[i - 1];
            const P = pts[i];
            const B = pts[i + 1];

            const cosLat = Math.cos((P[0] * Math.PI) / 180);
            const v1x = (A[1] - P[1]) * 111320 * cosLat;
            const v1y = (A[0] - P[0]) * 111320;
            const v2x = (B[1] - P[1]) * 111320 * cosLat;
            const v2y = (B[0] - P[0]) * 111320;

            const len1 = Math.hypot(v1x, v1y);
            const len2 = Math.hypot(v2x, v2y);

            if (len1 < 3.5 || len2 < 3.5) {
                out.push(P);
                continue;
            }

            // Góc chuyển hướng giữa đoạn đi vào (P - A) và đoạn đi ra (B - P)
            const inX = -v1x / len1;
            const inY = -v1y / len1;
            const outX = v2x / len2;
            const outY = v2y / len2;
            const dot = Math.max(-1, Math.min(1, inX * outX + inY * outY));
            const turnDeg = Math.acos(dot) * (180 / Math.PI);

            if (turnDeg < 18 || turnDeg > 172) {
                out.push(P);
                continue;
            }

            const trimM = Math.min(8.5, len1 * 0.28, len2 * 0.28);
            const r1 = trimM / len1;
            const r2 = trimM / len2;

            const Q1 = [P[0] + (A[0] - P[0]) * r1, P[1] + (A[1] - P[1]) * r1];
            const Q2 = [P[0] + (B[0] - P[0]) * r2, P[1] + (B[1] - P[1]) * r2];

            const segments = turnDeg >= 60 ? 5 : 3;
            for (let k = 0; k <= segments; k++) {
                const t = k / segments;
                const mt = 1 - t;
                const lat = mt * mt * Q1[0] + 2 * mt * t * P[0] + t * t * Q2[0];
                const lng = mt * mt * Q1[1] + 2 * mt * t * P[1] + t * t * Q2[1];
                out.push([lat, lng]);
            }
        }
        out.push(pts[pts.length - 1]);
        return out;
    }

    /**
     * Vẽ đường chấm nối mượt từ vị trí thực tế (chấm xanh người dùng / chân marker điểm đích) ra điểm bám lòng đường.
     */
    veDuongChamNoiLongDuong(ptA, ptB) {
        if (!ptA || !ptB) return;
        const dist = this.khoangCachMet2Diem(ptA, ptB);
        if (dist < 2.5) return;

        L.polyline([ptA, ptB], {
            color: '#FFFFFF',
            weight: 6,
            opacity: 0.85,
            lineCap: 'round',
            dashArray: '1, 9',
            smoothFactor: 0,
            interactive: false
        }).addTo(this.routingControl);

        L.polyline([ptA, ptB], {
            color: '#475569',
            weight: 3.5,
            opacity: 0.9,
            lineCap: 'round',
            dashArray: '1, 9',
            smoothFactor: 0,
            interactive: false
        }).addTo(this.routingControl);

        L.circleMarker(ptB, {
            radius: 3.8,
            color: '#2E72C6',
            weight: 2,
            fillColor: '#FFFFFF',
            fillOpacity: 1,
            interactive: false
        }).addTo(this.routingControl);
    }

    /**
     * Tính toán vùng đệm trái/phải theo kích thước thực tế của bảng Bộ lọc và bảng Chỉ đường
     * để khung tuyến đường nằm trọn vẹn giữa khoảng trống nhìn thấy được trên bản đồ.
     */
    canKhungLoTrinhTranhChe(bounds) {
        if (!this.leafletMap || !bounds || !bounds.isValid()) return;
        const mapEl = document.getElementById('publicMap');
        const mapW = mapEl ? mapEl.clientWidth : window.innerWidth;

        const leftPanel = document.getElementById('publicPanel');
        const rightPanel = document.getElementById('directionsPanel');

        let leftPad = 48;
        if (leftPanel && !leftPanel.classList.contains('hidden')) {
            leftPad = Math.round(leftPanel.getBoundingClientRect().width) + 32;
        }

        let rightPad = 48;
        if (rightPanel && !rightPanel.classList.contains('hidden')) {
            rightPad = Math.round(rightPanel.getBoundingClientRect().width) + 32;
        }

        // Bảo vệ khi màn hình nhỏ để vùng nhìn tối thiểu còn rộng >= 160px
        const maxTotalPad = Math.max(80, mapW - 160);
        if (leftPad + rightPad > maxTotalPad) {
            const scale = maxTotalPad / (leftPad + rightPad);
            leftPad = Math.round(leftPad * scale);
            rightPad = Math.round(rightPad * scale);
        }

        this.leafletMap.fitBounds(bounds, {
            paddingTopLeft: [leftPad, 52],
            paddingBottomRight: [rightPad, 70],
            maxZoom: 17,
            animate: true
        });
    }

    /**
     * UC03: Vẽ 4 thẻ KPI, Biểu đồ cột (Chart.js), Bảng xếp hạng Phường/Xã & Bản đồ mật độ Choropleth + Legend cho ADMIN và BANK.
     */
    veBieuDoCotVaMatDoATM(dsTK, geoMatDo, scope = 'admin') {
        this.statsCache[scope] = { dsTK, geoMatDo };
        const metric = document.getElementById(`${scope}StatsMetric`)?.value || 'COUNT';

        const summaryEl = document.getElementById(`${scope}StatsSummary`);
        if (summaryEl && dsTK) {
            summaryEl.innerHTML = `Tổng cộng <strong class="text-slate-800">${dsTK.tongSoTruATM} trụ ATM</strong> phân bố trên <strong class="text-primary-600">${dsTK.soXaPhuongCoATM}/${dsTK.tongSoXaPhuong}</strong> Phường/Xã`;
        }

        const rows = dsTK?.duLieuXaPhuong || [];
        const totalAtm = dsTK?.tongSoTruATM || 0;
        const covCount = dsTK?.soXaPhuongCoATM || 0;
        const totalWards = dsTK?.tongSoXaPhuong || rows.length || 103;
        const covPct = totalWards > 0 ? ((covCount / totalWards) * 100).toFixed(1) : '0.0';

        // Cập nhật 4 thẻ KPI tổng quan
        const elTotal = document.getElementById(`${scope}KpiTotalAtm`);
        const elCov = document.getElementById(`${scope}KpiCoverage`);
        const elCovBar = document.getElementById(`${scope}KpiCoverageBar`);
        const elTop = document.getElementById(`${scope}KpiTopWard`);
        const elTopVal = document.getElementById(`${scope}KpiTopWardVal`);
        const elPeak = document.getElementById(`${scope}KpiPeakDensity`);
        const elPeakWard = document.getElementById(`${scope}KpiPeakDensityWard`);

        if (elTotal) elTotal.textContent = totalAtm.toLocaleString('vi-VN');
        if (elCov) elCov.innerHTML = `${covCount} <span class="text-sm font-semibold text-slate-400">/ ${totalWards}</span> <span class="text-xs font-semibold text-emerald-600 ml-1">(${covPct}%)</span>`;
        if (elCovBar) elCovBar.style.width = `${Math.min(100, parseFloat(covPct))}%`;

        const topWard = rows[0];
        if (elTop && elTopVal) {
            elTop.textContent = topWard ? topWard.xpTen : '--';
            elTopVal.textContent = topWard ? `${topWard.tongSoATM} trụ ATM (${topWard.xpDienTichKm2} km²)` : '0 trụ ATM';
        }

        const peakDensityWard = rows.reduce((best, r) => (!best || r.matDoATMTrenKm2 > best.matDoATMTrenKm2 ? r : best), null);
        if (elPeak && elPeakWard) {
            elPeak.textContent = peakDensityWard ? `${peakDensityWard.matDoATMTrenKm2} trụ/km²` : '0 trụ/km²';
            elPeakWard.textContent = peakDensityWard ? `${peakDensityWard.xpTen} (${peakDensityWard.tongSoATM} trụ)` : '--';
        }

        // 1. Vẽ Biểu đồ cột chồng (Stacked Bar Chart) theo từng Ngân hàng trên từng Phường/Xã
        const activeRows = rows.filter((r) => r.tongSoATM > 0);
        const zeroSample = rows.filter((r) => r.tongSoATM === 0).slice(0, Math.max(0, 10 - activeRows.length));
        const chartRows = (activeRows.length > 0 ? [...activeRows, ...zeroSample] : rows).slice(0, 12);

        const banks = dsTK?.nganHangs || [];
        const wrap = document.getElementById(`${scope}StatsChartWrap`);
        if (wrap) wrap.style.width = '100%';

        const ctx = document.getElementById(`${scope}StatsChart`).getContext('2d');
        if (this.statsCharts[scope]) {
            this.statsCharts[scope].destroy();
        }

        const fallbackColors = ['#006B3F', '#00524E', '#9B1C31', '#005993', '#034EA2', '#C8102E', '#1D4ED8', '#D97706'];
        const datasets = banks.map((b, idx) => ({
            label: b.NH_TenVietTat,
            backgroundColor: this.bankByCode[b.NH_Ma]?.mauSac || fallbackColors[idx % fallbackColors.length],
            borderColor: '#FFFFFF',
            borderWidth: 1,
            borderRadius: 4,
            maxBarThickness: 34,
            data: chartRows.map((r) => r.chiTietTheoNganHang?.[b.NH_Ma] || 0)
        }));

        this.statsCharts[scope] = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: chartRows.map((r) => r.xpTen.replace('Phường ', 'P. ').replace('Xã ', 'X. ')),
                datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'start',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 12,
                            color: '#334155',
                            font: { size: 11, weight: '500', family: 'Inter, sans-serif' }
                        }
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(15, 23, 42, 0.94)',
                        titleColor: '#F8FAFC',
                        bodyColor: '#E2E8F0',
                        borderColor: 'rgba(148, 163, 184, 0.25)',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 10
                    }
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        border: { color: '#CBD5E1' },
                        ticks: { color: '#475569', font: { size: 10.5, family: 'Inter, sans-serif' } }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(148, 163, 184, 0.22)' },
                        ticks: { precision: 0, color: '#64748B', font: { size: 11, family: 'Inter, sans-serif' } }
                    }
                }
            }
        });

        // 2. Bảng xếp hạng chi tiết theo Phường/Xã (bấm để phóng to trên bản đồ)
        const tableBody = document.getElementById(`${scope}StatsTableBody`);
        if (tableBody) {
            const displayRows = activeRows.length > 0 ? [...activeRows, ...rows.filter((r) => r.tongSoATM === 0).slice(0, 15)] : rows.slice(0, 25);
            tableBody.innerHTML = displayRows.map((r, idx) => {
                const rankBadge = idx < 3 && r.tongSoATM > 0
                    ? `<span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-primary-50 border border-primary-200/80 text-primary-700 font-bold text-[10.5px] tabular-nums">${idx + 1}</span>`
                    : `<span class="text-slate-400 font-medium pl-1.5 tabular-nums">${idx + 1}</span>`;
                return `
                    <tr onclick="webgisApp.focusChoroplethWard('${scope}', '${this.escJs(r.xpMa)}')" class="hover:bg-primary-50/70 cursor-pointer transition">
                        <td class="py-2 px-3">${rankBadge}</td>
                        <td class="py-2 px-3 font-semibold text-slate-800">
                            ${this.esc(r.xpTen)}
                            <span class="ml-1.5 px-1.5 py-0.5 rounded-md bg-slate-100 border border-slate-200/70 text-[10px] font-medium text-slate-500">${this.esc(r.xpCapHanhChinh)}</span>
                        </td>
                        <td class="py-2 px-3 text-right text-slate-500 tabular-nums">${Number(r.xpDienTichKm2).toFixed(2)} km²</td>
                        <td class="py-2 px-3 text-right font-bold tabular-nums ${r.tongSoATM > 0 ? 'text-primary-700' : 'text-slate-400'}">${r.tongSoATM}</td>
                        <td class="py-2 px-3 text-right text-slate-600 tabular-nums">${r.matDoATMTrenKm2}</td>
                    </tr>
                `;
            }).join('');
        }

        // 3. Vẽ Bản đồ mật độ Choropleth + Bảng chú giải (Legend)
        this.veChoroplethScope(scope, geoMatDo, metric);
    }

    veChoroplethScope(scope, geoMatDo, metric = 'COUNT') {
        let mapObj = this.statsMaps[scope];
        if (!mapObj) {
            mapObj = L.map(`${scope}StatsMap`).setView([9.88, 105.77], 9.5);
            this.taoLopNenSang().addTo(mapObj);
            this.themNutViTriHienTai(mapObj, { position: 'topleft', zoom: 13 });
            this.statsMaps[scope] = mapObj;
        }
        mapObj.invalidateSize();

        if (this.statsGeoLayers[scope]) mapObj.removeLayer(this.statsGeoLayers[scope]);
        if (this.statsLegends[scope]) mapObj.removeControl(this.statsLegends[scope]);
        if (this.statsHuds[scope]) mapObj.removeControl(this.statsHuds[scope]);
        this.statsWardLayers[scope] = {};
        if (!geoMatDo || !geoMatDo.features) return;

        const hud = L.control({ position: 'bottomleft' });
        hud.onAdd = () => {
            const div = L.DomUtil.create('div', 'choropleth-hud');
            div.id = `${scope}ChoroplethHud`;
            div.innerHTML = `<div class="font-bold text-slate-800">Rê chuột vào Phường/Xã</div><div class="text-[11px] text-slate-500 mt-0.5">Xem số lượng Trụ ATM và mật độ chi tiết</div>`;
            return div;
        };
        hud.addTo(mapObj);
        this.statsHuds[scope] = hud;

        const updateHud = (p = null) => {
            const el = document.getElementById(`${scope}ChoroplethHud`);
            if (!el) return;
            if (!p) {
                el.innerHTML = `<div class="font-bold text-slate-800">Rê chuột vào Phường/Xã</div><div class="text-[11px] text-slate-500 mt-0.5">Để xem số lượng Trụ ATM, diện tích và mật độ chi tiết</div>`;
                return;
            }
            const breakdown = Object.entries(p.chiTietTheoNganHang || {})
                .filter(([, c]) => c > 0)
                .map(([nhMa, c]) => `<span class="inline-block bg-slate-100 px-1.5 py-0.5 rounded text-[10.5px] font-medium text-slate-700 mr-1 mb-1">${this.esc(this.bankByCode[nhMa]?.NH_TenVietTat || nhMa)}: <strong>${c}</strong></span>`)
                .join('');
            el.innerHTML = `
                <div class="font-bold text-slate-900 text-xs">${this.esc(p.xpTen)}</div>
                <div class="mt-1 flex items-center justify-between gap-3 text-[11px]">
                    <span>Số trụ ATM: <strong class="text-primary-700">${p.soLuongATM}</strong></span>
                    <span>Diện tích: <strong>${p.xpDienTichKm2} km²</strong></span>
                </div>
                <div class="text-[11px] mt-0.5">Mật độ: <strong>${p.matDoATMTrenKm2} trụ/km²</strong></div>
                ${breakdown ? `<div class="mt-1.5 pt-1.5 border-t border-slate-100">${breakdown}</div>` : '<div class="mt-1 text-[10.5px] text-slate-400">Chưa có trụ ATM tại khu vực này</div>'}
            `;
        };

        const getDensityColor = (val) => {
            if (metric === 'DENSITY') {
                return val >= 2.0 ? '#1E5294' :
                       val >= 1.0 ? '#3A82D0' :
                       val >= 0.3 ? '#7CB1E6' :
                       val > 0    ? '#CBE2F7' : '#F8FAFC';
            }
            return val >= 5 ? '#1E5294' :
                   val >= 3 ? '#3A82D0' :
                   val >= 2 ? '#7CB1E6' :
                   val >= 1 ? '#CBE2F7' : '#F8FAFC';
        };

        const geoLayer = L.geoJSON(geoMatDo, {
            style: (feat) => {
                const p = feat.properties;
                const val = metric === 'DENSITY' ? parseFloat(p.matDoATMTrenKm2 || 0) : parseInt(p.soLuongATM || 0, 10);
                return {
                    color: '#475569',
                    weight: 1.0,
                    fillColor: getDensityColor(val),
                    fillOpacity: 0.78
                };
            },
            onEachFeature: (feat, layer) => {
                const p = feat.properties;
                this.statsWardLayers[scope][p.xpMa] = layer;
                const breakdown = Object.entries(p.chiTietTheoNganHang || {})
                    .filter(([, c]) => c > 0)
                    .map(([nhMa, c]) => `${this.esc(this.bankByCode[nhMa]?.NH_TenVietTat || nhMa)}: <strong>${c}</strong>`)
                    .join(' • ');

                const tipHtml = `
                    <div class="text-xs">
                        <div class="font-bold text-slate-900">${this.esc(p.xpTen)}</div>
                        <div>Tổng số trụ ATM: <strong>${p.soLuongATM}</strong></div>
                        <div>Mật độ: <strong>${p.matDoATMTrenKm2} trụ/km²</strong> (${p.xpDienTichKm2} km²)</div>
                        ${breakdown ? `<div class="mt-1 text-[11px] text-slate-600">${breakdown}</div>` : '<div class="mt-1 text-[11px] text-slate-400">Chưa có trụ ATM</div>'}
                    </div>
                `;
                layer.bindPopup(`<div class="p-3">${tipHtml}</div>`);
                layer.on({
                    mouseover: (e) => {
                        e.target.setStyle({ weight: 2.4, color: '#0F172A', fillOpacity: 0.92 });
                        e.target.bringToFront();
                        updateHud(p);
                    },
                    mouseout: (e) => {
                        geoLayer.resetStyle(e.target);
                    }
                });
            }
        }).addTo(mapObj);

        if (geoMatDo.features.length > 0) {
            this.lamMoiKichThuocBanDo(mapObj, () => {
                mapObj.fitBounds(geoLayer.getBounds(), { padding: [14, 14] });
            });
        }

        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = () => {
            const div = L.DomUtil.create('div', 'map-legend');
            if (metric === 'DENSITY') {
                div.innerHTML = `
                    <div class="font-bold mb-1 text-slate-800">Mật độ (Trụ/km²)</div>
                    <div><i style="background:#F8FAFC"></i> 0</div>
                    <div><i style="background:#CBE2F7"></i> &gt; 0 – &lt; 0.3</div>
                    <div><i style="background:#7CB1E6"></i> 0.3 – &lt; 1.0</div>
                    <div><i style="background:#3A82D0"></i> 1.0 – &lt; 2.0</div>
                    <div><i style="background:#1E5294"></i> &ge; 2.0</div>
                `;
            } else {
                div.innerHTML = `
                    <div class="font-bold mb-1 text-slate-800">Số lượng Trụ ATM</div>
                    <div><i style="background:#F8FAFC"></i> 0 trụ</div>
                    <div><i style="background:#CBE2F7"></i> 1 trụ</div>
                    <div><i style="background:#7CB1E6"></i> 2 trụ</div>
                    <div><i style="background:#3A82D0"></i> 3 – 4 trụ</div>
                    <div><i style="background:#1E5294"></i> &ge; 5 trụ</div>
                `;
            }
            return div;
        };
        legend.addTo(mapObj);

        this.statsGeoLayers[scope] = geoLayer;
        this.statsLegends[scope] = legend;
    }

    focusChoroplethWard(scope, xpMa) {
        const mapObj = this.statsMaps[scope];
        const layer = this.statsWardLayers[scope]?.[xpMa];
        if (!mapObj || !layer) return;
        mapObj.fitBounds(layer.getBounds(), { padding: [40, 40], maxZoom: 14 });
        layer.openPopup();
    }

    resetChoroplethBounds(scope) {
        const mapObj = this.statsMaps[scope];
        const geoLayer = this.statsGeoLayers[scope];
        if (mapObj && geoLayer) {
            mapObj.closePopup();
            mapObj.fitBounds(geoLayer.getBounds(), { padding: [14, 14] });
        }
    }

    // =========================================================================
    // 2. KHỞI ĐỘNG HỆ THỐNG & GIAO TIẾP REST API
    // =========================================================================

    async khoiDong() {
        if (window.lucide) lucide.createIcons();
        this.initSmartSelects();

        // Hiển thị thông báo flash từ Laravel Session (nếu có sau redirect MPA)
        const flash = this.pageConfig?.flash || {};
        if (flash.success) this.toast(flash.success);
        if (flash.warning) this.toast(flash.warning);
        if (flash.error) this.toast(flash.error);

        // Xóa dữ liệu phiên cũ trong localStorage (nếu còn sót từ bản SPA cũ)
        try { localStorage.removeItem('cantho_bankmap_jwt'); } catch {}

        switch (this.pageId) {
            case 'public-map':
                this.khoiTaoBanDoCanTho();
                await this.taiDanhMucHeThong();
                await this.applyPublicFilters();
                break;

            case 'login':
                break;

            case 'register':
                await this.taiDanhMucHeThong();
                this.initRegisterPage();
                break;

            case 'bank-pgd':
                await this.taiDanhMucHeThong();
                await this.renderBankPgd();
                break;

            case 'bank-atm':
                await this.taiDanhMucHeThong();
                await this.loadBankPgdListOnly();
                await this.renderBankAtm();
                break;

            case 'bank-fees':
                await this.taiDanhMucHeThong();
                await this.renderBankFees();
                break;

            case 'bank-info':
                await this.taiDanhMucHeThong();
                this.renderBankInfo();
                break;

            case 'bank-stats':
                await this.taiDanhMucHeThong();
                await this.renderStatsSection('bank');
                break;

            case 'admin-approval':
                await this.taiDanhMucHeThong();
                await this.renderAdminApprovalTable();
                break;

            case 'admin-stats':
                await this.taiDanhMucHeThong();
                await this.renderStatsSection('admin');
                break;

            default:
                if (document.getElementById('publicMap')) {
                    this.khoiTaoBanDoCanTho();
                    await this.taiDanhMucHeThong();
                    await this.applyPublicFilters();
                }
                break;
        }

        if (window.lucide) lucide.createIcons();
    }

    async api(url, options = {}) {
        const headers = Object.assign({ Accept: 'application/json' }, options.headers || {});
        if (this.phien?.token) {
            headers.Authorization = `Bearer ${this.phien.token}`;
        }
        if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(options.body);
        }
        const res = await fetch(url, Object.assign({}, options, { headers }));
        const json = await res.json().catch(() => ({}));
        if (res.status === 401 && (this.pageId.startsWith('bank-') || this.pageId.startsWith('admin-'))) {
            window.location.href = this.pageConfig?.routes?.login || '/dang-nhap';
            throw new Error(json.thongBao || 'Phiên đăng nhập đã hết hạn.');
        }
        if (!res.ok || json.thanhCong === false) {
            const err = new Error(json.thongBao || `Lỗi yêu cầu máy chủ (${res.status})`);
            err.status = res.status;
            err.payload = json;
            throw err;
        }
        return json;
    }

    async taiDanhMucHeThong() {
        const res = await this.api('/api/danh-muc');
        this.danhMuc = res.duLieu;
        this.bankByCode = {};
        this.danhMuc.nganHangs.forEach((b) => {
            this.bankByCode[b.NH_Ma] = b;
        });
        if (this.selectedBanks.size === 0) {
            this.danhMuc.nganHangs.forEach((b) => this.selectedBanks.add(b.NH_Ma));
        }
        this.populateSharedDropdowns();
        if (document.getElementById('publicBankFilterList')) {
            this.renderPublicBankList();
        }
    }

    populateSharedDropdowns() {
        const { nganHangs, xaPhuongs, loaiGiaoDichs } = this.danhMuc;

        const wardOpts = xaPhuongs.map((w) => `<option value="${this.esc(w.XP_Ma)}">${this.esc(w.XP_Ten)}</option>`).join('');
        ['regWard', 'pgdFormWard', 'atmFormWard', 'infoWard'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.innerHTML = wardOpts;
        });

        if (document.getElementById('filterAdminLevel') && document.getElementById('filterWardSelect')) {
            this.onAdminLevelChange(false);
        }

        const bankOpts = nganHangs.map((b) => `<option value="${this.esc(b.NH_Ma)}">${this.esc(b.NH_TenVietTat)} - ${this.esc(b.NH_TenDayDu)}</option>`).join('');
        const bankShortOpts = nganHangs.map((b) => `<option value="${this.esc(b.NH_Ma)}">${this.esc(b.NH_TenVietTat)}</option>`).join('');

        const searchBankSel = document.getElementById('searchBankSelect');
        if (searchBankSel) searchBankSel.innerHTML = bankOpts;

        const searchCardSel = document.getElementById('searchCardIssuer');
        if (searchCardSel) searchCardSel.innerHTML = bankOpts;

        const adminFilter = document.getElementById('adminStatsBankFilter');
        if (adminFilter) {
            adminFilter.innerHTML = `<option value="">Tất cả ngân hàng</option>${bankShortOpts}`;
        }

        const searchTxSel = document.getElementById('searchTxType');
        if (searchTxSel) {
            searchTxSel.innerHTML = loaiGiaoDichs
                .map((l) => `<option value="${this.esc(l.LGD_Ma)}">${this.esc(l.LGD_Ten)}</option>`)
                .join('');
        }
    }

    // =========================================================================
    // 3. XÁC THỰC & ĐĂNG KÝ NGÂN HÀNG (UC01, UC04, UC09)
    // =========================================================================

    fillLogin(u, p) {
        const userEl = document.getElementById('loginUser');
        const passEl = document.getElementById('loginPass');
        if (userEl) userEl.value = u;
        if (passEl) passEl.value = p;
    }

    // UC04: Khởi tạo trang Đăng ký Ngân hàng kèm bản đồ UC09 (MPA)
    initRegisterPage() {
        const previewPgd = document.getElementById('regPreviewPgd');
        const previewAtm = document.getElementById('regPreviewAtm');
        if (previewPgd) previewPgd.innerHTML = this.buildBankSvg('PGD', 'NEW', '#2563EB');
        if (previewAtm) previewAtm.innerHTML = this.buildBankSvg('ATM', 'NEW', '#2563EB');

        const mapEl = document.getElementById('regMap');
        if (!mapEl) return;

        const cfg = window.GIS_CONFIG || { lat: 10.0342, lng: 105.7876 };
        const lat = cfg.lat || 10.0342;
        const lng = cfg.lng || 105.7876;

        setTimeout(() => {
            const regSyncCfg = {
                formKey: 'reg',
                getMap: () => this.regMap,
                getMarker: () => this.regMarker,
                latId: 'regLat',
                lngId: 'regLng',
                houseId: 'regHouse',
                streetId: 'regStreet',
                wardId: 'regWard',
                hintId: 'regGeoHint'
            };
            if (!this.regMap) {
                this.regMap = L.map('regMap', { zoomControl: false }).setView([lat, lng], 14);
                L.control.zoom({ position: 'bottomright' }).addTo(this.regMap);
                this.taoLopNenChinh().addTo(this.regMap);
                this.regMarker = L.marker([lat, lng], { draggable: true }).addTo(this.regMap);
                const onPick = (la, ln) => this.autoFillCoordinatesToFields(la, ln, {
                    ...regSyncCfg,
                    marker: this.regMarker
                });
                this.themNutViTriHienTai(this.regMap, {
                    position: 'bottomright',
                    title: 'Lấy vị trí hiện tại cho trụ sở Ngân hàng',
                    onLocated: onPick
                });
                this.batCheDoChamToaDo(onPick, this.regMap);
                this.regMarker.on('dragend', (e) => {
                    const p = e.target.getLatLng();
                    onPick(p.lat, p.lng);
                });
            }
            this.bindAddressToMapSync('reg', regSyncCfg);
            this.lamMoiKichThuocBanDo(this.regMap);
            this.autoFillCoordinatesToFields(lat, lng, {
                ...regSyncCfg,
                marker: this.regMarker
            });
        }, 100);
    }

    async submitRegisterBank() {
        const errEl = document.getElementById('regErrorMsg');
        const okEl = document.getElementById('regSuccessMsg');
        const okText = document.getElementById('regSuccessText');
        if (errEl) errEl.classList.add('hidden');
        if (okEl) okEl.classList.add('hidden');

        const shortName = document.getElementById('regShort').value.trim().toUpperCase();
        const fullName = document.getElementById('regFull').value.trim();
        const phone = document.getElementById('regPhone').value.replace(/\s+/g, '');
        const house = document.getElementById('regHouse').value.trim();
        const street = document.getElementById('regStreet').value.trim();
        const repName = document.getElementById('regRepName').value.trim();
        const repEmail = document.getElementById('regRepEmail').value.trim();
        const username = document.getElementById('regUsername').value.trim();
        const password = document.getElementById('regPassword').value;
        const lat = document.getElementById('regLat').value;
        const lng = document.getElementById('regLng').value;

        if (!shortName || !fullName || !phone || !repName || !repEmail || !username || !password) {
            errEl.textContent = 'Vui lòng điền đầy đủ các thông tin bắt buộc (*).';
            errEl.classList.remove('hidden');
            return;
        }

        const fd = new FormData();
        fd.append('nhMa', shortName.replace(/[^A-Z0-9]/g, '').slice(0, 20));
        fd.append('nhTenVietTat', shortName);
        fd.append('nhTenDayDu', fullName);
        fd.append('soDienThoai', phone);
        fd.append('soNha', house);
        fd.append('tenDuong', street);
        fd.append('hoTenDaiDien', repName);
        fd.append('email', repEmail);
        fd.append('tenDangNhap', username);
        fd.append('matKhau', password);
        fd.append('viDo', lat);
        fd.append('kinhDo', lng);

        const fPgd = document.getElementById('regFilePgd').files[0];
        const fAtm = document.getElementById('regFileAtm').files[0];
        if (fPgd) fd.append('iconPGD', fPgd);
        if (fAtm) fd.append('iconATM', fAtm);

        try {
            const res = await this.api('/api/ngan-hang/dang-ky', { method: 'POST', body: fd });
            ['regShort', 'regFull', 'regPhone', 'regHouse', 'regRepName', 'regRepEmail', 'regUsername'].forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.value = '';
            });
            document.getElementById('regFilePgd').value = '';
            document.getElementById('regFileAtm').value = '';
            if (okEl && okText) {
                okText.textContent = res.thongBao;
                okEl.classList.remove('hidden');
            }
            this.toast(res.thongBao);
        } catch (err) {
            errEl.textContent = err.message;
            errEl.classList.remove('hidden');
        }
    }

    // UC09 (Chiều 1: Pointer bản đồ -> Form): Gọi API PostGIS ST_Contains + Nominatim điền tự động Địa chỉ
    async autoFillCoordinatesToFields(lat, lng, cfg) {
        const formKey = cfg.formKey || null;
        if (formKey) {
            if (this._addrSyncTimers[formKey]) {
                clearTimeout(this._addrSyncTimers[formKey]);
                this._addrSyncTimers[formKey] = null;
            }
            this._addrSyncSeq[formKey] = (this._addrSyncSeq[formKey] || 0) + 1;
        }

        if (cfg.marker) cfg.marker.setLatLng([lat, lng]);
        if (cfg.latId) document.getElementById(cfg.latId).value = Number(lat).toFixed(6);
        if (cfg.lngId) document.getElementById(cfg.lngId).value = Number(lng).toFixed(6);
        if (cfg.latId === 'infoLat') {
            const pill = document.getElementById('infoCoordsPill');
            if (pill) pill.textContent = `${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`;
        }
        const hintEl = cfg.hintId ? document.getElementById(cfg.hintId) : null;
        if (hintEl) hintEl.textContent = 'Đang xác định tên đường và Phường/Xã...';

        try {
            const res = await this.api(`/api/dia-chi/tu-dong?viDo=${lat}&kinhDo=${lng}`);
            const d = res.duLieu || {};
            if (formKey) this._addrSyncSuppress[formKey] = true;
            try {
                if (cfg.wardId && d.xpMa) {
                    document.getElementById(cfg.wardId).value = d.xpMa;
                }
                if (cfg.streetId) {
                    document.getElementById(cfg.streetId).value = d.tenDuong || '';
                }
                if (cfg.houseId) {
                    const houseEl = document.getElementById(cfg.houseId);
                    if (d.soNha) {
                        houseEl.value = d.soNha;
                        houseEl.dataset.autoFilled = '1';
                    } else if (houseEl.dataset.autoFilled === '1') {
                        houseEl.value = '';
                        delete houseEl.dataset.autoFilled;
                    }
                }
            } finally {
                if (formKey) this._addrSyncSuppress[formKey] = false;
            }
            if (hintEl) {
                hintEl.innerHTML = `<span class="text-emerald-700 font-medium">✓ Vị trí thuộc: ${this.esc(d.tenDuong ? d.tenDuong + ', ' : '')}${this.esc(d.xpTen)}, TP. Cần Thơ</span>`;
            }
            return true;
        } catch (err) {
            const d = err?.payload?.duLieu || null;
            if (d) {
                if (formKey) this._addrSyncSuppress[formKey] = true;
                try {
                    if (cfg.streetId && d.tenDuong) {
                        document.getElementById(cfg.streetId).value = d.tenDuong;
                    }
                    if (cfg.houseId && d.soNha) {
                        const houseEl = document.getElementById(cfg.houseId);
                        houseEl.value = d.soNha;
                        houseEl.dataset.autoFilled = '1';
                    }
                } finally {
                    if (formKey) this._addrSyncSuppress[formKey] = false;
                }
            }
            if (hintEl) {
                hintEl.innerHTML = `<span class="text-red-600 font-medium">⚠ ${this.esc(err.message)}</span>`;
            }
            this.toast(err.message);
            return false;
        }
    }

    // Đồng bộ 2 chiều (Chiều 2: Form địa chỉ -> Pointer bản đồ): Gắn listener có debounce & chống vòng lặp
    bindAddressToMapSync(formKey, cfg) {
        if (this._addrSyncBound[formKey]) return;
        this._addrSyncBound[formKey] = true;

        const schedule = (delayMs) => {
            if (this._addrSyncSuppress[formKey]) return;
            if (this._addrSyncTimers[formKey]) {
                clearTimeout(this._addrSyncTimers[formKey]);
            }
            this._addrSyncTimers[formKey] = setTimeout(() => {
                this._addrSyncTimers[formKey] = null;
                this.syncMapFromAddressFields(formKey, cfg);
            }, delayMs);
        };

        const houseEl = cfg.houseId ? document.getElementById(cfg.houseId) : null;
        const streetEl = cfg.streetId ? document.getElementById(cfg.streetId) : null;
        const wardEl = cfg.wardId ? document.getElementById(cfg.wardId) : null;

        [houseEl, streetEl].forEach((el) => {
            if (!el) return;
            el.addEventListener('input', () => {
                if (el === houseEl) delete el.dataset.autoFilled;
                schedule(700);
            });
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    schedule(0);
                }
            });
            el.addEventListener('change', () => schedule(120));
        });

        if (wardEl) {
            wardEl.addEventListener('change', () => schedule(0));
        }
    }

    async syncMapFromAddressFields(formKey, cfg) {
        if (this._addrSyncSuppress[formKey]) return;
        const map = cfg.getMap ? cfg.getMap() : null;
        const marker = cfg.getMarker ? cfg.getMarker() : null;
        if (!map || !marker) return;

        const soNha = cfg.houseId ? (document.getElementById(cfg.houseId)?.value || '').trim() : '';
        const tenDuong = cfg.streetId ? (document.getElementById(cfg.streetId)?.value || '').trim() : '';
        const xpMa = cfg.wardId ? (document.getElementById(cfg.wardId)?.value || '').trim() : '';

        if (!tenDuong && !xpMa) return;

        const seq = (this._addrSyncSeq[formKey] || 0) + 1;
        this._addrSyncSeq[formKey] = seq;

        const hintEl = cfg.hintId ? document.getElementById(cfg.hintId) : null;
        if (hintEl) {
            hintEl.innerHTML = '<span class="text-primary-700 font-medium">⟳ Đang cập nhật ghim trên bản đồ theo địa chỉ...</span>';
        }

        try {
            const qs = new URLSearchParams({ soNha, tenDuong, xpMa }).toString();
            const res = await this.api(`/api/dia-chi/tim-toa-do?${qs}`);
            if (seq !== this._addrSyncSeq[formKey]) return;

            const d = res.duLieu || {};
            if (!d.timThay || typeof d.viDo !== 'number' || typeof d.kinhDo !== 'number') return;

            marker.setLatLng([d.viDo, d.kinhDo]);
            map.setView([d.viDo, d.kinhDo], d.zoom || 16, { animate: true });

            if (cfg.latId) document.getElementById(cfg.latId).value = Number(d.viDo).toFixed(6);
            if (cfg.lngId) document.getElementById(cfg.lngId).value = Number(d.kinhDo).toFixed(6);
            if (cfg.latId === 'infoLat') {
                const pill = document.getElementById('infoCoordsPill');
                if (pill) pill.textContent = `${Number(d.viDo).toFixed(5)}, ${Number(d.kinhDo).toFixed(5)}`;
            }

            if (cfg.wardId && d.xpMa) {
                const wardEl = document.getElementById(cfg.wardId);
                if (wardEl && wardEl.value !== d.xpMa) {
                    this._addrSyncSuppress[formKey] = true;
                    try {
                        wardEl.value = d.xpMa;
                    } finally {
                        this._addrSyncSuppress[formKey] = false;
                    }
                }
            }

            if (hintEl) {
                const isExact = d.timThayChinhXac && d.nguon !== 'tam_xa_phuong';
                const cls = isExact ? 'text-emerald-700' : 'text-amber-700';
                const sym = isExact ? '✓' : 'ℹ';
                hintEl.innerHTML = `<span class="${cls} font-medium">${sym} ${this.esc(d.thongBao || res.thongBao || '')}</span>`;
            }
        } catch (err) {
            if (seq !== this._addrSyncSeq[formKey]) return;
            if (hintEl) {
                hintEl.innerHTML = `<span class="text-amber-700 font-medium">⚠ ${this.esc(err.message)}</span>`;
            }
        }
    }

    // =========================================================================
    // 4. CHẾ ĐỘ KHÁCH HÀNG: BỘ LỌC, TÌM QUANH ĐÂY & CHỈ ĐƯỜNG (UC10..UC14)
    // =========================================================================

    setBasemap(type) {
        [this.tileGMap, this.tileGSat].forEach((l) => {
            if (l && this.leafletMap.hasLayer(l)) this.leafletMap.removeLayer(l);
        });
        if (type === 'gsat') this.tileGSat.addTo(this.leafletMap);
        else this.tileGMap.addTo(this.leafletMap);

        document.querySelectorAll('.bm-btn').forEach((btn) => {
            btn.classList.remove('bg-primary-600', 'text-white', 'shadow-sm');
            btn.classList.add('text-slate-600', 'hover:bg-slate-100');
        });
        const active = document.getElementById(`bmBtn-${type}`);
        if (active) {
            active.classList.add('bg-primary-600', 'text-white', 'shadow-sm');
            active.classList.remove('text-slate-600', 'hover:bg-slate-100');
        }
    }

    togglePublicPanel() {
        const panel = document.getElementById('publicPanel');
        const openBtn = document.getElementById('openPublicPanelBtn');
        const isHidden = panel.classList.toggle('hidden');
        openBtn.classList.toggle('hidden', !isHidden);
        openBtn.classList.toggle('flex', isHidden);
        setTimeout(() => {
            this.leafletMap.invalidateSize();
            if (this.activeRouteBounds && !document.getElementById('directionsPanel')?.classList.contains('hidden')) {
                this.canKhungLoTrinhTranhChe(this.activeRouteBounds);
            }
        }, 160);
    }

    switchPublicTab(tab) {
        document.getElementById('pubTab-filter').classList.toggle('hidden', tab !== 'filter');
        document.getElementById('pubTab-search').classList.toggle('hidden', tab !== 'search');

        ['filter', 'search'].forEach((t) => {
            const btn = document.getElementById(`pubTabBtn-${t}`);
            if (t === tab) {
                btn.classList.add('bg-white', 'text-primary-600', 'shadow-sm');
                btn.classList.remove('text-slate-600');
            } else {
                btn.classList.remove('bg-white', 'text-primary-600', 'shadow-sm');
                btn.classList.add('text-slate-600');
            }
        });
    }

    renderPublicBankList() {
        const container = document.getElementById('publicBankFilterList');
        container.innerHTML = this.danhMuc.nganHangs.map((b) => {
            const checked = this.selectedBanks.has(b.NH_Ma);
            return `
                <label class="bank-filter-row flex items-center justify-between p-2 rounded-xl border ${checked ? 'border-primary-200/80 bg-primary-50/35' : 'border-slate-200/80 bg-white'} hover:bg-slate-50 cursor-pointer transition">
                    <span class="flex items-center gap-2.5 min-w-0 flex-1">
                        <input type="checkbox" ${checked ? 'checked' : ''} onchange="webgisApp.toggleBankFilter('${this.esc(b.NH_Ma)}', this.checked)" class="rounded accent-primary-600 w-3.5 h-3.5 shrink-0">
                        <img src="${this.esc(b.NH_IconPGD)}" alt="" class="w-5 h-5 object-contain shrink-0">
                        <span class="text-xs font-medium text-slate-800 truncate"><strong>${this.esc(b.NH_TenVietTat)}</strong> <span class="text-slate-500">- ${this.esc(b.NH_TenDayDu)}</span></span>
                    </span>
                </label>
            `;
        }).join('');
    }

    toggleBankFilter(nhMa, checked) {
        if (checked) this.selectedBanks.add(nhMa);
        else this.selectedBanks.delete(nhMa);
        this.renderPublicBankList();
        this.applyPublicFilters();
    }

    selectAllBanks(flag) {
        this.selectedBanks.clear();
        if (flag) this.danhMuc.nganHangs.forEach((b) => this.selectedBanks.add(b.NH_Ma));
        this.renderPublicBankList();
        this.applyPublicFilters();
        if (!flag) this.toast('Hãy chọn ít nhất một ngân hàng để hiển thị trên bản đồ');
    }

    setPointTypeFilter(type) {
        this.filterPointType = type;
        document.querySelectorAll('.pt-btn').forEach((btn) => {
            btn.classList.remove('bg-white', 'text-primary-600', 'shadow-sm');
            btn.classList.add('text-slate-600');
        });
        const active = document.getElementById(`ptBtn-${type}`);
        active.classList.add('bg-white', 'text-primary-600', 'shadow-sm');
        active.classList.remove('text-slate-600');
        this.applyPublicFilters();
    }

    onAdminLevelChange(triggerApply = true) {
        const lv = document.getElementById('filterAdminLevel').value;
        const list = this.danhMuc.xaPhuongs.filter((w) => lv === 'ALL' || w.XP_CapHanhChinh === lv);
        document.getElementById('filterWardSelect').innerHTML =
            `<option value="ALL">Tất cả (${list.length} đơn vị)</option>` +
            list.map((w) => `<option value="${this.esc(w.XP_Ma)}">${this.esc(w.XP_Ten)}</option>`).join('');
        if (triggerApply) this.applyPublicFilters();
    }

    async applyPublicFilters() {
        this.wardLayer.clearLayers();
        this.radiusLayer.clearLayers();

        if (this.selectedBanks.size === 0) {
            this.veMarkerDiemGD([]);
            return;
        }

        const lv = document.getElementById('filterAdminLevel').value;
        const xpMa = document.getElementById('filterWardSelect').value;

        const qs = new URLSearchParams({
            nhMas: Array.from(this.selectedBanks).join(','),
            loaiDiem: this.filterPointType,
            capHC: lv === 'ALL' ? '' : lv,
            xpMa: xpMa === 'ALL' ? '' : xpMa,
        });

        try {
            const res = await this.api(`/api/ban-do/loc?${qs.toString()}`);
            this.veMarkerDiemGD(res.duLieu);

            const meta = res.duLieu?.meta || {};
            if (meta.ranhGioiXaPhuong) {
                const poly = L.geoJSON(meta.ranhGioiXaPhuong, {
                    style: { color: '#2563EB', weight: 2.5, fillColor: '#2563EB', fillOpacity: 0.08 }
                }).addTo(this.wardLayer);
                this.leafletMap.fitBounds(poly.getBounds(), { padding: [36, 36] });
                if ((res.duLieu?.features || []).length === 0) {
                    const wardName = meta.ranhGioiXaPhuong.properties?.xpTen || 'khu vực này';
                    this.toast(`Chưa có Phòng giao dịch hoặc Trụ ATM phù hợp tại ${wardName}`);
                }
            }
        } catch (err) {
            this.toast(err.message);
        }
    }

    resetPublicFilters() {
        this.filterPointType = 'ALL';
        this.selectedBanks = new Set(this.danhMuc.nganHangs.map((b) => b.NH_Ma));
        document.getElementById('filterAdminLevel').value = 'ALL';
        this.onAdminLevelChange(false);
        document.getElementById('filterWardSelect').value = 'ALL';
        this.renderPublicBankList();
        this.setPointTypeFilter('ALL');
        this.leafletMap.setView([10.0342, 105.7876], 13);
    }

    capNhatToaDoNguoiDung(lat, lng, pan = false) {
        this.viTriHienTai = { lat: parseFloat(lat.toFixed(6)), lng: parseFloat(lng.toFixed(6)) };
        if (this.leafletMap) {
            if (!this.userMarker) {
                const dotIcon = L.divIcon({ className: 'user-dot-marker', iconSize: [18, 18], iconAnchor: [9, 9] });
                this.userMarker = L.marker([lat, lng], {
                    icon: dotIcon,
                    draggable: true,
                    zIndexOffset: 900
                }).addTo(this.leafletMap);
                this.userMarker.bindTooltip('Vị trí của bạn (kéo để đổi)', { direction: 'top', offset: [0, -10] });
                this.userMarker.on('dragend', (e) => {
                    const p = e.target.getLatLng();
                    this.capNhatToaDoNguoiDung(p.lat, p.lng, false);
                    this.toast('Đã cập nhật vị trí xuất phát');
                });
            } else {
                this.userMarker.setLatLng([lat, lng]);
                if (!this.leafletMap.hasLayer(this.userMarker)) {
                    this.userMarker.addTo(this.leafletMap);
                }
            }
        }
        const lbl = document.getElementById('userPosCoordLabel');
        if (lbl) lbl.textContent = 'Đã đặt điểm xuất phát (kéo chấm xanh để đổi)';
        const locateBtn = document.getElementById('mapLocateBtn');
        if (locateBtn) locateBtn.classList.add('is-located');
        if (pan && !this.activeRouteTarget && this.leafletMap) this.leafletMap.setView([lat, lng], 15);

        // Tự động tính lại lộ trình nếu đang mở bảng chỉ đường
        const dirPanel = document.getElementById('directionsPanel');
        if (this.activeRouteTarget && dirPanel && !dirPanel.classList.contains('hidden')) {
            const { lat: dLat, lng: dLng, name, addr } = this.activeRouteTarget;
            this.showDirections(dLat, dLng, name, addr, { silentOpen: true });
        }
    }

    togglePickUserOrigin(force = null, opts = {}) {
        this.pickingUserOrigin = force !== null ? force : !this.pickingUserOrigin;
        if (!this.pickingUserOrigin && !opts.keepPending) {
            this.pendingOriginAction = null;
        }
        const btn = document.getElementById('btnPickUserOrigin');
        const mapEl = document.getElementById('publicMap');
        if (mapEl) mapEl.style.cursor = this.pickingUserOrigin ? 'crosshair' : '';
        if (btn) {
            btn.classList.toggle('bg-primary-600', this.pickingUserOrigin);
            btn.classList.toggle('hover:bg-primary-700', this.pickingUserOrigin);
            btn.classList.toggle('text-white', this.pickingUserOrigin);
            btn.classList.toggle('border-primary-600', this.pickingUserOrigin);
            btn.classList.toggle('shadow-sm', this.pickingUserOrigin);

            btn.classList.toggle('bg-white', !this.pickingUserOrigin);
            btn.classList.toggle('hover:bg-slate-50', !this.pickingUserOrigin);
            btn.classList.toggle('text-slate-700', !this.pickingUserOrigin);
            btn.classList.toggle('border-slate-300/90', !this.pickingUserOrigin);
        }
        if (this.pickingUserOrigin && !opts.silent) {
            this.toast('Chạm vào vị trí bất kỳ trên bản đồ để đặt điểm xuất phát của bạn');
        }
    }

    setSearchMode(mode) {
        this.searchMode = mode;
        document.querySelectorAll('.sm-btn').forEach((btn) => {
            btn.classList.remove('bg-white', 'text-primary-600', 'shadow-sm');
            btn.classList.add('text-slate-600');
        });
        const active = document.getElementById(`smBtn-${mode}`);
        active.classList.add('bg-white', 'text-primary-600', 'shadow-sm');
        active.classList.remove('text-slate-600');

        document.getElementById('searchBankField').classList.toggle('hidden', mode !== 'BANK');
        document.getElementById('searchCardFields').classList.toggle('hidden', mode !== 'CARD');
    }

    updateRadiusValue(val) {
        const num = parseFloat(val);
        document.getElementById('radiusSlider').value = num;
        document.getElementById('radiusLabel').textContent = num.toFixed(1);
        document.querySelectorAll('.radius-quick-btn').forEach((btn) => {
            const isMatch = parseFloat(btn.dataset.radius) === num;
            btn.className = isMatch
                ? 'radius-quick-btn flex-1 py-1 rounded-lg border border-primary-500 bg-primary-50 text-[11px] font-semibold text-primary-700 shadow-sm transition'
                : 'radius-quick-btn flex-1 py-1 rounded-lg border border-slate-300/80 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-600 transition';
        });
    }

    async runNearbySearch() {
        const rKm = parseFloat(document.getElementById('radiusSlider').value);
        if (Number.isNaN(rKm) || rKm <= 0) {
            this.toast('Vui lòng chọn bán kính tìm kiếm lớn hơn 0');
            return;
        }

        const origin = await this.damBaoViTriXuatPhat(() => this.runNearbySearch());
        if (!origin) return;

        const { lat, lng } = origin;
        let url = `/api/tim-kiem/ban-kinh?lat=${lat}&lng=${lng}&rKm=${rKm}`;

        if (this.searchMode === 'BANK') {
            const nhMa = document.getElementById('searchBankSelect').value;
            url = `/api/tim-kiem/ban-kinh-ngan-hang?lat=${lat}&lng=${lng}&rKm=${rKm}&nhMa=${encodeURIComponent(nhMa)}`;
        } else if (this.searchMode === 'CARD') {
            const nhPH = document.getElementById('searchCardIssuer').value;
            const lgd = document.getElementById('searchTxType').value;
            const phiMax = document.getElementById('searchMaxFee').value.trim();
            url = `/api/tim-kiem/the-va-phi?lat=${lat}&lng=${lng}&rKm=${rKm}&nhPH=${encodeURIComponent(nhPH)}&lgd=${encodeURIComponent(lgd)}&phiMax=${encodeURIComponent(phiMax)}`;
        }

        try {
            const res = await this.api(url);
            const list = res.duLieu || [];
            this.veVongTronBanKinh(lat, lng, rKm, list);

            const listEl = document.getElementById('nearbyResultsList');
            if (!list.length) {
                listEl.innerHTML = `<div class="p-4 text-center text-xs text-slate-500 bg-slate-50 rounded-xl border border-slate-100">Không tìm thấy điểm giao dịch phù hợp trong bán kính ${rKm} km. Hãy thử mở rộng bán kính.</div>`;
                return;
            }

            listEl.innerHTML = `<div class="pt-2 border-t border-slate-200 flex items-center justify-between"><span class="text-[11px] font-semibold text-slate-600">Kết quả tìm kiếm</span><span class="text-[11px] font-bold text-primary-700 bg-primary-50 border border-primary-200/80 px-2 py-0.5 rounded-full tabular-nums">${list.length} điểm</span></div>` +
                list.map((feat) => {
                    const p = feat.properties;
                    const bank = this.bankByCode[p.nhMa] || {};
                    const isAtm = String(p.loaiDiem || '').toUpperCase().includes('ATM');
                    const iconSrc = isAtm ? (bank.NH_IconATM || p.iconUrl || '') : (bank.NH_IconPGD || p.iconUrl || '');
                    const distTxt = p.khoangCachKm < 1 ? `${p.khoangCachMet} m` : `${Number(p.khoangCachKm).toFixed(2)} km`;
                    const hasFee = p.mucPhiGiaoDich !== undefined && p.mucPhiGiaoDich !== null;
                    const feeHtml = hasFee
                        ? `<span class="inline-flex items-center px-2 py-0.5 rounded-md font-semibold text-[10.5px] ${Number(p.mucPhiGiaoDich) === 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-amber-50 text-amber-800 border border-amber-200/80'}">${Number(p.mucPhiGiaoDich) === 0 ? 'Miễn phí (0đ)' : 'Phí: ' + this.formatVnd(p.mucPhiGiaoDich)}</span>`
                        : `<span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200/80 text-slate-600 font-medium text-[10.5px]">${this.esc(p.loaiDiem)} • ${this.esc(p.nhTenVietTat)}</span>`;

                    const safeName = this.escJs(p.tenDiem);
                    const safeAddr = this.escJs(p.diaChi);
                    return `
                        <div class="p-3 rounded-xl border border-slate-300/75 hover:border-primary-400 hover:shadow-md bg-white space-y-2.5 transition">
                            <div class="flex items-start justify-between gap-2 cursor-pointer" onclick="webgisApp.focusMapPoint(${p.viDo}, ${p.kinhDo})">
                                <div class="flex items-start gap-2 min-w-0">
                                    ${iconSrc ? `<img src="${this.esc(iconSrc)}" alt="" class="w-6 h-7 object-contain shrink-0 mt-0.5">` : ''}
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 truncate">${this.esc(p.tenDiem)}</div>
                                        <div class="text-[11px] text-slate-500 truncate mt-0.5">${this.esc(p.diaChi)}</div>
                                    </div>
                                </div>
                                <span class="text-[10.5px] font-bold text-primary-700 bg-primary-50 border border-primary-200/70 px-2 py-0.5 rounded-full shrink-0 tabular-nums">${distTxt}</span>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                                <div>${feeHtml}</div>
                                <button onclick="webgisApp.showDirections(${p.viDo}, ${p.kinhDo}, '${safeName}', '${safeAddr}')" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-[11px] font-semibold shadow-sm transition">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                                    Chỉ đường
                                </button>
                            </div>
                        </div>
                    `;
                }).join('');
        } catch (err) {
            this.toast(err.message);
        }
    }

    focusMapPoint(lat, lng) {
        this.leafletMap.setView([lat, lng], 17);
    }

    clearNearbySearch() {
        this.radiusLayer.clearLayers();
        document.getElementById('nearbyResultsList').innerHTML = '';
        this.closeDirections();
        this.applyPublicFilters();
    }

    capNhatNutPhuongTien(mode) {
        this.routeMode = mode || 'xe_may';
        document.querySelectorAll('.dir-mode-btn').forEach((btn) => {
            btn.classList.remove('bg-white', 'text-primary-700', 'shadow-sm');
            btn.classList.add('text-slate-600', 'hover:text-slate-900');
        });
        const activeBtn = document.getElementById(`dirModeBtn-${this.routeMode}`);
        if (activeBtn) {
            activeBtn.classList.add('bg-white', 'text-primary-700', 'shadow-sm');
            activeBtn.classList.remove('text-slate-600', 'hover:text-slate-900');
        }
    }

    setRouteMode(mode) {
        if (!['xe_may', 'o_to', 'di_bo'].includes(mode)) return;
        this.capNhatNutPhuongTien(mode);
        if (this.activeRouteTarget) {
            const { lat, lng, name, addr } = this.activeRouteTarget;
            this.showDirections(lat, lng, name, addr, { silentOpen: true });
        }
    }

    async showDirections(destLat, destLng, destName, destAddr, opts = {}) {
        if (!opts.silentOpen && this.leafletMap) this.leafletMap.closePopup();

        const origin = await this.damBaoViTriXuatPhat(() => this.showDirections(destLat, destLng, destName, destAddr, opts));
        if (!origin) return;

        this.activeRouteTarget = {
            lat: Number(destLat),
            lng: Number(destLng),
            name: destName,
            addr: destAddr
        };

        const reqSeq = ++this._routeReqSeq;
        this.capNhatNutPhuongTien(this.routeMode);

        document.getElementById('dirDestName').textContent = destName;
        document.getElementById('dirDestAddr').textContent = destAddr;
        document.getElementById('dirStepsList').innerHTML = `<div class="p-4 text-center text-xs text-slate-500">Đang tính toán lộ trình tối ưu...</div>`;
        document.getElementById('directionsPanel').classList.remove('hidden');

        try {
            const { lat, lng } = origin;
            const qs = new URLSearchParams({
                tuLat: String(lat),
                tuLng: String(lng),
                denLat: String(destLat),
                denLng: String(destLng),
                phuongTien: this.routeMode
            });
            const res = await this.api(`/api/chi-duong?${qs.toString()}`);
            // Bỏ qua phản hồi cũ nếu người dùng vừa đổi phương tiện hoặc kéo chấm xanh lần nữa
            if (reqSeq !== this._routeReqSeq) return;
            this.veTuyenDuongTiengViet(res.duLieu, destName, destAddr);
        } catch (err) {
            if (reqSeq !== this._routeReqSeq) return;
            this.toast(err.message);
        }
    }

    closeDirections() {
        this._routeReqSeq++;
        this.activeRouteTarget = null;
        this.activeRouteBounds = null;
        this.activeRoutes = [];
        this.selectedRouteIndex = 0;
        this.routingControl.clearLayers();
        document.getElementById('directionsPanel').classList.add('hidden');
    }

    renderPgdPopup(p, bank, lat, lng) {
        const color = bank.mauSac || '#2563EB';
        const safeName = this.escJs(p.tenDiem);
        const safeAddr = this.escJs(p.diaChi);
        return `
            <div>
                <div class="px-4 py-3 text-white" style="background:${color}">
                    <div class="text-[10.5px] opacity-90 font-semibold uppercase tracking-wide">Phòng giao dịch • ${this.esc(p.nhTenVietTat || p.nhMa)}</div>
                    <div class="text-[13px] font-bold leading-snug mt-0.5 pr-6">${this.esc(p.tenDiem)}</div>
                </div>
                <div class="p-3.5 space-y-2.5 text-xs text-slate-700 bg-white">
                    <div class="flex items-start gap-2">
                        <span class="text-slate-400 shrink-0 mt-0.5"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></span>
                        <span class="leading-relaxed">${this.esc(p.diaChi)}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-400 shrink-0"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg></span>
                        <span class="font-medium text-slate-800 tabular-nums">${this.esc(p.soDienThoai || bank.NH_SoDienThoai || '')}</span>
                    </div>
                    <button onclick="webgisApp.showDirections(${lat}, ${lng}, '${safeName}', '${safeAddr}')" class="w-full mt-1 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm flex items-center justify-center gap-1.5 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                        Chỉ đường đến đây
                    </button>
                </div>
            </div>
        `;
    }

    renderAtmPopup(p, bank, lat, lng) {
        const color = bank.mauSac || '#2563EB';
        const machines = p.danhSachMay || [{ atmSoHieu: p.atmSoHieu, atmMoTaViTri: p.atmMoTaViTri }];
        const accepted = this.danhMuc.chapNhanTheMap?.[p.nhMa] || [];
        const machineRows = machines.map((m) => `
            <div class="flex items-center justify-between gap-2 py-1.5 border-b border-slate-200/70 last:border-0">
                <span class="font-mono text-[11px] font-bold text-slate-800 bg-white border border-slate-200 px-1.5 py-0.5 rounded-md shrink-0">${this.esc(m.atmSoHieu)}</span>
                <span class="text-[11px] text-slate-600 text-right leading-snug">${this.esc(m.atmMoTaViTri || 'Hoạt động 24/7')}</span>
            </div>
        `).join('');

        const cardList = [p.nhTenVietTat, ...accepted.filter((n) => n !== p.nhTenVietTat)].filter(Boolean);
        const cardChips = cardList.map((name, i) => `
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-semibold ${i === 0 ? 'bg-primary-50 text-primary-700 border border-primary-200/80' : 'bg-slate-100 text-slate-700 border border-slate-200/80'}">${this.esc(name)}</span>
        `).join('');

        const title = machines.length > 1
            ? `Cụm ${machines.length} Trụ ATM ${p.nhTenVietTat || p.nhMa}`
            : `Trụ ATM ${p.atmSoHieu || ''}`;
        const safeName = this.escJs(title);
        const safeAddr = this.escJs(p.diaChi);

        return `
            <div>
                <div class="px-4 py-3 text-white" style="background:${color}">
                    <div class="text-[10.5px] opacity-90 font-medium truncate pr-6">${this.esc(p.nhTenDayDu || bank.NH_TenDayDu || p.nhTenVietTat)}</div>
                    <div class="text-[13px] font-bold leading-snug mt-0.5 pr-6">${this.esc(title)}</div>
                </div>
                <div class="p-3.5 space-y-2.5 text-xs text-slate-700 bg-white">
                    <div class="flex items-start gap-2">
                        <span class="text-slate-400 shrink-0 mt-0.5"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg></span>
                        <span class="leading-relaxed">${this.esc(p.diaChi)}</span>
                    </div>
                    <div class="bg-slate-50 rounded-xl px-2.5 py-1 border border-slate-200/90 max-h-36 overflow-y-auto">${machineRows}</div>
                    <div>
                        <div class="text-[10.5px] font-semibold text-slate-500 uppercase tracking-wide mb-1.5">Thẻ chấp nhận</div>
                        <div class="flex flex-wrap gap-1">${cardChips}</div>
                    </div>
                    <button onclick="webgisApp.showDirections(${lat}, ${lng}, '${safeName}', '${safeAddr}')" class="w-full mt-1 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm flex items-center justify-center gap-1.5 transition">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                        Chỉ đường đến đây
                    </button>
                </div>
            </div>
        `;
    }

    // =========================================================================
    // 5. CHẾ ĐỘ ĐẠI DIỆN NGÂN HÀNG (UC05, UC06, UC07, UC08, UC03)
    // =========================================================================

    async loadBankPgdListOnly() {
        try {
            const res = await this.api('/api/bank/pgd');
            this.bankPgdList = (res.duLieu || []).filter((p) => p.trangThai === 1);
        } catch {
            this.bankPgdList = [];
        }
    }

    // 5.1 Quản lý Phòng giao dịch (UC06, UC06.1..06.3)
    async renderBankPgd() {
        const res = await this.api('/api/bank/pgd');
        this.bankPgdList = (res.duLieu || []).filter((p) => p.trangThai === 1);
        const countBadge = document.getElementById('bankPgdCountBadge');
        if (countBadge) countBadge.textContent = `${this.bankPgdList.length} Phòng giao dịch`;
        const tbody = document.getElementById('bankPgdTable');

        if (!this.bankPgdList.length) {
            tbody.innerHTML = `<tr><td colspan="4" class="py-8 text-center text-slate-500">Chưa có Phòng giao dịch nào đang hoạt động. Hãy nhấn "Thêm Phòng giao dịch".</td></tr>`;
        } else {
            tbody.innerHTML = this.bankPgdList.map((p) => `
                <tr class="hover:bg-primary-50/40 transition">
                    <td class="py-3 px-4 font-semibold text-slate-900 cursor-pointer hover:text-primary-700" onclick="webgisApp.panBankOverview('pgd', ${p.viDo}, ${p.kinhDo})">${this.esc(p.tenDiem)}</td>
                    <td class="py-3 px-4 text-slate-600">${this.esc(p.diaChi)}</td>
                    <td class="py-3 px-4 text-slate-600 whitespace-nowrap tabular-nums">${this.esc(p.soDienThoai)}</td>
                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                        <button onclick="webgisApp.openPgdModal('${this.escJs(p.pgdMa)}')" class="px-2.5 py-1 rounded-lg bg-primary-50 hover:bg-primary-100 border border-primary-200/80 text-primary-700 text-[11px] font-semibold transition">Sửa</button>
                        <button onclick="webgisApp.deletePgd('${this.escJs(p.pgdMa)}', '${this.escJs(p.tenDiem)}')" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200/80 text-red-700 text-[11px] font-semibold transition">Xóa</button>
                    </td>
                </tr>
            `).join('');
        }

        const nh = this.phien.nganHang;
        setTimeout(() => {
            if (!this.bankPgdMap) {
                this.bankPgdMap = L.map('bankPgdOverviewMap', { zoomControl: false }).setView([nh.viDo || 10.0342, nh.kinhDo || 105.7876], 12);
                L.control.zoom({ position: 'bottomright' }).addTo(this.bankPgdMap);
                this.themNutViTriHienTai(this.bankPgdMap, { position: 'bottomright', zoom: 15 });
                this.taoLopNenChinh().addTo(this.bankPgdMap);
            } else {
                this.bankPgdMap.eachLayer((l) => { if (l instanceof L.Marker && !l._isLocateDot) this.bankPgdMap.removeLayer(l); });
            }
            const icon = this.taoDivIconNganHang('PGD', this.bankByCode[nh.nhMa] || nh, nh.iconPGD, 1);
            const bounds = [];
            this.bankPgdList.forEach((p) => {
                L.marker([p.viDo, p.kinhDo], { icon }).addTo(this.bankPgdMap).bindTooltip(p.tenDiem, { direction: 'top', offset: [0, -40] });
                bounds.push([p.viDo, p.kinhDo]);
            });
            this.lamMoiKichThuocBanDo(this.bankPgdMap, () => {
                if (bounds.length > 0) {
                    this.bankPgdMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
                }
            });
        }, 120);
    }

    panBankOverview(kind, lat, lng) {
        const m = kind === 'pgd' ? this.bankPgdMap : this.bankAtmMap;
        if (m) m.setView([lat, lng], 16);
    }

    openPgdModal(pgdMa = null) {
        const p = pgdMa ? this.bankPgdList.find((x) => x.pgdMa === pgdMa) : null;
        const nh = this.phien.nganHang;
        document.getElementById('pgdModalTitle').textContent = p ? 'Cập nhật Phòng giao dịch' : 'Thêm Phòng giao dịch';
        document.getElementById('pgdFormId').value = p ? p.pgdMa : '';
        document.getElementById('pgdFormName').value = p ? p.tenDiem : '';
        document.getElementById('pgdFormHouse').value = p ? (p.soNha || '') : '';
        document.getElementById('pgdFormPhone').value = p ? (p.soDienThoai || '') : (nh.soDienThoai || '');
        document.getElementById('pgdFormStreet').value = p ? (p.tenDuong || '') : '';
        if (p?.xpMa) document.getElementById('pgdFormWard').value = p.xpMa;

        const lat = p ? p.viDo : (nh.viDo || 10.0342);
        const lng = p ? p.kinhDo : (nh.kinhDo || 105.7876);
        document.getElementById('pgdFormLat').value = Number(lat).toFixed(6);
        document.getElementById('pgdFormLng').value = Number(lng).toFixed(6);
        document.getElementById('pgdModal').classList.remove('hidden');

        setTimeout(() => {
            const pgdSyncCfg = {
                formKey: 'pgd',
                getMap: () => this.pgdFormMap,
                getMarker: () => this.pgdFormMarker,
                latId: 'pgdFormLat',
                lngId: 'pgdFormLng',
                houseId: 'pgdFormHouse',
                streetId: 'pgdFormStreet',
                wardId: 'pgdFormWard',
                hintId: 'pgdGeoHint'
            };
            if (!this.pgdFormMap) {
                this.pgdFormMap = L.map('pgdFormMap', { zoomControl: false }).setView([lat, lng], 15);
                L.control.zoom({ position: 'bottomright' }).addTo(this.pgdFormMap);
                this.taoLopNenChinh().addTo(this.pgdFormMap);
                this.pgdFormMarker = L.marker([lat, lng], { draggable: true }).addTo(this.pgdFormMap);
                const onPick = (la, ln) => this.autoFillCoordinatesToFields(la, ln, {
                    ...pgdSyncCfg,
                    marker: this.pgdFormMarker
                });
                this.themNutViTriHienTai(this.pgdFormMap, {
                    position: 'bottomright',
                    title: 'Lấy vị trí hiện tại cho Phòng giao dịch',
                    onLocated: onPick
                });
                this.batCheDoChamToaDo(onPick, this.pgdFormMap);
                this.pgdFormMarker.on('dragend', (e) => onPick(e.target.getLatLng().lat, e.target.getLatLng().lng));
            } else {
                this.pgdFormMap.setView([lat, lng], 15);
                this.pgdFormMarker.setLatLng([lat, lng]);
            }
            this.bindAddressToMapSync('pgd', pgdSyncCfg);
            this.lamMoiKichThuocBanDo(this.pgdFormMap);
            if (!p) {
                this.autoFillCoordinatesToFields(lat, lng, {
                    ...pgdSyncCfg,
                    marker: this.pgdFormMarker
                });
            }
        }, 120);
    }

    syncPgdCoordsFromInput() {
        const lat = parseFloat(document.getElementById('pgdFormLat').value);
        const lng = parseFloat(document.getElementById('pgdFormLng').value);
        if (Number.isNaN(lat) || Number.isNaN(lng)) return;
        if (this.pgdFormMap) this.pgdFormMap.setView([lat, lng], 15);
        this.autoFillCoordinatesToFields(lat, lng, {
            marker: this.pgdFormMarker,
            latId: 'pgdFormLat',
            lngId: 'pgdFormLng',
            houseId: 'pgdFormHouse',
            streetId: 'pgdFormStreet',
            wardId: 'pgdFormWard',
            hintId: 'pgdGeoHint'
        });
    }

    async savePgdModal() {
        const id = document.getElementById('pgdFormId').value;
        const body = {
            pgdTen: document.getElementById('pgdFormName').value.trim(),
            soNha: document.getElementById('pgdFormHouse').value.trim(),
            soDienThoai: document.getElementById('pgdFormPhone').value.replace(/\s+/g, ''),
            tenDuong: document.getElementById('pgdFormStreet').value.trim(),
            viDo: parseFloat(document.getElementById('pgdFormLat').value),
            kinhDo: parseFloat(document.getElementById('pgdFormLng').value),
        };

        try {
            if (id) {
                await this.api(`/api/bank/pgd/${encodeURIComponent(id)}`, { method: 'PUT', body });
                this.toast('Đã cập nhật Phòng giao dịch');
            } else {
                await this.api('/api/bank/pgd', { method: 'POST', body });
                this.toast('Đã thêm mới Phòng giao dịch');
            }
            this.closeModal('pgdModal');
            await this.renderBankPgd();
        } catch (err) {
            this.toast(err.message);
        }
    }

    deletePgd(pgdMa, pgdTen) {
        this.openConfirm('Xóa Phòng giao dịch', `Bạn có chắc chắn muốn xóa "${pgdTen}" không?`, async () => {
            try {
                await this.api(`/api/bank/pgd/${encodeURIComponent(pgdMa)}`, { method: 'DELETE' });
                await this.renderBankPgd();
                this.toast('Đã xóa Phòng giao dịch');
            } catch (err) {
                this.toast(err.message);
            }
        });
    }

    // 5.2 Quản lý Trụ ATM (UC07, UC07.1..07.3)
    async renderBankAtm() {
        if (!this.bankPgdList.length) {
            const rPgd = await this.api('/api/bank/pgd').catch(() => ({ duLieu: [] }));
            this.bankPgdList = (rPgd.duLieu || []).filter((p) => p.trangThai === 1);
        }

        const res = await this.api('/api/bank/atm');
        this.bankAtmList = (res.duLieu || []).filter((a) => a.trangThai === 1);
        const countBadge = document.getElementById('bankAtmCountBadge');
        if (countBadge) countBadge.textContent = `${this.bankAtmList.length} Trụ ATM`;
        const tbody = document.getElementById('bankAtmTable');

        if (!this.bankAtmList.length) {
            tbody.innerHTML = `<tr><td colspan="3" class="py-8 text-center text-slate-500">Chưa có Trụ ATM nào đang hoạt động. Hãy nhấn "Thêm Trụ ATM".</td></tr>`;
        } else {
            tbody.innerHTML = this.bankAtmList.map((a) => `
                <tr class="hover:bg-primary-50/40 transition">
                    <td class="py-3 px-4 whitespace-nowrap cursor-pointer" onclick="webgisApp.panBankOverview('atm', ${a.viDo}, ${a.kinhDo})">
                        <span class="font-mono text-[11.5px] font-bold text-slate-800 bg-slate-100 hover:bg-primary-50 hover:text-primary-700 border border-slate-200/90 px-2 py-0.5 rounded-md transition">${this.esc(a.atmSoHieu)}</span>
                    </td>
                    <td class="py-3 px-4 text-slate-700">
                        <div class="font-medium">${this.esc(a.diaChi)}</div>
                        ${a.atmMoTaViTri ? `<div class="text-[11px] text-slate-500 mt-0.5">${this.esc(a.atmMoTaViTri)}</div>` : ''}
                    </td>
                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                        <button onclick="webgisApp.openAtmModal(null, '${this.escJs(a.atmMa)}')" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 text-emerald-700 text-[11px] font-semibold transition" title="Thêm tiếp trụ ATM tại cùng vị trí này">+ Cùng chỗ</button>
                        <button onclick="webgisApp.openAtmModal('${this.escJs(a.atmMa)}')" class="px-2.5 py-1 rounded-lg bg-primary-50 hover:bg-primary-100 border border-primary-200/80 text-primary-700 text-[11px] font-semibold transition">Sửa</button>
                        <button onclick="webgisApp.deleteAtm('${this.escJs(a.atmMa)}', '${this.escJs(a.atmSoHieu)}')" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200/80 text-red-700 text-[11px] font-semibold transition">Xóa</button>
                    </td>
                </tr>
            `).join('');
        }

        const nh = this.phien.nganHang;
        setTimeout(() => {
            if (!this.bankAtmMap) {
                this.bankAtmMap = L.map('bankAtmOverviewMap', { zoomControl: false }).setView([nh.viDo || 10.0342, nh.kinhDo || 105.7876], 12);
                L.control.zoom({ position: 'bottomright' }).addTo(this.bankAtmMap);
                this.themNutViTriHienTai(this.bankAtmMap, { position: 'bottomright', zoom: 15 });
                this.taoLopNenChinh().addTo(this.bankAtmMap);
            } else {
                this.bankAtmMap.eachLayer((l) => { if (l instanceof L.Marker && !l._isLocateDot) this.bankAtmMap.removeLayer(l); });
            }

            const groups = {};
            this.bankAtmList.forEach((a) => {
                const key = `${Number(a.viDo).toFixed(4)}_${Number(a.kinhDo).toFixed(4)}`;
                if (!groups[key]) groups[key] = [];
                groups[key].push(a);
            });

            const bounds = [];
            Object.values(groups).forEach((g) => {
                const icon = this.taoDivIconNganHang('ATM', this.bankByCode[nh.nhMa] || nh, nh.iconATM, g.length);
                L.marker([g[0].viDo, g[0].kinhDo], { icon })
                    .addTo(this.bankAtmMap)
                    .bindTooltip(g.map((x) => x.atmSoHieu).join(', '), { direction: 'top', offset: [0, -40] });
                bounds.push([g[0].viDo, g[0].kinhDo]);
            });
            this.lamMoiKichThuocBanDo(this.bankAtmMap, () => {
                if (bounds.length > 0) {
                    this.bankAtmMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 15 });
                }
            });
        }, 120);
    }

    openAtmModal(atmMa = null, cloneFromAtmMa = null) {
        const a = atmMa ? this.bankAtmList.find((x) => x.atmMa === atmMa) : null;
        const sample = cloneFromAtmMa ? this.bankAtmList.find((x) => x.atmMa === cloneFromAtmMa) : null;
        const nh = this.phien.nganHang;

        this.atmCloneSample = sample
            ? { atmMa: sample.atmMa, viDo: Number(sample.viDo).toFixed(6), kinhDo: Number(sample.kinhDo).toFixed(6) }
            : null;

        document.getElementById('atmModalTitle').textContent = a
            ? 'Cập nhật Trụ ATM'
            : (sample ? `Thêm tiếp Trụ ATM cùng vị trí với ${sample.atmSoHieu}` : 'Thêm Trụ ATM');
        document.getElementById('atmAddAnotherBtn').classList.toggle('hidden', Boolean(a));
        document.getElementById('atmQuickPgdWrap').classList.toggle('hidden', Boolean(a));

        document.getElementById('atmQuickPgdSelect').innerHTML =
            `<option value="">-- Chọn PGD nếu máy đặt cùng địa điểm --</option>` +
            this.bankPgdList.map((p) => `<option value="${this.esc(p.pgdMa)}">${this.esc(p.tenDiem)} (${this.esc(p.tenDuong || '')})</option>`).join('');

        const src = a || sample;
        document.getElementById('atmFormId').value = a ? a.atmMa : '';
        document.getElementById('atmFormCode').value = a ? a.atmSoHieu : '';
        document.getElementById('atmFormHouse').value = src ? (src.soNha || '') : '';
        document.getElementById('atmFormDesc').value = a ? (a.atmMoTaViTri || '') : '';
        document.getElementById('atmFormStreet').value = src ? (src.tenDuong || '') : '';
        if (src?.xpMa) document.getElementById('atmFormWard').value = src.xpMa;

        const lat = src ? src.viDo : (nh.viDo || 10.0342);
        const lng = src ? src.kinhDo : (nh.kinhDo || 105.7876);
        document.getElementById('atmFormLat').value = Number(lat).toFixed(6);
        document.getElementById('atmFormLng').value = Number(lng).toFixed(6);
        document.getElementById('atmModal').classList.remove('hidden');

        setTimeout(() => {
            const atmSyncCfg = {
                formKey: 'atm',
                getMap: () => this.atmFormMap,
                getMarker: () => this.atmFormMarker,
                latId: 'atmFormLat',
                lngId: 'atmFormLng',
                houseId: 'atmFormHouse',
                streetId: 'atmFormStreet',
                wardId: 'atmFormWard',
                hintId: 'atmGeoHint'
            };
            if (!this.atmFormMap) {
                this.atmFormMap = L.map('atmFormMap', { zoomControl: false }).setView([lat, lng], 15);
                L.control.zoom({ position: 'bottomright' }).addTo(this.atmFormMap);
                this.taoLopNenChinh().addTo(this.atmFormMap);
                this.atmFormMarker = L.marker([lat, lng], { draggable: true }).addTo(this.atmFormMap);
                const onPick = (la, ln) => this.autoFillCoordinatesToFields(la, ln, {
                    ...atmSyncCfg,
                    marker: this.atmFormMarker
                });
                this.themNutViTriHienTai(this.atmFormMap, {
                    position: 'bottomright',
                    title: 'Lấy vị trí hiện tại cho Trụ ATM',
                    onLocated: onPick
                });
                this.batCheDoChamToaDo(onPick, this.atmFormMap);
                this.atmFormMarker.on('dragend', (e) => onPick(e.target.getLatLng().lat, e.target.getLatLng().lng));
            } else {
                this.atmFormMap.setView([lat, lng], 15);
                this.atmFormMarker.setLatLng([lat, lng]);
            }
            this.bindAddressToMapSync('atm', atmSyncCfg);
            this.lamMoiKichThuocBanDo(this.atmFormMap);
            if (!src) {
                this.autoFillCoordinatesToFields(lat, lng, {
                    ...atmSyncCfg,
                    marker: this.atmFormMarker
                });
            }
        }, 120);
    }

    applyPgdCoordsToAtm(pgdMa) {
        if (!pgdMa) return;
        const p = this.bankPgdList.find((x) => x.pgdMa === pgdMa);
        if (!p) return;
        document.getElementById('atmFormHouse').value = p.soNha || '';
        document.getElementById('atmFormStreet').value = p.tenDuong || '';
        if (p.xpMa) document.getElementById('atmFormWard').value = p.xpMa;
        document.getElementById('atmFormLat').value = Number(p.viDo).toFixed(6);
        document.getElementById('atmFormLng').value = Number(p.kinhDo).toFixed(6);
        if (this.atmFormMarker && this.atmFormMap) {
            this.atmFormMarker.setLatLng([p.viDo, p.kinhDo]);
            this.atmFormMap.setView([p.viDo, p.kinhDo], 16);
        }
    }

    syncAtmCoordsFromInput() {
        const lat = parseFloat(document.getElementById('atmFormLat').value);
        const lng = parseFloat(document.getElementById('atmFormLng').value);
        if (Number.isNaN(lat) || Number.isNaN(lng)) return;
        if (this.atmFormMap) this.atmFormMap.setView([lat, lng], 15);
        this.autoFillCoordinatesToFields(lat, lng, {
            marker: this.atmFormMarker,
            latId: 'atmFormLat',
            lngId: 'atmFormLng',
            houseId: 'atmFormHouse',
            streetId: 'atmFormStreet',
            wardId: 'atmFormWard',
            hintId: 'atmGeoHint'
        });
    }

    async saveAtmModal(keepLocation = false) {
        const id = document.getElementById('atmFormId').value;
        const code = document.getElementById('atmFormCode').value.trim();
        const viDo = parseFloat(document.getElementById('atmFormLat').value);
        const kinhDo = parseFloat(document.getElementById('atmFormLng').value);
        const body = {
            atmSoHieu: code,
            soNha: document.getElementById('atmFormHouse').value.trim(),
            atmMoTaViTri: document.getElementById('atmFormDesc').value.trim(),
            tenDuong: document.getElementById('atmFormStreet').value.trim(),
            viDo,
            kinhDo,
        };

        if (!id && this.atmCloneSample) {
            const sameCoords = Number(viDo).toFixed(6) === this.atmCloneSample.viDo
                && Number(kinhDo).toFixed(6) === this.atmCloneSample.kinhDo;
            if (sameCoords) {
                body.lapLaiViTri = true;
                body.atmMaMau = this.atmCloneSample.atmMa;
            }
        }

        try {
            if (id) {
                await this.api(`/api/bank/atm/${encodeURIComponent(id)}`, { method: 'PUT', body });
                this.toast('Đã cập nhật Trụ ATM');
                this.closeModal('atmModal');
            } else {
                const res = await this.api('/api/bank/atm', { method: 'POST', body });
                if (keepLocation) {
                    const createdId = res?.duLieu?.properties?.atmMa;
                    if (createdId) {
                        this.atmCloneSample = {
                            atmMa: createdId,
                            viDo: Number(viDo).toFixed(6),
                            kinhDo: Number(kinhDo).toFixed(6),
                        };
                    }
                    document.getElementById('atmFormCode').value = '';
                    document.getElementById('atmFormDesc').value = '';
                    this.toast(`Đã thêm ${code}. Tiếp tục nhập Số hiệu máy kế tiếp tại cùng vị trí này.`);
                } else {
                    this.atmCloneSample = null;
                    this.toast(`Đã thêm mới Trụ ATM ${code}`);
                    this.closeModal('atmModal');
                }
            }
            await this.renderBankAtm();
        } catch (err) {
            this.toast(err.message);
        }
    }

    deleteAtm(atmMa, atmSoHieu) {
        this.openConfirm('Xóa Trụ ATM', `Bạn có chắc chắn muốn xóa Trụ ATM "${atmSoHieu}" không? (Các máy ATM khác đặt cùng địa điểm vẫn được giữ nguyên)`, async () => {
            try {
                await this.api(`/api/bank/atm/${encodeURIComponent(atmMa)}`, { method: 'DELETE' });
                await this.renderBankAtm();
                this.toast(`Đã xóa Trụ ATM ${atmSoHieu}`);
            } catch (err) {
                this.toast(err.message);
            }
        });
    }

    // 5.3 Thẻ chấp nhận & Biểu phí ngoại mạng (UC08, UC08.1..08.3)
    async renderBankFees() {
        const res = await this.api('/api/bank/the-chap-nhan');
        this.bankFeeData = res.duLieu;
        const list = this.bankFeeData.danhSachChapNhan || [];
        const tbody = document.getElementById('bankFeesTable');

        if (!list.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="py-8 text-center text-slate-500">Chưa khai báo thẻ ngoại mạng nào. Hãy nhấn "Thêm thẻ chấp nhận".</td></tr>`;
            return;
        }

        tbody.innerHTML = list.map((c) => {
            const fee = (k) => c.bieuPhi?.[k]?.mucPhi ?? 0;
            const issuerBank = this.bankByCode[c.nhMaPhatHanh] || {};
            const issuerIcon = issuerBank.NH_IconPGD
                ? `<div class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center p-1 shrink-0"><img src="${this.esc(issuerBank.NH_IconPGD)}" alt="" class="w-5 h-6 object-contain"></div>`
                : '';
            const inputCls = 'w-28 text-right text-xs font-mono font-medium tabular-nums text-slate-800 rounded-lg border border-slate-300/90 bg-white px-2.5 py-1.5 outline-none focus:border-primary-600 focus:ring-2 focus:ring-primary-500/15';
            return `
                <tr class="hover:bg-primary-50/40 transition">
                    <td class="py-3 px-4">
                        <div class="flex items-center gap-2.5">
                            ${issuerIcon}
                            <div>
                                <div class="font-bold text-slate-900">${this.esc(c.nhTenVietTat)}</div>
                                <div class="text-[11px] text-slate-500">${this.esc(c.nhTenDayDu)}</div>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 px-4 text-right"><input type="number" min="0" step="100" value="${fee('RUT_TIEN')}" id="fee-${c.cntMa}-RUT_TIEN" class="${inputCls}"></td>
                    <td class="py-3 px-4 text-right"><input type="number" min="0" step="100" value="${fee('CHUYEN_KHOAN')}" id="fee-${c.cntMa}-CHUYEN_KHOAN" class="${inputCls}"></td>
                    <td class="py-3 px-4 text-right"><input type="number" min="0" step="100" value="${fee('VAN_TIN')}" id="fee-${c.cntMa}-VAN_TIN" class="${inputCls}"></td>
                    <td class="py-3 px-4 text-right"><input type="number" min="0" step="100" value="${fee('IN_SAO_KE')}" id="fee-${c.cntMa}-IN_SAO_KE" class="${inputCls}"></td>
                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                        <button onclick="webgisApp.updateFeeRow(${c.cntMa})" class="px-2.5 py-1 rounded-lg bg-primary-50 hover:bg-primary-100 border border-primary-200/80 text-primary-700 text-[11px] font-semibold transition">Lưu</button>
                        <button onclick="webgisApp.deleteFeeRow(${c.cntMa}, '${this.escJs(c.nhTenVietTat)}')" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 border border-red-200/80 text-red-700 text-[11px] font-semibold transition">Xóa</button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async updateFeeRow(cntMa) {
        const keys = ['RUT_TIEN', 'CHUYEN_KHOAN', 'VAN_TIN', 'IN_SAO_KE'];
        const dsPhi = {};
        for (const k of keys) {
            const v = parseFloat(document.getElementById(`fee-${cntMa}-${k}`).value);
            if (Number.isNaN(v) || v < 0) {
                this.toast('Mức phí giao dịch phải là số không âm');
                return;
            }
            dsPhi[k] = v;
        }
        try {
            await this.api(`/api/bank/the-chap-nhan/${cntMa}`, { method: 'PUT', body: { dsPhi } });
            await this.taiDanhMucHeThong();
            this.toast('Đã cập nhật mức phí giao dịch ngoại mạng');
        } catch (err) {
            this.toast(err.message);
        }
    }

    deleteFeeRow(cntMa, nhTen) {
        this.openConfirm('Ngừng chấp nhận thẻ', `Bạn có chắc chắn muốn xóa thẻ của ${nhTen} khỏi danh sách chấp nhận?`, async () => {
            try {
                await this.api(`/api/bank/the-chap-nhan/${cntMa}`, { method: 'DELETE' });
                await this.renderBankFees();
                await this.taiDanhMucHeThong();
                this.toast(`Đã ngừng chấp nhận thẻ ${nhTen}`);
            } catch (err) {
                this.toast(err.message);
            }
        });
    }

    openAddFeeModal() {
        const existing = new Set((this.bankFeeData.danhSachChapNhan || []).map((c) => c.nhMaPhatHanh));
        const avail = (this.bankFeeData.nganHangKhacs || []).filter((b) => !existing.has(b.NH_Ma));
        if (!avail.length) {
            this.toast('Tất cả các ngân hàng hoạt động khác đều đã có trong danh sách chấp nhận');
            return;
        }
        document.getElementById('feeIssuerSelect').innerHTML = avail
            .map((b) => `<option value="${this.esc(b.NH_Ma)}">${this.esc(b.NH_TenVietTat)} - ${this.esc(b.NH_TenDayDu)}</option>`)
            .join('');
        document.getElementById('addFeeModal').classList.remove('hidden');
    }

    async saveNewFee() {
        const nhMaPhatHanh = document.getElementById('feeIssuerSelect').value;
        const dsPhi = {
            RUT_TIEN: parseFloat(document.getElementById('feeNewRut').value),
            CHUYEN_KHOAN: parseFloat(document.getElementById('feeNewCK').value),
            VAN_TIN: parseFloat(document.getElementById('feeNewVT').value),
            IN_SAO_KE: parseFloat(document.getElementById('feeNewSK').value),
        };
        if (Object.values(dsPhi).some((v) => Number.isNaN(v) || v < 0)) {
            this.toast('Mức phí giao dịch phải là số không âm');
            return;
        }
        try {
            await this.api('/api/bank/the-chap-nhan', {
                method: 'POST',
                body: { nhMaPhatHanh, dsPhi, ghiChu: document.getElementById('feeNewNote').value.trim() }
            });
            this.closeModal('addFeeModal');
            await this.renderBankFees();
            await this.taiDanhMucHeThong();
            this.toast('Đã thêm thẻ chấp nhận và biểu phí giao dịch');
        } catch (err) {
            this.toast(err.message);
        }
    }

    // 5.4 Cập nhật Thông tin Ngân hàng & Nộp duyệt lại hồ sơ (UC05)
    renderBankInfo() {
        const nh = this.phien.nganHang;
        if (!nh) return;
        const trangThai = Number(nh.trangThaiDuyet ?? 1);

        // Render banner trạng thái hồ sơ (0: Chờ duyệt, 2: Bị từ chối) & nút thao tác phù hợp
        const bannerEl = document.getElementById('bankApprovalBanner');
        const saveBtn = document.getElementById('infoSaveBtn');
        const saveHint = document.getElementById('infoSaveHint');
        const sidebarStatusWrap = document.getElementById('bankSidebarStatusWrap');

        if (bannerEl) {
            if (trangThai === 2) {
                bannerEl.className = 'shrink-0 rounded-2xl border border-red-200 bg-red-50/90 p-4 text-xs text-red-900 shadow-sm space-y-1.5';
                bannerEl.innerHTML = `
                    <div class="flex items-center gap-2 font-bold text-red-800">
                        <span class="w-2 h-2 rounded-full bg-red-500 shrink-0"></span>
                        <span>Hồ sơ đăng ký Ngân hàng bị từ chối phê duyệt</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-white/90 border border-red-200/80 text-red-700 leading-relaxed">
                        <strong>Lý do từ chối từ Quản trị viên:</strong> ${this.esc(nh.lyDoTuChoi || 'Hồ sơ chưa đầy đủ thông tin theo quy định.')}
                    </div>
                    <p class="text-[11.5px] text-red-800/90 leading-relaxed">
                        Vui lòng chỉnh sửa lại các thông tin, vị trí trụ sở hoặc bộ biểu tượng PGD/ATM bên dưới rồi nhấn <strong>“Cập nhật &amp; Gửi duyệt lại”</strong> để chuyển hồ sơ trở lại hàng đợi thẩm định của Quản trị viên.
                    </p>
                `;
            } else if (trangThai === 0) {
                const prevReasonHtml = nh.lyDoTuChoi
                    ? `<div class="p-2 rounded-xl bg-white/85 border border-amber-200/80 text-[11.5px] text-amber-900"><strong>Đã nộp bổ sung</strong> — Lý do từ chối lần trước: ${this.esc(nh.lyDoTuChoi)}</div>`
                    : '';
                bannerEl.className = 'shrink-0 rounded-2xl border border-amber-200 bg-amber-50/90 p-4 text-xs text-amber-900 shadow-sm space-y-1.5';
                bannerEl.innerHTML = `
                    <div class="flex items-center gap-2 font-bold text-amber-900">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        <span>Hồ sơ Ngân hàng đang chờ Quản trị viên thẩm định</span>
                    </div>
                    ${prevReasonHtml}
                    <p class="text-[11.5px] text-amber-900/90 leading-relaxed">
                        Bạn có thể xem lại hoặc cập nhật bổ sung thông tin hồ sơ trước khi Quản trị viên phê duyệt. Các chức năng quản lý PGD, Trụ ATM, Biểu phí và Thống kê sẽ tự động mở khóa ngay sau khi hồ sơ được duyệt.
                    </p>
                `;
            } else {
                bannerEl.className = 'hidden shrink-0 rounded-2xl border p-4 text-xs shadow-sm';
                bannerEl.innerHTML = '';
            }
        }

        if (saveBtn) {
            saveBtn.textContent = trangThai === 2
                ? 'Cập nhật & Gửi duyệt lại'
                : (trangThai === 0 ? 'Cập nhật hồ sơ chờ duyệt' : 'Lưu thay đổi');
        }
        if (saveHint) {
            saveHint.textContent = trangThai === 2
                ? 'Sau khi gửi, hồ sơ sẽ tự động chuyển về hàng đợi Chờ duyệt của Quản trị viên'
                : (trangThai === 0
                    ? 'Thông tin chỉnh sửa sẽ được cập nhật trực tiếp vào hồ sơ đang chờ thẩm định'
                    : 'Thay đổi biểu tượng sẽ tự động đồng bộ toàn hệ thống');
        }
        if (sidebarStatusWrap) {
            if (trangThai === 2) {
                sidebarStatusWrap.innerHTML = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-red-50 text-red-700 border border-red-200"><span class="w-1.5 h-1.5 rounded-full bg-red-500"></span> Bị từ chối – Cần bổ sung</span>';
            } else if (trangThai === 0) {
                sidebarStatusWrap.innerHTML = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10.5px] font-semibold bg-amber-50 text-amber-800 border border-amber-200"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Đang chờ phê duyệt</span>';
            } else {
                sidebarStatusWrap.innerHTML = '';
            }
        }

        document.getElementById('infoShortName').value = nh.nhTenVietTat || '';
        document.getElementById('infoFullName').value = nh.nhTenDayDu || '';
        document.getElementById('infoPhone').value = nh.soDienThoai || '';
        document.getElementById('infoHouse').value = nh.soNha || '';
        document.getElementById('infoStreet').value = nh.tenDuong || '';
        if (nh.xpMa) document.getElementById('infoWard').value = nh.xpMa;
        document.getElementById('infoLat').value = nh.viDo;
        document.getElementById('infoLng').value = nh.kinhDo;
        const coordsPill = document.getElementById('infoCoordsPill');
        if (coordsPill && nh.viDo && nh.kinhDo) {
            coordsPill.textContent = `${Number(nh.viDo).toFixed(5)}, ${Number(nh.kinhDo).toFixed(5)}`;
        }
        document.getElementById('infoFilePgd').value = '';
        document.getElementById('infoFileAtm').value = '';
        document.getElementById('infoPreviewPgd').innerHTML = `<img src="${this.esc(nh.iconPGD)}" class="w-8 h-9 object-contain">`;
        document.getElementById('infoPreviewAtm').innerHTML = `<img src="${this.esc(nh.iconATM)}" class="w-8 h-9 object-contain">`;

        setTimeout(() => {
            const infoSyncCfg = {
                formKey: 'info',
                getMap: () => this.bankInfoMap,
                getMarker: () => this.bankInfoMarker,
                latId: 'infoLat',
                lngId: 'infoLng',
                houseId: 'infoHouse',
                streetId: 'infoStreet',
                wardId: 'infoWard',
                hintId: 'infoGeoHint'
            };
            if (!this.bankInfoMap) {
                this.bankInfoMap = L.map('bankInfoMap', { zoomControl: false }).setView([nh.viDo, nh.kinhDo], 15);
                L.control.zoom({ position: 'bottomright' }).addTo(this.bankInfoMap);
                this.taoLopNenChinh().addTo(this.bankInfoMap);
                this.bankInfoMarker = L.marker([nh.viDo, nh.kinhDo], { draggable: true }).addTo(this.bankInfoMap);
                const onPick = (la, ln) => this.autoFillCoordinatesToFields(la, ln, {
                    ...infoSyncCfg,
                    marker: this.bankInfoMarker
                });
                this.themNutViTriHienTai(this.bankInfoMap, {
                    position: 'bottomright',
                    title: 'Lấy vị trí hiện tại cho trụ sở Ngân hàng',
                    onLocated: onPick
                });
                this.batCheDoChamToaDo(onPick, this.bankInfoMap);
                this.bankInfoMarker.on('dragend', (e) => onPick(e.target.getLatLng().lat, e.target.getLatLng().lng));
            } else {
                this.bankInfoMap.setView([nh.viDo, nh.kinhDo], 15);
                this.bankInfoMarker.setLatLng([nh.viDo, nh.kinhDo]);
            }
            this.bindAddressToMapSync('info', infoSyncCfg);
            this.lamMoiKichThuocBanDo(this.bankInfoMap);
        }, 100);
    }

    async saveBankProfile() {
        const nh = this.phien.nganHang;
        const fd = new FormData();
        fd.append('nhTenVietTat', document.getElementById('infoShortName').value.trim());
        fd.append('nhTenDayDu', document.getElementById('infoFullName').value.trim());
        fd.append('soDienThoai', document.getElementById('infoPhone').value.replace(/\s+/g, ''));
        fd.append('soNha', document.getElementById('infoHouse').value.trim());
        fd.append('tenDuong', document.getElementById('infoStreet').value.trim());
        fd.append('viDo', document.getElementById('infoLat').value);
        fd.append('kinhDo', document.getElementById('infoLng').value);

        const fPgd = document.getElementById('infoFilePgd').files[0];
        const fAtm = document.getElementById('infoFileAtm').files[0];
        if (fPgd) fd.append('iconPGD', fPgd);
        if (fAtm) fd.append('iconATM', fAtm);

        try {
            const res = await this.api(`/api/bank/ngan-hang/${encodeURIComponent(nh.nhMa)}`, { method: 'POST', body: fd });
            this.phien.nganHang = res.duLieu;
            this.luuPhien(this.phien);
            const sideName = document.getElementById('bankSidebarName');
            if (sideName) sideName.textContent = res.duLieu.nhTenVietTat || 'Ngân hàng';
            const sideIcon = document.getElementById('bankSidebarIcon');
            if (sideIcon) sideIcon.innerHTML = `<img src="${this.esc(res.duLieu.iconPGD)}" class="w-8 h-8 object-contain">`;
            const hdrName = document.getElementById('headerAccountName');
            if (hdrName) hdrName.textContent = `${res.duLieu.nhTenVietTat} Cần Thơ`;
            await this.taiDanhMucHeThong();
            this.renderBankInfo();
            this.toast(res.thongBao || 'Đã lưu thông tin Ngân hàng và đồng bộ biểu tượng');
        } catch (err) {
            this.toast(err.message);
        }
    }

    // =========================================================================
    // 6. CHẾ ĐỘ QUẢN TRỊ VIÊN HỆ THỐNG (UC02, UC03)
    // =========================================================================

    setAdminApprovalTab(status) {
        this.adminApprovalTab = status;
        [0, 1, 2].forEach((s) => {
            const btn = document.getElementById(`apprTab-${s}`);
            if (s === status) {
                btn.classList.add('bg-primary-600', 'text-white', 'shadow-sm');
                btn.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100/80');
            } else {
                btn.classList.remove('bg-primary-600', 'text-white', 'shadow-sm');
                btn.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-100/80');
            }
        });
        this.renderAdminApprovalTable();
    }

    async renderAdminApprovalTable() {
        const res = await this.api('/api/admin/ho-so');
        this.adminHoSoList = res.duLieu || [];

        const pendingCount = this.adminHoSoList.filter((b) => b.trangThaiDuyet === 0).length;
        document.getElementById('adminPendingCount').textContent = pendingCount;

        const list = this.adminHoSoList.filter((b) => b.trangThaiDuyet === this.adminApprovalTab);
        const tbody = document.getElementById('adminApprovalTable');

        if (!list.length) {
            tbody.innerHTML = `<tr><td colspan="5" class="py-10 text-center text-slate-500">Không có hồ sơ Ngân hàng nào trong mục này.</td></tr>`;
            return;
        }

        tbody.innerHTML = list.map((b) => `
            <tr class="hover:bg-primary-50/40 transition">
                <td class="py-3 px-4">
                    <div class="font-bold text-slate-900 flex items-center flex-wrap gap-1.5">
                        <span>${this.esc(b.nhTenVietTat)} <span class="font-medium text-slate-600">- ${this.esc(b.nhTenDayDu)}</span></span>
                        ${b.trangThaiDuyet === 0 && b.lyDoTuChoi ? `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-primary-50 text-primary-700 border border-primary-200">Nộp bổ sung</span>` : ''}
                    </div>
                    <div class="text-[11px] text-slate-500 mt-0.5">Tài khoản: <code class="bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded text-slate-700">${this.esc(b.taiKhoan?.tenDangNhap || '')}</code> • ${this.esc(b.taiKhoan?.hoTen || '')}</div>
                    ${b.trangThaiDuyet === 2 && b.lyDoTuChoi ? `<div class="inline-block text-[11px] bg-red-50 border border-red-200/80 text-red-700 px-2 py-0.5 rounded-md mt-1.5"><strong>Lý do từ chối:</strong> ${this.esc(b.lyDoTuChoi)}</div>` : ''}
                    ${b.trangThaiDuyet === 0 && b.lyDoTuChoi ? `<div class="inline-block text-[11px] bg-amber-50 border border-amber-200/80 text-amber-800 px-2 py-0.5 rounded-md mt-1.5"><strong>Lý do từ chối lần trước:</strong> ${this.esc(b.lyDoTuChoi)}</div>` : ''}
                </td>
                <td class="py-3 px-4 text-slate-700">
                    <div>${this.esc(b.diaChiDayDu)}</div>
                    <div class="text-[11px] text-slate-500 mt-0.5 tabular-nums">${this.esc(b.soDienThoai)}</div>
                </td>
                <td class="py-3 px-4">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center p-1" title="Biểu tượng PGD">
                            <img src="${this.esc(b.iconPGD)}" class="w-5 h-6 object-contain">
                        </div>
                        <div class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center p-1" title="Biểu tượng ATM">
                            <img src="${this.esc(b.iconATM)}" class="w-5 h-6 object-contain">
                        </div>
                    </div>
                </td>
                <td class="py-3 px-4 text-slate-600 whitespace-nowrap tabular-nums">${this.esc(String(b.ngayDangKy || '').slice(0, 16))}</td>
                <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                    <button onclick="webgisApp.openBankDetail('${this.escJs(b.nhMa)}')" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-primary-50 border border-slate-200/90 hover:border-primary-200 text-slate-700 hover:text-primary-700 text-[11px] font-semibold transition">Xem chi tiết</button>
                    ${b.trangThaiDuyet === 0 ? `<button onclick="webgisApp.approveBank('${this.escJs(b.nhMa)}')" class="px-3 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-[11px] font-semibold shadow-sm transition">Phê duyệt</button>` : ''}
                </td>
            </tr>
        `).join('');
    }

    openBankDetail(nhMa) {
        const b = this.adminHoSoList.find((x) => x.nhMa === nhMa);
        if (!b) return;
        const statusCfg = b.trangThaiDuyet === 0
            ? { text: 'Chờ phê duyệt', cls: 'bg-amber-50 text-amber-800 border-amber-200' }
            : b.trangThaiDuyet === 1
                ? { text: 'Đang hoạt động', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' }
                : { text: 'Đã từ chối', cls: 'bg-red-50 text-red-700 border-red-200' };

        document.getElementById('bankDetailContent').innerHTML = `
            <div class="pb-3.5 border-b border-slate-200/80 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-primary-700">${this.esc(b.nhTenVietTat)}</div>
                    <h4 class="text-sm font-bold text-slate-900 leading-snug mt-0.5">${this.esc(b.nhTenDayDu)}</h4>
                </div>
                <span class="px-2.5 py-1 rounded-full border text-[11px] font-semibold shrink-0 ${statusCfg.cls}">${statusCfg.text}</span>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="sm:col-span-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <dt class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Địa chỉ trụ sở chính</dt>
                    <dd class="text-slate-800 font-medium mt-0.5 leading-relaxed">${this.esc(b.diaChiDayDu)}</dd>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <dt class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Số điện thoại</dt>
                    <dd class="text-slate-800 font-semibold mt-0.5 tabular-nums">${this.esc(b.soDienThoai)}</dd>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <dt class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Tọa độ trụ sở</dt>
                    <dd class="text-slate-800 font-mono text-[11.5px] mt-0.5 tabular-nums">${Number(b.viDo).toFixed(6)}, ${Number(b.kinhDo).toFixed(6)}</dd>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <dt class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Người đại diện</dt>
                    <dd class="text-slate-800 font-medium mt-0.5">${this.esc(b.taiKhoan?.hoTen || '')}</dd>
                    <dd class="text-[11px] text-slate-500 truncate">${this.esc(b.taiKhoan?.email || '-')}</dd>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                    <dt class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-500">Tài khoản &amp; Ngày gửi</dt>
                    <dd class="mt-0.5"><code class="bg-white border border-slate-200 px-1.5 py-0.5 rounded text-[11px] text-slate-800">${this.esc(b.taiKhoan?.tenDangNhap || '')}</code></dd>
                    <dd class="text-[11px] text-slate-500 mt-1 tabular-nums">${this.esc(String(b.ngayDangKy || '').slice(0, 19))}</dd>
                </div>
            </dl>
            ${b.trangThaiDuyet === 2 && b.lyDoTuChoi ? `<div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 leading-relaxed"><strong>Lý do từ chối:</strong> ${this.esc(b.lyDoTuChoi)}</div>` : ''}
            ${b.trangThaiDuyet === 0 && b.lyDoTuChoi ? `<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed"><strong>Hồ sơ nộp bổ sung — Lý do từ chối lần trước:</strong> ${this.esc(b.lyDoTuChoi)}</div>` : ''}
            <div class="pt-3.5 border-t border-slate-200/80">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Bộ biểu tượng đăng ký</div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-1 shrink-0"><img src="${this.esc(b.iconPGD)}" class="w-7 h-8 object-contain"></div>
                        <span class="text-xs font-semibold text-slate-700">Phòng giao dịch</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-lg bg-white border border-slate-200 flex items-center justify-center p-1 shrink-0"><img src="${this.esc(b.iconATM)}" class="w-7 h-8 object-contain"></div>
                        <span class="text-xs font-semibold text-slate-700">Trụ ATM</span>
                    </div>
                </div>
            </div>
        `;

        document.getElementById('bankDetailActions').innerHTML = b.trangThaiDuyet === 0 ? `
            <button onclick="webgisApp.closeModal('bankDetailModal')" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-700 shadow-sm">Đóng</button>
            <button onclick="webgisApp.openRejectModal('${this.escJs(b.nhMa)}')" class="px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 text-xs font-semibold shadow-sm">Từ chối phê duyệt</button>
            <button onclick="webgisApp.approveBank('${this.escJs(b.nhMa)}')" class="px-5 py-2 rounded-xl bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold shadow-sm">Phê duyệt kích hoạt</button>
        ` : `<button onclick="webgisApp.closeModal('bankDetailModal')" class="px-4 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-300 text-xs font-semibold text-slate-700 shadow-sm">Đóng</button>`;

        document.getElementById('bankDetailModal').classList.remove('hidden');

        setTimeout(() => {
            const pinIcon = this.taoDivIconNganHang('PGD', b, b.iconPGD, 1);
            if (!this.adminDetailMap) {
                this.adminDetailMap = L.map('adminBankDetailMap', { zoomControl: false }).setView([b.viDo, b.kinhDo], 15);
                L.control.zoom({ position: 'bottomright' }).addTo(this.adminDetailMap);
                this.themNutViTriHienTai(this.adminDetailMap, { position: 'bottomright', zoom: 15 });
                this.taoLopNenChinh().addTo(this.adminDetailMap);
                this.adminDetailMarker = L.marker([b.viDo, b.kinhDo], { icon: pinIcon }).addTo(this.adminDetailMap);
            } else {
                this.adminDetailMap.setView([b.viDo, b.kinhDo], 15);
                this.adminDetailMarker.setLatLng([b.viDo, b.kinhDo]).setIcon(pinIcon);
            }
            this.lamMoiKichThuocBanDo(this.adminDetailMap);
            this.adminDetailMarker.bindTooltip(`${b.nhTenVietTat} - ${b.diaChiDayDu}`, { direction: 'top', offset: [0, -42] }).openTooltip();
        }, 120);
    }

    async approveBank(nhMa) {
        try {
            await this.api(`/api/admin/ho-so/${encodeURIComponent(nhMa)}/phe-duyet`, {
                method: 'PUT',
                body: { chapThuan: true }
            });
            this.selectedBanks.add(nhMa);
            await this.taiDanhMucHeThong();
            this.closeModal('bankDetailModal');
            await this.renderAdminApprovalTable();
            this.toast(`Đã phê duyệt kích hoạt Ngân hàng ${nhMa}`);
        } catch (err) {
            this.toast(err.message);
        }
    }

    openRejectModal(nhMa) {
        document.getElementById('rejectBankId').value = nhMa;
        document.getElementById('rejectReason').value = '';
        document.getElementById('rejectModal').classList.remove('hidden');
    }

    async confirmReject() {
        const nhMa = document.getElementById('rejectBankId').value;
        const lyDo = document.getElementById('rejectReason').value.trim();
        if (!lyDo) {
            this.toast('Vui lòng nhập lý do từ chối phê duyệt');
            return;
        }
        try {
            await this.api(`/api/admin/ho-so/${encodeURIComponent(nhMa)}/phe-duyet`, {
                method: 'PUT',
                body: { chapThuan: false, lyDo }
            });
            this.closeModal('rejectModal');
            this.closeModal('bankDetailModal');
            await this.renderAdminApprovalTable();
            this.toast(`Đã từ chối hồ sơ ${nhMa} và lưu lý do từ chối`);
        } catch (err) {
            this.toast(err.message);
        }
    }

    // =========================================================================
    // 7. THỐNG KÊ BIỂU ĐỒ CỘT & BẢN ĐỒ MẬT ĐỘ CHOROPLETH (UC03)
    // =========================================================================

    async renderStatsSection(scope) {
        const nhMa = scope === 'bank'
            ? (this.phien.nganHang?.nhMa || '')
            : (document.getElementById('adminStatsBankFilter')?.value || '');
        const capHC = document.getElementById(`${scope}StatsLevelFilter`).value;
        const qs = new URLSearchParams({ nhMa, capHC }).toString();

        try {
            const [resBar, resGeo] = await Promise.all([
                this.api(`/api/thong-ke/bieu-do-cot?${qs}`),
                this.api(`/api/thong-ke/choropleth?${qs}`),
            ]);
            this.veBieuDoCotVaMatDoATM(resBar.duLieu, resGeo.duLieu, scope);
        } catch (err) {
            this.toast(err.message);
        }
    }

    onStatsMetricChange(scope) {
        const cached = this.statsCache[scope];
        if (!cached) {
            this.renderStatsSection(scope);
            return;
        }
        const metric = document.getElementById(`${scope}StatsMetric`).value;
        this.veChoroplethScope(scope, cached.geoMatDo, metric);
    }

    // =========================================================================
    // 8. TIỆN ÍCH ICON, MODAL, TOAST & STORAGE
    // =========================================================================

    taoDivIconNganHang(type, bank, iconUrl, atmCount = 1) {
        const shortName = bank?.NH_TenVietTat || bank?.nhTenVietTat || 'BANK';
        const color = bank?.mauSac || '#2563EB';
        if (iconUrl) {
            const badge = (type === 'ATM' && atmCount > 1)
                ? `<span class="atm-cluster-badge">${atmCount}</span>`
                : '';
            return L.divIcon({
                className: 'bank-pin-icon',
                html: `<div class="bank-marker-box"><img src="${this.esc(iconUrl)}" alt="${this.esc(shortName)}">${badge}</div>`,
                iconSize: [40, 48],
                iconAnchor: [20, 46],
                popupAnchor: [0, -42]
            });
        }
        return L.divIcon({
            className: 'bank-pin-icon',
            html: this.buildBankSvg(type, shortName, color, atmCount),
            iconSize: type === 'PGD' ? [36, 42] : [36, 40],
            iconAnchor: type === 'PGD' ? [18, 41] : [18, 39],
            popupAnchor: [0, -36]
        });
    }

    buildBankSvg(type, shortName, color, atmCount = 1) {
        const code = String(shortName || 'NH').slice(0, 4);
        if (type === 'PGD') {
            return `
            <svg width="36" height="42" viewBox="0 0 36 42" fill="none" xmlns="http://www.w3.org/2000/svg" class="drop-shadow">
                <path d="M18 41C18 41 33 29.2 33 16.5C33 8.21573 26.2843 1.5 18 1.5C9.71573 1.5 3 8.21573 3 16.5C3 29.2 18 41 18 41Z" fill="${color}" stroke="white" stroke-width="2.2"/>
                <rect x="7.5" y="7.5" width="21" height="16" rx="4" fill="white"/>
                <path d="M18 9.5L25 12.8H11L18 9.5Z" fill="${color}"/>
                <text x="18" y="20.2" text-anchor="middle" fill="${color}" font-family="Inter, sans-serif" font-weight="700" font-size="6.4">${this.esc(code)}</text>
            </svg>`;
        }
        const badge = atmCount > 1 ? `
            <circle cx="30" cy="6.5" r="6.5" fill="#F59E0B" stroke="white" stroke-width="1.5"/>
            <text x="30" y="9.2" text-anchor="middle" fill="white" font-family="Inter, sans-serif" font-weight="700" font-size="7.5">${atmCount}</text>
        ` : '';
        return `
        <svg width="36" height="40" viewBox="0 0 36 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="drop-shadow">
            <rect x="4" y="4" width="28" height="26" rx="7" fill="${color}" stroke="white" stroke-width="2.2"/>
            <path d="M13.5 30L18 37L22.5 30H13.5Z" fill="${color}"/>
            <rect x="7.5" y="7.5" width="21" height="10.5" rx="2.5" fill="white"/>
            <text x="18" y="15" text-anchor="middle" fill="${color}" font-family="Inter, sans-serif" font-weight="700" font-size="6.2">${this.esc(code)}</text>
            <text x="18" y="25.2" text-anchor="middle" fill="white" font-family="Inter, sans-serif" font-weight="700" font-size="6">ATM</text>
            ${badge}
        </svg>`;
    }

    previewUploadedIcon(input, previewId) {
        const file = input.files && input.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById(previewId).innerHTML = `<img src="${e.target.result}" alt="Icon" class="w-9 h-9 object-contain rounded">`;
        };
        reader.readAsDataURL(file);
    }

    closeModal(id) {
        this.closeSmartSelectMenu?.();
        document.getElementById(id)?.classList.add('hidden');
    }

    openConfirm(title, message, onOk) {
        document.getElementById('confirmTitle').textContent = title;
        document.getElementById('confirmMessage').textContent = message;
        const btn = document.getElementById('confirmOkBtn');
        btn.onclick = () => {
            this.closeModal('confirmModal');
            onOk();
        };
        document.getElementById('confirmModal').classList.remove('hidden');
    }

    toast(message) {
        const box = document.getElementById('toastBox');
        const el = document.createElement('div');
        el.className = 'toast-item bg-white text-slate-800 border border-slate-200 border-l-4 border-l-primary-600 text-xs font-medium px-4 py-2.5 rounded-xl shadow-xl pointer-events-auto transition-all duration-200 max-w-sm';
        el.textContent = message;
        box.appendChild(el);
        setTimeout(() => {
            el.classList.add('opacity-0', 'translate-y-1');
            setTimeout(() => el.remove(), 220);
        }, 3400);
    }

    isInsideCanTho(lat, lng) {
        return lat >= 9.2 && lat <= 10.4 && lng >= 105.2 && lng <= 106.35;
    }

    formatVnd(amount) {
        return Number(amount || 0).toLocaleString('vi-VN') + ' đ';
    }

    luuPhien(data) {
        this.phien = data;
    }

    docPhien() {
        return this.phien || null;
    }

    xoaPhien() {
        this.phien = null;
    }

    esc(s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    escJs(s) {
        return String(s ?? '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }

    // =========================================================================
    // 9. SMART DROPDOWN TRONG KHUNG + TOOLTIP TỨC THỜI KHI RÊ CHUỘT
    // =========================================================================

    initSmartSelects() {
        if (this._smartSelectInitialized) return;
        this._smartSelectInitialized = true;
        this._activeSelectMenu = null;
        this._activeSelectTrigger = null;

        const tooltip = document.createElement('div');
        tooltip.id = 'cselectFloatingTooltip';
        tooltip.className = 'hidden';
        document.body.appendChild(tooltip);
        this._smartTooltip = tooltip;

        document.querySelectorAll('select').forEach((sel) => this.enhanceSelect(sel));

        document.addEventListener('click', (e) => {
            if (!this._activeSelectMenu) return;
            if (this._activeSelectMenu.contains(e.target) || this._activeSelectTrigger?.contains(e.target)) return;
            this.closeSmartSelectMenu();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.closeSmartSelectMenu();
        });

        window.addEventListener('resize', () => this.closeSmartSelectMenu());
        document.addEventListener('scroll', (e) => {
            this.hideSmartTooltip();
            if (this._activeSelectMenu && !this._activeSelectMenu.contains(e.target)) {
                this.closeSmartSelectMenu();
            }
        }, true);

        // Tooltip tự động cho toàn bộ văn bản bị cắt chữ (...) trên giao diện
        this._hoveredTruncHost = null;
        document.addEventListener('mouseover', (e) => {
            if (!e.target || typeof e.target.closest !== 'function') return;
            if (e.target.closest('.cselect-btn, .cselect-opt')) return;
            const host = e.target.closest('.bank-filter-row') || e.target.closest('.truncate');
            const truncEl = host?.classList?.contains('truncate') ? host : host?.querySelector('.truncate');
            if (truncEl && truncEl.scrollWidth > truncEl.clientWidth + 1) {
                this._hoveredTruncHost = host;
                this.showSmartTooltip(host, truncEl.textContent.trim());
            }
        });

        document.addEventListener('mouseout', (e) => {
            if (!this._hoveredTruncHost) return;
            if (!e.relatedTarget || !this._hoveredTruncHost.contains(e.relatedTarget)) {
                this._hoveredTruncHost = null;
                this.hideSmartTooltip();
            }
        });
    }

    enhanceSelect(sel) {
        if (!sel || sel.dataset.smartSelect) return;
        sel.dataset.smartSelect = '1';

        const gridClasses = Array.from(sel.classList).filter((c) => /^(col-span-|w-full|min-w-|max-w-|flex-1|shrink-0)/.test(c));
        const wrap = document.createElement('div');
        wrap.className = ['cselect-wrap relative min-w-0', ...gridClasses].join(' ');
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);

        const btn = document.createElement('button');
        btn.type = 'button';
        const btnClasses = Array.from(sel.classList)
            .filter((c) => !/^col-span-/.test(c))
            .join(' ');
        btn.className = `${btnClasses} w-full flex items-center justify-between gap-2 text-left cursor-pointer disabled:cursor-default`;
        btn.innerHTML = `<span class="cselect-label truncate block min-w-0 flex-1"></span><svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg>`;
        wrap.appendChild(btn);

        sel.classList.add('hidden');

        const syncLabel = () => {
            const opt = sel.options[sel.selectedIndex] || sel.options[0];
            const txt = opt ? opt.textContent.trim() : '';
            const labelSpan = btn.querySelector('.cselect-label');
            labelSpan.textContent = txt;
            btn.disabled = sel.disabled;
            btn.classList.toggle('opacity-85', sel.disabled);
        };

        const nativeDesc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
        Object.defineProperty(sel, 'value', {
            configurable: true,
            get() {
                return nativeDesc.get.call(this);
            },
            set(v) {
                nativeDesc.set.call(this, v);
                syncLabel();
            }
        });

        sel.addEventListener('change', syncLabel);

        const observer = new MutationObserver(() => {
            syncLabel();
            if (this._activeSelectTrigger === btn) {
                this.closeSmartSelectMenu();
            }
        });
        observer.observe(sel, { childList: true, attributes: true, attributeFilter: ['disabled'] });

        btn.addEventListener('mouseenter', () => {
            const labelSpan = btn.querySelector('.cselect-label');
            if (labelSpan && labelSpan.scrollWidth > labelSpan.clientWidth + 1) {
                this.showSmartTooltip(btn, labelSpan.textContent);
            }
        });
        btn.addEventListener('mouseleave', () => this.hideSmartTooltip());

        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (sel.disabled) return;
            if (this._activeSelectTrigger === btn) {
                this.closeSmartSelectMenu();
            } else {
                this.openSmartSelectMenu(sel, btn);
            }
        });

        syncLabel();
    }

    openSmartSelectMenu(sel, btn) {
        this.closeSmartSelectMenu();
        this.hideSmartTooltip();

        const rect = btn.getBoundingClientRect();
        const menu = document.createElement('div');
        menu.className = 'cselect-menu';
        menu.style.left = `${Math.max(8, rect.left)}px`;
        menu.style.width = `${rect.width}px`;
        menu.style.maxWidth = `${rect.width}px`;

        const options = Array.from(sel.options);
        options.forEach((opt) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = `cselect-opt ${opt.value === sel.value ? 'is-selected' : ''}`;
            const span = document.createElement('span');
            span.className = 'cselect-opt-text';
            span.textContent = opt.textContent.trim();
            item.appendChild(span);

            item.addEventListener('mouseenter', () => {
                if (span.scrollWidth > span.clientWidth + 1) {
                    this.showSmartTooltip(item, span.textContent);
                } else {
                    this.hideSmartTooltip();
                }
            });
            item.addEventListener('mouseleave', () => this.hideSmartTooltip());

            item.addEventListener('click', (e) => {
                e.stopPropagation();
                sel.value = opt.value;
                this.closeSmartSelectMenu();
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            });

            menu.appendChild(item);
        });

        document.body.appendChild(menu);

        const spaceBelow = window.innerHeight - rect.bottom - 10;
        const spaceAbove = rect.top - 10;
        const desiredHeight = Math.min(260, menu.scrollHeight + 10);

        if (spaceBelow >= Math.min(desiredHeight, 150) || spaceBelow >= spaceAbove) {
            menu.style.top = `${rect.bottom + 4}px`;
            menu.style.maxHeight = `${Math.max(110, Math.min(260, spaceBelow))}px`;
        } else {
            const h = Math.max(110, Math.min(260, spaceAbove));
            menu.style.maxHeight = `${h}px`;
            menu.style.bottom = `${window.innerHeight - rect.top + 4}px`;
        }

        const selectedEl = menu.querySelector('.is-selected');
        if (selectedEl) {
            selectedEl.scrollIntoView({ block: 'nearest' });
        }

        this._activeSelectMenu = menu;
        this._activeSelectTrigger = btn;
    }

    closeSmartSelectMenu() {
        this.hideSmartTooltip();
        if (this._activeSelectMenu) {
            this._activeSelectMenu.remove();
            this._activeSelectMenu = null;
        }
        this._activeSelectTrigger = null;
    }

    showSmartTooltip(targetEl, text) {
        const tip = this._smartTooltip;
        if (!tip || !text) return;
        tip.textContent = text;
        tip.classList.remove('hidden');

        const rect = targetEl.getBoundingClientRect();
        const tipRect = tip.getBoundingClientRect();

        let left = rect.right + 8;
        if (left + tipRect.width > window.innerWidth - 10) {
            left = Math.max(10, rect.left - tipRect.width - 8);
            if (left < 10 || left + tipRect.width > window.innerWidth - 10) {
                left = Math.max(10, Math.min(rect.left, window.innerWidth - tipRect.width - 10));
            }
        }
        let top = rect.top + (rect.height - tipRect.height) / 2;
        top = Math.max(10, Math.min(top, window.innerHeight - tipRect.height - 10));

        tip.style.left = `${left}px`;
        tip.style.top = `${top}px`;
    }

    hideSmartTooltip() {
        if (this._smartTooltip) {
            this._smartTooltip.classList.add('hidden');
        }
    }
}

window.addEventListener('DOMContentLoaded', () => {
    window.webgisApp = new DieuKhienBanDoWebGIS();
    window.webgisApp.khoiDong();
});
