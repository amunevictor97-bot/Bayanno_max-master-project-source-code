<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Chat extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');
    }
    
    public function staff_status() {
        // Always set JSON header first
        header('Content-Type: application/json');
        
        // Check if user is logged in
        $current_staff_id = $this->session->userdata('staff_id');
        
        if (!$current_staff_id) {
            echo json_encode([]);
            return;
        }
        
        try {
            // Simple test data
            $staff = [
                [
                    'staff_id' => 1,
                    'name' => 'Dr. Alice',
                    'role' => 'Doctor',
                    'is_online' => 1
                ],
                [
                    'staff_id' => 2,
                    'name' => 'Nurse Johnson',
                    'role' => 'Nurse',
                    'is_online' => 0
                ],
                [
                    'staff_id' => 3,
                    'name' => 'Admin User',
                    'role' => 'Admin',
                    'is_online' => 1
                ]
            ];
            
            echo json_encode($staff);
            
        } catch (Exception $e) {
            // Return empty array on error
            echo json_encode([]);
        }
    }
    
    public function heartbeat() {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'ok']);
    }
    
    // Debug endpoint to check what's wrong
    public function debug() {
        echo "<h3>Session Data:</h3>";
        echo "<pre>";
        print_r($this->session->userdata());
        echo "</pre>";
        
        echo "<h3>Database Connection Test:</h3>";
        echo $this->db->conn_id ? "Connected" : "Not Connected";
        
        echo "<h3>Test JSON Output:</h3>";
        ob_start();
        $this->staff_status();
        $output = ob_get_clean();
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
    }
}