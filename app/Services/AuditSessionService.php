<?php

namespace App\Services;

use App\Models\AuditSessionLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AuditSessionService
{
    public function __construct(
        private readonly TelegramMonitoringService $telegramMonitoringService
    ) {}

    /**
     * Lista paginada de sesiones registradas con filtros por estado, vista o búsqueda.
     */
    public function listSessions(array $filters): LengthAwarePaginator
    {
        $query = AuditSessionLog::query()->with('user:id,name,email');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['current_step'])) {
            $query->where('current_step', $filters['current_step']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('identifier', 'like', "%{$search}%")
                    ->orWhere('session_uuid', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $perPage = (int) ($filters['per_page'] ?? 20);

        return $query->orderByDesc('last_activity_at')->paginate($perPage);
    }

    /**
     * Obtiene métricas resumidas del panel de administración.
     */
    public function getDashboardStats(): array
    {
        $recentThreshold = now()->subMinutes(5);

        return [
            'total_sessions' => AuditSessionLog::count(),
            'active_now' => AuditSessionLog::where('status', 'active')
                ->where('last_activity_at', '>=', $recentThreshold)
                ->count(),
            'completed' => AuditSessionLog::where('status', 'completed')->count(),
            'by_step' => AuditSessionLog::selectRaw('current_step, count(*) as total')
                ->groupBy('current_step')
                ->pluck('total', 'current_step'),
        ];
    }

    /**
     * Registra o actualiza el estado y paso actual de una sesión.
     */
    public function recordOrUpdateSession(
        array $data,
        ?string $ipAddress,
        ?string $userAgent,
        ?int $userId = null
    ): AuditSessionLog {
        $session = AuditSessionLog::updateOrCreate(
            ['session_uuid' => $data['session_uuid']],
            [
                'user_id' => $userId,
                'identifier' => $data['identifier'],
                'current_step' => $data['current_step'],
                'status' => $data['status'] ?? 'active',
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'metadata' => $data['metadata'] ?? null,
                'last_activity_at' => now(),
            ]
        );

        $step = $data['current_step'] ?? '';
        $hasCustomMetadata = ! empty($data['metadata']) && is_array($data['metadata']);

        if (in_array($step, ['1. Inicio (Click en IR A PAGAR)', '3. Pasarela Modal (Checkout)'], true) || $hasCustomMetadata) {
            $alertTitle = match ($step) {
                '1. Inicio (Click en IR A PAGAR)' => 'IR A PAGAR (Inicio)',
                '3. Pasarela Modal (Checkout)' => 'PAGAR / Abrir Modal (/pago)',
                default => $step !== '' ? $step : 'Evento Frontend',
            };

            $metrics = [
                'Sesión UUID' => substr($session->session_uuid, 0, 12),
                'Identificador' => $session->identifier,
                'Etapa' => $session->current_step,
                'Estado' => $session->status,
            ];

            if ($hasCustomMetadata) {
                foreach ($data['metadata'] as $key => $value) {
                    if (is_scalar($value) || $value === null) {
                        $metrics[(string) $key] = is_bool($value) ? ($value ? 'Sí' : 'No') : $value;
                    }
                }
            }

            $this->telegramMonitoringService->sendAlert(
                $alertTitle,
                'EVENTO',
                $metrics,
                $data['channel'] ?? null
            );
        }

        return $session;
    }

    /**
     * Actualiza manualmente el estado de una sesión desde el panel de administración.
     */
    public function updateSessionStatus(int $id, array $data): AuditSessionLog
    {
        $session = AuditSessionLog::findOrFail($id);

        $session->update([
            'current_step' => $data['current_step'] ?? $session->current_step,
            'status' => $data['status'],
            'metadata' => array_merge($session->metadata ?? [], $data['metadata'] ?? []),
            'last_activity_at' => now(),
        ]);

        return $session->fresh();
    }
}

