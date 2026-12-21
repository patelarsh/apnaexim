import { AlertCircle, CheckCircle2, Clock, MinusCircle, ShieldAlert } from 'lucide-react';
import { cn } from '@/lib/utils';

type Tone = 'neutral' | 'success' | 'warning' | 'error';

const toneStyles: Record<Tone, string> = {
  neutral: 'border-[var(--color-border)] bg-[var(--color-surface-subtle)] text-[var(--color-text-muted)]',
  success: 'border-emerald-200 bg-emerald-50 text-emerald-700',
  warning: 'border-amber-200 bg-amber-50 text-amber-800',
  error: 'border-rose-200 bg-rose-50 text-rose-700',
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
