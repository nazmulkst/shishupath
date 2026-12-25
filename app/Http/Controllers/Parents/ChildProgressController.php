<?php

namespace App\Http\Controllers\Parents;

use App\Actions\Progress\SaveProgress;
use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\QuizAttempt;
use App\Support\ChildProgress;
use App\Support\QuizScore;
use App\Support\VersionQuestions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Every action asks ChildProfilePolicy, so a parent reaches only their own.
 */
class ChildProgressController extends Controller
{
    private const RECENT = 10;

    public function show(ChildProfile $child): View
    {
        Gate::authorize('view', $child);

        return view('parents.child-progress', [
            'child' => $child,
            'chapters' => ChildProgress::chapters($child),
            'attempts' => $child->attempts()->with('version')->latest('finished_at')->latest('id')->limit(self::RECENT)->get(),
        ]);
    }

    /**
     * Called by resources/js/progress.js with what the phone collected.
     */
    public function store(Request $request, ChildProfile $child, SaveProgress $save): JsonResponse
    {
        Gate::authorize('update', $child);

        $data = $request->validate([
            'lessons' => ['present', 'array', 'max:200'],
            'attempts' => ['present', 'array', 'max:50'],
        ]);

        $save->handle($child, $data['lessons'], $data['attempts']);

        return response()->json(ChildProgress::forPhone($child));
    }

    /**
     * One quiz as the child finished it, with the explanations.
     */
    public function attempt(ChildProfile $child, QuizAttempt $attempt): View
    {
        Gate::authorize('view', $child);

        $version = $attempt->version()->firstOrFail();
        $questions = VersionQuestions::quiz($version);
        $answers = $attempt->answers()->pluck('answer', 'question_index')->all();

        return view('parents.child-attempt', [
            'child' => $child,
            'attempt' => $attempt,
            'version' => $version,
            'questions' => $questions,
            'score' => QuizScore::score($questions, $answers),
        ]);
    }
}
