import { CheckCircle2, Info, ShieldAlert, X } from 'lucide-react';
import { useCallback, useState } from 'react';
import { cn } from '@/lib/utils';

export type ToastTone = 'info' | 'success' | 'error';

export interface ToastItem {
  id: number;
  message: string;
  tone: ToastTone;
}

let nextToastId = 1;

export function useToast(defaultDurationMs = 3800) {
  const [toasts, setToasts] = useState<ToastItem[]>([]);

  const dismiss = useCallback((id: number) => {
    setToasts((prev) => prev.filter((t) => t.id !== id));
  }, []);

  const push = useCallback(
    (message: string, tone: ToastTone = 'info') => {
      const id = nextToastId++;
      setToasts((prev) => [...prev.slice(-3), { id, message, tone }]);
      window.setTimeout(() => {
        setToasts((prev) => prev.filter((t) => t.id !== id));
      }, defaultDurationMs);
    },
    [defaultDurationMs],
  );

  return { toasts, push, dismiss };
}

export function ToastRegion({
  toasts,
  onDismiss,
}: {
  toasts: readonly ToastItem[];
  onDismiss: (id: number) => void;
}) {
  if (toasts.length === 0) return null;

  return (
    <div
      aria-live="polite"
      className="fixed bottom-20 lg:bottom-5 right-4 z-50 flex flex-col gap-2 max-w-sm w-[calc(100vw-2rem)]"
    >
      {toasts.map((toast) => {
        const Icon =
          toast.tone === 'success'
            ? CheckCircle2
            : toast.tone === 'error'
              ? ShieldAlert
              : Info;
        return (
          <div
            key={toast.id}
            role={toast.tone === 'error' ? 'alert' : 'status'}
            className={cn(
              'flex items-center gap-2.5 rounded-xl border px-3.5 py-3 text-[13px] font-medium shadow-lg bg-[var(--color-surface)] text-[var(--color-text)]',
              toast.tone === 'success' && 'border-[var(--color-success)]/40',
              toast.tone === 'error' && 'border-[var(--color-error)]/40',
              toast.tone === 'info' && 'border-[var(--color-border)]',
            )}
          >
            <Icon
              className={cn(
                'h-4 w-4 shrink-0',
                toast.tone === 'success' && 'text-[var(--color-success)]',
                toast.tone === 'error' && 'text-[var(--color-error)]',
                toast.tone === 'info' && 'text-[var(--color-accent)]',
              )}
              aria-hidden="true"
            />
            <span className="flex-1 min-w-0">{toast.message}</span>
            <button
              type="button"
              onClick={() => onDismiss(toast.id)}
              aria-label="Dismiss notification"
              className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-[var(--color-text-muted)] hover:bg-[var(--color-surface-subtle)]"
            >
              <X className="h-3.5 w-3.5" aria-hidden="true" />
            </button>
          </div>
        );
      })}
    </div>
  );
}
