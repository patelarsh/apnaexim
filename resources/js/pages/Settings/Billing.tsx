import { Head } from '@inertiajs/react';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import type { SubscriptionPlanRow } from '@/types';

export default function SettingsBilling({
  gateway_configured,
  gateway_name,
  plans,
}: {
  gateway_configured: boolean;
  gateway_name: string;
  plans: SubscriptionPlanRow[];
}) {
  return (
    <AppShell
      title="Subscription & billing"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Billing' }]}
    >
      <Head title="Subscription & Billing" />

      <div className="flex flex-wrap items-center justify-between gap-3 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4">
        <div className="space-y-1">
          <h2 className="text-[15px] font-semibold">Payment provider: {gateway_name}</h2>
          <p className="text-[13px] text-[var(--color-text-muted)]">
            {gateway_configured
              ? 'Payment processing is active.'
              : 'Disabled until Razorpay merchant verification, sandbox/live credentials, and webhook secrets are configured. Stripe remains deferred for future international expansion.'}
          </p>
        </div>
        <StatusTag
          tone={gateway_configured ? 'success' : 'warning'}
          label={gateway_configured ? 'Configured' : 'Not configured'}
        />
      </div>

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
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {plans.length === 0 ? (
                <tr>
                  <td colSpan={5} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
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
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </section>
    </AppShell>
  );
}
