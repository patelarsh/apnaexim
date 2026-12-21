import { Head, useForm, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { PublicLayout } from '@/layouts/PublicLayout';
import type { SharedProps } from '@/types';

export default function PublicContact() {
  const { props } = usePage<SharedProps>();
  const flash = props.flash as { success?: string } | undefined;

  const form = useForm({
    inquiry_type: 'demo',
    full_name: '',
    company_name: '',
    email: '',
    phone: '',
    country: 'India',
    message: '',
    privacy_consent: false,
    website_url: '', // Honeypot
  });

  return (
    <PublicLayout>
      <Head title="Contact, Demo & Sales — ApnaExim" />
      <section className="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-6">
        <div className="space-y-2">
          <h1 className="text-[30px] font-bold">Request a Demo or Contact Sales</h1>
          <p className="text-[14px] text-[var(--color-text-muted)]">
            Submit a demo request, sales inquiry, partnership inquiry, or support question. Local inquiries are persisted to PostgreSQL and dispatched to Mailpit.
          </p>
        </div>

        {flash?.success && (
          <div role="status" className="border border-[var(--color-success)] bg-[var(--color-success-bg)] text-[var(--color-success)] rounded-[8px] px-4 py-3 text-[13px]">
            {flash.success}
          </div>
        )}

        <form
          onSubmit={(e) => {
            e.preventDefault();
            form.post('/contact', { onSuccess: () => form.reset('message') });
          }}
          className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-6 space-y-4 text-[13px]"
        >
          <div className="sr-only" aria-hidden="true">
            <label htmlFor="website_url">Website</label>
            <input
              id="website_url"
              type="text"
              tabIndex={-1}
              autoComplete="off"
              value={form.data.website_url}
              onChange={(e) => form.setData('website_url', e.target.value)}
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label htmlFor="inquiry_type" className="block text-[12px] font-medium mb-1">Inquiry type</label>
              <select
                id="inquiry_type"
                value={form.data.inquiry_type}
                onChange={(e) => form.setData('inquiry_type', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="demo">Request a Demo</option>
                <option value="sales">Contact Sales</option>
                <option value="partnership">Partnership Inquiry</option>
                <option value="contact">General Contact</option>
                <option value="support">Support Inquiry</option>
              </select>
            </div>
            <div>
              <label htmlFor="full_name" className="block text-[12px] font-medium mb-1">Full name</label>
              <input
                id="full_name"
                type="text"
                required
                value={form.data.full_name}
                onChange={(e) => form.setData('full_name', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
            </div>
            <div>
              <label htmlFor="email" className="block text-[12px] font-medium mb-1">Business email</label>
              <input
                id="email"
                type="email"
                required
                value={form.data.email}
                onChange={(e) => form.setData('email', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
            </div>
            <div>
              <label htmlFor="company_name" className="block text-[12px] font-medium mb-1">Company name</label>
              <input
                id="company_name"
                type="text"
                value={form.data.company_name}
                onChange={(e) => form.setData('company_name', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
            </div>
          </div>

          <div>
            <label htmlFor="message" className="block text-[12px] font-medium mb-1">Message</label>
            <textarea
              id="message"
              required
              rows={4}
              value={form.data.message}
              onChange={(e) => form.setData('message', e.target.value)}
              className="w-full p-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            />
          </div>

          <label className="flex items-start gap-2 text-[12px] text-[var(--color-text-muted)]">
            <input
              type="checkbox"
              required
              checked={form.data.privacy_consent}
              onChange={(e) => form.setData('privacy_consent', e.target.checked)}
              className="mt-0.5"
            />
            I consent to ApnaExim (Spaceon) storing this inquiry for demo or sales follow-up in accordance with the draft Privacy Policy.
          </label>

          <Button type="submit" disabled={form.processing}>Submit inquiry</Button>
        </form>
      </section>
    </PublicLayout>
  );
}
