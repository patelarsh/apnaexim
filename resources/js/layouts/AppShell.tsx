import { Link, router, usePage } from '@inertiajs/react';
import {
  BarChart3,
  Bell,
  Box,
  Building2,
  Calculator,
  ChevronDown,
  CreditCard,
  Database,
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
  Plus,
  Search,
  ShieldCheck,
  Ship,
  ShoppingCart,
  SlidersHorizontal,
  UserCheck,
  Users,
  Warehouse,
  X,
} from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import { LogoMark } from '@/components/ui/LogoMark';
import { ThemeToggle } from '@/components/ui/ThemeToggle';
import { ToastRegion, useToast } from '@/components/ui/Toast';
import { APP_SHORTCUTS, isTypingTarget } from '@/lib/keyboard';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

type WorkspaceMode = 'essential' | 'business' | 'enterprise';

interface NavItem {
  label: string;
  href: string;
  icon: typeof LayoutDashboard;
  minMode?: WorkspaceMode;
}

interface SearchHit {
  type: 'feature' | 'record';
  category: string;
  title: string;
  subtitle: string;
  href: string;
}

const PRIMARY_NAV: NavItem[] = [
  { label: 'Home', href: '/dashboard', icon: LayoutDashboard },
  { label: 'Sales', href: '/commercial', icon: FileText },
  { label: 'Documents', href: '/documents', icon: FileText },
  { label: 'Shipments', href: '/shipments', icon: Ship },
  { label: 'Purchases', href: '/procurement', icon: ShoppingCart, minMode: 'business' },
  { label: 'Inventory', href: '/inventory', icon: Warehouse, minMode: 'business' },
  { label: 'Payments', href: '/finance', icon: CreditCard },
  { label: 'Reports', href: '/reports/center', icon: BarChart3 },
  { label: 'Contacts', href: '/partners', icon: Users },
];

const MORE_TOOLS_NAV: NavItem[] = [
  { label: 'Products & SKUs', href: '/products', icon: Package },
  { label: 'Export Costing', href: '/costing', icon: Calculator },
  { label: 'Container Calculator', href: '/calculators/container', icon: Box },
  { label: 'Banking, FX & LC', href: '/finance/banking', icon: CreditCard },
  { label: 'Profitability & e-BRC', href: '/finance/profitability', icon: BarChart3 },
  { label: 'Quality & COA', href: '/quality', icon: ShieldCheck },
  { label: 'Indian EXIM Compliance', href: '/compliance', icon: ShieldCheck },
  { label: 'Partner Portals', href: '/portals', icon: Users },
  { label: 'Communications', href: '/communications', icon: Bell },
  { label: 'Integrations & API', href: '/integrations', icon: Database },
  { label: 'Automation & Tasks', href: '/automation', icon: SlidersHorizontal },
  { label: 'AI & OCR (Optional)', href: '/ai', icon: ShieldCheck },
  { label: 'Master Data', href: '/masters', icon: Database },
];

const SETTINGS_NAV: NavItem[] = [
  { label: 'Organization', href: '/settings/organization', icon: Building2 },
  { label: 'Document Branding', href: '/settings/document-branding', icon: FileText },
  { label: 'Branches', href: '/settings/branches', icon: GitBranch },
  { label: 'Users', href: '/settings/users', icon: Users },
  { label: 'Roles & Permissions', href: '/settings/roles', icon: ShieldCheck },
  { label: 'Subscription & Billing', href: '/settings/billing', icon: CreditCard },
  { label: 'Security & MFA', href: '/settings/security', icon: KeyRound },
  { label: 'Support Access', href: '/settings/support-access', icon: UserCheck },
  { label: 'Audit Logs', href: '/settings/audit-logs', icon: History },
];

const HELP_NAV: NavItem[] = [
  { label: 'Support Tickets', href: '/support', icon: UserCheck },
  { label: 'Help Center', href: '/help', icon: FileText },
];

