<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Deleting a child profile deletes all of this with it.
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->restrictOnDelete();
            $table->foreignId('lesson_version_id')->constrained()->restrictOnDelete();
            // Practice questions answered right in that version, e.g. ["b3-q0"].
            $table->jsonb('right_questions');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['child_profile_id', 'lesson_id']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            // Made on the phone. Unique for everyone, so a retry is never
            // saved twice, not even for another child.
            $table->uuid('attempt_id')->unique();
            $table->foreignId('child_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->restrictOnDelete();
            $table->foreignId('lesson_version_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('right_count');
            $table->unsignedSmallInteger('question_count');
            $table->unsignedSmallInteger('stars');
            $table->timestamp('finished_at');
            $table->timestamps();

            $table->index(['child_profile_id', 'lesson_id']);
        });

        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('question_index');
            // A number in English digits, or the index of the chosen option.
            $table->string('answer', 20);
            $table->boolean('is_correct');

            $table->unique(['quiz_attempt_id', 'question_index']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('lesson_progress');
    }
};
