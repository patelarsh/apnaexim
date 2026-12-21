import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface RoleRow {
  id: string;
  slug: string;
  name: string;
  is_system: boolean;
  permissions: string[];
}

interface PermissionRow {
  id: string;
  slug: string;
  module: string;
  action: string;
}

export default function SettingsRoles({
  roles,
  available_permissions,
}: {
  roles: RoleRow[];
  available_permissions: PermissionRow[];
}) {
  const { data, setData, post, processing, errors, reset } = useForm<{
    name: string;
    permissions: string[];
  }>({
    name: '',
    permissions: [],
  });

  const grouped = available_permissions.reduce<Record<string, PermissionRow[]>>((acc, p) => {
    const bucket = acc[p.module] ?? [];
    bucket.push(p);
    acc[p.module] = bucket;
    return acc;
  }, {});

  const togglePermission = (slug: string) => {
    setData(
      'permissions',
      data.permissions.includes(slug)
        ? data.permissions.filter((item) => item !== slug)
        : [...data.permissions, slug],
    );
  };

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/settings/roles', { onSuccess: () => reset() });
  };

  return (
    <AppShell
      title="Roles & permissions"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Roles' }]}
    >
      <Head title="Roles & Permissions" />

      <section className="space-y-3">
        <h2 className="text-[15px] font-semibold">Configured roles</h2>
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Role</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Type</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Permissions</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {roles.map((role) => (
                <tr key={role.id}>
                  <td className="py-2.5 px-4 font-medium">{role.name}</td>
                  <td className="py-2.5 px-4">
                    <StatusTag
                      tone={role.is_system ? 'neutral' : 'success'}
                      label={role.is_system ? 'System' : 'Custom'}
                    />
                  </td>
                  <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                    {role.permissions.length}
                  </td>
                  <td className="py-2.5 px-4">
                    {!role.is_system ? (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => router.delete(`/settings/roles/${role.id}`)}
                      >
                        Delete
                      </Button>
                    ) : (
                      <span className="text-[12px] text-[var(--color-text-muted)]">Read-only</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      <section className="space-y-4">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">
          Create custom role
        </h2>
        <form onSubmit={submit} className="space-y-4" noValidate>
          <div className="max-w-sm">
            <Field id="role_name" label="Role name" error={errors.name} required>
              <Input
                id="role_name"
                value={data.name}
                onChange={(e) => setData('name', e.target.value)}
                placeholder="Regional Export Coordinator"
                required
              />
            </Field>
          </div>

          {errors.permissions ? (
            <p role="alert" className="text-[12px] font-medium text-[var(--color-error)]">
              {errors.permissions}
            </p>
          ) : null}

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {Object.entries(grouped).map(([moduleName, perms]) => (
              <fieldset
                key={moduleName}
                className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[6px] p-3 space-y-2"
              >
                <legend className="text-[12px] font-semibold capitalize px-1">{moduleName}</legend>
                <div className="flex flex-wrap gap-2">
                  {perms.map((perm) => (
                    <label
                      key={perm.id}
                      className="inline-flex min-h-[32px] items-center gap-2 rounded-[4px] border border-[var(--color-border)] px-2.5 text-[12px] hover:bg-[var(--color-surface-subtle)]"
                    >
                      <input
                        type="checkbox"
                        checked={data.permissions.includes(perm.slug)}
                        onChange={() => togglePermission(perm.slug)}
                        className="h-4 w-4 accent-[var(--color-accent)]"
                      />
                      <span>{perm.action}</span>
                    </label>
                  ))}
                </div>
              </fieldset>
            ))}
          </div>

          <Button type="submit" disabled={processing}>
            {processing ? 'Creating...' : 'Create custom role'}
          </Button>
        </form>
      </section>
    </AppShell>
  );
}
