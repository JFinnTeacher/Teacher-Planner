<?php

require ROOT . '/app/deploy.php';

// A short id for a new colour, from its name ("Sea Green" → "sea-green"), unique among $taken.
function colour_slug(string $name, array $taken): string
{
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'colour';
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
$newColour = ['name' => '', 'hex' => '#dddddd'];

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

    if ($action === 'colours') {
        $used = array_column($colourRows, 'used', 'slug');
        $posted = [];
        foreach ((array) ($_POST['colours'] ?? []) as $slug => $c) {
            if (isset($used[$slug])) {
                $c = (array) $c;
                $posted[] = [
                    'slug' => (string) $slug,
                    'name' => trim((string) ($c['name'] ?? '')),
                    'hex' => strtolower((string) ($c['hex'] ?? '')),
                    'used' => $used[$slug],
                    'remove' => !empty($c['remove']),
                ];
            }
        }
        $new = (array) ($_POST['new'] ?? []);
        $newColour = ['name' => trim((string) ($new['name'] ?? '')), 'hex' => strtolower((string) ($new['hex'] ?? ''))];
        $adding = $newColour['name'] !== '';

        foreach ($posted as $c) {
            if ($c['remove'] && $c['used']) {
                $errors[] = "{$c['name']} is used by {$c['used']} class(es), so it can't be removed.";
            } elseif (!$c['remove'] && $c['name'] === '') {
                $errors[] = 'Every colour needs a name.';
            } elseif (!$c['remove'] && !valid_hex($c['hex'])) {
                $errors[] = "{$c['name']}: pick a colour.";
            }
        }
        if ($adding && !valid_hex($newColour['hex'])) {
            $errors[] = "{$newColour['name']}: pick a colour.";
        }
        if (!$adding && !array_filter($posted, fn($c) => !$c['remove'])) {
            $errors[] = 'Keep at least one colour.';
        }
        $errors = array_values(array_unique($errors));

        if (!$errors) {
            $db = db();
            $db->beginTransaction();
            $update = $db->prepare('UPDATE colour SET name = ?, hex = ? WHERE slug = ?');
            $delete = $db->prepare('DELETE FROM colour WHERE slug = ?');
            foreach ($posted as $c) {
                $c['remove'] ? $delete->execute([$c['slug']]) : $update->execute([$c['name'], $c['hex'], $c['slug']]);
            }
            if ($adding) {
                $db->prepare('INSERT INTO colour (slug, name, hex, sort) VALUES (?, ?, ?, (SELECT COALESCE(MAX(sort), 0) + 1 FROM colour))')
                   ->execute([colour_slug($newColour['name'], array_keys($used)), $newColour['name'], $newColour['hex']]);
            }
            $db->commit();
            redirect('settings', ['msg' => 'saved']);
        }
        $colourRows = $posted; // show what was typed, with the errors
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
    'newColour' => $newColour,
    'errors' => $errors,
    'version' => current_version(),
    'result' => $result,
]);
