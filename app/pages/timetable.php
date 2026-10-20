<?php

$periods = db()->query('SELECT * FROM period ORDER BY start_time')->fetchAll();
$classes = db()->query(
    'SELECT * FROM class WHERE is_temporary = 0 AND archived = 0 ORDER BY year_group, name'
)->fetchAll();
$classIds = array_column($classes, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $teachingPeriods = array_column(array_filter($periods, fn($p) => !$p['is_break']), 'id');

    $db = db();
    $db->beginTransaction();
    $db->exec('DELETE FROM timetable_slot');
    $insert = $db->prepare('INSERT INTO timetable_slot (weekday, period_id, class_id) VALUES (?, ?, ?)');
    foreach ($_POST['slot'] ?? [] as $weekday => $row) {
        foreach ((array) $row as $periodId => $classId) {
            if (isset(WEEKDAYS[$weekday]) && in_array((int) $periodId, $teachingPeriods, true)
                && in_array((int) $classId, $classIds, true)) {
                $insert->execute([(int) $weekday, (int) $periodId, (int) $classId]);
            }
        }
    }
    $db->commit();
    redirect('timetable', ['msg' => 'saved']);
}

// $slots[weekday][period_id] = class_id
$slots = [];
foreach (db()->query('SELECT * FROM timetable_slot') as $s) {
    $slots[$s['weekday']][$s['period_id']] = $s['class_id'];
}

render('timetable', ['title' => 'Timetable', 'periods' => $periods, 'classes' => $classes, 'slots' => $slots]);
