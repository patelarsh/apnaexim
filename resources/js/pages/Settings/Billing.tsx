import { Head, router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import type { SharedProps, SubscriptionPlanRow } from '@/types';

interface ActiveSubscription {
  id: string;
  status: string;
  billing_cycle: string;
  gateway_provider: string;
  trial_ends_at: string | null;
  current_period_end: string | null;
  grace_ends_at: string | null;
  cancelled_at: string | null;
  plan_code: string;
  plan_name: string;
  monthly_price: string | null;
  annual_price: string | null;
  currency_code: string;
}

interface SubInvoice {
  id: string;
  invoice_number: string;
  total_amount: string;
  currency_code: string;
  status: string;
  issued_at: string;
}

interface SubPayment {
  id: string;
  provider: string;
  provider_payment_id: string | null;
  amount: string;
  currency_code: string;
  status: string;
  created_at: string;
}

export default function SettingsBilling({
  gateway_configured,
  gateway_name,
  plans,
  subscription = null,
  invoices = [],
  payments = [],
}: {
  gateway_configured: boolean;
  gateway_name: string;
  plans: SubscriptionPlanRow[];
  subscription?: ActiveSubscription | null;
  invoices?: SubInvoice[];
  payments?: SubPayment[];
}) {
  const { errors } = usePage<SharedProps>().props;

  return (
    <AppShell
      title="Subscription & billing"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Billing' }]}
    >
      <Head title="Subscription & Billing" />

      <div className="space-y-5">
        {errors?.billing && (
          <div role="alert" className="border border-[var(--color-danger)] bg-[var(--color-danger-bg)] text-[var(--color-danger)] rounded-[8px] px-4 py-3 text-[13px]">
            {errors.billing}
          </div>
        )}

        <div className="flex flex-wrap items-center justify-between gap-3 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
          <div className="space-y-1">
            <h2 className="text-[15px] font-semibold">Payment provider: {gateway_name}</h2>
            <p className="text-[13px] text-[var(--color-text-muted)]">
              {gateway_configured
                ? 'Razorpay integration is configured via environment credentials. Live billing requires merchant KYC verification.'
                : 'Disabled until Razorpay merchant verification, sandbox/live credentials, and webhook secrets are configured. Stripe remains deferred for future international expansion.'}
            </p>
          </div>
          <StatusTag
            tone={gateway_configured ? 'success' : 'warning'}
            label={gateway_configured ? 'Configured' : 'Not configured'}
          />
        </div>

        {subscription && (
          <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 flex flex-wrap items-center justify-between gap-3">
            <div className="space-y-1 text-[13px]">
              <div className="flex items-center gap-2">
                <span className="font-semibold text-[15px]">Current plan: {subscription.plan_name}</span>
                <StatusTag
                  tone={subscription.status === 'active' ? 'success' : subscription.status === 'grace' ? 'warning' : 'neutral'}
                  label={subscription.status}
                />
              </div>
              <div className="text-[var(--color-text-muted)]">
                Billing cycle: <span className="font-mono">{subscription.billing_cycle}</span>
                {subscription.grace_ends_at && ` | Grace ends: ${subscription.grace_ends_at.slice(0, 10)}`}
                {subscription.trial_ends_at && ` | Trial ends: ${subscription.trial_ends_at.slice(0, 10)}`}
              </div>
            </div>
            {subscription.status !== 'cancelled' && (
              <Button
                variant="secondary"
                size="sm"
                onClick={() => router.post('/settings/billing/cancel')}
              >
                Cancel subscription
              </Button>
            )}
          </div>
        )}

        <section className="space-y-3">
          <h2 className="text-[15px] font-semibold">Configurable subscription plans</h2>
          <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Plan</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Code</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Monthly price</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Annual price</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {plans.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
                      No plans loaded yet. Run PlanSeeder after database initialization.
                    </td>
                  </tr>
                ) : (
                  plans.map((plan) => (
                    <tr key={plan.id}>
                      <td className="py-2.5 px-4 font-medium">{plan.name}</td>
                      <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{plan.code}</td>
                      <td className="py-2.5 px-4 tabular-nums">
                        {plan.monthly_price ? `${plan.currency_code} ${plan.monthly_price}` : 'Unpriced (configure in Admin)'}
                      </td>
                      <td className="py-2.5 px-4 tabular-nums">
                        {plan.annual_price ? `${plan.currency_code} ${plan.annual_price}` : 'Unpriced (configure in Admin)'}
                      </td>
                      <td className="py-2.5 px-4">
                        <StatusTag
                          tone={plan.is_active ? 'success' : 'neutral'}
                          label={plan.is_active ? 'Active' : 'Inactive'}
                        />
                      </td>
                      <td className="py-2.5 px-4 text-right">
                        <Button
                          size="sm"
                          variant="secondary"
                          onClick={() => router.post('/settings/billing/change-plan', { plan_code: plan.code, billing_cycle: 'monthly' })}
                        >
                          Select
                        </Button>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </section>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
            <div className="px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">Subscription invoices</h2>
            </div>
            <table className="w-full text-left border-collapse text-[12px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2 px-3">Number</th>
                  <th className="py-2 px-3">Amount</th>
                  <th className="py-2 px-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {invoices.length === 0 ? (
                  <tr><td colSpan={3} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No invoices yet.</td></tr>
                ) : invoices.map((inv) => (
                  <tr key={inv.id}>
                    <td className="py-2 px-3 font-mono">{inv.invoice_number}</td>
                    <td className="py-2 px-3 tabular-nums">{inv.currency_code} {inv.total_amount}</td>
                    <td className="py-2 px-3"><StatusTag tone={inv.status === 'paid' ? 'success' : 'neutral'} label={inv.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
            <div className="px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">Payment history</h2>
            </div>
            <table className="w-full text-left border-collapse text-[12px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2 px-3">Provider</th>
                  <th className="py-2 px-3">Amount</th>
                  <th className="py-2 px-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {payments.length === 0 ? (
                  <tr><td colSpan={3} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No payments recorded.</td></tr>
                ) : payments.map((p) => (
                  <tr key={p.id}>
                    <td className="py-2 px-3 font-mono">{p.provider}</td>
                    <td className="py-2 px-3 tabular-nums">{p.currency_code} {p.amount}</td>
                    <td className="py-2 px-3"><StatusTag tone={p.status === 'captured' ? 'success' : 'error'} label={p.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>
        </div>
      </div>
    </AppShell>
  );
}
