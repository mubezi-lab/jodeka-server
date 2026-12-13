@extends('layouts.admin')

@section('title')
    <div class="flex items-center gap-3">

        <div class="w-11 h-11 rounded-xl
                            bg-blue-100 text-blue-600
                            flex items-center justify-center
                            text-xl">

            <i class="fa-solid fa-people-group"></i>

        </div>

        <div>

            <div class="text-2xl font-bold text-gray-900 leading-tight">
                Bagambakamo
            </div>

            <div class="text-sm font-normal text-gray-500 mt-1">
                Member contributions, payments, events and group finances
            </div>

        </div>

    </div>
@endsection


@section('content')

    @php
        // AdminController will populate unlinked expenses once the backend is updated.
        $availableExpenses = $availableExpenses ?? collect();

        // Hide expenses already allocated to members through a special contribution.
        // Source expenses remain unchanged, and the controller checks allocation again on submit.
        $previousSharedExpenseIds = \App\Models\Bagambakamo\ContributionType::query()
            ->where('description', 'like', 'JODEKA_SHARED_EXPENSE:%')
            ->pluck('description')
            ->flatMap(function ($description) {
                $marker = 'JODEKA_SHARED_EXPENSE:';
                return array_filter(explode(',', substr((string) $description, strlen($marker))), 'strlen');
            })
            ->map(fn ($id) => (int) $id)
            ->all();

        $alreadyGroupedIds = \Illuminate\Support\Facades\DB::table('bagambakamo_expenditure_group_expenses')
            ->pluck('expense_id')->map(fn ($id) => (int) $id)->all();

        $sharedExpenseChoices = $availableExpenses
            ->reject(fn ($expense) => in_array((int) $expense->id, $previousSharedExpenseIds, true)
                || in_array((int) $expense->id, $alreadyGroupedIds, true))
            ->values();

        $existingExpenseChoices = $sharedExpenseChoices->groupBy(
            fn ($expense) => optional($expense->expense_date)->format('Y-m-d')
                . '|'
                . \App\Services\Bagambakamo\ExpenditureCategory::key($expense->category)
        );
    @endphp

    <div class="space-y-5">


        {{-- ========================================================= --}}
        {{-- ALERTS --}}
        {{-- ========================================================= --}}

        @if(session('success'))

            <div id="successAlert" class="rounded-xl border border-green-200
                                        bg-green-50 px-4 py-3
                                        text-green-700">

                <i class="fa-solid fa-circle-check mr-2"></i>

                {{ session('success') }}

            </div>

        @endif


        @if(session('error'))

            <div class="rounded-xl border border-red-200
                                        bg-red-50 px-4 py-3
                                        text-red-700">

                <i class="fa-solid fa-circle-exclamation mr-2"></i>

                {{ session('error') }}

            </div>

        @endif


        @if($errors->any())

            <div class="rounded-xl border border-red-200
                                        bg-red-50 px-4 py-3
                                        text-red-700">

                <i class="fa-solid fa-triangle-exclamation mr-2"></i>

                {{ $errors->first() }}

            </div>

        @endif


        {{-- ========================================================= --}}
        {{-- PENDING TRANSACTION ALERT --}}
        {{-- ========================================================= --}}

        @if(($pendingTransactionsCount ?? 0) > 0)

            <div class="rounded-2xl
                                        border border-orange-200
                                        bg-orange-50
                                        px-5 py-4
                                        flex flex-col
                                        md:flex-row
                                        md:items-center
                                        md:justify-between
                                        gap-4">

                <div class="flex items-center gap-3">

                    <div class="w-11 h-11 rounded-xl
                                                bg-orange-100
                                                text-orange-600
                                                flex items-center
                                                justify-center
                                                text-xl">

                        <i class="fa-solid fa-bell"></i>

                    </div>

                    <div>

                        <div class="font-bold text-orange-900">
                            Pending M-Koba Transaction
                        </div>

                        <div class="text-sm text-orange-700 mt-1">
                            {{ $pendingTransactionsCount }}
                            {{ $pendingTransactionsCount === 1 ? 'transaction requires' : 'transactions require' }}
                            confirmation.
                        </div>

                    </div>

                </div>

                @if(isset($pendingTransactions) && $pendingTransactions->isNotEmpty())

                    <button type="button"
                        onclick="openBagambakamoModal('pendingTransactionModal{{ $pendingTransactions->first()->id }}')" class="inline-flex items-center justify-center gap-2
                                                       px-5 py-2.5
                                                       rounded-xl
                                                       bg-orange-600
                                                       text-white
                                                       font-semibold
                                                       hover:bg-orange-700
                                                       transition">

                        <i class="fa-solid fa-eye"></i>

                        Review Transaction

                    </button>

                @endif

            </div>

        @endif


        {{-- ========================================================= --}}
        {{-- ACTIONS --}}
        {{-- ========================================================= --}}

        <div class="flex flex-wrap items-center gap-3">

            <button type="button" onclick="openBagambakamoModal('memberModal')" class="inline-flex items-center justify-center gap-2
                               px-5 py-3 rounded-xl
                               bg-blue-600 text-white
                               font-semibold
                               hover:bg-blue-700 transition">

                <i class="fa-solid fa-plus"></i>

                Add Member

            </button>


            <button type="button" onclick="openBagambakamoModal('paymentModal')" class="inline-flex items-center justify-center gap-2
                               px-5 py-3 rounded-xl
                               bg-green-600 text-white
                               font-semibold
                               hover:bg-green-700 transition">

                <i class="fa-solid fa-money-bill-wave"></i>

                Add Payment

            </button>


            <button type="button" onclick="openBagambakamoModal('eventModal')" class="inline-flex items-center justify-center gap-2
                               px-5 py-3 rounded-xl
                               bg-yellow-500 text-gray-900
                               font-semibold
                               hover:bg-yellow-600 transition">

                <i class="fa-solid fa-calendar-plus"></i>

                Add Event

            </button>


            <button type="button" onclick="openBagambakamoModal('sharedExpenditureModal')"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl
                           bg-purple-600 text-white font-semibold hover:bg-purple-700 transition">
                <i class="fa-solid fa-receipt"></i>
                Existing Expenditure
            </button>


            <a href="{{ route('bagambakamo.members.index') }}" class="inline-flex items-center justify-center gap-2
                               px-5 py-3 rounded-xl
                               bg-white border border-blue-300
                               text-blue-600 font-semibold
                               hover:bg-blue-50 transition">

                <i class="fa-solid fa-users"></i>

                View Members

            </a>


            <a href="{{ route('bagambakamo.report.pdf') }}" target="_blank" class="inline-flex items-center justify-center gap-2
                               px-5 py-3 rounded-xl
                               bg-white border border-gray-300
                               text-gray-800 font-semibold
                               hover:bg-gray-50 transition">

                <i class="fa-solid fa-file-pdf"></i>

                Download Report

            </a>

        </div>


        {{-- ========================================================= --}}
        {{-- SUMMARY CARDS --}}
        {{-- ========================================================= --}}

        <div class="grid grid-cols-1
                            sm:grid-cols-2
                            lg:grid-cols-3
                            2xl:grid-cols-6
                            gap-4">


            {{-- TOTAL MEMBERS --}}
            <div class="rounded-2xl
                                border border-blue-100
                                bg-blue-50 p-4">

                <div class="flex items-start gap-3">

                    <div class="w-11 h-11 rounded-xl
                                        bg-blue-100 text-blue-600
                                        flex items-center justify-center
                                        text-xl shrink-0">

                        <i class="fa-solid fa-users"></i>

                    </div>

                    <div>

                        <div class="text-sm text-gray-600">
                            Total Members
                        </div>

                        <div class="text-2xl font-bold text-gray-900">
                            {{ number_format($totalMembers) }}
                        </div>

                    </div>

                </div>

                <div class="mt-3 text-sm text-blue-600">
                    Members with ≥ TSH 80,000
                </div>

            </div>


            {{-- TOTAL PAYMENTS --}}
            <div class="rounded-2xl
                                border border-green-100
                                bg-green-50 p-4">

                <div class="flex items-start gap-3">

                    <div class="w-11 h-11 rounded-xl
                                        bg-green-100 text-green-600
                                        flex items-center justify-center
                                        text-xl shrink-0">

                        <i class="fa-solid fa-money-bill-wave"></i>

                    </div>

                    <div>

                        <div class="text-sm text-gray-600">
                            Total Payments
                        </div>

                        <div class="text-xl font-bold text-gray-900">
                            TSH {{ number_format($totalPayments) }}
                        </div>

                    </div>

                </div>

                <div class="mt-3 text-sm text-green-600">
                    All payments received
                </div>

            </div>


            {{-- THIS MONTH --}}
            <div class="rounded-2xl
                                border border-yellow-100
                                bg-yellow-50 p-4">

                <div class="flex items-start gap-3">

                    <div class="w-11 h-11 rounded-xl
                                        bg-yellow-100 text-yellow-600
                                        flex items-center justify-center
                                        text-xl shrink-0">

                        <i class="fa-solid fa-chart-column"></i>

                    </div>

                    <div>

                        <div class="text-sm text-gray-600">
                            This Month
                        </div>

                        <div class="text-xl font-bold text-gray-900">
                            TSH {{ number_format($monthlyPayments) }}
                        </div>

                    </div>

                </div>

                <div class="mt-3 text-sm text-yellow-700">
                    Payments in {{ now()->format('F') }}
                </div>

            </div>


            {{-- GROUP BALANCE --}}
            <div class="rounded-2xl
                                border border-purple-100
                                bg-purple-50 p-4">

                <div class="flex items-start gap-3">

                    <div class="w-11 h-11 rounded-xl
                                        bg-purple-100 text-purple-600
                                        flex items-center justify-center
                                        text-xl shrink-0">

                        <i class="fa-solid fa-wallet"></i>

                    </div>

                    <div>

                        <div class="text-sm text-gray-600">
                            Group Balance
                        </div>

                        <div class="text-xl font-bold text-gray-900">
                            TSH {{ number_format($groupBalance) }}
                        </div>

                    </div>

                </div>

                <div class="mt-3 text-sm text-purple-600">
                    Incoming − outgoing
                </div>

            </div>


            {{-- EVENTS --}}
            <div class="rounded-2xl
                                border border-red-100
                                bg-red-50 p-4">

                <div class="flex items-start gap-3">

                    <div class="w-11 h-11 rounded-xl
                                        bg-red-100 text-red-600
                                        flex items-center justify-center
                                        text-xl shrink-0">

                        <i class="fa-solid fa-calendar-days"></i>

                    </div>

                    <div>

                        <div class="text-sm text-gray-600">
                            Events Given
                        </div>

                        <div class="text-xl font-bold text-gray-900">
                            TSH {{ number_format($totalEventsGiven) }}
                        </div>

                    </div>

                </div>

                <div class="mt-3 text-sm text-red-600">
                    Group event support
                </div>

            </div>


            {{-- DEBTS --}}
            <div class="rounded-2xl
                                border border-cyan-100
                                bg-cyan-50 p-4">

                <div class="flex items-start gap-3">

                    <div class="w-11 h-11 rounded-xl
                                        bg-cyan-100 text-cyan-600
                                        flex items-center justify-center
                                        text-xl shrink-0">

                        <i class="fa-solid fa-triangle-exclamation"></i>

                    </div>

                    <div>

                        <div class="text-sm text-gray-600">
                            Total Debts
                        </div>

                        <div class="text-xl font-bold text-gray-900">
                            TSH {{ number_format($totalDebts) }}
                        </div>

                    </div>

                </div>

                <div class="mt-3 text-sm text-cyan-700">
                    Members balance
                </div>

            </div>

        </div>


        {{-- ========================================================= --}}
        {{-- RECENT PAYMENTS + EVENTS --}}
        {{-- ========================================================= --}}

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">


            {{-- RECENT PAYMENTS --}}
            <div class="bg-white rounded-2xl
                                border border-gray-200
                                shadow-sm overflow-hidden">

                <div class="px-5 py-4 border-b
                                    flex items-center justify-between">

                    <h3 class="font-bold text-lg text-gray-800">

                        <i class="fa-solid fa-money-bill-wave mr-2"></i>

                        Recent Payments

                    </h3>


                    <a href="{{ route('bagambakamo.members.index') }}" class="text-blue-600 font-semibold hover:underline">

                        View All

                    </a>

                </div>


                <div class="overflow-x-auto">

                    <table class="w-full text-sm">

                        <thead class="bg-gray-50">

                            <tr class="text-gray-600">

                                <th class="px-4 py-3 text-left">#</th>
                                <th class="px-4 py-3 text-left">Member</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-right">Amount (TSH)</th>
                                <th class="px-4 py-3 text-left">Date</th>
                                <th class="px-4 py-3 text-left">Description</th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-gray-100">

                            @forelse($recentPayments as $index => $payment)

                                <tr class="hover:bg-gray-50">

                                    <td class="px-4 py-3">
                                        {{ $index + 1 }}
                                    </td>

                                    <td class="px-4 py-3 font-medium">
                                        {{ $payment->member?->full_name ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3">

                                        @if($payment->type === 'monthly')

                                            <span class="inline-flex px-2 py-1
                                                                                         rounded-lg
                                                                                         bg-blue-100 text-blue-700
                                                                                         text-xs font-semibold">

                                                Monthly

                                            </span>

                                        @else

                                            <span class="inline-flex px-2 py-1
                                                                                         rounded-lg
                                                                                         bg-purple-100 text-purple-700
                                                                                         text-xs font-semibold">

                                                Mchango

                                            </span>

                                        @endif

                                    </td>

                                    <td class="px-4 py-3 text-right
                                                               text-green-600 font-bold">

                                        {{ number_format($payment->amount) }}

                                    </td>

                                    <td class="px-4 py-3">

                                        {{ optional($payment->payment_date)->format('d/m/Y') }}

                                    </td>

                                    <td class="px-4 py-3">

                                        {{ $payment->description ?: '-' }}

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="6" class="px-4 py-12
                                                               text-center text-gray-400">

                                        No payments found.

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>


            {{-- RECENT OUTGOINGS: events + expenditure (grouped, without duplicate cash) --}}
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b flex items-center justify-between">
                    <h3 class="font-bold text-lg text-gray-800">
                        <i class="fa-solid fa-money-bill-transfer mr-2"></i>
                        Recent Outgoings
                    </h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr class="text-gray-600">
                                <th class="px-4 py-3 text-left">#</th>
                                <th class="px-4 py-3 text-left">Purpose / Beneficiary</th>
                                <th class="px-4 py-3 text-left">Type</th>
                                <th class="px-4 py-3 text-right">Amount (TSH)</th>
                                <th class="px-4 py-3 text-left">Date</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                            @forelse($recentOutgoings as $index => $outgoing)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-medium">
                                        {{ $outgoing['title'] }}
                                        @if(!empty($outgoing['description']))
                                            <div class="text-xs text-gray-500 font-normal mt-1">
                                                {{ $outgoing['description'] }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex px-2 py-1 rounded-lg text-xs font-semibold
                                            {{ $outgoing['source'] === 'expenditure'
                                                ? 'bg-purple-100 text-purple-700'
                                                : 'bg-red-100 text-red-700' }}">
                                            {{ $outgoing['type'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-red-600 font-bold">
                                        {{ number_format($outgoing['amount']) }}
                                    </td>
                                    <td class="px-4 py-3">{{ $outgoing['date'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-12 text-center text-gray-400">
                                        No outgoing transactions found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>


        {{-- ========================================================= --}}
        {{-- CHART + QUICK INFO --}}
        {{-- ========================================================= --}}

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

            <div class="xl:col-span-2
                                bg-white rounded-2xl
                                border border-gray-200
                                shadow-sm p-5">

                <h3 class="font-bold text-lg text-gray-800 mb-5">

                    <i class="fa-solid fa-chart-column mr-2"></i>

                    Payments vs Events — {{ now()->year }}

                </h3>

                <div class="h-72">

                    <canvas id="bagambakamoChart"></canvas>

                </div>

            </div>


            <div class="bg-white rounded-2xl
                                border border-gray-200
                                shadow-sm p-5">

                <h3 class="font-bold text-lg text-gray-800">

                    <i class="fa-solid fa-circle-info mr-2"></i>

                    Quick Info

                </h3>


                <div class="mt-5
                                    rounded-2xl
                                    bg-green-50
                                    border border-green-100
                                    p-7 text-center">

                    <i class="fa-solid fa-people-group
                                      text-green-600
                                      text-4xl mb-4"></i>

                    <div class="text-green-800
                                        text-lg font-bold">

                        “Umoja ni nguvu, pamoja tunaweza.”

                    </div>

                    <div class="text-green-600 mt-3">
                        — Bagambakamo —
                    </div>

                </div>

            </div>

        </div>

    </div>



    {{-- ============================================================= --}}
    {{-- MEMBER MODAL --}}
    {{-- ============================================================= --}}

    <div id="memberModal" class="hidden fixed inset-0 z-[100]
                       bg-black/50 p-4
                       items-center justify-center">

        <div class="bg-white rounded-2xl
                            shadow-2xl w-full max-w-lg">

            <div class="flex items-center justify-between
                                px-6 py-4 border-b">

                <h3 class="text-lg font-bold">

                    <i class="fa-solid fa-users mr-2"></i>

                    Add Member

                </h3>

                <button type="button" onclick="closeBagambakamoModal('memberModal')"
                    class="text-gray-400 hover:text-gray-700">

                    <i class="fa-solid fa-xmark text-xl"></i>

                </button>

            </div>


            <form method="POST" action="{{ route('bagambakamo.members.store') }}">

                @csrf

                <div class="p-6 space-y-5">

                    <div>

                        <label class="block mb-2
                                              text-sm font-semibold">

                            Full Name
                            <span class="text-red-500">*</span>

                        </label>

                        <input type="text" name="full_name" value="{{ old('full_name') }}" class="w-full rounded-xl
                                           border-gray-300" placeholder="Enter full name" required>

                    </div>


                    <div>

                        <label class="block mb-2
                                              text-sm font-semibold">

                            Phone

                        </label>

                        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl
                                           border-gray-300" placeholder="Enter phone number">

                    </div>

                </div>


                <div class="px-6 py-4 border-t
                                    flex justify-end gap-3">

                    <button type="button" onclick="closeBagambakamoModal('memberModal')" class="px-5 py-2.5
                                       rounded-xl
                                       bg-gray-500 text-white">

                        Cancel

                    </button>

                    <button type="submit" class="px-5 py-2.5
                                       rounded-xl
                                       bg-blue-600 text-white
                                       font-semibold">

                        <i class="fa-solid fa-floppy-disk mr-2"></i>

                        Save Member

                    </button>

                </div>

            </form>

        </div>

    </div>



    {{-- ============================================================= --}}
    {{-- PAYMENT MODAL --}}
    {{-- ============================================================= --}}

    <div id="paymentModal" class="hidden fixed inset-0 z-[100]
                       bg-black/50 p-4
                       items-center justify-center">

        <div class="bg-white rounded-2xl
                            shadow-2xl w-full max-w-2xl">

            <div class="flex items-center justify-between
                                px-6 py-4 border-b">

                <h3 class="text-lg font-bold">

                    <i class="fa-solid fa-money-bill-wave
                                      mr-2 text-green-600"></i>

                    Add Payment

                </h3>

                <button type="button" onclick="closeBagambakamoModal('paymentModal')"
                    class="text-gray-400 hover:text-gray-700">

                    <i class="fa-solid fa-xmark text-xl"></i>

                </button>

            </div>


            <form method="POST" action="{{ route('bagambakamo.payments.store') }}">

                @csrf

                <div class="p-6
                                    grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div class="md:col-span-2">

                        <label class="block mb-2
                                              text-sm font-semibold">

                            Member
                            <span class="text-red-500">*</span>

                        </label>

                        <select name="member_id" class="w-full rounded-xl border-gray-300" required>

                            <option value="">
                                Select member
                            </option>

                            @foreach(
                                    \App\Models\Bagambakamo\Member::orderBy('full_name')->get()
                                    as $member
                                )

                                <option value="{{ $member->id }}" @selected(old('member_id') == $member->id)>

                                    {{ $member->full_name }}

                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div>

                        <label class="block mb-2 text-sm font-semibold">

                            Amount (TSH)
                            <span class="text-red-500">*</span>

                        </label>

                        <input type="number" name="amount" value="{{ old('amount') }}" min="0" step="0.01"
                            class="w-full rounded-xl border-gray-300" placeholder="Enter amount" required>

                    </div>


                    <div>

                        <label class="block mb-2 text-sm font-semibold">

                            Payment Type
                            <span class="text-red-500">*</span>

                        </label>

                        <select name="type" class="w-full rounded-xl border-gray-300" required>

                            <option value="">
                                Select type
                            </option>

                            <option value="monthly" @selected(old('type') === 'monthly')>

                                Monthly

                            </option>

                            <option value="mchango" @selected(old('type') === 'mchango')>

                                Mchango

                            </option>

                        </select>

                    </div>


                    <div class="md:col-span-2">

                        <label class="block mb-2 text-sm font-semibold">
                            Description
                        </label>

                        <input type="text" name="description" value="{{ old('description') }}"
                            class="w-full rounded-xl border-gray-300" placeholder="Description (optional)">

                    </div>


                    <div class="md:col-span-2">

                        <label class="block mb-2 text-sm font-semibold">

                            Payment Date
                            <span class="text-red-500">*</span>

                        </label>

                        <input type="date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                            class="w-full rounded-xl border-gray-300" required>

                    </div>

                </div>


                <div class="px-6 py-4 border-t
                                    flex justify-end gap-3">

                    <button type="button" onclick="closeBagambakamoModal('paymentModal')" class="px-5 py-2.5
                                       rounded-xl
                                       bg-gray-500 text-white">

                        Cancel

                    </button>

                    <button type="submit" class="px-5 py-2.5
                                       rounded-xl
                                       bg-green-600 text-white
                                       font-semibold">

                        <i class="fa-solid fa-floppy-disk mr-2"></i>

                        Save Payment

                    </button>

                </div>

            </form>

        </div>

    </div>



    {{-- ============================================================= --}}
    {{-- EVENT MODAL: INDIVIDUAL / ALL MEMBERS --}}
    {{-- ============================================================= --}}

    <div id="eventModal" class="hidden fixed inset-0 z-[100]
                       bg-black/50 p-4 items-center justify-center overflow-y-auto">

        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl my-auto
                    max-h-[92vh] overflow-y-auto">

            <div class="flex items-center justify-between px-6 py-4 border-b">
                <h3 class="text-lg font-bold">
                    <i class="fa-solid fa-calendar-days mr-2 text-red-600"></i>
                    Add Event
                </h3>
                <button type="button" onclick="closeBagambakamoModal('eventModal')"
                        class="text-gray-400 hover:text-gray-700" aria-label="Close">
                    <i class="fa-solid fa-xmark text-xl"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('bagambakamo.events.store') }}"
                  id="bagambakamoCreateEventForm">
                @csrf

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div class="md:col-span-2">
                        <label for="bagambakamoBeneficiaryScope" class="block mb-2 text-sm font-semibold">
                            Beneficiary Type <span class="text-red-500">*</span>
                        </label>
                        <select name="beneficiary_scope" id="bagambakamoBeneficiaryScope"
                                class="w-full rounded-xl border-gray-300" required
                                onchange="toggleBagambakamoEventScope()">
                            <option value="individual" @selected(old('beneficiary_scope', 'individual') === 'individual')>
                                Individual Member
                            </option>
                            <option value="group" @selected(old('beneficiary_scope') === 'group')>
                                All Members (Group Event)
                            </option>
                        </select>
                        <p class="mt-1.5 text-xs text-gray-500">
                            The money recipient may differ from the beneficiary.
                            For a group event, each participating member receives an individual debt record.
                        </p>
                    </div>

                    <div class="md:col-span-2" id="bagambakamoIndividualBeneficiaryBlock">
                        <label for="bagambakamoIndividualBeneficiary" class="block mb-2 text-sm font-semibold">
                            Beneficiary <span class="text-red-500">*</span>
                        </label>
                        <select name="member_id" id="bagambakamoIndividualBeneficiary"
                                class="w-full rounded-xl border-gray-300" required>
                            <option value="">Select beneficiary</option>
                            @foreach(\App\Models\Bagambakamo\Member::orderBy('full_name')->get() as $member)
                                <option value="{{ $member->id }}" @selected(old('member_id') == $member->id)>
                                    {{ $member->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2 hidden rounded-xl border border-blue-200
                                bg-blue-50 px-4 py-3 text-sm text-blue-800"
                         id="bagambakamoGroupBeneficiaryInfo">
                        <i class="fa-solid fa-people-group mr-1"></i>
                        Beneficiary: <strong>All Members</strong>. The agreed amount per member will
                        be recorded separately for members eligible at the time of the event.
                    </div>

                    <div>
                        <label for="bagambakamoEventType" class="block mb-2 text-sm font-semibold">
                            Event Type <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="type" id="bagambakamoEventType"
                               value="{{ old('type') }}" class="w-full rounded-xl border-gray-300"
                               placeholder="Msiba / Sherehe / Zawadi" maxlength="255" required>
                    </div>

                    <div>
                        <label for="bagambakamoEventDate" class="block mb-2 text-sm font-semibold">
                            Event Date <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="event_date" id="bagambakamoEventDate"
                               value="{{ old('event_date', now()->format('Y-m-d')) }}"
                               class="w-full rounded-xl border-gray-300" required>
                    </div>

                    <div class="md:col-span-2">
                        <label for="bagambakamoEventDescription" class="block mb-2 text-sm font-semibold">
                            Description
                        </label>
                        <input type="text" name="description" id="bagambakamoEventDescription"
                               value="{{ old('description') }}" maxlength="255"
                               class="w-full rounded-xl border-gray-300"
                               placeholder="e.g. Maelezo ya tukio">
                    </div>

                    <div class="md:col-span-2">
                        <label for="bagambakamoBalanceSource" class="block mb-2 text-sm font-semibold">
                            Money Source <span class="text-red-500">*</span>
                        </label>
                        <select name="balance_source" id="bagambakamoBalanceSource"
                                class="w-full rounded-xl border-gray-300" required
                                onchange="toggleBagambakamoEventFunding()">
                            <option value="event" @selected(old('balance_source', 'event') === 'event')>
                                New Event Payout (not yet recorded as an expense)
                            </option>
                            <option value="expenses" @selected(old('balance_source') === 'expenses')>
                                Link Existing Expenses (already paid out)
                            </option>
                        </select>
                        <p class="mt-1.5 text-xs text-gray-500">
                            Only link expenses here if they genuinely funded this event. For T-shirt za chama,
                            use Shared Expenditure instead so members can be assigned their contributions.
                        </p>
                    </div>

                    <div class="md:col-span-2 hidden" id="bagambakamoExistingExpensesBlock">
                        <label class="block mb-2 text-sm font-semibold">
                            Existing Expenses <span class="text-red-500">*</span>
                        </label>
                        @if($availableExpenses->isNotEmpty())
                            <div class="rounded-xl border border-gray-200 max-h-48 overflow-y-auto divide-y">
                                @foreach($availableExpenses as $expense)
                                    <label class="flex gap-3 items-start px-4 py-3 hover:bg-gray-50 cursor-pointer">
                                        <input type="checkbox" name="expense_ids[]"
                                               value="{{ $expense->id }}"
                                               data-expense-amount="{{ $expense->amount }}"
                                               @checked(in_array($expense->id, old('expense_ids', [])))
                                               onchange="updateBagambakamoLinkedExpenseTotal()"
                                               class="mt-1 rounded border-gray-300 text-blue-600">
                                        <span class="text-sm text-gray-700">
                                            <span class="font-semibold">
                                                TSH {{ number_format($expense->amount) }}
                                            </span>
                                            — {{ $expense->category }}
                                            @if($expense->description)
                                                — {{ $expense->description }}
                                            @endif
                                            <span class="block text-xs text-gray-500 mt-1">
                                                {{ optional($expense->expense_date)->format('d/m/Y') }}
                                                @if($expense->reference)
                                                    · Ref: {{ $expense->reference }}
                                                @endif
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-900">
                                No available expenses have been loaded yet. This list will be populated
                                when the dashboard controller is updated; do not create a duplicate payout.
                            </div>
                        @endif
                        <p id="bagambakamoSelectedExpenseTotal" class="mt-2 text-sm font-semibold text-blue-700">
                            Selected expenses total: TSH 0
                        </p>
                    </div>

                    <div>
                        <label for="bagambakamoEventAmount" class="block mb-2 text-sm font-semibold">
                            Amount Given (TSH) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="amount" id="bagambakamoEventAmount"
                               value="{{ old('amount') }}" min="0" step="0.01"
                               class="w-full rounded-xl border-gray-300"
                               placeholder="Total event amount" required>
                        <p id="bagambakamoAmountHint" class="mt-1 text-xs text-gray-500">
                            Enter the amount paid out for this event.
                        </p>
                    </div>

                    <div>
                        <label for="bagambakamoContributionPerMember" class="block mb-2 text-sm font-semibold">
                            Contribution / Debt per Member (TSH) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="contribution_per_member" id="bagambakamoContributionPerMember"
                               value="{{ old('contribution_per_member', 10000) }}" min="0" step="0.01"
                               class="w-full rounded-xl border-gray-300" required>
                        <p class="mt-1 text-xs text-gray-500">
                            Enter the agreed debt for each member; it does not have to be the total divided equally.
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <label for="bagambakamoMoneyRecipient" class="block mb-2 text-sm font-semibold">
                            Money Recipient (optional)
                        </label>
                        <select name="recipient_member_id" id="bagambakamoMoneyRecipient"
                                class="w-full rounded-xl border-gray-300">
                            <option value="">Not specified / multiple recipients</option>
                            @foreach(\App\Models\Bagambakamo\Member::orderBy('full_name')->get() as $member)
                                <option value="{{ $member->id }}" @selected(old('recipient_member_id') == $member->id)>
                                    {{ $member->full_name }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-gray-500">
                            Recipient is not the same as event beneficiary. Linked expense records retain
                            their original money recipients.
                        </p>
                    </div>

                </div>

                <div class="px-6 py-4 border-t flex justify-end gap-3">
                    <button type="button" onclick="closeBagambakamoModal('eventModal')"
                            class="px-5 py-2.5 rounded-xl bg-gray-500 text-white">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl
                                   bg-yellow-500 text-gray-900 font-semibold">
                        <i class="fa-solid fa-floppy-disk mr-2"></i>
                        Save Event
                    </button>
                </div>

            </form>
        </div>
    </div>



{{-- ============================================================= --}}
{{-- EXISTING EXPENDITURE: LINK RECORDED M-KOBA SMS, NO NEW WITHDRAWALS --}}
{{-- ============================================================= --}}
<div id="sharedExpenditureModal" class="hidden fixed inset-0 z-[115] bg-black/60 p-4 items-center justify-center overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl my-auto max-h-[94vh] overflow-y-auto">
        <div class="px-6 py-4 border-b flex items-center justify-between">
            <div>
                <h3 class="font-bold text-xl text-gray-900">Existing Expenditure</h3>
                <p class="text-sm text-gray-500 mt-1">Group withdrawals already recorded; do not deduct cash again.</p>
            </div>
            <button type="button" onclick="closeBagambakamoModal('sharedExpenditureModal')"
                    aria-label="Close" class="text-gray-500"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="sharedExpenditureForm" method="POST" action="{{ route('bagambakamo.shared-expenditures.store') }}">
            @csrf
            <div class="p-6 space-y-4">
                <div>
                    <label class="block font-semibold text-sm mb-2">Recorded Expenditure <span class="text-red-500">*</span></label>
                    <select name="category" id="existingExpenseCategory" required
                            onchange="onExistingExpenseSelected()" class="w-full rounded-xl border-gray-300">
                        <option value="">Select a category and date</option>
                        @foreach($existingExpenseChoices as $expenseSet)
                            @php
                                $firstExpense = $expenseSet->first();
                                $setDate = optional($firstExpense->expense_date)->format('Y-m-d');
                            @endphp
                            <option value="{{ $firstExpense->category }}" data-date="{{ $setDate }}">
                                {{ $setDate }} · {{ $firstExpense->category }} ({{ $expenseSet->count() }} transactions, TSH {{ number_format($expenseSet->sum('amount')) }})
                            </option>
                        @endforeach
                    </select>
                    <input id="existingExpenseDate" type="hidden" name="expense_date" required>
                    <p class="text-xs text-gray-500 mt-1">All transactions of the same date and equivalent category are combined automatically.</p>
                </div>
                <div class="rounded-xl bg-gray-50 border border-gray-200 p-3 text-sm" id="existingExpensePreview">
                    Choose an expense above to see the actual total.
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-sm mb-2">Expected Amount (TSH) *</label>
                        <input id="existingExpectedAmount" name="expected_amount" type="number"
                               min="0.01" step="0.01" required class="w-full rounded-xl border-gray-300">
                    </div>
                    <div>
                        <label class="block font-semibold text-sm mb-2">Contribution / Debt per Member (TSH) *</label>
                        <input id="existingContributionAmount" name="contribution_per_member" type="number"
                               min="0" step="0.01" value="0" required
                               oninput="updateExistingContributionTotal()" class="w-full rounded-xl border-gray-300">
                        <p class="text-xs text-gray-500 mt-1">Enter 0 if no debt should be assigned.</p>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-4 border rounded-xl p-3">
                    <div>
                        <p class="font-semibold" id="existingMemberCount">Eligible members: —</p>
                        <p class="text-sm text-gray-500" id="existingContributionTotal">Total due: TSH 0</p>
                    </div>
                    <button type="button" onclick="viewExpenditureMembers('existing')"
                            class="border px-3 py-2 rounded-lg text-blue-700 font-semibold">View Members</button>
                </div>
                <p class="text-xs text-gray-500">The member list is a read-only preview. Eligible members are selected automatically.</p>
            </div>
            <div class="px-6 py-4 border-t flex justify-end gap-3">
                <button type="button" onclick="closeBagambakamoModal('sharedExpenditureModal')"
                        class="px-4 py-2 bg-gray-100 rounded-lg">Cancel</button>
                <button type="submit" class="px-5 py-2 bg-purple-600 text-white font-semibold rounded-lg">
                    Save Expenditure
                </button>
            </div>
        </form>
    </div>
</div>

{{-- One read-only, searchable list is shared by all forms. --}}
<div id="expenditureMembersModal" class="hidden fixed inset-0 z-[140] bg-black/60 p-4 items-center justify-center overflow-y-auto">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl my-auto max-h-[85vh] flex flex-col">
        <div class="p-5 border-b flex items-center justify-between">
            <h3 class="font-bold text-lg">Eligible Members <span id="expenditureMemberModalCount" class="text-sm text-gray-500"></span></h3>
            <button type="button" onclick="closeBagambakamoModal('expenditureMembersModal')" aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="px-5 pt-4">
            <input type="search" id="expenditureMembersSearch" oninput="filterExpenditureMembers()"
                   placeholder="Search member" class="w-full rounded-xl border-gray-300">
        </div>
        <div id="expenditureMembersList" class="overflow-y-auto p-5 space-y-2 text-sm">Loading...</div>
        <div class="p-4 border-t text-right">
            <button type="button" onclick="closeBagambakamoModal('expenditureMembersModal')"
                    class="px-4 py-2 bg-gray-100 rounded-lg font-semibold">Close</button>
        </div>
    </div>
</div>

    {{-- ============================================================= --}}
    {{-- PENDING M-KOBA TRANSACTION MODALS --}}
    {{-- ============================================================= --}}

    @if(isset($pendingTransactions))

        @foreach($pendingTransactions as $pendingTransaction)

            <div id="pendingTransactionModal{{ $pendingTransaction->id }}" class="hidden fixed inset-0 z-[120]
                                               bg-black/60 p-4
                                               items-center justify-center
                                               overflow-y-auto">

                <div class="bg-white rounded-2xl
                                                    shadow-2xl
                                                    w-full max-w-3xl
                                                    my-auto">

                    {{-- HEADER --}}
                    <div class="px-6 py-5 border-b
                                                        flex items-start justify-between
                                                        gap-4">

                        <div class="flex items-center gap-3">

                            <div class="w-12 h-12 rounded-xl
                                                                bg-orange-100
                                                                text-orange-600
                                                                flex items-center justify-center
                                                                text-xl shrink-0">

                                <i class="fa-solid fa-money-bill-transfer"></i>

                            </div>

                            <div>

                                <h3 class="text-xl font-bold text-gray-900">
                                    M-Koba Transaction Confirmation
                                </h3>

                                <div class="text-sm text-gray-500 mt-1">
                                    Confirm what this outgoing transaction was used for.
                                </div>

                            </div>

                        </div>

                        <span class="inline-flex
                                                             px-3 py-1.5
                                                             rounded-full
                                                             bg-orange-100
                                                             text-orange-700
                                                             text-xs font-bold">

                            Pending

                        </span>

                    </div>


                    {{-- AUTO-FILLED TRANSACTION DETAILS --}}
                    <div class="px-6 pt-6">

                        <div class="rounded-2xl
                                                            border border-gray-200
                                                            bg-gray-50
                                                            p-5">

                            <div class="grid grid-cols-1
                                                                sm:grid-cols-2
                                                                gap-5">

                                <div>

                                    <div class="text-xs font-semibold
                                                                        uppercase tracking-wide
                                                                        text-gray-500">

                                        Money Recipient

                                    </div>

                                    <div class="mt-1 text-base
                                                                        font-bold text-gray-900">

                                        {{ $pendingTransaction->member?->full_name
                        ?? $pendingTransaction->recipient_name
                        ?? '-' }}

                                    </div>

                                </div>


                                <div>

                                    <div class="text-xs font-semibold
                                                                        uppercase tracking-wide
                                                                        text-gray-500">

                                        Amount Given

                                    </div>

                                    <div class="mt-1 text-xl
                                                                        font-bold text-red-600">

                                        TSH {{ number_format($pendingTransaction->amount) }}

                                    </div>

                                </div>


                                <div>

                                    <div class="text-xs font-semibold
                                                                        uppercase tracking-wide
                                                                        text-gray-500">

                                        Transaction Date

                                    </div>

                                    <div class="mt-1 font-semibold text-gray-900">

                                        {{ optional($pendingTransaction->transaction_date)->format('d/m/Y H:i') }}

                                    </div>

                                </div>


                                <div>

                                    <div class="text-xs font-semibold
                                                                        uppercase tracking-wide
                                                                        text-gray-500">

                                        M-Koba Reference

                                    </div>

                                    <div class="mt-1 font-semibold
                                                                        text-gray-900">

                                        {{ $pendingTransaction->reference }}

                                    </div>

                                </div>


                                <div>

                                    <div class="text-xs font-semibold
                                                                        uppercase tracking-wide
                                                                        text-gray-500">

                                        Phone

                                    </div>

                                    <div class="mt-1 text-gray-900">

                                        {{ $pendingTransaction->recipient_phone ?: '-' }}

                                    </div>

                                </div>


                                <div>

                                    <div class="text-xs font-semibold
                                                                        uppercase tracking-wide
                                                                        text-gray-500">

                                        M-Koba Balance After Transaction

                                    </div>

                                    <div class="mt-1 font-semibold
                                                                        text-gray-900">

                                        @if($pendingTransaction->account_balance !== null)

                                            TSH {{ number_format($pendingTransaction->account_balance) }}

                                        @else

                                            -

                                        @endif

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- SELECT PURPOSE --}}
                    <div class="px-6 pt-5">

                        <div class="text-sm font-bold text-gray-800 mb-3">
                            What was this payment for?
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                            <button type="button" id="pendingEventButton{{ $pendingTransaction->id }}"
                                onclick="showPendingEventForm({{ $pendingTransaction->id }})" class="pending-purpose-button
                                                               w-full rounded-xl
                                                               border-2 border-blue-500
                                                               bg-blue-50
                                                               text-blue-700
                                                               px-4 py-4
                                                               font-bold
                                                               flex items-center justify-center gap-2
                                                               transition">

                                <i class="fa-solid fa-calendar-days"></i>

                                Event

                            </button>


                            <button type="button" id="pendingExpenseButton{{ $pendingTransaction->id }}"
                                onclick="showPendingExpenseForm({{ $pendingTransaction->id }})" class="pending-purpose-button
                                                               w-full rounded-xl
                                                               border border-gray-300
                                                               bg-white
                                                               text-gray-700
                                                               px-4 py-4
                                                               font-bold
                                                               flex items-center justify-center gap-2
                                                               hover:bg-gray-50
                                                               transition">

                                <i class="fa-solid fa-receipt"></i>

                                Expenditure

                            </button>

                        </div>

                    </div>


                    {{-- ===================================================== --}}
                    {{-- EVENT FORM: INDIVIDUAL / ALL MEMBERS --}}
                    {{-- ===================================================== --}}

                    <div id="pendingEventForm{{ $pendingTransaction->id }}" class="px-6 py-6">
                        <form method="POST" action="{{ route(
                            'bagambakamo.pending-transactions.event',
                            $pendingTransaction
                        ) }}">
                            @csrf

                            {{-- These values come from the M-Koba transaction. --}}
                            <input type="hidden" name="recipient_member_id"
                                   value="{{ $pendingTransaction->member_id }}">
                            <input type="hidden" name="event_amount"
                                   value="{{ $pendingTransaction->amount }}">
                            <input type="hidden" name="event_date"
                                   value="{{ optional($pendingTransaction->transaction_date)->format('Y-m-d') }}">
                            <input type="hidden" name="balance_source" value="event">

                            <div class="rounded-2xl border border-blue-100 bg-blue-50/40 p-5">
                                <div class="flex items-center gap-2 mb-5">
                                    <i class="fa-solid fa-calendar-check text-blue-600"></i>
                                    <h4 class="font-bold text-gray-900">Event Details</h4>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <div class="md:col-span-2">
                                        <label class="block mb-2 text-sm font-semibold">
                                            Beneficiary Type <span class="text-red-500">*</span>
                                        </label>
                                        <select name="beneficiary_scope"
                                                id="pendingBeneficiaryScope{{ $pendingTransaction->id }}"
                                                onchange="togglePendingBagambakamoBeneficiary({{ $pendingTransaction->id }})"
                                                class="w-full rounded-xl border-gray-300" required>
                                            <option value="individual">Individual Member</option>
                                            <option value="group">All Members (Group Event)</option>
                                        </select>
                                        <p class="mt-1 text-xs text-gray-500">
                                            The M-Koba money recipient does not have to be the event beneficiary.
                                        </p>
                                    </div>

                                    <div>
                                        <label class="block mb-2 text-sm font-semibold">
                                            Event Type <span class="text-red-500">*</span>
                                        </label>
                                        <select name="type" class="w-full rounded-xl border-gray-300" required>
                                            <option value="">Select event type</option>
                                            <option value="msiba">Msiba</option>
                                            <option value="sherehe">Sherehe</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block mb-2 text-sm font-semibold">
                                            Contribution / Debt per Member
                                            <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" name="contribution_per_member"
                                               value="10000" min="0" step="0.01"
                                               class="w-full rounded-xl border-gray-300" required>
                                    </div>

                                    <div id="pendingIndividualBeneficiary{{ $pendingTransaction->id }}">
                                        <label class="block mb-2 text-sm font-semibold">
                                            Individual Beneficiary <span class="text-red-500">*</span>
                                        </label>
                                        <select name="member_id"
                                                id="pendingEventMemberId{{ $pendingTransaction->id }}"
                                                class="w-full rounded-xl border-gray-300" required>
                                            <option value="">Select beneficiary</option>
                                            @foreach(\App\Models\Bagambakamo\Member::orderBy('full_name')->get() as $member)
                                                <option value="{{ $member->id }}"
                                                    @selected($pendingTransaction->member_id == $member->id)>
                                                    {{ $member->full_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <p class="mt-1 text-xs text-gray-500">
                                            Defaults to the recipient, but can be changed if someone else benefited.
                                        </p>
                                    </div>

                                    <div class="hidden" id="pendingAllBeneficiaries{{ $pendingTransaction->id }}">
                                        <label class="block mb-2 text-sm font-semibold">
                                            Beneficiaries
                                        </label>
                                        <input type="text" value="All Members"
                                               class="w-full rounded-xl border-gray-200 bg-blue-50 text-blue-800"
                                               readonly>
                                    </div>

                                    <div>
                                        <label class="block mb-2 text-sm font-semibold">
                                            Amount Given
                                        </label>
                                        <input type="text" value="TSH {{ number_format($pendingTransaction->amount) }}"
                                               class="w-full rounded-xl border-gray-200 bg-gray-100 text-gray-700"
                                               readonly>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label class="block mb-2 text-sm font-semibold">Description</label>
                                        <input type="text" name="description" maxlength="255"
                                               class="w-full rounded-xl border-gray-300"
                                               placeholder="Purpose of the event (optional)">
                                    </div>

                                    <div>
                                        <label class="block mb-2 text-sm font-semibold">Money Recipient</label>
                                        <input type="text"
                                               value="{{ $pendingTransaction->member?->full_name ?? $pendingTransaction->recipient_name }}"
                                               class="w-full rounded-xl border-gray-200 bg-gray-100 text-gray-700"
                                               readonly>
                                    </div>

                                    <div>
                                        <label class="block mb-2 text-sm font-semibold">Event Date</label>
                                        <input type="text"
                                               value="{{ optional($pendingTransaction->transaction_date)->format('d/m/Y') }}"
                                               class="w-full rounded-xl border-gray-200 bg-gray-100 text-gray-700"
                                               readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                                <button type="button"
                                        onclick="closeBagambakamoModal('pendingTransactionModal{{ $pendingTransaction->id }}')"
                                        class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-700 font-semibold hover:bg-gray-200">
                                    Review Later
                                </button>
                                <button type="submit"
                                        class="px-5 py-2.5 rounded-xl bg-blue-600 text-white font-semibold hover:bg-blue-700">
                                    <i class="fa-solid fa-floppy-disk mr-2"></i>
                                    Save Event
                                </button>
                            </div>
                        </form>
                    </div>


                    {{-- ===================================================== --}}
                    {{-- EXPENDITURE FORM --}}
                    {{-- ===================================================== --}}

                    <div id="pendingExpenseForm{{ $pendingTransaction->id }}" class="hidden px-6 py-6">

                        <form method="POST" action="{{ route(
                        'bagambakamo.pending-transactions.expense',
                        $pendingTransaction
                    ) }}">

                            @csrf

                            <div class="rounded-2xl
                                                                border border-purple-100
                                                                bg-purple-50/40
                                                                p-5">

                                <div class="flex items-center gap-2 mb-5">

                                    <i class="fa-solid fa-receipt
                                                                      text-purple-600"></i>

                                    <h4 class="font-bold text-gray-900">
                                        Expenditure Details
                                    </h4>

                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">


                                    <div>

                                        <label class="block mb-2
                                                                              text-sm font-semibold">

                                            Expense Category
                                            <span class="text-red-500">*</span>

                                        </label>

                                        <input type="text" name="category" id="pendingExpenseCategory{{ $pendingTransaction->id }}"
                                            data-expense-date="{{ optional($pendingTransaction->transaction_date)->format('Y-m-d') }}"
                                            data-expense-amount="{{ $pendingTransaction->amount }}"
                                            onchange="previewExpenditureForm({{ $pendingTransaction->id }})" class="w-full rounded-xl
                                                                           border-gray-300"
                                            placeholder="e.g. Transport, Food, Office" required>

                                    </div>


                                    <div>

                                        <label class="block mb-2
                                                                              text-sm font-semibold">

                                            Money Recipient

                                        </label>

                                        <input type="text" value="{{ $pendingTransaction->member?->full_name
                        ?? $pendingTransaction->recipient_name }}" class="w-full rounded-xl
                                                                           border-gray-200
                                                                           bg-gray-100
                                                                           text-gray-700" readonly>

                                    </div>


                                    <div>

                                        <label class="block mb-2
                                                                              text-sm font-semibold">

                                            Amount

                                        </label>

                                        <input type="text" value="TSH {{ number_format($pendingTransaction->amount) }}" class="w-full rounded-xl
                                                                           border-gray-200
                                                                           bg-gray-100
                                                                           text-gray-700" readonly>

                                    </div>


                                    <div>

                                        <label class="block mb-2
                                                                              text-sm font-semibold">

                                            Expense Date

                                        </label>

                                        <input type="text"
                                            value="{{ optional($pendingTransaction->transaction_date)->format('d/m/Y') }}" class="w-full rounded-xl
                                                                           border-gray-200
                                                                           bg-gray-100
                                                                           text-gray-700" readonly>

                                    </div>


                                    <div class="md:col-span-2">

                                        <label class="block mb-2
                                                                              text-sm font-semibold">

                                            Description

                                        </label>

                                        <input type="text" name="description" class="w-full rounded-xl
                                                                           border-gray-300" placeholder="Describe the expenditure">

                                    </div>


                                    <div class="md:col-span-2">

                                        <label class="block mb-2
                                                                              text-sm font-semibold">

                                            Notes

                                        </label>

                                        <textarea name="notes" rows="3" class="w-full rounded-xl
                                                                           border-gray-300"
                                            placeholder="Additional notes (optional)"></textarea>

                                    </div>

                                </div>


<div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block mb-2 text-sm font-semibold">Expected Amount (TSH) *</label>
        <input id="pendingExpectedAmount{{ $pendingTransaction->id }}" name="expected_amount"
               type="number" min="0.01" step="0.01" required
               class="w-full rounded-xl border-gray-300"
               placeholder="Total amount approved">
    </div>
    <div>
        <label class="block mb-2 text-sm font-semibold">Contribution / Debt per Member (TSH) *</label>
        <input id="pendingDebtPerMember{{ $pendingTransaction->id }}" name="contribution_per_member"
               type="number" min="0" step="0.01" value="0" required
               oninput="updatePendingExpenditureTotal({{ $pendingTransaction->id }})"
               class="w-full rounded-xl border-gray-300">
        <p class="text-xs text-gray-500 mt-1">Enter 0 if no member contribution is required.</p>
    </div>
</div>
<div id="pendingGroupPreview{{ $pendingTransaction->id }}"
     class="mt-4 rounded-xl border bg-gray-50 p-3 text-sm text-gray-700">
    Enter the category to check if this expenditure already exists.
</div>
<div class="mt-3 rounded-xl border p-3 flex items-center justify-between gap-3">
    <div>
        <div id="pendingMemberCount{{ $pendingTransaction->id }}" class="font-semibold">Eligible members: —</div>
        <div id="pendingDebtTotal{{ $pendingTransaction->id }}" class="text-sm text-gray-500">Total due: TSH 0</div>
    </div>
    <button type="button" onclick="viewExpenditureMembers({{ $pendingTransaction->id }})"
            class="border px-3 py-2 rounded-lg text-blue-700 font-semibold">View Members</button>
</div>

                            </div>


                            <div class="mt-5
                                                                flex flex-col-reverse
                                                                sm:flex-row
                                                                sm:justify-end
                                                                gap-3">

                                <button type="button" onclick="closeBagambakamoModal(
                                                                'pendingTransactionModal{{ $pendingTransaction->id }}'
                                                            )" class="px-5 py-2.5
                                                                   rounded-xl
                                                                   bg-gray-100
                                                                   text-gray-700
                                                                   font-semibold
                                                                   hover:bg-gray-200">

                                    Review Later

                                </button>

                                <button type="submit" class="px-5 py-2.5
                                                                   rounded-xl
                                                                   bg-purple-600
                                                                   text-white
                                                                   font-semibold
                                                                   hover:bg-purple-700">

                                    <i class="fa-solid fa-floppy-disk mr-2"></i>

                                    Save Expenditure

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>

        @endforeach

    @endif



    {{-- ============================================================= --}}
    {{-- CHART + MODAL JS --}}
    {{-- ============================================================= --}}

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>

        /*
        |--------------------------------------------------------------------------
        | OPEN MODAL
        |--------------------------------------------------------------------------
        */

        function openBagambakamoModal(id) {

            const modal =
                document.getElementById(id);

            if (!modal) {
                return;
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            document.body.classList.add('overflow-hidden');
        }


        /*
        |--------------------------------------------------------------------------
        | CLOSE MODAL
        |--------------------------------------------------------------------------
        */

        function closeBagambakamoModal(id) {

            const modal =
                document.getElementById(id);

            if (!modal) {
                return;
            }

            modal.classList.remove('flex');
            modal.classList.add('hidden');

            document.body.classList.remove('overflow-hidden');
        }


        function updateBagambakamoLinkedExpenseTotal() {
            const block = document.getElementById('bagambakamoExistingExpensesBlock');
            const amountInput = document.getElementById('bagambakamoEventAmount');
            const totalText = document.getElementById('bagambakamoSelectedExpenseTotal');
            if (!block || !amountInput || !totalText) return;

            const checked = block.querySelectorAll('input[name="expense_ids[]"]:checked:not(:disabled)');
            let totalCents = 0;
            checked.forEach(function (checkbox) {
                totalCents += Math.round(Number(checkbox.dataset.expenseAmount || 0) * 100);
            });
            const total = totalCents / 100;
            const formatter = new Intl.NumberFormat('en-US', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            });
            totalText.textContent = 'Selected expenses total: TSH ' + formatter.format(total);

            const source = document.getElementById('bagambakamoBalanceSource');
            if (source && source.value === 'expenses') {
                amountInput.value = checked.length ? total.toFixed(2) : '';
            }
        }

        function toggleBagambakamoEventFunding() {
            const source = document.getElementById('bagambakamoBalanceSource');
            const block = document.getElementById('bagambakamoExistingExpensesBlock');
            const amountInput = document.getElementById('bagambakamoEventAmount');
            const hint = document.getElementById('bagambakamoAmountHint');
            if (!source || !block || !amountInput || !hint) return;

            const useExpenses = source.value === 'expenses';
            block.classList.toggle('hidden', !useExpenses);
            amountInput.readOnly = useExpenses;
            hint.textContent = useExpenses
                ? 'Calculated from selected expenses; these payments must not be deducted twice.'
                : 'Enter the amount paid out for this event.';

            block.querySelectorAll('input[name="expense_ids[]"]').forEach(function (checkbox) {
                checkbox.disabled = !useExpenses;
            });
            if (useExpenses) {
                updateBagambakamoLinkedExpenseTotal();
            }
        }


/*
|--------------------------------------------------------------------------
| EXPENDITURE PREVIEW (READ ONLY) AND AUTOMATIC GROUP MATCHING
|--------------------------------------------------------------------------
*/
const expenditurePreviewCache = {};
let expenditureMemberRows = [];
const moneyFormat = n => 'TSH ' + new Intl.NumberFormat('en-US', {maximumFractionDigits: 2}).format(Number(n || 0));

async function getExpenditurePreview(date, category) {
    const key = date + '|' + category.trim().toLowerCase();
    if (expenditurePreviewCache[key]) return expenditurePreviewCache[key];
    const url = new URL(@json(route('bagambakamo.dashboard')), window.location.origin);
    url.searchParams.set('expenditure_preview_date', date);
    url.searchParams.set('expenditure_preview_category', category);
    const response = await fetch(url.toString(), {headers: {'Accept': 'application/json'}});
    if (!response.ok) throw new Error('Could not load member/expenditure preview.');
    const data = await response.json();
    expenditurePreviewCache[key] = data;
    return data;
}

async function previewExpenditureForm(id) {
    const category = document.getElementById('pendingExpenseCategory' + id)?.value.trim();
    const date = document.getElementById('pendingExpenseCategory' + id)?.dataset.expenseDate;
    if (!date || !category) return;
    const box = document.getElementById('pendingGroupPreview' + id);
    try {
        const data = await getExpenditurePreview(date, category);
        const expected = document.getElementById('pendingExpectedAmount' + id);
        const contribution = document.getElementById('pendingDebtPerMember' + id);
        const newAmount = Number(document.getElementById('pendingExpenseCategory' + id)?.dataset.expenseAmount || 0);
        if (data.existing_group) {
            expected.value = data.expected_amount;
            contribution.value = data.contribution_per_member;
            expected.readOnly = true;
            contribution.readOnly = true;
        } else {
            expected.readOnly = false;
            contribution.readOnly = false;
        }
        box.textContent = (data.existing_group ? 'Existing expenditure: ' : 'New expenditure: ') +
            moneyFormat(data.recorded_amount) + ' already recorded; ' +
            moneyFormat(data.recorded_amount + newAmount) + ' including this SMS.' +
            (data.existing_group ? ' Expected total: ' + moneyFormat(data.expected_amount) + '. Debts will NOT be duplicated.' : '');
        document.getElementById('pendingMemberCount' + id).textContent = 'Eligible members: ' + data.member_count;
        updatePendingExpenditureTotal(id, data.member_count);
    } catch (error) {
        box.textContent = error.message;
    }
}

function updatePendingExpenditureTotal(id, countOverride) {
    const category = document.getElementById('pendingExpenseCategory' + id)?.value.trim();
    const date = document.getElementById('pendingExpenseCategory' + id)?.dataset.expenseDate;
    const data = expenditurePreviewCache[(date || '') + '|' + (category || '').toLowerCase()];
    const count = countOverride ?? (data?.member_count ?? 0);
    const perMember = Number(document.getElementById('pendingDebtPerMember' + id)?.value || 0);
    document.getElementById('pendingDebtTotal' + id).textContent = 'Total due: ' + moneyFormat(count * perMember);
}

function onExistingExpenseSelected() {
    const select = document.getElementById('existingExpenseCategory');
    const option = select.options[select.selectedIndex];
    const date = option?.dataset.date || '';
    document.getElementById('existingExpenseDate').value = date;
    if (date && select.value) previewExistingExpenditure();
}

async function previewExistingExpenditure() {
    const date = document.getElementById('existingExpenseDate').value;
    const category = document.getElementById('existingExpenseCategory').value;
    if (!date || !category) return;
    const box = document.getElementById('existingExpensePreview');
    try {
        const data = await getExpenditurePreview(date, category);
        const expected = document.getElementById('existingExpectedAmount');
        const contribution = document.getElementById('existingContributionAmount');
        if (data.existing_group) {
            expected.value = data.expected_amount;
            contribution.value = data.contribution_per_member;
            expected.readOnly = true;
            contribution.readOnly = true;
        } else {
            expected.readOnly = false;
            contribution.readOnly = false;
        }
        box.textContent = data.recorded_transactions + ' recorded transaction(s), total ' + moneyFormat(data.recorded_amount) +
            (data.existing_group ? '. Existing group, debts will NOT be duplicated.' : '. No new cash withdrawal will be created.');
        document.getElementById('existingMemberCount').textContent = 'Eligible members: ' + data.member_count;
        updateExistingContributionTotal();
    } catch (error) {
        box.textContent = error.message;
    }
}

function updateExistingContributionTotal() {
    const category = document.getElementById('existingExpenseCategory')?.value.trim().toLowerCase();
    const date = document.getElementById('existingExpenseDate')?.value;
    const data = expenditurePreviewCache[(date || '') + '|' + (category || '')];
    const perMember = Number(document.getElementById('existingContributionAmount')?.value || 0);
    document.getElementById('existingContributionTotal').textContent =
        'Total due: ' + moneyFormat((data?.member_count || 0) * perMember);
}

async function viewExpenditureMembers(id) {
    const isExisting = id === 'existing';
    const date = isExisting
        ? document.getElementById('existingExpenseDate')?.value
        : document.getElementById('pendingExpenseCategory' + id)?.dataset.expenseDate;
    const category = isExisting
        ? document.getElementById('existingExpenseCategory')?.value
        : document.getElementById('pendingExpenseCategory' + id)?.value.trim();
    if (!date || !category) {
        alert('Select or enter Expense Category first.');
        return;
    }
    try {
        const data = await getExpenditurePreview(date, category);
        expenditureMemberRows = data.members || [];
        document.getElementById('expenditureMembersSearch').value = '';
        document.getElementById('expenditureMemberModalCount').textContent = '(' + expenditureMemberRows.length + ')';
        filterExpenditureMembers();
        openBagambakamoModal('expenditureMembersModal');
    } catch (error) {
        alert(error.message);
    }
}

function filterExpenditureMembers() {
    const query = document.getElementById('expenditureMembersSearch').value.toLowerCase().trim();
    const list = document.getElementById('expenditureMembersList');
    list.replaceChildren();
    const matched = expenditureMemberRows.filter(m => m.name.toLowerCase().includes(query));
    if (!matched.length) {
        list.textContent = 'No members found.';
        return;
    }
    matched.forEach(m => {
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between border rounded-lg p-2 gap-2';
        const name = document.createElement('span');
        name.textContent = m.name;
        const type = document.createElement('span');
        type.className = 'text-xs text-gray-500';
        type.textContent = m.type === 'guest' ? 'Guest' : 'Regular';
        row.append(name, type);
        list.append(row);
    });
}

        /*
        |--------------------------------------------------------------------------
        | PENDING M-KOBA EVENT BENEFICIARY
        |--------------------------------------------------------------------------
        */

        function togglePendingBagambakamoBeneficiary(id) {
            const scope = document.getElementById('pendingBeneficiaryScope' + id);
            const individual = document.getElementById('pendingIndividualBeneficiary' + id);
            const group = document.getElementById('pendingAllBeneficiaries' + id);
            const memberId = document.getElementById('pendingEventMemberId' + id);
            if (!scope || !individual || !group || !memberId) return;

            const isGroup = scope.value === 'group';
            individual.classList.toggle('hidden', isGroup);
            group.classList.toggle('hidden', !isGroup);
            memberId.disabled = isGroup;
            memberId.required = !isGroup;
        }

        document.addEventListener('DOMContentLoaded', function () {
            toggleBagambakamoEventScope();
            toggleBagambakamoEventFunding();
        });


        /*
        |--------------------------------------------------------------------------
        | PENDING TRANSACTION - EVENT FORM
        |--------------------------------------------------------------------------
        */

        function showPendingEventForm(id) {

            const eventForm =
                document.getElementById(
                    'pendingEventForm' + id
                );

            const expenseForm =
                document.getElementById(
                    'pendingExpenseForm' + id
                );

            const eventButton =
                document.getElementById(
                    'pendingEventButton' + id
                );

            const expenseButton =
                document.getElementById(
                    'pendingExpenseButton' + id
                );


            if (eventForm) {
                eventForm.classList.remove('hidden');
            }

            if (expenseForm) {
                expenseForm.classList.add('hidden');
            }


            if (eventButton) {

                eventButton.classList.remove(
                    'border-gray-300',
                    'bg-white',
                    'text-gray-700'
                );

                eventButton.classList.add(
                    'border-blue-500',
                    'bg-blue-50',
                    'text-blue-700'
                );
            }


            if (expenseButton) {

                expenseButton.classList.remove(
                    'border-purple-500',
                    'bg-purple-50',
                    'text-purple-700'
                );

                expenseButton.classList.add(
                    'border-gray-300',
                    'bg-white',
                    'text-gray-700'
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | PENDING TRANSACTION - EXPENDITURE FORM
        |--------------------------------------------------------------------------
        */

        function showPendingExpenseForm(id) {

            const eventForm =
                document.getElementById(
                    'pendingEventForm' + id
                );

            const expenseForm =
                document.getElementById(
                    'pendingExpenseForm' + id
                );

            const eventButton =
                document.getElementById(
                    'pendingEventButton' + id
                );

            const expenseButton =
                document.getElementById(
                    'pendingExpenseButton' + id
                );


            if (eventForm) {
                eventForm.classList.add('hidden');
            }

            if (expenseForm) {
                expenseForm.classList.remove('hidden');
            }


            if (expenseButton) {

                expenseButton.classList.remove(
                    'border-gray-300',
                    'bg-white',
                    'text-gray-700'
                );

                expenseButton.classList.add(
                    'border-purple-500',
                    'bg-purple-50',
                    'text-purple-700'
                );
            }


            if (eventButton) {

                eventButton.classList.remove(
                    'border-blue-500',
                    'bg-blue-50',
                    'text-blue-700'
                );

                eventButton.classList.add(
                    'border-gray-300',
                    'bg-white',
                    'text-gray-700'
                );
            }
        }


        /*
        |--------------------------------------------------------------------------
        | CLOSE STANDARD MODALS WHEN CLICKING BACKDROP
        |--------------------------------------------------------------------------
        */

        document.querySelectorAll(
            '#memberModal, #paymentModal, #eventModal, #sharedExpenditureModal, #expenditureMembersModal'
        ).forEach(function (modal) {

            modal.addEventListener(
                'click',
                function (event) {

                    if (event.target === modal) {

                        closeBagambakamoModal(
                            modal.id
                        );
                    }
                }
            );

        });


        /*
        |--------------------------------------------------------------------------
        | AUTO OPEN FIRST PENDING TRANSACTION
        |--------------------------------------------------------------------------
        |
        | Every time the admin opens Bagambakamo, if an outgoing M-Koba
        | transaction is waiting, the oldest pending transaction opens.
        |
        */

        document.addEventListener(
            'DOMContentLoaded',
            function () {

                @if(
                        isset($pendingTransactions)
                        &&
                        $pendingTransactions->isNotEmpty()
                    )

                    openBagambakamoModal(
                        'pendingTransactionModal{{ $pendingTransactions->first()->id }}'
                    );

                @endif

                }
        );


        /*
        |--------------------------------------------------------------------------
        | CHART
        |--------------------------------------------------------------------------
        */

        const chartCanvas =
            document.getElementById(
                'bagambakamoChart'
            );


        if (chartCanvas) {

            new Chart(
                chartCanvas,
                {
                    type: 'line',

                    data: {

                        labels: [
                            'Jan',
                            'Feb',
                            'Mar',
                            'Apr',
                            'May',
                            'Jun',
                            'Jul',
                            'Aug',
                            'Sep',
                            'Oct',
                            'Nov',
                            'Dec'
                        ],

                        datasets: [

                            {
                                label: 'Payments',
                                data: @json($monthlyPaymentChart),
                                borderColor: '#16a34a',
                                backgroundColor: 'rgba(22,163,74,0.10)',
                                borderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.35,
                                fill: true
                            },

                            {
                                label: 'Events',
                                data: @json($monthlyEventChart),
                                borderColor: '#dc2626',
                                backgroundColor: 'rgba(220,38,38,0.08)',
                                borderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                tension: 0.35,
                                fill: true
                            }

                        ]

                    },

                    options: {

                        responsive: true,

                        maintainAspectRatio: false,

                        interaction: {
                            mode: 'index',
                            intersect: false
                        },

                        plugins: {

                            legend: {
                                position: 'top'
                            }

                        },

                        scales: {

                            y: {

                                beginAtZero: true,

                                ticks: {

                                    callback: function (value) {

                                        return new Intl.NumberFormat(
                                            'en-US'
                                        ).format(value);
                                    }

                                }

                            }

                        }

                    }

                }
            );
        }


        /*
        |--------------------------------------------------------------------------
        | SUCCESS ALERT AUTO REMOVE
        |--------------------------------------------------------------------------
        */

        setTimeout(
            function () {

                const alert =
                    document.getElementById(
                        'successAlert'
                    );

                if (alert) {
                    alert.remove();
                }

            },
            4000
        );

    </script>

@endsection