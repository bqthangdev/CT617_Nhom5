<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class BieuPhiGiaoDich extends Model
{
    protected $table = 'BIEU_PHI_GIAO_DICH';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'CNT_Ma',
        'LGD_Ma',
        'BP_MucPhi',
        'BP_NgayCapNhat',
    ];

    public function chapNhanThe(): BelongsTo
    {
        return $this->belongsTo(ChapNhanThe::class, 'CNT_Ma', 'CNT_Ma');
    }

    public function loaiGiaoDich(): BelongsTo
    {
        return $this->belongsTo(LoaiGiaoDich::class, 'LGD_Ma', 'LGD_Ma');
    }

    public function thietLapMucPhi(float $mucPhi): void
    {
        $this->BP_MucPhi = max(0, round($mucPhi, 0));
        $this->BP_NgayCapNhat = now();
    }

    public function capNhatMucPhi(float $mucPhiMoi): void
    {
        $phi = max(0, round($mucPhiMoi, 0));
        DB::update('
            UPDATE "BIEU_PHI_GIAO_DICH"
            SET "BP_MucPhi" = ?, "BP_NgayCapNhat" = CURRENT_TIMESTAMP
            WHERE "CNT_Ma" = ? AND "LGD_Ma" = ?
        ', [$phi, $this->CNT_Ma, $this->LGD_Ma]);
        $this->BP_MucPhi = $phi;
    }

    public static function capNhatHoacTao(int $cntMa, string $lgdMa, float $mucPhi): self
    {
        $phi = max(0, round($mucPhi, 0));
        DB::statement('
            INSERT INTO "BIEU_PHI_GIAO_DICH" ("CNT_Ma", "LGD_Ma", "BP_MucPhi", "BP_NgayCapNhat")
            VALUES (?, ?, ?, CURRENT_TIMESTAMP)
            ON CONFLICT ("CNT_Ma", "LGD_Ma")
            DO UPDATE SET "BP_MucPhi" = EXCLUDED."BP_MucPhi", "BP_NgayCapNhat" = CURRENT_TIMESTAMP
        ', [$cntMa, $lgdMa, $phi]);

        return self::where('CNT_Ma', $cntMa)->where('LGD_Ma', $lgdMa)->firstOrFail();
    }

    public function thoaManMucPhiToiDa(float $phiToiDa): bool
    {
        return (float) $this->BP_MucPhi <= $phiToiDa;
    }
}
