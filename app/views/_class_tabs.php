<?php
// The sections of one class's records. Needs $class (with id) and $tab (the current section's page).
// More tabs (CBAs, Topics) are added here as they're built.
$classTabs = ['students' => 'Students', 'homework' => 'Homework', 'projects' => 'Projects', 'exams' => 'Exams'];
?>
<nav class="tabs" aria-label="<?= e($class['name']) ?> records">
    <?php foreach ($classTabs as $tabPage => $label): ?>
        <a href="<?= e(url($tabPage, ['class' => $class['id']])) ?>"<?= $tab === $tabPage ? ' class="current" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach ?>
</nav>
