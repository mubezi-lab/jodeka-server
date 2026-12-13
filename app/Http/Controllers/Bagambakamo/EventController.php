<?php

namespace App\Http\Controllers\Bagambakamo;

use App\Http\Controllers\Controller;
use App\Models\Bagambakamo\Event;
use App\Models\Bagambakamo\Expense;
use App\Models\Bagambakamo\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function store(Request $request)
    {
        /*
        |--------------------------------------------------------------------------
        | KEEP EXISTING INDIVIDUAL EVENTS WORKING
        |--------------------------------------------------------------------------
        |
        | Older forms that omit the new fields remain individual, direct events.
        |
        */

        $scope = $request->input('beneficiary_scope', 'individual');
        $source = $request->input('balance_source', 'event');

        $validated = $request->validate([
            'beneficiary_scope' => [
                'sometimes',
                'required',
                Rule::in(['individual', 'group']),
            ],
            'balance_source' => [
                'sometimes',
                'required',
                Rule::in(['event', 'expenses']),
            ],
            'member_id' => [
                Rule::requiredIf($scope === 'individual'),
                'nullable',
                'integer',
                Rule::exists('bagambakamo_members', 'id'),
            ],
            'recipient_member_id' => [
                'nullable',
                'integer',
                Rule::exists('bagambakamo_members', 'id'),
            ],
            'type' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],
            'contribution_per_member' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],
            'event_date' => [
                'required',
                'date',
            ],
            'expense_ids' => [
                Rule::requiredIf($source === 'expenses'),
                'array',
                'min:1',
            ],
            'expense_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('bagambakamo_expenses', 'id'),
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | CREATE THE EVENT AND ITS LINKS IN ONE TRANSACTION
        |--------------------------------------------------------------------------
        |
        | A group event supported by existing expenses is for reporting and
        | member debts; it is NOT a second cash withdrawal.
        |
        */

        DB::transaction(function () use ($validated, $scope, $source) {
            $expenseIds = $source === 'expenses'
                ? array_map('intval', $validated['expense_ids'] ?? [])
                : [];

            if ($source === 'expenses') {
                /*
                | Lock expense records while checking that they are not already
                | linked to another event. The pivot table has a UNIQUE expense_id
                | constraint as an additional safeguard against concurrent requests.
                */

                $expenses = Expense::query()
                    ->whereIn('id', $expenseIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($expenses->count() !== count($expenseIds)) {
                    throw ValidationException::withMessages([
                        'expense_ids' => 'One or more selected expenses no longer exist.',
                    ]);
                }

                $alreadyLinked = DB::table('bagambakamo_event_expenses')
                    ->whereIn('expense_id', $expenseIds)
                    ->exists();

                if ($alreadyLinked) {
                    throw ValidationException::withMessages([
                        'expense_ids' => 'One or more selected expenses already belong to an event.',
                    ]);
                }

                $expenseCents = $expenses->sum(
                    fn (Expense $expense) => (int) round(((float) $expense->amount) * 100)
                );

                $eventCents = (int) round(((float) $validated['amount']) * 100);

                if ($expenseCents !== $eventCents) {
                    throw ValidationException::withMessages([
                        'amount' => 'Event amount must equal the total of the selected expenses.',
                    ]);
                }
            }

            /*
            | Snapshot group beneficiaries at the event date. Members who joined
            | after that date are excluded from this historic event. A null join
            | date is treated as an existing legacy member.
            */

            $groupMemberIds = collect();

            if ($scope === 'group') {
                $groupMemberIds = Member::query()
                    ->where(function ($query) use ($validated) {
                        $query->whereNull('join_date')
                            ->orWhereDate('join_date', '<=', $validated['event_date']);
                    })
                    ->orderBy('id')
                    ->pluck('id');

                if ($groupMemberIds->isEmpty()) {
                    throw ValidationException::withMessages([
                        'beneficiary_scope' => 'No members were eligible on the event date.',
                    ]);
                }
            }

            $event = Event::create([
                'member_id' => $scope === 'individual'
                    ? $validated['member_id']
                    : null,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'contribution_per_member' => $validated['contribution_per_member'],
                'event_date' => $validated['event_date'],
                'beneficiary_scope' => $scope,
                'balance_source' => $source,
                'description' => $validated['description'] ?? null,
                'recipient_member_id' => $validated['recipient_member_id'] ?? null,
            ]);

            if ($source === 'expenses') {
                $event->expenses()->attach($expenseIds);
            }

            if ($scope === 'group') {
                $now = now();

                $debts = $groupMemberIds->map(
                    fn ($memberId) => [
                        'event_id' => $event->id,
                        'member_id' => $memberId,
                        'amount' => $validated['contribution_per_member'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                )->all();

                DB::table('bagambakamo_event_member_debts')->insert($debts);
            }
        });

        return back()->with(
            'success',
            $scope === 'group'
                ? 'Group event and member debts recorded successfully.'
                : 'Event added successfully'
        );
    }
}
