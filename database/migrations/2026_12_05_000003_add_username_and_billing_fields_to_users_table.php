<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username', 60)->nullable()->unique()->after('name');
            }
            if (!Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name', 100)->nullable()->after('username');
            }
            if (!Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name', 100)->nullable()->after('first_name');
            }
            if (!Schema::hasColumn('users', 'doc_type')) {
                $table->string('doc_type', 10)->default('1')->after('nit');
            }
            if (!Schema::hasColumn('users', 'doc_complement')) {
                $table->string('doc_complement', 20)->nullable()->after('doc_type');
            }
        });

        // Completar username y nombre/apellido para cuentas ya existentes
        $used = DB::table('users')->whereNotNull('username')->pluck('username')
            ->map(fn($u) => mb_strtolower((string) $u))
            ->all();

        $users = DB::table('users')->orderBy('id')->get();
        foreach ($users as $u) {
            $updates = [];

            if (empty($u->username)) {
                $base = Str::slug(Str::before((string) $u->email, '@'), '') ?: ('usuario' . $u->id);
                $base = substr($base, 0, 30);
                $candidate = $base;
                $suffix = 1;
                while (in_array(mb_strtolower($candidate), $used, true)) {
                    $candidate = $base . $suffix;
                    $suffix++;
                }
                $used[] = mb_strtolower($candidate);
                $updates['username'] = $candidate;
            }

            if (empty($u->first_name)) {
                $parts = preg_split('/\s+/', trim((string) $u->name), 2) ?: [];
                $updates['first_name'] = $parts[0] ?? $u->name;
                $updates['last_name'] = $parts[1] ?? '';
            }

            if (!empty($updates)) {
                DB::table('users')->where('id', $u->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['doc_complement', 'doc_type', 'last_name', 'first_name', 'username'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
