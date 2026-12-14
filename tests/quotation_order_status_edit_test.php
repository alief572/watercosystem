<?php
define('BASEPATH', dirname(__DIR__) . '/system/');
define('FCPATH', dirname(__DIR__) . '/');
#[AllowDynamicProperties]
class Admin_Controller {}
class Quotation_update_captured extends RuntimeException {}
class Quotation_edit_auth
{
    public function restrict($permission) {}
    public function user_id() { return 1; }
}
class Quotation_edit_input
{
    public $values;
    public function post() { return $this->values; }
}
class Quotation_edit_result
{
    public function __construct(private $rows) {}
    public function row() { return $this->rows ? (object) $this->rows[0] : null; }
    public function num_rows() { return count($this->rows); }
}
class Quotation_edit_database
{
    public $header;
    public $hasSo = false;
    public $rolledBack = false;
    public function trans_rollback() { $this->rolledBack = true; }
    public function query($sql, $bind)
    {
        if (str_contains($sql, 'FROM tr_sales_order ')) return new Quotation_edit_result($this->hasSo ? array(array(1)) : array());
        return new Quotation_edit_result(array($this->header));
    }
    public function trans_begin() {}
    public function where($key, $value) { return $this; }
    public function update($table, $data)
    {
        if ($table !== 'tr_penawaran') throw new RuntimeException('Unexpected table');
        $this->header = array_merge($this->header, $data);
        throw new Quotation_update_captured();
    }
}
$module = 'wt_penawaran';
$path = FCPATH . 'application/modules/' . $module . '/controllers/Wt_penawaran.php';
require $path;
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$controller = (new ReflectionClass('Wt_penawaran'))->newInstanceWithoutConstructor();
$controller->auth = new Quotation_edit_auth();
$controller->input = new Quotation_edit_input();
preg_match_all('/\$post\[\x27([^\x27]+)\x27\]/', file_get_contents($path), $keys);
$base = array_fill_keys($keys[1], '');
$base['no_penawaran'] = 'TEST-QUOTATION';
$base['email_customer'] = 'updated@example.test';
$cases = 0;
foreach (array(false, true) as $hasSo) {
    foreach (array('ind', 'stk') as $stored) {
        foreach (array('ind', 'stk', 'invalid', null) as $posted) {
            $controller->db = new Quotation_edit_database();
            $controller->db->header = array('order_status' => $stored);
            $controller->db->hasSo = $hasSo;
            $values = $base;
            unset($values['order_sts']);
            if ($posted !== null) $values['order_sts'] = $posted;
            $controller->input->values = $values;
            $valid = in_array($posted, array('ind', 'stk'), true);
            $rejected = $hasSo && $valid && $posted !== $stored;
            ob_start();
            try {
                $controller->SaveEditPenawaran();
                if (!$rejected) throw new RuntimeException('Header update was not reached');
            } catch (Quotation_update_captured $captured) {
                if ($rejected) throw new RuntimeException('Quotation with SO must not be updated');
            }
            $output = ob_get_clean();
            $expected = (!$hasSo && $valid) ? $posted : $stored;
            if ($controller->db->header['order_status'] !== $expected) {
                throw new RuntimeException('Unexpected stored Order Status');
            }
            if ($rejected) {
                if (!$controller->db->rolledBack || json_decode($output)->status !== 0) {
                    throw new RuntimeException('Rejection must roll back and report failure');
                }
            } elseif ($controller->db->header['email_customer'] !== $base['email_customer']) {
                throw new RuntimeException('Other quotation fields must remain editable');
            }
            $cases++;
        }
    }
}
echo $module . ": $cases Order Status cases passed\n";
