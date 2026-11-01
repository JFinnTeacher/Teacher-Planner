<?php
// Students: one central list. ?class=ID shows a class's members; ?class=all shows everyone,
// filtered by ?show= (see STUDENT_VIEWS).

require ROOT . '/app/student_import.php';

const ORDER_BY_NAME = 'ORDER BY s.last_name COLLATE NOCASE, s.first_name COLLATE NOCASE';

// The filters on All students, with the SQL that picks who's in each.
const STUDENT_VIEWS = [
    'current' => ['label' => 'Current', 'where' => 's.archived = 0'],
    'unassigned' => ['label' => 'Not in any class',
                     'where' => 's.archived = 0 AND NOT EXISTS (SELECT 1 FROM class_student x WHERE x.student_id = s.id)'],
    'archived' => ['label' => 'Archived', 'where' => 's.archived = 1'],
];

// Students in one of the STUDENT_VIEWS, with the names of the classes they're in.
function all_students(string $view = 'current'): array
{
    return db()->query(
        "SELECT s.*, COALESCE((SELECT GROUP_CONCAT(c.name, ', ') FROM class_student cs
                                JOIN class c ON c.id = cs.class_id WHERE cs.student_id = s.id), '') AS classes
         FROM student s WHERE " . STUDENT_VIEWS[$view]['where'] . ' ' . ORDER_BY_NAME
    )->fetchAll();
}

// How many students each of the STUDENT_VIEWS holds.
function student_view_counts(): array
{
    $counts = [];
    foreach (STUDENT_VIEWS as $view => $v) {
        $counts[$view] = (int) db()->query("SELECT COUNT(*) FROM student s WHERE {$v['where']}")->fetchColumn();
    }
    return $counts;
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

$classes = db()->query('SELECT id, name, colour FROM class WHERE is_temporary = 0 ' . class_order())->fetchAll();
$showAll = ($_GET['class'] ?? '') === 'all';
$class = null;
if (!$showAll) {
    $classId = (int) ($_GET['class'] ?? 0);
    $class = current(array_filter($classes, fn($c) => $c['id'] === $classId)) ?: null;
    if (!$class) {
        redirect('students', ['class' => $classes ? $classes[0]['id'] : 'all']);
    }
}
$show = isset(STUDENT_VIEWS[$_GET['show'] ?? '']) ? $_GET['show'] : 'current';
$here = $showAll ? ['class' => 'all'] + ($show !== 'current' ? ['show' => $show] : []) : ['class' => $class['id']];

// Everyone not archived: the pool for Add existing and import matching.
$everyone = all_students();
$students = $showAll ? ($show === 'current' ? $everyone : all_students($show)) : class_students($class['id']);
$new = student_from_post([]);
$errors = [];
$preview = null; // rows waiting to be imported

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';
    $db = db();

    // A post bigger than PHP's post_max_size arrives with everything thrown away, so it would
    // otherwise do nothing at all.
    if ($action === '' && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = sprintf('What you sent (%.1f MB) is bigger than the server accepts in one go (post_max_size is %s), '
            . 'so nothing was received. If it was a CSV file, check it\'s the right one.',
            $_SERVER['CONTENT_LENGTH'] / 1_000_000, ini_get('post_max_size'));
    }

    // The student table's form. On a class page, ticked students leave the class when saved.
    // On All students, the button says what happens to the ticked ones; edits are saved either way.
    $tickActions = $showAll ? ['save', 'archive', 'restore', 'delete'] : ['save'];
    if (in_array($action, $tickActions, true)) {
        $listed = array_column($students, null, 'id');
        $posted = [];
        foreach ((array) ($_POST['students'] ?? []) as $id => $s) {
            if (isset($listed[(int) $id])) {
                $posted[] = student_from_post($s) + ['id' => (int) $id, 'classes' => $listed[(int) $id]['classes'],
                                                     'remove' => !empty(((array) $s)['remove'])];
            }
        }
        $ticked = array_filter($posted, fn($s) => $s['remove']);
        $new = student_from_post($_POST['new'] ?? []);

        $removing = !$showAll || $action === 'delete'; // ticked rows are going, so their names needn't be valid
        foreach ($posted as $s) {
            if (!($removing && $s['remove']) && $s['first_name'] === '') {
                $errors[] = 'Every student needs a first name.';
                break;
            }
        }
        if ($action !== 'save' && !$ticked) {
            $errors[] = 'Tick the students first.';
        }
        if ($action === 'archive') {
            $inClass = array_filter($ticked, fn($s) => $s['classes'] !== '');
            if ($inClass) {
                $errors[] = 'Only students in no class can be archived. Remove these from their classes first: '
                    . implode('; ', array_map(fn($s) => trim("{$s['first_name']} {$s['last_name']}") . " ({$s['classes']})", $inClass)) . '.';
            }
        }

        if (!$errors) {
            $db->beginTransaction();
            $update = $db->prepare('UPDATE student SET first_name = ?, last_name = ?, note = ? WHERE id = ?');
            foreach ($posted as $s) {
                if (!($removing && $s['remove'])) {
                    $update->execute([$s['first_name'], $s['last_name'], $s['note'], $s['id']]);
                }
            }
            $apply = match ($action) {
                'delete' => $db->prepare('DELETE FROM student WHERE id = ?'),                 // for good
                'archive' => $db->prepare('UPDATE student SET archived = 1 WHERE id = ?'),
                'restore' => $db->prepare('UPDATE student SET archived = 0 WHERE id = ?'),
                default => $showAll ? null                                                    // Save on All: edits only
                    : $db->prepare('DELETE FROM class_student WHERE student_id = ? AND class_id = ' . (int) $class['id']), // leave this class
            };
            foreach ($apply ? $ticked : [] as $s) {
                $apply->execute([$s['id']]);
            }
            if (!$showAll && $new['first_name'] !== '') {
                add_new_student($class['id'], $new);
            }
            $db->commit();
            $msg = ['delete' => 'deleted', 'archive' => 'archived', 'restore' => 'restored'][$action] ?? 'saved';
            redirect('students', $here + ['msg' => $msg]);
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
        $hasFile = $file && $file['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) {
            $upload = read_uploaded_list($file);
            if (isset($upload['error'])) {
                $errors[] = $upload['error'];
            } else {
                $text .= "\n" . $upload['text'];
            }
        }
        $rows = $errors ? [] : parse_student_list($text);
        if (!$errors && !$rows) {
            $lines = count(array_filter(preg_split('/\R/', $text), fn($l) => trim($l) !== ''));
            $errors[] = match (true) {
                $lines === 0 && $hasFile => "“{$file['name']}” is empty.",
                $lines === 0 => 'Nothing to add: paste one student per line, or choose a CSV file.',
                default => "No names found in the $lines line" . ($lines === 1 ? '' : 's') . ' read'
                    . ($hasFile ? " from “{$file['name']}”" : '') . '. If there\'s a header row, check one column is '
                    . 'called First name, Surname or Name; without a header, the first column must be the first name.',
            };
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
    'show' => $show,
    'viewCounts' => $showAll ? student_view_counts() : [],
    'students' => $students,
    'others' => $others,
    'new' => $new,
    'errors' => $errors,
    'preview' => $preview,
]);
