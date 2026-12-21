import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function BuyerPortal({
  data,
}: {
  data: {
    quotations: Array<{ id: string; quotation_number: string; quotation_date: string; currency_code: string; total_amount: string; status: string }>;
    orders: Array<{ id: string; order_number: string; order_date: string; currency_code: string; total_amount: string; status: string }>;
    invoices: Array<{ id: string; invoice_number: string; invoice_date: string; currency_code: string; total_amount: string; status: string }>;
    submissions: Array<{ id: string; submission_type: string; review_status: string; created_at: string }>;
  };
}) {
  const form = useForm({ submission_type: 'quotation_decision', notes: '' });

  return (
    <AppShell title="Buyer portal" breadcrumbs={[{ label: 'Buyer Portal' }]}>
      <Head title="Buyer Portal" />
      <div className="space-y-5">
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
            <h2 className="text-[14px] font-semibold mb-2">Quotations ({data.quotations.length})</h2>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {data.quotations.map((q) => (
                <li key={q.id} className="py-2 flex items-center justify-between">
                  <span className="font-mono">{q.quotation_number}</span>
                  <span>{q.currency_code} {q.total_amount}</span>
                  <StatusTag tone="neutral" label={q.status} />
                </li>
              ))}
            </ul>
          </section>
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
            <h2 className="text-[14px] font-semibold mb-2">Export orders ({data.orders.length})</h2>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {data.orders.map((o) => (
                <li key={o.id} className="py-2 flex items-center justify-between">
                  <span className="font-mono">{o.order_number}</span>
                  <span>{o.currency_code} {o.total_amount}</span>
                  <StatusTag tone="neutral" label={o.status} />
                </li>
              ))}
            </ul>
          </section>
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
            <h2 className="text-[14px] font-semibold mb-2">Commercial invoices ({data.invoices.length})</h2>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {data.invoices.map((i) => (
                <li key={i.id} className="py-2 flex items-center justify-between">
                  <span className="font-mono">{i.invoice_number}</span>
                  <span>{i.currency_code} {i.total_amount}</span>
                  <StatusTag tone="neutral" label={i.status} />
                </li>
              ))}
            </ul>
          </section>
        </div>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <h2 className="text-[14px] font-semibold">Submit quotation decision or inquiry</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post('/portal/buyer/submit', { onSuccess: () => form.reset('notes') });
            }}
            className="flex flex-wrap gap-3 text-[13px]"
          >
            <select
              aria-label="Submission type"
              value={form.data.submission_type}
              onChange={(e) => form.setData('submission_type', e.target.value)}
              className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            >
              <option value="quotation_decision">Quotation acceptance / feedback</option>
              <option value="document_request">Document request</option>
              <option value="inquiry">Support inquiry</option>
            </select>
            <input
              type="text"
              required
              placeholder="Reference number and details"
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
