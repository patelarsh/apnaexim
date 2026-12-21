# Connected Export Workflow Architecture

## 1. End-to-End 11-Stage Lifecycle (`/commercial/workspace/{type}/{id}`)
`ConnectedWorkspaceController` stitches together existing tenant-isolated records without duplicating business engines:
1. Customer Inquiry (`inquiries`)
2. Export Costing (`costing_sheets`)
3. Quotation (`quotations`)
4. Proforma Invoice (`proforma_invoices`)
5. Confirmed Export Order (`export_orders`)
6. Procurement (`purchase_orders`)
7. Inventory Allocation (`stock_reservations`)
8. Shipping Documents (`document_records` / `/documents/shipment-pack`)
9. Export Shipment (`shipments`)
10. Customer Payment (`finance_payment_allocations`)
11. Export Realization (`export_realizations`)

Optional stages are supported — direct Commercial Invoices, Quotations, Proforma Invoices, and Packing Lists can still be created standalone via `/documents/create` (`DirectDocumentController`).

## 2. One Shipment, Multiple Documents (`/documents/shipment-pack`)
`ShipmentDocumentPackController` lets operators select an existing `Shipment` or `Export Order`, enter shared vessel/port/booking details once, select from 10 shipping/banking/customs templates, and batch-generate PDFs via `DocumentEngineService`.
