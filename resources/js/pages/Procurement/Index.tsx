import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { cn } from '@/lib/utils';

interface PoRow {
  id: string;
  po_number: string;
  supplier_name: string | null;
  procurement_type: string;
  po_date: string;
  currency_code: string;
  total_amount: string;
  received_amount: string;
  status: string;
}

interface OpenPoItem {
  id: string;
  purchase_order_id: string;
  description: string;
  quantity: string;
  received_quantity: string;
}

interface GrnRow {
  id: string;
  grn_number: string;
  po_number: string | null;
  receipt_date: string;
  supplier_challan_ref: string | null;
  status: string;
}

interface ImportRow {
  id: string;
  import_number: string;
  po_number: string | null;
  supplier_name: string | null;
  currency_code: string;
  incoterm: string;
  bill_of_entry_number: string | null;
  status: string;
}

interface WorksheetRow {
  id: string;
  worksheet_number: string;
  cost_basis: string;
  allocation_method: string;
  base_currency: string;
  total_product_cost: string;
  total_freight_insurance: string;
  total_duties_non_recoverable: string;
  total_landed_cost: string;
  status: string;
}

interface SupplierOpt {
  id: string;
  company_name: string;
  preferred_currency: string;
}

interface ProductOpt {
  id: string;
  sku: string;
  name: string;
  uom_code: string;
  purchase_price: string | null;
}

interface Props {
  tab: string;
  requisitions: Array<{ id: string; requisition_number: string; procurement_type: string; required_by_date: string | null; status: string }>;
  purchaseOrders: PoRow[];
  openPoItems: OpenPoItem[];
  grns: GrnRow[];
  importOrders: ImportRow[];
  worksheets: WorksheetRow[];
  suppliers: SupplierOpt[];
  products: ProductOpt[];
}

const TABS = [
  ['purchase_orders', 'Purchase Orders'],
  ['requisitions', 'Requisitions'],
  ['grn', 'Goods Receipts'],
  ['imports', 'Import Orders'],
  ['landed_cost', 'Landed Cost Engine'],
] as const;

function tone(status: string): 'neutral' | 'success' | 'warning' | 'error' {
  if (['approved', 'received', 'cleared', 'posted'].includes(status)) return 'success';
  if (['pending_approval', 'partially_received', 'ordered', 'submitted'].includes(status)) return 'warning';
  if (status === 'cancelled') return 'error';
  return 'neutral';
}

