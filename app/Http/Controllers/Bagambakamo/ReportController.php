<?php

namespace App\Http\Controllers\Bagambakamo;

use App\Http\Controllers\Controller;
use App\Models\Bagambakamo\Event;
use App\Models\Bagambakamo\Expense;
use App\Models\Bagambakamo\Member;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller
{
    public function index()
    {
        $members = Member::with(['payments', 'events', 'contributions'])
            ->get()
            ->filter(fn ($member) => $member->total_paid >= 210000)
            ->values();

        return view('bagambakamo.reports.index', compact('members'));
    }

    public function downloadPDF()
    {
        $allMembers = Member::with(['payments', 'events', 'contributions'])->get();

        // Preserve the existing report's >= 210,000 membership threshold.
        $members = $allMembers
            ->filter(fn ($member) => $member->total_paid >= 210000)
            ->sort(function ($a, $b) {
                if ($a->balance_amount != $b->balance_amount) {
                    return $a->balance_amount <=> $b->balance_amount;
                }

                if ($a->total_paid != $b->total_paid) {
                    return $b->total_paid <=> $a->total_paid;
                }

                return strcmp($a->full_name, $b->full_name);
            })
            ->values();

        $reportDate = now();
        $lowMembers = $allMembers->filter(fn ($member) => $member->total_paid < 210000);
        $lowMembersTotal = $lowMembers->sum('total_paid');

        // A member's full assessed obligation includes special expenditure dues.
        // These are obligations, NOT additional cash received or spent.
        $sumExpected = $members->sum(fn ($member) => $member->expected_amount);
        $sumEvents = $members->sum(fn ($member) => $member->total_events);
        $sumSpecial = $members->sum(fn ($member) => $member->special_contributions);
        $sumTotal = $sumExpected + $sumEvents + $sumSpecial;
        $sumPaid = $members->sum(fn ($member) => $member->total_paid);
        $sumBalance = $members->sum(fn ($member) => $member->balance_amount);

        // Compatible with the previously approved report approach. The low-paid
        // members' receipts are shown separately; this is NOT their outstanding debt.
        $expected = $sumTotal + $lowMembersTotal;
        $collected = $allMembers->sum('total_paid');

        $msiba = Event::sum('amount'); // Existing view variable: all Event payouts.

        // An Event backed by an Expense is not an additional cash withdrawal.
        $directEventOutflows = Schema::hasColumn('bagambakamo_events', 'balance_source')
            ? Event::where('balance_source', 'event')->sum('amount')
            : $msiba;

        // Always count actual Expense rows, NOT expenditure-group totals again.
        $totalExpenditure = Expense::sum('amount');
        $remaining = $collected - $directEventOutflows - $totalExpenditure;

        $excess = $members->sum(function ($member) {
            $due = $member->expected_amount
                + $member->total_events
                + $member->special_contributions;

            return max(0, $member->total_paid - $due);
        });

        $totalDebt = $sumBalance; // Debt for members listed in the report.

        $pdf = Pdf::loadView('bagambakamo.reports.members_report', compact(
            'members',
            'expected',
            'collected',
            'msiba',
            'totalExpenditure',
            'remaining',
            'excess',
            'totalDebt',
            'reportDate',
            'sumExpected',
            'sumEvents',
            'sumSpecial',
            'sumTotal',
            'sumPaid',
            'sumBalance',
            'lowMembersTotal'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('bagambakamo_report.pdf');
    }
}
