import { Head, Link, useForm } from '@inertiajs/react';
import { CheckSquare, FileStack, PackageCheck } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AppShell } from '@/layouts/AppShell';
import { handleEnterNextField } from '@/lib/keyboard';

interface ShipmentRow {
  id: string;
  shipment_number: string;
  shipment_mode: string;
  port_of_loading: string | null;
  port_of_discharge: string | null;
  vessel_name: string | null;
  booking_reference: string | null;
  status: string;
}

interface OrderRow {
  id: string;
  order_number: string;
  incoterm: string | null;
  port_of_loading: string | null;
  port_of_discharge: string | null;
  status: string;
}

interface TemplateOption {
  code: string;
  name: string;
  category: string;
  issuer: string;
  subtitle: string;
}

interface GeneratedDoc {
  id: string;
  document_number: string;
  template_code: string;
  status: string;
  rendered_at: string | null;
}

interface Props {
  shipments: ShipmentRow[];
  orders: OrderRow[];
  templates: TemplateOption[];
  generated: GeneratedDoc[];
}

export default function ShipmentPack({ shipments, orders, templates, generated }: Props) {
  const defaultType = shipments.length > 0 ? 'shipment' : 'export_order';
  const defaultId = shipments[0]?.id ?? orders[0]?.id ?? '';
  const [selectedCodes, setSelectedCodes] = useState<string[]>([
    'commercial_invoice',
    'packing_list',
    'shipping_instructions',
  ]);

  const form = useForm({
    source_type: defaultType as 'shipment' | 'export_order',
    source_id: defaultId,
    template_codes: selectedCodes,
    vessel_name: shipments[0]?.vessel_name ?? '',
    port_of_loading: shipments[0]?.port_of_loading ?? orders[0]?.port_of_loading ?? '',
    port_of_discharge: shipments[0]?.port_of_discharge ?? orders[0]?.port_of_discharge ?? '',
    booking_reference: shipments[0]?.booking_reference ?? '',
  });

  const toggleCode = (code: string) => {
    const next = selectedCodes.includes(code)
      ? selectedCodes.filter((c) => c !== code)
      : [...selectedCodes, code];
    setSelectedCodes(next);
    form.setData('template_codes', next);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    form.post('/documents/shipment-pack/generate');
  };

  return (
    <AppShell
      title="Prepare Shipping Documents"
      breadcrumbs={[{ label: 'Documents', href: '/documents' }, { label: 'Shipment Pack' }]}
    >
      <Head title="Prepare Shipping Documents" />

      <div className="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <form
          onSubmit={handleSubmit}
          onKeyDown={handleEnterNextField}
          className="xl:col-span-8 space-y-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4"
        >
          <div className="flex items-center justify-between border-b border-[var(--color-border)] pb-3">
            <div>
              <h2 className="text-[14px] font-semibold flex items-center gap-1.5">
                <FileStack className="h-4 w-4 text-[var(--color-accent)]" /> One Shipment, Multiple Documents
              </h2>
              <p className="text-[12px] text-[var(--color-text-muted)]">
                Enter shared shipment details once and batch-generate selected white-label PDFs.
              </p>
            </div>
          </div>

          {shipments.length === 0 && orders.length === 0 && (
            <div className="border border-[var(--color-warning)]/40 bg-[var(--color-warning-bg)] text-[var(--color-warning)] rounded-[6px] p-3 text-[12.5px] space-y-1.5">
              <div className="font-semibold">No shipments or export orders found yet</div>
              <div>
                Create a shipment or export order first, or{' '}
                <Link href="/documents/create?type=commercial_invoice" className="underline font-medium">
                  create a standalone Commercial Invoice / Packing List directly
                </Link>{' '}
                or{' '}
                <Link href="/shipments" className="underline font-medium">
                  create a shipment →
                </Link>
              </div>
            </div>
          )}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Field id="pack_source_type" label="Source Record Type">
              <select
                value={form.data.source_type}
                onChange={(e) => {
                  const st = e.target.value as 'shipment' | 'export_order';
                  const nextId = st === 'shipment' ? (shipments[0]?.id ?? '') : (orders[0]?.id ?? '');
                  form.setData((prev) => ({ ...prev, source_type: st, source_id: nextId }));
                }}
                className="w-full h-9 px-2.5 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px]"
              >
                <option value="shipment">Shipment ({shipments.length})</option>
                <option value="export_order">Export Order ({orders.length})</option>
              </select>
            </Field>

            <Field id="pack_source_id" label="Select Shipment / Export Order">
              <select
                value={form.data.source_id}
                onChange={(e) => form.setData('source_id', e.target.value)}
                className="w-full h-9 px-2.5 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px]"
              >
                {form.data.source_type === 'shipment'
                  ? shipments.map((s) => (
                      <option key={s.id} value={s.id}>
                        {s.shipment_number} ({s.shipment_mode}) — {s.status}
                      </option>
                    ))
                  : orders.map((o) => (
                      <option key={o.id} value={o.id}>
                        {o.order_number} ({o.incoterm ?? 'FOB'}) — {o.status}
                      </option>
                    ))}
              </select>
            </Field>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Field id="pack_pol" label="Port of Loading">
              <Input
                value={form.data.port_of_loading}
                onChange={(e) => form.setData('port_of_loading', e.target.value)}
                placeholder="e.g., INMUN — Mundra"
              />
            </Field>
            <Field id="pack_pod" label="Port of Discharge">
              <Input
                value={form.data.port_of_discharge}
                onChange={(e) => form.setData('port_of_discharge', e.target.value)}
                placeholder="e.g., AEJEA — Jebel Ali"
              />
            </Field>
            <Field id="pack_vessel" label="Vessel / Flight">
              <Input
                value={form.data.vessel_name}
                onChange={(e) => form.setData('vessel_name', e.target.value)}
                placeholder="e.g., MSC ANNA"
              />
            </Field>
            <Field id="pack_booking" label="Booking / BL Draft Ref">
              <Input
                value={form.data.booking_reference}
                onChange={(e) => form.setData('booking_reference', e.target.value)}
                placeholder="Optional forwarder booking ref"
              />
            </Field>
          </div>

          <div>
            <div className="text-[12px] font-semibold mb-2">Document Checklist ({selectedCodes.length} selected)</div>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
              {templates.map((tpl) => {
                const checked = selectedCodes.includes(tpl.code);
                return (
                  <label
                    key={tpl.code}
                    className={`flex items-start gap-2.5 p-2.5 rounded-[6px] border cursor-pointer text-[12px] ${
                      checked
                        ? 'border-[var(--color-accent)] bg-[var(--color-bg)]'
                        : 'border-[var(--color-border)] hover:bg-[var(--color-surface-subtle)]'
                    }`}
                  >
                    <input
                      type="checkbox"
                      checked={checked}
                      onChange={() => toggleCode(tpl.code)}
                      className="mt-0.5"
                    />
                    <div className="min-w-0">
                      <div className="font-medium flex items-center gap-1.5">
                        {tpl.name}
                        <span className="text-[10px] font-mono px-1.5 py-0.5 rounded bg-[var(--color-surface)] border border-[var(--color-border)]">
                          {tpl.issuer === 'draft_application' ? 'Draft' : 'Company'}
                        </span>
                      </div>
                      <div className="text-[11px] text-[var(--color-text-muted)] truncate">{tpl.subtitle}</div>
                    </div>
                  </label>
                );
              })}
            </div>
          </div>

          <div className="pt-2 flex items-center justify-between">
            <Link href="/documents" className="text-[12px] text-[var(--color-accent)] hover:underline">
              View all generated PDFs →
            </Link>
            <Button type="submit" disabled={form.processing || !form.data.source_id || selectedCodes.length === 0}>
              <CheckSquare className="h-4 w-4 mr-1.5" /> Generate Selected PDFs ({selectedCodes.length})
            </Button>
          </div>
        </form>

        <section className="xl:col-span-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <h2 className="text-[14px] font-semibold flex items-center gap-1.5">
            <PackageCheck className="h-4 w-4 text-[var(--color-accent)]" /> Recent Pack PDFs
          </h2>
          <div className="divide-y divide-[var(--color-border)] text-[12px]">
            {generated.length === 0 ? (
              <div className="py-6 text-center text-[var(--color-text-muted)]">
                No shipment-pack PDFs generated yet.
              </div>
            ) : (
              generated.slice(0, 12).map((doc) => (
                <div key={doc.id} className="py-2 flex items-center justify-between gap-2">
                  <div>
                    <div className="font-mono font-medium">{doc.document_number}</div>
                    <div className="text-[11px] text-[var(--color-text-muted)]">{doc.template_code}</div>
                  </div>
                  <a
                    href={`/documents/${doc.id}/download`}
                    className="text-[11px] text-[var(--color-accent)] hover:underline font-medium"
                  >
                    Download PDF
                  </a>
                </div>
              ))
            )}
          </div>
        </section>
      </div>
    </AppShell>
  );
}
