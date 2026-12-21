import { Head, Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import type { SharedProps } from '@/types';

export default function SettingsSecurity() {
  const { auth } = usePage<SharedProps>().props;
  const mfaEnabled = Boolean(auth.user?.mfa_enabled);

  return (
    <AppShell
      title="Security & two-factor authentication"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Security' }]}
    >
      <Head title="Security Settings" />
      <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-5 flex flex-wrap items-center justify-between gap-4">
        <div className="space-y-1">
          <div className="flex items-center gap-2">
            <h2 className="text-[15px] font-semibold">TOTP two-factor authentication</h2>
            <StatusTag
              tone={mfaEnabled ? 'success' : 'warning'}
              label={mfaEnabled ? 'Enabled' : 'Not enabled'}
            />
          </div>
          <p className="text-[13px] text-[var(--color-text-muted)]">
            Protects your account with time-based one-time codes and single-use hashed recovery codes. Mandatory for platform administrators.
          </p>
        </div>
        <Link href="/mfa/setup">
          <Button size="sm">{mfaEnabled ? 'Reconfigure MFA' : 'Enable MFA'}</Button>
        </Link>
      </div>
    </AppShell>
  );
}
