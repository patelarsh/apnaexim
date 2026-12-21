# ApnaExim Design System (DESIGN_SYSTEM.md)

**Brand:** ApnaExim  
**Tagline:** Global Trade. Simplified.  
**Owner:** Spaceon  
**Design Posture:** Restrained, high-density enterprise trade operations UI built for long daily sessions across tables, costing sheets, and export documents.

---

## 1. Visual Direction and Liveliness Dials

| Surface | ENERGY | RHYTHM | MOTION | Rationale |
|---|---|---|---|---|
| Authenticated App (`app.`, `admin.`, `portal`) | 1 (Calm) | 1 (Predictable operational grid) | 1 (Subtle state feedback only) | Exporters spend hours scanning HS codes, container loads, invoices, and due dates. Predictability and density prevent fatigue. |
| Public Marketing (`apnaexim.com`) | 2 (Balanced) | 2 (Structured variation across sections) | 1 (Hover/focus + crisp transitions) | Communicates seriousness and shows real product screens without theatrics, fake metrics, or template buzzwords. |

### Identity Decision Log (one-line reasons per design choice)
- **Palette (`#102B46` maritime navy + `#087F70` trade teal):** Grounds the platform in shipping/customs authority while reserving teal strictly for primary actions, active focus indicators, and key operational states.
- **Typography (`Inter`, self-hosted WOFF2 where practical, with `tabular-nums`):** Approved primary typeface. Chosen for dense multi-column financial tables, HS codes, and crisp small-size print PDFs; fallback stack `ui-sans-serif, system-ui, -apple-system, sans-serif`. Keep type compact and intentional to avoid generic template appearance.
- **Icons (`Lucide`, 16px compact outline, 1.75px stroke):** Approved standard icon library. Maintain uniform sizing and stroke widths across sidebars, toolbars, and action menus; never use sparkle/magic/robot glyphs as generic decoration.
- **Radius (`4px` inputs/badges, `6px` buttons/menus, `8px` panels/dialogs):** Keeps geometry crisp and structured rather than pill-shaped; pills allowed only for count dots and removable filter chips.
- **Elevation (borders over shadows):** Surfaces separate with `1px` borders instead of floating drop shadows; shadows reserved strictly for popovers, dropdown menus, dialogs, and drawers.
- **Cards:** Do not wrap every page section in a card. Use open surface backgrounds with ruled section headers and border-separated tables to maximize scannable width.
- **No decorative clutter:** Zero decorative emojis, zero background dot/blueprint grids, zero glowing blobs, zero glassmorphism stacks, zero fake metrics/testimonials.

---

## 2. Color Tokens and Verified WCAG 2.2 AA Contrast

Every contrast pairing below was **computed programmatically** against the WCAG 2.x relative luminance formula (`4.5:1` normal text, `3.0:1` large text 18px+ and non-text UI component boundaries).

### Light Theme Tokens (`:root`)

