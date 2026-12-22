<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class GoSharedExpense extends Model
{
    protected $fillable = [
        'description',
        'amount',
        'paid_by_member_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(GoExpenseMember::class, 'paid_by_member_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(
            GoExpenseMember::class,
            'go_shared_expense_member',
            'go_shared_expense_id',
            'go_expense_member_id',
        );
    }
}
