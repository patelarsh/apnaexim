import { Head, usePage } from '@inertiajs/react';
import { EmptyState } from '@/components/ui/States';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import type { SharedProps } from '@/types';

export default function SettingsBranches() {
  const { branches } = usePage<SharedProps>().props;

  return (
    <AppShell
      title="Branches"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Branches' }]}
    >
      <Head title="Branches" />
      {branches.length === 0 ? (
        <EmptyState
          title="No branches configured"
          description="Completing onboarding creates your Head Office branch automatically."
        />
      ) : (
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Code</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Branch name</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Type</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {branches.map((branch) => (
                <tr key={branch.id}>
                  <td className="py-2.5 px-4 font-mono">{branch.code}</td>
                  <td className="py-2.5 px-4 font-medium">{branch.name}</td>
                  <td className="py-2.5 px-4">
                    <StatusTag
                      tone={branch.is_head_office ? 'success' : 'neutral'}
                      label={branch.is_head_office ? 'Head office' : 'Branch'}
                    />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </AppShell>
  );
}
