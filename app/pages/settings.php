<?php

require ROOT . '/app/deploy.php';

$result = null;
$errors = [];
// Classes per colour, and which bank colours are currently offered.
$colourUse = db()->query('SELECT colour, COUNT(*) FROM class GROUP BY colour')->fetchAll(PDO::FETCH_KEY_PAIR);
$offered = array_keys(colours());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';

    if ($action === 'appearance') {
        $theme = $_POST['theme'] ?? '';
        $palette = $_POST['palette'] ?? '';
        save_setting('theme', isset(THEMES[$theme]) ? $theme : 'light');
        save_setting('palette', isset(PALETTES[$palette]) ? $palette : 'blue');
        redirect('settings', ['msg' => 'saved']);
    }

    if ($action === 'colours') {
        // Ticked colours, plus any a class is using (their box is locked on, so it isn't sent).
        $ticked = array_map('strval', (array) ($_POST['offer'] ?? []));
        $chosen = array_values(array_filter(array_keys(CLASS_COLOURS),
            fn($slug) => in_array($slug, $ticked, true) || !empty($colourUse[$slug])));

        if (!$chosen) {
            $errors[] = 'Tick at least one colour.';
            $offered = [];
        } else {
            $db = db();
            $db->beginTransaction();
            $db->exec('DELETE FROM colour');
            $insert = $db->prepare("INSERT INTO colour (slug, name, hex) VALUES (?, ?, '')");
            foreach ($chosen as $slug) {
                $insert->execute([$slug, CLASS_COLOURS[$slug]['name']]);
            }
            $db->commit();
            redirect('settings', ['msg' => 'saved']);
        }
    }

    if ($action === 'check' || $action === 'update') {
        if (IS_LOCAL) {
            $result = ['ok' => false, 'title' => 'Not available locally',
                       'output' => 'Updating only runs on the server. On this laptop, use git as normal.'];
        } elseif ($action === 'check') {
            [$ok, $output, $commits] = check_for_updates();
            $result = ['ok' => $ok, 'title' => $ok ? (count($commits) ? count($commits) . ' update(s) available' : 'Already up to date') : 'Check failed',
                       'output' => $output, 'commits' => $commits];
        } else {
            [$ok, $output] = update_app();
            $result = ['ok' => $ok, 'title' => $ok ? 'Update finished' : 'Update failed', 'output' => $output];
        }
    }
}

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

// Settings → About: the version, and the facts worth knowing when something needs looking into.
$about = [
    'database' => (int) db()->query('PRAGMA user_version')->fetchColumn(),
    'sqlite' => (string) db()->query('SELECT sqlite_version()')->fetchColumn(),
    'php' => PHP_VERSION,
    'db_file' => DB_FILE,
    'db_size' => is_file(DB_FILE) ? filesize(DB_FILE) : 0,
    'changes' => latest_changes(),
];

render('settings', [
    'about' => $about,
    'title' => 'Settings',
    'theme' => setting('theme', 'light'),
    'palette' => setting('palette', 'blue'),
    'colourUse' => $colourUse,
    'offered' => $offered,
    'errors' => $errors,
    'version' => current_version(),
    'result' => $result,
]);
