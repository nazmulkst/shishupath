<?php

namespace Database\Seeders;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Media\StoreAudio;
use App\Enums\BlockType;
use App\Enums\LessonStatus;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonBlock;
use Illuminate\Database\Seeder;

/**
 * Sample Class 4 Math chapter "গুণ" (multiplication) with two lessons.
 * All text is original to Shishupath. Needs CurriculumSeeder first.
 * Safe to run more than once.
 */
class SampleMultiplicationChapterSeeder extends Seeder
{
    public function run(): void
    {
        $course = Course::query()
            ->whereRelation('curriculumYear', 'year', 2027)
            ->whereRelation('schoolClass', 'level', 4)
            ->whereRelation('subject', 'slug', 'math')
            ->firstOrFail();

        $chapter = Chapter::updateOrCreate(
            ['course_id' => $course->id, 'slug' => 'multiplication'],
            [
                'title' => 'গুণ',
                'summary' => 'সমান সমান দল থেকে শুরু করে বড় সংখ্যার গুণ, আর গুণ কেন কাজ করে তা বুঝে নেওয়া।',
                'position' => 3,
            ],
        );

        $this->lesson($chapter, 'equal-groups', 'সমান সমান দলে গুণ', 1, $this->equalGroupsBlocks());
        $this->lesson($chapter, '24-times-3', '২৪ × ৩ তিনভাবে', 2, $this->threeWaysBlocks());
    }

    /**
     * @param  list<array{0: BlockType, 1: array<string, mixed>}>  $blocks
     */
    private function lesson(Chapter $chapter, string $slug, string $title, int $position, array $blocks): void
    {
        $lesson = Lesson::firstOrCreate(
            ['chapter_id' => $chapter->id, 'slug' => $slug],
            ['title' => $title, 'position' => $position, 'status' => LessonStatus::Draft],
        );
        $lesson->update(['title' => $title, 'position' => $position]);

        foreach ($blocks as $index => [$type, $content]) {
            $lesson->blocks()->updateOrCreate(
                ['position' => $index + 1],
                ['type' => $type, 'content' => $content],
            );
        }

        $lesson->blocks()->where('position', '>', count($blocks))->delete();

        // Publish when new or when the sample content changed; running the
        // seeder again with the same content keeps the live version.
        if (! $lesson->isLive() || $this->changedSincePublish($lesson)) {
            app(PublishLesson::class)->asSystem($lesson);
        }
    }

    private function changedSincePublish(Lesson $lesson): bool
    {
        $published = collect($lesson->publishedVersion->blocks ?? [])
            ->map(fn (array $block): array => [$block['type'], $block['content']]);
        $current = $lesson->blocks()->get()
            ->map(fn (LessonBlock $block): array => [$block->type->value, $block->content]);

        return $published->toJson() !== $current->toJson();
    }

    /**
     * A placeholder English clip from database/seeders/audio, made with the
     * open-source espeak-ng voice. Staff replace it with a checked AI voice
     * clip before the children's trial.
     */
    private function clip(string $name): int
    {
        $bytes = (string) file_get_contents(database_path('seeders/audio/'.$name.'.mp3'));

        return app(StoreAudio::class)->asSystem($bytes)->id;
    }

