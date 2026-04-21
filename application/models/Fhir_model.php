<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fhir_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    // ========== PATIENT QUERIES ==========
    
    public function get_all_patients() {
        return $this->db->get('patient')->result_array();
    }

    public function get_patient_by_id($id) {
        return $this->db->get_where('patient', ['patient_id' => $id])->row_array();
    }

    // ========== ENCOUNTER QUERIES ==========
    
    public function get_all_encounters() {
        $this->db->select('c.*, p.name as patient_name, s.name as doctor_name');
        $this->db->from('consultations c');
        $this->db->join('patient p', 'p.patient_id = c.patient_id', 'left');
        $this->db->join('staff_directory s', 's.staff_id = c.doctor_staff_id', 'left');
        $this->db->order_by('c.appointment_date', 'DESC');
        return $this->db->get()->result_array();
    }

    public function get_encounter_by_id($id) {
        $this->db->select('c.*, p.name as patient_name, s.name as doctor_name');
        $this->db->from('consultations c');
        $this->db->join('patient p', 'p.patient_id = c.patient_id', 'left');
        $this->db->join('staff_directory s', 's.staff_id = c.doctor_staff_id', 'left');
        $this->db->where('c.consultation_id', $id);
        return $this->db->get()->row_array();
    }

    // ========== OBSERVATION QUERIES ==========
    
    public function get_all_observations() {
        $this->db->select('t.*, p.name as patient_name');
        $this->db->from('consultation_tests t');
        $this->db->join('patient p', 'p.patient_id = t.patient_id', 'left');
        $this->db->order_by('t.created_at', 'DESC');
        return $this->db->get()->result_array();
    }

    public function get_observation_by_id($id) {
        $this->db->select('t.*, p.name as patient_name');
        $this->db->from('consultation_tests t');
        $this->db->join('patient p', 'p.patient_id = t.patient_id', 'left');
        $this->db->where('t.test_id', $id);
        return $this->db->get()->row_array();
    }

    // ========== FILTERED QUERIES (Advanced) ==========
    
    public function get_patient_encounters($patient_id) {
        $this->db->select('c.*, p.name as patient_name, s.name as doctor_name');
        $this->db->from('consultations c');
        $this->db->join('patient p', 'p.patient_id = c.patient_id', 'left');
        $this->db->join('staff_directory s', 's.staff_id = c.doctor_staff_id', 'left');
        $this->db->where('c.patient_id', $patient_id);
        return $this->db->get()->result_array();
    }

    public function get_patient_observations($patient_id) {
        $this->db->select('t.*, p.name as patient_name');
        $this->db->from('consultation_tests t');
        $this->db->join('patient p', 'p.patient_id = t.patient_id', 'left');
        $this->db->where('t.patient_id', $patient_id);
        return $this->db->get()->result_array();
    }
}