<?php
// Projects and exams for one class (pages/projects.php and pages/exams.php set ASSESSMENT_KIND first).
// Both are an assessment made of one or more elements (e.g. Practical and Written), each marked out of
// its own total. A student's total and percentage are worked out when shown, never stored, and only
// once every element has a mark or is marked absent: a blank means "not entered yet", not 0.
// Absent elements are left out of that student's total and percentage (decided 2026-12-02).

const ABSENT = 'A'; // what's typed in a mark box, and shown, for absent

// 'A', 'abs' or 'absent' (any case) typed in a mark box.
function is_absent_text(string $text): bool
{
    return in_array(strtolower(trim($text)), ['a', 'abs', 'absent'], true);
}

const ASSESSMENT_KINDS = [
    // feedback: show a "Feedback given" tick per student (projects only, for now).
    'project' => ['page' => 'projects', 'heading' => 'Projects', 'one' => 'project', 'blank_rows' => 1, 'example' => 'e.g. Bridge project', 'feedback' => true],
    'exam'    => ['page' => 'exams',    'heading' => 'Exams',    'one' => 'exam',    'blank_rows' => 2, 'example' => 'e.g. Christmas exam', 'feedback' => false],
];

// A number as typed: '12', '12.5' or '12,5'. Null if it isn't one.
function parse_number(string $text): ?float
{
    $text = str_replace(',', '.', trim($text));
    return is_numeric($text) ? (float) $text : null;
}

// 12.0 as '12', 12.5 as '12.5'.
function fmt_number(float $n): string
{
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}

function percent(float $mark, float $outOf): string
{
    return round($mark / $outOf * 100) . '%';
}

// An assessment's elements, in order, as [id => element].
function assessment_elements(int $assessmentId): array
{
    $stmt = db()->prepare('SELECT * FROM assessment_element WHERE assessment_id = ? ORDER BY sort, id');
    $stmt->execute([$assessmentId]);
    return array_column($stmt->fetchAll(), null, 'id');
}

// Saved marks for some elements, as [student_id][element_id] => mark (a float), or ABSENT.
function element_marks(array $elementIds): array
{
    if (!$elementIds) {
        return [];
    }
    $in = implode(',', array_map('intval', $elementIds));
    $marks = [];
    foreach (db()->query("SELECT * FROM assessment_mark WHERE element_id IN ($in)") as $m) {
        $marks[$m['student_id']][$m['element_id']] = $m['absent'] ? ABSENT : (float) $m['mark'];
    }
    return $marks;
}

// Students who have been given feedback on an assessment, as [student_id => true].
function feedback_given(int $assessmentId): array
{
    $stmt = db()->prepare('SELECT student_id FROM assessment_feedback WHERE assessment_id = ?');
    $stmt->execute([$assessmentId]);
    return array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);
}

// A student's result once every element has a mark or is absent (null until then):
// total and out_of cover only the elements they sat; percent is null if they were absent for all.
function student_result(array $elements, array $studentMarks): ?array
{
    $total = 0.0;
    $outOf = 0.0;
    $absent = 0;
    foreach ($elements as $id => $el) {
        if (!isset($studentMarks[$id])) {
            return null;
        }
        if ($studentMarks[$id] === ABSENT) {
            $absent++;
        } else {
            $total += $studentMarks[$id];
            $outOf += (float) $el['out_of'];
        }
    }
    return ['total' => $total, 'out_of' => $outOf, 'absent' => $absent,
            'percent' => $outOf > 0 ? $total / $outOf * 100 : null];
}

// Title, date and elements from the setup form, with any problems. Elements already saved come in as
// el[id][name|out_of|remove], new rows as new[i][name|out_of]. Values stay as typed so the form can be
// shown again; 'value' is the number for out_of.
function assessment_from_post(array $saved, array &$errors): array
{
    $a = [
        'title' => trim((string) ($_POST['title'] ?? '')),
        'date' => trim((string) ($_POST['date'] ?? '')),
        'elements' => [],
        'removed' => [],
    ];
    if ($a['title'] === '') {
        $errors[] = 'Give it a title.';
    }
    if ($a['date'] !== '' && !valid_date($a['date'])) {
        $errors[] = 'The date isn\'t a valid date.';
    }
    foreach ($saved as $el) {
        $in = (array) ($_POST['el'][$el['id']] ?? []);
        $row = ['id' => $el['id'], 'name' => trim((string) ($in['name'] ?? '')), 'out_of' => trim((string) ($in['out_of'] ?? ''))];
        if (!empty($in['remove'])) {
            $a['removed'][] = $row;
        } else {
            $a['elements'][] = $row;
        }
    }
    foreach ((array) ($_POST['new'] ?? []) as $in) {
        $in = (array) $in;
        $row = ['id' => null, 'name' => trim((string) ($in['name'] ?? '')), 'out_of' => trim((string) ($in['out_of'] ?? ''))];
        if ($row['name'] !== '' || $row['out_of'] !== '') {
            $a['elements'][] = $row;
        }
    }
    if (!$a['elements']) {
        $errors[] = 'Add at least one element and what it\'s marked out of (e.g. Written, out of 100).';
    }
    $count = count($a['elements']);
    foreach ($a['elements'] as $i => &$el) {
        if ($el['name'] === '') {
            $el['name'] = $count === 1 ? 'Mark' : 'Part ' . ($i + 1);
        }
        $el['value'] = parse_number($el['out_of']);
        if ($el['value'] === null || $el['value'] <= 0) {
            $errors[] = "{$el['name']}: enter what it's marked out of (a number above 0).";
        } elseif ($el['id']) {
            // Lowering a total below marks already given would make percentages over 100%.
            $over = db()->prepare('SELECT MAX(mark) FROM assessment_mark WHERE element_id = ?');
            $over->execute([$el['id']]);
            $highest = $over->fetchColumn();
            if ($highest !== null && (float) $highest > $el['value']) {
                $errors[] = "{$el['name']}: a student already has " . fmt_number((float) $highest) . ', so it can\'t be out of less than that.';
            }
        }
    }
    unset($el);
    return $a;
}

