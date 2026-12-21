import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/States';
import { AppShell } from '@/layouts/AppShell';

export default function SettingsOrganization() {
  return (
    <AppShell
      title="Organization profile"
      breadcrumbs={[{ label: 'Settings' }, { label: 'Organization' }]}
    >
      <Head title="Organization Settings" />
      <EmptyState
        title="Manage legal entity details in onboarding"
        description="Use the onboarding wizard to update company legal name, address, GSTIN/IEC/PAN/AD code format fields, currency, and Incoterm defaults."
        action={
          <div className="flex flex-wrap items-center gap-2">
            <Link href="/onboarding">
              <Button size="sm">Edit organization profile</Button>
            </Link>
            <Link href="/settings/document-branding">
              <Button size="sm" variant="secondary">Document branding &amp; PDFs</Button>
            </Link>
          </div>
        }
      />
    </AppShell>
  );
}
