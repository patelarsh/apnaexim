import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChevronDown, Download, Kanban, List, Plus, Search } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Drawer } from '@/components/ui/Drawer';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { handleEnterNextField } from '@/lib/keyboard';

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
  const [viewMode, setViewMode] = useState<'list' | 'pipeline'>('list');
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [showOptional, setShowOptional] = useState(false);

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

  const submitPartner = (e: FormEvent) => {
    e.preventDefault();
    form.post('/partners', {
      onSuccess: () => {
        form.reset();
        setDrawerOpen(false);
      },
    });
  };

  return (
    <AppShell title="Contacts & CRM" breadcrumbs={[{ label: 'Contacts' }]}>
      <Head title="Contacts & CRM — ApnaExim" />

      {/* Top Toolbar */}
      <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
        <form onSubmit={applyFilter} className="flex flex-wrap items-center gap-2">
          <Input name="q" defaultValue={search} placeholder="Search company, email, tax ID..." className="w-60" aria-label="Search partners" />
          <Select name="role" defaultValue={role_filter} className="w-44" aria-label="Filter by partner role">
            <option value="">All roles</option>
            {available_roles.map((r) => <option key={r} value={r}>{r.replace(/_/g, ' ')}</option>)}
          </Select>
          <Button type="submit" size="sm" variant="secondary">
            <Search className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Filter</span>
          </Button>
        </form>

        <div className="flex flex-wrap items-center gap-2">
          <div className="inline-flex rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] p-0.5 text-[12px]">
            <button
              type="button"
              onClick={() => setViewMode('list')}
              className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-[5px] font-medium transition-colors ${viewMode === 'list' ? 'bg-[var(--color-surface)] text-[var(--color-text)] shadow-2xs' : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]'}`}
            >
              <List className="h-3.5 w-3.5" /> List
            </button>
            <button
              type="button"
              onClick={() => setViewMode('pipeline')}
              className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-[5px] font-medium transition-colors ${viewMode === 'pipeline' ? 'bg-[var(--color-surface)] text-[var(--color-text)] shadow-2xs' : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]'}`}
            >
              <Kanban className="h-3.5 w-3.5" /> Pipeline
            </button>
          </div>
          <a
            href="/partners/export"
            className="inline-flex min-h-[34px] items-center gap-1.5 rounded-md border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[12.5px] font-medium hover:bg-[var(--color-surface-subtle)]"
          >
            <Download className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Export CSV</span>
          </a>
          <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
            <Plus className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Add Partner</span>
          </Button>
        </div>
      </div>

      {/* Pipeline or Table View */}
      {viewMode === 'pipeline' ? (
        <div className="grid grid-cols-1 md:grid-cols-4 gap-3">
          {(['lead', 'prospect', 'active', 'inactive'] as const).map((stage) => {
            const stageRows = partners.data.filter((p) => (p.lead_status || 'active') === stage);
            return (
              <div key={stage} className="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)] space-y-2.5">
                <div className="flex items-center justify-between text-[11.5px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                  <span>{stage}</span>
                  <span className="font-mono px-1.5 py-0.5 rounded bg-[var(--color-bg)]">{stageRows.length}</span>
                </div>
                <div className="space-y-2">
                  {stageRows.map((p) => (
                    <div key={p.id} className="rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] p-2.5 space-y-1.5 hover:border-[var(--color-accent)] transition-colors">
                      <Link href={`/partners/${p.id}`} className="text-[13px] font-semibold text-[var(--color-accent)] hover:underline block">
                        {p.company_name}
                      </Link>
                      <div className="text-[11.5px] text-[var(--color-text-muted)]">
                        {p.country_code} · {p.preferred_currency}
                      </div>
                      <div className="flex gap-3 pt-1 text-[11.5px]">
                        <Link href="/documents/create?type=commercial_invoice" className="text-[var(--color-accent)] font-medium hover:underline">+ Invoice</Link>
                        <Link href="/documents/create?type=quotation" className="text-[var(--color-text-muted)] hover:underline">+ Quote</Link>
                      </div>
                    </div>
                  ))}
                  {stageRows.length === 0 && (
                    <div className="text-[12px] text-[var(--color-text-muted)] py-6 text-center">No contacts in {stage}</div>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      ) : (
        <div className="overflow-x-auto rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)] text-[11.5px] uppercase tracking-[0.04em] text-[var(--color-text-muted)]">
              <tr>
                <th className="py-2.5 px-4 font-medium">Company</th>
                <th className="py-2.5 px-4 font-medium">Roles</th>
                <th className="py-2.5 px-4 font-medium">Country</th>
                <th className="py-2.5 px-4 font-medium">Currency</th>
                <th className="py-2.5 px-4 font-medium">Status</th>
                <th className="py-2.5 px-4 font-medium text-right">Quick Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {partners.data.length === 0 ? (
                <tr>
                  <td colSpan={6} className="py-10 px-4 text-center text-[var(--color-text-muted)]">
                    <p className="mb-2">No business partners added yet.</p>
                    <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                      <Plus className="h-3.5 w-3.5" /> Add your first partner
                    </Button>
                  </td>
                </tr>
              ) : (
                partners.data.map((p) => (
                  <tr key={p.id} className="hover:bg-[var(--color-surface-subtle)] transition-colors">
                    <td className="py-2.5 px-4 font-medium">
                      <Link href={`/partners/${p.id}`} className="inline-flex items-center gap-2.5 text-[var(--color-text)] hover:text-[var(--color-accent)]">
                        <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-surface-subtle)] text-[11px] font-semibold text-[var(--color-primary)]">
                          {p.company_name.slice(0, 2).toUpperCase()}
                        </span>
                        <span className="font-semibold text-[var(--color-accent)] hover:underline">{p.company_name}</span>
                      </Link>
                    </td>
                    <td className="py-2.5 px-4 text-[var(--color-text-muted)] capitalize">{p.roles.map((r) => r.replace(/_/g, ' ')).join(', ')}</td>
                    <td className="py-2.5 px-4 font-mono">{p.country_code}</td>
                    <td className="py-2.5 px-4 font-mono">{p.preferred_currency}</td>
                    <td className="py-2.5 px-4"><StatusTag tone={p.lead_status === 'active' ? 'success' : 'neutral'} label={p.lead_status} /></td>
                    <td className="py-2.5 px-4 text-right whitespace-nowrap space-x-3 text-[12px]">
                      <Link href="/documents/create?type=commercial_invoice" className="font-medium text-[var(--color-accent)] hover:underline">+ Invoice</Link>
                      <Link href="/documents/create?type=quotation" className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">+ Quote</Link>
                      <Link href={`/partners/${p.id}`} className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">Open</Link>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      )}

      {/* Slide-Over Add Partner Drawer */}
      <Drawer
        open={drawerOpen}
        onClose={() => setDrawerOpen(false)}
        title="Add business partner"
        subtitle="Start with essential company details. Tax and payment terms are optional."
        footer={
          <>
            <Button type="button" variant="ghost" onClick={() => setDrawerOpen(false)}>Cancel</Button>
            <Button type="submit" form="add-partner-form" disabled={form.processing}>
              {form.processing ? 'Saving...' : 'Create partner'}
            </Button>
          </>
        }
      >
        <form id="add-partner-form" onKeyDown={handleEnterNextField} onSubmit={submitPartner} className="space-y-4">
          <Field id="bp_company" label="Company name" error={form.errors.company_name} required>
            <Input id="bp_company" value={form.data.company_name} onChange={(e) => form.setData('company_name', e.target.value)} placeholder="e.g. Al Noor Spice Trading LLC" required />
          </Field>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Field id="bp_country" label="Country" required>
              <Select id="bp_country" value={form.data.country_code} onChange={(e) => form.setData('country_code', e.target.value)}>
                {countries.map((c) => <option key={c.code} value={c.code}>{c.name}</option>)}
              </Select>
            </Field>
            <Field id="bp_curr" label="Preferred currency" required>
              <Select id="bp_curr" value={form.data.preferred_currency} onChange={(e) => form.setData('preferred_currency', e.target.value)}>
                {currencies.map((c) => <option key={c.code} value={c.code}>{c.code}</option>)}
              </Select>
            </Field>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Field id="bp_email" label="Contact email" error={form.errors.email}>
              <Input id="bp_email" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} placeholder="procurement@buyer.com" />
            </Field>
            <Field id="bp_status" label="Relationship status" required>
              <Select id="bp_status" value={form.data.lead_status} onChange={(e) => form.setData('lead_status', e.target.value)}>
                <option value="lead">Lead</option>
                <option value="prospect">Prospect</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
              </Select>
            </Field>
          </div>

          <fieldset className="space-y-2 rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
            <legend className="text-[12px] font-semibold px-1 text-[var(--color-text)]">Partner roles</legend>
            <div className="flex flex-wrap gap-2">
              {available_roles.map((r) => (
                <label key={r} className="inline-flex min-h-[30px] items-center gap-1.5 rounded-md border border-[var(--color-border)] bg-[var(--color-surface)] px-2.5 text-[12px] cursor-pointer">
                  <input type="checkbox" checked={form.data.roles.includes(r)} onChange={() => toggleRole(r)} className="h-3.5 w-3.5 accent-[var(--color-accent)]" />
                  <span className="capitalize">{r.replace(/_/g, ' ')}</span>
                </label>
              ))}
            </div>
          </fieldset>

          <div className="pt-1">
            <button
              type="button"
              onClick={() => setShowOptional((v) => !v)}
              className="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-[var(--color-accent)] hover:underline"
            >
              <ChevronDown className={`h-3.5 w-3.5 transition-transform ${showOptional ? 'rotate-180' : ''}`} />
              <span>{showOptional ? 'Hide legal, tax & payment terms' : 'Add legal, tax & payment terms (optional)'}</span>
            </button>

            {showOptional ? (
              <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
                <Field id="bp_legal" label="Legal name" error={form.errors.legal_name}>
                  <Input id="bp_legal" value={form.data.legal_name} onChange={(e) => form.setData('legal_name', e.target.value)} />
                </Field>
                <Field id="bp_phone" label="Phone">
                  <Input id="bp_phone" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                </Field>
                <Field id="bp_tax" label="Tax / VAT / GST ID">
                  <Input id="bp_tax" value={form.data.tax_id} onChange={(e) => form.setData('tax_id', e.target.value)} />
                </Field>
                <Field id="bp_terms" label="Payment terms">
                  <Input id="bp_terms" value={form.data.payment_terms} onChange={(e) => form.setData('payment_terms', e.target.value)} />
                </Field>
              </div>
            ) : null}
          </div>
        </form>
      </Drawer>
    </AppShell>
  );
}