export default function ProcurementIndex({
  tab,
  requisitions,
  purchaseOrders,
  openPoItems,
  grns,
  importOrders,
  worksheets,
  suppliers,
  products,
}: Props) {
  const [activeTab, setActiveTab] = useState(tab || 'purchase_orders');

  const poForm = useForm({
    supplier_id: suppliers[0]?.id || '',
    procurement_type: 'domestic',
    po_date: new Date().toISOString().slice(0, 10),
    currency_code: 'INR',
    incoterm: 'EXW',
    items: [{ product_id: products[0]?.id || '', description: products[0]?.name || 'Raw Cumin Seeds', quantity: '1000', uom_code: 'KG', unit_price: '210' }],
  });

  const grnForm = useForm({
    purchase_order_id: purchaseOrders[0]?.id || '',
    receipt_date: new Date().toISOString().slice(0, 10),
    supplier_challan_ref: '',
    items: [{ purchase_order_item_id: openPoItems[0]?.id || '', quantity_received: '100', batch_number: '' }],
  });

  const impForm = useForm({
    purchase_order_id: purchaseOrders[0]?.id || '',
    pol_code: 'CNSHA',
    pod_code: 'INMUN',
    bl_awb_number: '',
    bill_of_entry_number: '',
  });

  const lcForm = useForm({
    import_order_id: importOrders[0]?.id || '',
    cost_basis: 'estimated',
    allocation_method: 'value',
    base_currency: 'INR',
    exchange_rate_snapshot: '84.50',
    items: [{ description: 'Imported Spice Lot', quantity: '1000', weight_kg: '1000', volume_cbm: '2.5', product_value_base: '250000' }],
    expenses: [
      { expense_category: 'freight', description: 'Ocean Freight', amount: '1200', currency_code: 'USD', exchange_rate: '84.50', is_recoverable: false },
      { expense_category: 'customs_duty', description: 'Basic Customs Duty', amount: '25000', currency_code: 'INR', exchange_rate: '1', is_recoverable: false },
    ],
  });

  return (
    <AppShell title="Procurement, Imports & Landed Cost" breadcrumbs={[{ label: 'Procurement' }]}>
      <Head title="Procurement & Imports - ApnaExim" />

      <div className="flex flex-wrap gap-1.5 border-b border-[var(--color-border)] pb-3" role="tablist">
        {TABS.map(([key, label]) => (
          <button
            key={key}
            type="button"
            role="tab"
            aria-selected={activeTab === key}
            onClick={() => setActiveTab(key)}
            className={cn(
              'px-3 h-9 rounded-[6px] text-[13px] font-medium border transition-colors',
              activeTab === key
                ? 'bg-[var(--color-primary)] text-white border-[var(--color-primary)]'
                : 'bg-[var(--color-surface)] text-[var(--color-text)] border-[var(--color-border)]',
            )}
          >
            {label}
          </button>
        ))}
      </div>

      {activeTab === 'purchase_orders' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">PO #</th>
                  <th className="py-2.5 px-3 font-medium">Supplier</th>
                  <th className="py-2.5 px-3 font-medium">Type</th>
                  <th className="py-2.5 px-3 font-medium text-right">Total</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                  <th className="py-2.5 px-3 font-medium">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {purchaseOrders.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No purchase orders created yet.
                    </td>
                  </tr>
                ) : (
                  purchaseOrders.map((po) => (
                    <tr key={po.id}>
                      <td className="py-2.5 px-3 font-medium">{po.po_number}</td>
                      <td className="py-2.5 px-3">{po.supplier_name || '—'}</td>
                      <td className="py-2.5 px-3 capitalize">{po.procurement_type}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums">
                        {po.currency_code} {po.total_amount}
                      </td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone={tone(po.status)} label={po.status.replace(/_/g, ' ')} />
                      </td>
                      <td className="py-2.5 px-3">
                        {po.status === 'pending_approval' ? (
                          <button
                            type="button"
                            onClick={() => router.post(`/procurement/purchase-orders/${po.id}/approve`)}
                            className="text-[12px] font-medium text-[var(--color-accent)] hover:underline"
                          >
                            Approve PO
                          </button>
                        ) : (
                          '—'
                        )}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              poForm.post('/procurement/purchase-orders');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Create purchase order</h2>
            <Field id="po_supplier" label="Supplier" required>
              <Select
                id="po_supplier"
                value={poForm.data.supplier_id}
                onChange={(e) => poForm.setData('supplier_id', e.target.value)}
              >
                <option value="">Select supplier</option>
                {suppliers.map((s) => (
                  <option key={s.id} value={s.id}>
                    {s.company_name}
                  </option>
                ))}
              </Select>
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="po_type" label="Type">
                <Select
                  id="po_type"
                  value={poForm.data.procurement_type}
                  onChange={(e) => poForm.setData('procurement_type', e.target.value)}
                >
                  <option value="domestic">Domestic</option>
                  <option value="international">International (Import)</option>
                </Select>
              </Field>
              <Field id="po_currency" label="Currency">
                <Input
                  id="po_currency"
                  maxLength={3}
                  value={poForm.data.currency_code}
                  onChange={(e) => poForm.setData('currency_code', e.target.value.toUpperCase())}
                />
              </Field>
            </div>
            <Field id="po_desc" label="Item description" required>
              <Input
                id="po_desc"
                value={poForm.data.items[0]?.description ?? ''}
                onChange={(e) => {
                  const first = poForm.data.items[0];
                  if (first) poForm.setData('items', [{ ...first, description: e.target.value }]);
                }}
              />
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="po_qty" label="Quantity (KG)">
                <Input
                  id="po_qty"
                  type="number"
                  step="0.01"
                  value={poForm.data.items[0]?.quantity ?? ''}
                  onChange={(e) => {
                    const first = poForm.data.items[0];
                    if (first) poForm.setData('items', [{ ...first, quantity: e.target.value }]);
                  }}
                />
              </Field>
              <Field id="po_price" label="Unit price">
                <Input
                  id="po_price"
                  type="number"
                  step="0.01"
                  value={poForm.data.items[0]?.unit_price ?? ''}
                  onChange={(e) => {
                    const first = poForm.data.items[0];
                    if (first) poForm.setData('items', [{ ...first, unit_price: e.target.value }]);
                  }}
                />
              </Field>
            </div>
            <Button type="submit" disabled={poForm.processing} className="w-full">
              Create PO
            </Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'requisitions' ? (
        <div className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
          <table className="w-full text-left border-collapse text-[13px]">
            <thead>
              <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                <th className="py-2.5 px-3 font-medium">Requisition #</th>
                <th className="py-2.5 px-3 font-medium">Type</th>
                <th className="py-2.5 px-3 font-medium">Required By</th>
                <th className="py-2.5 px-3 font-medium">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {requisitions.length === 0 ? (
                <tr>
                  <td colSpan={4} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                    No purchase requisitions yet.
                  </td>
                </tr>
              ) : (
                requisitions.map((r) => (
                  <tr key={r.id}>
                    <td className="py-2.5 px-3 font-medium">{r.requisition_number}</td>
                    <td className="py-2.5 px-3 capitalize">{r.procurement_type}</td>
                    <td className="py-2.5 px-3 tabular-nums">{r.required_by_date || '—'}</td>
                    <td className="py-2.5 px-3">
                      <StatusTag tone={tone(r.status)} label={r.status} />
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      ) : null}

      {activeTab === 'grn' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">GRN #</th>
                  <th className="py-2.5 px-3 font-medium">PO #</th>
                  <th className="py-2.5 px-3 font-medium">Receipt Date</th>
                  <th className="py-2.5 px-3 font-medium">Challan Ref</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {grns.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No goods receipts posted yet.
                    </td>
                  </tr>
                ) : (
                  grns.map((g) => (
                    <tr key={g.id}>
                      <td className="py-2.5 px-3 font-medium">{g.grn_number}</td>
                      <td className="py-2.5 px-3">{g.po_number || '—'}</td>
                      <td className="py-2.5 px-3 tabular-nums">{g.receipt_date}</td>
                      <td className="py-2.5 px-3">{g.supplier_challan_ref || '—'}</td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone={tone(g.status)} label={g.status} />
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              grnForm.post('/procurement/grns');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Post goods receipt (GRN)</h2>
            <Field id="grn_po" label="Purchase Order">
              <Select
                id="grn_po"
                value={grnForm.data.purchase_order_id}
                onChange={(e) => grnForm.setData('purchase_order_id', e.target.value)}
              >
                {purchaseOrders.map((po) => (
                  <option key={po.id} value={po.id}>
                    {po.po_number} ({po.status})
                  </option>
                ))}
              </Select>
            </Field>
            <Field id="grn_item" label="Open PO line">
              <Select
                id="grn_item"
                value={grnForm.data.items[0]?.purchase_order_item_id ?? ''}
                onChange={(e) => {
                  const first = grnForm.data.items[0];
                  if (first) grnForm.setData('items', [{ ...first, purchase_order_item_id: e.target.value }]);
                }}
              >
                <option value="">Select PO item</option>
                {openPoItems.map((i) => (
                  <option key={i.id} value={i.id}>
                    {i.description} (rem: {Number(i.quantity) - Number(i.received_quantity)})
                  </option>
                ))}
              </Select>
            </Field>
            <Field id="grn_qty" label="Quantity received">
              <Input
                id="grn_qty"
                type="number"
                step="0.01"
                value={grnForm.data.items[0]?.quantity_received ?? ''}
                onChange={(e) => {
                  const first = grnForm.data.items[0];
                  if (first) grnForm.setData('items', [{ ...first, quantity_received: e.target.value }]);
                }}
              />
            </Field>
            <Button type="submit" disabled={grnForm.processing || openPoItems.length === 0} className="w-full">
              Post GRN
            </Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'imports' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Import #</th>
                  <th className="py-2.5 px-3 font-medium">PO #</th>
                  <th className="py-2.5 px-3 font-medium">Supplier</th>
                  <th className="py-2.5 px-3 font-medium">Bill of Entry</th>
                  <th className="py-2.5 px-3 font-medium">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {importOrders.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No import orders recorded yet.
                    </td>
                  </tr>
                ) : (
                  importOrders.map((imp) => (
                    <tr key={imp.id}>
                      <td className="py-2.5 px-3 font-medium">{imp.import_number}</td>
                      <td className="py-2.5 px-3">{imp.po_number || '—'}</td>
                      <td className="py-2.5 px-3">{imp.supplier_name || '—'}</td>
                      <td className="py-2.5 px-3">{imp.bill_of_entry_number || 'Pending'}</td>
                      <td className="py-2.5 px-3">
                        <StatusTag tone={tone(imp.status)} label={imp.status} />
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              impForm.post('/procurement/import-orders');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Create import order</h2>
            <Field id="imp_po" label="Purchase Order">
              <Select
                id="imp_po"
                value={impForm.data.purchase_order_id}
                onChange={(e) => impForm.setData('purchase_order_id', e.target.value)}
              >
                {purchaseOrders.map((po) => (
                  <option key={po.id} value={po.id}>
                    {po.po_number}
                  </option>
                ))}
              </Select>
            </Field>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="imp_pol" label="POL">
                <Input id="imp_pol" value={impForm.data.pol_code} onChange={(e) => impForm.setData('pol_code', e.target.value)} />
              </Field>
              <Field id="imp_pod" label="POD">
                <Input id="imp_pod" value={impForm.data.pod_code} onChange={(e) => impForm.setData('pod_code', e.target.value)} />
              </Field>
            </div>
            <Field id="imp_boe" label="Bill of Entry #">
              <Input
                id="imp_boe"
                value={impForm.data.bill_of_entry_number}
                onChange={(e) => impForm.setData('bill_of_entry_number', e.target.value)}
              />
            </Field>
            <Button type="submit" disabled={impForm.processing || purchaseOrders.length === 0} className="w-full">
              Create Import Order
            </Button>
          </form>
        </div>
      ) : null}

      {activeTab === 'landed_cost' ? (
        <div className="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
          <div className="xl:col-span-2 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] overflow-x-auto">
            <table className="w-full text-left border-collapse text-[13px]">
              <thead>
                <tr className="border-b border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[11px] uppercase tracking-wide text-[var(--color-text-muted)]">
                  <th className="py-2.5 px-3 font-medium">Worksheet #</th>
                  <th className="py-2.5 px-3 font-medium">Basis / Method</th>
                  <th className="py-2.5 px-3 font-medium text-right">Product Cost</th>
                  <th className="py-2.5 px-3 font-medium text-right">Freight &amp; Ins</th>
                  <th className="py-2.5 px-3 font-medium text-right">Duties (Non-Rec)</th>
                  <th className="py-2.5 px-3 font-medium text-right">Total Landed</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[var(--color-border)]">
                {worksheets.length === 0 ? (
                  <tr>
                    <td colSpan={6} className="py-8 px-4 text-center text-[var(--color-text-muted)]">
                      No landed cost worksheets calculated yet.
                    </td>
                  </tr>
                ) : (
                  worksheets.map((w) => (
                    <tr key={w.id}>
                      <td className="py-2.5 px-3 font-medium">{w.worksheet_number}</td>
                      <td className="py-2.5 px-3 capitalize">
                        {w.cost_basis} / {w.allocation_method}
                      </td>
                      <td className="py-2.5 px-3 text-right tabular-nums">{w.total_product_cost}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums">{w.total_freight_insurance}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums">{w.total_duties_non_recoverable}</td>
                      <td className="py-2.5 px-3 text-right tabular-nums font-semibold">
                        {w.base_currency} {w.total_landed_cost}
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              lcForm.post('/procurement/landed-cost');
            }}
            className="rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-4 space-y-3"
          >
            <h2 className="text-[15px] font-semibold">Calculate landed cost</h2>
            <div className="grid grid-cols-2 gap-2.5">
              <Field id="lc_basis" label="Basis">
                <Select
                  id="lc_basis"
                  value={lcForm.data.cost_basis}
                  onChange={(e) => lcForm.setData('cost_basis', e.target.value)}
                >
                  <option value="estimated">Estimated</option>
                  <option value="actual">Actual</option>
                </Select>
              </Field>
              <Field id="lc_method" label="Allocation">
                <Select
                  id="lc_method"
                  value={lcForm.data.allocation_method}
                  onChange={(e) => lcForm.setData('allocation_method', e.target.value)}
                >
                  <option value="value">By Value</option>
                  <option value="weight">By Weight</option>
                  <option value="volume">By Volume</option>
                  <option value="quantity">By Quantity</option>
                </Select>
              </Field>
            </div>
            <Field id="lc_val" label="Product value (base currency)">
              <Input
                id="lc_val"
                type="number"
                step="0.01"
                value={lcForm.data.items[0]?.product_value_base ?? ''}
                onChange={(e) => {
                  const first = lcForm.data.items[0];
                  if (first) lcForm.setData('items', [{ ...first, product_value_base: e.target.value }]);
                }}
              />
            </Field>
            <Button type="submit" disabled={lcForm.processing} className="w-full">
              Calculate Landed Cost
            </Button>
          </form>
        </div>
      ) : null}
    </AppShell>
  );
}
