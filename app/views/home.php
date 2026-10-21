<?php
$dayLabel = [-1 => 'Yesterday', 0 => 'Today', 1 => 'Tomorrow'][$daysAway] ?? null;
// 'HH:MM' as '8:20 am'
$time = fn(string $t) => strtolower(date('g:i a', strtotime($t)));
?>
<div class="page-head">
    <h1><?= e($day->format('l j F')) ?></h1>
    <?php if ($dayLabel): ?><span class="muted"><?= e($dayLabel) ?></span><?php endif ?>
    <nav class="date-nav" aria-label="Change day">
        <a class="button" href="<?= e(url('home', ['date' => $prevDay->format('Y-m-d')])) ?>" aria-label="Previous day">‹</a>
        <?php if ($daysAway !== 0): ?>
            <a class="button" href="<?= e(url('home')) ?>">Today</a>
        <?php endif ?>
        <a class="button" href="<?= e(url('home', ['date' => $nextDay->format('Y-m-d')])) ?>" aria-label="Next day">›</a>
        <a class="button" href="<?= e(url('week', ['week' => $day->format('Y-m-d')])) ?>">Week</a>
    </nav>
</div>

<?php if (!$hasTimetable): ?>
    <div class="card">
        <h2>Set up</h2>
        <p>Your day appears here once the timetable is filled in.</p>
        <ol>
            <li><a href="<?= e(url('periods')) ?>">Periods</a>: check your bell schedule.</li>
            <li><a href="<?= e(url('classes')) ?>">Classes</a>: add the classes you teach.</li>
            <li><a href="<?= e(url('timetable')) ?>">Timetable</a>: place each class in the weekly grid.</li>
        </ol>
    </div>
<?php else: ?>
    <div class="card day">
        <?php foreach ($blocks as $b): $p = $b['period']; $slot = $b['slot'];
            $isNow = $now !== null && $p['start_time'] <= $now && $now < $b['end_time']; ?>
            <div class="day-row <?= $p['is_break'] ? 'is-break' : '' ?> <?= $isNow ? 'now' : '' ?>">
                <div class="time"><?= e($time($p['start_time'])) ?></div>
                <?php if ($slot): ?>
                    <div class="what lesson-bar" style="--class-colour: <?= e(colour_hex($slot['colour'])) ?>">
                        <div>
                            <strong><?= e($slot['name']) ?></strong>
                            <span class="meta"><?= e(implode(' · ', array_filter([
                                $slot['subject'], $b['rooms'] ? 'Rm ' . implode(' / ', $b['rooms']) : '',
                            ]))) ?></span>
                        </div>
                        <div class="muted small">
                            <?= e($p['name']) ?><?= $b['span'] > 1 ? ' · Double' : '' ?> · <?= e($time($p['start_time'])) ?> to <?= e($time($b['end_time'])) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="what">
                        <strong><?= e($p['name']) ?></strong>
                        <?php if (!$p['is_break']): ?><div class="muted">Free</div><?php endif ?>
                    </div>
                <?php endif ?>
                <?php if ($isNow): ?><span class="now-tag">Now</span><?php endif ?>
            </div>
        <?php endforeach ?>
    </div>
<?php endif ?>