const QUICK_CREATE_ITEMS = [
  { label: 'Commercial Invoice', href: '/documents/create?type=commercial_invoice' },
  { label: 'Quotation', href: '/documents/create?type=quotation' },
  { label: 'Proforma Invoice', href: '/documents/create?type=proforma_invoice' },
  { label: 'Packing List', href: '/documents/create?type=packing_list' },
  { label: 'Prepare Shipping Docs (Pack)', href: '/documents/shipment-pack' },
  { label: 'Customer / Supplier', href: '/partners' },
  { label: 'Product / SKU', href: '/products' },
  { label: 'Export Shipment', href: '/shipments' },
  { label: 'Purchase Order', href: '/procurement' },
  { label: 'Payment / Receipt', href: '/finance' },
];

const MODE_RANK: Record<WorkspaceMode, number> = {
  essential: 1,
  business: 2,
  enterprise: 3,
};

interface AppShellProps {
  title: string;
  breadcrumbs?: { label: string; href?: string }[];
  children: ReactNode;
}

export function AppShell({ title, breadcrumbs = [], children }: AppShellProps) {
  const { url, props } = usePage<SharedProps>();
  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);
  const [moreOpen, setMoreOpen] = useState(false);
  const [settingsOpen, setSettingsOpen] = useState(false);
  const [quickCreateOpen, setQuickCreateOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [shortcutsOpen, setShortcutsOpen] = useState(false);
  const gPrefixRef = useRef<number>(0);
  const [searchQuery, setSearchQuery] = useState('');
  const [searchResults, setSearchResults] = useState<{ features: SearchHit[]; records: SearchHit[] }>({
    features: [],
    records: [],
  });
  const [searching, setSearching] = useState(false);
  const [navigating, setNavigating] = useState(false);
  const menuButtonRef = useRef<HTMLButtonElement>(null);

  useEffect(() => {
    const offStart = router.on('start', () => setNavigating(true));
    const offFinish = router.on('finish', () => setNavigating(false));
    return () => {
      offStart();
      offFinish();
    };
  }, []);

  const currentMode: WorkspaceMode = props.auth.user?.workspace_mode ?? 'essential';
  const modeRank = MODE_RANK[currentMode] ?? 1;
  const visiblePrimary = PRIMARY_NAV.filter((item) => !item.minMode || modeRank >= MODE_RANK[item.minMode]);
  const { toasts, push: pushToast, dismiss: dismissToast } = useToast();

  useEffect(() => {
    if (props.flash?.success) pushToast(props.flash.success, 'success');
  }, [props.flash?.success, pushToast]);

  useEffect(() => {
    if (props.flash?.error) pushToast(props.flash.error, 'error');
  }, [props.flash?.error, pushToast]);

  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        setSearchOpen((prev) => !prev);
        return;
      }
      if (e.key === 'Escape') {
        setQuickCreateOpen(false);
        setShortcutsOpen(false);
        if (searchOpen) setSearchOpen(false);
        if (mobileOpen) {
          setMobileOpen(false);
          menuButtonRef.current?.focus();
        }
        return;
      }
      if (e.altKey && !e.ctrlKey && !e.metaKey) {
        const k = e.key.toLowerCase();
        if (k === 'n') {
          e.preventDefault();
          setQuickCreateOpen((prev) => !prev);
        } else if (k === 'i') {
          e.preventDefault();
          router.visit('/documents/create?type=commercial_invoice');
        } else if (k === 'm') {
          e.preventDefault();
          router.visit('/documents/shipment-pack');
        }
        return;
      }
      if (isTypingTarget(e.target) || e.ctrlKey || e.metaKey || e.altKey) return;

      if (e.key === '?') {
        e.preventDefault();
        setShortcutsOpen((prev) => !prev);
        return;
      }

      const keyLower = e.key.toLowerCase();
      const now = Date.now();
      if (keyLower === 'g') {
        gPrefixRef.current = now;
        return;
      }
      if (now - gPrefixRef.current < 900) {
        gPrefixRef.current = 0;
        const routeMap: Record<string, string> = {
          h: '/dashboard',
          s: '/commercial',
          d: '/documents',
          l: '/shipments',
          p: '/finance',
          c: '/partners',
        };
        const targetRoute = routeMap[keyLower];
        if (targetRoute) {
          e.preventDefault();
          router.visit(targetRoute);
        }
      }
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [searchOpen, mobileOpen, shortcutsOpen]);

  useEffect(() => {
    if (!searchOpen) return;
    const handle = window.setTimeout(async () => {
      setSearching(true);
      try {
        const res = await fetch(`/api/search?q=${encodeURIComponent(searchQuery)}`, {
          headers: { Accept: 'application/json' },
        });
        if (res.ok) {
          const data = (await res.json()) as { features: SearchHit[]; records: SearchHit[] };
          setSearchResults({ features: data.features ?? [], records: data.records ?? [] });
        }
      } finally {
        setSearching(false);
      }
    }, 180);
    return () => window.clearTimeout(handle);
  }, [searchQuery, searchOpen]);

  const isActive = (href: string) => url === href || url.startsWith(`${href}/`);

  const handleModeChange = (mode: WorkspaceMode) => {
    router.post('/workspace/mode', { workspace_mode: mode }, { preserveScroll: true });
  };

  return (
    <div className="min-h-screen flex bg-[var(--color-bg)] text-[var(--color-text)]">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-3 focus:py-2 focus:rounded-[6px] focus:bg-[var(--color-accent)] focus:text-[var(--color-accent-fg)] focus:text-[13px] focus:font-medium"
      >
        Skip to content
      </a>

      {/* Decorative top route-transition progress bar (no invalid ARIA role) */}
      {navigating ? (
        <div
          aria-hidden="true"
          className="fixed inset-x-0 top-0 z-[70] h-[2px] overflow-hidden bg-transparent pointer-events-none"
        >
          <div className="ae-route-progress h-full w-1/2 bg-[var(--color-accent)] shadow-[0_0_8px_rgba(255,106,0,0.45)]" />
        </div>
      ) : null}

      {/* Desktop Sidebar */}
      <aside
        aria-label="Primary navigation"
        className={cn(
          'hidden lg:flex flex-col shrink-0 bg-[var(--color-sidebar-bg)] text-[var(--color-sidebar-text)] border-r border-[var(--color-border)] transition-[width] duration-150',
          collapsed ? 'w-16' : 'w-60',
        )}
      >
        <div className="h-[52px] px-3 flex items-center justify-between border-b border-[var(--color-border)]">
          <Link href="/dashboard" className={cn('flex items-center min-w-0', collapsed && 'justify-center w-full')}>
            {collapsed ? (
              <LogoMark variant="icon" tone="on-dark" className="h-7 w-7 shrink-0 object-contain" />
            ) : (
              <LogoMark variant="full" tone="on-dark" className="h-8 w-auto max-w-[172px] object-contain" />
            )}
          </Link>
        </div>

        <nav className="flex-1 overflow-y-auto py-3 space-y-4">
          <ul className="space-y-0.5 px-2">
            {visiblePrimary.map((item) => {
              const active = isActive(item.href);
              const Icon = item.icon;
              return (
                <li key={item.href}>
                  <Link
                    href={item.href}
                    aria-current={active ? 'page' : undefined}
                    title={collapsed ? item.label : undefined}
                    className={cn(
                      'flex items-center gap-2.5 rounded-[6px] px-2.5 h-8 text-[13px] font-medium transition-colors',
                      active
                        ? 'bg-[var(--color-sidebar-active)] text-[var(--color-sidebar-active-text)] border border-[var(--color-border)] shadow-2xs'
                        : 'text-[var(--color-sidebar-text)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]',
                      collapsed && 'justify-center px-0',
                    )}
                  >
                    <Icon className={cn('h-4 w-4 shrink-0', active ? 'text-[var(--color-accent)]' : 'text-[var(--color-sidebar-muted)]')} aria-hidden="true" />
                    {!collapsed ? <span className="truncate">{item.label}</span> : null}
                  </Link>
                </li>
              );
            })}
          </ul>

          {!collapsed && (
            <div className="px-2 space-y-1 border-t border-[var(--color-border)] pt-3">
              <button
                type="button"
                onClick={() => setMoreOpen((v) => !v)}
                className="w-full flex items-center justify-between px-2.5 h-8 rounded-[6px] text-[12px] font-medium text-[var(--color-sidebar-muted)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]"
              >
                <span>More Tools</span>
                <ChevronDown className={cn('h-3.5 w-3.5 transition-transform', moreOpen && 'rotate-180')} />
              </button>
              {moreOpen && (
                <ul className="space-y-0.5 pl-1">
                  {MORE_TOOLS_NAV.map((item) => {
                    const Icon = item.icon;
                    return (
                      <li key={item.href}>
                        <Link
                          href={item.href}
                          className={cn(
                            'flex items-center gap-2 rounded-[6px] px-2.5 h-7.5 text-[12px] transition-colors',
                            isActive(item.href)
                              ? 'bg-[var(--color-sidebar-active)] text-[var(--color-sidebar-active-text)] border border-[var(--color-border)] shadow-2xs'
                              : 'text-[var(--color-sidebar-text)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]',
                          )}
                        >
                          <Icon className="h-3.5 w-3.5 shrink-0 text-[var(--color-sidebar-muted)]" aria-hidden="true" />
                          <span className="truncate">{item.label}</span>
                        </Link>
                      </li>
                    );
                  })}
                </ul>
              )}

              <button
                type="button"
                onClick={() => setSettingsOpen((v) => !v)}
                className="w-full flex items-center justify-between px-2.5 h-8 rounded-[6px] text-[12px] font-medium text-[var(--color-sidebar-muted)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]"
              >
                <span>Settings</span>
                <ChevronDown className={cn('h-3.5 w-3.5 transition-transform', settingsOpen && 'rotate-180')} />
              </button>
              {settingsOpen && (
                <ul className="space-y-0.5 pl-1">
                  {SETTINGS_NAV.map((item) => {
                    const Icon = item.icon;
                    return (
                      <li key={item.href}>
                        <Link
                          href={item.href}
                          className={cn(
                            'flex items-center gap-2 rounded-[6px] px-2.5 h-7.5 text-[12px] transition-colors',
                            isActive(item.href)
                              ? 'bg-[var(--color-sidebar-active)] text-[var(--color-sidebar-active-text)] border border-[var(--color-border)] shadow-2xs'
                              : 'text-[var(--color-sidebar-text)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]',
                          )}
                        >
                          <Icon className="h-3.5 w-3.5 shrink-0 text-[var(--color-sidebar-muted)]" aria-hidden="true" />
                          <span className="truncate">{item.label}</span>
                        </Link>
                      </li>
                    );
                  })}
                </ul>
              )}

              <div className="pt-1">
                {HELP_NAV.map((item) => {
                  const Icon = item.icon;
                  return (
                    <Link
                      key={item.href}
                      href={item.href}
                      className="flex items-center gap-2 rounded-[6px] px-2.5 h-8 text-[12px] text-[var(--color-sidebar-muted)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]"
                    >
                      <Icon className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                      <span>{item.label}</span>
                    </Link>
                  );
                })}
              </div>
            </div>
          )}
        </nav>


        <div className="p-2 border-t border-[var(--color-border)] space-y-2">
          {!collapsed && props.auth.user && (
            <div className="px-2 py-1">
              <label htmlFor="workspace-mode" className="block text-[10px] uppercase tracking-wider text-[var(--color-sidebar-muted)] mb-1">
                Workspace Mode
              </label>
              <select
                id="workspace-mode"
                value={currentMode}
                onChange={(e) => handleModeChange(e.target.value as WorkspaceMode)}
                className="w-full h-8 px-2 rounded-[6px] bg-[var(--color-surface)] text-[var(--color-text)] text-[12px] border border-[var(--color-border-control)] focus:outline-none"
              >
                <option value="essential">Essential (Simple)</option>
                <option value="business">Business (Growth)</option>
                <option value="enterprise">Enterprise (Full ERP)</option>
              </select>
            </div>
          )}

          <button
            type="button"
            onClick={() => setCollapsed((p) => !p)}
            aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
            className="w-full h-8 flex items-center justify-center gap-2 rounded-[6px] text-[var(--color-sidebar-muted)] hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)]"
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
            aria-label="Mobile navigation"
            className="relative z-10 flex w-72 max-w-[85vw] flex-col bg-[var(--color-sidebar-bg)] text-[var(--color-sidebar-text)]"
          >
            <div className="h-[52px] px-4 flex items-center justify-between border-b border-[var(--color-border)]">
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
                className="inline-flex h-11 w-11 items-center justify-center rounded-[6px] text-[var(--color-sidebar-text)] hover:bg-[var(--color-surface-subtle)]"
              >
                <X className="h-5 w-5" aria-hidden="true" />
              </button>
            </div>
            <nav className="flex-1 overflow-y-auto py-3 px-2 space-y-1">
              {[...visiblePrimary, ...MORE_TOOLS_NAV, ...SETTINGS_NAV, ...HELP_NAV].map((item) => {
                const Icon = item.icon;
                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    onClick={() => setMobileOpen(false)}
                    className={cn(
                      'flex items-center gap-2.5 rounded-[6px] px-3 h-10 text-[13px]',
                      isActive(item.href)
                        ? 'bg-[var(--color-sidebar-active)] text-[var(--color-sidebar-active-text)] border border-[var(--color-border)] shadow-2xs'
                        : 'text-[var(--color-sidebar-text)] hover:bg-[var(--color-surface-subtle)]',
                    )}
                  >
                    <Icon className="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{item.label}</span>
                  </Link>
                );
              })}
            </nav>

          </aside>
        </div>
      ) : null}

      {/* Main Column */}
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
            {/* Quick Create Dropdown */}
            <div className="relative">
              <button
                type="button"
                onClick={() => setQuickCreateOpen((v) => !v)}
                className="inline-flex h-11 md:h-9 items-center gap-1.5 rounded-[6px] bg-[var(--color-accent)] text-[var(--color-accent-fg)] px-3 text-[13px] font-medium hover:bg-[var(--color-accent-hover)]"
              >
                <Plus className="h-4 w-4" aria-hidden="true" />
                <span className="hidden sm:inline">Create New</span>
              </button>
              {quickCreateOpen && (
                <div className="absolute right-0 mt-1.5 w-56 rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-lg py-1.5 z-40">
                  {QUICK_CREATE_ITEMS.map((item) => (
                    <Link
                      key={item.label}
                      href={item.href}
                      onClick={() => setQuickCreateOpen(false)}
                      className="block px-3.5 py-2 text-[13px] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
                    >
                      {item.label}
                    </Link>
                  ))}
                </div>
              )}
            </div>

            <button
              type="button"
              title="Open global search (Ctrl+K)"
              onClick={() => setSearchOpen(true)}
              className="hidden md:inline-flex h-9 items-center gap-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] px-3 text-[13px] text-[var(--color-text-muted)] hover:bg-[var(--color-surface-subtle)]"
            >
              <Search className="h-4 w-4" aria-hidden="true" />
              <span>Search</span>
              <kbd aria-hidden="true" className="ml-1 text-[11px] text-[var(--color-text-muted)]">Ctrl K</kbd>
            </button>
            <button
              type="button"
              aria-label="Open global search"
              onClick={() => setSearchOpen(true)}
              className="md:hidden inline-flex h-11 w-11 items-center justify-center rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text-muted)]"
            >
              <Search className="h-4 w-4" aria-hidden="true" />
            </button>

            <ThemeToggle />

            {props.user_tenants && props.user_tenants.length > 1 ? (
              <select
                aria-label="Switch organization"
                value={props.tenant?.id ?? ''}
                onChange={(e) => router.post('/workspace/switch-tenant', { tenant_id: e.target.value })}
                className="hidden md:block h-9 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] px-2 text-[12px] text-[var(--color-text)]"
              >
                {props.user_tenants.map((t) => (
                  <option key={t.tenant_id} value={t.tenant_id}>
                    {t.trade_name || t.legal_name || t.slug}
                  </option>
                ))}
              </select>
            ) : null}

            <button
              type="button"
              aria-label="Sign out"
              title="Sign out"
              onClick={() => router.post('/logout')}
              className="inline-flex h-11 w-11 md:h-9 md:w-9 items-center justify-center rounded-[6px] border border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)]"
            >
              <LogOut className="h-4 w-4" aria-hidden="true" />
            </button>
          </div>
        </header>

        {props.flash?.success ? (
          <div role="status" className="border-b border-[var(--color-success)] bg-[var(--color-surface)] px-4 py-2 text-[13px] text-[var(--color-success)]">
            {props.flash.success}
          </div>
        ) : null}

        {props.flash?.error ? (
          <div role="alert" className="border-b border-[var(--color-error)] bg-[var(--color-surface)] px-4 py-2 text-[13px] text-[var(--color-error)]">
            {props.flash.error}
          </div>
        ) : null}

        <main id="main-content" className="flex-1 p-4 pb-24 lg:p-6 lg:pb-6 max-w-[1440px] w-full mx-auto space-y-5">
          <div className="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[var(--color-border)]">
            <h1 className="text-[20px] leading-[28px] font-semibold tracking-tight text-[var(--color-text)]">
              {title}
            </h1>
            {props.auth.user ? (
              <span className="text-[12px] text-[var(--color-text-muted-canvas)]">
                {props.tenant?.name ? `${props.tenant.name} · ` : ''}
                {props.auth.user.name}
              </span>
            ) : null}
          </div>
          <div key={url} className="ae-enter space-y-4">
            {children}
          </div>
        </main>
      </div>

      {/* Mobile Native-App Bottom Tab Navigation */}
      <nav
        aria-label="Mobile quick navigation"
        className="lg:hidden fixed bottom-0 inset-x-0 z-30 grid grid-cols-5 border-t border-[var(--color-border)] bg-[var(--color-surface)]/95 backdrop-blur pb-[env(safe-area-inset-bottom)]"
      >
        {[
          { label: 'Home', href: '/dashboard', icon: LayoutDashboard },
          { label: 'Sales', href: '/commercial', icon: FileText },
          { label: 'Docs', href: '/documents', icon: Package },
          { label: 'Ships', href: '/shipments', icon: Ship },
        ].map((tab) => {
          const Icon = tab.icon;
          const active = url === tab.href || url.startsWith(`${tab.href}/`);
          return (
            <Link
              key={tab.href}
              href={tab.href}
              aria-current={active ? 'page' : undefined}
              className={cn(
                'relative flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[11px] font-medium transition-colors',
                active
                  ? 'text-[var(--color-accent)]'
                  : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)]',
              )}
            >
              {active ? (
                <span
                  aria-hidden="true"
                  className="absolute top-0 h-[2.5px] w-8 rounded-b-full bg-[var(--color-accent)]"
                />
              ) : null}
              <Icon className="h-5 w-5" aria-hidden="true" />
              <span>{tab.label}</span>
            </Link>
          );
        })}
        <button
          type="button"
          onClick={() => setMobileOpen(true)}
          aria-label="Open full navigation menu"
          className="flex min-h-[56px] flex-col items-center justify-center gap-0.5 text-[11px] font-medium text-[var(--color-text-muted)] hover:text-[var(--color-text)]"
        >
          <Menu className="h-5 w-5" aria-hidden="true" />
          <span>More</span>
        </button>
      </nav>

      <ToastRegion toasts={toasts} onDismiss={dismissToast} />


      {/* Universal Global Search Dialog (Ctrl+K) */}
      {searchOpen ? (
        <div
          className="fixed inset-0 z-50 flex items-start justify-center pt-[10vh] px-4 bg-black/40"
          role="dialog"
          aria-modal="true"
          aria-label="Global search"
          onClick={() => setSearchOpen(false)}
        >
          <div
            className="w-full max-w-xl rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] shadow-xl overflow-hidden"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center gap-2 px-3 border-b border-[var(--color-border)]">
              <Search className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
              <input
                type="search"
                autoFocus
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Search invoices, customers, products, shipments, or type an action..."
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
            <div className="max-h-96 overflow-y-auto divide-y divide-[var(--color-border)]">
              {searchResults.features.length > 0 && (
                <div className="py-1.5">
                  <div className="px-4 py-1 text-[11px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                    Actions &amp; Pages
                  </div>
                  {searchResults.features.map((hit) => (
                    <Link
                      key={`${hit.href}-${hit.title}`}
                      href={hit.href}
                      onClick={() => setSearchOpen(false)}
                      className="flex items-center justify-between px-4 py-2 text-[13px] hover:bg-[var(--color-surface-subtle)]"
                    >
                      <span className="font-medium">{hit.title}</span>
                      <span className="text-[11px] text-[var(--color-text-muted)]">{hit.category}</span>
                    </Link>
                  ))}
                </div>
              )}

              {searchResults.records.length > 0 && (
                <div className="py-1.5">
                  <div className="px-4 py-1 text-[11px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]">
                    Matching Records
                  </div>
                  {searchResults.records.map((hit) => (
                    <Link
                      key={`${hit.href}-${hit.title}`}
                      href={hit.href}
                      onClick={() => setSearchOpen(false)}
                      className="flex items-center justify-between px-4 py-2 text-[13px] hover:bg-[var(--color-surface-subtle)]"
                    >
                      <span>{hit.title}</span>
                      <span className="text-[11px] text-[var(--color-text-muted)]">{hit.category} · {hit.subtitle}</span>
                    </Link>
                  ))}
                </div>
              )}

              {!searching && searchResults.features.length === 0 && searchResults.records.length === 0 && (
                <div className="px-4 py-6 text-center text-[13px] text-[var(--color-text-muted)]">
                  No matching features or records found.
                </div>
              )}
            </div>
          </div>
        </div>
      ) : null}

      {shortcutsOpen ? (
        <div
          className="fixed inset-0 z-50 bg-black/50 flex items-start justify-center pt-20 px-4"
          role="dialog"
          aria-modal="true"
          aria-label="Keyboard shortcuts"
          onClick={() => setShortcutsOpen(false)}
        >
          <div
            className="w-full max-w-lg bg-[var(--color-surface)] border border-[var(--color-border)] rounded-[8px] shadow-xl overflow-hidden"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center justify-between px-4 py-3 border-b border-[var(--color-border)]">
              <h2 className="text-[14px] font-semibold">Keyboard Shortcuts (Tally-Inspired Mode)</h2>
              <button
                type="button"
                onClick={() => setShortcutsOpen(false)}
                className="text-[11px] px-1.5 py-0.5 border border-[var(--color-border)] rounded text-[var(--color-text-muted)]"
              >
                Esc
              </button>
            </div>
            <div className="p-4 max-h-[65vh] overflow-y-auto space-y-3 text-[13px]">
              {(['Navigation', 'Quick Create', 'Transaction Entry'] as const).map((cat) => (
                <div key={cat}>
                  <div className="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)] mb-1.5">
                    {cat}
                  </div>
                  <div className="divide-y divide-[var(--color-border)] border border-[var(--color-border)] rounded-[6px]">
                    {APP_SHORTCUTS.filter((s) => s.category === cat).map((s) => (
                      <div key={s.keys} className="flex items-center justify-between px-3 py-1.5">
                        <span>{s.label}</span>
                        <kbd className="text-[11px] font-mono px-2 py-0.5 rounded bg-[var(--color-bg)] border border-[var(--color-border)]">
                          {s.keys}
                        </kbd>
                      </div>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      ) : null}
    </div>
  );
}
