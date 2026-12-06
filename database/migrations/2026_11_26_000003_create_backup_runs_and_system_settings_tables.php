<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel riwayat eksekusi backup/restore (`backup_runs`) dan penyimpanan
     * pengaturan operasional dinamis non-rahasia (`system_settings`).
     */
    public function up(): void
    {
        Schema::create('backup_runs', function (Blueprint $table): void {
            $table->id('backup_run_id');
            $table->string('operation', 20); // backup | restore
            $table->string('status', 20); // running | completed | failed
            $table->string('trigger_source', 20)->default('cli'); // cli | scheduler | web_ui
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('db_filename', 255)->nullable();
            $table->unsignedBigInteger('db_size_bytes')->nullable();
            $table->string('db_sha256', 64)->nullable();
            $table->string('attachments_filename', 255)->nullable();
            $table->unsignedBigInteger('attachments_size_bytes')->nullable();
            $table->string('attachments_sha256', 64)->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->string('encryption_algorithm', 40)->nullable();
            $table->boolean('checksum_verified')->default(false);
            $table->string('offsite_status', 30)->default('not_configured'); // not_configured | synced | failed
            $table->string('offsite_target', 255)->nullable();
            $table->string('pre_restore_backup_file', 255)->nullable();
            $table->text('error_summary')->nullable();
            $table->timestampTz('started_at')->useCurrent();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();

            $table->index(['operation', 'started_at']);
            $table->index(['status', 'started_at']);
            $table->index(['db_filename']);
        });

        Schema::create('system_settings', function (Blueprint $table): void {
            $table->string('setting_key', 100)->primary();
            $table->text('setting_value')->nullable();
            $table->string('value_type', 20)->default('string'); // integer | boolean | string
            $table->foreignId('updated_by_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestampTz('updated_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('backup_runs');
    }
};
