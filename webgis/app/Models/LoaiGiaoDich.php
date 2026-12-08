<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class LoaiGiaoDich extends Model
{
    protected $table = 'LOAI_GIAO_DICH';
    protected $primaryKey = 'LGD_Ma';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'LGD_Ma',
        'LGD_Ten',
        'LGD_MoTa',
    ];

    public static function layTatCaLoaiGiaoDich(): Collection
    {
        return self::orderBy('LGD_Ma')->get();
    }

    public static function kiemTraTonTai(string $lgdMa): bool
    {
        return self::where('LGD_Ma', $lgdMa)->exists();
    }
}
