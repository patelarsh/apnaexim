<?php

declare(strict_types=1);

namespace App\Modules\Documents\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Client for the isolated, zero-egress Headless Chromium PDF worker container.
 */
final class PdfRendererClient
{
    public function sanitizeHtml(string $html): string
    {
        // Defense-in-depth before HTML enters Chromium (JS execution & outbound network are also disabled in worker).
        $clean = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $clean = preg_replace('/<(iframe|object|embed|applet)\b[^>]*>.*?<\/\1>/is', '', $clean) ?? $clean;
        $clean = preg_replace('/<(iframe|object|embed|applet)\b[^>]*\/?>/is', '', $clean) ?? $clean;
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;

        return $clean;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function render(string $html, array $options = []): string
    {
        $url = rtrim((string) config('documents.pdf_worker_url', 'http://pdf-worker:3000'), '/').'/render';
        $token = (string) config('documents.pdf_worker_token', '');

        $req = Http::timeout(40)->accept('application/pdf');
        if ($token !== '') {
            $req = $req->withHeaders(['X-Pdf-Worker-Token' => $token]);
        }

        $response = $req->post($url, [
            'html' => $this->sanitizeHtml($html),
            'paper_format' => (string) ($options['paper_format'] ?? 'A4'),
            'landscape' => (bool) ($options['landscape'] ?? false),
            'display_header_footer' => (bool) ($options['display_header_footer'] ?? true),
            'header_html' => isset($options['header_html']) ? $this->sanitizeHtml((string) $options['header_html']) : null,
            'footer_html' => isset($options['footer_html']) ? $this->sanitizeHtml((string) $options['footer_html']) : null,
            'margin_top_in' => $options['margin_top_in'] ?? 0.50,
            'margin_bottom_in' => $options['margin_bottom_in'] ?? 0.55,
            'margin_left_in' => $options['margin_left_in'] ?? 0.40,
            'margin_right_in' => $options['margin_right_in'] ?? 0.40,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('PDF worker returned HTTP '.$response->status().': '.substr($response->body(), 0, 240));
        }

        $binary = $response->body();
        if (! str_starts_with($binary, '%PDF-')) {
            throw new RuntimeException('PDF worker response is not a valid PDF binary.');
        }

        return $binary;
    }
}
