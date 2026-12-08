<?php
// Settings: appearance (light / dark, palette) and which class colours are offered.
// The version, About and App updates are on their own pages (menu → About).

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
}

render('settings', [
    'title' => 'Settings',
    'theme' => setting('theme', 'light'),
    'palette' => setting('palette', 'blue'),
    'colourUse' => $colourUse,
    'offered' => $offered,
    'errors' => $errors,
]);
