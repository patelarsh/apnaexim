import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChevronDown, FileText, Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import {
  Button,
  DataTable,
  Drawer,
  EmptyState,
  Field,
  Input,
  PageHeader,
  Select,
  StatusTag,
  type DataColumn,
} from '@/components/ui';
import { AppShell } from '@/layouts/AppShell';

interface ShipmentRow {
  id: string;
  shipment_number: string;
  transport_mode: string;
  pol_code: string;
  pod_code: string;
  vessel_name: string | null;
  etd: string | null;
  eta: string | null;
  booking_ref: string | null;
  bl_awb_ref: string | null;
  status: string;
  export_order_number: string | null;
}

interface ExportOrderOpt {
  id: string;
  order_number: string;
  port_of_loading: string | null;
  port_of_discharge: string | null;
  shipment_mode: string | null;
}

interface Props {
  shipments: ShipmentRow[];
  exportOrders: ExportOrderOpt[];
  filters: {
    status: string;
    transport_mode: string;
    q: string;
  };
}

function statusTone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (['delivered', 'closed', 'cleared'].includes(status)) return 'success';
  if (['confirmed', 'in_transit'].includes(status)) return 'warning';
  if (status === 'cancelled') return 'error';
  return 'neutral';
}

export default function ShipmentsIndex({ shipments, exportOrders, filters }: Props) {
  const [search, setSearch] = useState(filters.q || '');
  const [statusFilter, setStatusFilter] = useState(filters.status || '');
  const [modeFilter, setModeFilter] = useState(filters.transport_mode || '');
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [showSchedule, setShowSchedule] = useState(false);

  const form = useForm({
    export_order_id: '',
    transport_mode: 'sea',
    pol_code: '',
    pod_code: '',
    place_of_receipt: '',
    final_destination: '',
    vessel_name: '',
    voyage_number: '',
    flight_number: '',
    etd: '',
    eta: '',
    booking_ref: '',
    bl_awb_ref: '',
  });

  const applyFilters = (e: React.FormEvent) => {
    e.preventDefault();
    router.get('/shipments', { q: search, status: statusFilter, transport_mode: modeFilter }, { preserveState: true });
  };

  const handleOrderChange = (orderId: string) => {
    form.setData('export_order_id', orderId);
    const match = exportOrders.find((o) => o.id === orderId);
    if (match) {
      form.setData((prev) => ({
        ...prev,
        export_order_id: orderId,
        pol_code: match.port_of_loading || prev.pol_code,
        pod_code: match.port_of_discharge || prev.pod_code,
        transport_mode: match.shipment_mode || prev.transport_mode,
      }));
    }
  };

  const submitCreate = (e: React.FormEvent) => {
    e.preventDefault();
    form.post('/shipments', {
      onSuccess: () => {
        form.reset();
        setDrawerOpen(false);
      },
    });
  };

  const columns = useMemo<DataColumn<ShipmentRow>[]>(
    () => [
      {
        key: 'shipment_number',
        header: 'Shipment #',
        sortValue: (s) => s.shipment_number,
        cell: (s) => (
          <Link href={`/shipments/${s.id}`} className="font-mono font-semibold text-[var(--color-accent-text)] hover:underline">
            {s.shipment_number}
          </Link>
        ),
      },
      {
        key: 'export_order_number',
        header: 'Export Order',
        sortValue: (s) => s.export_order_number ?? '',
        hideOnMobile: true,
        cell: (s) => (
          <span className="font-mono text-[12px] text-[var(--color-text-muted)]">
            {s.export_order_number || '—'}
          </span>
        ),
      },
      {
        key: 'transport_mode',
        header: 'Mode',
        sortValue: (s) => s.transport_mode,
        cell: (s) => (
          <span className="inline-flex rounded-md bg-[var(--color-surface-subtle)] px-2 py-0.5 text-[11px] font-semibold uppercase tracking-[0.04em] text-[var(--color-text)]">
            {s.transport_mode}
          </span>
        ),
      },
      {
        key: 'route',
        header: 'Route (POL → POD)',
        sortValue: (s) => `${s.pol_code} ${s.pod_code}`,
        cell: (s) => (
          <span className="font-medium text-[var(--color-text)]">
            {s.pol_code} <span className="text-[var(--color-text-muted)]">→</span> {s.pod_code}
          </span>
        ),
      },
      {
        key: 'schedule',
        header: 'ETD / ETA',
        sortValue: (s) => s.etd ?? s.eta ?? '',
        hideOnMobile: true,
        cell: (s) => (
          <span className="tabular-nums text-[12px] text-[var(--color-text-muted)]">
            {s.etd || '—'} / {s.eta || '—'}
          </span>
        ),
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (s) => s.status,
        cell: (s) => <StatusTag tone={statusTone(s.status)} label={s.status.replace('_', ' ')} />,
      },
      {
        key: 'actions',
        header: 'Actions',
        align: 'right',
        cell: (s) => (
          <div className="inline-flex items-center justify-end gap-3 whitespace-nowrap text-[12px]">
            <Link href={`/shipments/${s.id}`} className="font-medium text-[var(--color-accent-text)] hover:underline">
              Manage
            </Link>
            <Link href="/documents/shipment-pack" className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">
              Docs Pack
            </Link>
          </div>
        ),
      },
    ],
    [],
  );

  return (
    <AppShell title="Shipments & Logistics" breadcrumbs={[{ label: 'Shipments' }]}>
      <Head title="Shipments & Logistics — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="Logistics"
          title="Shipments & Containers"
          description={`${shipments.length} shipment${shipments.length === 1 ? '' : 's'} tracked across sea, air, road, and rail.`}
          actions={
            <>
              <Link
                href="/documents/shipment-pack"
                className="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[12.5px] font-medium text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
              >
                <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Docs Pack</span>
              </Link>
              <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                <span>New Shipment</span>
              </Button>
            </>
          }
        />

        {/* Compact Filter Bar */}
        <form
          onSubmit={applyFilters}
          className="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_auto_auto_auto] gap-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]"
        >
          <div className="relative">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[var(--color-text-muted)]" aria-hidden="true" />
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Search shipment #, POL, POD, BL/AWB..."
              aria-label="Search shipments"
              className="pl-8"
            />
          </div>
          <Select value={modeFilter} onChange={(e) => setModeFilter(e.target.value)} aria-label="Filter by mode" className="sm:w-36">
            <option value="">All modes</option>
            <option value="sea">Sea</option>
            <option value="air">Air</option>
            <option value="road">Road</option>
            <option value="rail">Rail</option>
            <option value="multimodal">Multimodal</option>
          </Select>
          <Select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} aria-label="Filter by status" className="sm:w-36">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="confirmed">Confirmed</option>
            <option value="in_transit">In Transit</option>
            <option value="cleared">Cleared</option>
            <option value="delivered">Delivered</option>
            <option value="closed">Closed</option>
          </Select>
          <Button type="submit" size="sm" variant="secondary" className="min-h-[38px]">
            <Search className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Filter</span>
          </Button>
        </form>

        {/* Responsive DataTable with Native Mobile Cards */}
        <DataTable
          rows={shipments}
          columns={columns}
          getRowKey={(s) => s.id}
          emptyState={
            <EmptyState
              title="No shipments recorded yet"
              description="Create a shipment to manage containers, milestones, and customs documents."
              action={
                <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                  <Plus className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Create your first shipment</span>
                </Button>
              }
            />
          }
          mobileCard={(s) => (
            <div className="space-y-2.5">
              <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                  <Link href={`/shipments/${s.id}`} className="font-mono text-[14px] font-semibold text-[var(--color-accent-text)] hover:underline">
                    {s.shipment_number}
                  </Link>
                  <p className="mt-0.5 text-[12px] text-[var(--color-text-muted)] font-mono truncate">
                    {s.export_order_number ? `Order ${s.export_order_number}` : 'Standalone shipment'}
                  </p>
                </div>
                <StatusTag tone={statusTone(s.status)} label={s.status.replace('_', ' ')} />
              </div>
              <div className="flex flex-wrap items-center gap-2 text-[12.5px]">
                <span className="inline-flex rounded bg-[var(--color-surface-subtle)] px-2 py-0.5 text-[10.5px] font-semibold uppercase tracking-[0.04em]">
                  {s.transport_mode}
                </span>
                <span className="font-medium text-[var(--color-text)]">
                  {s.pol_code} → {s.pod_code}
                </span>
              </div>
              <div className="flex items-center justify-between pt-1 text-[12px] text-[var(--color-text-muted)]">
                <span className="tabular-nums">
                  ETD {s.etd || '—'} · ETA {s.eta || '—'}
                </span>
                <div className="flex items-center gap-3 shrink-0">
                  <Link href={`/shipments/${s.id}`} className="font-semibold text-[var(--color-accent-text)]">
                    Manage
                  </Link>
                  <Link href="/documents/shipment-pack" className="text-[var(--color-text-muted)]">
                    Pack
                  </Link>
                </div>
              </div>
            </div>
          )}
        />
      </div>

      {/* Slide-Over Create Shipment Drawer */}
      <Drawer
        open={drawerOpen}
        onClose={() => setDrawerOpen(false)}
        title="Create export shipment"
        subtitle="Link an export order to auto-fill ports and mode, or create a standalone shipment."
        footer={
          <>
            <Button type="button" variant="ghost" onClick={() => setDrawerOpen(false)}>Cancel</Button>
            <Button type="submit" form="create-shipment-form" disabled={form.processing}>
              {form.processing ? 'Creating...' : 'Create shipment'}
            </Button>
          </>
        }
      >
        <form id="create-shipment-form" onSubmit={submitCreate} className="space-y-4">
          <Field label="Linked export order (optional)" id="export_order_id" error={form.errors.export_order_id}>
            <Select id="export_order_id" value={form.data.export_order_id} onChange={(e) => handleOrderChange(e.target.value)}>
              <option value="">Standalone shipment</option>
              {exportOrders.map((eo) => (
                <option key={eo.id} value={eo.id}>{eo.order_number}</option>
              ))}
            </Select>
          </Field>

          <Field label="Transport mode" id="transport_mode" required error={form.errors.transport_mode}>
            <Select id="transport_mode" value={form.data.transport_mode} onChange={(e) => form.setData('transport_mode', e.target.value)}>
              <option value="sea">Sea Freight</option>
              <option value="air">Air Freight</option>
              <option value="road">Road</option>
              <option value="rail">Rail</option>
              <option value="multimodal">Multimodal</option>
            </Select>
          </Field>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <Field label="Port of Loading" id="pol_code" required error={form.errors.pol_code}>
              <Input id="pol_code" value={form.data.pol_code} onChange={(e) => form.setData('pol_code', e.target.value)} placeholder="INMUN / Mundra" required />
            </Field>
            <Field label="Port of Discharge" id="pod_code" required error={form.errors.pod_code}>
              <Input id="pod_code" value={form.data.pod_code} onChange={(e) => form.setData('pod_code', e.target.value)} placeholder="AEJEA / Jebel Ali" required />
            </Field>
          </div>

          <div className="pt-1">
            <button
              type="button"
              onClick={() => setShowSchedule((v) => !v)}
              className="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-[var(--color-accent-text)] hover:underline"
            >
              <ChevronDown className={`h-3.5 w-3.5 transition-transform ${showSchedule ? 'rotate-180' : ''}`} />
              <span>{showSchedule ? 'Hide vessel, dates & booking refs' : 'Add vessel, ETD/ETA & booking refs (optional)'}</span>
            </button>

            {showSchedule ? (
              <div className="mt-3 space-y-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
                <div className="grid grid-cols-2 gap-2.5">
                  <Field label="Vessel / Carrier" id="vessel_name">
                    <Input id="vessel_name" value={form.data.vessel_name} onChange={(e) => form.setData('vessel_name', e.target.value)} placeholder="MSC Anna" />
                  </Field>
                  <Field label="Voyage / Flight #" id="voyage_number">
                    <Input id="voyage_number" value={form.data.voyage_number} onChange={(e) => form.setData('voyage_number', e.target.value)} placeholder="V.412W" />
                  </Field>
                </div>
                <div className="grid grid-cols-2 gap-2.5">
                  <Field label="ETD" id="etd">
                    <Input id="etd" type="date" value={form.data.etd} onChange={(e) => form.setData('etd', e.target.value)} />
                  </Field>
                  <Field label="ETA" id="eta">
                    <Input id="eta" type="date" value={form.data.eta} onChange={(e) => form.setData('eta', e.target.value)} />
                  </Field>
                </div>
                <div className="grid grid-cols-2 gap-2.5">
                  <Field label="Booking ref" id="booking_ref">
                    <Input id="booking_ref" value={form.data.booking_ref} onChange={(e) => form.setData('booking_ref', e.target.value)} />
                  </Field>
                  <Field label="BL / AWB ref" id="bl_awb_ref">
                    <Input id="bl_awb_ref" value={form.data.bl_awb_ref} onChange={(e) => form.setData('bl_awb_ref', e.target.value)} />
                  </Field>
                </div>
              </div>
            ) : null}
          </div>
        </form>
      </Drawer>
    </AppShell>
  );
}
