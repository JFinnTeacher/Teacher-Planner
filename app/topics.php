<?php
// Topics: named master lists of topics and sub-topics (Setup → Topics, pages/topic-lists.php), which
// each class follows and ticks off as it covers them (the class's Topics tab, pages/topics.php).
// A list is edited as plain text, a line per topic with its sub-topics indented underneath, so a
// whole syllabus can be pasted in at once.
//
// A list can also have learning outcomes (a line each: "1.1 Understand …"), and a topic or sub-topic
// names the outcomes it covers in square brackets at the end of its line: "Engines [1.1, 3.2]".
// A class has covered an outcome once it has done any topic that covers it (worked out, not stored).

const TOPIC_TITLE_MAX = 200;
const OUTCOME_TITLE_MAX = 500;
// An outcome code: numbers with dots, e.g. 1, 1.1 or 2.10, optionally a letter (3.2a).
const OUTCOME_CODE = '\\d+(?:\\.\\d+)*[a-z]?';

// A list's topics in order, as [id => topic + 'subs' => [sub-topic, ...]].
function topic_tree(int $listId): array
{
    $stmt = db()->prepare('SELECT id, parent_id, title FROM topic WHERE list_id = ? ORDER BY sort, id');
    $stmt->execute([$listId]);
    $rows = $stmt->fetchAll();
    // Each topic's outcome codes, in outcome order.
    $stmt = db()->prepare('SELECT tou.topic_id, o.code FROM topic_outcome tou JOIN outcome o ON o.id = tou.outcome_id
                           WHERE o.list_id = ? ORDER BY o.sort, o.id');
    $stmt->execute([$listId]);
    $codes = [];
    foreach ($stmt->fetchAll() as $c) {
        $codes[$c['topic_id']][] = $c['code'];
    }
    foreach ($rows as &$r) {
        $r['codes'] = $codes[$r['id']] ?? [];
    }
    unset($r);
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
    $withCodes = fn(array $t) => $t['title'] . ($t['codes'] ? ' [' . implode(', ', $t['codes']) . ']' : '');
    foreach ($tree as $t) {
        $lines[] = $withCodes($t);
        foreach ($t['subs'] as $s) {
            $lines[] = '  - ' . $withCodes($s);
        }
    }
    return implode("\n", $lines);
}

// A line's title and the outcome codes in square brackets at its end: "Engines [1.1, 3.2]".
function split_codes(string $line): array
{
    if (!preg_match('/^(.*?)\s*\[([^\[\]]*)\]\s*$/u', $line, $m)) {
        return [$line, []];
    }
    $codes = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\s]+/u', $m[2])), 'strlen')));
    return [trim($m[1]), $codes];
}

