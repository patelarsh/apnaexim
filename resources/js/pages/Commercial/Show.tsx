import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, Download, FileText, Lock } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

interface LineItem {
  id: string;
  description: string;
  hs_code?: string | null;
  quantity: string;
  invoiced_quantity?: string;
  uom_code: string;
  unit_price?: string;
  line_total?: string;
  package_count?: number | null;
  package_range?: string | null;
  net_weight_kg?: string;
  gross_weight_kg?: string;
}

interface DocRecord {
  id: string;
  template_code: string;
  document_number: string;
  status: string;
  sha256_hash: string | null;
  created_at: string;
}

interface Activity {
  id: string;
  event: string;
  description: string;
  occurred_at: string;
}

interface Props {
  type: string;
  record: Record<string, unknown>;
  items: LineItem[];
  activities: Activity[];
  documents: DocRecord[];
  amount_in_words: string | null;
}

const TEMPLATES_BY_TYPE: Record<string, { code: string; label: string }[]> = {
  quotations: [{ code: 'quotation', label: 'Quotation PDF' }],
  proforma_invoices: [{ code: 'proforma_invoice', label: 'Proforma Invoice PDF' }],
  sales_contracts: [{ code: 'sales_contract', label: 'Sales Contract PDF' }],
  export_orders: [
    { code: 'purchase_order', label: 'Purchase Order PDF' },
    { code: 'shipping_instructions', label: 'Shipping Instructions PDF' },
  ],
  commercial_invoices: [
    { code: 'commercial_invoice', label: 'Commercial Invoice PDF' },
    { code: 'export_invoice', label: 'Export Invoice PDF' },
    { code: 'combined_invoice_packing', label: 'Combined Invoice & PL PDF' },
    { code: 'shipment_advice', label: 'Shipment Advice PDF' },
    { code: 'bill_of_exchange', label: 'Bill of Exchange PDF' },
    { code: 'bank_covering_letter', label: 'Bank Covering Letter PDF' },
    { code: 'delivery_challan', label: 'Delivery Challan PDF' },
  ],
  packing_lists: [
    { code: 'packing_list', label: 'Packing List PDF' },
    { code: 'shipping_instructions', label: 'Shipping Instructions PDF' },
  ],
};

function parseSnap(val: unknown): Record<string, string> | null {
  if (!val) return null;
  if (typeof val === 'object') return val as Record<string, string>;
  try {
    return JSON.parse(String(val)) as Record<string, string>;
  } catch {
    return null;
  }
}

