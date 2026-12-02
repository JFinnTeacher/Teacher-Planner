<?php
// Home: my classes, one card each, opening that class's records (tabs: Students, Homework, …).

$classes = db()->query(
    'SELECT c.*, (SELECT COUNT(*) FROM class_student cs WHERE cs.class_id = c.id) AS student_count
     FROM class c WHERE archived = 0 ' . class_order('c')
)->fetchAll();

render('home', ['title' => 'My classes', 'classes' => $classes]);
