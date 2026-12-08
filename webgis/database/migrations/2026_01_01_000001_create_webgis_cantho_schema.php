<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis;');

        // 1. Bảng TAI_KHOAN
        DB::statement('
            CREATE TABLE "TAI_KHOAN" (
                "TK_Ma" SERIAL PRIMARY KEY,
                "TK_TenDangNhap" VARCHAR(50) NOT NULL UNIQUE,
                "TK_MatKhau" VARCHAR(255) NOT NULL,
                "TK_HoTen" VARCHAR(100) NOT NULL,
                "TK_Email" VARCHAR(100) NOT NULL UNIQUE,
                "TK_SoDienThoai" VARCHAR(15),
                "TK_VaiTro" VARCHAR(20) NOT NULL DEFAULT \'BANK\' CHECK ("TK_VaiTro" IN (\'ADMIN\', \'BANK\')),
                "TK_TrangThai" SMALLINT NOT NULL DEFAULT 0 CHECK ("TK_TrangThai" IN (0, 1, 2)),
                "TK_NgayTao" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
        ');

        // 2. Bảng XA_PHUONG (103 Xã/Phường TP. Cần Thơ mới - Gói GIS v5.2.0)
        DB::statement('
            CREATE TABLE "XA_PHUONG" (
                "XP_Ma" VARCHAR(15) PRIMARY KEY,
                "XP_Ten" VARCHAR(100) NOT NULL,
                "XP_CapHanhChinh" VARCHAR(30) NOT NULL DEFAULT \'Phường\' CHECK ("XP_CapHanhChinh" IN (\'Phường\', \'Xã\')),
                "XP_DienTichKm2" NUMERIC(8,2) NOT NULL CHECK ("XP_DienTichKm2" > 0),
                "XP_RanhGioi" GEOMETRY(MultiPolygon, 4326) NOT NULL
            );
        ');
        DB::statement('CREATE INDEX "idx_xa_phuong_ranh_gioi_gist" ON "XA_PHUONG" USING GIST ("XP_RanhGioi");');

        // 3. Bảng NGAN_HANG
        DB::statement('
            CREATE TABLE "NGAN_HANG" (
                "NH_Ma" VARCHAR(20) PRIMARY KEY,
                "NH_TenVietTat" VARCHAR(30) NOT NULL UNIQUE,
                "NH_TenDayDu" VARCHAR(150) NOT NULL UNIQUE,
                "NH_SoNha" VARCHAR(50),
                "NH_TenDuong" VARCHAR(120) NOT NULL,
                "NH_SoDienThoai" VARCHAR(15) NOT NULL,
                "NH_ViDo" NUMERIC(10,7) NOT NULL CHECK ("NH_ViDo" BETWEEN 9.2000000 AND 10.4000000),
                "NH_KinhDo" NUMERIC(10,7) NOT NULL CHECK ("NH_KinhDo" BETWEEN 105.2000000 AND 106.3500000),
                "NH_IconPGD" VARCHAR(255) NOT NULL,
                "NH_IconATM" VARCHAR(255) NOT NULL,
                "NH_TrangThaiDuyet" SMALLINT NOT NULL DEFAULT 0 CHECK ("NH_TrangThaiDuyet" IN (0, 1, 2)),
                "NH_LyDoTuChoi" VARCHAR(255),
                "NH_NgayDangKy" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                "XP_Ma" VARCHAR(15) NOT NULL REFERENCES "XA_PHUONG"("XP_Ma") ON UPDATE CASCADE ON DELETE RESTRICT,
                "TK_Ma" INTEGER NOT NULL UNIQUE REFERENCES "TAI_KHOAN"("TK_Ma") ON UPDATE CASCADE ON DELETE RESTRICT
            );
        ');

        // 4. Bảng PHONG_GIAO_DICH
        DB::statement('
            CREATE TABLE "PHONG_GIAO_DICH" (
                "PGD_Ma" VARCHAR(20) PRIMARY KEY,
                "PGD_Ten" VARCHAR(150) NOT NULL,
                "PGD_SoNha" VARCHAR(50),
                "PGD_TenDuong" VARCHAR(120) NOT NULL,
                "PGD_SoDienThoai" VARCHAR(15) NOT NULL,
                "PGD_ViDo" NUMERIC(10,7) NOT NULL CHECK ("PGD_ViDo" BETWEEN 9.2000000 AND 10.4000000),
                "PGD_KinhDo" NUMERIC(10,7) NOT NULL CHECK ("PGD_KinhDo" BETWEEN 105.2000000 AND 106.3500000),
                "PGD_TrangThai" SMALLINT NOT NULL DEFAULT 1 CHECK ("PGD_TrangThai" IN (0, 1)),
                "NH_Ma" VARCHAR(20) NOT NULL REFERENCES "NGAN_HANG"("NH_Ma") ON UPDATE CASCADE ON DELETE CASCADE,
                "XP_Ma" VARCHAR(15) NOT NULL REFERENCES "XA_PHUONG"("XP_Ma") ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT "uq_pgd_nh_ten" UNIQUE ("NH_Ma", "PGD_Ten")
            );
        ');
        DB::statement('
            CREATE INDEX "idx_pgd_point_gist" ON "PHONG_GIAO_DICH"
            USING GIST (ST_SetSRID(ST_MakePoint("PGD_KinhDo"::double precision, "PGD_ViDo"::double precision), 4326));
        ');

        // 5. Bảng TRU_ATM (Cho phép nhiều trụ ATM trùng cặp tọa độ ATM_ViDo, ATM_KinhDo)
        DB::statement('
            CREATE TABLE "TRU_ATM" (
                "ATM_Ma" VARCHAR(20) PRIMARY KEY,
                "ATM_SoHieu" VARCHAR(30) NOT NULL,
                "ATM_SoNha" VARCHAR(50),
                "ATM_TenDuong" VARCHAR(120) NOT NULL,
                "ATM_MoTaViTri" VARCHAR(200),
                "ATM_ViDo" NUMERIC(10,7) NOT NULL CHECK ("ATM_ViDo" BETWEEN 9.2000000 AND 10.4000000),
                "ATM_KinhDo" NUMERIC(10,7) NOT NULL CHECK ("ATM_KinhDo" BETWEEN 105.2000000 AND 106.3500000),
                "ATM_TrangThai" SMALLINT NOT NULL DEFAULT 1 CHECK ("ATM_TrangThai" IN (0, 1)),
                "NH_Ma" VARCHAR(20) NOT NULL REFERENCES "NGAN_HANG"("NH_Ma") ON UPDATE CASCADE ON DELETE CASCADE,
                "XP_Ma" VARCHAR(15) NOT NULL REFERENCES "XA_PHUONG"("XP_Ma") ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT "uq_atm_nh_sohieu" UNIQUE ("NH_Ma", "ATM_SoHieu")
            );
        ');
        DB::statement('
            CREATE INDEX "idx_atm_point_gist" ON "TRU_ATM"
            USING GIST (ST_SetSRID(ST_MakePoint("ATM_KinhDo"::double precision, "ATM_ViDo"::double precision), 4326));
        ');

        // 6. Bảng CHAP_NHAN_THE
        DB::statement('
            CREATE TABLE "CHAP_NHAN_THE" (
                "CNT_Ma" SERIAL PRIMARY KEY,
                "NH_Ma_ChuQuan" VARCHAR(20) NOT NULL REFERENCES "NGAN_HANG"("NH_Ma") ON UPDATE CASCADE ON DELETE CASCADE,
                "NH_Ma_PhatHanh" VARCHAR(20) NOT NULL REFERENCES "NGAN_HANG"("NH_Ma") ON UPDATE CASCADE ON DELETE CASCADE,
                "CNT_NgayHieuLuc" DATE NOT NULL DEFAULT CURRENT_DATE,
                "CNT_TrangThai" SMALLINT NOT NULL DEFAULT 1 CHECK ("CNT_TrangThai" IN (0, 1)),
                "CNT_GhiChu" VARCHAR(200),
                CONSTRAINT "chk_cnt_khac_nh" CHECK ("NH_Ma_ChuQuan" <> "NH_Ma_PhatHanh"),
                CONSTRAINT "uq_cnt_cap_nh" UNIQUE ("NH_Ma_ChuQuan", "NH_Ma_PhatHanh")
            );
        ');

        // 7. Bảng LOAI_GIAO_DICH
        DB::statement('
            CREATE TABLE "LOAI_GIAO_DICH" (
                "LGD_Ma" VARCHAR(20) PRIMARY KEY,
                "LGD_Ten" VARCHAR(100) NOT NULL UNIQUE,
                "LGD_MoTa" VARCHAR(255)
            );
        ');

        // 8. Bảng BIEU_PHI_GIAO_DICH
        DB::statement('
            CREATE TABLE "BIEU_PHI_GIAO_DICH" (
                "CNT_Ma" INTEGER NOT NULL REFERENCES "CHAP_NHAN_THE"("CNT_Ma") ON UPDATE CASCADE ON DELETE CASCADE,
                "LGD_Ma" VARCHAR(20) NOT NULL REFERENCES "LOAI_GIAO_DICH"("LGD_Ma") ON UPDATE CASCADE ON DELETE CASCADE,
                "BP_MucPhi" NUMERIC(12,0) NOT NULL DEFAULT 0 CHECK ("BP_MucPhi" >= 0),
                "BP_NgayCapNhat" TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY ("CNT_Ma", "LGD_Ma")
            );
        ');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS "BIEU_PHI_GIAO_DICH" CASCADE;');
        DB::statement('DROP TABLE IF EXISTS "LOAI_GIAO_DICH" CASCADE;');
        DB::statement('DROP TABLE IF EXISTS "CHAP_NHAN_THE" CASCADE;');
        DB::statement('DROP TABLE IF EXISTS "TRU_ATM" CASCADE;');
        DB::statement('DROP TABLE IF EXISTS "PHONG_GIAO_DICH" CASCADE;');
        DB::statement('DROP TABLE IF EXISTS "NGAN_HANG" CASCADE;');
        DB::statement('DROP TABLE IF EXISTS "XA_PHUONG" CASCADE;');
        DB::statement('DROP TABLE IF EXISTS "TAI_KHOAN" CASCADE;');
    }
};
