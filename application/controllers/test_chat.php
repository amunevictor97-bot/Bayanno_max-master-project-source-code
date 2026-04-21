<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Test_chat extends CI_Controller {
    public function __construct() {
        parent::__construct();
        $this->load->database();
    }
    
    public function index() {
        echo "<h2>Chat System Status Check</h2>";
        
        echo "<h3>1. Check if staff_directory exists:</h3>";
        if ($this->db->table_exists('staff_directory')) {
            echo "✓ staff_directory table exists<br>";
            $count = $this->db->count_all('staff_directory');
            echo "Total staff: " . $count . "<br>";
            
            echo "<h4>Staff in directory:</h4>";
            $staff = $this->db->get('staff_directory')->result_array();
            echo "<pre>";
            print_r($staff);
            echo "</pre>";
        } else {
            echo "✗ staff_directory table does NOT exist<br>";
        }
        
        echo "<h3>2. Check if online_users exists:</h3>";
        if ($this->db->table_exists('online_users')) {
            echo "✓ online_users table exists<br>";
            $count = $this->db->count_all('online_users');
            echo "Online users: " . $count . "<br>";
            
            echo "<h4>Currently online:</h4>";
            $online = $this->db->get('online_users')->result_array();
            echo "<pre>";
            print_r($online);
            echo "</pre>";
        } else {
            echo "✗ online_users table does NOT exist<br>";
        }
        
        echo "<h3>3. Current session data:</h3>";
        echo "<pre>";
        print_r($this->session->userdata());
        echo "</pre>";
        
        echo "<h3>4. Create missing tables:</h3>";
        echo "<a href='" . site_url('test_chat/create_tables') . "'>Click here to create missing tables</a>";
    }
    
    public function create_tables() {
        // Create staff_directory
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `staff_directory` (
                `staff_id` INT NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(255) NOT NULL,
                `role` VARCHAR(50) NOT NULL,
                `login_user_id` INT DEFAULT NULL,
                `is_online` TINYINT(1) DEFAULT 0,
                `last_seen` DATETIME DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`staff_id`),
                UNIQUE KEY `unique_login_user` (`login_user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        echo "Created staff_directory table<br>";
        
        // Create online_users
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `online_users` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `staff_id` INT NOT NULL,
                `session_id` VARCHAR(128) NOT NULL,
                `last_ping` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `unique_staff_session` (`staff_id`, `session_id`),
                KEY `idx_last_ping` (`last_ping`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        echo "Created online_users table<br>";
        
        // Create chat_messages
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `chat_messages` (
                `message_id` INT NOT NULL AUTO_INCREMENT,
                `sender_id` INT NOT NULL,
                `receiver_id` INT NOT NULL,
                `message` TEXT NOT NULL,
                `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `is_read` TINYINT(1) DEFAULT 0,
                PRIMARY KEY (`message_id`),
                KEY `idx_sender_receiver` (`sender_id`, `receiver_id`),
                KEY `idx_timestamp` (`timestamp`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
        echo "Created chat_messages table<br>";
        
        echo "<br><a href='" . site_url('test_chat') . "'>Back to status check</a>";
    }
}