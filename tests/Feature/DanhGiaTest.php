<?php

namespace Tests\Feature;

use App\Models\DanhGia;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DanhGiaTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_authenticated_user_can_create_and_update_review_via_ajax(): void
    {
        $user = User::factory()->docGia()->create(['name' => 'Độc giả Đánh Giá']);
        $sach = Sach::factory()->create();

        $createResponse = $this->actingAs($user)->postJson(route('danh-gias.store', $sach), [
            'so_sao' => 5,
            'noi_dung' => 'Cuốn sách cực kỳ hữu ích cho môn học.',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('is_update', false)
            ->assertJsonPath('stats.count', 1)
            ->assertJsonPath('stats.average', 5)
            ->assertJsonPath('stats.average_formatted', '5.0')
            ->assertJsonPath('html', fn (string $html): bool => str_contains($html, 'Cuốn sách cực kỳ hữu ích cho môn học.'));

        $this->assertDatabaseHas('danhgia', [
            'user_id' => $user->id,
            'sach_id' => $sach->id,
            'so_sao' => 5,
        ]);

        $updateResponse = $this->actingAs($user)->postJson(route('danh-gias.store', $sach), [
            'so_sao' => 4,
            'noi_dung' => 'Đã đọc lại và cập nhật nhận xét chi tiết hơn.',
        ]);

        $updateResponse->assertOk()
            ->assertJsonPath('is_update', true)
            ->assertJsonPath('stats.count', 1)
            ->assertJsonPath('stats.average', 4)
            ->assertJsonPath('stats.average_formatted', '4.0');

        $this->assertDatabaseCount('danhgia', 1);
    }

    public function test_review_validation_rejects_invalid_rating_and_short_content(): void
    {
        $user = User::factory()->docGia()->create();
        $sach = Sach::factory()->create();

        $this->actingAs($user)->postJson(route('danh-gias.store', $sach), [
            'so_sao' => 6,
            'noi_dung' => 'Ngắn',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['so_sao', 'noi_dung']);

        $this->actingAs($user)->postJson(route('danh-gias.store', $sach), [
            'so_sao' => 0,
            'noi_dung' => 'Nội dung hợp lệ',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['so_sao']);
    }

    public function test_review_html_escapes_untrusted_content(): void
    {
        $user = User::factory()->docGia()->create();
        $sach = Sach::factory()->create();
        $payload = '<script>alert("xss")</script> sách hay';

        $response = $this->actingAs($user)->postJson(route('danh-gias.store', $sach), [
            'so_sao' => 5,
            'noi_dung' => $payload,
        ]);

        $response->assertCreated();
        $html = $response->json('html');
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_owner_and_admin_can_delete_review_but_other_users_cannot(): void
    {
        $owner = User::factory()->docGia()->create();
        $otherUser = User::factory()->docGia()->create();
        $admin = User::factory()->admin()->create();
        $sach = Sach::factory()->create();

        $ownerReview = DanhGia::factory()->create([
            'user_id' => $owner->id,
            'sach_id' => $sach->id,
            'so_sao' => 5,
        ]);
        $otherReview = DanhGia::factory()->create([
            'user_id' => $otherUser->id,
            'sach_id' => $sach->id,
            'so_sao' => 3,
        ]);

        $this->actingAs($otherUser)
            ->deleteJson(route('danh-gias.destroy', $ownerReview))
            ->assertForbidden();

        $this->actingAs($owner)
            ->deleteJson(route('danh-gias.destroy', $ownerReview))
            ->assertOk()
            ->assertJsonPath('deleted_id', $ownerReview->id)
            ->assertJsonPath('stats.count', 1)
            ->assertJsonPath('stats.average', 3);

        $this->actingAs($admin)
            ->deleteJson(route('danh-gias.destroy', $otherReview))
            ->assertOk()
            ->assertJsonPath('deleted_id', $otherReview->id)
            ->assertJsonPath('stats.count', 0)
            ->assertJsonPath('stats.average', 0);

        $this->assertDatabaseCount('danhgia', 0);
    }

    public function test_guest_cannot_create_or_delete_review(): void
    {
        $sach = Sach::factory()->create();
        $review = DanhGia::factory()->create(['sach_id' => $sach->id]);

        $this->postJson(route('danh-gias.store', $sach), [
            'so_sao' => 5,
            'noi_dung' => 'Khách chưa đăng nhập',
        ])->assertUnauthorized();

        $this->deleteJson(route('danh-gias.destroy', $review))
            ->assertUnauthorized();
    }
}
