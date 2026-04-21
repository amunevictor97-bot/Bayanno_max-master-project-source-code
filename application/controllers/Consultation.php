<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Consultation extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('consultation_model');
        $this->load->model('communication_model');
        $this->load->database();
        $this->load->library('session');
        $this->load->model('crud_model');
    }
    private function get_current_staff_id()
{
    $staff_id = (int) $this->session->userdata('staff_id');
    if ($staff_id > 0) {
        return $staff_id;
    }

    // Bayanno-style fallback
    $login_user_id = (int) $this->session->userdata('login_user_id');
    if ($login_user_id > 0) {
        $staff = $this->db->get_where('staff_directory', [
            'staff_id' => $login_user_id
        ])->row_array();

        if ($staff) {
            $this->session->set_userdata('staff_id', (int)$staff['staff_id']);
            return (int)$staff['staff_id'];
        }
    }

    $login_type = (string) $this->session->userdata('login_type');
    if ($login_type) {
        $role_id = (int) $this->session->userdata($login_type . '_id');

        if ($role_id > 0) {
            $staff = $this->db->get_where('staff_directory', [
                'staff_id' => $role_id
            ])->row_array();

            if ($staff) {
                $this->session->set_userdata('staff_id', (int)$staff['staff_id']);
                return (int)$staff['staff_id'];
            }
        }
    }

    return 0;
}

private function send_consultation_notification_thread($consultation_id, $doctor_staff_id, $patient_id, $appointment_date, $appointment_time, $reason = '')
{
    $from_staff_id = $this->get_current_staff_id();
    if (!$from_staff_id) {
        return false;
    }

    $patient = $this->db->get_where('patient', [
        'patient_id' => $patient_id
    ])->row_array();

    $doctor = $this->db->get_where('staff_directory', [
        'staff_id' => $doctor_staff_id
    ])->row_array();

    $booked_by = $this->db->get_where('staff_directory', [
        'staff_id' => $from_staff_id
    ])->row_array();

    $this->db->where('LOWER(name)', 'doctor');
    $doctor_dept = $this->db->get('departments')->row_array();

    if (!$doctor_dept) {
        log_message('error', 'Doctor department not found while sending consultation notification.');
        return false;
    }

    $patient_name = $patient['name'] ?? 'Unknown Patient';
    $doctor_name  = $doctor['name'] ?? 'Unknown Doctor';
    $booked_name  = $booked_by['name'] ?? ucfirst((string)$this->session->userdata('login_type'));

    $message = "[CONSULTATION BOOKED]\n"
        . "Consultation ID: #{$consultation_id}\n"
        . "Patient: {$patient_name}\n"
        . "Assigned Doctor: {$doctor_name}\n"
        . "Date: {$appointment_date}\n"
        . "Time: {$appointment_time}\n"
        . (!empty($reason) ? "Reason: {$reason}\n" : "")
        . "Booked By: {$booked_name}\n"
        . "Please acknowledge this consultation.";

    $thread_id = $this->communication_model->send_dept_message(
        $from_staff_id,
        (int)$doctor_dept['dept_id'],
        $message
    );

    // Optional: store thread id on consultations table if column exists
    if ($thread_id && $this->db->field_exists('thread_message_id', 'consultations')) {
        $this->db->where('consultation_id', $consultation_id)
                 ->update('consultations', ['thread_message_id' => $thread_id]);
    }

    return $thread_id;
}

private function redirect_after_booking()
{
    $role = strtolower((string)$this->session->userdata('login_type'));

    if ($role === 'doctor') {
        redirect('consultation/doctor_dashboard');
    }

    // receptionist stays on booking page
    redirect('consultation/new_consultation');
}
    /**
 * Doctor Consultation Dashboard
 */
