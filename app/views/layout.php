<!doctype html>
<html lang="en-IE">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= e(url('home')) ?>"><?= e(APP_NAME) ?></a>
    <nav>
        <a href="<?= e(url('home')) ?>">Home</a>
        <a href="<?= e(url('settings')) ?>">Settings</a>
    </nav>
    <?php if (current_user()): ?>
        <span class="user"><?= e(current_user()) ?></span>
    <?php elseif (IS_LOCAL): ?>
        <span class="user local">Local</span>
    <?php endif ?>
</header>
<main>
    <?= $content ?>
</main>
</body>
</html>
