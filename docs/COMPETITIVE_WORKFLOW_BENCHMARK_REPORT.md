# Competitive Workflow Benchmark Report (Phase 6.2)

| Workflow | Before Phase 6.2 | After Phase 6.2 (Measured) |
| :--- | :--- | :--- |
| **Direct Commercial Invoice** | Required multi-step Inquiry → Costing → Quote → PI → Order chain | Single-screen `/documents/create` (`Alt+I`), **2,227–3,933 ms** end-to-end |
| **Primary Navigation Discovery** | 29 flat sidebar links | **9 primary links** + `Ctrl+K` synonym search + `?` keyboard shortcuts |
| **One Shipment, Multiple Docs** | Individual document generation per record | `/documents/shipment-pack` (`Alt+M`), 10-template batch generation |
| **Dashboard Cold Load** | `9,553 ms` (10 uncached queries) | `3,429–6,308 ms` (15s cached stats + composite tenant indexes) |
| **Commercial Index Cold Load** | `13,779 ms` | `4,620–4,810 ms` (**-65%**) |
| **200-Item Multi-Page PDF** | Unverified on new layout | **2,242 ms** (`627,899 bytes`, repeating `<thead>`, `Page X of Y`) |
