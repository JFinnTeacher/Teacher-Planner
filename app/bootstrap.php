<?php
// Loaded first by www/index.php on every request.

declare(strict_types=1);

// Repo root: the folder holding app/, www/ and data/ (locally and on the server).
define('ROOT', dirname(__DIR__));
define('APP_NAME', 'Teacher Records');

// The app's version: MAJOR.MINOR.PATCH. A new feature adds 1 to MINOR, a fix only adds 1 to PATCH;
// 1.0.0 is the first public release (0.x = not yet released to others; "-beta" for a test release).
// Change it with every release, add the changes to CHANGELOG.md, and tag the commit (e.g. v0.8.0).
// The database has its own number (migrations in app/db.php), shown alongside it on the About page.
const APP_VERSION = '0.8.4';
const APP_RELEASED = '2026-12-08';

// Shown on the About page. Change APP_SOURCE_URL to the public repo when there is one (see
// claude-memory/future-plans.md). APP_LICENCE names the licence in the LICENSE file (MIT since 0.8.3);
// '' would show "All rights reserved" instead. Keep the year and name in step with LICENSE.
const APP_SOURCE_URL = 'https://github.com/JFinnTeacher/Teacher-Planner';
const APP_AUTHOR = 'Jim Finn';
const APP_COPYRIGHT_YEARS = '2026';
const APP_LICENCE = 'MIT';

// Running on this laptop with `php -S`, rather than on the server.
define('IS_LOCAL', PHP_SAPI === 'cli-server');

date_default_timezone_set('Europe/Dublin');

require __DIR__ . '/db.php';

const YEAR_GROUPS = ['1st Year', '2nd Year', '3rd Year', 'TY', '5th Year', '6th Year'];

// CBAs are Junior Cycle only, so the CBAs tab appears for these year groups and no others.
const CBA_YEARS = ['1st Year', '2nd Year', '3rd Year'];
// The four JC descriptors, best first, then Not Reported (shown in red).
// Never rename a key: cba_result.descriptor stores it.
const CBA_DESCRIPTORS = [
    'exceptional' => 'Exceptional',
    'above'       => 'Above Expectations',
    'in_line'     => 'In Line with Expectations',
    'yet_to_meet' => 'Yet to Meet Expectations',
    'not_reported' => 'Not Reported',
];

function has_cbas(array $class): bool
{
    return in_array($class['year_group'] ?? '', CBA_YEARS, true);
}

// SQL to sort classes: in the order dragged on the Classes page (class.sort), then school order
// (1st Year … TY … 6th Year), then by name. With no order dragged, every sort is 0, so it's school order.
function class_order(string $table = ''): string
{
    $prefix = $table !== '' ? "$table." : '';
    $cases = '';
    foreach (YEAR_GROUPS as $i => $year) {
        $cases .= " WHEN '$year' THEN $i";
    }
    return "ORDER BY {$prefix}sort, CASE {$prefix}year_group$cases ELSE 99 END, {$prefix}name COLLATE NOCASE";
}

// For a class's record pages (?class=ID): all classes (for the picker) and the chosen one.
// With no valid class, goes to the first class, or Home if there are none.
// $allowed (optional) limits which classes the page is for, e.g. has_cbas for the CBAs page.
function pick_class(string $page, ?callable $allowed = null): array
{
    $classes = db()->query('SELECT id, name, colour, year_group FROM class ' . class_order())->fetchAll();
    if ($allowed) {
        $classes = array_values(array_filter($classes, $allowed));
    }
    $id = (int) ($_GET['class'] ?? 0);
    $class = current(array_filter($classes, fn($c) => $c['id'] === $id)) ?: null;
    if (!$class) {
        $classes ? redirect($page, ['class' => $classes[0]['id']]) : redirect('home');
    }
    return [$class, $classes];
}

// A class's students, by surname.
function class_members(int $classId): array
{
    $stmt = db()->prepare('SELECT s.id, s.first_name, s.last_name FROM student s
                           JOIN class_student cs ON cs.student_id = s.id AND cs.class_id = ?
                           ORDER BY s.last_name COLLATE NOCASE, s.first_name COLLATE NOCASE');
    $stmt->execute([$classId]);
    return $stmt->fetchAll();
}

// 'YYYY-MM-DD' and a real date.
function valid_date(string $date): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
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

// The students a results grid is saving. Autosave (assets/autosave.js) sends one row at a time with
// rows[] = that student's id; the Save button (no JavaScript) sends every row. Saving only the rows sent
// keeps an edit on one laptop from overwriting other rows saved on the other.
function posted_rows(array $students): array
{
    if (!isset($_POST['rows'])) {
        return $students;
    }
    $ids = array_map('intval', (array) $_POST['rows']);
    return array_values(array_filter($students, fn($s) => in_array((int) $s['id'], $ids, true)));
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

// A student's name (already escaped) linking to their record, opened at the class it was clicked from.
function student_link(array $s, ?int $fromClass = null): string
{
    return '<a class="student-name" href="' . e(url('student', ['id' => $s['id']] + ($fromClass ? ['from' => $fromClass] : []))) . '">'
        . e(trim($s['first_name'] . ' ' . $s['last_name'])) . '</a>';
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
