<?php
// The central student list: shared by the read-only Students lists (pages/students.php), a class's set-up
// screen where students are added and removed (pages/classes.php) and a student's own page (pages/student.php).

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
