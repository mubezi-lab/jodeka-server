<?php

namespace App\Http\Controllers\Bagambakamo;

use App\Http\Controllers\Controller;
use App\Services\Bagambakamo\ExpenditureGroups;
use Illuminate\Http\Request;

class SharedExpenditureController extends Controller
{
    /**
     * Group already-recorded expenses and assign a member obligation ONCE.
     * This does not create new cash withdrawals or new Expense rows.
     */
    public function store(Request $request, ExpenditureGroups $groups)
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:255'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'expected_amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'contribution_per_member' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $result = $groups->groupRecordedExpenses(
            $validated['expense_date'],
            $validated['category'],
            (float) $validated['expected_amount'],
            (float) $validated['contribution_per_member']
        );

        return redirect()->route('bagambakamo.dashboard')->with(
            'success',
            $result['added'].' existing M-Koba transaction(s) grouped under '.$result['group']->category
            .'. No cash withdrawal was recorded twice.'
        );
    }
}
