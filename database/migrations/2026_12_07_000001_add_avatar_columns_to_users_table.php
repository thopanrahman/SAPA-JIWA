<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom penyimpanan foto profil permanen (S3 / disk privat)
     * pada tabel users tanpa mengubah atau menghapus data yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_storage_key', 255)->nullable()->after('is_active');
            $table->string('avatar_mime_type', 60)->nullable()->after('avatar_storage_key');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['avatar_storage_key', 'avatar_mime_type']);
        });
    }
};
