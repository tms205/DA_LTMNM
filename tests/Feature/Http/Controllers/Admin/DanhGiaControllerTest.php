<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\DanhGia;
use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DanhGiaControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_view_reviews_management_page_with_stats_and_sidebar_link(): void
    {
        $admin = User::factory()->admin()->create();
        $reader = User::factory()->docGia()->create(['name' => 'Nguyễn Văn Bình']);
        $sach = Sach::factory()->create(['ten_sach' => 'Lập trình Web với Laravel']);

        DanhGia::factory()->create([
            'user_id' => $reader->id,
            'sach_id' => $sach->id,
            'so_sao' => 5,
            'noi_dung' => '<script>alert(1)</script> Sách rất hay và dễ hiểu.',
        ]);
        DanhGia::factory()->create([
            'so_sao' => 2,
            'noi_dung' => 'Bìa hơi mỏng.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.danh-gias.index'));

        $response->assertOk()
            ->assertSee('Quản lý đánh giá sách')
            ->assertSee(route('admin.danh-gias.index'), false)
            ->assertSee('3.5 / 5.0')
            ->assertSee('Lập trình Web với Laravel')
            ->assertSee('Nguyễn Văn Bình')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_admin_can_filter_reviews_by_keyword_and_star_rating(): void
    {
        $admin = User::factory()->admin()->create();
        $readerA = User::factory()->docGia()->create(['name' => 'Đỗ Minh Hoàng']);
        $readerB = User::factory()->docGia()->create(['name' => 'Trần Thị Lan']);
        $sachA = Sach::factory()->create(['ten_sach' => 'Cơ sở dữ liệu MySQL']);
        $sachB = Sach::factory()->create(['ten_sach' => 'Thiết kế giao diện']);

        DanhGia::factory()->create([
            'user_id' => $readerA->id,
            'sach_id' => $sachA->id,
            'so_sao' => 5,
            'noi_dung' => 'Nội dung thực hành rất chi tiết.',
        ]);
        DanhGia::factory()->create([
            'user_id' => $readerB->id,
            'sach_id' => $sachB->id,
            'so_sao' => 1,
            'noi_dung' => 'Thiếu ví dụ minh họa.',
        ]);

        // Filter by D->Đ variant & matching star
        $this->actingAs($admin)
            ->get(route('admin.danh-gias.index', ['keyword' => 'Dỗ Minh Hoàng', 'so_sao' => '5']))
            ->assertOk()
            ->assertSee('Cơ sở dữ liệu MySQL')
            ->assertDontSee('Thiết kế giao diện');

        // Filter by book title / review content
        $this->actingAs($admin)
            ->get(route('admin.danh-gias.index', ['keyword' => 'thực hành']))
            ->assertOk()
            ->assertSee('Cơ sở dữ liệu MySQL')
            ->assertDontSee('Thiết kế giao diện');

        // Filter by star rating only
        $this->actingAs($admin)
            ->get(route('admin.danh-gias.index', ['so_sao' => '1']))
            ->assertOk()
            ->assertSee('Thiết kế giao diện')
            ->assertDontSee('Cơ sở dữ liệu MySQL');

        // Invalid star filter should be safely ignored
        $this->actingAs($admin)
            ->get(route('admin.danh-gias.index', ['so_sao' => '99']))
            ->assertOk()
            ->assertSee('Cơ sở dữ liệu MySQL')
            ->assertSee('Thiết kế giao diện');
    }

    public function test_admin_can_delete_review(): void
    {
        $admin = User::factory()->admin()->create();
        $danhGia = DanhGia::factory()->create([
            'noi_dung' => 'Nhận xét spam cần xóa bỏ.',
        ]);

        $response = $this->actingAs($admin)->delete(route('admin.danh-gias.destroy', $danhGia));

        $response->assertRedirect(route('admin.danh-gias.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('danhgia', ['id' => $danhGia->id]);
    }

    public function test_regular_user_and_guest_cannot_access_or_delete_admin_reviews(): void
    {
        $reader = User::factory()->docGia()->create();
        $danhGia = DanhGia::factory()->create();

        $this->get(route('admin.danh-gias.index'))->assertRedirect(route('login'));
        $this->delete(route('admin.danh-gias.destroy', $danhGia))->assertRedirect(route('login'));

        $this->actingAs($reader)->get(route('admin.danh-gias.index'))->assertForbidden();
        $this->actingAs($reader)->delete(route('admin.danh-gias.destroy', $danhGia))->assertForbidden();

        $this->assertDatabaseHas('danhgia', ['id' => $danhGia->id]);
    }
}
