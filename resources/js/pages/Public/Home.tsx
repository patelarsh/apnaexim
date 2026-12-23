import { Head, Link } from '@inertiajs/react';
import {
  ArrowRight,
  CheckCircle2,
  FileCheck2,
  Keyboard,
  Landmark,
  Layers,
  ShieldCheck,
  Ship,
} from 'lucide-react';
import { type ReactNode, useEffect, useRef, useState } from 'react';
import { LanguageSwitcher } from '@/components/ui/LanguageSwitcher';
import { PublicLayout } from '@/layouts/PublicLayout';
import { useLanguage } from '@/lib/i18n';

interface PlanPreview {
  code: string;
  name: string;
  monthly_price: string | null;
  annual_price: string | null;
  currency_code: string;
  trial_days: number;
}

const PIPELINE_STAGES = [
  {
    step: '01',
    title: 'Direct Quote, Costing & Margin Floor',
    summary: 'Price FOB, CIF, or DDP shipments in seconds with BigDecimal arithmetic, live currency conversion, and margin-floor alerts.',
    detail: 'Create quotations directly or convert customer inquiries without unnecessary upstream steps.',
    icon: Layers,
    preview: '/screenshots/phase6-2-dashboard.png',
    caption: 'Task-centric workspace with Quick Actions, Ctrl+K command palette, and live operational ledger.',
  },
  {
    step: '02',
    title: '41 White-Label Enterprise PDFs',
    summary: 'Generate Commercial Invoices, Proforma Invoices, and Packing Lists with your company logo, bank details, and signatory.',
    detail: 'Choose Classic Corporate, Premium Minimal, or International Trade — immutable SHA-256 archived in private storage.',
    icon: FileCheck2,
    preview: '/screenshots/phase6-2-branding.png',
    caption: 'Organization Document Branding with live preview and client-owned corporate templates.',
  },
  {
    step: '03',
    title: 'One Shipment, Multiple Documents',
    summary: 'Enter vessel, port, container, and seal details once to batch-generate Packing Lists, SLI, VGM, COO drafts, and Bank Letters.',
    detail: 'ISO 6346 container check-digits, partial shipments, and batch-to-supplier traceability built in.',
    icon: Ship,
    preview: '/screenshots/phase6-2-shipment-pack.png',
    caption: 'Centralized Shipment Document Pack sharing one source of truth across 10+ trade documents.',
  },
  {
    step: '04',
    title: 'Realization, e-BRC & Tally XML',
    summary: 'Track multi-currency AR/AP with maker-checker approvals, LC milestones, FIRC/e-BRC realization, and Tally XML voucher exports.',
    detail: 'Built with PostgreSQL FORCE RLS multi-tenant isolation and mandatory administrator MFA.',
    icon: Landmark,
    preview: '/screenshots/phase4-finance.png',
    caption: 'Operational Trade Finance: AR/AP allocations, FX snapshots, and realization tracking.',
  },
];

function RevealSection({ children, className = '' }: { children: ReactNode; className?: string }) {
  const ref = useRef<HTMLDivElement>(null);
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      setVisible(true);
      return;
    }
    const el = ref.current;
    if (!el) return;
    const obs = new IntersectionObserver(
      (entries) => {
        if (entries[0]?.isIntersecting) {
          setVisible(true);
          obs.disconnect();
        }
      },
      { threshold: 0.12 },
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, []);

  return (
    <div
      ref={ref}
      className={`transition-all duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] ${
        visible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-4'
      } ${className}`}
    >
      {children}
    </div>
  );
}

