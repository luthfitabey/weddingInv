<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditActivityLogger
{
    public function record(
        ?User $actor,
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $context = [],
        ?Request $request = null,
    ): AdminActivityLog {
        $safeContext = [];
        foreach ($context as $key => $value) {
            if (preg_match('/password|secret|token|credential|account_number/i', (string) $key)) {
                continue;
            }
            if (is_scalar($value) || $value === null) {
                $safeContext[$key] = $value;
            }
        }

        return AdminActivityLog::query()->create([
            'actor_id' => $actor?->id,
            'subject_user_id' => $subjectType === User::class ? $subjectId : null,
            'action' => mb_substr($action, 0, 150),
            'subject_type' => $subjectType ? mb_substr($subjectType, 0, 100) : null,
            'subject_id' => $subjectId,
            'context' => $safeContext,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 1000) : null,
        ]);
    }
}
