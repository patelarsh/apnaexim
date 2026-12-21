import { Link, router } from '@inertiajs/react';
import { Activity, Building2, CreditCard, History, LayoutDashboard, LogOut } from 'lucide-react';
import type { ReactNode } from 'react';
import { ThemeToggle } from '@/components/ui/ThemeToggle';

const ADMIN_LINKS = [
  { label: 'Overview', href: '/admin', icon: LayoutDashboard },
  { label: 'Organizations', href: '/admin/organizations', icon: Building2 },
  { label: 'Subscriptions', href: '/admin/subscriptions', icon: CreditCard },
  { label: 'Audit Logs', href: '/admin/audit-logs', icon: History },
  { label: 'System Health', href: '/admin/health', icon: Activity },
];

export function AdminShell({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="min-h-dvh bg-[var(--color-bg)] text-[var(--color-text)] flex flex-col">
      <a href="#admin-main" className="skip-link">
        Skip to main content
      </a>
      <header className="h-[52px] bg-[#102B46] text-white px-4 md:px-6 flex items-center justify-between gap-4 border-b border-black/15">
        <div className="flex items-center gap-6 min-w-0">
          <Link href="/admin" className="font-semibold text-[15px] tracking-tight shrink-0">
            ApnaExim Admin
          </Link>
          <nav aria-label="Platform administration" className="hidden md:flex items-center gap-1">
            {ADMIN_LINKS.map((link) => {
              const Icon = link.icon;
              return (
                <Link
                  key={link.href}
                  href={link.href}
                  className="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-[6px] text-[13px] text-[#E2E8F0] hover:bg-white/10 hover:text-white"
                >
                  <Icon className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>{link.label}</span>
                </Link>
              );
            })}
          </nav>
        </div>
        <div className="flex items-center gap-2 shrink-0">
          <ThemeToggle />
          <button
            type="button"
            onClick={() => router.post('/logout')}
            aria-label="Sign out"
            className="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-white/20 text-white hover:bg-white/10"
          >
            <LogOut className="h-4 w-4" aria-hidden="true" />
          </button>
        </div>
      </header>
      <main id="admin-main" className="flex-1 p-4 md:p-6 max-w-[1440px] w-full mx-auto space-y-5">
        <div className="pb-3 border-b border-[var(--color-border)] flex flex-wrap items-center justify-between gap-2">
          <h1 className="text-[20px] leading-[28px] font-semibold">{title}</h1>
          <span className="text-[12px] text-[var(--color-text-muted-canvas)]">
            Restricted platform portal (MFA enforced)
          </span>
        </div>
        {children}
      </main>
    </div>
  );
}
