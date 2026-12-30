<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * @author CokesHome
 * @copyright Copyright (c) 2015, CokesHome
 *
 * This is controller for Users Management
 */

class Setting extends Admin_Controller {

    /**
     * Load the models, library, etc
     *
     *
     */

    //Permissions
    protected $viewPermission   = "Users.View";
    protected $addPermission    = "Users.Add";
    protected $managePermission = "Users.Manage";
    protected $deletePermission = "Users.Delete";

    public function __construct()
    {
    	parent::__construct();
        $this->lang->load('users');
        $this->load->model(array('users/users_model',
                                'users/groups_model',
                                'users/user_groups_model',
                                'users/permissions_model',
                                'users/user_permissions_model',
                                'Cabang/Cabang_model',
                                ));

        $this->template->page_icon('fa fa-users');

    }

    public function index()
    {
        $this->auth->restrict($this->viewPermission);

        $this->template->title(lang('users_manage_title'));
        $this->template->render('list');
    }

    // Data serverside daftar user (DataTable).
    public function data_users()
    {
        $this->auth->restrict($this->viewPermission);
        $this->load->helper('dt');
        dt_respond($this, function () {
            $data = dt_list($this->db, array(
                'draw' => $this->input->post('draw'), 'start' => $this->input->post('start'), 'length' => $this->input->post('length'),
                'search' => $this->input->post('search'), 'order' => $this->input->post('order'),
            ), array(
                'from'    => 'users',
                'select'  => 'id_user, username, email, nm_lengkap, alamat, kota, hp, st_aktif',
                'where'   => 'deleted = 0',
                'search'  => array('username', 'email', 'nm_lengkap', 'alamat', 'kota', 'hp'),
                'sort'    => array(1 => 'username', 2 => 'email', 3 => 'nm_lengkap', 4 => 'alamat', 5 => 'kota', 6 => 'hp', 7 => 'st_aktif'),
                'default' => 'nm_lengkap ASC, id_user ASC',
            ));
            $canManage = has_permission($this->managePermission);
            $rows = array(); $number = $data['start'];
            foreach ($data['rows'] as $row) {
                $action = '';
                if ($canManage) {
                    $action = '<a class="text-black" href="' . site_url('users/setting/edit/' . (int) $row->id_user) . '" title="Edit Data"><i class="fa fa-pencil"></i></a>';
                    if ((int) $row->id_user !== 1) {
                        $action .= '&nbsp;|&nbsp;<a class="text-black" href="' . site_url('users/setting/permission/' . (int) $row->id_user) . '" title="Edit Hak Akses"><i class="fa fa-shield"></i></a>';
                    }
                }
                $rows[] = array('DT_RowId' => 'user-' . (int) $row->id_user, 'no' => ++$number,
                    'username' => html_escape($row->username), 'email' => html_escape($row->email), 'nm_lengkap' => html_escape($row->nm_lengkap),
                    'alamat' => html_escape($row->alamat), 'kota' => html_escape($row->kota), 'hp' => html_escape($row->hp),
                    'status' => $row->st_aktif == 0 ? "<label class='label label-danger'>" . lang('users_td_aktif') . "</label>" : "<label class='label label-success'>" . lang('users_aktif') . "</label>",
                    'action' => $action);
            }
            return array('draw' => $data['draw'], 'recordsTotal' => $data['total'], 'recordsFiltered' => $data['filtered'], 'data' => $rows);
        }, 'Users table');
    }

    public function create()
    {
        $this->auth->restrict($this->addPermission);

        if(isset($_POST['save']))
        {
            if($this->save_user())
            {
                $this->template->set_message(lang('users_create_success'),'success');
                redirect('users/setting');
            }
        }

        $cabang = $this->Cabang_model->find_all();
        $this->template->set('cabang', $cabang);
        $this->template->title(lang('users_new_title'));
        $this->template->page_icon('fa fa-user');
        $this->template->render('users_form');
    }

    public function edit($id = 0)
    {
        $this->auth->restrict($this->managePermission);

        if($id == 0 || is_numeric($id) == FALSE)
        {
            $this->template->set_message(lang('users_invalid_id'), 'error');
            redirect('users/setting');
        }

        if(isset($_POST['save']))
        {
            if($this->save_user("update", $id))
            {
                $this->template->set_message(lang('users_edit_success'),'success');
				redirect('users/setting');
            }
        }

        $data = $this->users_model->find($id);

        if(!$data || $data->deleted == 1)
        {
            $this->template->set_message($data ? lang('users_already_deleted') : lang('users_invalid_id'), 'error');
            redirect('users/setting');
        }

        $this->template->set('cabang', $this->Cabang_model->find_all());
        $this->template->set('data', $data);
        $this->template->title(lang('users_edit_title'));
        $this->template->page_icon('fa fa-user');
        $this->template->render('users_form');
    }

