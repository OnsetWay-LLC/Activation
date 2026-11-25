@extends('reports.partials.layout', ['reportTitle' => 'Activations Report'])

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
                Group By
            </div>

            <div class="filter-value">
                {{ ucfirst($filters['group_by']) }}
            </div>

        </td>


        <td width="20%">

            <div class="filter-label">
                Status
            </div>

            <div class="filter-value">

                @if ($filters['status'])

                    {{ match($filters['status']) {
                        'pending' => 'Pending Activation',
                        'processing' => 'Processing',
                        'completed' => 'Activated',
                        'failed' => 'Failed',
                        default => ucfirst($filters['status']),
                    } }}

                @else

                    All Statuses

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


{{-- SUMMARY --}}

<table class="summary">

    <tr>

        <td width="18.4%" class="summary-card">

            <div class="summary-label">
                Total Activations
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['total_activations']
                ) }}
            </div>

        </td>

        <td width="2%"></td>


        <td width="18.4%" class="summary-card">

            <div class="summary-label">
                Pending Activation
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['pending']
                ) }}
            </div>

        </td>

        <td width="2%"></td>


        <td width="18.4%" class="summary-card">

            <div class="summary-label">
                Processing
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['processing']
                ) }}
            </div>

        </td>

        <td width="2%"></td>


        <td width="18.4%" class="summary-card">

            <div class="summary-label">
                Activated
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['activated']
                ) }}
            </div>

        </td>

        <td width="2%"></td>


        <td width="18.4%" class="summary-card">

            <div class="summary-label">
                Failed
            </div>

            <div class="summary-value">
                {{ number_format(
                    $summary['failed']
                ) }}
            </div>

        </td>

    </tr>

</table>


{{-- ACTIVATIONS BY PERIOD --}}

<div class="section-title">

    Activations By
    {{ ucfirst($filters['group_by']) }}

</div>


<table class="data-table">

    <thead>

        <tr>

            <th width="70%">
                Period
            </th>

            <th
                width="30%"
                class="text-right"
            >
                Activations
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $activations_by_period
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
                    No activations found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- ACTIVATIONS BY STATUS --}}

<div class="section-title">
    Activations By Status
</div>


<table class="data-table">

    <thead>

        <tr>

            <th width="70%">
                Status
            </th>

            <th
                width="30%"
                class="text-right"
            >
                Total
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $activations_by_status
            as $item
        )

            <tr>

                <td>
                    {{ $item['label'] }}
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
                    No activation status data found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- FAILED ACTIVATIONS --}}

<div class="section-title">
    Failed Activations
</div>


<table class="data-table">

    <thead>

        <tr>

            <th>
                ID
            </th>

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
                Failure Reason
            </th>

            <th>
                Created At
            </th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $failed_activations
            as $activation
        )

            <tr>

                <td>
                    {{ $activation->id }}
                </td>

                <td>

                    {{ $activation
                        ->subscription
                        ?->registrationUser
                        ?->name
                        ?? '-'
                    }}

                </td>

                <td>

                    {{ $activation
                        ->subscription
                        ?->tenant
                        ?->business_name
                        ?? '-'
                    }}

                </td>

                <td>

                    {{ $activation
                        ->subscription
                        ?->plan
                        ?->name
                        ?? '-'
                    }}

                </td>

                <td>

                    {{ $activation
                        ->failure_reason
                        ?? '-'
                    }}

                </td>

                <td>

                    {{ $activation
                        ->created_at
                        ?->format(
                            'd M Y H:i'
                        )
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
                    No failed activations.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>


{{-- ACTIVATION DETAILS --}}

<div class="section-title">
    Activation Details
</div>


<table class="data-table">

    <thead>

        <tr>

            <th>ID</th>
            <th>Client</th>
            <th>Customer</th>
            <th>Plan</th>
            <th>Status</th>
            <th>Generated</th>
            <th>Sent</th>
            <th>Used</th>
            <th>Activated</th>
            <th>Expires</th>

        </tr>

    </thead>


    <tbody>

        @forelse (
            $activations
            as $activation
        )

            @php

                $statusClass = match (
                    $activation['status']
                ) {

                    'pending' =>
                        'status-pending',

                    'processing' =>
                        'status-processing',

                    'completed' =>
                        'status-completed',

                    'failed' =>
                        'status-failed',

                    default =>
                        '',
                };

            @endphp

            <tr>

                <td>
                    {{ $activation['id'] }}
                </td>


                <td>

                    {{ $activation['client_name']
                        ?? '-'
                    }}

                </td>


                <td>

                    {{ $activation['business_name']
                        ?? '-'
                    }}

                </td>


                <td>

                    {{ $activation['plan_name']
                        ?? '-'
                    }}

                </td>


                <td>

                    <span class="{{ $statusClass }}">

                        {{ $activation[
                            'status_label'
                        ] }}

                    </span>

                </td>


                <td>

                    {{ $activation['generated_at']
                        ? \Carbon\Carbon::parse(
                            $activation['generated_at']
                        )->format(
                            'd M Y H:i'
                        )
                        : '-'
                    }}

                </td>


                <td>

                    {{ $activation['sent_at']
                        ? \Carbon\Carbon::parse(
                            $activation['sent_at']
                        )->format(
                            'd M Y H:i'
                        )
                        : '-'
                    }}

                </td>


                <td>

                    {{ $activation['used_at']
                        ? \Carbon\Carbon::parse(
                            $activation['used_at']
                        )->format(
                            'd M Y H:i'
                        )
                        : '-'
                    }}

                </td>


                <td>

                    {{ $activation['completed_at']
                        ? \Carbon\Carbon::parse(
                            $activation['completed_at']
                        )->format(
                            'd M Y H:i'
                        )
                        : '-'
                    }}

                </td>


                <td>

                    {{ $activation['expires_at']
                        ? \Carbon\Carbon::parse(
                            $activation['expires_at']
                        )->format(
                            'd M Y H:i'
                        )
                        : '-'
                    }}

                </td>

            </tr>

        @empty

            <tr>

                <td
                    colspan="10"
                    class="empty"
                >
                    No activations found.
                </td>

            </tr>

        @endforelse

    </tbody>

</table>

@endsection
