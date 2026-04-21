<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Communication_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');
    }
    // ============================================
    // DEPARTMENT METHODS
    // ============================================
    
    /**
     * Get all departments
     */
    private function get_staff_department($staff_id)
{
    $staff = $this->db->get_where('staff_directory', ['staff_id' => $staff_id])->row_array();

    if (!$staff || empty($staff['role'])) {
        return null;
    }

    $this->db->where('LOWER(name)', strtolower(trim($staff['role'])));
    $dept = $this->db->get('departments')->row_array();

    return $dept ?: null;
}

/**
 * Resolve any message/reply to the root thread id
 */
public function resolve_thread_id($message_id)
{
    $current_id = (int) $message_id;
    $safety = 0;

    while ($current_id > 0 && $safety < 30) {
        $row = $this->db
            ->select('message_id, parent_id')
            ->get_where('dept_messages', ['message_id' => $current_id])
            ->row_array();

        if (!$row) {
            return 0;
        }

        $row_id = (int) $row['message_id'];
        $parent_id = (int) $row['parent_id'];

        if (!$parent_id || $parent_id === $row_id) {
            return $row_id;
        }

        $current_id = $parent_id;
        $safety++;
    }

    return 0;
}

/**
 * Check whether this staff can access the thread
 * Allowed if:
 * - thread belongs to their department
 * - OR they created the root thread
 * - OR they participated in the thread
 */
private function can_staff_access_thread($thread_id, $staff_id)
{
    $thread_id = (int) $thread_id;
    $staff_id  = (int) $staff_id;

    if (!$thread_id || !$staff_id) {
        return false;
    }

    $root = $this->db->get_where('dept_messages', ['message_id' => $thread_id])->row_array();
    if (!$root) {
        return false;
    }

    $dept = $this->get_staff_department($staff_id);
    $dept_id = $dept ? (int) $dept['dept_id'] : 0;

    // If it belongs to my department, I can access it
    if ($dept_id > 0 && (int)$root['to_dept_id'] === $dept_id) {
        return true;
    }

    // If I started the thread, I can access it
    if ((int)$root['from_staff_id'] === $staff_id) {
        return true;
    }

    // If I participated in the thread, I can access it
    $this->db->from('dept_messages');
    $this->db->where('parent_id', $thread_id);
    $this->db->where('from_staff_id', $staff_id);

    return $this->db->count_all_results() > 0;
}

/**
 * Count unread messages inside one thread for this staff
 */
