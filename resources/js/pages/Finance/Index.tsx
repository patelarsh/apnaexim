import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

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
  const [activeTab, setActiveTab] = useState(tab || 'receivables');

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

  return (
    <AppShell title="Operational Finance (AR, AP & Trade Payments)" breadcrumbs={[{ label: 'Operational Finance' }]}>
      <Head title="Operational Finance - ApnaExim" />

      <div className="flex flex-wrap gap-1.5 border-b border-[var(--color-border)] pb-3" role="tablist">
        {(
          [
            ['receivables', 'Accounts Receivable'],
            ['payables', 'Accounts Payable'],
            ['payments', 'Payments & Receipts'],
          ] as const
        ).map(([key, label]) => (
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

      <div className="grid grid-cols-2 md:grid-cols-6 gap-3">
        {[
          ['Current', activeAging.current],
          ['1–30 Days', activeAging.d1_30],
          ['31–60 Days', activeAging.d31_60],
          ['61–90 Days', activeAging.d61_90],
          ['90+ Days', activeAging.d90_plus],
          ['Total Open', activeAging.total],
        ].map(([lbl, val]) => (
          <div key={String(lbl)} className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3">
            <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">{lbl}</div>
            <div className="mt-1 text-[16px] font-semibold tabular-nums">{val}</div>
          </div>
        ))}
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          {activeTab === 'payments' ? (
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Payment #</th>
                  <th className="py-2.5 px-3 font-medium">Partner</th>
                  <th className="py-2.5 px-3 font-medium">Method</th>
                  <th className="py-2.5 px-3 font-medium text-right">Amount / Alloc</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                  <th className="py-2.5 px-3 font-medium">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {payments.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No payments or receipts recorded yet.
                    </td>
                  </tr>
                ) : (
                  payments.map((p) => (
                    <tr key={p.id}>
                      <td className="py-2.5 px-3 font-medium">
                        <div>{p.payment_number}</div>
                        <div className="text-[11px] text-[var(--color-text-muted)]">
                          {p.direction === 'inbound_receipt' ? 'Receipt' : 'Outbound'} · {p.payment_date}
                        </div>
                      </td>
                      <td className="py-2.5 px-3">{p.partner_name || '—'}</td>
                      <td className="py-2.5 px-3">{p.payment_method}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums">
                        {p.currency_code} {p.amount}
                        <div className="text-[11px] text-[var(--color-text-muted)]">Alloc: {p.allocated_amount}</div>
                      </td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone={payTone(p.status)} label={p.status.replace(/_/g, ' ')} />
                      </td>
                      <td className="py-2.5 px-3">
                        {p.status === 'pending_approval' ? (
                          <button
                            type="button"
                            onClick={() => router.post(`/finance/payments/${p.id}/approve`)}
                            className="text-[12px] font-medium text-[var(--color-accent)] hover:underline"
                          >
                            Approve &amp; Post
                          </button>
                        ) : (
                          '—'
                        )}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          ) : (
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Invoice #</th>
                  <th className="py-2.5 px-3 font-medium">Partner</th>
                  <th className="py-2.5 px-3 font-medium">Date</th>
                  <th className="py-2.5 px-3 font-medium text-right">Total</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {(activeTab === 'payables' ? supplierInvoices : commercialInvoices).length === 0 ? (
                  <tr>
                    <td colSpan={5} className="py-8 px-3 text-center text-[var(--color-text-muted)]">
                      No {activeTab === 'payables' ? 'supplier payables' : 'commercial invoice receivables'} found yet.
                    </td>
                  </tr>
                ) : (
                  (activeTab === 'payables' ? supplierInvoices : commercialInvoices).map((inv) => (
                    <tr key={inv.id}>
                      <td className="py-2.5 px-3 font-medium">{inv.invoice_number}</td>
                      <td className="py-2.5 px-3">{inv.partner_name || '—'}</td>
                      <td className="py-2.5 px-3 tabular-nums">{inv.invoice_date}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums">
                        {inv.currency_code} {inv.total_amount}
                      </td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone="neutral" label={inv.status} />
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          )}
        </div>

        <form
          onSubmit={(e) => {
            e.preventDefault();
            form.post('/finance/payments');
          }}
          className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
        >
          <h2 className="text-[15px] font-semibold">Record receipt / payment</h2>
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
    </AppShell>
  );
}
