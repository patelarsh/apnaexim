<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Controllers;

use App\Modules\Billing\Services\UsageMeteringService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Versioned Public API v1 (/api/v1/*) authenticated via Bearer API credential.
 */
final readonly class ApiV1Controller
{
    public function __construct(
        private TenantContext $context,
        private UsageMeteringService $usage,
    ) {}

    public function openApi(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'ApnaExim Public API',
                'version' => '1.0.0',
            ],
            'paths' => [
                '/api/v1/partners' => ['get' => ['summary' => 'List approved business partners']],
                '/api/v1/orders' => ['get' => ['summary' => 'List export orders']],
                '/api/v1/shipments' => ['get' => ['summary' => 'List shipments']],
            ],
        ]);
    }

    public function partners(Request $request): JsonResponse
    {
        $cred = $this->authenticate($request, 'partners:read');
        if ($cred instanceof JsonResponse) {
            return $cred;
        }

        try {
            $rows = DB::table('business_partners')
                ->where('tenant_id', $cred->tenant_id)
                ->select(['id', 'company_name', 'country_code', 'status'])
                ->orderBy('company_name')
                ->paginate(25);

            return response()->json($rows);
        } finally {
            $this->context->clear();
        }
    }

    public function orders(Request $request): JsonResponse
    {
        $cred = $this->authenticate($request, 'orders:read');
        if ($cred instanceof JsonResponse) {
            return $cred;
        }

        try {
            $rows = DB::table('export_orders')
                ->where('tenant_id', $cred->tenant_id)
                ->select(['id', 'order_number', 'order_date', 'currency_code', 'total_amount', 'status'])
                ->orderByDesc('order_date')
                ->paginate(25);

            return response()->json($rows);
        } finally {
            $this->context->clear();
        }
    }

    private function authenticate(Request $request, string $requiredScope): object
    {
        $authHeader = (string) $request->header('Authorization', '');
        if (! str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error' => 'missing_bearer_token'], 401);
        }

        $rawToken = substr($authHeader, 7);
        $hash = hash('sha256', $rawToken);
        $cred = DB::table('api_credentials')
            ->where('secret_hash', $hash)
            ->whereNull('revoked_at')
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now('UTC'));
            })
            ->first();

        if ($cred === null) {
            return response()->json(['error' => 'invalid_or_revoked_token'], 401);
        }

        /** @var list<string> $scopes */
        $scopes = json_decode((string) $cred->scopes, true) ?? [];
        if (! in_array($requiredScope, $scopes, true) && ! in_array('*', $scopes, true)) {
            return response()->json(['error' => 'insufficient_scope'], 403);
        }

        $this->context->set((string) $cred->tenant_id);
        DB::table('api_credentials')->where('id', $cred->id)->update(['last_used_at' => now('UTC')]);
        $this->usage->recordUsage((string) $cred->tenant_id, 'api.requests', 1, enforceHardLimit: false);

        return $cred;
    }
}
