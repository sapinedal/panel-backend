<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListSessionLogsRequest;
use App\Http\Requests\Admin\RecordSessionStateRequest;
use App\Http\Requests\Admin\UpdateSessionStatusRequest;
use App\Services\AuditSessionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class AuditSessionController extends Controller
{
    public function __construct(
        private readonly AuditSessionService $auditSessionService
    ) {}

    /**
     * GET /api/admin/sessions
     * Lista paginada de quién ingresó, cuándo y en qué estado se encuentra.
     */
    public function index(ListSessionLogsRequest $request): JsonResponse
    {
        try {
            $sessions = $this->auditSessionService->listSessions($request->validated());

            return response()->json([
                'success' => true,
                'data' => $sessions,
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error en AuditSessionController@index', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible consultar el listado de sesiones.',
            ], 500);
        }
    }

    /**
     * GET /api/admin/sessions/stats
     * Resumen de métricas y estados actuales para el panel de administración.
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = $this->auditSessionService->getDashboardStats();

            return response()->json([
                'success' => true,
                'data' => $stats,
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error en AuditSessionController@stats', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible obtener las estadísticas del panel.',
            ], 500);
        }
    }

    /**
     * POST /api/sessions/heartbeat
     * Registra o actualiza el estado/vista en que se encuentra una sesión.
     */
    public function storeOrUpdate(RecordSessionStateRequest $request): JsonResponse
    {
        try {
            $session = $this->auditSessionService->recordOrUpdateSession(
                $request->validated(),
                $request->ip(),
                $request->userAgent(),
                $request->user()?->id
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'session_uuid' => $session->session_uuid,
                    'current_step' => $session->current_step,
                    'status' => $session->status,
                    'last_activity_at' => $session->last_activity_at,
                ],
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error en AuditSessionController@storeOrUpdate', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible registrar el estado de la sesión.',
            ], 500);
        }
    }

    /**
     * PATCH /api/admin/sessions/{id}/status
     * Permite a un administrador actualizar el estado de una sesión.
     */
    public function updateStatus(int $id, UpdateSessionStatusRequest $request): JsonResponse
    {
        try {
            $session = $this->auditSessionService->updateSessionStatus($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Estado de sesión actualizado correctamente.',
                'data' => $session,
            ], 200);
        } catch (ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => 'La sesión solicitada no existe.',
            ], 404);
        } catch (Throwable $e) {
            Log::error('Error en AuditSessionController@updateStatus', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible actualizar el estado de la sesión.',
            ], 500);
        }
    }
}

