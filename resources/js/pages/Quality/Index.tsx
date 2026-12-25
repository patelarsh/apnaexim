import { Head, router, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
  Button,
  DataTable,
  Field,
  Input,
  PageHeader,
  Select,
  StatusTag,
  Tabs,
  type DataColumn,
  type TabOption,
} from '@/components/ui';
import { AppShell } from '@/layouts/AppShell';

interface InspectionRow {
  id: string;
  inspection_number: string;
  inspection_type: string;
  internal_batch_number: string | null;
  product_name: string | null;
  lab_name: string | null;
  is_external_lab: boolean;
  coa_reference: string | null;
  status: string;
}

interface ProcessingRow {
  id: string;
  processing_number: string;
  operation_type: string;
  input_batch_number: string | null;
  output_batch_number: string | null;
  input_qty: string;
  output_qty: string;
  wastage_qty: string;
  yield_percent: string;
}

interface BatchOpt {
  id: string;
  internal_batch_number: string;
  quality_status: string;
  available_qty: string;
  product_name: string | null;
}

interface Props {
  tab: string;
  inspections: InspectionRow[];
  processingBatches: ProcessingRow[];
  batches: BatchOpt[];
}

type QualityTab = 'inspections' | 'processing';

function qcTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (status === 'approved') return 'success';
  if (['pending', 'conditional'].includes(status)) return 'warning';
  if (['held', 'quarantined', 'rejected'].includes(status)) return 'error';
  return 'neutral';
}

