import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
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
      onSuccess: () => form.reset(),
    });
  };

  return (
    <AppShell title="Shipments & Customs Documentation" breadcrumbs={[{ label: 'Shipments' }]}>
      <Head title="Shipments & Customs Docs - ApnaExim" />

      <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
        <div className="xl:col-span-2 space-y-4">
          <form
            onSubmit={applyFilters}
            className="flex flex-wrap items-end gap-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-3"
          >
            <div className="flex-1 min-w-[180px]">
              <Input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search shipment #, POL, POD, booking, BL/AWB..."
                aria-label="Search shipments"
              />
            </div>
            <div className="w-36">
              <Select
                value={modeFilter}
                onChange={(e) => setModeFilter(e.target.value)}
                aria-label="Filter by mode"
              >
                <option value="">All modes</option>
                <option value="sea">Sea</option>
                <option value="air">Air</option>
                <option value="road">Road</option>
                <option value="rail">Rail</option>
                <option value="multimodal">Multimodal</option>
              </Select>
            </div>
            <div className="w-36">
              <Select
                value={statusFilter}
                onChange={(e) => setStatusFilter(e.target.value)}
                aria-label="Filter by status"
              >
                <option value="">All statuses</option>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="in_transit">In Transit</option>
                <option value="cleared">Cleared</option>
                <option value="delivered">Delivered</option>
                <option value="closed">Closed</option>
              </Select>
            </div>
            <Button type="submit" variant="secondary">
              Filter
            </Button>
          </form>

          <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Shipment #</th>
                  <th className="py-2.5 px-3 font-medium">Export Order</th>
                  <th className="py-2.5 px-3 font-medium">Mode</th>
                  <th className="py-2.5 px-3 font-medium">Route (POL → POD)</th>
                  <th className="py-2.5 px-3 font-medium">ETD / ETA</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {shipments.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No shipments recorded yet. Create a shipment to initialize milestones, container allocation, and customs checklists.
                    </td>
                  </tr>
                ) : (
                  shipments.map((s) => (
                    <tr key={s.id} className="hover:bg-[var(--color-surface-subtle)]">
                      <td className="py-2.5 px-3 font-medium">
                        <Link href={`/shipments/${s.id}`} className="text-[var(--color-accent)] hover:underline">
                          {s.shipment_number}
                        </Link>
                      </td>
                      <td className="py-2.5 px-3 text-[var(--color-text-muted)]">
                        {s.export_order_number || '—'}
                      </td>
                      <td className="py-2.5 px-3 uppercase text-[12px]">{s.transport_mode}</td>
                      <td className="py-2.5 px-3">
                        {s.pol_code} → {s.pod_code}
                      </td>
                      <td className="py-2.5 px-3 tabular-nums text-[12px] text-[var(--color-text-muted)]">
                        {s.etd || '—'} / {s.eta || '—'}
                      </td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone={statusTone(s.status)} label={s.status} />
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </div>

        <form
          onSubmit={submitCreate}
          className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
        >
          <h2 className="text-[15px] font-semibold">Create export shipment</h2>

          <Field label="Linked export order (optional)" id="export_order_id" error={form.errors.export_order_id}>
            <Select
              id="export_order_id"
              value={form.data.export_order_id}
              onChange={(e) => handleOrderChange(e.target.value)}
            >
              <option value="">Standalone shipment</option>
              {exportOrders.map((eo) => (
                <option key={eo.id} value={eo.id}>
                  {eo.order_number}
                </option>
              ))}
            </Select>
          </Field>

          <Field label="Transport mode" id="transport_mode" required error={form.errors.transport_mode}>
            <Select
              id="transport_mode"
              value={form.data.transport_mode}
              onChange={(e) => form.setData('transport_mode', e.target.value)}
            >
              <option value="sea">Sea Freight</option>
              <option value="air">Air Freight</option>
              <option value="road">Road</option>
              <option value="rail">Rail</option>
              <option value="multimodal">Multimodal</option>
            </Select>
          </Field>

          <div className="grid grid-cols-2 gap-2.5">
            <Field label="Port of Loading" id="pol_code" required error={form.errors.pol_code}>
              <Input
                id="pol_code"
                value={form.data.pol_code}
                onChange={(e) => form.setData('pol_code', e.target.value)}
                placeholder="INMUN / Mundra"
                required
              />
            </Field>
            <Field label="Port of Discharge" id="pod_code" required error={form.errors.pod_code}>
              <Input
                id="pod_code"
                value={form.data.pod_code}
                onChange={(e) => form.setData('pod_code', e.target.value)}
                placeholder="AEJEA / Jebel Ali"
                required
              />
            </Field>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <Field label="Vessel / Carrier" id="vessel_name">
              <Input
                id="vessel_name"
                value={form.data.vessel_name}
                onChange={(e) => form.setData('vessel_name', e.target.value)}
                placeholder="MSC Anna"
              />
            </Field>
            <Field label="Voyage / Flight #" id="voyage_number">
              <Input
                id="voyage_number"
                value={form.data.voyage_number}
                onChange={(e) => form.setData('voyage_number', e.target.value)}
                placeholder="V.412W"
              />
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
              <Input
                id="booking_ref"
                value={form.data.booking_ref}
                onChange={(e) => form.setData('booking_ref', e.target.value)}
              />
            </Field>
            <Field label="BL / AWB ref" id="bl_awb_ref">
              <Input
                id="bl_awb_ref"
                value={form.data.bl_awb_ref}
                onChange={(e) => form.setData('bl_awb_ref', e.target.value)}
              />
            </Field>
          </div>

          <Button type="submit" disabled={form.processing} className="w-full">
            {form.processing ? 'Creating...' : 'Create shipment'}
          </Button>
        </form>
      </div>
    </AppShell>
  );
}
