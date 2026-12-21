import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function ServicePartnerPortal({
  data,
}: {
  data: {
    shipments: Array<{ id: string; shipment_number: string; transport_mode: string; pol_code: string; pod_code: string; status: string; service_role: string }>;
    submissions: Array<{ id: string; submission_type: string; review_status: string; created_at: string }>;
  };
}) {
  const form = useForm({ submission_type: 'milestone_update', notes: '' });

  return (
    <AppShell title="Service partner portal" breadcrumbs={[{ label: 'Partner Portal' }]}>
      <Head title="Service Partner Portal" />
      <div className="space-y-5">
        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
          <h2 className="text-[14px] font-semibold mb-2">Assigned shipments ({data.shipments.length})</h2>
          <ul className="divide-y divide-[var(--color-border)] text-[12px]">
            {data.shipments.map((s) => (
              <li key={s.id} className="py-2 flex items-center justify-between">
                <span className="font-mono">{s.shipment_number}</span>
                <span>{s.pol_code} → {s.pod_code} ({s.transport_mode})</span>
                <StatusTag tone="neutral" label={s.status} />
              </li>
            ))}
          </ul>
        </section>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <h2 className="text-[14px] font-semibold">Submit freight quote or milestone update (internal verification required)</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post('/portal/partner/submit', { onSuccess: () => form.reset('notes') });
            }}
            className="flex flex-wrap gap-3 text-[13px]"
          >
            <select
              aria-label="Submission type"
              value={form.data.submission_type}
              onChange={(e) => form.setData('submission_type', e.target.value)}
              className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            >
              <option value="milestone_update">Milestone update</option>
              <option value="freight_quote">Freight quotation</option>
              <option value="service_invoice">Service invoice</option>
            </select>
            <input
              type="text"
              required
              placeholder="Shipment reference and details"
              value={form.data.notes}
              onChange={(e) => form.setData('notes', e.target.value)}
              className="flex-1 min-w-[220px] h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            />
            <Button type="submit" size="sm" disabled={form.processing}>Submit</Button>
          </form>
        </section>
      </div>
    </AppShell>
  );
}
