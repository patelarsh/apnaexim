import { Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { cn } from '@/lib/utils';

export type MetricTone = 'neutral' | 'success' | 'warning' | 'error';

export interface MetricCardProps {
  label: string;
  value: string | number;
  subtitle?: string;
  badge?: string;
  tone?: MetricTone;
  info?: string;
  href?: string;
  className?: string;
}

const BADGE_STYLES: Record<MetricTone, string> = {
  success: 'bg-[var(--color-success-bg)] text-[var(--color-success)]',
  warning: 'bg-[#FF6A00]/15 text-[var(--color-accent-text)]',
  error: 'bg-[var(--color-error-bg)] text-[var(--color-error)]',
  neutral: 'bg-[var(--color-surface-subtle)] text-[var(--color-text-muted)]',
};

export function MetricCard({
  label,
  value,
  subtitle,
  badge,
  tone = 'neutral',
  info,
  href,
  className,
}: MetricCardProps) {
  const inner = (
    <>
      <div className="flex items-center justify-between gap-2">
        <span className="text-[13px] font-semibold text-[var(--color-text)] truncate">
          {label}
        </span>
        {info ? (
          <span title={info} className="text-[var(--color-text-muted)] shrink-0">
            <Info className="h-4 w-4" aria-hidden="true" />
          </span>
        ) : null}
      </div>

      <div className="rounded-lg bg-[var(--color-bg)] border border-[var(--color-border)]/70 p-3 space-y-2">
        <p className="text-[22px] leading-7 font-bold font-mono tabular-nums text-[var(--color-text)] truncate">
          {value}
        </p>
        {subtitle || badge ? (
          <div className="flex items-center justify-between gap-2">
            <span className="text-[12px] text-[var(--color-text-muted)] truncate">
              {subtitle ?? ''}
            </span>
            {badge ? (
              <span
                className={cn(
                  'inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap shrink-0',
                  BADGE_STYLES[tone],
                )}
              >
                {badge}
              </span>
            ) : null}
          </div>
        ) : null}
      </div>
    </>
  );

  const baseClass = cn(
    'rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] flex flex-col gap-3',
    href && 'hover:border-[var(--color-accent)] transition-colors',
    className,
  );

  if (href) {
    return (
      <Link href={href} className={baseClass}>
        {inner}
      </Link>
    );
  }

  return <div className={baseClass}>{inner}</div>;
}
