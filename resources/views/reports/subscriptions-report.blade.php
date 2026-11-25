@extends('reports.partials.layout', ['reportTitle' => 'Subscriptions Report'])

@section('content')


{{-- FILTERS --}}

<table
    class="filters"
    cellpadding="0"
    cellspacing="0"
>

    <tr>

        <td width="16%">

            <div class="filter-label">
                From Date
            </div>

            <div class="filter-value">

                {{ \Carbon\Carbon::parse(
                    $filters['from_date']
                )->format('d M Y') }}

            </div>

        </td>


        <td width="16%">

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


        <td width="18%">

            <div class="filter-label">
                Plan
            </div>

            <div class="filter-value">

                {{ $filters['plan_name']
                    ?? 'All Plans'
                }}

            </div>

        </td>


        <td width="17%">

            <div class="filter-label">
                Billing Period
            </div>

            <div class="filter-value">

                {{ $filters['billing_period']
                    ? ucfirst(
                        $filters['billing_period']
                    )
                    : 'All Periods'
                }}

            </div>

        </td>


        <td width="17%">

            <div class="filter-label">
                Status
            </div>

            <div class="filter-value">

                {{ $filters['status']
                    ? ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $filters['status']
                        )
                    )
                    : 'All Statuses'
                }}

            </div>

        </td>

    </tr>

</table>


{{-- SUMMARY ROW 1 --}}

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
                Total Subscriptions
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['total_subscriptions']
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="23.5%"
            class="summary-card"
        >

            <div class="summary-label">
                Active
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['active']
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="23.5%"
            class="summary-card"
        >

            <div class="summary-label">
                Expiring Soon
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['expiring_soon']
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="23.5%"
            class="summary-card"
        >

            <div class="summary-label">
                Expired
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['expired']
                ) }}

            </div>

        </td>

    </tr>

</table>


{{-- SUMMARY ROW 2 --}}

<table
    class="summary"
    cellpadding="0"
    cellspacing="0"
>

    <tr>

        <td
            width="32%"
            class="summary-card"
        >

            <div class="summary-label">
                Pending Activation
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['pending_activation']
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="32%"
            class="summary-card"
        >

            <div class="summary-label">
                Suspended
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['suspended']
                ) }}

            </div>

        </td>


        <td width="2%"></td>


        <td
            width="32%"
            class="summary-card"
        >

            <div class="summary-label">
                Cancelled
            </div>

            <div class="summary-value">

                {{ number_format(
                    $summary['cancelled']
                ) }}

            </div>

        </td>

    </tr>

</table>


{{-- SUBSCRIPTIONS BY PERIOD --}}

<div class="section-title">

    Subscriptions By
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

            <th width="70%">
                Period
            </th>

            <th
                width="30%"
                class="text-right"
            >
                Subscriptions
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $subscriptions_by_period
            as $item
        )

            <tr>

                <td>
                    {{ $item['period'] }}
                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['total']
                    ) }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="2"
                    class="empty"
                >
                    No subscriptions found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- SUBSCRIPTIONS BY PLAN --}}

<div class="section-title">
    Subscriptions By Plan
</div>


<table
    class="data-table"
    cellpadding="0"
    cellspacing="0"
>

    <thead>

        <tr>

            <th width="70%">
                Plan
            </th>

            <th
                width="30%"
                class="text-right"
            >
                Subscriptions
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $subscriptions_by_plan
            as $item
        )

            <tr>

                <td>
                    {{ $item['plan_name'] }}
                </td>

                <td class="text-right">

                    {{ number_format(
                        $item['total']
                    ) }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="2"
                    class="empty"
                >
                    No plan data found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- EXPIRING SOON --}}

<div class="section-title">
    Expiring Within 30 Days
</div>


<table
    class="data-table"
    cellpadding="0"
    cellspacing="0"