// Saves a new or edited assessment and its elements. Removing an element deletes its marks.
function save_assessment(?int $id, int $classId, string $kind, array $a): int
{
    $pdo = db();
    $pdo->beginTransaction();
    if ($id) {
        $pdo->prepare('UPDATE assessment SET title = ?, date = ? WHERE id = ?')->execute([$a['title'], $a['date'], $id]);
    } else {
        $pdo->prepare('INSERT INTO assessment (class_id, kind, title, date) VALUES (?, ?, ?, ?)')
            ->execute([$classId, $kind, $a['title'], $a['date']]);
        $id = (int) $pdo->lastInsertId();
    }
    foreach ($a['removed'] as $el) {
        $pdo->prepare('DELETE FROM assessment_element WHERE id = ? AND assessment_id = ?')->execute([$el['id'], $id]);
    }
    foreach ($a['elements'] as $sort => $el) {
        if ($el['id']) {
            $pdo->prepare('UPDATE assessment_element SET name = ?, out_of = ?, sort = ? WHERE id = ? AND assessment_id = ?')
                ->execute([$el['name'], $el['value'], $sort, $el['id'], $id]);
        } else {
            $pdo->prepare('INSERT INTO assessment_element (assessment_id, name, out_of, sort) VALUES (?, ?, ?, ?)')
                ->execute([$id, $el['name'], $el['value'], $sort]);
        }
    }
    $pdo->commit();
    return $id;
}

// ---- The page ----

// The student page loads this file only for the functions above, so it stops here.
if (!defined('ASSESSMENT_KIND')) {
    return;
}

$kind = ASSESSMENT_KINDS[ASSESSMENT_KIND];
$page = $kind['page'];
[$class, $classes] = pick_class($page);
$students = class_members($class['id']);

// The assessment being viewed (&a=ID), which must belong to this class and kind.
$assessment = null;
$elements = [];
if (isset($_GET['a'])) {
    $stmt = db()->prepare('SELECT * FROM assessment WHERE id = ? AND class_id = ? AND kind = ?');
    $stmt->execute([(int) $_GET['a'], $class['id'], ASSESSMENT_KIND]);
    $assessment = $stmt->fetch() ?: null;
    if (!$assessment) {
        redirect($page, ['class' => $class['id']]);
    }
    $elements = assessment_elements($assessment['id']);
}

