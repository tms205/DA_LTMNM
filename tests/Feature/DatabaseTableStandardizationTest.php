<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Sach;
use App\Models\TacGia;
use App\Models\TheLoai;
use App\Models\User;
use App\Services\LibrarySettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseTableStandardizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_standardized_tables_exist_and_legacy_tables_do_not(): void
    {
        $expectedNewTables = [
            'sach',
            'tacgia',
            'theloai',
            'sachtacgia',
            'phieumuon',
            'phieuphat',
            'thongbao',
            'caidatthuvien',
        ];

        $legacyTables = [
            'saches',
            'tac_gias',
            'the_loais',
            'sach_tac_gia',
            'phieu_muons',
            'phieu_phats',
            'notifications',
            'library_settings',
        ];

        foreach ($expectedNewTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table '{$table}' should exist.");
        }

        foreach ($legacyTables as $table) {
            $this->assertFalse(Schema::hasTable($table), "Legacy table '{$table}' should NOT exist.");
        }
    }

    public function test_models_and_pivot_use_standardized_tables(): void
    {
        $theLoai = TheLoai::factory()->create(['ten_the_loai' => 'Triết học']);
        $tacGia = TacGia::factory()->create(['ten_tac_gia' => 'Lão Tử']);

        $sach = Sach::factory()->create([
            'ten_sach' => 'Đạo Đức Kinh',
            'the_loai_id' => $theLoai->id,
        ]);
        $sach->tacGias()->sync([$tacGia->id]);

        $this->assertSame('theloai', $theLoai->getTable());
        $this->assertSame('tacgia', $tacGia->getTable());
        $this->assertSame('sach', $sach->getTable());
        $this->assertSame('sachtacgia', $sach->tacGias()->getTable());

        $this->assertDatabaseHas('theloai', ['id' => $theLoai->id]);
        $this->assertDatabaseHas('tacgia', ['id' => $tacGia->id]);
        $this->assertDatabaseHas('sach', ['id' => $sach->id]);
        $this->assertDatabaseHas('sachtacgia', [
            'sach_id' => $sach->id,
            'tac_gia_id' => $tacGia->id,
        ]);
    }

    public function test_library_settings_uses_caidatthuvien_table(): void
    {
        $settingsService = app(LibrarySettings::class);
        $settings = $settingsService->current();

        $this->assertNotNull($settings);
        $this->assertDatabaseHas('caidatthuvien', ['id' => 1]);

        $settingsService->update(['maintenance_message' => 'Bảo trì hệ thống tuần tới']);
        $this->assertDatabaseHas('caidatthuvien', [
            'id' => 1,
            'maintenance_message' => 'Bảo trì hệ thống tuần tới',
        ]);
    }

    public function test_notifications_use_thongbao_table_and_flow_works(): void
    {
        $user = User::factory()->create();

        $notificationId = (string) Str::uuid();
        DB::table('thongbao')->insert([
            'id' => $notificationId,
            'type' => 'App\Notifications\LoanStatusUpdated',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['loan_id' => 1, 'for_admin' => false, 'message' => 'Phiếu mượn đã được duyệt']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $notifications = $user->notifications;
        $this->assertCount(1, $notifications);

        $notification = $notifications->first();
        $this->assertInstanceOf(Notification::class, $notification);
        $this->assertSame('thongbao', $notification->getTable());
        $this->assertSame(1, $user->unreadNotifications()->count());

        // Test unread count endpoint
        $response = $this->actingAs($user)->get(route('notifications.unread'));
        $response->assertOk()->assertJson(['count' => 1]);

        // Test read all endpoint
        $readAllResponse = $this->actingAs($user)->patch(route('notifications.read-all'));
        $readAllResponse->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());

        $this->assertDatabaseHas('thongbao', [
            'id' => $notificationId,
        ]);
        $this->assertNotNull(DB::table('thongbao')->where('id', $notificationId)->value('read_at'));
    }
}
