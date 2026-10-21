<?php if (!empty($errors)): ?>
    <div class="result fail">
        <h3>Not saved</h3>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach ?>
        </ul>
    </div>
<?php endif ?>
