import { Head, router, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';

export default function AutomationIndex({
  imports = [],
  rules = [],
  tasks = [],
}: {
  imports?: Array<{ id: string; entity_type: string; file_name: string; valid_rows: number; error_rows: number; status: string }>;
  rules?: Array<{ id: string; name: string; trigger_event: string; action_type: string; is_enabled: boolean }>;
  tasks?: Array<{ id: string; title: string; priority: string; status: string; due_date: string | null }>;
}) {
  const ruleForm = useForm({ name: '', trigger_event: 'invoice.overdue', action_type: 'create_task' });
  const taskForm = useForm({ title: '', priority: 'medium', due_date: '' });

  return (
    <AppShell title="Migration, automation & team tasks" breadcrumbs={[{ label: 'Automation & Tasks' }]}>
      <Head title="Automation & Tasks" />
      <div className="space-y-5">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Workflow automation rules (loop-guarded)</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                ruleForm.post('/automation/rules', { onSuccess: () => ruleForm.reset('name') });
              }}
              className="grid grid-cols-1 sm:grid-cols-3 gap-2 text-[13px]"
            >
              <input
                type="text"
                required
                placeholder="Rule name"
                value={ruleForm.data.name}
                onChange={(e) => ruleForm.setData('name', e.target.value)}
                className="h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <select
                aria-label="Trigger event"
                value={ruleForm.data.trigger_event}
                onChange={(e) => ruleForm.setData('trigger_event', e.target.value)}
                className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="invoice.overdue">Invoice overdue</option>
                <option value="shipment.departing">Shipment departing</option>
                <option value="grn.received">Goods received</option>
                <option value="compliance.expiring">Compliance expiring</option>
              </select>
              <select
                aria-label="Action"
                value={ruleForm.data.action_type}
                onChange={(e) => ruleForm.setData('action_type', e.target.value)}
                className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="create_task">Create task</option>
                <option value="notify_role">Notify role</option>
                <option value="flag_review">Flag for review</option>
              </select>
              <div className="sm:col-span-3">
                <Button type="submit" size="sm">Create rule</Button>
              </div>
            </form>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {rules.map((r) => (
                <li key={r.id} className="py-1.5 flex items-center justify-between">
                  <span>{r.name} <span className="font-mono text-[var(--color-text-muted)]">({r.trigger_event})</span></span>
                  <StatusTag tone={r.is_enabled ? 'success' : 'neutral'} label={r.action_type} />
                </li>
              ))}
            </ul>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Operational tasks</h2>
            <form
              onSubmit={(e) => {
                e.preventDefault();
                taskForm.post('/automation/tasks', { onSuccess: () => taskForm.reset('title') });
              }}
              className="flex flex-wrap gap-2 text-[13px]"
            >
              <input
                type="text"
                required
                placeholder="Task title"
                value={taskForm.data.title}
                onChange={(e) => taskForm.setData('title', e.target.value)}
                className="flex-1 min-w-[160px] h-9 px-3 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              />
              <select
                aria-label="Priority"
                value={taskForm.data.priority}
                onChange={(e) => taskForm.setData('priority', e.target.value)}
                className="h-9 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)]"
              >
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
              </select>
              <Button type="submit" size="sm" variant="secondary">Add task</Button>
            </form>
            <ul className="divide-y divide-[var(--color-border)] text-[12px]">
              {tasks.map((t) => (
                <li key={t.id} className="py-1.5 flex items-center justify-between gap-2">
                  <span>{t.title}</span>
                  <div className="flex items-center gap-2">
                    <StatusTag tone={t.status === 'completed' ? 'success' : 'warning'} label={t.status} />
                    {t.status !== 'completed' && (
                      <Button size="sm" variant="secondary" onClick={() => router.post(`/automation/tasks/${t.id}/complete`)}>Done</Button>
                    )}
                  </div>
                </li>
              ))}
            </ul>
          </section>
        </div>

        <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] overflow-hidden">
          <div className="px-4 py-3 border-b border-[var(--color-border)]">
            <h2 className="text-[14px] font-semibold">Bulk migration &amp; import jobs</h2>
          </div>
          <table className="w-full text-left border-collapse text-[12px]">
            <thead className="border-b border-[var(--color-border)] bg-[var(--color-bg)]">
              <tr>
                <th className="py-2 px-3">Entity</th>
                <th className="py-2 px-3">File</th>
                <th className="py-2 px-3">Valid / Errors</th>
                <th className="py-2 px-3">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[var(--color-border)]">
              {imports.length === 0 ? (
                <tr><td colSpan={4} className="py-5 px-3 text-center text-[var(--color-text-muted)]">No bulk imports run yet.</td></tr>
              ) : imports.map((imp) => (
                <tr key={imp.id}>
                  <td className="py-2 px-3 font-mono">{imp.entity_type}</td>
                  <td className="py-2 px-3">{imp.file_name}</td>
                  <td className="py-2 px-3 tabular-nums">{imp.valid_rows} / {imp.error_rows}</td>
                  <td className="py-2 px-3"><StatusTag tone={imp.status === 'completed' ? 'success' : 'warning'} label={imp.status} /></td>
                </tr>
              ))}
            </tbody>
          </table>
        </section>
      </div>
    </AppShell>
  );
}
