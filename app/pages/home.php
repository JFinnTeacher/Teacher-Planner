<?php
// Home: my classes, one card each, opening that class's records (tabs: Students, Homework, …).

$classes = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = c.id) AS student_count
     FROM class c WHERE archived = 0 ' . class_order('c')
)->fetchAll();

// Homework to check: due today or earlier (or set, if it has no due date) and nothing recorded yet
// for any student now in the class. Saving the homework's grid records every student, so it drops off.
// Classes with no students are left out, since there'd be nothing to check.
$stmt = db()->prepare(
    "SELECT h.id, h.title, h.set_date, h.due_date, c.id AS class_id, c.name AS class_name, c.colour
     FROM homework h
     JOIN class c ON c.id = h.class_id AND c.archived = 0
     WHERE COALESCE(NULLIF(h.due_date, ''), h.set_date) <= ?
       AND EXISTS (SELECT 1 FROM class_student cs WHERE cs.class_id = h.class_id)
       AND NOT EXISTS (SELECT 1 FROM homework_result r
                       JOIN class_student cs ON cs.student_id = r.student_id AND cs.class_id = h.class_id
                       WHERE r.homework_id = h.id)
     ORDER BY COALESCE(NULLIF(h.due_date, ''), h.set_date), c.sort, c.name COLLATE NOCASE"
);
$stmt->execute([date('Y-m-d')]);

render('home', ['title' => 'My classes', 'classes' => $classes, 'toCheck' => $stmt->fetchAll()]);
