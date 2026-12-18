<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class Audit
{
    /**
     * Record a security-relevant action. Never throws: auditing must not break the request.
     * Do not pass secrets or tokens in $meta.
     */
    public static function log(string $action, ?Model $subject = null, array $meta = [], ?int $workspaceId = null, ?int $userId = null): void
    {
        try {
            $request = request();

            AuditLog::create([
                'workspace_id' => $workspaceId ?? app(CurrentWorkspace::class)->id(),
                'user_id' => $userId ?? auth()->id(),
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'meta' => $meta ?: null,
                'ip_address' => $request?->ip(),
                'user_agent' => Str::limit((string) $request?->userAgent(), 490, ''),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
