<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keluhan siswa dan ruang percakapan.
     *
     * Keluhan dan pesan adalah entitas terpisah: tabel ini sengaja tidak
     * memiliki relasi ke messages, dan messages tidak memiliki complaint_id.
     * Keluhan bersifat immutable: hanya ada created_at, tanpa updated_at.
     */
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id('complaint_id');
            $table->foreignId('student_user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->enum('feeling', ['senang', 'sedih', 'marah', 'cemas', 'kecewa', 'bingung', 'lelah']);
            $table->enum('category', ['akademik', 'pertemanan', 'keluarga', 'lingkungan', 'pribadi']);
            $table->text('content');
            $table->boolean('is_urgent')->default(false);
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['student_user_id', 'created_at']);
            $table->index(['category', 'created_at']);
            $table->index(['is_urgent', 'created_at']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id('conversation_id');
            // Satu siswa hanya memiliki satu ruang percakapan permanen.
            $table->foreignId('student_user_id')
                ->unique()
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('complaints');
    }
};
