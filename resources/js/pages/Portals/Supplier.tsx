import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function SupplierPortal({
  data,
}: {
  data: {
    purchaseOrders: Array<{ id: string; po_number: string; po_date: string; currency_code: string; total_amount: string; status: string }>;
    grns: Array<{ id: string; grn_number: string; received_date: string; status: string }>;
    submissions: Array<{ id: string; submission_type: string; review_status: string; created_at: string }>;
  };
}) {
  const form = useForm({ submission_type: 'po_ack', notes: '' });

  return (
    <AppShell title="Supplier portal" breadcrumbs={[{ label: 'Supplier Portal' }]}>
      <Head title="Supplier Portal" />
      <div className="space-y-5">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
            <h2 className="text-[14px] font-semibold mb-2">Purchase orders ({data.purchaseOrders.length})</h2>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {data.purchaseOrders.map((po) => (
                <li key={po.id} className="py-2 flex items-center justify-between">
                  <span className="font-mono">{po.po_number}</span>
                  <span>{po.currency_code} {po.total_amount}</span>
                  <StatusTag tone="neutral" label={po.status} />
                </li>
              ))}
            </ul>
          </section>
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
            <h2 className="text-[14px] font-semibold mb-2">Goods receipt status ({data.grns.length})</h2>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {data.grns.map((g) => (
                <li key={g.id} className="py-2 flex items-center justify-between">
                  <span className="font-mono">{g.grn_number}</span>
                  <span>{g.received_date}</span>
                  <StatusTag tone="neutral" label={g.status} />
                </li>
              ))}
            </ul>
          </section>
        </div>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <h2 className="text-[14px] font-semibold">Submit quotation, PO acknowledgement, or invoice reference</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post('/portal/supplier/submit', { onSuccess: () => form.reset('notes') });
            }}
            className="flex flex-wrap gap-3 text-[13px]"
          >
            <select
              aria-label="Submission type"
              value={form.data.submission_type}
              onChange={(e) => form.setData('submission_type', e.target.value)}
              className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            >
              <option value="po_ack">PO acknowledgement</option>
              <option value="supplier_quote">Supplier quotation</option>
              <option value="supplier_invoice">Supplier invoice submission</option>
            </select>
            <input
              type="text"
              required
              placeholder="PO / Invoice reference and notes"
              value={form.data.notes}
              onChange={(e) => form.setData('notes', e.target.value)}
              className="flex-1 min-w-[220px] h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            />
            <Button type="submit" size="sm" disabled={form.processing}>Submit for review</Button>
          </form>
        </section>
      </div>
    </AppShell>
  );
}