    /**
     * @return list<array{0: BlockType, 1: array<string, mixed>}>
     */
    private function equalGroupsBlocks(): array
    {
        return [
            [BlockType::Objectives, ['items' => [
                'সমান সমান দল দেখলে গুণ চিনতে পারব।',
                'গুণ মানে যে একই সংখ্যা বারবার যোগ করা, তা বুঝব।',
                '৩ × ৪ লেখার মানে কী, তা নিজের ভাষায় বলতে পারব।',
            ]]],
            [BlockType::Story, ['text' => 'রিনার নানুবাড়ির গাছে অনেক আম ধরেছে। নানু আমগুলো ৩টি ঝুড়িতে রাখলেন। প্রতিটি ঝুড়িতে ঠিক ৪টি করে আম। রিনা ভাবছে, মোট কয়টি আম হলো? একটি একটি করে গোনা যায়, কিন্তু এর চেয়ে সহজ কোনো উপায় কি আছে?']],
            [BlockType::Visual, [
                'caption' => '৩টি ঝুড়ি, প্রতিটিতে ৪টি করে আম',
                'diagram' => ['kind' => 'equal_groups', 'groups' => 3, 'per_group' => 4, 'item' => 'আম'],
            ]],
            [BlockType::Explanation, ['text' => 'প্রতিটি ঝুড়িতে আমের সংখ্যা সমান: ৪টি। এমন সমান সমান দল থাকলে আমরা যোগ করতে পারি: ৪ + ৪ + ৪ = ১২। এখানে ৪ সংখ্যাটি ৩ বার যোগ করা হয়েছে। একই সংখ্যা বারবার যোগ করার ছোট করে লেখার উপায় হলো গুণ। আমরা লিখি ৩ × ৪ = ১২, আর পড়ি "৩ গুণ ৪ সমান ১২"। মজার কথা হলো, ৩টি দলে ৪টি করে রাখো বা ৪টি দলে ৩টি করে রাখো, দুইভাবেই মোট ১২টি আম।', 'character' => 'guide']],
            [BlockType::Steps, [
                'problem' => '৫টি প্লেটে ২টি করে রুটি আছে। মোট কয়টি রুটি?',
                'steps' => [
                    ['text' => 'প্রথমে দেখি দলগুলো সমান কি না। প্রতিটি প্লেটে ২টি করে রুটি, তাই দলগুলো সমান।'],
                    ['text' => 'কয়টি দল আছে গুনি। ৫টি প্লেট, তাই ৫টি দল।'],
                    ['text' => 'প্রতিটি দলের রুটি বারবার যোগ করি।', 'math' => '২ + ২ + ২ + ২ + ২ = ১০'],
                    ['text' => 'একই কথা গুণ দিয়ে ছোট করে লিখি।', 'math' => '৫ × ২ = ১০'],
                ],
                'answer' => 'মোট ১০টি রুটি।',
                'character' => 'guide',
            ]],
            [BlockType::Mistake, [
                'wrong' => '৩টি ঝুড়িতে ৪টি করে আম দেখে কেউ লিখল ৩ + ৪ = ৭।',
                'why' => '৩ + ৪ মানে ৩টি আম আর ৪টি আম একসাথে রাখা। কিন্তু এখানে ৩টি আলাদা ঝুড়ির প্রতিটিতে ৪টি করে আম আছে, অর্থাৎ ৪টি আম আছে ৩ বার।',
                'fix' => 'নিজেকে প্রশ্ন করো: একই সংখ্যা কি বারবার আসছে? উত্তর হ্যাঁ হলে গুণ করো: ৩ × ৪ = ৪ + ৪ + ৪ = ১২।',
                'character' => 'guide',
            ]],
            [BlockType::Audio, ['lines' => [
                ['en' => 'times', 'bn' => 'গুণ (৩ times ৪ মানে ৩ × ৪)', 'audio' => $this->clip('times')],
                ['en' => 'equal groups', 'bn' => 'সমান সমান দল', 'audio' => $this->clip('equal-groups')],
                ['en' => 'Three groups of four make twelve.', 'bn' => '৪টি করে ৩টি দলে মোট ১২টি।', 'audio' => $this->clip('three-groups-of-four')],
            ]]],
            [BlockType::Summary, ['items' => [
                'সমান সমান দল থাকলে গুণ কাজে লাগে।',
                'গুণ মানে একই সংখ্যা বারবার যোগ করা।',
                '৩ × ৪ = ৪ + ৪ + ৪ = ১২।',
            ]]],
        ];
    }

