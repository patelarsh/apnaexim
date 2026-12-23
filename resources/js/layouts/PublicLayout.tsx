import { Link, usePage } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';
import { Menu, X } from 'lucide-react';
import { LogoMark } from '@/components/ui/LogoMark';
import { ThemeToggle } from '@/components/ui/ThemeToggle';
import { useLanguage } from '@/lib/i18n';
import type { SharedProps } from '@/types';

const NAV_LINKS = [
  { key: 'nav.features', href: '/features' },
  { key: 'nav.solutions', href: '/solutions' },
  { key: 'nav.pricing', href: '/pricing' },
  { key: 'nav.resources', href: '/resources' },
  { key: 'nav.about', href: '/about' },
  { key: 'nav.contact', href: '/contact' },
];

export function PublicLayout({ children }: { children: ReactNode }) {
  const { props, url } = usePage<SharedProps>();
  const { t } = useLanguage();
  const [mobileOpen, setMobileOpen] = useState(false);
  const isAuthed = Boolean(props.auth?.user);

  return (
    <div className="min-h-screen flex flex-col bg-[var(--color-bg)] text-[var(--color-text)]">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:px-3 focus:py-2 focus:rounded-[6px] focus:bg-[var(--color-accent)] focus:text-[var(--color-accent-fg)]"
      >
        {t('header.skipLink')}
      </a>

      <header className="sticky top-0 z-30 border-b border-[var(--color-border)] bg-[var(--color-surface)]/95 backdrop-blur">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
          <div className="flex items-center gap-6 min-w-0">
            <Link href="/" className="flex items-center gap-2 shrink-0 focus:outline-none">
              <LogoMark variant="full" className="h-8 w-auto" />
            </Link>
            <nav aria-label="Primary" className="hidden lg:flex items-center gap-5 text-[13px] font-medium whitespace-nowrap">
              {NAV_LINKS.map((item) => {
                const active = url === item.href || (url.startsWith(`${item.href}/`) && url !== item.href);
                return (
                  <Link
                    key={item.href}
                    href={item.href}
                    aria-current={active ? 'page' : undefined}
                    className={
                      active
                        ? 'text-[var(--color-accent)] font-semibold'
                        : 'text-[var(--color-text-muted)] hover:text-[var(--color-text)] transition-colors'
                    }
                  >
                    {t(item.key)}
                  </Link>
                );
              })}
            </nav>
          </div>

          <div className="flex items-center gap-2.5 shrink-0">
            <ThemeToggle />
            {isAuthed ? (
              <Link
                href="/dashboard"
                className="inline-flex items-center justify-center h-9 px-4 rounded-[6px] text-[13px] font-medium whitespace-nowrap shrink-0 bg-[var(--color-accent)] text-[var(--color-accent-fg)] hover:bg-[var(--color-accent-hover)]"
              >
                {t('nav.openWorkspace')}
              </Link>
            ) : (
              <>
                <Link
                  href="/login"
                  className="hidden sm:inline-flex items-center justify-center h-9 px-3.5 rounded-[6px] text-[13px] font-medium whitespace-nowrap shrink-0 border border-[var(--color-border)] hover:bg-[var(--color-bg)]"
                >
                  {t('nav.signIn')}
                </Link>
                <Link
                  href="/register"
                  className="hidden sm:inline-flex items-center justify-center h-9 px-4 rounded-[6px] text-[13px] font-medium whitespace-nowrap shrink-0 bg-[var(--color-accent)] text-[var(--color-accent-fg)] hover:bg-[var(--color-accent-hover)]"
                >
                  {t('nav.startTrial')}
                </Link>
              </>
            )}
            <button
              type="button"
              aria-label={t('header.toggleMenu')}
              className="lg:hidden inline-flex h-11 w-11 items-center justify-center rounded-[6px] border border-[var(--color-border)] shrink-0"
              onClick={() => setMobileOpen((v) => !v)}
            >
              {mobileOpen ? <X className="h-4 w-4" /> : <Menu className="h-4 w-4" />}
            </button>
          </div>
        </div>

        {mobileOpen && (
          <nav aria-label="Mobile" className="lg:hidden border-t border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 space-y-2 text-[14px]">
            {NAV_LINKS.map((item) => (
              <Link key={item.href} href={item.href} className="block py-2 text-[var(--color-text)]" onClick={() => setMobileOpen(false)}>
                {t(item.key)}
              </Link>
            ))}
            {!isAuthed && (
              <div className="pt-2 border-t border-[var(--color-border)] flex flex-col gap-2">
                <Link href="/login" className="block py-2 text-center font-medium rounded-[6px] border border-[var(--color-border)] text-[var(--color-text)]" onClick={() => setMobileOpen(false)}>
                  {t('nav.signIn')}
                </Link>
                <Link href="/register" className="block py-2 text-center font-medium rounded-[6px] bg-[var(--color-accent)] text-[var(--color-accent-fg)]" onClick={() => setMobileOpen(false)}>
                  {t('nav.startTrial')}
                </Link>
              </div>
            )}
          </nav>
        )}
      </header>

      <main id="main-content" className="flex-1">
        {children}
      </main>

      <footer className="border-t border-[var(--color-border)] bg-[var(--color-surface)]">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 md:grid-cols-4 gap-8 text-[13px]">
          <div className="space-y-2">
            <div className="font-semibold text-[15px]">ApnaExim</div>
            <p className="text-[var(--color-text-muted)]">Global Trade. Simplified.</p>
            <p className="text-[12px] text-[var(--color-text-muted)]">A product by Spaceon.</p>
          </div>
          <div className="space-y-2">
            <div className="font-semibold">Platform</div>
            <ul className="space-y-1 text-[var(--color-text-muted)]">
              <li><Link href="/features" className="hover:underline">Features</Link></li>
              <li><Link href="/solutions" className="hover:underline">Industry Solutions</Link></li>
              <li><Link href="/pricing" className="hover:underline">Pricing</Link></li>
              <li><Link href="/resources" className="hover:underline">Resources &amp; Guides</Link></li>
            </ul>
          </div>
          <div className="space-y-2">
            <div className="font-semibold">Company</div>
            <ul className="space-y-1 text-[var(--color-text-muted)]">
              <li><Link href="/about" className="hover:underline">About ApnaExim &amp; Spaceon</Link></li>
              <li><Link href="/contact" className="hover:underline">Request a Demo</Link></li>
              <li><Link href="/contact" className="hover:underline">Contact Sales</Link></li>
            </ul>
          </div>
          <div className="space-y-2">
            <div className="font-semibold">Legal (Drafts Pending Review)</div>
            <ul className="space-y-1 text-[var(--color-text-muted)]">
              <li><Link href="/legal/terms-of-service" className="hover:underline">Terms of Service</Link></li>
              <li><Link href="/legal/privacy-policy" className="hover:underline">Privacy Policy</Link></li>
              <li><Link href="/legal/refund-policy" className="hover:underline">Billing &amp; Refund Policy</Link></li>
              <li><Link href="/legal/regulatory-disclaimer" className="hover:underline">Regulatory Disclaimer</Link></li>
            </ul>
          </div>
        </div>
        <div className="border-t border-[var(--color-border)] py-4 px-4 sm:px-6 text-center text-[12px] text-[var(--color-text-muted)]">
          ApnaExim — Global Trade. Simplified. | A product by Spaceon. Planned domains: apnaexim.com · app.apnaexim.com · api.apnaexim.com
        </div>
      </footer>
    </div>
  );
}
