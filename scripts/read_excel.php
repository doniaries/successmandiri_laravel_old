<?php
require 'vendor/shuchkin/simplexlsx/src/SimpleXLSX.php';

$file = 'REKAPAN SMP.1779648052522.xlsx';
if ( $xlsx = Shuchkin\SimpleXLSX::parse($file) ) {
    foreach ($xlsx->sheetNames() as $sheetIndex => $sheetName) {
        echo "=== SHEET: $sheetName ===\n";
        if ($sheetName !== '2026') continue;
        $rows = iterator_to_array($xlsx->rows($sheetIndex));
        $count = count($rows);
        for ($i = max(0, $count - 30); $i < $count; $i++) {
            echo implode(" | ", $rows[$i]) . "\n";
        }
    }
} else {
    echo Shuchkin\SimpleXLSX::parseError();
}
