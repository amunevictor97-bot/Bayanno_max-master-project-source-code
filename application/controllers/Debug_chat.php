<?php
// application/controllers/Debug_chat.php
defined('BASEPATH') OR exit('No direct script access allowed');

class Debug_chat extends CI_Controller {
    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');
    }
    
    public function index() {
        echo "<h2>Debug Chat System</h2>";
        
        echo "<h3>1. Session Data:</h3>";
        echo "<pre>";
        print_r($this->session->userdata());
        echo "</pre>";
        
        echo "<h3>2. Test /chat/staff_status endpoint:</h3>";
        $this->test_staff_status();
        
        echo "<h3>3. Test /chat/heartbeat endpoint:</h3>";
        $this->test_heartbeat();
        
        echo "<h3>4. Check database tables:</h3>";
        $this->check_tables();
    }
    
    private function test_staff_status() {
        ob_start();
        $this->staff_status();
        $output = ob_get_clean();
        
        echo "Response: ";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
        
        $json = json_decode($output, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "Valid JSON with " . count($json) . " staff members";
        } else {
            echo "Invalid JSON: " . json_last_error_msg();
        }
    }
    
    private function test_heartbeat() {
        ob_start();
        $this->heartbeat();
        $output = ob_get_clean();
        
        echo "Response: ";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
    }
    
    private function check_tables() {
        $tables = ['staff_directory', 'online_users', 'ci_sessions'];
        foreach ($tables as $table) {
            echo "<h4>Table: {$table}</h4>";
            if ($this->db->table_exists($table)) {
                echo "✓ Table exists<br>";
                $count = $this->db->count_all($table);
                echo "Rows: {$count}<br>";
                
                if ($count > 0) {
                    echo "First 5 rows:<br>";
                    $rows = $this->db->limit(5)->get($table)->result_array();
                    echo "<pre>";
                    print_r($rows);
                    echo "</pre>";
                }
            } else {
                echo "✗ Table does not exist<br>";
            }
        }
    }
    
    public function staff_status() {
        // Get current user
        $current_staff_id = $this->session->userdata('staff_id');
        $current_session_id = session_id();
        
        if (!$current_staff_id) {
            echo json_encode([]);
            return;
        }
        
        $now = date('Y-m-d H:i:s');
        
        // Update current user's online status (for heartbeat)
        $this->db->replace('online_users', [
            'staff_id' => $current_staff_id,
            'session_id' => $current_session_id,
            'last_ping' => $now
        ]);
        
        // Mark current user as online (for their own record)
        $this->db->where('staff_id', $current_staff_id)
                 ->update('staff_directory', [
                     'is_online' => 1,
                     'last_seen' => $now
                 ]);
        
        // Clean old sessions (> 1 minute)
        $cutoff = date('Y-m-d H:i:s', strtotime('-1 minutes'));
        
        // Get staff with old sessions
        $this->db->select('staff_id')
                 ->where('last_ping <', $cutoff)
                 ->group_by('staff_id');
        $old_staff = $this->db->get('online_users')->result_array();
        
        foreach ($old_staff as $old) {
            // Check if any active sessions remain
            $active = $this->db->where('staff_id', $old['staff_id'])
                               ->where('last_ping >=', $cutoff)
                               ->count_all_results('online_users');
            
            if ($active == 0) {
                $this->db->where('staff_id', $old['staff_id'])
                         ->update('staff_directory', ['is_online' => 0]);
            }
        }
        
        // Delete old sessions
        $this->db->where('last_ping <', $cutoff)->delete('online_users');
        
        // **CRITICAL FIX: Get all staff EXCEPT current user**
        $all_staff = $this->db->where('staff_id !=', $current_staff_id)  // ← This excludes current user
                              ->order_by('is_online', 'DESC')  // Online users first
                              ->order_by('name', 'ASC')
                              ->get('staff_directory')
                              ->result_array();
        
        // Format response - count only OTHER staff
        $online_count = 0;
        $result = [];
        
        foreach ($all_staff as $staff) {
            $is_online = (int)$staff['is_online'];
            if ($is_online) $online_count++;
            
            $result[] = [
                'staff_id' => (int)$staff['staff_id'],
                'name' => $staff['name'],
                'role' => $staff['role'],
                'is_online' => $is_online
            ];
        }
        
        // Add online count header in response
        $response = [
            'online_count' => $online_count,
            'total_count' => count($result),
            'staff' => $result
        ];
        
        header('Content-Type: application/json');
        echo json_encode($response);
    }
    
    // Copy of your actual heartbeat method
    public function heartbeat() {
        try {
            $staff_id = $this->session->userdata('staff_id');
            if ($staff_id) {
                $this->db->where('staff_id', $staff_id)
                         ->where('session_id', session_id())
                         ->update('online_users', ['last_ping' => date('Y-m-d H:i:s')]);
                echo json_encode(['status' => 'ok']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'No staff_id in session']);
            }
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}