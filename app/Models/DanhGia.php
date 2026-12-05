<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DanhGia extends Model
{
    use HasFactory;

    protected $table = 'danhgia';

    protected $fillable = [
        'user_id',
        'sach_id',
        'so_sao',
        'noi_dung',
    ];

    protected $casts = [
        'so_sao' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sach(): BelongsTo
    {
        return $this->belongsTo(Sach::class);
    }
}
