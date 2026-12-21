<?php

declare(strict_types=1);

namespace App\Modules\Identity\Controllers;

use App\Models\User;
use App\Modules\Identity\Mail\TransactionalLinkMail;
use App\Modules\Identity\Services\TotpService;
use App\Support\AuditLogger;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final readonly class AuthController
{
    public function __construct(
        private TotpService $totp,
        private AuditLogger $audit,
        private TenantContext $context,
    ) {}

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'company_name' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:200', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $now = now('UTC');
            $tenantId = (string) Str::uuid7();
            $orgId = (string) Str::uuid7();
            $trialDays = (int) config('billing.default_trial_days', 14);
            $slug = Str::slug($validated['company_name']).'-'.strtolower(Str::random(6));

            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'password' => $validated['password'], // Argon2id via HASH_DRIVER=argon2id
            ]);

            DB::table('tenants')->insert([
                'id' => $tenantId,
                'slug' => $slug,
                'status' => 'trial',
                'data_region' => 'oci-in',
                'trial_ends_at' => $now->copy()->addDays($trialDays),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Set PostgreSQL RLS context for the newly created tenant so subsequent inserts pass WITH CHECK.
            $this->context->set(
                tenantId: $tenantId,
                organizationId: $orgId,
                actorUserId: (string) $user->id,
            );

            try {
                DB::table('organizations')->insert([
                    'id' => $orgId,
                    'tenant_id' => $tenantId,
                    'legal_name' => $validated['company_name'],
                    'country_code' => 'IN',
                    'default_currency' => 'INR',
                    'timezone' => 'Asia/Kolkata',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $membershipId = (string) Str::uuid7();
                DB::table('memberships')->insert([
                    'id' => $membershipId,
                    'tenant_id' => $tenantId,
                    'user_id' => $user->id,
                    'status' => 'active',
                    'is_external_partner' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $ownerRoleId = DB::table('roles')
                    ->whereNull('tenant_id')
                    ->where('slug', 'owner')
                    ->where('scope', 'organization')
                    ->value('id');

                if ($ownerRoleId) {
                    DB::table('membership_roles')->insert([
                        'tenant_id' => $tenantId,
                        'membership_id' => $membershipId,
                        'role_id' => $ownerRoleId,
                    ]);
                }

                $trialPlanId = DB::table('subscription_plans')->where('code', 'trial')->value('id');
                if ($trialPlanId) {
                    DB::table('subscriptions')->insert([
                        'id' => (string) Str::uuid7(),
                        'tenant_id' => $tenantId,
                        'plan_id' => $trialPlanId,
                        'gateway_provider' => 'razorpay',
                        'status' => 'trial',
                        'billing_cycle' => 'monthly',
                        'trial_ends_at' => $now->copy()->addDays($trialDays),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $this->audit->record(
                    action: 'tenant.registered',
                    resourceType: 'tenant',
                    resourceId: $tenantId,
                    after: ['slug' => $slug, 'plan' => 'trial'],
                    tenantId: $tenantId,
                    actorUserId: (string) $user->id,
                );
            } finally {
                $this->context->clear();
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $this->recordActiveSession($request, (string) $user->id);
        $this->sendVerificationEmail($user);

        return redirect()->route('onboarding.show')->with('success', 'Workspace created. A verification link has been sent to your email.');
    }

    public function verifyEmail(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        if (! hash_equals(sha1($user->email), $hash)) {
            abort(403, 'Invalid verification link.');
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now('UTC')])->save();
            $this->audit->record(
                action: 'auth.email_verified',
                resourceType: 'user',
                resourceId: (string) $user->id,
                actorUserId: (string) $user->id,
            );
        }

        return redirect()->route('dashboard')->with('success', 'Email address verified.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->email_verified_at !== null) {
            return redirect()->route('dashboard')->with('success', 'Your email address is already verified.');
        }

        $this->sendVerificationEmail($user);

        return back()->with('success', 'Verification email sent.');
    }

    public function sendPasswordResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']]);
        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user !== null) {
            $plainToken = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                ['token' => Hash::make($plainToken), 'created_at' => now('UTC')],
            );

            $resetUrl = route('password.reset', ['token' => $plainToken, 'email' => $email]);
            Mail::to($email)->send(new TransactionalLinkMail(
                mailSubject: 'Reset your ApnaExim password',
                heading: 'Password reset request',
                bodyText: 'Use the link below to choose a new password for your ApnaExim account. This link expires in 60 minutes.',
                actionLabel: 'Reset password',
                actionUrl: $resetUrl,
            ));
        }

        // Always return generic confirmation to avoid email enumeration.
        return back()->with('success', 'If an account matches that email, a password reset link has been sent.');
    }

    public function showResetPassword(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $email = strtolower(trim($validated['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if ($record === null || ! Hash::check($validated['token'], (string) $record->token) || now('UTC')->subMinutes(60)->greaterThan($record->created_at)) {
            throw ValidationException::withMessages([
                'email' => ['This password reset link is invalid or has expired.'],
            ]);
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill(['password' => $validated['password']])->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        // Revoke existing active sessions after password reset.
        DB::table('user_sessions')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now('UTC')]);

        $this->audit->record(
            action: 'auth.password_reset',
            resourceType: 'user',
            resourceId: (string) $user->id,
            actorUserId: (string) $user->id,
        );

        return redirect()->route('login')->with('success', 'Password updated. Sign in with your new password.');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $emailNormalized = strtolower($credentials['email']);
        $throttleKey = 'login:'.hash('sha256', $emailNormalized.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->logLoginEvent(null, $emailNormalized, 'locked', $request);

            throw ValidationException::withMessages([
                'email' => ["Too many sign-in attempts. Try again in {$seconds} seconds."],
            ]);
        }

        if (! Auth::attempt(['email' => $emailNormalized, 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 300);
            $this->logLoginEvent(null, $emailNormalized, 'invalid_credentials', $request);

            throw ValidationException::withMessages([
                'email' => ['The email or password is incorrect.'],
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill([
            'last_login_at' => now('UTC'),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->logLoginEvent((string) $user->id, $emailNormalized, 'success', $request);
        $this->recordActiveSession($request, (string) $user->id);

        if ($user->totp_confirmed_at !== null) {
            return redirect()->route('mfa.challenge');
        }

        if ($user->is_platform_staff) {
            return redirect()->route('mfa.setup');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showMfaSetup(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $secret = $request->session()->get('pending_totp_secret');

        if (! is_string($secret) || $secret === '') {
            $secret = $this->totp->generateSecret();
            $request->session()->put('pending_totp_secret', $secret);
        }

        return Inertia::render('Auth/MfaSetup', [
            'secret' => $secret,
            'provisioning_uri' => $this->totp->provisioningUri($secret, $user->email),
            'already_enabled' => $user->totp_confirmed_at !== null,
        ]);
    }

    public function confirmMfaSetup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $secret = $request->session()->get('pending_totp_secret');
        if (! is_string($secret) || ! $this->totp->verify($secret, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => ['Invalid 6-digit verification code. Check your authenticator clock and try again.'],
            ]);
        }

        /** @var User $user */
        $user = $request->user();
        $recoveryCodes = $this->totp->generateRecoveryCodes(8);

        DB::transaction(function () use ($user, $secret, $recoveryCodes): void {
            $user->forceFill([
                'totp_secret_encrypted' => Crypt::encryptString($secret),
                'totp_confirmed_at' => now('UTC'),
            ])->save();

            DB::table('mfa_recovery_codes')->where('user_id', $user->id)->delete();
            foreach ($recoveryCodes as $code) {
                DB::table('mfa_recovery_codes')->insert([
                    'id' => (string) Str::uuid7(),
                    'user_id' => $user->id,
                    'code_hash' => Hash::make($code),
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);
            }
        });

        $request->session()->forget('pending_totp_secret');
        $request->session()->put('mfa_verified_at', now('UTC')->toIso8601String());

        $this->audit->record(
            action: 'auth.mfa_enabled',
            resourceType: 'user',
            resourceId: (string) $user->id,
            actorUserId: (string) $user->id,
        );

        return redirect()->route('settings.security')
            ->with('success', 'Two-factor authentication enabled.')
            ->with('recovery_codes', $recoveryCodes);
    }

    public function showMfaChallenge(): Response
    {
        return Inertia::render('Auth/MfaChallenge');
    }

    public function verifyMfaChallenge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:16'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $input = trim($validated['code']);
        $verified = false;

        if ($user->totp_secret_encrypted !== null && preg_match('/^\d{6}$/', $input) === 1) {
            $secret = Crypt::decryptString($user->totp_secret_encrypted);
            $verified = $this->totp->verify($secret, $input);
        }

        if (! $verified) {
            $codes = DB::table('mfa_recovery_codes')
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->get();

            foreach ($codes as $row) {
                if (Hash::check(strtoupper($input), (string) $row->code_hash)) {
                    DB::table('mfa_recovery_codes')->where('id', $row->id)->update(['used_at' => now('UTC')]);
                    $verified = true;
                    break;
                }
            }
        }

        if (! $verified) {
            $this->logLoginEvent((string) $user->id, $user->email, 'mfa_failed', $request);
            throw ValidationException::withMessages([
                'code' => ['Verification code or recovery code is invalid.'],
            ]);
        }

        $request->session()->put('mfa_verified_at', now('UTC')->toIso8601String());

        return redirect()->intended($user->is_platform_staff ? route('admin.overview') : route('dashboard'));
    }

    private function recordActiveSession(Request $request, string $userId): void
    {
        $sessionHash = hash('sha256', $request->session()->getId());
        $now = now('UTC');

        DB::table('user_sessions')->updateOrInsert(
            ['session_id_hash' => $sessionHash],
            [
                'id' => (string) Str::uuid7(),
                'user_id' => $userId,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
                'last_seen_at' => $now,
                'revoked_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );
    }

    private function sendVerificationEmail(User $user): void
    {
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now('UTC')->addMinutes(60),
            ['id' => (string) $user->id, 'hash' => sha1($user->email)],
        );

        Mail::to($user->email)->send(new TransactionalLinkMail(
            mailSubject: 'Verify your ApnaExim email address',
            heading: 'Verify your email address',
            bodyText: 'Confirm your email address to complete your ApnaExim account setup. This link expires in 60 minutes.',
            actionLabel: 'Verify email',
            actionUrl: $verifyUrl,
        ));
    }

    private function logLoginEvent(?string $userId, string $email, string $outcome, Request $request): void
    {
        DB::table('login_events')->insert([
            'id' => (string) Str::uuid7(),
            'user_id' => $userId,
            'email_hash' => hash('sha256', strtolower($email)),
            'outcome' => $outcome,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'occurred_at' => now('UTC'),
        ]);
    }
}
