@extends('layouts.app')
@section('title', __('marketplace.request_detail'))
@section('content')
@php($other = auth()->id() === $tailoringRequest->client_id ? $tailoringRequest->tailor : $tailoringRequest->client)
<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <a href="{{ route('requests.index') }}" class="text-sm font-semibold text-emerald-atelier hover:underline dark:text-saffron"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('marketplace.back_requests') }}</a>
    <div class="card mt-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-3xl font-bold text-emerald-atelier dark:text-white">{{ __('marketplace.request_detail') }}</h1>
            @php($item = $tailoringRequest)
            <span @class(['badge', '!bg-saffron/25' => $item->status === 'pending', '!bg-emerald-atelier !text-white' => $item->status === 'accepted', '!bg-clay/15 !text-clay' => in_array($item->status, ['declined', 'cancelled'])])>{{ __('demo.status_'.$item->status) }}</span>
@if ($item->modified_at && $item->status === 'pending')<span class="badge-saffron">{{ __('demo.request_modified_badge') }}</span>@endif
        </div>
        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.client') }}</dt>
                <dd class="mt-1">{{ $tailoringRequest->clientFullName() }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.atelier') }}</dt>
                <dd class="mt-1">{{ $tailoringRequest->tailor?->tailorProfile?->shop_name ?: $tailoringRequest->tailor?->name }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.phone') }}</dt>
                <dd class="mt-1" dir="ltr">{{ $tailoringRequest->phone ?: $tailoringRequest->client?->phone }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.city') }}</dt>
                <dd class="mt-1">{{ $tailoringRequest->city ? \App\Support\Cities::label($tailoringRequest->city) : '—' }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.garment_type') }}</dt>
                <dd class="mt-1">{{ $tailoringRequest->garment_type ?: '—' }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('demo.desired_date') }}</dt>
                <dd class="mt-1">{{ $tailoringRequest->desired_date?->translatedFormat('d M Y') ?: '—' }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('marketplace.sent_on') }}</dt>
                <dd class="mt-1">{{ $tailoringRequest->created_at->translatedFormat('d M Y H:i') }}</dd></div>
            @if ($tailoringRequest->responded_at)
                <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('marketplace.responded_on') }}</dt>
                    <dd class="mt-1">{{ $tailoringRequest->responded_at->translatedFormat('d M Y H:i') }}</dd></div>
            @endif
        </dl>
        <h2 class="mt-8 text-lg font-bold">{{ __('demo.description') }}</h2>
        <p class="mt-2 whitespace-pre-line leading-relaxed text-stone-700 dark:text-stone-200">{{ $tailoringRequest->description }}</p>
        @if ($tailoringRequest->measurementsSnapshotText())
            <h2 class="mt-6 text-lg font-bold">{{ __('demo.my_measurements') }}</h2>
            <p class="mt-2 whitespace-pre-line text-sm text-stone-600 dark:text-stone-300">{{ $tailoringRequest->measurementsSnapshotText() }}</p>
        @endif
        @if ($tailoringRequest->inspirationPhotoUrl())
            <h2 class="mt-6 text-lg font-bold">{{ __('demo.inspiration') }}</h2>
            <img src="{{ $tailoringRequest->inspirationPhotoUrl() }}" alt="{{ __('demo.inspiration') }}" class="mt-3 max-h-72 rounded-3xl object-cover">
        @endif
        @if ($tailoringRequest->order)
            <div class="mt-6 rounded-3xl bg-stone-soft p-4 dark:bg-white/5">
                <p class="font-bold">{{ __('demo.order_code') }} : {{ $tailoringRequest->order->order_code }}</p>
                <p class="mt-1 text-sm">{{ __('demo.tracking_code') }} : <span dir="ltr" class="font-bold">{{ $tailoringRequest->order->tracking_code }}</span></p>
                @if (auth()->id() === $tailoringRequest->client_id)
                    <a href="{{ route('client.orders.show', $tailoringRequest->order) }}" class="btn-primary mt-3">{{ __('demo.my_orders') }}</a>
                @else
                    <a href="{{ route('orders.show', $tailoringRequest->order) }}" class="btn-primary mt-3">{{ __('demo.dashboard_orders') }}</a>
                @endif
            </div>
        @endif
        <div class="mt-6 flex flex-wrap gap-3">
            @if ($other?->whatsappUrl())
                <a href="{{ $other->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-ghost">{{ __('demo.whatsapp') }}</a>
            @endif
            @can('cancel', $tailoringRequest)
                <form method="POST" action="{{ route('requests.cancel', $tailoringRequest) }}"
                      onsubmit="return confirm(@js(__('demo.cancel_confirm')))">
                    @csrf
                    <button class="btn-danger">{{ __('demo.cancel_request') }}</button>
                </form>
            @endcan
        </div>

        @can('respond', $tailoringRequest)
            <div class="mt-8 flex flex-wrap gap-3 border-t border-stone-200 pt-6 dark:border-white/10">
                <form method="POST" action="{{ route('requests.update', $tailoringRequest) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="accepted">
                    <button class="btn-primary">{{ __('marketplace.request_accept') }}</button>
                </form>
                <form method="POST" action="{{ route('requests.update', $tailoringRequest) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="declined">
                    <button class="btn-danger">{{ __('marketplace.request_decline') }}</button>
                </form>
            </div>
            @error('status')<p class="error">{{ $message }}</p>@enderror
        @endcan
    </div>

    @can('update', $tailoringRequest)
        <details id="edit-request" class="card mt-6" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer list-none font-bold text-emerald-atelier dark:text-white">{{ __('demo.edit_request') }}</summary>
            <div class="mt-5">
                @include('partials.request-form', [
                    'action' => route('requests.edit.update', $tailoringRequest),
                    'method' => 'PUT',
                    'cities' => $cities,
                    'requestModel' => $tailoringRequest,
                    'submitLabel' => __('demo.save'),
                ])
            </div>
        </details>
    @endcan
</section>
@endsection
