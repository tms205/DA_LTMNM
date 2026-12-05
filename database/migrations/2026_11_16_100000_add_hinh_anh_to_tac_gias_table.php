<?php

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
        $tableName = Schema::hasTable('tacgia') ? 'tacgia' : 'tac_gias';

        if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'hinh_anh')) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('hinh_anh')->nullable()->after('quoc_tich');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableName = Schema::hasTable('tacgia') ? 'tacgia' : 'tac_gias';

        if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'hinh_anh')) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn('hinh_anh');
            });
        }
    }
};
