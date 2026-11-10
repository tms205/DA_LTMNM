<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Mail\LoanDueReminderMail;
use App\Models\PhieuMuon;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoanReminderControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_sees_readers_grouped_by_overdue_and_due_today(): void
    {
        $this->travelTo('2026-09-30 08:00:00');
        $admin = User::factory()->admin()->create();
        $dueTodayReader = User::factory()->docGia()->create(['name' => 'Độc giả đến hạn']);
        $overdueReader = User::factory()->docGia()->create(['name' => 'Độc giả quá hạn']);
        $ignoredReader = User::factory()->docGia()->create(['name' => 'Độc giả chưa cần nhắc']);
        $dueTodayBook = Sach::factory()->create(['ten_sach' => 'Sách đến hạn hôm nay']);
        $overdueBook = Sach::factory()->create(['ten_sach' => 'Sách quá hạn trả']);
        $dueTomorrowBook = Sach::factory()->create(['ten_sach' => 'Sách đến hạn ngày mai']);
        $returnedBook = Sach::factory()->create(['ten_sach' => 'Sách đã trả']);

        PhieuMuon::factory()->for($dueTodayReader)->for($dueTodayBook, 'sach')->create([
            'ngay_tra_du_kien' => '2026-09-30',
        ]);
        PhieuMuon::factory()->for($overdueReader)->for($overdueBook, 'sach')->create([
            'ngay_tra_du_kien' => '2026-09-28',
        ]);
        PhieuMuon::factory()->for($ignoredReader)->for($dueTomorrowBook, 'sach')->create([
            'ngay_tra_du_kien' => '2026-10-01',
        ]);
        PhieuMuon::factory()->for($dueTodayReader)->for($returnedBook, 'sach')->daTra()->create([
            'ngay_tra_du_kien' => '2026-09-29',
        ]);

        $response = $this->actingAs($admin)->get('/admin/nhac-han-tra');

        $response->assertOk()
            ->assertSeeText('Chọn tất cả độc giả quá hạn')
            ->assertSeeText('Đến hạn hôm nay')
            ->assertSeeText('Độc giả đến hạn')
            ->assertSeeText('Sách đến hạn hôm nay')
            ->assertSeeText('Độc giả quá hạn')
            ->assertSeeText('Sách quá hạn trả')
            ->assertSeeText('Quá hạn 2 ngày')
            ->assertDontSeeText('Sắp đến hạn ngày mai')
            ->assertDontSeeText('Độc giả chưa cần nhắc')
            ->assertDontSeeText('Sách đến hạn ngày mai')
            ->assertDontSeeText('Sách đã trả');
    }

    public function test_reader_is_forbidden_from_loan_reminder_page(): void
    {
        $reader = User::factory()->docGia()->create();

        $response = $this->actingAs($reader)->get('/admin/nhac-han-tra');

        $response->assertForbidden();
    }

    public function test_admin_sends_one_aggregated_email_to_selected_reader(): void
    {
        $this->travelTo('2026-09-30 08:00:00');
        $admin = User::factory()->admin()->create();
        $selectedReader = User::factory()->docGia()->create(['email' => 'selected@example.com']);
        $otherReader = User::factory()->docGia()->create(['email' => 'other@example.com']);
        $dueTodayBook = Sach::factory()->create(['ten_sach' => 'Sách hạn hôm nay']);

        PhieuMuon::factory()->for($selectedReader)->for($dueTodayBook, 'sach')->create([
            'ngay_tra_du_kien' => '2026-09-30',
        ]);
        PhieuMuon::factory()->for($selectedReader)->quaHan()->create();
        PhieuMuon::factory()->for($selectedReader)->create([
            'trang_thai' => PhieuMuon::ChoXacNhanTra,
            'ngay_tra_du_kien' => '2026-09-27',
        ]);
        PhieuMuon::factory()->for($otherReader)->quaHan()->create();
        $futureReader = User::factory()->docGia()->create();
        PhieuMuon::factory()->for($futureReader)->create(['ngay_tra_du_kien' => '2026-10-01']);
        Mail::fake();

        $response = $this->actingAs($admin)->post('/admin/nhac-han-tra/gui', [
            'user_ids' => [$selectedReader->id, $selectedReader->id, $futureReader->id],
        ]);

        $response->assertRedirect('/admin/nhac-han-tra')
            ->assertSessionHas('success');
        Mail::assertSent(LoanDueReminderMail::class, 1);
        Mail::assertSent(LoanDueReminderMail::class, function (LoanDueReminderMail $mail) use ($selectedReader): bool {
            return $mail->hasTo($selectedReader->email)
                && $mail->dueTodayLoans->count() === 1
                && $mail->overdueLoans->count() === 2;
        });
    }

    public function test_regular_send_skips_reader_already_notified_today(): void
    {
        $this->travelTo('2026-09-30 08:00:00');
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->docGia()->create();
        PhieuMuon::factory()->for($reader)->create([
            'ngay_tra_du_kien' => '2026-09-30',
        ]);
        Mail::fake();

        $this->actingAs($admin)->post('/admin/nhac-han-tra/gui', ['user_ids' => [$reader->id]]);
        $response = $this->actingAs($admin)->post('/admin/nhac-han-tra/gui', ['user_ids' => [$reader->id]]);

        $response->assertRedirect('/admin/nhac-han-tra')
            ->assertSessionHas('info');
        Mail::assertSent(LoanDueReminderMail::class, 1);
    }

    public function test_force_send_resends_notification_to_reader(): void
    {
        $this->travelTo('2026-09-30 08:00:00');
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->docGia()->create();
        PhieuMuon::factory()->for($reader)->create([
            'ngay_tra_du_kien' => '2026-09-30',
        ]);
        Mail::fake();

        $this->actingAs($admin)->post('/admin/nhac-han-tra/gui', ['user_ids' => [$reader->id]]);
        $response = $this->actingAs($admin)->post('/admin/nhac-han-tra/gui', [
            'user_ids' => [$reader->id],
            'force' => true,
        ]);

        $response->assertRedirect('/admin/nhac-han-tra')
            ->assertSessionHas('success');
        Mail::assertSent(LoanDueReminderMail::class, 2);
    }

    public function test_page_marks_reader_already_notified_today_and_offers_resend(): void
    {
        $this->travelTo('2026-09-30 08:00:00');
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->docGia()->create(['name' => 'Độc giả đã nhận mail']);
        PhieuMuon::factory()->for($reader)->create([
            'ngay_tra_du_kien' => '2026-09-30',
        ]);
        Mail::fake();
        $this->actingAs($admin)->post('/admin/nhac-han-tra/gui', ['user_ids' => [$reader->id]]);

        $response = $this->actingAs($admin)->get('/admin/nhac-han-tra');

        $response->assertOk()
            ->assertSeeText('Đã gửi hôm nay')
            ->assertSeeText('Gửi lại');
    }

    public function test_reader_cannot_send_loan_reminders(): void
    {
        $reader = User::factory()->docGia()->create();
        Mail::fake();

        $response = $this->actingAs($reader)->post('/admin/nhac-han-tra/gui', [
            'user_ids' => [$reader->id],
        ]);

        $response->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_admin_must_select_at_least_one_reader(): void
    {
        $admin = User::factory()->admin()->create();
        Mail::fake();

        $response = $this->actingAs($admin)->post('/admin/nhac-han-tra/gui', [
            'user_ids' => [],
        ]);

        $response->assertSessionHasErrors('user_ids');
        Mail::assertNothingSent();
    }
}
