import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function MfaSetup({
  secret,
  provisioning_uri,
}: {
  secret: string;
  provisioning_uri: string;
  already_enabled: boolean;
}) {
  const { data, setData, post, processing, errors } = useForm({ code: '' });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/mfa/setup');
  };

  return (
    <AuthLayout
      title="Set up two-factor authentication"
      subtitle="Enter the manual key into your TOTP authenticator app and verify with a 6-digit code."
    >
      <Head title="Set up MFA" />
      <div className="space-y-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
        <p className="text-[12px] font-medium text-[var(--color-text-muted-canvas)]">Manual setup key</p>
        <p className="font-mono text-[13px] break-all select-all text-[var(--color-text)]">{secret}</p>
        <p className="text-[11px] break-all text-[var(--color-text-muted-canvas)]">{provisioning_uri}</p>
      </div>
      <form onSubmit={submit} className="space-y-4">
        <Field id="code" label="6-digit authenticator code" error={errors.code} required>
          <Input
            id="code"
            type="text"
            inputMode="numeric"
            maxLength={6}
            placeholder="000000"
            className="tabular-nums tracking-widest"
            value={data.code}
            onChange={(e) => setData('code', e.target.value)}
            required
          />
        </Field>
        <Button type="submit" disabled={processing} className="w-full">
          {processing ? 'Verifying...' : 'Confirm and enable MFA'}
        </Button>
      </form>
    </AuthLayout>
  );
}