private function count_unread_in_thread($thread_id, $staff_id)
{
    $sql = "
        SELECT COUNT(*) AS unread_count
        FROM dept_messages dm
        WHERE dm.parent_id = ?
          AND dm.from_staff_id != ?
          AND NOT EXISTS (
              SELECT 1
              FROM dept_message_read dmr
              WHERE dmr.message_id = dm.message_id
                AND dmr.staff_id = ?
          )
    ";

    $row = $this->db->query($sql, [$thread_id, $staff_id, $staff_id])->row_array();

    return isset($row['unread_count']) ? (int)$row['unread_count'] : 0;
}
public function get_all_departments()
{
    $this->db->select('dept_id, name, description');
    $this->db->from('departments');
    $this->db->order_by('name', 'ASC');
    return $this->db->get()->result_array();
}

    /**
     * Get department by ID
     */
    public function get_department($dept_id) {
        return $this->db->get_where('departments', ['dept_id' => $dept_id])->row_array();
    }

    /**
     * Get department by name (case-insensitive)
     */
    public function get_department_by_name($dept_name) {
        $this->db->where('LOWER(name)', strtolower($dept_name));
        return $this->db->get('departments')->row_array();
    }

    // ============================================
    // MESSAGE METHODS
    // ============================================
    
    /**
     * Send message to department
     */
    public function send_dept_message($from_staff_id, $to_dept_id, $message)
{
    // Get staff info
    $staff = $this->db->get_where('staff_directory', ['staff_id' => $from_staff_id])->row_array();

    if (!$staff) {
        throw new Exception('Sender not found');
    }

    // Get department name
    $dept = $this->db->get_where('departments', ['dept_id' => $to_dept_id])->row_array();
    $to_dept_name = $dept ? $dept['name'] : 'Unknown';

    // Insert message (initially without parent_id)
    $data = [
        'message' => $message,
        'from_staff_id' => $from_staff_id,
        'from_staff_name' => $staff['name'],
        'from_staff_role' => $staff['role'],
        'to_dept_id' => $to_dept_id,
        'to_dept_name' => $to_dept_name,
        'read_status' => 'Unread',
        'created_at' => date('Y-m-d H:i:s')
    ];

    $this->db->insert('dept_messages', $data);
    $message_id = $this->db->insert_id();

    // Now update the same row to set its parent_id = its own message_id
    $this->db->where('message_id', $message_id)->update('dept_messages', [
        'parent_id' => $message_id
    ]);

    return $message_id;
}

    /**
     * Get messages for a specific department
     */
    public function get_dept_messages($dept_id, $staff_id = null) {
        $this->db->select('dm.*, sd.name AS sender_name, sd.role AS sender_role');
    
        if ($staff_id) {
            $this->db->select("(SELECT COUNT(*) FROM dept_message_read dmr 
                               WHERE dmr.message_id = dm.message_id 
                               AND dmr.staff_id = $staff_id) as is_read_by_me", false);
        } else {
            $this->db->select('0 as is_read_by_me');
        }
    
        $this->db->from('dept_messages dm');
        $this->db->join('staff_directory sd', 'sd.staff_id = dm.from_staff_id', 'left');
        $this->db->where('dm.to_dept_id', $dept_id);
        $this->db->order_by('dm.created_at', 'DESC');
    
        $messages = $this->db->get()->result_array();
    
        // Add time_ago
        foreach ($messages as &$msg) {
            $msg['time_ago'] = $this->time_ago($msg['created_at']);
            $msg['from_name'] = $msg['sender_name'] ?? 'Unknown';
            $msg['from_role'] = $msg['sender_role'] ?? '';
            $msg['is_read'] = isset($msg['is_read_by_me']) && $msg['is_read_by_me'] > 0;
            $msg['full_message'] = nl2br(htmlspecialchars($msg['message']));
        }
    
        return $messages;
    }
    
    
    private function format_time_ago($datetime) {
        $timestamp = strtotime($datetime);
        $difference = time() - $timestamp;
    
        if ($difference < 60)
            return 'Just now';
        elseif ($difference < 3600)
            return floor($difference / 60) . ' mins ago';
        elseif ($difference < 86400)
            return floor($difference / 3600) . ' hours ago';
        elseif ($difference < 604800)
            return floor($difference / 86400) . ' days ago';
        else
            return date('M d, Y', $timestamp);
    }
    
    
    
    

    /**
     * Get messages for current user's department
     */
    /**
 * Get messages for current user's department - FIXED VERSION
 */
public function get_my_department_messages($staff_id)
{
    $dept = $this->get_staff_department($staff_id);

    if (!$dept) {
        return [];
    }

    $this->db->select('dm.*, sd.name AS sender_name, sd.role AS sender_role');
    $this->db->from('dept_messages dm');
    $this->db->join('staff_directory sd', 'sd.staff_id = dm.from_staff_id', 'left');
    $this->db->where('dm.to_dept_id', $dept['dept_id']);
    $this->db->where('dm.message_id = dm.parent_id', null, false);
    $this->db->order_by('dm.created_at', 'DESC');

    return $this->db->get()->result_array();
}
public function get_all_messages($staff_id)
{
    $staff_id = (int)$staff_id;

    if ($staff_id <= 0) {
        return [];
    }

    return $this->get_my_threads($staff_id);
}

