@extends('reports.partials.layout', ['reportTitle' => 'Payments Report'])

@section('content')


{{-- FILTERS --}}

<table
    class="filters"
    cellpadding="0"
    cellspacing="0"
>

    <tr>

        <td width="17%">

            <div class="filter-label">
                From Date
            </div>

            <div class="filter-value">

                {{ \Carbon\Carbon::parse(
                    $filters['from_date']
                )->format('d M Y') }}

            </div>

        </td>


        <td width="17%">

            <div class="filter-label">
                To Date
            </div>

            <div class="filter-value">

                {{ \Carbon\Carbon::parse(
                    $filters['to_date']
                )->format('d M Y') }}

            </div>

        </td>


        <td width="16%">

            <div class="filter-label">
                Group By
            </div>

            <div class="filter-value">

                {{ ucfirst(
                    $filters['group_by']
                ) }}

            </div>

        </td>


        <td width="17%">

            <div class="filter-label">
                Status
            </div>

            <div class="filter-value">

                {{ $filters['payment_status']
                    ? ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $filters['payment_status']
                        )
                    )
                    : 'All Statuses'
                }}

            </div>

        </td>


        <td width="17%">

            <div class="filter-label">
                Method
            </div>

            <div class="filter-value">

                {{ $filters['payment_method']
                    ? ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $filters['payment_method']
                        )
                    )
                    : 'All Methods'
                }}

            </div>

        </td>


        <td width="16%">

            <div class="filter-label">
                Plan
            </div>

            <div class="filter-value">

                {{ $filters['plan_name']
                    ?? 'All Plans'
                }}

            </div>

        </td>

    </tr>

</table>


{{-- SUMMARY COUNTS --}}

<table
    class="summary"
    cellpadding="0"
    cellspacing="0"
>

    <tr>

        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Total Payments
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['total_payments']
                ) }}

            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Paid
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['paid_payments']
                ) }}

            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Pending
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['pending_payments']
                ) }}

            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Rejected
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['rejected_payments']
                ) }}

            </div>

        </td>

    </tr>

</table>


{{-- SUMMARY AMOUNTS --}}

<table
    class="summary"
    cellpadding="0"
    cellspacing="0"
>

    <tr>

        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Total Amount
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['total_amount'],
                    2
                ) }}

            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Paid Amount
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['paid_amount'],
                    2
                ) }}

            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Pending Amount
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['pending_amount'],
                    2
                ) }}

            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Rejected Amount
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['rejected_amount'],
                    2
                ) }}

            </div>

        </td>

    </tr>

</table>


{{-- PAYMENTS BY PERIOD --}}

<div class="section-title">

    Payments By
    {{ ucfirst($filters['group_by']) }}

</div>


<table class="data-table">

    <thead>

        <tr>

            <th width="45%">
                Period
            </th>

            <th width="25%" class="text-right">
                Payments
            </th>

            <th width="30%" class="text-right">
                Amount
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse ($payments_by_period as $item)

            <tr>

                <td>
                    {{ $item['period'] }}
                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['payments_count']
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['total_amount'],
                        2
                    ) }}

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="3" class="empty">
                    No payments found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>


{{-- PAYMENTS BY STATUS --}}

<div class="section-title">
    Payments By Status
</div>


<table class="data-table">

    <thead>

        <tr>

            <th width="45%">
                Status
            </th>

            <th width="25%" class="text-right">
                Payments
            </th>

            <th width="30%" class="text-right">
                Amount
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse ($payments_by_status as $item)

            <tr>

                <td>

                    {{ ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $item['payment_status']
                        )
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['payments_count']
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['total_amount'],
                        2
                    ) }}

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="3" class="empty">
                    No payment status data found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>


{{-- PAYMENTS BY METHOD --}}

<div class="section-title">
    Payments By Method
</div>


<table class="data-table">

    <thead>

        <tr>

            <th width="45%">
                Method
            </th>

            <th width="25%" class="text-right">
                Payments
            </th>

            <th width="30%" class="text-right">
                Amount
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse ($payments_by_method as $item)

            <tr>

                <td>

                    {{ ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $item['payment_method']
                        )
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['payments_count']
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['total_amount'],
                        2
                    ) }}

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="3" class="empty">
                    No payment method data found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>


{{-- PAYMENTS BY PLAN --}}

<div class="section-title">
    Payments By Plan
</div>


