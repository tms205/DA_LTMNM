<x-mail::message>
# Nhắc hạn trả sách

Xin chào **{{ $reader->name }}**,

Thư viện HUIT gửi bạn thông tin về các sách đến hạn hôm nay hoặc đã quá hạn trả.

@if ($dueTodayLoans->isNotEmpty())
## Đến hạn hôm nay

@foreach ($dueTodayLoans as $loan)
- **{{ $loan->sach->ten_sach }}** - Phiếu #{{ $loan->id }}, hạn trả {{ $loan->ngay_tra_du_kien->format('d/m/Y') }}
@endforeach
@endif

@if ($overdueLoans->isNotEmpty())
## Quá hạn trả sách

@foreach ($overdueLoans as $loan)
- **{{ $loan->sach->ten_sach }}** - Phiếu #{{ $loan->id }}, hạn trả {{ $loan->ngay_tra_du_kien->format('d/m/Y') }} (quá hạn {{ $loan->soNgayQuaHanHienTai() }} ngày)
@endforeach
@endif

<x-mail::button :url="$loanHistoryUrl">
Xem lịch sử mượn
</x-mail::button>

@if ($overdueLoans->isNotEmpty())
Vui lòng hoàn trả sách quá hạn sớm nhất có thể. Nếu bạn đã gửi yêu cầu trả, vui lòng theo dõi trạng thái xác nhận của thủ thư trong lịch sử mượn.
@else
Vui lòng hoàn trả sách đúng hạn để tránh phát sinh phiếu phạt.
@endif

Trân trọng,<br>
Thư viện HUIT
</x-mail::message>
