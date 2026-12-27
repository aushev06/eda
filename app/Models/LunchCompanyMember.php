<?php

namespace App\Models;

use App\Models\Concerns\HasLunchSelections;
use Database\Factories\LunchCompanyMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LunchCompanyMember extends Model
{
    /** @use HasFactory<LunchCompanyMemberFactory> */
    use HasFactory, HasLunchSelections;

    protected $fillable = [
        'lunch_company_id',
        'customer_id',
        'reminded_for',
    ];

    protected function casts(): array
    {
        return [
            'reminded_for' => 'immutable_date',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(LunchCompany::class, 'lunch_company_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