<table class="data-table">

    <thead>

        <tr>

            <th width="45%">
                Plan
            </th>

            <th width="25%" class="text-right">
                Payments
            </th>

            <th width="30%" class="text-right">
                Amount
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse ($payments_by_plan as $item)

            <tr>

                <td>
                    {{ $item['plan_name'] }}
                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['payments_count']
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['total_amount'],
                        2
                    ) }}

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="3" class="empty">
                    No plan data found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>


{{-- PENDING PAYMENTS --}}

<div class="section-title">
    Pending Payments
</div>


<table class="data-table">

    <thead>

        <tr>

            <th>ID</th>
            <th>Client</th>
            <th>Plan</th>
            <th>Method</th>
            <th class="text-right">Amount</th>
            <th>Created At</th>

        </tr>

    </thead>


    <tbody>

        @forelse ($pending_payments as $payment)

            <tr>

                <td>
                    {{ $payment->id }}
                </td>

                <td>
                    {{ $payment->client_name ?? '-' }}
                </td>

                <td>
                    {{ $payment->plan_name ?? '-' }}
                </td>

                <td>

                    {{ ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $payment->payment_method
                        )
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        (float) $payment->amount,
                        2
                    ) }}

                </td>

                <td>

                    {{ \Carbon\Carbon::parse(
                        $payment->created_at
                    )->format('d M Y H:i') }}

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="6" class="empty">
                    No pending payments.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>


{{-- REJECTED PAYMENTS --}}

<div class="section-title">
    Rejected Payments
</div>


<table class="data-table">

    <thead>

        <tr>

            <th>ID</th>
            <th>Client</th>
            <th>Method</th>
            <th class="text-right">Amount</th>
            <th>Rejected By</th>
            <th>Reason</th>

        </tr>

    </thead>


    <tbody>

        @forelse ($rejected_payments as $payment)

            <tr>

                <td>
                    {{ $payment->id }}
                </td>

                <td>
                    {{ $payment->client_name ?? '-' }}
                </td>

                <td>

                    {{ ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $payment->payment_method
                        )
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        (float) $payment->amount,
                        2
                    ) }}

                </td>

                <td>
                    {{ $payment->rejected_by_name ?? '-' }}
                </td>

                <td>
                    {{ $payment->rejection_reason ?? '-' }}
                </td>

            </tr>

        @empty

            <tr>
                <td colspan="6" class="empty">
                    No rejected payments.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>


{{-- ALL PAYMENT DETAILS --}}

<div class="section-title">
    Payment Details
</div>


<table class="data-table">

    <thead>

        <tr>

            <th>ID</th>
            <th>Client</th>
            <th>Plan</th>
            <th>Method</th>
            <th>Status</th>
            <th class="text-right">Amount</th>
            <th>Created</th>
            <th>Verified / Rejected By</th>

        </tr>

    </thead>


    <tbody>

        @forelse ($payments as $payment)

            @php

                $statusClass = match (
                    $payment->payment_status
                ) {

                    'paid' =>
                        'status-paid',

                    'pending' =>
                        'status-pending',

                    'rejected' =>
                        'status-rejected',

                    default =>
                        'status-default',
                };

            @endphp

            <tr>

                <td>
                    {{ $payment->id }}
                </td>

                <td>

                    {{ $payment->client_name ?? '-' }}

                    @if ($payment->client_email)

                        <br>

                        <span
                            style="
                                color:#8C8178;
                                font-size:7px;
                            "
                        >
                            {{ $payment->client_email }}
                        </span>

                    @endif

                </td>

                <td>
                    {{ $payment->plan_name ?? '-' }}
                </td>

                <td>

                    {{ ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $payment->payment_method
                        )
                    ) }}

                </td>

                <td>

                    <span class="{{ $statusClass }}">

                        {{ ucwords(
                            str_replace(
                                '_',
                                ' ',
                                $payment->payment_status
                            )
                        ) }}

                    </span>

                </td>

                <td class="text-right">

                    {{ number_format(
                        (float) $payment->amount,
                        2
                    ) }}

                </td>

                <td>

                    {{ \Carbon\Carbon::parse(
                        $payment->created_at
                    )->format('d M Y H:i') }}

                </td>

                <td>

                    @if ($payment->payment_status === 'paid')

                        {{ $payment->verified_by_name ?? '-' }}

                    @elseif ($payment->payment_status === 'rejected')

                        {{ $payment->rejected_by_name ?? '-' }}

                    @else

                        -

                    @endif

                </td>

            </tr>

        @empty

            <tr>
                <td colspan="8" class="empty">
                    No payments found.
                </td>
            </tr>

        @endforelse

    </tbody>

</table>

@endsection
