@props(['at', 'format' => 'M j, g:i A'])

@if ($at)
    <time datetime="{{ \App\Support\RestaurantTime::inDisplayTimezone(\Illuminate\Support\Carbon::parse($at))->toIso8601String() }}" {{ $attributes }}>
        {{ \App\Support\RestaurantTime::format(\Illuminate\Support\Carbon::parse($at), $format) }}
    </time>
@endif