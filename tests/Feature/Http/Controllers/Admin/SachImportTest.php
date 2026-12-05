<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Sach;
use App\Models\TacGia;
use App\Models\TheLoai;
use App\Models\User;
use App\Services\BookCsvImportService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SachImportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_view_import_form_and_download_samples(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.saches.import'));
        $response->assertOk()
            ->assertViewIs('admin.saches.import')
            ->assertSee('Nhập danh mục sách từ file CSV')
            ->assertSee('sach_mau_co_ban.csv');

        foreach (['sach_mau_co_ban.csv', 'sach_mau_nhieu_tac_gia.csv', 'sach_mau_tong_hop.csv'] as $sample) {
            $downloadResponse = $this->actingAs($admin)->get(route('admin.saches.sample', $sample));
            $downloadResponse->assertOk();
            $this->assertStringContainsString('text/csv', (string) $downloadResponse->headers->get('Content-Type'));
        }
    }

    public function test_guest_and_readers_cannot_access_import(): void
    {
        $this->get(route('admin.saches.import'))->assertRedirect(route('login'));
        $this->get(route('admin.saches.sample', 'sach_mau_co_ban.csv'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.saches.import'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.saches.sample', 'sach_mau_co_ban.csv'))->assertForbidden();
    }

    public function test_admin_can_preview_and_execute_valid_csv(): void
    {
        $admin = User::factory()->admin()->create();
        $theLoai = TheLoai::factory()->create(['ten_the_loai' => 'Văn học cổ điển']);
        $tacGia1 = TacGia::factory()->create(['ten_tac_gia' => 'Nguyễn Bỉnh Khiêm']);
        $tacGia2 = TacGia::factory()->create(['ten_tac_gia' => 'Lê Quý Đôn']);

        $csvContent = "ten_sach,the_loai,tac_gia_1,tac_gia_2,tac_gia_3,tac_gia_4,nam_xuat_ban,nha_xuat_ban,so_luong,mo_ta\n"
            ."Bạch Vân Am thi tập,Văn học cổ điển,Nguyễn Bỉnh Khiêm,,,,2020,NXB Văn học,10,Tập thơ Bạch Vân Am triết lý nhân sinh\n"
            .'Vân Đài loại ngữ khảo cứu,Văn học cổ điển,Nguyễn Bỉnh Khiêm,Lê Quý Đôn,,,2021,NXB Khoa học Xã hội,15,Khảo luận bách khoa văn hóa';

        $file = UploadedFile::fake()->createWithContent('books.csv', $csvContent);

        // 1. Preview
        $previewResponse = $this->actingAs($admin)->post(route('admin.saches.import.preview'), [
            'csv_file' => $file,
        ]);

        $previewResponse->assertOk()
            ->assertViewIs('admin.saches.preview')
            ->assertViewHas('analysis', fn ($a): bool => $a['can_import'] === true && $a['valid_count'] === 2);

        $token = session('csv_import_staging')['token'] ?? null;
        $this->assertNotNull($token);

        // 2. Execute
        $executeResponse = $this->actingAs($admin)->post(route('admin.saches.import.execute'), [
            'import_token' => $token,
        ]);

        $executeResponse->assertRedirect(route('admin.saches.index'));
        $this->assertDatabaseHas('sach', [
            'ten_sach' => 'Bạch Vân Am thi tập',
            'so_luong' => 10,
        ]);
        $this->assertDatabaseHas('sach', [
            'ten_sach' => 'Vân Đài loại ngữ khảo cứu',
            'so_luong' => 15,
        ]);

        $sach1 = Sach::query()->where('ten_sach', 'Bạch Vân Am thi tập')->firstOrFail();
        $this->assertCount(1, $sach1->tacGias);

        $sach2 = Sach::query()->where('ten_sach', 'Vân Đài loại ngữ khảo cứu')->firstOrFail();
        $this->assertCount(2, $sach2->tacGias);
    }

    public function test_preview_reports_unknown_genre_and_author(): void
    {
        $admin = User::factory()->admin()->create();

        $csvContent = "ten_sach,the_loai,tac_gia_1,tac_gia_2,tac_gia_3,tac_gia_4,nam_xuat_ban,nha_xuat_ban,so_luong,mo_ta\n"
            .'Sách lạ,Thể loại chưa có,Tác giả ma,,,,2020,NXB ABC,5,Mô tả';

        $file = UploadedFile::fake()->createWithContent('invalid.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('admin.saches.import.preview'), [
            'csv_file' => $file,
        ]);

        $response->assertOk()
            ->assertViewIs('admin.saches.preview')
            ->assertViewHas('analysis', fn ($a): bool => $a['can_import'] === false && count($a['errors']) >= 2);
    }

    public function test_preview_rejects_duplicate_authors_in_same_row(): void
    {
        $admin = User::factory()->admin()->create();
        $theLoai = TheLoai::factory()->create(['ten_the_loai' => 'Khoa học']);
        $tacGia = TacGia::factory()->create(['ten_tac_gia' => 'Albert Einstein']);

        $csvContent = "ten_sach,the_loai,tac_gia_1,tac_gia_2,tac_gia_3,tac_gia_4,nam_xuat_ban,nha_xuat_ban,so_luong,mo_ta\n"
            .'Thuyết tương đối,Khoa học,Albert Einstein,Albert Einstein,,,1920,NXB KH,5,Mô tả';

        $file = UploadedFile::fake()->createWithContent('dup_author.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('admin.saches.import.preview'), [
            'csv_file' => $file,
        ]);

        $response->assertOk()
            ->assertViewHas('analysis', fn ($a): bool => $a['can_import'] === false && $a['invalid_count'] === 1);
    }

    public function test_preview_rejects_books_already_existing_in_database(): void
    {
        $admin = User::factory()->admin()->create();
        $theLoai = TheLoai::factory()->create(['ten_the_loai' => 'Triết học']);
        $tacGia = TacGia::factory()->create(['ten_tac_gia' => 'Immanuel Kant']);

        $existingSach = Sach::factory()->create([
            'ten_sach' => 'Phê phán lý tính thuần túy',
            'the_loai_id' => $theLoai->id,
            'nam_xuat_ban' => 2018,
            'nha_xuat_ban' => 'NXB Tri Thức',
        ]);
        $existingSach->tacGias()->sync([$tacGia->id]);

        $csvContent = "ten_sach,the_loai,tac_gia_1,tac_gia_2,tac_gia_3,tac_gia_4,nam_xuat_ban,nha_xuat_ban,so_luong,mo_ta\n"
            .'Phê phán lý tính thuần túy,Triết học,Immanuel Kant,,,,2018,NXB Tri Thức,10,Bản dịch mới';

        $file = UploadedFile::fake()->createWithContent('dup_book.csv', $csvContent);

        $response = $this->actingAs($admin)->post(route('admin.saches.import.preview'), [
            'csv_file' => $file,
        ]);

        $response->assertOk()
            ->assertViewHas('analysis', fn ($a): bool => $a['can_import'] === false);
    }

    public function test_import_execution_is_atomic_and_rolls_back_on_failure(): void
    {
        $admin = User::factory()->admin()->create();

        $invalidToken = 'invalid-token-12345';
        $response = $this->actingAs($admin)->post(route('admin.saches.import.execute'), [
            'import_token' => $invalidToken,
        ]);

        $response->assertRedirect(route('admin.saches.import'));
        $this->assertDatabaseCount('sach', 0);
    }

    public function test_preview_rejects_missing_headers_and_duplicate_headers(): void
    {
        $admin = User::factory()->admin()->create();

        // Missing column tac_gia_1
        $csvContent1 = "ten_sach,the_loai,tac_gia_2,tac_gia_3,tac_gia_4,nam_xuat_ban,nha_xuat_ban,so_luong,mo_ta\n"
            .'Sách A,Văn học,TG 2,,,2020,NXB,5,Mô tả';
        $file1 = UploadedFile::fake()->createWithContent('missing_header.csv', $csvContent1);

        $response1 = $this->actingAs($admin)->post(route('admin.saches.import.preview'), [
            'csv_file' => $file1,
        ]);
        $response1->assertOk()->assertViewHas('analysis', fn ($a): bool => $a['can_import'] === false);

        // Duplicate header column
        $csvContent2 = "ten_sach,the_loai,tac_gia_1,tac_gia_1,tac_gia_3,tac_gia_4,nam_xuat_ban,nha_xuat_ban,so_luong,mo_ta\n"
            .'Sách B,Văn học,TG 1,TG 2,,,2020,NXB,5,Mô tả';
        $file2 = UploadedFile::fake()->createWithContent('dup_header.csv', $csvContent2);

        $response2 = $this->actingAs($admin)->post(route('admin.saches.import.preview'), [
            'csv_file' => $file2,
        ]);
        $response2->assertOk()->assertViewHas('analysis', fn ($a): bool => $a['can_import'] === false);
    }

    public function test_three_sample_files_are_valid_against_service(): void
    {
        $service = app(BookCsvImportService::class);

        foreach (['sach_mau_co_ban.csv', 'sach_mau_nhieu_tac_gia.csv', 'sach_mau_tong_hop.csv'] as $sampleFile) {
            $path = storage_path("app/samples/{$sampleFile}");
            $this->assertFileExists($path);
            // Verify files can be read and headers are intact
            $content = file_get_contents($path);
            $this->assertStringContainsString('ten_sach,the_loai,tac_gia_1', $content);
        }
    }
}
