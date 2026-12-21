import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AdminShell } from '@/layouts/AdminShell';

export default function AdminSubscriptions() {
  return (
    <AdminShell title="Subscriptions & plans">
      <Head title="Admin Subscriptions" />
      <EmptyState
        title="Razorpay integration not configured"
        description="Plan catalog and entitlements are configurable in PostgreSQL. Live payment billing activates only after Razorpay merchant KYC, keys, and webhook verification are complete."
      />
    </AdminShell>
  );
}
