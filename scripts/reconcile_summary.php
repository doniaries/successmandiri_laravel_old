<?php
$path = __DIR__ . '/reconcile_2026-05-24.csv';
if (!file_exists($path)) {
  echo "File not found: $path\n";
  exit(1);
}
$handle = fopen($path, 'r');
$header = fgetcsv($handle);
$rows = [];
while (($data = fgetcsv($handle)) !== false) {
  $rows[] = $data;
}
fclose($handle);
$total = count($rows);
$pengeluaran_mismatch = 0;
$pemasukan_mismatch = 0;
$details = [];
foreach ($rows as $r) {
  $do_id = $r[0];
  $no_do = $r[1];
  $diff_pengeluaran = (int)$r[10];
  $diff_pemasukan = (int)$r[11];
  if ($diff_pengeluaran !== 0) $pengeluaran_mismatch++;
  if ($diff_pemasukan !== 0) $pemasukan_mismatch++;
  $absdiff = abs($diff_pengeluaran) + abs($diff_pemasukan);
  $details[] = ['do_id' => $do_id, 'no_do' => $no_do, 'absdiff' => $absdiff, 'diff_pengeluaran' => $diff_pengeluaran, 'diff_pemasukan' => $diff_pemasukan];
}
usort($details, function ($a, $b) {
  return $b['absdiff'] <=> $a['absdiff'];
});
echo "Total DO rows: $total\n";
echo "DO with pengeluaran mismatch: $pengeluaran_mismatch\n";
echo "DO with pemasukan mismatch: $pemasukan_mismatch\n";
echo "Top 10 DO by absolute mismatch:\n";
for ($i = 0; $i < min(10, count($details)); $i++) {
  $d = $details[$i];
  echo sprintf(" %d) %s | diff_pengeluaran=%d | diff_pemasukan=%d | abs=%d\n", $d['do_id'], $d['no_do'], $d['diff_pengeluaran'], $d['diff_pemasukan'], $d['absdiff']);
}
