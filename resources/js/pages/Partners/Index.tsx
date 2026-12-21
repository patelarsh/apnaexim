import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface PartnerRow {
  id: string;
  company_name: string;
  legal_name: string | null;
  country_code: string;
  email: string | null;
  phone: string | null;
  preferred_currency: string;
  lead_status: string;
  roles: string[];
}

export default function PartnersIndex({
  partners,
  search,
  role_filter,
  available_roles,
  countries,
  currencies,
}: {
  partners: { data: PartnerRow[]; current_page: number; last_page: number; total: number };
  search: string;
  role_filter: string;
  available_roles: string[];
  countries: { code: string; name: string }[];
  currencies: { code: string; name: string }[];
}) {
  const form = useForm<{
    company_name: string;
    legal_name: string;
    country_code: string;
    email: string;
    phone: string;
    tax_id: string;
    preferred_currency: string;
    payment_terms: string;
    credit_limit: string;
    lead_status: string;
    roles: string[];
    bank_details: string;
  }>({
    company_name: '',
    legal_name: '',
    country_code: 'AE',
    email: '',
    phone: '',
    tax_id: '',
    preferred_currency: 'USD',
    payment_terms: 'TT 30% Advance, 70% BL',
    credit_limit: '',
    lead_status: 'active',
    roles: ['buyer'],
    bank_details: '',
  });

  const toggleRole = (code: string) => {
    form.setData('roles', form.data.roles.includes(code) ? form.data.roles.filter((r) => r !== code) : [...form.data.roles, code]);
  };

  const applyFilter = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    const fd = new FormData(e.currentTarget);
    router.get('/partners', { q: String(fd.get('q') ?? ''), role: String(fd.get('role') ?? '') }, { preserveState: true });
  };

  return (
    <AppShell title="Business partners (CRM)" breadcrumbs={[{ label: 'Partners' }]}>
      <Head title="Business Partners" />

      <div className="flex flex-wrap items-center justify-between gap-2">
        <form onSubmit={applyFilter} className="flex flex-wrap gap-2">
          <Input name="q" defaultValue={search} placeholder="Search company, email, tax ID..." className="w-60" aria-label="Search partners" />
          <Select name="role" defaultValue={role_filter} className="w-44" aria-label="Filter by partner role">
            <option value="">All roles</option>
            {available_roles.map((r) => <option key={r} value={r}>{r.replace(/_/g, ' ')}</option>)}
          </Select>
          <Button type="submit" size="sm" variant="outline">
            <Search className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Filter</span>
          </Button>
        </form>
        <a
          href="/partners/export"
          className="inline-flex min-h-[36px] items-center gap-1.5 rounded-[6px] border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
        >
          <Download className="h-3.5 w-3.5" aria-hidden="true" />
          <span>Export CSV</span>
        </a>
      </div>

      <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
        <table className="w-full text-left border-collapse text-[13px]">
          <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
            <tr>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Company</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Roles</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Country</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Currency</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--color-border)]">
            {partners.data.length === 0 ? (
              <tr>
                <td colSpan={5} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                  No business partners added yet. Create your first buyer, supplier, or forwarder below.
                </td>
              </tr>
            ) : (
              partners.data.map((p) => (
                <tr key={p.id} className="hover:bg-[var(--color-surface-subtle)]">
                  <td className="py-2.5 px-4 font-medium">
                    <Link href={`/partners/${p.id}`} className="text-[var(--color-accent)] hover:underline">
                      {p.company_name}
                    </Link>
                  </td>
                  <td className="py-2.5 px-4 text-[var(--color-text-muted)]">{p.roles.map((r) => r.replace(/_/g, ' ')).join(', ')}</td>
                  <td className="py-2.5 px-4 font-mono">{p.country_code}</td>
                  <td className="py-2.5 px-4 font-mono">{p.preferred_currency}</td>
                  <td className="py-2.5 px-4"><StatusTag tone={p.lead_status === 'active' ? 'success' : 'neutral'} label={p.lead_status} /></td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      <section className="space-y-4 max-w-4xl pt-2">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Add business partner</h2>
        <form
          onSubmit={(e) => {
            e.preventDefault();
            form.post('/partners');
          }}
          className="space-y-4"
        >
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <Field id="bp_company" label="Company name" error={form.errors.company_name} required>
              <Input id="bp_company" value={form.data.company_name} onChange={(e) => form.setData('company_name', e.target.value)} required />
            </Field>
            <Field id="bp_legal" label="Legal name" error={form.errors.legal_name}>
              <Input id="bp_legal" value={form.data.legal_name} onChange={(e) => form.setData('legal_name', e.target.value)} />
            </Field>
            <Field id="bp_country" label="Country" required>
              <Select id="bp_country" value={form.data.country_code} onChange={(e) => form.setData('country_code', e.target.value)}>
                {countries.map((c) => <option key={c.code} value={c.code}>{c.name}</option>)}
              </Select>
            </Field>
            <Field id="bp_email" label="Email" error={form.errors.email}>
              <Input id="bp_email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
            </Field>
            <Field id="bp_phone" label="Phone">
              <Input id="bp_phone" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
            </Field>
            <Field id="bp_tax" label="Tax / VAT / GST ID">
              <Input id="bp_tax" value={form.data.tax_id} onChange={(e) => form.setData('tax_id', e.target.value)} />
            </Field>
            <Field id="bp_curr" label="Preferred currency" required>
              <Select id="bp_curr" value={form.data.preferred_currency} onChange={(e) => form.setData('preferred_currency', e.target.value)}>
                {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
              </Select>
            </Field>
            <Field id="bp_status" label="Relationship status" required>
              <Select id="bp_status" value={form.data.lead_status} onChange={(e) => form.setData('lead_status', e.target.value)}>
                <option value="lead">Lead</option>
                <option value="prospect">Prospect</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </Select>
            </Field>
            <Field id="bp_terms" label="Payment terms">
              <Input id="bp_terms" value={form.data.payment_terms} onChange={(e) => form.setData('payment_terms', e.target.value)} />
            </Field>
          </div>
          <fieldset className="space-y-2 border border-[var(--color-border)] rounded-[6px] p-3">
            <legend className="text-[12px] font-semibold px-1">Partner roles (select one or more)</legend>
            <div className="flex flex-wrap gap-2">
              {available_roles.map((r) => (
                <label key={r} className="inline-flex min-h-[32px] items-center gap-2 rounded-[4px] border border-[var(--color-border)] px-2.5 text-[12px]">
                  <input type="checkbox" checked={form.data.roles.includes(r)} onChange={() => toggleRole(r)} className="h-4 w-4 accent-[var(--color-accent)]" />
                  <span>{r.replace(/_/g, ' ')}</span>
                </label>
              ))}
            </div>
          </fieldset>
          <Button type="submit" disabled={form.processing}>{form.processing ? 'Saving...' : 'Create partner'}</Button>
        </form>
      </section>
    </AppShell>
  );
}
