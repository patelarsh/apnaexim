import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { AdminShell } from '@/layouts/AdminShell';

export default function AdminAuditLogs() {
  return (
    <AdminShell title="Platform audit logs">
      <Head title="Admin Audit Logs" />
      <EmptyState
        title="Tamper-resistant audit logging enabled"
        description="The runtime PostgreSQL role (apnaexim_app) holds INSERT and SELECT privileges only on audit_logs; UPDATE and DELETE are revoked."
      />
    </AdminShell>
  );
}
