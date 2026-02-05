<?php

namespace App\Http\Middleware;

use App\Models\UserTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * TenantContextMiddleware
 * 
 * This middleware ensures all API requests are scoped to the correct tenant.
 * It validates that the authenticated user has access to the current tenant context.
 * 
 * Flow:
 * 1. Extracts tenant_id from:
 *    - Request header (X-Tenant-ID)
 *    - User's current tenant_id
 * 2. Validates user has active membership in that tenant
 * 3. Sets tenant context for the request
 * 4. Updates last_accessed_at on membership
 */
class TenantContextMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Get tenant_id from header or user's current tenant
        $tenantId = $request->header('X-Tenant-ID') ?? $user->tenant_id;
        
        if (!$tenantId) {
            return response()->json([
                'message' => 'No tenant context. Please select a business or include X-Tenant-ID header.',
                'code' => 'NO_TENANT_CONTEXT',
            ], 400);
        }

        // Validate user has access to this tenant
        $membership = UserTenant::where('user_id', $user->id)
            ->where('tenant_id', $tenantId)
            ->first();

        // If no membership found, check legacy tenant_id
        if (!$membership) {
            if ($user->tenant_id !== $tenantId) {
                return response()->json([
                    'message' => 'You do not have access to this business.',
                    'code' => 'ACCESS_DENIED',
                ], 403);
            }
            // User has legacy tenant_id access - allow but no membership features
        } else {
            // Check membership status
            if (!$membership->is_active) {
                return response()->json([
                    'message' => 'Your access to this business has been deactivated.',
                    'code' => 'MEMBERSHIP_INACTIVE',
                ], 403);
            }

            if ($membership->status === UserTenant::STATUS_SUSPENDED) {
                return response()->json([
                    'message' => 'Your access to this business has been suspended.',
                    'code' => 'MEMBERSHIP_SUSPENDED',
                ], 403);
            }

            if ($membership->status === UserTenant::STATUS_BLOCKED) {
                return response()->json([
                    'message' => 'Your access to this business has been blocked.',
                    'code' => 'MEMBERSHIP_BLOCKED',
                ], 403);
            }

            // Update last accessed timestamp (non-blocking)
            $membership->update(['last_accessed_at' => now()]);
        }

        // Set tenant context on the request for easy access
        $request->merge(['tenant_context' => [
            'tenant_id' => $tenantId,
            'membership' => $membership,
            'role' => $membership?->role ?? $user->role,
            'is_owner' => $membership?->is_owner ?? false,
        ]]);

        // Update user's current tenant if different
        if ($user->tenant_id !== $tenantId) {
            $user->tenant_id = $tenantId;
            $user->saveQuietly();
        }

        return $next($request);
    }
}
