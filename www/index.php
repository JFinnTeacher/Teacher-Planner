<?php
// Front controller: every page is index.php?page=<name>.

require dirname(__DIR__) . '/app/bootstrap.php';

$pages = ['home', 'classes', 'students', 'student', 'homework', 'projects', 'exams', 'cbas', 'topics', 'notes', 'topic-lists', 'settings', 'about', 'updates'];
$page = $_GET['page'] ?? 'home';

if (!in_array($page, $pages, true)) {
    http_response_code(404);
    render('not-found', ['title' => 'Not found']);
    exit;
}

require ROOT . '/app/pages/' . $page . '.php';
