<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Consultation_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    /**
     * Create new consultation
     */
    public function create_consultation($data) {

        $insert_data = [
            'patient_id' => $data['patient_id'],
            'doctor_staff_id' => $data['doctor_staff_id'],
            'booked_by_staff_id' => $data['booked_by_staff_id'],
            'appointment_date' => $data['appointment_date'],
            'appointment_time' => $data['appointment_time'],
            'reason_for_visit' => $data['reason_for_visit'],
            'priority' => $data['priority'],
            'status' => 'Scheduled',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $this->db->insert('consultations', $insert_data);

        if ($this->db->affected_rows() == 0) {
            throw new Exception("Failed to create consultation.");
        }

        return $this->db->insert_id();
    }
    public function get_doctor_consultations_by_status($doctor_staff_id, $status)
{
    $this->db->select('c.*, p.name as patient_name');
    $this->db->from('consultations c');
    $this->db->join('patient p', 'p.patient_id = c.patient_id', 'left');
    $this->db->where('c.doctor_staff_id', $doctor_staff_id);
    $this->db->where('c.status', $status);
    $this->db->order_by('c.appointment_date', 'ASC');

    return $this->db->get()->result_array();
}

public function update_status($consultation_id, $status, $doctor_staff_id)
{
    $this->db->where('consultation_id', $consultation_id);
    $this->db->where('doctor_staff_id', $doctor_staff_id);
    $this->db->update('consultations', [
        'status' => $status,
        'updated_at' => date('Y-m-d H:i:s')
    ]);
}
public function get_single_consultation($consultation_id, $doctor_staff_id)
{
    $this->db->select('c.*, p.name as patient_name');
    $this->db->from('consultations c');
    $this->db->join('patient p', 'p.patient_id = c.patient_id', 'left');
    $this->db->where('c.consultation_id', $consultation_id);
    $this->db->where('c.doctor_staff_id', $doctor_staff_id);

    return $this->db->get()->row_array();
}
public function get_consultation_note($consultation_id)
{
    return $this->db->get_where('consultation_notes', [
        'consultation_id' => $consultation_id
    ])->row_array();
}
public function save_soap_note($data)
{
    $existing = $this->db->get_where('consultation_notes', [
        'consultation_id' => $data['consultation_id']
    ])->row();

    if ($existing) {

        $this->db->where('consultation_id', $data['consultation_id']);
        $this->db->update('consultation_notes', $data);

    } else {

        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert('consultation_notes', $data);
    }
}


    /**
     * Notify doctor using existing messaging system
     */
    public function notify_doctor_new_consultation($doctor_staff_id, $consultation_id)
{
    // Get doctor info
    $doctor = $this->db->get_where('staff_directory', [
        'staff_id' => $doctor_staff_id
    ])->row_array();

    if (!$doctor) return;

    // Get doctor's department
    $this->db->where('LOWER(name)', strtolower($doctor['role']));
    $dept = $this->db->get('departments')->row_array();

    if (!$dept) return;

    $message = "You have a new consultation scheduled. Consultation ID: #" . $consultation_id;

    $this->db->insert('dept_messages', [
        'from_staff_id' => 0,
        'from_staff_name' => 'System',
        'from_staff_role' => 'System',
        'to_dept_id' => $dept['dept_id'],  // ✅ FIXED
        'to_dept_name' => $dept['name'],
        'message' => $message,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    $message_id = $this->db->insert_id();

    // Make it a thread root
    $this->db->where('message_id', $message_id)
             ->update('dept_messages', [
                 'parent_id' => $message_id
             ]);
}

}
