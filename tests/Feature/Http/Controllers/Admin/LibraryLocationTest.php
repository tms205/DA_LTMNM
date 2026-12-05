<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\User;
use App\Services\LibrarySettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LibraryLocationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_sees_dia_chi_in_sidebar_instead_of_kham_pha_sach(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.library-location.edit'));

        $response->assertOk()
            ->assertSee('Địa chỉ thư viện')
            ->assertSee(route('admin.library-location.edit'), false)
            ->assertDontSee('<span>Khám phá sách</span>', false);
    }

    public function test_admin_can_update_library_location_and_map_updates_on_catalog(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('admin.library-location.update'), [
            'library_name' => 'Thư viện HUIT - Cơ sở Tân Kỳ Tân Quý',
            'library_address' => '93 Tân Kỳ Tân Quý, P. Tân Sơn Nhì, Q. Tân Phú, TP. HCM',
            'library_hours' => 'Thứ 2 – Thứ 7: 08:00 – 19:00',
            'library_contact' => 'coso2@huit.edu.vn',
            'library_map_query' => '10.8012, 106.6201',
        ]);

        $response->assertRedirect(route('admin.library-location.edit'))
            ->assertSessionHas('success');

        $location = app(LibrarySettings::class)->location();
        $this->assertSame('Thư viện HUIT - Cơ sở Tân Kỳ Tân Quý', $location['name']);
        $this->assertSame('10.8012, 106.6201', $location['effective_map_query']);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSeeText('Thư viện HUIT - Cơ sở Tân Kỳ Tân Quý')
            ->assertSeeText('93 Tân Kỳ Tân Quý, P. Tân Sơn Nhì, Q. Tân Phú, TP. HCM')
            ->assertSeeText('coso2@huit.edu.vn')
            ->assertSee('10.8012%2C%20106.6201', false);
    }

    public function test_empty_map_query_falls_back_to_library_address(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.library-location.update'), [
            'library_name' => 'Thư viện Cơ sở mới',
            'library_address' => '123 Nguyễn Văn Quá, Quận 12, TP. HCM',
            'library_hours' => '07:30 - 17:00',
            'library_contact' => '',
            'library_map_query' => '',
        ])->assertRedirect(route('admin.library-location.edit'));

        $location = app(LibrarySettings::class)->location();
        $this->assertNull($location['map_query']);
        $this->assertNull($location['contact']);
        $this->assertSame('123 Nguyễn Văn Quá, Quận 12, TP. HCM', $location['effective_map_query']);
        $this->assertStringContainsString(rawurlencode('123 Nguyễn Văn Quá, Quận 12, TP. HCM'), $location['embed_url']);
    }

    public function test_regular_user_cannot_access_or_update_library_location(): void
    {
        $reader = User::factory()->docGia()->create();

        $this->actingAs($reader)
            ->get(route('admin.library-location.edit'))
            ->assertForbidden();

        $this->actingAs($reader)
            ->put(route('admin.library-location.update'), [
                'library_name' => 'Hack',
                'library_address' => 'Hack',
                'library_hours' => 'Hack',
            ])
            ->assertForbidden();
    }

    public function test_location_update_validates_required_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('admin.library-location.update'), [
            'library_name' => '',
            'library_address' => '',
            'library_hours' => '',
        ]);

        $response->assertSessionHasErrors(['library_name', 'library_address', 'library_hours']);
    }
}
