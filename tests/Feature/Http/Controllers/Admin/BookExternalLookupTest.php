<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookExternalLookupTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_lookup_books_from_open_library_api(): void
    {
        Http::fake([
            'https://openlibrary.org/search.json*' => Http::response([
                'docs' => [
                    [
                        'title' => 'Clean Code',
                        'author_name' => ['Robert C. Martin'],
                        'first_publish_year' => 2008,
                        'publisher' => ['Prentice Hall'],
                        'isbn' => ['9780132350884'],
                        'cover_i' => 123456,
                        'first_sentence' => ['Even bad code can function.'],
                    ],
                ],
            ], 200),
        ]);

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson(route('admin.saches.lookup-api', ['q' => 'Clean Code']));

        $response->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.ten_sach', 'Clean Code')
            ->assertJsonPath('items.0.tac_gia', 'Robert C. Martin')
            ->assertJsonPath('items.0.nam_xuat_ban', 2008)
            ->assertJsonPath('items.0.nha_xuat_ban', 'Prentice Hall')
            ->assertJsonPath('items.0.isbn', '9780132350884')
            ->assertJsonPath('items.0.cover_url', 'https://covers.openlibrary.org/b/id/123456-M.jpg');
    }

    public function test_external_lookup_handles_upstream_failure_gracefully(): void
    {
        Http::fake([
            'https://openlibrary.org/search.json*' => Http::response(['error' => 'upstream down'], 500),
        ]);

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson(route('admin.saches.lookup-api', ['q' => 'Clean Code']));

        $response->assertStatus(502)
            ->assertJsonPath('items', [])
            ->assertJsonStructure(['message', 'items']);
    }

    public function test_external_lookup_validates_query_length(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson(route('admin.saches.lookup-api', ['q' => 'a']));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);
    }

    public function test_non_admin_and_guest_cannot_access_external_lookup(): void
    {
        $reader = User::factory()->docGia()->create();

        $this->getJson(route('admin.saches.lookup-api', ['q' => 'Laravel']))
            ->assertUnauthorized();

        $this->actingAs($reader)
            ->getJson(route('admin.saches.lookup-api', ['q' => 'Laravel']))
            ->assertForbidden();
    }

    public function test_isbn_input_uses_exact_isbn_query_parameter(): void
    {
        Http::fake([
            'https://openlibrary.org/search.json*' => Http::response([
                'docs' => [
                    [
                        'title' => 'Clean Code',
                        'author_name' => ['Robert C. Martin'],
                        'first_publish_year' => 2008,
                        'publisher' => ['Prentice Hall'],
                        'isbn' => ['0132350882', '9780132350884'],
                    ],
                ],
            ], 200),
        ]);

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->getJson(route('admin.saches.lookup-api', ['q' => '978-0-13-235088-4']));

        $response->assertOk()
            ->assertJsonPath('items.0.isbn', '9780132350884');

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return ($data['isbn'] ?? null) === '9780132350884'
                && ! array_key_exists('q', $data);
        });
    }
}
