<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds configurable plan records (pricing intentionally null until finalized by Spaceon).
 * Never hardcode commercial pricing or limits inside application code.
 */
final class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now('UTC');
        $plans = [
            ['code' => 'trial', 'name' => 'Free Trial', 'sort_order' => 1, 'limits' => ['users.max' => '3', 'branches.max' => '1', 'documents.monthly' => '25']],
            ['code' => 'starter', 'name' => 'Starter', 'sort_order' => 2, 'limits' => ['users.max' => '5', 'branches.max' => '1', 'documents.monthly' => '100']],
            ['code' => 'professional', 'name' => 'Professional', 'sort_order' => 3, 'limits' => ['users.max' => '15', 'branches.max' => '3', 'documents.monthly' => '500']],
            ['code' => 'business', 'name' => 'Business', 'sort_order' => 4, 'limits' => ['users.max' => '50', 'branches.max' => '10', 'documents.monthly' => '2500']],
            ['code' => 'enterprise', 'name' => 'Enterprise', 'sort_order' => 5, 'limits' => ['users.max' => 'unlimited', 'branches.max' => 'unlimited', 'documents.monthly' => 'unlimited']],
        ];

        foreach ($plans as $planData) {
            $plan = DB::table('subscription_plans')->where('code', $planData['code'])->first();
            $planId = $plan?->id ?? (string) Str::uuid7();

            if ($plan === null) {
                DB::table('subscription_plans')->insert([
                    'id' => $planId,
                    'code' => $planData['code'],
                    'name' => $planData['name'],
                    'description' => 'Configurable commercial tier (set pricing via Super Admin before launch).',
                    'monthly_price' => null,
                    'annual_price' => null,
                    'currency_code' => 'INR',
                    'is_active' => true,
                    'is_public' => $planData['code'] !== 'trial',
                    'sort_order' => $planData['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($planData['limits'] as $key => $val) {
                $exists = DB::table('plan_entitlements')
                    ->where('plan_id', $planId)
                    ->where('feature_key', $key)
                    ->exists();

                if (! $exists) {
                    DB::table('plan_entitlements')->insert([
                        'id' => (string) Str::uuid7(),
                        'plan_id' => $planId,
                        'feature_key' => $key,
                        'value_type' => $val === 'unlimited' ? 'unlimited' : 'integer',
                        'value' => $val,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
}
