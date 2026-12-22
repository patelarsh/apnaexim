import { Head, router, useForm } from '@inertiajs/react';
import { ChevronDown, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { AppShell } from '@/layouts/AppShell';
import { handleEnterNextField } from '@/lib/keyboard';

interface PartnerOpt {
  id: string;
  company_name: string;
  country_code: string;
  preferred_currency: string | null;
  payment_terms: string | null;
}

interface ProductOpt {
  id: string;
  sku: string;
  name: string;
  hs_code: string | null;
  uom_code: string;
  selling_price: string | null;
  currency_code: string | null;
}

interface LineItem {
  product_id: string;
  product_name: string;
  hs_code: string;
  quantity: string;
  uom_code: string;
  unit_price: string;
}

const DOC_TYPES = [
  { key: 'commercial_invoice', label: 'Commercial Invoice' },
  { key: 'quotation', label: 'Quotation' },
  { key: 'proforma_invoice', label: 'Proforma Invoice' },
  { key: 'packing_list', label: 'Packing List' },
] as const;

export default function DirectDocumentCreate({
  docType = 'commercial_invoice',
  partners: initialPartners = [],
  products: initialProducts = [],
  organization = null,
  currencies = ['USD', 'INR', 'EUR'],
}: {
  docType?: string;
  partners?: PartnerOpt[];
  products?: ProductOpt[];
  organization?: { default_currency?: string; default_incoterm?: string; default_payment_terms?: string } | null;
  currencies?: string[];
}) {
  const [partners, setPartners] = useState<PartnerOpt[]>(initialPartners);
  const [products, setProducts] = useState<ProductOpt[]>(initialProducts);
  const [showMore, setShowMore] = useState(false);
  const [newCustomerOpen, setNewCustomerOpen] = useState(false);
  const [newProductOpen, setNewProductOpen] = useState(false);
  const [custDraft, setCustDraft] = useState({ company_name: '', country_code: 'AE', preferred_currency: 'USD' });
  const [prodDraft, setProdDraft] = useState({ sku: '', name: '', hs_code: '', uom_code: 'KG', selling_price: '3.50' });

  const form = useForm({
    doc_type: docType,
    partner_id: partners[0]?.id ?? '',
    doc_date: new Date().toISOString().slice(0, 10),
    currency_code: partners[0]?.preferred_currency || organization?.default_currency || 'USD',
    incoterm: organization?.default_incoterm || 'FOB',
    port_of_loading: '',
    port_of_discharge: '',
    payment_terms: partners[0]?.payment_terms || organization?.default_payment_terms || '',
    discount_amount: '0',
    additional_charges: '0',
    notes: '',
    action_mode: 'finalize_pdf',
    items: [
      {
        product_id: products[0]?.id ?? '',
        product_name: products[0]?.name ?? '',
        hs_code: products[0]?.hs_code ?? '',
        quantity: '100',
        uom_code: products[0]?.uom_code ?? 'KG',
        unit_price: products[0]?.selling_price ?? '0',
      },
    ] as LineItem[],
  });

  const handlePartnerChange = (partnerId: string) => {
    const match = partners.find((p) => p.id === partnerId);
    form.setData((prev) => ({
      ...prev,
      partner_id: partnerId,
      currency_code: match?.preferred_currency || prev.currency_code,
      payment_terms: match?.payment_terms || prev.payment_terms,
    }));
  };

  const handleProductSelect = (index: number, productId: string) => {
    const match = products.find((p) => p.id === productId);
    const next = [...form.data.items];
    const existing = next[index];
    next[index] = {
      ...existing,
      product_id: productId,
      product_name: match?.name ?? existing?.product_name ?? '',
      hs_code: match?.hs_code ?? '',
      uom_code: match?.uom_code ?? 'KG',
      quantity: existing?.quantity ?? '1',
      unit_price: match?.selling_price ?? '0',
    };
    form.setData('items', next);
  };

  const updateItem = (index: number, field: keyof LineItem, value: string) => {
    const next = [...form.data.items];
    const current = next[index];
    if (!current) return;
    next[index] = { ...current, [field]: value };
    form.setData('items', next);
  };

  const addRow = () => {
    form.setData('items', [
      ...form.data.items,
      { product_id: '', product_name: '', hs_code: '', quantity: '1', uom_code: 'KG', unit_price: '0' },
    ]);
  };

  const removeRow = (idx: number) => {
    if (form.data.items.length <= 1) return;
    form.setData('items', form.data.items.filter((_, i) => i !== idx));
  };

  const subtotal = form.data.items.reduce((acc, it) => {
    const q = Number.parseFloat(it.quantity || '0') || 0;
    const r = Number.parseFloat(it.unit_price || '0') || 0;
    return acc + q * r;
  }, 0);
  const grandTotal = Math.max(
    0,
    subtotal - (Number.parseFloat(form.data.discount_amount || '0') || 0) + (Number.parseFloat(form.data.additional_charges || '0') || 0),
  );

  const submitForm = (mode: 'save_draft' | 'finalize_pdf') => {
    form.transform((data) => ({ ...data, action_mode: mode }));
    form.post('/documents/direct');
  };

  const [quickError, setQuickError] = useState<string | null>(null);

  const createQuickCustomer = async () => {
    setQuickError(null);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const res = await fetch('/documents/quick-partner', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
      body: JSON.stringify(custDraft),
    });
    if (res.ok) {
      const created = (await res.json()) as PartnerOpt;
      setPartners((prev) => [created, ...prev]);
      form.setData('partner_id', created.id);
      setNewCustomerOpen(false);
    } else {
      const err = (await res.json().catch(() => ({}))) as { message?: string };
      setQuickError(err.message ?? 'Could not create customer. Please check required fields.');
    }
  };

  const createQuickProduct = async () => {
    setQuickError(null);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const res = await fetch('/documents/quick-product', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
      body: JSON.stringify(prodDraft),
    });
    if (res.ok) {
      const created = (await res.json()) as ProductOpt;
      setProducts((prev) => [created, ...prev]);
      const next = [...form.data.items];
      const targetIdx = Math.max(0, next.length - 1);
      next[targetIdx] = {
        product_id: created.id,
        product_name: created.name,
        hs_code: created.hs_code ?? '',
        quantity: next[targetIdx]?.quantity || '100',
        uom_code: created.uom_code,
        unit_price: created.selling_price ?? '0',
      };
      form.setData('items', next);
      setNewProductOpen(false);
    } else {
      const err = (await res.json().catch(() => ({}))) as { message?: string };
      setQuickError(err.message ?? 'Could not create product. Check SKU uniqueness and required fields.');
    }
  };

  return (
    <AppShell
      title="Direct Document & Invoice Editor"
      breadcrumbs={[{ label: 'Documents', href: '/documents' }, { label: 'Create' }]}
    >
      <Head title="Create Document — ApnaExim" />

      <form onSubmit={(e) => e.preventDefault()} onKeyDown={handleEnterNextField} className="space-y-4 max-w-7xl">
        {/* Document Type Selector */}
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="inline-flex flex-wrap gap-1.5 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-1 shadow-[var(--shadow-card)]">
            {DOC_TYPES.map((dt) => (
              <button
                key={dt.key}
                type="button"
                onClick={() => {
                  form.setData('doc_type', dt.key);
                  router.get('/documents/create', { type: dt.key }, { preserveState: true, replace: true });
                }}
                className={`h-8 px-3.5 rounded-md text-[13px] font-medium transition-colors ${
                  form.data.doc_type === dt.key
                    ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)] shadow-2xs'
                    : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]'
                }`}
              >
                {dt.label}
              </button>
            ))}
          </div>
          <span className="text-[12px] text-[var(--color-text-muted)]">
            Press <kbd className="font-mono px-1 py-0.5 border border-[var(--color-border)] rounded bg-[var(--color-surface)]">Enter</kbd> to jump between fields
          </span>
        </div>

        <div className="grid grid-cols-1 xl:grid-cols-4 gap-5 items-start">
          <div className="xl:col-span-3 space-y-4">

        {/* Essential Fields */}
        {quickError && (
          <div role="alert" className="border border-[var(--color-error)] bg-[var(--color-error-bg)] text-[var(--color-error)] rounded-[6px] px-3 py-2 text-[12px]">
            {quickError}
          </div>
        )}
        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-4 text-[13px]">
          <div className="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div className="md:col-span-2">
              <div className="flex items-center justify-between mb-1">
                <label htmlFor="doc_partner" className="text-[12px] font-medium">Customer *</label>
                <button type="button" onClick={() => setNewCustomerOpen((v) => !v)} className="text-[11px] text-[var(--color-accent)] hover:underline">
                  + Add customer inline
                </button>
              </div>
              <select
                id="doc_partner"
                value={form.data.partner_id}
                onChange={(e) => handlePartnerChange(e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="">Select customer...</option>
                {partners.map((p) => (
                  <option key={p.id} value={p.id}>{p.company_name} ({p.country_code})</option>
                ))}
              </select>
            </div>
            <div>
              <label htmlFor="doc_date" className="block text-[12px] font-medium mb-1">Date *</label>
              <input
                id="doc_date"
                type="date"
                value={form.data.doc_date}
                onChange={(e) => form.setData('doc_date', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
            </div>
            <div>
              <label htmlFor="doc_currency" className="block text-[12px] font-medium mb-1">Currency *</label>
              <select
                id="doc_currency"
                value={form.data.currency_code}
                onChange={(e) => form.setData('currency_code', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                {currencies.map((c) => <option key={c} value={c}>{c}</option>)}
              </select>
            </div>
          </div>

          {newCustomerOpen && (
            <div className="p-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] grid grid-cols-1 sm:grid-cols-4 gap-2 items-end">
              <input
                type="text"
                aria-label="New customer company name"
                placeholder="Customer company name"
                value={custDraft.company_name}
                onChange={(e) => setCustDraft({ ...custDraft, company_name: e.target.value })}
                className="sm:col-span-2 h-8 px-2.5 rounded border border-[var(--color-border)] bg-[var(--color-surface)] text-[12px]"
              />
              <input
                type="text"
                aria-label="Country code"
                maxLength={2}
                value={custDraft.country_code}
                onChange={(e) => setCustDraft({ ...custDraft, country_code: e.target.value.toUpperCase() })}
                className="h-8 px-2.5 rounded border border-[var(--color-border)] bg-[var(--color-surface)] text-[12px]"
              />
              <Button type="button" size="sm" onClick={createQuickCustomer}>Save Customer</Button>
            </div>
          )}

          {/* Inline Product Rows */}
          <div className="space-y-2 pt-2">
            <div className="flex items-center justify-between">
              <span className="text-[12px] font-semibold">Line Items</span>
              <button type="button" onClick={() => setNewProductOpen((v) => !v)} className="text-[11px] text-[var(--color-accent)] hover:underline">
                + Add product inline
              </button>
            </div>

            {newProductOpen && (
              <div className="p-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] grid grid-cols-1 sm:grid-cols-5 gap-2 items-end">
                <input
                  type="text"
                  aria-label="New SKU"
                  placeholder="SKU"
                  value={prodDraft.sku}
                  onChange={(e) => setProdDraft({ ...prodDraft, sku: e.target.value })}
                  className="h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-surface)] text-[12px]"
                />
                <input
                  type="text"
                  aria-label="New product name"
                  placeholder="Product name"
                  value={prodDraft.name}
                  onChange={(e) => setProdDraft({ ...prodDraft, name: e.target.value })}
                  className="sm:col-span-2 h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-surface)] text-[12px]"
                />
                <input
                  type="number"
                  aria-label="Selling price"
                  placeholder="Price"
                  value={prodDraft.selling_price}
                  onChange={(e) => setProdDraft({ ...prodDraft, selling_price: e.target.value })}
                  className="h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-surface)] text-[12px]"
                />
                <Button type="button" size="sm" onClick={createQuickProduct}>Save Product</Button>
              </div>
            )}

            <div className="overflow-x-auto border border-[var(--color-border)] rounded-[6px]">
              <table className="w-full text-left border-collapse text-[12px]">
                <thead className="bg-[var(--color-bg)] border-b border-[var(--color-border)]">
                  <tr>
                    <th className="py-2 px-2">Catalog Pick / Item</th>
                    <th className="py-2 px-2 w-24">HS Code</th>
                    <th className="py-2 px-2 w-24">Qty</th>
                    <th className="py-2 px-2 w-20">Unit</th>
                    <th className="py-2 px-2 w-28">Rate</th>
                    <th className="py-2 px-2 w-28 text-right">Amount</th>
                    <th className="py-2 px-2 w-10" />
                  </tr>
                </thead>
                <tbody className="divide-y divide-[var(--color-border)]">
                  {form.data.items.map((item, idx) => {
                    const lineAmt = ((Number.parseFloat(item.quantity || '0') || 0) * (Number.parseFloat(item.unit_price || '0') || 0)).toFixed(2);
                    return (
                      <tr key={idx}>
                        <td className="p-2 space-y-1">
                          <select
                            aria-label={`Select product row ${idx + 1}`}
                            value={item.product_id}
                            onChange={(e) => handleProductSelect(idx, e.target.value)}
                            className="w-full h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-bg)]"
                          >
                            <option value="">Custom / Pick product...</option>
                            {products.map((pr) => (
                              <option key={pr.id} value={pr.id}>{pr.sku} — {pr.name}</option>
                            ))}
                          </select>
                          <input
                            type="text"
                            aria-label={`Description row ${idx + 1}`}
                            placeholder="Item description"
                            value={item.product_name}
                            onChange={(e) => updateItem(idx, 'product_name', e.target.value)}
                            className="w-full h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-bg)]"
                          />
                        </td>
                        <td className="p-2 align-top">
                          <input
                            type="text"
                            aria-label={`HS Code row ${idx + 1}`}
                            value={item.hs_code}
                            onChange={(e) => updateItem(idx, 'hs_code', e.target.value)}
                            className="w-full h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-bg)] font-mono"
                          />
                        </td>
                        <td className="p-2 align-top">
                          <input
                            type="number"
                            step="0.01"
                            aria-label={`Quantity row ${idx + 1}`}
                            value={item.quantity}
                            onChange={(e) => updateItem(idx, 'quantity', e.target.value)}
                            className="w-full h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-bg)] tabular-nums"
                          />
                        </td>
                        <td className="p-2 align-top">
                          <input
                            type="text"
                            aria-label={`Unit row ${idx + 1}`}
                            value={item.uom_code}
                            onChange={(e) => updateItem(idx, 'uom_code', e.target.value)}
                            className="w-full h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-bg)] uppercase"
                          />
                        </td>
                        <td className="p-2 align-top">
                          <input
                            type="number"
                            step="0.01"
                            aria-label={`Rate row ${idx + 1}`}
                            value={item.unit_price}
                            onChange={(e) => updateItem(idx, 'unit_price', e.target.value)}
                            className="w-full h-8 px-2 rounded border border-[var(--color-border)] bg-[var(--color-bg)] tabular-nums"
                          />
                        </td>
                        <td className="p-2 align-top text-right font-mono pt-3.5">{lineAmt}</td>
                        <td className="p-2 align-top pt-2.5">
                          <button type="button" aria-label="Remove row" onClick={() => removeRow(idx)} className="text-[var(--color-text-muted)] hover:text-[var(--color-error)]">
                            <Trash2 className="h-4 w-4" />
                          </button>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <Button type="button" size="sm" variant="secondary" onClick={addRow}>
              <Plus className="h-3.5 w-3.5 mr-1" /> Add line item
            </Button>
          </div>

          {/* Expandable Optional Shipping / Terms Section */}
          <div className="border-t border-[var(--color-border)] pt-3">
            <button
              type="button"
              onClick={() => setShowMore((v) => !v)}
              className="flex items-center gap-1.5 text-[12px] font-medium text-[var(--color-text-muted)] hover:text-[var(--color-text)]"
            >
              <ChevronDown className={`h-4 w-4 transition-transform ${showMore ? 'rotate-180' : ''}`} />
              Optional shipping, Incoterms, charges &amp; notes
            </button>
            {showMore && (
              <div className="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                <input
                  type="text"
                  aria-label="Incoterm"
                  placeholder="Incoterm (e.g. CIF)"
                  value={form.data.incoterm}
                  onChange={(e) => form.setData('incoterm', e.target.value)}
                  className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
                />
                <input
                  type="text"
                  aria-label="Port of Loading"
                  placeholder="Port of Loading"
                  value={form.data.port_of_loading}
                  onChange={(e) => form.setData('port_of_loading', e.target.value)}
                  className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
                />
                <input
                  type="text"
                  aria-label="Port of Discharge"
                  placeholder="Port of Discharge"
                  value={form.data.port_of_discharge}
                  onChange={(e) => form.setData('port_of_discharge', e.target.value)}
                  className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
                />
              </div>
            )}
          </div>

          {/* Totals & Actions */}
          <div className="border-t border-[var(--color-border)] pt-4 flex flex-wrap items-center justify-between gap-4">
            <div className="text-[15px] font-semibold tabular-nums">
              Total: {form.data.currency_code} {grandTotal.toFixed(2)}
            </div>
            <div className="flex flex-wrap gap-2">
              <Button type="button" variant="secondary" disabled={form.processing} onClick={() => submitForm('save_draft')}>
                Save Draft
              </Button>
              <Button type="button" disabled={form.processing} onClick={() => submitForm('finalize_pdf')}>
                Finalize &amp; Generate PDF
              </Button>
            </div>
          </div>
        </section>
          </div>

          {/* Sticky Live Summary & Readiness Panel */}
          <aside className="xl:sticky xl:top-4 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-4">
            <div>
              <p className="text-[11px] font-semibold uppercase tracking-[0.06em] text-[var(--color-text-muted)]">Document Summary</p>
              <h3 className="text-[15px] font-semibold text-[var(--color-text)] mt-0.5">
                {DOC_TYPES.find((d) => d.key === form.data.doc_type)?.label ?? 'Document'}
              </h3>
            </div>

            <dl className="space-y-2 text-[12.5px] border-t border-[var(--color-border)] pt-3">
              <div className="flex items-center justify-between gap-2">
                <dt className="text-[var(--color-text-muted)]">Buyer</dt>
                <dd className="font-medium text-right truncate max-w-[160px]">
                  {partners.find((p) => p.id === form.data.partner_id)?.company_name || 'Select buyer'}
                </dd>
              </div>
              <div className="flex items-center justify-between gap-2">
                <dt className="text-[var(--color-text-muted)]">Line items</dt>
                <dd className="font-mono">{form.data.items.filter((i) => i.product_name.trim() !== '').length}</dd>
              </div>
              <div className="flex items-center justify-between gap-2">
                <dt className="text-[var(--color-text-muted)]">Incoterm</dt>
                <dd className="font-mono">{form.data.incoterm || '—'}</dd>
              </div>
              <div className="flex items-center justify-between gap-2 border-t border-[var(--color-border)] pt-2">
                <dt className="font-semibold text-[var(--color-text)]">Grand Total</dt>
                <dd className="font-mono text-[15px] font-semibold tabular-nums text-[var(--color-accent)]">
                  {form.data.currency_code} {grandTotal.toFixed(2)}
                </dd>
              </div>
            </dl>

            <div className="space-y-2 pt-1">
              <Button type="button" className="w-full" disabled={form.processing} onClick={() => submitForm('finalize_pdf')}>
                Finalize &amp; Generate PDF
              </Button>
              <Button type="button" variant="secondary" className="w-full" disabled={form.processing} onClick={() => submitForm('save_draft')}>
                Save Draft
              </Button>
            </div>
          </aside>
        </div>
      </form>
    </AppShell>
  );
}
