<?php

namespace App\Http\Controllers\Api;

use App\Models\AcademicRecord;
use Illuminate\Http\JsonResponse;

class AdminAuditLogController extends AcademicRecordApiController
{
    public function index(): JsonResponse
    {
        $logs = $this->collection('audit_log')->orderByDesc('created_at')->limit(200)->get();
        $users = $this->collection('users')->whereIn('id_user', $logs->pluck('id_user')->unique()->all())->get()->keyBy('id_user');

        return response()->json([
            'logs' => $logs->map(function (AcademicRecord $log) use ($users) {
                return [
                    ...$log->toArray(),
                    'actor' => $users->get($log->id_user)?->username,
                ];
            })->values(),
        ]);
    }
}
