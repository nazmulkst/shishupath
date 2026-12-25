<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A parent gives only an email address, never a name. A parent who
        // signs in with Google has no password.
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        // Only the provider's own id: no tokens, names or pictures.
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('provider_user_id');
            $table->timestamps();

            $table->unique(['provider', 'provider_user_id']);
            $table->unique(['user_id', 'provider']);
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('version', 20);
            $table->timestamp('given_at');
            $table->timestamp('withdrawn_at')->nullable();
        });

        DB::statement('create unique index consents_one_active on consents (user_id, version) where withdrawn_at is null');

        // Everything we may know about a child. Don't add columns that
        // identify the child: see "Children and privacy" in CLAUDE.md.
        Schema::create('child_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->string('nickname', 20);
            $table->string('avatar', 20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_profiles');
        Schema::dropIfExists('consents');
        Schema::dropIfExists('social_accounts');

        // users.name and users.password stay nullable: parents without them
        // may exist, and deleting accounts in a rollback would be worse.
    }
};
