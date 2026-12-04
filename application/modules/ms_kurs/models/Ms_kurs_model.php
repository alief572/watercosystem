<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * @author Yunas Handra
 * @copyright Copyright (c) 2018, Yunas Handra
 *
 * This is model class for table "Customer"
 */

class Ms_kurs_model extends BF_Model
{

    /**
     * @var string  User Table Name
     */
    protected $table_name = 'ms_kurs';
    protected $key        = 'id';

    /**
     * @var string Field name to use for the created time column in the DB table
     * if $set_created is enabled.
     */
    protected $created_field = 'created_on';

    /**
     * @var string Field name to use for the modified time column in the DB
     * table if $set_modified is enabled.
     */
    protected $modified_field = 'modified_on';

    /**
     * @var bool Set the created time automatically on a new record (if true)
     */
    protected $set_created = true;

    /**
     * @var bool Set the modified time automatically on editing a record (if true)
     */
    protected $set_modified = true;
    /**
     * @var string The type of date/time field used for $created_field and $modified_field.
     * Valid values are 'int', 'datetime', 'date'.
     */
    /**
     * @var bool Enable/Disable soft deletes.
     * If false, the delete() method will perform a delete of that row.
     * If true, the value in $deleted_field will be set to 1.
     */
    protected $soft_deletes = true;

    protected $date_format = 'datetime';

    /**
     * @var bool If true, will log user id in $created_by_field, $modified_by_field,
     * and $deleted_by_field.
     */
    protected $log_user = true;

    /**
     * Function construct used to load some library, do some actions, etc.
     */
    public function __construct()
    {
        parent::__construct();
    }
	
	
    function generate_id($kode='') {
      $query = $this->db->query("SELECT MAX(id_type) as max_id FROM ms_inventory_type");
      $row = $query->row_array();
      $thn = date('y');
      $max_id = $row['max_id'];
      $max_id1 =(int) substr($max_id,3,5);
      $counter = $max_id1 +1;
      $idcust = "I".$thn.str_pad($counter, 5, "0", STR_PAD_LEFT);
      return $idcust;
	}

 	public function get_data($table,$where_field='',$where_value=''){
		if($where_field !='' && $where_value!=''){
			$query = $this->db->get_where($table, array($where_field=>$where_value));
		}else{
			$query = $this->db->get($table);
		}
		
		return $query->result();
	}
	
    public function get_datatable($start, $length, $search, $order)
    {
        // kolom index 1..3 dari tabel; 0 (#) dan action tidak sortable
        $cols  = array(1 => 'nilai_kurs', 2 => 'created_on', 3 => 'aktif');
        $total = $this->db->count_all('ms_kurs');

        $apply_search = function () use ($search) {
            if ($search !== '') {
                $this->db->group_start()
                    ->like('nilai_kurs', $search)
                    ->or_like('created_on', $search)
                    ->group_end();
            }
        };

        $apply_search();
        $filtered = $this->db->count_all_results('ms_kurs');

        $apply_search();
        if (isset($order['column'], $cols[(int) $order['column']])) {
            $col = $cols[(int) $order['column']];
            $dir = (isset($order['dir']) && $order['dir'] === 'desc') ? 'desc' : 'asc';
            $this->db->order_by($col, $dir);
        } else {
            // default: data terbaru di atas
            $this->db->order_by('id', 'desc');
        }
        if ($length > 0) {
            $this->db->limit($length, $start);
        }

        return array(
            'total'    => $total,
            'filtered' => $filtered,
            'data'     => $this->db->get('ms_kurs')->result(),
        );
    }

    /**
     * Jadikan $nilai sebagai kurs aktif: nonaktifkan kurs lama, insert kurs baru,
     * lalu hitung ulang kurs & harga_rupiah di ms_product_pricelist.
     * Pemanggil wajib membungkus dengan transaksi.
     */
    public function set_kurs_aktif($nilai, $user_id)
    {
        $this->db->update('ms_kurs', array(
            'aktif'       => 'N',
            'modified_by' => $user_id,
        ));

        $this->db->insert('ms_kurs', array(
            'nilai_kurs' => $nilai,
            'aktif'      => 'Y',
            'created_on' => date('Y-m-d H:i:s'),
            'created_by' => $user_id,
            'deleted'    => '0',
        ));

        // harga rupiah pricelist harus selalu mengikuti kurs aktif
        $this->db->set('kurs', $nilai)
            ->set('harga_rupiah', 'total_pricelist * ' . (float) $nilai, false)
            ->update('ms_product_pricelist');
    }

    function getById($id)
    {
       return $this->db->get_where('ms_kurs',array('id' => $id))->row_array();
    }   

}
