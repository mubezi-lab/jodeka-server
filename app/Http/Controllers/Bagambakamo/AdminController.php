<?php

namespace App\Http\Controllers\Bagambakamo;

use App\Http\Controllers\Controller;
use App\Models\Bagambakamo\Event;
use App\Models\Bagambakamo\Expense;
use App\Models\Bagambakamo\Member;
use App\Models\Bagambakamo\Payment;
use App\Models\Bagambakamo\PendingTransaction;
use App\Models\Bagambakamo\ExpenditureGroup;
use App\Services\Bagambakamo\EligibleExpenditureMembers;
use App\Services\Bagambakamo\ExpenditureCategory;
use App\Services\Bagambakamo\ExpenditureGroups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    public function index(Request $request, EligibleExpenditureMembers $eligible, ExpenditureGroups $groups)
    {
        // Reuse this existing authenticated dashboard route for member preview.
        // Fetches member names only when Admin presses View Members.
        if ($request->has('expenditure_preview_date')) {
            $params = $request->validate([
                'expenditure_preview_date' => ['required', 'date'],
                'expenditure_preview_category' => ['required', 'string', 'max:255'],
            ]);
            $date = $params['expenditure_preview_date'];
            $category = $params['expenditure_preview_category'];
            $group = $groups->find($date, $category);
            if ($group) {
                $members = $group->members()->orderBy('full_name')->get()
                    ->map(fn ($member) => [
                        'id' => (int) $member->id,
                        'name' => $member->full_name,
                        'type' => $member->pivot->membership_type,
                    ])->values();
            } else {
                $members = $eligible->onDate($date);
            }

            $matching = Expense::whereDate('expense_date', $date)->get()
                ->filter(fn ($expense) => ExpenditureCategory::key($expense->category) === ExpenditureCategory::key($category));

            return response()->json([
                'members' => $members,
                'member_count' => $members->count(),
                'existing_group' => $group !== null,
                'category' => $group?->category,
                'expected_amount' => $group?->expected_amount,
                'contribution_per_member' => $group?->contribution_per_member,
                'recorded_amount' => round((float) $matching->sum('amount'), 2),
                'recorded_transactions' => $matching->count(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | MEMBERS AND PAYMENTS
        |--------------------------------------------------------------------------
        */

        $totalMembers = Member::withSum('payments', 'amount')
            ->having('payments_sum_amount', '>=', 80000)
            ->count();

        $totalPayments = Payment::sum('amount');

        $monthlyPayments = Payment::whereYear('payment_date', now()->year)
            ->whereMonth('payment_date', now()->month)
            ->sum('amount');

        /*
        |--------------------------------------------------------------------------
        | EVENTS, EXPENSES, AND GROUP BALANCE
        |--------------------------------------------------------------------------
        |
        | Every cash outflow is counted once:
        | - A direct event payout is deducted from the balance.
        | - An expense is deducted from the balance.
        | - An event linked to existing expenses is NOT deducted again.
        |
        | This calculation assumes existing event and expense records are not
        | duplicate representations of the same payout. Reconcile the historical
        | records with M-Koba before deploying to production.
        |
        */

        $totalEventsGiven = Event::sum('amount');

        $directEventOutflows = Schema::hasColumn('bagambakamo_events', 'balance_source')
            ? Event::where('balance_source', 'event')->sum('amount')
            : Event::sum('amount');

        $totalExpenses = Expense::sum('amount');

        $groupBalance = $totalPayments
            - $directEventOutflows
            - $totalExpenses;

        /*
        |--------------------------------------------------------------------------
        | EXISTING EXPENSES AVAILABLE TO LINK WITH A GROUP EVENT
        |--------------------------------------------------------------------------
        |
        | Do not offer expenses already linked to another event. The database
        | also enforces a unique expense link as a second layer of protection.
        |
        */

        $availableExpenseQuery = Expense::query();
        if (Schema::hasTable('bagambakamo_event_expenses')) {
            $availableExpenseQuery->whereNotIn('id', function ($query) {
                $query->select('expense_id')->from('bagambakamo_event_expenses');
            });
        }
        $availableExpenses = $availableExpenseQuery
            ->orderByDesc('expense_date')->orderByDesc('id')->get();

        /*
        |--------------------------------------------------------------------------
        | MEMBER DEBTS
        |--------------------------------------------------------------------------
        |
        | Member::balance_amount now includes group-event debt assignments,
        | while retaining the individual-event contribution rules.
        |
        */

        $totalDebts = Member::with([
                'payments',
                'events',
            ])
            ->get()
            ->filter(
                fn ($member) => $member->total_paid >= 80000
            )
            ->sum(
                fn ($member) => max(0, $member->balance_amount)
            );

        /*
        |--------------------------------------------------------------------------
        | RECENT RECORDS
        |--------------------------------------------------------------------------
        */

        $recentPayments = Payment::with('member')
            ->latest('payment_date')
            ->latest('id')
            ->take(5)
            ->get();

        // Recent Outgoings: one unified history of actual cash leaving the group.
        // The M-Koba expenses linked to one ExpenditureGroup appear as one row;
        // they are not duplicated as individual expenses.
        // Events linked to expenses are kept as event rows, while their linked
        // expenses are not shown again as standalone cash withdrawals.
        $recentEvents = Event::with(['member', 'recipient'])
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $recentExpenditureGroups = ExpenditureGroup::with('expenses')
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $standaloneExpensesQuery = Expense::query()->orderByDesc('expense_date')->orderByDesc('id');
        if (Schema::hasTable('bagambakamo_expenditure_group_expenses')) {
            $standaloneExpensesQuery->whereNotIn('id', function ($query) {
                $query->select('expense_id')->from('bagambakamo_expenditure_group_expenses');
            });
        }
        if (Schema::hasTable('bagambakamo_event_expenses')) {
            $standaloneExpensesQuery->whereNotIn('id', function ($query) {
                $query->select('expense_id')->from('bagambakamo_event_expenses');
            });
        }
        $recentStandaloneExpenses = $standaloneExpensesQuery->limit(10)->get();

        $recentOutgoings = collect();

        foreach ($recentEvents as $event) {
            $isGroup = ($event->beneficiary_scope ?? 'individual') === 'group';
            $recentOutgoings->push([
                'source' => 'event',
                'title' => $isGroup ? 'All Members' : ($event->member?->full_name ?? '-'),
                'description' => $event->description ?: null,
                'type' => ucfirst((string) $event->type),
                'amount' => (float) $event->amount,
                'date' => \Illuminate\Support\Carbon::parse($event->event_date)->format('d/m/Y'),
                'date_sort' => \Illuminate\Support\Carbon::parse($event->event_date)->format('Y-m-d'),
                'sort_id' => (int) $event->id,
            ]);
        }

        foreach ($recentExpenditureGroups as $group) {
            $recentOutgoings->push([
                'source' => 'expenditure',
                'title' => $group->category,
                'description' => $group->expenses->count() . ' M-Koba transaction(s)',
                'type' => 'Expenditure',
                'amount' => (float) $group->expenses->sum('amount'),
                'date' => \Illuminate\Support\Carbon::parse($group->expense_date)->format('d/m/Y'),
                'date_sort' => \Illuminate\Support\Carbon::parse($group->expense_date)->format('Y-m-d'),
                'sort_id' => (int) $group->id,
            ]);
        }

        foreach ($recentStandaloneExpenses as $expense) {
            $recentOutgoings->push([
                'source' => 'expenditure',
                'title' => $expense->category,
                'description' => $expense->description ?: null,
                'type' => 'Expenditure',
                'amount' => (float) $expense->amount,
                'date' => \Illuminate\Support\Carbon::parse($expense->expense_date)->format('d/m/Y'),
                'date_sort' => \Illuminate\Support\Carbon::parse($expense->expense_date)->format('Y-m-d'),
                'sort_id' => (int) $expense->id,
            ]);
        }

        $recentOutgoings = $recentOutgoings
            ->sortByDesc(fn (array $row) => $row['date_sort'] . '-' . sprintf('%010d', $row['sort_id']))
            ->take(5)
            ->values();

        /*
        |--------------------------------------------------------------------------
        | PENDING M-KOBA OUTGOING TRANSACTIONS
        |--------------------------------------------------------------------------
        */

        $pendingTransactions = PendingTransaction::with('member')
            ->where('status', 'pending')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $pendingTransactionsCount = $pendingTransactions->count();

        /*
        |--------------------------------------------------------------------------
        | MONTHLY CHART
        |--------------------------------------------------------------------------
        |
        | Keep showing all event amounts (including expense-linked events)
        | for reporting; this chart is not used to compute cash balance.
        |
        */

        $monthlyPaymentChart = [];
        $monthlyEventChart = [];

        for ($month = 1; $month <= 12; $month++) {
            $monthlyPaymentChart[] = Payment::whereYear(
                    'payment_date',
                    now()->year
                )
                ->whereMonth('payment_date', $month)
                ->sum('amount');

            $monthlyEventChart[] = Event::whereYear(
                    'event_date',
                    now()->year
                )
                ->whereMonth('event_date', $month)
                ->sum('amount');
        }

        return view(
            'bagambakamo.admin.dashboard',
            compact(
                'totalMembers',
                'totalPayments',
                'monthlyPayments',
                'totalEventsGiven',
                'totalExpenses',
                'groupBalance',
                'totalDebts',
                'recentPayments',
                'recentOutgoings',
                'availableExpenses',
                'pendingTransactions',
                'pendingTransactionsCount',
                'monthlyPaymentChart',
                'monthlyEventChart'
            )
        );
    }
}
