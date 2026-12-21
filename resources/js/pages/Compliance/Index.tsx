import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface Props {
  tab: string;
  registrations: Array<{ id: string; registration_type: string; registration_number: string; issuing_authority: string | null; expiry_date: string | null; verification_status: string }>;
  rules: Array<{ id: string; rule_name: string; jurisdiction: string; hs_code: string | null; effective_date: string; rule_version: number; verification_status: string; source_reference: string | null }>;
  gstRecords: Array<{ id: string; financial_year_label: string; lut_number: string | null; invoice_type: string; taxable_value: string; igst_amount: string; refund_status: string }>;
  incentives: Array<{ id: string; scheme_code: string; shipping_bill_ref: string | null; hs_code: string | null; estimated_benefit: string; claimed_amount: string; status: string }>;
  calendar: Array<{ id: string; title: string; category: string; due_date: string; priority: string; status: string }>;
  screenings: Array<{ id: string; subject_type: string; review_type: string; screening_source: string; verification_status: string }>;
}

const TABS = [
  ['registrations', 'Registrations (IEC / LUT / CRES)'],
  ['rules', 'Regulatory Rules'],
  ['gst', 'GST & LUT'],
  ['incentives', 'RoDTEP & Incentives'],
  ['calendar', 'Compliance Calendar'],
  ['screening', 'Trade Screening'],
] as const;

