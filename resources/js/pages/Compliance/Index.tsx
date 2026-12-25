import { Head, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
  Button,
  DataTable,
  Field,
  Input,
  PageHeader,
  Select,
  StatusTag,
  Tabs,
  type DataColumn,
  type TabOption,
} from '@/components/ui';
import { AppShell } from '@/layouts/AppShell';

interface RegistrationRow {
  id: string;
  registration_type: string;
  registration_number: string;
  issuing_authority: string | null;
  expiry_date: string | null;
  verification_status: string;
}

interface RuleRow {
  id: string;
  rule_name: string;
  jurisdiction: string;
  hs_code: string | null;
  effective_date: string;
  rule_version: number;
  verification_status: string;
  source_reference: string | null;
}

interface GstRow {
  id: string;
  financial_year_label: string;
  lut_number: string | null;
  invoice_type: string;
  taxable_value: string;
  igst_amount: string;
  refund_status: string;
}

interface IncentiveRow {
  id: string;
  scheme_code: string;
  shipping_bill_ref: string | null;
  hs_code: string | null;
  estimated_benefit: string;
  claimed_amount: string;
  status: string;
}

interface CalendarRow {
  id: string;
  title: string;
  category: string;
  due_date: string;
  priority: string;
  status: string;
}

interface ScreeningRow {
  id: string;
  subject_type: string;
  review_type: string;
  screening_source: string;
  verification_status: string;
}

interface Props {
  tab: string;
  registrations: RegistrationRow[];
  rules: RuleRow[];
  gstRecords: GstRow[];
  incentives: IncentiveRow[];
  calendar: CalendarRow[];
  screenings: ScreeningRow[];
}

type ComplianceTab = 'registrations' | 'rules' | 'gst' | 'incentives' | 'calendar' | 'screening';

