# LogoMark

## Overview

The `LogoMark` component renders the theme-aware ApnaExim brand mark using raster PNG assets. It automatically observes `document.documentElement.dataset.theme` via a `MutationObserver` and swaps between light and dark artwork.

Source: `resources/js/components/ui/LogoMark.tsx`

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `variant` | `'full' \| 'icon'` | `'full'` | `'full'` renders the horizontal wordmark; `'icon'` renders the compact AE mark |
| `tone` | `'default' \| 'on-dark'` | `'default'` | `'on-dark'` forces light artwork for dark/navy surfaces; `'default'` follows `data-theme` |
| `className` | `string` | `''` | Additional CSS classes (e.g. `h-8 w-auto`) |
| `alt` | `string` | `'ApnaExim'` | Image alt text |

## Asset Mapping

| `variant` | Light Surface Asset | Dark Surface Asset |
|-----------|---------------------|--------------------|
| `'full'` | `/brand/apnaexim-wordmark.png` | `/brand/apnaexim-wordmark-light.png` |
| `'icon'` | `/brand/apnaexim-icon.png` | `/brand/apnaexim-icon-light.png` |

## Accessibility

- Renders an `<img>` element with meaningful `alt` text (defaults to `'ApnaExim'`).
- Sets `draggable={false}`, `loading="eager"`, and `decoding="async"`.
- Pair with a wrapping `<Link href="/">` in navigation headers for home navigation.

## Example Usage

```tsx
import { LogoMark } from '@/components/ui/LogoMark';

// Adaptive header wordmark
<LogoMark variant="full" className="h-8 w-auto" />

// Compact icon forced light on dark sidebar
<LogoMark variant="icon" tone="on-dark" className="h-7 w-7" />
```

## Responsive Behavior

- Scales proportionally via caller-supplied utility classes (`h-8 w-auto`, `h-7 w-7`, etc.).
