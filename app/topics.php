<?php
// Topics: named master lists of topics and sub-topics (Setup → Topics, pages/topic-lists.php), which
// each class follows and ticks off as it covers them (the class's Topics tab, pages/topics.php).
// A list is edited as plain text, a line per topic with its sub-topics indented underneath, so a
// whole syllabus can be pasted in at once.

const TOPIC_TITLE_MAX = 200;

// A list's topics in order, as [id => topic + 'subs' => [sub-topic, ...]].
function topic_tree(int $listId): array
{
    $stmt = db()->prepare('SELECT id, parent_id, title FROM topic WHERE list_id = ? ORDER BY sort, id');
    $stmt->execute([$listId]);
    $rows = $stmt->fetchAll();
    $tree = [];
    foreach ($rows as $r) {
        if ($r['parent_id'] === null) {
            $tree[$r['id']] = $r + ['subs' => []];
        }
    }
    foreach ($rows as $r) {
        if ($r['parent_id'] !== null && isset($tree[$r['parent_id']])) {
            $tree[$r['parent_id']]['subs'][] = $r;
        }
    }
    return $tree;
}

// The things a class ticks off: each sub-topic, and each topic that has no sub-topics.
function topic_tickables(array $tree): array
{
    $out = [];
    foreach ($tree as $t) {
        if ($t['subs']) {
            array_push($out, ...$t['subs']);
        } else {
            $out[] = $t;
        }
    }
    return $out;
}

// A list as the text shown in its edit box.
function topic_text(array $tree): string
{
    $lines = [];
    foreach ($tree as $t) {
        $lines[] = $t['title'];
        foreach ($t['subs'] as $s) {
            $lines[] = '  - ' . $s['title'];
        }
    }
    return implode("\n", $lines);
}

// Pasted text as [['title' => ..., 'subs' => [title, ...]], ...]. A line that starts with a space, tab
// or bullet (- * •) is a sub-topic of the topic above it; any other line is a topic. Blank lines are skipped.
function parse_topic_text(string $text, array &$errors): array
{
    $topics = [];
    foreach (preg_split('/\R/u', $text) as $n => $line) {
        $title = trim(preg_replace('/^[\s\-*•–]+/u', '', $line));
        if ($title === '') {
            continue;
        }
        if (mb_strlen($title) > TOPIC_TITLE_MAX) {
            $errors[] = 'Line ' . ($n + 1) . ' is too long (at most ' . TOPIC_TITLE_MAX . ' characters).';
            continue;
        }
        if (preg_match('/^[\s\-*•–]/u', $line)) {
            if (!$topics) {
                $errors[] = 'Line ' . ($n + 1) . " (\"$title\") is indented, but there's no topic above it.";
                continue;
            }
            $topics[count($topics) - 1]['subs'][] = $title;
        } else {
            $topics[] = ['title' => $title, 'subs' => []];
        }
    }
    return $topics;
}

// Matches the new text to the saved list so ticks survive editing: each line keeps the id of a saved
// topic at the same level (topic or sub-topic) with the same title, ignoring case. So moving lines
// around, or a sub-topic to another topic, keeps its ticks; renaming a line counts as removing the
// old one and adding a new one. Returns the parsed list with 'id' (null = new) on each topic and
// sub-topic, and the saved ids left over (to be removed) as [id => title].
function plan_topic_sync(array $tree, array $parsed): array
{
    $pool = ['topic' => [], 'sub' => []];
    $titles = [];
    foreach ($tree as $t) {
        $pool['topic'][mb_strtolower($t['title'])][] = $t['id'];
        $titles[$t['id']] = $t['title'];
        foreach ($t['subs'] as $s) {
            $pool['sub'][mb_strtolower($s['title'])][] = $s['id'];
            $titles[$s['id']] = $s['title'];
        }
    }
    $take = function (string $level, string $title) use (&$pool): ?int {
        $key = mb_strtolower($title);
        return empty($pool[$level][$key]) ? null : array_shift($pool[$level][$key]);
    };
    $plan = [];
    foreach ($parsed as $t) {
        $subs = array_map(fn($title) => ['title' => $title, 'id' => $take('sub', $title)], $t['subs']);
        $plan[] = ['title' => $t['title'], 'id' => $take('topic', $t['title']), 'subs' => $subs];
    }
    $removed = [];
    foreach ($pool as $level) {
        foreach ($level as $ids) {
            foreach ($ids as $id) {
                $removed[$id] = $titles[$id];
            }
        }
    }
    return [$plan, $removed];
}

// Of some topics, the ones a class has ticked off, as [id => title].
function ticked_topics(array $topics): array
{
    if (!$topics) {
        return [];
    }
    $in = implode(',', array_map('intval', array_keys($topics)));
    $ids = db()->query("SELECT DISTINCT topic_id FROM topic_done WHERE topic_id IN ($in)")->fetchAll(PDO::FETCH_COLUMN);
    return array_intersect_key($topics, array_flip($ids));
}

// Saves a new or edited list from plan_topic_sync(). Removed topics take their ticks with them.
function save_topic_list(?int $listId, string $name, array $plan, array $removed): int
{
    $pdo = db();
    $pdo->beginTransaction();
    if ($listId) {
        $pdo->prepare('UPDATE topic_list SET name = ? WHERE id = ?')->execute([$name, $listId]);
    } else {
        $pdo->prepare('INSERT INTO topic_list (name) VALUES (?)')->execute([$name]);
        $listId = (int) $pdo->lastInsertId();
    }
    $insert = $pdo->prepare('INSERT INTO topic (list_id, parent_id, title, sort) VALUES (?, ?, ?, ?)');
    $update = $pdo->prepare('UPDATE topic SET parent_id = ?, title = ?, sort = ? WHERE id = ? AND list_id = ?');
    // One running order for the whole list: topics and sub-topics both sort by it.
    $sort = 0;
    $put = function (?int $id, ?int $parent, string $title) use ($insert, $update, $listId, $pdo, &$sort): int {
        $sort++;
        if ($id) {
            $update->execute([$parent, $title, $sort, $id, $listId]);
            return $id;
        }
        $insert->execute([$listId, $parent, $title, $sort]);
        return (int) $pdo->lastInsertId();
    };
    foreach ($plan as $t) {
        $topicId = $put($t['id'], null, $t['title']);
        foreach ($t['subs'] as $s) {
            $put($s['id'], $topicId, $s['title']);
        }
    }
    // Last, so a sub-topic moved out from under a removed topic has its new parent first.
    $delete = $pdo->prepare('DELETE FROM topic WHERE id = ? AND list_id = ?');
    foreach (array_keys($removed) as $id) {
        $delete->execute([$id, $listId]);
    }
    $pdo->commit();
    return $listId;
}
