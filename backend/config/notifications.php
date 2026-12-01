<?php

$local = is_file(__DIR__ . '/notifications-local.php')
    ? require __DIR__ . '/notifications-local.php'
    : [];

// Environment variables (deployment) sit between defaults and the local file.
// Unset or empty variables are left out so they never replace a default with null.
$env = [];
$set = static function (array $path, $name) use (&$env) {
    $value = getenv($name);
    if ($value === false || $value === '') {
        return;
    }
    if ($path === ['dry_run']) {
        $value = !in_array(strtolower($value), ['false', '0'], true);
    }
    $ref = &$env;
    foreach ($path as $key) {
        $ref = &$ref[$key];
    }
    $ref = $value;
};
$set(['app_url'], 'APP_URL');
$set(['dry_run'], 'DRY_RUN');
$set(['mail', 'dsn'], 'MAIL_DSN');
$set(['mail', 'from'], 'MAIL_FROM');
$set(['mail', 'from_name'], 'MAIL_FROM_NAME');
$set(['line', 'channel_id'], 'LINE_CHANNEL_ID');
$set(['line', 'channel_secret'], 'LINE_CHANNEL_SECRET');
$set(['line', 'access_token'], 'LINE_ACCESS_TOKEN');
$set(['line', 'redirect_uri'], 'LINE_REDIRECT_URI');

return array_replace_recursive([
    'app_url' => 'http://localhost:5173',
    'dry_run' => true,
    'mail' => [
        'dsn' => '',
        'from' => 'no-reply@team-finder.local',
        'from_name' => 'Team Finder',
    ],
    'line' => [
        'channel_id' => '',
        'channel_secret' => '',
        'access_token' => '',
        'redirect_uri' => 'http://localhost:5173/line/callback',
    ],
], $env, $local);
