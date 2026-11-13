<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tata kelola: persetujuan privasi, audit log, dan deletion ledger.
     *
     * Audit log tidak menyimpan password maupun isi keluhan/chat; kolom metadata
     * dibatasi pada JSON non-sensitif. Deletion ledger menyimpan referensi
     * pseudonim agar data yang sudah dihapus tidak hidup kembali setelah restore.
     */
    public function up(): void
    {
        Schema::create('privacy_consents', function (Blueprint $table) {
            $table->id('consent_id');
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();
            $table->string('policy_version', 50);
            $table->timestampTz('accepted_at')->useCurrent();

            $table->unique(['user_id', 'policy_version'], 'privacy_consents_user_version_unique');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id('audit_log_id');
            $table->foreignId('actor_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestampTz('occurred_at')->useCurrent();
            $table->string('action', 100);
            $table->string('target_type', 100)->nullable();
            $table->string('target_id', 64)->nullable();
            $table->string('result', 50)->default('success');
            $table->jsonb('metadata')->nullable();

            $table->index(['occurred_at']);
            $table->index(['actor_user_id', 'occurred_at']);
            $table->index(['action', 'occurred_at']);
            $table->index(['target_type', 'target_id']);
        });

        // Audit log bersifat append-only. Satu-satunya perubahan yang diizinkan
        // adalah pengosongan actor_user_id oleh foreign key (anonymization saat
        // akun aktor dihapus); seluruh kolom lain harus tetap sama.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit_logs_prevent_mutation()
            RETURNS trigger AS $$
            BEGIN
                IF TG_OP = 'UPDATE'
                    AND OLD.actor_user_id IS NOT NULL
                    AND NEW.actor_user_id IS NULL
                    AND NEW.audit_log_id = OLD.audit_log_id
                    AND NEW.occurred_at = OLD.occurred_at
                    AND NEW.action = OLD.action
                    AND NEW.target_type IS NOT DISTINCT FROM OLD.target_type
                    AND NEW.target_id IS NOT DISTINCT FROM OLD.target_id
                    AND NEW.result = OLD.result
                    AND NEW.metadata IS NOT DISTINCT FROM OLD.metadata
                THEN
                    RETURN NEW;
                END IF;

                RAISE EXCEPTION 'audit_logs bersifat append-only';
            END;
            $$ LANGUAGE plpgsql
        SQL);

        DB::statement(
            'CREATE TRIGGER audit_logs_no_update
             BEFORE UPDATE ON audit_logs
             FOR EACH ROW EXECUTE FUNCTION audit_logs_prevent_mutation()'
        );

        DB::statement(
            'CREATE TRIGGER audit_logs_no_delete
             BEFORE DELETE ON audit_logs
             FOR EACH ROW EXECUTE FUNCTION audit_logs_prevent_mutation()'
        );

        Schema::create('deletion_ledger_entries', function (Blueprint $table) {
            $table->id('deletion_id');
            // Referensi pseudonim/minimal, bukan identitas asli siswa.
            $table->string('subject_reference', 191);
            $table->timestampTz('deleted_at')->useCurrent();
            $table->string('deletion_scope', 100);
            $table->foreignId('performed_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->string('result', 50)->default('completed');

            $table->index(['subject_reference', 'deleted_at']);
        });
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS audit_logs_no_delete ON audit_logs');
        DB::statement('DROP TRIGGER IF EXISTS audit_logs_no_update ON audit_logs');
        DB::statement('DROP FUNCTION IF EXISTS audit_logs_prevent_mutation()');

        Schema::dropIfExists('deletion_ledger_entries');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('privacy_consents');
    }
};
