# ApnaExim Component Library

Documentation for the shared UI primitives and public layout components under `resources/js/`. Every document is grounded in the current TypeScript source.

## Components

| Component | Source | Purpose |
|-----------|--------|---------|
| [Button](./Button.md) | `resources/js/components/ui/Button.tsx` | Primary, secondary, outline, ghost, and danger buttons |
| [Drawer](./Drawer.md) | `resources/js/components/ui/Drawer.tsx` | Slide-over modal dialog panel with `Escape` handling |
| [Field](./Field.md) | `resources/js/components/ui/Field.tsx` | `Input`, `Select`, and accessible `Field` wrapper |
| [LanguageSwitcher](./LanguageSwitcher.md) | `resources/js/components/ui/LanguageSwitcher.tsx` | English / Hindi locale toggle backed by `@/lib/i18n` |
| [LogoMark](./LogoMark.md) | `resources/js/components/ui/LogoMark.tsx` | Theme-aware ApnaExim wordmark and icon assets |
| [PublicLayout](./PublicLayout.md) | `resources/js/layouts/PublicLayout.tsx` | Public site header, navigation, skip link, and footer |
| [States](./States.md) | `resources/js/components/ui/States.tsx` | `EmptyState`, `ErrorState`, and `SkeletonRow` |
| [StatusTag](./StatusTag.md) | `resources/js/components/ui/StatusTag.tsx` | Icon-paired semantic status badge (`label` prop) |
| [ThemeToggle](./ThemeToggle.md) | `resources/js/components/ui/ThemeToggle.tsx` | Light / dark theme toggle persisted to `localStorage` |
