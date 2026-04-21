<?php 


if (!defined('BASEPATH')) exit('No direct script access allowed');

class Communication extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('communication_model');
        $this->load->database();
        $this->load->library('session');
        $this->load->model('crud_model');
    }
    /**
 * TEST: Check if model is loaded
 */
public function test_model() {
    echo "<h2>Testing Model Load</h2>";
    
    // Check if model is loaded
    if (isset($this->communication_model)) {
        echo "<p style='color:green;'>✅ Model is loaded</p>";
        
        // Check if method exists
        if (method_exists($this->communication_model, 'get_message_stats')) {
            echo "<p style='color:green;'>✅ Method 'get_message_stats' exists</p>";
            
            // Test the method
            $staff_id = $this->session->userdata('staff_id');
            if ($staff_id) {
                $stats = $this->communication_model->get_message_stats($staff_id);
                echo "<p>Stats for staff_id $staff_id:</p>";
                echo "<pre>";
                print_r($stats);
                echo "</pre>";
            } else {
                echo "<p style='color:orange;'>⚠️ Not logged in</p>";
            }
        } else {
            echo "<p style='color:red;'>❌ Method 'get_message_stats' NOT FOUND in model</p>";
            
            // List all methods in model
            echo "<p>Methods in model:</p>";
            $methods = get_class_methods($this->communication_model);
            echo "<pre>";
            print_r($methods);
            echo "</pre>";
        }
    } else {
        echo "<p style='color:red;'>❌ Model is NOT loaded</p>";
    }
}
public function get_all_messages()
{
    header('Content-Type: application/json');

    $staff_id = $this->get_current_staff_id();

    if (!$staff_id) {
        echo json_encode([]);
        exit();
    }

    $messages = $this->communication_model->get_all_messages($staff_id);
    echo json_encode($messages);
    exit();
}
private function get_current_staff_id()
{
    $staff_id = (int) $this->session->userdata('staff_id');
    if ($staff_id > 0) {
        return $staff_id;
    }

    $login_type = (string) $this->session->userdata('login_type');
    if (!$login_type) {
        return 0;
    }

    $login_id = (int) $this->session->userdata($login_type . '_id');
    if ($login_id <= 0) {
        return 0;
    }

    // If your system uses the same ID in staff_directory
    $staff = $this->db->get_where('staff_directory', [
        'staff_id' => $login_id
    ])->row_array();

    if ($staff) {
        $this->session->set_userdata('staff_id', (int)$staff['staff_id']);
        return (int)$staff['staff_id'];
    }

    return 0;
}


    /**
     * Get all departments
     */
    public function get_departments() {
        header('Content-Type: application/json');
    
        try {
            $departments = $this->communication_model->get_all_departments();
            echo json_encode($departments);
        } catch (Throwable $e) {
            log_message('error', 'get_departments failed: ' . $e->getMessage());
    
            $static_departments = [
                ['dept_id' => 1, 'name' => 'Admin', 'description' => 'Administration'],
                ['dept_id' => 2, 'name' => 'Doctor', 'description' => 'Medical Doctors'],
                ['dept_id' => 3, 'name' => 'Nurse', 'description' => 'Nursing Staff'],
                ['dept_id' => 4, 'name' => 'Receptionist', 'description' => 'Front Desk'],
                ['dept_id' => 5, 'name' => 'Pharmacist', 'description' => 'Pharmacy'],
                ['dept_id' => 6, 'name' => 'Laboratorist', 'description' => 'Laboratory'],
                ['dept_id' => 7, 'name' => 'Accountant', 'description' => 'Accounting']
            ];
            echo json_encode($static_departments);
        }
        exit();
    }
    
    /**
     * Send message to department
     */
    public function send_dept_message() {
        header('Content-Type: application/json');
        
        $from_staff = $this->session->userdata('staff_id');
        
        if (!$from_staff) {
            echo json_encode(['status' => 'error', 'msg' => 'Not logged in']);
            exit();
        }
        
        $to_dept = $this->input->post('to_dept');
        $message = $this->input->post('message');
        
        if (empty($to_dept) || empty($message)) {
            echo json_encode(['status' => 'error', 'msg' => 'Missing fields']);
            exit();
        }
        
        try {
            $message_id = $this->communication_model->send_dept_message($from_staff, $to_dept, $message);
            
            echo json_encode([
                'status' => 'success',
                'message_id' => $message_id,
                'msg' => 'Message sent successfully!'
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'status' => 'error',
                'msg' => 'Failed to send message: ' . $e->getMessage()
            ]);
        }
        exit();
    }

    /**
     * Get unread count (for notification bell)
     */
    public function get_unread_count() {
        header('Content-Type: application/json');
        
        $staff_id = $this->session->userdata('staff_id');
        
        if (!$staff_id) {
            echo json_encode(['unread' => 0]);
            exit();
        }
        
        try {
            $count = $this->communication_model->get_unread_count($staff_id);
            echo json_encode(['unread' => (int)$count]);
        } catch (Exception $e) {
            echo json_encode(['unread' => 0]);
        }
        exit();
    }

    /**
     * Get recent messages for notification dropdown
     */
    public function get_recent() {
        header('Content-Type: application/json');
    
        $staff_id = $this->session->userdata('staff_id');
    
        if (!$staff_id) {
            echo json_encode([]);
            exit();
        }
    
        try {
            $threads = $this->communication_model->get_recent_messages($staff_id, 5);
    
            $formatted = [];
            foreach ($threads as $thread) {
                $preview = $thread['latest_message'];
    
                $formatted[] = [
                    'thread_id'     => $thread['thread_id'],
                    'message_id'    => $thread['thread_id'], // keep frontend compatibility
                    'from_name'     => $thread['latest_from_name'],
                    'from_role'     => $thread['latest_from_role'],
                    'message'       => substr($preview, 0, 60) . (strlen($preview) > 60 ? '...' : ''),
                    'time_ago'      => $thread['latest_time_ago'],
                    'unread_count'  => $thread['unread_count'],
                    'is_read'       => false
                ];
            }
    
            echo json_encode($formatted);
        } catch (Exception $e) {
            echo json_encode([]);
        }
    
        exit();
    }

    /**
     * Mark message as read
     */
    public function mark_as_read($message_id) {
        header('Content-Type: application/json');
        
        $staff_id = $this->session->userdata('staff_id');
        
        if (!$staff_id) {
            echo json_encode(['status' => 'error', 'msg' => 'Not logged in']);
            exit();
        }
        
        try {
            $this->communication_model->mark_message_read($message_id, $staff_id);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
        }
        exit();
    }

    /**
     * Get all messages for current user (inbox)
     */
  /**
 * Get all messages for current user (inbox) - DEPARTMENT FILTERED
 */
