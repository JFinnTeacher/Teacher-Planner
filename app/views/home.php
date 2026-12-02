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
