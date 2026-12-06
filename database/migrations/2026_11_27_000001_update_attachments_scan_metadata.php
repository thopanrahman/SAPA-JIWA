<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memperluas status pemindaian lampiran (pending, clean, infected, failed)
     * secara backward-compatible dengan nilai lama (quarantined, rejected, error),
     * serta menambahkan metadata waktu dan engine pemindaian non-sensitif.
     *
     * Tidak mengubah atau menghapus baris lampiran yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table): void {
            if (! Schema::hasColumn('attachments', 'scanned_at')) {
                $table->timestampTz('scanned_at')->nullable()->after('scan_status');
            }

            if (! Schema::hasColumn('attachments', 'scan_engine')) {
                $table->string('scan_engine', 50)->nullable()->after('scanned_at');
            }

            $table->index('scan_status', 'attachments_scan_status_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE attachments DROP CONSTRAINT IF EXISTS attachments_scan_status_check');
            DB::statement(
                "ALTER TABLE attachments ADD CONSTRAINT attachments_scan_status_check CHECK (scan_status::text = ANY (ARRAY['pending', 'clean', 'infected', 'failed', 'quarantined', 'rejected', 'error']::text[]))"
            );
            DB::statement("ALTER TABLE attachments ALTER COLUMN scan_status SET DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::table('attachments')->where('scan_status', 'pending')->update(['scan_status' => 'quarantined']);
            DB::table('attachments')->where('scan_status', 'infected')->update(['scan_status' => 'rejected']);
            DB::table('attachments')->where('scan_status', 'failed')->update(['scan_status' => 'error']);

            DB::statement('ALTER TABLE attachments DROP CONSTRAINT IF EXISTS attachments_scan_status_check');
            DB::statement(
                "ALTER TABLE attachments ADD CONSTRAINT attachments_scan_status_check CHECK (scan_status::text = ANY (ARRAY['quarantined', 'clean', 'rejected', 'error']::text[]))"
            );
            DB::statement("ALTER TABLE attachments ALTER COLUMN scan_status SET DEFAULT 'quarantined'");
        }

        Schema::table('attachments', function (Blueprint $table): void {
            $table->dropIndex('attachments_scan_status_idx');

            if (Schema::hasColumn('attachments', 'scan_engine')) {
                $table->dropColumn('scan_engine');
            }

            if (Schema::hasColumn('attachments', 'scanned_at')) {
                $table->dropColumn('scanned_at');
            }
        });
    }
};
