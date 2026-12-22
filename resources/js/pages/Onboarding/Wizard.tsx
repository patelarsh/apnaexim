import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CheckCircle2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { AppShell } from '@/layouts/AppShell';

interface OrgData {
  legal_name?: string | null;
  trade_name?: string | null;
  organization_type?: string | null;
  registered_address?: string | null;
  country_code?: string | null;
  state?: string | null;
  contact_email?: string | null;
  contact_phone?: string | null;
  gstin?: string | null;
  iec?: string | null;
  pan?: string | null;
  cin_llpin?: string | null;
  ad_code?: string | null;
  lut_number?: string | null;
  rcmc_number?: string | null;
  default_currency?: string | null;
  timezone?: string | null;
  default_incoterm?: string | null;
  default_payment_terms?: string | null;
}

export default function OnboardingWizard({
  organization,
  verification_notice,
}: {
  organization: OrgData | null;
  verification_notice: string;
}) {
  const [step, setStep] = useState<1 | 2>(1);
  const { data, setData, post, processing, errors } = useForm({
    legal_name: organization?.legal_name ?? '',
    trade_name: organization?.trade_name ?? '',
    organization_type: organization?.organization_type ?? 'merchant_exporter',
    registered_address: organization?.registered_address ?? '',
    country_code: organization?.country_code ?? 'IN',
    state: organization?.state ?? '',
    contact_email: organization?.contact_email ?? '',
    contact_phone: organization?.contact_phone ?? '',
    gstin: organization?.gstin ?? '',
    iec: organization?.iec ?? '',
    pan: organization?.pan ?? '',
    cin_llpin: organization?.cin_llpin ?? '',
    ad_code: organization?.ad_code ?? '',
    lut_number: organization?.lut_number ?? '',
    rcmc_number: organization?.rcmc_number ?? '',
    default_currency: organization?.default_currency ?? 'INR',
    timezone: organization?.timezone ?? 'Asia/Kolkata',
    default_incoterm: organization?.default_incoterm ?? 'FOB',
    default_payment_terms: organization?.default_payment_terms ?? '',
    financial_year_label: 'FY 2026-27',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/onboarding');
  };

  return (
    <AppShell title="Organization setup" breadcrumbs={[{ label: 'Onboarding' }]}>
      <Head title="Organization Setup — ApnaExim" />

      <div className="max-w-3xl space-y-5">
        {/* Progress Header */}
        <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)]">
          <div className="flex items-center gap-3">
            <button
              type="button"
              onClick={() => setStep(1)}
              className={`inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-[12.5px] font-medium transition-colors ${
                step === 1
                  ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)]'
                  : 'bg-[var(--color-bg)] text-[var(--color-text)]'
              }`}
            >
              {step === 2 ? <CheckCircle2 className="h-3.5 w-3.5 text-[var(--color-success)]" /> : <span className="font-mono">1</span>}
              <span>Company Essentials</span>
            </button>
            <span className="text-[var(--color-text-muted)]">→</span>
            <button
              type="button"
              onClick={() => setStep(2)}
              className={`inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-[12.5px] font-medium transition-colors ${
                step === 2
                  ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)]'
                  : 'bg-[var(--color-bg)] text-[var(--color-text-muted)]'
              }`}
            >
              <span className="font-mono">2</span>
              <span>Tax &amp; Trade Defaults (Optional)</span>
            </button>
          </div>
          <Link href="/dashboard" className="text-[12.5px] font-medium text-[var(--color-accent)] hover:underline">
            Skip &amp; open workspace →
          </Link>
        </div>

        <p className="text-[12.5px] text-[var(--color-text-muted)] px-1">
          {verification_notice} Start with 4 essential fields now and add tax registrations anytime later.
        </p>

        <form onSubmit={submit} className="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-5 shadow-[var(--shadow-card)] space-y-6" noValidate>
          {step === 1 ? (
            <div className="space-y-4">
              <div>
                <h2 className="text-[15px] font-semibold text-[var(--color-text)]">Step 1: Company essentials</h2>
                <p className="text-[12.5px] text-[var(--color-text-muted)]">Used on your invoices, quotations, and workspace header.</p>
              </div>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <Field id="legal_name" label="Legal company name" error={errors.legal_name} required>
                  <Input
                    id="legal_name"
                    value={data.legal_name}
                    onChange={(e) => setData('legal_name', e.target.value)}
                    placeholder="e.g. SpiceRoute Exports Pvt Ltd"
                    required
                  />
                </Field>
                <Field id="organization_type" label="Business type" error={errors.organization_type}>
                  <Select
                    id="organization_type"
                    value={data.organization_type}
                    onChange={(e) => setData('organization_type', e.target.value)}
                  >
                    <option value="merchant_exporter">Merchant exporter</option>
                    <option value="manufacturer_exporter">Manufacturer exporter</option>
                    <option value="importer">Importer</option>
                    <option value="trading_company">Trading company</option>
                    <option value="freight_forwarder">Freight forwarder</option>
                  </Select>
                </Field>
                <Field id="country_code" label="Country (ISO-2)" error={errors.country_code} required>
                  <Input
                    id="country_code"
                    maxLength={2}
                    value={data.country_code}
                    onChange={(e) => setData('country_code', e.target.value.toUpperCase())}
                    required
                  />
                </Field>
                <Field id="default_currency" label="Default currency" error={errors.default_currency} required>
                  <Select
                    id="default_currency"
                    value={data.default_currency}
                    onChange={(e) => setData('default_currency', e.target.value)}
                  >
                    <option value="INR">INR</option>
                    <option value="USD">USD</option>
                    <option value="EUR">EUR</option>
                    <option value="GBP">GBP</option>
                    <option value="AED">AED</option>
                  </Select>
                </Field>
                <Field id="contact_email" label="Business email" error={errors.contact_email}>
                  <Input
                    id="contact_email"
                    type="email"
                    value={data.contact_email}
                    onChange={(e) => setData('contact_email', e.target.value)}
                    placeholder="exports@company.com"
                  />
                </Field>
                <Field id="registered_address" label="City / Registered address" error={errors.registered_address}>
                  <Input
                    id="registered_address"
                    value={data.registered_address}
                    onChange={(e) => setData('registered_address', e.target.value)}
                  />
                </Field>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[var(--color-border)]">
                <Button type="button" variant="secondary" onClick={() => setStep(2)}>
                  <span>Add Tax &amp; EXIM IDs (Optional)</span>
                  <ArrowRight className="h-3.5 w-3.5" />
                </Button>
                <Button type="submit" disabled={processing}>
                  {processing ? 'Saving...' : 'Save & Start Working'}
                </Button>
              </div>
            </div>
          ) : (
            <div className="space-y-5">
              <div>
                <h2 className="text-[15px] font-semibold text-[var(--color-text)]">Step 2: Trade registrations &amp; operational defaults</h2>
                <p className="text-[12.5px] text-[var(--color-text-muted)]">All registration numbers are optional now and format-validated locally.</p>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <Field id="trade_name" label="Trade name" error={errors.trade_name}>
                  <Input id="trade_name" value={data.trade_name} onChange={(e) => setData('trade_name', e.target.value)} />
                </Field>
                <Field id="gstin" label="GSTIN" hint="15 characters" error={errors.gstin}>
                  <Input id="gstin" maxLength={15} value={data.gstin} onChange={(e) => setData('gstin', e.target.value.toUpperCase())} />
                </Field>
                <Field id="iec" label="IEC" hint="10 characters" error={errors.iec}>
                  <Input id="iec" maxLength={10} value={data.iec} onChange={(e) => setData('iec', e.target.value.toUpperCase())} />
                </Field>
                <Field id="pan" label="PAN" hint="AAAAA9999A" error={errors.pan}>
                  <Input id="pan" maxLength={10} value={data.pan} onChange={(e) => setData('pan', e.target.value.toUpperCase())} />
                </Field>
                <Field id="ad_code" label="AD Code" error={errors.ad_code}>
                  <Input id="ad_code" maxLength={20} value={data.ad_code} onChange={(e) => setData('ad_code', e.target.value.toUpperCase())} />
                </Field>
                <Field id="lut_number" label="LUT number" error={errors.lut_number}>
                  <Input id="lut_number" value={data.lut_number} onChange={(e) => setData('lut_number', e.target.value)} />
                </Field>
                <Field id="rcmc_number" label="RCMC details" error={errors.rcmc_number}>
                  <Input id="rcmc_number" value={data.rcmc_number} onChange={(e) => setData('rcmc_number', e.target.value)} />
                </Field>
                <Field id="financial_year_label" label="Financial year" error={errors.financial_year_label} required>
                  <Input id="financial_year_label" value={data.financial_year_label} onChange={(e) => setData('financial_year_label', e.target.value)} required />
                </Field>
                <Field id="default_incoterm" label="Default Incoterm 2020" error={errors.default_incoterm}>
                  <Select id="default_incoterm" value={data.default_incoterm} onChange={(e) => setData('default_incoterm', e.target.value)}>
                    {['EXW', 'FCA', 'CPT', 'CIP', 'DAP', 'DPU', 'DDP', 'FAS', 'FOB', 'CFR', 'CIF'].map((term) => (
                      <option key={term} value={term}>{term}</option>
                    ))}
                  </Select>
                </Field>
              </div>

              <div className="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-[var(--color-border)]">
                <Button type="button" variant="ghost" onClick={() => setStep(1)}>
                  <ArrowLeft className="h-3.5 w-3.5" />
                  <span>Back to Essentials</span>
                </Button>
                <Button type="submit" disabled={processing}>
                  {processing ? 'Saving...' : 'Save organization profile'}
                </Button>
              </div>
            </div>
          )}
        </form>
      </div>
    </AppShell>
  );
}
