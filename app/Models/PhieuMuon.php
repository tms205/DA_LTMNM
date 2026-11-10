<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class PhieuMuon extends Model
{
    use HasFactory;

    public const ChoDuyet = 'cho_duyet';

    public const DangMuon = 'dang_muon';

    public const QuaHan = 'qua_han';

    public const ChoXacNhanTra = 'cho_xac_nhan_tra';

    public const DaTra = 'da_tra';

    public const TuChoi = 'tu_choi';

    public const BorrowedStatuses = [self::DangMuon, self::QuaHan];

    public const HoldingStatuses = [...self::BorrowedStatuses, self::ChoXacNhanTra];

    protected $table = 'phieu_muons';

    protected $fillable = [
        'user_id',
        'sach_id',
        'ngay_muon',
        'ngay_tra_du_kien',
        'ngay_tra_thuc_te',
        'trang_thai',
        'ghi_chu',
        'yeu_cau_truc_tuyen',
        'ly_do_tu_choi',
    ];

    protected $casts = [
        'ngay_muon' => 'date',
        'ngay_tra_du_kien' => 'date',
        'ngay_tra_thuc_te' => 'date',
        'yeu_cau_truc_tuyen' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sach(): BelongsTo
    {
        return $this->belongsTo(Sach::class);
    }

    public function phieuPhat(): HasOne
    {
        return $this->hasOne(PhieuPhat::class);
    }

    public function scopeCuaNguoiDung(Builder $query, User $user): Builder
    {
        return $query->whereBelongsTo($user);
    }

    public function isQuaHan(): bool
    {
        return in_array($this->trang_thai, self::HoldingStatuses, true)
            && $this->ngay_tra_du_kien?->isBefore(today()) === true;
    }

    public function soNgayQuaHanHienTai(): int
    {
        if (! $this->isQuaHan() || ! $this->ngay_tra_du_kien) {
            return 0;
        }

        return max(1, (int) $this->ngay_tra_du_kien->diffInDays(today()));
    }

    public function trangThaiHienThi(): string
    {
        return in_array($this->trang_thai, self::BorrowedStatuses, true)
            ? ($this->isQuaHan() ? self::QuaHan : self::DangMuon)
            : $this->trang_thai;
    }

    public function nhanTrangThai(): string
    {
        return self::cacTrangThai()[$this->trangThaiHienThi()] ?? $this->trang_thai;
    }

    /** @return array<string, string> */
    public static function cacTrangThai(): array
    {
        return [
            self::ChoDuyet => 'Chờ duyệt mượn',
            self::DangMuon => 'Đang mượn',
            self::ChoXacNhanTra => 'Chờ xác nhận trả',
            self::DaTra => 'Đã trả',
            self::TuChoi => 'Từ chối mượn',
            self::QuaHan => 'Quá hạn',
        ];
    }

    public function scopeDangGiu(Builder $query): Builder
    {
        return $query->whereIn('trang_thai', self::HoldingStatuses);
    }

    public function scopeLocTrangThai(Builder $query, string $trangThai): Builder
    {
        return match ($trangThai) {
            self::DangMuon => $query->whereIn('trang_thai', self::BorrowedStatuses)->where('ngay_tra_du_kien', '>=', today()->toDateString()),
            self::QuaHan => $query->dangGiu()->where('ngay_tra_du_kien', '<', today()->toDateString()),
            self::ChoDuyet, self::ChoXacNhanTra, self::DaTra, self::TuChoi => $query->where('trang_thai', $trangThai),
            default => $query,
        };
    }

    public function coTheYeuCauTra(): bool
    {
        return in_array($this->trang_thai, self::BorrowedStatuses, true);
    }

    public function coTheXacNhanTra(): bool
    {
        return $this->trang_thai === self::ChoXacNhanTra
            || (! $this->yeu_cau_truc_tuyen && $this->coTheYeuCauTra());
    }

    public function coTheSuaTaiQuay(): bool
    {
        return ! $this->yeu_cau_truc_tuyen && $this->coTheYeuCauTra();
    }

    /**
     * Check if the loan has an actual return date that exceeds the expected return date,
     * and create or update the penalty fine ticket.
     * Note: Fine ticket is ONLY created when actual return date is strictly after expected return date.
     */
    public function kiemTraVaTaoPhieuPhat(?Carbon $ngayTra = null): ?PhieuPhat
    {
        $ngayTraThucTe = $ngayTra ?? ($this->ngay_tra_thuc_te ? Carbon::parse($this->ngay_tra_thuc_te) : null);

        // Phiếu phạt CHỈ ĐƯỢC SINH RA khi ngày trả thực tế lớn hơn ngày trả dự kiến
        if (! $ngayTraThucTe || ! $this->ngay_tra_du_kien || ! $ngayTraThucTe->isAfter($this->ngay_tra_du_kien)) {
            return null;
        }

        $soNgayQuaHan = (int) $this->ngay_tra_du_kien->diffInDays($ngayTraThucTe);
        if ($soNgayQuaHan < 1) {
            $soNgayQuaHan = 1;
        }

        $tinhPhat = PhieuPhat::tinhTienPhat($soNgayQuaHan);
        $donGia = $tinhPhat['don_gia'];
        $tongTien = $tinhPhat['tong_tien'];
        $tenSach = Str::limit($this->sach?->ten_sach ?? 'Sách #'.$this->sach_id, 140);
        $lyDo = "Quá hạn mượn sách \"{$tenSach}\" ({$soNgayQuaHan} ngày. {$tinhPhat['dien_giai']})";

        if ($this->phieuPhat) {
            if ($this->phieuPhat->isChuaNop()) {
                $this->phieuPhat->update([
                    'so_ngay_qua_han' => $soNgayQuaHan,
                    'tien_phat_moi_ngay' => $donGia,
                    'tong_tien_phat' => $tongTien,
                    'ly_do' => $lyDo,
                ]);
            }

            return $this->phieuPhat;
        }

        return $this->phieuPhat()->create([
            'user_id' => $this->user_id,
            'so_ngay_qua_han' => $soNgayQuaHan,
            'tien_phat_moi_ngay' => $donGia,
            'tong_tien_phat' => $tongTien,
            'ly_do' => $lyDo,
            'trang_thai' => PhieuPhat::TRANG_THAI_CHUA_NOP,
        ]);
    }
}