export default function CommercialShow({ type, record, items, activities, documents, amount_in_words }: Props) {
  const [busy, setBusy] = useState(false);

  const docNumber = String(
    record.quotation_number ??
      record.pi_number ??
      record.contract_number ??
      record.order_number ??
      record.invoice_number ??
      record.packing_list_number ??
      record.inquiry_number ??
      'Document',
  );
  const id = String(record.id);
  const status = String(record.status ?? 'draft');
  const isFinalized = Boolean(record.is_finalized);
  const exporter = parseSnap(record.exporter_snapshot);
  const buyer = parseSnap(record.buyer_snapshot);
  const templates = TEMPLATES_BY_TYPE[type] ?? [];

  const runAction = (action: string, extra: Record<string, unknown> = {}) => {
    setBusy(true);
    router.post(`/commercial/${type}/${id}/convert`, { action, ...extra }, { onFinish: () => setBusy(false) });
  };

  const generatePdf = (templateCode: string) => {
    setBusy(true);
    router.post(
      '/documents/generate',
      {
        source_type: type.replace(/s$/, '').replace('commercial_invoice', 'commercial_invoice').replace('proforma_invoice', 'proforma_invoice').replace('packing_list', 'packing_list').replace('export_order', 'export_order').replace('sales_contract', 'sales_contract'),
        source_id: id,
        template_code: templateCode,
      },
      { onFinish: () => setBusy(false) },
    );
  };

  return (
    <AppShell
      title={docNumber}
      breadcrumbs={[
        { label: 'Commercial', href: `/commercial?tab=${type}` },
        { label: docNumber },
      ]}
    >
      <Head title={docNumber} />

      <div className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[var(--color-border)]">
          <div className="flex items-center gap-3">
            <span className="font-mono text-[16px] font-semibold">{docNumber}</span>
            <StatusTag tone={isFinalized ? 'success' : status === 'cancelled' ? 'error' : 'neutral'} label={status.replace('_', ' ')} />
            {isFinalized && (
              <span className="inline-flex items-center gap-1 text-[12px] text-[var(--color-text-muted-canvas)]">
                <Lock className="h-3.5 w-3.5" /> Immutable snapshot
              </span>
            )}
          </div>

          <div className="flex flex-wrap gap-2">
            {type === 'quotations' && status !== 'cancelled' && (
              <Button size="sm" disabled={busy} onClick={() => runAction('to_pi')}>
                Convert to PI <ArrowRight className="h-3.5 w-3.5 ml-1" />
              </Button>
            )}
            {type === 'proforma_invoices' && status !== 'cancelled' && (
              <>
                <Button size="sm" variant="secondary" disabled={busy} onClick={() => runAction('to_contract')}>
                  Sales Contract
                </Button>
                <Button size="sm" disabled={busy} onClick={() => runAction('to_order')}>
                  Confirm Export Order <ArrowRight className="h-3.5 w-3.5 ml-1" />
                </Button>
              </>
            )}
            {type === 'export_orders' && status !== 'cancelled' && status !== 'invoiced' && (
              <Button size="sm" disabled={busy} onClick={() => runAction('to_invoice', { invoice_type: 'commercial_invoice' })}>
                Generate Commercial Invoice <ArrowRight className="h-3.5 w-3.5 ml-1" />
              </Button>
            )}
            {type === 'commercial_invoices' && (
              <>
                <Button size="sm" variant="secondary" disabled={busy} onClick={() => runAction('to_packing_list')}>
                  Generate Packing List
                </Button>
                {!isFinalized && (
                  <Button size="sm" disabled={busy} onClick={() => runAction('finalize')}>
                    <Lock className="h-3.5 w-3.5 mr-1" /> Finalize &amp; Lock
                  </Button>
                )}
              </>
            )}
            {type === 'packing_lists' && !isFinalized && (
              <Button size="sm" disabled={busy} onClick={() => runAction('finalize')}>
                <Lock className="h-3.5 w-3.5 mr-1" /> Finalize &amp; Lock
              </Button>
            )}
          </div>
        </div>

        {(exporter || buyer) && (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] text-[13px] space-y-1">
              <div className="text-[11px] font-medium uppercase tracking-wide text-[var(--color-text-muted)]">Exporter snapshot</div>
              <div className="font-semibold">{exporter?.legal_name ?? '-'}</div>
              {exporter?.registered_address && <div className="text-[var(--color-text-muted-canvas)]">{exporter.registered_address}</div>}
              {exporter?.gstin && <div className="font-mono text-[12px]">GSTIN: {exporter.gstin}</div>}
              {exporter?.iec && <div className="font-mono text-[12px]">IEC: {exporter.iec}</div>}
            </div>
            <div className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] text-[13px] space-y-1">
              <div className="text-[11px] font-medium uppercase tracking-wide text-[var(--color-text-muted)]">Buyer snapshot</div>
              <div className="font-semibold">{buyer?.company_name ?? '-'}</div>
              {buyer?.address && <div className="text-[var(--color-text-muted-canvas)]">{buyer.address}</div>}
              {buyer?.tax_id && <div className="font-mono text-[12px]">Tax ID: {buyer.tax_id}</div>}
              {buyer?.email && <div className="text-[12px]">{buyer.email}</div>}
            </div>
          </div>
        )}

        <div className="overflow-x-auto border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Description</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">HS Code</th>
                <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Qty</th>
                {type === 'packing_lists' ? (
                  <>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)]">Packages</th>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Net / Gross (kg)</th>
                  </>
                ) : (
                  <>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Unit Price</th>
                    <th className="py-2.5 px-4 font-medium text-[var(--color-text-muted-canvas)] text-right">Line Total</th>
                  </>
                )}
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {items.map((item) => (
                <tr key={item.id}>
                  <td className="py-2.5 px-4">{item.description}</td>
                  <td className="py-2.5 px-4 font-mono">{item.hs_code ?? '-'}</td>
                  <td className="py-2.5 px-4 text-right tabular-nums">
                    {item.quantity} {item.uom_code}
                    {item.invoiced_quantity && Number(item.invoiced_quantity) > 0 && (
                      <div className="text-[11px] text-[var(--color-text-muted)]">Invoiced: {item.invoiced_quantity}</div>
                    )}
                  </td>
                  {type === 'packing_lists' ? (
                    <>
                      <td className="py-2.5 px-4">{item.package_range ?? item.package_count ?? '-'}</td>
                      <td className="py-2.5 px-4 text-right tabular-nums">
                        {item.net_weight_kg ?? '0'} / {item.gross_weight_kg ?? '0'}
                      </td>
                    </>
                  ) : (
                    <>
                      <td className="py-2.5 px-4 text-right tabular-nums">{item.unit_price ?? '-'}</td>
                      <td className="py-2.5 px-4 text-right tabular-nums font-medium">{item.line_total ?? '-'}</td>
                    </>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
          {record.total_amount !== undefined && (
            <div className="p-4 border-t border-[var(--color-border)] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-[13px]">
              <div className="text-[var(--color-text-muted-canvas)]">
                {amount_in_words && <span className="italic">{amount_in_words}</span>}
              </div>
              <div className="font-semibold tabular-nums text-[15px]">
                Total: {String(record.currency_code ?? '')} {String(record.total_amount)}
              </div>
            </div>
          )}
        </div>

        {templates.length > 0 && (
          <div className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="text-[14px] font-semibold flex items-center gap-1.5">
                <FileText className="h-4 w-4 text-[var(--color-accent)]" /> Print-ready PDF documents
              </h2>
              <Link href="/documents" className="text-[12px] text-[var(--color-accent)] hover:underline">
                View document vault
              </Link>
            </div>
            <div className="flex flex-wrap gap-2">
              {templates.map((tpl) => (
                <Button key={tpl.code} size="sm" variant="secondary" disabled={busy} onClick={() => generatePdf(tpl.code)}>
                  Generate {tpl.label}
                </Button>
              ))}
            </div>
            {documents.length > 0 && (
              <div className="border-t border-[var(--color-border)] pt-3 space-y-2">
                {documents.map((d) => (
                  <div key={d.id} className="flex flex-wrap items-center justify-between gap-2 text-[12px]">
                    <div className="flex items-center gap-2">
                      <span className="font-mono font-medium">{d.document_number}</span>
                      <span className="text-[var(--color-text-muted)]">({d.template_code})</span>
                      <StatusTag tone={d.status === 'ready' ? 'success' : d.status === 'failed' ? 'error' : 'warning'} label={d.status} />
                    </div>
                    {d.status === 'ready' && (
                      <a
                        href={`/documents/${d.id}/download`}
                        className="inline-flex items-center gap-1 text-[var(--color-accent)] font-medium hover:underline"
                      >
                        <Download className="h-3.5 w-3.5" /> Download PDF
                      </a>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
        )}

        <div className="p-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] space-y-2">
          <h2 className="text-[14px] font-semibold">Activity history</h2>
          {activities.length === 0 ? (
            <p className="text-[13px] text-[var(--color-text-muted)]">No activity recorded yet.</p>
          ) : (
            <ul className="space-y-1.5 text-[13px]">
              {activities.map((a) => (
                <li key={a.id} className="flex items-start justify-between gap-3 border-b border-[var(--color-border)]/60 pb-1.5 last:border-0">
                  <span>{a.description}</span>
                  <span className="text-[11px] font-mono text-[var(--color-text-muted)] whitespace-nowrap">
                    {a.occurred_at.slice(0, 19).replace('T', ' ')}
                  </span>
                </li>
              ))}
            </ul>
          )}
        </div>
      </div>
    </AppShell>
  );
}
