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
        $lead = $this->identityService->findOrCreate(
            $data['contact']
        );

        $submission = DB::transaction(function () use ($lead, $data) {

            $submissionData = $data['submission'];
            $contactData = $data['contact'];
            $consent = $data['consent'];

            // Contexto comercial automático para campañas específicas.
            if (
                ($submissionData['form_id'] ?? null)
                === 'gv-bono-dolares-dic26'
            ) {
                $submissionData['landing_page'] =
                    'https://gyvinmobiliaria.com/bono-lotes-huancayo/';

                $answers = $submissionData['answers'] ?? [];

                $answers['campaign'] = 'Bono de US$ 1,000';

                $answers['internal_context'] =
                    'Este cliente viene desde la landing page de Bono de US$ 1,000.';

                $submissionData['answers'] = $answers;
            }

            // Guardamos también el documento en la solicitud
            // para conservar los datos originales de cada envío.
            $answers = $submissionData['answers'] ?? [];

            if (!empty($contactData['document_type'])) {
                $answers['document_type'] = $contactData['document_type'];
            }

            if (!empty($contactData['document_number'])) {
                $answers['document_number'] = $contactData['document_number'];
            }

            $submission = LeadSubmission::create([
                'lead_id' => $lead->id,
                'source' => $submissionData['source'],
                'form_id' => $submissionData['form_id'] ?? null,
                'intent' => $submissionData['intent'],
                'project_code' => $submissionData['project_code'] ?? null,
                'property_type' => $submissionData['property_type'] ?? null,
                'answers' => $answers,
                'privacy_policy' => $consent['privacy_policy'],
                'terms_and_conditions' => $consent['terms_and_conditions'],
                'accepted_at' => now(),
                'landing_page' => $submissionData['landing_page'] ?? null,
                'utm' => $submissionData['utm'] ?? null,
                'external_id' => 'gv-web-' . Str::uuid(),
                'sync_status' => 'pending',
            ]);

            // Asignar roles sin duplicar relaciones.
            foreach (array_unique($submissionData['roles'] ?? []) as $roleCode) {
                $role = LeadRole::where('code', $roleCode)
                    ->where('is_active', true)
                    ->firstOrFail();

                $lead->roles()->syncWithoutDetaching([$role->id]);
            }

            return $submission;
        });

        // Sincronización independiente del registro local.
        $this->synchronize($submission);

        return $submission->fresh();
    }

    public function synchronize(LeadSubmission $submission): void
    {
        $submission->increment('sync_attempts');

        try {
            $submission->loadMissing('lead');

            $lead = $submission->lead;
            $answers = $submission->answers ?? [];

            $payload = [
                'external_id' => $submission->external_id,

                'contact' => [
                    'full_name' => $lead->name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'document_type' => $answers['document_type'] ?? null,
                    'document_number' => $answers['document_number'] ?? null,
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
                    'location' => $answers['location'] ?? null,
                    'district' => $answers['district'] ?? null,
                    'preferred_call_time' => $this->formatPreferredCallTime(
                        $answers['preferred_call_time'] ?? null
                    ),
                    'message' => $this->buildInterestMessage($submission),
                ],

                'consent' => [
                    'privacy_policy' => $submission->privacy_policy,
                    'terms_and_conditions' => $submission->terms_and_conditions,
                    'accepted_at' => $submission->accepted_at?->toIso8601String(),
                ],

                'schema_version' => '1.1',
            ];

            $response = $this->dbHubService->createLeadReference($payload);

            $dbhubId = $response['id']
                ?? $response['data']['id']
                ?? null;

            $submission->update([
                'sync_status' => 'synced',
                'dbhub_lead_id' => $dbhubId !== null
                    ? (string) $dbhubId
                    : null,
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
        $answers = $submission->answers ?? [];

        $labels = [
            'budget' => 'Presupuesto',
            'investment_goal' => 'Objetivo de inversión',
            'investment_period' => 'Periodo de inversión',
            'family_size' => 'Integrantes de la familia',
            'occupation' => 'Ocupación',
            'message' => 'Mensaje del interesado',
            'district' => 'Distrito',
            'location' => 'Ubicación',
            'preferred_call_time' => 'Horario preferido de llamada',
            'campaign' => 'Campaña comercial',
            'internal_context' => 'Procedencia comercial',
        ];

        $details = [];

        $details[] = 'Intención: ' . $submission->intent;

        if ($submission->project_code) {
            $details[] = 'Proyecto: ' . $submission->project_code;
        }

        if ($submission->property_type) {
            $details[] = 'Tipo de inmueble: ' . $submission->property_type;
        }

        foreach ($answers as $key => $value) {

            // Estos datos ya se envían como campos estructurados.
            if (in_array($key, [
                'document_type',
                'document_number',
                'district',
                'location',
                'preferred_call_time',
                'message',
            ], true)) {
                continue;
            }

            if (is_array($value)) {
                $value = implode(', ', array_map(
                    fn($item) => is_scalar($item)
                        ? (string) $item
                        : json_encode($item, JSON_UNESCAPED_UNICODE),
                    $value
                ));
            }

            if (!is_scalar($value) || $value === '') {
                continue;
            }

            $label = $labels[$key] ?? ucfirst(
                str_replace('_', ' ', $key)
            );

            $details[] = $label . ': ' . $value;
        }

        if (!empty($answers['district'])) {
            $details[] = 'Distrito: ' . $answers['district'];
        }

        if (!empty($answers['location'])) {
            $details[] = 'Ubicación: ' . $answers['location'];
        }

        if (!empty($answers['preferred_call_time'])) {
            $details[] = 'Horario preferido de llamada: '
                . $this->formatPreferredCallTime(
                    $answers['preferred_call_time']
                );
        }

        if (!empty($answers['message'])) {
            $details[] = 'Mensaje del interesado: '
                . $answers['message'];
        }

        return implode("\n", $details);
    }


    private function formatPreferredCallTime(?string $value): string
    {
        $options = [
            'morning' => 'Mañana (9:00 a. m. - 12:00 p. m.)',
            'afternoon' => 'Tarde (12:00 p. m. - 5:00 p. m.)',
            'evening' => 'Noche (5:00 p. m. - 7:00 p. m.)',
        ];

        return $options[$value] ?? ($value ?? '');
    }
}
