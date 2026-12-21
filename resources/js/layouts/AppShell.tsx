import { Link, router, usePage } from '@inertiajs/react';
import {
  Bell,
  Box,
  Building2,
  Calculator,
  CreditCard,
  Database,
  FileSpreadsheet,
  FileText,
  GitBranch,
  History,
  KeyRound,
  LayoutDashboard,
  LogOut,
  Menu,
  Package,
  PanelLeftClose,
  PanelLeftOpen,
  Search,
  ShieldCheck,
  UserCheck,
  Users,
  X,
} from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import { ThemeToggle } from '@/components/ui/ThemeToggle';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

interface NavItem {
  label: string;
  href: string;
  icon: typeof LayoutDashboard;
}

interface NavGroup {
  label: string;
  items: NavItem[];
}

// Phase 1 navigation lists only real, routed destinations (no ghost links).
const NAV_GROUPS: NavGroup[] = [
  {
    label: 'Workspace',
    items: [
      { label: 'Dashboard', href: '/dashboard', icon: LayoutDashboard },
      { label: 'Partners (CRM)', href: '/partners', icon: Users },
      { label: 'Products', href: '/products', icon: Package },
      { label: 'Export Costing', href: '/costing', icon: Calculator },
      { label: 'Commercial Sales', href: '/commercial', icon: FileSpreadsheet },
      { label: 'Document Vault', href: '/documents', icon: FileText },
      { label: 'Container Calc', href: '/calculators/container', icon: Box },
      { label: 'Master Data', href: '/masters', icon: Database },
      { label: 'Onboarding', href: '/onboarding', icon: Building2 },
    ],
  },
  {
    label: 'Administration',
    items: [
      { label: 'Organization', href: '/settings/organization', icon: Building2 },
      { label: 'Branches', href: '/settings/branches', icon: GitBranch },
      { label: 'Users', href: '/settings/users', icon: Users },
      { label: 'Roles & Permissions', href: '/settings/roles', icon: ShieldCheck },
      { label: 'Subscription & Billing', href: '/settings/billing', icon: CreditCard },
      { label: 'Security & MFA', href: '/settings/security', icon: KeyRound },
      { label: 'Support Access', href: '/settings/support-access', icon: UserCheck },
      { label: 'Audit Logs', href: '/settings/audit-logs', icon: History },
    ],
  },
];

interface AppShellProps {
  title: string;
  breadcrumbs?: { label: string; href?: string }[];
  children: ReactNode;
}

