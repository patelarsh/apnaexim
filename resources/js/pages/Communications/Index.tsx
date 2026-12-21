import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function CommunicationsIndex({
  logs = [],
  consents = [],
}: {
  logs?: Array<{ id: string; channel: string; template_key: string; recipient: string; status: string; provider: string; created_at: string }>;
  consents?: Array<{ id: string; channel: string; recipient_address: string; consent_status: string }>;
}) {
  const emailForm = useForm({ recipient: '', subject: '', body: '', requires_approval: false });
  const consentForm = useForm({ channel: 'whatsapp', recipient_address: '', consent_status: 'opted_in' });

  return (
    <AppShell
      title="Notification & communications center"
      breadcrumbs={[{ label: 'Communications' }]}
    >
      <Head title="Communications Center" />
      <div className="space-y-5">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Send organization email (Mailpit local test)</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                emailForm.post('/communications/email', { onSuccess: () => emailForm.reset('recipient', 'subject', 'body') });
              }}
              className="space-y-2.5 text-[13px]"
            >
              <input
                type="email"
                required
                placeholder="recipient@example.test"
                value={emailForm.data.recipient}
                onChange={(e) => emailForm.setData('recipient', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <input
                type="text"
                required
                placeholder="Subject"
                value={emailForm.data.subject}
                onChange={(e) => emailForm.setData('subject', e.target.value)}
                className="w-full h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <textarea
                required
                rows={3}
                placeholder="Message content"
                value={emailForm.data.body}
                onChange={(e) => emailForm.setData('body', e.target.value)}
                className="w-full p-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <Button type="submit" size="sm" disabled={emailForm.processing}>Queue / Send email</Button>
            </form>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">WhatsApp / SMS consent registry (adapter disabled without credentials)</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                consentForm.post('/communications/consent', { onSuccess: () => consentForm.reset('recipient_address') });
              }}
              className="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[13px]"
            >
              <select
                aria-label="Channel"
                value={consentForm.data.channel}
                onChange={(e) => consentForm.setData('channel', e.target.value)}
                className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="whatsapp">WhatsApp</option>
                <option value="sms">SMS</option>
                <option value="email">Email</option>
              </select>
              <input
                type="text"
                required
                placeholder="+91... or email"
                value={consentForm.data.recipient_address}
                onChange={(e) => consentForm.setData('recipient_address', e.target.value)}
                className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <select
                aria-label="Consent status"
                value={consentForm.data.consent_status}
                onChange={(e) => consentForm.setData('consent_status', e.target.value)}
                className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="opted_in">Opted in</option>
                <option value="opted_out">Opted out</option>
              </select>
              <div className="sm:col-span-3">
                <Button type="submit" size="sm" variant="secondary">Record consent</Button>
              </div>
            </form>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {consents.slice(0, 5).map((c) => (
                <li key={c.id} className="py-1.5 flex items-center justify-between">
                  <span className="font-mono">{c.channel}: {c.recipient_address}</span>
                  <StatusTag tone={c.consent_status === 'opted_in' ? 'success' : 'error'} label={c.consent_status} />
                </li>
              ))}
            </ul>
          </section>
        </div>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
          <div className="px-4 py-3 border-b border-[var(--color-border)]">
            <h2 className="text-[14px] font-semibold">Delivery &amp; communication audit log</h2>
          </div>
          <table className="w-full text-left border-collapse text-[12px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2 px-3">Channel</th>
                <th className="py-2 px-3">Template</th>
                <th className="py-2 px-3">Recipient</th>
                <th className="py-2 px-3">Provider</th>
                <th className="py-2 px-3">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {logs.length === 0 ? (
                <tr><td colSpan={5} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No communications logged yet.</td></tr>
              ) : logs.map((l) => (
                <tr key={l.id}>
                  <td className="py-2 px-3 font-mono">{l.channel}</td>
                  <td className="py-2 px-3 font-mono">{l.template_key}</td>
                  <td className="py-2 px-3">{l.recipient}</td>
                  <td className="py-2 px-3">{l.provider}</td>
                  <td className="py-2 px-3"><StatusTag tone={l.status === 'sent' ? 'success' : l.status === 'opted_out' ? 'error' : 'neutral'} label={l.status} /></td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      </div>
    </AppShell>
  );
}
