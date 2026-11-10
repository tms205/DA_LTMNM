<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use stdClass;

class LibrarySettings
{
    public function current(): stdClass
    {
        return DB::table('library_settings')->where('id', 1)->firstOrFail();
    }

    /** @param array{maintenance_enabled: bool, maintenance_message?: ?string, borrow_duration_days: int} $settings */
    public function update(array $settings): void
    {
        DB::table('library_settings')->where('id', 1)->update($settings);
    }
}
