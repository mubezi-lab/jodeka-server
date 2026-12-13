<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bagambakamo Financial Report</title>
    <style>
        @page { margin: 16px 20px 18px 20px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.6px; color: #111827; margin: 0; }
        .logo-wrapper { text-align: center; margin-bottom: 3px; }
        .logo { width: 103px; height: auto; }
        .divider { border: 0; border-top: 1px solid #1f2937; margin: 4px 0 7px; }
        .report-title { text-align: center; font-size: 18px; margin: 0; letter-spacing: 0.6px; }
        .generated-date { text-align: center; margin: 3px 0 5px; font-size: 8px; color: #4b5563; }
        .section-title { font-size: 10px; font-weight: bold; margin: 9px 0 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #8b95a4; padding: 3px 4px; vertical-align: middle; }
        th { font-weight: bold; }
        .summary-table th { background: #e1f1e3; }
        .summary-table .number { width: 6%; text-align: center; }
        .summary-table .description { width: 64%; text-align: left; }
        .summary-table .amount { width: 30%; text-align: right; }
        .summary-table td.amount { text-align: right; }
        .members-table { font-size: 7.4px; table-layout: fixed; }
        .members-table th { background: #dcecfb; text-align: center; }
        .members-table .num { width: 4%; text-align: center; }
        .members-table .name { width: 19%; text-align: left; overflow-wrap: anywhere; }
        .members-table .phone { width: 15%; text-align: left; }
        .members-table .money { text-align: right; white-space: nowrap; }
        .members-table .base { width: 9%; }
        .members-table .event { width: 8%; }
        .members-table .special { width: 9%; }
        .members-table .due { width: 10%; }
        .members-table .paid { width: 12%; }
        .members-table .balance { width: 14%; }
        .total-row td { background: #dcecfb; font-weight: bold; }
        .balance-paid { color: #16803a; font-weight: bold; }
        .balance-owing, .debt { color: #c42121; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: bold; }
        .note { margin-top: 6px; font-size: 7.5px; color: #374151; }
        .prepared { margin-top: 12px; width: 265px; page-break-inside: avoid; }
        .prepared-title { font-weight: bold; margin-bottom: 4px; }
        .prepared-table { width: 260px; }
        .prepared-table td { border: none; padding: 1px 0; font-size: 8.5px; }
        .prepared-label { width: 65px; font-weight: bold; }
        .signature-image { display: block; width: 90px; height: auto; }
        .signature-line { width: 118px; border-top: 1px solid #111827; margin-top: 0; }
    </style>
</head>
<body>
    <div class="logo-wrapper">
        <img src="{{ public_path('images/bagambakamo-logo.png') }}" class="logo" alt="Bagambakamo logo">
    </div>
    <hr class="divider">
    <h1 class="report-title">FINANCIAL REPORT</h1>
    <div class="generated-date">Generated on {{ $reportDate->format('F d, Y \a\t h:i A') }}</div>
    <hr class="divider">

    <div class="section-title">1. SUMMARY</div>
    <table class="summary-table">
        <thead>
            <tr><th class="number">#</th><th class="description">DESCRIPTION</th><th class="amount">AMOUNT (TSH)</th></tr>
        </thead>
        <tbody>
            <tr><td class="number">1</td><td>Total Expected (including listed members' expenditure dues)</td><td class="amount">{{ number_format($expected) }}</td></tr>
            <tr><td class="number">2</td><td>Total Collected</td><td class="amount">{{ number_format($collected) }}</td></tr>
            <tr><td class="number">3</td><td>Events Given</td><td class="amount">{{ number_format($msiba) }}</td></tr>
            <tr><td class="number">4</td><td><strong>Total Expenditure</strong></td><td class="amount"><strong>{{ number_format($totalExpenditure) }}</strong></td></tr>
            <tr><td class="number">5</td><td><strong>Remaining Balance</strong></td><td class="amount"><strong>{{ number_format($remaining) }}</strong></td></tr>
            <tr><td class="number">6</td><td>Excess Amount (listed members)</td><td class="amount">{{ number_format($excess) }}</td></tr>
            <tr><td class="number">7</td><td><strong>Total Debt (listed members)</strong></td><td class="amount debt">{{ number_format($totalDebt) }}</td></tr>
        </tbody>
    </table>

    <div class="section-title">2. MEMBER DETAILS</div>
    <table class="members-table">
        <thead>
            <tr>
                <th class="num">#</th>
                <th class="name">Full Name</th>
                <th class="phone">Phone</th>
                <th class="money base">Expected</th>
                <th class="money event">Events</th>
                <th class="money special">Expense<br>Due</th>
                <th class="money due">Total<br>Due</th>
                <th class="money paid">Total<br>Paid</th>
                <th class="money balance">Balance</th>
            </tr>
        </thead>
        <tbody>
            @foreach($members as $index => $member)
                @php
                    $memberTotal = $member->expected_amount
                        + $member->total_events
                        + $member->special_contributions;
                @endphp
                <tr>
                    <td class="num">{{ $index + 1 }}</td>
                    <td class="name">{{ $member->full_name }}</td>
                    <td class="phone">{{ $member->phone ?: '-' }}</td>
                    <td class="money">{{ number_format($member->expected_amount) }}</td>
                    <td class="money">{{ number_format($member->total_events) }}</td>
                    <td class="money">{{ number_format($member->special_contributions) }}</td>
                    <td class="money bold">{{ number_format($memberTotal) }}</td>
                    <td class="money">{{ number_format($member->total_paid) }}</td>
                    <td class="money {{ $member->balance_amount > 0 ? 'balance-owing' : 'balance-paid' }}">
                        {{ number_format($member->balance_amount) }}
                    </td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3" class="text-center">TOTAL</td>
                <td class="money">{{ number_format($sumExpected) }}</td>
                <td class="money">{{ number_format($sumEvents) }}</td>
                <td class="money">{{ number_format($sumSpecial) }}</td>
                <td class="money">{{ number_format($sumTotal) }}</td>
                <td class="money">{{ number_format($sumPaid) }}</td>
                <td class="money {{ $sumBalance > 0 ? 'balance-owing' : 'balance-paid' }}">{{ number_format($sumBalance) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="note"><strong>Note:</strong> Includes {{ number_format($lowMembersTotal) }} from removed members.</div>

    <div class="prepared">
        <div class="prepared-title">Prepared by:</div>
        <table class="prepared-table">
            <tr><td class="prepared-label">Name:</td><td>Jackson Kaika</td></tr>
            <tr><td class="prepared-label">Position:</td><td>Treasurer</td></tr>
            <tr>
                <td class="prepared-label">Signature:</td>
                <td>
                    <img src="{{ public_path('images/jackson-signature.png') }}" class="signature-image" alt="Jackson Kaika Signature">
                    <div class="signature-line"></div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
