<?php

namespace\App\Api\Controllers\MultiTenant;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Tenant;
use Illuminate\Support\Facades\Validator;

class TenantController {
    public function index(Request $request) {
        // Admin-only: list all tenants
        if (!$request->user()->hasRole('admin')) {
            return new Response(['error' => 'Unauthorized'], 403);
        }

        $tenants = Tenant::paginate(25);
        return new Response($tenants, 200);
    }

    public function show(Request $request, $id) {
        $tenant = Tenant::findOrFail($id);
        return new Response($tenant, 200);
    }

    public function store(Request $request) {
        // Create new tenant (for travel agency partner signup)
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'handle' => 'required|unique:tenants,handle|string|max:30|regex:/^[a-z0-9_-]+$/i',
            'domain' => 'required|url|max:200|unique:tenants,domain',
            'plan_type' => 'in:basic,premium,enterprise',
            'contact_email' => 'required|email',
            'payment_method' => 'required|in:stripe,paypal',
        ]);

        if ($validator->fails()) {
            return new Response(['errors' => $validator->errors()], 422);
        }

        $tenant = Tenant::create([
            'name' => $request->name,
            'handle' => $request->handle,
            'domain' => $request->domain,
            'plan_type' => $request->plan_type,
            'contact_email' => $request->contact_email,
            'payment_method' => $request->payment_method,
            'status' => 'pending', // Requires admin approval
            'api_key' => $this->generateApiKey(),
        ]);

        // Provision resources for new tenant (tenant-specific DB subtenant, storage bucket, etc.)
        dispatch(new ProvisionTenantJob($tenant));

        return new Response(['message' => 'Tenant created', 'tenant_id' => $tenant->id], 201);
    }

    public function update(Request $request, $id) {
        $tenant = Tenant::findOrFail($id);

        if ($request->user()->id !== $tenant->owner_id && !$request->user()->hasRole('admin')) {
            return new Response(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:100',
            'plan_type' => 'sometimes|required|in:basic,premium,enterprise',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return new Response(['errors' => $validator->errors()], 422);
        }

        $tenant->update($validator->validated());

        return new Response($tenant, 200);
    }

    public function usage(Request $request, $id) {
        $tenant = Tenant::findOrFail($ID);

        if (!$request->user()->can_access($tenant)) {
            return new Response(['error' => 'Unauthorized'], 403);
        }

        $usage = [
            'trips_created' => Trip::where('tenant_id', $tenant->id)->count(),
            'expenses_recorded' => Expense::where('tenant_id', $tenant->id)->count(),
                        'ai_requests_used' => AiRequest::where('tenant_id', $tenant->id)->where('created_at', '>=', now()->subMonth(1))->count(),
            'storage_used_mb' => $this->calculateStorageUsage($tenant),
            'monthly_limit' => $this->getMonthlyLimit($tenant->plan_type),
            'percentage_used' => min(100, ($usage['ai_requests_used'] / $monthly_limit) * 100),
        ];

        return new Response($usage, 200);
    }

    private function generateApiKey(): string {
        return 'AK-' . strtoupper(substr(hash('sha256', uniqid(mt_rand(), true)), 0, 16)) . '-' . substr(md5(uniqid()), 0, 8);
    }

    private function calculateStorageUsage(Tenant $tenant): int {
        // Calculate all tenant-specific storage usage
        return Storage::where('tenant_id', $tenant->id)->sum('size');
    }

    private function getMonthlyLimit(string $planType): int {
        $limits = [
            'basic' => 100,
            'premium' => 500,
            'enterprise' => 2000,
        ];
        return $limits[$planType] ?? 100;
    }
}