export default function ComplianceIndex({ tab, registrations, rules, gstRecords, incentives, calendar, screenings }: Props) {
  const [activeTab, setActiveTab] = useState(tab || 'registrations');

  const regForm = useForm({
    registration_type: 'IEC',
    registration_number: '',
    issuing_authority: 'DGFT',
    issue_date: '',
    expiry_date: '',
  });

  const ruleForm = useForm({
    rule_name: '',
    jurisdiction: 'IN',
    hs_code: '',
    activity_type: 'export',
    effective_date: new Date().toISOString().slice(0, 10),
    official_source_url: '',
    source_reference: '',
  });

  const gstForm = useForm({
    financial_year_label: '2026-27',
    lut_number: '',
    invoice_type: 'export_lut',
    hsn_code: '09093129',
    taxable_value: '500000',
    igst_amount: '0',
  });

  const incForm = useForm({
    scheme_code: 'RODTEP',
    shipping_bill_ref: '',
    hs_code: '09093129',
    official_source_ref: '',
    estimated_benefit: '5000',
  });

  return (
    <AppShell title="Indian EXIM Compliance, GST & Incentives" breadcrumbs={[{ label: 'EXIM Compliance' }]}>
      <Head title="EXIM Compliance - ApnaExim" />

      <div className="flex flex-wrap gap-1.5 border-b border-[var(--color-border)] pb-3" role="tablist">
        {TABS.map(([key, label]) => (
          <button
            key={key}
            type="button"
            role="tab"
            aria-selected={activeTab === key}
            onClick={() => setActiveTab(key)}
            className={cn(
              'px-3 h-9 rounded-[6px] text-[13px] font-medium border transition-colors',
              activeTab === key
                ? 'bg-[var(--color-primary)] text-white border-[var(--color-primary)]'
                : 'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)]',
            )}
          >
            {label}
          </button>
        ))}
      </div>

      {activeTab === 'registrations' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Type</th>
                  <th className="py-2.5 px-3 font-medium">Registration #</th>
                  <th className="py-2.5 px-3 font-medium">Authority</th>
                  <th className="py-2.5 px-3 font-medium">Expiry</th>
                  <th className="py-2.5 px-3 font-medium">Verification</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {registrations.map((r) => (
                  <tr key={r.id}>
                    <td className="py-2.5 px-3 font-medium">{r.registration_type}</td>
                    <td className="py-2.5 px-3">{r.registration_number}</td>
                    <td className="py-2.5 px-3">{r.issuing_authority || '—'}</td>
                    <td className="py-2.5 px-3 tabular-nums">{r.expiry_date || '—'}</td>
                    <td className="py-2.5 px-3">
                      <StatusTag tone={r.verification_status === 'verified_official' ? 'success' : 'warning'} label={r.verification_status.replace(/_/g, ' ')} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <form onSubmit={(e) => { e.preventDefault(); regForm.post('/compliance/registrations', { onSuccess: () => regForm.reset() }); }} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3">
            <h2 className="text-[15px] font-semibold">Add EXIM registration</h2>
            <Field id="reg_t" label="Type">
              <Select id="reg_t" value={regForm.data.registration_type} onChange={(e) => regForm.setData('registration_type', e.target.value)}>
                <option value="IEC">IEC (DGFT)</option>
                <option value="GSTIN">GSTIN</option>
                <option value="LUT">LUT (GST Export)</option>
                <option value="SPICES_BOARD_CRES">Spices Board CRES</option>
                <option value="APEDA">APEDA RCMC</option>
                <option value="FSSAI">FSSAI License</option>
                <option value="AD_CODE">AD Code (Bank/Port)</option>
              </Select>
            </Field>
            <Field id="reg_n" label="Registration #" required>
              <Input id="reg_n" value={regForm.data.registration_number} onChange={(e) => regForm.setData('registration_number', e.target.value)} required />
            </Field>
            <Field id="reg_exp" label="Expiry / Renewal Date">
              <Input id="reg_exp" type="date" value={regForm.data.expiry_date} onChange={(e) => regForm.setData('expiry_date', e.target.value)} />
            </Field>
            <Button type="submit" disabled={regForm.processing} className="w-full">Save Registration</Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'rules' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Rule</th>
                  <th className="py-2.5 px-3 font-medium">HS Code</th>
                  <th className="py-2.5 px-3 font-medium">Effective</th>
                  <th className="py-2.5 px-3 font-medium">Ver.</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {rules.map((r) => (
                  <tr key={r.id}>
                    <td className="py-2.5 px-3 font-medium">{r.rule_name}</td>
                    <td className="py-2.5 px-3">{r.hs_code || 'All'}</td>
                    <td className="py-2.5 px-3 tabular-nums">{r.effective_date}</td>
                    <td className="py-2.5 px-3">v{r.rule_version}</td>
                    <td className="py-2.5 px-3"><StatusTag tone={r.verification_status === 'verified' ? 'success' : 'warning'} label={r.verification_status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <form onSubmit={(e) => { e.preventDefault(); ruleForm.post('/compliance/rules', { onSuccess: () => ruleForm.reset() }); }} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3">
            <h2 className="text-[15px] font-semibold">Add effective-dated rule</h2>
            <Field id="rl_n" label="Rule Name" required><Input id="rl_n" value={ruleForm.data.rule_name} onChange={(e) => ruleForm.setData('rule_name', e.target.value)} required /></Field>
            <Field id="rl_hs" label="HS Code"><Input id="rl_hs" value={ruleForm.data.hs_code} onChange={(e) => ruleForm.setData('hs_code', e.target.value)} /></Field>
            <Field id="rl_src" label="Official Source Ref"><Input id="rl_src" value={ruleForm.data.source_reference} onChange={(e) => ruleForm.setData('source_reference', e.target.value)} /></Field>
            <Button type="submit" disabled={ruleForm.processing} className="w-full">Save Rule</Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'gst' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">FY</th>
                  <th className="py-2.5 px-3 font-medium">Treatment</th>
                  <th className="py-2.5 px-3 font-medium">LUT #</th>
                  <th className="py-2.5 px-3 font-medium text-right">Taxable</th>
                  <th className="py-2.5 px-3 font-medium text-right">IGST</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {gstRecords.map((g) => (
                  <tr key={g.id}>
                    <td className="py-2.5 px-3 font-medium">{g.financial_year_label}</td>
                    <td className="py-2.5 px-3">{g.invoice_type}</td>
                    <td className="py-2.5 px-3">{g.lut_number || '—'}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{g.taxable_value}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{g.igst_amount}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <form onSubmit={(e) => { e.preventDefault(); gstForm.post('/compliance/gst'); }} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3">
            <h2 className="text-[15px] font-semibold">Record GST / LUT entry</h2>
            <Field id="gst_fy" label="Financial Year"><Input id="gst_fy" value={gstForm.data.financial_year_label} onChange={(e) => gstForm.setData('financial_year_label', e.target.value)} /></Field>
            <Field id="gst_lut" label="LUT Number"><Input id="gst_lut" value={gstForm.data.lut_number} onChange={(e) => gstForm.setData('lut_number', e.target.value)} /></Field>
            <Field id="gst_val" label="Taxable Value"><Input id="gst_val" type="number" step="0.01" value={gstForm.data.taxable_value} onChange={(e) => gstForm.setData('taxable_value', e.target.value)} /></Field>
            <Button type="submit" disabled={gstForm.processing} className="w-full">Save GST Record</Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'incentives' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Scheme</th>
                  <th className="py-2.5 px-3 font-medium">Shipping Bill</th>
                  <th className="py-2.5 px-3 font-medium text-right">Estimated</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {incentives.map((i) => (
                  <tr key={i.id}>
                    <td className="py-2.5 px-3 font-medium">{i.scheme_code}</td>
                    <td className="py-2.5 px-3">{i.shipping_bill_ref || '—'}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{i.estimated_benefit}</td>
                    <td className="py-2.5 px-3"><StatusTag tone="neutral" label={i.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <form onSubmit={(e) => { e.preventDefault(); incForm.post('/compliance/incentives'); }} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3">
            <h2 className="text-[15px] font-semibold">Track incentive claim</h2>
            <Field id="inc_s" label="Scheme"><Select id="inc_s" value={incForm.data.scheme_code} onChange={(e) => incForm.setData('scheme_code', e.target.value)}><option value="RODTEP">RoDTEP</option><option value="DRAWBACK">Duty Drawback</option><option value="GST_REFUND">GST Refund</option><option value="ADVANCE_AUTH">Advance Authorization</option><option value="EPCG">EPCG</option></Select></Field>
            <Field id="inc_sb" label="Shipping Bill Ref"><Input id="inc_sb" value={incForm.data.shipping_bill_ref} onChange={(e) => incForm.setData('shipping_bill_ref', e.target.value)} /></Field>
            <Field id="inc_est" label="Estimated Benefit"><Input id="inc_est" type="number" step="0.01" value={incForm.data.estimated_benefit} onChange={(e) => incForm.setData('estimated_benefit', e.target.value)} /></Field>
            <Button type="submit" disabled={incForm.processing} className="w-full">Save Incentive Claim</Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'calendar' ? (
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2.5 px-3 font-medium">Deadline</th>
                <th className="py-2.5 px-3 font-medium">Category</th>
                <th className="py-2.5 px-3 font-medium">Due Date</th>
                <th className="py-2.5 px-3 font-medium">Priority</th>
                <th className="py-2.5 px-3 font-medium">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {calendar.map((c) => (
                <tr key={c.id}>
                  <td className="py-2.5 px-3 font-medium">{c.title}</td>
                  <td className="py-2.5 px-3">{c.category}</td>
                  <td className="py-2.5 px-3 tabular-nums">{c.due_date}</td>
                  <td className="py-2.5 px-3 capitalize">{c.priority}</td>
                  <td className="py-2.5 px-3"><StatusTag tone="warning" label={c.status} /></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : null}

      {activeTab === 'screening' ? (
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2.5 px-3 font-medium">Subject</th>
                <th className="py-2.5 px-3 font-medium">Review Type</th>
                <th className="py-2.5 px-3 font-medium">Source</th>
                <th className="py-2.5 px-3 font-medium">Verification</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {screenings.length === 0 ? (
                <tr><td colSpan={4} className="py-8 px-4 text-center text-[var(--color-text-muted)]">No trade compliance screenings recorded yet.</td></tr>
              ) : (
                screenings.map((s) => (
                  <tr key={s.id}>
                    <td className="py-2.5 px-3 font-medium capitalize">{s.subject_type}</td>
                    <td className="py-2.5 px-3">{s.review_type}</td>
                    <td className="py-2.5 px-3">{s.screening_source}</td>
                    <td className="py-2.5 px-3"><StatusTag tone={s.verification_status === 'external_verified' ? 'success' : 'warning'} label={s.verification_status} /></td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      ) : null}
    </AppShell>
  );
}
