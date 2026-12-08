<?php
// Setup → Classes: the list of classes (drag to reorder) and the form to add or edit one. Editing a class
// (?edit=ID) also shows its students: the one place students are added to a class (typed, picked from the
// list, or pasted / imported) or taken out of it.

require ROOT . '/app/students.php';
require ROOT . '/app/student_import.php';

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

// The students of the class being edited, and everyone not archived (the pool for Add existing and
// import matching).
$editing = $form['id'] ? (int) $form['id'] : null;
$students = $editing ? class_students($editing) : [];
$everyone = $editing ? all_students() : [];
$new = student_from_post([]);
$studentErrors = [];
$preview = null; // rows waiting to be imported
$studentActions = ['save_students', 'add_existing', 'preview', 'swap', 'import'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $editing && in_array($_POST['action'] ?? '', $studentActions, true)) {
    require_same_origin();
    $action = $_POST['action'];
    $db = db();

    // The class's student table: names and notes fixed in place, ticked students taken out of the class
    // (they stay in the central list), and a new student added from the blank row.
    if ($action === 'save_students') {
        $listed = array_column($students, null, 'id');
        $posted = [];
        foreach ((array) ($_POST['students'] ?? []) as $sid => $s) {
            if (isset($listed[(int) $sid])) {
                $posted[] = student_from_post($s) + ['id' => (int) $sid, 'classes' => $listed[(int) $sid]['classes'],
                                                     'remove' => !empty(((array) $s)['remove'])];
            }
        }
        $new = student_from_post($_POST['new'] ?? []);
        foreach ($posted as $s) {
            if (!$s['remove'] && $s['first_name'] === '') {
                $studentErrors[] = 'Every student needs a first name.';
                break;
            }
        }
        if (!$studentErrors) {
            $db->beginTransaction();
            $update = $db->prepare('UPDATE student SET first_name = ?, last_name = ?, note = ? WHERE id = ?');
            $leave = $db->prepare('DELETE FROM class_student WHERE student_id = ? AND class_id = ?');
            foreach ($posted as $s) {
                $s['remove'] ? $leave->execute([$s['id'], $editing])
                             : $update->execute([$s['first_name'], $s['last_name'], $s['note'], $s['id']]);
            }
            if ($new['first_name'] !== '') {
                add_new_student($editing, $new);
            }
            $db->commit();
            redirect('classes', ['edit' => $editing, 'msg' => 'saved']);
        }
        $students = $posted;
    }

    if ($action === 'add_existing') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        if (in_array($studentId, array_column($everyone, 'id'), true)) {
            add_to_class($editing, $studentId);
        }
        redirect('classes', ['edit' => $editing, 'msg' => 'saved']);
    }

    if ($action === 'preview') {
        $text = (string) ($_POST['list'] ?? '');
        $file = $_FILES['file'] ?? null;
        $hasFile = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) {
            $upload = read_uploaded_list($file);
            if (isset($upload['error'])) {
                $studentErrors[] = $upload['error'];
            } else {
                $text .= "\n" . $upload['text'];
            }
        }
        $rows = $studentErrors ? [] : parse_student_list($text);
        if (!$studentErrors && !$rows) {
            $lines = count(array_filter(preg_split('/\R/', $text), fn($l) => trim($l) !== ''));
            $studentErrors[] = match (true) {
                $lines === 0 && $hasFile => "“{$file['name']}” is empty.",
                $lines === 0 => 'Nothing to add: paste one student per line, or choose a CSV file.',
                default => "No names found in the $lines line" . ($lines === 1 ? '' : 's') . ' read'
                    . ($hasFile ? " from “{$file['name']}”" : '') . '. If there\'s a header row, check one column is '
                    . 'called First name, Surname or Name; without a header, the first column must be the first name.',
            };
        } elseif (!$studentErrors) {
            $preview = annotate_import_rows($rows, $students, $everyone);
        }
    }

    if ($action === 'swap' || $action === 'import') {
        $rows = [];
        foreach ((array) ($_POST['rows'] ?? []) as $r) {
            $r = (array) $r;
            $row = student_from_post($r) + ['include' => !empty($r['include'])];
            if ($action === 'import') {
                $row['match'] = (string) ($r['match'] ?? 'new');
            }
            $rows[] = $row;
        }

        if ($action === 'swap') {
            foreach ($rows as &$r) {
                [$r['first_name'], $r['last_name']] = [$r['last_name'], $r['first_name']];
            }
            unset($r);
            $preview = annotate_import_rows($rows, $students, $everyone);
        } else {
            $ids = array_column($everyone, 'id');
            $db->beginTransaction();
            foreach ($rows as $r) {
                if (!$r['include'] || $r['first_name'] === '') {
                    continue;
                }
                if ($r['match'] !== 'new' && in_array((int) $r['match'], $ids, true)) {
                    add_to_class($editing, (int) $r['match']);
                } else {
                    add_new_student($editing, $r);
                }
            }
            $db->commit();
            redirect('classes', ['edit' => $editing, 'msg' => 'imported']);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $id = (int) ($_POST['id'] ?? 0) ?: null;

    // A post bigger than PHP's post_max_size (e.g. a huge CSV) arrives with everything thrown away,
    // so it would otherwise do nothing at all.
    if (!isset($_POST['action']) && !isset($_POST['name']) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $studentErrors[] = sprintf('What you sent (%.1f MB) is bigger than the server accepts in one go (post_max_size is %s), '
            . 'so nothing was received. If it was a CSV file, check it\'s the right one.',
            $_SERVER['CONTENT_LENGTH'] / 1_000_000, ini_get('post_max_size'));
    } elseif (($_POST['action'] ?? '') === 'order') {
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
            $errors[] = 'This class has students. Remove them from it below first (they stay in your list).';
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
            // Stay on the class's edit screen (a new class goes straight to it, ready for its students).
            redirect('classes', ['edit' => $id ?? (int) db()->lastInsertId(), 'msg' => 'saved']);
        }
    }
}

// Students not in this class, for "Add an existing student".
$others = $editing ? array_values(array_diff_key(array_column($everyone, null, 'id'), array_column($students, null, 'id'))) : [];

$classes = db()->query(
    'SELECT c.*,
            (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = c.id) AS student_count
     FROM class c ' . class_order('c')
)->fetchAll();

$customOrder = (bool) array_filter($classes, fn($c) => $c['sort'] > 0);

render('classes', ['title' => $editing ? 'Edit ' . $form['name'] . ' · Classes' : 'Classes', 'classes' => $classes,
    'customOrder' => $customOrder, 'form' => $form, 'errors' => $errors, 'editing' => $editing,
    'students' => $students, 'others' => $others, 'new' => $new, 'studentErrors' => $studentErrors, 'preview' => $preview]);
