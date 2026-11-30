<?php

namespace App\Http\Middleware;

use App\Models\AdminActivityLog;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = $request->user();

        if (
            $user
            && $user->hasAnyRole(['admin', 'super-admin'])
            && ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            && $response->getStatusCode() < 400
        ) {
            $subject = $request->route('user');
            $subjectUser = $subject instanceof User ? $subject : null;

            AdminActivityLog::query()->create([
                'actor_id' => $user->id,
                'subject_user_id' => $subjectUser?->id,
                'action' => $request->route()?->getName() ?? $request->method().' '.$request->path(),
                'subject_type' => $subjectUser ? User::class : null,
                'subject_id' => $subjectUser?->id,
                'context' => ['method' => $request->method()],
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
            ]);
        }

        return $response;
    }
}
