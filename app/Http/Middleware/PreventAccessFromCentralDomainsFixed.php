<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Fixed version of PreventAccessFromCentralDomains that handles ports correctly
 * This middleware prevents tenant routes from matching on central domains
 */
class PreventAccessFromCentralDomainsFixed
{
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $hostWithPort = $host . ($request->getPort() ? ':' . $request->getPort() : '');
        $centralDomains = config('tenancy.central_domains', []);

        // Check both host and host:port
        // CRITICAL: If on central domain, this route should NOT have matched
        // This middleware should only run if tenant route matched, which shouldn't happen on central domains
        // If we're here on a central domain, it means tenant route matched first (wrong!)
        // We abort to prevent execution, but the real fix is route registration order
        if (in_array($host, $centralDomains, true) || in_array($hostWithPort, $centralDomains, true)) {
            abort(404, 'Tenant routes are not available on central domains. Central routes should match first.');
        }

        return $next($request);
    }
}