$errors = [];
$markErrors = [];
$typedMarks = null; // the marks grid as typed, if it has to be shown again with an error
$typedFeedback = null; // likewise the feedback ticks, as [student_id => true]
$blankRows = fn(int $n) => array_fill(0, $n, ['id' => null, 'name' => '', 'out_of' => '']);
$form = ['title' => '', 'date' => date('Y-m-d'), 'elements' => $blankRows($kind['blank_rows'])];
if ($assessment) {
    $form = ['title' => $assessment['title'], 'date' => $assessment['date'], 'elements' => array_map(
        fn($el) => ['id' => $el['id'], 'name' => $el['name'], 'out_of' => fmt_number((float) $el['out_of'])],
        array_values($elements)
    )];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';

    if ($action === 'setup') {
        $posted = assessment_from_post($assessment ? $elements : [], $errors);
        if (!$errors) {
            $id = save_assessment($assessment['id'] ?? null, $class['id'], ASSESSMENT_KIND, $posted);
            redirect($page, ['class' => $class['id'], 'a' => $id] + ($assessment ? ['msg' => 'saved'] : []));
        }
        // Show it again as typed, with any elements ticked for removal still ticked.
        $removed = array_map(fn($el) => ['remove' => true] + $el, $posted['removed']);
        $form = ['title' => $posted['title'], 'date' => $posted['date'], 'elements' => [...$posted['elements'], ...$removed]];
        if (!$assessment) {
            $form['elements'] = array_merge($form['elements'], $blankRows(max(0, $kind['blank_rows'] - count($form['elements']))));
        }
    } elseif ($assessment && $action === 'delete') {
        db()->prepare('DELETE FROM assessment WHERE id = ?')->execute([$assessment['id']]);
        redirect($page, ['class' => $class['id'], 'msg' => 'deleted']);
    } elseif ($assessment && $action === 'marks') {
        // m[student_id][element_id]. Only students in the class and this assessment's elements count.
        $typedMarks = [];
        $rows = posted_rows($students);
        // Feedback as typed for the rows sent, as saved for the rest (in case it's shown again).
        $typedFeedback = $kind['feedback'] ? array_diff_key(feedback_given($assessment['id']), array_column($rows, null, 'id')) : [];
        $changes = [];
        foreach ($rows as $s) {
            if ($kind['feedback'] && !empty($_POST['fb'][$s['id']])) {
                $typedFeedback[$s['id']] = true;
            }
            foreach ($elements as $elId => $el) {
                $text = trim((string) ($_POST['m'][$s['id']][$elId] ?? ''));
                $typedMarks[$s['id']][$elId] = $text;
                if (is_absent_text($text)) {
                    $changes[] = [$elId, $s['id'], ABSENT];
                    continue;
                }
                $mark = $text === '' ? null : parse_number($text);
                if ($text !== '' && ($mark === null || $mark < 0 || $mark > (float) $el['out_of'])) {
                    $markErrors[] = "{$s['first_name']} {$s['last_name']}, {$el['name']}: enter a number from 0 to "
                        . fmt_number((float) $el['out_of']) . ', or ' . ABSENT . ' for absent.';
                }
                $changes[] = [$elId, $s['id'], $mark];
            }
        }
        if (!$markErrors) {
            $save = db()->prepare('INSERT INTO assessment_mark (element_id, student_id, mark, absent) VALUES (?, ?, ?, ?)
                                   ON CONFLICT (element_id, student_id) DO UPDATE SET mark = excluded.mark, absent = excluded.absent');
            $clear = db()->prepare('DELETE FROM assessment_mark WHERE element_id = ? AND student_id = ?');
            db()->beginTransaction();
            foreach ($changes as [$elId, $studentId, $mark]) {
                match (true) {
                    $mark === null => $clear->execute([$elId, $studentId]),
                    $mark === ABSENT => $save->execute([$elId, $studentId, null, 1]),
                    default => $save->execute([$elId, $studentId, $mark, 0]),
                };
            }
            if ($kind['feedback']) {
                // Only students in the class now are touched, so a past student's tick is kept.
                $given = db()->prepare('INSERT OR IGNORE INTO assessment_feedback (assessment_id, student_id) VALUES (?, ?)');
                $notGiven = db()->prepare('DELETE FROM assessment_feedback WHERE assessment_id = ? AND student_id = ?');
                foreach ($rows as $s) {
                    (isset($typedFeedback[$s['id']]) ? $given : $notGiven)->execute([$assessment['id'], $s['id']]);
                }
            }
            db()->commit();
            redirect($page, ['class' => $class['id'], 'a' => $assessment['id'], 'msg' => 'saved']);
        }
    }
}

$vars = ['title' => ($assessment ? $assessment['title'] . ' · ' : '') . $kind['heading'] . ' · ' . $class['name'],
    'kind' => $kind, 'page' => $page, 'class' => $class, 'classes' => $classes, 'students' => $students,
    'assessment' => $assessment, 'form' => $form, 'errors' => $errors];

if ($assessment) {
    $marks = element_marks(array_keys($elements));
    render('assessment', $vars + ['elements' => $elements, 'marks' => $marks, 'typedMarks' => $typedMarks,
        'feedback' => $typedFeedback ?? feedback_given($assessment['id']),
        'markErrors' => $markErrors, 'outOf' => array_sum(array_column($elements, 'out_of'))]);
} else {
    // Every assessment of this kind for the class, newest first, with how many students are fully
    // marked (absent counts as marked) and the average of their percentages.
    $stmt = db()->prepare('SELECT * FROM assessment WHERE class_id = ? AND kind = ? ORDER BY date DESC, id DESC');
    $stmt->execute([$class['id'], ASSESSMENT_KIND]);
    $list = [];
    foreach ($stmt->fetchAll() as $a) {
        $els = assessment_elements($a['id']);
        $marks = element_marks(array_keys($els));
        $complete = 0;
        $percents = [];
        $feedback = $kind['feedback'] ? feedback_given($a['id']) : [];
        $feedbackCount = 0;
        foreach ($students as $s) {
            $r = student_result($els, $marks[$s['id']] ?? []);
            $feedbackCount += isset($feedback[$s['id']]) ? 1 : 0;
            if ($r !== null) {
                $complete++;
                if ($r['percent'] !== null) {
                    $percents[] = $r['percent'];
                }
            }
        }
        $list[] = $a + [
            'elements' => $els,
            'out_of' => array_sum(array_column($els, 'out_of')),
            'complete' => $complete,
            'feedback' => $feedbackCount,
            'average' => $percents ? round(array_sum($percents) / count($percents)) . '%' : '',
        ];
    }
    render('assessment', $vars + ['list' => $list]);
}
