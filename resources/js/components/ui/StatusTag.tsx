import { AlertCircle, CheckCircle2, Clock, MinusCircle, ShieldAlert } from 'lucide-react';
import { cn } from '@/lib/utils';

type Tone = 'neutral' | 'success' | 'warning' | 'error';

const toneStyles: Record<Tone, string> = {
  neutral: 'border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[var(--color-text-muted)]',
  success: 'border-[var(--color-success)]/30 bg-[var(--color-success-bg)] text-[var(--color-success)]',
  warning: 'border-[var(--color-warning)]/30 bg-[var(--color-warning-bg)] text-[var(--color-warning)]',
  error: 'border-[var(--color-error)]/30 bg-[var(--color-error-bg)] text-[var(--color-error)]',
};

const icons: Record<Tone, typeof CheckCircle2> = {
  neutral: MinusCircle,
  success: CheckCircle2,
  warning: Clock,
  error: AlertCircle,
};

export function StatusTag({
  tone = 'neutral',
  label,
  className,
}: {
  tone?: Tone;
  label: string;
  className?: string;
}) {
  const Icon = tone === 'error' ? ShieldAlert : icons[tone];
  return (
    <span
      className={cn(
        'inline-flex items-center gap-1.5 rounded-[4px] border px-2 py-0.5 text-[12px] font-medium leading-tight',
        toneStyles[tone],
        className,
      )}
    >
      <Icon className="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
      <span>{label}</span>
    </span>
  );
}