// Pasted text as [['title' => ..., 'codes' => [...], 'subs' => [['title' => ..., 'codes' => [...]], ...]], ...].
// A line that starts with a space, tab or bullet (- * •) is a sub-topic of the topic above it; any other
// line is a topic. Blank lines are skipped. Outcome codes in [ ] at the end of a line are taken off the title.
function parse_topic_text(string $text, array &$errors): array
{
    $topics = [];
    foreach (preg_split('/\R/u', $text) as $n => $line) {
        [$title, $codes] = split_codes(trim(preg_replace('/^[\s\-*•–]+/u', '', $line)));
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
            $topics[count($topics) - 1]['subs'][] = ['title' => $title, 'codes' => $codes];
        } else {
            $topics[] = ['title' => $title, 'codes' => $codes, 'subs' => []];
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
        $subs = array_map(fn($s) => $s + ['id' => $take('sub', $s['title'])], $t['subs']);
        $plan[] = ['title' => $t['title'], 'codes' => $t['codes'], 'id' => $take('topic', $t['title']), 'subs' => $subs];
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

// A list's learning outcomes in order, as [id => outcome].
function list_outcomes(int $listId): array
{
    $stmt = db()->prepare('SELECT * FROM outcome WHERE list_id = ? ORDER BY sort, id');
    $stmt->execute([$listId]);
    return array_column($stmt->fetchAll(), null, 'id');
}

// Outcomes as the text shown in their edit box.
function outcome_text(array $outcomes): string
{
    return implode("\n", array_map(fn($o) => $o['code'] . ' ' . $o['title'], $outcomes));
}

// Pasted outcomes as [['code' => '1.1', 'title' => ...], ...]: a line each, the code first.
// Blank lines, and heading lines with no code (e.g. "Strand 1"), are skipped.
function parse_outcome_text(string $text, array &$errors): array
{
    $outcomes = [];
    foreach (preg_split('/\R/u', $text) as $n => $line) {
        $line = trim(preg_replace('/^[\-*•–]\s*/u', '', trim($line)));
        if ($line === '' || preg_match('/^strand\b/iu', $line)) {
            continue;
        }
        if (!preg_match('/^(' . OUTCOME_CODE . ')[\s.:)\-–]+(.+)$/u', $line, $m)) {
            $errors[] = 'Learning outcomes, line ' . ($n + 1) . ': start it with the outcome\'s code, e.g. "1.1 Understand …".';
            continue;
        }
        $code = $m[1];
        $title = trim($m[2]);
        if (mb_strlen($title) > OUTCOME_TITLE_MAX) {
            $errors[] = "Learning outcome $code is too long (at most " . OUTCOME_TITLE_MAX . ' characters).';
        } elseif (isset($outcomes[strtolower($code)])) {
            $errors[] = "Learning outcome $code is listed twice.";
        } else {
            $outcomes[strtolower($code)] = ['code' => $code, 'title' => $title];
        }
    }
    return array_values($outcomes);
}

// Every outcome code used on a topic line must be one of the list's outcomes.
function check_topic_codes(array $parsed, array $outcomes, array &$errors): void
{
    $known = array_flip(array_map(fn($o) => strtolower($o['code']), $outcomes));
    foreach ($parsed as $t) {
        foreach ([$t, ...$t['subs']] as $line) {
            $unknown = array_filter($line['codes'], fn($c) => !isset($known[strtolower($c)]));
            if ($unknown) {
                $errors[] = "{$line['title']}: no learning outcome " . implode(', ', $unknown) . ' in this list.'
                    . ($outcomes ? '' : ' Add the outcomes in the Learning outcomes box first.');
            }
        }
    }
}

// Whether a class has covered each outcome, given its ticks ($done: [topic id => date]):
// [outcome id => ['covered' => bool, 'topics' => [['title' => ..., 'done' => bool], ...]]].
// A sub-topic (or a topic with none) is done when ticked; a topic with sub-topics when all of them are.
function outcome_coverage(array $tree, array $outcomes, array $done): array
{
    $byCode = [];
    foreach ($outcomes as $id => $o) {
        $byCode[strtolower($o['code'])] = $id;
    }
    $result = array_map(fn() => ['covered' => false, 'topics' => []], $outcomes);
    $link = function (array $t, bool $isDone, string $title) use (&$result, $byCode) {
        foreach ($t['codes'] as $code) {
            $id = $byCode[strtolower($code)] ?? null;
            if ($id !== null) {
                $result[$id]['topics'][] = ['title' => $title, 'done' => $isDone];
                $result[$id]['covered'] = $result[$id]['covered'] || $isDone;
            }
        }
    };
    foreach ($tree as $t) {
        $subsDone = array_map(fn($s) => isset($done[$s['id']]), $t['subs']);
        $link($t, $t['subs'] ? !in_array(false, $subsDone, true) : isset($done[$t['id']]), $t['title']);
        foreach ($t['subs'] as $i => $s) {
            $link($s, $subsDone[$i], $t['title'] . ': ' . $s['title']);
        }
    }
    return $result;
}

// The strand an outcome code belongs to: the number before its first dot.
function outcome_strand(string $code): string
{
    return 'Strand ' . explode('.', $code)[0];
}

// Saves a new or edited list from plan_topic_sync(), with its outcomes (from parse_outcome_text()).
// Outcomes are matched by code, so editing an outcome's wording keeps its links. Removed topics take
// their ticks with them.
function save_topic_list(?int $listId, string $name, array $plan, array $removed, array $outcomes = []): int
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
    $codesFor = []; // topic id => its outcome codes
    foreach ($plan as $t) {
        $topicId = $put($t['id'], null, $t['title']);
        $codesFor[$topicId] = $t['codes'];
        foreach ($t['subs'] as $s) {
            $codesFor[$put($s['id'], $topicId, $s['title'])] = $s['codes'];
        }
    }

    // Outcomes: update those whose code is still there, add new ones, remove the rest (and their links).
    $saved = [];
    foreach (list_outcomes($listId) as $o) {
        $saved[strtolower($o['code'])] = $o['id'];
    }
    $outcomeIds = []; // lower-case code => id
    foreach ($outcomes as $i => $o) {
        $key = strtolower($o['code']);
        if (isset($saved[$key])) {
            $pdo->prepare('UPDATE outcome SET code = ?, title = ?, sort = ? WHERE id = ?')->execute([$o['code'], $o['title'], $i, $saved[$key]]);
            $outcomeIds[$key] = $saved[$key];
            unset($saved[$key]);
        } else {
            $pdo->prepare('INSERT INTO outcome (list_id, code, title, sort) VALUES (?, ?, ?, ?)')->execute([$listId, $o['code'], $o['title'], $i]);
            $outcomeIds[$key] = (int) $pdo->lastInsertId();
        }
    }
    foreach ($saved as $id) {
        $pdo->prepare('DELETE FROM outcome WHERE id = ?')->execute([$id]);
    }

    // Links between topics and outcomes: written again from the text each time.
    $pdo->prepare('DELETE FROM topic_outcome WHERE topic_id IN (SELECT id FROM topic WHERE list_id = ?)')->execute([$listId]);
    $linkStmt = $pdo->prepare('INSERT OR IGNORE INTO topic_outcome (topic_id, outcome_id) VALUES (?, ?)');
    foreach ($codesFor as $topicId => $codes) {
        foreach ($codes as $code) {
            if (isset($outcomeIds[strtolower($code)])) {
                $linkStmt->execute([$topicId, $outcomeIds[strtolower($code)]]);
            }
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
