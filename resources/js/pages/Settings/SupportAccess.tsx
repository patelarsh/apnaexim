import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AppShell } from '@/layouts/AppShell';

export default function SettingsSupportAccess() {
  return (
    <AppShell
      title="Support access grants"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Support Access' }]}
    >
      <Head title="Support Access" />
      <EmptyState
        title="No active support access requests"
        description="Spaceon support staff never receive unrestricted access to your workspace. Any diagnostic request requires your explicit approval, expires automatically within 60 minutes, and is recorded in Audit Logs."
      />
    </AppShell>
  );
}
