<?php if (!defined('BASEPATH')) exit('No direct script access allowed');
/**
 * This library for authentication user
 */
#[\AllowDynamicProperties]
class Auth
{
    protected $ci;
    protected $user;

    public function __construct()
    {
        $this->ci = &get_instance();
        $this->ci->load->library('session');
        $this->ci->lang->load('users/users');
        $this->ci->load->model(array(
            'users/users_model',
            'users/user_groups_model'
        ));

        $this->user = $this->ci->session->userdata('app_session');
    }

    public function is_login()
    {
        return ($this->user) ? TRUE : FALSE;
    }

    public function user_id()
    {
        return $this->user['id_user'] ?? null;
    }

    public function user_name()
    {
        return $this->user['username'] ?? null;
    }

    public function user_cab()
    {
        return $this->user['kdcab'] ?? null;
    }

    public function nama()
    {
        return $this->user['nm_lengkap'];
    }

    public function userdata()
    {
        $userdata =  $this->ci->users_model->select(array("users.*"))
            ->find($this->user_id());
        $user_groups = "";

        if ($this->is_admin()) {
            $user_groups = "Administrator";
        } else {
            $user_groups = $this->get_user_groups();
        }

        $userdata->groups = $user_groups;

        return $userdata;
    }

    public function login($username = "", $password = "")
    {
        if ($this->is_login()) {
            redirect('/');
            // redirect('https://sentral.dutastudy.com/metalsindo_dev/');
        }

        $user     = $this->ci->users_model->find_by(array('username' => $username));

        if (!$user) {
            $this->ci->template->set_message(lang('users_login_fail'), 'error');
            return FALSE;
        }

        if ($user->deleted == 1) {
            $this->ci->template->set_message(lang('users_already_deleted'), 'error');
            return FALSE;
        }

        if ($user->st_aktif == 0) {
            $this->ci->template->set_message(lang('users_not_active'), 'error');
            return FALSE;
        }

        if (password_verify($password, $user->password)) {
            //Buat Session
            $array = array();
            foreach ($user as $key => $usr) {
                $array[$key] = $usr;
            }

            $this->ci->session->set_userdata('app_session', $array);
            //Set User Data
            $this->user = $this->ci->session->userdata('app_session');
            //Update Login Terakhir
            $ip_address = ($this->ci->input->ip_address()) == "::1" ? "127.0.0.1" : $this->ci->input->ip_address();
            $this->ci->users_model->update($this->user_id(), array('login_terakhir' => date('Y-m-d H:i:s'), 'ip' => $ip_address));

            $requested_page = $this->ci->session->userdata('requested_page');
            if ($requested_page != '') {
                //redirect($requested_page);
                redirect("/");
            }

            redirect("/");
        }

        $this->ci->template->set_message(lang('users_wrong_password'), 'error');
        $this->ci->template->message();
        return FALSE;
    }

    public function logout()
    {
        $this->ci->session->sess_destroy();
        redirect('login');
        // redirect('http://103.228.117.98/metalsindo_portal');
    }

    public function is_admin()
    {
        $id = $this->user_id();

        $data = $this->ci->users_model->join('user_groups', 'users.id_user = user_groups.id_user')
            ->find_by(array('users.id_user' => $id, 'id_group' => 1));

        if ($data) {
            return TRUE;
        }

        return FALSE;
    }

    public function get_user_groups()
    {
        $id = $this->user_id();

        $groups = $this->ci->user_groups_model->select("user_groups.id_group, groups.nm_group")
            ->join('groups', 'user_groups.id_group = groups.id_group')
            ->order_by('nm_group', 'ASC')
            ->find_all_by(array('id_user' => $id));

        $return = "";
        $arr    = array();
        if ($groups) {
            foreach ($groups as $key => $gr) {
                $arr[] = ucwords($gr->nm_group);
            }

            $return = implode(", ", $arr);
        }

        return $return;
    }

