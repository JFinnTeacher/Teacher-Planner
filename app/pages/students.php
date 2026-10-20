<?php
// Students: one central list. ?class=ID shows a class's members; ?class=all shows everyone.

require ROOT . '/app/student_import.php';

const ORDER_BY_NAME = 'ORDER BY s.last_name COLLATE NOCASE, s.first_name COLLATE NOCASE';

// Everyone, with the names of the classes they're in.
function all_students(): array
{
    return db()->query(
        "SELECT s.*, COALESCE((SELECT GROUP_CONCAT(c.name, ', ') FROM class_student cs
                                JOIN class c ON c.id = cs.class_id WHERE cs.student_id = s.id), '') AS classes
         FROM student s " . ORDER_BY_NAME
    )->fetchAll();
}

// A class's members, with the names of any other classes they're in.
function class_students(int $classId): array
{
    $stmt = db()->prepare(
        "SELECT s.*, COALESCE((SELECT GROUP_CONCAT(c.name, ', ') FROM class_student cs2
                                JOIN class c ON c.id = cs2.class_id
                                WHERE cs2.student_id = s.id AND cs2.class_id != :class), '') AS classes
         FROM student s JOIN class_student cs ON cs.student_id = s.id AND cs.class_id = :class " . ORDER_BY_NAME
    );
    $stmt->execute(['class' => $classId]);
    return $stmt->fetchAll();
}

function student_from_post(mixed $s): array
{
    $s = (array) $s;
    return [
        'first_name' => trim((string) ($s['first_name'] ?? '')),
        'last_name' => trim((string) ($s['last_name'] ?? '')),
        'note' => trim((string) ($s['note'] ?? '')),
    ];
}

function add_new_student(int $classId, array $s): void
{
    db()->prepare('INSERT INTO student (first_name, last_name, note) VALUES (?, ?, ?)')
        ->execute([$s['first_name'], $s['last_name'], $s['note']]);
    add_to_class($classId, (int) db()->lastInsertId());
}

function add_to_class(int $classId, int $studentId): void
{
    db()->prepare('INSERT OR IGNORE INTO class_student (class_id, student_id) VALUES (?, ?)')->execute([$classId, $studentId]);
}

$classes = db()->query('SELECT id, name, colour FROM class WHERE is_temporary = 0 ORDER BY year_group, name')->fetchAll();
$showAll = ($_GET['class'] ?? '') === 'all';
$class = null;
if (!$showAll) {
    $classId = (int) ($_GET['class'] ?? 0);
    $class = current(array_filter($classes, fn($c) => $c['id'] === $classId)) ?: null;
    if (!$class) {
        redirect('students', ['class' => $classes ? $classes[0]['id'] : 'all']);
    }
}
$here = ['class' => $showAll ? 'all' : $class['id']];

$everyone = all_students();
$students = $showAll ? $everyone : class_students($class['id']);
$new = student_from_post([]);
$errors = [];
$preview = null; // rows waiting to be imported

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';
    $db = db();

    if ($action === 'save') {
        $listed = array_column($students, 'classes', 'id');
        $posted = [];
        foreach ((array) ($_POST['students'] ?? []) as $id => $s) {
            if (array_key_exists((int) $id, $listed)) {
                $posted[] = student_from_post($s) + ['id' => (int) $id, 'classes' => $listed[(int) $id],
                                                     'remove' => !empty(((array) $s)['remove'])];
            }
        }
        $new = student_from_post($_POST['new'] ?? []);
        foreach ($posted as $s) {
            if (!$s['remove'] && $s['first_name'] === '') {
                $errors[] = 'Every student needs a first name.';
                break;
            }
        }
        if (!$errors) {
            $db->beginTransaction();
            $update = $db->prepare('UPDATE student SET first_name = ?, last_name = ?, note = ? WHERE id = ?');
            $remove = $showAll
                ? $db->prepare('DELETE FROM student WHERE id = ?')                                  // delete for good
                : $db->prepare('DELETE FROM class_student WHERE student_id = ? AND class_id = ' . (int) $class['id']); // leave this class
            foreach ($posted as $s) {
                $s['remove'] ? $remove->execute([$s['id']]) : $update->execute([$s['first_name'], $s['last_name'], $s['note'], $s['id']]);
            }
            if (!$showAll && $new['first_name'] !== '') {
                add_new_student($class['id'], $new);
            }
            $db->commit();
            redirect('students', $here + ['msg' => 'saved']);
        }
        $students = $posted;
    }

    if ($action === 'add_existing' && !$showAll) {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        if (in_array($studentId, array_column($everyone, 'id'), true)) {
            add_to_class($class['id'], $studentId);
        }
        redirect('students', $here + ['msg' => 'saved']);
    }

    if ($action === 'preview' && !$showAll) {
        $text = (string) ($_POST['list'] ?? '');
        $file = $_FILES['file'] ?? null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            if ($file['size'] > 1_000_000) {
                $errors[] = 'That file is too big for a class list (over 1 MB).';
            } else {
                $text .= "\n" . file_get_contents($file['tmp_name']);
            }
        }
        $rows = parse_student_list($text);
        if (!$errors && !$rows) {
            $errors[] = 'No names found. Paste one student per line, or choose a CSV file.';
        } elseif (!$errors) {
            $preview = annotate_import_rows($rows, $students, $everyone);
        }
    }

    if (($action === 'swap' || $action === 'import') && !$showAll) {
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
                    add_to_class($class['id'], (int) $r['match']);
                } else {
                    add_new_student($class['id'], $r);
                }
            }
            $db->commit();
            redirect('students', $here + ['msg' => 'imported']);
        }
    }
}

// Students not in this class, for "Add existing student".
$others = $showAll ? [] : array_values(array_diff_key(
    array_column($everyone, null, 'id'),
    array_column($students, null, 'id')
));

render('students', [
    'title' => 'Students · ' . ($showAll ? 'All' : $class['name']),
    'classes' => $classes,
    'class' => $class,
    'showAll' => $showAll,
    'students' => $students,
    'others' => $others,
    'new' => $new,
    'errors' => $errors,
    'preview' => $preview,
]);
