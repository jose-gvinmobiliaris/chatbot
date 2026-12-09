<?php

namespace App\Jobs;

use App\Models\CrmLeadSync;
use App\Services\DBHub\DbHubService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;
use RuntimeException;

class SyncCrmLeadJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public array $backoff = [30, 120, 300, 600];

    public function __construct(
        public int $syncId
    ) {}

    public function handle(DbHubService $dbHub): void
    {
        $sync = CrmLeadSync::with([
            'conversation.lead',
        ])->findOrFail($this->syncId);

        if ($sync->status === 'synced') {
            return;
        }

        $sync->increment('attempts');

        $sync->update([
            'status' => 'syncing',
            'last_error' => null,
        ]);

        try {
            $conversation = $sync->conversation;
            $lead = $conversation?->lead;

            if (!$lead) {
                throw new RuntimeException(
                    'La conversación no tiene un lead asociado.'
                );
            }

            $fullName = trim((string) $lead->name);
            $email = strtolower(trim((string) $lead->email));
            $phone = trim((string) $lead->phone);

            if ($fullName === '') {
                throw new RuntimeException(
                    'El lead no tiene un nombre registrado.'
                );
            }

            if ($email === '' && $phone === '') {
                throw new RuntimeException(
                    'El lead no tiene correo ni teléfono.'
                );
            }

            $flowData = $conversation->flow_data ?? [];

            $payload = [
                'schema_version' => '1.1',
                'external_id' => $sync->external_id,

                'source' => [
                    'channel' => 'website',
                ],

                'contact' => [
                    'full_name' => $fullName,
                ],
            ];

            if ($email !== '') {
                $payload['contact']['email'] = $email;
            }

            if ($phone !== '') {
                $payload['contact']['phone'] = $phone;
            }

            // Añadir únicamente los datos de interés que
            // realmente fueron capturados por el chatbot.
            $interest = [];

            if (!empty($flowData['property_type'])) {
                $interest['property_type'] =
                    $flowData['property_type'];
            }

            if (!empty($flowData['district'])) {
                $interest['district_raw'] =
                    $flowData['district'];
            }

            // Identificar solicitudes directas de asesoría
            // cuando no existe un proyecto seleccionado.
            if ($sync->wordpress_project_id === null) {
                $interest['message'] =
                    'Solicitud de contacto directo con un asesor. '
                    . 'El interesado no seleccionó un proyecto específico '
                    . 'durante la conversación.';
            }

            if (!empty($interest)) {
                $payload['interest'] = $interest;
            }

            $response = $dbHub->createLeadReference($payload);

            if (
                !isset($response['id']) ||
                !is_numeric($response['id'])
            ) {
                throw new RuntimeException(
                    'DBHub respondió sin un ID de lead válido.'
                );
            }

            $sync->update([
                'dbhub_lead_id' => (int) $response['id'],
                'status' => 'synced',
                'synced_at' => now(),
                'last_error' => null,
            ]);
        } catch (Throwable $exception) {
            $sync->update([
                'status' => 'pending',
                'last_error' => mb_substr(
                    $exception->getMessage(),
                    0,
                    60000
                ),
            ]);

            // Permite que Laravel aplique los reintentos configurados.
            throw $exception;
        }
    }

    /**
     * Se ejecuta cuando Laravel agota los reintentos.
     */
    public function failed(Throwable $exception): void
    {
        CrmLeadSync::whereKey($this->syncId)->update([
            'status' => 'failed',
            'last_error' => mb_substr(
                $exception->getMessage(),
                0,
                60000
            ),
        ]);
    }
}
