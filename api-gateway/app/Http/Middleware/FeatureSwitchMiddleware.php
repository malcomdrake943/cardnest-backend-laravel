<?php

namespace App\Http\Middleware;

use App\Services\FeatureSwitchService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FeatureSwitchMiddleware
{
    public function __construct(protected FeatureSwitchService $switches)
    {
    }

    /**
     * Short-circuit disabled API endpoints with an empty response before auth/proxy middleware runs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->switches->isRequestEnabled($request)) {
            $status = $this->switches->getDisabledStatusCode();

            $response = response('', $status);
            $response->headers->remove('Content-Type');
            $response->headers->set('Content-Length', '0');

            return $response;
        }

        return $next($request);
    }
}
