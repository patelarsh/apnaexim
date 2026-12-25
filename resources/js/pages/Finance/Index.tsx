import { Head, router, useForm } from '@inertiajs/react';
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

interface AgingBuckets {
  current: string;
  d1_30: string;
  d31_60: string;
  d61_90: string;
  d90_plus: string;
  total: string;
}

interface PaymentRow {
  id: string;
  payment_number: string;
  direction: string;
  payment_type: string;
  partner_name: string | null;
  payment_method: string;
  payment_date: string;
  currency_code: string;
  amount: string;
  allocated_amount: string;
  bank_reference: string | null;
  status: string;
}

interface InvoiceRow {
  id: string;
  invoice_number: string;
  invoice_date: string;
  due_date?: string | null;
  currency_code: string;
  total_amount: string;
  status: string;
  partner_name: string | null;
}

interface Props {
  tab: string;
  payments: PaymentRow[];
  commercialInvoices: InvoiceRow[];
  supplierInvoices: InvoiceRow[];
  partners: Array<{ id: string; company_name: string; preferred_currency: string }>;
  arAging: AgingBuckets;
  apAging: AgingBuckets;
}

function payTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (status === 'posted') return 'success';
  if (status === 'pending_approval') return 'warning';
  if (status === 'reversed') return 'error';
  return 'neutral';
}

