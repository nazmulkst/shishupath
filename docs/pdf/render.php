<?php

// Markdown file → one self-contained HTML page for printing (docs/pdf/build.sh).
// Usage: php render.php <file.md> <style.css> [name shown in the stamp]

require __DIR__.'/../../vendor/autoload.php';

use League\CommonMark\GithubFlavoredMarkdownConverter;

[$markdown, $css] = [(string) file_get_contents($argv[1]), (string) file_get_contents($argv[2])];
$body = (string) (new GithubFlavoredMarkdownConverter(['html_input' => 'escape']))->convert($markdown);
preg_match('#<h1>(.*?)</h1>#s', $body, $title);
$date = date('j F Y');
$source = htmlspecialchars($argv[3] ?? basename($argv[1]));

echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{$title[1]}</title>
<style>{$css}</style>
</head>
<body>
<p class="stamp">Generated {$date} from {$source}</p>
{$body}
</body>
</html>
HTML;
