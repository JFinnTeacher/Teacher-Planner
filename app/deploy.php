<?php
// Updating the app from GitHub. Only fixed git commands run here; nothing from the page is passed to the shell.

declare(strict_types=1);

// Run a git command in the repo root. Returns [exit code, output].
function git(string $args): array
{
    $output = [];
    exec('git -C ' . escapeshellarg(ROOT) . ' ' . $args . ' 2>&1', $output, $code);
    return [$code, implode("\n", $output)];
}

// The version currently live: short hash, message, date and branch.
function current_version(): ?array
{
    [$code, $out] = git('log -1 --format=%h%x1f%s%x1f%ci');
    if ($code !== 0) {
        return null;
    }
    [$hash, $message, $date] = explode("\x1f", $out);
    [, $branch] = git('rev-parse --abbrev-ref HEAD');
    return ['hash' => $hash, 'message' => $message, 'date' => $date, 'branch' => trim($branch)];
}

// Fetch from GitHub and list commits not yet applied. Returns [ok, output, commits].
function check_for_updates(): array
{
    [$code, $out] = git('fetch --quiet');
    if ($code !== 0) {
        return [false, $out, []];
    }
    [$code, $log] = git('log --format=%h%x1f%s%x1f%ci HEAD..@{u}');
    if ($code !== 0) {
        return [false, $log, []];
    }
    $commits = [];
    foreach (array_filter(explode("\n", $log)) as $line) {
        [$hash, $message, $date] = explode("\x1f", $line);
        $commits[] = ['hash' => $hash, 'message' => $message, 'date' => $date];
    }
    return [true, '', $commits];
}

// Pull from GitHub. --ff-only refuses to merge, so a pull can never leave the code half-merged.
function update_app(): array
{
    [$code, $out] = git('pull --ff-only');
    if ($code === 0 && function_exists('opcache_reset')) {
        opcache_reset(); // make PHP load the new code straight away
    }
    return [$code === 0, $out];
}
