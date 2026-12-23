# States (`EmptyState`, `ErrorState`, `SkeletonRow`)

## Overview

Shared feedback components for empty datasets, recoverable errors, and loading placeholders.

Source: `resources/js/components/ui/States.tsx`

## Components & Props

### `EmptyState`
| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | `string` | — | Heading text |
| `description` | `string` | — | Guidance explaining what to do next |
| `action` | `ReactNode` | `undefined` | Optional CTA button or link |

### `ErrorState`
| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `title` | `string` | — | Error heading |
| `description` | `string` | — | User-friendly error message |
| `requestId` | `string` | `undefined` | Optional correlation reference displayed in tabular numerals |
| `action` | `ReactNode` | `undefined` | Optional retry or support action |

### `SkeletonRow`
Takes no props. Renders a pulsing placeholder row.

## Accessibility

- `ErrorState` uses `role="alert"` so failures are announced immediately.
- Decorative icons (`Inbox`, `AlertTriangle`) carry `aria-hidden="true"`.
- `SkeletonRow` carries `aria-hidden="true"` so loading shimmers do not clutter screen readers.

## Example Usage

```tsx
import { EmptyState, ErrorState, SkeletonRow } from '@/components/ui/States';

<EmptyState title="No shipments yet" description="Create your first shipment to generate trade documents." />
<ErrorState title="Could not load invoices" description="Please try again." requestId="req_01J..." />
<SkeletonRow />
```
