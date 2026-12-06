<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penyesuaian skema SAPA JIWA V2.
     *
     * 1. Role publik disederhanakan menjadi `student` dan `teacher`.
     * 2. Email disimpan dalam huruf kecil dan unik tanpa memandang kapitalisasi.
     * 3. Pesan tidak lagi wajib terhubung ke penugasan Guru BK karena V2
     *    memakai ruang cerita simulasi tanpa penugasan nyata.
     *
     * Tabel dan relasi lama tidak dihapus agar data historis tetap utuh.
     */
    public function up(): void
    {
        $duplicates = DB::selectOne(
            'SELECT count(*) AS total
             FROM (
                 SELECT lower(email)
                 FROM users
                 GROUP BY lower(email)
                 HAVING count(*) > 1
             ) AS duplicate_emails'
        );

        if ((int) ($duplicates->total ?? 0) > 0) {
            throw new RuntimeException(
                'Migrasi dihentikan: ada email yang hanya berbeda kapitalisasi. '
                .'Gabungkan atau ubah email tersebut secara manual sebelum melanjutkan.'
            );
        }

        DB::statement('UPDATE users SET email = lower(email)');

        if (! $this->indexExists('users_email_lower_unique')) {
            DB::statement('CREATE UNIQUE INDEX users_email_lower_unique ON users (lower(email))');
        }

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        DB::statement("UPDATE users SET role = 'teacher' WHERE role NOT IN ('student', 'teacher')");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('student', 'teacher'))");
        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'student'");

        DB::statement('ALTER TABLE messages ALTER COLUMN assignment_id DROP NOT NULL');
    }

    public function down(): void
    {
        // Kembalikan akun guru menjadi siswa agar constraint lama dapat dipasang.
        DB::statement("UPDATE users SET role = 'student' WHERE role = 'teacher'");

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT users_role_check "
            ."CHECK (role IN ('student', 'counselor', 'system_admin'))"
        );

        if ($this->indexExists('users_email_lower_unique')) {
            DB::statement('DROP INDEX users_email_lower_unique');
        }

        $hasUnassignedMessages = DB::table('messages')->whereNull('assignment_id')->exists();

        if (! $hasUnassignedMessages) {
            DB::statement('ALTER TABLE messages ALTER COLUMN assignment_id SET NOT NULL');
        }
    }

    private function indexExists(string $index): bool
    {
        if (! Schema::hasTable('users')) {
            return false;
        }

        return DB::selectOne(
            'SELECT 1 FROM pg_indexes WHERE schemaname = current_schema() AND indexname = ?',
            [$index]
        ) !== null;
    }
};
