@extends('layouts.app')
@section('title', $order->order_code)
@section('content')
<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <a href="{{ route('client.orders.index') }}" class="text-sm font-semibold text-emerald-atelier hover:underline dark:text-saffron"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('demo.my_orders') }}</a>
    <div class="card mt-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-3xl font-bold text-emerald-atelier dark:text-white">{{ $order->clothing_type }}</h1>
            @include('workshop.partials.status-badge', ['status' => $order->status])
        </div>
        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.atelier') }}</dt>
                <dd class="mt-1">{{ $order->tailor?->tailorProfile?->shop_name ?: $order->tailor?->name }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.order_code') }}</dt>
                <dd class="mt-1" dir="ltr">{{ $order->order_code }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.tracking_code') }}</dt>
                <dd class="mt-1 font-bold" dir="ltr">{{ $order->tracking_code }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.delivery') }}</dt>
                <dd class="mt-1">{{ $order->delivery_date?->translatedFormat('d M Y') ?: '—' }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.price') }}</dt>
                <dd class="mt-1" dir="ltr">{{ \App\Support\Format::money($order->price) }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.advance') }} / {{ __('demo.balance') }}</dt>
                <dd class="mt-1" dir="ltr">{{ \App\Support\Format::money($order->advance_payment) }} / {{ \App\Support\Format::money($order->balance) }}</dd></div>
        </dl>
        @if ($order->description)
            <h2 class="mt-6 text-lg font-bold">{{ __('demo.description') }}</h2>
            <p class="mt-2 whitespace-pre-line text-stone-700 dark:text-stone-200">{{ $order->description }}</p>
        @endif
        @if ($order->measurements_snapshot)
            <h2 class="mt-6 text-lg font-bold">{{ __('demo.my_measurements') }}</h2>
            <p class="mt-2 whitespace-pre-line text-sm text-stone-600 dark:text-stone-300">{{ $order->measurements_snapshot }}</p>
        @endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('tracking.show', ['code' => $order->tracking_code]) }}" class="btn-ghost">{{ __('demo.track_order') }}</a>
            @if ($order->tailor?->tailorProfile)
                <a href="{{ route('tailors.show', $order->tailor->tailorProfile->slug) }}" class="btn-ghost">{{ __('tracking.view_profile') }}</a>
            @endif
        </div>
    </div>

    @if ($order->statusHistory->isNotEmpty())
        <h2 class="mt-8 text-xl font-bold">{{ __('demo.history') }}</h2>
        <ol class="mt-4 space-y-2">
            @foreach ($order->statusHistory as $history)
                <li class="flex flex-wrap gap-3 text-sm">
                    <time class="text-stone-500 dark:text-stone-400">{{ $history->created_at->translatedFormat('d M Y H:i') }}</time>
                    <span>@if ($history->from_status){{ __('demo.order_status_'.$history->from_status) }} → @endif<strong>{{ __('demo.order_status_'.$history->to_status) }}</strong></span>
                </li>
            @endforeach
        </ol>
    @endif

    @if ($order->modificationRequests->isNotEmpty())
        <h2 class="mt-8 text-xl font-bold">{{ __('demo.modification_requests') }}</h2>
        <div class="mt-4 space-y-3">
            @foreach ($order->modificationRequests as $modification)
                <article class="card !p-5">
                    <p class="font-bold">{{ __('demo.status_'.$modification->status) }}
                        <time class="ms-2 text-xs font-normal text-stone-400">{{ $modification->created_at->translatedFormat('d M Y') }}</time></p>
                    <p class="mt-1 text-sm text-stone-600 dark:text-stone-300">{{ $modification->message }}
                        @if ($modification->requested_date) · {{ $modification->requested_date->translatedFormat('d M Y') }}@endif</p>
                </article>
            @endforeach
        </div>
    @endif

    @if ($order->isInProgress())
        <details class="card mt-8" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer list-none font-bold text-emerald-atelier dark:text-white">{{ __('demo.request_modification') }}</summary>
            <form method="POST" action="{{ route('orders.modification.store', $order) }}" class="mt-5 space-y-4">
                @csrf
                <div><label class="label" for="mod-message">{{ __('demo.modification_message') }}</label>
                    <textarea id="mod-message" name="message" rows="3" required maxlength="2000" class="field">{{ old('message') }}</textarea>
                    @error('message')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="max-w-xs"><label class="label" for="mod-date">{{ __('demo.modification_date') }}</label>
                    <input id="mod-date" type="date" name="requested_date" class="field" value="{{ old('requested_date') }}"></div>
                <button class="btn-primary">{{ __('demo.send') }}</button>
            </form>
        </details>
    @endif

    @if ($order->status === 'delivered' && $order->tailor?->tailorProfile)
        <div class="card mt-8" id="avis">
            <h2 class="text-lg font-bold">{{ $ownReview ? __('demo.edit_review') : __('demo.leave_review') }}</h2>
            <div class="mt-4">
                @include('partials.review-form', ['slug' => $order->tailor->tailorProfile->slug, 'ownReview' => $ownReview])
            </div>
        </div>
    @endif
</section>
@endsection
