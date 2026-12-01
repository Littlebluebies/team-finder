<?php

// Checks how notifications.php layers environment variables over its defaults.
// Runs without DB or API server. Uses a temp copy so a dev notifications-local.php cannot interfere.

require __DIR__ . '/helpers.php';

$dir = sys_get_temp_dir() . '/tf-config-' . bin2hex(random_bytes(4));
mkdir($dir);
copy(__DIR__ . '/../config/notifications.php', $dir . '/notifications.php');

$vars = ['APP_URL', 'DRY_RUN', 'MAIL_DSN', 'MAIL_FROM', 'MAIL_FROM_NAME',
    'LINE_CHANNEL_ID', 'LINE_CHANNEL_SECRET', 'LINE_ACCESS_TOKEN', 'LINE_REDIRECT_URI'];

function loadWith(array $env, $dir, array $vars) {
    foreach ($vars as $name) {
        putenv($name); // unset
    }
    foreach ($env as $name => $value) {
        putenv("{$name}={$value}");
    }
    return require $dir . '/notifications.php';
}

try {
    // No env at all: pure defaults.
    $c = loadWith([], $dir, $vars);
    check($c['dry_run'] === true, 'no env: dry_run must default to true');
    check($c['mail']['dsn'] === '', 'no env: mail.dsn must stay ""');
    check($c['line']['channel_id'] === '', 'no env: line.channel_id must stay ""');

    // Docker image defaults: DRY_RUN=false, empty strings for unset secrets.
    $c = loadWith(['DRY_RUN' => 'false', 'MAIL_DSN' => '', 'LINE_CHANNEL_ID' => '', 'MAIL_FROM_NAME' => 'Team Finder'], $dir, $vars);
    check($c['dry_run'] === false, 'DRY_RUN=false must turn dry_run off');
    check($c['mail']['dsn'] === '', 'empty MAIL_DSN must keep default ""');
    check($c['mail']['from'] === 'no-reply@team-finder.local', 'unset MAIL_FROM must keep default');
    check($c['line']['channel_id'] === '', 'empty LINE_CHANNEL_ID must keep default ""');
    check($c['line']['redirect_uri'] === 'http://localhost:5173/line/callback', 'unset LINE_REDIRECT_URI must keep default');

    // Real values override defaults.
    $c = loadWith(['DRY_RUN' => 'true', 'MAIL_DSN' => 'smtp://u:p@h:587', 'APP_URL' => 'https://tf.example'], $dir, $vars);
    check($c['dry_run'] === true, 'DRY_RUN=true must keep dry_run on');
    check($c['mail']['dsn'] === 'smtp://u:p@h:587', 'MAIL_DSN must override');
    check($c['app_url'] === 'https://tf.example', 'APP_URL must override');

    $c = loadWith(['DRY_RUN' => '0'], $dir, $vars);
    check($c['dry_run'] === false, 'DRY_RUN=0 must turn dry_run off');

    echo "Config env smoke test passed\n";
} finally {
    foreach ($vars as $name) {
        putenv($name);
    }
    @unlink($dir . '/notifications.php');
    @rmdir($dir);
}
