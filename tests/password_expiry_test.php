<?php
// php tests/password_expiry_test.php  (tanpa database: model, input, dan template dipalsukan)
define('BASEPATH', dirname(__DIR__) . '/system/');
error_reporting(E_ALL);
set_error_handler(function ($no, $message, $file, $line) { throw new ErrorException($message, 0, $no, $file, $line); });

class Redirected extends Exception {}
function redirect($uri = '') { throw new Redirected($uri); }
function &get_instance() { return $GLOBALS['ci']; }
function lang($key) { return $key; }
function check($ok, $message) { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } echo "PASS: $message\n"; }
function redirect_of($callback) { try { $callback(); } catch (Redirected $e) { return $e->getMessage(); } return null; }

class Fake_ci
{
    public $user; public $saved; public $post = array(); public $save_ok = true; public $view; public $vars = array(); public $message;
    public $load, $lang, $session, $users_model, $template, $input;
    public function __construct() { $this->load = $this->lang = $this->session = $this->users_model = $this->template = $this->input = $this; }
    public function __call($name, $args) { return null; }
    public function userdata($key) { return $key === 'app_session' ? array('id_user' => 7) : null; }
    public function find($id) { return $id == 7 ? $this->user : false; }
    public function update($id, $data) { $this->saved = $data; return $this->save_ok; }
    public function method() { return $this->post ? 'post' : 'get'; }
    public function post($key) { return $this->post[$key] ?? null; }
    public function set($key, $value) { $this->vars[$key] = $value; }
    public function set_message($message) { $this->message = $message; }
    public function render($view) { $this->view = $view; }
}
class Admin_Controller
{
    protected $allow_expired_password = false;
    public $auth, $users_model, $input, $template;
    public function __construct() { $this->auth = new Auth(); $this->users_model = $this->input = $this->template = get_instance(); }
    public function boleh_kedaluwarsa() { return $this->allow_expired_password; }
}

$ci = new Fake_ci();
require dirname(__DIR__) . '/application/modules/users/libraries/Auth.php';
require dirname(__DIR__) . '/application/modules/users/controllers/Password.php';

check(!Auth::password_expired('2026-01-15 08:00:00', '2026-04-14'), 'sehari sebelum 3 bulan masih berlaku');
check(Auth::password_expired('2026-01-15 23:59:59', '2026-04-15'), 'tepat 3 bulan wajib ganti, jam diabaikan');
check(Auth::password_expired('2026-01-15 08:00:00', '2027-01-01'), 'lebih dari 3 bulan wajib ganti');
check(Auth::password_expiry_date('2026-11-30 10:00:00') === '2027-03-02', 'akhir bulan: 30 November menjadi 2 Maret, tidak lebih cepat dari 3 bulan');

$hash = password_hash('Lama#1', PASSWORD_BCRYPT, array('cost' => 4));
$tua  = date('Y-m-d H:i:s', strtotime('-4 months'));
$user = function ($changed_at) use ($hash) { return (object) array('id_user' => 7, 'password' => $hash, 'password_changed_at' => $changed_at); };

$ci->user = $user(date('Y-m-d H:i:s'));
check(redirect_of(function () { (new Auth())->enforce_password_age(); }) === null, 'password baru: tidak diarahkan');
check(redirect_of(function () { (new Auth())->restrict(); }) === null, 'password baru: restrict() meloloskan');
check(redirect_of(function () { (new Password())->index(); }) === '/', 'password baru: halaman ganti password menuju dashboard');

$ci->user = $user($tua);
check(redirect_of(function () { (new Auth())->enforce_password_age(); }) === 'users/password', 'kedaluwarsa: diarahkan ke ganti password');
check(redirect_of(function () { (new Auth())->restrict('Invoicing.Manage'); }) === 'users/password', 'kedaluwarsa: restrict() (Jurnal_fn) menahan');
check((new Password())->boleh_kedaluwarsa(), 'halaman ganti password dikecualikan, tidak redirect berulang');

$submit = function ($old, $new, $repeat) use ($ci) {
    $ci->saved = $ci->view = null; $ci->vars = array();
    $ci->post = array('old_password' => $old, 'new_password' => $new, 'repeat_password' => $repeat);
    return redirect_of(function () { (new Password())->index(); });
};
$ditolak = function ($field, $key) use ($ci) { return $ci->saved === null && $ci->view === 'password_form' && $ci->vars['errors'] === array($field => $key); };

$submit('Salah', 'Baru#2026', 'Baru#2026');
check($ditolak('old_password', 'users_old_password_wrong'), 'password lama salah ditolak');
$submit('Lama#1', 'Lama#1', 'Lama#1');
check($ditolak('new_password', 'users_new_password_same'), 'password baru sama dengan yang lama ditolak');
$submit('Lama#1', 'Baru#2026', 'Baru#2027');
check($ditolak('repeat_password', 'users_repeat_password_mismatch'), 'ulangan tidak cocok ditolak');
$submit('', '', '');
check($ci->saved === null, 'isian kosong ditolak');

foreach (array('Aa#4567' => '7 karakter', 'baru#2026' => 'tanpa huruf besar', 'BARU#2026' => 'tanpa huruf kecil', 'Baru#baru' => 'tanpa angka', 'Baru2026' => 'tanpa simbol', 'Baru 2026' => 'spasi bukan simbol') as $lemah => $sebab) {
    $submit('Lama#1', $lemah, $lemah);
    check($ditolak('new_password', 'users_password_weak'), "password lemah ditolak: $sebab");
}
check(Auth::password_is_strong('Aa#45678'), 'tepat 8 karakter dengan semua syarat diterima');

check($submit('Lama#1', 'Diskon%20ok', 'Diskon%20ok') === '/', 'isian benar menuju dashboard');
check(password_verify('Diskon%20ok', $ci->saved['password']), 'password disimpan persis seperti yang diketik');
check(!Auth::password_expired($ci->saved['password_changed_at']), 'hitungan 3 bulan mulai lagi');

$ci->save_ok = false;
check($submit('Lama#1', 'Baru#2026', 'Baru#2026') === null && $ci->vars['save_error'] !== '', 'gagal simpan: tetap di halaman dengan pesan');

check(strpos(file_get_contents(dirname(__DIR__) . '/index.php'), "date_default_timezone_set('Asia/Jakarta');") !== false, 'jam program dikunci ke WIB');
// Penjagaan dipasang di jalur yang benar, dan login membaca password apa adanya.
$app = dirname(__DIR__) . '/application/';
check(preg_match('/if \(!\$this->allow_expired_password\)\s*\{\s*\$this->auth->enforce_password_age\(\);/', file_get_contents($app . 'core/Admin_Controller.php')) === 1, 'Admin_Controller memanggil penjagaan');
check(!preg_match('/xss_clean\([^;]*post\(\'password\'\)/', file_get_contents($app . 'modules/users/controllers/Users.php')), 'login tidak memfilter password');
