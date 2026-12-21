import { Head, Link, router, useForm } from '@inertiajs/react';
import { Download, FileText, Upload } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface ShipmentDetail {
  id: string;
  shipment_number: string;
  export_order_id: string | null;
  export_order_number: string | null;
  transport_mode: string;
  pol_code: string;
  pod_code: string;
  vessel_name: string | null;
  voyage_number: string | null;
  flight_number: string | null;
  etd: string | null;
  eta: string | null;
  actual_departure: string | null;
  actual_arrival: string | null;
  booking_ref: string | null;
  bl_awb_ref: string | null;
  status: string;
}

interface MilestoneRow {
  id: string;
  milestone: string;
  notes: string | null;
  reason_override: string | null;
  milestone_date: string | null;
}

interface ContainerRow {
  id: string;
  container_number: string;
  seal_number: string | null;
  container_type: string;
  container_size: string;
  tare_weight_kg: string;
  max_payload_kg: string;
  cargo_weight_kg: string;
  verified_gross_mass_kg: string | null;
  cbm: string;
  stuffing_location: string | null;
  stuffing_date: string | null;
}

interface FreightExpenseRow {
  id: string;
  expense_type: string;
  estimated_amount: string;
  expense_amount: string;
  expense_currency: string;
  allocation_method: string;
  notes: string | null;
}

interface ChecklistRow {
  id: string;
  document_code: string;
  document_name: string;
  document_category: 'company_generated' | 'internal_worksheet' | 'external_draft' | 'official_external';
  is_required: boolean;
  status: string;
  reference_number: string | null;
  issuer_name: string | null;
  issued_date: string | null;
  expiry_date: string | null;
  document_record_id: string | null;
  attachment_filename: string | null;
  notes: string | null;
}

interface DocumentRecordRow {
  id: string;
  document_number: string;
  template_code: string;
  status: string;
  sha256_hash: string | null;
  created_at: string;
}

interface Props {
  shipment: ShipmentDetail;
  milestones: MilestoneRow[];
  availableMilestones: string[];
  containers: ContainerRow[];
  freightExpenses: FreightExpenseRow[];
  freightTotals: { estimated: string; actual: string };
  checklist: ChecklistRow[];
  documents: DocumentRecordRow[];
  shippingTemplates: string[];
}

const CATEGORY_LABEL: Record<string, string> = {
  company_generated: 'Company Generated',
  internal_worksheet: 'Internal Worksheet',
  external_draft: 'Draft (For External Approval)',
  official_external: 'Official External Document',
};

function checklistTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (status === 'verified') return 'success';
  if (['draft_prepared', 'submitted'].includes(status)) return 'warning';
  if (status === 'expired') return 'error';
  return 'neutral';
}

