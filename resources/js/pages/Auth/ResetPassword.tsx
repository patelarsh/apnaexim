import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
  const { data, setData, post, processing, errors } = useForm({
    token,
    email,
    password: '',
    password_confirmation: '',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/reset-password');
  };

  return (
    <AuthLayout title="Choose a new password" subtitle="Use at least 12 characters with mixed case, numbers, and symbols.">
      <Head title="Reset password" />
      <form onSubmit={submit} className="space-y-4" noValidate>
        <Field id="email" label="Work email" error={errors.email} required>
          <Input
            id="email"
            type="email"
            value={data.email}
            onChange={(e) => setData('email', e.target.value)}
            required
          />
        </Field>
        <Field id="password" label="New password" error={errors.password} required>
          <Input
            id="password"
            type="password"
            autoComplete="new-password"
            value={data.password}
            onChange={(e) => setData('password', e.target.value)}
            required
          />
        </Field>
        <Field id="password_confirmation" label="Confirm new password" required>
          <Input
            id="password_confirmation"
            type="password"
            autoComplete="new-password"
            value={data.password_confirmation}
            onChange={(e) => setData('password_confirmation', e.target.value)}
            required
          />
        </Field>
        <Button type="submit" disabled={processing} className="w-full">
          {processing ? 'Updating...' : 'Update password'}
        </Button>
      </form>
    </AuthLayout>
  );
}
