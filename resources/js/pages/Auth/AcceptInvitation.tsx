import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function AcceptInvitation({
  token,
  email,
  tenant_name,
  existing_user,
}: {
  token: string;
  email: string;
  tenant_name: string;
  existing_user: boolean;
}) {
  const { data, setData, post, processing, errors } = useForm({
    name: '',
    password: '',
    password_confirmation: '',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post(`/invitations/${token}`);
  };

  return (
    <AuthLayout title={`Join ${tenant_name}`} subtitle={`Accepting invitation for ${email}`}>
      <Head title="Accept invitation" />
      <form onSubmit={submit} className="space-y-4" noValidate>
        {!existing_user ? (
          <>
            <Field id="name" label="Your full name" error={errors.name} required>
              <Input
                id="name"
                value={data.name}
                onChange={(e) => setData('name', e.target.value)}
                required
              />
            </Field>
            <Field
              id="password"
              label="Password"
              hint="Minimum 12 characters with mixed case, numbers, and symbols."
              error={errors.password}
              required
            >
              <Input
                id="password"
                type="password"
                value={data.password}
                onChange={(e) => setData('password', e.target.value)}
                required
              />
            </Field>
            <Field id="password_confirmation" label="Confirm password" required>
              <Input
                id="password_confirmation"
                type="password"
                value={data.password_confirmation}
                onChange={(e) => setData('password_confirmation', e.target.value)}
                required
              />
            </Field>
          </>
        ) : (
          <p className="text-[13px] text-[var(--color-text)]">
            Your existing account will be granted access to {tenant_name}.
          </p>
        )}
        <Button type="submit" disabled={processing} className="w-full">
          {processing ? 'Joining...' : 'Accept invitation'}
        </Button>
      </form>
    </AuthLayout>
  );
}
