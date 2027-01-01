@if(count($rows) > 0)
    <div class="dash-cols">
        @foreach($rows as $row)
            <div class="dash-col">
                <div class="dash-col-count">{{ $row['count'] }}</div>
                <div class="dash-col-track">
                    <div class="dash-col-fill" style="height: {{ $row['percent'] }}%"></div>
                </div>
                <div class="dash-col-label">{{ $row['label'] }}</div>
            </div>
        @endforeach
    </div>
@else
    <p class="text-muted mb-0">{{ __('dashboard.no_chart_data') }}</p>
@endif
