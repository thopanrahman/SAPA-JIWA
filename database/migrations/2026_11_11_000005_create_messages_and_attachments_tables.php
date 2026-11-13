<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pesan chat dan lampiran.
     *
     * `messages` TIDAK memiliki complaint_id. Setiap pesan wajib terhubung ke
     * assignment yang berlaku saat pesan dibuat; FK assignment memakai restrict
     * agar riwayat penugasan tidak dapat hilang selama masih ada pesan.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id('message_id');
            $table->foreignId('conversation_id')
                ->constrained('conversations', 'conversation_id')
                ->cascadeOnDelete();
            // Pesan wajib terhubung ke assignment. Cascade dipakai agar
            // penghapusan percakapan (yang juga menghapus assignment) tidak
            // gagal karena sisa pesan; assignment sendiri tidak pernah dihapus
            // secara terpisah oleh aplikasi.
            $table->foreignId('assignment_id')
                ->constrained('conversation_assignments', 'assignment_id')
                ->cascadeOnDelete();
            $table->foreignId('sender_user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->text('content');
            $table->boolean('is_urgent')->default(false);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('edited_at')->nullable();
            $table->timestampTz('read_at')->nullable();

            $table->index(['conversation_id', 'created_at']);
            $table->index(['assignment_id', 'created_at']);
            $table->index(['sender_user_id', 'created_at']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id('attachment_id');
            $table->foreignId('message_id')
                ->constrained('messages', 'message_id')
                ->cascadeOnDelete();
            // Path internal/private; file tidak pernah disimpan di public web root.
            $table->string('storage_key')->unique();
            $table->string('original_name', 255);
            $table->string('mime_type_detected', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->enum('scan_status', ['quarantined', 'clean', 'rejected', 'error'])
                ->default('quarantined');
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['message_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('messages');
    }
};
