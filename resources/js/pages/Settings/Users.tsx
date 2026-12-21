import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AppShell } from '@/layouts/AppShell';

export default function SettingsUsers() {
  return (
    <AppShell
      title="Users & invitations"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Users' }]}
    >
      <Head title="Users" />
      <EmptyState
        title="Team invitations require transactional email configuration"
        description="Configure SMTP or an authorized email provider in your environment to dispatch organization invitations and verify new member accounts."
      />
    </AppShell>
  );
}
