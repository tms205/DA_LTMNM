<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TacGia extends Model
{
    use HasFactory;

    protected $table = 'tacgia';

    protected $fillable = [
        'ten_tac_gia',
        'nam_sinh',
        'quoc_tich',
        'hinh_anh',
        'tieu_su',
    ];

    public function getHinhAnhUrlAttribute(): ?string
    {
        if (! $this->hinh_anh) {
            return null;
        }

        if (str_starts_with($this->hinh_anh, 'http://') || str_starts_with($this->hinh_anh, 'https://')) {
            return $this->hinh_anh;
        }

        return asset('storage/'.ltrim($this->hinh_anh, '/'));
    }

    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(mb_substr(trim($this->ten_tac_gia), 0, 1));
    }

    public function saches(): BelongsToMany
    {
        return $this->belongsToMany(Sach::class, 'sachtacgia');
    }
}
