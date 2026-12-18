<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Starter plans. Prices are in paise (INR × 100). Safe to run repeatedly:
 * existing plans (matched by slug) are left untouched.
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'For creators and small businesses getting started.',
                'price_monthly' => 49900,
                'price_yearly' => 499000,
                'trial_days' => 14,
                'is_default' => true,
                'sort_order' => 1,
                'features' => ['ai_studio', 'analytics'],
                'limits' => ['social_accounts' => 3, 'team_members' => 1, 'scheduled_posts' => 60, 'ai_credits' => 100, 'storage_mb' => 1024],
            ],
            [
                'name' => 'Growth',
                'slug' => 'growth',
                'description' => 'For growing brands that need automation and a team.',
                'price_monthly' => 149900,
                'price_yearly' => 1499000,
                'trial_days' => 14,
                'is_featured' => true,
                'sort_order' => 2,
                'features' => ['ai_studio', 'analytics', 'inbox', 'workflows', 'approvals'],
                'limits' => ['social_accounts' => 10, 'team_members' => 5, 'scheduled_posts' => 500, 'ai_credits' => 1000, 'storage_mb' => 10240],
            ],
            [
                'name' => 'Agency',
                'slug' => 'agency',
                'description' => 'For agencies managing many clients under their own brand.',
                'price_monthly' => 399900,
                'price_yearly' => 3999000,
                'trial_days' => 14,
                'sort_order' => 3,
                'features' => array_keys(config('socialxtra.plan_features')),
                'limits' => ['social_accounts' => 50, 'team_members' => 25, 'scheduled_posts' => -1, 'ai_credits' => 5000, 'storage_mb' => 51200],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::firstOrCreate(['slug' => $plan['slug']], $plan + ['currency' => 'INR', 'is_active' => true]);
        }
    }
}
