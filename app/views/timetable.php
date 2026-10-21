<h1>Timetable</h1>
<p class="muted">The same every week. Pick the class for each period. For a double, put the same class in back-to-back periods.
    The room fills in with the class's usual room; change it for any period where the class is somewhere else.</p>

<?php if (!$classes): ?>
    <p class="warn">Add your <a href="<?= e(url('classes')) ?>">classes</a> first.</p>
<?php else: ?>
    <form method="post" class="card">
        <div class="table-scroll">
            <table class="table timetable">
                <thead>
                    <tr>
                        <th>Period</th>
                        <?php foreach (WEEKDAYS as $day): ?><th><?= e($day) ?></th><?php endforeach ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($periods as $p): ?>
                        <?php if ($p['is_break']): ?>
                            <tr class="is-break">
                                <td colspan="<?= count(WEEKDAYS) + 1 ?>"><?= e($p['name']) ?> <span class="muted small"><?= e($p['start_time']) ?>–<?= e($p['end_time']) ?></span></td>
                            </tr>
                            <?php continue ?>
                        <?php endif ?>
                        <tr>
                            <th class="period-name"><?= e($p['name']) ?><br><span class="muted small"><?= e($p['start_time']) ?>–<?= e($p['end_time']) ?></span></th>
                            <?php foreach (WEEKDAYS as $d => $day): $slot = $slots[$d][$p['id']] ?? null; $chosen = $slot['class_id'] ?? null; ?>
                                <td>
                                    <select name="slot[<?= $d ?>][<?= (int) $p['id'] ?>]" aria-label="<?= e($day . ' ' . $p['name']) ?>">
                                        <option value="" data-colour="" data-room="">–</option>
                                        <?php foreach ($classes as $c): ?>
                                            <option value="<?= (int) $c['id'] ?>" data-colour="<?= e(colour_hex($c['colour'])) ?>" data-room="<?= e($c['room']) ?>"
                                                <?= $chosen === $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                    <input class="room" name="room[<?= $d ?>][<?= (int) $p['id'] ?>]" value="<?= e($slot['room'] ?? '') ?>"
                                        placeholder="Room" aria-label="<?= e($day . ' ' . $p['name'] . ' room') ?>">
                                </td>
                            <?php endforeach ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <div class="buttons"><button class="primary">Save timetable</button></div>
    </form>

    <script>
        // Colour each cell with its class's colour, and update it when the choice changes.
        // Picking a class also puts its usual room in the room box (clearing the class clears it).
        document.querySelectorAll('.timetable select').forEach(function (select) {
            var room = select.parentNode.querySelector('.room');
            select.addEventListener('change', function () {
                room.value = select.selectedOptions[0].dataset.room || '';
            });
            function paint() {
                var colour = select.selectedOptions[0].dataset.colour || '';
                room.hidden = !select.value;
                select.style.background = colour;
                select.style.color = colour ? '#1f2328' : ''; // dark text on the pastel colour, even in dark mode
            }
            select.addEventListener('change', paint);
            paint();
        });
    </script>
<?php endif ?>
