import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface CostingRow {
  id: string;
  costing_number: string;
  revision: number;
  title: string;
  incoterm_code: string;
  transport_mode: string;
  base_currency: string;
  quote_currency: string;
  total_seller_cost_base: string;
  selling_price_quote: string;
  status: string;
}

const BUCKETS = [
  'procurement', 'processing', 'sorting', 'packaging', 'labeling', 'palletization',
  'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling',
  'inspection', 'certification', 'freight', 'insurance', 'destination_charges',
  'unloading', 'import_duty', 'bank_charges', 'commission', 'financing', 'misc',
];

export default function CostingIndex({
  sheets,
  incoterms,
  currencies,
}: {
  sheets: { data: CostingRow[] };
  incoterms: string[];
  currencies: { code: string; name: string }[];
  partners: { id: string; company_name: string }[];
  products: { id: string; name: string; sku: string }[];
}) {
  const form = useForm({
    title: '',
    incoterm_code: 'FOB',
    named_place: 'Mundra Port',
    transport_mode: 'SEA',
    base_currency: 'INR',
    quote_currency: 'USD',
    fx_rate_snapshot: '84.000000',
    fx_buffer_percent: '1.0',
    quantity_kg: '1000',
    cartons_count: '40',
    units_count: '40',
    contingency_percent: '2.0',
    margin_percent: '15.0',
    pricing_mode: 'margin',
    items: [
      { bucket: 'procurement', label: 'Product procurement cost', amount_base: '210000' },
      { bucket: 'packaging', label: 'Bags / cartons', amount_base: '8000' },
      { bucket: 'inland_transport', label: 'Inland transport to port', amount_base: '12000' },
      { bucket: 'customs_clearance', label: 'CHA & port handling', amount_base: '15000' },
    ],
  });

  const addItem = () => {
    form.setData('items', [...form.data.items, { bucket: 'freight', label: 'Ocean freight', amount_base: '0' }]);
  };

  return (
    <AppShell title="Export costing sheets" breadcrumbs={[{ label: 'Costing' }]}>
      <Head title="Export Costing" />

      <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
        <table className="w-full text-left border-collapse text-[13px]">
          <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
            <tr>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Number</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Title</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Incoterm</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Break-even (Base)</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Quote Price</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--color-border)]">
            {sheets.data.length === 0 ? (
              <tr><td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">No costing sheets calculated yet.</td></tr>
            ) : sheets.data.map((s) => (
              <tr key={s.id}>
                <td className="py-2.5 px-4 font-mono">{s.costing_number} v{s.revision}</td>
                <td className="py-2.5 px-4 font-medium">{s.title}</td>
                <td className="py-2.5 px-4 font-mono">{s.incoterm_code} ({s.transport_mode})</td>
                <td className="py-2.5 px-4 tabular-nums">{s.base_currency} {s.total_seller_cost_base}</td>
                <td className="py-2.5 px-4 tabular-nums font-medium">{s.quote_currency} {s.selling_price_quote}</td>
                <td className="py-2.5 px-4"><StatusTag label={s.status} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <section className="space-y-4 max-w-5xl pt-2">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">
          New export costing calculation (exact decimal arithmetic)
        </h2>
        <form onSubmit={(e) => { e.preventDefault(); form.post('/costing'); }} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div className="lg:col-span-2">
              <Field id="cs_title" label="Title" error={form.errors.title} required>
                <Input id="cs_title" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} placeholder="1 MT Cumin Seeds FOB Mundra" required />
              </Field>
            </div>
            <Field id="cs_term" label="Incoterm 2020" error={form.errors.incoterm_code} required>
              <Select id="cs_term" value={form.data.incoterm_code} onChange={(e) => form.setData('incoterm_code', e.target.value)}>
                {incoterms.map((t) => <option key={t} value={t}>{t}</option>)}
              </Select>
            </Field>
            <Field id="cs_mode" label="Transport mode" required>
              <Select id="cs_mode" value={form.data.transport_mode} onChange={(e) => form.setData('transport_mode', e.target.value)}>
                {['SEA', 'AIR', 'ROAD', 'RAIL', 'MULTIMODAL', 'COURIER', 'INLAND_WATERWAY'].map((m) => <option key={m} value={m}>{m}</option>)}
              </Select>
            </Field>
            <Field id="cs_base" label="Base currency">
              <Select id="cs_base" value={form.data.base_currency} onChange={(e) => form.setData('base_currency', e.target.value)}>
                {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
              </Select>
            </Field>
            <Field id="cs_quote" label="Quote currency">
              <Select id="cs_quote" value={form.data.quote_currency} onChange={(e) => form.setData('quote_currency', e.target.value)}>
                {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
              </Select>
            </Field>
            <Field id="cs_fx" label="FX rate snapshot (base/quote)" error={form.errors.fx_rate_snapshot} required>
              <Input id="cs_fx" type="number" step="0.000001" className="tabular-nums" value={form.data.fx_rate_snapshot} onChange={(e) => form.setData('fx_rate_snapshot', e.target.value)} required />
            </Field>
            <Field id="cs_buf" label="FX buffer %">
              <Input id="cs_buf" type="number" step="0.01" className="tabular-nums" value={form.data.fx_buffer_percent} onChange={(e) => form.setData('fx_buffer_percent', e.target.value)} required />
            </Field>
            <Field id="cs_kg" label="Quantity (kg)">
              <Input id="cs_kg" type="number" step="0.0001" className="tabular-nums" value={form.data.quantity_kg} onChange={(e) => form.setData('quantity_kg', e.target.value)} required />
            </Field>
            <Field id="cs_cont" label="Contingency %">
              <Input id="cs_cont" type="number" step="0.01" className="tabular-nums" value={form.data.contingency_percent} onChange={(e) => form.setData('contingency_percent', e.target.value)} required />
            </Field>
            <Field id="cs_pmode" label="Pricing mode">
              <Select id="cs_pmode" value={form.data.pricing_mode} onChange={(e) => form.setData('pricing_mode', e.target.value)}>
                <option value="margin">Gross Margin %</option>
                <option value="markup">Cost Markup %</option>
              </Select>
            </Field>
            <Field id="cs_margin" label="Target %">
              <Input id="cs_margin" type="number" step="0.01" className="tabular-nums" value={form.data.margin_percent} onChange={(e) => form.setData('margin_percent', e.target.value)} required />
            </Field>
          </div>

          <div className="space-y-2">
            <div className="flex items-center justify-between">
              <h3 className="text-[13px] font-semibold">Cost line items (base currency)</h3>
              <Button size="sm" variant="outline" onClick={addItem}>Add cost line</Button>
            </div>
            {form.data.items.map((item, idx) => (
              <div key={idx} className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <Select
                  aria-label={`Cost bucket ${idx + 1}`}
                  value={item.bucket}
                  onChange={(e) => {
                    const next = [...form.data.items];
                    next[idx] = { ...item, bucket: e.target.value };
                    form.setData('items', next);
                  }}
                >
                  {BUCKETS.map((b) => <option key={b} value={b}>{b.replace(/_/g, ' ')}</option>)}
                </Select>
                <Input
                  aria-label={`Cost label ${idx + 1}`}
                  value={item.label}
                  onChange={(e) => {
                    const next = [...form.data.items];
                    next[idx] = { ...item, label: e.target.value };
                    form.setData('items', next);
                  }}
                />
                <Input
                  aria-label={`Cost amount ${idx + 1}`}
                  type="number"
                  step="0.01"
                  className="tabular-nums"
                  value={item.amount_base}
                  onChange={(e) => {
                    const next = [...form.data.items];
                    next[idx] = { ...item, amount_base: e.target.value };
                    form.setData('items', next);
                  }}
                />
              </div>
            ))}
          </div>

          <Button type="submit" disabled={form.processing}>
            {form.processing ? 'Calculating...' : 'Calculate & save costing'}
          </Button>
        </form>
      </section>
    </AppShell>
  );
}
