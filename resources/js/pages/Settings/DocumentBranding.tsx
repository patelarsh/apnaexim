import { Head, router, useForm } from '@inertiajs/react';
import { Eye, RotateCcw, Save } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Field, Input } from '@/components/ui/Field';
import { AppShell } from '@/layouts/AppShell';

interface BrandingConfig {
  legal_name: string;
  template_family: 'classic_corporate' | 'premium_minimal' | 'international_trade';
  primary_color: string;
  accent_color: string;
  logo_placement: 'left' | 'center' | 'right';
  logo_data_uri: string | null;
  stamp_data_uri: string | null;
  signature_data_uri: string | null;
  signatory_name: string | null;
  signatory_designation: string | null;
  default_bank: {
    bank_name: string | null;
    account_name: string | null;
    account_number: string | null;
    ifsc_swift: string | null;
    branch: string | null;
  } | null;
  header_text: string | null;
  footer_text: string | null;
  declaration_text: string | null;
  show_stamp: boolean;
  show_signature: boolean;
}

interface FamilyOption {
  key: 'classic_corporate' | 'premium_minimal' | 'international_trade';
  name: string;
  desc: string;
}

interface Props {
  branding: BrandingConfig;
  families: FamilyOption[];
}

export default function DocumentBranding({ branding, families }: Props) {
  const [previewTemplate, setPreviewTemplate] = useState('commercial_invoice');
  const [previewHtml, setPreviewHtml] = useState('');
  const form = useForm<{
    document_template_family: BrandingConfig['template_family'];
    brand_primary_color: string;
    brand_accent_color: string;
    logo_placement: BrandingConfig['logo_placement'];
    signatory_name: string;
    signatory_designation: string;
    default_bank_name: string;
    default_bank_account_name: string;
    default_bank_account_number: string;
    default_bank_ifsc_swift: string;
    default_bank_branch: string;
    document_header_text: string;
    document_footer_text: string;
    document_declaration_text: string;
    show_stamp_on_documents: boolean;
    show_signature_on_documents: boolean;
    logo_file: File | null;
    stamp_file: File | null;
    signature_file: File | null;
  }>({
    document_template_family: branding.template_family,
    brand_primary_color: branding.primary_color,
    brand_accent_color: branding.accent_color,
    logo_placement: branding.logo_placement,
    signatory_name: branding.signatory_name ?? '',
    signatory_designation: branding.signatory_designation ?? '',
    default_bank_name: branding.default_bank?.bank_name ?? '',
    default_bank_account_name: branding.default_bank?.account_name ?? '',
    default_bank_account_number: branding.default_bank?.account_number ?? '',
    default_bank_ifsc_swift: branding.default_bank?.ifsc_swift ?? '',
    default_bank_branch: branding.default_bank?.branch ?? '',
    document_header_text: branding.header_text ?? '',
    document_footer_text: branding.footer_text ?? '',
    document_declaration_text: branding.declaration_text ?? '',
    show_stamp_on_documents: branding.show_stamp,
    show_signature_on_documents: branding.show_signature,
    logo_file: null,
    stamp_file: null,
    signature_file: null,
  });

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    form.post('/settings/document-branding', { forceFormData: true });
  };

  const previewUrl = `/settings/document-branding/preview?family=${form.data.document_template_family}&template=${previewTemplate}`;

  useEffect(() => {
    let active = true;
    fetch(previewUrl, { headers: { Accept: 'text/html' } })
      .then((res) => (res.ok ? res.text() : ''))
      .then((html) => {
        if (active && html) setPreviewHtml(html);
      })
      .catch(() => {});
    return () => {
      active = false;
    };
  }, [previewUrl]);

  return (
    <AppShell
      title="Document Branding"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Document Branding' }]}
    >
      <Head title="Document Branding" />

      <div className="grid grid-cols-1 xl:grid-cols-12 gap-5">
        <form onSubmit={submit} className="xl:col-span-7 space-y-5">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-4">
            <div className="flex items-center justify-between gap-2">
              <div>
                <h2 className="text-[14px] font-semibold">White-label template family</h2>
                <p className="text-[12px] text-[var(--color-text-muted)]">
                  All customer PDFs use your organization&apos;s branding only — never ApnaExim or Spaceon.
                </p>
              </div>
              <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => router.post('/settings/document-branding/reset')}
              >
                <RotateCcw className="h-3.5 w-3.5 mr-1" /> Restore defaults
              </Button>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-2.5">
              {families.map((fam) => {
                const selected = form.data.document_template_family === fam.key;
                return (
                  <button
                    key={fam.key}
                    type="button"
                    onClick={() => form.setData('document_template_family', fam.key)}
                    className={`text-left p-3 rounded-[6px] border transition-colors ${
                      selected
                        ? 'border-[var(--color-accent)] bg-[var(--color-bg)]'
                        : 'border-[var(--color-border)] hover:bg-[var(--color-surface-subtle)]'
                    }`}
                  >
                    <div className="text-[13px] font-semibold">{fam.name}</div>
                    <div className="text-[11px] text-[var(--color-text-muted)] mt-1">{fam.desc}</div>
                  </button>
                );
              })}
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <Field id="brand_primary_color" label="Primary brand color">
                <div className="flex items-center gap-2">
                  <input
                    type="color"
                    aria-label="Primary brand color"
                    value={form.data.brand_primary_color}
                    onChange={(e) => form.setData('brand_primary_color', e.target.value)}
                    className="h-9 w-11 rounded border border-[var(--color-border)] bg-transparent cursor-pointer"
                  />
                  <Input
                    value={form.data.brand_primary_color}
                    onChange={(e) => form.setData('brand_primary_color', e.target.value)}
                  />
                </div>
              </Field>
              <Field id="brand_accent_color" label="Accent color">
                <div className="flex items-center gap-2">
                  <input
                    type="color"
                    aria-label="Accent color"
                    value={form.data.brand_accent_color}
                    onChange={(e) => form.setData('brand_accent_color', e.target.value)}
                    className="h-9 w-11 rounded border border-[var(--color-border)] bg-transparent cursor-pointer"
                  />
                  <Input
                    value={form.data.brand_accent_color}
                    onChange={(e) => form.setData('brand_accent_color', e.target.value)}
                  />
                </div>
              </Field>
              <Field id="logo_placement" label="Logo placement">
                <select
                  value={form.data.logo_placement}
                  onChange={(e) =>
                    form.setData('logo_placement', e.target.value as BrandingConfig['logo_placement'])
                  }
                  className="w-full h-9 px-2.5 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px]"
                >
                  <option value="left">Left (Standard)</option>
                  <option value="center">Center</option>
                  <option value="right">Right</option>
                </select>
              </Field>
            </div>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-4">
            <h2 className="text-[14px] font-semibold">Company logo, stamp &amp; signatory</h2>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <Field id="logo_file" label="Company logo (PNG, JPG, WebP, SVG)">
                {branding.logo_data_uri && (
                  <img
                    src={branding.logo_data_uri}
                    alt="Company logo"
                    className="h-10 w-auto object-contain mb-2 border border-[var(--color-border)] rounded p-1 bg-white"
                  />
                )}
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  onChange={(e) => form.setData('logo_file', e.target.files?.[0] ?? null)}
                  className="text-[12px] w-full"
                />
              </Field>
              <Field id="stamp_file" label="Company stamp (optional)">
                {branding.stamp_data_uri && (
                  <img
                    src={branding.stamp_data_uri}
                    alt="Company stamp"
                    className="h-10 w-auto object-contain mb-2 border border-[var(--color-border)] rounded p-1 bg-white"
                  />
                )}
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  onChange={(e) => form.setData('stamp_file', e.target.files?.[0] ?? null)}
                  className="text-[12px] w-full"
                />
              </Field>
              <Field id="signature_file" label="Authorized signature image">
                {branding.signature_data_uri && (
                  <img
                    src={branding.signature_data_uri}
                    alt="Signature"
                    className="h-10 w-auto object-contain mb-2 border border-[var(--color-border)] rounded p-1 bg-white"
                  />
                )}
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  onChange={(e) => form.setData('signature_file', e.target.files?.[0] ?? null)}
                  className="text-[12px] w-full"
                />
              </Field>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <Field id="signatory_name" label="Authorized signatory name">
                <Input
                  value={form.data.signatory_name}
                  onChange={(e) => form.setData('signatory_name', e.target.value)}
                  placeholder="e.g., Rajesh Patel"
                />
              </Field>
              <Field id="signatory_designation" label="Signatory designation">
                <Input
                  value={form.data.signatory_designation}
                  onChange={(e) => form.setData('signatory_designation', e.target.value)}
                  placeholder="e.g., Director – Exports"
                />
              </Field>
            </div>

            <div className="flex flex-wrap gap-4 text-[13px]">
              <label className="inline-flex items-center gap-2 cursor-pointer">
                <input
                  type="checkbox"
                  checked={form.data.show_stamp_on_documents}
                  onChange={(e) => form.setData('show_stamp_on_documents', e.target.checked)}
                />
                Show company stamp when uploaded
              </label>
              <label className="inline-flex items-center gap-2 cursor-pointer">
                <input
                  type="checkbox"
                  checked={form.data.show_signature_on_documents}
                  onChange={(e) => form.setData('show_signature_on_documents', e.target.checked)}
                />
                Show authorized signatory block
              </label>
            </div>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
            <h2 className="text-[14px] font-semibold">Default bank account &amp; document text</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <Field id="default_bank_name" label="Bank name">
                <Input
                  value={form.data.default_bank_name}
                  onChange={(e) => form.setData('default_bank_name', e.target.value)}
                />
              </Field>
              <Field id="default_bank_account_name" label="Account holder name">
                <Input
                  value={form.data.default_bank_account_name}
                  onChange={(e) => form.setData('default_bank_account_name', e.target.value)}
                />
              </Field>
              <Field id="default_bank_account_number" label="Account number / IBAN">
                <Input
                  value={form.data.default_bank_account_number}
                  onChange={(e) => form.setData('default_bank_account_number', e.target.value)}
                />
              </Field>
              <Field id="default_bank_ifsc_swift" label="SWIFT / IFSC code">
                <Input
                  value={form.data.default_bank_ifsc_swift}
                  onChange={(e) => form.setData('default_bank_ifsc_swift', e.target.value)}
                />
              </Field>
            </div>
            <Field id="default_bank_branch" label="Bank branch">
              <Input
                value={form.data.default_bank_branch}
                onChange={(e) => form.setData('default_bank_branch', e.target.value)}
              />
            </Field>
            <Field id="document_header_text" label="Optional document header note">
              <Input
                value={form.data.document_header_text}
                onChange={(e) => form.setData('document_header_text', e.target.value)}
                placeholder="e.g., Export House | Spices Board Reg. No."
              />
            </Field>
            <Field id="document_declaration_text" label="Custom declaration">
              <textarea
                rows={2}
                value={form.data.document_declaration_text}
                onChange={(e) => form.setData('document_declaration_text', e.target.value)}
                className="w-full px-2.5 py-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[13px]"
              />
            </Field>
            <Field id="document_footer_text" label="Custom document footer">
              <Input
                value={form.data.document_footer_text}
                onChange={(e) => form.setData('document_footer_text', e.target.value)}
                placeholder="e.g., Subject to Ahmedabad jurisdiction"
              />
            </Field>

            <div className="pt-2 flex justify-end">
              <Button type="submit" disabled={form.processing}>
                <Save className="h-4 w-4 mr-1.5" /> Save branding settings
              </Button>
            </div>
          </section>
        </form>

        <section className="xl:col-span-5 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] p-4 space-y-3">
          <div className="flex items-center justify-between gap-2">
            <h2 className="text-[14px] font-semibold flex items-center gap-1.5">
              <Eye className="h-4 w-4 text-[var(--color-accent)]" /> Live sample preview
            </h2>
            <select
              value={previewTemplate}
              onChange={(e) => setPreviewTemplate(e.target.value)}
              className="h-8 px-2 rounded-[6px] border border-[var(--color-border)] bg-[var(--color-bg)] text-[12px]"
            >
              <option value="commercial_invoice">Commercial Invoice</option>
              <option value="proforma_invoice">Proforma Invoice</option>
              <option value="quotation">Quotation</option>
              <option value="packing_list">Packing List</option>
              <option value="shipping_instructions">Shipping Instructions</option>
              <option value="purchase_order">Purchase Order</option>
            </select>
          </div>
          <div className="border border-[var(--color-border)] rounded-[6px] overflow-hidden bg-white">
            <iframe
              title="Document Branding Preview"
              srcDoc={previewHtml}
              sandbox=""
              className="w-full h-[680px] border-0"
            />
          </div>
        </section>
      </div>
    </AppShell>
  );
}
