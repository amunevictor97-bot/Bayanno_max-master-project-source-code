<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Login extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('crud_model');
        $this->load->database();
        $this->load->library('session');
    }

    public function index()
    {
        $roles = ['admin','doctor','patient','nurse','pharmacist','laboratorist','accountant','receptionist'];
        foreach ($roles as $role) {
            if ($this->session->userdata($role . '_login') == 1) {
                redirect(site_url($role === 'admin' ? 'admin/dashboard' : $role), 'refresh');
            }
        }
        $this->load->view('backend/login');
    }

    public function do_login()
{
    $email = $this->input->post('email');
    $password = $this->input->post('password');

    error_log('do_login called: email=' . $email);

    try {
        $login_status = $this->validate_login($email, $password);
        error_log('login_status = ' . $login_status);

        if ($login_status === 'success') {
            // Clear old error messages
            $this->session->unset_userdata('error_message');
            $this->session->unset_userdata('flash_message');

            $role = $this->session->userdata('login_type');
            redirect(site_url($role), 'refresh');
        } else {
            $this->session->set_flashdata('error_message', 'Login failed');
            redirect(site_url('login'), 'refresh');
        }
    } catch (Exception $e) {
        error_log('Login error: ' . $e->getMessage());
        $this->session->set_flashdata('error_message', 'Login failed. Please try again.');
        redirect(site_url('login'), 'refresh');
    }
}

    private function validate_login($email, $password)
    {
        $credential = ['email' => $email, 'password' => sha1($password)];
        $tables = [
            'admin'        => 'admin_id',
            'doctor'       => 'doctor_id',
            'patient'      => 'patient_id',
            'nurse'        => 'nurse_id',
            'pharmacist'   => 'pharmacist_id',
            'laboratorist' => 'laboratorist_id',
            'accountant'   => 'accountant_id',
            'receptionist' => 'receptionist_id'
        ];

        foreach ($tables as $table => $id_field) {
            $query = $this->db->get_where($table, $credential);
            if ($query->num_rows() > 0) {
                $row = $query->row();
                $email = property_exists($row, 'email') ? $row->email : $email; // fallback
                $this->_set_login_session($row->$id_field, $table, $row->name, $email);
                return 'success';
            }
        }
        return 'invalid';
    }

    // ✅ Includes $email parameter now
    private function _set_login_session($user_id, $role, $name, $email)
{
    $this->session->set_userdata($role . '_login', 1);
    $this->session->set_userdata('login_user_id', $user_id);
    $this->session->set_userdata('login_type', $role);
    $this->session->set_userdata('name', $name);

    $staff_id = $this->get_or_create_staff($user_id, $role, $name, $email);
    $this->session->set_userdata('staff_id', $staff_id);

   
}

private function get_or_create_staff($login_user_id, $role, $name, $email = null)
{
    $login_type = strtolower($role);

    // 1. Check by login_user_id + login_type
    $staff = $this->db->get_where('staff_directory', [
        'login_user_id' => $login_user_id,
        'login_type' => $login_type
    ])->row();

    if ($staff) {
        return $staff->staff_id;
    }

    // 2. Check by email
    if (!empty($email)) {
        $staff = $this->db->get_where('staff_directory', ['email' => $email])->row();
        if ($staff) {
            $this->db->where('staff_id', $staff->staff_id)->update('staff_directory', [
                'login_user_id' => $login_user_id,
                'login_type' => $login_type
            ]);
            return $staff->staff_id;
        }
    }

    // 3. Check by name + role
    $staff = $this->db->get_where('staff_directory', [
        'name' => $name,
        'role' => ucfirst($role),
        'login_type' => $login_type
    ])->row();

    if ($staff) {
        $this->db->where('staff_id', $staff->staff_id)->update('staff_directory', [
            'login_user_id' => $login_user_id
        ]);
        return $staff->staff_id;
    }

    // 4. Create new entry
    $data = [
        'name' => $name,
        'email' => $email ?? strtolower($role) . '@example.com',
        'role' => ucfirst($role),
        'login_user_id' => $login_user_id,
        'login_type' => $login_type,
        'is_online' => 1,
        'last_seen' => date('Y-m-d H:i:s'),
        'created_at' => date('Y-m-d H:i:s')
    ];

    $this->db->insert('staff_directory', $data);
    $staff_id = $this->db->insert_id();
    error_log("🆕 New staff_directory entry created: ID $staff_id");
    return $staff_id;
}


    public function fix_tables()
    {
        echo "<h3>Fixing Database Tables</h3>";

        $this->db->query("
            ALTER TABLE `staff_directory` 
            ADD COLUMN IF NOT EXISTS `is_online` TINYINT(1) DEFAULT 0 AFTER `login_user_id`,
            ADD COLUMN IF NOT EXISTS `last_seen` DATETIME DEFAULT NULL AFTER `is_online`,
            ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER `last_seen`
        ");
        echo "✔️ staff_directory fixed<br>";

        $this->db->query("
            ALTER TABLE `online_users` 
            ADD COLUMN IF NOT EXISTS `session_id` VARCHAR(128) NOT NULL AFTER `staff_id`
        ");
        echo "✔️ online_users fixed<br>";

        echo "<pre><h4>staff_directory fields:</h4>";
        print_r($this->db->list_fields('staff_directory'));
        echo "</pre>";

        echo "<pre><h4>online_users fields:</h4>";
        print_r($this->db->list_fields('online_users'));
        echo "</pre>";

        echo "<br><a href='" . site_url('login') . "'>Return to Login</a>";
    }

    public function logout()
{
    $this->session->sess_destroy();
    $this->session->set_flashdata('logout_notification', 'logged_out');
    redirect(site_url('login'), 'refresh');
}

}