>

    <thead>

        <tr>

            <th>
                Client
            </th>

            <th>
                Customer
            </th>

            <th>
                Plan
            </th>

            <th>
                Billing Period
            </th>

            <th>
                Expires At
            </th>

            <th class="text-right">
                Days Remaining
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $expiring_subscriptions
            as $subscription
        )

            @php

                $daysRemaining =
                    $subscription->expires_at
                        ? max(
                            0,
                            (int) now()
                                ->startOfDay()
                                ->diffInDays(
                                    $subscription
                                        ->expires_at
                                        ->copy()
                                        ->startOfDay()
                                )
                        )
                        : null;

            @endphp

            <tr>

                <td>

                    {{ $subscription
                        ->registrationUser
                        ?->name
                        ?? '-'
                    }}

                </td>

                <td>

                    {{ $subscription
                        ->tenant
                        ?->business_name
                        ?? '-'
                    }}

                </td>

                <td>

                    {{ $subscription
                        ->plan
                        ?->name
                        ?? '-'
                    }}

                </td>

                <td>

                    {{ ucfirst(
                        $subscription
                            ->billing_period
                    ) }}

                </td>

                <td>

                    {{ $subscription
                        ->expires_at
                        ?->format(
                            'd M Y'
                        )
                        ?? '-'
                    }}

                </td>

                <td class="text-right">

                    {{ $daysRemaining
                        ?? '-'
                    }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="6"
                    class="empty"
                >
                    No subscriptions expire
                    within the next 30 days.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- SUBSCRIPTION DETAILS --}}

<div class="section-title">
    Subscription Details
</div>


<table
    class="data-table"
    cellpadding="0"
    cellspacing="0"
>

    <thead>

        <tr>

            <th width="5%">
                ID
            </th>

            <th width="15%">
                Client
            </th>

            <th width="14%">
                Customer
            </th>

            <th width="12%">
                Plan
            </th>

            <th width="10%">
                Period
            </th>

            <th width="11%">
                Status
            </th>

            <th width="7%">
                Users
            </th>

            <th width="7%">
                Branches
            </th>

            <th width="10%">
                Starts
            </th>

            <th width="10%">
                Expires
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $subscriptions
            as $subscription
        )

            <tr>

                <td>
                    {{ $subscription['id'] }}
                </td>


                <td>

                    {{ $subscription['client_name']
                        ?? '-'
                    }}

                    @if (
                        $subscription['client_email']
                    )

                        <br>

                        <span
                            style="
                                font-size:7px;
                                color:#8C8178;
                            "
                        >
                            {{ $subscription[
                                'client_email'
                            ] }}
                        </span>

                    @endif

                </td>


                <td>

                    {{ $subscription['business_name']
                        ?? '-'
                    }}

                </td>


                <td>

                    {{ $subscription['plan_name']
                        ?? '-'
                    }}

                </td>


                <td>

                    {{ ucfirst(
                        $subscription[
                            'billing_period'
                        ]
                    ) }}

                </td>


                <td>

                    @php

                        $statusClass = match (
                            $subscription['status']
                        ) {

                            'active' =>
                                'status-active',

                            'expiring_soon' =>
                                'status-expiring',

                            'expired' =>
                                'status-expired',

                            default =>
                                'status-neutral',
                        };

                    @endphp

                    <span
                        class="{{ $statusClass }}"
                    >

                        {{ ucwords(
                            str_replace(
                                '_',
                                ' ',
                                $subscription[
                                    'status'
                                ]
                            )
                        ) }}

                    </span>

                </td>


                <td>

                    {{ $subscription[
                        'user_limit'
                    ] }}

                </td>


                <td>

                    {{ $subscription[
                        'branch_limit'
                    ] }}

                </td>


                <td>

                    {{ $subscription['starts_at']
                        ?->format(
                            'd M Y'
                        )
                        ?? '-'
                    }}

                </td>


                <td>

                    {{ $subscription['expires_at']
                        ?->format(
                            'd M Y'
                        )
                        ?? '-'
                    }}

                    @if (
                        $subscription[
                            'days_remaining'
                        ] !== null
                    )

                        <br>

                        <span
                            style="
                                color:#8C8178;
                                font-size:7px;
                            "
                        >

                            {{ $subscription[
                                'days_remaining'
                            ] }}
                            days remaining

                        </span>

                    @endif

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="10"
                    class="empty"
                >
                    No subscriptions found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>

@endsection
