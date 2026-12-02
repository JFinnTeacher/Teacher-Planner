<?php
// Setup → Topics: master lists, or one list being edited. The edit box takes a line per topic,
// with its sub-topics indented (or starting with -) underneath.
$rows = max(14, substr_count($form['text'], "\n") + 4);
$help = 'One line per topic. Put its sub-topics on the lines below it, indented or starting with "-". '
      . 'Move lines to reorder. You can paste a whole list in at once.';
?>
<h1>Topics</h1>
<?php require __DIR__ . '/_errors.php' ?>

<?php if ($list === null): ?>

    <?php if ($lists): ?>
        <div class="card table-scroll">
            <table class="table">
                <thead>
                    <tr><th>Topic list</th><th>Topics</th><th>Sub-topics</th><th>Used by</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($lists as $l): ?>
                        <tr>
                            <td><a href="<?= e(url('topic-lists', ['list' => $l['id']])) ?>"><?= e($l['name']) ?></a></td>
                            <td><?= (int) $l['topics'] ?></td>
                            <td><?= (int) $l['subs'] ?></td>
                            <td><?= $l['classes'] === null ? '<span class="muted">No classes yet</span>' : e($l['classes']) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            <p class="muted small">Each class chooses the list it follows on its own Topics tab.</p>
        </div>
    <?php else: ?>
        <p class="muted">No topic lists yet. Make one for each course you teach, e.g. JC Engineering or LC Computer Science.</p>
    <?php endif ?>

    <form method="post" class="card">
        <h2>New topic list</h2>
        <input type="hidden" name="action" value="save">
        <div class="fields">
            <label>Name <input name="name" value="<?= e($form['name']) ?>" required placeholder="e.g. JC Engineering"></label>
        </div>
        <label class="topic-text-label">Topics and sub-topics
            <textarea name="text" rows="<?= $rows ?>" class="topic-text" spellcheck="true"
                      placeholder="Materials&#10;  - Woods&#10;  - Metals&#10;Mechanisms&#10;  - Levers"><?= e($form['text']) ?></textarea>
        </label>
        <p class="muted small"><?= e($help) ?></p>
        <div class="buttons"><button class="primary">Add list</button></div>
    </form>

<?php else: ?>

    <p><a href="<?= e(url('topic-lists')) ?>">‹ All topic lists</a></p>

    <form method="post" class="card">
        <h2><?= e($list['name']) ?></h2>
        <p class="muted small">
            <?= $usedBy ? 'Used by ' . e(implode(', ', $usedBy)) . '.' : 'No class uses this list yet: choose it on a class\'s Topics tab.' ?>
        </p>
        <input type="hidden" name="action" value="save">
        <div class="fields">
            <label>Name <input name="name" value="<?= e($form['name']) ?>" required></label>
        </div>
        <label class="topic-text-label">Topics and sub-topics
            <textarea name="text" rows="<?= $rows ?>" class="topic-text" spellcheck="true"><?= e($form['text']) ?></textarea>
        </label>
        <p class="muted small"><?= e($help) ?> Renaming or removing a line a class has ticked off removes that tick; you'll be asked first.</p>

        <?php if ($confirm): ?>
            <div class="result fail">
                <h3>Not saved yet</h3>
                <p>These have been ticked off in a class. Saving removes them and their ticks:</p>
                <ul><?php foreach ($confirm as $title): ?><li><?= e($title) ?></li><?php endforeach ?></ul>
                <label><input type="checkbox" name="confirm" value="1"> Yes, remove them</label>
            </div>
        <?php endif ?>

        <div class="buttons">
            <button class="primary">Save list</button>
            <button name="action" value="delete" class="danger" formnovalidate
                    onclick="return confirm('Delete this topic list? Classes following it lose their ticks for it.')">Delete list</button>
        </div>
    </form>

<?php endif ?>
