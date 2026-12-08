<?php
// Setup → Topics: the master lists of topics and sub-topics (e.g. "JC Engineering"). With &list=ID,
// one list to edit. Each class picks the list it follows on its own Topics tab. See app/topics.php.

require ROOT . '/app/topics.php';

$list = null;
$tree = [];
$outcomes = [];
if (isset($_GET['list'])) {
    $stmt = db()->prepare('SELECT * FROM topic_list WHERE id = ?');
    $stmt->execute([(int) $_GET['list']]);
    $list = $stmt->fetch() ?: null;
    if (!$list) {
        redirect('topic-lists');
    }
    $tree = topic_tree($list['id']);
    $outcomes = list_outcomes($list['id']);
}

$errors = [];
$confirm = []; // ticked topics the edit would remove, as [id => title], waiting for a yes
$form = ['name' => $list['name'] ?? '', 'text' => topic_text($tree), 'outcomes' => outcome_text($outcomes)];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $form = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'text' => str_replace("\r\n", "\n", (string) ($_POST['text'] ?? '')),
            'outcomes' => str_replace("\r\n", "\n", (string) ($_POST['outcomes'] ?? '')),
        ];
        if ($form['name'] === '') {
            $errors[] = 'Give the list a name, e.g. JC Engineering.';
        } else {
            $same = db()->prepare('SELECT name FROM topic_list WHERE name = ? COLLATE NOCASE AND id != ?');
            $same->execute([$form['name'], $list['id'] ?? 0]);
            if ($existing = $same->fetchColumn()) {
                $errors[] = 'There\'s already a list called "' . $existing . '".';
            }
        }
        $parsed = parse_topic_text($form['text'], $errors);
        $parsedOutcomes = parse_outcome_text($form['outcomes'], $errors);
        if (!$errors) {
            [$plan, $removed] = plan_topic_sync($tree, $parsed);
            // Removing something a class has already ticked off loses that record: ask first.
            $confirm = ticked_topics($removed);
            if (!$confirm || !empty($_POST['confirm'])) {
                $id = save_topic_list($list['id'] ?? null, $form['name'], $plan, $removed, $parsedOutcomes);
                redirect('topic-lists', ['list' => $id, 'msg' => 'saved']);
            }
        }
    } elseif ($list && $action === 'delete') {
        // Classes following it are left with no list; their ticks for it go with the topics.
        db()->prepare('DELETE FROM topic_list WHERE id = ?')->execute([$list['id']]);
        redirect('topic-lists', ['msg' => 'deleted']);
    }
}

if ($list) {
    $stmt = db()->prepare('SELECT name FROM class WHERE topic_list_id = ? ' . class_order());
    $stmt->execute([$list['id']]);
    render('topic-lists', ['title' => $list['name'] . ' · Topics', 'list' => $list, 'form' => $form,
        'unknownCodes' => unknown_topic_codes($tree, $outcomes), 'outcomes' => $outcomes,
        'errors' => $errors, 'confirm' => $confirm, 'usedBy' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);
} else {
    $lists = db()->query(
        "SELECT l.id, l.name,
                (SELECT COUNT(*) FROM topic t WHERE t.list_id = l.id AND t.parent_id IS NULL) AS topics,
                (SELECT COUNT(*) FROM topic t WHERE t.list_id = l.id AND t.parent_id IS NOT NULL) AS subs,
                (SELECT COUNT(*) FROM outcome o WHERE o.list_id = l.id) AS outcomes,
                (SELECT GROUP_CONCAT(c.name, ', ') FROM class c WHERE c.topic_list_id = l.id) AS classes
         FROM topic_list l ORDER BY l.name COLLATE NOCASE"
    )->fetchAll();
    render('topic-lists', ['title' => 'Topics', 'list' => null, 'lists' => $lists, 'form' => $form,
        'errors' => $errors, 'confirm' => $confirm]);
}
