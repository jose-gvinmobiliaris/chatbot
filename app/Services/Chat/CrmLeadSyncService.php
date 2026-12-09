<?php

namespace App\Services\Chat;

use App\Jobs\SyncCrmLeadJob;
use App\Models\Conversation;
use App\Models\CrmLeadSync;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class CrmLeadSyncService
{
    /**
     * Crear o recuperar una sincronización por cada proyecto
     * asociado a la conversación.
     *
     * Si no hay proyectos, crear una única sincronización
     * para una solicitud directa de asesoría.
     */
    public function syncConversationProjects(Conversation $conversation): int
    {
        $conversation->load('lead');

        $lead = $conversation->lead;

        // DBHub exige un nombre y al menos teléfono o correo.
        if (
            !$lead ||
            empty(trim((string) $lead->name)) ||
            (
                empty(trim((string) $lead->email)) &&
                empty(trim((string) $lead->phone))
            )
        ) {
            return 0;
        }

        $projectIds = DB::table('conversation_project')
            ->where('conversation_id', $conversation->id)
            ->pluck('wordpress_project_id');

        // Si no hay proyectos, registrar una solicitud directa
        // de contacto con un asesor.
        if ($projectIds->isEmpty()) {
            $sync = CrmLeadSync::firstOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'wordpress_project_id' => null,
                ],
                [
                    'external_id' => 'gv-chat-' . Str::uuid(),
                    'status' => 'pending',
                ]
            );

            if ($sync->status === 'synced') {
                return 0;
            }

            SyncCrmLeadJob::dispatch($sync->id)->afterCommit();

            return 1;
        }

        // Mantener el comportamiento actual para proyectos.
        $dispatched = 0;

        foreach ($projectIds as $projectId) {
            $sync = CrmLeadSync::firstOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'wordpress_project_id' => (int) $projectId,
                ],
                [
                    'external_id' => 'gv-chat-' . Str::uuid(),
                    'status' => 'pending',
                ]
            );

            // No volver a enviar oportunidades ya sincronizadas.
            if ($sync->status === 'synced') {
                continue;
            }

            SyncCrmLeadJob::dispatch($sync->id)->afterCommit();

            $dispatched++;
        }

        return $dispatched;
    }
}