public function doctor_dashboard()
{
    $staff_id = $this->get_current_staff_id();
    $role     = $this->session->userdata('login_type');

    if (!$staff_id || strtolower($role) !== 'doctor') {
        redirect('login');
    }

    $data['page_title'] = "My Consultations";
    $data['page_name']  = "doctor_consultations";

    $data['scheduled'] = $this->consultation_model
        ->get_doctor_consultations_by_status($staff_id, 'Scheduled');

    $data['in_progress'] = $this->consultation_model
        ->get_doctor_consultations_by_status($staff_id, 'In Progress');

    $data['completed'] = $this->consultation_model
        ->get_doctor_consultations_by_status($staff_id, 'Completed');

    $this->load->view('backend/index', $data);
}

public function start($consultation_id)
{
    $staff_id = $this->session->userdata('staff_id');

    $this->consultation_model
        ->update_status($consultation_id, 'In Progress', $staff_id);

    redirect('consultation/view/'.$consultation_id);
}

public function complete($consultation_id)
{
    $staff_id = $this->session->userdata('staff_id');

    // Ensure SOAP exists before completing
    $note = $this->consultation_model
                 ->get_consultation_note($consultation_id);

    if (!$note) {
        $this->session->set_flashdata(
            'error_message',
            'Please save SOAP notes before completing consultation.'
        );
        redirect('consultation/view/'.$consultation_id);
    }

    $this->consultation_model
         ->update_status($consultation_id, 'Completed', $staff_id);

    $this->session->set_flashdata(
        'success_message',
        'Consultation completed successfully.'
    );

    redirect('consultation/doctor_dashboard');
}
public function new_consultation()
{
    // Remove stale login error if present
    if ($this->session->userdata('error_message') === 'Login failed') {
        $this->session->unset_userdata('error_message');
    }

    if ($this->session->userdata('flash_message') === 'Login failed') {
        $this->session->unset_userdata('flash_message');
    }

    $staff_id = $this->get_current_staff_id();
    $role = strtolower((string)$this->session->userdata('login_type'));

    if (!$staff_id || !in_array($role, ['doctor', 'receptionist'])) {
        redirect('login');
    }

    $data['page_title'] = "Book Consultation";
    $data['page_name']  = "consultation_form";

    $data['patients'] = $this->db->get('patient')->result_array();

    $data['doctors'] = $this->db
        ->where('role', 'Doctor')
        ->get('staff_directory')
        ->result_array();

    $this->load->view('backend/index', $data);
}

public function follow_up($consultation_id)
{
    $consult = $this->db
        ->get_where('consultations', [
            'consultation_id' => $consultation_id
        ])->row_array();

    if (!$consult) {
        redirect('consultation/doctor_dashboard');
    }

    $data = [
        'patient_id' => $consult['patient_id'],
        'doctor_staff_id' => $consult['doctor_staff_id'],
        'booked_by_staff_id' => $this->session->userdata('staff_id'),
        'appointment_date' => date('Y-m-d', strtotime('+7 days')),
        'appointment_time' => $consult['appointment_time'],
        'reason_for_visit' => 'Follow-up: ' . $consult['reason_for_visit'],
        'priority' => 'Normal'
    ];

    $this->consultation_model->create_consultation($data);

    $this->session->set_flashdata(
        'success_message',
        'Follow-up consultation booked successfully.'
    );

    redirect('consultation/doctor_dashboard');
}
public function lab_dashboard()
{
    $data['page_name']  = 'lab_dashboard';
    $data['page_title'] = 'Laboratory Patients';

    $this->db->select('consultation_tests.patient_id, patient.name');
    $this->db->from('consultation_tests');
    $this->db->join('patient','patient.patient_id = consultation_tests.patient_id');
    $this->db->group_by('consultation_tests.patient_id');

    $data['patients'] = $this->db->get()->result_array();

    $this->load->view('backend/index',$data);
}


