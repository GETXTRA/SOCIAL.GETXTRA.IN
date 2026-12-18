<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Test Plan',
            'slug' => fake()->unique()->slug(2),
            'price_monthly' => 99900,
            'price_yearly' => 999000,
            'currency' => 'INR',
            'trial_days' => 14,
            'features' => ['ai_studio'],
            'limits' => ['social_accounts' => 3, 'team_members' => 3, 'scheduled_posts' => 50, 'ai_credits' => 100, 'storage_mb' => 1024],
            'is_active' => true,
            'is_default' => true,
        ];
    }
}
