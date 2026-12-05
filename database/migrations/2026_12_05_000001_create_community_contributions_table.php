<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 120);
            $table->string('slug', 180)->unique();
            $table->string('title', 180);
            $table->string('area', 60);
            $table->string('area_label', 80);
            $table->string('format_label', 80);
            $table->text('description');
            $table->string('file_path', 255);
            $table->string('original_filename', 255);
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->unsignedInteger('downloads_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_contributions');
    }
};
