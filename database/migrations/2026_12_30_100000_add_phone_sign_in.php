<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A parent may sign up with a mobile number instead of an email
        // address. Numbers are stored as +8801XXXXXXXXX.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 14)->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();
        });

        DB::statement('alter table users add constraint users_email_or_phone check (email is not null or phone is not null)');

        // Sign-in codes sent by SMS. The number is kept only as a keyed hash,
        // and the code only as a keyed hash. Rows are deleted after two days.
        Schema::create('phone_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone_hash', 64);
            $table->string('code_hash', 64);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();

            $table->index(['phone_hash', 'sent_at']);
            $table->index('sent_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_codes');

        DB::statement('alter table users drop constraint users_email_or_phone');

        // users.email stays nullable: parents without one may exist.
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'phone_verified_at']);
        });
    }
};
