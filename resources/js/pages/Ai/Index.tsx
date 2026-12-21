import { Head, router, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function AiIndex({
  config = null,
  extractions = [],
  auditLogs = [],
}: {
  config?: { is_enabled: boolean; provider: string; data_sharing_consent: boolean } | null;
  extractions?: Array<{ id: string; source_document_type: string; file_name: string; extraction_source: string; review_status: string }>;
  auditLogs?: Array<{ id: string; action_type: string; status: string; pii_redacted: boolean; created_at: string }>;
}) {
  const cfgForm = useForm({
    is_enabled: config?.is_enabled ?? false,
    provider: config?.provider ?? 'disabled',
    data_sharing_consent: config?.data_sharing_consent ?? false,
  });
  const promptForm = useForm({ action_type: 'draft_email', prompt: '' });

  return (
    <AppShell title="Optional AI assistant & document extraction" breadcrumbs={[{ label: 'AI & OCR' }]}>
      <Head title="AI & Document Processing" />
      <div className="space-y-5">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="text-[14px] font-semibold">AI privacy &amp; opt-in controls (disabled by default)</h2>
              <StatusTag tone={config?.is_enabled ? 'success' : 'neutral'} label={config?.is_enabled ? 'Enabled' : 'Disabled'} />
            </div>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                cfgForm.post('/ai/config');
              }}
              className="space-y-2.5 text-[13px]"
            >
              <label className="flex items-center gap-2">
                <input
                  type="checkbox"
                  checked={cfgForm.data.is_enabled}
                  onChange={(e) => cfgForm.setData('is_enabled', e.target.checked)}
                />
                Enable optional AI assistant for this organization
              </label>
              <label className="flex items-center gap-2">
                <input
                  type="checkbox"
                  checked={cfgForm.data.data_sharing_consent}
                  onChange={(e) => cfgForm.setData('data_sharing_consent', e.target.checked)}
                />
                Confirm explicit data-sharing consent (PII auto-redacted)
              </label>
              <Button type="submit" size="sm" variant="secondary">Save AI policy</Button>
            </form>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Human-reviewed AI drafting assistant</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                promptForm.post('/ai/suggest');
              }}
              className="space-y-2.5 text-[13px]"
            >
              <textarea
                rows={3}
                required
                placeholder="Describe email or document summary request (prompt injection & PII guarded)"
                value={promptForm.data.prompt}
                onChange={(e) => promptForm.setData('prompt', e.target.value)}
                className="w-full p-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <Button type="submit" size="sm">Generate draft suggestion</Button>
            </form>
          </section>
        </div>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
          <div className="px-4 py-3 border-b border-[var(--color-border)]">
            <h2 className="text-[14px] font-semibold">Intelligent document extraction queue (human confirmation required)</h2>
          </div>
          <table className="w-full text-left border-collapse text-[12px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2 px-3">Type</th>
                <th className="py-2 px-3">File</th>
                <th className="py-2 px-3">Source</th>
                <th className="py-2 px-3">Review status</th>
                <th className="py-2 px-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {extractions.length === 0 ? (
                <tr><td colSpan={5} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No document extractions queued.</td></tr>
              ) : extractions.map((ex) => (
                <tr key={ex.id}>
                  <td className="py-2 px-3 font-mono">{ex.source_document_type}</td>
                  <td className="py-2 px-3">{ex.file_name}</td>
                  <td className="py-2 px-3 font-mono">{ex.extraction_source}</td>
                  <td className="py-2 px-3"><StatusTag tone={ex.review_status === 'approved' ? 'success' : 'warning'} label={ex.review_status} /></td>
                  <td className="py-2 px-3 text-right space-x-1">
                    {ex.review_status === 'pending_review' && (
                      <>
                        <Button size="sm" variant="secondary" onClick={() => router.post(`/ai/extractions/${ex.id}/review`, { decision: 'approved' })}>Approve</Button>
                        <Button size="sm" variant="secondary" onClick={() => router.post(`/ai/extractions/${ex.id}/review`, { decision: 'rejected' })}>Reject</Button>
                      </>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>

        <div className="text-[12px] text-[var(--color-text-muted)]">
          AI audit log entries: {auditLogs.length} (all requests PII-redacted and prompt-injection screened).
        </div>
      </div>
    </AppShell>
  );
}
