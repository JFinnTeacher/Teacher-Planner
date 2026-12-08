<?php
// One student's record (?id=ID, optionally &from=CLASS ID): for every class they're in, their project and
// exam results, CBAs and the note for that class, plus their general note. Reached by clicking a name on a
// class's grids or a Students list; the class clicked from comes first. The notes can be edited here
// (autosave), and so can the student's name; they can also be archived, restored or deleted here.
// Marks and CBAs link to their own pages to change.

require ROOT . '/app/assessments.php';

$stmt = db()->prepare('SELECT * FROM student WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$student = $stmt->fetch();
if (!$student) {
    http_response_code(404);
    render('not-found', ['title' => 'Not found']);
    exit;
}
$id = (int) $student['id'];
$fromId = (int) ($_GET['from'] ?? 0);
$here = ['id' => $id] + ($fromId ? ['from' => $fromId] : []);

// The classes they're in, plus any they've left that still hold their marks, CBAs or a note
// (those are kept when a student leaves a class). The class clicked from goes first, then the classes
// they're in now, then ones they've left, each in the usual class order.
$stmt = db()->prepare(
    'SELECT c.id, c.name, c.subject, c.year_group, c.colour,
            EXISTS (SELECT 1 FROM class_student cs WHERE cs.class_id = c.id AND cs.student_id = :s) AS member
     FROM class c
     WHERE c.id IN (SELECT class_id FROM class_student WHERE student_id = :s
                    UNION SELECT class_id FROM cba_result WHERE student_id = :s
                    UNION SELECT class_id FROM class_note WHERE student_id = :s
                    UNION SELECT a.class_id FROM assessment a
                          JOIN assessment_element el ON el.assessment_id = a.id
                          JOIN assessment_mark m ON m.element_id = el.id WHERE m.student_id = :s) '
    . class_order('c')
);
$stmt->execute(['s' => $id]);
$classes = $stmt->fetchAll();
// usort is stable, so classes that tie keep the class order.
usort($classes, fn($a, $b) => [$b['id'] === $fromId, $b['member']] <=> [$a['id'] === $fromId, $a['member']]);

// Notes for this student, as class id => ['note' => …, 'updated' => …].
$stmt = db()->prepare('SELECT class_id, note, updated FROM class_note WHERE student_id = ?');
$stmt->execute([$id]);
$notes = array_column($stmt->fetchAll(), null, 'class_id');

$errors = [];
$details = ['first_name' => $student['first_name'], 'last_name' => $student['last_name']];
$inAClass = (bool) array_filter($classes, fn($c) => $c['member']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['details', 'archive', 'restore', 'delete'], true)) {
    require_same_origin();
    $action = $_POST['action'];
    if ($action === 'details') {
        $details = ['first_name' => trim((string) ($_POST['first_name'] ?? '')), 'last_name' => trim((string) ($_POST['last_name'] ?? ''))];
        if ($details['first_name'] === '') {
            $errors[] = 'A student needs a first name.';
        } else {
            db()->prepare('UPDATE student SET first_name = ?, last_name = ? WHERE id = ?')
                ->execute([$details['first_name'], $details['last_name'], $id]);
            redirect('student', $here + ['msg' => 'saved']);
        }
    } elseif ($action === 'archive') {
        // As on All students before: only someone in no class can be archived, so no class list
        // quietly loses a member.
        if ($inAClass) {
            $errors[] = 'Only a student in no class can be archived. Remove them from their classes first (Setup → Classes → Edit).';
        } else {
            db()->prepare('UPDATE student SET archived = 1 WHERE id = ?')->execute([$id]);
            redirect('student', $here + ['msg' => 'archived']);
        }
    } elseif ($action === 'restore') {
        db()->prepare('UPDATE student SET archived = 0 WHERE id = ?')->execute([$id]);
        redirect('student', $here + ['msg' => 'restored']);
    } else {
        // For good: their marks, homework, CBAs and notes go too (the results tables cascade).
        db()->prepare('DELETE FROM student WHERE id = ?')->execute([$id]);
        redirect('students', ['class' => 'all', 'msg' => 'deleted']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // The notes (autosave, or their Save buttons).
    require_same_origin();
    $clean = fn($text) => trim(str_replace("\r\n", "\n", (string) $text));

    db()->beginTransaction();
    if (isset($_POST['general'])) {
        db()->prepare('UPDATE student SET note = ? WHERE id = ?')->execute([$clean($_POST['general']), $id]);
    }
    // As on the Notes tab: only a changed note is saved, so each keeps the date it was really edited;
    // an emptied one is removed.
    $save = db()->prepare(
        'INSERT INTO class_note (class_id, student_id, note, updated) VALUES (?, ?, ?, ?)
         ON CONFLICT (class_id, student_id) DO UPDATE SET note = excluded.note, updated = excluded.updated'
    );
    $clear = db()->prepare('DELETE FROM class_note WHERE class_id = ? AND student_id = ?');
    foreach ($classes as $c) {
        if (!isset($_POST['note'][$c['id']])) {
            continue;
        }
        $note = $clean($_POST['note'][$c['id']]);
        if ($note === (string) ($notes[$c['id']]['note'] ?? '')) {
            continue;
        }
        $note === '' ? $clear->execute([$c['id'], $id]) : $save->execute([$c['id'], $id, $note, date('Y-m-d')]);
    }
    db()->commit();
    redirect('student', $here + ['msg' => 'saved']);
}

// CBAs: class id => [cba number => descriptor key].
$stmt = db()->prepare('SELECT class_id, cba, descriptor FROM cba_result WHERE student_id = ?');
$stmt->execute([$id]);
$cbas = [];
foreach ($stmt->fetchAll() as $r) {
    $cbas[$r['class_id']][$r['cba']] = $r['descriptor'];
}

// Projects and exams for each class, newest first, with this student's marks and result, and the
// class average (students in the class now, as on the class's own list).
$assessments = [];
$assessmentStmt = db()->prepare('SELECT * FROM assessment WHERE class_id = ? ORDER BY date DESC, id DESC');
foreach ($classes as $c) {
    $assessments[$c['id']] = ['project' => [], 'exam' => []];
    $members = array_column(class_members($c['id']), 'id');
    $assessmentStmt->execute([$c['id']]);
    foreach ($assessmentStmt->fetchAll() as $a) {
        $els = assessment_elements($a['id']);
        $marks = element_marks(array_keys($els));
        $percents = [];
        foreach ($members as $m) {
            $r = student_result($els, $marks[$m] ?? []);
            if ($r !== null && $r['percent'] !== null) {
                $percents[] = $r['percent'];
            }
        }
        $assessments[$c['id']][$a['kind']][] = $a + [
            'elements' => $els,
            'marks' => $marks[$id] ?? [],
            'result' => student_result($els, $marks[$id] ?? []),
            'feedback' => $a['kind'] === 'project' && isset(feedback_given($a['id'])[$id]),
            'average' => $percents ? array_sum($percents) / count($percents) : null,
        ];
    }
}

render('student', [
    'title' => trim($student['first_name'] . ' ' . $student['last_name']),
    'student' => $student,
    'classes' => $classes,
    'notes' => $notes,
    'cbas' => $cbas,
    'assessments' => $assessments,
    'details' => $details,
    'inAClass' => $inAClass,
    'errors' => $errors,
]);
