<?php
/**
 * Pulihkan nilai SO 026/WI/SO/XI/2026 (no_so P2603752) yang tersimpan 0.
 * Default: preview read-only. Apply: --apply --preview-file=FILE --actor=NAMA
 */
const SO_NO_SURAT = '026/WI/SO/XI/2026';

function so_nilai_preview(mysqli $db, bool $lock = false): array
{
    $suffix = $lock ? ' FOR UPDATE' : '';
    $q = function (string $sql) use ($db) { return $db->query($sql)->fetch_all(MYSQLI_ASSOC); };
    $esc = $db->real_escape_string(SO_NO_SURAT);

    $hd = $q("SELECT no_so,no_penawaran,ppn,nilai_so,nilai_ppn,grand_total FROM tr_sales_order WHERE no_surat='$esc'" . $suffix);
    if (count($hd) !== 1) { return ['ready' => false, 'reason' => 'SO tidak ditemukan atau ganda', 'updates' => []]; }
    $hd = $hd[0];
    $so = $db->real_escape_string($hd['no_so']);
    $pn = $db->real_escape_string($hd['no_penawaran']);

    $det = $q("SELECT id_so_detail,qty_so,harga_satuan,nilai_diskon,freight_cost,total_harga FROM tr_sales_order_detail WHERE no_so='$so' ORDER BY id_so_detail" . $suffix);
    $pen = $q("SELECT nilai_penawaran,nilai_ppn,grand_total FROM tr_penawaran WHERE no_penawaran='$pn'")[0] ?? null;
    $inv = $q("SELECT nilai_invoice FROM tr_invoice WHERE no_so='$so'");
    $rev = (int) $q("SELECT COUNT(*) n FROM tr_revenue WHERE no_so='$so'")[0]['n'];

    $reason = '';
    $total = 0.0;
    $updates = [];
    foreach ($det as $d) {
        $line = round((float) $d['qty_so'] * (float) $d['harga_satuan'] - (float) $d['nilai_diskon'] + (float) $d['freight_cost'], 2);
        $total += $line;
        $updates[] = ['table' => 'tr_sales_order_detail', 'key' => 'id_so_detail', 'id' => $d['id_so_detail'], 'field' => 'total_harga', 'from' => (float) $d['total_harga'], 'to' => $line];
        if ((float) $d['total_harga'] !== 0.0) { $reason = 'Detail sudah terisi'; }
    }
    $total = round($total, 2);
    $ppn = round($total * (float) $hd['ppn'] / 100, 2);
    $grand = round($total + $ppn, 2);

    if ((float) $hd['nilai_so'] !== 0.0 || (float) $hd['grand_total'] !== 0.0) { $reason = 'Header sudah terisi'; }
    if ($rev > 0) { $reason = 'Revenue sudah dibuat'; }
    if (!$pen || abs((float) $pen['nilai_penawaran'] - $total) > 0.01 || abs((float) $pen['grand_total'] - $grand) > 0.01) { $reason = 'Hasil hitung tidak cocok dengan penawaran'; }
    foreach ($inv as $i) { if (abs((float) $i['nilai_invoice'] - $grand) > 0.01) { $reason = 'Hasil hitung tidak cocok dengan invoice'; } }
    if ($total <= 0) { $reason = 'Total terhitung 0'; }

    if (!$reason) {
        foreach (['nilai_so' => $total, 'nilai_ppn' => $ppn, 'grand_total' => $grand] as $f => $v) {
            $updates[] = ['table' => 'tr_sales_order', 'key' => 'no_so', 'id' => $hd['no_so'], 'field' => $f, 'from' => (float) $hd[$f], 'to' => $v];
        }
    }

    $audit = $q("SELECT s.no_surat,d.id_so_detail,d.nama_produk FROM tr_sales_order_detail d JOIN tr_sales_order s ON s.no_so=d.no_so WHERE d.total_harga=0 AND s.nilai_so>0 ORDER BY s.created_on DESC");
    return [
        'ready' => $reason === '', 'reason' => $reason, 'no_so' => $hd['no_so'],
        'total' => $total, 'ppn' => $ppn, 'grand_total' => $grand, 'revenue_rows' => $rev,
        'source_hash' => hash('sha256', json_encode([$hd, $det, $pen, $inv, $rev])),
        'updates' => $reason ? [] : $updates,
        'audit_detail_nol_header_terisi' => ['count' => count($audit), 'rows' => $audit],
    ];
}

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) { return; }

$options = getopt('', ['apply', 'preview-file:', 'actor:']);
try {
    define('BASEPATH', dirname(__DIR__) . '/system/'); define('ENVIRONMENT', 'development');
    require dirname(__DIR__) . '/application/config/development/database.php';
    $c = $db['default'];
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $m = mysqli_init(); $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
    $m->real_connect($c['hostname'], $c['username'], $c['password'], $c['database'], (int) ($c['port'] ?? 3306));
    $m->set_charset('utf8mb4');
    $target = hash('sha256', $c['hostname'] . ':' . ($c['port'] ?? 3306) . '/' . $c['database']);

    if (!isset($options['apply'])) {
        $m->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
        $report = so_nilai_preview($m) + ['target' => $target, 'target_label' => $c['hostname'] . '/' . $c['database']];
        $m->rollback();
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
        exit($report['ready'] ? 0 : 2);
    }

    if (empty($options['preview-file']) || empty($options['actor'])) { throw new DomainException('Apply memerlukan --preview-file dan --actor.'); }
    $approved = json_decode(file_get_contents($options['preview-file']), true, 512, JSON_THROW_ON_ERROR);
    if (($approved['target'] ?? '') !== $target) { throw new DomainException('Target database berbeda dari preview.'); }
    if (empty($approved['ready'])) { throw new DomainException('Preview tidak siap: ' . ($approved['reason'] ?? '')); }

    $m->begin_transaction();
    $fresh = so_nilai_preview($m, true);
    if (!$fresh['ready'] || $fresh['source_hash'] !== $approved['source_hash']) { throw new DomainException('Data berubah sejak preview: ' . $fresh['reason']); }
    foreach ($fresh['updates'] as $u) {
        $stmt = $m->prepare("UPDATE {$u['table']} SET {$u['field']}=? WHERE {$u['key']}=?");
        $stmt->bind_param('ds', $u['to'], $u['id']);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) { throw new RuntimeException("Update {$u['table']}.{$u['field']} tidak mengubah tepat 1 baris."); }
    }
    $after = so_nilai_preview($m, true);
    if ($after['updates'] || $after['reason'] !== 'Header sudah terisi') { throw new RuntimeException('Baca-ulang tidak sesuai: ' . $after['reason']); }
    $m->commit();
    echo json_encode(['applied' => true, 'actor' => $options['actor'], 'changed' => count($fresh['updates']), 'total' => $fresh['total'], 'grand_total' => $fresh['grand_total']], JSON_PRETTY_PRINT), "\n";
} catch (Throwable $e) {
    if (isset($m) && $m instanceof mysqli) { try { $m->rollback(); } catch (Throwable $x) {} }
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
}