    public function has_permission($nm_permission = "")
    {
        if ($nm_permission == "") {
            return FALSE;
        }

        if ($this->is_admin()) {
            return TRUE;
        }

        $id = $this->user_id();

        $group_permissions = $this->ci->users_model->join('user_groups', 'users.id_user = user_groups.id_user')
            ->join('group_permissions', 'user_groups.id_group = group_permissions.id_group')
            ->join('permissions', 'group_permissions.id_permission = permissions.id_permission')
            ->find_by(array('nm_permission' => $nm_permission, 'users.id_user' => $id));
        if ($group_permissions) {
            return TRUE;
        }

        $user_permissions = $this->ci->users_model->join('user_permissions', 'users.id_user = user_permissions.id_user')
            ->join('permissions', 'user_permissions.id_permission = permissions.id_permission')
            ->find_by(array('nm_permission' => $nm_permission, 'users.id_user' => $id));
        if ($user_permissions) {
            return TRUE;
        }

        return FALSE;
    }

    // Hari pertama password wajib diganti (Y-m-d): 3 bulan kalender setelah terakhir diganti.
    public static function password_expiry_date($changed_at)
    {
        return date('Y-m-d', strtotime($changed_at . ' +3 months'));
    }

    // Yang dibandingkan tanggalnya, supaya user tidak terblokir di tengah hari kerja.
    public static function password_expired($changed_at, $today = null)
    {
        return ($today ?? date('Y-m-d')) >= self::password_expiry_date($changed_at);
    }

    // Syarat password baru: minimal 8 karakter, ada huruf besar, huruf kecil, angka, dan simbol.
    public static function password_is_strong($password)
    {
        return mb_strlen($password, 'UTF-8') >= 8
            && preg_match('/\p{Lu}/u', $password)
            && preg_match('/\p{Ll}/u', $password)
            && preg_match('/[0-9]/', $password)
            && preg_match('/[\p{P}\p{S}]/u', $password);
    }

    // Isian ganti password yang salah: nama field => kunci bahasa. Kosong berarti boleh disimpan.
    public static function password_change_errors($current_hash, $old, $new, $repeat)
    {
        $errors = array();

        if ($old === '') {
            $errors['old_password'] = 'users_old_password_required';
        } elseif (!password_verify($old, $current_hash)) {
            $errors['old_password'] = 'users_old_password_wrong';
        }

        if ($new === '') {
            $errors['new_password'] = 'users_new_password_required';
        } elseif (password_verify($new, $current_hash)) {
            $errors['new_password'] = 'users_new_password_same';
        } elseif (!self::password_is_strong($new)) {
            $errors['new_password'] = 'users_password_weak';
        }

        if ($repeat === '') {
            $errors['repeat_password'] = 'users_repeat_password_required';
        } elseif ($repeat !== $new) {
            $errors['repeat_password'] = 'users_repeat_password_mismatch';
        }

        return $errors;
    }

    public function enforce_password_age()
    {
        $user = $this->ci->users_model->find($this->user_id());

        if ($user && self::password_expired($user->password_changed_at)) {
            redirect('users/password');
        }
    }

    public function restrict($permission = null, $uri = null) // This function copied from bonfire with modification
    {
        // If user isn't logged in, redirect to the login page.
        if ($this->is_login() === false) {
            $this->ci->template->set_message(lang('users_must_login'), 'error');
            redirect('login');
        }

        // Controller yang tidak turun dari Admin_Controller (mis. Jurnal_fn) hanya dijaga di sini.
        $this->enforce_password_age();

        // Check whether the user has the proper permissions.
        if (empty($permission) || $this->has_permission($permission)) {
            return true;
        }

        // If the user is logged in, but does not have permission...
        // If $uri is not set, get the previous page from the session.
        if (! $uri) {
            $uri      = $this->ci->session->userdata('previous_page');
            $req_page = $this->ci->session->userdata('requested_page');

            // If previous page and current page are the same, but the user no longer
            // has permission, redirect to site URL to prevent an infinite loop.
            if ($uri == $req_page) {
                $uri = site_url();
            }
        }

        // Inform the user of the lack of permission and redirect.
        $this->ci->template->set_message(lang('users_no_permission'), 'error');
        redirect($uri);
    }
}
