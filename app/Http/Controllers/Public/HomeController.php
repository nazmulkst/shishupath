<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\Catalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** The subjects on the home page, in order. */
    private const SUBJECTS = ['math', 'english', 'english-grammar'];

    /**
     * A subject is a link once a lesson of it is live; until then it says
     * "coming soon".
     */
    public function __invoke(Catalog $catalog): View
    {
        return view('home', [
            'subjects' => array_map(fn (string $slug): array => [
                'slug' => $slug,
                'open' => $catalog->hasLiveLessons(4, $slug),
            ], self::SUBJECTS),
        ]);
    }
}
