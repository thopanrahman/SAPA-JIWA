<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sistem Notifikasi Kendala (System Alerts) dan riwayat penanganannya.
     *
     * Menyimpan deteksi kendala otomatis maupun laporan kendala manual dari
     * Siswa dan Guru BK agar Pengelola Sistem dapat menindaklanjuti kendala
     * meskipun sedang offline. Tidak pernah menyimpan isi percakapan konseling,
     * password, token, atau rahasia lingkungan.
     */
    public function up(): void
    {
        Schema::create('system_alerts', function (Blueprint $table) {
            $table->id('alert_id');
            $table->string('reference_code', 32)->unique();
            $table->string('source', 20); // automatic | manual
            $table->string('category', 50);
            $table->string('title', 200);
            $table->text('description');
            $table->string('severity', 20)->default('medium'); // critical | high | medium | low
            $table->string('status', 30)->default('new'); // new | investigating | in_progress | resolved | no_action
            $table->string('fingerprint', 64)->nullable();
            $table->unsignedInteger('occurrence_count')->default(1);
            $table->timestampTz('first_occurred_at')->useCurrent();
            $table->timestampTz('last_occurred_at')->useCurrent();
            $table->foreignId('reporter_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('affected_role', 30)->nullable(); // student | counselor | system_admin | system
            $table->string('feature_name', 120);
            $table->string('http_method', 10)->nullable();
            $table->string('route_name', 120)->nullable();
            $table->string('exception_class', 180)->nullable();
            $table->string('log_reference', 120)->nullable();
            $table->foreignId('handled_by_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'severity', 'last_occurred_at'], 'system_alerts_status_severity_last_idx');
            $table->index(['fingerprint', 'status', 'last_occurred_at'], 'system_alerts_dedup_idx');
            $table->index(['source', 'category', 'last_occurred_at'], 'system_alerts_source_cat_idx');
            $table->index(['affected_role', 'last_occurred_at'], 'system_alerts_role_last_idx');
            $table->index(['read_at', 'last_occurred_at'], 'system_alerts_read_last_idx');
        });

        Schema::create('system_alert_histories', function (Blueprint $table) {
            $table->id('history_id');
            $table->foreignId('alert_id')
                ->constrained('system_alerts', 'alert_id')
                ->cascadeOnDelete();
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('action_type', 40); // created | occurrence_incremented | read | status_changed | note_added
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['alert_id', 'created_at'], 'system_alert_histories_alert_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_alert_histories');
        Schema::dropIfExists('system_alerts');
    }
};
