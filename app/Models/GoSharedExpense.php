<?php

namespace App\Models;

use Database\Factories\GoSharedExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class GoSharedExpense extends Model
{
    /** @use HasFactory<GoSharedExpenseFactory> */
    use HasFactory;

    protected $fillable = [
        'go_trip_id',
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

    public function trip(): BelongsTo
    {
        return $this->belongsTo(GoTrip::class, 'go_trip_id');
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
