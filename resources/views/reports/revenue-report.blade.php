@extends('reports.partials.layout', ['reportTitle' => 'Revenue Report'])

@section('content')


{{-- ========================================================= --}}
{{-- FILTERS --}}
{{-- ========================================================= --}}

<table
    class="filters"
    cellpadding="0"
    cellspacing="0"
>

    <tr>

        <td width="20%">

            <div class="filter-label">
                From Date
            </div>

            <div class="filter-value">

                {{ \Carbon\Carbon::parse(
                    $filters['from_date']
                )->format('d M Y') }}

            </div>

        </td>


        <td width="20%">

            <div class="filter-label">
                To Date
            </div>

            <div class="filter-value">

                {{ \Carbon\Carbon::parse(
                    $filters['to_date']
                )->format('d M Y') }}

            </div>

        </td>


        <td width="20%">

            <div class="filter-label">
                Group By
            </div>

            <div class="filter-value">

                {{ ucfirst(
                    $filters['group_by']
                ) }}

            </div>

        </td>


        <td width="20%">

            <div class="filter-label">
                Payment Method
            </div>

            <div class="filter-value">

                @if ($filters['payment_method'])

                    {{ ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $filters['payment_method']
                        )
                    ) }}

                @else

                    All Methods

                @endif

            </div>

        </td>


        <td width="20%">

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


{{-- ========================================================= --}}
{{-- SUMMARY --}}
{{-- ========================================================= --}}

<table
    class="summary"
    cellpadding="0"
    cellspacing="0"
>

    <tr>

        <td
            width="23.5%"
            class="summary-card"
        >

            <div class="summary-label">
                Total Revenue
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['total_revenue'],
                    2
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="23.5%"
            class="summary-card"
        >

            <div class="summary-label">
                Successful Payments
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['successful_payments']
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="23.5%"
            class="summary-card"
        >

            <div class="summary-label">
                Average Payment
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['average_payment'],
                    2
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="23.5%"
            class="summary-card"
        >

            <div class="summary-label">
                Highest Payment
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['highest_payment'],
                    2
                ) }}

            </div>

        </td>

    </tr>

</table>


{{-- ========================================================= --}}
{{-- REVENUE BY PERIOD --}}
{{-- ========================================================= --}}

<div class="section-title">

    Revenue By
    {{ ucfirst(
        $filters['group_by']
    ) }}

</div>


<table
    class="data-table"
    cellpadding="0"
    cellspacing="0"
>

    <thead>

        <tr>

            <th width="45%">
                Period
            </th>

            <th
                width="25%"
                class="text-right"
            >
                Payments
            </th>

            <th
                width="30%"
                class="text-right"
            >
                Revenue
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $revenue_by_period
            as $item
        )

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
                        $item['revenue'],
                        2
                    ) }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="3"
                    class="empty"
                >
                    No revenue found
                    during the selected period.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- ========================================================= --}}
{{-- REVENUE BY PAYMENT METHOD --}}
{{-- ========================================================= --}}

<div class="section-title">
    Revenue By Payment Method
</div>


<table
    class="data-table"
    cellpadding="0"
    cellspacing="0"
>

    <thead>

        <tr>

            <th width="45%">
                Payment Method
            </th>

            <th
                width="25%"
                class="text-right"
            >
                Payments
            </th>

            <th
                width="30%"
                class="text-right"
            >
                Revenue
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $revenue_by_payment_method
            as $item
        )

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
                        $item['revenue'],
                        2
                    ) }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="3"
                    class="empty"
                >
                    No payment method data found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- ========================================================= --}}
{{-- REVENUE BY PLAN --}}
{{-- ========================================================= --}}

<div class="section-title">
    Revenue By Plan
</div>


<table
    class="data-table"
    cellpadding="0"
    cellspacing="0"
>

    <thead>

        <tr>

            <th width="45%">
                Plan
            </th>

            <th
                width="25%"
                class="text-right"
            >
                Payments
            </th>

            <th
                width="30%"
                class="text-right"
            >
                Revenue
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $revenue_by_plan
            as $item
        )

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
                        $item['revenue'],
                        2
                    ) }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="3"
                    class="empty"
                >
                    No plan revenue data found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- ========================================================= --}}
{{-- PAYMENT DETAILS --}}
{{-- ========================================================= --}}

<div class="section-title">
    Payment Details
</div>


<table
    class="data-table"
    cellpadding="0"
    cellspacing="0"
>

    <thead>

        <tr>

            <th width="6%">
                ID
            </th>

            <th width="18%">
                Client
            </th>

            <th width="16%">
                Plan
            </th>

            <th width="14%">
                Method
            </th>

            <th
                width="14%"
                class="text-right"
            >
                Amount
            </th>

            <th width="16%">
                Paid At
            </th>

            <th width="16%">
                Verified By
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $payments
            as $payment
        )

            <tr>

                <td>
                    {{ $payment->id }}
                </td>

                <td>

                    {{ $payment->client_name
                        ?? '-'
                    }}

                    @if ($payment->client_email)

                        <br>

                        <span
                            style="
                                color:#8C8178;
                                font-size:8px;
                            "
                        >
                            {{ $payment->client_email }}
                        </span>

                    @endif

                </td>

                <td>

                    {{ $payment->plan_name
                        ?? '-'
                    }}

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

                    @if ($payment->paid_at)

                        {{ \Carbon\Carbon::parse(
                            $payment->paid_at
                        )->format(
                            'd M Y H:i'
                        ) }}

                    @else

                        -

                    @endif

                </td>

                <td>

                    {{ $payment->verified_by_name
                        ?? '-'
                    }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="7"
                    class="empty"
                >
                    No successful payments found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>

@endsection
