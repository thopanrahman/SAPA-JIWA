<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengumuman, pesan motivasi, dan notifikasi internal website.
     *
     * Notifikasi sengaja hanya memuat teks generik: isi keluhan/chat tidak boleh
     * disalin ke tabel ini.
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id('announcement_id');
            $table->foreignId('author_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('title', 200);
            $table->text('content');
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();

            $table->index('published_at');
        });

        Schema::create('motivational_messages', function (Blueprint $table) {
            $table->id('motivation_id');
            $table->foreignId('author_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->text('content');
            // counselor: dibuat Guru BK; system: pesan bawaan sistem.
            $table->enum('source_type', ['counselor', 'system'])->default('counselor');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['source_type', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('message');
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'read_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('motivational_messages');
        Schema::dropIfExists('announcements');
    }
};
