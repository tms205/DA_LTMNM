<?php

use App\Services\LibrarySettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('caidatthuvien', function (Blueprint $table): void {
            if (! Schema::hasColumn('caidatthuvien', 'library_name')) {
                $table->string('library_name', 200)->default(LibrarySettings::DEFAULT_NAME);
            }
            if (! Schema::hasColumn('caidatthuvien', 'library_address')) {
                $table->string('library_address', 300)->default(LibrarySettings::DEFAULT_ADDRESS);
            }
            if (! Schema::hasColumn('caidatthuvien', 'library_hours')) {
                $table->string('library_hours', 200)->default(LibrarySettings::DEFAULT_HOURS);
            }
            if (! Schema::hasColumn('caidatthuvien', 'library_contact')) {
                $table->string('library_contact', 200)->nullable()->default(LibrarySettings::DEFAULT_CONTACT);
            }
            if (! Schema::hasColumn('caidatthuvien', 'library_map_query')) {
                $table->string('library_map_query', 300)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = array_values(array_filter(
            ['library_name', 'library_address', 'library_hours', 'library_contact', 'library_map_query'],
            static fn (string $column): bool => Schema::hasColumn('caidatthuvien', $column),
        ));

        if ($columns !== []) {
            Schema::table('caidatthuvien', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
