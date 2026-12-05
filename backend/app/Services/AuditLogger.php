<?php

namespace App\Services;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    public function record(
        Request $request,
        string $action,
        string $entity,
        string|int $entityId,
        array $before,
        array $after,
    ): void {
        $actor = $request->attributes->get('academic_user') ?? Auth::user();
        abort_unless($actor instanceof User, 401, 'Aktor audit tidak tersedia.');

        $this->collection()->create([
            'id_audit' => (string) Str::uuid(),
            'id_user' => $actor->id_user,
            'role' => $actor->role,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => (string) $entityId,
            'before' => $before,
            'after' => $after,
            'created_at' => now()->toDateTimeString(),
        ]);
    }

    private function collection(): AcademicRecord
    {
        return (new AcademicRecord)->setTable('audit_log');
    }
}
