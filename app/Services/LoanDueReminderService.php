<?php

namespace App\Services;

use App\Mail\LoanDueReminderMail;
use App\Models\PhieuMuon;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LoanDueReminderService
{
    /**
     * @return array<int, int>
     */
    public function eligibleUserIds(): array
    {
        return $this->reminderLoans()
            ->distinct()
            ->orderBy('user_id')
            ->pluck('user_id')
            ->map(fn (int $userId): int => $userId)
            ->all();
    }

    /**
     * @return array{
     *     dueToday: Collection<int, array{user: User, loans: Collection<int, PhieuMuon>, sent_today: bool}>,
     *     overdue: Collection<int, array{user: User, loans: Collection<int, PhieuMuon>, sent_today: bool}>
     * }
     */
    public function readerGroups(): array
    {
        $loans = $this->reminderLoans()
            ->with(['user', 'sach.theLoai'])
            ->orderBy('user_id')
            ->orderBy('ngay_tra_du_kien')
            ->orderBy('id')
            ->get();

        [$dueToday, $overdue] = $loans->partition(
            fn (PhieuMuon $loan): bool => $loan->ngay_tra_du_kien->isToday()
        );

        return [
            'dueToday' => $this->groupByReader($dueToday),
            'overdue' => $this->groupByReader($overdue),
        ];
    }

    /**
     * @param  Collection<int, PhieuMuon>  $loans
     * @return Collection<int, array{user: User, loans: Collection<int, PhieuMuon>, sent_today: bool}>
     */
    private function groupByReader(Collection $loans): Collection
    {
        return $loans->groupBy('user_id')
            ->map(function (Collection $loans): array {
                $user = $loans->firstOrFail()->user;

                return [
                    'user' => $user,
                    'loans' => $loans,
                    'sent_today' => $this->wasSentToday($user->id),
                ];
            })
            ->values();
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array{sent: int, skipped: int}
     */
    public function sendToReaders(array $userIds, bool $force = false): array
    {
        $loansByReader = $this->reminderLoans()
            ->with(['user', 'sach.theLoai'])
            ->whereIn('user_id', $userIds)
            ->orderBy('user_id')
            ->orderBy('ngay_tra_du_kien')
            ->orderBy('id')
            ->get()
            ->groupBy('user_id');

        $sent = 0;
        $skipped = 0;

        foreach ($loansByReader as $userId => $loans) {
            $cacheKey = $this->sentCacheKey((int) $userId);

            if (! $force && ! Cache::add($cacheKey, 'sending', now()->addDays(2))) {
                $skipped++;

                continue;
            }

            try {
                $reader = $loans->firstOrFail()->user;
                [$dueTodayLoans, $overdueLoans] = $loans->partition(
                    fn (PhieuMuon $loan): bool => $loan->ngay_tra_du_kien->isToday()
                );

                Mail::to($reader)->send(new LoanDueReminderMail(
                    $reader,
                    $dueTodayLoans->values(),
                    $overdueLoans->values(),
                ));
                Cache::put($cacheKey, 'sent', now()->addDays(2));
                $sent++;
            } catch (Throwable $exception) {
                if (! $force) {
                    Cache::forget($cacheKey);
                }

                throw $exception;
            }
        }

        return compact('sent', 'skipped');
    }

    public function wasSentToday(int $userId): bool
    {
        return Cache::has($this->sentCacheKey($userId));
    }

    /** @return Builder<PhieuMuon> */
    private function reminderLoans(): Builder
    {
        return PhieuMuon::query()->dangGiu()->whereDate('ngay_tra_du_kien', '<=', today());
    }

    private function sentCacheKey(int $userId): string
    {
        return 'loan-due-reminder:'.today()->toDateString().":user:{$userId}";
    }
}