export default function ComplianceIndex({
  tab,
  registrations,
  rules,
  gstRecords,
  incentives,
  calendar,
  screenings,
}: Props) {
  const initialTab: ComplianceTab =
    tab === 'rules' || tab === 'gst' || tab === 'incentives' || tab === 'calendar' || tab === 'screening'
      ? tab
      : 'registrations';
  const [activeTab, setActiveTab] = useState<ComplianceTab>(initialTab);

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

  const tabOptions = useMemo<TabOption<ComplianceTab>[]>(
    () => [
      { id: 'registrations', label: 'Registrations', count: registrations.length },
      { id: 'rules', label: 'Regulatory Rules', count: rules.length },
      { id: 'gst', label: 'GST & LUT', count: gstRecords.length },
      { id: 'incentives', label: 'RoDTEP & Incentives', count: incentives.length },
      { id: 'calendar', label: 'Calendar', count: calendar.length },
      { id: 'screening', label: 'Trade Screening', count: screenings.length },
    ],
    [registrations.length, rules.length, gstRecords.length, incentives.length, calendar.length, screenings.length],
  );

  const regColumns = useMemo<DataColumn<RegistrationRow>[]>(
    () => [
      { key: 'type', header: 'Type', sortValue: (r) => r.registration_type, cell: (r) => <span className="font-semibold">{r.registration_type}</span> },
      { key: 'number', header: 'Registration #', sortValue: (r) => r.registration_number, cell: (r) => <span className="font-mono">{r.registration_number}</span> },
      { key: 'authority', header: 'Authority', hideOnMobile: true, cell: (r) => <span className="text-[var(--color-text-muted)]">{r.issuing_authority || '—'}</span> },
      { key: 'expiry', header: 'Expiry', sortValue: (r) => r.expiry_date ?? '', cell: (r) => <span className="tabular-nums text-[var(--color-text-muted)]">{r.expiry_date || '—'}</span> },
      {
        key: 'status',
        header: 'Verification',
        sortValue: (r) => r.verification_status,
        cell: (r) => <StatusTag tone={r.verification_status === 'verified_official' ? 'success' : 'warning'} label={r.verification_status.replace(/_/g, ' ')} />,
      },
    ],
    [],
  );

  const ruleColumns = useMemo<DataColumn<RuleRow>[]>(
    () => [
      { key: 'rule_name', header: 'Rule', sortValue: (r) => r.rule_name, cell: (r) => <span className="font-medium">{r.rule_name}</span> },
      { key: 'hs_code', header: 'HS Code', cell: (r) => <span className="font-mono text-[var(--color-text-muted)]">{r.hs_code || 'All'}</span> },
      { key: 'effective_date', header: 'Effective', sortValue: (r) => r.effective_date, cell: (r) => <span className="tabular-nums text-[var(--color-text-muted)]">{r.effective_date}</span> },
      { key: 'ver', header: 'Ver.', hideOnMobile: true, cell: (r) => <span className="font-mono">v{r.rule_version}</span> },
      {
        key: 'status',
        header: 'Status',
        cell: (r) => <StatusTag tone={r.verification_status === 'verified' ? 'success' : 'warning'} label={r.verification_status} />,
      },
    ],
    [],
  );

  const gstColumns = useMemo<DataColumn<GstRow>[]>(
    () => [
      { key: 'fy', header: 'FY', sortValue: (g) => g.financial_year_label, cell: (g) => <span className="font-mono font-semibold">{g.financial_year_label}</span> },
      { key: 'type', header: 'Treatment', cell: (g) => <span>{g.invoice_type}</span> },
      { key: 'lut', header: 'LUT #', hideOnMobile: true, cell: (g) => <span className="font-mono text-[var(--color-text-muted)]">{g.lut_number || '—'}</span> },
      { key: 'taxable', header: 'Taxable', align: 'right', sortValue: (g) => Number(g.taxable_value), cell: (g) => <span className="tabular-nums">{g.taxable_value}</span> },
      { key: 'igst', header: 'IGST', align: 'right', sortValue: (g) => Number(g.igst_amount), cell: (g) => <span className="tabular-nums font-semibold">{g.igst_amount}</span> },
    ],
    [],
  );

  const incColumns = useMemo<DataColumn<IncentiveRow>[]>(
    () => [
      { key: 'scheme', header: 'Scheme', sortValue: (i) => i.scheme_code, cell: (i) => <span className="font-semibold">{i.scheme_code}</span> },
      { key: 'sb', header: 'Shipping Bill', cell: (i) => <span className="font-mono text-[var(--color-text-muted)]">{i.shipping_bill_ref || '—'}</span> },
      { key: 'est', header: 'Estimated', align: 'right', sortValue: (i) => Number(i.estimated_benefit), cell: (i) => <span className="tabular-nums font-semibold">{i.estimated_benefit}</span> },
      { key: 'status', header: 'Status', cell: (i) => <StatusTag tone="neutral" label={i.status} /> },
    ],
    [],
  );

  const calColumns = useMemo<DataColumn<CalendarRow>[]>(
    () => [
      { key: 'title', header: 'Deadline', sortValue: (c) => c.title, cell: (c) => <span className="font-medium">{c.title}</span> },
      { key: 'category', header: 'Category', hideOnMobile: true, cell: (c) => <span className="text-[var(--color-text-muted)]">{c.category}</span> },
      { key: 'due_date', header: 'Due Date', sortValue: (c) => c.due_date, cell: (c) => <span className="tabular-nums">{c.due_date}</span> },
      { key: 'priority', header: 'Priority', cell: (c) => <span className="capitalize">{c.priority}</span> },
      { key: 'status', header: 'Status', cell: (c) => <StatusTag tone="warning" label={c.status} /> },
    ],
    [],
  );

  const screenColumns = useMemo<DataColumn<ScreeningRow>[]>(
    () => [
      { key: 'subject', header: 'Subject', cell: (s) => <span className="font-medium capitalize">{s.subject_type}</span> },
      { key: 'review', header: 'Review Type', cell: (s) => <span>{s.review_type}</span> },
      { key: 'source', header: 'Source', hideOnMobile: true, cell: (s) => <span className="text-[var(--color-text-muted)]">{s.screening_source}</span> },
      { key: 'status', header: 'Verification', cell: (s) => <StatusTag tone={s.verification_status === 'external_verified' ? 'success' : 'warning'} label={s.verification_status} /> },
    ],
    [],
  );

  return (
    <AppShell title="Indian EXIM Compliance, GST & Incentives" breadcrumbs={[{ label: 'EXIM Compliance' }]}>
      <Head title="EXIM Compliance — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="Compliance"
          title="EXIM Compliance, GST & Incentives"
          description="Track IEC, LUT, CRES, regulatory rules, RoDTEP claims, deadlines, and trade screening."
        />

        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-card)]">
          <Tabs
            options={tabOptions}
            value={activeTab}
            onChange={setActiveTab}
            ariaLabel="Compliance sections"
            className="w-full"
          />
        </div>

        {activeTab === 'registrations' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={registrations}
                columns={regColumns}
                getRowKey={(r) => r.id}
                emptyState="No EXIM registrations added yet."
                mobileCard={(r) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="text-[14px] font-semibold">{r.registration_type}</p>
                        <p className="font-mono text-[12px] text-[var(--color-text-muted)]">{r.registration_number}</p>
                      </div>
                      <StatusTag tone={r.verification_status === 'verified_official' ? 'success' : 'warning'} label={r.verification_status.replace(/_/g, ' ')} />
                    </div>
                    <p className="text-[12px] text-[var(--color-text-muted)]">
                      {r.issuing_authority || '—'} · Exp {r.expiry_date || '—'}
                    </p>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                regForm.post('/compliance/registrations', { onSuccess: () => regForm.reset() });
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
            >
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
              <Button type="submit" disabled={regForm.processing} className="w-full">
                Save Registration
              </Button>
            </form>
          </div>
        ) : null}

        {activeTab === 'rules' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={rules}
                columns={ruleColumns}
                getRowKey={(r) => r.id}
                emptyState="No regulatory rules configured yet."
                mobileCard={(r) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="text-[14px] font-semibold">{r.rule_name}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] font-mono">
                          HS {r.hs_code || 'All'} · v{r.rule_version}
                        </p>
                      </div>
                      <StatusTag tone={r.verification_status === 'verified' ? 'success' : 'warning'} label={r.verification_status} />
                    </div>
                    <p className="text-[12px] text-[var(--color-text-muted)] tabular-nums">Effective {r.effective_date}</p>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                ruleForm.post('/compliance/rules', { onSuccess: () => ruleForm.reset() });
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
            >
              <h2 className="text-[15px] font-semibold">Add effective-dated rule</h2>
              <Field id="rl_n" label="Rule Name" required>
                <Input id="rl_n" value={ruleForm.data.rule_name} onChange={(e) => ruleForm.setData('rule_name', e.target.value)} required />
              </Field>
              <Field id="rl_hs" label="HS Code">
                <Input id="rl_hs" value={ruleForm.data.hs_code} onChange={(e) => ruleForm.setData('hs_code', e.target.value)} />
              </Field>
              <Field id="rl_src" label="Official Source Ref">
                <Input id="rl_src" value={ruleForm.data.source_reference} onChange={(e) => ruleForm.setData('source_reference', e.target.value)} />
              </Field>
              <Button type="submit" disabled={ruleForm.processing} className="w-full">
                Save Rule
              </Button>
            </form>
          </div>
        ) : null}

        {activeTab === 'gst' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={gstRecords}
                columns={gstColumns}
                getRowKey={(g) => g.id}
                emptyState="No GST / LUT records yet."
                mobileCard={(g) => (
                  <div className="space-y-1.5">
                    <div className="flex items-center justify-between">
                      <span className="font-mono text-[14px] font-semibold">{g.financial_year_label}</span>
                      <span className="text-[12px] text-[var(--color-text-muted)]">{g.invoice_type}</span>
                    </div>
                    <div className="flex items-center justify-between text-[12px] tabular-nums">
                      <span className="text-[var(--color-text-muted)]">LUT {g.lut_number || '—'}</span>
                      <span className="font-semibold">Taxable {g.taxable_value} · IGST {g.igst_amount}</span>
                    </div>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                gstForm.post('/compliance/gst');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
            >
              <h2 className="text-[15px] font-semibold">Record GST / LUT entry</h2>
              <Field id="gst_fy" label="Financial Year">
                <Input id="gst_fy" value={gstForm.data.financial_year_label} onChange={(e) => gstForm.setData('financial_year_label', e.target.value)} />
              </Field>
              <Field id="gst_lut" label="LUT Number">
                <Input id="gst_lut" value={gstForm.data.lut_number} onChange={(e) => gstForm.setData('lut_number', e.target.value)} />
              </Field>
              <Field id="gst_val" label="Taxable Value">
                <Input id="gst_val" type="number" step="0.01" value={gstForm.data.taxable_value} onChange={(e) => gstForm.setData('taxable_value', e.target.value)} />
              </Field>
              <Button type="submit" disabled={gstForm.processing} className="w-full">
                Save GST Record
              </Button>
            </form>
          </div>
        ) : null}

        {activeTab === 'incentives' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={incentives}
                columns={incColumns}
                getRowKey={(i) => i.id}
                emptyState="No export incentive claims recorded yet."
                mobileCard={(i) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="text-[14px] font-semibold">{i.scheme_code}</p>
                        <p className="font-mono text-[12px] text-[var(--color-text-muted)]">SB: {i.shipping_bill_ref || '—'}</p>
                      </div>
                      <StatusTag tone="neutral" label={i.status} />
                    </div>
                    <p className="text-[12px] tabular-nums font-semibold">Est. benefit {i.estimated_benefit}</p>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                incForm.post('/compliance/incentives');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
            >
              <h2 className="text-[15px] font-semibold">Track incentive claim</h2>
              <Field id="inc_s" label="Scheme">
                <Select id="inc_s" value={incForm.data.scheme_code} onChange={(e) => incForm.setData('scheme_code', e.target.value)}>
                  <option value="RODTEP">RoDTEP</option>
                  <option value="DRAWBACK">Duty Drawback</option>
                  <option value="GST_REFUND">GST Refund</option>
                  <option value="ADVANCE_AUTH">Advance Authorization</option>
                  <option value="EPCG">EPCG</option>
                </Select>
              </Field>
              <Field id="inc_sb" label="Shipping Bill Ref">
                <Input id="inc_sb" value={incForm.data.shipping_bill_ref} onChange={(e) => incForm.setData('shipping_bill_ref', e.target.value)} />
              </Field>
              <Field id="inc_est" label="Estimated Benefit">
                <Input id="inc_est" type="number" step="0.01" value={incForm.data.estimated_benefit} onChange={(e) => incForm.setData('estimated_benefit', e.target.value)} />
              </Field>
              <Button type="submit" disabled={incForm.processing} className="w-full">
                Save Incentive Claim
              </Button>
            </form>
          </div>
        ) : null}

        {activeTab === 'calendar' ? (
          <DataTable
            rows={calendar}
            columns={calColumns}
            getRowKey={(c) => c.id}
            emptyState="No compliance deadlines scheduled."
            mobileCard={(c) => (
              <div className="space-y-1.5">
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <p className="text-[14px] font-semibold">{c.title}</p>
                    <p className="text-[12px] text-[var(--color-text-muted)]">
                      {c.category} · <span className="capitalize">{c.priority}</span>
                    </p>
                  </div>
                  <StatusTag tone="warning" label={c.status} />
                </div>
                <p className="text-[12px] tabular-nums text-[var(--color-text-muted)]">Due {c.due_date}</p>
              </div>
            )}
          />
        ) : null}

        {activeTab === 'screening' ? (
          <DataTable
            rows={screenings}
            columns={screenColumns}
            getRowKey={(s) => s.id}
            emptyState="No trade compliance screenings recorded yet."
            mobileCard={(s) => (
              <div className="flex items-start justify-between gap-2">
                <div>
                  <p className="text-[14px] font-semibold capitalize">{s.subject_type}</p>
                  <p className="text-[12px] text-[var(--color-text-muted)]">
                    {s.review_type} · {s.screening_source}
                  </p>
                </div>
                <StatusTag tone={s.verification_status === 'external_verified' ? 'success' : 'warning'} label={s.verification_status} />
              </div>
            )}
          />
        ) : null}
      </div>
    </AppShell>
  );
}
