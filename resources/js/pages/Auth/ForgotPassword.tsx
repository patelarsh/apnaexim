import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function ForgotPassword() {
  const { data, setData, post, processing, errors, recentlySuccessful } = useForm({
    email: '',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/forgot-password');
  };

  return (
    <AuthLayout
      title="Reset password"
      subtitle="Enter your work email to receive a 60-minute password reset link."
    >
      <Head title="Reset password" />
      {recentlySuccessful ? (
        <p role="status" className="text-[13px] text-[var(--color-success)]">
          If an account matches that email, a password reset link has been sent.
        </p>
      ) : null}
      <form onSubmit={submit} className="space-y-4" noValidate>
        <Field id="email" label="Work email" error={errors.email} required>
          <Input
            id="email"
            type="email"
            autoComplete="email"
            placeholder="name@company.com"
            value={data.email}
            onChange={(e) => setData('email', e.target.value)}
            required
          />
        </Field>
        <Button type="submit" disabled={processing} className="w-full">
          {processing ? 'Sending...' : 'Send reset link'}
        </Button>
      </form>
      <div className="pt-2 border-t border-[var(--color-border)]">
        <Link href="/login" className="text-[13px] text-[var(--color-accent)] font-medium hover:underline">
          Back to sign in
        </Link>
      </div>
    </AuthLayout>
  );
}
