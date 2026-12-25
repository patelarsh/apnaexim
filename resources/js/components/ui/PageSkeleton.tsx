import { cn } from '@/lib/utils';

export function PageSkeleton({ rows = 6, className }: { rows?: number; className?: string }) {
  return (
    <div
      className={cn('space-y-4', className)}
      aria-busy="true"
      aria-label="Loading content"
    >
      {/* Header skeleton */}
      <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div className="space-y-2 w-full sm:w-2/5">
          <div className="ae-skeleton h-3 w-20 rounded" />
          <div className="ae-skeleton h-5 w-48 rounded" />
          <div className="ae-skeleton h-3 w-64 max-w-full rounded" />
        </div>
        <div className="flex gap-2">
          <div className="ae-skeleton h-9 w-24 rounded-lg" />
          <div className="ae-skeleton h-9 w-28 rounded-lg" />
        </div>
      </div>

      {/* Table / Card list skeleton */}
      <div className="rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] p-4 shadow-[var(--shadow-card)] space-y-3">
        <div className="ae-skeleton h-4 w-full rounded opacity-70" />
        {Array.from({ length: rows }).map((_, i) => (
          <div key={i} className="grid grid-cols-4 gap-3 pt-2 border-t border-[var(--color-border)]">
            <div className="ae-skeleton h-4 rounded" />
            <div className="ae-skeleton h-4 rounded" />
            <div className="ae-skeleton h-4 rounded" />
            <div className="ae-skeleton h-4 w-2/3 justify-self-end rounded" />
          </div>
        ))}
      </div>
    </div>
  );
}
