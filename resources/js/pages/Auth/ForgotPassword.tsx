import { Head, Link } from '@inertiajs/react';
import { AuthLayout } from '@/layouts/AuthLayout';

export default function ForgotPassword() {
  return (
    <AuthLayout
      title="Reset password"
      subtitle="Password reset email delivery activates once transactional SMTP credentials are configured."
    >
      <Head title="Reset password" />
      <p className="text-[13px] text-[var(--color-text)]">
        Contact your organization owner or Spaceon administrator if you need immediate account recovery during local development.
      </p>
      <div className="pt-2 border-t border-[var(--color-border)]">
        <Link href="/login" className="text-[13px] text-[var(--color-accent)] font-medium hover:underline">
          Back to sign in
        </Link>
      </div>
    </AuthLayout>
  );
}
