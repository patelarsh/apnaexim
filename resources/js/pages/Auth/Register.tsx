import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function Register() {
  const { data, setData, post, processing, errors } = useForm({
    name: '',
    company_name: '',
    email: '',
    password: '',
    password_confirmation: '',
  });

  const submit = (e: FormEvent) => {
    e.preventDefault();
    post('/register');
  };

  return (
    <AuthLayout
      title="Create organization workspace"
      subtitle="Start with an isolated tenant workspace on the configurable trial plan."
    >
      <Head title="Register" />
      <form onSubmit={submit} className="space-y-4" noValidate>
        <Field id="name" label="Your full name" error={errors.name} required>
          <Input
            id="name"
            type="text"
            autoComplete="name"
            placeholder="Your Name"
            value={data.name}
            onChange={(e) => setData('name', e.target.value)}
            required
          />
        </Field>

        <Field id="company_name" label="Legal company name" error={errors.company_name} required>
          <Input
            id="company_name"
            type="text"
            placeholder="Registered business name"
            value={data.company_name}
            onChange={(e) => setData('company_name', e.target.value)}
            required
          />
        </Field>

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

        <Field
          id="password"
          label="Password"
          hint="Minimum 12 characters with upper, lower, number, and symbol."
          error={errors.password}
          required
        >
          <Input
            id="password"
            type="password"
            autoComplete="new-password"
            value={data.password}
            onChange={(e) => setData('password', e.target.value)}
            required
          />
        </Field>

        <Field id="password_confirmation" label="Confirm password" required>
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
          {processing ? 'Creating workspace...' : 'Create workspace'}
        </Button>
      </form>

      <p className="text-[13px] text-[var(--color-text-muted)] pt-2 border-t border-[var(--color-border)]">
        Already have an account?{' '}
        <Link href="/login" className="text-[var(--color-accent)] font-medium hover:underline">
          Sign in
        </Link>
      </p>
    </AuthLayout>
  );
}
