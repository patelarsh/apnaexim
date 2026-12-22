import { Head, router, useForm } from '@inertiajs/react';
import { Eye, Palette, RotateCcw, Save } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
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

const COLOR_PRESETS = [
  { name: 'Trade Navy & Teal', primary: '#102B46', accent: '#087F70' },
  { name: 'Executive Slate & Gold', primary: '#1E293B', accent: '#B45309' },
  { name: 'Royal Indigo & Amber', primary: '#1E3A8A', accent: '#D97706' },
  { name: 'Forest Emerald & Copper', primary: '#064E3B', accent: '#C24100' },
  { name: 'Deep Burgundy & Graphite', primary: '#4C1D24', accent: '#334155' },
] as const;

const A4_WIDTH_PX = 794;
const A4_HEIGHT_PX = 1123;

export default function DocumentBranding({ branding, families }: Props) {
  const [previewTemplate, setPreviewTemplate] = useState('commercial_invoice');
  const [previewHtml, setPreviewHtml] = useState('');
  const [previewLoading, setPreviewLoading] = useState(false);
  const [localLogoUri, setLocalLogoUri] = useState<string | null>(null);
  const [localStampUri, setLocalStampUri] = useState<string | null>(null);
  const [localSigUri, setLocalSigUri] = useState<string | null>(null);
  const previewContainerRef = useRef<HTMLDivElement>(null);
  const [sheetScale, setSheetScale] = useState(0.58);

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

  const handleFilePreview = (
    file: File | null,
    field: 'logo_file' | 'stamp_file' | 'signature_file',
    setUri: (uri: string | null) => void,
  ) => {
    form.setData(field, file);
    if (!file) {
      setUri(null);
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      if (typeof reader.result === 'string') {
        setUri(reader.result);
      }
    };
    reader.readAsDataURL(file);
  };

  useEffect(() => {
    const el = previewContainerRef.current;
    if (!el || typeof ResizeObserver === 'undefined') return;
    const updateScale = () => {
      const w = el.clientWidth;
      if (w > 0) {
        setSheetScale(Math.min(1, w / A4_WIDTH_PX));
      }
    };
    updateScale();
    const obs = new ResizeObserver(updateScale);
    obs.observe(el);
    return () => obs.disconnect();
  }, []);

  const previewQuery = useMemo(() => {
    const params = new URLSearchParams({
      family: form.data.document_template_family,
      template: previewTemplate,
      primary_color: form.data.brand_primary_color,
      accent_color: form.data.brand_accent_color,
      logo_placement: form.data.logo_placement,
      signatory_name: form.data.signatory_name,
      signatory_designation: form.data.signatory_designation,
      header_text: form.data.document_header_text,
      footer_text: form.data.document_footer_text,
      declaration_text: form.data.document_declaration_text,
      show_stamp: form.data.show_stamp_on_documents ? '1' : '0',
      show_signature: form.data.show_signature_on_documents ? '1' : '0',
    });
    return `/settings/document-branding/preview?${params.toString()}`;
  }, [
    form.data.document_template_family,
    previewTemplate,
    form.data.brand_primary_color,
    form.data.brand_accent_color,
    form.data.logo_placement,
    form.data.signatory_name,
    form.data.signatory_designation,
    form.data.document_header_text,
    form.data.document_footer_text,
    form.data.document_declaration_text,
    form.data.show_stamp_on_documents,
    form.data.show_signature_on_documents,
  ]);

  useEffect(() => {
    let active = true;
    const timer = window.setTimeout(() => {
      setPreviewLoading(true);
      fetch(previewQuery, { headers: { Accept: 'text/html' } })
        .then((res) => (res.ok ? res.text() : ''))
        .then((html) => {
          if (active && html) setPreviewHtml(html);
        })
        .catch(() => {})
        .finally(() => {
          if (active) setPreviewLoading(false);
        });
    }, 180);
    return () => {
      active = false;
      window.clearTimeout(timer);
    };
  }, [previewQuery]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    form.post('/settings/document-branding', { forceFormData: true });
  };

  const displayLogo = localLogoUri ?? branding.logo_data_uri;
  const displayStamp = localStampUri ?? branding.stamp_data_uri;
  const displaySig = localSigUri ?? branding.signature_data_uri;

  return (
    <AppShell
      title="Document Branding"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Document Branding' }]}
    >
      <Head title="Document Branding — ApnaExim" />

      <div className="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <form onSubmit={submit} className="xl:col-span-6 space-y-5">
          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-lg p-4 shadow-[var(--shadow-card)] space-y-4">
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
                    className={`text-left p-3 rounded-md border transition-colors ${
                      selected
                        ? 'border-[var(--color-accent)] bg-[var(--color-bg)] ring-1 ring-[var(--color-accent)]'
                        : 'border-[var(--color-border)] hover:bg-[var(--color-surface-subtle)]'
                    }`}
                  >
                    <div className="text-[13px] font-semibold">{fam.name}</div>
                    <div className="text-[11px] text-[var(--color-text-muted)] mt-1">{fam.desc}</div>
                  </button>
                );
              })}
            </div>

            {/* Curated Color Palettes */}
            <div className="space-y-2 pt-1">
              <div className="flex items-center gap-1.5 text-[12px] font-medium text-[var(--color-text-muted)]">
                <Palette className="h-3.5 w-3.5 text-[var(--color-accent)]" />
                <span>Curated corporate color combinations</span>
              </div>
              <div className="flex flex-wrap gap-2">
                {COLOR_PRESETS.map((preset) => {
                  const isCurrent =
                    form.data.brand_primary_color.toUpperCase() === preset.primary &&
                    form.data.brand_accent_color.toUpperCase() === preset.accent;
                  return (
                    <button
                      key={preset.name}
                      type="button"
                      onClick={() => {
                        form.setData((prev) => ({
                          ...prev,
                          brand_primary_color: preset.primary,
                          brand_accent_color: preset.accent,
                        }));
                      }}
                      className={`inline-flex items-center gap-2 rounded-md border px-2.5 py-1.5 text-[11.5px] font-medium transition-colors ${
                        isCurrent
                          ? 'border-[var(--color-accent)] bg-[var(--color-bg)] text-[var(--color-text)]'
                          : 'border-[var(--color-border)] bg-[var(--color-surface)] text-[var(--color-text-muted)] hover:text-[var(--color-text)]'
                      }`}
                    >
                      <span className="inline-flex items-center -space-x-1">
                        <span className="h-3.5 w-3.5 rounded-full border border-white" style={{ backgroundColor: preset.primary }} />
                        <span className="h-3.5 w-3.5 rounded-full border border-white" style={{ backgroundColor: preset.accent }} />
                      </span>
                      <span>{preset.name}</span>
                    </button>
                  );
                })}
              </div>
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
                  className="w-full h-9 px-2.5 rounded-md border border-[var(--color-border-control)] bg-[var(--color-surface)] text-[13px]"
                >
                  <option value="left">Left (Standard)</option>
                  <option value="center">Center</option>
                  <option value="right">Right</option>
                </select>
              </Field>
            </div>
          </section>

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-lg p-4 shadow-[var(--shadow-card)] space-y-4">
            <h2 className="text-[14px] font-semibold">Company logo, stamp &amp; signatory</h2>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <Field id="logo_file" label="Company logo (PNG, JPG, WebP, SVG)">
                {displayLogo ? (
                  <img
                    src={displayLogo}
                    alt="Company logo"
                    className="h-12 w-auto object-contain mb-2 border border-[var(--color-border)] rounded p-1.5 bg-white"
                  />
                ) : null}
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  onChange={(e) => handleFilePreview(e.target.files?.[0] ?? null, 'logo_file', setLocalLogoUri)}
                  className="text-[12px] w-full"
                />
              </Field>
              <Field id="stamp_file" label="Company stamp (optional)">
                {displayStamp ? (
                  <img
                    src={displayStamp}
                    alt="Company stamp"
                    className="h-12 w-auto object-contain mb-2 border border-[var(--color-border)] rounded p-1.5 bg-white"
                  />
                ) : null}
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  onChange={(e) => handleFilePreview(e.target.files?.[0] ?? null, 'stamp_file', setLocalStampUri)}
                  className="text-[12px] w-full"
                />
              </Field>
              <Field id="signature_file" label="Authorized signature image">
                {displaySig ? (
                  <img
                    src={displaySig}
                    alt="Signature"
                    className="h-12 w-auto object-contain mb-2 border border-[var(--color-border)] rounded p-1.5 bg-white"
                  />
                ) : null}
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp,image/svg+xml"
                  onChange={(e) => handleFilePreview(e.target.files?.[0] ?? null, 'signature_file', setLocalSigUri)}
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

          <section className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-lg p-4 shadow-[var(--shadow-card)] space-y-3">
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
                className="w-full px-2.5 py-2 rounded-md border border-[var(--color-border-control)] bg-[var(--color-surface)] text-[13px]"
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
                <Save className="h-4 w-4 mr-1.5" />
                {form.processing ? 'Saving...' : 'Save branding settings'}
              </Button>
            </div>
          </section>
        </form>

        {/* 1:1 Scaled A4 Sheet Canvas Preview */}
        <section className="xl:col-span-6 xl:sticky xl:top-4 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-lg p-4 shadow-[var(--shadow-card)] space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 className="text-[14px] font-semibold flex items-center gap-1.5">
                <Eye className="h-4 w-4 text-[var(--color-accent)]" />
                <span>Live A4 Sheet Preview</span>
                {previewLoading ? (
                  <span className="text-[11px] font-normal text-[var(--color-text-muted)]">(Updating...)</span>
                ) : null}
              </h2>
              <p className="text-[11.5px] text-[var(--color-text-muted)]">
                Scaled 1:1 A4 preview ({Math.round(sheetScale * 100)}% zoom) — colors &amp; layout update live.
              </p>
            </div>
            <select
              value={previewTemplate}
              onChange={(e) => setPreviewTemplate(e.target.value)}
              aria-label="Preview template"
              className="h-8 px-2.5 rounded-md border border-[var(--color-border-control)] bg-[var(--color-surface)] text-[12px]"
            >
              <option value="commercial_invoice">Commercial Invoice</option>
              <option value="proforma_invoice">Proforma Invoice</option>
              <option value="quotation">Quotation</option>
              <option value="packing_list">Packing List</option>
              <option value="shipping_instructions">Shipping Instructions</option>
              <option value="purchase_order">Purchase Order</option>
            </select>
          </div>

          <div
            ref={previewContainerRef}
            className="w-full overflow-hidden rounded-md border border-[var(--color-border)] bg-slate-100 p-2"
            style={{ height: `${Math.round(A4_HEIGHT_PX * sheetScale) + 16}px` }}
          >
            <div
              className="bg-white shadow-md origin-top-left"
              style={{
                width: `${A4_WIDTH_PX}px`,
                height: `${A4_HEIGHT_PX}px`,
                transform: `scale(${sheetScale})`,
                padding: '28px 34px',
              }}
            >
              <iframe
                title="Document Branding Preview"
                srcDoc={previewHtml}
                sandbox=""
                className="w-full h-full border-0 bg-white"
              />
            </div>
          </div>
        </section>
      </div>
    </AppShell>
  );
}
