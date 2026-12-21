import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function Login() {
  const { data, setData, post, processing, errors } = useForm({
    email: '',
    password: '',
    remember: false,
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/login');
  };

  return (
    <AuthLayout title="Sign in" subtitle="Access your organization workspace.">
      <Head title="Sign in" />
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

        <Field id="password" label="Password" error={errors.password} required>
          <Input
            id="password"
            type="password"
            autoComplete="current-password"
            value={data.password}
            onChange={(e) => setData('password', e.target.value)}
            required
          />
        </Field>

        <div className="flex items-center justify-between gap-2 text-[13px]">
          <label htmlFor="remember" className="inline-flex items-center gap-2 text-[var(--color-text)]">
            <input
              id="remember"
              type="checkbox"
              checked={data.remember}
              onChange={(e) => setData('remember', e.target.checked)}
              className="h-4 w-4 rounded-[3px] border border-[var(--color-border-control)] accent-[var(--color-accent)]"
            />
            <span>Keep me signed in</span>
          </label>
          <Link href="/forgot-password" className="text-[var(--color-accent)] hover:underline">
            Reset password
          </Link>
        </div>

        <Button type="submit" disabled={processing} className="w-full">
          {processing ? 'Signing in...' : 'Sign in to workspace'}
        </Button>
      </form>

      <p className="text-[13px] text-[var(--color-text-muted)] pt-2 border-t border-[var(--color-border)]">
        New organization?{' '}
        <Link href="/register" className="text-[var(--color-accent)] font-medium hover:underline">
          Create a workspace
        </Link>
      </p>
    </AuthLayout>
  );
}
