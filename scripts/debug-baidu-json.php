<?php

$json = file_get_contents(__DIR__.'/../storage/app/baidu-hot-json.txt');

echo 'len '.strlen($json).PHP_EOL;

json_decode($json);
echo json_last_error_msg().PHP_EOL;

// Binary search for decode
$low = 1000;
$high = strlen($json);
while ($low < $high) {
    $mid = (int) (($low + $high) / 2);
    $chunk = substr($json, 0, $mid);
    // pad with closing braces heuristically
    $test = $chunk;
    json_decode($test);
    if (json_last_error() === JSON_ERROR_NONE) {
        echo "prefix {$mid} decodes OK\n";
        break;
    }
    $low = $mid + 1;
}

// Regex extract words
preg_match_all('/"word":"((?:[^"\\\\]|\\\\.)*)"/u', $json, $words);
echo 'word count: '.count($words[1]).PHP_EOL;
echo 'first: '.($words[1][0] ?? '').PHP_EOL;

if (preg_match('/-\-\\/', $json)) {
    echo "found -\\- sequence\n";
}