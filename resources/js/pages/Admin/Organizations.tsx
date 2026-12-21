import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AdminShell } from '@/layouts/AdminShell';

export default function AdminOrganizations() {
  return (
    <AdminShell title="Organizations">
      <Head title="Admin Organizations" />
      <EmptyState
        title="No organizations registered yet"
        description="Tenant organizations appear here once created via workspace registration. Business documents remain inaccessible without a customer-approved support grant."
      />
    </AdminShell>
  );
}
