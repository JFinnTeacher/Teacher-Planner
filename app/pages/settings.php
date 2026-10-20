<?php

require ROOT . '/app/deploy.php';

// A short id for a new colour, from its hex ("#99ddcc" → "c99ddcc"), unique among $taken.
function colour_slug(string $hex, array $taken): string
{
    $base = 'c' . ltrim(strtolower($hex), '#');
    $slug = $base;
    for ($n = 2; in_array($slug, $taken, true); $n++) {
        $slug = "$base-$n";
    }
    return $slug;
}

$result = null;
$errors = [];
$colourRows = db()->query(
    'SELECT c.slug, c.name, c.hex, (SELECT COUNT(*) FROM class WHERE class.colour = c.slug) AS used
     FROM colour c ORDER BY c.sort, c.slug'
)->fetchAll();
$newHex = '#dddddd';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';

    if ($action === 'appearance') {
        $theme = $_POST['theme'] ?? '';
        $accent = strtolower((string) ($_POST['accent'] ?? ''));
        save_setting('theme', isset(THEMES[$theme]) ? $theme : 'light');
        save_setting('accent', valid_hex($accent) ? $accent : DEFAULT_ACCENT);
        redirect('settings', ['msg' => 'saved']);
    }

    if ($action === 'colours' || $action === 'add_colour') {
        $used = array_column($colourRows, 'used', 'slug');
        $posted = [];
        foreach ((array) ($_POST['colours'] ?? []) as $slug => $c) {
            if (isset($used[$slug])) {
                $c = (array) $c;
                $posted[] = [
                    'slug' => (string) $slug,
                    'hex' => strtolower((string) ($c['hex'] ?? '')),
                    'used' => $used[$slug],
                    'remove' => !empty($c['remove']),
                ];
            }
        }
        $adding = $action === 'add_colour';
        $newHex = strtolower((string) ($_POST['new_hex'] ?? ''));

        foreach ($posted as $c) {
            if ($c['remove'] && $c['used']) {
                $errors[] = "A colour used by {$c['used']} class(es) can't be removed. Change those classes' colour first.";
            } elseif (!$c['remove'] && !valid_hex($c['hex'])) {
                $errors[] = 'Pick a colour for every row.';
            }
        }
        if ($adding && !valid_hex($newHex)) {
            $errors[] = 'Pick the colour to add.';
        }
        if (!$adding && !array_filter($posted, fn($c) => !$c['remove'])) {
            $errors[] = 'Keep at least one colour.';
        }
        $errors = array_values(array_unique($errors));

        if (!$errors) {
            $db = db();
            $db->beginTransaction();
            $update = $db->prepare('UPDATE colour SET hex = ? WHERE slug = ?');
            $delete = $db->prepare('DELETE FROM colour WHERE slug = ?');
            foreach ($posted as $c) {
                $c['remove'] ? $delete->execute([$c['slug']]) : $update->execute([$c['hex'], $c['slug']]);
            }
            if ($adding) {
                $db->prepare('INSERT INTO colour (slug, name, hex, sort) VALUES (?, ?, ?, (SELECT COALESCE(MAX(sort), 0) + 1 FROM colour))')
                   ->execute([colour_slug($newHex, array_keys($used)), $newHex, $newHex]);
            }
            $db->commit();
            redirect('settings', ['msg' => 'saved']);
        }
        $colourRows = $posted; // show what was chosen, with the errors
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

render('settings', [
    'title' => 'Settings',
    'theme' => setting('theme', 'light'),
    'accent' => setting('accent', DEFAULT_ACCENT),
    'colourRows' => $colourRows,
    'newHex' => $newHex,
    'errors' => $errors,
    'version' => current_version(),
    'result' => $result,
]);
