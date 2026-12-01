<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        // Obtener el usuario autenticado.
        $user = $request->user();

        // Verificar que tenga permisos para consultar la auditoría.
        if (!in_array($user->role, [
            'administrador',
            'administrador_avanzado',
        ])) {
            return response()->json([
                'message' => 'No tienes permisos para consultar los registros de auditoría.',
            ], 403);
        }

        // Validar los parámetros de búsqueda.
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:100'],
            'auditable_type' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // Construir la consulta de auditoría.
        $query = AuditLog::with([
            'user',
            'auditable',
        ]);

        // Filtrar por usuario que realizó la operación.
        if (!empty($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        // Filtrar por tipo de operación.
        if (!empty($validated['action'])) {
            $query->where('action', $validated['action']);
        }

        // Filtrar por tipo de elemento afectado.
        if (!empty($validated['auditable_type'])) {
            $query->where('auditable_type', $validated['auditable_type']);
        }

        // Filtrar desde la fecha inicial.
        if (!empty($validated['date_from'])) {
            $dateFrom = \Carbon\Carbon::parse(
                $validated['date_from'],
                'America/Bogota'
            )->startOfDay()->utc();

            $query->where('created_at', '>=', $dateFrom);
        }

        // Filtrar hasta la fecha final.
        if (!empty($validated['date_to'])) {
            $dateTo = \Carbon\Carbon::parse(
                $validated['date_to'],
                'America/Bogota'
            )->endOfDay()->utc();

            $query->where('created_at', '<=', $dateTo);
        }

        // Definir la cantidad de registros por página.
        $perPage = $validated['per_page'] ?? 15;

        // Ejecutar la consulta.
        $auditLogs = $query
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'message' => 'Registros de auditoría consultados correctamente.',
            'data' => $auditLogs,
        ], 200);
    }
}
