import { Head, router, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface InvitationRow {
  id: string;
  portal_type: string;
  email: string;
  status: string;
  expires_at: string;
  company_name: string;
}

interface SubmissionRow {
  id: string;
  portal_type: string;
  submission_type: string;
  review_status: string;
  created_at: string;
  company_name: string;
}

interface PartnerOption {
  id: string;
  company_name: string;
}

export default function PortalsManage({
  invitations = [],
  submissions = [],
  partners = [],
}: {
  invitations?: InvitationRow[];
  submissions?: SubmissionRow[];
  partners?: PartnerOption[];
}) {
  const inviteForm = useForm({
    partner_id: partners[0]?.id ?? '',
    portal_type: 'buyer',
    email: '',
  });

  return (
    <AppShell
      title="Partner portals & collaboration"
      breadcrumbs={[{ label: 'Portals' }, { label: 'Management' }]}
    >
      <Head title="Partner Portals" />
      <div className="space-y-5">
        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <h2 className="text-[15px] font-semibold">Invite buyer, supplier, or service partner</h2>
          <form
            onSubmit={(e) => {
              e.preventDefault();
              inviteForm.post('/portals/invite', { onSuccess: () => inviteForm.reset('email') });
            }}
            className="grid grid-cols-1 md:grid-cols-4 gap-3 text-[13px]"
          >
            <select
              aria-label="Business partner"
              value={inviteForm.data.partner_id}
              onChange={(e) => inviteForm.setData('partner_id', e.target.value)}
              className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            >
              {partners.map((p) => (
                <option key={p.id} value={p.id}>{p.company_name}</option>
              ))}
            </select>
            <select
              aria-label="Portal type"
              value={inviteForm.data.portal_type}
              onChange={(e) => inviteForm.setData('portal_type', e.target.value)}
              className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            >
              <option value="buyer">Buyer Portal</option>
              <option value="supplier">Supplier Portal</option>
              <option value="partner">Forwarder / Service Partner Portal</option>
            </select>
            <input
              type="email"
              required
              placeholder="partner@company.com"
              value={inviteForm.data.email}
              onChange={(e) => inviteForm.setData('email', e.target.value)}
              className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
            />
            <Button type="submit" size="sm" disabled={inviteForm.processing}>Send portal invitation</Button>
          </form>
        </section>

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
            <div className="px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">Portal invitations</h2>
            </div>
            <table className="w-full text-left border-collapse text-[12px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2 px-3">Partner</th>
                  <th className="py-2 px-3">Portal</th>
                  <th className="py-2 px-3">Email</th>
                  <th className="py-2 px-3">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {invitations.length === 0 ? (
                  <tr><td colSpan={4} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No invitations sent.</td></tr>
                ) : invitations.map((inv) => (
                  <tr key={inv.id}>
                    <td className="py-2 px-3 font-medium">{inv.company_name}</td>
                    <td className="py-2 px-3 font-mono">{inv.portal_type}</td>
                    <td className="py-2 px-3">{inv.email}</td>
                    <td className="py-2 px-3"><StatusTag tone={inv.status === 'accepted' ? 'success' : 'neutral'} label={inv.status} /></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
            <div className="px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">External portal submissions (internal review required)</h2>
            </div>
            <table className="w-full text-left border-collapse text-[12px]">
              <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
                <tr>
                  <th className="py-2 px-3">Partner</th>
                  <th className="py-2 px-3">Type</th>
                  <th className="py-2 px-3">Status</th>
                  <th className="py-2 px-3 text-right">Review</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {submissions.length === 0 ? (
                  <tr><td colSpan={4} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No external submissions pending.</td></tr>
                ) : submissions.map((s) => (
                  <tr key={s.id}>
                    <td className="py-2 px-3 font-medium">{s.company_name}</td>
                    <td className="py-2 px-3 font-mono">{s.submission_type}</td>
                    <td className="py-2 px-3"><StatusTag tone={s.review_status === 'approved' ? 'success' : s.review_status === 'rejected' ? 'error' : 'warning'} label={s.review_status} /></td>
                    <td className="py-2 px-3 text-right space-x-1">
                      {s.review_status === 'pending_review' && (
                        <>
                          <Button size="sm" variant="secondary" onClick={() => router.post(`/portals/submissions/${s.id}/review`, { decision: 'approved' })}>Approve</Button>
                          <Button size="sm" variant="secondary" onClick={() => router.post(`/portals/submissions/${s.id}/review`, { decision: 'rejected' })}>Reject</Button>
                        </>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>
        </div>
      </div>
    </AppShell>
  );
}
