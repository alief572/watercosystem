<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

/*
 * Halaman ganti password yang wajib saat password sudah berusia 3 bulan.
 */
class Password extends Admin_Controller
{
    protected $allow_expired_password = true;

    public function index()
    {
        $user = $this->users_model->find($this->auth->user_id());

        if (!$user || !Auth::password_expired($user->password_changed_at)) {
            redirect('/');
        }

        $errors = array();
        $save_error = '';

        if ($this->input->method() === 'post') {
            $new    = (string) $this->input->post('new_password');
            $errors = Auth::password_change_errors(
                (string) $user->password,
                (string) $this->input->post('old_password'),
                $new,
                (string) $this->input->post('repeat_password')
            );

            if (!$errors) {
                $changed_at = date('Y-m-d H:i:s');
                $saved = $this->users_model->update($user->id_user, array(
                    'password'            => password_hash($new, PASSWORD_BCRYPT, array('cost' => 11)),
                    'password_changed_at' => $changed_at,
                ));

                if ($saved) {
                    $last_day = date('d-m-Y', strtotime(Auth::password_expiry_date($changed_at) . ' -1 day'));
                    $this->template->set_message(sprintf(lang('users_change_password_success'), $last_day), 'success');
                    redirect('/');
                }

                $save_error = lang('users_change_password_fail');
            }
        }

        $this->template->set('errors', $errors);
        $this->template->set('save_error', $save_error);
        $this->template->set_theme('default');
        $this->template->set_layout('login');
        $this->template->title(lang('users_change_password_title'));
        $this->template->render('password_form');
    }
}
