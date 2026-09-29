<?php

/**
 * 临时校验脚本：确认收藏夹导入结果（跑完即删）。
 */
require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$db = app('db');

echo 'bookmarks_total='.$db->table('bookmarks')->count().PHP_EOL;
echo 'tags_total='.$db->table('tags')->count().PHP_EOL;

$multi = $db->table('bookmarks')
    ->selectRaw('bookmarks.id, count(bookmark_tag.tag_id) as c')
    ->leftJoin('bookmark_tag', 'bookmark_tag.bookmark_id', '=', 'bookmarks.id')
    ->groupBy('bookmarks.id')
    ->havingRaw('c > 1')
    ->get();

echo 'multi_tag_bookmarks='.$multi->count().PHP_EOL;

foreach ($db->table('tags')
    ->join('bookmark_tag', 'bookmark_tag.tag_id', '=', 'tags.id')
    ->selectRaw('tags.name, count(*) as n')
    ->groupBy('tags.name')
    ->orderByDesc('n')
    ->get() as $tag) {
    echo str_pad($tag->name, 22).$tag->n.PHP_EOL;
}

echo '--- 抽样 ---'.PHP_EOL;

foreach ($db->table('bookmarks')->orderBy('id')->limit(6)->get() as $bookmark) {
    $names = $db->table('tags')
        ->join('bookmark_tag', 'bookmark_tag.tag_id', '=', 'tags.id')
        ->where('bookmark_tag.bookmark_id', $bookmark->id)
        ->pluck('tags.name')
        ->implode(', ');

    echo $bookmark->title.' → '.$names.PHP_EOL;
}
