<?php
// Topics for one class (?class=ID): which master list it follows, and what it has covered so far,
// ticked with the date. A topic is done when all its sub-topics are. Lists are made in Setup → Topics.

require ROOT . '/app/topics.php';

[$class, $classes] = pick_class('topics');

$stmt = db()->prepare('SELECT topic_list_id FROM class WHERE id = ?');
$stmt->execute([$class['id']]);
$listId = $stmt->fetchColumn() ?: null;

$lists = db()->query('SELECT id, name FROM topic_list ORDER BY name COLLATE NOCASE')->fetchAll();
$tree = $listId ? topic_tree((int) $listId) : [];
$tickables = topic_tickables($tree);

$errors = [];
$typed = null; // the ticks and dates as sent, if they have to be shown again with an error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';

    if ($action === 'list') {
        $chosen = (int) ($_POST['list'] ?? 0);
        if ($chosen && !in_array($chosen, array_column($lists, 'id'), true)) {
            $chosen = 0;
        }
        db()->prepare('UPDATE class SET topic_list_id = ? WHERE id = ?')->execute([$chosen ?: null, $class['id']]);
        redirect('topics', ['class' => $class['id'], 'msg' => 'saved']);
    } elseif ($action === 'progress') {
        // done[topic id] = ticked, date[topic id] = when. A tick with no date means today.
        $typed = [];
        foreach (posted_rows($tickables) as $t) {
            $done = !empty($_POST['done'][$t['id']]);
            $date = trim((string) ($_POST['date'][$t['id']] ?? ''));
            if ($done && $date === '') {
                $date = date('Y-m-d');
            }
            if ($done && !valid_date($date)) {
                $errors[] = "{$t['title']}: the date isn't a valid date.";
            }
            $typed[$t['id']] = $done ? $date : null;
        }
        if (!$errors) {
            $save = db()->prepare('INSERT INTO topic_done (class_id, topic_id, done_date) VALUES (?, ?, ?)
                                   ON CONFLICT (class_id, topic_id) DO UPDATE SET done_date = excluded.done_date');
            $clear = db()->prepare('DELETE FROM topic_done WHERE class_id = ? AND topic_id = ?');
            db()->beginTransaction();
            foreach ($typed as $topicId => $date) {
                $date === null ? $clear->execute([$class['id'], $topicId]) : $save->execute([$class['id'], $topicId, $date]);
            }
            db()->commit();
            redirect('topics', ['class' => $class['id'], 'msg' => 'saved']);
        }
    }
}

// What this class has covered, as [topic id => date], with anything just typed on top after an error.
$stmt = db()->prepare('SELECT topic_id, done_date FROM topic_done WHERE class_id = ?');
$stmt->execute([$class['id']]);
$done = array_filter(($typed ?? []) + $stmt->fetchAll(PDO::FETCH_KEY_PAIR), fn($d) => $d !== null);

// The list's learning outcomes, and which of them this class has covered.
$outcomes = $listId ? list_outcomes((int) $listId) : [];
$coverage = outcome_coverage($tree, $outcomes, $done);

render('topics', ['title' => 'Topics · ' . $class['name'], 'class' => $class, 'classes' => $classes,
    'lists' => $lists, 'listId' => $listId, 'tree' => $tree, 'tickables' => $tickables, 'done' => $done, 'errors' => $errors,
    'outcomes' => $outcomes, 'coverage' => $coverage]);
