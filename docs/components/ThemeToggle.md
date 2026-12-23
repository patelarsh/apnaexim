# ThemeToggle

## Overview

The `ThemeToggle` component switches between the platform's **light** and **dark** CSS token themes by updating `document.documentElement.dataset.theme` and persisting the choice in `localStorage` (`apnaexim-theme`).

## Props

This component takes no props and manages its own theme state synchronized with `document.documentElement.dataset.theme`.

## Accessibility

- Uses `aria-label` dynamically announcing the action (`Switch to dark theme` / `Switch to light theme`).
- Decorative Lucide icons (`Sun`, `Moon`) carry `aria-hidden="true"`.
- Keyboard focus ring uses `focus-visible:outline-2 focus-visible:outline-[var(--color-accent)]`.
- Meets mobile touch target guidelines (`h-11 w-11` on mobile, `md:h-9 md:w-9` on desktop).

## Example Usage

```tsx
import { ThemeToggle } from '@/components/ui/ThemeToggle';

export function HeaderActions() {
  return <ThemeToggle />;
}
```

## Responsive Behavior

- **Mobile**: 44×44px button (`h-11 w-11`) for comfortable touch targets.
- **Desktop**: 36×36px button (`md:h-9 md:w-9`) aligned with header controls.

## Storage Behavior

- Writes to `localStorage.getItem('apnaexim-theme')` inside a `try/catch` block so restricted browser contexts fall back cleanly to in-memory state.
