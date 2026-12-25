<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\AudioSources;
use App\Support\Catalog;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private Catalog $catalog) {}

    public function course(int $level, string $subject): View
    {
        $course = $this->catalog->course($level, $subject);

        return view('public.course', [
            'course' => $course,
            'chapters' => $this->catalog->chapters($course),
        ]);
    }

    public function chapter(int $level, string $subject, string $chapter): View
    {
        $course = $this->catalog->course($level, $subject);
        $chapter = $this->catalog->chapter($course, $chapter);

        return view('public.chapter', [
            'course' => $course,
            'chapter' => $chapter,
            'lessons' => $this->catalog->liveLessons($chapter),
        ]);
    }

    public function lesson(int $level, string $subject, string $chapter, string $lesson): View
    {
        $course = $this->catalog->course($level, $subject);
        $chapter = $this->catalog->chapter($course, $chapter);
        $lessons = $this->catalog->liveLessons($chapter)->values();
        $current = $this->catalog->liveLesson($chapter, $lesson);
        $index = $lessons->search(fn ($item): bool => $item->is($current));

        return view('public.lesson', [
            'course' => $course,
            'chapter' => $chapter,
            'lesson' => $current,
            'version' => $current->publishedVersion,
            'blocks' => AudioSources::attach($current->publishedVersion->blocks, preview: false),
            'previous' => $index > 0 ? $lessons[$index - 1] : null,
            'next' => $lessons[$index + 1] ?? null,
        ]);
    }
}
