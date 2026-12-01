<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAcademicAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->attributes->get('academic_user')?->role === 'admin',
            403,
            'Halaman ini hanya tersedia untuk administrator.',
        );

        return $next($request);
    }
}