export default function ShipmentShow({
  shipment,
  milestones,
  availableMilestones,
  containers,
  freightExpenses,
  freightTotals,
  checklist,
  documents,
  shippingTemplates,
}: Props) {
  const [tab, setTab] = useState<'overview' | 'containers' | 'freight' | 'documents'>('documents');
  const [editingItem, setEditingItem] = useState<ChecklistRow | null>(null);

  const milestoneForm = useForm({
    milestone: availableMilestones[1] || 'production_scheduled',
    notes: '',
    reason_override: '',
    milestone_date: '',
  });

  const containerForm = useForm({
    container_number: '',
    seal_number: '',
    container_type: 'GP',
    container_size: '20',
    tare_weight_kg: '2200',
    max_gross_weight_kg: '30480',
    max_payload_kg: '28280',
    cargo_weight_kg: '18000',
    cbm: '24',
    stuffing_location: '',
    stuffing_date: '',
    override_payload: false,
    override_reason: '',
  });

  const vgmForm = useForm({
    container_id: containers[0]?.id || '',
    vgm_method: 'weighed',
    vgm_weight_kg: '',
    recorded_by: '',
    recorded_on: '',
    notes: '',
  });

  const expenseForm = useForm({
    expense_type: 'ocean_freight',
    estimated_amount: '0',
    expense_amount: '0',
    expense_currency: 'USD',
    allocation_method: 'shipment',
    notes: '',
  });

  const docGenForm = useForm({
    template_code: shippingTemplates[0] || 'shipping_instructions',
  });

  const checklistForm = useForm({
    status: 'pending',
    reference_number: '',
    issuer_name: '',
    issued_date: '',
    expiry_date: '',
    notes: '',
  });

  const openChecklistEdit = (row: ChecklistRow) => {
    setEditingItem(row);
    checklistForm.setData({
      status: row.status,
      reference_number: row.reference_number || '',
      issuer_name: row.issuer_name || '',
      issued_date: row.issued_date || '',
      expiry_date: row.expiry_date || '',
      notes: row.notes || '',
    });
  };

  const saveChecklistEdit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!editingItem) return;
    checklistForm.post(`/shipments/${shipment.id}/checklist/${editingItem.id}`, {
      onSuccess: () => setEditingItem(null),
    });
  };

  const handleFileUpload = (itemId: string, file: File | null) => {
    if (!file) return;
    router.post(
      `/shipments/${shipment.id}/checklist/${itemId}/attach`,
      { file },
      { forceFormData: true },
    );
  };

  return (
    <AppShell
      title={`Shipment ${shipment.shipment_number}`}
      breadcrumbs={[{ label: 'Shipments', href: '/shipments' }, { label: shipment.shipment_number }]}
    >
      <Head title={`Shipment ${shipment.shipment_number} - ApnaExim`} />

      <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 flex flex-wrap items-center justify-between gap-4">
        <div className="space-y-1">
          <div className="flex items-center gap-2.5">
            <span className="text-[16px] font-semibold">{shipment.shipment_number}</span>
            <StatusTag tone="warning" label={shipment.status} />
            <span className="text-[12px] uppercase px-2 py-0.5 rounded bg-[var(--color-surface-subtle)]">
              {shipment.transport_mode}
            </span>
          </div>
          <p className="text-[13px] text-[var(--color-text-muted)]">
            {shipment.pol_code} → {shipment.pod_code}
            {shipment.export_order_number ? ` · Order ${shipment.export_order_number}` : ''}
            {shipment.vessel_name ? ` · ${shipment.vessel_name}` : ''}
            {shipment.booking_ref ? ` · Booking ${shipment.booking_ref}` : ''}
          </p>
        </div>

        <div className="flex flex-wrap gap-1.5" role="tablist" aria-label="Shipment sections">
          {(
            [
              ['documents', 'Shipping & Customs Docs'],
              ['overview', 'Milestones & Timeline'],
              ['containers', 'Containers & VGM'],
              ['freight', 'Freight & Expenses'],
            ] as const
          ).map(([key, label]) => (
            <button
              key={key}
              type="button"
              role="tab"
              aria-selected={tab === key}
              onClick={() => setTab(key)}
              className={cn(
                'px-3 h-9 rounded-[6px] text-[13px] font-medium border transition-colors',
                tab === key
                  ? 'bg-[var(--color-primary)] text-white border-[var(--color-primary)]'
                  : 'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)] hover:bg-[var(--color-surface-subtle)]',
              )}
            >
              {label}
            </button>
          ))}
        </div>
      </div>

      {tab === 'documents' ? (
        <div className="space-y-5">
          <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 flex flex-wrap items-end justify-between gap-4">
            <div className="space-y-1 max-w-2xl">
              <h2 className="text-[15px] font-semibold">Generate internal shipping document / draft worksheet</h2>
              <p className="text-[12px] text-[var(--color-text-muted)]">
                Company-generated documents and internal application drafts are rendered via the isolated Chromium PDF worker and linked to your checklist. External carrier Bills of Lading and government certificates must be uploaded as verified official records.
              </p>
            </div>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                docGenForm.post(`/shipments/${shipment.id}/documents/generate`);
              }}
              className="flex flex-wrap items-end gap-2"
            >
              <div className="w-64">
                <Select
                  value={docGenForm.data.template_code}
                  onChange={(e) => docGenForm.setData('template_code', e.target.value)}
                  aria-label="Select shipping document template"
                >
                  {shippingTemplates.map((code) => (
                    <option key={code} value={code}>
                      {code.replace(/_/g, ' ')}
                    </option>
                  ))}
                </Select>
              </div>
              <Button type="submit" disabled={docGenForm.processing}>
                <FileText className="h-4 w-4 mr-1.5" aria-hidden="true" />
                {docGenForm.processing ? 'Generating...' : 'Generate PDF'}
              </Button>
            </form>
          </div>

          <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Document</th>
                  <th className="py-2.5 px-3 font-medium">Classification</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                  <th className="py-2.5 px-3 font-medium">Ref # / Issuer</th>
                  <th className="py-2.5 px-3 font-medium">Expiry</th>
                  <th className="py-2.5 px-3 font-medium">Files / Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {checklist.map((row) => (
                  <tr key={row.id} className="hover:bg-[var(--color-surface-subtle)]">
                    <td className="py-2.5 px-3">
                      <div className="font-medium">{row.document_name}</div>
                      {row.is_required ? (
                        <span className="text-[11px] text-[var(--color-text-muted)]">Required</span>
                      ) : (
                        <span className="text-[11px] text-[var(--color-text-muted)]">Optional</span>
                      )}
                    </td>
                    <td className="py-2.5 px-3 text-[12px] text-[var(--color-text-muted)]">
                      {CATEGORY_LABEL[row.document_category] || row.document_category}
                    </td>
                    <td className="py-2.5 px-3">
                      <StatusTag tone={checklistTone(row.status)} label={row.status.replace(/_/g, ' ')} />
                    </td>
                    <td className="py-2.5 px-3 text-[12px]">
                      <div>{row.reference_number || '—'}</div>
                      {row.issuer_name ? (
                        <div className="text-[var(--color-text-muted)]">{row.issuer_name}</div>
                      ) : null}
                    </td>
                    <td className="py-2.5 px-3 tabular-nums text-[12px]">{row.expiry_date || '—'}</td>
                    <td className="py-2.5 px-3">
                      <div className="flex flex-wrap items-center gap-2">
                        <button
                          type="button"
                          onClick={() => openChecklistEdit(row)}
                          className="text-[12px] font-medium text-[var(--color-accent)] hover:underline"
                        >
                          Update
                        </button>
                        {row.document_record_id ? (
                          <a
                            href={`/documents/${row.document_record_id}/download`}
                            className="inline-flex items-center gap-1 text-[12px] text-[var(--color-text)] hover:underline"
                          >
                            <Download className="h-3.5 w-3.5" aria-hidden="true" />
                            PDF
                          </a>
                        ) : null}
                        {row.attachment_filename ? (
                          <a
                            href={`/shipments/${shipment.id}/checklist/${row.id}/download`}
                            className="inline-flex items-center gap-1 text-[12px] text-[var(--color-success)] hover:underline"
                          >
                            <Download className="h-3.5 w-3.5" aria-hidden="true" />
                            {row.attachment_filename}
                          </a>
                        ) : null}
                        <label className="inline-flex items-center gap-1 text-[12px] text-[var(--color-text-muted)] hover:text-[var(--color-text)] cursor-pointer">
                          <Upload className="h-3.5 w-3.5" aria-hidden="true" />
                          <span>Attach</span>
                          <input
                            type="file"
                            className="sr-only"
                            accept=".pdf,.png,.jpg,.jpeg,.webp"
                            onChange={(e) => handleFileUpload(row.id, e.target.files?.[0] || null)}
                          />
                        </label>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {editingItem ? (
            <form
              onSubmit={saveChecklistEdit}
              className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
            >
              <div className="flex items-center justify-between">
                <h3 className="text-[14px] font-semibold">Update checklist: {editingItem.document_name}</h3>
                <button
                  type="button"
                  onClick={() => setEditingItem(null)}
                  className="text-[12px] text-[var(--color-text-muted)] hover:underline"
                >
                  Cancel
                </button>
              </div>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
                <Field label="Status" id="chk_status">
                  <Select
                    id="chk_status"
                    value={checklistForm.data.status}
                    onChange={(e) => checklistForm.setData('status', e.target.value)}
                  >
                    <option value="pending">Pending</option>
                    <option value="draft_prepared">Draft Prepared</option>
                    <option value="submitted">Submitted</option>
                    <option value="verified">Verified</option>
                    <option value="expired">Expired</option>
                    <option value="not_applicable">Not Applicable</option>
                  </Select>
                </Field>
                <Field label="Reference number" id="chk_ref">
                  <Input
                    id="chk_ref"
                    value={checklistForm.data.reference_number}
                    onChange={(e) => checklistForm.setData('reference_number', e.target.value)}
                  />
                </Field>
                <Field label="Issuing authority / carrier" id="chk_issuer">
                  <Input
                    id="chk_issuer"
                    value={checklistForm.data.issuer_name}
                    onChange={(e) => checklistForm.setData('issuer_name', e.target.value)}
                  />
                </Field>
                <Field label="Issued date" id="chk_issued">
                  <Input
                    id="chk_issued"
                    type="date"
                    value={checklistForm.data.issued_date}
                    onChange={(e) => checklistForm.setData('issued_date', e.target.value)}
                  />
                </Field>
                <Field label="Expiry date" id="chk_expiry">
                  <Input
                    id="chk_expiry"
                    type="date"
                    value={checklistForm.data.expiry_date}
                    onChange={(e) => checklistForm.setData('expiry_date', e.target.value)}
                  />
                </Field>
                <Field label="Notes" id="chk_notes">
                  <Input
                    id="chk_notes"
                    value={checklistForm.data.notes}
                    onChange={(e) => checklistForm.setData('notes', e.target.value)}
                  />
                </Field>
              </div>
              <Button type="submit" disabled={checklistForm.processing}>
                Save checklist record
              </Button>
            </form>
          ) : null}

          {documents.length > 0 ? (
            <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-2">
              <h3 className="text-[14px] font-semibold">Generated PDFs for this shipment</h3>
              <ul className="divide-y divide-[var(--color-border)] text-[13px]">
                {documents.map((d) => (
                  <li key={d.id} className="py-2 flex items-center justify-between gap-2">
                    <div>
                      <span className="font-medium">{d.document_number}</span>{' '}
                      <span className="text-[var(--color-text-muted)]">({d.template_code})</span>
                    </div>
                    <Link
                      href={`/documents/${d.id}/download`}
                      className="text-[var(--color-accent)] hover:underline text-[12px] font-medium"
                    >
                      Download PDF
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ) : null}
        </div>
      ) : null}

      {tab === 'overview' ? (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
          <div className="lg:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3">
            <h2 className="text-[15px] font-semibold">Milestone timeline</h2>
            <ul className="divide-y divide-[var(--color-border)] text-[13px]">
              {milestones.map((m) => (
                <li key={m.id} className="py-2.5 flex items-start justify-between gap-4">
                  <div>
                    <div className="font-medium capitalize">{m.milestone.replace(/_/g, ' ')}</div>
                    {m.notes ? <div className="text-[var(--color-text-muted)]">{m.notes}</div> : null}
                    {m.reason_override ? (
                      <div className="text-[12px] text-[var(--color-warning)]">Override: {m.reason_override}</div>
                    ) : null}
                  </div>
                  <span className="tabular-nums text-[12px] text-[var(--color-text-muted)]">
                    {m.milestone_date || '—'}
                  </span>
                </li>
              ))}
            </ul>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              milestoneForm.post(`/shipments/${shipment.id}/milestone`);
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Record milestone</h2>
            <Field label="Milestone" id="milestone" error={milestoneForm.errors.milestone}>
              <Select
                id="milestone"
                value={milestoneForm.data.milestone}
                onChange={(e) => milestoneForm.setData('milestone', e.target.value)}
              >
                {availableMilestones.map((m) => (
                  <option key={m} value={m}>
                    {m.replace(/_/g, ' ')}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Date" id="milestone_date">
              <Input
                id="milestone_date"
                type="date"
                value={milestoneForm.data.milestone_date}
                onChange={(e) => milestoneForm.setData('milestone_date', e.target.value)}
              />
            </Field>
            <Field label="Notes" id="milestone_notes">
              <Input
                id="milestone_notes"
                value={milestoneForm.data.notes}
                onChange={(e) => milestoneForm.setData('notes', e.target.value)}
              />
            </Field>
            <Field label="Exception reason (required if out-of-sequence)" id="reason_override">
              <Input
                id="reason_override"
                value={milestoneForm.data.reason_override}
                onChange={(e) => milestoneForm.setData('reason_override', e.target.value)}
              />
            </Field>
            <Button type="submit" disabled={milestoneForm.processing} className="w-full">
              Record milestone
            </Button>
          </form>
        </div>
      ) : null}

      {tab === 'containers' ? (
        <div className="space-y-5">
          <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Container #</th>
                  <th className="py-2.5 px-3 font-medium">Size / Type</th>
                  <th className="py-2.5 px-3 font-medium">Seal #</th>
                  <th className="py-2.5 px-3 font-medium">Cargo / Max Payload (kg)</th>
                  <th className="py-2.5 px-3 font-medium">SOLAS VGM (kg)</th>
                  <th className="py-2.5 px-3 font-medium">Est. CBM</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {containers.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
                      No containers allocated yet.
                    </td>
                  </tr>
                ) : (
                  containers.map((c) => (
                    <tr key={c.id}>
                      <td className="py-2.5 px-3 font-medium tabular-nums">{c.container_number}</td>
                      <td className="py-2.5 px-3">
                        {c.container_size}&apos; {c.container_type}
                      </td>
                      <td className="py-2.5 px-3">{c.seal_number || '—'}</td>
                      <td className="py-2.5 px-3 tabular-nums">
                        {c.cargo_weight_kg} / {c.max_payload_kg}
                      </td>
                      <td className="py-2.5 px-3 tabular-nums">{c.verified_gross_mass_kg || 'Pending'}</td>
                      <td className="py-2.5 px-3 tabular-nums">{c.cbm}</td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <form
              onSubmit={(e) => {
                e.preventDefault();
                containerForm.post(`/shipments/${shipment.id}/allocate-container`);
              }}
              className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
            >
              <h3 className="text-[14px] font-semibold">Allocate ISO 6346 container</h3>
              <div className="grid grid-cols-2 gap-2.5">
                <Field label="Container # (ISO 6346)" id="container_number" error={containerForm.errors.container_number}>
                  <Input
                    id="container_number"
                    value={containerForm.data.container_number}
                    onChange={(e) => containerForm.setData('container_number', e.target.value)}
                    placeholder="MSKU1234567"
                    required
                  />
                </Field>
                <Field label="Seal #" id="seal_number">
                  <Input
                    id="seal_number"
                    value={containerForm.data.seal_number}
                    onChange={(e) => containerForm.setData('seal_number', e.target.value)}
                  />
                </Field>
                <Field label="Size" id="container_size">
                  <Select
                    id="container_size"
                    value={containerForm.data.container_size}
                    onChange={(e) => containerForm.setData('container_size', e.target.value)}
                  >
                    <option value="20">20 ft</option>
                    <option value="40">40 ft</option>
                    <option value="40HQ">40 ft HQ</option>
                  </Select>
                </Field>
                <Field label="Type" id="container_type">
                  <Select
                    id="container_type"
                    value={containerForm.data.container_type}
                    onChange={(e) => containerForm.setData('container_type', e.target.value)}
                  >
                    <option value="GP">General Purpose</option>
                    <option value="HC">High Cube</option>
                    <option value="RF">Reefer</option>
                    <option value="OT">Open Top</option>
                  </Select>
                </Field>
                <Field label="Cargo weight (kg)" id="cargo_weight_kg">
                  <Input
                    id="cargo_weight_kg"
                    type="number"
                    step="0.01"
                    value={containerForm.data.cargo_weight_kg}
                    onChange={(e) => containerForm.setData('cargo_weight_kg', e.target.value)}
                  />
                </Field>
                <Field label="Est. CBM" id="cbm">
                  <Input
                    id="cbm"
                    type="number"
                    step="0.01"
                    value={containerForm.data.cbm}
                    onChange={(e) => containerForm.setData('cbm', e.target.value)}
                  />
                </Field>
              </div>
              <Button type="submit" disabled={containerForm.processing}>
                Allocate container
              </Button>
            </form>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                vgmForm.post(`/shipments/${shipment.id}/record-vgm`);
              }}
              className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
            >
              <h3 className="text-[14px] font-semibold">Record SOLAS VGM</h3>
              <Field label="Container" id="vgm_container">
                <Select
                  id="vgm_container"
                  value={vgmForm.data.container_id}
                  onChange={(e) => vgmForm.setData('container_id', e.target.value)}
                >
                  <option value="">Select container</option>
                  {containers.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.container_number}
                    </option>
                  ))}
                </Select>
              </Field>
              <div className="grid grid-cols-2 gap-2.5">
                <Field label="VGM weight (kg)" id="vgm_weight_kg" error={vgmForm.errors.vgm_weight_kg}>
                  <Input
                    id="vgm_weight_kg"
                    type="number"
                    step="0.01"
                    value={vgmForm.data.vgm_weight_kg}
                    onChange={(e) => vgmForm.setData('vgm_weight_kg', e.target.value)}
                    required
                  />
                </Field>
                <Field label="Method" id="vgm_method">
                  <Select
                    id="vgm_method"
                    value={vgmForm.data.vgm_method}
                    onChange={(e) => vgmForm.setData('vgm_method', e.target.value)}
                  >
                    <option value="weighed">Method 1 (Weighed)</option>
                    <option value="summed">Method 2 (Summed)</option>
                  </Select>
                </Field>
                <Field label="Authorized person" id="recorded_by">
                  <Input
                    id="recorded_by"
                    value={vgmForm.data.recorded_by}
                    onChange={(e) => vgmForm.setData('recorded_by', e.target.value)}
                    required
                  />
                </Field>
                <Field label="Recorded date" id="recorded_on">
                  <Input
                    id="recorded_on"
                    type="date"
                    value={vgmForm.data.recorded_on}
                    onChange={(e) => vgmForm.setData('recorded_on', e.target.value)}
                    required
                  />
                </Field>
              </div>
              <Button type="submit" disabled={vgmForm.processing || containers.length === 0}>
                Save VGM record
              </Button>
            </form>
          </div>
        </div>
      ) : null}

      {tab === 'freight' ? (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
          <div className="lg:col-span-2 space-y-3">
            <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 flex gap-8 text-[13px]">
              <div>
                <div className="text-[var(--color-text-muted)]">Estimated total</div>
                <div className="text-[18px] font-semibold tabular-nums">{freightTotals.estimated}</div>
              </div>
              <div>
                <div className="text-[var(--color-text-muted)]">Actual total</div>
                <div className="text-[18px] font-semibold tabular-nums">{freightTotals.actual}</div>
              </div>
            </div>

            <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
              <table className="w-full text-left border-collapse text-[13px]">
                <thead>
                  <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                    <th className="py-2.5 px-3 font-medium">Expense type</th>
                    <th className="py-2.5 px-3 font-medium">Allocation</th>
                    <th className="py-2.5 px-3 font-medium text-right">Estimated</th>
                    <th className="py-2.5 px-3 font-medium text-right">Actual</th>
                    <th className="py-2.5 px-3 font-medium">Currency</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[var(--color-border)]">
                  {freightExpenses.length === 0 ? (
                    <tr>
                      <td colSpan={5} className="py-6 px-4 text-center text-[var(--color-text-muted)]">
                        No freight expenses logged yet.
                      </td>
                    </tr>
                  ) : (
                    freightExpenses.map((ex) => (
                      <tr key={ex.id}>
                        <td className="py-2.5 px-3 capitalize">{ex.expense_type.replace(/_/g, ' ')}</td>
                        <td className="py-2.5 px-3">{ex.allocation_method}</td>
                        <td className="py-2.5 px-3 text-right tabular-nums">{ex.estimated_amount}</td>
                        <td className="py-2.5 px-3 text-right tabular-nums">{ex.expense_amount}</td>
                        <td className="py-2.5 px-3">{ex.expense_currency}</td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              expenseForm.post(`/shipments/${shipment.id}/expenses`, {
                onSuccess: () => expenseForm.reset(),
              });
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Log logistics expense</h2>
            <Field label="Expense type" id="expense_type">
              <Select
                id="expense_type"
                value={expenseForm.data.expense_type}
                onChange={(e) => expenseForm.setData('expense_type', e.target.value)}
              >
                <option value="ocean_freight">Ocean Freight</option>
                <option value="air_freight">Air Freight</option>
                <option value="inland_transportation">Inland Transportation</option>
                <option value="port_handling">Port / Terminal Handling</option>
                <option value="customs_clearance">Customs Clearance</option>
                <option value="insurance">Cargo Insurance</option>
                <option value="detention_demurrage">Detention & Demurrage</option>
              </Select>
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field label="Estimated" id="estimated_amount">
                <Input
                  id="estimated_amount"
                  type="number"
                  step="0.01"
                  value={expenseForm.data.estimated_amount}
                  onChange={(e) => expenseForm.setData('estimated_amount', e.target.value)}
                />
              </Field>
              <Field label="Actual" id="expense_amount">
                <Input
                  id="expense_amount"
                  type="number"
                  step="0.01"
                  value={expenseForm.data.expense_amount}
                  onChange={(e) => expenseForm.setData('expense_amount', e.target.value)}
                />
              </Field>
              <Field label="Currency" id="expense_currency">
                <Input
                  id="expense_currency"
                  maxLength={3}
                  value={expenseForm.data.expense_currency}
                  onChange={(e) => expenseForm.setData('expense_currency', e.target.value.toUpperCase())}
                />
              </Field>
              <Field label="Allocation" id="allocation_method">
                <Select
                  id="allocation_method"
                  value={expenseForm.data.allocation_method}
                  onChange={(e) => expenseForm.setData('allocation_method', e.target.value)}
                >
                  <option value="shipment">Shipment</option>
                  <option value="container">Container</option>
                  <option value="weight">Weight</option>
                  <option value="volume">Volume</option>
                  <option value="value">Value</option>
                </Select>
              </Field>
            </div>
            <Button type="submit" disabled={expenseForm.processing} className="w-full">
              Add expense
            </Button>
          </form>
        </div>
      ) : null}
    </AppShell>
  );
}
