<?php
// php tests/jurnal_cek_gl_test.php  (tanpa database: hasil agregat GL dipalsukan)
define('BASEPATH', dirname(__DIR__) . '/system/');
define('DBACC', 'gl');
class CI_Model {}
class Fake_db
{
    public $row;
    public function query($sql, $bind) { return $this->row === false ? false : $this; }
    public function row() { return (object) $this->row; }
}
require dirname(__DIR__) . '/application/modules/jurnal_nomor/models/Jurnal_model.php';
function check($ok, $message) { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } echo "PASS: $message\n"; }

$m = new class extends Jurnal_model { public $db; public function __construct() { $this->db = new Fake_db(); } };
$revenue = function ($net, $net_id, $pengakuan, $nilai_so) use ($m) {
    $m->db->row = ['net' => $net, 'net_id' => $net_id, 'nomor' => $net == 0 && $net_id == 0 ? null : 'JV1'];
    return $m->cek_gl_revenue(1, '001/WI/SO/X/2026', $pengakuan, $nilai_so) !== null;
};
check(!$revenue(0, 0, 100, 100), 'revenue: posting pertama lolos');
check(!$revenue(0, 0, 105, 100), 'revenue: posting pertama lolos walau di atas nilai SO');
check(!$revenue(50, 0, 50, 100), 'revenue: termin kedua 50%/50% lolos');
check($revenue(50, 50, 50, 100), 'revenue: termin yang sama (id sama) diposting ulang ditolak');
check($revenue(100, 0, 100, 100), 'revenue: dibuat ulang dengan id lain ditolak');
check(!$revenue(0, 100, 100, 100), 'revenue: sudah dibalik accounting boleh diposting ulang');

$m->db->row = ['net' => 100, 'nomor' => 'JV1'];
check($m->cek_gl_invoice('P1', 'WI-1/10-2026') === 'JV1', 'invoice: sudah ada di GL ditolak');
$m->db->row = ['net' => 0, 'nomor' => 'JV1, JV2'];
check($m->cek_gl_invoice('P1', 'WI-1/10-2026') === null, 'invoice: sudah dibalik boleh diposting ulang');

$m->db->row = ['nomor' => 'BM1'];
check($m->cek_gl_penerimaan('PN-1') === 'BM1', 'penerimaan: sudah ada di GL ditolak');
$m->db->row = ['nomor' => null];
check($m->cek_gl_penerimaan('PN-1') === null, 'penerimaan: belum ada jurnal lolos');

$m->db->row = false;
try { $m->cek_gl_penerimaan('PN-1'); $gagal = false; } catch (RuntimeException $e) { $gagal = true; }
check($gagal, 'query GL gagal -> posting dibatalkan, bukan dianggap aman');
