<?php

const CLASS_FIELDS = ['name', 'subject', 'year_group', 'room', 'tt_code', 'colour'];

$errors = [];
$blank = ['id' => null, 'colour' => array_key_first(colours())] + array_fill_keys(CLASS_FIELDS, '');

// The class being edited (?edit=ID), or a blank one for "Add a class".
$form = $blank;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM class WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $form = $stmt->fetch() ?: $blank;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $id = (int) ($_POST['id'] ?? 0) ?: null;

    if (($_POST['action'] ?? '') === 'delete' && $id) {
        $inTimetable = db()->prepare('SELECT COUNT(*) FROM timetable_slot WHERE class_id = ?');
        $inTimetable->execute([$id]);
        $hasStudents = db()->prepare('SELECT COUNT(*) FROM class_student WHERE class_id = ?');
        $hasStudents->execute([$id]);
        if ($inTimetable->fetchColumn() > 0) {
            $errors[] = 'This class is in the timetable. Remove it from the timetable first.';
        } elseif ($hasStudents->fetchColumn() > 0) {
            $errors[] = 'This class has students. Remove them from it on the Students page first (they stay in your list).';
        } else {
            db()->prepare('DELETE FROM class WHERE id = ?')->execute([$id]);
            redirect('classes', ['msg' => 'deleted']);
        }
    } else {
        foreach (CLASS_FIELDS as $field) {
            $form[$field] = trim((string) ($_POST[$field] ?? ''));
        }
        $form['id'] = $id;
        if ($form['name'] === '') {
            $errors[] = 'Give the class a name.';
        }
        // A year group from before the drop-down existed is kept until it's changed.
        $stmt = db()->prepare('SELECT year_group FROM class WHERE id = ?');
        $stmt->execute([$id]);
        $stored = (string) $stmt->fetchColumn();
        if (!in_array($form['year_group'], YEAR_GROUPS, true) && $form['year_group'] !== $stored) {
            $form['year_group'] = '';
        }
        if (!isset(colours()[$form['colour']])) {
            $form['colour'] = array_key_first(colours());
        }

        if (!$errors) {
            $values = array_map(fn($f) => $form[$f], CLASS_FIELDS);
            if ($id) {
                $set = implode(', ', array_map(fn($f) => "$f = ?", CLASS_FIELDS));
                db()->prepare("UPDATE class SET $set WHERE id = ?")->execute([...$values, $id]);
            } else {
                $cols = implode(', ', CLASS_FIELDS);
                db()->prepare("INSERT INTO class ($cols) VALUES (?, ?, ?, ?, ?, ?)")->execute($values);
            }
            redirect('classes', ['msg' => 'saved']);
        }
    }
}

$classes = db()->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM timetable_slot s WHERE s.class_id = c.id) AS lessons_per_week,
            (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = c.id) AS student_count
     FROM class c WHERE is_temporary = 0 ' . class_order('c')
)->fetchAll();

render('classes', ['title' => 'Classes', 'classes' => $classes, 'form' => $form, 'errors' => $errors]);
