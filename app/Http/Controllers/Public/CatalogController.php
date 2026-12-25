<?php

namespace App\Http\Controllers\Public;

use App\Enums\BlockType;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonVersion;
use App\Support\AudioSources;
use App\Support\Catalog;
use App\Support\PracticeState;
use App\Support\QuizState;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CatalogController extends Controller
{
    /** How long a replaced quiz version may still be answered. */
    private const SEEN_MINUTES = 30;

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
            'quiz' => $this->catalog->liveQuiz($chapter),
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
            'quiz' => $this->catalog->liveQuiz($chapter),
        ]);

        return self::withoutCachingAnswers($request, $response);
    }

    /**
     * The chapter quiz. A POST is scored here and forgotten: nothing about
     * the child or the answers is stored or logged. The phone may keep the
     * attempt (resources/js/progress.js), under the id it sent along.
     */
    public function quiz(Request $request, int $level, string $subject, string $chapter): Response
    {
        $course = $this->catalog->course($level, $subject);
        $chapter = $this->catalog->chapter($course, $chapter);
        $quiz = $this->catalog->liveQuiz($chapter) ?? abort(404);
        $version = $this->answeredVersion($request, $quiz);
        $block = collect($version->blocks)->firstWhere('type', BlockType::Quiz->value) ?? abort(404);
        $questions = $block['content']['questions'];

        $response = response()->view('public.quiz', [
            'course' => $course,
            'chapter' => $chapter,
            'version' => $version,
            'questions' => $questions,
            'attempt' => self::attemptId($request),
            'quiz' => QuizState::make(
                $questions,
                $request,
                csrf: false,
                version: $version->version,
                back: route('chapter', [$level, $subject, $chapter->slug]),
            ),
        ]);

        return self::withoutCachingAnswers($request, $response);
    }

    /**
     * Pages are cached for a few minutes, so a child may send answers to a
     * version that was just replaced. Score the one they saw if it is live,
     * or was replaced less than SEEN_MINUTES ago; otherwise the live one.
     * An older version (perhaps withdrawn for a mistake) is never shown again.
     */
    private function answeredVersion(Request $request, Lesson $quiz): LessonVersion
    {
        $number = $request->isMethod('post') ? $request->input('version') : null;

        $live = $quiz->publishedVersion;

        if (! is_string($number) || preg_match('/^\d{1,6}$/', $number) !== 1 || (int) $number === $live->version) {
            return $live;
        }

        // The version that replaced it, and when.
        $next = $quiz->versions()->where('version', '>', (int) $number)->orderBy('version')->first();
        $replacedRecently = $next !== null && $next->published_at >= now()->subMinutes(self::SEEN_MINUTES);

        return ($replacedRecently ? $quiz->versions()->where('version', (int) $number)->first() : null) ?? $live;
    }

    private static function attemptId(Request $request): ?string
    {
        $id = $request->isMethod('post') ? $request->input('attempt') : null;

        return is_string($id) && Str::isUuid($id) ? $id : null;
    }

    /**
     * Checked answers are for this child only: never cache them.
     */
    private static function withoutCachingAnswers(Request $request, Response $response): Response
    {
        if ($request->isMethod('post')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
