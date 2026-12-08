<?php
// Menu (left sidebar): a page => label, or a group name => [page => label] shown as a section that folds up.
$menu = [
    'home' => 'My classes',
    'Setup' => ['classes' => 'Classes', 'students' => 'Students', 'topic-lists' => 'Topics'],
    'settings' => 'Settings',
    'About' => ['about' => 'About', 'updates' => 'App updates'],
];
$currentPage = $_GET['page'] ?? 'home';
$palette = setting('palette', 'blue');
$navLink = fn(string $page, string $label) => '<a href="' . e(url($page)) . '"'
    . ($currentPage === $page ? ' class="current" aria-current="page"' : '') . '>' . e($label) . '</a>';
?>
<!doctype html>
<html lang="en-IE" data-theme="<?= e(setting('theme', 'light')) ?>" data-palette="<?= e(isset(PALETTES[$palette]) ? $palette : 'blue') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
    <script src="<?= e(asset('autosave.js')) ?>" defer></script>
    <script>
        // Open or close the menu before the page draws, so it doesn't flicker. Each laptop remembers
        // its own choice; with none saved, it starts open on wide windows and closed on narrow ones.
        (function () {
            var saved = localStorage.getItem('nav');
            if (saved === 'closed' || (saved === null && window.innerWidth < 800)) {
                document.documentElement.classList.add('nav-closed');
            }
        })();
    </script>
</head>
<body>
<header class="topbar">
    <button type="button" class="nav-toggle" aria-controls="sidenav" aria-label="Show or hide the menu">☰</button>
    <a class="brand" href="<?= e(url('home')) ?>"><?= e(APP_NAME) ?></a>
    <div class="header-info"><!-- room for more later (e.g. term week, next lesson) --></div>
    <?php if (current_user()): ?>
        <span class="user"><?= e(current_user()) ?></span>
    <?php elseif (IS_LOCAL): ?>
        <span class="user">Local</span>
    <?php endif ?>
</header>
<div class="shell">
    <nav class="sidenav" id="sidenav" aria-label="Main menu">
        <?php foreach ($menu as $key => $item): ?>
            <?php if (is_array($item)): ?>
                <details class="nav-group" data-group="<?= e($key) ?>" open>
                    <summary><?= e($key) ?></summary>
                    <?php foreach ($item as $page => $label): ?><?= $navLink($page, $label) ?><?php endforeach ?>
                </details>
            <?php else: ?>
                <?= $navLink($key, $item) ?>
            <?php endif ?>
        <?php endforeach ?>
        <a class="nav-version" href="<?= e(url('about')) ?>" title="About <?= e(APP_NAME) ?>">Version <?= e(APP_VERSION) ?> · © <?= e(APP_AUTHOR) ?></a>
    </nav>
    <main>
        <?php $flash = ['saved' => 'Saved.', 'deleted' => 'Deleted.', 'imported' => 'Students added.',
                       'archived' => 'Archived. See them under Archived.', 'restored' => 'Restored.'][$_GET['msg'] ?? ''] ?? null ?>
        <?php if ($flash): ?><p class="flash"><?= e($flash) ?></p><?php endif ?>
        <?= $content ?>
    </main>
</div>
<script>
    (function () {
        var root = document.documentElement;
        var toggle = document.querySelector('.nav-toggle');
        function show() { toggle.setAttribute('aria-expanded', String(!root.classList.contains('nav-closed'))); }
        toggle.addEventListener('click', function () {
            root.classList.toggle('nav-closed');
            localStorage.setItem('nav', root.classList.contains('nav-closed') ? 'closed' : 'open');
            show();
        });
        show();

        // Remember which menu sections are folded up. A section holding the current page always opens.
        document.querySelectorAll('.nav-group').forEach(function (group) {
            var key = 'nav-group-' + group.dataset.group;
            if (localStorage.getItem(key) === 'closed' && !group.querySelector('.current')) group.open = false;
            group.addEventListener('toggle', function () {
                localStorage.setItem(key, group.open ? 'open' : 'closed');
            });
        });
    })();
</script>
</body>
</html>
