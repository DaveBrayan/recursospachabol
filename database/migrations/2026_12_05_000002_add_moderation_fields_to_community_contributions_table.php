<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_contributions', function (Blueprint $table) {
            $table->string('status', 30)->default('pendiente')->index()->after('downloads_count');
            $table->string('moderation_note', 255)->nullable()->after('status');
            $table->timestamp('reviewed_at')->nullable()->after('moderation_note');
        });

        DB::table('community_contributions')
            ->where('is_active', true)
            ->update(['status' => 'aprobado', 'reviewed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('community_contributions', function (Blueprint $table) {
            $table->dropColumn(['status', 'moderation_note', 'reviewed_at']);
        });
    }
};
