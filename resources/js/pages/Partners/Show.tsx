import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { Field, Input, Select } from '@/components/ui/Field';
import { StatusTag } from '@/components/ui/StatusTag';
import { AppShell } from '@/layouts/AppShell';
import { formatTimestamp } from '@/lib/utils';

interface PartnerDetail {
  id: string;
  company_name: string;
  legal_name: string | null;
  country_code: string;
  email: string | null;
  phone: string | null;
  tax_id: string | null;
  preferred_currency: string;
  payment_terms: string | null;
  lead_status: string;
  bank_last4: string | null;
}

export default function PartnersShow({
  partner,
  roles,
  contacts,
  addresses,
  activities,
  countries,
}: {
  partner: PartnerDetail;
  roles: string[];
  contacts: { id: string; full_name: string; designation: string | null; email: string | null; phone: string | null }[];
  addresses: { id: string; address_type: string; address_line: string; city: string | null; country_code: string }[];
  activities: { id: string; activity_type: string; summary: string; follow_up_on: string | null; created_at: string }[];
  countries: { code: string; name: string }[];
}) {
  const contactForm = useForm({ full_name: '', designation: '', email: '', phone: '', is_primary: false });
  const addrForm = useForm({ address_type: 'billing', address_line: '', city: '', state: '', postal_code: '', country_code: partner.country_code });
  const actForm = useForm({ activity_type: 'note', summary: '', follow_up_on: '' });

  return (
    <AppShell title={partner.company_name} breadcrumbs={[{ label: 'Partners', href: '/partners' }, { label: partner.company_name }]}>
      <Head title={partner.company_name} />

      <div className="flex flex-wrap gap-2 items-center">
        <StatusTag tone="success" label={partner.lead_status} />
        {roles.map((r) => <StatusTag key={r} label={r.replace(/_/g, ' ')} />)}
        {partner.bank_last4 ? <span className="text-[12px] text-[var(--color-text-muted-canvas)]">Bank masked: ****{partner.bank_last4}</span> : null}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section className="space-y-3">
          <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Contacts</h2>
          <ul className="divide-y divide-[var(--color-border)] border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
            {contacts.length === 0 ? <li className="p-4 text-[13px] text-[var(--color-text-muted)]">No contacts yet.</li> : contacts.map((c) => (
              <li key={c.id} className="p-3 text-[13px]">
                <p className="font-medium">{c.full_name} {c.designation ? `(${c.designation})` : ''}</p>
                <p className="text-[var(--color-text-muted)]">{[c.email, c.phone].filter(Boolean).join(' · ') || 'No contact info'}</p>
              </li>
            ))}
          </ul>
          <form onSubmit={(e) => { e.preventDefault(); contactForm.post(`/partners/${partner.id}/contacts`, { onSuccess: () => contactForm.reset() }); }} className="grid grid-cols-2 gap-2">
            <Input placeholder="Full name" aria-label="Contact name" value={contactForm.data.full_name} onChange={(e) => contactForm.setData('full_name', e.target.value)} required />
            <Input placeholder="Designation" aria-label="Contact designation" value={contactForm.data.designation} onChange={(e) => contactForm.setData('designation', e.target.value)} />
            <Input placeholder="Email" type="email" aria-label="Contact email" value={contactForm.data.email} onChange={(e) => contactForm.setData('email', e.target.value)} />
            <Input placeholder="Phone" aria-label="Contact phone" value={contactForm.data.phone} onChange={(e) => contactForm.setData('phone', e.target.value)} />
            <Button type="submit" size="sm">Add contact</Button>
          </form>
        </section>

        <section className="space-y-3">
          <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Addresses</h2>
          <ul className="divide-y divide-[var(--color-border)] border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
            {addresses.length === 0 ? <li className="p-4 text-[13px] text-[var(--color-text-muted)]">No addresses yet.</li> : addresses.map((a) => (
              <li key={a.id} className="p-3 text-[13px]">
                <p className="font-medium capitalize">{a.address_type}</p>
                <p className="text-[var(--color-text-muted)]">{a.address_line}{a.city ? `, ${a.city}` : ''} ({a.country_code})</p>
              </li>
            ))}
          </ul>
          <form onSubmit={(e) => { e.preventDefault(); addrForm.post(`/partners/${partner.id}/addresses`, { onSuccess: () => addrForm.reset('address_line', 'city', 'state', 'postal_code') }); }} className="grid grid-cols-2 gap-2">
            <Select aria-label="Address type" value={addrForm.data.address_type} onChange={(e) => addrForm.setData('address_type', e.target.value)}>
              <option value="billing">Billing</option>
              <option value="shipping">Shipping</option>
              <option value="registered">Registered</option>
              <option value="factory">Factory</option>
            </Select>
            <Select aria-label="Address country" value={addrForm.data.country_code} onChange={(e) => addrForm.setData('country_code', e.target.value)}>
              {countries.map((c) => <option key={c.code} value={c.code}>{c.name}</option>)}
            </Select>
            <div className="col-span-2">
              <Input placeholder="Street / building address" aria-label="Address line" value={addrForm.data.address_line} onChange={(e) => addrForm.setData('address_line', e.target.value)} required />
            </div>
            <Input placeholder="City" aria-label="City" value={addrForm.data.city} onChange={(e) => addrForm.setData('city', e.target.value)} />
            <Button type="submit" size="sm">Add address</Button>
          </form>
        </section>
      </div>

      <section className="space-y-3 max-w-3xl">
        <h2 className="text-[15px] font-semibold pb-2 border-b border-[var(--color-border)]">Activity timeline</h2>
        <form onSubmit={(e) => { e.preventDefault(); actForm.post(`/partners/${partner.id}/activities`, { onSuccess: () => actForm.reset('summary', 'follow_up_on') }); }} className="grid grid-cols-1 sm:grid-cols-4 gap-2 items-end">
          <Field id="act_type" label="Type">
            <Select id="act_type" value={actForm.data.activity_type} onChange={(e) => actForm.setData('activity_type', e.target.value)}>
              <option value="note">Note</option>
              <option value="call">Call</option>
              <option value="email">Email</option>
              <option value="meeting">Meeting</option>
              <option value="follow_up">Follow-up</option>
            </Select>
          </Field>
          <div className="sm:col-span-2">
            <Field id="act_sum" label="Summary" required>
              <Input id="act_sum" value={actForm.data.summary} onChange={(e) => actForm.setData('summary', e.target.value)} required />
            </Field>
          </div>
          <Button type="submit" size="sm">Log</Button>
        </form>
        <ul className="divide-y divide-[var(--color-border)] border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px]">
          {activities.length === 0 ? <li className="p-4 text-[13px] text-[var(--color-text-muted)]">No activities logged.</li> : activities.map((act) => (
            <li key={act.id} className="p-3 text-[13px] flex flex-wrap justify-between gap-2">
              <span><strong>{act.activity_type}:</strong> {act.summary}</span>
              <span className="text-[12px] text-[var(--color-text-muted)] tabular-nums">{formatTimestamp(act.created_at)}</span>
            </li>
          ))}
        </ul>
      </section>
    </AppShell>
  );
}
