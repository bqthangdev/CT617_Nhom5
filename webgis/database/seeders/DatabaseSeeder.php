<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $wardsPath = database_path('seeders/data/wards_v520.json');
        $bankingPath = database_path('seeders/data/banking_seed.json');

        $wards = json_decode(file_get_contents($wardsPath), true);
        $bundle = json_decode(file_get_contents($bankingPath), true);

        DB::transaction(function () use ($wards, $bundle) {
            // 1. Tài khoản Quản trị viên hệ thống (ADMIN)
            DB::insert('
                INSERT INTO "TAI_KHOAN" ("TK_TenDangNhap", "TK_MatKhau", "TK_HoTen", "TK_Email", "TK_SoDienThoai", "TK_VaiTro", "TK_TrangThai")
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ', [
                'admin',
                Hash::make('Admin@123'),
                'Quản trị viên Cổng WebGIS TP. Cần Thơ',
                'admin@webgis.cantho.gov.vn',
                '02923812345',
                'ADMIN',
                1,
            ]);

            // 2. Nạp 103 Xã/Phường TP. Cần Thơ mới (Gói dữ liệu GIS v5.2.0, SRID = 4326)
            foreach ($wards as $w) {
                $geomJson = json_encode($w['geometry'], JSON_UNESCAPED_UNICODE);
                DB::insert('
                    INSERT INTO "XA_PHUONG" ("XP_Ma", "XP_Ten", "XP_CapHanhChinh", "XP_DienTichKm2", "XP_RanhGioi")
                    VALUES (
                        ?, ?, ?,
                        ROUND((ST_Area(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)::geography) / 1000000.0)::numeric, 2),
                        ST_Multi(ST_MakeValid(ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)))
                    )
                ', [
                    $w['xp_ma'],
                    $w['xp_ten'],
                    $w['xp_cap_hanh_chinh'],
                    $geomJson,
                    $geomJson,
                ]);
            }

            // 3. Nạp Tài khoản Đại diện Ngân hàng & Hồ sơ Ngân hàng (6 đã duyệt + 12 chờ duyệt + 10 bị từ chối)
            $defaultBankHash = Hash::make('Bank@123');
            foreach ($bundle['banks'] as $b) {
                $tkTrangThai = in_array((int) $b['duyet'], [0, 1, 2], true) ? (int) $b['duyet'] : 0;
                $xpBankRow = DB::selectOne('
                    SELECT "XP_Ma" FROM "XA_PHUONG"
                    WHERE ST_Contains("XP_RanhGioi", ST_SetSRID(ST_MakePoint(?::double precision, ?::double precision), 4326))
                    LIMIT 1
                ', [$b['kinh_do'], $b['vi_do']]);
                $xpMaBank = $xpBankRow ? $xpBankRow->XP_Ma : $b['xp_ma'];

                $row = DB::selectOne('
                    INSERT INTO "TAI_KHOAN" ("TK_TenDangNhap", "TK_MatKhau", "TK_HoTen", "TK_Email", "TK_SoDienThoai", "TK_VaiTro", "TK_TrangThai")
                    VALUES (?, ?, ?, ?, ?, \'BANK\', ?)
                    RETURNING "TK_Ma"
                ', [
                    $b['tk_user'],
                    $defaultBankHash,
                    $b['tk_ten'],
                    $b['tk_email'],
                    $b['sdt'],
                    $tkTrangThai,
                ]);

                DB::insert('
                    INSERT INTO "NGAN_HANG" (
                        "NH_Ma", "NH_TenVietTat", "NH_TenDayDu", "NH_SoNha", "NH_TenDuong",
                        "NH_SoDienThoai", "NH_ViDo", "NH_KinhDo", "NH_IconPGD", "NH_IconATM",
                        "NH_TrangThaiDuyet", "NH_LyDoTuChoi", "XP_Ma", "TK_Ma"
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ', [
                    $b['nh_ma'],
                    $b['viet_tat'],
                    $b['ten_day_du'],
                    $b['so_nha'],
                    $b['ten_duong'],
                    $b['sdt'],
                    $b['vi_do'],
                    $b['kinh_do'],
                    $b['icon_pgd'],
                    $b['icon_atm'],
                    $b['duyet'],
                    $b['ly_do_tu_choi'] ?? null,
                    $xpMaBank,
                    $row->TK_Ma,
                ]);
            }

            // 4. Nạp Phòng giao dịch thực tế từ OpenStreetMap (đối chiếu ST_Contains chuẩn xác)
            foreach ($bundle['pgds'] as $p) {
                $xpRow = DB::selectOne('
                    SELECT "XP_Ma" FROM "XA_PHUONG"
                    WHERE ST_Contains("XP_RanhGioi", ST_SetSRID(ST_MakePoint(?::double precision, ?::double precision), 4326))
                    LIMIT 1
                ', [$p['pgd_kinh_do'], $p['pgd_vi_do']]);
                $xpMa = $xpRow ? $xpRow->XP_Ma : $p['xp_ma'];

                DB::insert('
                    INSERT INTO "PHONG_GIAO_DICH" (
                        "PGD_Ma", "PGD_Ten", "PGD_SoNha", "PGD_TenDuong", "PGD_SoDienThoai",
                        "PGD_ViDo", "PGD_KinhDo", "PGD_TrangThai", "NH_Ma", "XP_Ma"
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ', [
                    $p['pgd_ma'],
                    $p['pgd_ten'],
                    $p['pgd_so_nha'] ?: null,
                    $p['pgd_ten_duong'],
                    $p['pgd_sdt'],
                    $p['pgd_vi_do'],
                    $p['pgd_kinh_do'],
                    $p['pgd_trang_thai'],
                    $p['nh_ma'],
                    $xpMa,
                ]);
            }

            // 5. Nạp Trụ ATM thực tế + Cụm nhiều Trụ ATM trùng tọa độ
            foreach ($bundle['atms'] as $a) {
                $xpRow = DB::selectOne('
                    SELECT "XP_Ma" FROM "XA_PHUONG"
                    WHERE ST_Contains("XP_RanhGioi", ST_SetSRID(ST_MakePoint(?::double precision, ?::double precision), 4326))
                    LIMIT 1
                ', [$a['atm_kinh_do'], $a['atm_vi_do']]);
                $xpMa = $xpRow ? $xpRow->XP_Ma : $a['xp_ma'];

                DB::insert('
                    INSERT INTO "TRU_ATM" (
                        "ATM_Ma", "ATM_SoHieu", "ATM_SoNha", "ATM_TenDuong", "ATM_MoTaViTri",
                        "ATM_ViDo", "ATM_KinhDo", "ATM_TrangThai", "NH_Ma", "XP_Ma"
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ', [
                    $a['atm_ma'],
                    $a['atm_so_hieu'],
                    $a['atm_so_nha'] ?: null,
                    $a['atm_ten_duong'],
                    $a['atm_mo_ta'],
                    $a['atm_vi_do'],
                    $a['atm_kinh_do'],
                    $a['atm_trang_thai'],
                    $a['nh_ma'],
                    $xpMa,
                ]);
            }

            // 6. Nạp Danh mục Loại giao dịch
            foreach ($bundle['loai_giao_dich'] as $lgd) {
                DB::insert('
                    INSERT INTO "LOAI_GIAO_DICH" ("LGD_Ma", "LGD_Ten", "LGD_MoTa")
                    VALUES (?, ?, ?)
                ', [$lgd['lgd_ma'], $lgd['lgd_ten'], $lgd['lgd_mo_ta']]);
            }

            // 7. Nạp Chấp nhận thẻ & Biểu phí giao dịch ngoại mạng
            foreach ($bundle['chap_nhan_the'] as $cnt) {
                $cntRow = DB::selectOne('
                    INSERT INTO "CHAP_NHAN_THE" ("NH_Ma_ChuQuan", "NH_Ma_PhatHanh", "CNT_NgayHieuLuc", "CNT_TrangThai", "CNT_GhiChu")
                    VALUES (?, ?, CURRENT_DATE, 1, ?)
                    RETURNING "CNT_Ma"
                ', [$cnt['nh_chu_quan'], $cnt['nh_phat_hanh'], $cnt['ghi_chu']]);

                foreach ($cnt['fees'] as $lgdMa => $mucPhi) {
                    DB::insert('
                        INSERT INTO "BIEU_PHI_GIAO_DICH" ("CNT_Ma", "LGD_Ma", "BP_MucPhi", "BP_NgayCapNhat")
                        VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                    ', [$cntRow->CNT_Ma, $lgdMa, $mucPhi]);
                }
            }
        });
    }
}
