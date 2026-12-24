<?php
// EXPENSE_TEST_DB=1 php -d extension=mysqli tests/expense_approval_test.php
if (PHP_SAPI !== 'cli' || getenv('EXPENSE_TEST_DB') !== '1') exit("Set EXPENSE_TEST_DB=1 for temporary-table tests.\n");
error_reporting(E_ALL);
set_error_handler(function ($level,$message,$file,$line) {
    if (error_reporting() & $level) throw new ErrorException($message,0,$level,$file,$line);
    return false;
});
define('BASEPATH',dirname(__DIR__) . '/system/');
define('APPPATH',dirname(__DIR__) . '/application/');
define('FCPATH',dirname(__DIR__) . '/');
define('ENVIRONMENT','development');
$_SERVER['HTTP_HOST']='localhost'; $_SERVER['SCRIPT_NAME']='/index.php';
class Admin_Controller { public $db,$auth,$input,$output,$Expense_model,$All_model,$template,$status,$load,$upload,$uri,$config; }
class BF_Model {
    public $db;
    function update_batch($rows,$key) { return $this->db->update_batch('tr_expense',$rows,$key); }
}
function log_message($level,$message) { $GLOBALS['expense_logs'][]=$message; }
function simpan_aktifitas(...$args) { $GLOBALS['expense_activity'][]=$args; }
function html_escape($value) { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); }
function base_url($path='') { return '/app/' . ltrim($path,'/'); }
function has_permission($permission) { return !in_array($permission,$GLOBALS['controller']->auth->denied,true); }
function check($ok,$message) { if (!$ok) throw new RuntimeException($message); echo "PASS: $message\n"; }
class Expense_http_error extends RuntimeException {}
function show_error($message,$status=500) { throw new Expense_http_error($message,$status); }
require BASEPATH . 'core/Common.php';
require BASEPATH . 'database/DB.php';
$db=array(); require APPPATH . 'config/development/database.php'; $config=$db['default'];
if (!in_array($config['hostname'],array('localhost','127.0.0.1','db'),true)) throw new RuntimeException('Refuse remote database');
$config['hostname']='127.0.0.1'; $config['db_debug']=false; $connection=DB($config,true);
if (!$connection->conn_id) throw new RuntimeException('Local database unavailable');
define('DBERP',$config['database']); define('DBACC','gl_waterco');
function sql($query,$binds=array()) {
    global $connection;
    $result=$connection->query($query,$binds);
    if (!$result) throw new RuntimeException($connection->error()['message']);
    return $result;
}
foreach (array('tr_expense','tr_expense_detail','request_payment','payment_approve','users','tr_kasbon','tr_transport_req') as $table) {
    $definition=array_values(sql('SHOW CREATE TABLE `' . $table . '`')->row_array())[1];
    sql(preg_replace('/^CREATE TABLE /','CREATE TEMPORARY TABLE ',$definition));
}
sql("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
require APPPATH . 'modules/expense/models/Expense_model.php';
require APPPATH . 'modules/expense/controllers/Expense.php';
$controller=(new ReflectionClass('Expense'))->newInstanceWithoutConstructor();
$model=(new ReflectionClass('Expense_model'))->newInstanceWithoutConstructor();
$controller->db=$model->db=$connection; $controller->Expense_model=$model;
$controller->auth=new class {
    public $denied=array();
    function user_name() { return 'manager'; }
    function restrict($permission) { if (in_array($permission,$this->denied,true)) throw new DomainException('Denied'); }
};
$controller->input=new class {
    public $values=array(),$verb='post';
    function post($key=null) { return $key===null ? $this->values : ($this->values[$key] ?? null); }
    function method() { return $this->verb; }
};
$controller->output=new class { function set_content_type($type) { return $this; } };
$controller->All_model=new class {
    function dataUpdate($table,$data,$where) { global $connection; return $connection->where($where)->update($table,$data); }
    function GetComboBudget(...$args) { return array('C1'=>'Expense','C2'=>'Other'); }
    function Getcomboparamcoa($type) { return array('0'=>'Select','TAX'=>'Tax'); }
    function GetPettyCashCombo() { return array((object)array('nama'=>"Petty ' <tag>",'budget'=>10000,'approval'=>'manager','coa'=>'C1')); }
    function GetPettyCashComboCoa($name) { return $this->GetComboBudget(); }
    function GetOneTable(...$args) { return array((object)array('username'=>'manager','nama_karyawan'=>"Manager ' <tag>")); }
    function GetCoaCombo(...$args) { return array('BANK'=>'Bank'); }
};
$controller->status=array('0'=>'Baru','1'=>'Disetujui','9'=>'Ditolak');
function callExpense($method,...$args) {
    global $controller;
    ob_start();
    try { $controller->$method(...$args); $body=ob_get_contents(); } finally { ob_end_clean(); }
    $result=json_decode($body,true);
    check(is_array($result),$method . ' returns JSON without warnings');
    return $result;
}
sql("INSERT INTO tr_expense (id,no_doc,tgl_doc,nama,informasi,status,jumlah) VALUES (1,'E1','2026-11-13','owner','Expense',0,100)");
sql("INSERT INTO tr_expense_detail (id,no_doc,tanggal,deskripsi,qty,harga,total_harga,expense,kasbon,coa,doc_file,created_by,created_on) VALUES (11,'E1','2026-11-13','Item',1,100,100,100,0,'C1','old.pdf','owner','2026-11-13 10:00:00')");
$controller->auth->denied=array('Expense_Approval.Manage');
try { callExpense('approve','1'); throw new LogicException('Approval permission bypass'); }
catch (DomainException $e) { check($e->getMessage()==='Denied','Approve requires Expense_Approval.Manage'); }
$controller->auth->denied=array();
function snapshot() {
    return array(sql('SELECT * FROM tr_expense ORDER BY id')->result_array(),sql('SELECT * FROM tr_expense_detail ORDER BY id')->result_array());
}
function postExpense($rows=null) {
    global $controller,$model;
    $_FILES=array();
    $rows=$rows ?? array(array('record_id'=>'11','qty'=>'2','harga'=>'100'));
    $post=array('id'=>'1','no_doc'=>'E1','informasi'=>'Changed','note'=>'Note','approval_version'=>$model->approvalState('1')[2],
        'add_ppn_nilai'=>'10.25','add_pph_nilai'=>'5.50','add_pph_coa'=>'TAX','grand_total'=>'FORGED');
    foreach ($rows as $i=>$row) {
        $row+=array('record_id'=>'','detail_id'=>(string)($i+1),'id_kasbon'=>'','deskripsi'=>'Item','qty'=>'1','harga'=>'100',
            'tanggal'=>'2026-11-13','keterangan'=>"Note ' <tag>",'coa'=>'C1','filename'=>'FORGED.pdf','created_by'=>'FORGED');
        foreach ($row as $key=>$value) $post[$key][]=$value;
    }
    $controller->input->values=$post;
}
postExpense(); $before=snapshot();
$controller->auth->denied=array('Expense_Approval.Manage');
foreach (array('save_edit','reject') as $method) {
    $controller->input->values['table']='tr_expense';
    try { callExpense($method); throw new LogicException('Permission bypass'); }
    catch (DomainException $e) { check($e->getMessage()==='Denied',$method . ' requires approval Manage'); }
}
check(snapshot()===$before,'Permission failures leave database unchanged');
$controller->auth->denied=array(); postExpense();
check(callExpense('save_edit')['save']===true,'Draft edit succeeds');
$edited=sql('SELECT * FROM tr_expense_detail WHERE id=11')->row();
$header=sql('SELECT * FROM tr_expense WHERE id=1')->row();
check($edited->created_by==='owner' && $edited->doc_file==='old.pdf' && (float)$edited->total_harga===200.0,'Edit retains detail ID, creation metadata and attachment');
check(abs((float)$header->jumlah-204.75)<.001,'Server computes expense plus PPN minus PPh instead of posted total');
$before=snapshot();
check(callExpense('save_edit')['save']===false && snapshot()===$before,'Stale form cannot overwrite newer edit');
foreach (array(array('record_id'=>array('999')),array('detail_id'=>array('x')),array('qty'=>array('1.1')),array('harga'=>array('-1')),
    array('tanggal'=>array('2026-02-31')),array('coa'=>array('FOREIGN')),array('keterangan'=>array()),array('no_doc'=>'OTHER'),
    array('record_id'=>array(1=>'11')),array('approval_version'=>''),
    array('deskripsi'=>array('')),array('deskripsi'=>array(str_repeat('a',256))),array('id_kasbon'=>array('FORGED')),array('id'=>'1abc')) as $bad) {
    postExpense(); $controller->input->values=array_replace($controller->input->values,$bad); $before=snapshot();
    check(callExpense('save_edit')['save']===false && snapshot()===$before,'Invalid edit leaves header and detail unchanged');
}
postExpense(array(array('record_id'=>'11'),array('record_id'=>'11'))); $before=snapshot();
check(callExpense('save_edit')['save']===false && snapshot()===$before,'Duplicate detail IDs rejected');
postExpense(array(array('record_id'=>'11'),array('detail_id'=>'1')));
check(callExpense('save_edit')['save']===false && snapshot()===$before,'Duplicate upload row IDs rejected');
postExpense(array(array('record_id'=>'11','qty'=>'0')));
check(callExpense('save_edit')['save']===false && snapshot()===$before,'All-zero quantities cannot erase document');
postExpense(array(array('record_id'=>'11','qty'=>'0'),array('harga'=>'22')));
check(callExpense('save_edit')['save']===true && !sql('SELECT id FROM tr_expense_detail WHERE id=11')->row(),'Omitted/zero row removed only after valid replacement');
$new=sql("SELECT * FROM tr_expense_detail WHERE no_doc='E1'")->row();
sql("UPDATE tr_expense_detail SET id_kasbon='K1',kasbon=500,expense=0,harga=0,total_harga=0 WHERE id=?",array($new->id));
postExpense(array(array('record_id'=>(string)$new->id,'id_kasbon'=>'K1','qty'=>'1','harga'=>'0')));
check(callExpense('save_edit')['save']===true && (float)sql('SELECT jumlah FROM tr_expense WHERE id=1')->row()->jumlah===-495.25,'Existing Kasbon keeps valid negative net expense');
postExpense(array(array('record_id'=>(string)$new->id,'id_kasbon'=>'K1','qty'=>'1','harga'=>'1'))); $before=snapshot();
check(callExpense('save_edit')['save']===false && snapshot()===$before,'Readonly Kasbon financial fields cannot be forged');
foreach (array('request_payment','payment_approve') as $table) {
    $id=$table==='request_payment' ? 99 : 'PAYTEST';
    $connection->insert($table,array('id'=>$id,'no_doc'=>'E1','tipe'=>'expense'));
    postExpense(); $before=snapshot();
    check(callExpense('approve','1')['save']===false && snapshot()===$before,'Downstream ' . $table . ' blocks approval');
    $connection->where('id',$id)->delete($table);
}
sql('UPDATE tr_expense_detail SET status=1 WHERE id=?',array($new->id));
postExpense(); $before=snapshot();
check(callExpense('approve','1')['save']===false && snapshot()===$before,'Processed detail blocks approval');
sql('UPDATE tr_expense_detail SET status=0 WHERE id=?',array($new->id));
foreach (array(array('tanggal','0000-00-00'),array('qty',0),array('harga',-1),array('expense',-1),array('kasbon',-1),array('total_harga',-1)) as $invalid) {
    $saved=sql('SELECT * FROM tr_expense_detail WHERE id=?',array($new->id))->row();
    $connection->where('id',$new->id)->update('tr_expense_detail',array($invalid[0]=>$invalid[1]));
    postExpense(); $before=snapshot();
    check(callExpense('approve','1')['save']===false && snapshot()===$before,'Invalid stored ' . $invalid[0] . ' blocks approval without changing document');
    $connection->where('id',$new->id)->update('tr_expense_detail',array($invalid[0]=>$saved->{$invalid[0]}));
}
postExpense(); $controller->input->verb='get';
check(callExpense('approve','1')['save']===false,'GET cannot approve');
$controller->input->verb='post';
foreach (array('',str_repeat('x',101),array()) as $reason) {
    postExpense(); $controller->input->values+=array('table'=>'tr_expense','reason'=>$reason); $before=snapshot();
    check(callExpense('reject')['save']===false && snapshot()===$before,'Reject reason required and limited to schema size');
}
$controller->input->values=array('table'=>'users','id'=>'1','reason'=>'No'); $before=snapshot();
check(callExpense('reject')['save']===false && snapshot()===$before,'Reject cannot select arbitrary database table');
class Expense_fault_db {
    public $connection,$fail,$db_debug=true,$active=false,$locks=0;
    function __construct($connection,$fail) { $this->connection=$connection; $this->fail=$fail; }
    function __call($method,$args) {
        if ($method==='trans_begin' && $this->fail==='begin') return false;
        if ($method==='trans_commit' && $this->fail==='commit') return false;
        if ($method==='trans_status' && $this->fail==='status') return false;
        if ($method==='update' && $this->fail===$args[0]) { $this->connection->reset_query(); return false; }
        if ($method==='insert' && $this->fail==='insert') return false;
        if ($method==='delete' && $this->fail==='delete') { $this->connection->reset_query(); return false; }
        if ($method==='update' && $this->fail==='throw') throw new RuntimeException('Injected');
        if ($method==='query' && str_contains($args[0],'FOR UPDATE')) {
            if (!$this->active) throw new LogicException('Lock outside transaction');
            $this->locks++;
        }
        $result=call_user_func_array(array($this->connection,$method),$args);
        if ($method==='trans_begin' && $result) $this->active=true;
        if (in_array($method,array('trans_commit','trans_rollback'),true) && $result) $this->active=false;
        return $result===$this->connection ? $this : $result;
    }
}
sql('UPDATE tr_expense_detail SET id_kasbon=NULL,kasbon=0,expense=100,harga=100,total_harga=100 WHERE id=?',array($new->id));
foreach (array('save_edit','approve','reject') as $method) foreach (array('begin','tr_expense','status','commit','throw') as $failure) {
    postExpense(array(array('record_id'=>(string)$new->id))); $controller->input->values+=array('table'=>'tr_expense','reason'=>'No');
    $before=snapshot(); $fault=new Expense_fault_db($connection,$failure); $controller->db=$model->db=$fault;
    check(callExpense($method,'1')['save']===false && snapshot()===$before,$method . ' rolls back on ' . $failure);
    check($fault->db_debug===true && end($GLOBALS['expense_activity'])[5]===0,'Failure restores debug and records failed audit');
    $controller->db=$model->db=$connection;
}
postExpense(array(array('record_id'=>(string)$new->id))); $controller->input->values+=array('table'=>'tr_expense','reason'=>'  Not allowed  ');
check(callExpense('reject')['save']===true && sql('SELECT st_reject FROM tr_expense WHERE id=1')->row()->st_reject==='Not allowed','Reject commits trimmed reason and status');
$before=snapshot(); check(callExpense('approve','1')['save']===false && snapshot()===$before,'Rejected request cannot be approved through stale route');
sql('UPDATE tr_expense SET status=0 WHERE id=1'); postExpense(array(array('record_id'=>(string)$new->id)));
$probe=new Expense_fault_db($connection,'probe'); $controller->db=$model->db=$probe;
check(callExpense('approve','1')['save']===true && $probe->locks===3 && !$probe->active,'Approve locks header and details within transaction and commits once');
$controller->db=$model->db=$connection; $before=snapshot();
check(callExpense('approve','1')['save']===false && snapshot()===$before,'Repeated approval cannot alter approved document');

// Native form helper with only the application container stubbed.
function &get_instance() { return $GLOBALS['controller']; }
$controller->uri=new class { function uri_string() { return 'expense/approval/1'; } };
$controller->config=new class {
    function site_url($path) { return '/app/' . $path; }
    function item($name) { return $name==='charset' ? 'UTF-8' : false; }
};
require BASEPATH . 'helpers/form_helper.php';
function renderExpense($view,$values) {
    global $controller;
    $render=function () use ($view,$values) { extract($values); include APPPATH . 'modules/expense/views/' . $view . '.php'; };
    ob_start();
    try { $render->call($controller); return ob_get_contents(); } finally { ob_end_clean(); }
}
$controller->template=new class {
    public $values=array(),$view;
    function set($key,$value) { $this->values[$key]=$value; }
    function render($view) { $this->view=$view; echo renderExpense($view,$this->values); }
};
function htmlExpense($method,...$args) {
    global $controller;
    ob_start();
    try { $controller->$method(...$args); return ob_get_contents(); }
    catch (Expense_http_error $e) {
        if ($e->getCode()===500) throw new RuntimeException(end($GLOBALS['expense_logs']),0,$e);
        throw $e;
    } finally { ob_end_clean(); }
}
sql("UPDATE tr_expense SET status=0,departement='1',informasi=?,note=?,add_ppn_coa='1108-01-01' WHERE id=1",array("Paid ' <tag>","Note ' <tag>"));
sql('UPDATE tr_expense_detail SET deskripsi=? WHERE id=?',array("Item ' <tag>",$new->id));
$controller->auth->denied=array('Expense_Approval.Manage');
$html=htmlExpense('approval','1');
check(!str_contains($html,'data-expense-action=') && str_contains($html,'data-expense-mode="approval"'),'View-only approval form hides mutations');
check(str_contains($html,'&lt;tag&gt;') && !str_contains($html,"Paid ' <tag>"),'Header and detail values escaped in rendered form');
$controller->auth->denied=array();
$html=htmlExpense('approval','1');
check(str_contains($html,'data-expense-action="approve"') && str_contains($html,'data-expense-action="reject"') && !str_contains($html,'function data_approve'),'Approval controls use isolated handlers');
$html=htmlExpense('view','1','approval');
check(str_contains($html,'data-expense-mode="view"') && !str_contains($html,'data-expense-action='),'Approval View stays read-only');
$html=htmlExpense('edit2','1');
check(str_contains($html,'name="record_id[]" value="' . $new->id . '"') && str_contains($html,'name="approval_version"'),'Edit form posts database ID separately from upload row token');
foreach (array('1abc','999') as $id) {
    try { htmlExpense('approval',$id); throw new LogicException('Bad form opened'); }
    catch (Expense_http_error $e) { check($e->getCode()===404,'Malformed or missing document returns controlled 404'); }
}
sql('UPDATE tr_expense SET pettycash=? WHERE id=1',array("Petty ' <tag>"));
$html=htmlExpense('approval','1');
check($controller->template->view==='form_pc' && str_contains($html,'data-expense-action="approve"'),'Petty Cash approval keeps same process and renders without warnings');
check(!str_contains($html,"Petty ' <tag>") && str_contains($html,'&lt;tag&gt;'),'Petty Cash labels escaped');
sql("UPDATE tr_expense_detail SET doc_file='../unsafe.pdf' WHERE id=?",array($new->id));
$html=htmlExpense('approval','1');
check(!str_contains($html,'/assets/expense/../') && !str_contains($html,'<iframe'),'Traversal attachment does not render a preview or download URL');
sql("UPDATE tr_expense_detail SET doc_file='old.docx' WHERE id=?",array($new->id));
$html=htmlExpense('approval','1');
check(str_contains($html,'/assets/expense/old.docx') && !str_contains($html,'<img') && !str_contains($html,'<iframe'),'Office attachments remain downloadable without image/PDF preview');
sql("UPDATE tr_expense_detail SET doc_file='old.pdf' WHERE id=?",array($new->id));
sql('UPDATE tr_expense SET pettycash=NULL WHERE id=1');
$GLOBALS['expense_rendered']=array();
foreach (array('approval','edit2') as $method) $GLOBALS['expense_rendered'][]=htmlExpense($method,'1');
$ordinary=$controller->template->values;
unset($ordinary['approval_context'],$ordinary['approval_version']);
$ordinary['edit']='0'; $ordinary['stsview']='';
$ordinaryHtml=renderExpense('form',$ordinary);
check(str_contains($ordinaryHtml,"$('#frm_data').on('submit'") && !str_contains($ordinaryHtml,'assets/js/expense_approval.js'),'Ordinary Expense form retains legacy submit handler');
$GLOBALS['expense_rendered'][]=$ordinaryHtml;
sql('UPDATE tr_expense SET pettycash=? WHERE id=1',array("Petty ' <tag>"));
$GLOBALS['expense_rendered'][]=htmlExpense('approval','1');
// Export rendered inline scripts only when requested; Node parses these without a browser.
if (getenv('EXPENSE_RENDER_JSON')==='1') echo 'RENDER_JSON:' . json_encode($GLOBALS['expense_rendered']) . "\n";

postExpense(array(array('record_id'=>(string)$new->id)));
$controller->input->values['add_pph_nilai']='0'; $controller->input->values['add_pph_coa']='0';
check(callExpense('save_edit')['save']===true,'No-tax dropdown placeholder remains valid when PPh is zero');
$controller->input->values=array('draw'=>2,'length'=>10);
$result=callExpense('data_expense_approval');
if (isset($result['error'])) throw new RuntimeException(end($GLOBALS['expense_logs']) . ': ' . $connection->error()['message']);
check($result['draw']===2 && $result['recordsTotal']===1 && $result['recordsFiltered']===1 && count($result['data'])===1,'Server-side table counts pending documents across creators');
check($result['data'][0]['nama']==='owner' && str_contains($result['data'][0]['action'],'/view/1/approval'),'Missing user master falls back to stored creator and View uses approval permission context');
check(str_contains($result['data'][0]['action'],'/edit2/1') && str_contains($result['data'][0]['action'],'/approval/1'),'Pending document exposes Edit and Approve to manager');
foreach (array('tr_expense_detail','request_payment','payment_approve') as $table) {
    if ($table==='tr_expense_detail') sql('UPDATE tr_expense_detail SET status=1 WHERE id=?',array($new->id));
    else $connection->insert($table,array('id'=>$table==='request_payment' ? 99 : 'PAYTEST','no_doc'=>'E1','tipe'=>'expense'));
    $result=callExpense('data_expense_approval');
    check(str_contains($result['data'][0]['action'],'/view/1/approval') && !str_contains($result['data'][0]['action'],'/edit2/') && !str_contains($result['data'][0]['action'],'/approval/1'),'Processed ' . $table . ' leaves only View action');
    if ($table==='tr_expense_detail') sql('UPDATE tr_expense_detail SET status=0 WHERE id=?',array($new->id));
    else $connection->where('no_doc','E1')->delete($table);
}
$controller->auth->denied=array('Expense_Approval.Manage');
$result=callExpense('data_expense_approval');
check(!str_contains($result['data'][0]['action'],'/edit2/') && !str_contains($result['data'][0]['action'],'/approval/1'),'View-only table does not expose Edit or Approve');
$controller->auth->denied=array('Expense_Approval.View');
foreach (array('list_expense_approval','data_expense_approval','approval') as $method) {
    try { callExpense($method,'1'); throw new LogicException('View bypass'); }
    catch (DomainException $e) { check($e->getMessage()==='Denied',$method . ' requires approval View'); }
}
$controller->auth->denied=array();
foreach (array("Needle_%!'",'<tag>') as $needle) {
    $connection->where('id',1)->update('tr_expense',array('informasi'=>$needle));
    $controller->input->values=array('search'=>array('value'=>$needle));
    $result=callExpense('data_expense_approval');
    check($result['recordsFiltered']===1 && $result['data'][0]['informasi']===html_escape($needle),'Table searches literal wildcard/quote characters and escapes HTML');
}
sql("INSERT INTO tr_expense (no_doc,status,nama) VALUES ('APPROVED',1,'other')");
for ($i=0;$i<105;$i++) $connection->insert('tr_expense',array('no_doc'=>'PAGE'.str_pad((string)$i,3,'0',STR_PAD_LEFT),'status'=>0,'nama'=>'other'));
$controller->input->values=array('length'=>-1); $result=callExpense('data_expense_approval');
check($result['recordsTotal']===106 && count($result['data'])===100 && !in_array('APPROVED',array_column($result['data'],'no_doc'),true),'Approval table excludes processed headers and caps page at 100');
$controller->input->values=array('start'=>10,'length'=>10,'order'=>array(array('column'=>1,'dir'=>'asc')));
$page=callExpense('data_expense_approval'); $controller->input->values['start']=0; $previous=callExpense('data_expense_approval');
check($page['data'][0]['no']===11 && !array_intersect(array_column($page['data'],'DT_RowId'),array_column($previous['data'],'DT_RowId')),'Stable pagination keeps adjacent pages disjoint');
foreach (array(array('draw'=>array()),array('start'=>-1),array('length'=>0),array('search'=>array('value'=>array())),array('search'=>array('value'=>str_repeat('x',256))),
    array('order'=>array(array('column'=>1,'dir'=>'desc; DROP TABLE tr_expense')))) as $bad) {
    $controller->input->values=$bad; $result=callExpense('data_expense_approval');
    check(isset($result['error']) && $result['data']===array(),'Invalid table input returns safe JSON error');
}
foreach (array('tr_kasbon','tr_transport_req') as $table) {
    $connection->insert($table,array('id'=>99,'no_doc'=>'LEGACY','status'=>0));
    $controller->input->values=array('table'=>$table,'id'=>'99','reason'=>'No');
    check(callExpense('reject')['save']===true && (int)sql('SELECT status FROM ' . $table . ' WHERE id=99')->row()->status===9,'Shared reject preserves existing ' . $table . ' caller');
}
class Expense_upload {
    public $config,$last,$created=array(),$calls=0,$failAt=0;
    function initialize($config) { $this->config=$config; }
    function do_upload($key) {
        if (++$this->calls===$this->failAt) return false;
        $this->last=$this->config['upload_path'] . DIRECTORY_SEPARATOR . 'expense-test-' . bin2hex(random_bytes(8)) . '.png';
        file_put_contents($this->last,base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $this->created[]=$this->last; return true;
    }
    function data() { return array('full_path'=>$this->last); }
    function display_errors(...$args) { return 'Invalid test MIME'; }
}
$controller->upload=new Expense_upload(); $controller->load=new class { function library($name) {} };
register_shutdown_function(function () use ($controller) {
    $root=realpath(FCPATH . 'assets/expense');
    foreach ($controller->upload->created as $file) if (dirname($file)===$root && str_starts_with(basename($file),'expense-test-') && is_file($file)) unlink($file);
});
function uploadExpense($line=1,$error=UPLOAD_ERR_OK) {
    $_FILES['doc_file_' . $line]=array('name'=>'test.png','type'=>'image/png','tmp_name'=>'unused-cli-transport','size'=>68,'error'=>$error);
}
postExpense(array(array('record_id'=>(string)$new->id))); uploadExpense();
check(callExpense('save_edit')['save']===true && is_file($controller->upload->last) && $controller->upload->config['detect_mime'] && $controller->upload->config['encrypt_name'],'Upload commits with native MIME detection and encrypted names');
$oldUpload=$controller->upload->last;
postExpense(array(array('record_id'=>(string)$new->id))); uploadExpense();
check(callExpense('save_edit')['save']===true && is_file($oldUpload),'Replacing attachment retains old file');
foreach (array('commit','tr_expense_detail','delete') as $failure) {
    postExpense(array(array('record_id'=>(string)$new->id))); uploadExpense(); $before=snapshot();
    $controller->db=$model->db=new Expense_fault_db($connection,$failure);
    check(callExpense('save_edit')['save']===false && snapshot()===$before && !is_file($controller->upload->last),'Failed ' . $failure . ' rolls back edit and removes new upload');
    $controller->db=$model->db=$connection;
}
postExpense(array(array('record_id'=>(string)$new->id),array('qty'=>'1'))); uploadExpense(1); uploadExpense(2);
$controller->upload->failAt=$controller->upload->calls+2; $before=snapshot();
check(callExpense('save_edit')['save']===false && snapshot()===$before && !is_file($controller->upload->last),'Second upload failure removes first upload and restores entire document');
$controller->upload->failAt=0;
foreach (array(UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_PARTIAL) as $error) {
    postExpense(array(array('record_id'=>(string)$new->id))); uploadExpense(1,$error); $before=snapshot();
    check(callExpense('save_edit')['save']===false && snapshot()===$before,'PHP upload error rejects whole edit');
}
require BASEPATH . 'libraries/Upload.php';
$native=new CI_Upload(array('allowed_types'=>'gif|jpg|png|jpeg|bmp|pdf|doc|docx|jfif'));
$native->file_ext='.pdf'; $native->file_type='application/pdf'; check($native->is_allowed_filetype(),'Native upload accepts PDF MIME');
$native->file_type='text/x-php'; check(!$native->is_allowed_filetype(),'Native upload rejects PHP disguised as PDF');
$native->file_ext='.png'; $native->file_temp=$oldUpload; $native->file_type='image/png'; check($native->is_allowed_filetype(),'Native upload validates actual image contents');
$native->file_temp=__FILE__; check(!$native->is_allowed_filetype(),'Native upload rejects text disguised as image');