| Token | Hex | Role | Verified Pairing & Ratio | AA Status |
|---|---|---|---|---|
| `--color-primary` | `#102B46` | Maritime navy (sidebar chrome, primary headings/brand) | `#FFFFFF` on `#102B46` = **14.42:1** | PASS (norm) |
| `--color-accent` | `#087F70` | Trade teal (primary CTA, active link accent, focus ring) | `#FFFFFF` on `#087F70` = **4.91:1**; `#087F70` on `#F7F8FA` = **4.62:1** | PASS (norm) |
| `--color-accent-hover` | `#066B5E` | Hover/active state for primary CTA | `#FFFFFF` on `#066B5E` = **6.42:1** | PASS (norm) |
| `--color-bg` | `#F7F8FA` | App canvas background | `#17212E` on `#F7F8FA` = **15.28:1** | PASS (norm) |
| `--color-surface` | `#FFFFFF` | Tables, dialogs, forms, top bar | `#17212E` on `#FFFFFF` = **16.24:1** | PASS (norm) |
| `--color-text` | `#17212E` | Primary body text | on `#FFFFFF` = **16.24:1**; on `#F7F8FA` = **15.28:1** | PASS (norm) |
| `--color-text-muted` | `#64748B` | Secondary text **on `#FFFFFF` surfaces only** | `#64748B` on `#FFFFFF` = **4.76:1** (`#64748B` on `#F7F8FA` = **4.48:1**, fails!) | PASS on `#FFFFFF` only |
| `--color-text-muted-canvas` | `#475569` | Secondary text on `#F7F8FA` canvas & helper text | on `#F7F8FA` = **7.13:1**; on `#FFFFFF` = **7.58:1** | PASS (norm) |
| `--color-border` | `#E2E8F0` | Structural hairlines & table row dividers (decorative) | on `#FFFFFF` = **1.23:1** (not for control edges!) | Divider only |
| `--color-border-control` | `#64748B` | Interactive control borders (inputs, selects, checkboxes, outline buttons) | on `#FFFFFF` = **4.76:1**; on `#F7F8FA` = **4.48:1** | PASS (UI 3:1) |
| `--color-success` | `#15803D` | Approved, finalized, paid, cleared states (with icon/label) | `#15803D` on `#FFFFFF` = **5.02:1**; `#FFFFFF` on `#15803D` = **5.02:1** | PASS (norm) |
| `--color-warning` | `#B45309` | Pending review, expiring soon, discrepancy alerts | `#B45309` on `#FFFFFF` = **5.02:1**; `#FFFFFF` on `#B45309` = **5.02:1** | PASS (norm) |
| `--color-error` | `#B91C1C` | Rejected, overdue, validation error, destructive action | `#B91C1C` on `#FFFFFF` = **6.47:1**; `#FFFFFF` on `#B91C1C` = **6.47:1** | PASS (norm) |
| `--color-sidebar-text` | `#E2E8F0` | Nav links on `#102B46` sidebar | on `#102B46` = **11.70:1** | PASS (norm) |
| `--color-sidebar-muted` | `#CBD5E1` | Group labels on `#102B46` sidebar | on `#102B46` = **9.71:1** | PASS (norm) |

> **Approved WCAG 2.2 AA Contrast Adjustments (ADR-004):** `#64748B` fails 4.5:1 on `#F7F8FA` (4.48:1) and `#E2E8F0` fails 3:1 non-text contrast for form control borders (1.23:1). Approved solution: use `#475569` whenever muted text sits on `#F7F8FA`, and `#64748B` for interactive input/button borders.

### Dark Theme Tokens (`[data-theme="dark"]`)

| Token | Hex | Role | Verified Pairing & Ratio | AA Status |
|---|---|---|---|---|
| `--color-bg` | `#0B1220` | Dark app canvas | `#F1F5F9` on `#0B1220` = **17.09:1** | PASS (norm) |
| `--color-surface` | `#111B2E` | Dark panels, tables, dialogs | `#F1F5F9` on `#111B2E` = **15.71:1** | PASS (norm) |
| `--color-text` | `#F1F5F9` | Primary text | on `#111B2E` = **15.71:1** | PASS (norm) |
| `--color-text-muted` | `#CBD5E1` | Secondary labels | on `#111B2E` = **11.59:1** | PASS (norm) |
| `--color-text-muted-canvas` | `#94A3B8` | Tertiary metadata/timestamps | on `#111B2E` = **6.71:1**; on `#0B1220` = **7.30:1** | PASS (norm) |
| `--color-accent` | `#2DD4BF` | Primary interactive accent / focus ring | on `#0B1220` = **10.06:1**; on `#111B2E` = **9.25:1**; `#0B1220` text on `#2DD4BF` = **10.06:1** | PASS (norm) |
| `--color-border` | `#1E293B` | Decorative dividers / table rows | Structural divider | Divider only |
| `--color-border-control` | `#64748B` | Interactive input/button borders | on `#111B2E` = **3.62:1** | PASS (UI 3:1) |
| `--color-success` | `#4ADE80` | Success text/icon | on `#111B2E` = **9.88:1** | PASS (norm) |
| `--color-warning` | `#FBBF24` | Warning text/icon | on `#111B2E` = **10.31:1** | PASS (norm) |
| `--color-error` | `#F87171` | Error text/icon | on `#111B2E` = **6.22:1** | PASS (norm) |

