<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * This middleware prevents central routes from matching on tenant domains
 * Central routes should only work on central domains (localhost, 127.0.0.1, etc.)
 */
class PreventAccessFromTenantDomains
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $hostWithPort = $host . ($request->getPort() ? ':' . $request->getPort() : '');
        $centralDomains = config('tenancy.central_domains', []);

        // If this is NOT a central domain, it's a tenant domain
        // Central routes should NOT work on tenant domains
        if (!in_array($host, $centralDomains, true) && !in_array($hostWithPort, $centralDomains, true)) {
            abort(404, 'Central routes are not available on tenant domains. Use tenant routes instead.');
        }

        return $next($request);
    }
}

