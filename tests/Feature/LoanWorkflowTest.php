<?php

namespace Tests\Feature;

use App\Models\PhieuMuon;
use App\Models\PhieuPhat;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class LoanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_and_admin_complete_the_online_workflow(): void
    {
        $reader = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $book = Sach::factory()->create(['so_luong' => 1]);

        $this->actingAs($reader)->post(route('user.phieu-muons.store'), ['book_ids' => [$book->id]])->assertRedirect();
        $loan = $reader->phieuMuons()->sole();
        $this->assertSame(PhieuMuon::ChoDuyet, $loan->trang_thai);
        $this->assertNull($loan->ngay_muon);
        $this->assertSame(1, $book->so_luong_con_lai);
        $this->assertSame('Yêu cầu mượn mới', $admin->unreadNotifications()->sole()->data['title']);
        $this->get(route('user.phieu-muons.show', $loan))->assertOk()->assertSeeText('Chờ duyệt mượn');

        $this->actingAs($admin)->put(route('admin.library-settings.update'), [
            'maintenance_enabled' => false,
            'borrow_duration_days' => 12,
        ])->assertRedirect();
        $this->get(route('admin.phieu-muons.show', $loan))->assertOk()->assertSeeText('Duyệt mượn');
        $this->patch(route('admin.phieu-muons.approve', $loan))->assertRedirect();
        $this->assertSame(PhieuMuon::DangMuon, $loan->fresh()->trang_thai);
        $this->assertSame(today()->addDays(12)->toDateString(), $loan->fresh()->ngay_tra_du_kien->toDateString());
        $this->assertSame(0, $book->so_luong_con_lai);
        $this->assertSame('Yêu cầu mượn đã được duyệt', $reader->unreadNotifications()->sole()->data['title']);
        $this->patch(route('admin.phieu-muons.tra-sach', $loan))->assertSessionHasErrors('loan');

        $this->actingAs($reader)->patch(route('user.phieu-muons.yeu-cau-tra', $loan))->assertRedirect();
        $this->assertSame(PhieuMuon::ChoXacNhanTra, $loan->fresh()->trang_thai);
        $this->assertSame(0, $book->so_luong_con_lai);
        $this->assertSame(2, $admin->unreadNotifications()->count());
        $this->patch(route('user.phieu-muons.yeu-cau-tra', $loan))->assertSessionHasErrors('loan');

        $this->actingAs($admin)->patch(route('admin.phieu-muons.tra-sach', $loan))->assertRedirect();
        $this->assertSame(PhieuMuon::DaTra, $loan->fresh()->trang_thai);
        $this->assertSame(1, $book->so_luong_con_lai);
        $this->patch(route('admin.phieu-muons.tra-sach', $loan))->assertSessionHasErrors('loan');

        $this->actingAs($reader)->getJson(route('notifications.unread'))->assertJsonPath('count', 2);
        $this->get(route('notifications.index'))->assertOk()->assertSeeText('Đã xác nhận trả sách');
        $notice = $reader->unreadNotifications()->firstOrFail();
        $this->patch(route('notifications.read', $notice->id))->assertRedirect(route('user.phieu-muons.show', $loan));
        $this->assertNotNull($notice->fresh()->read_at);
        $this->patch(route('notifications.read-all'))->assertRedirect();
        $this->getJson(route('notifications.unread'))->assertJsonPath('count', 0);
    }

    public function test_batch_requests_check_stock_and_duplicate_books_before_creating_loans(): void
    {
        $reader = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $available = Sach::factory()->count(2)->create(['so_luong' => 1]);
        $unavailable = Sach::factory()->create(['so_luong' => 0]);

        $this->actingAs($reader)->post(route('user.phieu-muons.store'), ['book_ids' => [$available[0]->id, $unavailable->id]])
            ->assertSessionHasErrors('book_ids');
        $this->assertDatabaseCount('phieu_muons', 0);

        $this->post(route('user.phieu-muons.store'), ['book_ids' => $available->modelKeys()])->assertRedirect();
        $this->assertDatabaseCount('phieu_muons', 2);
        $this->assertSame(1, $admin->notifications()->count());

        $this->post(route('user.phieu-muons.store'), ['book_ids' => [$available[0]->id]])->assertSessionHasErrors('book_ids');
        $this->assertDatabaseCount('phieu_muons', 2);
    }

    public function test_admin_cannot_approve_two_requests_for_the_last_copy_and_can_reject_the_other(): void
    {
        $admin = User::factory()->admin()->create();
        [$first, $second] = User::factory()->docGia()->count(2)->create();
        $book = Sach::factory()->create(['so_luong' => 1]);

        foreach ([$first, $second] as $reader) {
            $this->actingAs($reader)->post(route('user.phieu-muons.store'), ['book_ids' => [$book->id]])->assertRedirect();
        }

        $accepted = $first->phieuMuons()->sole();
        $waiting = $second->phieuMuons()->sole();
        $this->actingAs($admin)->patch(route('admin.phieu-muons.approve', $accepted))->assertRedirect();
        $this->patch(route('admin.phieu-muons.approve', $waiting))->assertSessionHasErrors('sach_id');
        $this->assertSame(PhieuMuon::ChoDuyet, $waiting->fresh()->trang_thai);

        $this->patch(route('admin.phieu-muons.reject', $waiting), ['ly_do_tu_choi' => 'Đã hết bản khả dụng.'])->assertRedirect();
        $this->assertSame(PhieuMuon::TuChoi, $waiting->fresh()->trang_thai);
        $this->assertStringContainsString('Đã hết bản khả dụng.', $second->unreadNotifications()->sole()->data['message']);
        $this->patch(route('admin.phieu-muons.approve', $waiting))->assertSessionHasErrors('loan');
        $this->assertSame(1, $second->notifications()->count());
    }

    public function test_admin_can_reject_a_return_request_without_releasing_stock(): void
    {
        $reader = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $book = Sach::factory()->create(['so_luong' => 1]);
        $loan = PhieuMuon::factory()->for($reader)->for($book, 'sach')->create([
            'yeu_cau_truc_tuyen' => true,
            'trang_thai' => PhieuMuon::DangMuon,
            'ngay_tra_du_kien' => today()->addWeek(),
            'ngay_tra_thuc_te' => null,
        ]);

        $this->actingAs($reader)->patch(route('user.phieu-muons.yeu-cau-tra', $loan))->assertRedirect();
        $this->assertSame(PhieuMuon::ChoXacNhanTra, $loan->fresh()->trang_thai);

        $this->actingAs($admin)->patch(route('admin.phieu-muons.reject-return', $loan), [
            'ly_do_tu_choi_tra' => 'Chưa nhận được sách tại quầy.',
        ])->assertRedirect();

        $loan->refresh();
        $this->assertSame(PhieuMuon::DangMuon, $loan->trang_thai);
        $this->assertSame('Chưa nhận được sách tại quầy.', $loan->ly_do_tu_choi);
        $this->assertSame(0, $book->so_luong_con_lai);
        $this->assertSame('Yêu cầu trả sách bị từ chối', $reader->unreadNotifications()->sole()->data['title']);

        $this->patch(route('admin.phieu-muons.reject-return', $loan), [
            'ly_do_tu_choi_tra' => 'Xử lý lại.',
        ])->assertSessionHasErrors('loan');

        $this->actingAs($reader)->get(route('user.phieu-muons.show', $loan))
            ->assertOk()
            ->assertSeeText('Chưa nhận được sách tại quầy.');

        $this->patch(route('user.phieu-muons.yeu-cau-tra', $loan))->assertRedirect();
        $this->assertSame(PhieuMuon::ChoXacNhanTra, $loan->fresh()->trang_thai);
        $this->assertNull($loan->fresh()->ly_do_tu_choi);
    }

    public function test_reader_cannot_process_loans_or_read_notifications_for_other_accounts(): void
    {
        $reader = User::factory()->docGia()->create();
        $other = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $book = Sach::factory()->create();

        $this->actingAs($other)->post(route('user.phieu-muons.store'), ['book_ids' => [$book->id]])->assertRedirect();
        $loan = $other->phieuMuons()->sole();
        $adminNotice = $admin->unreadNotifications()->sole();

        $this->actingAs($reader)->patch(route('user.phieu-muons.yeu-cau-tra', $loan))->assertNotFound();
        $this->patch(route('admin.phieu-muons.approve', $loan))->assertForbidden();
        $this->patch(route('notifications.read', $adminNotice->id))->assertNotFound();
        $this->assertNull($adminNotice->fresh()->read_at);
    }

    public function test_admin_rechecks_borrowing_eligibility_when_approving_a_request(): void
    {
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->docGia()->create();
        $book = Sach::factory()->create(['so_luong' => 1]);

        $this->actingAs($reader)->post(route('user.phieu-muons.store'), ['book_ids' => [$book->id]])->assertRedirect();
        $loan = $reader->phieuMuons()->sole();
        $reader->update(['khoa_muon_sach' => true]);

        $this->actingAs($admin)->patch(route('admin.phieu-muons.approve', $loan))->assertSessionHasErrors('user_id');
        $this->assertSame(PhieuMuon::ChoDuyet, $loan->fresh()->trang_thai);
        $this->assertSame(1, $book->so_luong_con_lai);
        $this->assertSame(0, $reader->notifications()->count());
    }

    public function test_late_online_return_creates_a_fine_once_even_with_a_long_book_title(): void
    {
        $reader = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $book = Sach::factory()->create(['ten_sach' => str_repeat('A', 200)]);
        $loan = PhieuMuon::factory()->for($reader)->for($book, 'sach')->create([
            'yeu_cau_truc_tuyen' => true,
            'trang_thai' => PhieuMuon::ChoXacNhanTra,
            'ngay_tra_du_kien' => today()->subDays(21),
            'ngay_tra_thuc_te' => null,
        ]);

        $this->actingAs($admin)->patch(route('admin.phieu-muons.tra-sach', $loan))->assertRedirect();
        $this->patch(route('admin.phieu-muons.tra-sach', $loan))->assertSessionHasErrors('loan');

        $fine = PhieuPhat::query()->where('phieu_muon_id', $loan->id)->sole();
        $this->assertSame(85000, $fine->tong_tien_phat);
        $this->assertLessThanOrEqual(255, mb_strlen($fine->ly_do));
        $this->assertTrue($reader->fresh()->khoa_muon_sach);
    }

    public function test_failed_fine_creation_rolls_back_the_return_confirmation(): void
    {
        $reader = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $book = Sach::factory()->create(['so_luong' => 1]);
        $loan = PhieuMuon::factory()->for($reader)->for($book, 'sach')->create([
            'yeu_cau_truc_tuyen' => true,
            'trang_thai' => PhieuMuon::ChoXacNhanTra,
            'ngay_tra_du_kien' => today()->subDay(),
            'ngay_tra_thuc_te' => null,
        ]);
        Event::listen('eloquent.creating: '.PhieuPhat::class, function (): never {
            throw new RuntimeException('Simulated fine write failure');
        });

        $this->actingAs($admin)->patch(route('admin.phieu-muons.tra-sach', $loan))->assertInternalServerError();
        $this->assertSame(PhieuMuon::ChoXacNhanTra, $loan->fresh()->trang_thai);
        $this->assertNull($loan->fresh()->ngay_tra_thuc_te);
        $this->assertSame(0, $book->so_luong_con_lai);
        $this->assertSame(0, $reader->notifications()->count());
    }

    public function test_maintenance_blocks_reader_requests_and_leaves_admin_controls_available(): void
    {
        $reader = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $book = Sach::factory()->create();
        $settings = ['maintenance_enabled' => true, 'maintenance_message' => 'Đang kiểm kê sách.', 'borrow_duration_days' => 7];

        $this->actingAs($reader)->put(route('admin.library-settings.update'), $settings)->assertForbidden();
        $this->actingAs($admin)->put(route('admin.library-settings.update'), $settings)->assertRedirect();
        $this->get(route('admin.library-settings.edit'))->assertOk();

        $this->actingAs($reader)->get(route('catalog.index'))->assertServiceUnavailable()->assertSeeText('Đang kiểm kê sách.');
        $this->getJson(route('catalog.show', $book->id + 1))->assertServiceUnavailable();
        $this->postJson(route('user.phieu-muons.store'), ['book_ids' => [$book->id]])->assertServiceUnavailable();
        $this->post(route('logout'))->assertRedirect();
        $this->get(route('login'))->assertOk();
        $this->assertDatabaseCount('phieu_muons', 0);

        $this->actingAs($admin)->put(route('admin.library-settings.update'), [...$settings, 'maintenance_enabled' => false])->assertRedirect();
        $this->actingAs($reader)->get(route('catalog.index'))->assertOk();
    }
}
