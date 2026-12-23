<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

final class DocumentBrandingService
{
    /** @var list<string> */
    public const TEMPLATE_FAMILIES = [
        'classic_corporate',
        'premium_minimal',
        'international_trade',
    ];

    /** @var list<string> */
    public const LOGO_PLACEMENTS = [
        'left',
        'center',
        'right',
    ];

    /**
     * Returns white-label branding configuration & base64-inlined private assets for the tenant.
     * Never falls back to ApnaExim/Spaceon branding.
     *
     * @return array<string, mixed>
     */
    public function getForTenant(string $tenantId, ?string $familyOverride = null): array
    {
        /** @var array<string, mixed> $base */
        $base = Cache::remember("tenant:{$tenantId}:doc_branding", 30, function () use ($tenantId): array {
            $org = DB::table('organizations')->where('tenant_id', $tenantId)->first();
            if ($org === null) {
                return $this->defaults();
            }

            $disk = (string) config('documents.storage_disk', 's3_private');
            $logoUri = $this->loadPrivateDataUri($disk, $org->logo_object_key ?? null, $tenantId);
            $stampUri = $this->loadPrivateDataUri($disk, $org->stamp_object_key ?? null, $tenantId);
            $sigUri = $this->loadPrivateDataUri($disk, $org->signature_object_key ?? null, $tenantId);

            return [
                'legal_name' => (string) ($org->legal_name ?? ''),
                'trade_name' => $org->trade_name ?? null,
                'registered_address' => $org->registered_address ?? null,
                'factory_address' => $org->factory_address ?? null,
                'contact_email' => $org->contact_email ?? null,
                'contact_phone' => $org->contact_phone ?? null,
                'website' => $org->website ?? null,
                'gstin' => $org->gstin ?? null,
                'iec' => $org->iec ?? null,
                'pan' => $org->pan ?? null,
                'cin_llpin' => $org->cin_llpin ?? null,
                'ad_code' => $org->ad_code ?? null,
                'lut_number' => $org->lut_number ?? null,
                'rcmc_number' => $org->rcmc_number ?? null,
                'template_family' => in_array((string) ($org->document_template_family ?? ''), self::TEMPLATE_FAMILIES, true)
                    ? (string) $org->document_template_family
                    : 'international_trade',
                'primary_color' => $this->sanitizeHex((string) ($org->brand_primary_color ?? '#102B46'), '#102B46'),
                'accent_color' => $this->sanitizeHex((string) ($org->brand_accent_color ?? '#087F70'), '#087F70'),
                'logo_placement' => in_array((string) ($org->logo_placement ?? ''), self::LOGO_PLACEMENTS, true)
                    ? (string) $org->logo_placement
                    : 'left',
                'logo_data_uri' => $logoUri,
                'stamp_data_uri' => $stampUri,
                'signature_data_uri' => $sigUri,
                'has_logo' => $logoUri !== null,
                'has_stamp' => $stampUri !== null,
                'has_signature' => $sigUri !== null,
                'signatory_name' => $org->signatory_name ?? null,
                'signatory_designation' => $org->signatory_designation ?? null,
                'default_bank' => ($org->default_bank_name || $org->default_bank_account_number) ? [
                    'bank_name' => $org->default_bank_name ?? null,
                    'account_name' => $org->default_bank_account_name ?? null,
                    'account_number' => $org->default_bank_account_number ?? null,
                    'ifsc_swift' => $org->default_bank_ifsc_swift ?? null,
                    'branch' => $org->default_bank_branch ?? null,
                ] : null,
                'header_text' => $org->document_header_text ?? null,
                'footer_text' => $org->document_footer_text ?? null,
                'declaration_text' => $org->document_declaration_text ?? null,
                'show_stamp' => (bool) ($org->show_stamp_on_documents ?? true),
                'show_signature' => (bool) ($org->show_signature_on_documents ?? true),
            ];
        });

        if ($familyOverride !== null && in_array($familyOverride, self::TEMPLATE_FAMILIES, true)) {
            $base['template_family'] = $familyOverride;
        }

        return $base;
    }

    public function forgetCache(string $tenantId): void
    {
        Cache::forget("tenant:{$tenantId}:doc_branding");
    }

