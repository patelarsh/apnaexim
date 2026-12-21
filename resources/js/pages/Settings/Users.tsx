import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { formatTimestamp } from '@/lib/utils';

interface MemberRow {
  id: string;
  user_id: string;
  name: string;
  email: string;
  status: string;
  mfa_enabled: boolean;
  roles: string[];
  joined_at: string;
}

interface InvitationRow {
  id: string;
  email: string;
  expires_at: string;
  role_name: string | null;
}

interface RoleOption {
  id: string;
  name: string;
  slug: string;
  is_system: boolean;
}

export default function SettingsUsers({
  members,
  invitations,
  roles,
  user_limit,
}: {
  members: MemberRow[];
  invitations: InvitationRow[];
  roles: RoleOption[];
  user_limit: string | null;
}) {
  const { data, setData, post, processing, errors, reset } = useForm({
    email: '',
    role_id: roles[0]?.id ?? '',
  });

  const submitInvite = (e: FormEvent) => {
    e.preventDefault();
    post('/settings/users/invite', { onSuccess: () => reset('email') });
  };

  return (
    <AppShell
      title="Users & invitations"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Users' }]}
    >
      <Head title="Users" />

      <div className="flex flex-wrap items-center justify-between gap-2 text-[13px] text-[var(--color-text-muted-canvas)]">
        <span>Active members: {members.filter((m) => m.status === 'active').length}</span>
        <span>Plan limit: {user_limit ?? 'Not configured'}</span>
      </div>

      <section className="space-y-3">
        <h2 className="text-[15px] font-semibold">Organization members</h2>
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Name</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Email</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Roles</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">MFA</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {members.map((m) => (
                <tr key={m.id}>
                  <td className="py-2.5 px-4 font-medium">{m.name}</td>
                  <td className="py-2.5 px-4 text-[var(--color-text-muted)]">{m.email}</td>
                  <td className="py-2.5 px-4">{m.roles.join(', ') || '-'}</td>
                  <td className="py-2.5 px-4">
                    <StatusTag tone={m.mfa_enabled ? 'success' : 'warning'} label={m.mfa_enabled ? 'Enabled' : 'Off'} />
                  </td>
                  <td className="py-2.5 px-4">
                    <StatusTag tone={m.status === 'active' ? 'success' : 'error'} label={m.status} />
                  </td>
                  <td className="py-2.5 px-4">
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => router.post(`/settings/users/members/${m.id}/toggle`)}
                    >
                      {m.status === 'active' ? 'Suspend' : 'Reactivate'}
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      <section className="space-y-4 max-w-2xl">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">
          Invite team member
        </h2>
        <form onSubmit={submitInvite} className="grid grid-cols-1 md:grid-cols-3 gap-4 items-end" noValidate>
          <Field id="invite_email" label="Email address" error={errors.email} required>
            <Input
              id="invite_email"
              type="email"
              value={data.email}
              onChange={(e) => setData('email', e.target.value)}
              placeholder="colleague@company.com"
              required
            />
          </Field>
          <Field id="invite_role" label="Role" error={errors.role_id} required>
            <Select
              id="invite_role"
              value={data.role_id}
              onChange={(e) => setData('role_id', e.target.value)}
              required
            >
              {roles.map((r) => (
                <option key={r.id} value={r.id}>
                  {r.name}
                </option>
              ))}
            </Select>
          </Field>
          <Button type="submit" disabled={processing}>
            {processing ? 'Sending...' : 'Send invitation'}
          </Button>
        </form>
      </section>

      {invitations.length > 0 ? (
        <section className="space-y-3">
          <h2 className="text-[15px] font-semibold">Pending invitations</h2>
          <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Email</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Role</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Expires</th>
                  <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {invitations.map((inv) => (
                  <tr key={inv.id}>
                    <td className="py-2.5 px-4 font-medium">{inv.email}</td>
                    <td className="py-2.5 px-4">{inv.role_name || '-'}</td>
                    <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                      {formatTimestamp(inv.expires_at)}
                    </td>
                    <td className="py-2.5 px-4">
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => router.delete(`/settings/users/invitations/${inv.id}`)}
                      >
                        Revoke
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
      ) : null}
    </AppShell>
  );
}
