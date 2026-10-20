<h1>Settings</h1>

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
