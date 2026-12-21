import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Input } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AdminShell } from '@/layouts/AdminShell';
import type { SubscriptionPlanRow } from '@/types';

function PlanRowEditor({ plan }: { plan: SubscriptionPlanRow }) {
  const [monthly, setMonthly] = useState(plan.monthly_price ?? '');
  const [annual, setAnnual] = useState(plan.annual_price ?? '');

  const save = () => {
    router.patch(`/admin/subscriptions/plans/${plan.id}`, {
      monthly_price: monthly === '' ? null : monthly,
      annual_price: annual === '' ? null : annual,
      is_active: plan.is_active,
    });
  };

  return (
    <tr>
      <td className="py-2.5 px-4 font-medium">{plan.name}</td>
      <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{plan.code}</td>
      <td className="py-2.5 px-4">
        <Input
          aria-label={`${plan.name} monthly price`}
          type="number"
          step="0.01"
          min="0"
          placeholder="Unpriced"
          className="max-w-[140px] tabular-nums"
          value={monthly}
          onChange={(e) => setMonthly(e.target.value)}
        />
      </td>
      <td className="py-2.5 px-4">
        <Input
          aria-label={`${plan.name} annual price`}
          type="number"
          step="0.01"
          min="0"
          placeholder="Unpriced"
          className="max-w-[140px] tabular-nums"
          value={annual}
          onChange={(e) => setAnnual(e.target.value)}
        />
      </td>
      <td className="py-2.5 px-4">
        <StatusTag tone={plan.is_active ? 'success' : 'neutral'} label={plan.is_active ? 'Active' : 'Inactive'} />
      </td>
      <td className="py-2.5 px-4">
        <Button size="sm" variant="outline" onClick={save}>
          Save
        </Button>
      </td>
    </tr>
  );
}

export default function AdminSubscriptions({
  plans,
  gateway_configured,
}: {
  plans: SubscriptionPlanRow[];
  gateway_configured: boolean;
}) {
  return (
    <AdminShell title="Subscriptions & plans">
      <Head title="Admin Subscriptions" />
      <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 flex flex-wrap items-center justify-between gap-3">
        <p className="text-[13px] text-[var(--color-text)]">
          Payment gateway (Razorpay India): {gateway_configured ? 'Active' : 'Not configured (configure sandbox keys in Phase 2 billing milestone).'}
        </p>
        <StatusTag tone={gateway_configured ? 'success' : 'warning'} label={gateway_configured ? 'Configured' : 'Disabled'} />
      </div>
      <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
        <table className="w-full text-left border-collapse text-[13px]">
          <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
            <tr>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Plan</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Code</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Monthly (INR)</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Annual (INR)</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
              <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--color-border)]">
            {plans.map((plan) => (
              <PlanRowEditor key={plan.id} plan={plan} />
            ))}
          </tbody>
        </table>
      </div>
    </AdminShell>
  );
}
