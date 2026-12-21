import { Head, router, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function IntegrationsIndex({
  mappings = [],
  exports = [],
  credentials = [],
  webhooks = [],
  invoices = [],
}: {
  mappings?: Array<{ id: string; provider: string; apnaexim_account_key: string; external_ledger_name: string }>;
  exports?: Array<{ id: string; provider: string; source_type: string; status: string; created_at: string }>;
  credentials?: Array<{ id: string; name: string; key_prefix: string; revoked_at: string | null }>;
  webhooks?: Array<{ id: string; url: string; is_active: boolean }>;
  invoices?: Array<{ id: string; invoice_number: string; currency_code: string; total_amount: string }>;
}) {
  const mapForm = useForm({ provider: 'tally', apnaexim_account_key: 'sales_export', external_ledger_name: 'Export Sales Ledger' });
  const keyForm = useForm({ name: 'ERP Connector', scopes: ['partners:read', 'orders:read'] });
  const hookForm = useForm({ url: 'https://example.com/webhooks/apnaexim', events: ['order.confirmed', 'invoice.finalized'] });

  return (
    <AppShell title="Integrations, API & Webhooks" breadcrumbs={[{ label: 'Integrations' }]}>
      <Head title="Integrations & API" />
      <div className="space-y-5">
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 text-[13px]">
          {[
            { name: 'Tally XML Export', state: 'Ready (local XML)' },
            { name: 'Zoho Books OAuth', state: 'Disabled (awaiting credentials)' },
            { name: 'DGFT / ICEGATE / GST GSP', state: 'Disabled (awaiting API access)' },
            { name: 'Carrier Tracking / Live FX', state: 'Disabled (awaiting credentials)' },
          ].map((item) => (
            <div key={item.name} className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-3 space-y-1">
              <div className="font-semibold">{item.name}</div>
              <StatusTag tone={item.state.startsWith('Ready') ? 'success' : 'neutral'} label={item.state} />
            </div>
          ))}
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Tally &amp; accounting ledger mapping</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                mapForm.post('/integrations/mappings');
              }}
              className="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[13px]"
            >
              <select
                aria-label="Provider"
                value={mapForm.data.provider}
                onChange={(e) => mapForm.setData('provider', e.target.value)}
                className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="tally">Tally</option>
                <option value="zoho_books">Zoho Books</option>
                <option value="generic">Generic</option>
              </select>
              <input
                type="text"
                aria-label="ApnaExim account key"
                value={mapForm.data.apnaexim_account_key}
                onChange={(e) => mapForm.setData('apnaexim_account_key', e.target.value)}
                className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] font-mono"
              />
              <input
                type="text"
                aria-label="External ledger name"
                value={mapForm.data.external_ledger_name}
                onChange={(e) => mapForm.setData('external_ledger_name', e.target.value)}
                className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <div className="sm:col-span-3 flex items-center gap-2">
                <Button type="submit" size="sm">Save mapping</Button>
                {invoices[0] && (
                  <a
                    href={`/integrations/tally/export?invoice_id=${invoices[0].id}`}
                    className="text-[12px] text-[var(--color-accent)] hover:underline"
                  >
                    Export latest invoice ({invoices[0].invoice_number}) to Tally XML
                  </a>
                )}
              </div>
            </form>
            <div className="text-[12px] text-[var(--color-text-muted)]">
              Mappings: {mappings.length} | Exports logged: {exports.length}
            </div>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Public API v1 credentials &amp; outbound webhooks</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                keyForm.post('/integrations/api-keys');
              }}
              className="flex gap-2 text-[13px]"
            >
              <input
                type="text"
                aria-label="API credential name"
                required
                value={keyForm.data.name}
                onChange={(e) => keyForm.setData('name', e.target.value)}
                className="flex-1 h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <Button type="submit" size="sm" variant="secondary">Issue API key</Button>
            </form>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                hookForm.post('/integrations/webhooks');
              }}
              className="flex gap-2 text-[13px]"
            >
              <input
                type="url"
                aria-label="Webhook endpoint URL"
                required
                value={hookForm.data.url}
                onChange={(e) => hookForm.setData('url', e.target.value)}
                className="flex-1 h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <Button type="submit" size="sm" variant="secondary">Add webhook</Button>
            </form>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {credentials.map((c) => (
                <li key={c.id} className="py-1.5 flex items-center justify-between">
                  <span className="font-mono">{c.name} ({c.key_prefix}…)</span>
                  {c.revoked_at ? (
                    <StatusTag tone="error" label="Revoked" />
                  ) : (
                    <Button size="sm" variant="secondary" onClick={() => router.delete(`/integrations/api-keys/${c.id}`)}>Revoke</Button>
                  )}
                </li>
              ))}
              {webhooks.map((w) => (
                <li key={w.id} className="py-1.5 flex items-center justify-between">
                  <span className="truncate max-w-[260px] font-mono">{w.url}</span>
                  <StatusTag tone={w.is_active ? 'success' : 'neutral'} label={w.is_active ? 'Active' : 'Inactive'} />
                </li>
              ))}
            </ul>
          </section>
        </div>
      </div>
    </AppShell>
  );
}
