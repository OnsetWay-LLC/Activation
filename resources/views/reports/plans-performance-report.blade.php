@extends('reports.partials.layout', ['reportTitle' => 'Plans Performance Report'])

@section('content')


{{-- FILTERS --}}

<table class="filters">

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
                Plan Status
            </div>

            <div class="filter-value">

                @if ($filters['is_active'] === null)

                    All Plans

                @elseif ($filters['is_active'])

                    Active

                @else

                    Inactive

                @endif

            </div>

        </td>


        <td width="20%">

            <div class="filter-label">
                Quote Enabled
            </div>

            <div class="filter-value">

                @if ($filters['quote_enabled'] === null)

                    All

                @elseif ($filters['quote_enabled'])

                    Yes

                @else

                    No

                @endif

            </div>

        </td>


        <td width="20%">

            <div class="filter-label">
                Search
            </div>

            <div class="filter-value">

                {{ $filters['search']
                    ?? 'All Plans'
                }}

            </div>

        </td>

    </tr>

</table>


{{-- SUMMARY ROW 1 --}}

<table class="summary">

    <tr>

        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Total Plans
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['total_plans']
                ) }}
            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Active Plans
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['active_plans']
                ) }}
            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Quote-enabled Plans
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['quote_enabled_plans']
                ) }}
            </div>

        </td>

        <td width="2%"></td>


        <td width="23.5%" class="summary-card">

            <div class="summary-label">
                Subscriptions
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['total_subscriptions']
                ) }}
            </div>

        </td>

    </tr>

</table>


{{-- SUMMARY ROW 2 --}}

<table class="summary">

    <tr>

        <td width="49%" class="summary-card">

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


        <td width="49%" class="summary-card">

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

    </tr>

</table>


{{-- TOP PLANS --}}

<div class="section-title">
    Performance Highlights
</div>


<table class="highlight-box">

    <tr>

        <td width="49%" class="highlight">

            <div class="highlight-label">
                Top Plan By Subscriptions
            </div>

            @if ($top_plan_by_subscribers)

                <div class="highlight-name">
                    {{ $top_plan_by_subscribers['name'] }}
                </div>

                <div class="highlight-value">

                    {{ number_format(
                        $top_plan_by_subscribers[
                            'subscriptions_total'
                        ]
                    ) }}
                    subscriptions

                </div>

            @else

                <div class="highlight-name">
                    No Data
                </div>

            @endif

        </td>


        <td width="2%"></td>


        <td width="49%" class="highlight">

            <div class="highlight-label">
                Top Plan By Revenue
            </div>

            @if ($top_plan_by_revenue)

                <div class="highlight-name">
                    {{ $top_plan_by_revenue['name'] }}
                </div>

                <div class="highlight-value">

                    Revenue:

                    {{ number_format(
                        $top_plan_by_revenue[
                            'revenue'
                        ],
                        2
                    ) }}

                </div>

            @else

                <div class="highlight-name">
                    No Data
                </div>

            @endif

        </td>

    </tr>

</table>


{{-- PLAN PERFORMANCE --}}

<div class="section-title">
    Plan Performance Details
</div>


<table class="data-table">

    <thead>

        <tr>

            <th>
                Plan
            </th>

            <th>
                Status
            </th>

            <th>
                Quote
            </th>

            <th class="text-right">
                Subs
            </th>

            <th class="text-right">
                Active
            </th>

            <th class="text-right">
                Expired
            </th>

            <th class="text-right">
                Pending
            </th>

            <th class="text-right">
                Payments
            </th>

            <th class="text-right">
                Revenue
            </th>

            <th class="text-right">
                Avg / Sub
            </th>

            <th class="text-right">
                Users
            </th>

            <th class="text-right">
                Branches
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse ($plans as $plan)

            <tr>

                <td>
                    {{ $plan['name'] }}
                </td>


                <td>

                    @if ($plan['is_active'])

                        <span class="active">
                            Active
                        </span>

                    @else

                        <span class="inactive">
                            Inactive
                        </span>

                    @endif

                </td>


                <td>

                    {{ $plan['quote_enabled']
                        ? 'Yes'
                        : 'No'
                    }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['subscriptions_total']
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['active_subscriptions']
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['expired_subscriptions']
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['pending_activation']
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['successful_payments']
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['revenue'],
                        2
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan[
                            'average_revenue_per_subscription'
                        ],
                        2
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['user_limit']
                    ) }}

                </td>


                <td class="text-right">

                    {{ number_format(
                        $plan['branch_limit']
                    ) }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="12"
                    class="empty"
                >
                    No plans found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- PRICING --}}

<div class="section-title">
    Plan Pricing
</div>


<table class="data-table">

    <thead>

        <tr>

            <th width="30%">
                Plan
            </th>

            <th width="20%" class="text-right">
                Price Per User
            </th>

            <th width="20%" class="text-right">
                Price Per Branch
            </th>

            <th width="15%" class="text-right">
                User Limit
            </th>

            <th width="15%" class="text-right">
                Branch Limit
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse ($plans as $plan)

            <tr>

                <td>
                    {{ $plan['name'] }}
                </td>

                <td class="text-right">

                    {{ number_format(
                        $plan['price_per_user'],
                        2
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $plan['price_per_branch'],
                        2
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $plan['user_limit']
                    ) }}

                </td>

                <td class="text-right">

                    {{ number_format(
                        $plan['branch_limit']
                    ) }}

                </td>

            </tr>

        @empty

            <tr>

                <td colspan="5" class="empty">
                    No plans found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>

@endsection
