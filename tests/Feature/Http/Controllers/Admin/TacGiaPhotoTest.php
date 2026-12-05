<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\TacGia;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TacGiaPhotoTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_create_author_with_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.tac-gias.store'), [
            'ten_tac_gia' => 'Nguyễn Huy Thiệp',
            'nam_sinh' => 1950,
            'quoc_tich' => 'Việt Nam',
            'tieu_su' => 'Nhà văn hiện thực xuất sắc.',
            'hinh_anh' => UploadedFile::fake()->image('author.jpg', 400, 400)->size(500),
        ]);

        $tacGia = TacGia::query()->where('ten_tac_gia', 'Nguyễn Huy Thiệp')->firstOrFail();

        $response->assertRedirect(route('admin.tac-gias.show', $tacGia));
        $this->assertNotNull($tacGia->hinh_anh);
        Storage::disk('public')->assertExists($tacGia->hinh_anh);
    }

    public function test_author_photo_rejects_invalid_file_type(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.tac-gias.store'), [
            'ten_tac_gia' => 'Test Author',
            'hinh_anh' => UploadedFile::fake()->create('malicious.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('hinh_anh');
    }

    public function test_admin_can_update_author_photo_and_old_photo_is_deleted(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $oldFile = UploadedFile::fake()->image('old.jpg', 300, 300);
        $oldPath = $oldFile->store('tac-gia', 'public');

        $tacGia = TacGia::factory()->create([
            'hinh_anh' => $oldPath,
        ]);

        Storage::disk('public')->assertExists($oldPath);

        $newFile = UploadedFile::fake()->image('new.jpg', 300, 300);

        $response = $this->actingAs($admin)->put(route('admin.tac-gias.update', $tacGia), [
            'ten_tac_gia' => $tacGia->ten_tac_gia,
            'hinh_anh' => $newFile,
        ]);

        $response->assertRedirect(route('admin.tac-gias.show', $tacGia));
        $tacGia->refresh();

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($tacGia->hinh_anh);
    }

    public function test_admin_can_remove_author_photo_via_checkbox(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $oldFile = UploadedFile::fake()->image('portrait.jpg', 300, 300);
        $oldPath = $oldFile->store('tac-gia', 'public');

        $tacGia = TacGia::factory()->create([
            'hinh_anh' => $oldPath,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.tac-gias.update', $tacGia), [
            'ten_tac_gia' => $tacGia->ten_tac_gia,
            'xoa_hinh_anh' => '1',
        ]);

        $response->assertRedirect(route('admin.tac-gias.show', $tacGia));
        $tacGia->refresh();

        $this->assertNull($tacGia->hinh_anh);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_author_deletion_removes_photo_from_disk(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $photoFile = UploadedFile::fake()->image('photo.jpg', 300, 300);
        $photoPath = $photoFile->store('tac-gia', 'public');

        $tacGia = TacGia::factory()->create([
            'hinh_anh' => $photoPath,
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.tac-gias.destroy', $tacGia));
        $response->assertRedirect(route('admin.tac-gias.index'));

        Storage::disk('public')->assertMissing($photoPath);
    }
}
