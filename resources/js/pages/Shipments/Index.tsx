import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChevronDown, FileText, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Drawer } from '@/components/ui/Drawer';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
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

  return (
    <AppShell title="Shipments & Logistics" breadcrumbs={[{ label: 'Shipments' }]}>
      <Head title="Shipments & Logistics — ApnaExim" />

      {/* Top Toolbar */}
      <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] p-3 shadow-[var(--shadow-card)]">
        <form onSubmit={applyFilters} className="flex flex-wrap items-center gap-2">
          <Input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search shipment #, POL, POD, BL/AWB..."
            aria-label="Search shipments"
            className="w-60"
          />
          <Select value={modeFilter} onChange={(e) => setModeFilter(e.target.value)} aria-label="Filter by mode" className="w-36">
            <option value="">All modes</option>
            <option value="sea">Sea</option>
            <option value="air">Air</option>
            <option value="road">Road</option>
            <option value="rail">Rail</option>
            <option value="multimodal">Multimodal</option>
          </Select>
          <Select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)} aria-label="Filter by status" className="w-36">
            <option value="">All statuses</option>
            <option value="pending">Pending</option>
            <option value="confirmed">Confirmed</option>
            <option value="in_transit">In Transit</option>
            <option value="cleared">Cleared</option>
            <option value="delivered">Delivered</option>
            <option value="closed">Closed</option>
          </Select>
          <Button type="submit" size="sm" variant="secondary">
            <Search className="h-3.5 w-3.5" aria-hidden="true" />
            <span>Filter</span>
          </Button>
        </form>

        <div className="flex items-center gap-2">
          <Link
            href="/documents/shipment-pack"
            className="inline-flex min-h-[34px] items-center gap-1.5 rounded-md border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[12.5px] font-medium hover:bg-[var(--color-surface-subtle)]"
          >
            <FileText className="h-3.5 w-3.5" />
            <span>Docs Pack</span>
          </Link>
          <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
            <Plus className="h-3.5 w-3.5" aria-hidden="true" />
            <span>New Shipment</span>
          </Button>
        </div>
      </div>

      {/* Full-Width Shipments Table */}
      <div className="rounded-lg border border-[var(--color-border)] bg-[var(--color-surface)] shadow-[var(--shadow-card)] overflow-x-auto">
        <table className="w-full text-left border-collapse text-[13px]">
          <thead>
            <tr className="border-b border-[var(--color-border)] bg-[var(--color-bg)] text-[11.5px] uppercase tracking-[0.04em] text-[var(--color-text-muted)]">
              <th className="py-2.5 px-4 font-medium">Shipment #</th>
              <th className="py-2.5 px-4 font-medium">Export Order</th>
              <th className="py-2.5 px-4 font-medium">Mode</th>
              <th className="py-2.5 px-4 font-medium">Route (POL → POD)</th>
              <th className="py-2.5 px-4 font-medium">ETD / ETA</th>
              <th className="py-2.5 px-4 font-medium">Status</th>
              <th className="py-2.5 px-4 font-medium text-right">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[var(--color-border)]">
            {shipments.length === 0 ? (
              <tr>
                <td colSpan={7} className="py-10 px-4 text-center text-[var(--color-text-muted)]">
                  <p className="mb-2">No shipments recorded yet. Create one to manage containers, milestones, and customs docs.</p>
                  <Button type="button" size="sm" onClick={() => setDrawerOpen(true)}>
                    <Plus className="h-3.5 w-3.5" /> Create your first shipment
                  </Button>
                </td>
              </tr>
            ) : (
              shipments.map((s) => (
                <tr key={s.id} className="hover:bg-[var(--color-surface-subtle)] transition-colors">
                  <td className="py-2.5 px-4 font-mono font-semibold">
                    <Link href={`/shipments/${s.id}`} className="text-[var(--color-accent)] hover:underline">
                      {s.shipment_number}
                    </Link>
                  </td>
                  <td className="py-2.5 px-4 text-[var(--color-text-muted)] font-mono text-[12px]">
                    {s.export_order_number || '—'}
                  </td>
                  <td className="py-2.5 px-4 uppercase text-[11.5px] font-medium">{s.transport_mode}</td>
                  <td className="py-2.5 px-4">
                    {s.pol_code} → {s.pod_code}
                  </td>
                  <td className="py-2.5 px-4 tabular-nums text-[12px] text-[var(--color-text-muted)]">
                    {s.etd || '—'} / {s.eta || '—'}
                  </td>
                  <td className="py-2.5 px-4">
                    <StatusTag tone={statusTone(s.status)} label={s.status} />
                  </td>
                  <td className="py-2.5 px-4 text-right whitespace-nowrap space-x-3 text-[12px]">
                    <Link href={`/shipments/${s.id}`} className="font-medium text-[var(--color-accent)] hover:underline">
                      Manage
                    </Link>
                    <Link href="/documents/shipment-pack" className="text-[var(--color-text-muted)] hover:text-[var(--color-text)] hover:underline">
                      Docs Pack
                    </Link>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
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
              className="inline-flex items-center gap-1.5 text-[12.5px] font-medium text-[var(--color-accent)] hover:underline"
            >
              <ChevronDown className={`h-3.5 w-3.5 transition-transform ${showSchedule ? 'rotate-180' : ''}`} />
              <span>{showSchedule ? 'Hide vessel, dates & booking refs' : 'Add vessel, ETD/ETA & booking refs (optional)'}</span>
            </button>

            {showSchedule ? (
              <div className="mt-3 space-y-3 rounded-md border border-[var(--color-border)] bg-[var(--color-bg)] p-3">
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
