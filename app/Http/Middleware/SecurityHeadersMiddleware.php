<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $frameOption = $request->is('materials/*/view', 'materials/*/raw', 'student/assignments/*/download') ? 'SAMEORIGIN' : 'DENY';

        if (method_exists($response, 'header')) {
            $response->header('X-Frame-Options', $frameOption);
            $response->header('X-XSS-Protection', '1; mode=block');
            $response->header('X-Content-Type-Options', 'nosniff');
            $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } elseif (isset($response->headers)) {
            $response->headers->set('X-Frame-Options', $frameOption);
        }

        return $response;
    }
}
