<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

use App\Support\AuditLogger;
use DomainException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Centralized Integration Hub: Tally XML, Zoho Books contract, Generic CSV/JSON,
 * Public API credentials, Outbound Webhooks (SSRF-protected), FX/Tracking/Gov adapters.
 */
final readonly class IntegrationHubService
{
    public function __construct(
        private AuditLogger $audit,
    ) {}

    /**
     * Validate webhook URL against SSRF & private/loopback/metadata IP ranges.
     */
    public function assertSafeWebhookUrl(string $url): void
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array(strtolower((string) ($parts['scheme'] ?? '')), ['https', 'http'], true)) {
            throw new DomainException('Webhook URL must use http or https.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0', '169.254.169.254'], true)) {
            throw new DomainException('Webhook destination cannot target loopback or metadata hosts.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new DomainException("Webhook destination resolves to restricted private/reserved IP ({$ip}).");
            }
        }
    }

    /**
     * Generate Tally-compatible XML export for a commercial invoice with duplicate export guard.
     */
    public function exportInvoiceToTallyXml(string $tenantId, string $invoiceId, string $userId): string
    {
        $invoice = DB::table('commercial_invoices')
            ->where('tenant_id', $tenantId)
            ->where('id', $invoiceId)
            ->first();

        if ($invoice === null) {
            throw new DomainException('Commercial invoice not found.');
        }

        $salesLedger = DB::table('accounting_mappings')
            ->where('tenant_id', $tenantId)
            ->where('provider', 'tally')
            ->where('apnaexim_account_key', 'sales_export')
            ->value('external_ledger_name') ?? 'Export Sales';

        $partyLedger = DB::table('business_partners')
            ->where('tenant_id', $tenantId)
            ->where('id', $invoice->partner_id)
            ->value('company_name') ?? 'Export Buyer';

        $escape = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<ENVELOPE>\n"
            ."  <HEADER><TALLYREQUEST>Import Data</TALLYREQUEST></HEADER>\n"
            ."  <BODY><IMPORTDATA><REQUESTDESC><REPORTNAME>Vouchers</REPORTNAME></REQUESTDESC><REQUESTDATA>\n"
            ."    <TALLYMESSAGE xmlns:UDF=\"TallyUDF\">\n"
            ."      <VOUCHER VCHTYPE=\"Sales\" ACTION=\"Create\">\n"
            ."        <DATE>{$escape(str_replace('-', '', (string) $invoice->invoice_date))}</DATE>\n"
            ."        <VOUCHERNUMBER>{$escape((string) $invoice->invoice_number)}</VOUCHERNUMBER>\n"
            ."        <PARTYLEDGERNAME>{$escape((string) $partyLedger)}</PARTYLEDGERNAME>\n"
            ."        <ALLLEDGERENTRIES.LIST>\n"
            ."          <LEDGERNAME>{$escape((string) $partyLedger)}</LEDGERNAME>\n"
            ."          <ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE>\n"
            ."          <AMOUNT>-{$escape((string) $invoice->total_amount)}</AMOUNT>\n"
            ."        </ALLLEDGERENTRIES.LIST>\n"
            ."        <ALLLEDGERENTRIES.LIST>\n"
            ."          <LEDGERNAME>{$escape((string) $salesLedger)}</LEDGERNAME>\n"
            ."          <ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE>\n"
            ."          <AMOUNT>{$escape((string) $invoice->total_amount)}</AMOUNT>\n"
            ."        </ALLLEDGERENTRIES.LIST>\n"
            ."      </VOUCHER>\n"
            ."    </TALLYMESSAGE>\n"
            ."  </REQUESTDATA></IMPORTDATA></BODY>\n"
            ."</ENVELOPE>\n";

        $alreadyExported = DB::table('accounting_exports')
            ->where('tenant_id', $tenantId)
            ->where('provider', 'tally_xml')
            ->where('source_type', 'commercial_invoice')
            ->where('source_id', $invoiceId)
            ->exists();

        if ($alreadyExported) {
            throw new DomainException('Duplicate export prevented: invoice already exported to Tally XML.');
        }

        $exportId = (string) Str::uuid7();
        DB::table('accounting_exports')->insert([
            'id' => $exportId,
            'tenant_id' => $tenantId,
            'provider' => 'tally_xml',
            'source_type' => 'commercial_invoice',
            'source_id' => $invoiceId,
            'idempotency_key' => "tally:{$tenantId}:{$invoiceId}",
            'status' => 'exported',
            'payload_hash' => hash('sha256', $xml),
            'exported_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('integration.tally.exported', 'accounting_export', $exportId, tenantId: $tenantId, actorUserId: $userId);

        return $xml;
    }

    /**
     * Issue a scoped API credential; raw secret is returned once and stored only as SHA-256 hash.
     *
     * @param  list<string>  $scopes
     * @return array{id: string, key_prefix: string, raw_token: string}
     */
    public function issueApiCredential(string $tenantId, string $name, array $scopes, string $userId): array
    {
        $rawToken = 'axm_'.Str::random(40);
        $prefix = substr($rawToken, 0, 12);
        $id = (string) Str::uuid7();

        DB::table('api_credentials')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'name' => $name,
            'key_prefix' => $prefix,
            'secret_hash' => hash('sha256', $rawToken),
            'scopes' => json_encode($scopes, JSON_THROW_ON_ERROR),
            'rate_limit_per_min' => 60,
            'expires_at' => now('UTC')->addYear(),
            'created_by' => $userId,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('api.credential.issued', 'api_credential', $id, tenantId: $tenantId, actorUserId: $userId);

        return ['id' => $id, 'key_prefix' => $prefix, 'raw_token' => $rawToken];
    }

    /**
     * @param  list<string>  $events
     */
    public function registerWebhookEndpoint(string $tenantId, string $url, array $events, string $userId): string
    {
        $this->assertSafeWebhookUrl($url);

        $id = (string) Str::uuid7();
        $secret = Str::random(32);

        DB::table('webhook_endpoints')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'url' => $url,
            'signing_secret_encrypted' => Crypt::encryptString($secret),
            'events' => json_encode($events, JSON_THROW_ON_ERROR),
            'is_active' => true,
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        $this->audit->record('webhook.endpoint.created', 'webhook_endpoint', $id, tenantId: $tenantId, actorUserId: $userId);

        return $id;
    }

    public function signWebhookPayload(string $rawPayload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', "{$timestamp}.{$rawPayload}", $secret);
    }
}