export default function QualityIndex({ tab, inspections, processingBatches, batches }: Props) {
  const [activeTab, setActiveTab] = useState<QualityTab>(tab === 'processing' ? 'processing' : 'inspections');

  const inspForm = useForm({
    batch_id: batches[0]?.id || '',
    inspection_type: 'incoming',
    status: 'approved',
    lab_name: '',
    is_external_lab: false,
    coa_reference: '',
    notes: '',
    results: [
      { parameter_name: 'Moisture (%)', measured_value: '8.2', unit: '%', spec_min: '0', spec_max: '10.0' },
      { parameter_name: 'Purity (%)', measured_value: '99.5', unit: '%', spec_min: '99.0', spec_max: '100' },
    ],
  });

  const procForm = useForm({
    operation_type: 'cleaning',
    input_batch_id: batches[0]?.id || '',
    input_qty: '100',
    output_qty: '96.5',
    packaging_material_notes: '25 kg PP woven bags',
  });

  const tabOptions = useMemo<TabOption<QualityTab>[]>(
    () => [
      { id: 'inspections', label: 'Quality Inspections & COA', count: inspections.length },
      { id: 'processing', label: 'Cleaning, Grading & Packing', count: processingBatches.length },
    ],
    [inspections.length, processingBatches.length],
  );

  const inspColumns = useMemo<DataColumn<InspectionRow>[]>(
    () => [
      {
        key: 'inspection_number',
        header: 'Inspection #',
        sortValue: (qi) => qi.inspection_number,
        cell: (qi) => (
          <div>
            <div className="font-mono font-semibold">{qi.inspection_number}</div>
            <div className="text-[11px] text-[var(--color-text-muted)] capitalize">
              {qi.inspection_type.replace(/_/g, ' ')}
            </div>
          </div>
        ),
      },
      {
        key: 'batch',
        header: 'Batch / Product',
        sortValue: (qi) => qi.internal_batch_number ?? '',
        cell: (qi) => (
          <div>
            <div className="font-mono">{qi.internal_batch_number || '—'}</div>
            <div className="text-[11px] text-[var(--color-text-muted)]">{qi.product_name || '—'}</div>
          </div>
        ),
      },
      {
        key: 'lab',
        header: 'Lab / COA',
        hideOnMobile: true,
        cell: (qi) => (
          <div className="text-[12px]">
            <div>{qi.lab_name || (qi.is_external_lab ? 'External Lab' : 'Internal QC')}</div>
            {qi.coa_reference ? (
              <div className="font-mono text-[11px] text-[var(--color-text-muted)]">COA: {qi.coa_reference}</div>
            ) : null}
          </div>
        ),
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (qi) => qi.status,
        cell: (qi) => <StatusTag tone={qcTone(qi.status)} label={qi.status} />,
      },
    ],
    [],
  );

  const procColumns = useMemo<DataColumn<ProcessingRow>[]>(
    () => [
      {
        key: 'processing_number',
        header: 'Process #',
        sortValue: (pb) => pb.processing_number,
        cell: (pb) => <span className="font-mono font-semibold">{pb.processing_number}</span>,
      },
      {
        key: 'operation_type',
        header: 'Operation',
        sortValue: (pb) => pb.operation_type,
        cell: (pb) => <span className="capitalize">{pb.operation_type}</span>,
      },
      {
        key: 'batches',
        header: 'Input → Output Batch',
        cell: (pb) => (
          <span className="font-mono text-[12px] text-[var(--color-text-muted)]">
            {pb.input_batch_number} → {pb.output_batch_number}
          </span>
        ),
      },
      {
        key: 'quantities',
        header: 'In / Out / Loss',
        align: 'right',
        hideOnMobile: true,
        cell: (pb) => (
          <span className="tabular-nums">
            {pb.input_qty} / {pb.output_qty} / {pb.wastage_qty}
          </span>
        ),
      },
      {
        key: 'yield_percent',
        header: 'Yield %',
        align: 'right',
        sortValue: (pb) => Number(pb.yield_percent),
        cell: (pb) => <span className="tabular-nums font-semibold">{pb.yield_percent}%</span>,
      },
    ],
    [],
  );

  return (
    <AppShell title="Quality Management, COA & Processing" breadcrumbs={[{ label: 'Quality & Processing' }]}>
      <Head title="Quality & Processing — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="Quality"
          title="Quality Management & Processing"
          description="Record lab inspections, COA references, batch release decisions, and processing yields."
        />

        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-card)]">
          <Tabs
            options={tabOptions}
            value={activeTab}
            onChange={setActiveTab}
            ariaLabel="Quality sections"
            className="w-full"
          />
        </div>

        {activeTab === 'inspections' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2 space-y-4">
              <DataTable
                rows={inspections}
                columns={inspColumns}
                getRowKey={(qi) => qi.id}
                emptyState="No quality inspections recorded yet."
                mobileCard={(qi) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="font-mono text-[14px] font-semibold">{qi.inspection_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)]">
                          {qi.internal_batch_number || '—'} · {qi.product_name || '—'}
                        </p>
                      </div>
                      <StatusTag tone={qcTone(qi.status)} label={qi.status} />
                    </div>
                    <p className="text-[12px] text-[var(--color-text-muted)]">
                      {qi.lab_name || (qi.is_external_lab ? 'External Lab' : 'Internal QC')}
                      {qi.coa_reference ? ` · COA ${qi.coa_reference}` : ''}
                    </p>
                  </div>
                )}
              />

              {batches.length > 0 ? (
                <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-2">
                  <h3 className="text-[14px] font-semibold">Batch release / quarantine control</h3>
                  <div className="divide-y divide-[var(--color-border)] text-[13px]">
                    {batches.slice(0, 10).map((b) => (
                      <div key={b.id} className="py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                          <span className="font-mono font-medium">{b.internal_batch_number}</span>{' '}
                          <span className="text-[var(--color-text-muted)]">({b.product_name})</span>
                        </div>
                        <div className="flex items-center gap-3">
                          <StatusTag tone={qcTone(b.quality_status)} label={b.quality_status.replace(/_/g, ' ')} />
                          <button
                            type="button"
                            onClick={() => router.post(`/quality/batches/${b.id}/status`, { status: 'approved' })}
                            className="text-[12px] font-medium text-[var(--color-success)] hover:underline"
                          >
                            Approve
                          </button>
                          <button
                            type="button"
                            onClick={() => router.post(`/quality/batches/${b.id}/status`, { status: 'quarantined' })}
                            className="text-[12px] font-medium text-[var(--color-error)] hover:underline"
                          >
                            Quarantine
                          </button>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>
              ) : null}
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                inspForm.post('/quality/inspections');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
            >
              <h2 className="text-[15px] font-semibold">Record quality inspection</h2>
              <Field id="qi_batch" label="Batch" required>
                <Select
                  id="qi_batch"
                  value={inspForm.data.batch_id}
                  onChange={(e) => inspForm.setData('batch_id', e.target.value)}
                >
                  <option value="">Select batch</option>
                  {batches.map((b) => (
                    <option key={b.id} value={b.id}>
                      {b.internal_batch_number} ({b.quality_status})
                    </option>
                  ))}
                </Select>
              </Field>
              <div className="grid grid-cols-2 gap-2.5">
                <Field id="qi_type" label="Stage">
                  <Select
                    id="qi_type"
                    value={inspForm.data.inspection_type}
                    onChange={(e) => inspForm.setData('inspection_type', e.target.value)}
                  >
                    <option value="incoming">Incoming</option>
                    <option value="pre_dispatch">Pre-Dispatch</option>
                    <option value="pre_shipment">Pre-Shipment</option>
                    <option value="in_process">In-Process</option>
                  </Select>
                </Field>
                <Field id="qi_status" label="Decision">
                  <Select
                    id="qi_status"
                    value={inspForm.data.status}
                    onChange={(e) => inspForm.setData('status', e.target.value)}
                  >
                    <option value="approved">Approved</option>
                    <option value="conditional">Conditional</option>
                    <option value="held">Hold</option>
                    <option value="quarantined">Quarantine</option>
                    <option value="rejected">Rejected</option>
                  </Select>
                </Field>
              </div>
              <Field id="qi_lab" label="Lab / Testing Agency">
                <Input
                  id="qi_lab"
                  value={inspForm.data.lab_name}
                  onChange={(e) => inspForm.setData('lab_name', e.target.value)}
                  placeholder="SGS India / Internal QC"
                />
              </Field>
              <Field id="qi_coa" label="COA Reference #">
                <Input
                  id="qi_coa"
                  value={inspForm.data.coa_reference}
                  onChange={(e) => inspForm.setData('coa_reference', e.target.value)}
                />
              </Field>
              <Button type="submit" disabled={inspForm.processing || batches.length === 0} className="w-full">
                Save Inspection &amp; Update Batch
              </Button>
            </form>
          </div>
        ) : null}

        {activeTab === 'processing' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={processingBatches}
                columns={procColumns}
                getRowKey={(pb) => pb.id}
                emptyState="No processing & packing runs recorded yet."
                mobileCard={(pb) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="font-mono text-[14px] font-semibold">{pb.processing_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] capitalize">
                          {pb.operation_type} · {pb.input_batch_number} → {pb.output_batch_number}
                        </p>
                      </div>
                      <span className="tabular-nums font-semibold text-[13px]">{pb.yield_percent}%</span>
                    </div>
                    <p className="text-[11.5px] tabular-nums text-[var(--color-text-muted)]">
                      In {pb.input_qty} / Out {pb.output_qty} / Loss {pb.wastage_qty}
                    </p>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                procForm.post('/quality/processing');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
            >
              <h2 className="text-[15px] font-semibold">Record processing &amp; packing</h2>
              <Field id="pr_op" label="Operation">
                <Select
                  id="pr_op"
                  value={procForm.data.operation_type}
                  onChange={(e) => procForm.setData('operation_type', e.target.value)}
                >
                  <option value="cleaning">Cleaning</option>
                  <option value="sorting">Sorting</option>
                  <option value="grading">Grading</option>
                  <option value="repacking">Repacking</option>
                  <option value="blending">Blending</option>
                </Select>
              </Field>
              <Field id="pr_in" label="Input Batch (must be QC approved)">
                <Select
                  id="pr_in"
                  value={procForm.data.input_batch_id}
                  onChange={(e) => procForm.setData('input_batch_id', e.target.value)}
                >
                  <option value="">Select batch</option>
                  {batches.map((b) => (
                    <option key={b.id} value={b.id}>
                      {b.internal_batch_number} (avail: {b.available_qty}, {b.quality_status})
                    </option>
                  ))}
                </Select>
              </Field>
              <div className="grid grid-cols-2 gap-2.5">
                <Field id="pr_inqty" label="Input qty">
                  <Input
                    id="pr_inqty"
                    type="number"
                    step="0.01"
                    value={procForm.data.input_qty}
                    onChange={(e) => procForm.setData('input_qty', e.target.value)}
                  />
                </Field>
                <Field id="pr_outqty" label="Output qty">
                  <Input
                    id="pr_outqty"
                    type="number"
                    step="0.01"
                    value={procForm.data.output_qty}
                    onChange={(e) => procForm.setData('output_qty', e.target.value)}
                  />
                </Field>
              </div>
              <Field id="pr_pkg" label="Packaging material notes">
                <Input
                  id="pr_pkg"
                  value={procForm.data.packaging_material_notes}
                  onChange={(e) => procForm.setData('packaging_material_notes', e.target.value)}
                />
              </Field>
              <Button type="submit" disabled={procForm.processing || batches.length === 0} className="w-full">
                Complete Processing &amp; Create Output Batch
              </Button>
            </form>
          </div>
        ) : null}
      </div>
    </AppShell>
  );
}
