import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { EmptyState } from '@/components/ui/States';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface BranchRow {
  id: string;
  code: string;
  name: string;
  state: string | null;
  gstin: string | null;
  is_head_office: boolean;
  is_active: boolean;
}

export default function SettingsBranches({
  branch_list,
  branch_limit,
}: {
  branch_list: BranchRow[];
  branch_limit: string | null;
}) {
  const { data, setData, post, processing, errors, reset } = useForm({
    code: '',
    name: '',
    state: '',
    address: '',
    gstin: '',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/settings/branches', { onSuccess: () => reset() });
  };

  return (
    <AppShell
      title="Branches"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Branches' }]}
    >
      <Head title="Branches" />

      <div className="flex flex-wrap items-center justify-between gap-2 text-[13px] text-[var(--color-text-muted-canvas)]">
        <span>Active branches: {branch_list.filter((b) => b.is_active).length}</span>
        <span>Plan limit: {branch_limit ?? 'Not configured'}</span>
      </div>

      {branch_list.length === 0 ? (
        <EmptyState
          title="No branches configured"
          description="Complete onboarding to create your Head Office branch, or add a branch below."
        />
      ) : (
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Code</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Branch name</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">State</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">GSTIN</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {branch_list.map((branch) => (
                <tr key={branch.id}>
                  <td className="py-2.5 px-4 font-mono">{branch.code}</td>
                  <td className="py-2.5 px-4 font-medium">{branch.name}</td>
                  <td className="py-2.5 px-4 text-[var(--color-text-muted)]">{branch.state || '-'}</td>
                  <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{branch.gstin || '-'}</td>
                  <td className="py-2.5 px-4">
                    <StatusTag
                      tone={branch.is_active ? 'success' : 'neutral'}
                      label={branch.is_head_office ? 'Head office' : branch.is_active ? 'Active' : 'Inactive'}
                    />
                  </td>
                  <td className="py-2.5 px-4">
                    {!branch.is_head_office ? (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => router.post(`/settings/branches/${branch.id}/toggle`)}
                      >
                        {branch.is_active ? 'Deactivate' : 'Activate'}
                      </Button>
                    ) : (
                      <span className="text-[12px] text-[var(--color-text-muted)]">Locked</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <section className="space-y-4 max-w-3xl pt-2">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">
          Add branch
        </h2>
        <form onSubmit={submit} className="grid grid-cols-1 md:grid-cols-2 gap-4" noValidate>
          <Field id="code" label="Branch code" error={errors.code} required>
            <Input
              id="code"
              value={data.code}
              onChange={(e) => setData('code', e.target.value.toUpperCase())}
              placeholder="MUM-01"
              required
            />
          </Field>
          <Field id="name" label="Branch name" error={errors.name} required>
            <Input
              id="name"
              value={data.name}
              onChange={(e) => setData('name', e.target.value)}
              placeholder="Mumbai Export Unit"
              required
            />
          </Field>
          <Field id="state" label="State" error={errors.state}>
            <Input id="state" value={data.state} onChange={(e) => setData('state', e.target.value)} />
          </Field>
          <Field id="gstin" label="Branch GSTIN" hint="Format validated only" error={errors.gstin}>
            <Input
              id="gstin"
              maxLength={15}
              value={data.gstin}
              onChange={(e) => setData('gstin', e.target.value.toUpperCase())}
            />
          </Field>
          <div className="md:col-span-2">
            <Field id="address" label="Address" error={errors.address}>
              <Input id="address" value={data.address} onChange={(e) => setData('address', e.target.value)} />
            </Field>
          </div>
          <div>
            <Button type="submit" disabled={processing}>
              {processing ? 'Saving...' : 'Create branch'}
            </Button>
          </div>
        </form>
      </section>
    </AppShell>
  );
}
