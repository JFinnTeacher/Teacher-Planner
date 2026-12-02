<?php
// How many students have each descriptor, per CBA (students in the class now).
$counts = [1 => [], 2 => []];
foreach ($students as $s) {
    foreach ([1, 2] as $cba) {
        $d = $results[$s['id']][$cba] ?? null;
        if ($d !== null) {
            $counts[$cba][$d] = ($counts[$cba][$d] ?? 0) + 1;
        }
    }
}
?>
<div class="page-head">
    <h1>CBAs</h1>
    <form method="get" class="class-picker">
        <input type="hidden" name="page" value="cbas">
        <span class="swatch" style="background: <?= e(colour_hex($class['colour'])) ?>"></span>
        <select name="class" onchange="this.form.submit()" aria-label="Class">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $c['id'] === $class['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
        </select>
        <noscript><button>Show</button></noscript>
    </form>
</div>

<?php $tab = 'cbas'; require __DIR__ . '/_class_tabs.php' ?>
<?php require __DIR__ . '/_errors.php' ?>

<?php if (!$students): ?>
    <p class="muted">There are no students in this class yet. <a href="<?= e(url('students', ['class' => $class['id']])) ?>">Add them on the Students tab.</a></p>
<?php else: ?>
    <form method="post" class="card table-scroll" data-autosave>
        <p class="muted small">The Junior Cycle descriptor for each student. Leave blank if not recorded yet. <span class="autosave-hint">Changes save as you go.</span></p>
        <table class="table results">
            <thead>
                <tr><th>Student</th><th>CBA 1</th><th>CBA 2</th></tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <tr data-row="<?= (int) $s['id'] ?>">
                        <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
                        <?php foreach ([1, 2] as $cba): $current = $results[$s['id']][$cba] ?? ''; ?>
                            <td>
                                <select name="r[<?= (int) $s['id'] ?>][<?= $cba ?>]" aria-label="CBA <?= $cba ?> for <?= e($s['first_name'] . ' ' . $s['last_name']) ?>">
                                    <option value=""></option>
                                    <?php foreach (CBA_DESCRIPTORS as $key => $label): ?>
                                        <option value="<?= e($key) ?>" <?= $current === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </td>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
            <tfoot id="cba-foot" data-live>
                <?php foreach (CBA_DESCRIPTORS as $key => $label): ?>
                    <tr>
                        <th><?= e($label) ?></th>
                        <td><?= (int) ($counts[1][$key] ?? 0) ?></td>
                        <td><?= (int) ($counts[2][$key] ?? 0) ?></td>
                    </tr>
                <?php endforeach ?>
            </tfoot>
        </table>
        <div class="buttons"><button class="primary">Save</button></div>
    </form>
<?php endif ?>
