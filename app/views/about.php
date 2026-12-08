<?php
// About: see app/pages/about.php. Version details and copyright come from the constants in app/bootstrap.php.
$sourceLabel = preg_replace('#^https?://#', '', APP_SOURCE_URL);
$external = 'target="_blank" rel="noopener noreferrer"';
?>
<h1>About</h1>

<section class="card">
    <p class="about-title"><strong><?= e(APP_NAME) ?></strong> <span class="about-version">Version <?= e(APP_VERSION) ?></span></p>
    <p class="muted">A record keeper for a teacher's classes: class lists, homework, projects, exams, CBAs, topics with learning outcomes, and notes, in one place.</p>
    <dl class="facts">
        <dt>Version</dt>
        <dd><?= e(APP_VERSION) ?>, released <?= e(date('j F Y', strtotime(APP_RELEASED))) ?></dd>
        <dt>Database</dt>
        <dd>Version <?= (int) $about['database'] ?> · <?= e(number_format($about['db_size'] / 1024, 0)) ?> KB</dd>
        <?php if (IS_LOCAL): // on this laptop, handy to know where the data lives; on the server it's in the setup notes ?>
            <dt>Data file</dt>
            <dd><code><?= e($about['db_file']) ?></code></dd>
        <?php endif ?>
        <?php if (APP_SOURCE_URL !== ''): ?>
            <dt>Source code</dt>
            <dd><a href="<?= e(APP_SOURCE_URL) ?>" <?= $external ?>><?= e($sourceLabel) ?></a> on GitHub</dd>
        <?php endif ?>
    </dl>
</section>

<?php if ($about['changes']): ?>
    <section class="card">
        <h2>What's new in <?= e($about['changes']['heading']) ?></h2>
        <div class="about-changes">
            <?php $inList = false; foreach ($about['changes']['lines'] as $line): ?>
                <?php if ($line['bullet'] && !$inList): $inList = true; ?><ul><?php elseif (!$line['bullet'] && $inList): $inList = false; ?></ul><?php endif ?>
                <?php if ($line['bullet']): ?><li><?= e($line['text']) ?></li><?php else: ?><p><?= e($line['text']) ?></p><?php endif ?>
            <?php endforeach ?>
            <?php if ($inList): ?></ul><?php endif ?>
        </div>
        <p class="muted small">
            The full history is in CHANGELOG.md, in the app's folder<?php if (APP_SOURCE_URL !== ''): ?>
            or <a href="<?= e(APP_SOURCE_URL) ?>/blob/main/CHANGELOG.md" <?= $external ?>>on GitHub</a><?php endif ?>.
        </p>
    </section>
<?php endif ?>

<section class="card">
    <h2>Built with</h2>
    <table class="table tech-list">
        <tbody>
            <tr>
                <th><a href="https://www.php.net/" <?= $external ?>>PHP</a></th>
                <td>Runs the app: every page is made on the server. Plain PHP, no framework.</td>
                <td class="muted small">Running <?= e($about['php']) ?></td>
            </tr>
            <tr>
                <th><a href="https://www.sqlite.org/" <?= $external ?>>SQLite</a></th>
                <td>The database: all the records in a single file, through PHP's built-in PDO. No database server needed.</td>
                <td class="muted small">Running <?= e($about['sqlite']) ?></td>
            </tr>
            <tr>
                <th>HTML and CSS</th>
                <td>Plain HTML forms and one stylesheet, with light and dark modes and the computer's own fonts.</td>
                <td></td>
            </tr>
            <tr>
                <th>JavaScript</th>
                <td>A little plain JavaScript for saving as you type and working out totals live. No libraries.</td>
                <td></td>
            </tr>
            <tr>
                <th><a href="https://git-scm.com/" <?= $external ?>>Git</a> and <a href="https://github.com/" <?= $external ?>>GitHub</a></th>
                <td>Version history, and where updates come from.</td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <p class="muted small">No build step and nothing downloaded from package managers: the app is the files you see.</p>
</section>

<section class="card">
    <h2>Copyright</h2>
    <p>© <?= e(APP_COPYRIGHT_YEARS) ?> <?= e(APP_AUTHOR) ?>.
        <?php if (APP_LICENCE === ''): ?>
            All rights reserved.
        <?php else: ?>
            Released under the <?= e(APP_LICENCE) ?> licence<?php if (APP_SOURCE_URL !== ''): ?>
            (<a href="<?= e(APP_SOURCE_URL) ?>/blob/main/LICENSE" <?= $external ?>>read it</a>)<?php endif ?>.
        <?php endif ?>
    </p>
    <?php if (APP_LICENCE === 'MIT'): ?>
        <p class="muted small">
            In short: anyone may use, copy, change and share the app, free of charge, as long as the copyright notice and
            licence go with it. It comes with no warranty. The full text is in the LICENSE file, in the app's folder.
        </p>
    <?php endif ?>
    <p class="muted small">
        PHP is distributed under the PHP License, and SQLite is in the public domain. Their copyrights belong to their own authors.
    </p>
    <p class="muted small">Student records stay in this app's own database: nothing is sent anywhere else.</p>
</section>
