<?php

namespace App\Http\Middleware;

use App\Models\FinancialJournal;
use App\Services\AuditActivityLogger;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $user = $request->user();

        if ($user
            && $user->hasAnyRole(['admin', 'super-admin', 'accounting'])
            && ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            && $response->getStatusCode() < 400) {
            $subject = collect($request->route()?->parameters() ?? [])
                ->first(fn ($parameter) => $parameter instanceof Model);
            $context = ['method' => $request->method()];
            if ($subject instanceof FinancialJournal) {
                $context['journal_number'] = $subject->journal_number;
            }
            app(AuditActivityLogger::class)->record(
                $user,
                $request->route()?->getName() ?? $request->method().' '.$request->path(),
                $subject?->getMorphClass(),
                $subject?->getKey(),
                $context,
                $request,
            );
        }

        return $response;
    }
}
