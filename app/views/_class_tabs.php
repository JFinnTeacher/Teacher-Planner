<?php
// The sections of one class's records. Needs $class (with id) and $tab (the current section's page).
// More tabs (Topics) are added here as they're built. CBAs only show for Junior Cycle classes.
$classTabs = ['students' => 'Students', 'homework' => 'Homework', 'projects' => 'Projects', 'exams' => 'Exams'];
if (has_cbas($class)) {
    $classTabs['cbas'] = 'CBAs';
}
$classTabs['notes'] = 'Notes';
?>
<nav class="tabs" aria-label="<?= e($class['name']) ?> records">
    <?php foreach ($classTabs as $tabPage => $label): ?>
        <a href="<?= e(url($tabPage, ['class' => $class['id']])) ?>"<?= $tab === $tabPage ? ' class="current" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach ?>
</nav>
