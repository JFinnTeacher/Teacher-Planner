<?php
// Title, date and elements of a project or exam. Needs $form, $kind and $setupButton.
// Saved elements post as el[id][…]; new rows as new[i][…].
$newIndex = 0;
?>
<input type="hidden" name="action" value="setup">
<div class="fields">
    <label>Title <input name="title" value="<?= e($form['title']) ?>" required placeholder="<?= e($kind['example']) ?>"></label>
    <label>Date <input type="date" name="date" value="<?= e($form['date']) ?>"></label>
</div>

<table class="table elements">
    <thead>
        <tr><th>Element</th><th>Marked out of</th><th><?= array_filter($form['elements'], fn($el) => $el['id']) ? 'Remove' : '' ?></th></tr>
    </thead>
    <tbody>
        <?php foreach ($form['elements'] as $el):
            $n = $el['id'] ? 'el[' . (int) $el['id'] . ']' : 'new[' . $newIndex++ . ']'; ?>
            <tr>
                <td><input name="<?= $n ?>[name]" value="<?= e($el['name']) ?>" placeholder="e.g. Written"></td>
                <td><input name="<?= $n ?>[out_of]" value="<?= e($el['out_of']) ?>" inputmode="decimal" class="mark" placeholder="e.g. 100"></td>
                <td><?php if ($el['id']): ?><input type="checkbox" name="<?= $n ?>[remove]" value="1" <?= !empty($el['remove']) ? 'checked' : '' ?> aria-label="Remove <?= e($el['name']) ?>"><?php endif ?></td>
            </tr>
        <?php endforeach ?>
        <tr class="new-row" data-next="<?= $newIndex ?>">
            <td><input name="new[<?= $newIndex ?>][name]" placeholder="Another element (optional)"></td>
            <td><input name="new[<?= $newIndex ?>][out_of]" inputmode="decimal" class="mark"></td>
            <td></td>
        </tr>
    </tbody>
</table>
<p class="muted small">Leave the name blank for a single mark. Empty rows are ignored.</p>
<div class="buttons">
    <button class="primary" name="action" value="setup"><?= e($setupButton) ?></button>
    <button type="button" class="add-element">Add another element</button>
</div>

<script>
    // "Add another element": copy the empty last row with the next number.
    document.currentScript.closest('form').querySelector('.add-element').addEventListener('click', function () {
        var body = this.closest('form').querySelector('table.elements tbody');
        var last = body.querySelector('tr.new-row:last-child');
        var next = Number(last.dataset.next) + 1;
        var row = last.cloneNode(true);
        row.dataset.next = next;
        row.querySelectorAll('input').forEach(function (input) {
            input.name = input.name.replace(/new\[\d+\]/, 'new[' + next + ']');
            input.value = '';
        });
        body.appendChild(row);
        row.querySelector('input').focus();
    });
</script>
