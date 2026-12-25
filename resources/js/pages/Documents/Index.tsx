import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, FileText, Link2, Plus, Search, ShieldOff } from 'lucide-react';
import { useMemo, useState } from 'react';
import {
  Button,
  DataTable,
  EmptyState,
  Field,
  Input,
  Modal,
  PageHeader,
  StatusTag,
  type DataColumn,
} from '@/components/ui';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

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
      const qOk =
        !q ||
        tpl.name.toLowerCase().includes(q) ||
        code.toLowerCase().includes(q) ||
        tpl.category.toLowerCase().includes(q);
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

  const docColumns = useMemo<DataColumn<DocRow>[]>(
    () => [
      {
        key: 'document_number',
        header: 'Document',
        sortValue: (d) => d.document_number,
        cell: (d) => (
          <div className="font-mono font-semibold text-[var(--color-text)]">
            {d.document_number}{' '}
            <span className="text-[11px] font-normal text-[var(--color-text-muted)]">rev {d.revision}</span>
          </div>
        ),
      },
      {
        key: 'template',
        header: 'Template',
        sortValue: (d) => templates[d.template_code]?.name ?? d.template_code,
        cell: (d) => <span>{templates[d.template_code]?.name ?? d.template_code}</span>,
      },
      {
        key: 'sha256',
        header: 'SHA-256',
        hideOnMobile: true,
        cell: (d) => (
          <span className="font-mono text-[11px] text-[var(--color-text-muted)]">
            {d.sha256_hash ? `${d.sha256_hash.slice(0, 12)}...` : '—'}
          </span>
        ),
      },
      {
        key: 'byte_size',
        header: 'Size',
        align: 'right',
        hideOnMobile: true,
        sortValue: (d) => d.byte_size ?? 0,
        cell: (d) => (
          <span className="tabular-nums text-[var(--color-text-muted)]">
            {d.byte_size ? `${Math.round(d.byte_size / 1024)} KB` : '—'}
          </span>
        ),
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (d) => d.status,
        cell: (d) => (
          <StatusTag
            tone={d.status === 'ready' ? 'success' : d.status === 'failed' ? 'error' : 'warning'}
            label={d.status}
          />
        ),
      },
      {
        key: 'actions',
        header: 'Actions',
        align: 'right',
        cell: (d) =>
          d.status === 'ready' ? (
            <div className="inline-flex items-center justify-end gap-3 whitespace-nowrap text-[12px]">
              <a
                href={`/documents/${d.id}/download`}
                className="inline-flex items-center gap-1 font-medium text-[var(--color-accent-text)] hover:underline"
              >
                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                <span>PDF</span>
              </a>
              <button
                type="button"
                onClick={() => setShareDocId(d.id)}
                className="inline-flex items-center gap-1 font-medium text-[var(--color-accent-text)] hover:underline"
              >
                <Link2 className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Share</span>
              </button>
            </div>
          ) : null,
      },
    ],
    [templates],
  );

  const shareColumns = useMemo<DataColumn<ShareRow>[]>(
    () => [
      {
        key: 'document_number',
        header: 'Document',
        sortValue: (s) => s.document_number,
        cell: (s) => <span className="font-mono font-medium">{s.document_number}</span>,
      },
      {
        key: 'recipient_label',
        header: 'Recipient',
        sortValue: (s) => s.recipient_label ?? '',
        cell: (s) => <span>{s.recipient_label ?? '—'}</span>,
      },
      {
        key: 'expires_at',
        header: 'Expires',
        sortValue: (s) => s.expires_at,
        cell: (s) => (
          <span className="font-mono text-[12px] text-[var(--color-text-muted)]">
            {s.expires_at.slice(0, 16).replace('T', ' ')}
          </span>
        ),
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (s) => (s.revoked_at ? 'revoked' : 'active'),
        cell: (s) => (
          <StatusTag tone={s.revoked_at ? 'error' : 'success'} label={s.revoked_at ? 'revoked' : 'active'} />
        ),
      },
      {
        key: 'action',
        header: 'Action',
        align: 'right',
        cell: (s) =>
          !s.revoked_at ? (
            <button
              type="button"
              onClick={() => router.delete(`/documents/shares/${s.id}`)}
              className="inline-flex items-center gap-1 text-[12px] font-medium text-[var(--color-danger)] hover:underline"
            >
              <ShieldOff className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Revoke</span>
            </button>
          ) : null,
      },
    ],
    [],
  );

  return (
    <AppShell title="Documents" breadcrumbs={[{ label: 'Documents' }]}>
      <Head title="Documents — ApnaExim" />

      <div className="space-y-5">
        <PageHeader
          eyebrow="Document Vault"
          title="Generated PDFs & Templates"
          description={`${filteredDocuments.length} generated PDF${filteredDocuments.length === 1 ? '' : 's'} stored privately in tenant-isolated object storage.`}
          actions={
            <>
              <Link
                href="/documents/shipment-pack"
                className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[12.5px] font-medium text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
              >
                <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Shipment Pack</span>
              </Link>
              <Link
                href="/documents/create?type=commercial_invoice"
                className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg bg-[var(--color-accent)] px-3.5 text-[12.5px] font-medium text-[var(--color-accent-fg)] hover:bg-[var(--color-accent-hover)]"
              >
                <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Create Invoice</span>
              </Link>
            </>
          }
        />

        {/* Quick Create + Search Toolbar */}
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
          <div className="flex flex-wrap items-center gap-2">
            <Link
              href="/documents/create?type=quotation"
              className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 text-[12.5px] font-medium hover:bg-[var(--color-surface-subtle)]"
            >
              + Quotation
            </Link>
            <Link
              href="/documents/create?type=proforma_invoice"
              className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 text-[12.5px] font-medium hover:bg-[var(--color-surface-subtle)]"
            >
              + Proforma Invoice
            </Link>
            <Link
              href="/documents/create?type=packing_list"
              className="inline-flex min-h-[34px] items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] px-3 text-[12.5px] font-medium hover:bg-[var(--color-surface-subtle)]"
            >
              + Packing List
            </Link>
          </div>
          <div className="relative w-full sm:w-64">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-text-muted)]" aria-hidden="true" />
            <Input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Search documents or templates..."
              aria-label="Search documents or templates"
              className="pl-8"
            />
          </div>
        </div>

        {/* Generated PDFs */}
        <section className="space-y-2">
          <div className="flex items-center justify-between px-1">
            <h3 className="text-[13.5px] font-semibold flex items-center gap-1.5 text-[var(--color-text)]">
              <FileText className="h-4 w-4 text-[var(--color-accent)]" aria-hidden="true" />
              <span>Generated PDFs ({filteredDocuments.length})</span>
            </h3>
          </div>
          <DataTable
            rows={filteredDocuments}
            columns={docColumns}
            getRowKey={(d) => d.id}
            emptyState={
              <EmptyState
                title="No matching PDFs found"
                description="Generate an invoice, quotation, or packing list to store immutable PDFs here."
                action={
                  <Link
                    href="/documents/create?type=commercial_invoice"
                    className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg bg-[var(--color-accent)] px-3.5 text-[12.5px] font-medium text-[var(--color-accent-fg)] hover:bg-[var(--color-accent-hover)]"
                  >
                    <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                    <span>Create Invoice</span>
                  </Link>
                }
              />
            }
            mobileCard={(d) => (
              <div className="space-y-2">
                <div className="flex items-start justify-between gap-2">
                  <div className="min-w-0">
                    <p className="font-mono text-[14px] font-semibold text-[var(--color-text)]">
                      {d.document_number}{' '}
                      <span className="text-[11px] font-normal text-[var(--color-text-muted)]">rev {d.revision}</span>
                    </p>
                    <p className="mt-0.5 text-[12.5px] text-[var(--color-text-muted)] truncate">
                      {templates[d.template_code]?.name ?? d.template_code}
                    </p>
                  </div>
                  <StatusTag
                    tone={d.status === 'ready' ? 'success' : d.status === 'failed' ? 'error' : 'warning'}
                    label={d.status}
                  />
                </div>
                <div className="flex items-center justify-between pt-0.5 text-[12px] text-[var(--color-text-muted)]">
                  <span className="tabular-nums">
                    {d.byte_size ? `${Math.round(d.byte_size / 1024)} KB` : 'Pending'}
                    {d.sha256_hash ? ` · ${d.sha256_hash.slice(0, 8)}…` : ''}
                  </span>
                  {d.status === 'ready' && (
                    <div className="flex items-center gap-3 shrink-0">
                      <a
                        href={`/documents/${d.id}/download`}
                        className="inline-flex items-center gap-1 font-semibold text-[var(--color-accent-text)]"
                      >
                        <Download className="h-3.5 w-3.5" aria-hidden="true" />
                        <span>PDF</span>
                      </a>
                      <button
                        type="button"
                        onClick={() => setShareDocId(d.id)}
                        className="inline-flex items-center gap-1 font-semibold text-[var(--color-accent-text)]"
                      >
                        <Link2 className="h-3.5 w-3.5" aria-hidden="true" />
                        <span>Share</span>
                      </button>
                    </div>
                  )}
                </div>
              </div>
            )}
          />
        </section>

        {/* Active & Past Share Links */}
        <section className="space-y-2">
          <div className="px-1">
            <h3 className="text-[13.5px] font-semibold text-[var(--color-text)]">
              Active &amp; past share links ({shares.length})
            </h3>
          </div>
          <DataTable
            rows={shares}
            columns={shareColumns}
            getRowKey={(s) => s.id}
            emptyState="No share links created yet."
            mobileCard={(s) => (
              <div className="space-y-2">
                <div className="flex items-start justify-between gap-2">
                  <div className="min-w-0">
                    <p className="font-mono text-[13.5px] font-semibold text-[var(--color-text)]">{s.document_number}</p>
                    <p className="text-[12px] text-[var(--color-text-muted)] truncate">{s.recipient_label ?? '—'}</p>
                  </div>
                  <StatusTag tone={s.revoked_at ? 'error' : 'success'} label={s.revoked_at ? 'revoked' : 'active'} />
                </div>
                <div className="flex items-center justify-between text-[12px] text-[var(--color-text-muted)]">
                  <span className="font-mono">Expires {s.expires_at.slice(0, 16).replace('T', ' ')}</span>
                  {!s.revoked_at && (
                    <button
                      type="button"
                      onClick={() => router.delete(`/documents/shares/${s.id}`)}
                      className="inline-flex items-center gap-1 font-medium text-[var(--color-danger)]"
                    >
                      <ShieldOff className="h-3.5 w-3.5" aria-hidden="true" />
                      <span>Revoke</span>
                    </button>
                  )}
                </div>
              </div>
            )}
          />
        </section>

        {/* Supported Print Templates */}
        <section className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h3 className="text-[14px] font-semibold text-[var(--color-text)]">
              Supported print templates ({Object.keys(templates).length})
            </h3>
            <div className="flex flex-wrap gap-1.5">
              {categories.map((cat) => (
                <button
                  key={cat}
                  type="button"
                  onClick={() => setCategoryFilter(cat)}
                  className={cn(
                    'rounded-md px-2.5 py-1 text-[11px] font-medium capitalize border transition-colors',
                    categoryFilter === cat
                      ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)] border-[var(--color-accent)]'
                      : 'bg-[var(--color-bg)] border-[var(--color-border)] text-[var(--color-text-muted)] hover:text-[var(--color-text)]',
                  )}
                >
                  {cat.replace('_', ' ')}
                </button>
              ))}
            </div>
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-[12px]">
            {filteredTemplates.map(([code, tpl]) => (
              <div
                key={code}
                className="flex items-center justify-between gap-2 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)]/50 px-3 py-2"
              >
                <span className="font-medium text-[var(--color-text)] truncate">{tpl.name}</span>
                <span className="shrink-0 font-mono text-[10.5px] uppercase text-[var(--color-text-muted)]">
                  {tpl.issuer === 'draft_application' ? 'draft' : tpl.category}
                </span>
              </div>
            ))}
          </div>
        </section>
      </div>

      {/* Share Link Modal */}
      <Modal
        open={Boolean(shareDocId)}
        onClose={() => setShareDocId(null)}
        title="Create expiring share link"
        subtitle="Recipients can download this signed PDF until the link expires or is revoked."
        footer={
          <>
            <Button type="button" variant="secondary" size="sm" onClick={() => setShareDocId(null)}>
              Cancel
            </Button>
            <Button type="submit" form="create-share-form" size="sm" disabled={shareForm.processing}>
              {shareForm.processing ? 'Creating...' : 'Create link'}
            </Button>
          </>
        }
      >
        <form id="create-share-form" onSubmit={submitShare} className="space-y-4">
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
        </form>
      </Modal>
    </AppShell>
  );
}
