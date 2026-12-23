# PublicLayout

## Overview

The `PublicLayout` component wraps all public marketing and legal pages with a sticky top navigation bar, skip link, mobile menu drawer, theme toggle, main content landmark, and 4-column footer.

Source: `resources/js/layouts/PublicLayout.tsx`

## Props

| Prop | Type | Default | Description |
|------|------|---------|-------------|
| `children` | `ReactNode` | — | Page content rendered inside `<main id="main-content">` |

## Navigation Links

- Features (`/features`)
- Solutions (`/solutions`)
- Pricing (`/pricing`)
- Resources (`/resources`)
- About (`/about`)
- Contact (`/contact`)

Active route detection uses exact matching or nested subpath matching (`url === item.href || (url.startsWith(\`${item.href}/\`) && url !== item.href)`), setting `aria-current="page"` on the active link.

## Accessibility

- Includes a keyboard-focusable skip link targeting `#main-content`.
- Separates desktop (`aria-label="Primary"`) and mobile (`aria-label="Mobile"`) `<nav>` landmarks.
- Mobile menu button includes `aria-label="Toggle navigation menu"`.
- Switches CTA automatically when authenticated (`Open Workspace` vs `Sign in` + `Start free trial`).

## Example Usage

```tsx
import { PublicLayout } from '@/layouts/PublicLayout';

export default function FeaturesPage() {
  return (
    <PublicLayout>
      <h1>Features</h1>
    </PublicLayout>
  );
}
```

## Responsive Behavior

- **Mobile (`< md`)**: Shows logo, theme toggle, primary CTA, and hamburger button toggling the stacked nav panel.
- **Desktop (`>= md`)**: Displays inline horizontal navigation and both `Sign in` and `Start free trial` buttons.
- **Footer**: 1 column on mobile, 4 columns on `md+`.
