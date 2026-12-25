import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChevronDown, Download, Kanban, List, Plus, Search } from 'lucide-react';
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
  StatusTag,
  type DataColumn,
} from '@/components/ui';
import { AppShell } from '@/layouts/AppShell';
import { handleEnterNextField } from '@/lib/keyboard';
import { cn } from '@/lib/utils';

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

  const columns = useMemo<DataColumn<PartnerRow>[]>(
    () => [
      {
        key: 'company_name',
        header: 'Company',
        sortValue: (p) => p.company_name,
        cell: (p) => (
          <Link href={`/partners/${p.id}`} className="inline-flex items-center gap-2.5 text-[var(--color-text)]">
            <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--color-surface-subtle)] text-[11px] font-semibold text-[var(--color-primary)]">
              {p.company_name.slice(0, 2).toUpperCase()}
            </span>
            <span className="font-semibold text-[var(--color-accent-text)] hover:underline">{p.company_name}</span>
          </Link>
        ),
      },
      {
        key: 'roles',
        header: 'Roles',
        sortValue: (p) => p.roles.join(', '),
        hideOnMobile: true,
        cell: (p) => (
          <span className="capitalize text-[var(--color-text-muted)]">
            {p.roles.map((r) => r.replace(/_/g, ' ')).join(', ')}
          </span>
        ),
      },
      {
        key: 'country_code',
        header: 'Country',
        sortValue: (p) => p.country_code,
        cell: (p) => <span className="font-mono text-[12px]">{p.country_code}</span>,
      },
      {
        key: 'preferred_currency',
        header: 'Currency',
        sortValue: (p) => p.preferred_currency,
        hideOnMobile: true,
        cell: (p) => <span className="font-mono text-[12px]">{p.preferred_currency}</span>,
      },
      {
        key: 'lead_status',
        header: 'Status',
        sortValue: (p) => p.lead_status,
        cell: (p) => <StatusTag tone={p.lead_status === 'active' ? 'success' : 'neutral'} label={p.lead_status} />,
      },
      {
        key: 'actions',
        header: 'Quick Actions',
        align: 'right',
        cell: (p) => (
          <div className="inline-flex items-center justify-end gap-3 whitespace-nowrap text-[12px]">
            <Link href="/documents/create?type=commercial_invoice" className="font-medium text-[var(--color-accent-text)] hover:underline">
              + Invoice
            </Link>
            <Link href="/documents/create?type=quotation" className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">
              + Quote
            </Link>
            <Link href={`/partners/${p.id}`} className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">
              Open
            </Link>
          </div>
        ),
      },
    ],
    [],
  );

  return (
    <AppShell title="Contacts & CRM" breadcrumbs={[{ label: 'Contacts' }]}>
      <Head title="Contacts & CRM — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="CRM"
          title="Business Partners"
          description={`${partners.total} buyer${partners.total === 1 ? '' : 's'}, supplier${partners.total === 1 ? '' : 's'}, and trade contact${partners.total === 1 ? '' : 's'}.`}
          actions={
            <>
              <a
                href="/partners/export"
                className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[12.5px] font-medium text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
              >
                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Export CSV</span>
              </a>
              <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Add Partner</span>
              </Button>
            </>
          }
        />

        {/* Compact Filter + View Mode Bar */}
        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
          <form onSubmit={applyFilter} className="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_auto_auto] gap-2 flex-1 max-w-2xl">
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-text-muted)]" aria-hidden="true" />
              <Input name="q" defaultValue={search} placeholder="Search company, email, tax ID..." className="pl-8" aria-label="Search partners" />
            </div>
            <Select name="role" defaultValue={role_filter} className="sm:w-44" aria-label="Filter by partner role">
              <option value="">All roles</option>
              {available_roles.map((r) => (
                <option key={r} value={r}>
                  {r.replace(/_/g, ' ')}
                </option>
              ))}
            </Select>
            <Button type="submit" size="sm" variant="secondary" className="min-h-[38px]">
              <Search className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Filter</span>
            </Button>
          </form>

          <div className="inline-flex self-start lg:self-auto rounded-lg border border-[var(--color-border)] bg-[var(--color-surface-subtle)] p-1 text-[12px]">
            <button
              type="button"
              onClick={() => setViewMode('list')}
              className={cn(
                'inline-flex items-center gap-1.5 px-3 py-1 rounded-md font-medium transition-colors',
                viewMode === 'list'
                  ? 'bg-[var(--color-surface)] text-[var(--color-text)] shadow-xs'
                  : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]',
              )}
            >
              <List className="h-3.5 w-3.5" aria-hidden="true" /> List
            </button>
            <button
              type="button"
              onClick={() => setViewMode('pipeline')}
              className={cn(
                'inline-flex items-center gap-1.5 px-3 py-1 rounded-md font-medium transition-colors',
                viewMode === 'pipeline'
                  ? 'bg-[var(--color-surface)] text-[var(--color-text)] shadow-xs'
                  : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]',
              )}
            >
              <Kanban className="h-3.5 w-3.5" aria-hidden="true" /> Pipeline
            </button>
          </div>
        </div>

        {/* Pipeline or DataTable View */}
        {viewMode === 'pipeline' ? (
          <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3">
            {(['lead', 'prospect', 'active', 'inactive'] as const).map((stage) => {
              const stageRows = partners.data.filter((p) => (p.lead_status || 'active') === stage);
              return (
                <div
                  key={stage}
                  className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)] space-y-2.5"
                >
                  <div className="flex items-center justify-between text-[11.5px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                    <span>{stage}</span>
                    <span className="font-mono px-1.5 py-0.5 rounded bg-[var(--color-bg)]">{stageRows.length}</span>
                  </div>
                  <div className="space-y-2">
                    {stageRows.map((p) => (
                      <div
                        key={p.id}
                        className="rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]/60 p-3 space-y-1.5 hover:border-[var(--color-accent)] transition-colors"
                      >
                        <Link href={`/partners/${p.id}`} className="text-[13px] font-semibold text-[var(--color-accent-text)] hover:underline block">
                          {p.company_name}
                        </Link>
                        <div className="text-[11.5px] text-[var(--color-text-muted)]">
                          {p.country_code} · {p.preferred_currency}
                        </div>
                        <div className="flex gap-3 pt-1 text-[11.5px]">
                          <Link href="/documents/create?type=commercial_invoice" className="text-[var(--color-accent-text)] font-medium hover:underline">
                            + Invoice
                          </Link>
                          <Link href="/documents/create?type=quotation" className="text-[var(--color-text-muted)] hover:underline">
                            + Quote
                          </Link>
                        </div>
                      </div>
                    ))}
                    {stageRows.length === 0 && (
                      <div className="text-[12px] text-[var(--color-text-muted)] py-6 text-center">
                        No contacts in {stage}
                      </div>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <DataTable
            rows={partners.data}
            columns={columns}
            getRowKey={(p) => p.id}
            emptyState={
              <EmptyState
                title="No business partners added yet"
                description="Add buyers, suppliers, and agents to issue quotations and export invoices."
                action={
                  <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Add your first partner</span>
                  </Button>
                }
              />
            }
            mobileCard={(p) => (
              <div className="space-y-2">
                <div className="flex items-start justify-between gap-2">
                  <div className="flex items-center gap-2.5 min-w-0">
                    <span className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[var(--color-surface-subtle)] text-[11px] font-semibold text-[var(--color-primary)]">
                      {p.company_name.slice(0, 2).toUpperCase()}
                    </span>
                    <div className="min-w-0">
                      <Link href={`/partners/${p.id}`} className="block truncate text-[14px] font-semibold text-[var(--color-accent-text)]">
                        {p.company_name}
                      </Link>
                      <p className="text-[12px] text-[var(--color-text-muted)] capitalize truncate">
                        {p.roles.map((r) => r.replace(/_/g, ' ')).join(', ')}
                      </p>
                    </div>
                  </div>
                  <StatusTag tone={p.lead_status === 'active' ? 'success' : 'neutral'} label={p.lead_status} />
                </div>
                <div className="flex items-center justify-between pt-0.5 text-[12px] text-[var(--color-text-muted)]">
                  <span className="font-mono">
                    {p.country_code} · {p.preferred_currency}
                  </span>
                  <div className="flex items-center gap-3 shrink-0">
                    <Link href="/documents/create?type=commercial_invoice" className="font-semibold text-[var(--color-accent-text)]">
                      + Invoice
                    </Link>
                    <Link href={`/partners/${p.id}`} className="font-medium text-[var(--color-text-muted)]">
                      Open
                    </Link>
                  </div>
                </div>
              </div>
            )}
          />
        )}
      </div>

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

          <fieldset className="space-y-2 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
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
              className="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-[var(--color-accent-text)] hover:underline"
            >
              <ChevronDown className={`h-3.5 w-3.5 transition-transform ${showOptional ? 'rotate-180' : ''}`} />
              <span>{showOptional ? 'Hide legal, tax & payment terms' : 'Add legal, tax & payment terms (optional)'}</span>
            </button>

            {showOptional ? (
              <div className="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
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
