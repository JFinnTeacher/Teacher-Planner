<?php
// A class's Topics tab: the list it follows, and each sub-topic (or topic with none) ticked with the date covered.
$covered = count(array_intersect_key($done, array_column($tickables, null, 'id')));
$total = count($tickables);
$topicsDone = count(array_filter($tree, fn($t) => $t['subs']
    ? !array_diff(array_column($t['subs'], 'id'), array_keys($done))
    : isset($done[$t['id']])));
$listName = $listId ? (current(array_filter($lists, fn($l) => $l['id'] === $listId))['name'] ?? '') : '';
$outcomesCovered = count(array_filter($coverage, fn($c) => $c['covered']));

// A topic's learning outcome codes, small and grey after its title.
$codes = fn(array $t) => $t['codes'] ? ' <span class="outcome-codes">' . e(implode(', ', $t['codes'])) . '</span>' : '';

// One tickable row: a sub-topic, or a topic with no sub-topics ($own = true, shown in bold).
$tickRow = function (array $t, bool $own) use ($done, $codes) {
    $date = $done[$t['id']] ?? ''; ?>
    <tr data-row="<?= (int) $t['id'] ?>" class="<?= $own ? 'topic-own' : 'topic-sub' ?>">
        <td><?= $own ? '<strong>' . e($t['title']) . '</strong>' : e($t['title']) ?><?= $codes($t) ?></td>
        <td><input type="checkbox" name="done[<?= (int) $t['id'] ?>]" value="1" <?= $date !== '' ? 'checked' : '' ?> aria-label="Covered: <?= e($t['title']) ?>"></td>
        <td><input type="date" name="date[<?= (int) $t['id'] ?>]" value="<?= e($date) ?>" aria-label="Date covered: <?= e($t['title']) ?>"></td>
    </tr>
<?php };
?>
<div class="page-head">
    <h1>Topics</h1>
    <form method="get" class="class-picker">
        <input type="hidden" name="page" value="topics">
        <span class="swatch" style="background: <?= e(colour_hex($class['colour'])) ?>"></span>
        <select name="class" onchange="this.form.submit()" aria-label="Class">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $c['id'] === $class['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
        </select>
        <noscript><button>Show</button></noscript>
    </form>
</div>

<?php $tab = 'topics'; require __DIR__ . '/_class_tabs.php' ?>
<?php require __DIR__ . '/_errors.php' ?>

<?php if (!$lists): ?>
    <p class="muted">No topic lists yet. <a href="<?= e(url('topic-lists')) ?>">Make one in Setup → Topics</a>, then choose it here.</p>
<?php else: ?>
    <form method="post" class="topic-list-picker">
        <input type="hidden" name="action" value="list">
        <label>Topic list
            <select name="list">
                <option value="">None</option>
                <?php foreach ($lists as $l): ?>
                    <option value="<?= (int) $l['id'] ?>" <?= $l['id'] === $listId ? 'selected' : '' ?>><?= e($l['name']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button>Use this list</button>
        <?php if ($listId): ?><a class="small" href="<?= e(url('topic-lists', ['list' => $listId])) ?>">Edit <?= e($listName) ?></a><?php endif ?>
    </form>

    <?php if (!$listId): ?>
        <p class="muted">Choose the topic list <?= e($class['name']) ?> follows.</p>
    <?php elseif (!$tree): ?>
        <p class="muted"><?= e($listName) ?> has no topics yet. <a href="<?= e(url('topic-lists', ['list' => $listId])) ?>">Add them.</a></p>
    <?php else: ?>
        <form method="post" class="card table-scroll" data-autosave>
            <div class="topic-progress" id="topic-progress" data-live>
                <span><strong><?= $covered ?></strong> of <?= $total ?> covered · <?= $total ? round($covered / $total * 100) : 0 ?>%</span>
                <span class="bar" aria-hidden="true"><span style="width: <?= $total ? round($covered / $total * 100) : 0 ?>%"></span></span>
                <span class="muted small"><?= $topicsDone ?> of <?= count($tree) ?> topics complete</span>
                <?php if ($outcomes): ?>
                    <a class="small" href="#outcomes"><?= $outcomesCovered ?> of <?= count($outcomes) ?> learning outcomes covered</a>
                <?php endif ?>
            </div>
            <p class="muted small">Tick each sub-topic as it's covered; the date fills in as today and can be changed. A topic is done when all its sub-topics are. <span class="autosave-hint">Changes save as you go.</span></p>
            <input type="hidden" name="action" value="progress">
            <table class="table results topics">
                <thead>
                    <tr><th>Topic</th><th>Covered</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($tree as $t): ?>
                        <?php if (!$t['subs']): ?>
                            <?php $tickRow($t, true) ?>
                        <?php else:
                            $subsDone = count(array_intersect_key($done, array_column($t['subs'], null, 'id'))); ?>
                            <tr class="topic-head">
                                <th colspan="3">
                                    <?= e($t['title']) ?><?= $codes($t) ?>
                                    <span class="topic-count<?= $subsDone === count($t['subs']) ? ' complete' : '' ?>" id="topic-count-<?= (int) $t['id'] ?>" data-live><?= $subsDone ?> / <?= count($t['subs']) ?><?= $subsDone === count($t['subs']) ? ' ✓' : '' ?></span>
                                </th>
                            </tr>
                            <?php foreach ($t['subs'] as $s) $tickRow($s, false) ?>
                        <?php endif ?>
                    <?php endforeach ?>
                </tbody>
            </table>

            <?php if ($outcomes): // worked out from the ticks above; refreshed after each autosave (data-live) ?>
                <div id="outcomes" data-live>
                    <h2 class="outcomes-head">
                        Learning outcomes
                        <span class="muted small"><?= $outcomesCovered ?> of <?= count($outcomes) ?> covered · <?= round($outcomesCovered / count($outcomes) * 100) ?>%</span>
                    </h2>
                    <p class="muted small">An outcome is covered once <?= e($class['name']) ?> has done any topic that covers it (codes in [ ] in Setup → Topics).</p>
                    <table class="table outcomes">
                        <tbody>
                            <?php $strand = null; foreach ($outcomes as $id => $o): $c = $coverage[$id];
                                if (outcome_strand($o['code']) !== $strand): $strand = outcome_strand($o['code']); ?>
                                    <tr class="topic-head"><th colspan="3"><?= e($strand) ?></th></tr>
                                <?php endif ?>
                                <tr class="<?= $c['covered'] ? 'covered' : '' ?>">
                                    <td class="outcome-tick"><?= $c['covered'] ? '<span aria-label="Covered">✓</span>' : '<span class="visually-hidden">Not covered yet</span>' ?></td>
                                    <td><span class="outcome-code"><?= e($o['code']) ?></span> <?= e($o['title']) ?></td>
                                    <td class="small">
                                        <?php if (!$c['topics']): ?>
                                            <span class="warn">No topic covers this yet</span>
                                        <?php else: ?>
                                            <?php foreach ($c['topics'] as $i => $t): ?><?= $i ? ', ' : '' ?><span class="<?= $t['done'] ? '' : 'muted' ?>"><?= e($t['title']) ?></span><?php endforeach ?>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>

            <div class="buttons"><button class="primary">Save</button></div>
        </form>

        <?php if (!$outcomes): ?>
            <p class="callout-note">
                <?= e($listName) ?> has no learning outcomes yet. Add them to see which outcomes <?= e($class['name']) ?> has covered:
                <a href="<?= e(url('topic-lists', ['list' => $listId])) ?>#outcomes-help">how to add learning outcomes</a>.
            </p>
        <?php endif ?>

        <script>
            // Ticking fills in today's date; unticking clears it; picking a date ticks the box.
            // (Runs before autosave sees the change, since it listens on the table, inside the form.)
            (function () {
                var table = document.querySelector('table.topics');
                if (!table) return;
                function today() {
                    var d = new Date(), pad = function (n) { return (n < 10 ? '0' : '') + n; };
                    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
                }
                table.addEventListener('change', function (event) {
                    var row = event.target.closest('[data-row]');
                    if (!row) return;
                    var box = row.querySelector('input[type="checkbox"]'), date = row.querySelector('input[type="date"]');
                    if (event.target === box) date.value = box.checked ? (date.value || today()) : '';
                    else if (event.target === date) box.checked = date.value !== '';
                });
            })();
        </script>
    <?php endif ?>
<?php endif ?>
