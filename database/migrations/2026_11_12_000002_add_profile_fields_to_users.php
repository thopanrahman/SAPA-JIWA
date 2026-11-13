<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data profil kepegawaian Guru BK.
     *
     * `nip` adalah identitas kepegawaian resmi, jadi unik dan nullable (akun
     * siswa/Pengelola Sistem tetap NULL). `phone_number` opsional.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->unique();
            $table->string('phone_number', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nip']);
            $table->dropColumn(['nip', 'phone_number']);
        });
    }
};
