<?php
// About → App updates: which version the server is running, and the buttons that pull the latest from
// GitHub (git, see app/deploy.php). Only works on the server; locally, use git as normal.

require ROOT . '/app/deploy.php';

$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_same_origin();
    $action = $_POST['action'] ?? '';

    if ($action === 'check' || $action === 'update') {
        if (IS_LOCAL) {
            $result = ['ok' => false, 'title' => 'Not available locally',
                       'output' => 'Updating only runs on the server. On this laptop, use git as normal.'];
        } elseif ($action === 'check') {
            [$ok, $output, $commits] = check_for_updates();
            $result = ['ok' => $ok, 'title' => $ok ? (count($commits) ? count($commits) . ' update(s) available' : 'Already up to date') : 'Check failed',
                       'output' => $output, 'commits' => $commits];
        } else {
            [$ok, $output] = update_app();
            $result = ['ok' => $ok, 'title' => $ok ? 'Update finished' : 'Update failed', 'output' => $output];
        }
    }
}

render('updates', ['title' => 'App updates', 'version' => current_version(), 'result' => $result]);
