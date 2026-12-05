
<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fhir extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    private function respond($data, $status = 200)
    {
        return $this->output
            ->set_status_header($status)
            ->set_content_type('application/fhir+json')
            ->set_output(json_encode($data, JSON_PRETTY_PRINT));
    }

    private function operationOutcome($message, $code = 'not-found', $status = 404)
    {
        return $this->respond([
            'resourceType' => 'OperationOutcome',
            'issue' => [[
                'severity' => 'error',
                'code' => $code,
                'diagnostics' => $message
            ]]
        ], $status);
    }

    private function callerIdentity()
    {
        return $this->input->get_request_header('X-Caller-Identity')
            ?: 'anonymous';
    }

    // Record audit details for regulatory exports.
    private function auditExport($action, $payload)
    {
        $json = json_encode($payload);

        $this->db->insert('audit_logs', [
            'calling_identity' => $this->callerIdentity(),
            'action' => $action,
            'payload_hash' => hash('sha256', $json)
        ]);
    }

    // GET /fhir/ResearchStudy/{id}
    public function research_study($id)
    {
        $study = $this->db
            ->get_where('research_studies', ['id' => $id])
            ->row();

        if (!$study) {
            return $this->operationOutcome('ResearchStudy not found');
        }

        $response = [
            'resourceType' => 'ResearchStudy',
            'id' => (string) $study->id,
            'identifier' => [[
                'system' => 'https://example.org/study-codes',
                'value' => $study->study_code
            ]],
            'title' => $study->title,
            'status' => $study->status,
            'phase' => [
                'text' => $study->phase
            ],
            'sponsor' => [
                'display' => $study->sponsor
            ],
            'extension' => [
                [
                    'url' => 'https://example.org/fhir/StructureDefinition/ethics-approval-number',
                    'valueString' => $study->ethics_approval_number
                ],
                [
                    'url' => 'https://example.org/fhir/StructureDefinition/ethics-approval-date',
                    'valueDate' => $study->ethics_approval_date
                ]
            ]
        ];

        return $this->respond($response);
    }

    // GET /fhir/ResearchSubject?study={id}
    public function research_subjects()
    {
        $studyId = $this->input->get('study');

        if (!$studyId) {
            return $this->operationOutcome(
                'study query parameter is required',
                'required',
                400
            );
        }

        $subjects = $this->db
            ->get_where('research_subjects', ['study_id' => $studyId])
            ->result();

        $entries = [];

        foreach ($subjects as $subject) {
            $entries[] = [
                'resource' => [
                    'resourceType' => 'ResearchSubject',
                    'id' => (string) $subject->id,
                    'identifier' => [[
                        'system' => 'https://example.org/subject-screening-codes',
                        'value' => $subject->subject_screening_code
                    ]],
                    'status' => $subject->status,
                    'study' => [
                        'reference' => 'ResearchStudy/' . $subject->study_id
                    ],
                    'site' => [
                        'reference' => 'Location/' . $subject->site_id
                    ]
                ]
            ];
        }

        return $this->respond([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => count($entries),
            'entry' => $entries
        ]);
    }

    // GET /fhir/AdverseEvent/{id}
    public function adverse_event($id)
    {
        $event = $this->db
            ->get_where('adverse_events', ['id' => $id])
            ->row();

        if (!$event) {
            return $this->operationOutcome('AdverseEvent not found');
        }

        $subject = $this->db
            ->get_where('research_subjects', ['id' => $event->subject_id])
            ->row();

        if (!$subject) {
            return $this->operationOutcome('ResearchSubject not found');
        }
        $occurredAt = new DateTime($event->occurred_at);
$reportedAt = new DateTime($event->reported_at);

$timeDifference = $reportedAt->getTimestamp()
    - $occurredAt->getTimestamp();

$complianceStatus = ($timeDifference > 86400)
    ? 'LATE_DISPATCH'
    : 'ON_TIME';
        $response = [
            'resourceType' => 'AdverseEvent',
'subject' => [
    'reference' => 'ResearchSubject/' . $subject->id
],
'extension' => [
    [
        'url' => 'https://example.org/fhir/StructureDefinition/adverse-event-study',
        'valueReference' => [
            'reference' => 'ResearchStudy/' . $subject->study_id
        ]
    ],
    [
        'url' => 'https://example.org/fhir/StructureDefinition/compliance-status',
        'valueCode' => $complianceStatus
    ]
],
            'id' => (string) $event->id,
            'actuality' => 'actual',
            'event' => [
                'text' => $event->event_description
            ],
            'subject' => [
                'reference' => 'ResearchSubject/' . $subject->id
            ],
            'date' => date('c', strtotime($event->occurred_at)),
'recordedDate' => date('c', strtotime($event->reported_at)),
            'seriousness' => [
                'text' => $event->severity
            ],
            'outcome' => [
                'text' => $event->outcome
            ],
            'extension' => [[
                'url' => 'https://example.org/fhir/StructureDefinition/compliance-status',
               'valueCode' => $complianceStatus
            ]]
        ];

        return $this->respond($response);
    }

    // GET /fhir/ResearchStudy/{id}/$export-ctri
    public function export_ctri($id)
    {
        $study = $this->db
            ->get_where('research_studies', ['id' => $id])
            ->row();

        if (!$study) {
            return $this->operationOutcome('ResearchStudy not found');
        }

        $sites = $this->db
            ->get_where('trial_sites', ['study_id' => $id])
            ->result();

        $siteMetrics = [];

        foreach ($sites as $site) {
            $siteMetrics[] = [
                'siteName' => $site->site_name,
                'siteCode' => $site->site_code,
                'enrolledCount' => (int) $site->enrolled_count,
                'targetEnrollment' => (int) $site->target_enrollment
            ];
        }

        $response = [
            'resourceType' => 'Bundle',
            'type' => 'transaction',
            'entry' => [[
                'resource' => [
                    'resourceType' => 'ResearchStudy',
                    'id' => (string) $study->id,
                    'identifier' => [[
                        'system' => 'https://example.org/study-codes',
                        'value' => $study->study_code
                    ]],
                    'title' => $study->title,
                    'status' => $study->status,
                    'phase' => [
                        'text' => $study->phase
                    ],
                    'sponsor' => [
                        'display' => $study->sponsor
                    ],
                    'extension' => [
                        [
                            'url' => 'https://example.org/fhir/StructureDefinition/ethics-approval-number',
                            'valueString' => $study->ethics_approval_number
                        ],
                        [
                            'url' => 'https://example.org/fhir/StructureDefinition/ethics-approval-date',
                            'valueDate' => $study->ethics_approval_date
                        ],
                        [
                            'url' => 'https://example.org/fhir/StructureDefinition/site-enrollment-metrics',
                            'extension' => array_map(function ($site) {
                                return [
                                    [
                                        'url' => 'siteName',
                                        'valueString' => $site['siteName']
                                    ],
                                    [
                                        'url' => 'siteCode',
                                        'valueString' => $site['siteCode']
                                    ],
                                    [
                                        'url' => 'enrolledCount',
                                        'valueInteger' => $site['enrolledCount']
                                    ],
                                    [
                                        'url' => 'targetEnrollment',
                                        'valueInteger' => $site['targetEnrollment']
                                    ]
                                ];
                            }, $siteMetrics)
                        ]
                    ]
                ],
                'request' => [
                    'method' => 'PUT',
                    'url' => 'ResearchStudy/' . $study->id
                ]
            ]]
        ];

        $this->auditExport('CTRI_EXPORT', $response);

        return $this->respond($response);
    }

    // POST /fhir/AdverseEvent/$report-cdsco
    // JSON body: { "adverse_event_id": 1 }
    
