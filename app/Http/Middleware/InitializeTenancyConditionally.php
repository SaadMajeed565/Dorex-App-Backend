<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomainOrSubdomain;

class InitializeTenancyConditionally
{
    /**
     * Handle an incoming request.
     * Only initialize tenancy if the domain is NOT a central domain.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $hostWithPort = $host . ($request->getPort() ? ':' . $request->getPort() : '');
        $centralDomains = config('tenancy.central_domains', []);

        // If this is a central domain (with or without port), skip tenancy initialization
        // This ensures central routes (api.php) are used instead of tenant routes
        if (in_array($host, $centralDomains, true) || in_array($hostWithPort, $centralDomains, true)) {
            // Make sure tenant is not set for central domains
            if (tenant()) {
                tenancy()->end();
            }
            return $next($request);
        }

        // Otherwise, initialize tenancy
        return app(InitializeTenancyByDomainOrSubdomain::class)->handle($request, $next);
    }
}

