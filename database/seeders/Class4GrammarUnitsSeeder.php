<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * The 22 units of Class 4 English Grammar: our own grammar and writing
 * units, in the order schools teach them (docs/grammar-class4.md). Lessons
 * are written separately. Safe to run more than once; existing units are
 * not changed.
 */
class Class4GrammarUnitsSeeder extends Seeder
{
    private const UNITS = [
        1 => ['kinds-of-nouns', 'Kinds of Nouns'],
        2 => ['nouns-and-number', 'Nouns: One or Many'],
        3 => ['verb-forms', 'Verb Forms and Tenses'],
        4 => ['the-ing-form', 'The -ing Form'],
        5 => ['perfect-tenses', 'Past Participles and Perfect Tenses'],
        6 => ['conjunctions', 'Joining Words: Conjunctions'],
        7 => ['pronouns', 'Pronouns'],
        8 => ['personal-pronouns', 'Personal and Possessive Pronouns'],
        9 => ['kinds-of-adjectives', 'Kinds of Adjectives'],
        10 => ['comparing-with-adjectives', 'Comparing with Adjectives'],
        11 => ['adverbs', 'Adverbs: How, Where and When'],
        12 => ['comparing-with-adverbs', 'Comparing with Adverbs'],
        13 => ['interjections', 'Interjections'],
        14 => ['prepositions', 'Prepositions'],
        15 => ['subject-and-verb', 'Subject and Verb Agreement'],
        16 => ['kinds-of-sentences', 'Kinds of Sentences'],
        17 => ['verbs-and-objects', 'Transitive and Intransitive Verbs'],
        18 => ['punctuation', 'Punctuation'],
        19 => ['writing-a-letter', 'Writing a Letter'],
        20 => ['writing-an-essay', 'Writing an Essay'],
        21 => ['writing-a-story', 'Writing a Story'],
        22 => ['writing-a-diary', 'Writing a Diary'],
    ];

    public function run(): void
    {
        $course = Course::query()
            ->whereRelation('curriculumYear', 'year', 2027)
            ->whereRelation('schoolClass', 'level', 4)
            ->whereRelation('subject', 'slug', 'english-grammar')
            ->firstOrFail();

        foreach (self::UNITS as $position => [$slug, $title]) {
            Chapter::firstOrCreate(
                ['course_id' => $course->id, 'slug' => $slug],
                ['title' => $title, 'position' => $position],
            );
        }
    }
}
