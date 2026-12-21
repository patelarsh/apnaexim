import { Head } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { StatusTag } from '@/components/ui/StatusTag';
import { AdminShell } from '@/layouts/AdminShell';
import { formatTimestamp } from '@/lib/utils';

interface OrgRow {
  id: string;
  slug: string;
  status: string;
  data_region: string;
  created_at: string;
  legal_name: string | null;
  country_code: string | null;
}

export default function AdminOrganizations({ organizations }: { organizations: OrgRow[] }) {
  return (
    <AdminShell title="Organizations">
      <Head title="Admin Organizations" />
      {organizations.length === 0 ? (
        <EmptyState
          title="No organizations registered yet"
          description="Tenant organizations appear here once registered. Customer business records remain inaccessible without an approved support grant."
        />
      ) : (
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Organization</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Slug</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Region</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Created</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {organizations.map((org) => (
                <tr key={org.id}>
                  <td className="py-2.5 px-4 font-medium">{org.legal_name || org.slug}</td>
                  <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{org.slug}</td>
                  <td className="py-2.5 px-4 text-[var(--color-text-muted)]">{org.data_region}</td>
                  <td className="py-2.5 px-4">
                    <StatusTag tone={org.status === 'active' ? 'success' : 'neutral'} label={org.status} />
                  </td>
                  <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                    {formatTimestamp(org.created_at)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </AdminShell>
  );
}
