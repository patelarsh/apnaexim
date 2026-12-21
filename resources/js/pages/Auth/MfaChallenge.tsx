import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function MfaChallenge() {
  const { data, setData, post, processing, errors } = useForm({ code: '' });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/mfa/challenge');
  };

  return (
    <AuthLayout
      title="Two-factor verification"
      subtitle="Enter the 6-digit code from your authenticator app or one single-use recovery code."
    >
      <Head title="MFA verification" />
      <form onSubmit={submit} className="space-y-4">
        <Field id="code" label="Verification or recovery code" error={errors.code} required>
          <Input
            id="code"
            type="text"
            autoComplete="one-time-code"
            className="tabular-nums"
            value={data.code}
            onChange={(e) => setData('code', e.target.value)}
            required
          />
        </Field>
        <Button type="submit" disabled={processing} className="w-full">
          {processing ? 'Verifying...' : 'Verify and continue'}
        </Button>
      </form>
    </AuthLayout>
  );
}
