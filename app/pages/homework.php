<?php
// Homework for one class (?class=ID): a list of pieces set, and for one piece (&hw=ID)
// each student's record: done or not, an optional mark out of 10, and whether feedback was given.

const HOMEWORK_MARK_MAX = 10;

[$class, $classes] = pick_class('homework');

// Title and dates from the add / edit form, with any problems.
function homework_from_post(array &$errors): array
{
    $hw = [
        'title' => trim((string) ($_POST['title'] ?? '')),
        'set_date' => trim((string) ($_POST['set_date'] ?? '')),
        'due_date' => trim((string) ($_POST['due_date'] ?? '')),
    ];
    if ($hw['title'] === '') {
        $errors[] = 'Give the homework a title.';
    }
    if (!valid_date($hw['set_date'])) {
        $errors[] = 'Choose the date it was set.';
    }
    if ($hw['due_date'] !== '' && !valid_date($hw['due_date'])) {
        $errors[] = 'The due date isn\'t a valid date.';
    }
    return $hw;
}

$students = class_members($class['id']);

// The piece of homework being viewed (it must belong to this class).
$hw = null;
if (isset($_GET['hw'])) {
    $stmt = db()->prepare('SELECT * FROM homework WHERE id = ? AND class_id = ?');
    $stmt->execute([(int) $_GET['hw'], $class['id']]);
    $hw = $stmt->fetch() ?: null;
    if (!$hw) {
        redirect('homework', ['class' => $class['id']]);
    }
}

$errors = [];
$new = ['title' => '', 'set_date' => date('Y-m-d'), 'due_date' => ''];
$posted = null; // the results grid as typed, if it has to be shown again with an error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $new = homework_from_post($errors);
        if (!$errors) {
            db()->prepare('INSERT INTO homework (class_id, title, set_date, due_date) VALUES (?, ?, ?, ?)')
                ->execute([$class['id'], $new['title'], $new['set_date'], $new['due_date']]);
            redirect('homework', ['class' => $class['id'], 'hw' => db()->lastInsertId()]);
        }
    } elseif ($hw && $action === 'details') {
        $edited = homework_from_post($errors);
        $hw = $edited + $hw;
        if (!$errors) {
            db()->prepare('UPDATE homework SET title = ?, set_date = ?, due_date = ? WHERE id = ?')
                ->execute([$edited['title'], $edited['set_date'], $edited['due_date'], $hw['id']]);
            redirect('homework', ['class' => $class['id'], 'hw' => $hw['id'], 'msg' => 'saved']);
        }
    } elseif ($hw && $action === 'delete') {
        db()->prepare('DELETE FROM homework WHERE id = ?')->execute([$hw['id']]);
        redirect('homework', ['class' => $class['id'], 'msg' => 'deleted']);
    } elseif ($hw && $action === 'results') {
        // One row per student in the class. A mark counts as done, so it can't be left unticked by mistake.
        $rows = [];
        foreach ($students as $s) {
            $in = (array) ($_POST['r'][$s['id']] ?? []);
            $mark = trim((string) ($in['mark'] ?? ''));
            if ($mark !== '' && (!ctype_digit($mark) || (int) $mark > HOMEWORK_MARK_MAX)) {
                $errors[] = "{$s['first_name']} {$s['last_name']}: the mark must be a whole number from 0 to " . HOMEWORK_MARK_MAX . '.';
            }
            $rows[$s['id']] = [
                'done' => (int) (!empty($in['done']) || $mark !== ''),
                'mark' => $mark,
                'feedback_given' => (int) !empty($in['feedback_given']),
            ];
        }
        if ($errors) {
            $posted = $rows;
        } else {
            $save = db()->prepare(
                'INSERT INTO homework_result (homework_id, student_id, done, mark, feedback_given) VALUES (?, ?, ?, ?, ?)
                 ON CONFLICT (homework_id, student_id) DO UPDATE
                 SET done = excluded.done, mark = excluded.mark, feedback_given = excluded.feedback_given'
            );
            db()->beginTransaction();
            foreach ($rows as $studentId => $r) {
                $save->execute([$hw['id'], $studentId, $r['done'], $r['mark'] === '' ? null : (int) $r['mark'], $r['feedback_given']]);
            }
            db()->commit();
            redirect('homework', ['class' => $class['id'], 'hw' => $hw['id'], 'msg' => 'saved']);
        }
    }
}

if ($hw) {
    // Each student's saved record (or the grid as typed, after an error).
    $results = $posted;
    if ($results === null) {
        $stmt = db()->prepare('SELECT student_id, done, mark, feedback_given FROM homework_result WHERE homework_id = ?');
        $stmt->execute([$hw['id']]);
        $results = [];
        foreach ($stmt->fetchAll() as $r) {
            $results[$r['student_id']] = ['done' => $r['done'], 'mark' => (string) ($r['mark'] ?? ''), 'feedback_given' => $r['feedback_given']];
        }
    }
    render('homework', ['title' => $hw['title'] . ' · Homework', 'class' => $class, 'classes' => $classes,
        'hw' => $hw, 'students' => $students, 'results' => $results, 'errors' => $errors]);
} else {
    // Every piece set for this class, newest first, with counts for the students in the class now.
    $stmt = db()->prepare(
        'SELECT h.*,
                COUNT(r.student_id) FILTER (WHERE r.done = 1) AS done_count,
                COUNT(r.student_id) FILTER (WHERE r.feedback_given = 1) AS feedback_count,
                AVG(r.mark) AS average_mark
         FROM homework h
         LEFT JOIN homework_result r ON r.homework_id = h.id
              AND r.student_id IN (SELECT student_id FROM class_student WHERE class_id = h.class_id)
         WHERE h.class_id = ?
         GROUP BY h.id
         ORDER BY h.set_date DESC, h.id DESC'
    );
    $stmt->execute([$class['id']]);
    render('homework', ['title' => 'Homework · ' . $class['name'], 'class' => $class, 'classes' => $classes,
        'hw' => null, 'list' => $stmt->fetchAll(), 'studentCount' => count($students), 'new' => $new, 'errors' => $errors]);
}
