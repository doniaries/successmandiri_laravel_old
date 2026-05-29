<?php
$logFile = __DIR__ . '/storage/logs/laravel.log';
if (!file_exists($logFile)) {
    echo "Log file not found.\n";
    exit;
}

$content = file_get_contents($logFile);
$pattern = '/Widget Error:/i';

if (preg_match_all('/.*Widget Error:.*/i', $content, $matches)) {
    echo "Found " . count($matches[0]) . " matches:\n";
    foreach (array_slice($matches[0], -10) as $match) {
        echo $match . "\n";
    }
} else {
    echo "No matches found for 'Widget Error:'.\n";
    // Let's print the last 20 lines of local.ERROR
    if (preg_match_all('/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\].*ERROR.*/i', $content, $matches)) {
        echo "\nLast 10 ERROR entries:\n";
        foreach (array_slice($matches[0], -10) as $match) {
            echo $match . "\n";
        }
    }
}
