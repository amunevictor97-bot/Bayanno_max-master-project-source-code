<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fix extends CI_Controller {
    
    public function index() {
        echo "<h2>Database Fix Tool</h2>";
        
        // Try to connect directly
        $config = $this->get_database_config();
        
        if (!$config) {
            echo "Cannot load database config. Please run SQL manually.<br>";
            $this->show_manual_sql();
            return;
        }
        
        $conn = new mysqli($config['hostname'], $config['username'], $config['password'], $config['database']);
        
        if ($conn->connect_error) {
            echo "Connection failed: " . $conn->connect_error . "<br>";
            $this->show_manual_sql();
            return;
        }
        
        echo "Connected successfully!<br><br>";
        
        // Run the fixes
        $this->run_fixes($conn);
        
        $conn->close();
    }
    
    private function get_database_config() {
        // Try to read database config
        $config_path = APPPATH . 'config/database.php';
        
        if (file_exists($config_path)) {
            include($config_path);
            
            if (isset($db['default'])) {
                return [
                    'hostname' => $db['default']['hostname'],
                    'username' => $db['default']['username'],
                    'password' => $db['default']['password'],
                    'database' => $db['default']['database']
                ];
            }
        }
        
        return null;
    }
    
    private function run_fixes($conn) {
        // Add your SQL fixes here from Option 2 above
        $queries = [
            "ALTER TABLE ci_sessions ADD COLUMN IF NOT EXISTS staff_id INT NULL AFTER id",
            "ALTER TABLE ci_sessions ADD COLUMN IF NOT EXISTS login_type VARCHAR(50) NULL AFTER staff_id",
            "ALTER TABLE ci_sessions ADD COLUMN IF NOT EXISTS user_id INT NULL AFTER login_type",
            "ALTER TABLE ci_sessions ADD COLUMN IF NOT EXISTS name VARCHAR(255) NULL AFTER user_id",
            "DELETE FROM staff_directory WHERE login_user_id = 0 OR login_user_id IS NULL OR email = '' OR email IS NULL",
            "UPDATE staff_directory SET is_online = 0",
            "DELETE FROM online_users"
        ];
        
        foreach ($queries as $sql) {
            echo "Running: " . substr($sql, 0, 50) . "...<br>";
            
            if ($conn->query($sql)) {
                echo "✓ Success<br>";
            } else {
                echo "✗ Error: " . $conn->error . "<br>";
            }
            echo "<br>";
        }
        
        echo "<h3>✅ Fixes Completed!</h3>";
        echo "<a href='" . site_url('login') . "'>Go to Login</a>";
    }
    
    private function show_manual_sql() {
        echo "<h3>Manual SQL to Run:</h3>";
        echo "<pre>";
        echo htmlspecialchars("
-- Run these in phpMyAdmin:
ALTER TABLE ci_sessions ADD COLUMN staff_id INT NULL AFTER id;
ALTER TABLE ci_sessions ADD COLUMN login_type VARCHAR(50) NULL AFTER staff_id;
ALTER TABLE ci_sessions ADD COLUMN user_id INT NULL AFTER login_type;
ALTER TABLE ci_sessions ADD COLUMN name VARCHAR(255) NULL AFTER user_id;

DELETE FROM staff_directory 
WHERE login_user_id = 0 
   OR login_user_id IS NULL 
   OR email = '' 
   OR email IS NULL;

UPDATE staff_directory SET is_online = 0;
DELETE FROM online_users;
        ");
        echo "</pre>";
    }
}