<?php

// Email verification flow against the running API. Needs dry_run => true (codes are not mailed).

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
new yii\console\Application(require dirname(__DIR__) . '/config/console.php');

require __DIR__ . '/helpers.php';

use app\models\Post;
use app\models\User;

$baseUrl = getenv('API_URL') ?: 'http://localhost:8080/api';
if (!in_array(parse_url($baseUrl, PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
    throw new RuntimeException('API smoke tests may target localhost only.');
}
check(!empty(Yii::$app->params['notifications']['dry_run']), 'email_verification_smoke requires dry_run = true');

$db = Yii::$app->db;
$userIds = [];
$postIds = [];

function signUp($baseUrl) {
    [$status, $result] = request('POST', $baseUrl . '/auth/register', [
        'email' => 'verify-' . bin2hex(random_bytes(8)) . '@example.com',
        'password' => 'correct-horse-123',
        'display_name' => 'Verify User',
        'faculty' => 'คณะเทคโนโลยีสื่อสารมวลชน',
        'major' => 'Test',
        'year' => 2,
        'line_id' => 'verify.' . bin2hex(random_bytes(6)),
        'skill_ids' => [1],
    ]);
    check($status === 201, 'Register did not return 201: ' . json_encode($result));
    return $result;
}

function setCode($db, $userId, array $columns) {
    $db->createCommand()->update('user', $columns, ['id' => $userId])->execute();
}

try {
    $user = signUp($baseUrl);
    $token = $user['token'];
    $userId = (int)$user['user']['id'];
    $userIds[] = $userId;
    check($user['user']['email_verified'] === false, 'New user should start unverified');

    // 403: unverified users can browse but not post or apply.
    $postPayload = [
        'title' => 'ต้องยืนยันอีเมลก่อน', 'description' => 'x', 'category' => 'course',
        'slots' => 1, 'deadline' => futureDate(), 'skill_ids' => [1],
    ];
    [$status] = request('POST', $baseUrl . '/posts', $postPayload, $token);
    check($status === 403, 'Unverified user could create a post');
    [$status] = request('GET', $baseUrl . '/posts', null, $token);
    check($status === 200, 'Unverified user could not browse the feed');

    // Sign-up already sent a code, so asking again right away is throttled.
    [$status] = request('POST', $baseUrl . '/me/email/code', null, $token);
    check($status === 429, 'Resend inside 60s did not return 429');
    setCode($db, $userId, ['email_code_sent_at' => date('Y-m-d H:i:s', time() - 120)]);
    [$status, $sent] = request('POST', $baseUrl . '/me/email/code', null, $token);
    check($status === 200 && $sent['sent'] === true, 'Requesting a code did not return 200');

    // Only the hash is stored; plant a known code to finish the flow.
    $stored = $db->createCommand('SELECT email_code_hash FROM user WHERE id = :id', [':id' => $userId])->queryScalar();
    check(strlen($stored) === 64, 'Code hash not stored');
    setCode($db, $userId, ['email_code_hash' => hash('sha256', '123456')]);

    [$status] = request('POST', $baseUrl . '/me/email/verify', ['code' => '000000'], $token);
    check($status === 400, 'Wrong code did not return 400');
    [$status, $verified] = request('POST', $baseUrl . '/me/email/verify', ['code' => '123456'], $token);
    check($status === 200 && $verified['email_verified'] === true, 'Correct code did not verify');
    [$status] = request('POST', $baseUrl . '/me/email/code', null, $token);
    check($status === 409, 'Code for an already verified email did not return 409');

    [$status, $post] = request('POST', $baseUrl . '/posts', $postPayload, $token);
    check($status === 201, 'Verified user could not create a post');
    $postIds[] = (int)$post['id'];

    // Expired code and too many wrong guesses both refuse even the right code.
    $other = signUp($baseUrl);
    $otherId = (int)$other['user']['id'];
    $userIds[] = $otherId;
    setCode($db, $otherId, [
        'email_code_hash' => hash('sha256', '654321'),
        'email_code_expires_at' => date('Y-m-d H:i:s', time() - 1),
    ]);
    [$status] = request('POST', $baseUrl . '/me/email/verify', ['code' => '654321'], $other['token']);
    check($status === 400, 'Expired code did not return 400');
    setCode($db, $otherId, [
        'email_code_expires_at' => date('Y-m-d H:i:s', time() + 600),
        'email_code_attempts' => 5,
    ]);
    [$status] = request('POST', $baseUrl . '/me/email/verify', ['code' => '654321'], $other['token']);
    check($status === 400, 'Code after 5 wrong guesses did not return 400');
    [$status, $me] = request('GET', $baseUrl . '/me', null, $other['token']);
    check($me['email_verified'] === false, 'Locked-out user became verified');

    echo "Email verification smoke test passed\n";
} finally {
    foreach ($postIds as $postId) {
        Post::findOne($postId)?->delete();
    }
    foreach ($userIds as $userId) {
        User::findOne($userId)?->delete();
    }
}
