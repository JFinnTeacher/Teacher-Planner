<?php
// Loaded first by www/index.php on every request.

declare(strict_types=1);

// Repo root: the folder holding app/, www/ and data/ (locally and on the server).
define('ROOT', dirname(__DIR__));
define('APP_NAME', 'Teacher Planner');

// Running on this laptop with `php -S`, rather than on the server.
define('IS_LOCAL', PHP_SAPI === 'cli-server');

date_default_timezone_set('Europe/Dublin');

require __DIR__ . '/db.php';

const WEEKDAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

const YEAR_GROUPS = ['1st Year', '2nd Year', '3rd Year', 'TY', '5th Year', '6th Year'];

// SQL to sort classes in school order (1st Year … TY … 6th Year), then by name.
function class_order(string $table = ''): string
{
    $col = $table !== '' ? "$table.year_group" : 'year_group';
    $cases = '';
    foreach (YEAR_GROUPS as $i => $year) {
        $cases .= " WHEN '$year' THEN $i";
    }
    $name = $table !== '' ? "$table.name" : 'name';
    return "ORDER BY CASE $col$cases ELSE 99 END, $name COLLATE NOCASE";
}

// The bell schedule, in order through the day.
function periods(): array
{
    return db()->query('SELECT * FROM period ORDER BY start_time')->fetchAll();
}

const THEMES = ['light' => 'Light', 'dark' => 'Dark', 'auto' => 'Match Windows'];
// Site palettes (Settings → Appearance). The colours themselves are in www/assets/style.css.
const PALETTES = ['blue' => 'Blue', 'green' => 'Green', 'purple' => 'Purple', 'red' => 'Red'];

// A saved setting (Settings → Appearance), or $default if it hasn't been set.
function setting(string $name, string $default = ''): string
{
    static $all = null;
    $all ??= db()->query('SELECT name, value FROM setting')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $all[$name] ?? $default;
}

function save_setting(string $name, string $value): void
{
    db()->prepare('INSERT INTO setting (name, value) VALUES (?, ?)
                   ON CONFLICT(name) DO UPDATE SET value = excluded.value')->execute([$name, $value]);
}

// Every colour a class can have: soft tints chosen to sit well with the blue interface,
// with dark text readable on all of them. Settings → Class colours picks which are offered.
// Never rename a slug: class.colour stores it.
const CLASS_COLOURS = [
    'cornflower' => ['name' => 'Cornflower', 'hex' => '#d4ddfb'],
    'ice'        => ['name' => 'Ice',        'hex' => '#dae8f6'],
    'sky'        => ['name' => 'Sky',        'hex' => '#c9eff9'],
    'aqua'       => ['name' => 'Aqua',       'hex' => '#c6ece6'],
    'eucalyptus' => ['name' => 'Eucalyptus', 'hex' => '#d0e8dc'],
    'sage'       => ['name' => 'Sage',       'hex' => '#dce8cf'],
    'honey'      => ['name' => 'Honey',      'hex' => '#f5e6b3'],
    'apricot'    => ['name' => 'Apricot',    'hex' => '#f9dac2'],
    'coral'      => ['name' => 'Coral',      'hex' => '#f6d0c9'],
    'blush'      => ['name' => 'Blush',      'hex' => '#f4d4dc'],
    'rosewood'   => ['name' => 'Rosewood',   'hex' => '#eac8da'],
    'orchid'     => ['name' => 'Orchid',     'hex' => '#e8d3f0'],
    'lilac'      => ['name' => 'Lilac',      'hex' => '#dcd6f6'],
    'slate'      => ['name' => 'Slate',      'hex' => '#dae0ea'],
];

// The class colours offered on the Classes page, in bank order: slug => ['name' => …, 'hex' => …].
function colours(): array
{
    static $all = null;
    $all ??= array_intersect_key(CLASS_COLOURS, array_flip(
        db()->query('SELECT slug FROM colour')->fetchAll(PDO::FETCH_COLUMN)
    ));
    return $all;
}

function colour_hex(string $slug): string
{
    return CLASS_COLOURS[$slug]['hex'] ?? '#dddddd';
}


// Send the browser to another page after a form is saved, so refreshing doesn't resubmit it.
function redirect(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

function valid_time(string $time): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time);
}

// Escape text for HTML output.
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Link to a file in www/assets, tagged with its last-changed time so browsers
// fetch the new version after an update instead of using a cached copy.
function asset(string $path): string
{
    $file = ROOT . '/www/assets/' . $path;
    return 'assets/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function url(string $page, array $params = []): string
{
    return '?' . http_build_query(['page' => $page] + $params);
}

// Username from YunoHost single sign-on (null when running locally).
function current_user(): ?string
{
    return $_SERVER['REMOTE_USER'] ?? $_SERVER['HTTP_YNH_USER'] ?? null;
}

// Block form posts that come from another website (cross-site request forgery).
// Browsers send Origin on POST; it must match this site.
function require_same_origin(): void
{
    $origin = parse_url($_SERVER['HTTP_ORIGIN'] ?? '');
    $originHost = ($origin['host'] ?? '') . (isset($origin['port']) ? ':' . $origin['port'] : '');
    if ($originHost === '' || $originHost !== ($_SERVER['HTTP_HOST'] ?? '')) {
        http_response_code(403);
        exit('Request blocked: it did not come from this site.');
    }
}

// Render a page inside the shared layout.
// The template path is worked out first, so a page variable can't replace it.
function render(string $view, array $vars = []): void
{
    $template = ROOT . '/app/views/' . $view . '.php';
    extract($vars);
    ob_start();
    require $template;
    $content = ob_get_clean();
    require ROOT . '/app/views/layout.php';
}
