<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The content hash names the public file, so its URL never changes
        // meaning and can be cached for ever.
        Schema::table('media', function (Blueprint $table) {
            $table->char('sha256', 64)->nullable()->unique();
        });

        // Audio bytes live in the database, so the nightly database backup
        // covers them. Separate table: listing media never loads the bytes.
        Schema::create('media_contents', function (Blueprint $table) {
            $table->foreignId('media_id')->primary()->constrained('media')->cascadeOnDelete();
            $table->binary('content');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_contents');

        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn('sha256');
        });
    }
};
