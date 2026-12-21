import { AlertCircle } from 'lucide-react';
import type { InputHTMLAttributes, ReactNode, SelectHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export function Input({ className, ...props }: InputHTMLAttributes<HTMLInputElement>) {
  return (
    <input
      className={cn(
        'min-h-[42px] md:min-h-[36px] w-full rounded-[6px] border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[13.5px] text-[var(--color-text)] shadow-[0_1px_2px_rgba(0,0,0,0.03)] placeholder:text-[var(--color-text-muted-canvas)] focus:outline-none focus:border-[var(--color-accent)] focus:ring-2 focus:ring-[var(--color-accent)]/15 disabled:opacity-60',
        className,
      )}
      {...props}
    />
  );
}

export function Select({ className, children, ...props }: SelectHTMLAttributes<HTMLSelectElement>) {
  return (
    <select
      className={cn(
        'min-h-[42px] md:min-h-[36px] w-full rounded-[6px] border border-[var(--color-border-control)] bg-[var(--color-surface)] px-3 text-[13.5px] text-[var(--color-text)] shadow-[0_1px_2px_rgba(0,0,0,0.03)] focus:outline-none focus:border-[var(--color-accent)] focus:ring-2 focus:ring-[var(--color-accent)]/15 disabled:opacity-60',
        className,
      )}
      {...props}
    >
      {children}
    </select>
  );
}

interface FieldProps {
  id: string;
  label: string;
  hint?: string;
  error?: string;
  required?: boolean;
  children: ReactNode;
}

export function Field({ id, label, hint, error, required, children }: FieldProps) {
  return (
    <div className="space-y-1.5">
      <label htmlFor={id} className="block text-[13px] font-medium text-[var(--color-text)]">
        {label}
        {required ? (
          <span className="ml-1 text-[var(--color-error)]" aria-hidden="true">
            *
          </span>
        ) : null}
      </label>
      {children}
      {hint && !error ? (
        <p className="text-[12px] text-[var(--color-text-muted-canvas)]">{hint}</p>
      ) : null}
      {error ? (
        <p role="alert" className="flex items-start gap-1.5 text-[12px] font-medium text-[var(--color-error)]">
          <AlertCircle className="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          <span>{error}</span>
        </p>
      ) : null}
    </div>
  );
}
