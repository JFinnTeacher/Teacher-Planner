<?php
// Loaded first by www/index.php on every request.

declare(strict_types=1);

// Repo root: the folder holding app/, www/ and data/ (locally and on the server).
define('ROOT', dirname(__DIR__));
define('APP_NAME', 'Teacher Planner');

// Running on this laptop with `php -S`, rather than on the server.
define('IS_LOCAL', PHP_SAPI === 'cli-server');

date_default_timezone_set('Europe/Dublin');

// Escape text for HTML output.
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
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
function render(string $view, array $vars = []): void
{
    extract($vars);
    ob_start();
    require ROOT . '/app/views/' . $view . '.php';
    $content = ob_get_clean();
    require ROOT . '/app/views/layout.php';
}
