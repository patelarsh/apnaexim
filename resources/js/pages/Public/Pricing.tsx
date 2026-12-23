import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { PublicLayout } from '@/layouts/PublicLayout';

interface PlanRow {
  id: string;
  code: string;
  name: string;
  description: string | null;
  monthly_price: string | null;
  annual_price: string | null;
  currency_code: string;
  trial_days: number;
}

export default function PublicPricing({
  plans = [],
  addons = [],
}: {
  plans?: PlanRow[];
  addons?: Array<{ id: string; name: string; feature_key: string; monthly_price: string | null; currency_code: string }>;
}) {
  const [cycle, setCycle] = useState<'monthly' | 'annual'>('monthly');

  return (
    <PublicLayout>
      <Head title="Pricing — ApnaExim" />
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <div className="flex flex-wrap items-end justify-between gap-4">
          <div className="space-y-2 max-w-2xl">
            <h1 className="text-[30px] font-bold">Subscription Plans</h1>
            <p className="text-[14px] text-[var(--color-text-muted)]">
              Plans are dynamically managed in the platform catalog. Prices shown on localhost are configurable demonstration values until final commercial launch approval.
            </p>
          </div>
          <div className="inline-flex rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] p-1 text-[13px]">
            <button
              type="button"
              onClick={() => setCycle('monthly')}
              className={`px-3 py-1.5 rounded-[4px] ${cycle === 'monthly' ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)]' : ''}`}
            >
              Monthly
            </button>
            <button
              type="button"
              onClick={() => setCycle('annual')}
              className={`px-3 py-1.5 rounded-[4px] ${cycle === 'annual' ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)]' : ''}`}
            >
              Annual
            </button>
          </div>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
          {plans.map((plan) => {
            const price = cycle === 'annual' ? plan.annual_price : plan.monthly_price;
            return (
              <div key={plan.id} className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 flex flex-col justify-between space-y-4">
                <div className="space-y-2">
                  <h2 className="text-[17px] font-semibold">{plan.name}</h2>
                  <div className="text-[22px] font-bold tabular-nums">
                    {price ? `${plan.currency_code} ${price}` : 'Custom / Unpriced'}
                  </div>
                  <p className="text-[12px] text-[var(--color-text-muted)]">
                    {plan.description ?? 'Configurable entitlement limits, multi-branch support, and audit logging.'}
                  </p>
                </div>
                <Link
                  href="/register"
                  className="inline-flex items-center justify-center h-9 px-4 rounded-[6px] text-[13px] font-medium bg-[var(--color-accent)] text-[var(--color-accent-fg)] hover:bg-[var(--color-accent-hover)]"
                >
                  Start {plan.trial_days || 14}-day trial
                </Link>
              </div>
            );
          })}
        </div>

        {addons.length > 0 && (
          <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 space-y-2">
            <h2 className="text-[15px] font-semibold">Configurable add-ons</h2>
            <ul className="grid grid-cols-1 md:grid-cols-3 gap-3 text-[13px] text-[var(--color-text-muted)]">
              {addons.map((a) => (
                <li key={a.id} className="border border-[var(--color-border)] rounded-[6px] p-3">
                  <div className="font-medium text-[var(--color-text)]">{a.name}</div>
                  <div className="font-mono text-[11px]">{a.feature_key}</div>
                </li>
              ))}
            </ul>
          </div>
        )}
      </section>
    </PublicLayout>
  );
}
