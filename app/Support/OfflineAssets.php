<?php

namespace App\Support;

/**
 * The built CSS, scripts and font that public pages use, read from Vite's
 * manifest. The service worker keeps them on the phone, and a saved chapter
 * keeps its own copy, so a saved page still has its styles after a deploy.
 */
class OfflineAssets
{
    /** The Vite entries public pages load. */
    public const ENTRIES = [
        'resources/css/app.css',
        'resources/js/offline.js',
        'resources/js/practice.js',
        'resources/js/progress.js',
    ];

    public function __construct(private ?string $manifestPath = null) {}

    /**
     * Site-relative URLs, such as /build/assets/app-1234.css. Empty while
     * nothing is built (the Vite dev server serves the files itself).
     *
     * @return list<string>
     */
    public function urls(): array
    {
        $path = $this->manifestPath ?? public_path('build/manifest.json');

        if (! is_file($path)) {
            return [];
        }

        /** @var array<string, array{file: string, css?: list<string>, assets?: list<string>, imports?: list<string>}> $manifest */
        $manifest = json_decode((string) file_get_contents($path), true) ?: [];
        $files = [];
        $visit = function (string $key) use (&$visit, &$files, $manifest): void {
            $entry = $manifest[$key] ?? null;

            if ($entry === null || isset($files[$entry['file']])) {
                return;
            }

            $files[$entry['file']] = true;

            foreach ([...$entry['css'] ?? [], ...$entry['assets'] ?? []] as $file) {
                $files[$file] = true;
            }

            foreach ($entry['imports'] ?? [] as $import) {
                $visit($import);
            }
        };

        foreach (self::ENTRIES as $entry) {
            $visit($entry);
        }

        $urls = array_map(fn (string $file): string => '/build/'.$file, array_keys($files));
        sort($urls);

        return $urls;
    }
}