public function get_thread_messages($message_id, $staff_id)
{
    $thread_id = $this->resolve_thread_id($message_id);

    if (!$thread_id) {
        return [];
    }

    if (!$this->can_staff_access_thread($thread_id, $staff_id)) {
        return [];
    }

    $this->db->select('dm.*, sd.name AS sender_name, sd.role AS sender_role');
    $this->db->select("
        (
            SELECT COUNT(*)
            FROM dept_message_read dmr
            WHERE dmr.message_id = dm.message_id
              AND dmr.staff_id = " . $this->db->escape($staff_id) . "
        ) AS is_read_by_me
    ", false);
    $this->db->from('dept_messages dm');
    $this->db->join('staff_directory sd', 'sd.staff_id = dm.from_staff_id', 'left');
    $this->db->where('dm.parent_id', $thread_id);
    $this->db->order_by('dm.created_at', 'ASC');
    $this->db->order_by('dm.message_id', 'ASC');

    $messages = $this->db->get()->result_array();

    foreach ($messages as &$msg) {
        $msg['thread_id'] = $thread_id;
        $msg['is_mine'] = ((int)$msg['from_staff_id'] === (int)$staff_id);
        $msg['is_read'] = !empty($msg['is_read_by_me']) && $msg['is_read_by_me'] > 0;
        $msg['time_ago'] = $this->time_ago($msg['created_at']);
        $msg['sender_name'] = $msg['sender_name'] ?? 'Unknown';
        $msg['sender_role'] = $msg['sender_role'] ?? '';
        $msg['full_message'] = nl2br(htmlspecialchars($msg['message']));
    }

    return $messages;
}


public function get_message_thread($parent_id) {
    $this->db->select('dm.*, sd.name AS sender_name, sd.role AS sender_role');
    $this->db->from('dept_messages dm');
    $this->db->join('staff_directory sd', 'dm.from_staff_id = sd.staff_id', 'left');
    $this->db->where('dm.parent_id', $parent_id);
$this->db->order_by('dm.created_at', 'ASC');
    $this->db->order_by('dm.created_at', 'ASC');

    return $this->db->get()->result_array();
}



public function reply_to_message($message_id, $from_staff_id, $message)
{
    $thread_id = $this->resolve_thread_id($message_id);
    if (!$thread_id) {
        return false;
    }

    $staff = $this->db->get_where('staff_directory', ['staff_id' => $from_staff_id])->row_array();
    if (!$staff) {
        return false;
    }

    $root = $this->db->get_where('dept_messages', ['message_id' => $thread_id])->row_array();
    if (!$root) {
        return false;
    }

    $data = [
        'parent_id'       => $thread_id,
        'from_staff_id'   => $from_staff_id,
        'from_staff_name' => $staff['name'],
        'from_staff_role' => $staff['role'],
        'message'         => $message,
        'to_dept_id'      => $root['to_dept_id'],
        'to_dept_name'    => $root['to_dept_name'],
        'read_status'     => 'Unread', // legacy field; not used for notification logic
        'created_at'      => date('Y-m-d H:i:s')
    ];

    if ($this->db->insert('dept_messages', $data)) {
        return $this->db->insert_id();
    }

    return false;
}


    /**
     * Get unread count for current user
     */
    public function get_unread_count($staff_id)
    {
        $dept = $this->get_staff_department($staff_id);
        $dept_id = $dept ? (int)$dept['dept_id'] : 0;
    
        if (!$dept_id && !$staff_id) {
            return 0;
        }
    
        $sql = "
            SELECT COUNT(*) AS unread_threads
            FROM dept_messages root
            WHERE root.message_id = root.parent_id
              AND (
                    root.to_dept_id = ?
                    OR root.from_staff_id = ?
                  )
              AND EXISTS (
                    SELECT 1
                    FROM dept_messages dm
                    WHERE dm.parent_id = root.message_id
                      AND dm.from_staff_id != ?
                      AND NOT EXISTS (
                            SELECT 1
                            FROM dept_message_read dmr
                            WHERE dmr.message_id = dm.message_id
                              AND dmr.staff_id = ?
                      )
              )
        ";
    
        $row = $this->db->query($sql, [$dept_id, $staff_id, $staff_id, $staff_id])->row_array();
    
        return isset($row['unread_threads']) ? (int)$row['unread_threads'] : 0;
    }
    /**
     * Get message statistics - THIS IS THE MISSING METHOD!
     */
    public function get_message_stats($staff_id)
{
    $stats = [
        'total_received' => 0,
        'unread' => 0,
        'total_sent' => 0
    ];

    $dept = $this->get_staff_department($staff_id);
    $dept_id = $dept ? (int)$dept['dept_id'] : 0;

    // Threads received by my department
    if ($dept_id > 0) {
        $this->db->from('dept_messages');
        $this->db->where('message_id = parent_id', null, false);
        $this->db->where('to_dept_id', $dept_id);
        $stats['total_received'] = (int)$this->db->count_all_results();
    }

    // Threads sent by me
    $this->db->from('dept_messages');
    $this->db->where('message_id = parent_id', null, false);
    $this->db->where('from_staff_id', $staff_id);
    $stats['total_sent'] = (int)$this->db->count_all_results();

    // Unread threads
    $stats['unread'] = $this->get_unread_count($staff_id);

    return $stats;
}
public function get_my_threads($staff_id)
{
    $dept = $this->get_staff_department($staff_id);
    $dept_id = $dept ? (int)$dept['dept_id'] : 0;

    $this->db->select('dm.*, sd.name AS from_name, sd.role AS from_role');
    $this->db->from('dept_messages dm');
    $this->db->join('staff_directory sd', 'sd.staff_id = dm.from_staff_id', 'left');
    $this->db->where('dm.message_id = dm.parent_id', null, false);

    if ($dept_id > 0) {
        $this->db->group_start();
        $this->db->where('dm.to_dept_id', $dept_id);
        $this->db->or_where('dm.from_staff_id', $staff_id);
        $this->db->group_end();
    } else {
        $this->db->where('dm.from_staff_id', $staff_id);
    }

    $roots = $this->db->get()->result_array();
    $threads = [];

    foreach ($roots as $root) {
        $thread_id = (int)$root['message_id'];

        // Latest message in thread
        $this->db->select('dm.*, sd.name AS from_name, sd.role AS from_role');
        $this->db->from('dept_messages dm');
        $this->db->join('staff_directory sd', 'sd.staff_id = dm.from_staff_id', 'left');
        $this->db->where('dm.parent_id', $thread_id);
        $this->db->order_by('dm.created_at', 'DESC');
        $this->db->order_by('dm.message_id', 'DESC');
        $this->db->limit(1);
        $latest = $this->db->get()->row_array();

        // Count total messages in thread
        $this->db->from('dept_messages');
        $this->db->where('parent_id', $thread_id);
        $total_messages = (int)$this->db->count_all_results();

        // Count unread messages for this user inside thread
        $unread_count = $this->count_unread_in_thread($thread_id, $staff_id);

        $latest_message = $latest ? $latest['message'] : $root['message'];
        $latest_created = $latest ? $latest['created_at'] : $root['created_at'];
        $latest_from_name = $latest['from_name'] ?? $root['from_name'] ?? 'Unknown';
        $latest_from_role = $latest['from_role'] ?? $root['from_role'] ?? '';

        $threads[] = [
            'thread_id'         => $thread_id,
            'message_id'        => $thread_id, // keep compatibility with old frontend
            'root_message'      => $root['message'],
            'latest_message'    => $latest_message,
            'latest_created_at' => $latest_created,
            'latest_time_ago'   => $this->time_ago($latest_created),
            'latest_from_name'  => $latest_from_name,
            'latest_from_role'  => $latest_from_role,
            'from_name'         => $root['from_name'] ?? 'Unknown',
            'from_role'         => $root['from_role'] ?? '',
            'created_at'        => $root['created_at'],
            'time_ago'          => $this->time_ago($root['created_at']),
            'total_messages'    => $total_messages,
            'unread_count'      => $unread_count,
            'is_unread'         => ($unread_count > 0),
            'full_message'      => nl2br(htmlspecialchars($root['message']))
        ];
    }

    usort($threads, function ($a, $b) {
        return strtotime($b['latest_created_at']) <=> strtotime($a['latest_created_at']);
    });

    return $threads;
}
    /**
     * Mark message as read
     */
    public function mark_message_read($message_id, $staff_id)
{
    $thread_id = $this->resolve_thread_id($message_id);

    if (!$thread_id) {
        return false;
    }

    if (!$this->can_staff_access_thread($thread_id, $staff_id)) {
        return false;
    }

    $sql = "
        SELECT dm.message_id
        FROM dept_messages dm
        WHERE dm.parent_id = ?
          AND dm.from_staff_id != ?
          AND NOT EXISTS (
              SELECT 1
              FROM dept_message_read dmr
              WHERE dmr.message_id = dm.message_id
                AND dmr.staff_id = ?
          )
    ";

    $rows = $this->db->query($sql, [$thread_id, $staff_id, $staff_id])->result_array();

    if (empty($rows)) {
        return true;
    }

    $insert_data = [];
    $now = date('Y-m-d H:i:s');

    foreach ($rows as $row) {
        $insert_data[] = [
            'message_id' => $row['message_id'],
            'staff_id'   => $staff_id,
            'read_at'    => $now
        ];
    }

    if (!empty($insert_data)) {
        $this->db->insert_batch('dept_message_read', $insert_data);
    }

    return true;
}
    /**
     * Get recent messages for notifications
     */
    public function get_recent_messages($staff_id, $limit = 5)
    {
        $threads = $this->get_my_threads($staff_id);
    
        $unread_threads = array_filter($threads, function ($thread) {
            return !empty($thread['unread_count']) && $thread['unread_count'] > 0;
        });
    
        usort($unread_threads, function ($a, $b) {
            return strtotime($b['latest_created_at']) <=> strtotime($a['latest_created_at']);
        });
    
        return array_slice(array_values($unread_threads), 0, $limit);
    }

    /**
     * Get sent messages by a specific staff member
     */
    public function get_sent_messages($staff_id) {
        $this->db->where('from_staff_id', $staff_id);
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get('dept_messages')->result_array();
    }

    /**
     * Get message by ID
     */
    public function get_message($message_id) {

        $this->db->select('dm.*, sd.name AS sender_name, sd.role AS sender_role');
        $this->db->from('dept_messages dm');
        $this->db->join('staff_directory sd', 'sd.staff_id = dm.from_staff_id', 'left');
        $this->db->where('dm.message_id', $message_id);
    
        return $this->db->get()->row_array();
    }
    

   
    public function debug_delivery($from_staff_id, $to_dept_id) {
        $result = [
            'staff_found' => false,
            'dept_found' => false,
            'can_send' => false,
            'errors' => []
        ];
        
        // Check staff
        $staff = $this->db->get_where('staff_directory', ['staff_id' => $from_staff_id])->row_array();
        if ($staff) {
            $result['staff_found'] = true;
            $result['staff_data'] = $staff;
        } else {
            $result['errors'][] = "Staff ID $from_staff_id not found";
        }
        
        // Check department
        $dept = $this->db->get_where('departments', ['dept_id' => $to_dept_id])->row_array();
        if ($dept) {
            $result['dept_found'] = true;
            $result['dept_data'] = $dept;
        } else {
            $result['errors'][] = "Department ID $to_dept_id not found";
        }
        
        // Check if messages table exists
        if (!$this->db->table_exists('dept_messages')) {
            $result['errors'][] = "dept_messages table doesn't exist";
        }
        
        $result['can_send'] = $result['staff_found'] && $result['dept_found'] && $this->db->table_exists('dept_messages');
        
        return $result;
    }
    private function time_ago($datetime) {
        $timestamp = strtotime($datetime);
        $difference = time() - $timestamp;
    
        if ($difference < 60)
            return 'Just now';
        elseif ($difference < 3600)
            return floor($difference / 60) . ' mins ago';
        elseif ($difference < 86400)
            return floor($difference / 3600) . ' hours ago';
        elseif ($difference < 604800)
            return floor($difference / 86400) . ' days ago';
        else
            return date('M d, Y', $timestamp);
    }
    
    
}
?>