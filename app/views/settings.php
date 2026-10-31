<h1>Settings</h1>

<?php require __DIR__ . '/_errors.php' ?>

<form method="post" class="card">
    <h2>Appearance</h2>
    <fieldset class="choices">
        <legend>Mode</legend>
        <?php foreach (THEMES as $value => $label): ?>
            <label><input type="radio" name="theme" value="<?= e($value) ?>" <?= $theme === $value ? 'checked' : '' ?>> <?= e($label) ?></label>
        <?php endforeach ?>
    </fieldset>
    <fieldset class="choices">
        <legend>Palette</legend>
        <?php foreach (PALETTES as $value => $label): ?>
            <label class="palette-choice">
                <input type="radio" name="palette" value="<?= e($value) ?>" <?= $palette === $value ? 'checked' : '' ?>>
                <span class="palette-strip" data-palette="<?= e($value) ?>" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></span>
                <?= e($label) ?>
            </label>
        <?php endforeach ?>
    </fieldset>
    <div class="buttons">
        <button name="action" value="appearance" class="primary">Save appearance</button>
    </div>
</form>

<form method="post" class="card" id="colours">
    <h2>Class colours</h2>
    <p class="muted">Tick the colours to offer when you add or edit a class. A colour that's in use stays ticked.</p>
    <div class="colour-grid">
        <?php foreach (CLASS_COLOURS as $slug => $c): $used = (int) ($colourUse[$slug] ?? 0) ?>
            <label class="colour-tile">
                <span class="swatch big" style="background: <?= e($c['hex']) ?>"></span>
                <span>
                    <input type="checkbox" name="offer[]" value="<?= e($slug) ?>"
                        <?= $used || in_array($slug, $offered, true) ? 'checked' : '' ?> <?= $used ? 'disabled' : '' ?>>
                    <?= e($c['name']) ?>
                </span>
                <span class="muted small"><?= $used ? $used . ' class' . ($used === 1 ? '' : 'es') : 'Unused' ?></span>
            </label>
        <?php endforeach ?>
    </div>
    <div class="buttons">
        <button name="action" value="colours" class="primary">Save colours</button>
    </div>
</form>

<section class="card">
    <h2>App updates</h2>
    <p class="muted">Make changes on your laptop, commit and push to GitHub, then update here.</p>

    <?php if ($version): ?>
        <dl class="facts">
            <dt>Live version</dt>
            <dd><code><?= e($version['hash']) ?></code> <?= e($version['message']) ?></dd>
            <dt>Committed</dt>
            <dd><?= e(date('D j M Y, H:i', strtotime($version['date']))) ?></dd>
            <dt>Branch</dt>
            <dd><?= e($version['branch']) ?></dd>
        </dl>
    <?php else: ?>
        <p class="warn">Can't read the version: this folder isn't a git clone, or git isn't available.</p>
    <?php endif ?>

    <?php if (IS_LOCAL): ?>
        <p class="warn">Running locally: the buttons only work on the server.</p>
    <?php endif ?>

    <form method="post" class="buttons">
        <button name="action" value="check">Check for updates</button>
        <button name="action" value="update" class="primary">Update app</button>
    </form>

    <?php if ($result): ?>
        <div class="result <?= $result['ok'] ? 'ok' : 'fail' ?>">
            <h3><?= e($result['title']) ?></h3>
            <?php if (!empty($result['commits'])): ?>
                <ul class="commits">
                    <?php foreach ($result['commits'] as $c): ?>
                        <li><code><?= e($c['hash']) ?></code> <?= e($c['message']) ?>
                            <span class="muted"><?= e(date('j M, H:i', strtotime($c['date']))) ?></span></li>
                    <?php endforeach ?>
                </ul>
            <?php endif ?>
            <?php if ($result['output'] !== ''): ?>
                <pre><?= e($result['output']) ?></pre>
            <?php endif ?>
        </div>
    <?php endif ?>
</section>
