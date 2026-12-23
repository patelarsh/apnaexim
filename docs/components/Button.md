# Button

## Overview

The `Button` component provides the standard interactive button across ApnaExim with semantic variants, responsive touch targets, and disabled states.

Source: `resources/js/components/ui/Button.tsx`

## Props

Extends `ButtonHTMLAttributes<HTMLButtonElement>`.

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `variant` | `'primary' \| 'secondary' \| 'outline' \| 'ghost' \| 'danger'` | `'primary'` | Visual style variant |
| `size` | `'sm' \| 'md'` | `'md'` | Control height, padding, and font size |
| `type` | `'button' \| 'submit' \| 'reset'` | `'button'` | Native button type (defaults to `'button'` to avoid accidental form submits) |
| `className` | `string` | `undefined` | Additional Tailwind classes merged via `cn()` |

## Variants

- **`primary`**: Accent background (`--color-accent`) with `--color-accent-fg` text and subtle shadow.
- **`secondary`**: Surface background (`--color-surface`) with `--color-border-control` border.
- **`outline`**: Transparent background with `--color-border-control` border.
- **`ghost`**: Transparent background and border, muted text shifting to full contrast on hover.
- **`danger`**: Error background (`--color-error`) with white text for destructive actions.

## Sizes

- **`sm`**: `min-h-[36px] md:min-h-[32px] px-3 text-[13px]`
- **`md`**: `min-h-[44px] md:min-h-[38px] px-4 text-[14px]`

## Accessibility

- Uses native `<button>` semantics for full keyboard support (`Enter` / `Space`).
- `type="button"` default prevents unintended submissions inside `<form>`.
- Disabled buttons render at `opacity-50` with native `disabled` handling.
- Tactile press feedback (`active:translate-y-[0.5px]`).

## Example Usage

```tsx
import { Button } from '@/components/ui/Button';

<div className="flex items-center gap-2">
  <Button variant="primary" size="md">Save Invoice</Button>
  <Button variant="secondary" size="md">Cancel</Button>
  <Button variant="danger" size="sm">Delete</Button>
</div>
```

## Responsive Behavior

- Mobile heights meet touch-target guidelines (`44px` for `md`, `36px` for `sm`) and tighten on `md+` desktop viewports (`38px` / `32px`).
