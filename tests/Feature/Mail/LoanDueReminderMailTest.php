<?php

namespace Tests\Feature\Mail;

use App\Mail\LoanDueReminderMail;
use App\Models\PhieuMuon;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class LoanDueReminderMailTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_email_renders_grouped_due_loans_and_escapes_reader_data(): void
    {
        $this->travelTo('2026-09-30 08:00:00');
        $reader = User::factory()->make([
            'name' => 'Nguyễn An <script>alert(1)</script>',
            'email' => 'reader@example.com',
        ]);
        $dueTodayBook = Sach::factory()->make(['ten_sach' => 'Lập trình PHP']);
        $overdueBook = Sach::factory()->make(['ten_sach' => 'Laravel thực chiến']);
        $dueTodayLoan = PhieuMuon::factory()->make(['ngay_tra_du_kien' => '2026-09-30']);
        $dueTodayLoan->id = 10;
        $dueTodayLoan->setRelation('sach', $dueTodayBook);
        $overdueLoan = PhieuMuon::factory()->quaHan()->make();
        $overdueLoan->id = 11;
        $overdueLoan->setRelation('sach', $overdueBook);

        $mail = new LoanDueReminderMail(
            $reader,
            new Collection([$dueTodayLoan]),
            new Collection([$overdueLoan]),
        );
        $html = $mail->render();

        $this->assertStringContainsString('Lập trình PHP', $html);
        $this->assertStringContainsString('Laravel thực chiến', $html);
        $this->assertStringContainsString('Đến hạn hôm nay', $html);
        $this->assertStringContainsString('Quá hạn trả sách', $html);
        $this->assertStringContainsString('quá hạn 1 ngày', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
