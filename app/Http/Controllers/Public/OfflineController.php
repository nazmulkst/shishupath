<?php

namespace App\Http\Controllers\Public;

use App\Enums\BlockType;
use App\Http\Controllers\Controller;
use App\Support\AudioSources;
use App\Support\Catalog;
use App\Support\OfflineAssets;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Installing the site on a phone, and keeping chapters for use without
 * internet. What is kept lives only in the phone's browser: nothing about
 * who saved what is stored here.
 */
class OfflineController extends Controller
{
    public function __construct(private Catalog $catalog, private OfflineAssets $assets) {}

    public function manifest(): JsonResponse
    {
        $icon = fn (string $file, string $size, string $purpose): array => [
            'src' => '/icons/'.$file,
            'sizes' => $size,
            'type' => 'image/png',
            'purpose' => $purpose,
        ];

        return response()->json([
            'id' => '/',
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'description' => __('public.description'),
            'lang' => 'bn',
            'dir' => 'ltr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#fffbeb',
            'theme_color' => '#047857',
            'icons' => [
                $icon('baghu-192.png', '192x192', 'any'),
                $icon('baghu-512.png', '512x512', 'any'),
                $icon('baghu-512.png', '512x512', 'maskable'),
            ],
        ], options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->header('Content-Type', 'application/manifest+json');
    }

    /**
     * The service worker: resources/js/service-worker.js, with the files to
     * keep written above it. Its text changes with every build, which is how
     * phones learn of a new version.
     */
    public function worker(): Response
    {
        $source = (string) file_get_contents(resource_path('js/service-worker.js'));
        $shell = [
            'offline' => route('offline', absolute: false),
            'assets' => $this->assets->urls(),
        ];
        $shell['version'] = substr(hash('sha256', json_encode($shell).$source), 0, 16);

        return response('const SHELL = '.json_encode($shell, JSON_UNESCAPED_SLASHES).";\n".$source, 200, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            // Phones always ask for the newest worker.
            'Cache-Control' => 'no-cache',
        ]);
    }

    /**
     * What a phone downloads to keep a chapter: its pages, the audio they
     * play, and the CSS and scripts. The quiz is left out: it is scored here.
     */
    public function chapter(int $level, string $subject, string $chapter): JsonResponse
    {
        $course = $this->catalog->course($level, $subject);
        $chapter = $this->catalog->chapter($course, $chapter);
        $lessons = $this->catalog->liveLessons($chapter);
        $path = fn (string $name, array $parameters = []): string => route($name, $parameters, absolute: false);

        $pages = [
            $path('home'),
            $path('course', [$level, $subject]),
            $path('chapter', [$level, $subject, $chapter->slug]),
            ...$lessons->map(fn ($lesson): string => $path('lesson', [$level, $subject, $chapter->slug, $lesson->slug])),
        ];

        $blocks = $lessons->flatMap(fn ($lesson): array => $lesson->publishedVersion->blocks)->values()->all();
        $audio = collect(AudioSources::attach($blocks, preview: false))
            ->filter(fn (array $block): bool => $block['type'] === BlockType::Audio->value)
            ->flatMap(fn (array $block): array => array_column($block['content']['lines'] ?? [], 'src'))
            ->map(fn (string $url): string => (string) parse_url($url, PHP_URL_PATH))
            ->unique()
            ->values()
            ->all();

        return response()->json([
            'title' => $chapter->title,
            'url' => $path('chapter', [$level, $subject, $chapter->slug]),
            'pages' => $pages,
            'audio' => $audio,
            'assets' => $this->assets->urls(),
        ], options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
