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
    <label class="inline-field">
        Accent colour
        <input type="color" name="accent" value="<?= e($accent) ?>" list="accent-presets">
        <span class="muted small">Used for links, buttons and the menu.</span>
    </label>
    <datalist id="accent-presets">
        <?php foreach (['#2f6f5e', '#2b5fad', '#6b4fa3', '#b4533b', '#a0306a', '#3d7a2a', '#4a5560'] as $preset): ?>
            <option value="<?= $preset ?>"></option>
        <?php endforeach ?>
    </datalist>
    <div class="buttons">
        <button name="action" value="appearance" class="primary">Save appearance</button>
    </div>
</form>

<form method="post" class="card" id="colours">
    <h2>Class colours</h2>
    <p class="muted">The colours offered when you add or edit a class. A colour that's in use can't be removed.</p>
    <table class="table">
        <thead>
            <tr><th>Colour</th><th>Name</th><th>Used by</th><th>Remove</th></tr>
        </thead>
        <tbody>
            <?php foreach ($colourRows as $c): $n = 'colours[' . e($c['slug']) . ']'; ?>
                <tr>
                    <td><input type="color" name="<?= $n ?>[hex]" value="<?= e(valid_hex($c['hex']) ? $c['hex'] : '#dddddd') ?>"></td>
                    <td><input name="<?= $n ?>[name]" value="<?= e($c['name']) ?>" required></td>
                    <td class="muted"><?= $c['used'] ? (int) $c['used'] . ' class' . ($c['used'] == 1 ? '' : 'es') : '–' ?></td>
                    <td><input type="checkbox" name="<?= $n ?>[remove]" value="1" <?= !empty($c['remove']) ? 'checked' : '' ?> <?= $c['used'] ? 'disabled title="In use"' : '' ?>></td>
                </tr>
            <?php endforeach ?>
            <tr class="new-row">
                <td><input type="color" name="new[hex]" value="<?= e(valid_hex($newColour['hex']) ? $newColour['hex'] : '#dddddd') ?>"></td>
                <td><input name="new[name]" value="<?= e($newColour['name']) ?>" placeholder="Add a colour…"></td>
                <td></td><td></td>
            </tr>
        </tbody>
    </table>
    <p class="muted small">To add a colour, pick it and give it a name in the last row.</p>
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
