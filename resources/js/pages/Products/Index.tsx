import { Head, Link, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { AppShell } from '@/layouts/AppShell';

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

  return (
    <AppShell title="Product catalog" breadcrumbs={[{ label: 'Products' }]}>
      <Head title="Product Catalog" />

      <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
        <table className="w-full text-left border-collapse text-[13px]">
          <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
            <tr>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">SKU</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Product</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">HS Code</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Purchase</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Selling</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--color-border)]">
            {products.data.length === 0 ? (
              <tr><td colSpan={5} className="py-8 px-4 text-center text-[var(--color-text-muted)]">No products added yet.</td></tr>
            ) : products.data.map((p) => (
              <tr key={p.id} className="hover:bg-[var(--color-surface-subtle)]">
                <td className="py-2.5 px-4 font-mono">{p.sku}</td>
                <td className="py-2.5 px-4 font-medium">
                  <Link href={`/products/${p.id}`} className="text-[var(--color-accent)] hover:underline">{p.name}</Link>
                  {p.grade ? <span className="ml-2 text-[12px] text-[var(--color-text-muted)]">({p.grade})</span> : null}
                </td>
                <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{p.hs_code || '-'}</td>
                <td className="py-2.5 px-4 tabular-nums">{p.currency_code} {p.purchase_price}/{p.uom_code}</td>
                <td className="py-2.5 px-4 tabular-nums">{p.currency_code} {p.selling_price}/{p.uom_code}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <section className="space-y-4 max-w-4xl pt-2">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Add product</h2>
        <form onSubmit={(e) => { e.preventDefault(); form.post('/products'); }} className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <Field id="pr_sku" label="SKU" error={form.errors.sku} required>
            <Input id="pr_sku" value={form.data.sku} onChange={(e) => form.setData('sku', e.target.value.toUpperCase())} required />
          </Field>
          <Field id="pr_name" label="Product name" error={form.errors.name} required>
            <Input id="pr_name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
          </Field>
          <Field id="pr_cat" label="Category">
            <Select id="pr_cat" value={form.data.category_code} onChange={(e) => form.setData('category_code', e.target.value)}>
              {categories.map((c) => <option key={c.code} value={c.code}>{c.name}</option>)}
            </Select>
          </Field>
          <Field id="pr_hs" label="HS / ITC-HS code">
            <Input id="pr_hs" value={form.data.hs_code} onChange={(e) => form.setData('hs_code', e.target.value)} />
          </Field>
          <Field id="pr_grade" label="Grade / Spec">
            <Input id="pr_grade" value={form.data.grade} onChange={(e) => form.setData('grade', e.target.value)} />
          </Field>
          <Field id="pr_uom" label="UOM" required>
            <Select id="pr_uom" value={form.data.uom_code} onChange={(e) => form.setData('uom_code', e.target.value)}>
              {uoms.map((u) => <option key={u.code} value={u.code}>{u.code} ({u.name})</option>)}
            </Select>
          </Field>
          <Field id="pr_pur" label="Purchase price" required>
            <Input id="pr_pur" type="number" step="0.0001" className="tabular-nums" value={form.data.purchase_price} onChange={(e) => form.setData('purchase_price', e.target.value)} required />
          </Field>
          <Field id="pr_sell" label="Selling price" required>
            <Input id="pr_sell" type="number" step="0.0001" className="tabular-nums" value={form.data.selling_price} onChange={(e) => form.setData('selling_price', e.target.value)} required />
          </Field>
          <Field id="pr_curr" label="Currency" required>
            <Select id="pr_curr" value={form.data.currency_code} onChange={(e) => form.setData('currency_code', e.target.value)}>
              {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
            </Select>
          </Field>
          <div><Button type="submit" disabled={form.processing}>Create product</Button></div>
        </form>
      </section>
    </AppShell>
  );
}
