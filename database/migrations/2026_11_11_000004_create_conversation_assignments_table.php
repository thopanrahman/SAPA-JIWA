<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat penugasan Guru BK pada sebuah percakapan.
     *
     * Penugasan aktif tidak boleh tumpang tindih. Aturan ini ditegakkan database
     * dengan exclusion constraint (btree_gist), bukan hanya di aplikasi, sehingga
     * dua request bersamaan tetap tidak dapat menghasilkan periode bertumpuk.
     */
    public function up(): void
    {
        // Ekstensi trusted; role pemilik database boleh membuatnya tanpa superuser.
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::create('conversation_assignments', function (Blueprint $table) {
            $table->id('assignment_id');
            $table->foreignId('conversation_id')
                ->constrained('conversations', 'conversation_id')
                ->cascadeOnDelete();
            // Riwayat penugasan tidak boleh hilang; akun Guru BK dinonaktifkan,
            // bukan dihapus, selama masih memiliki riwayat.
            $table->foreignId('teacher_user_id')
                ->constrained('users', 'user_id')
                ->restrictOnDelete();
            $table->timestampTz('assigned_at');
            $table->timestampTz('ended_at')->nullable();
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();

            $table->index(['conversation_id', 'assigned_at']);
            $table->index(['teacher_user_id', 'assigned_at']);
        });

        DB::statement(
            'ALTER TABLE conversation_assignments
             ADD CONSTRAINT conversation_assignments_period_check
             CHECK (ended_at IS NULL OR ended_at > assigned_at)'
        );

        // Rentang [assigned_at, ended_at); ended_at NULL berarti masih aktif.
        DB::statement(
            'ALTER TABLE conversation_assignments
             ADD CONSTRAINT conversation_assignments_no_overlap
             EXCLUDE USING gist (
                 conversation_id WITH =,
                 tstzrange(assigned_at, ended_at) WITH &&
             )'
        );

        // Satu percakapan hanya boleh punya satu penugasan aktif.
        DB::statement(
            'CREATE UNIQUE INDEX conversation_assignments_one_active
             ON conversation_assignments (conversation_id)
             WHERE ended_at IS NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_assignments');
    }
};
