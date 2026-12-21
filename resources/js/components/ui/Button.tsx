import type { ButtonHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger';
type ButtonSize = 'sm' | 'md';

export interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  size?: ButtonSize;
}

const variantClasses: Record<ButtonVariant, string> = {
  primary:
    'bg-[var(--color-accent)] text-[var(--color-accent-fg)] border border-transparent shadow-xs hover:bg-[var(--color-accent-hover)] disabled:opacity-50',
  secondary:
    'bg-[var(--color-surface)] text-[var(--color-text)] border border-[var(--color-border-control)] shadow-xs hover:bg-[var(--color-surface-subtle)] disabled:opacity-50',
  outline:
    'bg-transparent text-[var(--color-text)] border border-[var(--color-border-control)] hover:bg-[var(--color-surface-subtle)] disabled:opacity-50',
  ghost:
    'bg-transparent text-[var(--color-text-muted)] border border-transparent hover:bg-[var(--color-surface-subtle)] hover:text-[var(--color-text)] disabled:opacity-50',
  danger:
    'bg-[var(--color-error)] text-white border border-transparent shadow-xs hover:opacity-90 disabled:opacity-50',
};

const sizeClasses: Record<ButtonSize, string> = {
  sm: 'min-h-[36px] md:min-h-[32px] px-3 text-[13px]',
  md: 'min-h-[44px] md:min-h-[38px] px-4 text-[14px]',
};

export function Button({
  variant = 'primary',
  size = 'md',
  className,
  type = 'button',
  ...props
}: ButtonProps) {
  return (
    <button
      type={type}
      className={cn(
        'inline-flex items-center justify-center gap-2 rounded-[6px] font-medium transition-colors active:translate-y-[0.5px]',
        variantClasses[variant],
        sizeClasses[size],
        className,
      )}
      {...props}
    />
  );
}
