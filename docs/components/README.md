# ApnaExim Component Library

Documentation and index for the shared UI primitives and public layout components under `resources/js/`. Every entry maps directly to live TypeScript source and is exported from `@/components/ui`.

## Components (15)

| Component | Source | Purpose |
|-----------|--------|---------|
| [Button](./Button.md) | `resources/js/components/ui/Button.tsx` | Primary, secondary, outline, ghost, and danger buttons |
| `DataTable` | `resources/js/components/ui/DataTable.tsx` | Sortable desktop grid + automatic mobile card view |
| [Drawer](./Drawer.md) | `resources/js/components/ui/Drawer.tsx` | Slide-over modal dialog panel with `Escape` handling |
| [Field](./Field.md) | `resources/js/components/ui/Field.tsx` | `Input`, `Select`, and accessible `Field` wrapper |
| [LanguageSwitcher](./LanguageSwitcher.md) | `resources/js/components/ui/LanguageSwitcher.tsx` | English / Hindi / Arabic RTL toggle backed by `@/lib/i18n` |
| [LogoMark](./LogoMark.md) | `resources/js/components/ui/LogoMark.tsx` | Theme-aware ApnaExim wordmark and icon assets |
| `MetricCard` | `resources/js/components/ui/MetricCard.tsx` | Clean KPI card with mono figure, tooltip, and status pill |
| `Modal` | `resources/js/components/ui/Modal.tsx` | Accessible centered dialog with `Escape` and sticky footer |
| `PageHeader` | `resources/js/components/ui/PageHeader.tsx` | Consistent module header with eyebrow, title, and actions |
| [PublicLayout](./PublicLayout.md) | `resources/js/layouts/PublicLayout.tsx` | Public site header, navigation, skip link, and footer |
| [States](./States.md) | `resources/js/components/ui/States.tsx` | `EmptyState`, `ErrorState`, and `SkeletonRow` |
| [StatusTag](./StatusTag.md) | `resources/js/components/ui/StatusTag.tsx` | Icon-paired semantic status badge (`label` prop) |
| `Tabs` | `resources/js/components/ui/Tabs.tsx` | Accessible `role="tablist"` with counts & mobile scroll |
| [ThemeToggle](./ThemeToggle.md) | `resources/js/components/ui/ThemeToggle.tsx` | Light / dark theme toggle persisted to `localStorage` |
| `Toast` | `resources/js/components/ui/Toast.tsx` | Zero-dependency `useToast()` + `ToastRegion` notifications |
