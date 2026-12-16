<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    public static function record(
        string $action,
        Model|string $auditable,
        ?int $centreId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
    ): AuditLog {
        $user = Auth::user();
        $auditableType = $auditable instanceof Model ? $auditable::class : $auditable;
        $auditableId = $auditable instanceof Model ? $auditable->getKey() : null;

        return AuditLog::create([
            'user_id' => $user?->id,
            'role_key' => $user?->roleEnum()->value,
            'centre_id' => $centreId,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
