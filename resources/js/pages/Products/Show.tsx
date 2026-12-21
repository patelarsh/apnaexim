import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { AppShell } from '@/layouts/AppShell';

export default function ProductsShow({
  product,
  packagings,
  packaging_types,
}: {
  product: { id: string; sku: string; name: string; hs_code: string | null; grade: string | null; currency_code: string; selling_price: string; uom_code: string };
  packagings: { id: string; label: string; net_weight_kg: string; tare_weight_kg: string; gross_weight_kg: string; length_cm: string; width_cm: string; height_cm: string; cbm: string }[];
  packaging_types: { code: string; name: string }[];
}) {
  const form = useForm({
    label: '',
    packaging_type_code: 'PP_BAG',
    units_per_pack: '1',
    net_weight_kg: '25',
    tare_weight_kg: '0.25',
    length_cm: '60',
    width_cm: '40',
    height_cm: '18',
    packs_per_pallet: '40',
    is_default: false,
  });

  return (
    <AppShell title={product.name} breadcrumbs={[{ label: 'Products', href: '/products' }, { label: product.sku }]}>
      <Head title={product.name} />
      <p className="text-[13px] text-[var(--color-text-muted-canvas)] tabular-nums">
        SKU: {product.sku} · HS: {product.hs_code || '-'} · Default price: {product.currency_code} {product.selling_price}/{product.uom_code}
      </p>

      <section className="space-y-3">
        <h2 className="text-[15px] font-semibold">Packaging configurations</h2>
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Label</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Net / Tare / Gross (kg)</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">L × W × H (cm)</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">CBM (exact)</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {packagings.length === 0 ? (
                <tr><td colSpan={4} className="py-6 px-4 text-center text-[var(--color-text-muted)]">No packaging options configured yet.</td></tr>
              ) : packagings.map((pk) => (
                <tr key={pk.id}>
                  <td className="py-2.5 px-4 font-medium">{pk.label}</td>
                  <td className="py-2.5 px-4 tabular-nums">{pk.net_weight_kg} / {pk.tare_weight_kg} / {pk.gross_weight_kg}</td>
                  <td className="py-2.5 px-4 tabular-nums">{pk.length_cm} × {pk.width_cm} × {pk.height_cm}</td>
                  <td className="py-2.5 px-4 tabular-nums font-medium">{pk.cbm}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      <section className="space-y-3 max-w-3xl">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Add packaging option</h2>
        <form onSubmit={(e) => { e.preventDefault(); form.post(`/products/${product.id}/packagings`, { onSuccess: () => form.reset('label') }); }} className="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div className="col-span-2">
            <Field id="pk_lbl" label="Label" required><Input id="pk_lbl" placeholder="25 kg PP Woven Bag" value={form.data.label} onChange={(e) => form.setData('label', e.target.value)} required /></Field>
          </div>
          <div className="col-span-2">
            <Field id="pk_type" label="Type">
              <Select id="pk_type" value={form.data.packaging_type_code} onChange={(e) => form.setData('packaging_type_code', e.target.value)}>
                {packaging_types.map((t) => <option key={t.code} value={t.code}>{t.name}</option>)}
              </Select>
            </Field>
          </div>
          <Field id="pk_net" label="Net (kg)" required><Input id="pk_net" type="number" step="0.0001" value={form.data.net_weight_kg} onChange={(e) => form.setData('net_weight_kg', e.target.value)} required /></Field>
          <Field id="pk_tare" label="Tare (kg)" required><Input id="pk_tare" type="number" step="0.0001" value={form.data.tare_weight_kg} onChange={(e) => form.setData('tare_weight_kg', e.target.value)} required /></Field>
          <Field id="pk_l" label="Length (cm)" required><Input id="pk_l" type="number" step="0.01" value={form.data.length_cm} onChange={(e) => form.setData('length_cm', e.target.value)} required /></Field>
          <Field id="pk_w" label="Width (cm)" required><Input id="pk_w" type="number" step="0.01" value={form.data.width_cm} onChange={(e) => form.setData('width_cm', e.target.value)} required /></Field>
          <Field id="pk_h" label="Height (cm)" required><Input id="pk_h" type="number" step="0.01" value={form.data.height_cm} onChange={(e) => form.setData('height_cm', e.target.value)} required /></Field>
          <Field id="pk_plt" label="Packs/pallet"><Input id="pk_plt" type="number" value={form.data.packs_per_pallet} onChange={(e) => form.setData('packs_per_pallet', e.target.value)} /></Field>
          <div className="col-span-2 flex items-end"><Button type="submit" disabled={form.processing}>Add packaging</Button></div>
        </form>
      </section>
    </AppShell>
  );
}
