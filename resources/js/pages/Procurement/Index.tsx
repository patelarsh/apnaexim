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

interface RequisitionRow {
  id: string;
  requisition_number: string;
  procurement_type: string;
  required_by_date: string | null;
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
  requisitions: RequisitionRow[];
  purchaseOrders: PoRow[];
  openPoItems: OpenPoItem[];
  grns: GrnRow[];
  importOrders: ImportRow[];
  worksheets: WorksheetRow[];
  suppliers: SupplierOpt[];
  products: ProductOpt[];
}

type ProcurementTab = 'purchase_orders' | 'requisitions' | 'grn' | 'imports' | 'landed_cost';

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
  const initialTab: ProcurementTab =
    tab === 'requisitions' || tab === 'grn' || tab === 'imports' || tab === 'landed_cost'
      ? tab
      : 'purchase_orders';
  const [activeTab, setActiveTab] = useState<ProcurementTab>(initialTab);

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

  const tabOptions = useMemo<TabOption<ProcurementTab>[]>(
    () => [
      { id: 'purchase_orders', label: 'Purchase Orders', count: purchaseOrders.length },
      { id: 'requisitions', label: 'Requisitions', count: requisitions.length },
      { id: 'grn', label: 'Goods Receipts', count: grns.length },
      { id: 'imports', label: 'Import Orders', count: importOrders.length },
      { id: 'landed_cost', label: 'Landed Cost Engine', count: worksheets.length },
    ],
    [purchaseOrders.length, requisitions.length, grns.length, importOrders.length, worksheets.length],
  );

  const poColumns = useMemo<DataColumn<PoRow>[]>(
    () => [
      {
        key: 'po_number',
        header: 'PO #',
        sortValue: (po) => po.po_number,
        cell: (po) => <span className="font-mono font-semibold text-[var(--color-text)]">{po.po_number}</span>,
      },
      {
        key: 'supplier_name',
        header: 'Supplier',
        sortValue: (po) => po.supplier_name ?? '',
        cell: (po) => <span>{po.supplier_name || '—'}</span>,
      },
      {
        key: 'procurement_type',
        header: 'Type',
        sortValue: (po) => po.procurement_type,
        hideOnMobile: true,
        cell: (po) => <span className="capitalize text-[var(--color-text-muted)]">{po.procurement_type}</span>,
      },
      {
        key: 'total_amount',
        header: 'Total',
        align: 'right',
        sortValue: (po) => Number(po.total_amount),
        cell: (po) => (
          <span className="tabular-nums font-semibold">
            {po.currency_code} {po.total_amount}
          </span>
        ),
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (po) => po.status,
        cell: (po) => <StatusTag tone={tone(po.status)} label={po.status.replace(/_/g, ' ')} />,
      },
      {
        key: 'action',
        header: 'Action',
        align: 'right',
        cell: (po) =>
          po.status === 'pending_approval' ? (
            <button
              type="button"
              onClick={() => router.post(`/procurement/purchase-orders/${po.id}/approve`)}
              className="text-[12px] font-medium text-[var(--color-accent-text)] hover:underline whitespace-nowrap"
            >
              Approve PO
            </button>
          ) : (
            <span className="text-[var(--color-text-muted)]">—</span>
          ),
      },
    ],
    [],
  );

  const reqColumns = useMemo<DataColumn<RequisitionRow>[]>(
    () => [
      {
        key: 'requisition_number',
        header: 'Requisition #',
        sortValue: (r) => r.requisition_number,
        cell: (r) => <span className="font-mono font-semibold">{r.requisition_number}</span>,
      },
      {
        key: 'procurement_type',
        header: 'Type',
        sortValue: (r) => r.procurement_type,
        cell: (r) => <span className="capitalize">{r.procurement_type}</span>,
      },
      {
        key: 'required_by_date',
        header: 'Required By',
        sortValue: (r) => r.required_by_date ?? '',
        cell: (r) => <span className="tabular-nums text-[var(--color-text-muted)]">{r.required_by_date || '—'}</span>,
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (r) => r.status,
        cell: (r) => <StatusTag tone={tone(r.status)} label={r.status} />,
      },
    ],
    [],
  );

  const grnColumns = useMemo<DataColumn<GrnRow>[]>(
    () => [
      {
        key: 'grn_number',
        header: 'GRN #',
        sortValue: (g) => g.grn_number,
        cell: (g) => <span className="font-mono font-semibold">{g.grn_number}</span>,
      },
      {
        key: 'po_number',
        header: 'PO #',
        sortValue: (g) => g.po_number ?? '',
        cell: (g) => <span className="font-mono text-[var(--color-text-muted)]">{g.po_number || '—'}</span>,
      },
      {
        key: 'receipt_date',
        header: 'Receipt Date',
        sortValue: (g) => g.receipt_date,
        cell: (g) => <span className="tabular-nums text-[var(--color-text-muted)]">{g.receipt_date}</span>,
      },
      {
        key: 'supplier_challan_ref',
        header: 'Challan Ref',
        hideOnMobile: true,
        cell: (g) => <span>{g.supplier_challan_ref || '—'}</span>,
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (g) => g.status,
        cell: (g) => <StatusTag tone={tone(g.status)} label={g.status} />,
      },
    ],
    [],
  );

  const impColumns = useMemo<DataColumn<ImportRow>[]>(
    () => [
      {
        key: 'import_number',
        header: 'Import #',
        sortValue: (imp) => imp.import_number,
        cell: (imp) => <span className="font-mono font-semibold">{imp.import_number}</span>,
      },
      {
        key: 'po_number',
        header: 'PO #',
        sortValue: (imp) => imp.po_number ?? '',
        hideOnMobile: true,
        cell: (imp) => <span className="font-mono text-[var(--color-text-muted)]">{imp.po_number || '—'}</span>,
      },
      {
        key: 'supplier_name',
        header: 'Supplier',
        sortValue: (imp) => imp.supplier_name ?? '',
        cell: (imp) => <span>{imp.supplier_name || '—'}</span>,
      },
      {
        key: 'bill_of_entry_number',
        header: 'Bill of Entry',
        sortValue: (imp) => imp.bill_of_entry_number ?? '',
        cell: (imp) => <span className="font-mono text-[12px]">{imp.bill_of_entry_number || 'Pending'}</span>,
      },
      {
        key: 'status',
        header: 'Status',
        sortValue: (imp) => imp.status,
        cell: (imp) => <StatusTag tone={tone(imp.status)} label={imp.status} />,
      },
    ],
    [],
  );

  const lcColumns = useMemo<DataColumn<WorksheetRow>[]>(
    () => [
      {
        key: 'worksheet_number',
        header: 'Worksheet #',
        sortValue: (w) => w.worksheet_number,
        cell: (w) => <span className="font-mono font-semibold">{w.worksheet_number}</span>,
      },
      {
        key: 'basis',
        header: 'Basis / Method',
        sortValue: (w) => `${w.cost_basis} ${w.allocation_method}`,
        cell: (w) => (
          <span className="capitalize text-[var(--color-text-muted)]">
            {w.cost_basis} / {w.allocation_method}
          </span>
        ),
      },
      {
        key: 'total_product_cost',
        header: 'Product Cost',
        align: 'right',
        hideOnMobile: true,
        sortValue: (w) => Number(w.total_product_cost),
        cell: (w) => <span className="tabular-nums">{w.total_product_cost}</span>,
      },
      {
        key: 'total_freight_insurance',
        header: 'Freight & Ins',
        align: 'right',
        hideOnMobile: true,
        sortValue: (w) => Number(w.total_freight_insurance),
        cell: (w) => <span className="tabular-nums">{w.total_freight_insurance}</span>,
      },
      {
        key: 'total_duties_non_recoverable',
        header: 'Duties',
        align: 'right',
        hideOnMobile: true,
        sortValue: (w) => Number(w.total_duties_non_recoverable),
        cell: (w) => <span className="tabular-nums">{w.total_duties_non_recoverable}</span>,
      },
      {
        key: 'total_landed_cost',
        header: 'Total Landed',
        align: 'right',
        sortValue: (w) => Number(w.total_landed_cost),
        cell: (w) => (
          <span className="tabular-nums font-semibold">
            {w.base_currency} {w.total_landed_cost}
          </span>
        ),
      },
    ],
    [],
  );

  return (
    <AppShell title="Procurement, Imports & Landed Cost" breadcrumbs={[{ label: 'Procurement' }]}>
      <Head title="Procurement & Imports — ApnaExim" />

      <div className="space-y-4">
        <PageHeader
          eyebrow="Sourcing"
          title="Procurement & Imports"
          description="Manage purchase orders, goods receipts, import orders, and landed cost allocations."
        />

        <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-2 shadow-[var(--shadow-card)]">
          <Tabs
            options={tabOptions}
            value={activeTab}
            onChange={setActiveTab}
            ariaLabel="Procurement workflow sections"
            className="w-full"
          />
        </div>

        {activeTab === 'purchase_orders' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={purchaseOrders}
                columns={poColumns}
                getRowKey={(po) => po.id}
                emptyState="No purchase orders created yet."
                mobileCard={(po) => (
                  <div className="space-y-2">
                    <div className="flex items-start justify-between gap-2">
                      <div className="min-w-0">
                        <p className="font-mono text-[14px] font-semibold">{po.po_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] truncate">
                          {po.supplier_name || '—'} · <span className="capitalize">{po.procurement_type}</span>
                        </p>
                      </div>
                      <StatusTag tone={tone(po.status)} label={po.status.replace(/_/g, ' ')} />
                    </div>
                    <div className="flex items-center justify-between text-[12px]">
                      <span className="tabular-nums font-semibold">
                        {po.currency_code} {po.total_amount}
                      </span>
                      {po.status === 'pending_approval' && (
                        <button
                          type="button"
                          onClick={() => router.post(`/procurement/purchase-orders/${po.id}/approve`)}
                          className="font-semibold text-[var(--color-accent-text)]"
                        >
                          Approve PO
                        </button>
                      )}
                    </div>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                poForm.post('/procurement/purchase-orders');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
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
          <DataTable
            rows={requisitions}
            columns={reqColumns}
            getRowKey={(r) => r.id}
            emptyState="No purchase requisitions yet."
            mobileCard={(r) => (
              <div className="flex items-start justify-between gap-2">
                <div>
                  <p className="font-mono text-[14px] font-semibold">{r.requisition_number}</p>
                  <p className="text-[12px] text-[var(--color-text-muted)] capitalize">
                    {r.procurement_type} · Due {r.required_by_date || '—'}
                  </p>
                </div>
                <StatusTag tone={tone(r.status)} label={r.status} />
              </div>
            )}
          />
        ) : null}

        {activeTab === 'grn' ? (
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={grns}
                columns={grnColumns}
                getRowKey={(g) => g.id}
                emptyState="No goods receipts posted yet."
                mobileCard={(g) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="font-mono text-[14px] font-semibold">{g.grn_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] font-mono">
                          PO {g.po_number || '—'} · {g.receipt_date}
                        </p>
                      </div>
                      <StatusTag tone={tone(g.status)} label={g.status} />
                    </div>
                    {g.supplier_challan_ref ? (
                      <p className="text-[12px] text-[var(--color-text-muted)]">Challan: {g.supplier_challan_ref}</p>
                    ) : null}
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                grnForm.post('/procurement/grns');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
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
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={importOrders}
                columns={impColumns}
                getRowKey={(imp) => imp.id}
                emptyState="No import orders recorded yet."
                mobileCard={(imp) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="font-mono text-[14px] font-semibold">{imp.import_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] truncate">{imp.supplier_name || '—'}</p>
                      </div>
                      <StatusTag tone={tone(imp.status)} label={imp.status} />
                    </div>
                    <p className="text-[12px] text-[var(--color-text-muted)] font-mono">
                      BoE: {imp.bill_of_entry_number || 'Pending'}
                    </p>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                impForm.post('/procurement/import-orders');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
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
          <div className="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
            <div className="xl:col-span-2">
              <DataTable
                rows={worksheets}
                columns={lcColumns}
                getRowKey={(w) => w.id}
                emptyState="No landed cost worksheets calculated yet."
                mobileCard={(w) => (
                  <div className="space-y-1.5">
                    <div className="flex items-start justify-between gap-2">
                      <div>
                        <p className="font-mono text-[14px] font-semibold">{w.worksheet_number}</p>
                        <p className="text-[12px] text-[var(--color-text-muted)] capitalize">
                          {w.cost_basis} / {w.allocation_method}
                        </p>
                      </div>
                      <span className="tabular-nums text-[13px] font-semibold">
                        {w.base_currency} {w.total_landed_cost}
                      </span>
                    </div>
                    <p className="text-[11.5px] text-[var(--color-text-muted)] tabular-nums">
                      Product {w.total_product_cost} · Freight {w.total_freight_insurance} · Duties {w.total_duties_non_recoverable}
                    </p>
                  </div>
                )}
              />
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault();
                lcForm.post('/procurement/landed-cost');
              }}
              className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3"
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
      </div>
    </AppShell>
  );
}
