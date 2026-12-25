import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronDown, Plus, Search } from 'lucide-react';
import { type FormEvent, useMemo, useState } from 'react';
import {
  Button,
  DataTable,
  Drawer,
  EmptyState,
  Field,
  Input,
  PageHeader,
  Select,
  type DataColumn,
} from '@/components/ui';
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

  const filtered = useMemo(() => {
    const q = filterText.trim().toLowerCase();
    if (!q) return products.data;
    return products.data.filter(
      (p) =>
        p.name.toLowerCase().includes(q) ||
        p.sku.toLowerCase().includes(q) ||
        (p.hs_code ?? '').toLowerCase().includes(q),
    );
  }, [products.data, filterText]);

  const submitProduct = (e: FormEvent) => {
    e.preventDefault();
    form.post('/products', {
      onSuccess: () => {
        form.reset();
        setDrawerOpen(false);
      },
    });
  };

  const columns = useMemo<DataColumn<ProductRow>[]>(
    () => [
      {
        key: 'sku',
        header: 'SKU',
        sortValue: (p) => p.sku,
        cell: (p) => <span className="font-mono text-[12px] font-medium text-[var(--color-text)]">{p.sku}</span>,
      },
      {
        key: 'name',
        header: 'Product',
        sortValue: (p) => p.name,
        cell: (p) => (
          <div>
            <Link href={`/products/${p.id}`} className="font-semibold text-[var(--color-accent-text)] hover:underline">
              {p.name}
            </Link>
            {p.grade ? <span className="ml-2 text-[12px] text-[var(--color-text-muted)]">({p.grade})</span> : null}
          </div>
        ),
      },
      {
        key: 'hs_code',
        header: 'HS Code',
        sortValue: (p) => p.hs_code ?? '',
        hideOnMobile: true,
        cell: (p) => <span className="font-mono text-[12px] text-[var(--color-text-muted)]">{p.hs_code || '—'}</span>,
      },
      {
        key: 'purchase_price',
        header: 'Purchase',
        align: 'right',
        sortValue: (p) => Number(p.purchase_price),
        hideOnMobile: true,
        cell: (p) => (
          <span className="font-mono tabular-nums text-[var(--color-text-muted)]">
            {p.currency_code} {p.purchase_price}/{p.uom_code}
          </span>
        ),
      },
      {
        key: 'selling_price',
        header: 'Selling',
        align: 'right',
        sortValue: (p) => Number(p.selling_price),
        cell: (p) => (
          <span className="font-mono tabular-nums font-semibold text-[var(--color-text)]">
            {p.currency_code} {p.selling_price}/{p.uom_code}
          </span>
        ),
      },
      {
        key: 'actions',
        header: 'Actions',
        align: 'right',
        cell: (p) => (
          <div className="inline-flex items-center justify-end gap-3 whitespace-nowrap text-[12px]">
            <Link href="/documents/create?type=commercial_invoice" className="font-medium text-[var(--color-accent-text)] hover:underline">
              + Invoice
            </Link>
            <Link href={`/products/${p.id}`} className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">
              Open
            </Link>
          </div>
        ),
      },
    ],
    [],
  );

  return (
    <AppShell title="Products & SKUs" breadcrumbs={[{ label: 'Products' }]}>
      <Head title="Products & SKUs — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="Catalog"
          title="Products & SKUs"
          description={`${filtered.length} product${filtered.length === 1 ? '' : 's'} with HS codes, pricing, and export units.`}
          actions={
            <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
              <Plus className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Add Product</span>
            </Button>
          }
        />

        {/* Compact Search Toolbar */}
        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
          <div className="relative w-full sm:max-w-sm">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-text-muted)]" aria-hidden="true" />
            <Input
              value={filterText}
              onChange={(e) => setFilterText(e.target.value)}
              placeholder="Filter SKU, product name, HS code..."
              aria-label="Filter products"
              className="pl-8"
            />
          </div>
        </div>

        <DataTable
          rows={filtered}
          columns={columns}
          getRowKey={(p) => p.id}
          emptyState={
            <EmptyState
              title="No products found"
              description="Add products and HS codes to speed up quotations, invoices, and packing lists."
              action={
                <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                  <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Add your first product</span>
                </Button>
              }
            />
          }
          mobileCard={(p) => (
            <div className="space-y-2">
              <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                  <Link href={`/products/${p.id}`} className="block truncate text-[14px] font-semibold text-[var(--color-accent-text)]">
                    {p.name}
                  </Link>
                  <p className="mt-0.5 font-mono text-[12px] text-[var(--color-text-muted)]">
                    {p.sku}
                    {p.hs_code ? ` · HS ${p.hs_code}` : ''}
                  </p>
                </div>
                {p.grade ? (
                  <span className="shrink-0 rounded bg-[var(--color-surface-subtle)] px-2 py-0.5 text-[11px] font-medium text-[var(--color-text)]">
                    {p.grade}
                  </span>
                ) : null}
              </div>
              <div className="flex items-center justify-between pt-0.5 text-[12px]">
                <div className="font-mono tabular-nums">
                  <span className="text-[var(--color-text-muted)]">Buy {p.purchase_price}</span>
                  <span className="mx-1.5 text-[var(--color-text-muted)]">·</span>
                  <span className="font-semibold text-[var(--color-text)]">
                    Sell {p.currency_code} {p.selling_price}/{p.uom_code}
                  </span>
                </div>
                <Link href={`/products/${p.id}`} className="font-semibold text-[var(--color-accent-text)] shrink-0">
                  Open →
                </Link>
              </div>
            </div>
          )}
        />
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
              className="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-[var(--color-accent-text)] hover:underline"
            >
              <ChevronDown className={`h-3.5 w-3.5 transition-transform ${showSpecs ? 'rotate-180' : ''}`} />
              <span>{showSpecs ? 'Hide HS code & quality grade' : 'Add HS code & quality grade (optional)'}</span>
            </button>

            {showSpecs ? (
              <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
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
