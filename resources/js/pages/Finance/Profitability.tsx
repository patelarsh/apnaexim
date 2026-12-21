import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface OrderProfitRow {
  order_number: string;
  revenue_base: string;
  freight_cost: string;
  operational_expenses_base: string;
  realized_fx_gain_loss_base: string;
  net_contribution_base: string;
  margin_percent: string;
  is_provisional: boolean;
}

interface RealizationRow {
  id: string;
  invoice_number: string | null;
  shipping_bill_ref: string | null;
  expected_realization_date: string;
  currency_code: string;
  invoice_amount: string;
  realized_amount: string;
  firc_fira_ref: string | null;
  ebrc_ref: string | null;
  status: string;
}

interface ExpenseRow {
  id: string;
  expense_number: string;
  expense_category: string;
  expense_date: string;
  currency_code: string;
  actual_amount: string;
  actual_amount_base: string;
  status: string;
}

interface Props {
  tab: string;
  orderProfitability: OrderProfitRow[];
  cashFlow: {
    expected_inflows: string;
    expected_outflows: string;
    net_projected_cash_flow: string;
  };
  realizations: RealizationRow[];
  expenses: ExpenseRow[];
  invoices: Array<{ id: string; invoice_number: string }>;
  orders: Array<{ id: string; order_number: string }>;
}

