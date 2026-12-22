<?php

namespace App\Models;

use Database\Factories\GoExpenseMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoExpenseMember extends Model
{
    /** @use HasFactory<GoExpenseMemberFactory> */
    use HasFactory;

    protected $fillable = [
        'go_trip_id',
        'name',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(GoTrip::class, 'go_trip_id');
    }

    public function paidExpenses(): HasMany
    {
        return $this->hasMany(GoSharedExpense::class, 'paid_by_member_id');
    }

    public function sharedExpenses(): BelongsToMany
    {
        return $this->belongsToMany(
            GoSharedExpense::class,
            'go_shared_expense_member',
            'go_expense_member_id',
            'go_shared_expense_id',
        );
    }
}
