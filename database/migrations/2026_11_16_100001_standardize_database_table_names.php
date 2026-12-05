<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Standard table renaming map: legacy => standardized (unaccented, lowercase, singular, concatenated).
     */
    public const TABLE_MAP = [
        'saches' => 'sach',
        'tac_gias' => 'tacgia',
        'the_loais' => 'theloai',
        'sach_tac_gia' => 'sachtacgia',
        'phieu_muons' => 'phieumuon',
        'phieu_phats' => 'phieuphat',
        'notifications' => 'thongbao',
        'library_settings' => 'caidatthuvien',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }

        try {
            foreach (self::TABLE_MAP as $oldTable => $newTable) {
                if (Schema::hasTable($oldTable) && ! Schema::hasTable($newTable)) {
                    Schema::rename($oldTable, $newTable);
                }
            }
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }

        try {
            foreach (self::TABLE_MAP as $oldTable => $newTable) {
                if (Schema::hasTable($newTable) && ! Schema::hasTable($oldTable)) {
                    Schema::rename($newTable, $oldTable);
                }
            }
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            }
        }
    }
};
