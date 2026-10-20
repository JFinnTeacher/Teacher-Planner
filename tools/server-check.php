<?php
// One-off server check for YunoHost My Webapp.
// Upload to /var/www/my_webapp/www/, open it in the browser, then DELETE it.
// It answers: can we use SQLite, and can PHP save files (for the JSON option)?

header('Content-Type: text/plain; charset=utf-8');

function line($label, $value) { echo str_pad($label, 46) . $value . "\n"; }
function yes($b) { return $b ? 'yes' : 'NO'; }

$www  = __DIR__;
$root = dirname($www);

echo "== PHP ==\n";
line('PHP version', PHP_VERSION);
line('open_basedir', ini_get('open_basedir') ?: '(none)');
line('memory_limit', ini_get('memory_limit'));
line('post_max_size', ini_get('post_max_size'));
line('json extension', yes(extension_loaded('json')));
line('pdo_sqlite extension', yes(extension_loaded('pdo_sqlite')));
line('sqlite3 extension', yes(extension_loaded('sqlite3')));

echo "\n== Folders ==\n";
line('web root (www)', $www);
line('parent folder', $root);
line('can read parent folder', yes(@is_readable($root)));

// Try to write a file outside the web root (preferred) and inside it (fallback).
$targets = ['data/ next to www (preferred)' => $root . '/data',
            'www/_check (fallback)'         => $www . '/_check'];
$dataDir = null;
foreach ($targets as $label => $dir) {
    $created = !is_dir($dir) && @mkdir($dir, 0770, true);
    $file = $dir . '/check.json';
    $ok = is_dir($dir) && @file_put_contents($file, json_encode(['ok' => true])) !== false
          && json_decode(@file_get_contents($file), true)['ok'] === true;
    line('write JSON in ' . $label, yes($ok));
    if ($ok) { @unlink($file); $dataDir = $dataDir ?? $dir; }
    if ($created && !$ok) @rmdir($dir);
}
@rmdir($www . '/_check');

echo "\n== SQLite ==\n";
if (!extension_loaded('pdo_sqlite')) {
    line('SQLite test', 'skipped (pdo_sqlite missing)');
} elseif (!$dataDir) {
    line('SQLite test', 'skipped (no writable folder)');
} else {
    try {
        $path = $dataDir . '/check.sqlite';
        $db = new PDO('sqlite:' . $path);
        $db->exec('CREATE TABLE t (x INTEGER)');
        $db->exec('INSERT INTO t VALUES (42)');
        line('SQLite write + read', $db->query('SELECT x FROM t')->fetchColumn() == 42 ? 'yes' : 'NO');
        line('SQLite version', $db->query('SELECT sqlite_version()')->fetchColumn());
        $db = null;
        @unlink($path);
    } catch (Throwable $e) {
        line('SQLite write + read', 'FAILED: ' . $e->getMessage());
    }
}

echo "\n== YunoHost login (SSO) ==\n";
$user = $_SERVER['REMOTE_USER'] ?? $_SERVER['HTTP_YNH_USER'] ?? null;
line('logged-in user passed to PHP', $user ? 'yes' : 'no (fine if the app is public)');

echo "\nDone. Delete this file from the server now.\n";
