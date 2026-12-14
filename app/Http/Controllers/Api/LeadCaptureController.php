<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadCaptureRequest;
use App\Services\Leads\LeadCaptureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Throwable;

class LeadCaptureController extends Controller
{
    public function __construct(
        protected LeadCaptureService $leadCaptureService
    ) {}

    public function store(StoreLeadCaptureRequest $request): JsonResponse
    {
        try {
            $submission = $this->leadCaptureService->capture(
                $request->validated()
            );

            return response()->json([
                'success' => true,
                'message' => 'Solicitud registrada correctamente.',
                'data' => [
                    'submission_id' => $submission->id,
                    'lead_id' => $submission->lead_id,
                    'external_id' => $submission->external_id,
                    'sync_status' => $submission->sync_status,
                ],
            ], 201);

        } catch (ValidationException $exception) {

            return response()->json([
                'success' => false,
                'message' => 'Los datos proporcionados requieren revisión.',
                'errors' => $exception->errors(),
            ], 422);

        } catch (Throwable $exception) {

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible registrar la solicitud.',
            ], 500);
        }
    }
}