export default function FinanceIndex({
  tab,
  payments,
  commercialInvoices,
  supplierInvoices,
  partners,
  arAging,
  apAging,
}: Props) {
  const [activeTab, setActiveTab] = useState<'receivables' | 'payables' | 'payments'>(
    tab === 'payables' || tab === 'payments' ? tab : 'receivables',
  );

  const form = useForm({
    direction: 'inbound_receipt',
    payment_type: 'invoice_settlement',
    partner_id: partners[0]?.id || '',
    payment_method: 'TT',
    payment_date: new Date().toISOString().slice(0, 10),
    currency_code: 'USD',
    exchange_rate_to_base: '84.50',
    amount: '',
    bank_charges: '0',
    charge_instruction: 'SHA',
    bank_reference: '',
    swift_reference: '',
    notes: '',
  });

  const activeAging = activeTab === 'payables' ? apAging : arAging;

  const tabOptions = useMemo<TabOption<'receivables' | 'payables' | 'payments'>[]>(
    () => [
      { id: 'receivables', label: 'Accounts Receivable', count: commercialInvoices.length },
      { id: 'payables', label: 'Accounts Payable', count: supplierInvoices.length },
      { id: 'payments', label: 'Payments & Receipts', count: payments.length },
    ],
    [commercialInvoices.length, supplierInvoices.length, payments.length],
  );

  const paymentColumns = useMemo<DataColumn<PaymentRow>[]>(
    () => [
      {
        key: 'payment_number',
        header: 'Payment #',
        sortValue: (p) => p.payment_number,
        cell: (p) => (
          <div>
            <div className="font-mono font-semibold text-[var(--color-text)]">{p.payment_number}</div>
            <div className="text-[11px] text-[var(--color-text-muted)]">
              {p.direction === 'inbound_receipt' ? 'Receipt' : 'Outbound'} · {p.payment_date}
            </div>
          </div>
        ),
      },
      {
        key: 'partner_name',
        header: 'Partner',
        sortValue: (p) => p.partner_name ?? '',
        cell: (p) => <span>{p.partner_name || '—'}</span>,
      },
      {
        key: 'payment_method',
        header: 'Method',
        sortValue: (p) => p.payment_method,
        hideOnMobile: true,
        cell: (p) => (
          <span className="inline-flex rounded bg-[var(--color-surface-subtle)] px-2 py-0.5 text-[11px] font-semibold">
            {p.payment_method}
          </span>
        ),
      },
      {
        key: 'amount',
        header: 'Amount / Alloc',
        align: 'right',
        sortValue: (p) => Number(p.amount),
        cell: (p) => (
          <div className="tabular-nums">
            <div className="font-semibold text-[var(--color-text)]">
              {p.currency_code} {p.amount}
            </div>
            <div className="text-[11px] text-[var(--color-text-muted)]">Alloc: {p.allocated_amount}</div>
          </div>
        ),
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (p) => p.status,
        cell: (p) => <StatusTag tone={payTone(p.status)} label={p.status.replace(/_/g, ' ')} />,
      },
      {
        key: 'action',
        header: 'Action',
        align: 'right',
        cell: (p) =>
          p.status === 'pending_approval' ? (
            <button
              type="button"
              onClick={() => router.post(`/finance/payments/${p.id}/approve`)}
              className="text-[12px] font-medium text-[var(--color-accent-text)] hover:underline whitespace-nowrap"
            >
              Approve &amp; Post
            </button>
          ) : (
            <span className="text-[var(--color-text-muted)]">—</span>
          ),
      },
    ],
    [],
  );

  const invoiceColumns = useMemo<DataColumn<InvoiceRow>[]>(
    () => [
      {
        key: 'invoice_number',
        header: 'Invoice #',
        sortValue: (inv) => inv.invoice_number,
        cell: (inv) => <span className="font-mono font-semibold text-[var(--color-text)]">{inv.invoice_number}</span>,
      },
      {
        key: 'partner_name',
        header: 'Partner',
        sortValue: (inv) => inv.partner_name ?? '',
        cell: (inv) => <span>{inv.partner_name || '—'}</span>,
      },
      {
        key: 'invoice_date',
        header: 'Date',
        sortValue: (inv) => inv.invoice_date,
        hideOnMobile: true,
        cell: (inv) => <span className="tabular-nums text-[var(--color-text-muted)]">{inv.invoice_date}</span>,
      },
      {
        key: 'total_amount',
        header: 'Total',
        align: 'right',
        sortValue: (inv) => Number(inv.total_amount),
        cell: (inv) => (
          <span className="tabular-nums font-semibold text-[var(--color-text)]">
            {inv.currency_code} {inv.total_amount}
          </span>
        ),
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (inv) => inv.status,
        cell: (inv) => <StatusTag tone="neutral" label={inv.status} />,
      },
    ],
    [],
  );

  return (
    <AppShell title="Operational Finance (AR, AP & Trade Payments)" breadcrumbs={[{ label: 'Operational Finance' }]}>
      <Head title="Operational Finance — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="Finance"
          title="Operational Finance"
          description="Track receivables aging, supplier payables, and multi-currency trade settlements."
        />

        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-card)]">
          <Tabs
            options={tabOptions}
            value={activeTab}
            onChange={setActiveTab}
            ariaLabel="Finance ledger views"
            className="w-full"
          />
        </div>

        {/* Aging Summary Strip */}
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
          {[
            ['Current', activeAging.current],
            ['1–30 Days', activeAging.d1_30],
            ['31–60 Days', activeAging.d31_60],
            ['61–90 Days', activeAging.d61_90],
            ['90+ Days', activeAging.d90_plus],
            ['Total Open', activeAging.total],
          ].map(([lbl, val], idx) => (
            <div
              key={String(lbl)}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5 shadow-[var(--shadow-card)]"
            >
              <div className="text-[11px] font-medium uppercase tracking-[0.04em] text-[var(--color-text-muted)]">
                {lbl}
              </div>
              <div
                className={`mt-1 text-[17px] font-semibold tabular-nums ${
                  idx === 5 ? 'text-[var(--color-accent-text)]' : 'text-[var(--color-text)]'
                }`}
              >
                {val}
              </div>
            </div>
          ))}
        </div>

        <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
          <div className="xl:col-span-2">
            {activeTab === 'payments' ? (
              <DataTable
                rows={payments}
                columns={paymentColumns}
                getRowKey={(p) => p.id}
                emptyState="No payments or receipts recorded yet."
                mobileCard={(p) => (
                  <div className="space-y-2">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        <p className="font-mono text-[14px] font-semibold text-[var(--color-text)]">{p.payment_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] truncate">
                          {p.partner_name || '—'} · {p.payment_method}
                        </p>
                      </div>
                      <StatusTag tone={payTone(p.status)} label={p.status.replace(/_/g, ' ')} />
                    </div>
                    <div className="flex items-center justify-between text-[12px]">
                      <span className="tabular-nums font-semibold text-[var(--color-text)]">
                        {p.currency_code} {p.amount}{' '}
                        <span className="font-normal text-[var(--color-text-muted)]">(Alloc {p.allocated_amount})</span>
                      </span>
                      {p.status === 'pending_approval' && (
                        <button
                          type="button"
                          onClick={() => router.post(`/finance/payments/${p.id}/approve`)}
                          className="font-semibold text-[var(--color-accent-text)]"
                        >
                          Approve
                        </button>
                      )}
                    </div>
                  </div>
                )}
              />
            ) : (
              <DataTable
                rows={activeTab === 'payables' ? supplierInvoices : commercialInvoices}
                columns={invoiceColumns}
                getRowKey={(inv) => inv.id}
                emptyState={`No ${activeTab === 'payables' ? 'supplier payables' : 'commercial invoice receivables'} found yet.`}
                mobileCard={(inv) => (
                  <div className="space-y-2">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        <p className="font-mono text-[14px] font-semibold text-[var(--color-text)]">{inv.invoice_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] truncate">{inv.partner_name || '—'}</p>
                      </div>
                      <StatusTag tone="neutral" label={inv.status} />
                    </div>
                    <div className="flex items-center justify-between text-[12px]">
                      <span className="tabular-nums text-[var(--color-text-muted)]">{inv.invoice_date}</span>
                      <span className="tabular-nums font-semibold text-[var(--color-text)]">
                        {inv.currency_code} {inv.total_amount}
                      </span>
                    </div>
                  </div>
                )}
              />
            )}
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post('/finance/payments');
            }}
            className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
          >
            <div>
              <h2 className="text-[15px] font-semibold text-[var(--color-text)]">Record receipt / payment</h2>
              <p className="text-[12px] text-[var(--color-text-muted)]">Creates a pending entry ready for approval &amp; posting.</p>
            </div>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="fp_dir" label="Direction">
                <Select
                  id="fp_dir"
                  value={form.data.direction}
                  onChange={(e) => form.setData('direction', e.target.value)}
                >
                  <option value="inbound_receipt">Customer Receipt</option>
                  <option value="outbound_payment">Supplier Payment</option>
                </Select>
              </Field>
              <Field id="fp_method" label="Method">
                <Select
                  id="fp_method"
                  value={form.data.payment_method}
                  onChange={(e) => form.setData('payment_method', e.target.value)}
                >
                  <option value="TT">Telegraphic Transfer (TT)</option>
                  <option value="WIRE">Wire Transfer</option>
                  <option value="LC">Letter of Credit (LC)</option>
                  <option value="DP">Documents against Payment (DP)</option>
                  <option value="DA">Documents against Acceptance (DA)</option>
                  <option value="NEFT_RTGS">NEFT / RTGS</option>
                </Select>
              </Field>
            </div>
            <Field id="fp_partner" label="Business Partner" required>
              <Select
                id="fp_partner"
                value={form.data.partner_id}
                onChange={(e) => form.setData('partner_id', e.target.value)}
              >
                <option value="">Select partner</option>
                {partners.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.company_name}
                  </option>
                ))}
              </Select>
            </Field>
            <div className="grid grid-cols-3 gap-2">
              <Field id="fp_cur" label="Currency">
                <Input
                  id="fp_cur"
                  maxLength={3}
                  value={form.data.currency_code}
                  onChange={(e) => form.setData('currency_code', e.target.value.toUpperCase())}
                />
              </Field>
              <Field id="fp_fx" label="FX Rate">
                <Input
                  id="fp_fx"
                  type="number"
                  step="0.0001"
                  value={form.data.exchange_rate_to_base}
                  onChange={(e) => form.setData('exchange_rate_to_base', e.target.value)}
                />
              </Field>
              <Field id="fp_amt" label="Amount" error={form.errors.amount}>
                <Input
                  id="fp_amt"
                  type="number"
                  step="0.01"
                  value={form.data.amount}
                  onChange={(e) => form.setData('amount', e.target.value)}
                />
              </Field>
            </div>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="fp_bref" label="Bank Ref #">
                <Input
                  id="fp_bref"
                  value={form.data.bank_reference}
                  onChange={(e) => form.setData('bank_reference', e.target.value)}
                />
              </Field>
              <Field id="fp_sref" label="SWIFT / UTR Ref">
                <Input
                  id="fp_sref"
                  value={form.data.swift_reference}
                  onChange={(e) => form.setData('swift_reference', e.target.value)}
                />
              </Field>
            </div>
            <Button type="submit" disabled={form.processing || partners.length === 0} className="w-full">
              Record Payment (Pending Approval)
            </Button>
          </form>
        </div>
      </div>
    </AppShell>
  );
}
