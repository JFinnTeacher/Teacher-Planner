<?php
// Notes for one class (?class=ID): a note per student that belongs to this class/subject
// (e.g. "needs extra time on practicals"). The student's general note (Students tab) is shown for context.

[$class, $classes] = pick_class('notes');

$stmt = db()->prepare(
    'SELECT s.id, s.first_name, s.last_name, s.note AS general_note, n.note, n.updated
     FROM student s
     JOIN class_student cs ON cs.student_id = s.id AND cs.class_id = ?
     LEFT JOIN class_note n ON n.student_id = s.id AND n.class_id = cs.class_id
     ORDER BY s.last_name COLLATE NOCASE, s.first_name COLLATE NOCASE'
);
$stmt->execute([$class['id']]);
$students = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();

    // Only notes that changed are saved, so each keeps the date it was last really edited.
    // An emptied note is removed.
    $save = db()->prepare(
        'INSERT INTO class_note (class_id, student_id, note, updated) VALUES (?, ?, ?, ?)
         ON CONFLICT (class_id, student_id) DO UPDATE SET note = excluded.note, updated = excluded.updated'
    );
    $clear = db()->prepare('DELETE FROM class_note WHERE class_id = ? AND student_id = ?');
    db()->beginTransaction();
    foreach (posted_rows($students) as $s) {
        if (!isset($_POST['note'][$s['id']])) {
            continue;
        }
        $note = trim(str_replace("\r\n", "\n", (string) $_POST['note'][$s['id']]));
        if ($note === (string) $s['note']) {
            continue;
        }
        $note === '' ? $clear->execute([$class['id'], $s['id']])
                     : $save->execute([$class['id'], $s['id'], $note, date('Y-m-d')]);
    }
    db()->commit();
    redirect('notes', ['class' => $class['id'], 'msg' => 'saved']);
}

render('notes', ['title' => 'Notes · ' . $class['name'], 'class' => $class, 'classes' => $classes, 'students' => $students]);
