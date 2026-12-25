<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\AudioSources;
use App\Support\Catalog;
use App\Support\PracticeState;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    public function lesson(Request $request, int $level, string $subject, string $chapter, string $lesson): Response
    {
        $course = $this->catalog->course($level, $subject);
        $chapter = $this->catalog->chapter($course, $chapter);
        $lessons = $this->catalog->liveLessons($chapter)->values();
        $current = $this->catalog->liveLesson($chapter, $lesson);
        $index = $lessons->search(fn ($item): bool => $item->is($current));

        $blocks = $current->publishedVersion->blocks;

        $response = response()->view('public.lesson', [
            'course' => $course,
            'chapter' => $chapter,
            'lesson' => $current,
            'version' => $current->publishedVersion,
            'blocks' => AudioSources::attach($blocks, preview: false),
            'practice' => PracticeState::make($request->url(), csrf: false, blocks: $blocks, request: $request),
            'previous' => $index > 0 ? $lessons[$index - 1] : null,
            'next' => $lessons[$index + 1] ?? null,
        ]);

        // A checked answer is for this child only: never cache it.
        if ($request->isMethod('post')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
