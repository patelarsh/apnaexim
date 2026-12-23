# StatusTag

## Overview

The `StatusTag` component renders a compact, icon-paired status badge using semantic design tokens. It intentionally accepts a `label` string prop (not `children`) for consistent formatting.

Source: `resources/js/components/ui/StatusTag.tsx`

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `tone` | `'neutral' \| 'success' \| 'warning' \| 'error'` | `'neutral'` | Semantic color and icon mapping |
| `label` | `string` | — | Visible status text |
| `className` | `string` | `undefined` | Optional extra Tailwind classes |

## Tone Mapping

| Tone | Icon | CSS Variables |
|------|------|---------------|
| `neutral` | `MinusCircle` | `--color-border`, `--color-surface-subtle`, `--color-text-muted` |
| `success` | `CheckCircle2` | `--color-success`, `--color-success-bg` |
| `warning` | `Clock` | `--color-warning`, `--color-warning-bg` |
| `error` | `ShieldAlert` | `--color-error`, `--color-error-bg` |

## Accessibility

- Pairs color with both an icon and explicit text label so status is never conveyed by color alone.
- Decorative icon carries `aria-hidden="true"` so screen readers announce only the label.

## Example Usage

```tsx
import { StatusTag } from '@/components/ui/StatusTag';

<StatusTag tone="success" label="Approved" />
<StatusTag tone="warning" label="Pending review" />
<StatusTag tone="error" label="Blocked" />
```

## Responsive Behavior

- Inline-flex pill that wraps cleanly inside table cells and cards with `shrink-0` on the icon.
