<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan metadata asal jaringan (ip_address) dan perangkat (user_agent)
     * pada tabel audit_logs sekaligus memperbarui fungsi trigger append-only
     * PostgreSQL agar kedua kolom baru juga terlindungi dari UPDATE/DELETE.
     */
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->string('ip_address', 45)->nullable()->after('result');
            $table->string('user_agent', 512)->nullable()->after('ip_address');

            $table->index(['ip_address', 'occurred_at'], 'audit_logs_ip_occurred_idx');
        });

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
                    AND NEW.ip_address IS NOT DISTINCT FROM OLD.ip_address
                    AND NEW.user_agent IS NOT DISTINCT FROM OLD.user_agent
                    AND NEW.metadata IS NOT DISTINCT FROM OLD.metadata
                THEN
                    RETURN NEW;
                END IF;

                RAISE EXCEPTION 'audit_logs bersifat append-only';
            END;
            $$ LANGUAGE plpgsql
        SQL);
    }

    public function down(): void
    {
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

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex('audit_logs_ip_occurred_idx');
            $table->dropColumn(['ip_address', 'user_agent']);
        });
    }
};
