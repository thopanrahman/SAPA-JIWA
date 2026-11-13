<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode aktivasi per kelas (disimpan sebagai hash) dan catatan pemakaiannya.
     *
     * Aturan yang ditegakkan di level database:
     * - hanya satu kode aktif (belum dicabut) per kelas;
     * - used_count tidak boleh negatif dan tidak boleh melebihi max_uses;
     * - satu roster hanya boleh dipakai satu kali registrasi.
     */
    public function up(): void
    {
        Schema::create('activation_codes', function (Blueprint $table) {
            $table->id('activation_code_id');
            $table->foreignId('class_id')
                ->constrained('classes', 'class_id')
                ->restrictOnDelete();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('code_hash')->unique();
            $table->unsignedInteger('max_uses');
            $table->unsignedInteger('used_count')->default(0);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->string('revocation_reason', 255)->nullable();

            $table->index(['class_id', 'expires_at']);
        });

        DB::statement(
            'ALTER TABLE activation_codes
             ADD CONSTRAINT activation_codes_usage_check
             CHECK (used_count <= max_uses)'
        );

        DB::statement(
            'ALTER TABLE activation_codes
             ADD CONSTRAINT activation_codes_expiry_check
             CHECK (expires_at > created_at)'
        );

        // Satu kode aktif per kelas. Kode lama wajib dicabut (revoked_at) sebelum
        // kode baru dibuat, sesuai aturan bisnis PRD.
        DB::statement(
            'CREATE UNIQUE INDEX activation_codes_one_active_per_class
             ON activation_codes (class_id)
             WHERE revoked_at IS NULL'
        );

        Schema::create('activation_code_usages', function (Blueprint $table) {
            $table->id('usage_id');
            $table->foreignId('activation_code_id')
                ->constrained('activation_codes', 'activation_code_id')
                ->restrictOnDelete();
            // Nullable agar tautan identitas dapat dihapus/dianonimkan saat akun
            // siswa dihapus permanen, tanpa kehilangan agregat kuota.
            $table->foreignId('student_roster_id')
                ->nullable()
                ->unique()
                ->constrained('student_rosters', 'student_roster_id')
                ->nullOnDelete();
            $table->timestampTz('registered_at')->useCurrent();

            $table->index('activation_code_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activation_code_usages');
        Schema::dropIfExists('activation_codes');
    }
};
