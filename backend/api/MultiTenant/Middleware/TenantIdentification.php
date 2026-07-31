<?php

namespace App\Api\MultiTenant\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

class TenantIdentification {
    public function handle(Request $request, Closure $next) {
        // Extract tenant ID from subdomain, header, or JWT claim
        $tenantId = $this->extractTenantId($request);

        if (!$tenantId) {
            // No tenant specified, use default/shared tenant
            $tenant = Tenant::where('is_default', true)->first();
            if (!$tenant) {
                return new Response(['error' => 'No tenant configured'], 500);
            }
        } else {
            // Try cache first for performance
            $tenant = Cache::remember("tenant_{$tenantId}", 3600, function () use ($tenantId) {
                return Tenant::where('id', $tenantId)->first();
            });

            if (!$tenant || !$tenant->is_active) {
                return new Response(['error' => 'Invalid or inactive tenant'], 404);
            }
        }

        // Attach tenant to request for downstream processing
        $request->tenant = $tenant;
        $request->setUrlPath("/{$tenant->handle}/" . ltrim($request->path(), '/'));

        return $next($request);
    }

    private function extractTenantId($request): ?string {
        // Method 1: Subdomain (e.g., agency.voyageai.com → "agency")
        $host = $request->server('HTTP_HOST');
        if ($host && preg_match('/^(\w+)\.(voyageapi\.com|staging\.voyageai\.com)$/', $host, $matches)) {
            return $matches[1];
        }

        // Method 2: Header-based (for API calls)
        $tenantHeader = $request->header('x-tenant-id');
        if ($tenantHeader && preg_match('/^[a-z0-9_-]+$/i', $tenantHeader)) {
            return $tenantHeader;
        }

        // Method 3: JWT claim (for authenticated users with tenant info)
        $authHeader = $request->header('Authorization');
        if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
            $token = substr($authHeader, 7);
            $payload = $this->decodeJwtToken($token);
            if ($payload && isset($payload['tenant_id'])) {
                return $payload['tenant_id'];
            }
        }

        // Method 4: Query parameter (for testing/debugging)
        if ($request->has('tenant')) {
            $tenantId = $request->input('tenant');
            if (strlen($tenantId) <= 50) {
                return $tenantId;
            }
        }

        return null;
    }

    private function decodeJwtToken(string $token): ?array {
        // Simple JWT decoding (would use a library in production)
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return null;
            }
            $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
            return is_array($payload) ? $payload : null;
        } catch (\Exception $e) {
            return null;
        }
    }
}