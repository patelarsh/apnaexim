import { Head, Link, router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { formatTimestamp } from '@/lib/utils';
import type { SharedProps } from '@/types';

interface SessionRow {
  id: string;
  ip_address: string;
  user_agent: string;
  last_seen_at: string;
  is_current: boolean;
}

interface LoginEventRow {
  id: string;
  outcome: string;
  ip_address: string | null;
  user_agent: string | null;
  occurred_at: string;
}

export default function SettingsSecurity({
  sessions,
  login_history,
}: {
  sessions: SessionRow[];
  login_history: LoginEventRow[];
}) {
  const { auth } = usePage<SharedProps>().props;
  const mfaEnabled = Boolean(auth.user?.mfa_enabled);
  const emailVerified = Boolean(auth.user?.email_verified);

  return (
    <AppShell
      title="Security & sessions"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Security' }]}
    >
      <Head title="Security Settings" />

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 flex flex-wrap items-center justify-between gap-4">
          <div className="space-y-1">
            <div className="flex items-center gap-2">
              <h2 className="text-[15px] font-semibold">TOTP two-factor auth</h2>
              <StatusTag tone={mfaEnabled ? 'success' : 'warning'} label={mfaEnabled ? 'Enabled' : 'Off'} />
            </div>
            <p className="text-[13px] text-[var(--color-text-muted)]">
              Time-based one-time codes with single-use hashed recovery codes.
            </p>
          </div>
          <Link href="/mfa/setup">
            <Button size="sm">{mfaEnabled ? 'Reconfigure MFA' : 'Enable MFA'}</Button>
          </Link>
        </div>

        <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 flex flex-wrap items-center justify-between gap-4">
          <div className="space-y-1">
            <div className="flex items-center gap-2">
              <h2 className="text-[15px] font-semibold">Email verification</h2>
              <StatusTag tone={emailVerified ? 'success' : 'warning'} label={emailVerified ? 'Verified' : 'Unverified'} />
            </div>
            <p className="text-[13px] text-[var(--color-text-muted)]">
              {emailVerified ? 'Your email address is verified.' : 'Verify your email using the link sent to your inbox.'}
            </p>
          </div>
          {!emailVerified ? (
            <Button size="sm" variant="outline" onClick={() => router.post('/email/verification-notification')}>
              Resend link
            </Button>
          ) : null}
        </div>
      </div>

      <section className="space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="text-[15px] font-semibold">Active sessions</h2>
          <Button
            size="sm"
            variant="outline"
            onClick={() => router.post('/settings/security/sessions/revoke-others')}
          >
            Revoke other sessions
          </Button>
        </div>
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Device / Agent</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">IP</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Last seen</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {sessions.length === 0 ? (
                <tr>
                  <td colSpan={4} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
                    No tracked sessions yet.
                  </td>
                </tr>
              ) : (
                sessions.map((s) => (
                  <tr key={s.id}>
                    <td className="py-2.5 px-4 truncate max-w-md">{s.user_agent}</td>
                    <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{s.ip_address}</td>
                    <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                      {formatTimestamp(s.last_seen_at)}
                    </td>
                    <td className="py-2.5 px-4">
                      {s.is_current ? (
                        <StatusTag tone="success" label="Current" />
                      ) : (
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => router.delete(`/settings/security/sessions/${s.id}`)}
                        >
                          Revoke
                        </Button>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </section>

      <section className="space-y-3">
        <h2 className="text-[15px] font-semibold">Recent login history</h2>
        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Outcome</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">IP</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Time</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {login_history.map((evt) => (
                <tr key={evt.id}>
                  <td className="py-2.5 px-4">
                    <StatusTag
                      tone={evt.outcome === 'success' ? 'success' : 'warning'}
                      label={evt.outcome}
                    />
                  </td>
                  <td className="py-2.5 px-4 font-mono text-[var(--color-text-muted)]">{evt.ip_address || '-'}</td>
                  <td className="py-2.5 px-4 tabular-nums text-[var(--color-text-muted)]">
                    {formatTimestamp(evt.occurred_at)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
    </AppShell>
  );
}
