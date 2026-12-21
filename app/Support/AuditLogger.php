<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Append-only tamper-resistant audit logger with automatic sensitive-key redaction.
 */
final readonly class AuditLogger
{
    /** @var list<string> */
    private const REDACTED_KEYS = [
        'password',
        'password_hash',
        'password_confirmation',
        'current_password',
        'token',
        'access_token',
        'refresh_token',
        'totp_secret',
        'totp_secret_encrypted',
        'recovery_codes',
        'secret',
        'api_key',
        'webhook_secret',
        'authorization',
        'card_number',
        'cvv',
        'bank_credentials',
    ];

    public function __construct(private TenantContext $context) {}

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        string $action,
        string $resourceType,
        ?string $resourceId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $tenantId = null,
        ?string $actorUserId = null,
        ?string $requestId = null,
    ): string {
        $id = (string) Str::uuid7();
        $resolvedTenantId = $tenantId ?? $this->context->tenantIdOrNull();
        $resolvedActorId = $actorUserId ?? $this->context->actorUserId();

        DB::table('audit_logs')->insert([
            'id' => $id,
            'tenant_id' => $resolvedTenantId,
            'actor_user_id' => $resolvedActorId,
            'support_grant_id' => $this->context->supportGrantId(),
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'request_id' => $requestId ?? request()->headers->get('X-Request-Id'),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 255, ''),
            'before_redacted' => $before !== null ? json_encode($this->redact($before), JSON_THROW_ON_ERROR) : null,
            'after_redacted' => $after !== null ? json_encode($this->redact($after), JSON_THROW_ON_ERROR) : null,
            'occurred_at' => now('UTC'),
        ]);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function redact(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $value */
                $sanitized[$key] = $this->redact($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }
}
