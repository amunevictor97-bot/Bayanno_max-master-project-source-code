<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fhir extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->database();
        $this->load->model('Fhir_model');
        $this->load->helper('url');
        
        // Enable CORS so other systems can call this API
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Content-Type: application/json');
    }

    // ========== PATIENT RESOURCE ==========
    // GET /index.php/fhir/patient/{id}
    public function patient($id = null) {
        if ($id === null) {
            // Return all patients
            $patients = $this->Fhir_model->get_all_patients();
            $response = [];
            foreach ($patients as $patient) {
                $response[] = $this->convert_patient_to_fhir($patient);
            }
            echo json_encode($response, JSON_PRETTY_PRINT);
            return;
        }
        
        // Return single patient
        $patient = $this->Fhir_model->get_patient_by_id($id);
        if (!$patient) {
            echo json_encode(['error' => 'Patient not found']);
            return;
        }
        
        echo json_encode($this->convert_patient_to_fhir($patient), JSON_PRETTY_PRINT);
    }

    // ========== ENCOUNTER RESOURCE ==========
    // GET /index.php/fhir/encounter/{id}
    public function encounter($id = null) {
        if ($id === null) {
            // Return all encounters (consultations)
            $encounters = $this->Fhir_model->get_all_encounters();
            $response = [];
            foreach ($encounters as $encounter) {
                $response[] = $this->convert_encounter_to_fhir($encounter);
            }
            echo json_encode($response, JSON_PRETTY_PRINT);
            return;
        }
        
        // Return single encounter
        $encounter = $this->Fhir_model->get_encounter_by_id($id);
        if (!$encounter) {
            echo json_encode(['error' => 'Encounter not found']);
            return;
        }
        
        echo json_encode($this->convert_encounter_to_fhir($encounter), JSON_PRETTY_PRINT);
    }

    // ========== OBSERVATION RESOURCE ==========
    // GET /index.php/fhir/observation/{id}
    public function observation($id = null) {
        if ($id === null) {
            // Return all observations (lab tests)
            $observations = $this->Fhir_model->get_all_observations();
            $response = [];
            foreach ($observations as $observation) {
                $response[] = $this->convert_observation_to_fhir($observation);
            }
            echo json_encode($response, JSON_PRETTY_PRINT);
            return;
        }
        
        // Return single observation
        $observation = $this->Fhir_model->get_observation_by_id($id);
        if (!$observation) {
            echo json_encode(['error' => 'Observation not found']);
            return;
        }
        
        echo json_encode($this->convert_observation_to_fhir($observation), JSON_PRETTY_PRINT);
    }

    // ========== CONVERSION FUNCTIONS ==========
    
    private function convert_patient_to_fhir($patient) {
        return [
            'resourceType' => 'Patient',
            'id' => (string)$patient['patient_id'],
            'identifier' => [
                [
                    'system' => 'http://bayanno.hospital/patient-id',
                    'value' => (string)$patient['patient_id']
                ]
            ],
            'name' => [
                [
                    'use' => 'official',
                    'text' => $patient['name'],
                    'family' => explode(' ', $patient['name'])[1] ?? '',
                    'given' => [explode(' ', $patient['name'])[0] ?? '']
                ]
            ],
            'gender' => $this->map_gender($patient['sex'] ?? ''),
            'birthDate' => $patient['birth_date'] ?? '',
            'telecom' => [
                [
                    'system' => 'phone',
                    'value' => $patient['phone'] ?? '',
                    'use' => 'home'
                ]
            ],
            'address' => [
                [
                    'text' => $patient['address'] ?? '',
                    'city' => $patient['city'] ?? '',
                    'country' => 'Ghana'
                ]
            ]
        ];
    }

    private function convert_encounter_to_fhir($encounter) {
        return [
            'resourceType' => 'Encounter',
            'id' => (string)$encounter['consultation_id'],
            'status' => $this->map_encounter_status($encounter['status']),
            'class' => [
                'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code' => 'AMB',
                'display' => 'ambulatory'
            ],
            'subject' => [
                'reference' => 'Patient/' . $encounter['patient_id'],
                'display' => $encounter['patient_name'] ?? ''
            ],
            'participant' => [
                [
                    'type' => [
                        [
                            'coding' => [
                                [
                                    'system' => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                                    'code' => 'ATND',
                                    'display' => 'attender'
                                ]
                            ]
                        ]
                    ],
                    'individual' => [
                        'reference' => 'Practitioner/' . $encounter['doctor_staff_id'],
                        'display' => $encounter['doctor_name'] ?? ''
                    ]
                ]
            ],
            'period' => [
                'start' => $encounter['appointment_date'] . 'T' . ($encounter['appointment_time'] ?? '09:00:00')
            ],
            'reasonCode' => [
                [
                    'text' => $encounter['reason_for_visit'] ?? ''
                ]
            ],
            'priority' => [
                'coding' => [
                    [
                        'code' => strtolower($encounter['priority'] ?? 'normal'),
                        'display' => ($encounter['priority'] ?? 'Normal') . ' priority'
                    ]
                ]
            ]
        ];
    }

    private function convert_observation_to_fhir($observation) {
        return [
            'resourceType' => 'Observation',
            'id' => (string)$observation['test_id'],
            'status' => $this->map_observation_status($observation['status']),
            'category' => [
                [
                    'coding' => [
                        [
                            'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                            'code' => 'laboratory',
                            'display' => 'Laboratory'
                        ]
                    ]
                ]
            ],
            'code' => [
                'coding' => [
                    [
                        'system' => 'http://loinc.org',
                        'code' => 'unknown',
                        'display' => $observation['test_name']
                    ]
                ],
                'text' => $observation['test_name']
            ],
            'subject' => [
                'reference' => 'Patient/' . $observation['patient_id'],
                'display' => $observation['patient_name'] ?? ''
            ],
            'effectiveDateTime' => $observation['completed_at'] ?? $observation['created_at'],
            'valueString' => $observation['result'] ?? 'Pending',
            'note' => [
                [
                    'text' => $observation['request_note'] ?? ''
                ]
            ]
        ];
    }

    // ========== HELPER MAPPING FUNCTIONS ==========
    
    private function map_gender($sex) {
        $gender_map = [
            'Male' => 'male',
            'Female' => 'female',
            'male' => 'male',
            'female' => 'female',
            'M' => 'male',
            'F' => 'female'
        ];
        return $gender_map[$sex] ?? 'unknown';
    }

    private function map_encounter_status($status) {
        $status_map = [
            'Scheduled' => 'planned',
            'In Progress' => 'in-progress',
            'Completed' => 'finished',
            'Cancelled' => 'cancelled'
        ];
        return $status_map[$status] ?? 'unknown';
    }

    private function map_observation_status($status) {
        $status_map = [
            'Pending' => 'registered',
            'Completed' => 'final',
            'Cancelled' => 'cancelled'
        ];
        return $status_map[$status] ?? 'registered';
    }
}