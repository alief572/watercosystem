<?php
// php tests/request_payment_keterangan_test.php
define('BASEPATH', dirname(__DIR__) . '/system/');
class BF_Model {}
require dirname(__DIR__) . '/application/modules/request_payment/models/Request_payment_model.php';
function check($ok, $message) { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } echo "PASS: $message\n"; }

$m = new Request_payment_model();
check($m->journalNote('', 'ER-2026-00402', 'GOOGLE INDONESIA - TOP UP ADS [OKT 26]') === 'ER-2026-00402 GOOGLE INDONESIA - TOP UP ADS [OKT 26]', 'kosong -> format lama "<no_doc> <keperluan>"');
check($m->journalNote('  ', ' ER-1 ', ' Kas  ') === 'ER-1 Kas', 'spasi diabaikan dan dirapikan');
check($m->journalNote('Isi manual', 'ER-1', 'Kas') === 'Isi manual', 'isian user tetap diutamakan');
check($m->journalNote('', 'ER-1', null) === 'ER-1', 'keperluan null -> no_doc saja');
check($m->journalNote('', '', '') === '', 'tanpa sumber tetap kosong (dicegah di level script/GL fallback)');
check(mb_strlen($m->journalNote('', 'ER-1', str_repeat('é', 200))) === 150, 'dipotong 150 karakter (multibyte aman)');
