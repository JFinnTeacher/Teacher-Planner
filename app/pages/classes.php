<?php

const CLASS_FIELDS = ['name', 'subject', 'year_group', 'tt_code', 'colour'];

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

    if (($_POST['action'] ?? '') === 'order') {
        // The classes in the order they were dragged into: number them 1, 2, 3 …
        $ids = array_map('intval', (array) ($_POST['order'] ?? []));
        $save = db()->prepare('UPDATE class SET sort = ? WHERE id = ?');
        db()->beginTransaction();
        foreach (array_values($ids) as $i => $classId) {
            $save->execute([$i + 1, $classId]);
        }
        db()->commit();
        redirect('classes', ['msg' => 'saved']);
    } elseif (($_POST['action'] ?? '') === 'reset_order') {
        db()->exec('UPDATE class SET sort = 0');
        redirect('classes', ['msg' => 'saved']);
    } elseif (($_POST['action'] ?? '') === 'delete' && $id) {
        $hasStudents = db()->prepare('SELECT COUNT(*) FROM class_student WHERE class_id = ?');
        $hasStudents->execute([$id]);
        if ($hasStudents->fetchColumn() > 0) {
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
                // A new class goes at the end of a dragged order (or stays in school order if there's none).
                $cols = implode(', ', CLASS_FIELDS);
                db()->prepare("INSERT INTO class ($cols, sort) VALUES (?, ?, ?, ?, ?,
                               (SELECT CASE WHEN MAX(sort) > 0 THEN MAX(sort) + 1 ELSE 0 END FROM class))")->execute($values);
            }
            redirect('classes', ['msg' => 'saved']);
        }
    }
}

$classes = db()->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = c.id) AS student_count
     FROM class c ' . class_order('c')
)->fetchAll();

$customOrder = (bool) array_filter($classes, fn($c) => $c['sort'] > 0);

render('classes', ['title' => 'Classes', 'classes' => $classes, 'customOrder' => $customOrder,
    'form' => $form, 'errors' => $errors]);
