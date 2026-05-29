<?php
$path = __DIR__ . '/reconcile_2026-05-24.csv';
if (!file_exists($path)) {
  echo "File not found: $path\n";
  exit(1);
}
if (($h = fopen($path, 'r')) === false) {
  echo "Cannot open $path\n";
  exit(1);
}
$hdr = fgetcsv($h);
$counts = [];
$rows = [];
while (($d = fgetcsv($h)) !== false) {
  $no_do = $d[1];
  $id = $d[0];
  if (!isset($counts[$no_do])) {
    $counts[$no_do] = 0;
    $rows[$no_do] = [];
  }
  $counts[$no_do]++;
  $rows[$no_do][] = $id;
}
fclose($h);
$dups = array_filter($counts, fn($c) => $c > 1);
if (empty($dups)) {
  echo "No duplicates found in CSV. Unique DO count: " . count($counts) . "\n";
  exit(0);
}
echo "Found duplicates in CSV:\n";
foreach ($dups as $no => $c) {
  echo " - $no : $c rows (ids: " . implode(',', $rows[$no]) . ")\n";
}