    /**
     * Validates, sanitizes (SVG script/external-ref stripping), and stores a private branding asset.
     */
    public function storeBrandingAsset(string $tenantId, string $assetType, UploadedFile $file): string
    {
        if (! in_array($assetType, ['logo', 'stamp', 'signature'], true)) {
            throw new InvalidArgumentException('Invalid branding asset type.');
        }

        $mime = (string) $file->getMimeType();
        $ext = strtolower($file->getClientOriginalExtension());
        $allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'];
        if (! in_array($mime, $allowedMimes, true)) {
            throw new InvalidArgumentException('Unsupported file type. Upload PNG, JPG, WebP, or sanitized SVG.');
        }

        $contents = (string) file_get_contents($file->getRealPath());
        if ($mime === 'image/svg+xml' || $ext === 'svg') {
            $contents = $this->sanitizeSvg($contents);
            $ext = 'svg';
        } elseif ($mime === 'image/png') {
            $ext = 'png';
        } elseif ($mime === 'image/webp') {
            $ext = 'webp';
        } else {
            $ext = 'jpg';
        }

        $disk = (string) config('documents.storage_disk', 's3_private');
        $objectKey = "tenants/{$tenantId}/branding/{$assetType}.{$ext}";

        Storage::disk($disk)->put($objectKey, $contents, [
            'visibility' => 'private',
            'ContentType' => $mime,
        ]);

        $column = match ($assetType) {
            'logo' => 'logo_object_key',
            'stamp' => 'stamp_object_key',
            'signature' => 'signature_object_key',
        };

        DB::table('organizations')
            ->where('tenant_id', $tenantId)
            ->update([
                $column => $objectKey,
                'updated_at' => now('UTC'),
            ]);

        $this->forgetCache($tenantId);

        return $objectKey;
    }

    public function sanitizeSvg(string $svg): string
    {
        $dom = new \DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $loaded || $dom->documentElement === null || strtolower($dom->documentElement->localName) !== 'svg') {
            throw new InvalidArgumentException('Invalid SVG file.');
        }

        $allowedTags = [
            'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line',
            'polyline', 'polygon', 'text', 'tspan', 'defs', 'lineargradient',
            'radialgradient', 'stop', 'clippath', 'title',
        ];

        $walk = static function (\DOMElement $el) use (&$walk, $allowedTags): void {
            $children = [];
            foreach ($el->childNodes as $child) {
                if ($child instanceof \DOMElement) {
                    $children[] = $child;
                }
            }
            foreach ($children as $child) {
                if (! in_array(strtolower($child->localName), $allowedTags, true)) {
                    $el->removeChild($child);

                    continue;
                }
                $walk($child);
            }

            $removeAttrs = [];
            if ($el->hasAttributes()) {
                foreach ($el->attributes as $attr) {
                    $name = strtolower($attr->nodeName);
                    $val = trim($attr->nodeValue ?? '');
                    if (str_starts_with($name, 'on') || $name === 'style' && str_contains(strtolower($val), 'url(')) {
                        $removeAttrs[] = $attr->nodeName;
                    } elseif (($name === 'href' || $name === 'xlink:href') && ! str_starts_with($val, '#')) {
                        $removeAttrs[] = $attr->nodeName;
                    }
                }
            }
            foreach ($removeAttrs as $attrName) {
                $el->removeAttribute($attrName);
            }
        };

        $walk($dom->documentElement);

        return (string) $dom->saveXML($dom->documentElement);
    }

    public function sanitizeHex(string $color, string $fallback): string
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', trim($color)) === 1 ? strtoupper(trim($color)) : $fallback;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        return [
            'legal_name' => '',
            'trade_name' => null,
            'registered_address' => null,
            'factory_address' => null,
            'contact_email' => null,
            'contact_phone' => null,
            'website' => null,
            'gstin' => null,
            'iec' => null,
            'pan' => null,
            'cin_llpin' => null,
            'ad_code' => null,
            'lut_number' => null,
            'rcmc_number' => null,
            'template_family' => 'international_trade',
            'primary_color' => '#102B46',
            'accent_color' => '#087F70',
            'logo_placement' => 'left',
            'logo_data_uri' => null,
            'stamp_data_uri' => null,
            'signature_data_uri' => null,
            'has_logo' => false,
            'has_stamp' => false,
            'has_signature' => false,
            'signatory_name' => null,
            'signatory_designation' => null,
            'default_bank' => null,
            'header_text' => null,
            'footer_text' => null,
            'declaration_text' => null,
            'show_stamp' => true,
            'show_signature' => true,
        ];
    }

    private function loadPrivateDataUri(string $disk, ?string $objectKey, string $tenantId): ?string
    {
        if (! is_string($objectKey) || $objectKey === '') {
            return null;
        }
        // Strict cross-tenant prefix guard
        if (! str_starts_with($objectKey, "tenants/{$tenantId}/")) {
            return null;
        }
        if (! Storage::disk($disk)->exists($objectKey)) {
            return null;
        }
        $bytes = (string) Storage::disk($disk)->get($objectKey);
        if ($bytes === '') {
            return null;
        }
        $ext = strtolower(pathinfo($objectKey, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => null,
        };
        if ($mime === null) {
            return null;
        }

        return "data:{$mime};base64,".base64_encode($bytes);
    }
}
