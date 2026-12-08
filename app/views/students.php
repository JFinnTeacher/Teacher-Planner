<div class="page-head">
    <h1>Students</h1>
    <form method="get" class="class-picker">
        <input type="hidden" name="page" value="students">
        <?php if ($class): ?>
            <span class="swatch" style="background: <?= e(colour_hex($class['colour'])) ?>"></span>
        <?php endif ?>
        <select name="class" onchange="this.form.submit()" aria-label="Class">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $class && $c['id'] === $class['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
            <option value="all" <?= $showAll ? 'selected' : '' ?>>All students</option>
        </select>
        <noscript><button>Show</button></noscript>
    </form>
</div>

<?php if ($class): $tab = 'students'; require __DIR__ . '/_class_tabs.php'; endif ?>

<div class="card">
    <h2>
        <?= $showAll ? 'All students' : e($class['name']) ?>
        <span class="muted small"><?= count($students) ?> student<?= count($students) === 1 ? '' : 's' ?></span>
    </h2>
    <?php if ($showAll): ?>
        <nav class="tabs" aria-label="Which students">
            <?php foreach (STUDENT_VIEWS as $key => $v): ?>
                <a href="<?= e(url('students', ['class' => 'all'] + ($key !== 'current' ? ['show' => $key] : []))) ?>"
                   class="<?= $show === $key ? 'current' : '' ?>"><?= e($v['label']) ?> <span class="muted small"><?= $viewCounts[$key] ?></span></a>
            <?php endforeach ?>
        </nav>
        <p class="muted small">
            <?php if ($show === 'archived'): ?>
                Students who have left. They're hidden from class lists and import matching until restored (open a student to restore them).
            <?php else: ?>
                Click a name to see the student's records, or to fix their name, archive or delete them.
                Students are added to classes in <a href="<?= e(url('classes')) ?>">Setup → Classes</a> (Edit a class).
            <?php endif ?>
        </p>
    <?php endif ?>

    <?php if ($students): ?>
        <table class="table student-list">
            <thead>
                <tr><th>Student</th><th><?= $showAll ? 'Classes' : 'Also in' ?></th><th>Note</th></tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= student_link($s, $class['id'] ?? null) ?></td>
                        <td class="muted small"><?= $s['classes'] !== '' ? e($s['classes']) : '–' ?></td>
                        <td class="muted"><?= e($s['note']) ?></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="muted">No students here.</p>
    <?php endif ?>

    <?php if ($class): ?>
        <div class="buttons">
            <a class="button" href="<?= e(url('classes', ['edit' => $class['id']])) ?>#students">Add or remove students</a>
        </div>
    <?php endif ?>
</div>
