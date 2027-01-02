@extends('layouts.app')
@section('title', __('tracking.title'))
@section('meta_description', __('tracking.meta'))
@section('content')
<section class="mx-auto max-w-6xl px-6 py-10 sm:py-14">
    <h1 class="section-title">{{ __('tracking.title') }}</h1>
    <p class="max-w-2xl text-stone-600 dark:text-stone-300">{{ __('tracking.intro') }}</p>

    <form method="GET" action="{{ route('tracking.show') }}" class="card mt-8" role="search">
        <label for="tracking-code" class="text-sm font-bold">{{ __('tracking.code') }}</label>
        <div class="mt-2 flex flex-col gap-3 sm:flex-row">
            <input id="tracking-code" name="code" value="{{ $code }}" required
                   autocomplete="off" autocapitalize="characters" spellcheck="false"
                   placeholder="{{ __('tracking.code_placeholder') }}"
                   class="field uppercase tracking-widest" dir="ltr">
            <button type="submit" class="btn-primary shrink-0">{{ __('tracking.submit') }}</button>
        </div>
        <p class="mt-3 text-xs text-stone-500 dark:text-stone-400">{{ __('tracking.privacy_note') }}</p>
    </form>

    @if ($rateLimited)
        <p class="mt-6 rounded-3xl border border-clay/40 bg-clay/10 px-6 py-5 font-semibold" role="alert">{{ __('tracking.rate_limited') }}</p>
    @elseif ($notFound)
        <p class="mt-6 rounded-3xl border border-clay/40 bg-clay/10 px-6 py-5 font-semibold" role="alert">{{ __('tracking.not_found') }}</p>
    @endif

    @if ($order)
        @php
            $statuses = \App\Models\Order::STATUSES;
            $currentIndex = array_search($order->status, $statuses, true);
            $profile = $order->tailor?->tailorProfile;
        @endphp
        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="card lg:col-span-2">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="font-display text-3xl font-bold text-emerald-atelier dark:text-white">{{ $order->clothing_type }}</h2>
                    @include('workshop.partials.status-badge', ['status' => $order->status])
                </div>
                <p class="mt-2 text-sm text-stone-500 dark:text-stone-400">
                    {{ __('tracking.order') }} <span dir="ltr">{{ $order->order_code }}</span>
                    · {{ __('tracking.created_on') }} {{ $order->created_at->translatedFormat('d M Y') }}
                </p>

                <ol class="mt-8 grid grid-cols-4 gap-2" aria-label="{{ __('tracking.current_status') }}">
                    @foreach ($statuses as $index => $status)
                        <li class="text-center">
                            <span @class([
                                'mx-auto flex h-9 w-9 items-center justify-center rounded-full border-2 text-sm font-bold',
                                'border-emerald-atelier bg-emerald-atelier text-white' => $index < $currentIndex,
                                'border-saffron bg-saffron text-ink' => $index === $currentIndex,
                                'border-stone-300 text-stone-400 dark:border-white/20' => $index > $currentIndex,
                            ])>{{ $index < $currentIndex ? '✓' : $index + 1 }}</span>
                            <span @class(['mt-2 block text-xs font-semibold', 'text-stone-400' => $index > $currentIndex])>{{ __('site.order_status_'.$status) }}</span>
                        </li>
                    @endforeach
                </ol>

                <dl class="mt-8 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="font-bold">{{ __('tracking.garment') }}</dt>
                        <dd>{{ $order->clothing_type }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold">{{ __('tracking.delivery_date') }}</dt>
                        <dd>{{ $order->delivery_date?->translatedFormat('d M Y') ?? '—' }}</dd>
                    </div>
                    @if ($order->delivered_at)
                        <div>
                            <dt class="font-bold">{{ __('tracking.delivered_on') }}</dt>
                            <dd>{{ $order->delivered_at->translatedFormat('d M Y') }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($order->description)
                    <h3 class="mt-7 text-lg font-bold">{{ __('tracking.description') }}</h3>
                    <p class="mt-2 whitespace-pre-line text-stone-700 dark:text-stone-200">{{ $order->description }}</p>
                @endif
                @if ($order->client_comment)
                    <h3 class="mt-7 text-lg font-bold">{{ __('tracking.comment') }}</h3>
                    <p class="mt-2 whitespace-pre-line rounded-2xl bg-saffron/15 px-5 py-4">{{ $order->client_comment }}</p>
                @endif

                <h3 class="mt-8 text-lg font-bold">{{ __('tracking.timeline') }}</h3>
                @if ($order->statusHistory->isEmpty())
                    <p class="mt-2 text-stone-500 dark:text-stone-400">{{ __('tracking.timeline_empty') }}</p>
                @else
                    <ol class="mt-4 space-y-3">
                        @foreach ($order->statusHistory as $history)
                            <li class="flex gap-3 text-sm">
                                <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-saffron"></span>
                                <span>
                                    <strong>{{ __('site.order_status_'.$history->to_status) }}</strong>
                                    <span class="block text-stone-400">{{ $history->created_at?->translatedFormat('d M Y H:i') }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <div class="space-y-6">
                <div class="card">
                    <h2 class="text-xl font-bold">{{ __('tracking.money') }}</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between"><dt>{{ __('tracking.price') }}</dt><dd class="font-bold">{{ \App\Support\Format::money((float) $order->price) }}</dd></div>
                        <div class="flex justify-between"><dt>{{ __('tracking.advance') }}</dt><dd class="font-bold">{{ \App\Support\Format::money((float) $order->advance_payment) }}</dd></div>
                        <div class="flex justify-between border-t border-stone-200 dark:border-white/10 pt-2"><dt>{{ __('tracking.balance') }}</dt><dd class="font-bold text-emerald-atelier dark:text-saffron">{{ \App\Support\Format::money((float) $order->balance) }}</dd></div>
                    </dl>
                </div>

                <div class="card">
                    <h2 class="text-xl font-bold">{{ __('tracking.atelier') }}</h2>
                    <p class="mt-3 text-xl font-bold text-emerald-atelier dark:text-white">{{ $profile?->shop_name ?: $order->tailor?->name }}</p>
                    @if ($profile?->city && $order->tailor?->show_city)
                        <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">{{ \App\Support\Cities::label($profile->city) }}@if ($profile->specialty) · {{ $profile->specialty }}@endif</p>
                    @endif
                    <div class="mt-5 flex flex-wrap gap-2">
                        @if ($order->tailor?->show_whatsapp && $order->tailor?->whatsappUrl())
                            <a href="{{ $order->tailor->whatsappUrl() }}" target="_blank" rel="noopener" class="btn-primary">{{ __('tracking.whatsapp') }}</a>
                        @endif
                        @if ($order->tailor?->show_call && $order->tailor?->callUrl())
                            <a href="{{ $order->tailor->callUrl() }}" class="btn-ghost">{{ __('tracking.call') }}</a>
                        @endif
                        @if ($profile?->slug)
                            <a href="{{ route('tailors.show', $profile->slug) }}" class="btn-ghost">{{ __('tracking.view_profile') }}</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>
@endsection
