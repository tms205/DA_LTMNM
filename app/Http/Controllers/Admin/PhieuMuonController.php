<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PhieuMuonRequest;
use App\Models\PhieuMuon;
use App\Models\Sach;
use App\Models\User;
use App\Services\LoanWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhieuMuonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $keyword = $request->string('q')->trim()->toString();
        if (class_exists(\Normalizer::class)) {
            $keyword = \Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword;
        }
        $trangThai = $request->string('trang_thai')->toString();

        $phieuMuons = $this->filteredQuery($keyword, $trangThai)
            ->orderByDesc('ngay_muon')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $queueCounts = PhieuMuon::query()
            ->whereIn('trang_thai', [PhieuMuon::ChoDuyet, PhieuMuon::ChoXacNhanTra])
            ->selectRaw('trang_thai, count(*) as total')
            ->groupBy('trang_thai')
            ->pluck('total', 'trang_thai');

        return view('admin.phieu-muons.index', compact('phieuMuons', 'keyword', 'trangThai', 'queueCounts'));
    }

    public function export(Request $request): StreamedResponse
    {
        $keyword = $request->string('q')->trim()->toString();
        $trangThai = $request->string('trang_thai')->toString();
        $fileName = 'bao-cao-phieu-muon-'.today()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($keyword, $trangThai): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Mã phiếu',
                'Độc giả',
                'Email',
                'Sách',
                'Ngày mượn',
                'Hạn trả',
                'Ngày trả thực tế',
                'Trạng thái',
                'Ghi chú',
            ], ',', '"', '\\', "\r\n");

            $this->filteredQuery($keyword, $trangThai)
                ->orderBy('id')
                ->lazyById()
                ->each(function (PhieuMuon $phieuMuon) use ($output): void {
                    fputcsv($output, [
                        '#'.$phieuMuon->id,
                        $this->safeCsvValue($phieuMuon->user->name),
                        $this->safeCsvValue($phieuMuon->user->email),
                        $this->safeCsvValue($phieuMuon->sach->ten_sach),
                        $phieuMuon->ngay_muon?->format('d/m/Y') ?? '',
                        $phieuMuon->ngay_tra_du_kien?->format('d/m/Y') ?? '',
                        $phieuMuon->ngay_tra_thuc_te?->format('d/m/Y') ?? '',
                        $phieuMuon->nhanTrangThai(),
                        $this->safeCsvValue($phieuMuon->ghi_chu ?? ''),
                    ], ',', '"', '\\', "\r\n");
                });

            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $users = User::query()->where('role', 'user')->orderBy('name')->get();
        $saches = Sach::query()
            ->withCount([
                'phieuMuons as dang_muon_count' => fn ($query) => $query->dangGiu(),
            ])
            ->orderBy('ten_sach')
            ->get();

        return view('admin.phieu-muons.create', compact('users', 'saches'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PhieuMuonRequest $request, LoanWorkflow $workflow): RedirectResponse
    {
        $data = $request->validated();

        $phieuMuon = DB::transaction(function () use ($data, $workflow): PhieuMuon {
            $sach = Sach::query()->lockForUpdate()->findOrFail($data['sach_id']);
            $user = User::query()->lockForUpdate()->findOrFail($data['user_id']);
            $workflow->ensureReaderMayBorrow($user);
            $workflow->ensureBookAvailable($sach);

            return PhieuMuon::query()->create([
                'user_id' => $data['user_id'],
                'sach_id' => $data['sach_id'],
                'ngay_muon' => $data['ngay_muon'],
                'ngay_tra_du_kien' => $data['ngay_tra_du_kien'],
                'ngay_tra_thuc_te' => null,
                'trang_thai' => 'dang_muon',
                'ghi_chu' => $data['ghi_chu'] ?? null,
            ]);
        }, attempts: 3);

        return redirect()->route('admin.phieu-muons.show', $phieuMuon)
            ->with('success', 'Đã lập phiếu mượn thành công.');
    }

    /**
     * Display the specified resource.
     */
    public function show(PhieuMuon $phieuMuon): View
    {
        $phieuMuon->load(['user', 'sach.theLoai', 'sach.tacGias']);

        return view('admin.phieu-muons.show', compact('phieuMuon'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PhieuMuon $phieuMuon): View
    {
        abort_unless($phieuMuon->coTheSuaTaiQuay(), 409);

        $users = User::query()->where('role', 'user')->orderBy('name')->get();
        $saches = Sach::query()
            ->withCount([
                'phieuMuons as dang_muon_count' => fn ($query) => $query->dangGiu(),
            ])
            ->orderBy('ten_sach')
            ->get();

        return view('admin.phieu-muons.edit', compact('phieuMuon', 'users', 'saches'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PhieuMuonRequest $request, PhieuMuon $phieuMuon, LoanWorkflow $workflow): RedirectResponse
    {
        abort_unless($phieuMuon->coTheSuaTaiQuay(), 409);
        $data = $request->validated();

        DB::transaction(function () use ($data, $phieuMuon, $workflow): void {
            $books = Sach::query()->whereKey([$phieuMuon->sach_id, $data['sach_id']])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $book = $books->get((int) $data['sach_id']);
            abort_unless($book, 404);

            $reader = User::query()->lockForUpdate()->findOrFail($data['user_id']);
            $loan = PhieuMuon::query()->lockForUpdate()->findOrFail($phieuMuon->id);
            abort_unless(
                $loan->coTheSuaTaiQuay() && $loan->sach_id === $phieuMuon->sach_id && $loan->user_id === $phieuMuon->user_id,
                409,
            );

            if (($data['trang_thai'] ?? null) === PhieuMuon::DaTra) {
                $data['ngay_tra_thuc_te'] ??= today()->toDateString();
            } else {
                if ($loan->user_id !== $reader->id) {
                    $workflow->ensureReaderMayBorrow($reader);
                }

                $workflow->ensureBookAvailable($book, $loan->id);
                $data['trang_thai'] = Carbon::parse($data['ngay_tra_du_kien'])->isBefore(today())
                    ? PhieuMuon::QuaHan
                    : PhieuMuon::DangMuon;
                $data['ngay_tra_thuc_te'] = null;
            }

            $loan->setRelation('sach', $book)->setRelation('user', $reader);
            $loan->update($data);

            if ($loan->trang_thai === PhieuMuon::DaTra) {
                $workflow->applyLateReturn($loan);
            }
        }, attempts: 3);

        return redirect()->route('admin.phieu-muons.show', $phieuMuon)
            ->with('success', 'Đã cập nhật phiếu mượn thành công.');
    }

    public function destroy(PhieuMuon $phieuMuon): RedirectResponse
    {
        $deleted = PhieuMuon::query()->whereKey($phieuMuon->id)
            ->where('yeu_cau_truc_tuyen', false)
            ->whereIn('trang_thai', PhieuMuon::BorrowedStatuses)
            ->doesntHave('phieuPhat')
            ->delete();

        abort_unless($deleted, 409);

        return redirect()->route('admin.phieu-muons.index')
            ->with('success', 'Đã xóa phiếu mượn thành công.');
    }

    public function approve(PhieuMuon $phieuMuon, LoanWorkflow $workflow): RedirectResponse
    {
        $workflow->approve($phieuMuon);

        return back()->with('success', 'Đã duyệt mượn và gửi thông báo cho độc giả.');
    }

    public function reject(Request $request, PhieuMuon $phieuMuon, LoanWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'ly_do_tu_choi' => ['required', 'string', 'max:500'],
        ], [
            'ly_do_tu_choi.required' => 'Hãy nhập lý do từ chối để thông báo cho độc giả.',
        ]);

        $workflow->reject($phieuMuon, $data['ly_do_tu_choi']);

        return back()->with('success', 'Đã từ chối và gửi thông báo cho độc giả.');
    }

    public function traSach(PhieuMuon $phieuMuon, LoanWorkflow $workflow): RedirectResponse
    {
        $fine = $workflow->confirmReturn($phieuMuon);
        $message = 'Đã xác nhận trả sách và gửi thông báo cho độc giả.';

        if ($fine) {
            $message .= ' Phát sinh phiếu phạt: '.number_format($fine->tong_tien_phat, 0, ',', '.').' VNĐ.';
        }

        return back()->with('success', $message);
    }

    public function rejectReturn(Request $request, PhieuMuon $phieuMuon, LoanWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'ly_do_tu_choi_tra' => ['required', 'string', 'max:500'],
        ], [
            'ly_do_tu_choi_tra.required' => 'Hãy nhập lý do từ chối yêu cầu trả sách.',
        ]);

        $workflow->rejectReturn($phieuMuon, $data['ly_do_tu_choi_tra']);

        return back()->with('success', 'Đã từ chối yêu cầu trả và gửi thông báo cho độc giả.');
    }

    private function filteredQuery(string $keyword, string $trangThai): Builder
    {
        if (class_exists(\Normalizer::class)) {
            $keyword = \Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword;
        }

        return PhieuMuon::query()
            ->with(['user', 'sach'])
            ->when($keyword !== '', function (Builder $query) use ($keyword): void {
                $cleanId = ltrim($keyword, '#');
                $isNumeric = ctype_digit($cleanId);
                $nfc = class_exists(\Normalizer::class) ? (\Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword) : $keyword;
                $nfd = class_exists(\Normalizer::class) ? (\Normalizer::normalize($keyword, \Normalizer::FORM_D) ?: $keyword) : $keyword;
                $baseTerms = array_unique(array_filter([$keyword, $nfc, $nfd]));
                $variants = [];

                foreach ($baseTerms as $baseTerm) {
                    $variants[] = $baseTerm;
                    $variants[] = str_replace(['đ', 'Đ'], ['d', 'D'], $baseTerm);
                    $variants[] = str_replace(['d', 'D'], ['đ', 'Đ'], $baseTerm);
                }

                $variants = array_values(array_unique(array_filter($variants)));

                $query->where(function (Builder $query) use ($variants, $isNumeric, $cleanId): void {
                    if ($isNumeric) {
                        $query->orWhere('id', (int) $cleanId);
                    }

                    foreach ($variants as $variant) {
                        $query->orWhereHas('user', function (Builder $query) use ($variant): void {
                            $query->where('name', 'like', "%{$variant}%")
                                ->orWhere('email', 'like', "%{$variant}%");
                        })->orWhereHas('sach', fn (Builder $query) => $query->where('ten_sach', 'like', "%{$variant}%"));
                    }
                });
            })
            ->locTrangThai($trangThai);
    }

    private function safeCsvValue(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'{$value}" : $value;
    }
}
