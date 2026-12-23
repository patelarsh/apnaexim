import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, FileText, Link2, Plus, Search, ShieldOff } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface DocRow {
  id: string;
  document_number: string;
  template_code: string;
  source_type: string;
  title: string;
  status: string;
  is_immutable: boolean;
  revision: number;
  sha256_hash: string | null;
  byte_size: number | null;
  rendered_at: string | null;
  error_message: string | null;
}

interface ShareRow {
  id: string;
  document_number: string;
  template_code: string;
  recipient_label: string | null;
  expires_at: string;
  revoked_at: string | null;
  access_count: number;
}

interface Props {
  documents: DocRow[];
  shares: ShareRow[];
  templates: Record<string, { name: string; category: string; issuer: string }>;
}

export default function DocumentsIndex({ documents, shares, templates }: Props) {
  const [shareDocId, setShareDocId] = useState<string | null>(null);
  const [searchQuery, setSearchQuery] = useState('');
  const [categoryFilter, setCategoryFilter] = useState('all');
  const shareForm = useForm({ recipient_label: '', hours: '72' });

  const categories = useMemo(() => {
    const set = new Set<string>();
    Object.values(templates).forEach((t) => {
      if (t.category) set.add(t.category);
    });
    return ['all', ...Array.from(set).sort()];
  }, [templates]);

  const filteredDocuments = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    if (!q) return documents;
    return documents.filter(
      (d) =>
        d.document_number.toLowerCase().includes(q) ||
        d.template_code.toLowerCase().includes(q) ||
        (templates[d.template_code]?.name ?? '').toLowerCase().includes(q),
    );
  }, [documents, searchQuery, templates]);

  const filteredTemplates = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    return Object.entries(templates).filter(([code, tpl]) => {
      const catOk = categoryFilter === 'all' || tpl.category === categoryFilter;
      const qOk = !q || tpl.name.toLowerCase().includes(q) || code.toLowerCase().includes(q) || tpl.category.toLowerCase().includes(q);
      return catOk && qOk;
    });
  }, [templates, categoryFilter, searchQuery]);

  const submitShare = (e: React.FormEvent) => {
    e.preventDefault();
    if (!shareDocId) return;
    shareForm.post(`/documents/${shareDocId}/shares`, {
      onSuccess: () => {
        setShareDocId(null);
        shareForm.reset();
      },
    });
  };

  return (
    <AppShell title="Documents" breadcrumbs={[{ label: 'Documents' }]}>
      <Head title="Documents" />

      <div className="space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] px-4 py-3">
          <div className="flex flex-wrap items-center gap-2">
            <Link
              href="/documents/create?type=commercial_invoice"
              className="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-[6px] bg-[var(--color-accent)] text-[var(--color-accent-fg)] text-[13px] font-medium hover:opacity-95"
            >
              <Plus className="h-4 w-4" /> Create Invoice
            </Link>
            <Link
              href="/documents/create?type=quotation"
              className="inline-flex items-center gap-1.5 h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
            >
              + Quotation
            </Link>
            <Link
              href="/documents/create?type=proforma_invoice"
              className="inline-flex items-center gap-1.5 h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
            >
              + Proforma Invoice
            </Link>
            <Link
              href="/documents/create?type=packing_list"
              className="inline-flex items-center gap-1.5 h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
            >
              + Packing List
            </Link>
            <Link
              href="/documents/shipment-pack"
              className="inline-flex items-center gap-1.5 h-9 px-3 rounded-[6px] border border-[var(--color-accent)] text-[var(--color-accent)] bg-[var(--color-bg)] text-[13px] font-medium hover:bg-[var(--color-surface-subtle)]"
            >
              Prepare Shipping Docs
            </Link>
          </div>
          <div className="relative w-full sm:w-64">
            <Search className="h-3.5 w-3.5 absolute left-2.5 top-2.5 text-[var(--color-text-muted)]" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Search documents or templates..."
              className="w-full h-9 pl-8 pr-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px]"
            />
          </div>
        </div>

        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <div className="px-4 py-3 border-b border-[var(--color-border)] flex items-center justify-between">
            <h2 className="text-[14px] font-semibold flex items-center gap-1.5">
              <FileText className="h-4 w-4 text-[var(--color-accent)]" /> Generated PDFs ({filteredDocuments.length})
            </h2>
            <span className="text-[12px] text-[var(--color-text-muted)]">Stored privately in tenant-isolated object storage</span>
          </div>
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Document</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Template</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">SHA-256</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Size</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {filteredDocuments.length === 0 ? (
                <tr>
                  <td colSpan={6} className="py-10 px-4 text-center text-[var(--color-text-muted)]">
                    No matching PDFs found. Click &ldquo;Create Invoice&rdquo; above to generate a document directly.
                  </td>
                </tr>
              ) : (
                filteredDocuments.map((d) => (
                  <tr key={d.id}>
                    <td className="py-2.5 px-4 font-mono font-medium">
                      {d.document_number} <span className="text-[11px] text-[var(--color-text-muted)]">rev {d.revision}</span>
                    </td>
                    <td className="py-2.5 px-4">{templates[d.template_code]?.name ?? d.template_code}</td>
                    <td className="py-2.5 px-4 font-mono text-[11px] text-[var(--color-text-muted)]">
                      {d.sha256_hash ? `${d.sha256_hash.slice(0, 12)}...` : '-'}
                    </td>
                    <td className="py-2.5 px-4 tabular-nums">
                      {d.byte_size ? `${Math.round(d.byte_size / 1024)} KB` : '-'}
                    </td>
                    <td className="py-2.5 px-4">
                      <StatusTag
                        tone={d.status === 'ready' ? 'success' : d.status === 'failed' ? 'error' : 'warning'}
                        label={d.status}
                      />
                    </td>
                    <td className="py-2.5 px-4 text-right whitespace-nowrap space-x-2">
                      {d.status === 'ready' && (
                        <>
                          <a
                            href={`/documents/${d.id}/download`}
                            className="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--color-accent)] hover:underline"
                          >
                            <Download className="h-3.5 w-3.5" /> PDF
                          </a>
                          <button
                            type="button"
                            onClick={() => setShareDocId(d.id)}
                            className="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--color-accent)] hover:underline"
                          >
                            <Link2 className="h-3.5 w-3.5" /> Share
                          </button>
                        </>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>

        {shareDocId && (
          <form onSubmit={submitShare} className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] space-y-3">
            <h3 className="text-[14px] font-semibold">Create expiring share link</h3>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <Field label="Recipient label" id="share-label">
                <Input
                  id="share-label"
                  value={shareForm.data.recipient_label}
                  onChange={(e) => shareForm.setData('recipient_label', e.target.value)}
                  placeholder="Buyer freight agent"
                  required
                />
              </Field>
              <Field label="Expires in hours (1-720)" id="share-hours">
                <Input
                  id="share-hours"
                  type="number"
                  min={1}
                  max={720}
                  value={shareForm.data.hours}
                  onChange={(e) => shareForm.setData('hours', e.target.value)}
                  required
                />
              </Field>
            </div>
            <div className="flex justify-end gap-2">
              <Button type="button" variant="secondary" size="sm" onClick={() => setShareDocId(null)}>
                Cancel
              </Button>
              <Button type="submit" size="sm" disabled={shareForm.processing}>
                Create link
              </Button>
            </div>
          </form>
        )}

        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <div className="px-4 py-3 border-b border-[var(--color-border)]">
            <h2 className="text-[14px] font-semibold">Active &amp; past share links</h2>
          </div>
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2 px-4 font-medium text-[var(--color-text-muted-canvas)]">Document</th>
                <th className="py-2 px-4 font-medium text-[var(--color-text-muted-canvas)]">Recipient</th>
                <th className="py-2 px-4 font-medium text-[var(--color-text-muted-canvas)]">Expires</th>
                <th className="py-2 px-4 font-medium text-[var(--color-text-muted-canvas)]">Status</th>
                <th className="py-2 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {shares.length === 0 ? (
                <tr>
                  <td colSpan={5} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
                    No share links created.
                  </td>
                </tr>
              ) : (
                shares.map((s) => (
                  <tr key={s.id}>
                    <td className="py-2 px-4 font-mono">{s.document_number}</td>
                    <td className="py-2 px-4">{s.recipient_label ?? '-'}</td>
                    <td className="py-2 px-4 font-mono text-[12px]">{s.expires_at.slice(0, 16).replace('T', ' ')}</td>
                    <td className="py-2 px-4">
                      <StatusTag tone={s.revoked_at ? 'error' : 'success'} label={s.revoked_at ? 'revoked' : 'active'} />
                    </td>
                    <td className="py-2 px-4 text-right">
                      {!s.revoked_at && (
                        <button
                          type="button"
                          onClick={() => router.delete(`/documents/shares/${s.id}`)}
                          className="inline-flex items-center gap-1 text-[12px] text-[var(--color-danger)] hover:underline"
                        >
                          <ShieldOff className="h-3.5 w-3.5" /> Revoke
                        </button>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>

        <div className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 className="text-[14px] font-semibold">
              Supported print templates ({Object.keys(templates).length})
            </h2>
            <div className="flex flex-wrap gap-1.5">
              {categories.map((cat) => (
                <button
                  key={cat}
                  type="button"
                  onClick={() => setCategoryFilter(cat)}
                  className={`px-2.5 py-1 rounded-[5px] text-[11px] font-medium capitalize border ${
                    categoryFilter === cat
                      ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)] border-[var(--color-accent)]'
                      : 'bg-[var(--color-bg)] border-[var(--color-border)] text-[var(--color-text-muted)] hover:text-[var(--color-text)]'
                  }`}
                >
                  {cat.replace('_', ' ')}
                </button>
              ))}
            </div>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-[12px]">
            {filteredTemplates.map(([code, tpl]) => (
              <div key={code} className="p-2 border border-[var(--color-border)] rounded-[6px] flex items-center justify-between gap-2">
                <span className="font-medium">{tpl.name}</span>
                <span className="text-[11px] font-mono text-[var(--color-text-muted)]">
                  {tpl.issuer === 'draft_application' ? 'draft' : tpl.category}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </AppShell>
  );
}