    /**
     * @return list<array{0: BlockType, 1: array<string, mixed>}>
     */
    private function threeWaysBlocks(): array
    {
        return [
            [BlockType::Objectives, ['items' => [
                'দুই অঙ্কের সংখ্যাকে তিনভাবে গুণ করতে পারব।',
                'সংখ্যা ভেঙে গুণ করলে কেন ঠিক উত্তর আসে, তা বুঝব।',
                'হাতে থাকা সংখ্যা কেন দশকের ঘরে যোগ করতে হয়, তা বুঝব।',
            ]]],
            [BlockType::Story, ['text' => 'স্কুলের বনভোজনে ৩টি দল যাবে। প্রতিটি দলে ২৪ জন শিক্ষার্থী। প্রত্যেকের জন্য একটি করে কলা কিনতে হবে। মোট কয়টি কলা লাগবে? এখানে ২৪টি করে কলা লাগবে ৩ বার, তাই আমাদের বের করতে হবে ২৪ × ৩।']],
            [BlockType::Methods, [
                'problem' => '২৪ × ৩',
                'methods' => [
                    [
                        'name' => 'বারবার যোগ করে',
                        'steps' => [
                            ['text' => '২৪ কে ৩ বার যোগ করি।', 'math' => '২৪ + ২৪ + ২৪'],
                            ['text' => 'প্রথম দুটি যোগ করি।', 'math' => '২৪ + ২৪ = ৪৮'],
                            ['text' => 'তারপর বাকিটা যোগ করি।', 'math' => '৪৮ + ২৪ = ৭২'],
                        ],
                    ],
                    [
                        'name' => 'সংখ্যা ভেঙে',
                        'steps' => [
                            ['text' => '২৪ কে দশক আর একক অংশে ভাঙি।', 'math' => '২৪ = ২০ + ৪'],
                            ['text' => 'প্রতিটি অংশকে ৩ দিয়ে গুণ করি।', 'math' => '২০ × ৩ = ৬০, ৪ × ৩ = ১২'],
                            ['text' => 'দুটি গুণফল যোগ করি।', 'math' => '৬০ + ১২ = ৭২'],
                        ],
                    ],
                    [
                        'name' => 'খাতায় নিয়মমতো',
                        'steps' => [
                            ['text' => 'প্রথমে এককের ঘর গুণ করি। ১২ মানে ১ দশক আর ২ একক। এককের ঘরে ২ লিখি, ১ দশক হাতে থাকে।', 'math' => '৪ × ৩ = ১২'],
                            ['text' => 'এবার দশকের ঘর গুণ করি। এই ৬ আসলে ৬ দশক, অর্থাৎ ৬০।', 'math' => '২ × ৩ = ৬'],
                            ['text' => 'হাতে থাকা ১ দশক যোগ করি। দশকের ঘরে ৭ লিখি।', 'math' => '৬ + ১ = ৭'],
                            ['text' => 'উত্তর হলো ৭ দশক আর ২ একক।', 'math' => '২৪ × ৩ = ৭২'],
                        ],
                    ],
                ],
                'answer' => '২৪ × ৩ = ৭২, তাই ৭২টি কলা লাগবে।',
            ]],
            [BlockType::Explanation, ['text' => 'তিনটি উপায়েই উত্তর ৭২, কারণ তিনটি আসলে একই কাজ। খাতায় নিয়মমতো গুণ করার সময় আমরা প্রথমে ৪ × ৩ = ১২ আর পরে ২০ × ৩ = ৬০ বের করি, ঠিক সংখ্যা ভাঙার উপায়ের মতো। হাতে থাকা ১ আসলে ১২-র ১ দশক, তাই সেটি দশকের ঘরে যোগ হয়। আর যেকোনো গুণ শেষ পর্যন্ত একই সংখ্যা বারবার যোগ করা, তাই বারবার যোগ করেও একই উত্তর আসে।', 'character' => 'guide']],
            [BlockType::Mistake, [
                'wrong' => 'কেউ লিখল ২৪ × ৩ = ৬২।',
                'why' => 'এককের ঘরে ৪ × ৩ = ১২ হয়েছিল। সে ২ লিখেছে, কিন্তু হাতে থাকা ১ দশক দশকের ঘরে যোগ করতে ভুলে গেছে। তাই ৭-এর জায়গায় ৬ এসেছে।',
                'fix' => 'এককের ঘরের গুণফল ৯-এর বেশি হলে দশকটি হাতে রাখো, চাইলে ছোট করে উপরে লিখে রাখো, আর দশকের গুণের পর তা যোগ করো: ৬ + ১ = ৭, তাই উত্তর ৭২। মিলিয়ে দেখতে সংখ্যা ভেঙে আবার করো: ৬০ + ১২ = ৭২।',
                'character' => 'guide',
            ]],
            [BlockType::Audio, ['lines' => [
                ['en' => 'multiply', 'bn' => 'গুণ করা', 'audio' => $this->clip('multiply')],
                ['en' => 'Four times three is twelve.', 'bn' => '৪ গুণ ৩ সমান ১২।', 'audio' => $this->clip('four-times-three')],
            ]]],
            [BlockType::Summary, ['items' => [
                'একই গুণ নানাভাবে করা যায়, উত্তর সবসময় একই।',
                'সংখ্যা ভেঙে গুণ করলে প্রতিটি অংশ আলাদা গুণ করে পরে যোগ করি।',
                'নিয়মমতো গুণে হাতে থাকা সংখ্যা আসলে দশক, তাই তা দশকের ঘরে যোগ হয়।',
                'উত্তর মিলিয়ে দেখতে অন্য একটি উপায়ে আবার করো।',
            ]]],
        ];
    }
}
