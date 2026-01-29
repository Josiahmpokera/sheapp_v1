<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new business (tenant) and its first admin user.
     * Rate limited: 3 attempts per 15 minutes per IP.
     */
    public function registerBusiness(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['nullable', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:20', 'unique:tenants,phone_number'],
            'email' => ['nullable', 'email', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'phone_number.unique' => 'A business with this phone number is already registered.',
            'admin_email.required' => 'Admin email is required.',
        ]);

        $emailExists = User::where('email', $validated['admin_email'])->exists();
        if ($emailExists) {
            throw ValidationException::withMessages([
                'admin_email' => ['This email is already registered.'],
            ]);
        }

        $tenant = null;
        $user = null;

        DB::transaction(function () use ($validated, &$tenant, &$user) {
            $tenant = Tenant::create([
                'business_name' => $validated['business_name'],
                'business_type' => $validated['business_type'] ?? null,
                'phone_number' => $validated['phone_number'],
                'email' => $validated['email'] ?? $validated['admin_email'],
                'subscription_tier' => 'FREE',
                'is_active' => true,
                'sync_status' => 'synced',
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'role' => 'admin',
                'is_active' => true,
                'status' => 'active',
            ]);
        });

        $token = auth('api')->login($user);

        return response()->json([
            'message' => 'Business and admin account created successfully.',
            'tenant' => [
                'id' => $tenant->id,
                'business_name' => $tenant->business_name,
                'business_type' => $tenant->business_type,
                'phone_number' => $tenant->phone_number,
                'email' => $tenant->email,
                'subscription_tier' => $tenant->subscription_tier,
            ],
            'user' => $this->userResponse($user),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) auth('api')->factory()->getTTL() * 60,
        ], 201);
    }

    /**
     * Login: get JWT for the given credentials.
     * Rate limited: 5 attempts per minute per IP.
     * Only active users with active tenant can login.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This account is inactive. Contact your administrator.'],
            ]);
        }

        if ($user->tenant_id && $user->tenant && ! $user->tenant->is_active) {
            throw ValidationException::withMessages([
                'email' => ['This business account is inactive.'],
            ]);
        }

        $user->update(['last_login_at' => now()]);

        $token = auth('api')->login($user);

        return response()->json([
            'message' => 'Login successful.',
            'user' => $this->userResponse(auth('api')->user()),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) auth('api')->factory()->getTTL() * 60,
        ]);
    }

    /**
     * Log the user out (invalidate the token).
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Refresh the current JWT.
     */
    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => (int) auth('api')->factory()->getTTL() * 60,
        ]);
    }

    /**
     * Get the authenticated user.
     */
    public function me(): JsonResponse
    {
        $user = auth('api')->user();
        $user?->load('tenant');

        return response()->json($this->userResponse($user));
    }

    /**
     * Safe user payload (no password, pin_code, etc.).
     */
    protected function userResponse(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $data = [
            'id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'store_id' => $user->store_id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'phone_number' => $user->phone_number,
            'full_name' => $user->full_name,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'status' => $user->status,
        ];

        if ($user->relationLoaded('tenant') || $user->tenant_id) {
            $data['tenant'] = $user->tenant ? [
                'id' => $user->tenant->id,
                'business_name' => $user->tenant->business_name,
                'subscription_tier' => $user->tenant->subscription_tier,
            ] : null;
        }

        return $data;
    }
}
