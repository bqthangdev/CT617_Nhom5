<?php

namespace App\Services;

use App\Models\BieuPhiGiaoDich;
use App\Models\ChapNhanThe;
use App\Models\LoaiGiaoDich;
use App\Models\NganHang;
use App\Models\PhongGiaoDich;
use App\Models\TruATM;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DichVuQuanLyMangLuoiPGDVaATM
{
    private DichVuPhanTichKhongGianGIS $gisService;

    public function __construct(DichVuPhanTichKhongGianGIS $gisService)
    {
        $this->gisService = $gisService;
    }

    // =========================================================================
    // UC06 (UC06.1 .. UC06.3): Quản lý Phòng giao dịch
    // =========================================================================
    public function layDanhSachPGD(string $nhMa, bool $baoGomNgungHD = true): Collection
    {
        return PhongGiaoDich::with(['xaPhuong', 'nganHang'])
            ->where('NH_Ma', $nhMa)
            ->when(!$baoGomNgungHD, fn ($q) => $q->where('PGD_TrangThai', 1))
            ->orderBy('PGD_TrangThai', 'desc')
            ->orderBy('PGD_Ma', 'asc')
            ->get();
    }

    public function themMoiPGD(string $nhMa, array $pgd): PhongGiaoDich
    {
        $nh = NganHang::findOrFail($nhMa);
        $viDo = (float) ($pgd['viDo'] ?? 0);
        $kinhDo = (float) ($pgd['kinhDo'] ?? 0);

        $xp = $this->gisService->xacDinhXaPhuongTuToaDo($viDo, $kinhDo);
        if (!$xp) {
            throw new InvalidArgumentException('Tọa độ Phòng giao dịch nằm ngoài địa bàn TP. Cần Thơ.');
        }

        $tenPGD = trim((string) ($pgd['pgdTen'] ?? ''));
        if ($tenPGD === '') {
            throw new InvalidArgumentException('Vui lòng nhập Tên phòng giao dịch.');
        }

        $existing = PhongGiaoDich::where('NH_Ma', $nhMa)
            ->whereRaw('LOWER("PGD_Ten") = ?', [mb_strtolower($tenPGD, 'UTF-8')])
            ->first();
        if ($existing && (int) $existing->PGD_TrangThai === 1) {
            throw new InvalidArgumentException('Tên phòng giao dịch đã tồn tại trong cùng Ngân hàng.');
        }

        $tenDuong = trim((string) ($pgd['tenDuong'] ?? ''));
        if ($tenDuong === '') {
            $auto = $this->gisService->autoFillDiaChiTuViTri($viDo, $kinhDo);
            $tenDuong = $auto['tenDuong'] ?: ('Khu vực ' . $xp->XP_Ten);
        }

        // Nếu trùng tên một PGD đã xóa mềm trước đó (PGD_TrangThai = 0) -> kích hoạt lại và cập nhật thông tin mới
        if ($existing && (int) $existing->PGD_TrangThai === 0) {
            $existing->capNhatPGD([
                'PGD_Ten' => $tenPGD,
                'PGD_SoNha' => !empty($pgd['soNha']) ? trim((string) $pgd['soNha']) : null,
                'PGD_TenDuong' => $tenDuong,
                'PGD_SoDienThoai' => trim((string) ($pgd['soDienThoai'] ?? $nh->NH_SoDienThoai)),
                'PGD_ViDo' => round($viDo, 7),
                'PGD_KinhDo' => round($kinhDo, 7),
                'PGD_TrangThai' => 1,
            ], $xp);
            return $existing->fresh(['xaPhuong', 'nganHang']);
        }

        $pgdMa = $this->taoMaDinhDanhMoi('PHONG_GIAO_DICH', 'PGD_Ma', 'PGD_' . $nhMa . '_');

        $record = PhongGiaoDich::taoMoiPGD([
            'PGD_Ma' => $pgdMa,
            'PGD_Ten' => $tenPGD,
            'PGD_SoNha' => !empty($pgd['soNha']) ? trim((string) $pgd['soNha']) : null,
            'PGD_TenDuong' => $tenDuong,
            'PGD_SoDienThoai' => trim((string) ($pgd['soDienThoai'] ?? $nh->NH_SoDienThoai)),
            'PGD_ViDo' => round($viDo, 7),
            'PGD_KinhDo' => round($kinhDo, 7),
            'PGD_TrangThai' => isset($pgd['trangThai']) ? (int) $pgd['trangThai'] : 1,
        ], $nh, $xp);

        return $record->load(['xaPhuong', 'nganHang']);
    }

    public function capNhatPGD(string $pgdMa, string $nhMa, array $pgd): PhongGiaoDich
    {
        $record = PhongGiaoDich::where('PGD_Ma', $pgdMa)->where('NH_Ma', $nhMa)->firstOrFail();

        $updates = [];
        if (isset($pgd['pgdTen']) && trim((string) $pgd['pgdTen']) !== '') {
            $tenMoi = trim((string) $pgd['pgdTen']);
            $dup = PhongGiaoDich::where('NH_Ma', $nhMa)
                ->where('PGD_Ma', '<>', $pgdMa)
                ->whereRaw('LOWER("PGD_Ten") = ?', [mb_strtolower($tenMoi, 'UTF-8')])
                ->exists();
            if ($dup) {
                throw new InvalidArgumentException('Tên phòng giao dịch sau khi sửa bị trùng trong cùng Ngân hàng.');
            }
            $updates['PGD_Ten'] = $tenMoi;
        }
        if (array_key_exists('soNha', $pgd)) {
            $updates['PGD_SoNha'] = $pgd['soNha'] !== '' ? trim((string) $pgd['soNha']) : null;
        }
        if (!empty($pgd['tenDuong'])) {
            $updates['PGD_TenDuong'] = trim((string) $pgd['tenDuong']);
        }
        if (!empty($pgd['soDienThoai'])) {
            $updates['PGD_SoDienThoai'] = trim((string) $pgd['soDienThoai']);
        }
        if (isset($pgd['trangThai'])) {
            $updates['PGD_TrangThai'] = ((int) $pgd['trangThai'] === 1) ? 1 : 0;
        }

        $xpMoi = null;
        if (isset($pgd['viDo']) && isset($pgd['kinhDo']) && $pgd['viDo'] !== '' && $pgd['kinhDo'] !== '') {
            $viDo = (float) $pgd['viDo'];
            $kinhDo = (float) $pgd['kinhDo'];
            $xpMoi = $this->gisService->xacDinhXaPhuongTuToaDo($viDo, $kinhDo);
            if (!$xpMoi) {
                throw new InvalidArgumentException('Tọa độ mới của Phòng giao dịch nằm ngoài địa bàn TP. Cần Thơ.');
            }
            $updates['PGD_ViDo'] = round($viDo, 7);
            $updates['PGD_KinhDo'] = round($kinhDo, 7);
            if (empty($updates['PGD_TenDuong'])) {
                $auto = $this->gisService->autoFillDiaChiTuViTri($viDo, $kinhDo);
                if (!empty($auto['tenDuong'])) {
                    $updates['PGD_TenDuong'] = $auto['tenDuong'];
                }
            }
        }

        $record->capNhatPGD($updates, $xpMoi);
        return $record->fresh(['xaPhuong', 'nganHang']);
    }

    public function xoaPGD(string $pgdMa, string $nhMa): bool
    {
        $record = PhongGiaoDich::where('PGD_Ma', $pgdMa)->where('NH_Ma', $nhMa)->firstOrFail();
        return $record->xoaPGD(); // Xóa mềm: PGD_TrangThai = 0
    }

    // =========================================================================
    // UC07 (UC07.1 .. UC07.3): Quản lý Trụ ATM (hỗ trợ nhiều trụ tại cùng điểm)
    // =========================================================================
    public function layDanhSachATM(string $nhMa, bool $baoGomNgungHD = true): Collection
    {
        return TruATM::with(['xaPhuong', 'nganHang'])
            ->where('NH_Ma', $nhMa)
            ->when(!$baoGomNgungHD, fn ($q) => $q->where('ATM_TrangThai', 1))
            ->orderBy('ATM_TrangThai', 'desc')
            ->orderBy('ATM_SoHieu', 'asc')
            ->get();
    }

    public function themMoiTruATM(string $nhMa, array $atm, bool $lapLaiViTri = false): TruATM
    {
        $nh = NganHang::findOrFail($nhMa);
        $soHieu = trim((string) ($atm['atmSoHieu'] ?? ''));
        if ($soHieu === '') {
            throw new InvalidArgumentException('Vui lòng nhập Số hiệu trụ ATM.');
        }

        $existing = TruATM::where('NH_Ma', $nhMa)
            ->whereRaw('LOWER("ATM_SoHieu") = ?', [mb_strtolower($soHieu, 'UTF-8')])
            ->first();
        if ($existing && (int) $existing->ATM_TrangThai === 1) {
            throw new InvalidArgumentException("Số hiệu trụ ATM '{$soHieu}' đã tồn tại trong Ngân hàng {$nh->NH_TenVietTat}.");
        }

        $atmMa = $this->taoMaDinhDanhMoi('TRU_ATM', 'ATM_Ma', 'ATM_' . $nhMa . '_');

        // Kịch bản phụ UC07.1: nhân bản nhanh vị trí từ trụ ATM mẫu tại cùng địa điểm
        if ($lapLaiViTri && !empty($atm['atmMaMau'])) {
            $mau = TruATM::where('ATM_Ma', $atm['atmMaMau'])->where('NH_Ma', $nhMa)->firstOrFail();
            if ($existing && (int) $existing->ATM_TrangThai === 0) {
                $existing->capNhatATM([
                    'ATM_SoHieu' => $soHieu,
                    'ATM_SoNha' => $mau->ATM_SoNha,
                    'ATM_TenDuong' => $mau->ATM_TenDuong,
                    'ATM_MoTaViTri' => !empty($atm['atmMoTaViTri']) ? trim((string) $atm['atmMoTaViTri']) : $mau->ATM_MoTaViTri,
                    'ATM_ViDo' => $mau->ATM_ViDo,
                    'ATM_KinhDo' => $mau->ATM_KinhDo,
                    'ATM_TrangThai' => 1,
                ], $mau->xaPhuong);
                return $existing->fresh(['xaPhuong', 'nganHang']);
            }
            $copy = $mau->nhanBanViTriCungDiaDiem($atmMa, $soHieu, $atm['atmMoTaViTri'] ?? null);
            return $copy->load(['xaPhuong', 'nganHang']);
        }

        $viDo = (float) ($atm['viDo'] ?? 0);
        $kinhDo = (float) ($atm['kinhDo'] ?? 0);
        $xp = $this->gisService->xacDinhXaPhuongTuToaDo($viDo, $kinhDo);
        if (!$xp) {
            throw new InvalidArgumentException('Tọa độ đặt Trụ ATM nằm ngoài địa bàn TP. Cần Thơ.');
        }

        $tenDuong = trim((string) ($atm['tenDuong'] ?? ''));
        if ($tenDuong === '') {
            $auto = $this->gisService->autoFillDiaChiTuViTri($viDo, $kinhDo);
            $tenDuong = $auto['tenDuong'] ?: ('Khu vực ' . $xp->XP_Ten);
        }

        // Nếu trùng số hiệu một trụ ATM đã xóa mềm trước đó (ATM_TrangThai = 0) -> kích hoạt lại và cập nhật thông tin mới
        if ($existing && (int) $existing->ATM_TrangThai === 0) {
            $existing->capNhatATM([
                'ATM_SoHieu' => $soHieu,
                'ATM_SoNha' => !empty($atm['soNha']) ? trim((string) $atm['soNha']) : null,
                'ATM_TenDuong' => $tenDuong,
                'ATM_MoTaViTri' => !empty($atm['atmMoTaViTri']) ? trim((string) $atm['atmMoTaViTri']) : null,
                'ATM_ViDo' => round($viDo, 7),
                'ATM_KinhDo' => round($kinhDo, 7),
                'ATM_TrangThai' => 1,
            ], $xp);
            return $existing->fresh(['xaPhuong', 'nganHang']);
        }

        $record = TruATM::taoMoiATM([
            'ATM_Ma' => $atmMa,
            'ATM_SoHieu' => $soHieu,
            'ATM_SoNha' => !empty($atm['soNha']) ? trim((string) $atm['soNha']) : null,
            'ATM_TenDuong' => $tenDuong,
            'ATM_MoTaViTri' => !empty($atm['atmMoTaViTri']) ? trim((string) $atm['atmMoTaViTri']) : null,
            'ATM_ViDo' => round($viDo, 7),
            'ATM_KinhDo' => round($kinhDo, 7),
            'ATM_TrangThai' => isset($atm['trangThai']) ? (int) $atm['trangThai'] : 1,
        ], $nh, $xp);

        return $record->load(['xaPhuong', 'nganHang']);
    }

    public function capNhatTruATM(string $atmMa, string $nhMa, array $atm): TruATM
    {
        $record = TruATM::where('ATM_Ma', $atmMa)->where('NH_Ma', $nhMa)->firstOrFail();

        $updates = [];
        if (isset($atm['atmSoHieu']) && trim((string) $atm['atmSoHieu']) !== '') {
            $soHieuMoi = trim((string) $atm['atmSoHieu']);
            $dup = TruATM::where('NH_Ma', $nhMa)
                ->where('ATM_Ma', '<>', $atmMa)
                ->whereRaw('LOWER("ATM_SoHieu") = ?', [mb_strtolower($soHieuMoi, 'UTF-8')])
                ->exists();
            if ($dup) {
                throw new InvalidArgumentException("Số hiệu trụ ATM '{$soHieuMoi}' đã trùng với trụ ATM khác của Ngân hàng.");
            }
            $updates['ATM_SoHieu'] = $soHieuMoi;
        }
        if (array_key_exists('soNha', $atm)) {
            $updates['ATM_SoNha'] = $atm['soNha'] !== '' ? trim((string) $atm['soNha']) : null;
        }
        if (!empty($atm['tenDuong'])) {
            $updates['ATM_TenDuong'] = trim((string) $atm['tenDuong']);
        }
        if (array_key_exists('atmMoTaViTri', $atm)) {
            $updates['ATM_MoTaViTri'] = $atm['atmMoTaViTri'] !== '' ? trim((string) $atm['atmMoTaViTri']) : null;
        }
        if (isset($atm['trangThai'])) {
            $updates['ATM_TrangThai'] = ((int) $atm['trangThai'] === 1) ? 1 : 0;
        }

        $xpMoi = null;
        if (isset($atm['viDo']) && isset($atm['kinhDo']) && $atm['viDo'] !== '' && $atm['kinhDo'] !== '') {
            $viDo = (float) $atm['viDo'];
            $kinhDo = (float) $atm['kinhDo'];
            $xpMoi = $this->gisService->xacDinhXaPhuongTuToaDo($viDo, $kinhDo);
            if (!$xpMoi) {
                throw new InvalidArgumentException('Tọa độ mới của Trụ ATM nằm ngoài địa bàn TP. Cần Thơ.');
            }
            $updates['ATM_ViDo'] = round($viDo, 7);
            $updates['ATM_KinhDo'] = round($kinhDo, 7);
            if (empty($updates['ATM_TenDuong'])) {
                $auto = $this->gisService->autoFillDiaChiTuViTri($viDo, $kinhDo);
                if (!empty($auto['tenDuong'])) {
                    $updates['ATM_TenDuong'] = $auto['tenDuong'];
                }
            }
        }

        $record->capNhatATM($updates, $xpMoi);
        return $record->fresh(['xaPhuong', 'nganHang']);
    }

    public function xoaTruATM(string $atmMa, string $nhMa): bool
    {
        $record = TruATM::where('ATM_Ma', $atmMa)->where('NH_Ma', $nhMa)->firstOrFail();
        return $record->xoaATM(); // Xóa mềm: ATM_TrangThai = 0
    }

    // =========================================================================
    // UC08 (UC08.1 .. UC08.3): Quản lý Thẻ chấp nhận & Biểu phí ngoại mạng
    // =========================================================================
    public function layBangChapNhanVaBieuPhi(string $nhCQ): array
    {
        $dsChapNhan = ChapNhanThe::with(['nganHangPhatHanh', 'bieuPhis.loaiGiaoDich'])
            ->where('NH_Ma_ChuQuan', $nhCQ)
            ->where('CNT_TrangThai', 1)
            ->orderBy('NH_Ma_PhatHanh')
            ->get();

        $dsLoaiGD = LoaiGiaoDich::layTatCaLoaiGiaoDich();
        $dsNganHangKhac = NganHang::where('NH_Ma', '<>', $nhCQ)
            ->where('NH_TrangThaiDuyet', 1)
            ->orderBy('NH_TenVietTat')
            ->get(['NH_Ma', 'NH_TenVietTat', 'NH_TenDayDu', 'NH_IconATM']);

        return [
            'nhMaChuQuan' => $nhCQ,
            'loaiGiaoDichs' => $dsLoaiGD,
            'nganHangKhacs' => $dsNganHangKhac,
            'danhSachChapNhan' => $dsChapNhan->map(function (ChapNhanThe $cnt) {
                $phiMap = [];
                foreach ($cnt->bieuPhis as $bp) {
                    $phiMap[$bp->LGD_Ma] = [
                        'lgdMa' => $bp->LGD_Ma,
                        'lgdTen' => optional($bp->loaiGiaoDich)->LGD_Ten,
                        'mucPhi' => (float) $bp->BP_MucPhi,
                        'ngayCapNhat' => $bp->BP_NgayCapNhat,
                    ];
                }
                return [
                    'cntMa' => $cnt->CNT_Ma,
                    'nhMaPhatHanh' => $cnt->NH_Ma_PhatHanh,
                    'nhTenVietTat' => optional($cnt->nganHangPhatHanh)->NH_TenVietTat,
                    'nhTenDayDu' => optional($cnt->nganHangPhatHanh)->NH_TenDayDu,
                    'ngayHieuLuc' => $cnt->CNT_NgayHieuLuc,
                    'trangThai' => (int) $cnt->CNT_TrangThai,
                    'ghiChu' => $cnt->CNT_GhiChu,
                    'bieuPhi' => $phiMap,
                ];
            })->values(),
        ];
    }

    public function themTheChapNhanVaMucPhi(string $nhCQ, string $nhPH, array $dsPhi, ?string $ghiChu = null): ChapNhanThe
    {
        if ($nhCQ === $nhPH) {
            throw new InvalidArgumentException('Ngân hàng phát hành thẻ ngoại mạng phải khác Ngân hàng chủ quản ATM.');
        }

        $bankCQ = NganHang::findOrFail($nhCQ);
        $bankPH = NganHang::where('NH_Ma', $nhPH)->where('NH_TrangThaiDuyet', 1)->firstOrFail();

        $activeExists = ChapNhanThe::where('NH_Ma_ChuQuan', $nhCQ)
            ->where('NH_Ma_PhatHanh', $nhPH)
            ->where('CNT_TrangThai', 1)
            ->exists();

        if ($activeExists) {
            throw new InvalidArgumentException("Thẻ của {$bankPH->NH_TenVietTat} đã có trong danh sách chấp nhận. Vui lòng sử dụng chức năng Cập nhật mức phí giao dịch (UC08.2).");
        }

        foreach ($dsPhi as $lgdMa => $mucPhi) {
            if (!is_numeric($mucPhi) || (float) $mucPhi < 0) {
                throw new InvalidArgumentException('Mức phí giao dịch phải là số không âm (VNĐ >= 0).');
            }
            if (!LoaiGiaoDich::kiemTraTonTai((string) $lgdMa)) {
                throw new InvalidArgumentException("Loại giao dịch '{$lgdMa}' không hợp lệ.");
            }
        }

        return DB::transaction(fn () => ChapNhanThe::themTheChapNhan($bankCQ, $bankPH, $dsPhi, $ghiChu));
    }

    public function capNhatMucPhiGiaoDich(int $cntMa, string $nhCQ, string $lgdMa, float $phiMoi): BieuPhiGiaoDich
    {
        if ($phiMoi < 0) {
            throw new InvalidArgumentException('Mức phí giao dịch phải là số không âm (VNĐ >= 0).');
        }
        $cnt = ChapNhanThe::where('CNT_Ma', $cntMa)->where('NH_Ma_ChuQuan', $nhCQ)->firstOrFail();
        if (!LoaiGiaoDich::kiemTraTonTai($lgdMa)) {
            throw new InvalidArgumentException("Loại giao dịch '{$lgdMa}' không tồn tại.");
        }

        return BieuPhiGiaoDich::capNhatHoacTao($cnt->CNT_Ma, $lgdMa, $phiMoi);
    }

    public function xoaTheChapNhan(int $cntMa, string $nhCQ): bool
    {
        $cnt = ChapNhanThe::where('CNT_Ma', $cntMa)->where('NH_Ma_ChuQuan', $nhCQ)->firstOrFail();
        return $cnt->ngungHoacXoaChapNhan(); // Xóa mềm: CNT_TrangThai = 0
    }

    private function taoMaDinhDanhMoi(string $table, string $pkCol, string $prefix): string
    {
        $rows = DB::select(sprintf('SELECT "%s" AS id FROM "%s" WHERE "%s" LIKE ?', $pkCol, $table, $pkCol), [$prefix . '%']);
        $maxNum = 0;
        foreach ($rows as $r) {
            $tail = substr((string) $r->id, strlen($prefix));
            if (ctype_digit($tail)) {
                $maxNum = max($maxNum, (int) $tail);
            }
        }
        return sprintf('%s%03d', $prefix, $maxNum + 1);
    }
}
