<?php

namespace App\Http\Middleware;

use App\Models\AcademicSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SetAcademicSession
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Schema::hasTable('academic_sessions')) {
            return $next($request);
        }

        $sessionId = $request->session()->get('academic_session_id');

        if (! $sessionId) {
            $current = AcademicSession::query()->current()->first();

            if ($current) {
                $request->session()->put('academic_session_id', $current->id);
                $sessionId = $current->id;
            }
        }

        if ($sessionId) {
            $academicSession = AcademicSession::query()->find($sessionId);
            app()->instance('currentAcademicSession', $academicSession);
            view()->share('currentAcademicSession', $academicSession);
        }

        view()->share(
            'academicSessions',
            AcademicSession::query()->orderByDesc('starts_on')->get(),
        );

        return $next($request);
    }
}
