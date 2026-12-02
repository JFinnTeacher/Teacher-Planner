<?php $now = new DateTimeImmutable() ?>
<section class="today-widget" aria-label="Today">
    <div>
        <div class="today-day" id="today-day"><?= e($now->format('l')) ?></div>
        <div class="today-date" id="today-date"><?= e($now->format('j F Y')) ?></div>
    </div>
    <time class="today-time" id="today-time" datetime="<?= e($now->format('H:i')) ?>"><?= e($now->format('H:i')) ?></time>
</section>
<script>
    // Keep the day, date and time current while the page is open (the server filled them in on load).
    (function () {
        var day = document.getElementById('today-day'), date = document.getElementById('today-date'), time = document.getElementById('today-time');
        function tick() {
            var now = new Date();
            day.textContent = now.toLocaleDateString('en-IE', { weekday: 'long' });
            date.textContent = now.toLocaleDateString('en-IE', { day: 'numeric', month: 'long', year: 'numeric' });
            var hhmm = now.toLocaleTimeString('en-IE', { hour: '2-digit', minute: '2-digit', hour12: false });
            time.textContent = hhmm;
            time.setAttribute('datetime', hhmm);
        }
        tick();
        setInterval(tick, 1000);
    })();
</script>

<?php if ($classes): ?>
    <section class="card to-check" aria-labelledby="to-check-heading">
        <h2 id="to-check-heading">Homework to check <?php if ($toCheck): ?><span class="count"><?= count($toCheck) ?></span><?php endif ?></h2>
        <?php if (!$toCheck): ?>
            <p class="muted">All caught up: nothing due is waiting to be checked.</p>
        <?php endif ?>
        <?php
        // One table per group. $days is negative for past dates, positive for future ones.
        $homeworkTable = function (array $list) { ?>
            <table class="table">
                <thead>
                    <tr><th>Homework</th><th>Class</th><th>Due</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $h):
                        $diff = (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($h['due']));
                        $days = $diff->invert ? -$diff->days : $diff->days;
                        $when = match (true) {
                            $days === 0 => 'today', $days === -1 => 'yesterday', $days === 1 => 'tomorrow',
                            $days < 0 => -$days . ' days ago', default => "in $days days",
                        }; ?>
                        <tr>
                            <td><a href="<?= e(url('homework', ['class' => $h['class_id'], 'hw' => $h['id']])) ?>"><?= e($h['title']) ?></a></td>
                            <td><span class="swatch" style="background: <?= e(colour_hex($h['colour'])) ?>"></span> <?= e($h['class_name']) ?></td>
                            <td>
                                <?= e(date('D j M', strtotime($h['due']))) ?>
                                <span class="muted small">· <?= $h['due_date'] === '' ? 'set ' : '' ?><?= e($when) ?></span>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        <?php };
        if ($toCheck) $homeworkTable($toCheck);
        if ($comingUp): ?>
            <h3>Coming up <span class="count"><?= count($comingUp) ?></span></h3>
            <?php $homeworkTable($comingUp) ?>
        <?php endif ?>
    </section>
<?php endif ?>

<h1>My classes</h1>

<?php if (!$classes): ?>
    <div class="card">
        <p>No classes yet.</p>
        <ol>
            <li><a href="<?= e(url('classes')) ?>">Classes</a>: add each class you teach.</li>
            <li><a href="<?= e(url('students')) ?>">Students</a>: paste or import each class list.</li>
        </ol>
    </div>
<?php else: ?>
    <div class="class-cards">
        <?php foreach ($classes as $c): ?>
            <a class="class-card" href="<?= e(url('students', ['class' => $c['id']])) ?>"
               style="--class-colour: <?= e(colour_hex($c['colour'])) ?>">
                <strong><?= e($c['name']) ?></strong>
                <span class="muted small"><?= e(implode(' · ', array_filter([$c['subject'], $c['year_group']]))) ?></span>
                <span class="small"><?= (int) $c['student_count'] ?> student<?= (int) $c['student_count'] === 1 ? '' : 's' ?></span>
            </a>
        <?php endforeach ?>
    </div>
<?php endif ?>
