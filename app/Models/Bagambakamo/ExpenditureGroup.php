<?php

namespace App\Models\Bagambakamo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ExpenditureGroup extends Model
{
    protected $table = 'bagambakamo_expenditure_groups';

    protected $fillable = [
        'expense_date', 'category', 'category_key', 'expected_amount',
        'contribution_per_member', 'contribution_type_id',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'expected_amount' => 'decimal:2',
        'contribution_per_member' => 'decimal:2',
    ];

    public function expenses(): BelongsToMany
    {
        return $this->belongsToMany(
            Expense::class,
            'bagambakamo_expenditure_group_expenses',
            'expenditure_group_id',
            'expense_id'
        )->withTimestamps();
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(
            Member::class,
            'bagambakamo_expenditure_group_members',
            'expenditure_group_id',
            'member_id'
        )->withPivot(['membership_type', 'amount_due'])->withTimestamps();
    }

    public function contributionType(): BelongsTo
    {
        return $this->belongsTo(ContributionType::class, 'contribution_type_id');
    }
}
