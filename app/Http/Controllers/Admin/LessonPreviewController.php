<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Support\AudioSources;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Staff preview of a lesson's working copy (not yet published).
 */
class LessonPreviewController extends Controller
{
    public function __invoke(Lesson $lesson): View
    {
        Gate::authorize('view', $lesson);

        return view('lessons.preview', [
            'lesson' => $lesson,
            'blocks' => AudioSources::attach($lesson->blocks()->get()
                ->map(fn (LessonBlock $block): array => ['type' => $block->type->value, 'content' => $block->content])
                ->all(), preview: true),
        ]);
    }
}
