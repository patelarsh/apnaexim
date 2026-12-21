<?php

declare(strict_types=1);

namespace App\Modules\Platform\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class PublicController
{
    public function home(): Response
    {
        $plans = DB::table('subscription_plans')
            ->where('is_active', true)
            ->where('is_public', true)
            ->orderBy('sort_order')
            ->limit(4)
            ->get(['code', 'name', 'monthly_price', 'annual_price', 'currency_code', 'trial_days'])
            ->all();

        return Inertia::render('Public/Home', [
            'plans' => $plans,
            'is_authenticated' => auth()->check(),
        ]);
    }

    public function features(?string $slug = null): Response
    {
        return Inertia::render('Public/Features', [
            'selectedSlug' => $slug,
        ]);
    }

    public function solutions(?string $slug = null): Response
    {
        return Inertia::render('Public/Solutions', [
            'selectedSlug' => $slug,
        ]);
    }

    public function pricing(): Response
    {
        $plans = DB::table('subscription_plans')
            ->where('is_active', true)
            ->where('is_public', true)
            ->orderBy('sort_order')
            ->get()
            ->all();

        $entitlements = DB::table('plan_entitlements')->get()->groupBy('plan_id')->toArray();

        $addons = DB::table('subscription_addons')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->all();

        return Inertia::render('Public/Pricing', [
            'plans' => $plans,
            'entitlements' => $entitlements,
            'addons' => $addons,
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('Public/About');
    }

    public function contact(): Response
    {
        return Inertia::render('Public/Contact');
    }

    public function submitInquiry(Request $request): RedirectResponse
    {
        // Honeypot spam trap: silently succeed for bots without persisting.
        if ((string) $request->input('website_url', '') !== '') {
            return back()->with('success', 'Thank you. Your inquiry has been received.');
        }

        $validated = $request->validate([
            'inquiry_type' => ['required', 'in:demo,sales,partnership,contact,support'],
            'full_name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:2000'],
            'privacy_consent' => ['accepted'],
        ]);

        $id = (string) Str::uuid7();
        DB::table('public_inquiries')->insert([
            'id' => $id,
            'inquiry_type' => $validated['inquiry_type'],
            'full_name' => $validated['full_name'],
            'company_name' => $validated['company_name'] ?? null,
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'country' => $validated['country'] ?? null,
            'message' => $validated['message'],
            'privacy_consent' => true,
            'status' => 'new',
            'ip_address' => $request->ip(),
            'created_at' => now('UTC'),
            'updated_at' => now('UTC'),
        ]);

        Mail::raw(
            "New ApnaExim {$validated['inquiry_type']} inquiry from {$validated['full_name']} ({$validated['email']}):\n\n{$validated['message']}",
            function ($msg) use ($validated): void {
                $msg->to((string) config('mail.from.address', 'hello@apnaexim.local'))
                    ->subject("ApnaExim Public Inquiry: {$validated['inquiry_type']}");
            }
        );

        return back()->with('success', 'Thank you. Your inquiry has been recorded for review.');
    }

    public function resources(): Response
    {
        return Inertia::render('Public/Resources');
    }

    public function legal(?string $slug = 'terms-of-service'): Response
    {
        return Inertia::render('Public/Legal', [
            'slug' => $slug ?? 'terms-of-service',
        ]);
    }

    public function robots(Request $request): HttpResponse
    {
        $host = strtolower($request->getHost());
        if (in_array($host, ['localhost', '127.0.0.1'], true) || app()->environment('local')) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $body = "User-agent: *\n"
            ."Disallow: /dashboard\n"
            ."Disallow: /admin\n"
            ."Disallow: /settings\n"
            ."Disallow: /portal\n"
            ."Disallow: /portals\n"
            ."Disallow: /api\n"
            ."Disallow: /documents/shared\n"
            .'Sitemap: '.url('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): HttpResponse
    {
        $urls = ['/', '/features', '/solutions', '/pricing', '/about', '/contact', '/resources', '/legal'];
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $path) {
            $xml .= '  <url><loc>'.htmlspecialchars(url($path), ENT_XML1)."</loc></url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
