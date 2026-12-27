<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LunchCompanyFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LunchCompany extends Model
{
    /** @use HasFactory<LunchCompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'instructions',
        'manager_phone',
        'weekdays',
        'slot',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function (LunchCompany $company) {
            $company->invite_token ??= Str::lower(Str::random(32));
        });
    }

    protected function casts(): array
    {
        return [
            'weekdays' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(LunchCompanyMember::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function deliversOn(CarbonImmutable $date): bool
    {
        return in_array($date->dayOfWeekIso, array_map('intval', $this->weekdays), true);
    }

    public function isManagedBy(Customer $customer): bool
    {
        return $this->manager_phone !== null && $this->manager_phone === $customer->phone;
    }

    public function inviteUrl(): string
    {
        return route('lunch.join', $this->invite_token);
    }
}
