<?php
// About: the version, what's new, what the app is built with, the source code link and copyright.

// "What's new": the newest section of CHANGELOG.md, as its heading and lines (bullets without the "- ").
function latest_changes(): ?array
{
    $file = ROOT . '/CHANGELOG.md';
    if (!is_file($file)) {
        return null;
    }
    $section = null;
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        if (str_starts_with($line, '## ')) {
            if ($section) {
                break;
            }
            $section = ['heading' => trim(substr($line, 3)), 'lines' => []];
        } elseif ($section && trim($line) !== '') {
            $section['lines'][] = ['bullet' => str_starts_with(ltrim($line), '- '), 'text' => preg_replace('/^\s*-\s+/', '', $line)];
        }
    }
    return $section;
}

render('about', [
    'title' => 'About',
    'about' => [
        'database' => (int) db()->query('PRAGMA user_version')->fetchColumn(),
        'sqlite' => (string) db()->query('SELECT sqlite_version()')->fetchColumn(),
        'php' => PHP_VERSION,
        'db_file' => DB_FILE,
        'db_size' => is_file(DB_FILE) ? filesize(DB_FILE) : 0,
        'changes' => latest_changes(),
    ],
]);
