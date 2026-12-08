<?php
// Students: a read-only list. ?class=ID shows a class's members; ?class=all shows everyone, filtered by
// ?show= (see STUDENT_VIEWS). Each name opens the student's page. Students are added to and removed from a
// class on its set-up screen (Classes → Edit); names are fixed, and students archived or deleted, there
// or on the student's own page.

require ROOT . '/app/students.php';

$classes = db()->query('SELECT id, name, colour, year_group FROM class ' . class_order())->fetchAll();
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

render('students', [
    'title' => 'Students · ' . ($showAll ? 'All' : $class['name']),
    'classes' => $classes,
    'class' => $class,
    'showAll' => $showAll,
    'show' => $show,
    'viewCounts' => $showAll ? student_view_counts() : [],
    'students' => $showAll ? all_students($show) : class_students($class['id']),
]);
