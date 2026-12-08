<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminAuditService
{
    public function record(
        User $admin,
        string $action,
        ?string $targetType,
        ?int $targetId,
        string $summary,
        ?array $before = null,
        ?array $after = null,
        ?Request $request = null
    ): AdminAuditLog {
        return AdminAuditLog::create([
            'admin_user_id' => $admin->id,
            'action' => Str::limit($action, 80, ''),
            'target_type' => $targetType ? Str::limit($targetType, 64, '') : null,
            'target_id' => $targetId,
            'summary' => Str::limit($summary, 255, ''),
            'before_json' => $before,
            'after_json' => $after,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent() ? Str::limit((string) $request->userAgent(), 255, '') : null,
        ]);
    }
}