public function view($consultation_id)
{
    $staff_id = $this->session->userdata('staff_id');
    $role     = $this->session->userdata('login_type');

    if (!$staff_id || strtolower($role) !== 'doctor') {
        redirect('login');
    }

    $data['consultation'] = $this->consultation_model
        ->get_single_consultation($consultation_id, $staff_id);

    $data['soap_note'] = $this->consultation_model
        ->get_consultation_note($consultation_id);

    $data['page_title'] = "Consultation Detail";
    $data['page_name']  = "doctor_consultation_view";

    $this->load->view('backend/index', $data);
}
public function save_soap()
{
    $staff_id = $this->session->userdata('staff_id');

    $consultation_id = $this->input->post('consultation_id');

    $data = [
        'consultation_id' => $consultation_id,
        'doctor_staff_id' => $staff_id,
        'subjective_notes' => $this->input->post('subjective_notes'),
        'objective_notes'  => $this->input->post('objective_notes'),
        'assessment'       => $this->input->post('assessment'),
        'plan'             => $this->input->post('plan'),
        'prescription_notes' => $this->input->post('prescription_notes'),
        'follow_up_date'     => $this->input->post('follow_up_date')
    ];

    $this->consultation_model->save_soap_note($data);
    $tests = $this->input->post('tests');
$lab_note = $this->input->post('lab_note');

if(!empty($tests))
{
    $consultation = $this->db
        ->where('consultation_id', $consultation_id)
        ->get('consultations')
        ->row_array();

    foreach($tests as $test)
    {
        $test_data = [
            'consultation_id' => $consultation_id,
            'patient_id'      => $consultation['patient_id'],
            'doctor_id'       => $staff_id,
            'test_name'       => $test,
            'priority'        => 'Normal',
            'request_note'    => $lab_note,
            'status'          => 'Pending'
        ];

        $this->db->insert('consultation_tests', $test_data);
    }
}

    redirect('consultation/view/'.$consultation_id);
}
public function enter_result($test_id)
{
    $this->db->select('consultation_tests.*, patient.name as patient_name');
    $this->db->from('consultation_tests');
    $this->db->join('patient','patient.patient_id = consultation_tests.patient_id');
    $this->db->where('consultation_tests.test_id', $test_id);

    $data['test'] = $this->db->get()->row_array();

    $data['page_name']  = 'lab_result_form';
    $data['page_title'] = 'Enter Test Result';

    $this->load->view('backend/index', $data);
}
public function save_result()
{
    $test_id = $this->input->post('test_id');

    $data = [

        'result' => $this->input->post('result'),
        'status' => 'Completed',
        'lab_scientist_id' => $this->session->userdata('staff_id'),
        'completed_at' => date('Y-m-d H:i:s')

    ];

    $this->db
        ->where('test_id',$test_id)
        ->update('consultation_tests',$data);

    redirect('consultation/lab_dashboard');
}
public function patient_tests($patient_id)
{
    $data['page_name'] = 'patient_tests';
    $data['page_title'] = 'Patient Tests';

    $data['tests'] = $this->db
        ->where('patient_id', $patient_id)
        ->get('consultation_tests')
        ->result_array();

    $this->load->view('backend/index', $data);
}
public function new_lab_request()
{
    $data['page_name']  = 'lab_request_form';
    $data['page_title'] = 'Request Laboratory Test';

    $data['patients'] = $this->db->get('patient')->result_array();

    $this->load->view('backend/index', $data);
}
public function save_lab_request()
{
    $tests = $this->input->post('tests');

    if(!empty($tests))
    {
        foreach($tests as $test)
        {
            $data = [
                'patient_id'   => $this->input->post('patient_id'),
                'doctor_id'    => $this->session->userdata('staff_id'),
                'test_name'    => $test,
                'priority'     => $this->input->post('priority'),
                'request_note' => $this->input->post('request_note'),
                'status'       => 'Pending'
            ];

            $this->db->insert('consultation_tests', $data);
        }
    }

   

    $role = $this->session->userdata('login_type');

if ($role == 'doctor') {
    redirect('doctor');
} elseif ($role == 'nurse') {
    redirect('consultation/lab_dashboard');
} else {
    redirect('');
}
}
public function print_lab_report($patient_id)
{
    $this->db->select('consultation_tests.*, 
                       patient.name as patient_name,
                       staff_directory.name as lab_scientist');

    $this->db->from('consultation_tests');

    $this->db->join('patient','patient.patient_id = consultation_tests.patient_id');

    $this->db->join('staff_directory',
                    'staff_directory.staff_id = consultation_tests.lab_scientist_id',
                    'left');

    $this->db->where('consultation_tests.patient_id',$patient_id);

    $data['tests'] = $this->db->get()->result_array();

    $this->load->view('backend/laboratorist/lab_report_pdf',$data);
}

public function ai_summary($consultation_id)
{
    $note = $this->consultation_model
                 ->get_consultation_note($consultation_id);

    if (!$note) {
        echo json_encode(['status' => 'error']);
        return;
    }

    $prompt = "
    Generate a professional medical summary based on:

    Subjective: {$note['subjective_notes']}
    Objective: {$note['objective_notes']}
    Assessment: {$note['assessment']}
    Plan: {$note['plan']}
    ";

    $api_key = $this->config->item('openai_api_key');

    $data = [
        "model" => "gpt-4o-mini",
        "messages" => [
            ["role" => "system", "content" => "You are a clinical documentation assistant."],
            ["role" => "user", "content" => $prompt]
        ],
        "temperature" => 0.3
    ];

    $ch = curl_init("https://api.openai.com/v1/chat/completions");

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer " . $api_key
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result['choices'][0]['message']['content'])) {

        $summary = $result['choices'][0]['message']['content'];

        // Save to DB
        $this->db->where('consultation_id', $consultation_id)
                 ->update('consultation_notes', [
                     'ai_summary' => $summary
                 ]);

        echo json_encode([
            'status' => 'success',
            'summary' => $summary
        ]);
    } else {
        echo json_encode(['status' => 'error']);
    }
}


    /**
     * Receptionist books a consultation
     */
    public function book()
{
    $staff_id = $this->get_current_staff_id();
    $role     = strtolower((string)$this->session->userdata('login_type'));

    if (!$staff_id || !in_array($role, ['receptionist', 'doctor'])) {
        $this->session->set_flashdata('error_message', 'Unauthorized access');
        redirect('login');
    }

    $patient_id        = (int) $this->input->post('patient_id');
    $doctor_staff_id   = (int) $this->input->post('doctor_staff_id');
    $appointment_date  = trim((string) $this->input->post('appointment_date'));
    $appointment_time  = trim((string) $this->input->post('appointment_time'));
    $reason            = trim((string) $this->input->post('reason_for_visit'));
    $priority          = trim((string) $this->input->post('priority'));

    if (!$patient_id || !$doctor_staff_id || !$appointment_date || !$appointment_time) {
        $this->session->set_flashdata('error_message', 'Missing required fields');
        redirect('consultation/new_consultation');
    }

    try {
        $consultation_id = $this->consultation_model->create_consultation([
            'patient_id'          => $patient_id,
            'doctor_staff_id'     => $doctor_staff_id,
            'booked_by_staff_id'  => $staff_id,
            'appointment_date'    => $appointment_date,
            'appointment_time'    => $appointment_time,
            'reason_for_visit'    => $reason,
            'priority'            => $priority ?: 'Normal'
        ]);

        $thread_id = $this->send_consultation_notification_thread(
            $consultation_id,
            $doctor_staff_id,
            $patient_id,
            $appointment_date,
            $appointment_time,
            $reason
        );

        if ($thread_id) {
            $this->session->set_flashdata(
                'success_message',
                'Consultation booked successfully and doctor notification sent.'
            );
        } else {
            $this->session->set_flashdata(
                'success_message',
                'Consultation booked successfully.'
            );
        }

        $this->redirect_after_booking();

    } catch (Throwable $e) {
        log_message('error', 'Consultation booking failed: ' . $e->getMessage());
        $this->session->set_flashdata('error_message', $e->getMessage());
        redirect('consultation/new_consultation');
    }
}
}
