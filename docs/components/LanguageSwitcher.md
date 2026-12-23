# LanguageSwitcher

## Overview

The `LanguageSwitcher` component switches the active UI locale between English (`en`) and Hindi (`hi`) using `useLanguage()` from `@/lib/i18n`, persisting the choice in `localStorage` (`apnaexim-locale`) and synchronizing across all mounted components.

Source: `resources/js/components/ui/LanguageSwitcher.tsx`

## Props

This component takes no props and reads/updates locale state via `useLanguage()`.

## Accessibility

- Container uses `role="group"` with `aria-label="Language selection"`.
- Each button exposes `aria-pressed` indicating the active locale.
- Explicit `aria-label` announces the target language (`Switch language to English` / `Switch language to हिन्दी`).
- Focus ring uses `focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]`.

## Example Usage

```tsx
import { LanguageSwitcher } from '@/components/ui/LanguageSwitcher';

<LanguageSwitcher />
```

## Responsive Behavior

- Compact segmented control (`h-8 min-w-8` per button) that sits inline alongside hero CTAs or header actions without wrapping awkwardly.
