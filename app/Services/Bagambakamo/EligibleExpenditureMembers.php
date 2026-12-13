<?php

namespace App\Services\Bagambakamo;

use App\Models\Bagambakamo\Member;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class EligibleExpenditureMembers
{
    /**
     * Eligibility is assessed at the EXPENSE DATE using payments received by
     * that date. Ordinary: >= TSH 210,000. Guest: joined within the previous
     * four months and has already started paying (a positive payment).
     * Current 'status' is not used; it was set active for every new member.
     */
    public function onDate(string $date): Collection
    {
        $day = Carbon::parse($date)->startOfDay();
        $cutoff = $day->copy()->subMonthsNoOverflow(4);

        return Member::query()
            ->withSum(['payments as total_paid_by_date' => function ($query) use ($day) {
                $query->whereDate('payment_date', '<=', $day->toDateString());
            }], 'amount')
            ->orderBy('full_name')
            ->get()
            ->map(function (Member $member) use ($day, $cutoff) {
                $join = $member->join_date
                    ? Carbon::parse($member->join_date)->startOfDay()
                    : null;

                if ($join && $join->gt($day)) {
                    return null;
                }

                $paid = (float) ($member->total_paid_by_date ?? 0);

                if ($paid >= 210000) {
                    $type = 'regular';
                } elseif ($join && $join->betweenIncluded($cutoff, $day) && $paid > 0) {
                    $type = 'guest';
                } else {
                    return null;
                }

                return [
                    'id' => (int) $member->id,
                    'name' => $member->full_name,
                    'type' => $type,
                    'paid' => $paid,
                ];
            })
            ->filter()
            ->values();
    }
}
