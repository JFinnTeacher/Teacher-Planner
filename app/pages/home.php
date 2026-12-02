<?php
// Home: my classes, one card each, opening that class's records (tabs: Students, Homework, …).

$classes = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = c.id) AS student_count
     FROM class c WHERE archived = 0 ' . class_order('c')
)->fetchAll();

// Homework not yet checked: nothing recorded yet for any student now in the class. Recording
// anything on the homework's grid makes it drop off. Classes with no students are left out,
// since there'd be nothing to check. Split by due date (or set date, if it has no due date):
// due today or earlier = "to check"; due later = "coming up", as a reminder.
$rows = db()->query(
    "SELECT h.id, h.title, h.set_date, h.due_date, c.id AS class_id, c.name AS class_name, c.colour,
            COALESCE(NULLIF(h.due_date, ''), h.set_date) AS due
     FROM homework h
     JOIN class c ON c.id = h.class_id AND c.archived = 0
     WHERE EXISTS (SELECT 1 FROM class_student cs WHERE cs.class_id = h.class_id)
       AND NOT EXISTS (SELECT 1 FROM homework_result r
                       JOIN class_student cs ON cs.student_id = r.student_id AND cs.class_id = h.class_id
                       WHERE r.homework_id = h.id)
     ORDER BY due, c.sort, c.name COLLATE NOCASE"
)->fetchAll();

$today = date('Y-m-d');
$toCheck = array_values(array_filter($rows, fn($h) => $h['due'] <= $today));
$comingUp = array_values(array_filter($rows, fn($h) => $h['due'] > $today));

render('home', ['title' => 'My classes', 'classes' => $classes, 'toCheck' => $toCheck, 'comingUp' => $comingUp]);
