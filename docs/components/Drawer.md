# Drawer

## Overview

The `Drawer` component renders a slide-over right-hand panel for detail views, edit forms, and secondary workflows without leaving the current page.

Source: `resources/js/components/ui/Drawer.tsx`

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `open` | `boolean` | — | Controls whether the drawer is rendered |
| `onClose` | `() => void` | — | Called when clicking the backdrop, close button, or pressing `Escape` |
| `title` | `string` | — | Heading text and `aria-label` for the dialog |
| `subtitle` | `string` | `undefined` | Optional secondary description below the title |
| `children` | `ReactNode` | — | Scrollable body content |
| `footer` | `ReactNode` | `undefined` | Optional sticky footer action bar |
| `maxWidthClass` | `string` | `'max-w-xl'` | Tailwind max-width class for the panel |

## Accessibility

- Uses `role="dialog"`, `aria-modal="true"`, and `aria-label={title}`.
- Backdrop uses `aria-hidden="true"` and closes the drawer on click.
- Close button includes `aria-label="Close panel"`.
- Listens for `Escape` keydown while `open` is `true` and cleans up the listener on unmount/close.

## Example Usage

```tsx
import { Drawer } from '@/components/ui/Drawer';

<Drawer
  open={open}
  onClose={() => setOpen(false)}
  title="Invoice Details"
  subtitle="INV-2026-0042"
  footer={<button type="button" onClick={() => setOpen(false)}>Close</button>}
>
  <p>Drawer body content</p>
</Drawer>
```

## Responsive Behavior

- Full width (`w-full`) on small screens, constrained by `maxWidthClass` (default `max-w-xl`) on larger viewports.
- Body region scrolls independently (`overflow-y-auto`) while header and footer remain pinned.
