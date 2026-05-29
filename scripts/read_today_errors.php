<?php
$logFile = __DIR__ . '/storage/logs/laravel.log';
if (!file_exists($logFile)) {
    echo "Log file not found.\n";
    exit;
}

$lines = file($logFile);
echo "Scanning " . count($lines) . " lines for today's errors...\n";

$today = '2026-05-19';
$inToday = false;
$currentError = '';
$errors = [];

foreach ($lines as $line) {
    if (preg_match('/^\[(\d{4}-\d{2}-\d{2}) \d{2}:\d{2}:\d{2}\]/', $line, $matches)) {
        if ($matches[1] === $today) {
            $inToday = true;
            if (stripos($line, 'error') !== false || stripos($line, 'exception') !== false) {
                if ($currentError) {
                    $errors[] = $currentError;
                }
                $currentError = $line;
            } else {
                if ($currentError) {
                    $errors[] = $currentError;
                    $currentError = '';
                }
            }
        } else {
            $inToday = false;
            if ($currentError) {
                $errors[] = $currentError;
                $currentError = '';
            }
        }
    } else {
        if ($inToday && $currentError) {
            $currentError .= $line;
        }
    }
}

if ($currentError) {
    $errors[] = $currentError;
}

echo "Found " . count($errors) . " errors for today:\n\n";
foreach (array_slice($errors, -15) as $idx => $err) {
    echo "--- ERROR #" . ($idx + 1) . " ---\n";
    echo substr($err, 0, 1000) . "\n\n";
}
