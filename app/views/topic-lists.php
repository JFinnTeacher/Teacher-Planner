<?php
// Setup → Topics: master lists, or one list being edited. The edit box takes a line per topic,
// with its sub-topics indented (or starting with -) underneath.
$rows = max(14, substr_count($form['text'], "\n") + 4);
$help = 'One line per topic. Put its sub-topics on the lines below it, indented or starting with "-". '
      . 'Move lines to reorder. You can paste a whole list in at once. '
      . 'Put the learning outcomes a topic or sub-topic covers in square brackets at the end of its line, e.g. Engines [1.1, 3.2].';
$outcomeRows = max(8, substr_count($form['outcomes'], "\n") + 3);
// The learning outcomes box, the same for a new list and an existing one.
$outcomesBox = function () use ($form, $outcomeRows) { ?>
    <label class="topic-text-label"><span>Learning outcomes <span class="small">(optional)</span></span>
        <textarea name="outcomes" rows="<?= $outcomeRows ?>" class="topic-text" spellcheck="true"
                  placeholder="1.1 Understand the concepts and approaches required when solving an engineering problem&#10;1.2 Demonstrate a range of manufacturing processes&#10;2.1 …"><?= e($form['outcomes']) ?></textarea>
    </label>
    <p class="muted small">One per line, starting with its code (e.g. 1.1). See <a href="#outcomes-help">How to add learning outcomes</a> above. Codes on topics are kept even if the outcome isn't here (yet).</p>
<?php };
?>
<h1>Topics</h1>
<?php require __DIR__ . '/_errors.php' ?>

<?php if ($list === null): ?>

    <?php if ($lists): ?>
        <div class="card table-scroll">
            <table class="table">
                <thead>
                    <tr><th>Topic list</th><th>Topics</th><th>Sub-topics</th><th>Learning outcomes</th><th>Used by</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($lists as $l): ?>
                        <tr>
                            <td><a href="<?= e(url('topic-lists', ['list' => $l['id']])) ?>"><?= e($l['name']) ?></a></td>
                            <td><?= (int) $l['topics'] ?></td>
                            <td><?= (int) $l['subs'] ?></td>
                            <td><?= (int) $l['outcomes'] ?></td>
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
        <?php require __DIR__ . '/_outcomes_help.php' ?>
        <label class="topic-text-label">Topics and sub-topics
            <textarea name="text" rows="<?= $rows ?>" class="topic-text" spellcheck="true"
                      placeholder="Materials [1.4, 2.3]&#10;  - Woods&#10;  - Metals&#10;Mechanisms [1.1, 3.3]&#10;  - Levers"><?= e($form['text']) ?></textarea>
        </label>
        <p class="muted small"><?= e($help) ?></p>
        <?php $outcomesBox() ?>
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
        <?php require __DIR__ . '/_outcomes_help.php' ?>
        <label class="topic-text-label">Topics and sub-topics
            <textarea name="text" rows="<?= $rows ?>" class="topic-text" spellcheck="true"><?= e($form['text']) ?></textarea>
        </label>
        <p class="muted small"><?= e($help) ?> Renaming or removing a line a class has ticked off removes that tick; you'll be asked first. Changing only the codes in [ ] keeps the ticks.</p>
        <?php $outcomesBox() ?>

        <?php if ($unknownCodes): ?>
            <div class="callout-note" id="unknown-codes">
                <p><strong>Codes not in the Learning outcomes box<?= $outcomes ? '' : ' yet' ?>.</strong>
                    They're saved on the topics and will link up once the outcomes are added<?= $outcomes ? '. Check for typos' : ': paste the outcomes into the box above' ?>.</p>
                <ul class="small">
                    <?php foreach ($unknownCodes as $title => $codes): ?>
                        <li><?= e($title) ?>: <?= e(implode(', ', $codes)) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>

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
