<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$source = new App\Services\Hot\Sources\BaiduHotSource();
$ref = new ReflectionClass($source);
$m = $ref->getMethod('request');
$m->setAccessible(true);
$r = $m->invoke($source, 'https://top.baidu.com/board?tab=realtime', ['Accept' => 'text/html,application/xhtml+xml']);
$body = $r->body();

echo 'HTTP '.$r->status().', body length '.strlen($body).PHP_EOL;

if (! preg_match_all('~<!--s-data:(.*?)-->~s', $body, $all, PREG_SET_ORDER)) {
    echo "No s-data blocks found\n";

    exit(1);
}

echo 's-data blocks: '.count($all).PHP_EOL;

$start = strpos($body, '<!--s-data:');
if ($start === false) {
    echo "no start\n";
    exit(1);
}

$jsonStart = $start + strlen('<!--s-data:');
$tail = substr($body, $jsonStart, 80000);
$arrowPositions = [];
$offset = 0;
while (($pos = strpos($tail, '-->', $offset)) !== false) {
    $arrowPositions[] = $pos;
    $offset = $pos + 3;
    if (count($arrowPositions) >= 5) {
        break;
    }
}

echo 'first --> at '.$arrowPositions[0].', candidates: '.implode(',', $arrowPositions).PHP_EOL;

foreach ($arrowPositions as $pos) {
    $json = substr($tail, 0, $pos);
    $decoded = json_decode($json, true);
    echo "try end at {$pos}: len=".strlen($json).' '.(is_array($decoded) ? 'OK cards='.count($decoded['data']['cards'] ?? []) : 'FAIL '.json_last_error_msg()).PHP_EOL;
    if (is_array($decoded) && isset($decoded['data']['cards'])) {
        break;
    }
}

function extractJsonObject(string $text, int $bracePos): ?string
{
    $depth = 0;
    $inString = false;
    $escape = false;
    $len = strlen($text);

    for ($i = $bracePos; $i < $len; $i++) {
        $ch = $text[$i];

        if ($inString) {
            if ($escape) {
                $escape = false;

                continue;
            }

            if ($ch === '\\') {
                $escape = true;

                continue;
            }

            if ($ch === '"') {
                $inString = false;
            }

            continue;
        }

        if ($ch === '"') {
            $inString = true;

            continue;
        }

        if ($ch === '{') {
            $depth++;
        } elseif ($ch === '}') {
            $depth--;

            if ($depth === 0) {
                return substr($text, $bracePos, $i - $bracePos + 1);
            }
        }
    }

    return null;
}

$brace = strpos($tail, '{');
if ($brace !== false) {
    $extracted = extractJsonObject($tail, $brace);
    echo 'brace extract len='.($extracted === null ? 0 : strlen($extracted)).PHP_EOL;
    if ($extracted !== null) {
        $decoded = json_decode($extracted, true);
        echo 'brace decode: '.(is_array($decoded) ? 'OK items check...' : json_last_error_msg()).PHP_EOL;
        if (is_array($decoded)) {
            $items = 0;
            foreach ($decoded['data']['cards'] ?? [] as $card) {
                $items += count($card['content'] ?? []);
            }
            echo "content entries: {$items}\n";
        } else {
            $out = __DIR__.'/../storage/app/baidu-hot-json.txt';
            file_put_contents($out, $extracted);
            echo "saved to {$out}\n";
            echo 'tail: '.substr($extracted, -200).PHP_EOL;
            if (preg_match('/\bundefined\b|\bNaN\b|,\s*}/', $extracted)) {
                echo "found js-only tokens\n";
            }
        }
    }
}