export default function FinanceProfitability({
  tab,
  orderProfitability,
  cashFlow,
  realizations,
  expenses,
  invoices,
  orders,
}: Props) {
  const [activeTab, setActiveTab] = useState(tab || 'profitability');

  const realForm = useForm({
    export_invoice_id: invoices[0]?.id || '',
    shipping_bill_ref: '',
    expected_realization_date: new Date().toISOString().slice(0, 10),
    realized_amount: '0',
    bank_charges_deducted: '0',
    firc_fira_ref: '',
    ebrc_ref: '',
  });

  const expForm = useForm({
    expense_category: 'customs_clearance',
    expense_date: new Date().toISOString().slice(0, 10),
    export_order_id: orders[0]?.id || '',
    currency_code: 'INR',
    exchange_rate_to_base: '1',
    actual_amount: '15000',
    notes: '',
  });

  return (
    <AppShell title="Profitability, Cash Flow & Export Realization" breadcrumbs={[{ label: 'Finance', href: '/finance' }, { label: 'Profitability & e-BRC' }]}>
      <Head title="Profitability & Realization - ApnaExim" />

      <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5">
          <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">Forecasted Inflows (Open e-BRC)</div>
          <div className="mt-1 text-[18px] font-semibold tabular-nums">{cashFlow.expected_inflows}</div>
        </div>
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5">
          <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">Forecasted Outflows (AP + Exp)</div>
          <div className="mt-1 text-[18px] font-semibold tabular-nums">{cashFlow.expected_outflows}</div>
        </div>
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3.5">
          <div className="text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">Projected Net Cash Flow (Estimate)</div>
          <div className="mt-1 text-[18px] font-semibold tabular-nums">{cashFlow.net_projected_cash_flow}</div>
        </div>
      </div>

      <div className="flex flex-wrap gap-1.5 border-b border-[var(--color-border)] pb-3" role="tablist">
        {(
          [
            ['profitability', 'Order Profitability'],
            ['realization', 'Export Realization (FIRC / e-BRC)'],
            ['expenses', 'Operational Expenses'],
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

      {activeTab === 'profitability' ? (
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2.5 px-3 font-medium">Order #</th>
                <th className="py-2.5 px-3 font-medium text-right">Revenue (Base)</th>
                <th className="py-2.5 px-3 font-medium text-right">Freight + Ops Exp</th>
                <th className="py-2.5 px-3 font-medium text-right">FX Gain/Loss</th>
                <th className="py-2.5 px-3 font-medium text-right">Net Contribution</th>
                <th className="py-2.5 px-3 font-medium text-right">Margin %</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {orderProfitability.length === 0 ? (
                <tr>
                  <td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                    No export orders available for profitability analysis yet.
                  </td>
                </tr>
              ) : (
                orderProfitability.map((r) => (
                  <tr key={r.order_number}>
                    <td className="py-2.5 px-3 font-medium">
                      {r.order_number}{' '}
                      {r.is_provisional ? <StatusTag tone="warning" label="Provisional" /> : null}
                    </td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{r.revenue_base}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums">
                      {r.freight_cost} + {r.operational_expenses_base}
                    </td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{r.realized_fx_gain_loss_base}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums font-semibold">{r.net_contribution_base}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{r.margin_percent}%</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      ) : null}

      {activeTab === 'realization' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Invoice #</th>
                  <th className="py-2.5 px-3 font-medium">Shipping Bill</th>
                  <th className="py-2.5 px-3 font-medium text-right">Realized / Invoice</th>
                  <th className="py-2.5 px-3 font-medium">FIRC / e-BRC</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {realizations.map((r) => (
                  <tr key={r.id}>
                    <td className="py-2.5 px-3 font-medium">{r.invoice_number || '—'}</td>
                    <td className="py-2.5 px-3">{r.shipping_bill_ref || '—'}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums">
                      {r.currency_code} {r.realized_amount} / {r.invoice_amount}
                    </td>
                    <td className="py-2.5 px-3 text-[12px]">
                      {r.firc_fira_ref || '—'} / {r.ebrc_ref || '—'}
                    </td>
                    <td className="py-2.5 px-3">
                      <StatusTag tone={r.status === 'realized' ? 'success' : 'warning'} label={r.status} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              realForm.post('/finance/profitability/realizations');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Record export realization</h2>
            <Field id="er_inv" label="Commercial Invoice">
              <Select id="er_inv" value={realForm.data.export_invoice_id} onChange={(e) => realForm.setData('export_invoice_id', e.target.value)}>
                <option value="">Select invoice</option>
                {invoices.map((i) => (
                  <option key={i.id} value={i.id}>
                    {i.invoice_number}
                  </option>
                ))}
              </Select>
            </Field>
            <Field id="er_sb" label="Shipping Bill Ref">
              <Input id="er_sb" value={realForm.data.shipping_bill_ref} onChange={(e) => realForm.setData('shipping_bill_ref', e.target.value)} />
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="er_dt" label="Due Date">
                <Input id="er_dt" type="date" value={realForm.data.expected_realization_date} onChange={(e) => realForm.setData('expected_realization_date', e.target.value)} />
              </Field>
              <Field id="er_amt" label="Realized Amt">
                <Input id="er_amt" type="number" step="0.01" value={realForm.data.realized_amount} onChange={(e) => realForm.setData('realized_amount', e.target.value)} />
              </Field>
            </div>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="er_firc" label="FIRC / FIRA Ref">
                <Input id="er_firc" value={realForm.data.firc_fira_ref} onChange={(e) => realForm.setData('firc_fira_ref', e.target.value)} />
              </Field>
              <Field id="er_ebrc" label="e-BRC Ref">
                <Input id="er_ebrc" value={realForm.data.ebrc_ref} onChange={(e) => realForm.setData('ebrc_ref', e.target.value)} />
              </Field>
            </div>
            <Button type="submit" disabled={realForm.processing || invoices.length === 0} className="w-full">
              Save Realization Record
            </Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'expenses' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Expense #</th>
                  <th className="py-2.5 px-3 font-medium">Category</th>
                  <th className="py-2.5 px-3 font-medium">Date</th>
                  <th className="py-2.5 px-3 font-medium text-right">Amount (Base)</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {expenses.map((ex) => (
                  <tr key={ex.id}>
                    <td className="py-2.5 px-3 font-medium">{ex.expense_number}</td>
                    <td className="py-2.5 px-3 capitalize">{ex.expense_category.replace(/_/g, ' ')}</td>
                    <td className="py-2.5 px-3 tabular-nums">{ex.expense_date}</td>
                    <td className="py-2.5 px-3 text-right tabular-nums">{ex.actual_amount_base}</td>
                    <td className="py-2.5 px-3">
                      <StatusTag tone="neutral" label={ex.status.replace(/_/g, ' ')} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              expForm.post('/finance/profitability/expenses');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Record operational expense</h2>
            <Field id="ex_cat" label="Category">
              <Select id="ex_cat" value={expForm.data.expense_category} onChange={(e) => expForm.setData('expense_category', e.target.value)}>
                <option value="customs_clearance">Customs Clearance</option>
                <option value="port_charges">Port &amp; Terminal Charges</option>
                <option value="inspection">Inspection &amp; Lab</option>
                <option value="certification">Certification</option>
                <option value="bank_charges">Bank Charges</option>
                <option value="commission">Agent Commission</option>
              </Select>
            </Field>
            <Field id="ex_ord" label="Linked Export Order">
              <Select id="ex_ord" value={expForm.data.export_order_id} onChange={(e) => expForm.setData('export_order_id', e.target.value)}>
                <option value="">General / Unlinked</option>
                {orders.map((o) => (
                  <option key={o.id} value={o.id}>
                    {o.order_number}
                  </option>
                ))}
              </Select>
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="ex_dt" label="Date">
                <Input id="ex_dt" type="date" value={expForm.data.expense_date} onChange={(e) => expForm.setData('expense_date', e.target.value)} />
              </Field>
              <Field id="ex_amt" label="Amount">
                <Input id="ex_amt" type="number" step="0.01" value={expForm.data.actual_amount} onChange={(e) => expForm.setData('actual_amount', e.target.value)} />
              </Field>
            </div>
            <Button type="submit" disabled={expForm.processing} className="w-full">
              Save Expense
            </Button>
          </form>
        </div>
      ) : null}
    </AppShell>
  );
}