export default function PublicHome({
  plans = [],
}: {
  plans?: PlanPreview[];
}) {
  const [scrollY, setScrollY] = useState(0);
  const [scrollPercent, setScrollPercent] = useState(0);
  const [activeStage, setActiveStage] = useState(0);
  const [stageProgress, setStageProgress] = useState(0);
  const [selectedFamily, setSelectedFamily] = useState<'international_trade' | 'classic_corporate' | 'premium_minimal'>('international_trade');
  const { t } = useLanguage();
  const storyRef = useRef<HTMLElement>(null);

  useEffect(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced) return;

    let rafId = 0;
    const onScroll = () => {
      cancelAnimationFrame(rafId);
      rafId = requestAnimationFrame(() => {
        const y = window.scrollY;
        setScrollY(y);
        const docHeight = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
        setScrollPercent(Math.min(100, Math.max(0, (y / docHeight) * 100)));
        const el = storyRef.current;
        if (el) {
          const rect = el.getBoundingClientRect();
          const scrollable = Math.max(1, el.offsetHeight - window.innerHeight);
          const raw = Math.min(1, Math.max(0, -rect.top / scrollable));
          setStageProgress(raw);
          const idx = Math.min(PIPELINE_STAGES.length - 1, Math.floor(raw * PIPELINE_STAGES.length));
          setActiveStage(idx);
        }
      });
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    return () => {
      window.removeEventListener('scroll', onScroll);
      cancelAnimationFrame(rafId);
    };
  }, []);

  const heroRatio = Math.min(1, scrollY / 420);
  const heroEased = heroRatio * heroRatio * (3 - 2 * heroRatio);
  const heroTranslateY = (1 - heroEased) * 18;
  const heroRotateX = (1 - heroEased) * 4;
  const heroScale = 0.96 + heroEased * 0.04;

  const currentStage = PIPELINE_STAGES[activeStage] ?? PIPELINE_STAGES[0]!;

  return (
    <PublicLayout>
      <Head title="ApnaExim — Global Trade. Simplified.">
        <meta
          name="description"
          content="ApnaExim is an integrated export-import SaaS platform by Spaceon for white-label trade documentation, costing, shipments, inventory, operational finance, and Indian EXIM compliance."
        />
      </Head>

      {/* Scroll-Linked Reading Progress Bar */}
      <div
        aria-hidden="true"
        className="fixed top-0 left-0 z-50 h-[2px] bg-[var(--color-accent)] transition-[width] duration-75"
        style={{ width: `${scrollPercent.toFixed(1)}%` }}
      />

      {/* 1. Centered Editorial Hero + Scroll-Scrubbed 3D Product Stage (breaks 50/50 split) */}
      <section className="relative overflow-hidden border-b border-[var(--color-border)] bg-[var(--color-surface)]">
        <div className="max-w-5xl mx-auto px-4 sm:px-6 pt-14 pb-10 text-center space-y-5">
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full border border-[var(--color-border)] bg-[var(--color-bg)] text-[12px] text-[var(--color-text-muted)]">
            <Keyboard className="h-3.5 w-3.5 text-[var(--color-accent)]" />
            <span>A product by Spaceon · Tally-inspired keyboard workflow · 41 White-Label PDFs</span>
          </div>

          <h1
            className="text-[40px] sm:text-[54px] leading-[1.08] font-semibold tracking-tight text-[var(--color-text)]"
            style={{ fontFamily: 'var(--font-serif)' }}
          >
            {t('hero.title')}
          </h1>

          <p className="max-w-2xl mx-auto text-[16px] sm:text-[17px] leading-[1.6] text-[var(--color-text-muted)]">
            {t('hero.subtitle')}
          </p>

          <div className="flex flex-wrap items-center justify-center gap-3 pt-1">
            <Link
              href="/register"
              className="inline-flex items-center justify-center gap-2 h-10 px-5 rounded-[6px] text-[14px] font-medium bg-[var(--color-accent)] text-[var(--color-accent-fg)] shadow-xs hover:bg-[var(--color-accent-hover)] transition-colors"
            >
              <span>{t('cta.register')}</span>
              <ArrowRight className="h-4 w-4" />
            </Link>
            <Link
              href="/contact"
              className="inline-flex items-center justify-center h-10 px-5 rounded-[6px] text-[14px] font-medium border border-[var(--color-border-control)] bg-[var(--color-surface)] text-[var(--color-text)] hover:bg-[var(--color-surface-subtle)] transition-colors"
            >
              {t('cta.contact')}
            </Link>
            <LanguageSwitcher />
          </div>
        </div>

        <div className="max-w-6xl mx-auto px-4 sm:px-6 pb-14" style={{ perspective: '1200px' }}>
          <div
            className="border border-[var(--color-border)] rounded-xl overflow-hidden bg-[var(--color-surface)] shadow-[0_22px_55px_-15px_rgba(16,43,70,0.18)] transition-transform duration-75 ease-out will-change-transform"
            style={{ transform: `translateY(${heroTranslateY.toFixed(1)}px) rotateX(${heroRotateX.toFixed(2)}deg) scale(${heroScale.toFixed(4)})` }}
          >
            <div className="h-8 px-3 border-b border-[var(--color-border)] bg-[var(--color-bg)] flex items-center justify-between text-[11px] text-[var(--color-text-muted)]">
              <div className="flex items-center gap-1.5">
                <span className="h-2.5 w-2.5 rounded-full bg-[var(--color-border-control)]" />
                <span className="h-2.5 w-2.5 rounded-full bg-[var(--color-border-control)]" />
                <span className="h-2.5 w-2.5 rounded-full bg-[var(--color-border-control)]" />
              </div>
              <span className="font-mono">app.apnaexim.com / dashboard</span>
              <span className="font-mono text-[10px]">Ctrl+K · Alt+I</span>
            </div>
            <img
              src="/screenshots/phase6-2-dashboard.png"
              alt="ApnaExim Modern SaaS Clean workspace showing Quick Actions, live KPIs, and recent commercial invoices"
              className="w-full h-auto block"
              loading="eager"
            />
          </div>
        </div>
      </section>

      {/* 2. Scroll-Driven Narrative (One Continuous Trade Pipeline) */}
      <section ref={storyRef} className="relative bg-[var(--color-bg)] lg:min-h-[210vh] border-b border-[var(--color-border)]">
        <div className="lg:sticky lg:top-16 max-w-7xl mx-auto px-4 sm:px-6 py-14 lg:py-20">
          <div className="flex flex-wrap items-end justify-between gap-4 mb-8">
            <div>
              <p className="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-accent)]">
                {t('pipeline.eyebrow')}
              </p>
              <h2 className="text-[26px] sm:text-[30px] font-semibold tracking-tight mt-1" style={{ fontFamily: 'var(--font-serif)' }}>
                {t('pipeline.heading')}
              </h2>
            </div>
            <div className="hidden sm:flex items-center gap-2 text-[12px] font-mono text-[var(--color-text-muted)]">
              <span>Stage {currentStage.step} / 04</span>
              <div className="w-28 h-1.5 rounded-full bg-[var(--color-border)] overflow-hidden">
                <div
                  className="h-full bg-[var(--color-accent)] transition-[width] duration-150"
                  style={{ width: `${Math.max(12, Math.round(stageProgress * 100))}%` }}
                />
              </div>
            </div>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div className="lg:col-span-5 space-y-2.5">
              {PIPELINE_STAGES.map((st, idx) => {
                const Icon = st.icon;
                const active = idx === activeStage;
                return (
                  <button
                    key={st.step}
                    type="button"
                    onClick={() => setActiveStage(idx)}
                    className={`w-full text-left p-4 rounded-[6px] border transition-all ${
                      active
                        ? 'bg-[var(--color-surface)] border-[var(--color-accent)] shadow-xs'
                        : 'bg-transparent border-transparent hover:bg-[var(--color-surface)]/60'
                    }`}
                  >
                    <div className="flex items-start gap-3">
                      <span
                        className={`inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[4px] font-mono text-[11px] font-semibold ${
                          active ? 'bg-[var(--color-accent)] text-[var(--color-accent-fg)]' : 'bg-[var(--color-surface-subtle)] text-[var(--color-text-muted)]'
                        }`}
                      >
                        {st.step}
                      </span>
                      <div className="space-y-1">
                        <div className="flex items-center gap-2 text-[14px] font-semibold text-[var(--color-text)]">
                          <Icon className="h-3.5 w-3.5 text-[var(--color-accent)]" />
                          <span>{t(`pipeline.stage${idx + 1}`)}</span>
                        </div>
                        <p className="text-[13px] text-[var(--color-text-muted)] leading-[1.5]">{st.summary}</p>
                        {active && (
                          <p className="text-[12px] text-[var(--color-accent)] pt-0.5">{st.detail}</p>
                        )}
                      </div>
                    </div>
                  </button>
                );
              })}
            </div>

            <div className="lg:col-span-7">
              <div className="border border-[var(--color-border)] rounded-[8px] overflow-hidden bg-[var(--color-surface)] shadow-sm">
                <img
                  key={currentStage.preview}
                  src={currentStage.preview}
                  alt={currentStage.title}
                  className="w-full h-auto block transition-opacity duration-300"
                />
                <div className="px-4 py-3 border-t border-[var(--color-border)] bg-[var(--color-bg)] flex items-center justify-between gap-3 text-[12px] text-[var(--color-text-muted)]">
                  <span>{currentStage.caption}</span>
                  <span className="font-mono shrink-0">{currentStage.step} / 04</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* 3. Interactive Enterprise PDF Family Switcher (Input -> Output Slice) */}
      <section className="bg-[var(--color-surface)] border-b border-[var(--color-border)]">
        <RevealSection className="max-w-7xl mx-auto px-4 sm:px-6 py-16 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div className="lg:col-span-5 space-y-5">
            <p className="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-accent)]">
              White-Label Corporate PDFs
            </p>
            <h2 className="text-[26px] sm:text-[30px] font-semibold tracking-tight leading-[1.2]" style={{ fontFamily: 'var(--font-serif)' }}>
              Documents that carry your brand, not ours
            </h2>
            <p className="text-[14px] text-[var(--color-text-muted)] leading-[1.6]">
              Upload your company logo, stamp, authorized signatory, and bank details once. Every Commercial Invoice, Packing List, and Shipping Instruction uses IBM Plex corporate typography and your selected template family.
            </p>

            <div className="space-y-2">
              {(
                [
                  ['international_trade', 'International Trade', 'ICC/UN-aligned structured grid with HS codes, weights, and routing matrix.'],
                  ['classic_corporate', 'Classic Corporate', 'Formal IBM Plex Serif headings with double-rule borders and framed blocks.'],
                  ['premium_minimal', 'Premium Minimal', 'Executive whitespace with hairline dividers and restrained accent rules.'],
                ] as const
              ).map(([key, title, desc]) => (
                <button
                  key={key}
                  type="button"
                  onClick={() => setSelectedFamily(key)}
                  className={`w-full text-left p-3 rounded-[6px] border transition-colors ${
                    selectedFamily === key
                      ? 'border-[var(--color-accent)] bg-[var(--color-bg)]'
                      : 'border-[var(--color-border)] hover:bg-[var(--color-surface-subtle)]'
                  }`}
                >
                  <div className="text-[13px] font-semibold flex items-center justify-between">
                    <span>{title}</span>
                    {selectedFamily === key && <CheckCircle2 className="h-4 w-4 text-[var(--color-accent)]" />}
                  </div>
                  <div className="text-[12px] text-[var(--color-text-muted)] mt-0.5">{desc}</div>
                </button>
              ))}
            </div>
          </div>

          <div className="lg:col-span-7">
            <div className="border border-[var(--color-border)] rounded-[8px] overflow-hidden bg-[var(--color-bg)] p-4 space-y-2.5">
              <div className="flex items-center justify-between text-[12px]">
                <span className="font-semibold text-[var(--color-text)]">
                  Active Preview Family: {selectedFamily.replace('_', ' ').replace(/\b\w/g, (c) => c.toUpperCase())}
                </span>
                <span className="font-mono text-[11px] text-[var(--color-accent)]">IBM Plex · A4 Print-Ready</span>
              </div>
              <div className="border border-[var(--color-border)] rounded-[6px] overflow-hidden bg-[var(--color-surface)] shadow-xs">
                <img
                  src="/screenshots/phase6-2-branding.png"
                  alt={`ApnaExim Document Branding preview showing ${selectedFamily} template configuration`}
                  className="w-full h-auto block"
                  loading="lazy"
                />
              </div>
            </div>
          </div>
        </RevealSection>
      </section>

      {/* 4. Security & Configurable Plans (Zero Fabricated Claims) */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-16 space-y-12">
        <RevealSection className="grid grid-cols-1 md:grid-cols-3 gap-6 border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[8px] divide-y md:divide-y-0 md:divide-x divide-[var(--color-border)]">
          <div className="p-6 space-y-2">
            <ShieldCheck className="h-5 w-5 text-[var(--color-accent)]" />
            <h3 className="text-[15px] font-semibold">PostgreSQL FORCE RLS</h3>
            <p className="text-[13px] text-[var(--color-text-muted)] leading-[1.55]">
              Row-level tenant isolation across business records, private MinIO storage, and isolated Buyer/Supplier/Forwarder portals.
            </p>
          </div>
          <div className="p-6 space-y-2">
            <Keyboard className="h-5 w-5 text-[var(--color-accent)]" />
            <h3 className="text-[15px] font-semibold">Keyboard-First Speed</h3>
            <p className="text-[13px] text-[var(--color-text-muted)] leading-[1.55]">
              Navigate via Ctrl+K, Alt+I, Alt+M, and G+key sequences, with Tally-style Enter-to-next-field inside transaction editors.
            </p>
          </div>
          <div className="p-6 space-y-2">
            <FileCheck2 className="h-5 w-5 text-[var(--color-accent)]" />
            <h3 className="text-[15px] font-semibold">Immutable Finalized PDFs</h3>
            <p className="text-[13px] text-[var(--color-text-muted)] leading-[1.55]">
              Every finalized document preserves its data, branding snapshot, and SHA-256 hash — later logo updates never alter history.
            </p>
          </div>
        </RevealSection>

        {plans.length > 0 && (
          <RevealSection className="space-y-5">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <h2 className="text-[24px] font-semibold" style={{ fontFamily: 'var(--font-serif)' }}>
                Configurable subscription plans
              </h2>
              <Link href="/pricing" className="text-[13px] font-medium text-[var(--color-accent)] hover:underline">
                View full plan comparison →
              </Link>
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              {plans.map((p) => (
                <div key={p.code} className="border border-[var(--color-border)] bg-[var(--color-surface)] rounded-[6px] p-4 space-y-2">
                  <div className="font-semibold text-[15px]">{p.name}</div>
                  <div className="text-[18px] font-semibold font-mono tabular-nums">
                    {p.monthly_price ? `${p.currency_code} ${p.monthly_price}/mo` : 'Configurable / Contact Sales'}
                  </div>
                  <div className="text-[12px] text-[var(--color-text-muted)]">{p.trial_days}-day trial available</div>
                </div>
              ))}
            </div>
          </RevealSection>
        )}
      </section>
    </PublicLayout>
  );
}
