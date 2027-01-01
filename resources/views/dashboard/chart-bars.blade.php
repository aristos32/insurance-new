@php
    $hasData = collect($rows)->contains(fn (array $row): bool => $row['count'] > 0);
@endphp
@if($hasData)
    <div class="dash-bars">
        @foreach($rows as $row)
            <div class="dash-bar-row">
                <div class="dash-bar-label" title="{{ $row['label'] }}">{{ $row['label'] }}</div>
                <div class="dash-bar-track">
                    <div class="dash-bar-fill" style="width: {{ $row['percent'] }}%"></div>
                </div>
                <div class="dash-bar-count">{{ $row['count'] }}</div>
            </div>
        @endforeach
    </div>
@else
    <p class="text-muted mb-0">{{ __('dashboard.no_chart_data') }}</p>
@endif
