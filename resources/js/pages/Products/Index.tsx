import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronDown, Plus, Search } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Drawer } from '@/components/ui/Drawer';
import { Field, Input, Select } from '@/components/ui/Field';
import { AppShell } from '@/layouts/AppShell';
import { handleEnterNextField } from '@/lib/keyboard';

interface ProductRow {
  id: string;
  sku: string;
  name: string;
  hs_code: string | null;
  grade: string | null;
  purchase_price: string;
  selling_price: string;
  currency_code: string;
  uom_code: string;
}

export default function ProductsIndex({
  products,
  currencies,
  uoms,
  categories,
}: {
  products: { data: ProductRow[]; current_page: number; last_page: number };
  search: string;
  currencies: { code: string; name: string }[];
  uoms: { code: string; name: string }[];
  categories: { code: string; name: string }[];
}) {
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [showSpecs, setShowSpecs] = useState(false);
  const [filterText, setFilterText] = useState('');

  const form = useForm({
    sku: '',
    name: '',
    category_code: 'SPICES',
    hs_code: '',
    hsn_code: '',
    origin_country_code: 'IN',
    grade: '',
    purchase_price: '0',
    selling_price: '0',
    currency_code: 'USD',
    uom_code: 'KG',
    moq: '',
    shelf_life_days: '',
    storage_instructions: '',
  });

  const filtered = filterText.trim()
    ? products.data.filter(
        (p) =>
          p.name.toLowerCase().includes(filterText.toLowerCase()) ||
          p.sku.toLowerCase().includes(filterText.toLowerCase()) ||
          (p.hs_code ?? '').toLowerCase().includes(filterText.toLowerCase()),
      )
    : products.data;

  const submitProduct = (e: FormEvent) => {
    e.preventDefault();
    form.post('/products', {
      onSuccess: () => {
        form.reset();
        setDrawerOpen(false);
      },
    });
  };

  return (
    <AppShell title="Products & SKUs" breadcrumbs={[{ label: 'Products' }]}>
      <Head title="Products & SKUs — ApnaExim" />

      {/* Top Toolbar */}
      <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
        <div className="relative w-full sm:w-72">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-text-muted)]" />
          <Input
            value={filterText}
            onChange={(e) => setFilterText(e.target.value)}
            placeholder="Filter SKU, product name, HS code..."
            aria-label="Filter products"
            className="pl-8"
          />
        </div>
        <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
          <Plus className="h-3.5 w-3.5" aria-hidden="true" />
          <span>Add Product</span>
        </Button>
      </div>

      {/* Full-Width Products Table */}
      <div className="overflow-x-auto rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
        <table className="w-full text-left border-collapse text-[13px]">
          <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)] text-[11.5px] uppercase tracking-[0.04em] text-[var(--color-text-muted)]">
            <tr>
              <th className="py-2.5 px-4 font-medium">SKU</th>
              <th className="py-2.5 px-4 font-medium">Product</th>
              <th className="py-2.5 px-4 font-medium">HS Code</th>
              <th className="py-2.5 px-4 font-medium text-right">Purchase</th>
              <th className="py-2.5 px-4 font-medium text-right">Selling</th>
              <th className="py-2.5 px-4 font-medium text-right">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--color-border)]">
            {filtered.length === 0 ? (
              <tr>
                <td colSpan={6} className="py-10 px-4 text-center text-[var(--color-text-muted)]">
                  <p className="mb-2">No products found.</p>
                  <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                    <Plus className="h-3.5 w-3.5" /> Add your first product
                  </Button>
                </td>
              </tr>
            ) : (
              filtered.map((p) => (
                <tr key={p.id} className="hover:bg-[var(--color-surface-subtle)] transition-colors">
                  <td className="py-2.5 px-4 font-mono font-medium text-[12px]">{p.sku}</td>
                  <td className="py-2.5 px-4 font-medium">
                    <Link href={`/products/${p.id}`} className="text-[var(--color-accent)] hover:underline">
                      {p.name}
                    </Link>
                    {p.grade ? <span className="ml-2 text-[12px] text-[var(--color-text-muted)]">({p.grade})</span> : null}
                  </td>
                  <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{p.hs_code || '—'}</td>
                  <td className="py-2.5 px-4 text-right font-mono tabular-nums">
                    {p.currency_code} {p.purchase_price}/{p.uom_code}
                  </td>
                  <td className="py-2.5 px-4 text-right font-mono tabular-nums font-medium">
                    {p.currency_code} {p.selling_price}/{p.uom_code}
                  </td>
                  <td className="py-2.5 px-4 text-right whitespace-nowrap space-x-3 text-[12px]">
                    <Link href="/documents/create?type=commercial_invoice" className="font-medium text-[var(--color-accent)] hover:underline">
                      + Invoice
                    </Link>
                    <Link href={`/products/${p.id}`} className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">
                      Open
                    </Link>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {/* Slide-Over Add Product Drawer */}
      <Drawer
        open={drawerOpen}
        onClose={() => setDrawerOpen(false)}
        title="Add product / SKU"
        subtitle="Enter SKU, name, and pricing. HS code and grade can be added anytime."
        footer={
          <>
            <Button type="button" variant="ghost" onClick={() => setDrawerOpen(false)}>Cancel</Button>
            <Button type="submit" form="add-product-form" disabled={form.processing}>
              {form.processing ? 'Saving...' : 'Create product'}
            </Button>
          </>
        }
      >
        <form id="add-product-form" onKeyDown={handleEnterNextField} onSubmit={submitProduct} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Field id="pr_sku" label="SKU" error={form.errors.sku} required>
              <Input id="pr_sku" value={form.data.sku} onChange={(e) => form.setData('sku', e.target.value.toUpperCase())} placeholder="e.g. CUMIN-99-25KG" required />
            </Field>
            <Field id="pr_cat" label="Category">
              <Select id="pr_cat" value={form.data.category_code} onChange={(e) => form.setData('category_code', e.target.value)}>
                {categories.map((c) => <option key={c.code} value={c.code}>{c.name}</option>)}
              </Select>
            </Field>
          </div>

          <Field id="pr_name" label="Product name" error={form.errors.name} required>
            <Input id="pr_name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} placeholder="e.g. Cumin Seeds Singapore 99% Purity" required />
          </Field>

          <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <Field id="pr_curr" label="Currency" required>
              <Select id="pr_curr" value={form.data.currency_code} onChange={(e) => form.setData('currency_code', e.target.value)}>
                {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
              </Select>
            </Field>
            <Field id="pr_uom" label="UOM" required>
              <Select id="pr_uom" value={form.data.uom_code} onChange={(e) => form.setData('uom_code', e.target.value)}>
                {uoms.map((u) => <option key={u.code} value={u.code}>{u.code}</option>)}
              </Select>
            </Field>
            <Field id="pr_pur" label="Purchase price" required>
              <Input id="pr_pur" type="number" step="0.0001" className="tabular-nums" value={form.data.purchase_price} onChange={(e) => form.setData('purchase_price', e.target.value)} required />
            </Field>
            <Field id="pr_sell" label="Selling price" required>
              <Input id="pr_sell" type="number" step="0.0001" className="tabular-nums" value={form.data.selling_price} onChange={(e) => form.setData('selling_price', e.target.value)} required />
            </Field>
          </div>

          <div className="pt-1">
            <button
              type="button"
              onClick={() => setShowSpecs((v) => !v)}
              className="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-[var(--color-accent)] hover:underline"
            >
              <ChevronDown className={`h-3.5 w-3.5 transition-transform ${showSpecs ? 'rotate-180' : ''}`} />
              <span>{showSpecs ? 'Hide HS code & quality grade' : 'Add HS code & quality grade (optional)'}</span>
            </button>

            {showSpecs ? (
              <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
                <Field id="pr_hs" label="HS / ITC-HS code">
                  <Input id="pr_hs" value={form.data.hs_code} onChange={(e) => form.setData('hs_code', e.target.value)} placeholder="090931" />
                </Field>
                <Field id="pr_grade" label="Grade / Spec">
                  <Input id="pr_grade" value={form.data.grade} onChange={(e) => form.setData('grade', e.target.value)} placeholder="Sortex Cleaned 99%" />
                </Field>
              </div>
            ) : null}
          </div>
        </form>
      </Drawer>
    </AppShell>
  );
}
