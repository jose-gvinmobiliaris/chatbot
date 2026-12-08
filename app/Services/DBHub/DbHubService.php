<?php

namespace App\Services\DBHub;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DbHubService
{
    /**
     * Registrar una oportunidad en DBHub.
     *
     * Endpoint:
     * POST /api/v1/leads-referencia
     */
    public function createLeadReference(array $payload): array
    {
        $baseUrl = rtrim(
            (string) config('services.dbhub.url'),
            '/'
        );

        $apiKey = config('services.dbhub.key');

        if ($baseUrl === '' || empty($apiKey)) {
            throw new RuntimeException(
                'La configuración de conexión con DBHub está incompleta.'
            );
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.dbhub.timeout', 15))
            ->post(
                $baseUrl . '/api/v1/leads-referencia',
                $payload
            );

        $this->validateResponse($response);

        return $response->json() ?? [];
    }

    /**
     * Validar la respuesta HTTP de DBHub.
     */
    private function validateResponse(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $body = $response->json();

        $message = is_array($body)
            ? ($body['message'] ?? $body['error'] ?? null)
            : null;

        throw new RuntimeException(
            'Error de DBHub (HTTP ' . $response->status() . '): '
            . ($message ?: $response->body())
        );
    }
}
