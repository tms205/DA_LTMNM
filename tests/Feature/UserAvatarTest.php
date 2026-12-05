<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserAvatarTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_can_upload_avatar_and_see_it_on_profile(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['name' => 'Nguyễn Văn Ảnh']);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => 'Nguyễn Văn Ảnh',
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 300, 300)->size(400),
        ]);

        $response->assertRedirect(route('profile.edit', ['tab' => 'info']))
            ->assertSessionHas('success');

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->avatar);
        $this->assertStringStartsWith('avatars/', $fresh->avatar);
        Storage::disk('public')->assertExists($fresh->avatar);

        $this->actingAs($fresh)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee($fresh->avatar_url, false);
    }

    public function test_replacing_avatar_deletes_old_avatar_from_disk(): void
    {
        Storage::fake('public');
        $oldPath = UploadedFile::fake()->image('old.png', 200, 200)->store('avatars', 'public');
        $user = User::factory()->create(['avatar' => $oldPath]);

        Storage::disk('public')->assertExists($oldPath);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->image('new.webp', 300, 300),
        ]);

        $response->assertRedirect(route('profile.edit', ['tab' => 'info']));

        $fresh = $user->fresh();
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($fresh->avatar);
    }

    public function test_user_can_remove_avatar_via_checkbox(): void
    {
        Storage::fake('public');
        $oldPath = UploadedFile::fake()->image('portrait.jpg', 250, 250)->store('avatars', 'public');
        $user = User::factory()->create(['avatar' => $oldPath]);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'xoa_avatar' => '1',
        ]);

        $response->assertRedirect(route('profile.edit', ['tab' => 'info']));
        $this->assertNull($user->fresh()->avatar);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_avatar_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['avatar' => null]);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'name' => $user->name,
            'avatar' => UploadedFile::fake()->create('script.pdf', 120, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors(['avatar']);
        $this->assertNull($user->fresh()->avatar);
    }
}
