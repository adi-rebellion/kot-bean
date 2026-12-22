<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoExpenseMember extends Model
{
    protected $fillable = [
        'name',
    ];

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
