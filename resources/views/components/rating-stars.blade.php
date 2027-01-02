@props(['rating' => null, 'count' => 0])
@if ($rating !== null && $count > 0)
    <span class="inline-flex items-center gap-1.5 text-sm" aria-label="{{ __('discovery.rating_out_of', ['rating' => \App\Support\Format::rating($rating)]) }}">
        <span class="text-saffron tracking-tight" aria-hidden="true">{{ str_repeat('★', (int) round((float) $rating)) }}{{ str_repeat('☆', 5 - (int) round((float) $rating)) }}</span>
        <strong>{{ \App\Support\Format::rating($rating) }}</strong>
        <span class="opacity-70">({{ trans_choice('discovery.reviews', $count, ['count' => $count]) }})</span>
    </span>
@else
    <span class="text-sm opacity-70">{{ __('discovery.no_reviews') }}</span>
@endif