public function report_cdsco()
{
    // Read incoming JSON
    $rawBody = $this->input->raw_input_stream;
    $data = json_decode($rawBody, true);

    if (!is_array($data) || empty($data['adverseEventId'])) {
        return $this->output
            ->set_status_header(400)
            ->set_content_type('application/fhir+json')
            ->set_output(json_encode([
                'resourceType' => 'OperationOutcome',
                'issue' => [[
                    'severity' => 'error',
                    'code' => 'invalid',
                    'diagnostics' => 'adverseEventId is required'
                ]]
            ]));
    }

    $id = (int) $data['adverseEventId'];

    // Fetch adverse event
    $event = $this->db
        ->get_where('adverse_events', ['id' => $id])
        ->row();

    if (!$event) {
        return $this->output
            ->set_status_header(404)
            ->set_content_type('application/fhir+json')
            ->set_output(json_encode([
                'resourceType' => 'OperationOutcome',
                'issue' => [[
                    'severity' => 'error',
                    'code' => 'not-found',
                    'diagnostics' => 'AdverseEvent not found'
                ]]
            ]));
    }

    // Calculate reporting delay
    $occurred = new DateTime($event->occurred_at);
    $reported = new DateTime($event->reported_at);

    $delaySeconds = $reported->getTimestamp()
        - $occurred->getTimestamp();

    $complianceStatus = ($delaySeconds > 86400)
        ? 'LATE_DISPATCH'
        : 'ON_TIME';

    // Update compliance status
    $this->db->where('id', $id);
    $this->db->update('adverse_events', [
        'compliance_status' => $complianceStatus
    ]);

    // Calling identity
    $identity = $this->input->get_request_header(
        'X-Calling-Identity'
    );

    if (!$identity) {
        $identity = 'system';
    }

    // Create audit log
    $this->db->insert('audit_logs', [
        'calling_identity' => $identity,
        'action' => 'CDSCO_SAE_REPORT_' . $complianceStatus,
        'payload_hash' => hash('sha256', $rawBody)
    ]);

    // Late dispatch escalation
    if ($complianceStatus === 'LATE_DISPATCH') {
        log_message(
            'error',
            'CDSCO SAE escalation: AdverseEvent ID ' . $id .
            ' was reported after 24 hours.'
        );
    }

    return $this->output
        ->set_status_header(200)
        ->set_content_type('application/fhir+json')
        ->set_output(json_encode([
            'message' => 'CDSCO SAE report processed',
            'adverseEventId' => $id,
            'compliance_status' => $complianceStatus,
            'delay_hours' => round($delaySeconds / 3600, 2)
        ]));
}

    
}
