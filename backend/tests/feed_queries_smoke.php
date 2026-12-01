<?php

// Feed serialization must not run one query per post (N+1). Needs the DB, not the API server.

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
new yii\console\Application(require dirname(__DIR__) . '/config/console.php');

require __DIR__ . '/helpers.php';

use app\models\Post;

$posts = Post::find()
    ->with(['owner', 'skills', 'acceptedApplications'])
    ->orderBy(['id' => SORT_DESC])
    ->limit(20)
    ->all();
check(count($posts) >= 2, 'Need at least 2 posts in the DB; run post_smoke or create posts first');

[$before] = Yii::getLogger()->getDbProfiling();
check($before > 0, 'DB profiling recorded nothing; cannot count queries');
foreach ($posts as $post) {
    $post->toApiArray();
}
[$after] = Yii::getLogger()->getDbProfiling();

check($after - $before === 0, sprintf('Serializing %d posts ran %d extra queries', count($posts), $after - $before));
printf("Feed queries smoke test passed (%d posts, 0 extra queries)\n", count($posts));
