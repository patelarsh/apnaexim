import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface Paginated<T> {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
}

const TABS = [
  { id: 'locations', label: 'Ports, Airports & ICDs' },
  { id: 'countries', label: 'Countries' },
  { id: 'currencies', label: 'Currencies' },
  { id: 'exchange_rates', label: 'Exchange Rates' },
  { id: 'hs_codes', label: 'HS / ITC-HS / HSN' },
  { id: 'uoms', label: 'UOMs' },
  { id: 'records', label: 'Incoterms, Containers & Categories' },
];

export default function MastersIndex({
  tab,
  search,
  rows,
  master_types,
  currencies,
}: {
  tab: string;
  search: string;
  type_filter: string;
  rows: Paginated<Record<string, unknown>>;
  master_types: string[];
  countries: { code: string; name: string }[];
  currencies: { code: string; name: string; symbol: string }[];
}) {
  const fxForm = useForm({
    base_currency: 'USD',
    quote_currency: 'INR',
    rate: '',
    effective_date: new Date().toISOString().slice(0, 10),
    source_reference: 'Manual RBI/bank reference',
  });

  const hsForm = useForm({
    scheme: 'ITC-HS',
    code: '',
    description: '',
    source_reference: 'CBIC / DGFT schedule (verify before filing)',
    effective_from: '',
  });

  const recForm = useForm({
    record_type: 'expense_category',
    code: '',
    name: '',
    description: '',
  });

  const submitSearch = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const formData = new FormData(e.currentTarget);
    const q = String(formData.get('q') ?? '');
    router.get('/masters', { tab, q }, { preserveState: true });
  };

  return (
    <AppShell title="Master data" breadcrumbs={[{ label: 'Master Data' }]}>
      <Head title="Master Data" />

      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex flex-wrap gap-1.5" role="tablist" aria-label="Master data categories">
          {TABS.map((t) => (
            <Link
              key={t.id}
              href={`/masters?tab=${t.id}`}
              role="tab"
              aria-selected={tab === t.id}
              className={`inline-flex min-h-[34px] items-center rounded-[6px] border px-3 text-[13px] font-medium ${
                tab === t.id
                  ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-fg)]'
                  : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]'
              }`}
            >
              {t.label}
            </Link>
          ))}
        </div>
        <a
          href={`/masters/export?tab=${encodeURIComponent(tab)}`}
          className="inline-flex min-h-[36px] items-center gap-1.5 rounded-[6px] border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[13px] font-medium text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
        >
          <Download className="h-3.5 w-3.5" aria-hidden="true" />
          <span>Export CSV</span>
        </a>
      </div>

      <p className="text-[12px] text-[var(--color-text-muted-canvas)] border-l-2 border-[var(--color-border-control)] pl-3">
        Platform-managed starter records use verified ISO/ICC/UN standards (global read-only). No live exchange rates or statutory tariff rates are fabricated. Add organization-specific records below.
      </p>

      <form onSubmit={submitSearch} className="flex flex-wrap gap-2 max-w-md">
        <div className="flex-1 min-w-[200px]">
          <Input name="q" defaultValue={search} placeholder="Search code, name, or description..." aria-label="Search master records" />
        </div>
        <Button type="submit" size="sm" variant="outline">
          <Search className="h-3.5 w-3.5" aria-hidden="true" />
          <span>Filter</span>
        </Button>
      </form>

      <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
        <table className="w-full text-left border-collapse text-[13px]">
          <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
            <tr>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Code / Pair</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Name / Description</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Type / Meta</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Scope</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--color-border)]">
            {rows.data.length === 0 ? (
              <tr>
                <td colSpan={4} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                  No records match this view.
                </td>
              </tr>
            ) : (
              rows.data.map((r, idx) => {
                const isTenant = Boolean(r.tenant_id);
                const code =
                  tab === 'exchange_rates'
                    ? `${String(r.base_currency)}/${String(r.quote_currency)}`
                    : String(r.code ?? '');
                const name =
                  tab === 'exchange_rates'
                    ? `Rate ${String(r.rate)} (${String(r.effective_date)})`
                    : String(r.name ?? r.description ?? '');
                const meta =
                  tab === 'locations'
                    ? `${String(r.location_type)} · ${String(r.country_code)}`
                    : tab === 'hs_codes'
                      ? String(r.scheme)
                      : tab === 'uoms'
                        ? `${String(r.category)} (x${String(r.conversion_factor)} ${String(r.base_uom_code)})`
                        : tab === 'records'
                          ? String(r.record_type)
                          : tab === 'currencies'
                            ? `${String(r.symbol)} (${String(r.decimal_places)} dec)`
                            : String(r.source_reference ?? r.iso3 ?? '-');
                return (
                  <tr key={String(r.id ?? r.code ?? idx)}>
                    <td className="py-2.5 px-4 font-mono tabular-nums">{code}</td>
                    <td className="py-2.5 px-4 font-medium">{name}</td>
                    <td className="py-2.5 px-4 text-[var(--color-text-muted)]">{meta}</td>
                    <td className="py-2.5 px-4">
                      <StatusTag tone={isTenant ? 'success' : 'neutral'} label={isTenant ? 'Tenant' : 'Global'} />
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
      </div>

      {rows.last_page > 1 ? (
        <div className="flex items-center justify-between text-[12px] text-[var(--color-text-muted-canvas)]">
          <span>
            Page {rows.current_page} of {rows.last_page} ({rows.total} total)
          </span>
          <div className="flex gap-2">
            {rows.current_page > 1 ? (
              <Link href={`/masters?tab=${tab}&q=${encodeURIComponent(search)}&page=${rows.current_page - 1}`}>
                <Button size="sm" variant="outline">Previous</Button>
              </Link>
            ) : null}
            {rows.current_page < rows.last_page ? (
              <Link href={`/masters?tab=${tab}&q=${encodeURIComponent(search)}&page=${rows.current_page + 1}`}>
                <Button size="sm" variant="outline">Next</Button>
              </Link>
            ) : null}
          </div>
        </div>
      ) : null}

      {tab === 'exchange_rates' ? (
        <section className="space-y-3 max-w-3xl pt-2">
          <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Add tenant exchange rate</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              fxForm.post('/masters/exchange-rates', { onSuccess: () => fxForm.reset('rate') });
            }}
            className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"
          >
            <Field id="fx_base" label="Base currency" error={fxForm.errors.base_currency} required>
              <Select id="fx_base" value={fxForm.data.base_currency} onChange={(e) => fxForm.setData('base_currency', e.target.value)}>
                {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
              </Select>
            </Field>
            <Field id="fx_quote" label="Quote currency" error={fxForm.errors.quote_currency} required>
              <Select id="fx_quote" value={fxForm.data.quote_currency} onChange={(e) => fxForm.setData('quote_currency', e.target.value)}>
                {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
              </Select>
            </Field>
            <Field id="fx_rate" label="Rate" error={fxForm.errors.rate} required>
              <Input id="fx_rate" type="number" step="0.000001" className="tabular-nums" value={fxForm.data.rate} onChange={(e) => fxForm.setData('rate', e.target.value)} required />
            </Field>
            <Field id="fx_date" label="Effective date" error={fxForm.errors.effective_date} required>
              <Input id="fx_date" type="date" value={fxForm.data.effective_date} onChange={(e) => fxForm.setData('effective_date', e.target.value)} required />
            </Field>
            <div className="sm:col-span-2">
              <Field id="fx_src" label="Source reference" error={fxForm.errors.source_reference} required>
                <Input id="fx_src" value={fxForm.data.source_reference} onChange={(e) => fxForm.setData('source_reference', e.target.value)} required />
              </Field>
            </div>
            <div><Button type="submit" disabled={fxForm.processing}>Save rate</Button></div>
          </form>
        </section>
      ) : null}

      {tab === 'hs_codes' ? (
        <section className="space-y-3 max-w-3xl pt-2">
          <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Add tenant HS / ITC-HS / HSN code</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              hsForm.post('/masters/hs-codes', { onSuccess: () => hsForm.reset('code', 'description') });
            }}
            className="grid grid-cols-1 sm:grid-cols-3 gap-4"
          >
            <Field id="hs_scheme" label="Scheme" required>
              <Select id="hs_scheme" value={hsForm.data.scheme} onChange={(e) => hsForm.setData('scheme', e.target.value)}>
                <option value="HS">HS</option>
                <option value="ITC-HS">ITC-HS</option>
                <option value="HSN">HSN</option>
              </Select>
            </Field>
            <Field id="hs_code" label="Code" error={hsForm.errors.code} required>
              <Input id="hs_code" value={hsForm.data.code} onChange={(e) => hsForm.setData('code', e.target.value)} placeholder="090931" required />
            </Field>
            <Field id="hs_eff" label="Effective from">
              <Input id="hs_eff" type="date" value={hsForm.data.effective_from} onChange={(e) => hsForm.setData('effective_from', e.target.value)} />
            </Field>
            <div className="sm:col-span-3">
              <Field id="hs_desc" label="Description" error={hsForm.errors.description} required>
                <Input id="hs_desc" value={hsForm.data.description} onChange={(e) => hsForm.setData('description', e.target.value)} required />
              </Field>
            </div>
            <div className="sm:col-span-3">
              <Field id="hs_src" label="Source reference" error={hsForm.errors.source_reference} required>
                <Input id="hs_src" value={hsForm.data.source_reference} onChange={(e) => hsForm.setData('source_reference', e.target.value)} required />
              </Field>
            </div>
            <div><Button type="submit" disabled={hsForm.processing}>Add code</Button></div>
          </form>
        </section>
      ) : null}

      {tab === 'records' ? (
        <section className="space-y-3 max-w-3xl pt-2">
          <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Add tenant master record</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              recForm.post('/masters/records', { onSuccess: () => recForm.reset('code', 'name', 'description') });
            }}
            className="grid grid-cols-1 sm:grid-cols-3 gap-4"
          >
            <Field id="rec_type" label="Category" required>
              <Select id="rec_type" value={recForm.data.record_type} onChange={(e) => recForm.setData('record_type', e.target.value)}>
                {master_types.map((m) => <option key={m} value={m}>{m}</option>)}
              </Select>
            </Field>
            <Field id="rec_code" label="Code" error={recForm.errors.code} required>
              <Input id="rec_code" value={recForm.data.code} onChange={(e) => recForm.setData('code', e.target.value.toUpperCase())} required />
            </Field>
            <Field id="rec_name" label="Name" error={recForm.errors.name} required>
              <Input id="rec_name" value={recForm.data.name} onChange={(e) => recForm.setData('name', e.target.value)} required />
            </Field>
            <div><Button type="submit" disabled={recForm.processing}>Save record</Button></div>
          </form>
        </section>
      ) : null}
    </AppShell>
  );
}