Both themes ship together and must pass automated Playwright visual and contrast verification before release.

---

## 3. Typography Scale

Base body size inside the operational app is `14px` (`0.875rem`) for balanced enterprise density; marketing body is `16px` (`1rem`). All monetary amounts, weights, quantities, dates, invoice numbers, and HS codes use `font-variant-numeric: tabular-nums`.

| Token | Size / Line Height | Weight | Usage |
|---|---|---|---|
| `--text-page-title` | `20px` / `28px` | 600 | App page H1 (restrained, never oversized) |
| `--text-section` | `15px` / `22px` | 600 | Section headers and drawer titles |
| `--text-card-kpi` | `22px` / `28px` | 600 | Single operational figure (`tabular-nums`) |
| `--text-body` | `14px` / `20px` | 400 | App prose, form controls, table cells |
| `--text-label` | `13px` / `18px` | 500 | Form labels, table column headers |
| `--text-meta` | `12px` / `16px` | 400 | Secondary timestamps, helper text, status labels |
| `--text-mono` | `13px` / `18px` | 400 | HS/ITC-HS codes, container IDs, API keys (system mono stack) |
| Marketing H1 | `clamp(2rem, 3.5vw, 3rem)` / `1.12` | 600 | Public website hero headline only |

No wide-tracked uppercase labels except compact 11px sidebar group labels with restrained `0.04em` tracking.

---

## 4. Spacing, Density, Breakpoints, and Motion

- **Spacing scale:** 4px base (`4, 8, 12, 16, 20, 24, 32, 40, 48px`).
- **App shell dimensions:** Left sidebar `240px` expanded / `64px` collapsed (icon-only with tooltip + `aria-label` + preserved active marker); top bar `52px` fixed height; table rows `40px` compact / `48px` comfortable (user-toggleable).
- **Responsive reflow states (no horizontal page scroll):**
  - **Narrow phone (`< 640px`):** Single-column forms, sidebar opens as labeled mobile sheet ("Menu") with Escape close and focus return, KPI strips stack cleanly, data tables scroll inside contained wrapper with sticky primary identifier column or card-row view. Minimum `44 x 44px` tap targets on all interactive controls with spacing.
  - **Tablet (`640px - 1023px`):** Two-column detail grids, collapsible icon rail or overlay drawer, side-by-side filter toolbar wrapping cleanly.
  - **Small laptop (`1024px - 1279px`):** Collapsed `64px` sidebar default (user expandable), full data tables with horizontal scroll fallback only inside table container.
  - **Desktop (`>= 1280px`):** Expanded `240px` sidebar, split-pane document preview drawer (`420px - 560px`) beside records.
- **Motion:** Functional transitions only (`120ms - 180ms` ease-out for drawers, dropdowns, accordion height, toast entry). Zero endless pulses, zero parallax, zero bounce/floating effects. All non-essential motion gated by `@media (prefers-reduced-motion: no-preference)`.

---

## 5. Application Shell Architecture

### Left Sidebar (Grouped, Calm, Scannable)
Groups with quiet labels and active left-edge shape/fill marker that persists when collapsed:
1. **Home:** Dashboard, Approvals, Tasks & Calendar.
2. **Trade Operations:** CRM & Partners, Catalog, Costing, Sales & Export, Purchasing & Import, Shipments, Documents.
3. **Supply & Quality:** Inventory, Warehouses, Quality & COA.
4. **Finance & Compliance:** Finance & Ledger, Payments & LC, Compliance, Reports.
5. **Administration:** Master Data, Settings, Support.

Collapse control is a real `<button aria-expanded>` persisting preference per user.

### Top Bar (`52px`)
- Breadcrumbs (left).
- Global search trigger (`Ctrl+K` / `Cmd+K` command palette scoped to tenant + role permissions).
- Company / Branch switcher.
- Financial Year selector (`FY 2026-27`, derived from org config).
- Quick-create menu (`+` button: Quotation, Export Order, Purchase Order, Shipment, Costing, Partner, Document).
- Notification center drawer (unread count badge only when `> 0`, no fake counts).
- Theme toggle (Light / Dark) and User profile menu.

