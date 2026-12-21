import { Link, router, usePage } from '@inertiajs/react';
import {
  BarChart3,
  Bell,
  Box,
  Building2,
  Calculator,
  CreditCard,
  Database,
  FileSpreadsheet,
  FileText,
  FlaskConical,
  GitBranch,
  History,
  KeyRound,
  Landmark,
  LayoutDashboard,
  LogOut,
  Menu,
  Package,
  PanelLeftClose,
  PanelLeftOpen,
  Search,
  ShieldCheck,
  Ship,
  ShoppingCart,
  UserCheck,
  Users,
  Warehouse,
  X,
} from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import { LogoMark } from '@/components/ui/LogoMark';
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
      { label: 'Procurement & Imports', href: '/procurement', icon: ShoppingCart },
      { label: 'Inventory & Batches', href: '/inventory', icon: Warehouse },
      { label: 'Quality & Processing', href: '/quality', icon: FlaskConical },
      { label: 'Shipments & Docs', href: '/shipments', icon: Ship },
      { label: 'Operational Finance', href: '/finance', icon: Landmark },
      { label: 'Banking, FX & LC', href: '/finance/banking', icon: CreditCard },
      { label: 'Profitability & e-BRC', href: '/finance/profitability', icon: Calculator },
      { label: 'EXIM Compliance', href: '/compliance', icon: ShieldCheck },
      { label: 'Reporting Center', href: '/reports/center', icon: BarChart3 },
      { label: 'Operations & Reports', href: '/operations/reports', icon: BarChart3 },
      { label: 'Document Vault', href: '/documents', icon: FileText },
      { label: 'Container Calc', href: '/calculators/container', icon: Box },
      { label: 'Master Data', href: '/masters', icon: Database },
      { label: 'Onboarding', href: '/onboarding', icon: Building2 },
    ],
  },
  {
    label: 'Portals & Integrations',
    items: [
      { label: 'Partner Portals', href: '/portals', icon: Users },
      { label: 'Communications', href: '/communications', icon: FileText },
      { label: 'Integrations & API', href: '/integrations', icon: Database },
      { label: 'Automation & Tasks', href: '/automation', icon: FileText },
      { label: 'AI & OCR (Optional)', href: '/ai', icon: ShieldCheck },
      { label: 'Support Tickets', href: '/support', icon: UserCheck },
      { label: 'Help Center', href: '/help', icon: FileText },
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
            <Link href="/dashboard" className="flex items-center min-w-0" aria-label="ApnaExim dashboard">
              <LogoMark
                variant="full"
                tone="on-dark"
                className="h-8 w-auto max-w-[160px] object-contain"
              />
            </Link>
          ) : (
            <Link
              href="/dashboard"
              aria-label="ApnaExim dashboard"
              className="mx-auto flex items-center justify-center"
            >
              <LogoMark variant="icon" tone="on-dark" className="h-9 w-9 object-contain" alt="ApnaExim" />
            </Link>
          )}
        </div>

        <nav className="flex-1 overflow-y-auto py-3 space-y-5">
          {NAV_GROUPS.map((group) => (
            <div key={group.label} className="space-y-1">
              {!collapsed ? (
                <div className="px-4 pb-1 text-[11px] font-medium tracking-wide uppercase text-[var(--color-sidebar-muted)]">
                  {group.label}
                </div>
              ) : null}
              <ul className="space-y-0.5 px-2">
                {group.items.map((item) => {
                  const active = isActive(item.href);
                  const Icon = item.icon;
                  return (
                    <li key={item.href}>
                      <Link
                        href={item.href}
                        aria-current={active ? 'page' : undefined}
                        title={collapsed ? item.label : undefined}
                        className={cn(
                          'flex items-center gap-2.5 rounded-[6px] px-2.5 h-9 text-[13px] transition-colors',
                          active
                            ? 'bg-[var(--color-sidebar-active)] text-white'
                            : 'text-[var(--color-sidebar-text)] hover:bg-white/5 hover:text-white',
                          collapsed && 'justify-center px-0',
                        )}
                      >
                        <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                        {!collapsed ? <span className="truncate">{item.label}</span> : null}
                      </Link>
                    </li>
                  );
                })}
              </ul>
            </div>
          ))}
        </nav>

        <div className="p-2 border-t border-white/10">
          <button
            type="button"
            onClick={() => setCollapsed((p) => !p)}
            aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
            className="w-full h-9 flex items-center justify-center gap-2 rounded-[6px] text-[var(--color-sidebar-muted)] hover:bg-white/5 hover:text-white"
          >
            {collapsed ? (
              <PanelLeftOpen className="h-4 w-4" aria-hidden="true" />
            ) : (
              <>
                <PanelLeftClose className="h-4 w-4" aria-hidden="true" />
                <span className="text-[12px]">Collapse</span>
              </>
            )}
          </button>
        </div>
      </aside>

      {/* Mobile Sidebar */}
      {mobileOpen ? (
        <div className="lg:hidden fixed inset-0 z-50 flex">
          <div
            className="fixed inset-0 bg-black/40"
            aria-hidden="true"
            onClick={() => {
              setMobileOpen(false);
              menuButtonRef.current?.focus();
            }}
          />
          <aside
            aria-label="Primary navigation"
            className="relative z-10 flex w-72 max-w-[85vw] flex-col bg-[var(--color-sidebar-bg)] text-[var(--color-sidebar-text)]"
          >
            <div className="h-[52px] px-4 flex items-center justify-between border-b border-white/10">
              <Link href="/dashboard" className="flex items-center min-w-0" onClick={() => setMobileOpen(false)}>
                <LogoMark variant="full" tone="on-dark" className="h-8 w-auto max-w-[160px] object-contain" />
              </Link>
              <button
                type="button"
                aria-label="Close menu"
                onClick={() => {
                  setMobileOpen(false);
                  menuButtonRef.current?.focus();
                }}
                className="inline-flex h-11 w-11 items-center justify-center rounded-[6px] text-white/80 hover:bg-white/5"
              >
                <X className="h-5 w-5" aria-hidden="true" />
              </button>
            </div>
            <nav className="flex-1 overflow-y-auto py-3 space-y-5">
              {NAV_GROUPS.map((group) => (
                <div key={group.label} className="space-y-1">
                  <div className="px-4 pb-1 text-[11px] font-medium tracking-wide uppercase text-[var(--color-sidebar-muted)]">
                    {group.label}
                  </div>
                  <ul className="space-y-0.5 px-2">
                    {group.items.map((item) => {
                      const active = isActive(item.href);
                      const Icon = item.icon;
                      return (
                        <li key={item.href}>
                          <Link
                            href={item.href}
                            aria-current={active ? 'page' : undefined}
                            onClick={() => setMobileOpen(false)}
                            className={cn(
                              'flex items-center gap-2.5 rounded-[6px] px-2.5 h-10 text-[13px]',
                              active
                                ? 'bg-[var(--color-sidebar-active)] text-white'
                                : 'text-[var(--color-sidebar-text)] hover:bg-white/5 hover:text-white',
                            )}
                          >
                            <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>{item.label}</span>
                          </Link>
                        </li>
                      );
                    })}
                  </ul>
                </div>
              ))}
            </nav>
          </aside>
        </div>
      ) : null}

      {/* Main column */}
      <div className="flex-1 min-w-0 flex flex-col">
        <header className="sticky top-0 z-20 h-[52px] bg-[var(--color-surface)] border-b border-[var(--color-border)] flex items-center gap-3 px-4 md:px-6">
          <button
            ref={menuButtonRef}
            type="button"
            aria-label="Open menu"
            aria-expanded={mobileOpen}
            onClick={() => setMobileOpen(true)}
            className="lg:hidden inline-flex h-11 w-11 -ml-2 items-center justify-center rounded-[6px] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
          >
            <Menu className="h-5 w-5" aria-hidden="true" />
          </button>

          <div className="min-w-0 flex-1">
            {breadcrumbs.length > 0 ? (
              <nav aria-label="Breadcrumb" className="text-[12px] text-[var(--color-text-muted)]">
                <ol className="flex items-center gap-1.5 min-w-0">
                  {breadcrumbs.map((crumb, idx) => (
                    <li key={`${crumb.label}-${idx}`} className="flex items-center gap-1.5 min-w-0">
                      {idx > 0 ? <span aria-hidden="true">/</span> : null}
                      {crumb.href ? (
                        <Link href={crumb.href} className="hover:text-[var(--color-text)] truncate">
                          {crumb.label}
                        </Link>
                      ) : (
                        <span className="text-[var(--color-text)] truncate" aria-current="page">
                          {crumb.label}
                        </span>
                      )}
                    </li>
                  ))}
                </ol>
              </nav>
            ) : (
              <span className="text-[13px] font-medium text-[var(--color-text)] truncate">{title}</span>
            )}
          </div>

          <div className="flex items-center gap-1.5 md:gap-2 shrink-0">
            <button
              type="button"
              title="Open global search (Ctrl+K)"
              onClick={() => setSearchOpen(true)}
              className="hidden md:inline-flex h-9 items-center gap-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-[13px] text-[var(--color-text-muted)] hover:bg-[var(--color-surface-subtle)]"
            >
              <Search className="h-4 w-4" aria-hidden="true" />
              <span>Search</span>
              <kbd aria-hidden="true" className="ml-2 text-[11px] text-[var(--color-text-muted)]">Ctrl K</kbd>
            </button>
            <button
              type="button"
              aria-label="Open global search"
              onClick={() => setSearchOpen(true)}
              className="md:hidden inline-flex h-11 w-11 items-center justify-center rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text-muted)]"
            >
              <Search className="h-4 w-4" aria-hidden="true" />
            </button>

            <Link
              href="/operations/reports"
              aria-label="Operational reminders and reports"
              title="Operational reminders and reports"
              className="inline-flex h-11 w-11 md:h-9 md:w-9 items-center justify-center rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
            >
              <Bell className="h-4 w-4" aria-hidden="true" />
            </Link>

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

