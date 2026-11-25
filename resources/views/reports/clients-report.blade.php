@extends('reports.partials.layout', ['reportTitle' => 'Clients Report'])

@section('content')


{{-- ============================================== FILTERS --}}

<table class="filters" cellpadding="0" cellspacing="0">
    <tr>
        <td width="25%">
            <div class="filter-label">FROM DATE</div>
            <div class="filter-value">
                {{ \Carbon\Carbon::parse($filters['from_date'])->format('d M Y') }}
            </div>
        </td>

        <td width="25%">
            <div class="filter-label">TO DATE</div>
            <div class="filter-value">
                {{ \Carbon\Carbon::parse($filters['to_date'])->format('d M Y') }}
            </div>
        </td>

        <td width="25%">
            <div class="filter-label">GROUPED BY</div>
            <div class="filter-value">{{ ucfirst($filters['group_by']) }}</div>
        </td>

        <td width="25%">
            <div class="filter-label">SEARCH</div>
            <div class="filter-value">
                {{ !empty($filters['search']) ? $filters['search'] : 'All clients' }}
            </div>
        </td>
    </tr>
</table>


{{-- ============================================== SUMMARY --}}

<table class="summary" cellpadding="0" cellspacing="0">
    <tr>
        <td width="32%" class="summary-card">
            <div class="summary-label">TOTAL CLIENTS</div>
            <div class="summary-value">{{ number_format($summary['total_clients']) }}</div>
        </td>

        <td width="2%" class="summary-gap"></td>

        <td width="32%" class="summary-card">
            <div class="summary-label">PERIODS COVERED</div>
            {{--
              عدد الفترات اللي فيها تسجيلات فعلاً — مشتق من نفس
              المجموعة المعروضة تحت، مش رقم جديد.
            --}}
            <div class="summary-value-small">
                {{ number_format(count($grouped_clients)) }}
                {{ \Illuminate\Support\Str::plural($filters['group_by'], count($grouped_clients)) }}
            </div>
        </td>

        <td width="2%" class="summary-gap"></td>

        <td width="32%" class="summary-card">
            <div class="summary-label">GENERATED</div>
            <div class="summary-value-small">
                {{ $generated_at->format('d M Y · H:i') }}
            </div>
        </td>
    </tr>
</table>


{{-- ============================================== BY PERIOD --}}

<div class="section-title">
    Clients by {{ $filters['group_by'] }}
</div>

<table class="data-table" cellpadding="0" cellspacing="0">
    <thead>
        <tr>
            <th width="75%">PERIOD</th>
            <th width="25%" class="text-right">CLIENTS</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($grouped_clients as $item)
            <tr>
                <td>{{ $item['period'] }}</td>
                <td class="text-right">{{ number_format($item['total']) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="2" class="empty">
                    No clients registered during this period.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>


{{-- ============================================== DETAILS --}}

<div class="section-title">
    Client details
</div>

<table class="data-table" cellpadding="0" cellspacing="0">
    <thead>
        <tr>
            <th width="6%">ID</th>
            <th width="23%">NAME</th>
            <th width="29%">EMAIL</th>
            <th width="18%">PHONE</th>
            <th width="24%">REGISTERED</th>
        </tr>
    </thead>

    <tbody>
        @forelse ($clients as $client)
            <tr>
                <td class="muted">{{ $client->id }}</td>
                <td>{{ $client->name }}</td>
                <td>{{ $client->email }}</td>
                <td>{{ $client->phone ?: '—' }}</td>
                <td class="muted">
                    {{ $client->created_at ? $client->created_at->format('d M Y · H:i') : '—' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="empty">
                    No clients match these filters.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

@endsection
