<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tanggal kelulusan diperlukan untuk masa retensi satu tahun sebelum
     * Guru BK meninjau penghapusan. `student_status` saja tidak menyimpan waktu.
     */
    public function up(): void
    {
        Schema::table('student_rosters', function (Blueprint $table) {
            $table->timestampTz('graduated_at')->nullable()->after('student_status');
            $table->index(['student_status', 'graduated_at']);
        });
    }

    public function down(): void
    {
        Schema::table('student_rosters', function (Blueprint $table) {
            $table->dropIndex(['student_status', 'graduated_at']);
            $table->dropColumn('graduated_at');
        });
    }
};
