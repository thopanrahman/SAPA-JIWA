<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data induk sekolah: kelas, roster siswa, dan riwayat kelas.
     *
     * Roster diperlakukan terpisah dari akun SAPA JIWA: penghapusan akun tidak
     * menghapus roster, dan penghapusan roster tidak boleh menghapus riwayat
     * kelas secara diam-diam.
     */
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id('class_id');
            $table->string('class_name', 100);
            $table->string('academic_year', 20);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['class_name', 'academic_year'], 'classes_name_year_unique');
            $table->index(['academic_year', 'is_active']);
        });

        Schema::create('student_rosters', function (Blueprint $table) {
            $table->id('student_roster_id');
            $table->string('nis', 30)->unique();
            $table->string('student_name', 150);
            $table->foreignId('class_id')
                ->constrained('classes', 'class_id')
                ->restrictOnDelete();
            $table->enum('student_status', ['active', 'inactive', 'graduated'])->default('active');
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestampsTz();

            $table->index(['class_id', 'student_status']);
            $table->index('student_name');
        });

        Schema::create('student_class_histories', function (Blueprint $table) {
            $table->id('history_id');
            $table->foreignId('student_roster_id')
                ->constrained('student_rosters', 'student_roster_id')
                ->restrictOnDelete();
            $table->foreignId('class_id')
                ->constrained('classes', 'class_id')
                ->restrictOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();
            $table->string('source', 100)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['student_roster_id', 'started_at']);
            $table->index(['class_id', 'started_at']);
        });

        // Riwayat kelas harus berakhir setelah dimulai.
        DB::statement(
            'ALTER TABLE student_class_histories
             ADD CONSTRAINT student_class_histories_period_check
             CHECK (ended_at IS NULL OR ended_at > started_at)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('student_class_histories');
        Schema::dropIfExists('student_rosters');
        Schema::dropIfExists('classes');
    }
};
