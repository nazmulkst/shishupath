<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * English chapter titles, printed under the Bangla ones in the 2027
     * Class 4 Math book. Filled in here for chapters already on the site;
     * Class4MathChaptersSeeder sets them on a new install.
     */
    private const MATH = [
        'number-and-place-value' => 'Numbers and Place Value',
        'addition-and-subtraction' => 'Addition and Subtraction',
        'multiplication' => 'Multiplication',
        'division' => 'Division',
        'number-sentences' => 'Mathematical Sentence',
        'multiples-and-factors' => 'Multiples and Factors',
        'fractions' => 'Common Fractions',
        'decimals' => 'Decimal Fractions',
        'measurement' => 'Measurement',
        'geometry' => 'Geometry',
        'data' => 'Data Collection and Arrangement',
    ];

    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->string('title_en')->nullable()->after('title');
        });

        $course = DB::table('courses')
            ->join('curriculum_years', 'curriculum_years.id', '=', 'courses.curriculum_year_id')
            ->join('classes', 'classes.id', '=', 'courses.class_id')
            ->join('subjects', 'subjects.id', '=', 'courses.subject_id')
            ->where('curriculum_years.year', 2027)
            ->where('classes.level', 4)
            ->where('subjects.slug', 'math')
            ->value('courses.id');

        if ($course === null) {
            return;
        }

        foreach (self::MATH as $slug => $title) {
            DB::table('chapters')->where('course_id', $course)->where('slug', $slug)->whereNull('title_en')->update(['title_en' => $title]);
        }
    }

    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->dropColumn('title_en');
        });
    }
};