export function AppShell({ title, breadcrumbs = [], children }: AppShellProps) {
  const { url, props } = usePage<SharedProps>();
  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const menuButtonRef = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setSearchOpen((prev) => !prev);
      } else if (e.key === 'Escape') {
        if (searchOpen) setSearchOpen(false);
        if (mobileOpen) {
          setMobileOpen(false);
          menuButtonRef.current?.focus();
        }
      }
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [searchOpen, mobileOpen]);

  const allItems = NAV_GROUPS.flatMap((g) => g.items);
  const filteredItems = searchQuery.trim()
    ? allItems.filter((item) => item.label.toLowerCase().includes(searchQuery.trim().toLowerCase()))
    : allItems;

  const isActive = (href: string) => url === href || url.startsWith(`${href}/`);

  const handleLogout = () => {
    router.post('/logout');
  };

  return (
    <div className="min-h-dvh bg-[var(--color-bg)] text-[var(--color-text)] flex">
      <a href="#main-content" className="skip-link">
        Skip to main content
      </a>

      {/* Desktop Left Sidebar */}
      <aside
        aria-label="Primary navigation"
        className={cn(
          'hidden lg:flex flex-col shrink-0 bg-[var(--color-sidebar-bg)] text-[var(--color-sidebar-text)] border-r border-black/10 transition-[width] duration-150',
          collapsed ? 'w-16' : 'w-60',
        )}
      >
        <div className="h-[52px] px-4 flex items-center justify-between border-b border-white/10">
          {!collapsed ? (
            <Link href="/dashboard" className="font-semibold tracking-tight text-[15px] text-white">
              ApnaExim
            </Link>
          ) : (
            <Link
              href="/dashboard"
              aria-label="ApnaExim Dashboard"
              className="mx-auto font-semibold text-[14px] text-white"
            >
              AE
            </Link>
          )}
        </div>

        <nav className="flex-1 overflow-y-auto py-3 space-y-5">
          {NAV_GROUPS.map((group) => (
            <div key={group.label} className="space-y-1">
              {!collapsed ? (
                <div className="px-4 pb-1 text-[11px] font-medium uppercase tracking-[0.04em] text-[var(--color-sidebar-muted)]">
                  {group.label}
                </div>
              ) : null}
              {group.items.map((item) => {
                const Icon = item.icon;
                const active = isActive(item.href);
                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    title={collapsed ? item.label : undefined}
                    aria-label={collapsed ? item.label : undefined}
                    aria-current={active ? 'page' : undefined}
                    className={cn(
                      'relative flex items-center gap-2.5 mx-2 px-2.5 min-h-[36px] rounded-[6px] text-[13px] transition-colors',
                      active
                        ? 'bg-[var(--color-sidebar-active)] text-white font-medium'
                        : 'text-[var(--color-sidebar-text)] hover:bg-white/10',
                    )}
                  >
                    {active ? (
                      <span
                        aria-hidden="true"
                        className="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-[#2DD4BF]"
                      />
                    ) : null}
                    <Icon className="h-4 w-4 shrink-0" strokeWidth={1.75} aria-hidden="true" />
                    {!collapsed ? <span className="truncate">{item.label}</span> : null}
                  </Link>
                );
              })}
            </div>
          ))}
        </nav>

        <div className="p-2 border-t border-white/10">
          <button
            type="button"
            onClick={() => setCollapsed((c) => !c)}
            aria-expanded={!collapsed}
            aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
            className="w-full flex items-center justify-center gap-2 min-h-[36px] rounded-[6px] text-[12px] text-[var(--color-sidebar-muted)] hover:bg-white/10 hover:text-white"
          >
            {collapsed ? (
              <PanelLeftOpen className="h-4 w-4" aria-hidden="true" />
            ) : (
              <>
                <PanelLeftClose className="h-4 w-4" aria-hidden="true" />
                <span>Collapse sidebar</span>
              </>
            )}
          </button>
        </div>
      </aside>

      {/* Mobile Drawer Sheet */}
      {mobileOpen ? (
        <div className="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Navigation menu">
          <div
            className="absolute inset-0 bg-black/40"
            onClick={() => {
              setMobileOpen(false);
              menuButtonRef.current?.focus();
            }}
          />
          <aside className="relative z-10 flex h-full w-72 max-w-[85vw] flex-col bg-[var(--color-sidebar-bg)] text-[var(--color-sidebar-text)]">
            <div className="h-[52px] px-4 flex items-center justify-between border-b border-white/10">
              <span className="font-semibold text-[15px] text-white">ApnaExim</span>
              <button
                type="button"
                aria-label="Close navigation menu"
                onClick={() => {
                  setMobileOpen(false);
                  menuButtonRef.current?.focus();
                }}
                className="inline-flex h-11 w-11 items-center justify-center rounded-[6px] text-white hover:bg-white/10"
              >
                <X className="h-5 w-5" aria-hidden="true" />
              </button>
            </div>
            <nav className="flex-1 overflow-y-auto py-3 space-y-5">
              {NAV_GROUPS.map((group) => (
                <div key={group.label} className="space-y-1">
                  <div className="px-4 pb-1 text-[11px] font-medium uppercase tracking-[0.04em] text-[var(--color-sidebar-muted)]">
                    {group.label}
                  </div>
                  {group.items.map((item) => {
                    const Icon = item.icon;
                    const active = isActive(item.href);
                    return (
                      <Link
                        key={item.href}
                        href={item.href}
                        onClick={() => setMobileOpen(false)}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                          'flex items-center gap-3 mx-2 px-3 min-h-[44px] rounded-[6px] text-[14px]',
                          active
                            ? 'bg-[var(--color-sidebar-active)] text-white font-medium'
                            : 'text-[var(--color-sidebar-text)] hover:bg-white/10',
                        )}
                      >
                        <Icon className="h-4 w-4 shrink-0" strokeWidth={1.75} aria-hidden="true" />
                        <span>{item.label}</span>
                      </Link>
                    );
                  })}
                </div>
              ))}
            </nav>
          </aside>
        </div>
      ) : null}

      {/* Main Column */}
      <div className="flex-1 flex flex-col min-w-0">
        <header className="sticky top-0 z-30 h-[52px] shrink-0 bg-[var(--color-surface)] border-b border-[var(--color-border)] px-3 md:px-5 flex items-center justify-between gap-2">
          <div className="flex items-center gap-2 min-w-0">
            <button
              ref={menuButtonRef}
              type="button"
              onClick={() => setMobileOpen(true)}
              aria-expanded={mobileOpen}
              className="lg:hidden inline-flex items-center gap-1.5 min-h-[44px] px-2.5 rounded-[6px] border border-[var(--color-border)] text-[13px] font-medium text-[var(--color-text)]"
            >
              <Menu className="h-4 w-4" aria-hidden="true" />
              <span>Menu</span>
            </button>

            <nav aria-label="Breadcrumb" className="hidden sm:flex items-center gap-1.5 text-[13px] min-w-0 truncate">
              {props.user_tenants && props.user_tenants.length > 1 ? (
                <select
                  aria-label="Active organization"
                  value={props.tenant?.id ?? ''}
                  onChange={(e) => {
                    if (e.target.value) {
                      router.post('/workspace/switch-tenant', { tenant_id: e.target.value });
                    }
                  }}
                  className="max-w-[180px] rounded-[4px] border border-[var(--color-border-control)] bg-[var(--color-surface)] px-2 py-1 text-[12px] font-medium text-[var(--color-text)]"
                >
                  {props.user_tenants.map((t) => (
                    <option key={t.tenant_id} value={t.tenant_id}>
                      {t.trade_name || t.legal_name || t.slug}
                    </option>
                  ))}
                </select>
              ) : (
                <span className="text-[var(--color-text-muted)] truncate">
                  {props.tenant?.name ?? 'Workspace'}
                </span>
              )}
              {breadcrumbs.map((crumb) => (
                <span key={crumb.label} className="flex items-center gap-1.5 truncate">
                  <span className="text-[var(--color-text-muted)]" aria-hidden="true">
                    /
                  </span>
                  {crumb.href ? (
                    <Link href={crumb.href} className="text-[var(--color-text-muted)] hover:text-[var(--color-text)]">
                      {crumb.label}
                    </Link>
                  ) : (
                    <span className="text-[var(--color-text)] font-medium truncate">{crumb.label}</span>
                  )}
                </span>
              ))}
            </nav>
          </div>

          <div className="flex items-center gap-2 shrink-0">
            <button
              type="button"
              onClick={() => setSearchOpen(true)}
              className="inline-flex items-center gap-2 min-h-[44px] md:min-h-[34px] px-2.5 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px] text-[var(--color-text-muted-canvas)] hover:text-[var(--color-text)]"
            >
              <Search className="h-3.5 w-3.5" aria-hidden="true" />
              <span className="hidden md:inline">Search</span>
              <span className="sr-only md:hidden">Search workspace</span>
              <kbd className="hidden lg:inline rounded border border-[var(--color-border)] bg-[var(--color-surface)] px-1.5 py-0.5 text-[11px] text-[var(--color-text-muted)]">
                Ctrl+K
              </kbd>
            </button>

            <div className="hidden sm:flex items-center gap-1.5 px-2.5 min-h-[34px] rounded-[6px] border border-[var(--color-border)] text-[12px] text-[var(--color-text-muted)]">
              <Bell className="h-3.5 w-3.5" aria-hidden="true" />
              <span className="tabular-nums">{props.notifications.unread_count}</span>
            </div>

            <ThemeToggle />

            <button
              type="button"
              onClick={handleLogout}
              title="Sign out"
              aria-label="Sign out"
              className="inline-flex h-11 w-11 md:h-9 md:w-9 items-center justify-center rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
            >
              <LogOut className="h-4 w-4" aria-hidden="true" />
            </button>
          </div>
        </header>

        {props.tenant?.is_read_only ? (
          <div
            role="status"
            className="border-b border-[var(--color-warning)] bg-[var(--color-surface)] px-4 py-2 text-[13px] text-[var(--color-warning)]"
          >
            Your workspace is currently in read-only mode. Renew your subscription under{' '}
            <Link href="/settings/billing" className="underline font-medium">
              Subscription &amp; Billing
            </Link>{' '}
            to resume edits.
          </div>
        ) : null}

        {props.flash?.success ? (
          <div
            role="status"
            className="border-b border-[var(--color-success)] bg-[var(--color-surface)] px-4 py-2 text-[13px] text-[var(--color-success)]"
          >
            {props.flash.success}
          </div>
        ) : null}

        {props.flash?.error ? (
          <div
            role="alert"
            className="border-b border-[var(--color-error)] bg-[var(--color-surface)] px-4 py-2 text-[13px] text-[var(--color-error)]"
          >
            {props.flash.error}
          </div>
        ) : null}

        <main id="main-content" className="flex-1 p-4 md:p-6 max-w-[1440px] w-full mx-auto space-y-5">
          <div className="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[var(--color-border)]">
            <h1 className="text-[20px] leading-[28px] font-semibold tracking-tight text-[var(--color-text)]">
              {title}
            </h1>
            {props.auth.user ? (
              <span className="text-[12px] text-[var(--color-text-muted-canvas)]">
                Signed in as {props.auth.user.name}
              </span>
            ) : null}
          </div>
          {children}
        </main>
      </div>

      {/* Command Search Dialog */}
      {searchOpen ? (
        <div
          className="fixed inset-0 z-50 flex items-start justify-center pt-[12vh] px-4 bg-black/40"
          role="dialog"
          aria-modal="true"
          aria-label="Global search"
          onClick={() => setSearchOpen(false)}
        >
          <div
            className="w-full max-w-lg rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-lg overflow-hidden"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center gap-2 px-3 border-b border-[var(--color-border)]">
              <Search className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
              <input
                type="search"
                autoFocus
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Jump to a workspace page..."
                className="h-12 w-full bg-transparent text-[14px] text-[var(--color-text)] placeholder:text-[var(--color-text-muted)] focus:outline-none"
              />
              <button
                type="button"
                aria-label="Close search"
                onClick={() => setSearchOpen(false)}
                className="text-[12px] text-[var(--color-text-muted)] px-2 py-1 rounded border border-[var(--color-border)]"
              >
                Esc
              </button>
            </div>
            <ul className="max-h-72 overflow-y-auto py-1">
              {filteredItems.map((item) => {
                const Icon = item.icon;
                return (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      onClick={() => {
                        setSearchOpen(false);
                        setSearchQuery('');
                      }}
                      className="flex items-center gap-2.5 px-4 py-2.5 text-[13px] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
                    >
                      <Icon className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
                      <span>{item.label}</span>
                    </Link>
                  </li>
                );
              })}
              {filteredItems.length === 0 ? (
                <li className="px-4 py-6 text-center text-[13px] text-[var(--color-text-muted)]">
                  No matching pages found.
                </li>
              ) : null}
            </ul>
          </div>
        </div>
      ) : null}
    </div>
  );
}