### Keyboard Shortcuts
`Ctrl/Cmd+K` Global search | `g d` Dashboard | `g o` Export Orders | `g s` Shipments | `g f` Documents | `c` Quick-create (when not in input) | `Esc` Close drawer/modal/menu | `?` Shortcut reference dialog.

---

## 6. Core UI Component Patterns

- **Data Tables (TanStack Table):** Server-side pagination, sorting, multi-facet filter bar, saved views per user/org, column visibility/reorder persistence, density toggle, sticky header, checkbox bulk actions bar (only showing permitted actions), contextual row action menu. Primary deciding column (Document No., Partner, Shipment No.) always sits first.
- **Document Preview Panel:** Slide-over panel showing PDF preview, issuance category label (`Exporter-Issued`, `Application Draft`, `Official Third-Party Record`), revision selector, approval timeline, audit metadata, and permitted download/share actions.
- **Forms (React Hook Form + Zod):** Visible `<label htmlFor>` on every control (never placeholder-only). Inline error text paired with error icon (never color-only). Unsaved-changes guard on multi-section trade forms. Mobile focused inputs scroll into view above on-screen keyboards.
- **Status Indicators:** Pair subtle tinted pill or square tag with text AND optional small icon (never color-only, never glowing, never pulsing).
- **Empty, Loading, and Error States (Mandatory on every data view):**
  - **Loading:** Content-shaped skeletons preserving row heights (avoid bare full-screen spinners).
  - **First-run Empty:** Explains what belongs here and provides the one primary creation/import action.
  - **Filtered Empty:** States no records match current filters with a "Clear filters" action.
  - **Permission Denied:** Names required permission role honestly without leaking record existence.
  - **Error:** Clear failure message, request ID reference for support, and working Retry button.

---

## 7. Print and PDF Template System

- Clean black/navy typography (`#17212E`, `#102B46`) with minimal ink usage so laser printing on A4/Letter remains crisp.
- Organization logo (constrained aspect box, max height `48px`), legal entity header, branch/IEC/GSTIN block (blank/omitted when unconfigured; never placeholder fake IDs).
- Repeating `<thead>` on multi-page invoices and packing lists, fixed footer showing document number, version, issuance category notice, and `Page X of Y`.
- QR verification block footer sized `18mm x 18mm` linking to `/verify/{token}`.
- Draft PDFs carry a restrained diagonal `DRAFT - NOT FINAL` text watermark in muted grey. Application drafts clearly display `"PREPARED AS APPLICATION DRAFT - NOT AN OFFICIAL ISSUED CERTIFICATE"`.

---

## 8. Accessibility & Semantic Base Rules (WCAG 2.2 AA)

- Base CSS sets `cursor: pointer` on enabled interactive elements (`button`, `a[href]`, `select`, `summary`, `label[for]`, checkboxes/radios) and `cursor: not-allowed` on disabled controls.
- Native HTML semantics: `<button>` for actions, `<a href>` for navigation, `<html lang="en">`, landmarks (`header`, `nav`, `main`, `footer`), one `<h1>` per page with sequential heading levels.
- Every icon-only button has an accessible name (`aria-label`); decorative icons use `aria-hidden="true"`.
- Visible `:focus-visible` ring (`2px solid var(--color-accent)` with `2px` offset) meeting 3:1 contrast in both light and dark modes. Never remove outline without replacement.
- Skip-to-main-content link rendered first in DOM order.
- Zoom tested at 200% with zero clipped text or hidden actions. No `user-scalable=no` or `maximum-scale=1` in viewport meta.
- Charts include an accessible text summary or toggleable data table alternative and distinguish series by pattern/label as well as color (3:1 contrast).
- Copy rules: zero em dashes, zero decorative emojis, zero buzzwords ("seamless", "revolutionary", "next-generation", "effortless"), specific action CTAs ("Create export order", "Download PDF", "Submit for approval") instead of generic ("Learn More", "Get Started").
