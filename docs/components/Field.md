# Field, Input & Select

## Overview

Form primitives providing consistent borders, focus rings, accessible labels, hints, and alert-role validation messages across ApnaExim.

Source: `resources/js/components/ui/Field.tsx`

## Components & Props

### `Input`
Extends `InputHTMLAttributes<HTMLInputElement>`.

### `Select`
Extends `SelectHTMLAttributes<HTMLSelectElement>`.

### `Field`

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `id` | `string` | — | Links `<label htmlFor={id}>` to the input control |
| `label` | `string` | — | Visible label text |
| `hint` | `string` | `undefined` | Helper text displayed when `error` is absent |
| `error` | `string` | `undefined` | Error message rendered with `role="alert"` and `AlertCircle` icon |
| `required` | `boolean` | `false` | Appends a decorative required asterisk (`aria-hidden="true"`) |
| `children` | `ReactNode` | — | Input/select control |

## Accessibility

- Explicit `<label htmlFor={id}>` association.
- Required asterisk is `aria-hidden="true"` so screen readers rely on the input's `required` / `aria-required` attribute instead of reading "star".
- Validation errors use `role="alert"` so updates are announced immediately.

## Example Usage

```tsx
import { Field, Input } from '@/components/ui/Field';

<Field id="buyer-email" label="Buyer Email" hint="Used for invoice delivery" required error={errors.email}>
  <Input id="buyer-email" type="email" required />
</Field>
```

## Responsive Behavior

- Both `Input` and `Select` use `min-h-[42px]` on mobile and `md:min-h-[36px]` on desktop, filling `w-full`.
