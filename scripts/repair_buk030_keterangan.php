<?php
// Backfill keterangan kosong pada jurnal Request Payment (nomor BUK030PAY2026*), kosong sejak rewrite d9ea5ac (13-11-2026).
// Isi = format form jurnal lama: "<no_doc> <keperluan>" dari payment_approve (keperluan expense = tr_expense.informasi).
//   Dry-run : php scripts/repair_buk030_keterangan.php
//   Apply   : php scripts/repair_buk030_keterangan.php --apply
//   CSV 2023: php scripts/repair_buk030_keterangan.php --report-2023 > jurnal_kosong_2023.csv   (read-only, tidak diubah)
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

define('BASEPATH', dirname(__DIR__) . '/system/');
define('ENVIRONMENT', 'development');
require dirname(__DIR__) . '/application/config/constants.php';
require dirname(__DIR__) . '/application/config/development/database.php';
$cfg = $db['default'];
$opt = getopt('', ['apply', 'report-2023']);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$c = new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], $cfg['database'], (int)($cfg['port'] ?? 3306));
$c->set_charset('utf8mb4');
$rows = function ($sql, $params = []) use ($c) { return $c->execute_query($sql, $params)->fetch_all(MYSQLI_ASSOC); };
$gl = DBACC;
fwrite(STDERR, "Target: {$cfg['hostname']} / {$cfg['database']} + {$gl}\n");

if (isset($opt['report-2023'])) {
    $out = fopen('php://stdout', 'w');
    fputcsv($out, ['id', 'nomor', 'tanggal', 'no_perkiraan', 'no_reff', 'debet', 'kredit', 'saran_keterangan'], ',', '"', '');
    foreach ($rows("SELECT g.id,g.nomor,g.tanggal,g.no_perkiraan,g.no_reff,g.debet,g.kredit,COALESCE(e.informasi,'') saran
        FROM {$gl}.jurnal g LEFT JOIN tr_expense e ON e.no_doc=g.no_reff
        WHERE g.keterangan='' AND g.tanggal<'2024-01-01' ORDER BY g.nomor,g.id") as $r) fputcsv($out, array_values($r), ',', '"', '');
    exit(0);
}

// Tabel jurnal tidak ber-index di nomor/no_reff: scan sekali per tabel, lalu gabung di PHP.
$src = array_column($rows("SELECT nomor ref, COUNT(*) n FROM jurnal WHERE nomor LIKE 'BUK030PAY2026%' AND jenis_jurnal='BUK030' AND keterangan='' GROUP BY nomor"), 'n', 'ref');
$glr = []; foreach ($rows("SELECT no_reff ref, COUNT(*) n, GROUP_CONCAT(DISTINCT nomor) nomor FROM {$gl}.jurnal WHERE no_reff LIKE 'BUK030PAY2026%' AND tipe='BUK' AND keterangan='' GROUP BY no_reff") as $r) $glr[$r['ref']] = $r;
$refs = array_unique(array_merge(array_keys($src), array_keys($glr))); sort($refs);
$plan = [];
foreach ($refs as $ref) {
    $p = $rows("SELECT id, LEFT(TRIM(CONCAT(TRIM(COALESCE(no_doc,'')),' ',TRIM(COALESCE(keperluan,'')))),150) ket FROM payment_approve WHERE id=?", [substr($ref, 6)])[0] ?? ['id' => substr($ref, 6), 'ket' => ''];
    $plan[] = ['id' => $p['id'], 'ref' => $ref, 'ket' => $p['ket'], 'src_empty' => (int)($src[$ref] ?? 0), 'gl_empty' => (int)($glr[$ref]['n'] ?? 0), 'gl_nomor' => $glr[$ref]['nomor'] ?? ''];
}

$srcTotal = 0; $glTotal = 0; $blocked = [];
foreach ($plan as $p) {
    $srcTotal += $p['src_empty']; $glTotal += $p['gl_empty'];
    // Kolom GL latin1: karakter di luar latin1 akan berubah jadi '?'.
    $latin1 = mb_convert_encoding(mb_convert_encoding($p['ket'], 'ISO-8859-1', 'UTF-8'), 'UTF-8', 'ISO-8859-1') === $p['ket'];
    if ($p['ket'] === '') $blocked[] = $p['id'] . ' (no_doc/keperluan kosong)';
    printf("%-13s %-15s src:%2d gl:%2d %s%s\n", $p['id'], $p['gl_nomor'] ?: '-', $p['src_empty'], $p['gl_empty'], $p['ket'], $latin1 ? '' : '  [!non-latin1]');
}
printf("\n%d payment, %d baris sumber (%s.jurnal), %d baris GL (%s.jurnal) akan diisi.\n", count($plan), $srcTotal, $cfg['database'], $glTotal, $gl);
if ($blocked) { fwrite(STDERR, "Dibatalkan, keterangan default kosong untuk: " . implode(', ', $blocked) . "\n"); exit(1); }
if (!isset($opt['apply'])) { echo "Dry-run. Jalankan dengan --apply untuk menulis.\n"; exit(0); }
if (!$plan) { echo "Tidak ada yang perlu diubah.\n"; exit(0); }

// Tabel MyISAM tidak bisa rollback: simpan salinan baris terdampak dulu (sekali; backup awal tidak ditimpa).
$bak = 'jurnal_bak_buk030_' . date('Ymd');
$c->query("CREATE TABLE IF NOT EXISTS {$gl}.{$bak} AS SELECT * FROM {$gl}.jurnal WHERE no_reff LIKE 'BUK030PAY2026%'");
$c->query("CREATE TABLE IF NOT EXISTS {$bak} AS SELECT * FROM jurnal WHERE nomor LIKE 'BUK030PAY2026%'");
echo "Backup: {$gl}.{$bak} dan {$cfg['database']}.{$bak}\n";

$changed = 0;
foreach ($plan as $p) {
    // keterangan='' menjaga idempotensi dan tidak menimpa isian manual.
    $c->execute_query("UPDATE jurnal SET keterangan=? WHERE nomor=? AND jenis_jurnal='BUK030' AND keterangan=''", [$p['ket'], $p['ref']]);
    $changed += $c->affected_rows;
    $c->execute_query("UPDATE {$gl}.jurnal SET keterangan=? WHERE no_reff=? AND tipe='BUK' AND keterangan=''", [$p['ket'], $p['ref']]);
    $changed += $c->affected_rows;
}
$left = $rows("SELECT
    (SELECT COUNT(*) FROM jurnal WHERE nomor LIKE 'BUK030PAY2026%' AND keterangan='') src,
    (SELECT COUNT(*) FROM {$gl}.jurnal WHERE no_reff LIKE 'BUK030PAY2026%' AND keterangan='') gl")[0];
printf("Selesai: %d baris diubah. Sisa kosong -> sumber: %d, GL: %d\n", $changed, $left['src'], $left['gl']);
exit($left['src'] || $left['gl'] ? 1 : 0);
