<?php

function period_from_post(array $p): array
{
    return [
        'name' => trim((string) ($p['name'] ?? '')),
        'start_time' => (string) ($p['start_time'] ?? ''),
        'end_time' => (string) ($p['end_time'] ?? ''),
        'is_break' => empty($p['is_break']) ? 0 : 1,
    ];
}

function period_errors(array $p): array
{
    $label = $p['name'] !== '' ? $p['name'] : 'New period';
    if ($p['name'] === '') {
        return ["$label: give it a name."];
    }
    if (!valid_time($p['start_time']) || !valid_time($p['end_time'])) {
        return ["$label: start and end must be times like 09:30."];
    }
    if ($p['start_time'] >= $p['end_time']) {
        return ["$label: it must end after it starts."];
    }
    return [];
}

$errors = [];
$periods = db()->query('SELECT * FROM period ORDER BY start_time')->fetchAll();
$new = period_from_post([]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();

    $posted = [];
    foreach ($_POST['periods'] ?? [] as $id => $p) {
        $posted[] = period_from_post($p) + ['id' => (int) $id, 'remove' => !empty($p['remove'])];
    }
    $new = period_from_post($_POST['new'] ?? []);
    $adding = $new['name'] !== '' || $new['start_time'] !== '' || $new['end_time'] !== '';

    foreach ($posted as $p) {
        if (!$p['remove']) {
            $errors = array_merge($errors, period_errors($p));
        }
    }
    if ($adding) {
        $errors = array_merge($errors, period_errors($new));
    }

    if (!$errors) {
        $db = db();
        $db->beginTransaction();
        $update = $db->prepare('UPDATE period SET name = ?, start_time = ?, end_time = ?, is_break = ? WHERE id = ?');
        $delete = $db->prepare('DELETE FROM period WHERE id = ?');
        foreach ($posted as $p) {
            if ($p['remove']) {
                $delete->execute([$p['id']]);
            } else {
                $update->execute([$p['name'], $p['start_time'], $p['end_time'], $p['is_break'], $p['id']]);
            }
        }
        if ($adding) {
            $db->prepare('INSERT INTO period (name, start_time, end_time, is_break) VALUES (?, ?, ?, ?)')
               ->execute([$new['name'], $new['start_time'], $new['end_time'], $new['is_break']]);
        }
        $db->commit();
        redirect('periods', ['msg' => 'saved']);
    }

    $periods = $posted; // show what was typed, with the errors
}

render('periods', ['title' => 'Periods', 'periods' => $periods, 'new' => $new, 'errors' => $errors]);
