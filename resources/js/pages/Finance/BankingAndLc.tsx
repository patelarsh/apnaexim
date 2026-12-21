import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface BankTxRow {
  id: string;
  transaction_date: string;
  direction: string;
  amount: string;
  currency_code: string;
  bank_reference: string | null;
  description: string | null;
  bank_name: string | null;
  reconciliation_status: string;
}

interface LcRow {
  id: string;
  lc_number: string;
  lc_type: string;
  issuing_bank: string;
  currency_code: string;
  lc_amount: string;
  utilized_amount: string;
  expiry_date: string;
  status: string;
}

interface FxRow {
  id: string;
  from_currency: string;
  to_currency: string;
  rate: string;
  rate_type: string;
  source_label: string;
  effective_date: string;
}

interface Props {
  tab: string;
  bankTransactions: BankTxRow[];
  payments: Array<{ id: string; payment_number: string; currency_code: string; amount: string }>;
  lcs: LcRow[];
  fxRates: FxRow[];
}

export default function BankingAndLc({ tab, bankTransactions, payments, lcs, fxRates }: Props) {
  const [activeTab, setActiveTab] = useState(tab || 'reconciliation');

  const lcForm = useForm({
    lc_number: '',
    lc_type: 'export_received',
    issuing_bank: '',
    currency_code: 'USD',
    lc_amount: '25000',
    issue_date: new Date().toISOString().slice(0, 10),
    expiry_date: new Date().toISOString().slice(0, 10),
    tolerance_percent: '5',
  });

  const fxForm = useForm({
    from_currency: 'USD',
    to_currency: 'INR',
    rate: '84.500000',
    rate_type: 'manual_override',
    source_label: 'Manual Authorized Entry',
    effective_date: new Date().toISOString().slice(0, 10),
    reason: '',
  });

  return (
    <AppShell title="Bank Reconciliation, FX & Letters of Credit" breadcrumbs={[{ label: 'Finance', href: '/finance' }, { label: 'Banking, FX & LC' }]}>
      <Head title="Banking, FX & LC - ApnaExim" />

      <div className="flex flex-wrap gap-1.5 border-b border-[var(--color-border)] pb-3" role="tablist">
        {(
          [
            ['reconciliation', 'Bank Reconciliation'],
            ['lc', 'Letters of Credit (UCP 600)'],
            ['fx', 'FX Rate Snapshots'],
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

      {activeTab === 'reconciliation' ? (
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2.5 px-3 font-medium">Date</th>
                <th className="py-2.5 px-3 font-medium">Bank</th>
                <th className="py-2.5 px-3 font-medium">Reference / Desc</th>
                <th className="py-2.5 px-3 font-medium text-right">Amount</th>
                <th className="py-2.5 px-3 font-medium">Status</th>
                <th className="py-2.5 px-3 font-medium">Match</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {bankTransactions.length === 0 ? (
                <tr>
                  <td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                    No imported bank statement transactions yet.
                  </td>
                </tr>
              ) : (
                bankTransactions.map((tx) => (
                  <tr key={tx.id}>
                    <td className="py-2.5 px-3 tabular-nums">{tx.transaction_date}</td>
                    <td className="py-2.5 px-3">{tx.bank_name || '—'}</td>
                    <td className="py-2.5 px-3">
                      <div>{tx.bank_reference || '—'}</div>
                      <div className="text-[11px] text-[var(--color-text-muted)]">{tx.description}</div>
                    </td>
                    <td className="py-2.5 px-3 text-right tabular-nums">
                      {tx.currency_code} {tx.amount}
                    </td>
                    <td className="py-2.5 px-3">
                      <StatusTag tone={tx.reconciliation_status === 'approved' ? 'success' : 'warning'} label={tx.reconciliation_status} />
                    </td>
                    <td className="py-2.5 px-3">
                      {tx.reconciliation_status !== 'approved' && payments[0] ? (
                        <button
                          type="button"
                          onClick={() =>
                            router.post('/finance/banking/reconcile', {
                              bank_transaction_id: tx.id,
                              payment_id: payments[0]?.id,
                            })
                          }
                          className="text-[12px] font-medium text-[var(--color-accent)] hover:underline"
                        >
                          Match {payments[0].payment_number}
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
        </div>
      ) : null}

      {activeTab === 'lc' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">LC #</th>
                  <th className="py-2.5 px-3 font-medium">Issuing Bank</th>
                  <th className="py-2.5 px-3 font-medium text-right">Amount / Utilized</th>
                  <th className="py-2.5 px-3 font-medium">Expiry</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {lcs.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No Letters of Credit recorded yet.
                    </td>
                  </tr>
                ) : (
                  lcs.map((l) => (
                    <tr key={l.id}>
                      <td className="py-2.5 px-3 font-medium">{l.lc_number}</td>
                      <td className="py-2.5 px-3">{l.issuing_bank}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums">
                        {l.currency_code} {l.lc_amount} ({l.utilized_amount})
                      </td>
                      <td className="py-2.5 px-3 tabular-nums">{l.expiry_date}</td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone="neutral" label={l.status} />
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              lcForm.post('/finance/banking/lc', { onSuccess: () => lcForm.reset() });
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Record Letter of Credit</h2>
            <Field id="lc_num" label="LC Number" required>
              <Input id="lc_num" value={lcForm.data.lc_number} onChange={(e) => lcForm.setData('lc_number', e.target.value)} required />
            </Field>
            <Field id="lc_bank" label="Issuing Bank" required>
              <Input id="lc_bank" value={lcForm.data.issuing_bank} onChange={(e) => lcForm.setData('issuing_bank', e.target.value)} required />
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="lc_cur" label="Currency">
                <Input id="lc_cur" maxLength={3} value={lcForm.data.currency_code} onChange={(e) => lcForm.setData('currency_code', e.target.value.toUpperCase())} />
              </Field>
              <Field id="lc_amt" label="Amount">
                <Input id="lc_amt" type="number" step="0.01" value={lcForm.data.lc_amount} onChange={(e) => lcForm.setData('lc_amount', e.target.value)} />
              </Field>
              <Field id="lc_iss" label="Issue Date">
                <Input id="lc_iss" type="date" value={lcForm.data.issue_date} onChange={(e) => lcForm.setData('issue_date', e.target.value)} />
              </Field>
              <Field id="lc_exp" label="Expiry Date">
                <Input id="lc_exp" type="date" value={lcForm.data.expiry_date} onChange={(e) => lcForm.setData('expiry_date', e.target.value)} />
              </Field>
            </div>
            <Button type="submit" disabled={lcForm.processing} className="w-full">
              Save LC Record
            </Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'fx' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Pair</th>
                  <th className="py-2.5 px-3 font-medium text-right">Rate</th>
                  <th className="py-2.5 px-3 font-medium">Type</th>
                  <th className="py-2.5 px-3 font-medium">Source</th>
                  <th className="py-2.5 px-3 font-medium">Effective</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {fxRates.map((f) => (
                  <tr key={f.id}>
                    <td className="py-2.5 px-3 font-medium">
                      {f.from_currency}/{f.to_currency}
                    </td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{f.rate}</td>
                    <td className="py-2.5 px-3">{f.rate_type}</td>
                    <td className="py-2.5 px-3">{f.source_label}</td>
                    <td className="py-2.5 px-3 tabular-nums">{f.effective_date}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              fxForm.post('/finance/banking/fx');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Record FX rate snapshot</h2>
            <div className="grid grid-cols-3 gap-2">
              <Field id="fx_from" label="From">
                <Input id="fx_from" maxLength={3} value={fxForm.data.from_currency} onChange={(e) => fxForm.setData('from_currency', e.target.value.toUpperCase())} />
              </Field>
              <Field id="fx_to" label="To">
                <Input id="fx_to" maxLength={3} value={fxForm.data.to_currency} onChange={(e) => fxForm.setData('to_currency', e.target.value.toUpperCase())} />
              </Field>
              <Field id="fx_rate" label="Rate">
                <Input id="fx_rate" type="number" step="0.000001" value={fxForm.data.rate} onChange={(e) => fxForm.setData('rate', e.target.value)} />
              </Field>
            </div>
            <Field id="fx_type" label="Rate Type">
              <Select id="fx_type" value={fxForm.data.rate_type} onChange={(e) => fxForm.setData('rate_type', e.target.value)}>
                <option value="official">Official Reference</option>
                <option value="manual_override">Manual Authorized Override</option>
              </Select>
            </Field>
            <Field id="fx_src" label="Source">
              <Input id="fx_src" value={fxForm.data.source_label} onChange={(e) => fxForm.setData('source_label', e.target.value)} />
            </Field>
            <Button type="submit" disabled={fxForm.processing} className="w-full">
              Save FX Snapshot
            </Button>
          </form>
        </div>
      ) : null}
    </AppShell>
  );
}
