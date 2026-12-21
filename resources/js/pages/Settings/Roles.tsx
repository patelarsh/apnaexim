import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AppShell } from '@/layouts/AppShell';

export default function SettingsRoles() {
  return (
    <AppShell
      title="Roles & permissions"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Roles' }]}
    >
      <Head title="Roles & Permissions" />
      <EmptyState
        title="System roles are seeded in PostgreSQL"
        description="14 organization roles and 5 platform roles with module/action permissions are defined by PermissionSeeder. Custom role management UI activates once the database runtime is online."
      />
    </AppShell>
  );
}
