<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'description', 'price_monthly', 'price_yearly', 'currency',
        'trial_days', 'features', 'limits', 'is_active', 'is_default', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'limits' => 'array',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'is_featured' => 'boolean',
            'price_monthly' => 'integer',
            'price_yearly' => 'integer',
            'trial_days' => 'integer',
        ];
    }

    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public static function defaultPlan(): ?self
    {
        return static::where('is_default', true)->where('is_active', true)->first()
            ?? static::active()->first();
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features ?? [], true);
    }

    public function limit(string $key): int
    {
        return (int) ($this->limits[$key] ?? 0);
    }

    public function formattedPrice(string $period = 'monthly'): string
    {
        $amount = $period === 'yearly' ? $this->price_yearly : $this->price_monthly;

        if ($amount === 0) {
            return __('Free');
        }

        $symbol = match ($this->currency) {
            'INR' => '₹',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            default => $this->currency.' ',
        };

        $value = $amount / 100;

        return $symbol.(fmod($value, 1.0) === 0.0 ? number_format($value) : number_format($value, 2));
    }
}
