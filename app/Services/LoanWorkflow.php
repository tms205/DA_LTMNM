<?php

namespace App\Services;

use App\Models\PhieuMuon;
use App\Models\PhieuPhat;
use App\Models\Sach;
use App\Models\User;
use App\Notifications\LoanActivityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class LoanWorkflow
{
    public function __construct(private LibrarySettings $settings) {}

    /** @param list<int> $bookIds */
    public function requestLoans(User $reader, array $bookIds): void
    {
        DB::transaction(function () use ($reader, $bookIds): void {
            $reader = User::query()->lockForUpdate()->findOrFail($reader->id);
            $this->ensureReaderMayBorrow($reader);

            $books = Sach::query()->withCount(['phieuMuonsDangMuon as dang_muon_count'])
                ->whereKey($bookIds)->orderBy('id')->get();

            if ($books->count() !== count($bookIds)) {
                throw ValidationException::withMessages(['book_ids' => 'Có sách đã bị xóa khỏi danh mục.']);
            }

            $existing = $reader->phieuMuons()->whereIn('sach_id', $bookIds)
                ->whereIn('trang_thai', [PhieuMuon::ChoDuyet, ...PhieuMuon::HoldingStatuses])
                ->pluck('sach_id')->all();

            foreach ($books as $book) {
                if (in_array($book->id, $existing, true) || $book->so_luong_con_lai < 1) {
                    throw ValidationException::withMessages([
                        'book_ids' => "“{$book->ten_sach}” đã hết hoặc đã có trong tủ sách của bạn.",
                    ]);
                }
            }

            $firstLoanId = null;

            foreach ($books as $book) {
                $loan = $reader->phieuMuons()->create([
                    'sach_id' => $book->id,
                    'trang_thai' => PhieuMuon::ChoDuyet,
                    'yeu_cau_truc_tuyen' => true,
                ]);
                $firstLoanId ??= $loan->id;
            }

            $description = $books->count() === 1
                ? "“{$books->first()->ten_sach}”"
                : $books->count().' đầu sách';

            $this->notifyAdmins('Yêu cầu mượn mới', "{$reader->name} vừa đăng ký mượn {$description}.", $firstLoanId);
        }, attempts: 3);
    }

    public function approve(PhieuMuon $loan): void
    {
        DB::transaction(function () use ($loan): void {
            $book = Sach::query()->lockForUpdate()->findOrFail($loan->sach_id);
            $reader = User::query()->lockForUpdate()->findOrFail($loan->user_id);
            $loan = PhieuMuon::query()->lockForUpdate()->findOrFail($loan->id);
            $this->ensurePending($loan);
            $this->ensureReaderMayBorrow($reader);

            if ($reader->phieuMuons()->dangGiu()->where('sach_id', $book->id)->exists()) {
                throw ValidationException::withMessages(['sach_id' => 'Độc giả đang giữ một bản của đầu sách này.']);
            }

            $this->ensureBookAvailable($book);
            $date = today();
            $due = $date->copy()->addDays((int) $this->settings->current()->borrow_duration_days);

            $loan->update([
                'trang_thai' => PhieuMuon::DangMuon,
                'ngay_muon' => $date,
                'ngay_tra_du_kien' => $due,
            ]);

            $reader->notifyNow(new LoanActivityNotification(
                'Yêu cầu mượn đã được duyệt',
                "“{$book->ten_sach}” đã được duyệt. Hạn trả: ".$due->format('d/m/Y').'.',
                $loan->id,
            ));
        }, attempts: 3);
    }

    public function reject(PhieuMuon $loan, string $reason): void
    {
        DB::transaction(function () use ($loan, $reason): void {
            $loan = PhieuMuon::query()->with(['user', 'sach'])->lockForUpdate()->findOrFail($loan->id);
            $this->ensurePending($loan);
            $loan->update(['trang_thai' => PhieuMuon::TuChoi, 'ly_do_tu_choi' => $reason]);

            $loan->user->notifyNow(new LoanActivityNotification(
                'Yêu cầu mượn bị từ chối',
                "“{$loan->sach->ten_sach}” chưa được duyệt. Lý do: {$reason}",
                $loan->id,
            ));
        }, attempts: 3);
    }

    public function requestReturn(User $reader, PhieuMuon $loan): void
    {
        DB::transaction(function () use ($reader, $loan): void {
            $loan = $reader->phieuMuons()->with('sach')->lockForUpdate()->findOrFail($loan->id);

            if (! $loan->coTheYeuCauTra()) {
                throw ValidationException::withMessages(['loan' => 'Chỉ có thể yêu cầu trả sách đang mượn.']);
            }

            $loan->update([
                'trang_thai' => PhieuMuon::ChoXacNhanTra,
                'ly_do_tu_choi' => null,
            ]);
            $this->notifyAdmins(
                'Yêu cầu trả sách mới',
                "{$reader->name} yêu cầu trả “{$loan->sach->ten_sach}”.",
                $loan->id,
            );
        }, attempts: 3);
    }

    public function rejectReturn(PhieuMuon $loan, string $reason): void
    {
        DB::transaction(function () use ($loan, $reason): void {
            $loan = PhieuMuon::query()->with(['user', 'sach'])->lockForUpdate()->findOrFail($loan->id);

            if ($loan->trang_thai !== PhieuMuon::ChoXacNhanTra) {
                throw ValidationException::withMessages(['loan' => 'Yêu cầu trả này đã được xử lý.']);
            }

            $restoredStatus = $loan->ngay_tra_du_kien?->isBefore(today())
                ? PhieuMuon::QuaHan
                : PhieuMuon::DangMuon;

            $loan->update([
                'trang_thai' => $restoredStatus,
                'ly_do_tu_choi' => $reason,
            ]);

            $loan->user->notifyNow(new LoanActivityNotification(
                'Yêu cầu trả sách bị từ chối',
                "Yêu cầu trả “{$loan->sach->ten_sach}” chưa được xác nhận. Lý do: {$reason}",
                $loan->id,
            ));
        }, attempts: 3);
    }

    public function confirmReturn(PhieuMuon $loan): ?PhieuPhat
    {
        return DB::transaction(function () use ($loan): ?PhieuPhat {
            $book = Sach::query()->lockForUpdate()->findOrFail($loan->sach_id);
            $reader = User::query()->lockForUpdate()->findOrFail($loan->user_id);
            $loan = PhieuMuon::query()->lockForUpdate()->findOrFail($loan->id);

            if (! $loan->coTheXacNhanTra() || $loan->sach_id !== $book->id || $loan->user_id !== $reader->id) {
                throw ValidationException::withMessages(['loan' => 'Phiếu không còn ở trạng thái có thể xác nhận trả.']);
            }

            $date = today();
            $loan->setRelation('sach', $book)->setRelation('user', $reader);
            $loan->update(['trang_thai' => PhieuMuon::DaTra, 'ngay_tra_thuc_te' => $date]);
            $fine = $this->applyLateReturn($loan);

            $message = "Thư viện đã nhận lại “{$book->ten_sach}”.";
            if ($fine) {
                $message .= ' Phí trả trễ: '.number_format($fine->tong_tien_phat, 0, ',', '.').' đ.';
            }

            $reader->notifyNow(new LoanActivityNotification('Đã xác nhận trả sách', $message, $loan->id));

            return $fine;
        }, attempts: 3);
    }

    public function ensureReaderMayBorrow(User $reader): void
    {
        $assessment = $reader->danhGiaLyLich();

        if (! $reader->isUser() || ! $assessment['co_the_muon']) {
            throw ValidationException::withMessages([
                'user_id' => $assessment['ly_do_khong_the_muon'] ?? 'Tài khoản không đủ điều kiện mượn.',
            ]);
        }
    }

    public function ensureBookAvailable(Sach $book, ?int $exceptLoanId = null): void
    {
        $holding = $book->phieuMuonsDangMuon()
            ->when($exceptLoanId !== null, fn ($query) => $query->whereKeyNot($exceptLoanId))
            ->lockForUpdate()
            ->pluck('phieu_muons.id')
            ->count();

        if ($holding >= $book->so_luong) {
            throw ValidationException::withMessages(['sach_id' => 'Sách này hiện đã được mượn hết.']);
        }
    }

    public function applyLateReturn(PhieuMuon $loan): ?PhieuPhat
    {
        $fine = $loan->kiemTraVaTaoPhieuPhat();

        if ($fine && $fine->so_ngay_qua_han > PhieuPhat::MOC_NGAY_CAM_MUON) {
            $loan->user->update([
                'khoa_muon_sach' => true,
                'ly_do_khoa' => "Tự động cấm mượn: trả sách trễ {$fine->so_ngay_qua_han} ngày.",
            ]);
        }

        return $fine;
    }

    private function ensurePending(PhieuMuon $loan): void
    {
        if ($loan->trang_thai !== PhieuMuon::ChoDuyet) {
            throw ValidationException::withMessages(['loan' => 'Yêu cầu mượn này đã được xử lý.']);
        }
    }

    private function notifyAdmins(string $title, string $message, int $loanId): void
    {
        $notification = new LoanActivityNotification($title, $message, $loanId, forAdmin: true);

        User::query()->where('role', 'admin')->eachById(
            fn (User $admin) => Notification::sendNow($admin, $notification),
        );
    }
}