    public function permission($id = 0)
    {
        $this->auth->restrict($this->managePermission);

        if($id == 0 || is_numeric($id) == FALSE || $id == 1)
        {
            $this->template->set_message(lang('users_invalid_id'), 'error');
            redirect('users/setting');
        }

        if(isset($_POST['save']))
        {
            if($this->save_permission($id))
            {
                $this->template->set_message(lang('users_permission_edit_success'), 'success');
            }
        }

        //User data
        $data = $this->users_model->find($id);

        if(!$data || $data->deleted == 1)
        {
            $this->template->set_message($data ? lang('users_already_deleted') : lang('users_invalid_id'), 'error');
            redirect('users/setting');
        }
        //All Permission
        $permissions = $this->permissions_model
                                            ->order_by("nm_permission","ASC")
                                            ->find_all();

        $auth_permissions = $this->get_auth_permission($id);

        $rows   = array();
        $header = array();
        $tmp    = array();
        if($permissions)
        {
            //table Header
            foreach ($permissions as $key => $pr) {
                $x = explode(".", $pr->nm_permission);
                if(!in_array($x[1], $header))
                {
                    $header[] = $x[1];
                    $tmp[$x[1]] = 0;
                }
            }
            //Temporary value
            foreach ($permissions as $key2 => $pr) {
                $x = explode(".", $pr->nm_permission);
                $rows[$x[0]] = $tmp;
            }
            //Actual value
            foreach ($permissions as $key3 => $pr) {
                $x = explode(".", $pr->nm_permission);
                //Rows
                $rows[$x[0]][$x[1]] = array('nm'=>$pr->nm_menu,'perm_id' => $pr->id_permission,'action_name' => $x[1], 'is_role_permission' => (isset($auth_permissions[$pr->id_permission]->is_role_permission) && $auth_permissions[$pr->id_permission]->is_role_permission == 1) ? 1 : '','value' => (isset($auth_permissions[$pr->id_permission]) ? 1 : 0));
            }
        }

        $this->template->set('data', $data);
        $this->template->set('header', $header);
        $this->template->set('permissions', $rows);

        $this->template->title(lang('users_edit_perm_title'));
        $this->template->page_icon('fa fa-shield');
        $this->template->render('user_permissions');
    }

    protected function save_permission($id_user = 0)
    {
        if($id_user == 0 || $id_user == "")
        {
            $this->template->set_message(lang('users_invalid_id'), 'error');
            return FALSE;
        }

        $id_permissions = $this->input->post('id_permissions');

        $insert_data = array();
        if($id_permissions)
        {
            foreach ($id_permissions as $key => $idp) {
                $insert_data[] = array(
                                'id_user' => $id_user,
                                'id_permission' => $idp
                                );
            }
        }

        // Hapus + insert dalam satu transaksi: bila insert gagal, izin lama user tidak hilang.
        $this->db->trans_start();
        $this->user_permissions_model->delete_where(array('id_user' => $id_user));
        if($insert_data)
        {
            $this->user_permissions_model->insert_batch($insert_data);
        }
        $this->db->trans_complete();
        $result = $this->db->trans_status();

        if($result === FALSE)
        {
            $this->template->set_message(lang('users_permission_edit_fail'), 'error');
            return FALSE;
        }

        unset($_POST['save']);

        return $result;
    }

    protected function get_auth_permission($id = 0)
    {
        $role_permissions = $this->users_model->select("permissions.*")
                                            ->join("user_groups","users.id_user = user_groups.id_user")
                                            ->join("group_permissions","user_groups.id_group = group_permissions.id_group")
                                            ->join("permissions","group_permissions.id_permission = permissions.id_permission")
                                            ->where("users.id_user", $id)
                                            ->find_all();

        $user_permissions = $this->users_model->select("permissions.*")
                                            ->join("user_permissions","users.id_user = user_permissions.id_user")
                                            ->join("permissions","user_permissions.id_permission = permissions.id_permission")
                                            ->where("users.id_user", $id)
                                            ->find_all();

        $merge = array();
        if($role_permissions)
        {
            foreach ($role_permissions as $key => $rp) {
                if(!isset($merge[$rp->id_permission]))
                {
                    $rp->is_role_permission = 1;
                    $merge[$rp->id_permission] = $rp;
                }
            }
        }

        if($user_permissions)
        {
            foreach ($user_permissions as $key => $up) {
                if(!isset($merge[$up->id_permission]))
                {
                    $up->is_role_permission = 0;
                    $merge[$up->id_permission] = $up;
                }
            }
        }

        return $merge;
    }

