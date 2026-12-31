<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The 2027 English for Today calls Unit 13 "Planning to Visit a Book
     * Fair" (2026: "the Book Fair"). Renamed only where the old title is
     * still there, so an admin's own title is never overwritten.
     */
    public function up(): void
    {
        DB::table('chapters')
            ->where('slug', 'visiting-the-book-fair')
            ->where('title', 'Planning to Visit the Book Fair')
            ->update(['title' => 'Planning to Visit a Book Fair']);
    }

    public function down(): void
    {
        DB::table('chapters')
            ->where('slug', 'visiting-the-book-fair')
            ->where('title', 'Planning to Visit a Book Fair')
            ->update(['title' => 'Planning to Visit the Book Fair']);
    }
};