public function get_my_messages() {
    $staff_id = $this->session->userdata('staff_id');

    if (!$staff_id) {
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => 'error', 'msg' => 'Unauthorized']));
    }

    try {
        $threads = $this->communication_model->get_my_threads($staff_id);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($threads));
    } catch (Exception $e) {
        log_message('error', 'Inbox Thread Error: ' . $e->getMessage());

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => 'error', 'msg' => $e->getMessage()]));
    }
}








/**
 * DEBUG: Test stats endpoint
 */
public function debug_stats() {
    header('Content-Type: application/json');
    
    $staff_id = $this->session->userdata('staff_id');
    
    echo json_encode([
        'session_staff_id' => $staff_id,
        'session_data' => $this->session->userdata(),
        'debug' => 'Testing stats endpoint'
    ]);
    exit();
}

    /**
     * Get sent messages
     */
    /**
 * Get sent messages - FILTERED BY CURRENT USER
 */
/**
 * Get sent messages - ENSURE USER FILTERING
 */
public function get_sent_messages() {
    header('Content-Type: application/json');

    $staff_id = $this->session->userdata('staff_id');
    if (!$staff_id) {
        echo json_encode(['status' => 'error', 'msg' => 'Not logged in']);
        exit();
    }

    try {
        // Get current user's info
        $sender = $this->db->get_where('staff_directory', ['staff_id' => $staff_id])->row_array();

        // Fetch messages sent by this user
        $this->db->select('dm.*, d.name AS to_dept_name');
        $this->db->from('dept_messages dm');
        $this->db->join('departments d', 'd.dept_id = dm.to_dept_id', 'left');
        $this->db->where('dm.from_staff_id', $staff_id);
        $this->db->order_by('dm.created_at', 'DESC');

        $messages = $this->db->get()->result_array();

        // Format messages
        $formatted = [];
        foreach ($messages as $msg) {
            $formatted[] = [
                'message_id'   => $msg['message_id'],
                'to_dept'      => $msg['to_dept_name'] ?? 'Unknown Department',
                'message'      => $msg['message'],
                'full_message' => nl2br(htmlspecialchars($msg['message'])),
                'time_ago'     => $this->time_ago($msg['created_at']),
                'created_at'   => $msg['created_at'],
                'from_name'    => $sender['name'] ?? 'You',
                'from_role'    => $sender['role'] ?? 'Unknown'
            ];
        }

        echo json_encode($formatted);
    } catch (Exception $e) {
        error_log('Error in get_sent_messages: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'msg' => $e->getMessage()]);
    }
    exit();
}


    /**
     * Get message statistics
     */
    /**
 * Get message statistics - FIXED VERSION
 */
public function get_stats() {
    header('Content-Type: application/json');
    
    $staff_id = $this->session->userdata('staff_id');
    
    if (!$staff_id) {
        // Return empty stats if not logged in
        echo json_encode([
            'total_received' => 0,
            'unread' => 0,
            'total_sent' => 0,
            'status' => 'error',
            'msg' => 'Not logged in'
        ]);
        exit();
    }
    
    try {
        // Get stats from model
        $stats = $this->communication_model->get_message_stats($staff_id);
        
        // Ensure all required fields exist
        $default_stats = [
            'total_received' => 0,
            'unread' => 0,
            'total_sent' => 0
        ];
        
        // Merge with defaults
        $stats = array_merge($default_stats, $stats);
        
        echo json_encode($stats);
        
    } catch (Exception $e) {
        error_log('Error in get_stats: ' . $e->getMessage());
        
        // Return default stats on error
        echo json_encode([
            'total_received' => 0,
            'unread' => 0,
            'total_sent' => 0,
            'status' => 'error',
            'msg' => $e->getMessage()
        ]);
    }
    exit();
}

    /**
     * View all messages page
     */
    public function messages() {
        $staff_id = $this->session->userdata('staff_id');
        
        if (!$staff_id) {
            redirect('login');
        }
        
        // Load messages view
        $this->load->view('communication/messages_view');
    }
    public function get_thread() {
        header('Content-Type: application/json');
    
        $message_id = (int) $this->input->get('message_id');
        $staff_id   = (int) $this->session->userdata('staff_id');
    
        if (!$message_id || !$staff_id) {
            echo json_encode(['status' => 'error', 'msg' => 'Invalid request']);
            return;
        }
    
        // Opening thread marks whole thread as read for this staff
        $this->communication_model->mark_message_read($message_id, $staff_id);
    
        $messages = $this->communication_model->get_thread_messages($message_id, $staff_id);
    
        echo json_encode($messages);
    }
    // THREAD: Send a reply to a message
    public function send_thread_reply() {
        header('Content-Type: application/json');
    
        $staff_id   = (int) $this->session->userdata('staff_id');
        $message_id = (int) $this->input->post('parent_id');
        $message    = trim((string) $this->input->post('message'));
    
        if (!$staff_id) {
            echo json_encode(['status' => 'error', 'msg' => 'Not logged in']);
            return;
        }
    
        if (!$message_id || $message === '') {
            echo json_encode(['status' => 'error', 'msg' => 'Missing data']);
            return;
        }
    
        $insert_id = $this->communication_model->reply_to_message($message_id, $staff_id, $message);
    
        if (!$insert_id) {
            echo json_encode(['status' => 'error', 'msg' => 'Failed to send reply']);
            return;
        }
    
        echo json_encode([
            'status' => 'success',
            'message_id' => $insert_id
        ]);
    }
    


    
    public function get_department_thread() {
        $staff_id = $this->session->userdata('staff_id');
        if (!$staff_id) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['status' => 'error', 'msg' => 'Unauthorized']));
        }
    
        $this->load->model('communication_model');
        $messages = $this->communication_model->get_my_department_messages($staff_id);
    
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => 'success', 'messages' => $messages]));
    }
    

    /**
     * Heartbeat for online status
     */
    public function heartbeat() {
        header('Content-Type: application/json');
        
        $staff_id = $this->session->userdata('staff_id');
        
        if ($staff_id) {
            // Update last seen
            $this->db->where('staff_id', $staff_id)
                     ->update('staff_directory', [
                         'last_seen' => date('Y-m-d H:i:s')
                     ]);
        }
        
        echo json_encode(['status' => 'ok']);
        exit();
    }

    /**
     * Helper: Time ago function
     */
    private function time_ago($datetime) {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' min' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } else {
            return date('M j, Y', $time);
        }
    }
    
}
?>