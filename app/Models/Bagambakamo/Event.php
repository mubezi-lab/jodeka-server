<?php

namespace App\Models\Bagambakamo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Event extends Model
{
    protected $table = 'bagambakamo_events';

    protected $fillable = [
        'member_id',
        'type',
        'amount',
        'contribution_per_member',
        'event_date',
        'beneficiary_scope',
        'balance_source',
        'description',
        'recipient_member_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'contribution_per_member' => 'decimal:2',
        'event_date' => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | INDIVIDUAL EVENT BENEFICIARY
    |--------------------------------------------------------------------------
    |
    | Existing relationship retained for individual events.
    |
    */

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /*
    |--------------------------------------------------------------------------
    | MONEY RECIPIENT
    |--------------------------------------------------------------------------
    |
    | Member who received the money through M-Koba.
    | This member is not necessarily the event beneficiary.
    |
    */

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(
            Member::class,
            'recipient_member_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | LINKED EXPENSES
    |--------------------------------------------------------------------------
    |
    | Multiple expenses can fund one group event.
    | For example: 22,000 + 12,000 + 198,000 = 232,000.
    |
    */

    public function expenses(): BelongsToMany
    {
        return $this->belongsToMany(
            Expense::class,
            'bagambakamo_event_expenses',
            'event_id',
            'expense_id'
        )->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | GROUP EVENT BENEFICIARIES AND DEBTS
    |--------------------------------------------------------------------------
    |
    | Each beneficiary has an individually recorded debt.
    |
    */

    public function beneficiaries(): BelongsToMany
    {
        return $this->belongsToMany(
            Member::class,
            'bagambakamo_event_member_debts',
            'event_id',
            'member_id'
        )
        ->withPivot('amount')
        ->withTimestamps();
    }
}
