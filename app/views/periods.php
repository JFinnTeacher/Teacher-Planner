<h1>Periods</h1>
<p class="muted">Your bell schedule, sorted by start time. Breaks show in the timetable but can't hold a class.</p>

<?php require __DIR__ . '/_errors.php' ?>

<form method="post" class="card">
    <table class="table">
        <thead>
            <tr><th>Name</th><th>Start</th><th>End</th><th>Break</th><th>Remove</th></tr>
        </thead>
        <tbody>
            <?php foreach ($periods as $p): $n = 'periods[' . (int) $p['id'] . ']'; ?>
                <tr class="<?= $p['is_break'] ? 'is-break' : '' ?>">
                    <td><input name="<?= $n ?>[name]" value="<?= e($p['name']) ?>" required></td>
                    <td><input type="time" name="<?= $n ?>[start_time]" value="<?= e($p['start_time']) ?>" required></td>
                    <td><input type="time" name="<?= $n ?>[end_time]" value="<?= e($p['end_time']) ?>" required></td>
                    <td><input type="checkbox" name="<?= $n ?>[is_break]" value="1" <?= $p['is_break'] ? 'checked' : '' ?>></td>
                    <td><input type="checkbox" name="<?= $n ?>[remove]" value="1" <?= !empty($p['remove']) ? 'checked' : '' ?>></td>
                </tr>
            <?php endforeach ?>
            <tr class="new-row">
                <td><input name="new[name]" value="<?= e($new['name']) ?>" placeholder="Add a period…"></td>
                <td><input type="time" name="new[start_time]" value="<?= e($new['start_time']) ?>"></td>
                <td><input type="time" name="new[end_time]" value="<?= e($new['end_time']) ?>"></td>
                <td><input type="checkbox" name="new[is_break]" value="1" <?= $new['is_break'] ? 'checked' : '' ?>></td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <p class="muted small">To add a period, fill in the last row. Removing a period also removes it from the timetable.</p>
    <div class="buttons"><button class="primary">Save periods</button></div>
</form>
