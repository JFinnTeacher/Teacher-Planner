<?php
$weekLabel = [-1 => 'Last week', 0 => 'This week', 1 => 'Next week'][$weeksAway] ?? null;
?>
<div class="page-head">
    <h1>Week of <?= e($monday->format('j F Y')) ?></h1>
    <?php if ($weekLabel): ?><span class="muted"><?= e($weekLabel) ?></span><?php endif ?>
    <nav class="date-nav" aria-label="Change week">
        <a class="button" href="<?= e(url('week', ['week' => $monday->modify('-7 days')->format('Y-m-d')])) ?>">‹ Previous</a>
        <?php if ($weeksAway !== 0): ?>
            <a class="button" href="<?= e(url('week', ['week' => $today->format('Y-m-d')])) ?>">This week</a>
        <?php endif ?>
        <a class="button" href="<?= e(url('week', ['week' => $monday->modify('+7 days')->format('Y-m-d')])) ?>">Next ›</a>
    </nav>
</div>

<?php if (!$hasTimetable): ?>
    <div class="card">
        <h2>Set up</h2>
        <p>Your week appears here once the timetable is filled in.</p>
        <ol>
            <li><a href="<?= e(url('periods')) ?>">Periods</a>: check your bell schedule.</li>
            <li><a href="<?= e(url('classes')) ?>">Classes</a>: add the classes you teach.</li>
            <li><a href="<?= e(url('timetable')) ?>">Timetable</a>: place each class in the weekly grid.</li>
        </ol>
    </div>
<?php else: ?>
    <div class="card table-scroll">
        <table class="week">
            <thead>
                <tr>
                    <th class="period-col"><span class="visually-hidden">Period</span></th>
                    <?php foreach ($days as $d => $date): ?>
                        <th class="<?= $date == $today ? 'today' : '' ?>">
                            <?= e(WEEKDAYS[$d]) ?><br><span class="muted small"><?= e($date->format('j M')) ?></span>
                        </th>
                    <?php endforeach ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($periods as $i => $p): ?>
                    <?php if ($p['is_break']): ?>
                        <tr class="is-break">
                            <td colspan="<?= count($days) + 1 ?>"><?= e($p['name']) ?> <span class="small"><?= e($p['start_time']) ?>–<?= e($p['end_time']) ?></span></td>
                        </tr>
                        <?php continue ?>
                    <?php endif ?>
                    <tr>
                        <th class="period-col"><?= e($p['name']) ?><br><span class="muted small"><?= e($p['start_time']) ?>–<?= e($p['end_time']) ?></span></th>
                        <?php foreach ($days as $d => $date): ?>
                            <?php if (!array_key_exists($i, $cells[$d])) continue; // part of a double above ?>
                            <?php $cell = $cells[$d][$i];
                                $isNow = $date == $today && $p['start_time'] <= $now && $now < $cell['end_time'];
                                $todayClass = ($date == $today ? 'today' : '') . ($isNow ? ' now' : ''); ?>
                            <?php if (!$cell['slot']): ?>
                                <td class="free <?= $todayClass ?>"></td>
                            <?php else: $slot = $cell['slot']; $rooms = $cell['rooms']; ?>
                                <td class="lesson <?= $todayClass ?>" style="background: <?= e(colour_hex($slot['colour'])) ?>"
                                    <?= $cell['span'] > 1 ? 'rowspan="' . $cell['span'] . '"' : '' ?>>
                                    <?php if ($isNow): ?><span class="now-tag">Now</span><?php endif ?>
                                    <strong><?= e($slot['name']) ?></strong>
                                    <?php if ($cell['span'] > 1): ?><span class="tag">Double</span><?php endif ?>
                                    <?php if ($rooms): ?><span class="small">Room <?= e(implode(' / ', $rooms)) ?></span><?php endif ?>
                                </td>
                            <?php endif ?>
                        <?php endforeach ?>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
