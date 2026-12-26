<?php

namespace App\Services;

use App\Models\NganHang;
use App\Models\TaiKhoan;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class DichVuXacThucVaNganHang
{
    private DichVuPhanTichKhongGianGIS $gisService;
    private string $jwtSecretKey;

    public function __construct(DichVuPhanTichKhongGianGIS $gisService)
    {
        $this->gisService = $gisService;
        $this->jwtSecretKey = (string) config('gis.jwt_secret');
    }

    public function dangNhap(string $tenDN, string $matKhau): array
    {
        $tk = TaiKhoan::with('nganHang.xaPhuong')
            ->where('TK_TenDangNhap', trim($tenDN))
            ->first();

        if (!$tk || !$tk->xacThucMatKhau($matKhau)) {
            throw new RuntimeException('Tên đăng nhập hoặc Mật khẩu không chính xác.', 401);
        }

        // Kịch bản UC01 (Phương án 1):
        // - ADMIN bắt buộc tài khoản đang hoạt động (TK_TrangThai = 1).
        // - BANK ở trạng thái Chờ duyệt (0) hoặc Bị từ chối (2) vẫn được đăng nhập vào phiên giới hạn
        //   tại /ngan-hang/thong-tin để theo dõi tiến độ, xem lý do từ chối và chỉnh sửa gửi duyệt lại (UC05).
        if ($tk->TK_VaiTro === 'BANK') {
            if (!$tk->nganHang) {
                throw new RuntimeException('Tài khoản Đại diện Ngân hàng chưa gắn với hồ sơ Ngân hàng hợp lệ.', 403);
            }
        } else {
            if ((int) $tk->TK_TrangThai === 0) {
                throw new RuntimeException('Tài khoản đang ở trạng thái chờ phê duyệt.', 403);
            }
            if ((int) $tk->TK_TrangThai === 2) {
                throw new RuntimeException('Tài khoản đã bị khóa hoặc từ chối kích hoạt.', 403);
            }
        }

        $ttlHours = (int) config('gis.jwt_ttl_hours', 24);
        $now = time();
        $payload = [
            'iss' => config('app.url'),
            'iat' => $now,
            'exp' => $now + ($ttlHours * 3600),
            'sub' => $tk->TK_Ma,
            'tkMa' => $tk->TK_Ma,
            'tenDangNhap' => $tk->TK_TenDangNhap,
            'vaiTro' => $tk->TK_VaiTro,
            'nhMa' => optional($tk->nganHang)->NH_Ma,
        ];

        $token = JWT::encode($payload, $this->jwtSecretKey, 'HS256');

        return [
            'token' => $token,
            'loaiToken' => 'Bearer',
            'taiKhoan' => [
                'tkMa' => $tk->TK_Ma,
                'tenDangNhap' => $tk->TK_TenDangNhap,
                'hoTen' => $tk->TK_HoTen,
                'email' => $tk->TK_Email,
                'soDienThoai' => $tk->TK_SoDienThoai,
                'vaiTro' => $tk->TK_VaiTro,
                'trangThai' => (int) $tk->TK_TrangThai,
            ],
            'nganHang' => $tk->nganHang ? $this->formatNganHangInfo($tk->nganHang) : null,
        ];
    }

    public function giaiMaToken(string $token): object
    {
        return JWT::decode($token, new Key($this->jwtSecretKey, 'HS256'));
    }

    public function dangKyNganHangMoi(array $nh, ?UploadedFile $iconPGD = null, ?UploadedFile $iconATM = null): NganHang
    {
        $viDo = (float) ($nh['viDo'] ?? 0);
        $kinhDo = (float) ($nh['kinhDo'] ?? 0);

        // Bắt buộc bao hàm UC09: xác định Xã/Phường bằng ST_Contains
        $xp = $this->gisService->xacDinhXaPhuongTuToaDo($viDo, $kinhDo);
        if (!$xp) {
            throw new InvalidArgumentException('Tọa độ trụ sở chính nằm ngoài địa bàn 103 xã/phường TP. Cần Thơ.');
        }

        $nhMa = strtoupper(trim((string) ($nh['nhMa'] ?? '')));
        if ($nhMa === '') {
            $nhMa = strtoupper(Str::slug((string) ($nh['nhTenVietTat'] ?? 'NH'), '')) . rand(10, 99);
        }
        $nhMa = substr($nhMa, 0, 20);

        if (NganHang::where('NH_Ma', $nhMa)->exists()) {
            throw new InvalidArgumentException("Mã ngân hàng '{$nhMa}' đã tồn tại trên hệ thống.");
        }
        if (NganHang::whereRaw('LOWER("NH_TenVietTat") = ?', [mb_strtolower(trim($nh['nhTenVietTat']), 'UTF-8')])->exists()) {
            throw new InvalidArgumentException('Tên viết tắt của Ngân hàng đã tồn tại trên hệ thống.');
        }
        if (NganHang::whereRaw('LOWER("NH_TenDayDu") = ?', [mb_strtolower(trim($nh['nhTenDayDu']), 'UTF-8')])->exists()) {
            throw new InvalidArgumentException('Tên đầy đủ của Ngân hàng đã tồn tại trên hệ thống.');
        }
        if (TaiKhoan::where('TK_TenDangNhap', trim($nh['tenDangNhap']))->exists()) {
            throw new InvalidArgumentException('Tên đăng nhập đại diện đã được sử dụng.');
        }
        if (TaiKhoan::where('TK_Email', trim($nh['email']))->exists()) {
            throw new InvalidArgumentException('Email liên hệ đã được sử dụng trên hệ thống.');
        }

        $iconPgdUrl = $iconPGD
            ? $this->luuFileIcon($iconPGD, strtolower($nhMa) . '_pgd')
            : $this->sinhIconSvgMacDinh($nhMa, 'PGD', $nh['mauChuDao'] ?? '#1d4ed8');

        $iconAtmUrl = $iconATM
            ? $this->luuFileIcon($iconATM, strtolower($nhMa) . '_atm')
            : $this->sinhIconSvgMacDinh($nhMa, 'ATM', $nh['mauChuDao'] ?? '#1d4ed8');

        $tenDuong = trim((string) ($nh['tenDuong'] ?? ''));
        if ($tenDuong === '') {
            $tenDuong = $this->gisService->autoFillDiaChiTuViTri($viDo, $kinhDo)['tenDuong'] ?: ('Khu vực ' . $xp->XP_Ten);
        }

        return DB::transaction(function () use ($nh, $nhMa, $viDo, $kinhDo, $xp, $tenDuong, $iconPgdUrl, $iconAtmUrl) {
            $tk = new TaiKhoan();
            $tk->TK_TenDangNhap = trim($nh['tenDangNhap']);
            $tk->TK_MatKhau = $tk->maHoaMatKhau((string) $nh['matKhau']);
            $tk->TK_HoTen = trim((string) ($nh['hoTenDaiDien'] ?? ('Đại diện ' . $nh['nhTenVietTat'])));
            $tk->TK_Email = trim((string) $nh['email']);
            $tk->TK_SoDienThoai = trim((string) $nh['soDienThoai']);
            $tk->TK_VaiTro = 'BANK';
            $tk->TK_TrangThai = 0; // Chờ phê duyệt
            $tk->save();

            $nganHang = new NganHang();
            $nganHang->dangKyHoSo([
                'NH_Ma' => $nhMa,
                'NH_TenVietTat' => trim((string) $nh['nhTenVietTat']),
                'NH_TenDayDu' => trim((string) $nh['nhTenDayDu']),
                'NH_SoNha' => !empty($nh['soNha']) ? trim((string) $nh['soNha']) : null,
                'NH_TenDuong' => $tenDuong,
                'NH_SoDienThoai' => trim((string) $nh['soDienThoai']),
                'NH_ViDo' => round($viDo, 7),
                'NH_KinhDo' => round($kinhDo, 7),
                'NH_IconPGD' => $iconPgdUrl,
                'NH_IconATM' => $iconAtmUrl,
                'TK_Ma' => $tk->TK_Ma,
            ], $xp);

            return $nganHang->load(['xaPhuong', 'taiKhoan']);
        });
    }

    public function layDanhSachHoSoChoDuyet(?int $trangThai = null): Collection
    {
        return NganHang::with(['xaPhuong', 'taiKhoan'])
            ->when($trangThai !== null, fn ($q) => $q->where('NH_TrangThaiDuyet', $trangThai))
            ->orderBy('NH_TrangThaiDuyet', 'asc')
            ->orderBy('NH_NgayDangKy', 'desc')
            ->get();
    }

    public function pheDuyetHoSoNganHang(string $nhMa, int $adminTKMa): bool
    {
        return DB::transaction(function () use ($nhMa) {
            $nh = NganHang::with('taiKhoan')->findOrFail($nhMa);
            $nh->pheDuyet();
            if ($nh->taiKhoan) {
                $nh->taiKhoan->kichHoatTaiKhoan();
            }
            return true;
        });
    }

    public function tuChoiHoSoNganHang(string $nhMa, string $lyDo): bool
    {
        return DB::transaction(function () use ($nhMa, $lyDo) {
            $nh = NganHang::with('taiKhoan')->findOrFail($nhMa);
            $nh->tuChoiDuyet(trim($lyDo) ?: 'Hồ sơ chưa đầy đủ minh chứng theo quy định.');
            if ($nh->taiKhoan) {
                $nh->taiKhoan->khoaHoacTuChoi();
            }
            return true;
        });
    }

    public function capNhatThongTinNganHang(
        string $nhMa,
        array $nh,
        ?UploadedFile $iconPGD = null,
        ?UploadedFile $iconATM = null
    ): NganHang {
        $nganHang = NganHang::with('xaPhuong')->findOrFail($nhMa);

        $updates = [];
        if (!empty($nh['nhTenVietTat'])) {
            $existsVT = NganHang::where('NH_Ma', '<>', $nhMa)
                ->whereRaw('LOWER("NH_TenVietTat") = ?', [mb_strtolower(trim($nh['nhTenVietTat']), 'UTF-8')])
                ->exists();
            if ($existsVT) {
                throw new InvalidArgumentException('Tên viết tắt đã trùng với một Ngân hàng khác.');
            }
            $updates['NH_TenVietTat'] = trim($nh['nhTenVietTat']);
        }
        if (!empty($nh['nhTenDayDu'])) {
            $existsDD = NganHang::where('NH_Ma', '<>', $nhMa)
                ->whereRaw('LOWER("NH_TenDayDu") = ?', [mb_strtolower(trim($nh['nhTenDayDu']), 'UTF-8')])
                ->exists();
            if ($existsDD) {
                throw new InvalidArgumentException('Tên đầy đủ đã trùng với một Ngân hàng khác.');
            }
            $updates['NH_TenDayDu'] = trim($nh['nhTenDayDu']);
        }
        if (array_key_exists('soNha', $nh)) {
            $updates['NH_SoNha'] = $nh['soNha'] !== '' ? trim((string) $nh['soNha']) : null;
        }
        if (!empty($nh['tenDuong'])) {
            $updates['NH_TenDuong'] = trim((string) $nh['tenDuong']);
        }
        if (!empty($nh['soDienThoai'])) {
            $updates['NH_SoDienThoai'] = trim((string) $nh['soDienThoai']);
        }

        // Nếu thay đổi tọa độ trụ sở chính thì tự động xác định lại Xã/Phường (UC09)
        if (isset($nh['viDo']) && isset($nh['kinhDo']) && $nh['viDo'] !== '' && $nh['kinhDo'] !== '') {
            $viDo = (float) $nh['viDo'];
            $kinhDo = (float) $nh['kinhDo'];
            $xp = $this->gisService->xacDinhXaPhuongTuToaDo($viDo, $kinhDo);
            if (!$xp) {
                throw new InvalidArgumentException('Tọa độ trụ sở mới chọn nằm ngoài địa bàn TP. Cần Thơ.');
            }
            $updates['NH_ViDo'] = round($viDo, 7);
            $updates['NH_KinhDo'] = round($kinhDo, 7);
            $updates['XP_Ma'] = $xp->XP_Ma;
            if (empty($updates['NH_TenDuong']) && empty($nh['tenDuong'])) {
                $auto = $this->gisService->autoFillDiaChiTuViTri($viDo, $kinhDo);
                if (!empty($auto['tenDuong'])) {
                    $updates['NH_TenDuong'] = $auto['tenDuong'];
                }
            }
        }

        if ($iconPGD) {
            $updates['NH_IconPGD'] = $this->luuFileIcon($iconPGD, strtolower($nhMa) . '_pgd_' . time());
        }
        if ($iconATM) {
            $updates['NH_IconATM'] = $this->luuFileIcon($iconATM, strtolower($nhMa) . '_atm_' . time());
        }

        $trangThaiHienTai = (int) $nganHang->NH_TrangThaiDuyet;
        $canGuiDuyetLai = ($trangThaiHienTai === 2);

        if ($canGuiDuyetLai) {
            // Chuyển 2 -> 0 (Chờ duyệt lại), cập nhật thời điểm nộp lại, giữ tạm NH_LyDoTuChoi cũ để Admin đối chiếu khi duyệt lại
            $updates['NH_TrangThaiDuyet'] = 0;
            $updates['NH_NgayDangKy'] = now();
        } elseif ($trangThaiHienTai === 0) {
            $updates['NH_NgayDangKy'] = now();
        }

        return DB::transaction(function () use ($nganHang, $updates, $canGuiDuyetLai) {
            $nganHang->capNhatThongTin($updates);
            if ($canGuiDuyetLai && $nganHang->taiKhoan) {
                $nganHang->taiKhoan->TK_TrangThai = 0;
                $nganHang->taiKhoan->save();
            }
            return $nganHang->fresh(['xaPhuong', 'taiKhoan']);
        });
    }

    public function formatNganHangInfo(NganHang $nh): array
    {
        return [
            'nhMa' => $nh->NH_Ma,
            'nhTenVietTat' => $nh->NH_TenVietTat,
            'nhTenDayDu' => $nh->NH_TenDayDu,
            'soNha' => $nh->NH_SoNha,
            'tenDuong' => $nh->NH_TenDuong,
            'soDienThoai' => $nh->NH_SoDienThoai,
            'viDo' => (float) $nh->NH_ViDo,
            'kinhDo' => (float) $nh->NH_KinhDo,
            'iconPGD' => $nh->NH_IconPGD,
            'iconATM' => $nh->NH_IconATM,
            'trangThaiDuyet' => (int) $nh->NH_TrangThaiDuyet,
            'lyDoTuChoi' => $nh->NH_LyDoTuChoi,
            'ngayDangKy' => $nh->NH_NgayDangKy,
            'xpMa' => $nh->XP_Ma,
            'xpTen' => optional($nh->xaPhuong)->XP_Ten,
            'diaChiDayDu' => $nh->layDiaChiDayDu(),
            'taiKhoan' => $nh->relationLoaded('taiKhoan') && $nh->taiKhoan ? [
                'tkMa' => $nh->taiKhoan->TK_Ma,
                'tenDangNhap' => $nh->taiKhoan->TK_TenDangNhap,
                'hoTen' => $nh->taiKhoan->TK_HoTen,
                'email' => $nh->taiKhoan->TK_Email,
                'soDienThoai' => $nh->taiKhoan->TK_SoDienThoai,
            ] : null,
        ];
    }

    private function luuFileIcon(UploadedFile $file, string $prefix): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        if (!in_array($ext, ['svg', 'png', 'jpg', 'jpeg', 'webp'], true)) {
            throw new InvalidArgumentException('Tệp Icon chỉ chấp nhận định dạng ảnh SVG, PNG, JPG hoặc WEBP.');
        }
        $destDir = public_path('uploads/icons');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }
        $fileName = $prefix . '.' . $ext;
        $file->move($destDir, $fileName);
        return '/uploads/icons/' . $fileName;
    }

    private function sinhIconSvgMacDinh(string $code, string $type, string $color): string
    {
        $destDir = public_path('uploads/icons');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0775, true);
        }
        $safeCode = htmlspecialchars(substr($code, 0, 5), ENT_QUOTES, 'UTF-8');
        $safeCol = preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#1d4ed8';
        $fileName = strtolower($code) . '_' . strtolower($type) . '.svg';

        if ($type === 'PGD') {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="44" height="52" viewBox="0 0 44 52">
  <path d="M22 50 L14 39 H7 A5 5 0 0 1 2 34 V8 A5 5 0 0 1 7 3 H37 A5 5 0 0 1 42 8 V34 A5 5 0 0 1 37 39 H30 Z" fill="{$safeCol}" stroke="#ffffff" stroke-width="2.2"/>
  <rect x="5" y="6" width="34" height="12" rx="2.5" fill="#0f172a" opacity="0.35"/>
  <text x="22" y="15" text-anchor="middle" font-family="Arial, sans-serif" font-weight="900" font-size="9" fill="#ffffff">{$safeCode}</text>
  <polygon points="22,20 11,25 33,25" fill="#ffffff"/>
  <rect x="13" y="26" width="3" height="7" fill="#ffffff"/>
  <rect x="20.5" y="26" width="3" height="7" fill="#ffffff"/>
  <rect x="28" y="26" width="3" height="7" fill="#ffffff"/>
  <rect x="10" y="33.5" width="24" height="2.5" rx="1" fill="#ffffff"/>
</svg>
SVG;
        } else {
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="40" height="50" viewBox="0 0 40 50">
  <path d="M20 48 C20 48 37 30.5 37 18.5 A17 17 0 1 0 3 18.5 C3 30.5 20 48 20 48 Z" fill="{$safeCol}" stroke="#ffffff" stroke-width="2.2"/>
  <circle cx="20" cy="18.5" r="12.5" fill="#ffffff"/>
  <text x="20" y="16.5" text-anchor="middle" font-family="Arial, sans-serif" font-weight="900" font-size="8.2" fill="{$safeCol}">{$safeCode}</text>
  <rect x="9.5" y="19.5" width="21" height="9" rx="3" fill="#f59e0b"/>
  <text x="20" y="26.3" text-anchor="middle" font-family="Arial, sans-serif" font-weight="900" font-size="7.2" fill="#ffffff">ATM</text>
</svg>
SVG;
        }

        file_put_contents($destDir . DIRECTORY_SEPARATOR . $fileName, $svg);
        return '/uploads/icons/' . $fileName;
    }
}
