import { Head, router } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface CalcResult {
  container_type: string;
  carton_count: number;
  cbm_per_carton: string;
  total_cbm: string;
  total_net_kg: string;
  total_tare_kg: string;
  total_gross_kg: string;
  estimated_pallets: number;
  volume_utilization_pct: string;
  weight_utilization_pct: string;
  recommendation: string;
  warnings: string[];
  disclaimer: string;
}

export default function ContainerCalculatorPage({
  containers,
  result,
}: {
  containers: string[];
  result: CalcResult | null;
}) {
  const [state, setState] = useState({
    container_type: result?.container_type ?? '20GP',
    cartons: String(result?.carton_count ?? 500),
    net_kg: '25',
    tare_kg: '0.25',
    length_cm: '60',
    width_cm: '40',
    height_cm: '18',
    cartons_per_pallet: '40',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    router.get('/calculators/container', state, { preserveState: true });
  };

  return (
    <AppShell title="Container & CBM calculator" breadcrumbs={[{ label: 'Container Calculator' }]}>
      <Head title="Container Calculator" />

      <form onSubmit={submit} className="grid grid-cols-2 sm:grid-cols-4 gap-3 max-w-4xl">
        <Field id="cc_type" label="Container type">
          <Select id="cc_type" value={state.container_type} onChange={(e) => setState({ ...state, container_type: e.target.value })}>
            {containers.map((c) => <option key={c} value={c}>{c}</option>)}
          </Select>
        </Field>
        <Field id="cc_qty" label="Cartons / bags">
          <Input id="cc_qty" type="number" min="1" value={state.cartons} onChange={(e) => setState({ ...state, cartons: e.target.value })} />
        </Field>
        <Field id="cc_net" label="Net / pack (kg)">
          <Input id="cc_net" type="number" step="0.0001" value={state.net_kg} onChange={(e) => setState({ ...state, net_kg: e.target.value })} />
        </Field>
        <Field id="cc_tare" label="Tare / pack (kg)">
          <Input id="cc_tare" type="number" step="0.0001" value={state.tare_kg} onChange={(e) => setState({ ...state, tare_kg: e.target.value })} />
        </Field>
        <Field id="cc_l" label="Length (cm)">
          <Input id="cc_l" type="number" step="0.01" value={state.length_cm} onChange={(e) => setState({ ...state, length_cm: e.target.value })} />
        </Field>
        <Field id="cc_w" label="Width (cm)">
          <Input id="cc_w" type="number" step="0.01" value={state.width_cm} onChange={(e) => setState({ ...state, width_cm: e.target.value })} />
        </Field>
        <Field id="cc_h" label="Height (cm)">
          <Input id="cc_h" type="number" step="0.01" value={state.height_cm} onChange={(e) => setState({ ...state, height_cm: e.target.value })} />
        </Field>
        <Field id="cc_plt" label="Packs / pallet">
          <Input id="cc_plt" type="number" value={state.cartons_per_pallet} onChange={(e) => setState({ ...state, cartons_per_pallet: e.target.value })} />
        </Field>
        <div className="col-span-2 sm:col-span-4">
          <Button type="submit">Calculate estimate</Button>
        </div>
      </form>

      {result ? (
        <section className="space-y-4 max-w-4xl border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 className="text-[15px] font-semibold">Estimate summary ({result.container_type})</h2>
            <StatusTag tone={result.warnings.length > 0 ? 'warning' : 'success'} label={result.recommendation} />
          </div>
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4 text-[13px]">
            <div><p className="text-[var(--color-text-muted)]">Total CBM</p><p className="text-[18px] font-semibold tabular-nums">{result.total_cbm}</p></div>
            <div><p className="text-[var(--color-text-muted)]">Gross weight (kg)</p><p className="text-[18px] font-semibold tabular-nums">{result.total_gross_kg}</p></div>
            <div><p className="text-[var(--color-text-muted)]">Volume util.</p><p className="text-[18px] font-semibold tabular-nums">{result.volume_utilization_pct}%</p></div>
            <div><p className="text-[var(--color-text-muted)]">Weight util.</p><p className="text-[18px] font-semibold tabular-nums">{result.weight_utilization_pct}%</p></div>
          </div>
          {result.warnings.map((w) => (
            <p key={w} role="alert" className="text-[13px] font-medium text-[var(--color-warning)]">{w}</p>
          ))}
          <p className="text-[12px] text-[var(--color-text-muted)] border-t border-[var(--color-border)] pt-3">{result.disclaimer}</p>
        </section>
      ) : null}
    </AppShell>
  );
}
