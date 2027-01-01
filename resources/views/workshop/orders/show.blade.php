@extends('layouts.app')
@section('title', $order->order_code)
@section('content')
<section class="mx-auto max-w-4xl px-4 py-10 sm:py-14">
    <a href="{{ route('orders.index') }}" class="text-sm font-semibold text-emerald-atelier hover:underline dark:text-saffron"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('demo.dashboard_orders') }}</a>
    <div class="card mt-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-3xl font-bold text-emerald-atelier dark:text-white" dir="ltr">{{ $order->order_code }}</h1>
            @include('workshop.partials.status-badge', ['status' => $order->status])
            <span class="badge" dir="ltr">{{ $order->tracking_code }}</span>
            <div class="ms-auto flex gap-2">
                <a href="{{ route('orders.edit', $order) }}" class="btn-ghost !py-1.5">{{ __('demo.edit') }}</a>
                <form method="POST" action="{{ route('orders.destroy', $order) }}"
                      onsubmit="return confirm(@js(__('demo.delete_order_confirm')))">
                    @csrf @method('DELETE')<button class="btn-danger !py-1.5">{{ __('demo.delete') }}</button>
                </form>
            </div>
        </div>
        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.client') }}</dt>
                <dd class="mt-1">{{ $order->tailorClient?->name }}
                    @if ($order->tailorClient)<span class="badge ms-2">{{ $order->tailorClient->isManual() ? __('demo.manual_client') : __('demo.linked_account') }}</span>@endif</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.phone') }}</dt>
                <dd class="mt-1" dir="ltr">{{ $order->client_phone ?: $order->tailorClient?->phone }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.city') }}</dt>
                <dd class="mt-1">{{ $order->client_city ? \App\Support\Cities::label($order->client_city) : ($order->tailorClient?->city ? \App\Support\Cities::label($order->tailorClient->city) : '—') }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.garment_type') }}</dt>
                <dd class="mt-1">{{ $order->clothing_type }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.desired_date') }}</dt>
                <dd class="mt-1">{{ $order->desired_date?->translatedFormat('d M Y') ?: '—' }}</dd></div>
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
        @if ($order->inspiration_photo_path)
            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($order->inspiration_photo_path) }}"
                 alt="{{ __('demo.inspiration') }}" class="mt-5 max-h-72 rounded-3xl object-cover">
        @endif
        @if ($order->client_comment)
            <h2 class="mt-6 text-lg font-bold">{{ __('workshop.client_comment') }}</h2>
            <p class="mt-2 whitespace-pre-line text-stone-700 dark:text-stone-200">{{ $order->client_comment }}</p>
        @endif
    </div>

    @if ($order->modificationRequests->isNotEmpty())
        <h2 class="mt-8 text-xl font-bold">{{ __('demo.modification_requests') }}</h2>
        <div class="mt-4 space-y-3">
            @foreach ($order->modificationRequests as $modification)
                <article class="card !p-5 flex flex-wrap items-center gap-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">{{ $modification->client?->name }} · {{ __('demo.status_'.$modification->status) }}</p>
                        <p class="mt-1 text-sm text-stone-600 dark:text-stone-300">{{ $modification->message }}
                            @if ($modification->requested_date) · {{ $modification->requested_date->translatedFormat('d M Y') }}@endif</p>
                    </div>
                    @if ($modification->status === 'pending')
                        <form method="POST" action="{{ route('orders.modification.respond', $modification) }}">
                            @csrf @method('PATCH')<input type="hidden" name="decision" value="accepted">
                            <button class="btn-primary !py-1.5">{{ __('demo.accept') }}</button>
                        </form>
                        <form method="POST" action="{{ route('orders.modification.respond', $modification) }}">
                            @csrf @method('PATCH')<input type="hidden" name="decision" value="declined">
                            <button class="btn-danger !py-1.5">{{ __('demo.decline') }}</button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
    @endif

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
</section>
@endsection
