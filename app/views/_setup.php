<?php // Shown on Today and Week until the timetable has a class in it. $what = 'day' or 'week'. ?>
<div class="card">
    <h2>Set up</h2>
    <p>Your <?= e($what) ?> appears here once the timetable is filled in.</p>
    <ol>
        <li><a href="<?= e(url('periods')) ?>">Periods</a>: check your bell schedule.</li>
        <li><a href="<?= e(url('classes')) ?>">Classes</a>: add the classes you teach.</li>
        <li><a href="<?= e(url('timetable')) ?>">Timetable</a>: place each class in the weekly grid.</li>
    </ol>
</div>
