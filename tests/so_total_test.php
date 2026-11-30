<?php
// Jalankan: php tests/so_total_test.php
require dirname(__DIR__) . '/application/libraries/So_totals.php';

$t = new So_totals();
$fail = 0;
function check($name, $actual, $expected)
{
	global $fail;
	if (abs($actual - $expected) > 0.001) {
		$fail++;
		echo "GAGAL $name: $actual != $expected\n";
	} else {
		echo "ok    $name\n";
	}
}

// SO 026/WI/SO/XI/2026: 2 x 19.152.000, diskon 45%
$r = $t->baris(['qty_so' => '2', 'harga_satuan' => '19152000.00', 'diskon' => '45.00', 'freight_cost' => '0.00']);
check('so026 nilai_diskon', $r['nilai_diskon'], 17236800);
check('so026 total_harga', $r['total_harga'], 21067200);
check('so026 ppn 11%', round($r['total_harga'] * 11 / 100, 2), 2317392);

// input berformat koma
$r = $t->baris(['qty_so' => '1,000', 'harga_satuan' => '1,500,000.50', 'diskon' => '0', 'freight_cost' => '0']);
check('koma', $r['total_harga'], 1500000500.0);

// freight
$r = $t->baris(['qty_so' => '3', 'harga_satuan' => '100000', 'diskon' => '10', 'freight_cost' => '25,000.00']);
check('freight', $r['total_harga'], 295000);

// kosong / harga 0 (SO nol yang sah)
$r = $t->baris(['qty_so' => '2', 'harga_satuan' => '0', 'diskon' => '', 'freight_cost' => '']);
check('harga 0', $r['total_harga'], 0);
check('harga 0 flag', $r['harga_satuan'], 0);

// qty kosong dengan harga > 0 -> total 0 dan guard controller aktif jika qty>0 saja; qty kosong tidak memicu
$r = $t->baris(['qty_so' => '', 'harga_satuan' => '500000']);
check('qty kosong', $r['total_harga'], 0);

// beberapa baris
$sum = 0;
foreach ([['2', '100000', '0', '0'], ['1', '50000', '50', '0']] as $x) {
	$sum += $t->baris(['qty_so' => $x[0], 'harga_satuan' => $x[1], 'diskon' => $x[2], 'freight_cost' => $x[3]])['total_harga'];
}
check('multi baris', $sum, 225000);

echo $fail ? "\n$fail GAGAL\n" : "\nSemua lulus\n";
exit($fail ? 1 : 0);
