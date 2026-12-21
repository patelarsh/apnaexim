import type { ReactNode } from 'react';
import { LogoMark } from '@/components/ui/LogoMark';
import { ThemeToggle } from '@/components/ui/ThemeToggle';

export function AuthLayout({
  title,
  subtitle,
  children,
}: {
  title: string;
  subtitle?: string;
  children: ReactNode;
}) {
  return (
    <div className="min-h-dvh bg-[var(--color-bg)] text-[var(--color-text)] flex flex-col">
      <header className="h-[56px] px-4 md:px-6 flex items-center justify-between border-b border-[var(--color-border)] bg-[var(--color-surface)]">
        <div className="flex items-center gap-3">
          <LogoMark variant="full" className="h-9 w-auto max-w-[180px] object-contain" />
          <span className="hidden sm:inline text-[12px] text-[var(--color-text-muted)] border-l border-[var(--color-border)] pl-3">
            Global Trade. Simplified.
          </span>
        </div>
        <ThemeToggle />
      </header>

      <main className="flex-1 flex items-center justify-center p-4 md:p-6">
        <div className="w-full max-w-md rounded-[8px] border border-[var(--color-border)] bg-[var(--color-surface)] p-6 space-y-5">
          <div className="space-y-1">
            <h1 className="text-[20px] leading-[28px] font-semibold tracking-tight">{title}</h1>
            {subtitle ? (
              <p className="text-[13px] text-[var(--color-text-muted)]">{subtitle}</p>
            ) : null}
          </div>
          {children}
        </div>
      </main>

      <footer className="py-4 px-6 text-center text-[12px] text-[var(--color-text-muted-canvas)]">
        ApnaExim by Spaceon
      </footer>
    </div>
  );
}

