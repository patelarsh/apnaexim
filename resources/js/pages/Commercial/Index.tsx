import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface CommercialRow {
  id: string;
  number: string;
  partner: string;
  doc_date: string;
  incoterm?: string | null;
  currency_code?: string | null;
  total_amount?: string | null;
  invoiced_amount?: string | null;
  total_packages?: number | null;
  total_gross_weight_kg?: string | null;
  invoice_type?: string | null;
  note_type?: string | null;
  status: string;
  is_finalized?: boolean;
}

interface PartnerOpt {
  id: string;
  company_name: string;
  country_code: string;
  preferred_currency: string;
}

interface ProductOpt {
  id: string;
  sku: string;
  name: string;
  hs_code: string | null;
  uom_code: string;
  selling_price: string | null;
  currency_code: string;
}

interface Props {
  tab: string;
  counts: Record<string, number>;
  rows: CommercialRow[];
  partners: PartnerOpt[];
  products: ProductOpt[];
}

const TABS = [
  { key: 'inquiries', label: 'Inquiries' },
  { key: 'quotations', label: 'Quotations' },
  { key: 'proforma_invoices', label: 'Proforma Invoices' },
  { key: 'sales_contracts', label: 'Sales Contracts' },
  { key: 'export_orders', label: 'Export Orders' },
  { key: 'commercial_invoices', label: 'Commercial Invoices' },
  { key: 'packing_lists', label: 'Packing Lists' },
  { key: 'adjustment_notes', label: 'Debit / Credit Notes' },
];

const INCOTERMS = ['EXW', 'FCA', 'CPT', 'CIP', 'DAP', 'DPU', 'DDP', 'FAS', 'FOB', 'CFR', 'CIF'];

function statusTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (['finalized', 'confirmed', 'invoiced', 'accepted', 'issued', 'converted'].includes(status)) return 'success';
  if (['cancelled', 'rejected', 'expired'].includes(status)) return 'error';
  if (['partially_invoiced', 'under_review', 'in_procurement'].includes(status)) return 'warning';
  return 'neutral';
}

