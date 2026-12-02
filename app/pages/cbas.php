<?php
// CBAs for one Junior Cycle class (?class=ID): each student's CBA 1 and CBA 2 outcome as a JC descriptor.
// Only 1st, 2nd and 3rd Year classes have this page (CBA_YEARS); others go to the first class that does.

[$class, $classes] = pick_class('cbas', 'has_cbas');

$students = class_members($class['id']);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();

    // Blank = not recorded, so any saved outcome is removed.
    $save = db()->prepare(
        'INSERT INTO cba_result (class_id, student_id, cba, descriptor) VALUES (?, ?, ?, ?)
         ON CONFLICT (class_id, student_id, cba) DO UPDATE SET descriptor = excluded.descriptor'
    );
    $clear = db()->prepare('DELETE FROM cba_result WHERE class_id = ? AND student_id = ? AND cba = ?');
    db()->beginTransaction();
    foreach (posted_rows($students) as $s) {
        foreach ([1, 2] as $cba) {
            $descriptor = (string) ($_POST['r'][$s['id']][$cba] ?? '');
            if (isset(CBA_DESCRIPTORS[$descriptor])) {
                $save->execute([$class['id'], $s['id'], $cba, $descriptor]);
            } else {
                $clear->execute([$class['id'], $s['id'], $cba]);
            }
        }
    }
    db()->commit();
    redirect('cbas', ['class' => $class['id'], 'msg' => 'saved']);
}

// Saved outcomes: student id => [cba number => descriptor key].
$stmt = db()->prepare('SELECT student_id, cba, descriptor FROM cba_result WHERE class_id = ?');
$stmt->execute([$class['id']]);
$results = [];
foreach ($stmt->fetchAll() as $r) {
    $results[$r['student_id']][$r['cba']] = $r['descriptor'];
}

render('cbas', ['title' => 'CBAs · ' . $class['name'], 'class' => $class, 'classes' => $classes,
    'students' => $students, 'results' => $results, 'errors' => $errors]);
