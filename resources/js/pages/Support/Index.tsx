import { Head, router, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function SupportIndex({
  tickets = [],
}: {
  tickets?: Array<{ id: string; ticket_number: string; category: string; priority: string; subject: string; status: string }>;
}) {
  const form = useForm({ category: 'technical', priority: 'medium', subject: '', description: '' });

  return (
    <AppShell title="Customer support tickets" breadcrumbs={[{ label: 'Support' }]}>
      <Head title="Customer Support" />
      <div className="space-y-5">
        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <h2 className="text-[14px] font-semibold">Open a support ticket</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              form.post('/support', { onSuccess: () => form.reset('subject', 'description') });
            }}
            className="grid grid-cols-1 md:grid-cols-3 gap-2.5 text-[13px]"
          >
            <select
              aria-label="Category"
              value={form.data.category}
              onChange={(e) => form.setData('category', e.target.value)}
              className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            >
              <option value="technical">Technical</option>
              <option value="billing">Billing</option>
              <option value="compliance">Compliance</option>
              <option value="documents">Documents</option>
              <option value="integrations">Integrations</option>
            </select>
            <select
              aria-label="Priority"
              value={form.data.priority}
              onChange={(e) => form.setData('priority', e.target.value)}
              className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            >
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
              <option value="urgent">Urgent</option>
            </select>
            <input
              type="text"
              required
              placeholder="Subject"
              value={form.data.subject}
              onChange={(e) => form.setData('subject', e.target.value)}
              className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            />
            <textarea
              required
              rows={2}
              placeholder="Describe the issue"
              value={form.data.description}
              onChange={(e) => form.setData('description', e.target.value)}
              className="md:col-span-3 p-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            />
            <div className="md:col-span-3">
              <Button type="submit" size="sm" disabled={form.processing}>Submit ticket</Button>
            </div>
          </form>
        </section>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
          <table className="w-full text-left border-collapse text-[12px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2 px-3">Ticket #</th>
                <th className="py-2 px-3">Category</th>
                <th className="py-2 px-3">Subject</th>
                <th className="py-2 px-3">Status</th>
                <th className="py-2 px-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {tickets.length === 0 ? (
                <tr><td colSpan={5} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No support tickets.</td></tr>
              ) : tickets.map((t) => (
                <tr key={t.id}>
                  <td className="py-2 px-3 font-mono">{t.ticket_number}</td>
                  <td className="py-2 px-3">{t.category}</td>
                  <td className="py-2 px-3">{t.subject}</td>
                  <td className="py-2 px-3"><StatusTag tone={t.status === 'resolved' ? 'success' : 'warning'} label={t.status} /></td>
                  <td className="py-2 px-3 text-right">
                    {t.status !== 'resolved' && (
                      <Button size="sm" variant="secondary" onClick={() => router.post(`/support/${t.id}/resolve`, { resolution_notes: 'Resolved in Support Center.' })}>
                        Mark resolved
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      </div>
    </AppShell>
  );
}