export default function CommercialIndex({ tab, counts, rows, partners, products }: Props) {
  const [showCreate, setShowCreate] = useState(false);

  const qtForm = useForm({
    partner_id: partners[0]?.id ?? '',
    quotation_date: new Date().toISOString().slice(0, 10),
    valid_until: '',
    currency_code: 'USD',
    incoterm: 'FOB',
    named_place: 'Mundra Port',
    shipment_mode: 'sea',
    payment_terms: '30% advance, 70% against copy of BL',
    port_of_loading: 'INMUN1 (Mundra)',
    port_of_discharge: '',
    final_destination: '',
    country_of_destination: '',
    customer_notes: '',
    terms_and_conditions: 'Subject to final confirmation and applicable export regulations.',
    items: [
      {
        product_id: '',
        description: '',
        hs_code: '',
        quantity: '1000',
        uom_code: 'KG',
        unit_price: '2.50',
        discount_percent: '0',
        tax_percent: '0',
        package_count: '40',
        packaging_type: '25 KG PP Bag',
        net_weight_kg: '1000',
        gross_weight_kg: '1012',
      },
    ],
  });

  const inqForm = useForm({
    partner_id: partners[0]?.id ?? '',
    inquiry_date: new Date().toISOString().slice(0, 10),
    currency_code: 'USD',
    incoterm: 'FOB',
    named_place: 'Mundra Port',
    port_of_loading: 'Mundra',
    port_of_discharge: '',
    description: '',
    quantity: '5000',
    uom_code: 'KG',
    notes: '',
  });

  const noteForm = useForm({
    note_type: 'credit_note',
    partner_id: partners[0]?.id ?? '',
    currency_code: 'USD',
    amount: '100.00',
    tax_amount: '0',
    reason: '',
  });

  const applyProduct = (idx: number, productId: string) => {
    const prod = products.find((p) => p.id === productId);
    const next = [...qtForm.data.items];
    const current = next[idx];
    if (!current) return;
    if (prod) {
      next[idx] = {
        ...current,
        product_id: prod.id,
        description: prod.name,
        hs_code: prod.hs_code ?? '',
        uom_code: prod.uom_code,
        unit_price: prod.selling_price ?? current.unit_price,
      };
    } else {
      next[idx] = { ...current, product_id: '' };
    }
    qtForm.setData('items', next);
  };

  const updateLineField = (idx: number, key: 'description' | 'hs_code' | 'quantity' | 'unit_price', value: string) => {
    const next = [...qtForm.data.items];
    const current = next[idx];
    if (!current) return;
    next[idx] = { ...current, [key]: value };
    qtForm.setData('items', next);
  };

  const addLine = () => {
    qtForm.setData('items', [
      ...qtForm.data.items,
      {
        product_id: '',
        description: '',
        hs_code: '',
        quantity: '100',
        uom_code: 'KG',
        unit_price: '1.00',
        discount_percent: '0',
        tax_percent: '0',
        package_count: '4',
        packaging_type: '25 KG Carton',
        net_weight_kg: '100',
        gross_weight_kg: '102',
      },
    ]);
  };

  const removeLine = (idx: number) => {
    if (qtForm.data.items.length === 1) return;
    qtForm.setData(
      'items',
      qtForm.data.items.filter((_, i) => i !== idx),
    );
  };

  return (
    <AppShell title="Commercial sales" breadcrumbs={[{ label: 'Commercial' }]}>
      <Head title="Commercial Sales" />

      <div className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-card)]">
          <div className="flex flex-wrap gap-1 w-full sm:w-auto">
            {TABS.map((t) => (
              <button
                key={t.key}
                type="button"
                onClick={() => {
                  setShowCreate(false);
                  router.get('/commercial', { tab: t.key }, { preserveScroll: true });
                }}
                className={cn(
                  'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-[12.5px] font-medium transition-colors whitespace-nowrap',
                  tab === t.key
                    ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)] shadow-2xs'
                    : 'text-[var(--color-text-muted)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]',
                )}
              >
                <span>{t.label}</span>
                <span
                  className={cn(
                    'text-[11px] font-mono tabular-nums px-1.5 py-0.2 rounded',
                    tab === t.key ? 'bg-black/15 text-current' : 'bg-[var(--color-bg)] text-[var(--color-text-muted)]',
                  )}
                >
                  {counts[t.key] ?? 0}
                </span>
              </button>
            ))}
          </div>

          {['inquiries', 'quotations', 'adjustment_notes'].includes(tab) ? (
            <Button size="sm" onClick={() => setShowCreate((v) => !v)}>
              <Plus className="h-3.5 w-3.5" />
              <span>{tab === 'inquiries' ? 'New inquiry' : tab === 'adjustment_notes' ? 'Issue note' : 'New quotation'}</span>
            </Button>
          ) : (
            <Link
              href={`/documents/create?type=${
                tab === 'proforma_invoices'
                  ? 'proforma_invoice'
                  : tab === 'packing_lists'
                    ? 'packing_list'
                    : 'commercial_invoice'
              }`}
              className="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-[var(--color-accent)] text-[var(--color-accent-fg)] text-[12.5px] font-medium hover:bg-[var(--color-accent-hover)]"
            >
              <Plus className="h-3.5 w-3.5" />
              <span>
                {tab === 'proforma_invoices'
                  ? 'Create Proforma'
                  : tab === 'packing_lists'
                    ? 'Create Packing List'
                    : 'Create Invoice'}
              </span>
            </Link>
          )}
        </div>

        {showCreate && tab === 'inquiries' && (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              inqForm.post('/commercial/inquiries', { onSuccess: () => setShowCreate(false) });
            }}
            className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] space-y-3"
          >
            <h2 className="text-[14px] font-semibold">Log buyer inquiry</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
              <Field label="Buyer / Partner" id="inq-partner">
                <Select
                  id="inq-partner"
                  value={inqForm.data.partner_id}
                  onChange={(e) => inqForm.setData('partner_id', e.target.value)}
                  required
                >
                  <option value="">Select partner</option>
                  {partners.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.company_name} ({p.country_code})
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Date" id="inq-date">
                <Input
                  id="inq-date"
                  type="date"
                  value={inqForm.data.inquiry_date}
                  onChange={(e) => inqForm.setData('inquiry_date', e.target.value)}
                  required
                />
              </Field>
              <Field label="Currency" id="inq-curr">
                <Input
                  id="inq-curr"
                  maxLength={3}
                  value={inqForm.data.currency_code}
                  onChange={(e) => inqForm.setData('currency_code', e.target.value.toUpperCase())}
                />
              </Field>
              <Field label="Incoterm" id="inq-inco">
                <Select
                  id="inq-inco"
                  value={inqForm.data.incoterm}
                  onChange={(e) => inqForm.setData('incoterm', e.target.value)}
                >
                  {INCOTERMS.map((ic) => (
                    <option key={ic} value={ic}>
                      {ic}
                    </option>
                  ))}
                </Select>
              </Field>
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <Field label="Product / requirement" id="inq-desc">
                <Input
                  id="inq-desc"
                  value={inqForm.data.description}
                  onChange={(e) => inqForm.setData('description', e.target.value)}
                  required
                />
              </Field>
              <Field label="Quantity" id="inq-qty">
                <Input
                  id="inq-qty"
                  type="number"
                  step="0.01"
                  value={inqForm.data.quantity}
                  onChange={(e) => inqForm.setData('quantity', e.target.value)}
                  required
                />
              </Field>
              <Field label="UOM" id="inq-uom">
                <Input
                  id="inq-uom"
                  value={inqForm.data.uom_code}
                  onChange={(e) => inqForm.setData('uom_code', e.target.value.toUpperCase())}
                />
              </Field>
            </div>
            <div className="flex justify-end gap-2">
              <Button type="button" variant="secondary" size="sm" onClick={() => setShowCreate(false)}>
                Cancel
              </Button>
              <Button type="submit" size="sm" disabled={inqForm.processing}>
                Save inquiry
              </Button>
            </div>
          </form>
        )}

        {showCreate && tab === 'adjustment_notes' && (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              noteForm.post('/commercial/adjustment-notes', { onSuccess: () => setShowCreate(false) });
            }}
            className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] space-y-3"
          >
            <h2 className="text-[14px] font-semibold">Issue debit or credit note</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
              <Field label="Type" id="note-type">
                <Select
                  id="note-type"
                  value={noteForm.data.note_type}
                  onChange={(e) => noteForm.setData('note_type', e.target.value)}
                >
                  <option value="credit_note">Credit Note</option>
                  <option value="debit_note">Debit Note</option>
                </Select>
              </Field>
              <Field label="Partner" id="note-partner">
                <Select
                  id="note-partner"
                  value={noteForm.data.partner_id}
                  onChange={(e) => noteForm.setData('partner_id', e.target.value)}
                  required
                >
                  <option value="">Select partner</option>
                  {partners.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.company_name}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Currency" id="note-curr">
                <Input
                  id="note-curr"
                  maxLength={3}
                  value={noteForm.data.currency_code}
                  onChange={(e) => noteForm.setData('currency_code', e.target.value.toUpperCase())}
                />
              </Field>
              <Field label="Amount" id="note-amt">
                <Input
                  id="note-amt"
                  type="number"
                  step="0.01"
                  value={noteForm.data.amount}
                  onChange={(e) => noteForm.setData('amount', e.target.value)}
                  required
                />
              </Field>
              <Field label="Tax" id="note-tax">
                <Input
                  id="note-tax"
                  type="number"
                  step="0.01"
                  value={noteForm.data.tax_amount}
                  onChange={(e) => noteForm.setData('tax_amount', e.target.value)}
                />
              </Field>
            </div>
            <Field label="Reason" id="note-reason">
              <Input
                id="note-reason"
                value={noteForm.data.reason}
                onChange={(e) => noteForm.setData('reason', e.target.value)}
                required
              />
            </Field>
            <div className="flex justify-end gap-2">
              <Button type="button" variant="secondary" size="sm" onClick={() => setShowCreate(false)}>
                Cancel
              </Button>
              <Button type="submit" size="sm" disabled={noteForm.processing}>
                Issue finalized note
              </Button>
            </div>
          </form>
        )}

        {showCreate && tab === 'quotations' && (
          <form
            onSubmit={(e) => {
              e.preventDefault();
              qtForm.post('/commercial/quotations', { onSuccess: () => setShowCreate(false) });
            }}
            className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] space-y-4"
          >
            <h2 className="text-[14px] font-semibold">Create export quotation</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
              <Field label="Buyer / Partner" id="qt-partner">
                <Select
                  id="qt-partner"
                  value={qtForm.data.partner_id}
                  onChange={(e) => qtForm.setData('partner_id', e.target.value)}
                  required
                >
                  <option value="">Select buyer</option>
                  {partners.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.company_name} ({p.country_code})
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Quotation date" id="qt-date">
                <Input
                  id="qt-date"
                  type="date"
                  value={qtForm.data.quotation_date}
                  onChange={(e) => qtForm.setData('quotation_date', e.target.value)}
                  required
                />
              </Field>
              <Field label="Currency" id="qt-curr">
                <Input
                  id="qt-curr"
                  maxLength={3}
                  value={qtForm.data.currency_code}
                  onChange={(e) => qtForm.setData('currency_code', e.target.value.toUpperCase())}
                />
              </Field>
              <Field label="Incoterm (2020)" id="qt-inco">
                <Select
                  id="qt-inco"
                  value={qtForm.data.incoterm}
                  onChange={(e) => qtForm.setData('incoterm', e.target.value)}
                >
                  {INCOTERMS.map((ic) => (
                    <option key={ic} value={ic}>
                      {ic}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Named place" id="qt-place">
                <Input
                  id="qt-place"
                  value={qtForm.data.named_place}
                  onChange={(e) => qtForm.setData('named_place', e.target.value)}
                />
              </Field>
              <Field label="Port of loading" id="qt-pol">
                <Input
                  id="qt-pol"
                  value={qtForm.data.port_of_loading}
                  onChange={(e) => qtForm.setData('port_of_loading', e.target.value)}
                />
              </Field>
              <Field label="Port of discharge" id="qt-pod">
                <Input
                  id="qt-pod"
                  value={qtForm.data.port_of_discharge}
                  onChange={(e) => qtForm.setData('port_of_discharge', e.target.value)}
                />
              </Field>
              <Field label="Payment terms" id="qt-terms">
                <Input
                  id="qt-terms"
                  value={qtForm.data.payment_terms}
                  onChange={(e) => qtForm.setData('payment_terms', e.target.value)}
                />
              </Field>
            </div>

            <div className="space-y-2">
              <div className="flex items-center justify-between">
                <h3 className="text-[13px] font-medium">Line items</h3>
                <Button type="button" variant="secondary" size="sm" onClick={addLine}>
                  <Plus className="h-3.5 w-3.5 mr-1" /> Add line
                </Button>
              </div>
              {qtForm.data.items.map((item, idx) => (
                <div key={idx} className="grid grid-cols-1 md:grid-cols-12 gap-2 p-2.5 border border-[var(--color-border)] rounded-[6px] bg-[var(--color-bg)]">
                  <div className="md:col-span-3">
                    <label className="block text-[11px] text-[var(--color-text-muted-canvas)] mb-1">Catalog product</label>
                    <Select
                      value={item.product_id}
                      onChange={(e) => applyProduct(idx, e.target.value)}
                    >
                      <option value="">Custom item</option>
                      {products.map((p) => (
                        <option key={p.id} value={p.id}>
                          {p.sku} - {p.name}
                        </option>
                      ))}
                    </Select>
                  </div>
                  <div className="md:col-span-3">
                    <label className="block text-[11px] text-[var(--color-text-muted-canvas)] mb-1">Description</label>
                    <Input
                      value={item.description}
                      onChange={(e) => updateLineField(idx, 'description', e.target.value)}
                      required
                    />
                  </div>
                  <div className="md:col-span-2">
                    <label className="block text-[11px] text-[var(--color-text-muted-canvas)] mb-1">HS Code</label>
                    <Input
                      value={item.hs_code}
                      onChange={(e) => updateLineField(idx, 'hs_code', e.target.value)}
                    />
                  </div>
                  <div className="md:col-span-1">
                    <label className="block text-[11px] text-[var(--color-text-muted-canvas)] mb-1">Qty</label>
                    <Input
                      type="number"
                      step="0.01"
                      value={item.quantity}
                      onChange={(e) => updateLineField(idx, 'quantity', e.target.value)}
                      required
                    />
                  </div>
                  <div className="md:col-span-2">
                    <label className="block text-[11px] text-[var(--color-text-muted-canvas)] mb-1">Unit price</label>
                    <Input
                      type="number"
                      step="0.0001"
                      value={item.unit_price}
                      onChange={(e) => updateLineField(idx, 'unit_price', e.target.value)}
                      required
                    />
                  </div>
                  <div className="md:col-span-1 flex items-end justify-end">
                    <Button
                      type="button"
                      variant="ghost"
                      size="sm"
                      aria-label="Remove line"
                      onClick={() => removeLine(idx)}
                      disabled={qtForm.data.items.length === 1}
                    >
                      <Trash2 className="h-4 w-4 text-[var(--color-danger)]" />
                    </Button>
                  </div>
                </div>
              ))}
            </div>

            <div className="flex justify-end gap-2">
              <Button type="button" variant="secondary" size="sm" onClick={() => setShowCreate(false)}>
                Cancel
              </Button>
              <Button type="submit" size="sm" disabled={qtForm.processing}>
                Create quotation
              </Button>
            </div>
          </form>
        )}

        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Number</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Partner</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Date</th>
                {tab === 'packing_lists' ? (
                  <>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Packages</th>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Gross Wt (kg)</th>
                  </>
                ) : (
                  <>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Incoterm</th>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Amount</th>
                  </>
                )}
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {rows.length === 0 ? (
                <tr>
                  <td colSpan={7} className="py-10 px-4 text-center text-[var(--color-text-muted)]">
                    No records in this stage yet.
                  </td>
                </tr>
              ) : (
                rows.map((r) => (
                  <tr key={r.id} className="hover:bg-[var(--color-bg)]/60">
                    <td className="py-2.5 px-4 font-mono font-medium">
                      {tab === 'adjustment_notes' ? (
                        r.number
                      ) : (
                        <Link href={`/commercial/${tab}/${r.id}`} className="text-[var(--color-accent)] hover:underline">
                          {r.number}
                        </Link>
                      )}
                    </td>
                    <td className="py-2.5 px-4">{r.partner}</td>
                    <td className="py-2.5 px-4 tabular-nums">{r.doc_date}</td>
                    {tab === 'packing_lists' ? (
                      <>
                        <td className="py-2.5 px-4 tabular-nums">{r.total_packages ?? 0}</td>
                        <td className="py-2.5 px-4 tabular-nums">{r.total_gross_weight_kg ?? '0.0000'}</td>
                      </>
                    ) : (
                      <>
                        <td className="py-2.5 px-4 font-mono">{r.incoterm ?? (r.note_type ? r.note_type.replace('_', ' ') : '-')}</td>
                        <td className="py-2.5 px-4 tabular-nums font-medium">
                          {r.total_amount ? `${r.currency_code ?? ''} ${r.total_amount}` : '-'}
                        </td>
                      </>
                    )}
                    <td className="py-2.5 px-4">
                      <StatusTag tone={statusTone(r.status)} label={r.status.replace('_', ' ')} />
                    </td>
                    <td className="py-2.5 px-4 text-right">
                      {tab !== 'adjustment_notes' && (
                        <Link
                          href={`/commercial/${tab}/${r.id}`}
                          className="text-[12px] font-medium text-[var(--color-accent)] hover:underline"
                        >
                          Open
                        </Link>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </AppShell>
  );
}
