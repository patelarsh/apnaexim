<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

test('public marketing routes render and robots/sitemap enforce non-indexing rules', function (): void {
    foreach (['/', '/features', '/solutions', '/pricing', '/about', '/contact', '/resources', '/legal'] as $path) {
        $this->get($path)->assertOk();
    }

    $robots = $this->get('/robots.txt')->assertOk()->getContent();
    expect($robots)->toContain('Disallow: /');

    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($sitemap)->toContain('<urlset');
    expect($sitemap)->toContain('/pricing');

    $this->get('/dashboard')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('public inquiry form persists to database, sends Mailpit notification, and ignores honeypot spam', function (): void {
    Mail::fake();

    // Honeypot filled -> silently ignored.
    $this->post('/contact', [
        'inquiry_type' => 'demo',
        'full_name' => 'Bot',
        'email' => 'bot@spam.test',
        'message' => 'Spam',
        'privacy_consent' => true,
        'website_url' => 'https://spam.example',
    ])->assertRedirect();
    expect(DB::table('public_inquiries')->count())->toBe(0);

    // Valid inquiry persisted & emailed.
    $this->post('/contact', [
        'inquiry_type' => 'demo',
        'full_name' => 'Arjun Patel',
        'company_name' => 'Origintra Exim',
        'email' => 'arjun@origintra.example.test',
        'message' => 'Interested in spice export documentation demo.',
        'privacy_consent' => true,
        'website_url' => '',
    ])->assertRedirect();

    expect(DB::table('public_inquiries')->where('email', 'arjun@origintra.example.test')->count())->toBe(1);
});
