<?php

namespace App\Services\Leads;

use App\Models\LeadRole;
use App\Models\LeadSubmission;
use App\Services\DBHub\DbHubService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class LeadCaptureService
{
    public function __construct(
        protected LeadIdentityService $identityService,
        protected DbHubService $dbHubService
    ) {}

    public function capture(array $data): LeadSubmission
    {
        // 1. Identificar o crear el contacto.
        $lead = $this->identityService->findOrCreate(
            $data['contact']
        );

        // 2. Crear la solicitud local.
        $submission = DB::transaction(function () use ($lead, $data) {

            $submissionData = $data['submission'];
            $consent = $data['consent'];

            $submission = LeadSubmission::create([
                'lead_id' => $lead->id,
                'source' => $submissionData['source'],
                'form_id' => $submissionData['form_id'] ?? null,
                'intent' => $submissionData['intent'],
                'project_code' => $submissionData['project_code'] ?? null,
                'property_type' => $submissionData['property_type'] ?? null,
                'answers' => $submissionData['answers'] ?? [],
                'privacy_policy' => $consent['privacy_policy'],
                'terms_and_conditions' => $consent['terms_and_conditions'],
                'accepted_at' => now(),
                'landing_page' => $submissionData['landing_page'] ?? null,
                'utm' => $submissionData['utm'] ?? null,
                'external_id' => 'gv-web-' . Str::uuid(),
                'sync_status' => 'pending',
            ]);

            // 3. Asignar roles sin duplicarlos.
            $roleCodes = $submissionData['roles'] ?? [];

            foreach (array_unique($roleCodes) as $roleCode) {
                $role = LeadRole::where('code', $roleCode)
                    ->where('is_active', true)
                    ->first();

                if (!$role) {
                    throw new \InvalidArgumentException(
                        "El rol comercial '{$roleCode}' no existe o está inactivo."
                    );
                }

                $lead->roles()->syncWithoutDetaching([$role->id]);
            }

            return $submission;
        });

        // 4. Intentar sincronizar con DBHub.
        $this->synchronize($submission);

        return $submission->fresh();
    }

    public function synchronize(LeadSubmission $submission): void
    {
        $submission->increment('sync_attempts');

        try {
            $submission->loadMissing('lead');

            $lead = $submission->lead;

            $message = $this->buildInterestMessage($submission);

            $payload = [
                'external_id' => $submission->external_id,

                'contact' => [
                    'full_name' => $lead->name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                ],

                'source' => [
                    'channel' => $submission->source,
                    'form_id' => $submission->form_id,
                    'project' => $submission->project_code,
                    'landing_page' => $submission->landing_page,
                    'utm' => $submission->utm,
                ],

                'interest' => [
                    'project_code' => $submission->project_code,
                    'property_type' => $submission->property_type,
                    'message' => $message,
                ],

                'consent' => [
                    'privacy_policy' => $submission->privacy_policy,
                    'terms_and_conditions' => $submission->terms_and_conditions,
                    'accepted_at' => $submission->accepted_at?->toIso8601String(),
                ],

                'schema_version' => '1.0',
            ];

            $response = $this->dbHubService->createLeadReference($payload);

            $submission->update([
                'sync_status' => 'synced',
                'dbhub_lead_id' => isset($response['data']['id'])
                    ? (string) $response['data']['id']
                    : (isset($response['id']) ? (string) $response['id'] : null),
                'synced_at' => now(),
                'last_sync_error' => null,
            ]);

        } catch (Throwable $exception) {

            report($exception);

            $submission->update([
                'sync_status' => 'failed',
                'last_sync_error' => mb_substr(
                    $exception->getMessage(),
                    0,
                    60000
                ),
            ]);
        }
    }

    private function buildInterestMessage(LeadSubmission $submission): string
    {
        $details = [
            'Intención: ' . $submission->intent,
            'Respuestas: ' . json_encode(
                $submission->answers ?? [],
                JSON_UNESCAPED_UNICODE
            ),
        ];

        return implode("\n", $details);
    }
}
