<?php

namespace App\Services\Bagambakamo;

use App\Models\Bagambakamo\Contribution;
use App\Models\Bagambakamo\ContributionType;
use App\Models\Bagambakamo\Expense;
use App\Models\Bagambakamo\ExpenditureGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class ExpenditureGroups
{
    public function __construct(private EligibleExpenditureMembers $eligibleMembers) {}

    public function find(string $date, string $category): ?ExpenditureGroup
    {
        return ExpenditureGroup::query()
            ->whereDate('expense_date', $date)
            ->where('category_key', ExpenditureCategory::key($category))
            ->first();
    }

    /**
     * Must run inside the same DB transaction as the Expense / PendingTransaction.
     * Existing group obligations are NEVER repeated for later SMS withdrawals.
     */
    public function attachExpense(
        Expense $expense,
        string $category,
        ?float $expectedAmount = null,
        ?float $perMember = null
    ): ExpenditureGroup {
        $date = $expense->expense_date->format('Y-m-d');
        $key = ExpenditureCategory::key($category);
        if ($key === '') {
            throw ValidationException::withMessages(['category' => 'Expense category is required.']);
        }

        $group = ExpenditureGroup::query()
            ->whereDate('expense_date', $date)
            ->where('category_key', $key)
            ->lockForUpdate()
            ->first();

        if (! $group) {
            if ($expectedAmount === null || $expectedAmount <= 0 || $perMember === null || $perMember < 0) {
                throw ValidationException::withMessages([
                    'expected_amount' => 'Enter the approved total amount and a contribution amount (0 is allowed).',
                ]);
            }

            $group = ExpenditureGroup::create([
                'expense_date' => $date,
                'category' => trim($category),
                'category_key' => $key,
                'expected_amount' => $expectedAmount,
                'contribution_per_member' => $perMember,
            ]);
            $this->snapshotAndCharge($group);
        }

        $alreadyLinked = DB::table('bagambakamo_expenditure_group_expenses')
            ->where('expense_id', $expense->id)->exists();
        if ($alreadyLinked) {
            throw ValidationException::withMessages([
                'category' => 'This M-Koba expense has already been linked to expenditure.',
            ]);
        }

        $group->expenses()->attach($expense->id);
        return $group;
    }

    /**
     * Backfill real, already-recorded Expenses without recording money twice.
     * All expenses on this date with an equivalent category join one group.
     */
    public function groupRecordedExpenses(
        string $date,
        string $category,
        float $expectedAmount,
        float $perMember
    ): array {
        return DB::transaction(function () use ($date, $category, $expectedAmount, $perMember) {
            $key = ExpenditureCategory::key($category);
            $expenses = Expense::query()->whereDate('expense_date', $date)
                ->orderBy('id')->lockForUpdate()->get()
                ->filter(fn (Expense $expense) => ExpenditureCategory::key($expense->category) === $key);

            if ($expenses->isEmpty()) {
                throw ValidationException::withMessages(['category' => 'No recorded transactions match this date and category.']);
            }

            $group = $this->find($date, $category);
            $added = 0;
            foreach ($expenses as $expense) {
                if (DB::table('bagambakamo_expenditure_group_expenses')->where('expense_id', $expense->id)->exists()) {
                    continue;
                }
                if (Schema::hasTable('bagambakamo_event_expenses') && DB::table('bagambakamo_event_expenses')->where('expense_id', $expense->id)->exists()) {
                    throw ValidationException::withMessages(['category' => 'An expense is already assigned to an event.']);
                }
                if ($this->hasLegacyContribution($expense->id)) {
                    throw ValidationException::withMessages(['category' => 'An expense is already assigned to members through an older allocation.']);
                }
                $group = $this->attachExpense($expense, $category, $expectedAmount, $perMember);
                $added++;
            }
            if ($added === 0) {
                throw ValidationException::withMessages(['category' => 'All matching transactions have already been grouped.']);
            }

            return ['group' => $group->fresh(), 'added' => $added];
        }, 3);
    }

    private function hasLegacyContribution(int $expenseId): bool
    {
        return ContributionType::query()
            ->where('description', 'like', 'JODEKA_SHARED_EXPENSE:%')
            ->get(['description'])
            ->contains(function ($type) use ($expenseId) {
                $ids = explode(',', substr((string) $type->description, strlen('JODEKA_SHARED_EXPENSE:')));
                return in_array((string) $expenseId, $ids, true);
            });
    }

    private function snapshotAndCharge(ExpenditureGroup $group): void
    {
        $eligible = $this->eligibleMembers->onDate($group->expense_date->format('Y-m-d'));
        if ($eligible->isEmpty() && (float) $group->contribution_per_member > 0) {
            throw ValidationException::withMessages([
                'contribution_per_member' => 'No eligible members found on the expense date.',
            ]);
        }

        $perMember = (float) $group->contribution_per_member;
        $type = null;
        if ($perMember > 0) {
            $type = ContributionType::create([
                'name' => 'Expenditure: ' . mb_substr($group->category, 0, 180),
                'description' => 'JODEKA_EXPENDITURE_GROUP:' . $group->id,
            ]);
            $group->update(['contribution_type_id' => $type->id]);
        }

        foreach ($eligible as $member) {
            DB::table('bagambakamo_expenditure_group_members')->insert([
                'expenditure_group_id' => $group->id,
                'member_id' => $member['id'],
                'membership_type' => $member['type'],
                'amount_due' => $perMember,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($type !== null) {
                Contribution::create([
                    'member_id' => $member['id'],
                    'contribution_type_id' => $type->id,
                    'amount' => $perMember,
                    'contribution_month' => $group->expense_date->format('Y-m'),
                    'status' => 'pending',
                ]);
            }
        }
    }
}
