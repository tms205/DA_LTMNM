<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('phieu_muons', function (Blueprint $table) {
            $table->string('trang_thai', 24)->default('dang_muon')->change();
            $table->date('ngay_muon')->nullable()->change();
            $table->date('ngay_tra_du_kien')->nullable()->change();
            $table->boolean('yeu_cau_truc_tuyen')->default(false);
            $table->string('ly_do_tu_choi', 500)->nullable();
            $table->index(['trang_thai', 'ngay_tra_du_kien']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('phieu_muons')->where('yeu_cau_truc_tuyen', true)->exists()) {
            throw new RuntimeException('Không thể thu hồi migration khi đã có phiếu mượn trực tuyến.');
        }

        Schema::table('phieu_muons', function (Blueprint $table) {
            $table->dropIndex(['trang_thai', 'ngay_tra_du_kien']);
            $table->dropColumn(['yeu_cau_truc_tuyen', 'ly_do_tu_choi']);
            $table->enum('trang_thai', ['dang_muon', 'da_tra', 'qua_han'])->default('dang_muon')->change();
            $table->date('ngay_muon')->change();
            $table->date('ngay_tra_du_kien')->change();
        });
    }
};