    protected function save_user($type = 'insert', $id = 0)
    {
        if($type == "insert")
        {

            $extra_rule = "|unique[users.username]";
            $rule_email = "|unique[users.email]";
        }
        else
        {
            $_POST['id_user'] = $id;
            $extra_rule = "|unique[users.username, users.id_user]";
            $rule_email = "|unique[users.email, users.id_user]";
        }

        $this->form_validation->set_rules('username', 'lang:users_username', 'required'.$extra_rule);
        if($type == "insert")
        {
            $this->form_validation->set_rules('password','lang:users_password','required');
            $this->form_validation->set_rules('re-password','lang:users_repassword','required|matches[password]');
        }
        else
        {
            if(!empty($_POST['password']))
            {
                $extra_rule = "|unique[users.username]";
                $this->form_validation->set_rules('password','lang:users_password','required');
                $this->form_validation->set_rules('re-password','lang:users_repassword','required|matches[password]');
            }
        }

        $this->form_validation->set_rules('email','lang:users_email','required|valid_email'.$rule_email);
        $this->form_validation->set_rules('nm_lengkap','lang:users_nm_lengkap','required');
        $this->form_validation->set_rules('alamat','lang:users_alamat','required');
        $this->form_validation->set_rules('kota','lang:users_kota','required');
        $this->form_validation->set_rules('hp','lang:users_hp','required');
        $this->form_validation->set_rules('st_aktif','lang:users_st_aktif','required');

        if($this->form_validation->run($this) === FALSE)
        {
            $this->template->set_message(validation_errors(),'error');
            return FALSE;
        }

        $username   = $this->input->post('username');
        $password   = $this->input->post('password');
        $email      = $this->input->post('email');
        $nm_lengkap = $this->input->post('nm_lengkap');
        $alamat     = $this->input->post('alamat');
        $kota       = $this->input->post('kota');
        $hp         = $this->input->post('hp');
        $st_aktif   = $this->input->post('st_aktif');
        $kdcab      = $this->input->post('kdcab');

        // cost 11 = hash yang sudah ada di tabel users; salt dibuat PHP sendiri (opsi salt diabaikan sejak PHP 8).
        $plain_password = (string) $password;
        if($plain_password !== '' && !Auth::password_is_strong($plain_password))
        {
            $this->template->set_message(lang('users_password_weak'), 'error');
            return FALSE;
        }

        $password = ($password !== null && $password !== '') ? password_hash($password, PASSWORD_BCRYPT, array('cost' => 11)) : '';

        if($type=='insert')
        {
            $data_insert = array(
                        'username' => $username,
                        'password' => $password,
                        'password_changed_at' => date('Y-m-d H:i:s'),
                        'email'    => $email,
                        'nm_lengkap' => $nm_lengkap,
                        'alamat'   => $alamat,
                        'kota'     => $kota,
                        'hp'       => $hp,
                        'ip'        => $this->input->ip_address(),
                        'st_aktif' => $st_aktif,
                        'kdcab'     => $kdcab
                        );

            $result = $this->users_model->insert($data_insert);

            if($result)
            {
                //Get Default user group
                $dt_group = $this->groups_model->find_by(array('st_default' => 1));
                if($dt_group)
                {
                    $id_group = $dt_group->id_group;

                    $insert_group = array('id_user' => $result,
                                        'id_group' => $id_group);

                    $this->user_groups_model->insert($insert_group);
                }

                return TRUE;
            }
            else
            {
                $this->template->set_message(lang('users_create_fail').$this->users_model->error,'error');
                return FALSE;
            }
        }
        else
        {
            $data_insert = array(
                        'username' => $username,
                        'email'    => $email,
                        'nm_lengkap' => $nm_lengkap,
                        'alamat'   => $alamat,
                        'kota'     => $kota,
                        'hp'       => $hp,
                        'ip'        => $this->input->ip_address(),
                        'st_aktif' => $st_aktif,
                        'kdcab'     => $kdcab
                        );
            if($password !== '')
            {
                $data_insert['password'] = $password;

                // Mengisi password yang sama tidak memperpanjang masa berlakunya.
                $current = $this->users_model->find($id);
                if($current && !password_verify($plain_password, (string) $current->password))
                {
                    $data_insert['password_changed_at'] = date('Y-m-d H:i:s');
                }
            }

            $result = $this->users_model->update($id, $data_insert);

            if($result)
            {
                return TRUE;
            }
            else
            {
                $this->template->set_message(lang('users_edit_fail').$this->users_model->error,'error');
                return FALSE;
            }
        }
    }

    public function default_select($val)
    {
        return $val == "" ? FALSE : TRUE;
    }
}
