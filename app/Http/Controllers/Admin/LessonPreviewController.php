<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BlockType;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Support\AudioSources;
use App\Support\PracticeState;
use App\Support\QuizState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Staff preview of a lesson's working copy (not yet published).
 */
class LessonPreviewController extends Controller
{
    public function __invoke(Request $request, Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);

        $blocks = $lesson->blocks()->get()
            ->map(fn (LessonBlock $block): array => ['type' => $block->type->value, 'content' => $block->content])
            ->all();

        $quiz = collect($blocks)->firstWhere('type', BlockType::Quiz->value);

        return view('lessons.preview', [
            'lesson' => $lesson,
            'blocks' => AudioSources::attach($blocks, preview: true),
            'practice' => PracticeState::make($request->url(), csrf: true, blocks: $blocks, request: $request),
            'quiz' => $quiz === null ? null : QuizState::make($quiz['content']['questions'], $request, csrf: true),
        ]);
    }
}
