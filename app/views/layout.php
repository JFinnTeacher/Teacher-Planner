<?php
// Menu: a page => label, or a group name => [page => label] shown as a drop-down.
$menu = [
    'home' => 'Today',
    'week' => 'Week',
    'Setup' => ['periods' => 'Periods', 'classes' => 'Classes', 'students' => 'Students', 'timetable' => 'Timetable'],
    'settings' => 'Settings',
];
$currentPage = $_GET['page'] ?? 'home';
$accent = setting('accent', DEFAULT_ACCENT);
?>
<!doctype html>
<html lang="en-IE" data-theme="<?= e(setting('theme', 'light')) ?>" style="--accent: <?= e(valid_hex($accent) ? $accent : DEFAULT_ACCENT) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e(url('home')) ?>"><?= e(APP_NAME) ?></a>
    <nav>
        <?php foreach ($menu as $key => $item): ?>
            <?php if (is_array($item)): ?>
                <details class="menu <?= isset($item[$currentPage]) ? 'current' : '' ?>">
                    <summary><?= e($key) ?></summary>
                    <div class="menu-items">
                        <?php foreach ($item as $page => $label): ?>
                            <a href="<?= e(url($page)) ?>" class="<?= $currentPage === $page ? 'current' : '' ?>"><?= e($label) ?></a>
                        <?php endforeach ?>
                    </div>
                </details>
            <?php else: ?>
                <a href="<?= e(url($key)) ?>" class="<?= $currentPage === $key ? 'current' : '' ?>"><?= e($item) ?></a>
            <?php endif ?>
        <?php endforeach ?>
    </nav>
    <?php if (current_user()): ?>
        <span class="user"><?= e(current_user()) ?></span>
    <?php elseif (IS_LOCAL): ?>
        <span class="user local">Local</span>
    <?php endif ?>
</header>
<main>
    <?php $flash = ['saved' => 'Saved.', 'deleted' => 'Deleted.', 'imported' => 'Students added.'][$_GET['msg'] ?? ''] ?? null ?>
    <?php if ($flash): ?><p class="flash"><?= e($flash) ?></p><?php endif ?>
    <?= $content ?>
</main>
<script>
    // Close an open drop-down menu when clicking anywhere else.
    document.addEventListener('click', function (event) {
        document.querySelectorAll('details.menu[open]').forEach(function (menu) {
            if (!menu.contains(event.target)) menu.removeAttribute('open');
        });
    });
</script>
</body>
</html>
