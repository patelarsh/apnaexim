import { AlertTriangle, Inbox } from 'lucide-react';
import type { ReactNode } from 'react';

export function EmptyState({
  title,
  description,
  action,
}: {
  title: string;
  description: string;
  action?: ReactNode;
}) {
  return (
    <div className="flex flex-col items-start gap-2 border border-[var(--color-border)] bg-[var(--color-surface)] p-6 rounded-[8px]">
      <div className="flex items-center gap-2 text-[var(--color-text)]">
        <Inbox className="h-4 w-4 text-[var(--color-text-muted)]" aria-hidden="true" />
        <h3 className="text-[15px] font-semibold">{title}</h3>
      </div>
      <p className="max-w-xl text-[13px] text-[var(--color-text-muted)]">{description}</p>
      {action ? <div className="pt-2">{action}</div> : null}
    </div>
  );
}

export function ErrorState({
  title,
  description,
  requestId,
  action,
}: {
  title: string;
  description: string;
  requestId?: string;
  action?: ReactNode;
}) {
  return (
    <div
      role="alert"
      className="flex flex-col items-start gap-2 border border-[var(--color-error)] bg-[var(--color-surface)] p-6 rounded-[8px]"
    >
      <div className="flex items-center gap-2 text-[var(--color-error)]">
        <AlertTriangle className="h-4 w-4 shrink-0" aria-hidden="true" />
        <h3 className="text-[15px] font-semibold">{title}</h3>
      </div>
      <p className="max-w-xl text-[13px] text-[var(--color-text)]">{description}</p>
      {requestId ? (
        <p className="text-[12px] text-[var(--color-text-muted)] tabular-nums">
          Reference: {requestId}
        </p>
      ) : null}
      {action ? <div className="pt-2">{action}</div> : null}
    </div>
  );
}

export function SkeletonRow() {
  return (
    <div className="h-10 w-full animate-pulse rounded-[4px] bg-[var(--color-surface-subtle)]" aria-hidden="true" />
  );
}
