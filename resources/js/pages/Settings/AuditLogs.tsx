import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AppShell } from '@/layouts/AppShell';

export default function SettingsAuditLogs() {
  return (
    <AppShell
      title="Audit logs"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Audit Logs' }]}
    >
      <Head title="Audit Logs" />
      <EmptyState
        title="Append-only audit trail active"
        description="Once connected to PostgreSQL, every login, permission change, onboarding update, support access grant, and future document/payment event is recorded here with sensitive fields automatically redacted."
      />
    </AppShell>
  );
}
